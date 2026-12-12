<?php

namespace App\Services\Budgets;

use App\Exceptions\BusinessRuleException;
use App\Models\Budget;
use App\Models\BudgetComposition;
use App\Models\BudgetCompositionItem;
use App\Models\BudgetItem;
use App\Models\Project;
use App\Models\ReferenceComposition;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Reference\ReferenceBase;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;

/**
 * Composição de serviço que o arquivo não trouxe ou que precisa de ajuste (etapa 9).
 *
 * - useReference(): copia uma composição da base SEINFRA/SINAPI (achada pelo código ou pela descrição).
 * - saveLines(): monta à mão (sem composição) ou ajusta (cria uma cópia "adaptada", a original fica guardada).
 * - restore(): apaga as escolhidas/ajustadas e volta à do arquivo (ou à busca automática pelo código).
 * O orçamento importado não muda: a composição serve à lista de insumos e ao planejamento.
 */
class CompositionService
{
    /** Categorias gravadas (BudgetInputs::type() as reconhece). */
    public const CATEGORIES = ['material' => 'Material', 'labor' => 'Mão de Obra', 'equipment' => 'Equipamento', 'service' => 'Serviço'];

    public function __construct(
        private readonly ReferenceBase $reference,
        private readonly AuditLogger $audit,
    ) {}

    /** Serviço do orçamento ativo da obra; outro caso vira 404. */
    public function serviceOf(Project $project, BudgetItem $item): BudgetItem
    {
        $budget = $project->activeBudget()->first();
        abort_unless($budget !== null && $item->budget_id === $budget->id && $item->isService(), 404);

        return $item->setRelation('budget', $budget);
    }

    /**
     * Situação da composição de cada serviço: file | reference | manual | adapted | base_code (achada pelo código, automática) | none.
     *
     * @return array<int, string> id do serviço => situação
     */
    public function statuses(Budget $budget): array
    {
        $budget->loadMissing('items.composition');
        $services = $budget->items->filter(fn ($i) => $i->isService() && ! BudgetInputs::isPercent($i->unit));
        // Uma consulta para todos os serviços sem composição (em vez de uma busca na base por serviço)
        $inBase = $this->reference->codesWithItems($services->whereNull('composition')->map(fn ($i) => [$i->source, $i->code])->all(), $budget);

        return $services->mapWithKeys(fn ($i) => [$i->id => $i->composition?->origin
            ?? (isset($inBase[$this->reference->key($i->source, $i->code)]) ? 'base_code' : 'none')])->all();
    }

    public function useReference(BudgetItem $service, ReferenceComposition $reference, User $user): BudgetComposition
    {
        $reference->loadMissing('items');

        return DB::transaction(function () use ($service, $reference, $user) {
            $this->lock($service);
            $this->clearDerived($service);
            $composition = $this->create($service, 'reference', $user, [
                'reference_composition_id' => $reference->id, 'source' => $reference->source, 'code' => $reference->code,
                'description' => $reference->description, 'unit' => $reference->unit,
            ]);
            $lines = $reference->items->map(fn ($i) => [
                'category' => $i->kind === 'COMPOSICAO' ? self::CATEGORIES['service'] : $i->category,
                'source' => $reference->source, 'code' => $i->code, 'description' => $i->description, 'unit' => $i->unit,
                'coefficient' => (string) $i->coefficient, 'unit_price' => $i->unit_price !== null ? (string) $i->unit_price : null,
            ])->all();
            $this->fill($composition, $lines);
            $this->audit->log('budget.composition.reference', $service->budget, new: ['service' => $service->number, 'code' => $reference->code], userId: $user->id);

            return $composition;
        });
    }

    /**
     * @param  list<array{category: string, code: ?string, description: string, unit: ?string, coefficient: string, unit_price: ?string}>  $lines  category = material|labor|equipment|service
     */
    public function saveLines(BudgetItem $service, array $lines, User $user): BudgetComposition
    {
        if ($lines === []) {
            throw new BusinessRuleException(__('budgets.compositions.no_lines'));
        }
        $lines = array_map(fn ($l) => [...$l, 'category' => self::CATEGORIES[$l['category']] ?? self::CATEGORIES['material'], 'source' => null], $lines);

        return DB::transaction(function () use ($service, $lines, $user) {
            $this->lock($service);
            $current = $service->composition()->first();
            if ($current !== null && in_array($current->origin, ['manual', 'adapted'], true)) {
                $current->inputs()->delete();
                $composition = $current;
            } else {
                // Primeira vez: monta (sem composição) ou adapta (a atual fica guardada, inativa)
                $current?->forceFill(['active' => false])->save();
                $composition = $this->create($service, $current ? 'adapted' : 'manual', $user, [
                    'based_on_id' => $current?->id, 'source' => $current?->source, 'code' => $current?->code ?? $service->code ?? '-',
                    'description' => $current?->description ?? $service->description, 'unit' => $current?->unit ?? $service->unit,
                ]);
            }
            $this->fill($composition, $lines);
            $this->audit->log('budget.composition.saved', $service->budget, new: ['service' => $service->number, 'origin' => $composition->origin, 'lines' => count($lines)], userId: $user->id);

            return $composition;
        });
    }

    public function restore(BudgetItem $service, User $user): void
    {
        DB::transaction(function () use ($service, $user) {
            $this->lock($service);
            $this->clearDerived($service);
            BudgetComposition::where('budget_item_id', $service->id)->where('origin', 'file')->orderBy('id')->limit(1)->update(['active' => true]);
            $this->audit->log('budget.composition.restored', $service->budget, new: ['service' => $service->number], userId: $user->id);
        });
    }

    /** Trava o serviço: duas gravações simultâneas esperam uma a outra (o serviço pode ainda não ter composição para travar). */
    private function lock(BudgetItem $service): void
    {
        BudgetItem::whereKey($service->id)->lockForUpdate()->first();
    }

    /** Apaga as composições escolhidas/montadas do serviço e desativa a do arquivo. */
    private function clearDerived(BudgetItem $service): void
    {
        BudgetComposition::where('budget_item_id', $service->id)->where('origin', '<>', 'file')->delete();
        BudgetComposition::where('budget_item_id', $service->id)->update(['active' => false]);
    }

    private function create(BudgetItem $service, string $origin, User $user, array $attributes): BudgetComposition
    {
        $composition = new BudgetComposition([
            ...$attributes, 'budget_item_id' => $service->id, 'number' => $service->number ?? '-',
            'origin' => $origin, 'active' => true, 'created_by' => $user->id,
        ]);
        $composition->budget()->associate($service->budget_id);
        $composition->save();

        return $composition;
    }

    /** Grava os insumos e o valor da composição (Σ coeficiente × preço), para ela "fechar" na destrinchagem. */
    private function fill(BudgetComposition $composition, array $lines): void
    {
        $rows = [];
        foreach (array_values($lines) as $position => $line) {
            $rows[] = [
                'organization_id' => $composition->organization_id, 'budget_composition_id' => $composition->id,
                'position' => $position + 1, 'category' => mb_substr((string) $line['category'], 0, 60) ?: null,
                'source' => $line['source'] ? mb_substr($line['source'], 0, 40) : null, 'code' => mb_substr((string) ($line['code'] ?? '') ?: '-', 0, 40),
                'description' => $line['description'], 'unit' => $line['unit'] ? mb_substr($line['unit'], 0, 20) : null,
                'coefficient' => $line['coefficient'], 'unit_price' => $line['unit_price'],
                'total' => bcround(Decimal::mul($line['coefficient'] ?? '0', $line['unit_price'] ?? '0'), 4),
            ];
        }
        BudgetCompositionItem::insert($rows);   // uma inserção para todos os insumos
        $composition->forceFill(['unit_cost' => bcround(Decimal::sum(array_column($rows, 'total')), 4)])->save();
        $composition->unsetRelation('inputs');
    }
}

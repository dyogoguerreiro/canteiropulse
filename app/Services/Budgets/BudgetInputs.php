<?php

namespace App\Services\Budgets;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Services\Budgets\Import\Cell;
use App\Support\Decimal;

/**
 * Destrincha o orçamento importado em insumos (CanteiroPulse, etapa 2).
 *
 * Para cada serviço com composição: quantidade do insumo = quantidade do serviço × coeficiente.
 * Os insumos iguais (mesma fonte, código e unidade) de todos os serviços viram uma linha só,
 * que é a base da cotação. O preço de referência é o da composição (tabela SEINFRA/SINAPI da data-base).
 *
 * Serviços em % (administração local) ficam de fora: o coeficiente deles não é quantidade de insumo.
 * Serviço cuja composição não fecha (soma dos insumos ≠ VALOR, como os transportes com fórmula de DMT)
 * entra INTEIRO como serviço a cotar, com o custo unitário sem BDI do orçamento.
 */
class BudgetInputs
{
    public const TYPES = ['material', 'labor', 'equipment', 'service'];

    /**
     * @return array{inputs: list<array>, totals: array<string, string>, direct_cost_inputs: string, direct_cost_budget: string, without_composition: list<BudgetItem>}
     */
    public function forBudget(Budget $budget): array
    {
        $budget->loadMissing('items.composition.inputs');
        $inputs = [];
        $withoutComposition = [];
        $directBudget = '0';

        foreach ($budget->items as $service) {
            if (! $service->isService() || $service->quantity === null || self::isPercent($service->unit)) {
                continue;
            }
            $directBudget = bcadd($directBudget, Decimal::mul($service->quantity, $service->unit_cost ?? '0'), 6);
            $composition = $service->composition;
            if ($composition === null || $composition->inputs->isEmpty()) {
                $withoutComposition[] = $service;

                continue;
            }
            if (! $this->closes($composition)) {
                $this->add($inputs, 'service', null, $service->source, $service->code, $service->description, $service->unit,
                    $service->unit_cost, $service->quantity, $service, true);

                continue;
            }
            foreach ($composition->inputs as $input) {
                if ($input->coefficient !== null) {
                    $this->add($inputs, self::type($input->category), $input->category, $input->source, $input->code,
                        $input->description, $input->unit, $input->unit_price, Decimal::mul($service->quantity, $input->coefficient), $service);
                }
            }
        }

        // Coeficiente zero (ex.: equipamento improdutivo sem horas) não é insumo a cotar
        $inputs = array_filter($inputs, fn ($row) => bccomp($row['quantity'], '0', 6) > 0);
        $totals = array_fill_keys(self::TYPES, '0');
        foreach ($inputs as &$row) {
            $row['total'] = Decimal::money(Decimal::mul($row['quantity'], $row['unit_price'] ?? '0'));
            $row['quantity'] = bcround($row['quantity'], 4);
            $totals[$row['type']] = bcadd($totals[$row['type']], $row['total'], 2);
        }
        unset($row);

        // Ordem: tipo (material, mão de obra, equipamento, outros) e maior valor primeiro (curva ABC)
        $order = array_flip(self::TYPES);
        usort($inputs, fn ($a, $b) => [$order[$a['type']], -1 * (float) $a['total']] <=> [$order[$b['type']], -1 * (float) $b['total']]);

        return [
            'inputs' => $inputs,
            'totals' => $totals,
            'direct_cost_inputs' => Decimal::money(Decimal::sum($totals)),
            'direct_cost_budget' => Decimal::money($directBudget),
            'without_composition' => $withoutComposition,
        ];
    }

    /** @return array<string, string> chave do insumo => "CÓDIGO – descrição (un)", do orçamento ativo da obra */
    public static function optionsFor(\App\Models\Project $project): array
    {
        $budget = $project->activeBudget()->first();

        return $budget === null ? [] : collect(app(self::class)->forBudget($budget)['inputs'])
            ->mapWithKeys(fn ($r) => [$r['key'] => trim(($r['code'] ?? '').' – '.$r['description'].' ('.$r['unit'].')', ' –')])->all();
    }

    /** Soma a quantidade na linha do insumo (mesma fonte, código e unidade) e guarda de qual serviço veio. */
    private function add(array &$inputs, string $type, ?string $category, ?string $source, ?string $code, string $description,
        ?string $unit, ?string $price, string $quantity, BudgetItem $service, bool $whole = false): void
    {
        $key = Cell::norm($source).'|'.Cell::norm($code).'|'.Cell::norm($unit).($whole ? '|serviço' : '');
        $inputs[$key] ??= [
            'key' => $key, 'type' => $type, 'category' => $category, 'source' => $source, 'code' => $code, 'description' => $description,
            'unit' => $unit, 'unit_price' => $price, 'quantity' => '0', 'whole_service' => $whole, 'services' => [],
        ];
        $inputs[$key]['quantity'] = bcadd($inputs[$key]['quantity'], $quantity, 6);
        $inputs[$key]['services'][] = ['number' => $service->number, 'description' => $service->description, 'quantity' => $quantity];
    }

    /** A composição fecha quando a soma de coeficiente × preço dá o VALOR dela (tolerância de 1% ou R$ 0,05). */
    public function closes(\App\Models\BudgetComposition $composition): bool
    {
        if ($composition->unit_cost === null) {
            return true;
        }
        $sum = '0';
        foreach ($composition->inputs as $input) {
            $sum = bcadd($sum, Decimal::mul($input->coefficient ?? '0', $input->unit_price ?? '0'), 6);
        }
        $diff = ltrim(Decimal::sub($sum, $composition->unit_cost), '-');
        $tolerance = max((float) bcmul($composition->unit_cost, '0.01', 6), 0.05);

        return bccomp($diff, number_format($tolerance, 6, '.', ''), 6) <= 0;
    }

    /** Categoria da composição ("Material", "Mão de Obra", "Equipamento"...) => tipo usado na cotação. */
    public static function type(?string $category): string
    {
        $c = Cell::norm($category);

        return match (true) {
            str_starts_with($c, 'MATERIA') => 'material',
            str_starts_with($c, 'MAO DE OBRA') || str_starts_with($c, 'MAO-DE-OBRA') => 'labor',
            str_starts_with($c, 'EQUIPAMENTO') => 'equipment',
            str_starts_with($c, 'NAO CADASTRADO') => 'material',   // insumo usado direto como serviço (emulsão, CAP)
            default => 'service',                                   // "Serviço" = composição auxiliar, cotada inteira
        };
    }

    public static function isPercent(?string $unit): bool
    {
        return trim((string) $unit) === '%';
    }
}

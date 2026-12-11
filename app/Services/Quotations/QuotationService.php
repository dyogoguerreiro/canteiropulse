<?php

namespace App\Services\Quotations;

use App\Enums\ProposalStatus;
use App\Enums\QuotationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CatalogItem;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Supplier;
use App\Models\SupplierProposal;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Support\CodeGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Regras de negócio das cotações e propostas (RF-084 a RF-101, RN-026 a RN-040). */
class QuotationService
{
    public function __construct(
        private readonly ProposalCalculator $calculator,
        private readonly CodeGenerator $codes,
        private readonly AuditLogger $audit,
        private readonly \App\Services\Budgets\InputCatalog $inputCatalog,
    ) {}

    /** CA-025: a cotação nasce "em elaboração", ligada a uma obra (RN-027). */
    public function create(Project $project, array $data, User $user): Quotation
    {
        return DB::transaction(function () use ($project, $data, $user) {
            $quotation = new Quotation($data);
            $quotation->project()->associate($project);
            $quotation->forceFill([
                'organization_id' => $project->organization_id,
                'code' => $this->codes->next(Quotation::class, 'COT', $project->organization_id),
                'created_by' => $user->id,
            ])->save();
            $this->audit->log('quotation.created', $quotation, new: $quotation->only(['code', 'project_id']), userId: $user->id);

            return $quotation;
        });
    }

    /**
     * Etapa 3: cotação gerada a partir da lista de insumos do orçamento importado.
     * Cada insumo vira um item (achado ou criado no catálogo) com a chave do insumo, para o
     * previsto × cotado × realizado. Quantidade = a do orçamento (o comprador ajusta antes de enviar).
     *
     * @param  list<array>  $rows  linhas de BudgetInputs::forBudget()
     */
    public function createFromInputs(Project $project, array $rows, array $data, User $user): Quotation
    {
        $this->ensure($rows !== [], 'quotations.needs_items');

        return DB::transaction(function () use ($project, $rows, $data, $user) {
            $quotation = $this->create($project, $data, $user);
            $position = 0;
            foreach ($rows as $row) {
                $item = $this->inputCatalog->itemFor($row);
                $quantity = bcround($row['quantity'], 4);
                if (bccomp($quantity, '0', 4) <= 0
                    || $quotation->items()->where('itemable_type', $item->kind())->where('itemable_id', $item->id)->exists()) {
                    continue;
                }
                $quotation->items()->create([
                    'itemable_type' => $item->kind(), 'itemable_id' => $item->id, 'description' => $item->description,
                    'unit_id' => $item->unit_id, 'quantity' => $quantity, 'position' => ++$position, 'budget_input_key' => $row['key'],
                ]);
            }

            return $quotation;
        });
    }

    public function update(Quotation $quotation, array $data): Quotation
    {
        $this->ensure($quotation->status->acceptsItems(), 'quotations.locked');
        $quotation->update($data);

        return $quotation;
    }

    /**
     * CA-026: adiciona material ou serviço com quantidade maior que zero (RN-029).
     * Descrição e unidade são copiadas do catálogo (RN-025).
     */
    public function addItem(Quotation $quotation, CatalogItem $catalogItem, string $quantity): QuotationItem
    {
        $this->ensure($quotation->status->acceptsItems(), 'quotations.locked');
        $this->ensure($catalogItem->is_active, 'quotations.inactive_item');
        $this->ensure(bccomp($quantity, '0', 4) > 0, 'quotations.quantity_positive');
        $duplicate = $quotation->items()->where('itemable_type', $catalogItem->kind())->where('itemable_id', $catalogItem->id)->exists();
        $this->ensure(! $duplicate, 'quotations.duplicate_item');

        return $quotation->items()->create([
            'itemable_type' => $catalogItem->kind(),
            'itemable_id' => $catalogItem->id,
            'description' => $catalogItem->description,
            'unit_id' => $catalogItem->unit_id,
            'quantity' => $quantity,
            'position' => (int) $quotation->items()->max('position') + 1,
        ]);
    }

    public function removeItem(QuotationItem $item): void
    {
        $this->ensure($item->quotation->status->acceptsItems(), 'quotations.locked');
        $item->delete();
    }

    /** RN-028: só vai para os fornecedores com pelo menos um item. */
    public function send(Quotation $quotation, User $user): Quotation
    {
        $this->ensure($quotation->status === QuotationStatus::Draft, 'quotations.invalid_transition');
        $this->ensure($quotation->items()->exists(), 'quotations.needs_items');

        return $this->transition($quotation, QuotationStatus::AwaitingProposals, $user);
    }

    /**
     * CA-027: registra a proposta de um fornecedor com os preços por item e as condições comerciais.
     * A primeira proposta coloca a cotação "em análise" (Figura 6).
     *
     * @param  array<int, string|null>  $prices  id do item da cotação => preço unitário (vazio = não cotou)
     */
    public function registerProposal(Quotation $quotation, Supplier $supplier, array $data, array $prices, User $user): SupplierProposal
    {
        $this->ensure($quotation->status->acceptsProposals(), 'quotations.not_accepting_proposals');
        $this->ensure($supplier->is_active, 'quotations.inactive_supplier');
        $exists = $quotation->proposals()->where('supplier_id', $supplier->id)->exists();
        $this->ensure(! $exists, 'quotations.proposal_exists');

        return DB::transaction(function () use ($quotation, $supplier, $data, $prices, $user) {
            $proposal = $this->storeProposal($quotation, $supplier, $data, $prices, $user, 1);
            if ($quotation->status === QuotationStatus::AwaitingProposals) {
                $this->transition($quotation, QuotationStatus::UnderAnalysis, $user);
            }

            return $proposal;
        });
    }

    /**
     * RN-038 / RN-039: mudança comercial vira nova revisão. A anterior fica no histórico como
     * "substituída", exceto a já escolhida, que mantém valores e condições originais.
     */
    public function revise(SupplierProposal $previous, array $data, array $prices, User $user): SupplierProposal
    {
        $quotation = $previous->quotation;
        $this->ensure($quotation->status->acceptsProposals(), 'quotations.not_accepting_proposals');

        return DB::transaction(function () use ($quotation, $previous, $data, $prices, $user) {
            $revision = (int) $quotation->proposals()->where('supplier_id', $previous->supplier_id)->max('revision') + 1;

            $quotation->proposals()->where('supplier_id', $previous->supplier_id)
                ->where('status', ProposalStatus::Received->value)
                ->update(['status' => ProposalStatus::Superseded->value]);

            return $this->storeProposal($quotation, $previous->supplier, $data, $prices, $user, $revision);
        });
    }

    /**
     * Monta a tela de comparação (RF-094, CA-030): itens nas linhas, propostas nas colunas.
     * Só entram na disputa da menor proposta as comparáveis (RN-034): com preço em todos os itens
     * e dentro da validade. A menor é destacada, mas não escolhida sozinha (RN-035).
     *
     * @return array{items: Collection, proposals: Collection, prices: array, comparable: array<int, bool>, lowest: list<int>, itemLowest: array<int, string>}
     */
    public function comparison(Quotation $quotation): array
    {
        $items = $quotation->items()->with('unit:id,symbol')->get();
        $proposals = $quotation->currentProposals()->with(['supplier:id,name,trade_name', 'items'])->get();

        $prices = [];
        $comparable = [];
        $itemLowest = [];
        foreach ($proposals as $proposal) {
            $prices[$proposal->id] = $proposal->items->keyBy('quotation_item_id');
            $comparable[$proposal->id] = ! $proposal->isExpired() && $items->every(fn ($i) => $prices[$proposal->id]->has($i->id));

            foreach ($prices[$proposal->id] as $itemId => $price) {
                if (! isset($itemLowest[$itemId]) || bccomp((string) $price->unit_price, $itemLowest[$itemId], 2) < 0) {
                    $itemLowest[$itemId] = (string) $price->unit_price;
                }
            }
        }

        $totals = $proposals->filter(fn ($p) => $comparable[$p->id])->mapWithKeys(fn ($p) => [$p->id => (string) $p->total])->all();

        return [
            'items' => $items,
            'proposals' => $proposals,
            'prices' => $prices,
            'comparable' => $comparable,
            'lowest' => $this->calculator->lowest($totals),
            'itemLowest' => $itemLowest,
        ];
    }

    /**
     * CA-031 / CA-032: o usuário autorizado escolhe a proposta (RN-036). Se não for a de menor
     * total, a justificativa é obrigatória (RN-037). Fica registrado quem escolheu e quando.
     */
    public function select(Quotation $quotation, SupplierProposal $proposal, ?string $justification, User $user): Quotation
    {
        $this->ensure($quotation->status === QuotationStatus::UnderAnalysis, 'quotations.invalid_transition');
        $this->ensure($proposal->quotation_id === $quotation->id && $proposal->status === ProposalStatus::Received, 'quotations.invalid_proposal');

        $comparison = $this->comparison($quotation);
        $this->ensure($comparison['comparable'][$proposal->id] ?? false, 'quotations.not_comparable');
        $isLowest = in_array($proposal->id, $comparison['lowest'], true);
        $this->ensure($isLowest || filled($justification), 'quotations.justification_required');

        return DB::transaction(function () use ($quotation, $proposal, $justification, $isLowest, $user) {
            // Trava a cotação: se duas pessoas confirmarem ao mesmo tempo, só a primeira escolhe
            $locked = Quotation::whereKey($quotation->id)->lockForUpdate()->first();
            $this->ensure($locked->status === QuotationStatus::UnderAnalysis, 'quotations.invalid_transition');

            $proposal->status = ProposalStatus::Selected;
            $proposal->save();

            $quotation->forceFill([
                'status' => QuotationStatus::Approved,
                'selected_proposal_id' => $proposal->id,
                'selection_justification' => filled($justification) ? $justification : null,
                'selected_by' => $user->id,
                'selected_at' => now(),
            ])->save();

            $this->audit->log('quotation.proposal_selected', $quotation, new: [
                'proposal_id' => $proposal->id,
                'supplier_id' => $proposal->supplier_id,
                'total' => (string) $proposal->total,
                'lowest' => $isLowest,
            ], userId: $user->id);

            return $quotation;
        });
    }

    public function close(Quotation $quotation, User $user): Quotation
    {
        $this->ensure($quotation->status === QuotationStatus::Approved, 'quotations.invalid_transition');

        return $this->transition($quotation, QuotationStatus::Closed, $user);
    }

    public function cancel(Quotation $quotation, User $user): Quotation
    {
        $this->ensure($quotation->status->canBeCancelled(), 'quotations.invalid_transition');

        return $this->transition($quotation, QuotationStatus::Cancelled, $user);
    }

    /** Grava a proposta com subtotais e total calculados no servidor, nunca vindos do formulário. */
    private function storeProposal(Quotation $quotation, Supplier $supplier, array $data, array $prices, User $user, int $revision): SupplierProposal
    {
        $items = $quotation->items()->get()->keyBy('id');
        $lines = [];
        foreach ($prices as $itemId => $price) {
            if ($price === null || $price === '' || ! $items->has((int) $itemId)) {
                continue; // item não cotado por este fornecedor, ou de outra cotação
            }
            $lines[] = [
                'quotation_item_id' => (int) $itemId,
                'unit_price' => (string) $price,
                'subtotal' => $this->calculator->subtotal((string) $items[(int) $itemId]->quantity, (string) $price), // RN-031
            ];
        }
        $this->ensure($lines !== [], 'quotations.proposal_needs_prices');

        $totals = $this->calculator->totals(array_column($lines, 'subtotal'), (string) ($data['freight'] ?? '0'), (string) ($data['discount'] ?? '0'));

        $proposal = new SupplierProposal($data);
        $proposal->supplier()->associate($supplier);
        $proposal->forceFill([
            'organization_id' => $quotation->organization_id,
            'quotation_id' => $quotation->id,
            'revision' => $revision,
            'freight' => $data['freight'] ?? '0',
            'discount' => $data['discount'] ?? '0',
            ...$totals,
            'status' => ProposalStatus::Received,
            'created_by' => $user->id,
        ])->save();
        $proposal->items()->createMany($lines);

        $this->audit->log('proposal.registered', $proposal, new: ['supplier_id' => $supplier->id, 'revision' => $revision, 'total' => $totals['total']], userId: $user->id);

        return $proposal;
    }

    private function transition(Quotation $quotation, QuotationStatus $to, User $user): Quotation
    {
        $from = $quotation->status;
        $quotation->status = $to;
        $quotation->save();
        $this->audit->log('quotation.status_changed', $quotation, ['status' => $from->value], ['status' => $to->value], $user->id);

        return $quotation;
    }

    private function ensure(bool $condition, string $messageKey): void
    {
        if (! $condition) {
            throw new BusinessRuleException(__($messageKey));
        }
    }
}

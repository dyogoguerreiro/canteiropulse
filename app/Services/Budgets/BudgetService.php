<?php

namespace App\Services\Budgets;

use App\Enums\BudgetStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\BudgetStage;
use App\Models\Project;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\Notifier;
use App\Services\Support\CodeGenerator;
use Illuminate\Support\Facades\DB;

/** Regras de negócio dos orçamentos (RF-102 a RF-115, RN-041 a RN-047). */
class BudgetService
{
    public function __construct(
        private readonly BudgetCalculator $calculator,
        private readonly CodeGenerator $codes,
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {}

    /** CA-035: o orçamento pertence a uma obra (RN-041) e começa como rascunho, versão 1. */
    public function create(Project $project, array $data, User $user): Budget
    {
        return DB::transaction(function () use ($project, $data, $user) {
            $budget = new Budget($data);
            $budget->project()->associate($project);
            $budget->forceFill([
                'organization_id' => $project->organization_id,
                'code' => $this->codes->next(Budget::class, 'ORC', $project->organization_id),
                'created_by' => $user->id,
            ])->save();
            $this->audit->log('budget.created', $budget, new: $budget->only(['code', 'project_id', 'bdi_percent']), userId: $user->id);

            return $budget;
        });
    }

    /** Descrição e BDI (RN-045): só no rascunho; o total é recalculado com o novo BDI. */
    public function update(Budget $budget, array $data, User $user): Budget
    {
        $this->ensureEditable($budget);
        $budget->fill($data);
        $changes = $budget->getDirty();
        $old = array_intersect_key($budget->getRawOriginal(), $changes);
        $this->recalculate($budget);
        if ($changes) {
            $this->audit->log('budget.updated', $budget, $old, $changes, $user->id);
        }

        return $budget;
    }

    public function addStage(Budget $budget, string $name): BudgetStage
    {
        $this->ensureEditable($budget);

        return $budget->stages()->create(['name' => $name, 'position' => (int) $budget->stages()->max('position') + 1]);
    }

    public function removeStage(BudgetStage $stage): void
    {
        $budget = $stage->budget;
        $this->ensureEditable($budget);
        DB::transaction(function () use ($stage, $budget) {
            $stage->delete(); // os itens da etapa saem juntos (FK em cascata)
            $this->recalculate($budget);
        });
    }

    /** RN-042 / RN-043: quantidade maior que zero; total = quantidade × custo unitário (CA-036). */
    public function addItem(Budget $budget, array $data): BudgetItem
    {
        $this->ensureEditable($budget);
        $this->ensure(bccomp((string) $data['quantity'], '0', 4) > 0, 'budgets.quantity_positive');
        $this->ensure($budget->stages()->whereKey($data['budget_stage_id'])->exists(), 'budgets.invalid_stage');

        return DB::transaction(function () use ($budget, $data) {
            $item = new BudgetItem($data);
            $item->budget()->associate($budget);
            $item->total = $this->calculator->itemTotal((string) $data['quantity'], (string) $data['unit_cost']);
            $item->save();
            $this->recalculate($budget);

            return $item;
        });
    }

    public function removeItem(BudgetItem $item): void
    {
        $budget = $item->budget;
        $this->ensureEditable($budget);
        DB::transaction(function () use ($item, $budget) {
            $item->delete();
            $this->recalculate($budget);
        });
    }

    /**
     * Aprova a versão. A versão aprovada anterior do mesmo orçamento passa a "substituída",
     * mas continua disponível para consulta (RN-047, CA-039).
     */
    public function approve(Budget $budget, User $user): Budget
    {
        $this->ensureEditable($budget);
        $this->ensure($budget->items()->exists(), 'budgets.needs_items');

        return DB::transaction(function () use ($budget, $user) {
            Budget::where('code', $budget->code)->where('status', BudgetStatus::Approved->value)
                ->update(['status' => BudgetStatus::Superseded->value]);

            $budget->forceFill(['status' => BudgetStatus::Approved, 'approved_by' => $user->id, 'approved_at' => now()])->save();
            $this->audit->log('budget.approved', $budget, new: ['version' => $budget->version, 'total' => (string) $budget->total], userId: $user->id);
            $this->notifier->budgetApproved($budget, $user);

            return $budget;
        });
    }

    /**
     * RN-047: orçamento aprovado não é editado; a revisão copia etapas e itens para a versão seguinte,
     * em rascunho. Só se revisa a versão mais nova, e só pode haver um rascunho por vez.
     */
    public function revise(Budget $budget, User $user): Budget
    {
        $this->ensure($budget->status === BudgetStatus::Approved, 'budgets.revise_only_approved');
        $latest = (int) Budget::where('code', $budget->code)->max('version');
        $this->ensure($budget->version === $latest, 'budgets.revise_only_latest');

        return DB::transaction(function () use ($budget, $user, $latest) {
            $copy = $budget->replicate(['status', 'approved_by', 'approved_at', 'created_by']);
            $copy->forceFill([
                'version' => $latest + 1,
                'parent_budget_id' => $budget->id,
                'status' => BudgetStatus::Draft,
                'created_by' => $user->id,
            ])->save();

            foreach ($budget->stages()->with('items')->get() as $stage) {
                $newStage = $copy->stages()->create($stage->only(['name', 'position']));
                foreach ($stage->items as $item) {
                    $newItem = $item->replicate(['budget_id', 'budget_stage_id']);
                    $newItem->budget()->associate($copy);
                    $newItem->budget_stage_id = $newStage->id;
                    $newItem->save();
                }
            }
            $this->audit->log('budget.revised', $copy, new: ['from_version' => $budget->version, 'version' => $copy->version], userId: $user->id);

            return $copy;
        });
    }

    /** Recalcula custo direto, BDI e total a partir dos itens gravados (CA-037, CA-038). */
    public function recalculate(Budget $budget): Budget
    {
        $itemTotals = $budget->items()->pluck('total')->map(fn ($t) => (string) $t);
        $totals = $this->calculator->totals($itemTotals, (string) $budget->bdi_percent);
        $budget->forceFill(['direct_cost' => $totals['direct_cost'], 'total' => $totals['total']])->save();

        return $budget;
    }

    private function ensureEditable(Budget $budget): void
    {
        $this->ensure($budget->isEditable(), 'budgets.locked');
    }

    private function ensure(bool $condition, string $messageKey): void
    {
        if (! $condition) {
            throw new BusinessRuleException(__($messageKey));
        }
    }
}

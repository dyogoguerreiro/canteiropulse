<?php

namespace App\Services\Budgets;

use App\Models\Expense;
use App\Models\Project;
use App\Models\User;
use App\Services\Attachments\AttachmentService;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Despesas realizadas da obra (RF-111, RN-046), com comprovante opcional. */
class ExpenseService
{
    public function __construct(
        private readonly AttachmentService $attachments,
        private readonly AuditLogger $audit,
    ) {}

    public function create(Project $project, array $data, User $user, ?UploadedFile $receipt = null): Expense
    {
        return DB::transaction(function () use ($project, $data, $user, $receipt) {
            $expense = new Expense($data);
            $expense->project()->associate($project);
            $expense->forceFill(['organization_id' => $project->organization_id, 'created_by' => $user->id])->save();
            if ($receipt) {
                $this->attachments->store($expense, $receipt, $user->id);
            }
            $this->audit->log('expense.created', $expense, new: $expense->only(['description', 'amount', 'cost_type']), userId: $user->id);

            return $expense;
        });
    }

    public function delete(Expense $expense, User $user): void
    {
        DB::transaction(function () use ($expense, $user) {
            foreach ($expense->attachments as $attachment) {
                $this->attachments->delete($attachment);
            }
            $this->audit->log('expense.deleted', $expense, old: $expense->only(['description', 'amount', 'cost_type']), userId: $user->id);
            $expense->delete();
        });
    }
}

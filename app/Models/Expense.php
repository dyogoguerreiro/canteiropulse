<?php

namespace App\Models;

use App\Enums\CostType;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Custo realizado na obra (Apêndice E, Quadro 50). Fica separado do previsto e do cotado (RN-046). */
class Expense extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['budget_item_id', 'supplier_id', 'cost_type', 'description', 'amount', 'expense_date', 'document_number'];

    protected function casts(): array
    {
        return ['cost_type' => CostType::class, 'amount' => 'decimal:2', 'expense_date' => 'immutable_date'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function budgetItem(): BelongsTo
    {
        return $this->belongsTo(BudgetItem::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /** Comprovante (nota fiscal, recibo) na tabela polimórfica de anexos. */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }
}

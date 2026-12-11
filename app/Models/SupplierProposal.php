<?php

namespace App\Models;

use App\Enums\ProposalStatus;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Proposta de um fornecedor para uma cotação (Apêndice E, Quadro 47).
 * Depois de gravada não é editada: mudança comercial vira nova revisão (RN-038, RN-039).
 */
class SupplierProposal extends Model
{
    use BelongsToOrganization;

    // Totais, revisão e situação são calculados pelo QuotationService (RN-031 a RN-033)
    protected $fillable = ['supplier_id', 'freight', 'discount', 'delivery_days', 'payment_terms', 'valid_until', 'notes'];

    protected $attributes = ['status' => 'received', 'revision' => 1];

    protected function casts(): array
    {
        return [
            'status' => ProposalStatus::class,
            'items_total' => 'decimal:2',
            'freight' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'valid_until' => 'immutable_date',
        ];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProposalItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->isPast() && ! $this->valid_until->isToday();
    }
}

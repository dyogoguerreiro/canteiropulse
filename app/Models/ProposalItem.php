<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Preço de um item numa proposta (Apêndice E, Quadro 48). O subtotal é calculado (RN-031). */
class ProposalItem extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $fillable = ['quotation_item_id', 'unit_price', 'subtotal'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(SupplierProposal::class, 'supplier_proposal_id');
    }

    public function quotationItem(): BelongsTo
    {
        return $this->belongsTo(QuotationItem::class);
    }
}

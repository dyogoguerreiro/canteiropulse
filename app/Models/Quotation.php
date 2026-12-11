<?php

namespace App\Models;

use App\Enums\ProposalStatus;
use App\Enums\QuotationStatus;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Cotação de preços de uma obra (RF-084 a RF-101, RN-027 a RN-040). */
class Quotation extends Model
{
    use BelongsToOrganization;

    // code, status e os campos da seleção só mudam pelo QuotationService
    protected $fillable = ['project_id', 'description', 'quotation_date', 'deadline'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'quotation_date' => 'immutable_date',
            'deadline' => 'immutable_date',
            'selected_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('position')->orderBy('id');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(SupplierProposal::class)->orderBy('supplier_id')->orderBy('revision');
    }

    /** Propostas em vigor: a última revisão de cada fornecedor e a escolhida (que nunca é substituída). */
    public function currentProposals(): HasMany
    {
        return $this->proposals()->where('status', '<>', ProposalStatus::Superseded->value);
    }

    public function selectedProposal(): BelongsTo
    {
        return $this->belongsTo(SupplierProposal::class, 'selected_proposal_id');
    }

    public function selector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selected_by')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('project', fn ($p) => $p->visibleTo($user));
    }
}

<?php

namespace App\Models;

use App\Enums\BudgetStatus;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Uma versão do orçamento da obra (RF-102 a RF-115). Todas as versões têm o mesmo código;
 * a aprovada não é editada: uma revisão cria a versão seguinte e preserva a anterior (RN-047, CA-039).
 */
class Budget extends Model
{
    use BelongsToOrganization;

    // code, version, status, totais e aprovação só mudam pelo BudgetService
    protected $fillable = ['project_id', 'description', 'bdi_percent'];

    protected $attributes = ['status' => 'draft', 'version' => 1, 'bdi_percent' => '0.00', 'direct_cost' => '0.00', 'total' => '0.00'];

    protected function casts(): array
    {
        return [
            'status' => BudgetStatus::class,
            'bdi_percent' => 'decimal:2',
            'direct_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function stages(): HasMany
    {
        return $this->hasMany(BudgetStage::class)->orderBy('position')->orderBy('id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BudgetItem::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_budget_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    /** Todas as versões deste orçamento (mesmo código), da mais nova para a mais antiga. */
    public function versions(): HasMany
    {
        return $this->hasMany(self::class, 'code', 'code')->orderByDesc('version');
    }

    public function isEditable(): bool
    {
        return $this->status === BudgetStatus::Draft;
    }

    public function bdiAmount(): string
    {
        return bcsub((string) $this->total, (string) $this->direct_cost, 2);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('project', fn ($p) => $p->visibleTo($user));
    }
}

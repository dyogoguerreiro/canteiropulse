<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Obra: o centro do sistema (TCC 4.3). Atividades, pendências e anexos pertencem sempre a uma obra. */
class Project extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'client_name', 'client_document', 'client_phone', 'address', 'city', 'state',
        'technical_manager_id', 'start_date', 'expected_end_date', 'estimated_value', 'description', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'start_date' => 'immutable_date',
            'expected_end_date' => 'immutable_date',
            'estimated_value' => 'decimal:2', // string: cálculos com bcmath, nunca float
            'archived_at' => 'datetime',
        ];
    }

    public function technicalManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technical_manager_id')->withTrashed();
    }

    /** Equipe da obra (RF-033 a RF-035). */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->withPivot(['role_in_project', 'organization_id'])
            ->withTimestamps()
            ->orderBy('users.name');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    /** Orçamentos importados (revisões); o vigente é o "active". */
    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function activeBudget(): HasOne
    {
        return $this->hasOne(Budget::class)->where('status', 'active');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    /** Obras que o usuário pode ver: todas, ou só as da equipe dele (permissão parcial do colaborador). */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->can('projects.view')
            ? $query
            : $query->whereHas('members', fn ($q) => $q->whereKey($user->id));
    }

    /** Pesquisa por nome ou código (RF-022). O termo vai como parâmetro, nunca concatenado no SQL. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q->whereLike('name', $like)->orWhereLike('code', $like));
    }

    /** Percentual médio de avanço das atividades não canceladas (Quadro 8 do TCC). */
    public function averageProgress(): float
    {
        return (float) $this->activities()->where('status', '!=', 'cancelled')->avg('progress');
    }

    public function baselines(): HasMany
    {
        return $this->hasMany(ScheduleBaseline::class)->orderByDesc('number');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class)->orderByDesc('number');
    }

    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class)->orderByDesc('log_date');
    }
}

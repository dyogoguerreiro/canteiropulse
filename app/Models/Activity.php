<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Atividade ou serviço de uma obra (ERS 2.5). */
class Activity extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'project_id', 'name', 'stage', 'description', 'notes', 'responsible_id',
        'start_date', 'due_date', 'progress', 'status',
    ];

    protected $attributes = ['progress' => 0, 'status' => 'not_started'];

    protected function casts(): array
    {
        return [
            'status' => ActivityStatus::class,
            'start_date' => 'immutable_date',
            'due_date' => 'immutable_date',
            'progress' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id')->withTrashed();
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ActivityUpdate::class)->latest('created_at')->latest('id');
    }

    /**
     * RN-016 / CA-016: atrasada = prazo anterior a hoje e situação diferente de concluída ou cancelada.
     * É calculado, não é uma situação gravada (ERS 2.5).
     */
    public function isLate(?CarbonImmutable $today = null): bool
    {
        $today ??= CarbonImmutable::today();

        return $this->due_date !== null
            && $this->due_date->lt($today)
            && ! $this->status->isClosed();
    }

    /** A mesma regra do isLate(), feita no banco para filtros e contagens. */
    public function scopeLate(Builder $query, ?CarbonImmutable $today = null): Builder
    {
        return $query->whereNotNull('due_date')
            ->whereDate('due_date', '<', ($today ?? CarbonImmutable::today())->toDateString())
            ->whereNotIn('status', [ActivityStatus::Completed->value, ActivityStatus::Cancelled->value]);
    }

    /** Atividades que o usuário pode ver: todas, ou só as atribuídas a ele (colaborador). */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->can('activities.view') ? $query : $query->where('responsible_id', $user->id);
    }
}

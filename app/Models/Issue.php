<?php

namespace App\Models;

use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Pendência ou ocorrência registrada na obra (ERS 2.6). */
class Issue extends Model
{
    use BelongsToOrganization, HasFactory;

    // status, resolution, resolved_* e created_by só mudam pelo IssueService (RN-021, RN-022)
    protected $fillable = ['project_id', 'title', 'description', 'location', 'category', 'priority', 'responsible_id', 'due_date'];

    protected $attributes = ['status' => 'open', 'priority' => 'medium'];

    protected function casts(): array
    {
        return [
            'status' => IssueStatus::class,
            'priority' => IssuePriority::class,
            'due_date' => 'immutable_date',
            'resolved_at' => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by')->withTrashed();
    }

    public function updates(): HasMany
    {
        return $this->hasMany(IssueUpdate::class)->latest('created_at')->latest('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }

    /** Prazo vencido e ainda não encerrada. */
    public function isOverdue(): bool
    {
        return $this->due_date !== null && $this->due_date->isPast() && ! $this->due_date->isToday() && ! $this->status->isClosed();
    }

    /** Pendências que o usuário pode ver: todas, ou só as que registrou ou que estão com ele (colaborador). */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->can('issues.view')
            ? $query
            // Mesma regra da IssuePolicy: o responsável sempre; quem registrou, se ainda vê a obra
            : $query->where(fn ($q) => $q->where('responsible_id', $user->id)
                ->orWhere(fn ($w) => $w->where('created_by', $user->id)->whereHas('project', fn ($p) => $p->visibleTo($user))));
    }
}

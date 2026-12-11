<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Boletim de medição (etapa 6): % acumulado de cada atividade no período; aprovado fica travado. */
class Measurement extends Model
{
    use BelongsToOrganization;

    public const DRAFT = 'draft';

    public const APPROVED = 'approved';

    protected $fillable = ['period_start', 'period_end', 'notes'];

    protected $attributes = ['status' => self::DRAFT];

    protected function casts(): array
    {
        return ['period_start' => 'immutable_date', 'period_end' => 'immutable_date', 'approved_at' => 'immutable_datetime', 'total' => 'decimal:2'];
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(MeasurementItem::class)->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }
}

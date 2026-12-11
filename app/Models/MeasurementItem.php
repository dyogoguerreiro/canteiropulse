<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Linha do boletim: atividade, % anterior, % acumulado e valor medido no período. */
class MeasurementItem extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $fillable = ['activity_id', 'planned_value', 'previous_percent', 'accumulated_percent', 'amount'];

    protected function casts(): array
    {
        return ['planned_value' => 'decimal:2', 'previous_percent' => 'decimal:2', 'accumulated_percent' => 'decimal:2', 'amount' => 'decimal:2'];
    }

    public function measurement(): BelongsTo
    {
        return $this->belongsTo(Measurement::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }
}

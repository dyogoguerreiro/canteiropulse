<?php

namespace App\Models;

use App\Enums\CostType;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Item previsto do orçamento (RN-042 a RN-044). O total é calculado pelo BudgetService. */
class BudgetItem extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['budget_stage_id', 'cost_type', 'itemable_type', 'itemable_id', 'description', 'unit_id', 'quantity', 'unit_cost'];

    protected function casts(): array
    {
        return [
            'cost_type' => CostType::class,
            'quantity' => 'decimal:4',
            'unit_cost' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(BudgetStage::class, 'budget_stage_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** Material ou serviço do catálogo, quando o item veio de lá (usado na comparação, RN-048). */
    public function itemable(): MorphTo
    {
        return $this->morphTo();
    }
}

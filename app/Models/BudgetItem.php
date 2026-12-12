<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Linha da estrutura do orçamento (EAP): 1 = etapa, 2 = subetapa, 3 = serviço. */
class BudgetItem extends Model
{
    use BelongsToOrganization;

    public const STAGE = 1;

    public const SUBSTAGE = 2;

    public const SERVICE = 3;

    public $timestamps = false;

    protected $fillable = ['parent_id', 'position', 'level', 'number', 'source', 'code', 'description', 'unit',
        'quantity', 'unit_cost', 'unit_price', 'total', 'excel_row'];

    protected function casts(): array
    {
        return ['level' => 'integer', 'quantity' => 'string', 'unit_cost' => 'string', 'unit_price' => 'string', 'total' => 'string'];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function composition(): HasOne
    {
        // Etapa 9: o serviço pode ter a do arquivo guardada (inativa) e uma escolhida/ajustada ativa
        return $this->hasOne(BudgetComposition::class)->where('active', true);
    }

    public function isService(): bool
    {
        return $this->level === self::SERVICE;
    }
}

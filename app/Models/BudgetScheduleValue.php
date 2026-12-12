<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/** Valor de uma etapa num período do cronograma do engenheiro (período 1 = primeiros 30 dias). */
class BudgetScheduleValue extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $fillable = ['period', 'percent', 'value'];

    protected function casts(): array
    {
        return ['percent' => 'string', 'value' => 'string'];
    }
}

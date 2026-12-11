<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Linha de base do cronograma (etapa 5): foto das datas e valores das atividades num momento. */
class ScheduleBaseline extends Model
{
    use BelongsToOrganization;

    public const UPDATED_AT = null;

    protected $fillable = ['number', 'name', 'activities', 'total_value'];

    protected function casts(): array
    {
        return ['activities' => 'array', 'total_value' => 'decimal:2'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /** @return array<int, array{start: string, due: string, value: ?string}> id da atividade => datas */
    public function byActivity(): array
    {
        return collect($this->activities)->keyBy('id')->all();
    }
}

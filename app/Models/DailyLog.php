<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Diário de obra / RDO (etapa 7): clima, efetivo, equipamentos, serviços do dia, ocorrências e fotos. */
class DailyLog extends Model
{
    use BelongsToOrganization;

    public const WEATHER = ['sunny', 'cloudy', 'rain', 'heavy_rain'];

    protected $fillable = ['log_date', 'weather_morning', 'weather_afternoon', 'workable', 'workforce', 'equipment', 'services_done', 'occurrences'];

    protected function casts(): array
    {
        return ['log_date' => 'immutable_date', 'workable' => 'boolean', 'workforce' => 'array', 'equipment' => 'array'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest('id');
    }

    public function workforceTotal(): int
    {
        return (int) collect($this->workforce)->sum('count');
    }
}

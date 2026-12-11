<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Uma linha do histórico da atividade, com o antes e o depois (RF-043, RF-047, RN-017). */
class ActivityUpdate extends Model
{
    use BelongsToOrganization;

    public const UPDATED_AT = null;

    protected $fillable = ['activity_id', 'user_id', 'progress_before', 'progress_after', 'status_before', 'status_after', 'comment'];

    protected function casts(): array
    {
        return [
            'status_before' => ActivityStatus::class,
            'status_after' => ActivityStatus::class,
            'progress_before' => 'decimal:2',
            'progress_after' => 'decimal:2',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}

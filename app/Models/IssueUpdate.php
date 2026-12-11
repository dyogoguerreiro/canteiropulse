<?php

namespace App\Models;

use App\Enums\IssueStatus;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Histórico da pendência: quem mudou a situação e quando (RN-022, CA-020). */
class IssueUpdate extends Model
{
    use BelongsToOrganization;

    public const UPDATED_AT = null;

    protected $fillable = ['issue_id', 'user_id', 'status_before', 'status_after', 'comment'];

    protected function casts(): array
    {
        return ['status_before' => IssueStatus::class, 'status_after' => IssueStatus::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}

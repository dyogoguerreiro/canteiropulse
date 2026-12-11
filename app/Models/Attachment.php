<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Arquivo anexado a uma obra, atualização de atividade ou pendência (RN-052). Criado só pelo AttachmentService. */
class Attachment extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['path', 'original_name', 'mime', 'size', 'uploaded_by'];

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}

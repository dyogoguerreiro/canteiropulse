<?php

namespace App\Services\Attachments;

use App\Models\Attachment;
use App\Services\Audit\AuditLogger;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Guarda e remove anexos com segurança (RN-052 a RN-054, OWASP A04/A08, LGPD):
 * - confere o tipo REAL do arquivo pelo conteúdo (um .php renomeado para .jpg é recusado);
 * - limita a 10 MB;
 * - grava com nome UUID em storage/app/private, fora da pasta pública, sem nunca executar;
 * - reprocessa imagens, o que apaga os metadados EXIF (inclusive a localização GPS da foto).
 */
class AttachmentService
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    /** Tipo real => extensão gravada. */
    public const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    /** Regras de validação usadas nos Form Requests (extensão e tipo real). */
    public const RULES = ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf'];

    public function __construct(
        private readonly CurrentOrganization $current,
        private readonly AuditLogger $audit,
    ) {}

    public function store(Model $owner, UploadedFile $file, int $userId): Attachment
    {
        $raw = $this->read($file);
        $mime = $this->realMime($raw);
        if (! isset(self::ALLOWED[$mime]) || strlen($raw) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['files' => __('attachments.invalid')]);
        }

        $contents = str_starts_with($mime, 'image/') ? $this->reencodeImage($raw, $mime) : $raw;
        if ($mime === 'application/pdf' && ! str_starts_with($contents, '%PDF-')) {
            throw ValidationException::withMessages(['files' => __('attachments.invalid')]);
        }

        $path = 'organizations/'.$this->current->id().'/'.Str::uuid().'.'.self::ALLOWED[$mime];
        Storage::disk(config('filesystems.files'))->put($path, $contents);

        /** @var Attachment $attachment */
        $attachment = $owner->attachments()->create([
            'path' => $path,
            'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
            'mime' => $mime,
            'size' => strlen($contents),
            'uploaded_by' => $userId,
        ]);

        $this->audit->log('attachment.uploaded', $attachment, new: ['owner' => $owner->getMorphClass().'#'.$owner->getKey(), 'name' => $attachment->original_name]);

        return $attachment;
    }

    /** @param array<UploadedFile>|null $files */
    public function storeMany(Model $owner, ?array $files, int $userId): void
    {
        foreach ($files ?? [] as $file) {
            $this->store($owner, $file, $userId);
        }
    }

    public function delete(Attachment $attachment): void
    {
        Storage::disk(config('filesystems.files'))->delete($attachment->path);
        $attachment->delete();
        $this->audit->log('attachment.deleted', $attachment, old: ['name' => $attachment->original_name]);
    }

    /** Imagem tratada para o logotipo da empresa: mesmo reprocessamento, sem registro na tabela. */
    public function storeImage(UploadedFile $file, string $directory): string
    {
        $raw = $this->read($file, 'logo');
        $mime = $this->realMime($raw);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || strlen($raw) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['logo' => __('attachments.invalid')]);
        }
        $path = $directory.'/'.Str::uuid().'.'.self::ALLOWED[$mime];
        Storage::disk(config('filesystems.files'))->put($path, $this->reencodeImage($raw, $mime));

        return $path;
    }

    /** Lê o arquivo enviado uma única vez; tudo o que vem depois trabalha sobre estes bytes. */
    private function read(UploadedFile $file, string $field = 'files'): string
    {
        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false || $raw === '') {
            throw ValidationException::withMessages([$field => __('attachments.invalid')]);
        }

        return $raw;
    }

    /** Tipo descoberto pelo conteúdo (finfo), e não pelo nome ou pelo que o navegador declarou. */
    private function realMime(string $raw): string
    {
        return (string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($raw);
    }

    /** Decodifica e grava de novo a imagem: só os pixels sobrevivem (EXIF/GPS e conteúdo escondido somem). */
    private function reencodeImage(string $raw, string $mime): string
    {
        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            throw ValidationException::withMessages(['files' => __('attachments.invalid')]);
        }

        ob_start();
        match ($mime) {
            'image/png' => imagepng($image, null, 6),
            'image/webp' => imagewebp($image, null, 85),
            default => imagejpeg($image, null, 85),
        };
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}

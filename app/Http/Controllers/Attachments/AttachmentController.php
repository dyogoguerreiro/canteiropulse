<?php

namespace App\Http\Controllers\Attachments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attachments\AttachmentRequest;
use App\Models\Attachment;
use App\Models\Issue;
use App\Models\Project;
use App\Services\Attachments\AttachmentService;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Anexos privados: só saem por esta rota, depois da Policy (RN-054).
 * O ID de outra empresa nem é encontrado (filtro global por empresa no route binding => 404).
 */
class AttachmentController extends Controller
{
    public function __construct(private readonly AttachmentService $attachments) {}

    public function storeForProject(AttachmentRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('attach', $project);
        $this->attachments->storeMany($project, $request->file('files'), $request->user()->id);

        return redirect()->route('projects.show', [$project, 'tab' => 'files'])->with('success', __('attachments.uploaded'));
    }

    public function storeForIssue(AttachmentRequest $request, Issue $issue): RedirectResponse
    {
        $this->authorize('attach', $issue);
        $this->attachments->storeMany($issue, $request->file('files'), $request->user()->id);

        return redirect()->route('issues.show', $issue)->with('success', __('attachments.uploaded'));
    }

    /** Exibe imagens no navegador e baixa PDFs; nunca com o tipo informado pelo usuário. */
    public function show(Attachment $attachment, AuditLogger $audit): StreamedResponse
    {
        $this->authorize('view', $attachment);
        abort_unless(Storage::disk(config('filesystems.files'))->exists($attachment->path), 404);

        if (! $attachment->isImage()) {
            $audit->log('attachment.downloaded', $attachment);
        }

        $disposition = $attachment->isImage() ? 'inline' : 'attachment';

        return Storage::disk(config('filesystems.files'))->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=600',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ], $disposition);
    }

    public function destroy(Attachment $attachment): RedirectResponse
    {
        $this->authorize('delete', $attachment);
        $this->attachments->delete($attachment);

        return back()->with('success', __('attachments.deleted'));
    }
}

<?php

namespace App\Http\Controllers\Settings;

use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\OrganizationSettingsRequest;
use App\Models\AuditLog;
use App\Services\Attachments\AttachmentService;
use App\Services\Audit\AuditLogger;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Configurações da empresa: dados, preferências, papéis e auditoria (RF-008, RF-137 a RF-139, RF-145). */
class SettingsController extends Controller
{
    public function __construct(private readonly CurrentOrganization $current) {}

    public function index(): View
    {
        $organization = $this->current->get();
        $this->authorize('manageSettings', $organization);

        return view('settings.index', ['organization' => $organization]);
    }

    public function update(OrganizationSettingsRequest $request, AttachmentService $attachments, AuditLogger $audit): RedirectResponse
    {
        $organization = $this->current->get();
        $this->authorize('manageSettings', $organization);
        $data = $request->validated();

        $settings = [...($organization->settings ?? []), ...array_intersect_key($data, array_flip(['locale', 'currency', 'theme']))];
        if ($request->hasFile('logo')) {
            $old = $settings['logo'] ?? null;
            $settings['logo'] = $attachments->storeImage($request->file('logo'), 'organizations/'.$organization->id.'/logo');
            if ($old) {
                Storage::disk(config('filesystems.files'))->delete($old);
            }
        }

        $organization->fill([...array_diff_key($data, array_flip(['locale', 'currency', 'theme', 'logo'])), 'settings' => $settings]);
        $changes = $organization->getDirty();
        $old = array_intersect_key($organization->getRawOriginal(), $changes);
        $organization->save();
        if ($changes) {
            $audit->log('organization.updated', $organization, $old, $changes);
        }

        return redirect()->route('settings.index')->with('success', __('settings.saved'));
    }

    /** Logotipo privado, servido só para quem é da empresa. */
    public function logo(): StreamedResponse
    {
        $path = $this->current->get()->setting('logo');
        abort_unless($path && Storage::disk(config('filesystems.files'))->exists($path), 404);

        return Storage::disk(config('filesystems.files'))->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=3600']);
    }

    /** RF-137: matriz de permissões de cada papel. */
    public function roles(): View
    {
        $this->authorize('manageSettings', $this->current->get());

        return view('settings.roles', [
            'roles' => OrganizationRole::cases(),
            'modules' => OrganizationRole::MODULES,
            'partial' => OrganizationRole::PARTIAL,
        ]);
    }

    /** RF-139: registro de auditoria da empresa, com filtros. */
    public function audit(Request $request): View
    {
        $organization = $this->current->get();
        $this->authorize('manageSettings', $organization);

        $logs = AuditLog::query()
            ->where('organization_id', $organization->id)
            ->when($request->query('action'), fn ($q, $action) => $q->where('action', 'like', addcslashes($action, '%_\\').'%'))
            ->when($request->integer('user'), fn ($q, $id) => $q->where('user_id', $id))
            ->with('user:id,name')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('settings.audit', [
            'logs' => $logs,
            'users' => $organization->users()->orderBy('users.name')->get(['users.id', 'users.name']),
        ]);
    }
}

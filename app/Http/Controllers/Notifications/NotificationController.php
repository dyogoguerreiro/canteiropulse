<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Área de notificações (ERS 10.1): só as do próprio usuário e da empresa atual (RN-001). */
class NotificationController extends Controller
{
    public function __construct(private readonly CurrentOrganization $current) {}

    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $this->inbox($request)->latest()->paginate(20),
        ]);
    }

    /** Marca como lida e abre o registro avisado. */
    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $this->inbox($request)->findOrFail($id);
        $notification->markAsRead();
        $url = (string) ($notification->data['url'] ?? '');

        // Só caminhos internos: evita redirecionamento aberto mesmo se o dado for adulterado
        return str_starts_with($url, '/') && ! str_starts_with($url, '//')
            ? redirect($url)
            : redirect()->route('notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->inbox($request)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', __('notifications.all_read'));
    }

    private function inbox(Request $request)
    {
        return $request->user()->notifications()->where('organization_id', $this->current->id());
    }
}

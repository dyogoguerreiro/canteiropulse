<?php

namespace App\Http\Middleware;

use App\Services\Organizations\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Define a empresa atual da sessão (TCC 4.2, passo "Middleware").
 * Só aceita empresas com vínculo ativo (RN-002). Sem nenhum vínculo ativo, o acesso é negado (CA-008).
 */
class SetCurrentOrganization
{
    public function __construct(private readonly CurrentOrganization $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $organizations = $user->activeOrganizations()->get();
        $chosenId = $request->session()->get(CurrentOrganization::SESSION_KEY);
        $organization = $organizations->firstWhere('id', $chosenId) ?? $organizations->first();

        if (! $organization) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('auth_pages.no_organization')]);
        }

        $request->session()->put(CurrentOrganization::SESSION_KEY, $organization->id);
        $this->current->set($organization, $user);

        // Disponível para o cabeçalho (seletor de empresa)
        view()->share('userOrganizations', $organizations);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usuário desativado perde o acesso já na próxima requisição, mesmo com a sessão aberta
 * (RF-009, CA-003, OWASP A01/A07).
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Usuário excluído logicamente nem chega aqui: o filtro do SoftDeletes o esconde do login
        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('auth_pages.inactive')]);
        }

        return $next($request);
    }
}

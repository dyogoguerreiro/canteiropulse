<?php

namespace App\Http\Middleware;

use App\Services\Organizations\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica o idioma da interface a cada requisição (RF-145).
 * Prioridade: preferência do usuário > padrão da empresa > escolha da sessão (visitante) > padrão do sistema.
 */
class SetLocale
{
    public function __construct(private readonly CurrentOrganization $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $candidates = [
            $request->user()?->locale,
            $this->current->get()?->setting('locale'),
            $request->session()->get('locale'),
        ];

        $available = array_keys(config('app.available_locales'));
        $locale = collect($candidates)->first(fn ($l) => in_array($l, $available, true)) ?? config('app.locale');

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}

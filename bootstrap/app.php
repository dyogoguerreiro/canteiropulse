<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCurrentOrganization;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Listeners registrados de forma explícita no AppServiceProvider (evita registro em dobro)
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        // Cabeçalhos de segurança em todas as respostas (OWASP A05)
        $middleware->append(SecurityHeaders::class);

        // Render entrega a requisição por um proxy com HTTPS: confiar nele para gerar URLs https e o IP real
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '127.0.0.1'));

        // Agendador externo (GitHub Actions) chama esta rota com token, sem sessão nem CSRF
        $middleware->validateCsrfTokens(except: ['cron/daily']);

        // Ordem: usuário ativo -> empresa atual -> idioma (o idioma pode depender da empresa)
        $middleware->web(append: [
            EnsureUserIsActive::class,
            SetCurrentOrganization::class,
            SetLocale::class,
        ]);

        // A empresa atual precisa existir antes de resolver os IDs da URL (route model binding),
        // para o filtro por empresa valer também nesses registros (CA-006)
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureUserIsActive::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, SetCurrentOrganization::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Regra de negócio violada: volta ao formulário com um aviso, sem página de erro
        $exceptions->render(function (BusinessRuleException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();

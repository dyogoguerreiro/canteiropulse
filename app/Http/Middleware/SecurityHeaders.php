<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeçalhos de segurança do navegador (OWASP A02/A05, docs/SEGURANCA.md).
 * O CSP usa nonce: só rodam scripts e estilos gerados pelo próprio sistema, sem 'unsafe-inline' e sem CDN.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // O Vite coloca este nonce nas tags <script> e <link> que gera
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->csp($nonce));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (app()->isProduction() || $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function csp(string $nonce): string
    {
        $self = "'self'";
        // Em desenvolvimento com "npm run dev", os arquivos vêm do servidor do Vite
        $dev = Vite::isRunningHot() ? ' '.rtrim(file_get_contents(public_path('hot')), "/\n") : '';
        $devWs = $dev ? ' '.str_replace(['http://', 'https://'], ['ws://', 'wss://'], trim($dev)) : '';

        return implode('; ', [
            "default-src $self",
            "script-src $self 'nonce-$nonce'$dev",
            "style-src $self 'nonce-$nonce'$dev",
            "img-src $self data: blob:",
            "font-src $self$dev",
            "connect-src $self$dev$devWs",
            "object-src 'none'",
            "base-uri $self",
            "form-action $self",
            "frame-ancestors 'none'",
        ]);
    }
}

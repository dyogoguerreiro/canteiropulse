<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

// OWASP A02/A05: cabeçalhos de segurança e CSRF (SEG-02)

test('SEG cabeçalhos de segurança estão presentes em todas as respostas', function (string $uri) {
    $response = $this->get($uri);

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy');

    $csp = $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]+'/")
        ->not->toContain('unsafe-inline')
        ->not->toContain('unsafe-eval');
})->with(['/login', '/register', '/rota-que-nao-existe']);

test('SEG o nonce do CSP é aplicado aos scripts gerados pelo Vite', function () {
    $response = $this->get('/login');
    preg_match("/'nonce-([A-Za-z0-9]+)'/", $response->headers->get('Content-Security-Policy'), $match);

    $response->assertSee('nonce="'.$match[1].'"', false);
});

test('SEG-02 formulário enviado sem token CSRF é rejeitado', function () {
    // Nos testes o Laravel desliga o CSRF; aqui ele é religado para verificar a proteção real
    $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });

    [, $user] = organizationWithUser();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(419);
    $this->assertGuest();
});

test('SEG página de erro não mostra detalhes técnicos', function () {
    $this->get('/rota-que-nao-existe')->assertNotFound()
        ->assertDontSee('Stack trace')
        ->assertDontSee('vendor/laravel');
});

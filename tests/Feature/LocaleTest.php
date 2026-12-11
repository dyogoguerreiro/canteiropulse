<?php

// RF-145: idioma da interface, com pt-BR como padrão

test('RF-145 o idioma padrão é português do Brasil', function () {
    $this->get(route('login'))->assertOk()->assertSee('lang="pt-BR"', false)->assertSee('Entrar no CanteiroPulse');
});

test('RF-145 o visitante troca o idioma na tela de login', function (string $locale, string $text) {
    $this->from(route('login'))->post(route('locale.update'), ['locale' => $locale])->assertRedirect(route('login'));

    $this->get(route('login'))->assertSee($text);
})->with([
    ['en', 'Sign in to CanteiroPulse'],
    ['es', 'Ingresar a CanteiroPulse'],
]);

test('SEG a troca de idioma não redireciona para outro site', function () {
    $this->withHeader('referer', 'https://site-malicioso.example/phishing')
        ->post(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('login'));
});

test('RF-145 idioma inexistente é recusado', function () {
    $this->post(route('locale.update'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
});

test('RF-145 a preferência pessoal tem prioridade sobre o padrão da empresa', function () {
    [$organization, $user] = organizationWithUser();
    $organization->update(['settings' => [...$organization->settings, 'locale' => 'es']]);

    // Sem preferência pessoal: vale o padrão da empresa (espanhol)
    $this->actingAs($user)->get(route('dashboard'))->assertSee(__('app.nav.issues', [], 'es'));

    // Com preferência pessoal pelo seletor do cabeçalho: inglês
    $this->post(route('locale.update'), ['locale' => 'en']);
    expect($user->fresh()->locale)->toBe('en');
    $this->get(route('dashboard'))->assertSee(__('app.nav.issues', [], 'en'))->assertSee('lang="en"', false);
});

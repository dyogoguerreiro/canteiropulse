<?php

use App\Enums\OrganizationRole;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;

// Quadro 11 do TCC: autenticação (CA-001 a CA-003) e acesso sem login (SEG-01)

test('CA-001 usuário ativo com e-mail e senha corretos acessa o painel da empresa', function () {
    [$organization, $user] = organizationWithUser();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    $this->get(route('dashboard'))->assertOk()->assertSee($organization->name);
    expect($user->fresh()->last_login_at)->not->toBeNull()
        ->and(AuditLog::where('action', 'auth.login')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('CA-002 credenciais incorretas mostram erro e não dão acesso', function () {
    [, $user] = organizationWithUser();

    $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'senha-errada'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
    // A falha é auditada com o e-mail mascarado (LGPD)
    $log = AuditLog::where('action', 'auth.failed')->sole();
    expect($log->new_values['email'])->toContain('***')->not->toBe($user->email);
});

test('CA-003 usuário desativado não consegue entrar', function () {
    [, $user] = organizationWithUser(userAttributes: ['is_active' => false]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth_pages.inactive')]);

    $this->assertGuest();
});

test('SEG usuário desativado com sessão aberta perde o acesso na próxima requisição', function () {
    [, $user] = organizationWithUser(OrganizationRole::Manager);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('SEG-01 página interna sem login redireciona para o login', function (string $uri) {
    $this->get($uri)->assertRedirect(route('login'));
})->with(['/dashboard', '/profile']);

test('SEG força bruta no login é bloqueada pelo limite de tentativas', function () {
    [, $user] = organizationWithUser();

    foreach (range(1, LoginRequest::MAX_ATTEMPTS) as $attempt) {
        $this->post('/login', ['email' => $user->email, 'password' => 'errada-'.$attempt]);
    }

    // Mesmo com a senha certa, a próxima tentativa é bloqueada
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    // A mensagem é a de bloqueio por excesso de tentativas, não a de senha errada
    expect(session('errors')->first('email'))->not->toBe(__('auth.failed'));
    $this->assertGuest();
});

test('o login não diferencia maiúsculas de minúsculas no e-mail', function () {
    [, $user] = organizationWithUser(userAttributes: ['email' => 'maria@exemplo.com']);

    $this->post('/login', ['email' => '  Maria@Exemplo.COM ', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('SEG muitas tentativas com e-mails diferentes do mesmo IP também são bloqueadas', function () {
    foreach (range(1, LoginRequest::MAX_ATTEMPTS_PER_IP) as $i) {
        $this->post('/login', ['email' => "pessoa$i@exemplo.com", 'password' => 'qualquer']);
    }

    [, $user] = organizationWithUser();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('RF-003 o usuário encerra a sessão', function () {
    [, $user] = organizationWithUser();

    $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('usuário com e-mail não confirmado é levado à tela de confirmação', function () {
    [, $user] = organizationWithUser(userAttributes: ['email_verified_at' => null]);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('usuário excluído logicamente não consegue entrar', function () {
    [, $user] = organizationWithUser();
    $user->delete();

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->assertGuest();
    expect(User::withTrashed()->find($user->id))->not->toBeNull();
});

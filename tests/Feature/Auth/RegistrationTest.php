<?php

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

// RF-001 (cadastro de usuário) e RF-011 (cadastro de empresa)

function validRegistration(array $overrides = []): array
{
    return [
        'name' => 'Maria Engenheira',
        'email' => 'Maria@Exemplo.com',
        'password' => 'SenhaForte123',
        'password_confirmation' => 'SenhaForte123',
        'organization_name' => 'Maria Engenharia',
        'person_type' => 'PF',
        ...$overrides,
    ];
}

test('RF-001 o cadastro cria usuário, empresa e vínculo como administrador', function () {
    Notification::fake();

    $this->post('/register', validRegistration())->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'maria@exemplo.com')->sole(); // e-mail salvo em minúsculas
    $organization = Organization::where('name', 'Maria Engenharia')->sole();

    $this->assertAuthenticatedAs($user);
    expect($organization->users()->whereKey($user->id)->exists())->toBeTrue()
        ->and($organization->setting('currency'))->toBe('BRL');

    setPermissionsTeamId($organization->id);
    expect($user->hasRole(OrganizationRole::Admin->value))->toBeTrue()
        ->and($user->can('settings.manage'))->toBeTrue();

    // Verificação de e-mail no cadastro (OWASP A07)
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('o cadastro exige senha forte', function (string $password) {
    $this->post('/register', validRegistration(['password' => $password, 'password_confirmation' => $password]))
        ->assertSessionHasErrors('password');

    $this->assertGuest();
})->with(['curta1A', 'semnumerosaqui', 'somenteminusculas123', 'SOMENTEMAIUSCULAS123']);

test('o cadastro não aceita e-mail repetido nem tipo de pessoa inválido', function () {
    User::factory()->create(['email' => 'maria@exemplo.com']);

    $this->post('/register', validRegistration(['person_type' => 'XX']))
        ->assertSessionHasErrors(['email', 'person_type']);
});

test('o link de confirmação de e-mail libera o acesso', function () {
    [, $user] = organizationWithUser(userAttributes: ['email_verified_at' => null]);

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('link de confirmação adulterado é recusado', function () {
    [, $user] = organizationWithUser(userAttributes: ['email_verified_at' => null]);

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1('outro@email.com'),
    ]);

    $this->actingAs($user)->get($url)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

<?php

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// RF-005 (dados pessoais), RF-006 (troca de senha) e RNF-034 (o titular corrige os próprios dados)

test('RF-005 o usuário altera os próprios dados e a alteração é auditada', function () {
    [, $user] = organizationWithUser();

    $this->actingAs($user)->put('/profile', [
        'name' => 'Nome Corrigido',
        'email' => $user->email,
        'phone' => '(85) 99999-0000',
        'locale' => 'es',
    ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->name)->toBe('Nome Corrigido')
        ->and($user->locale)->toBe('es')
        ->and(AuditLog::where('action', 'profile.updated')->exists())->toBeTrue();
});

test('trocar o e-mail exige confirmar o novo endereço', function () {
    [, $user] = organizationWithUser();

    $this->actingAs($user)->put('/profile', ['name' => $user->name, 'email' => 'novo@exemplo.com']);

    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('RF-006 a troca de senha exige a senha atual', function () {
    [, $user] = organizationWithUser();

    $this->actingAs($user)->put('/profile/password', [
        'current_password' => 'errada',
        'password' => 'NovaSenha12345',
        'password_confirmation' => 'NovaSenha12345',
    ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('RF-006 ao trocar a senha, as sessões dos outros aparelhos são encerradas', function () {
    [, $user] = organizationWithUser();
    DB::table('sessions')->insert(['id' => 'outro-aparelho', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($user)->put('/profile/password', [
        'current_password' => 'password',
        'password' => 'NovaSenha12345',
        'password_confirmation' => 'NovaSenha12345',
    ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();

    expect(Hash::check('NovaSenha12345', $user->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'outro-aparelho')->exists())->toBeFalse()
        ->and(AuditLog::where('action', 'auth.password_changed')->exists())->toBeTrue();

    // A sessão atual continua válida
    $this->get(route('profile.edit'))->assertOk();
});

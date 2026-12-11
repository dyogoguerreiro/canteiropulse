<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

// RF-004 e CA-004: recuperação de senha por e-mail com token temporário

test('CA-004 pedido de recuperação envia link com token temporário', function () {
    Notification::fake();
    [, $user] = organizationWithUser();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHas('status', __('auth_pages.reset_link_sent'));

    Notification::assertSentTo($user, ResetPassword::class);
});

test('e-mail não cadastrado recebe a mesma resposta, sem revelar quais contas existem', function () {
    Notification::fake();

    $this->post('/forgot-password', ['email' => 'ninguem@exemplo.com'])
        ->assertSessionHas('status', __('auth_pages.reset_link_sent'))
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();
});

test('a senha é redefinida com o token e as sessões abertas são encerradas', function () {
    Notification::fake();
    [, $user] = organizationWithUser();
    DB::table('sessions')->insert(['id' => 'sessao-antiga', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'NovaSenha12345',
            'password_confirmation' => 'NovaSenha12345',
        ])->assertRedirect(route('login'))->assertSessionHasNoErrors();

        return true;
    });

    expect(Hash::check('NovaSenha12345', $user->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});

test('token inválido não redefine a senha', function () {
    [, $user] = organizationWithUser();

    $this->post('/reset-password', [
        'token' => 'token-falso',
        'email' => $user->email,
        'password' => 'NovaSenha12345',
        'password_confirmation' => 'NovaSenha12345',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('password', User::find($user->id)->password))->toBeTrue();
});

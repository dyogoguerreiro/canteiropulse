<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/** Pedido de recuperação de senha por e-mail, com token temporário (RF-004, CA-004). */
class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email', 'max:150']]);

        Password::sendResetLink(['email' => mb_strtolower(trim($request->string('email')))]);

        // A resposta é sempre a mesma, exista ou não a conta, para não revelar quais e-mails estão cadastrados
        return back()->with('status', __('auth_pages.reset_link_sent'));
    }
}

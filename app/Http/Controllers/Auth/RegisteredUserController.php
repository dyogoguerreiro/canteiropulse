<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\Organizations\OrganizationRegistrar;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Cadastro: cria o usuário, a empresa e o vínculo como administrador (RF-001, RF-011). */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, OrganizationRegistrar $registrar): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data, $registrar) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $registrar->register($user, [
                'name' => $data['organization_name'],
                'person_type' => $data['person_type'],
            ]);

            return $user;
        });

        // Envia o e-mail de confirmação (verificação de e-mail, OWASP A07)
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}

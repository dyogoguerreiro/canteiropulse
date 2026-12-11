<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Perfil do próprio usuário: dados pessoais, idioma e senha (RF-005, RF-006, RF-136, RNF-034). */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        // Trocou o e-mail: precisa confirmar o novo endereço
        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $changes = $user->getDirty();
        $old = array_intersect_key($user->getOriginal(), $changes);
        $user->save();

        if ($changes) {
            $audit->log('profile.updated', $user, $old, $changes);
        }
        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('profile.edit')->with('success', __('profile.updated'));
    }

    public function updatePassword(UpdatePasswordRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        // Sai de todos os outros aparelhos; a sessão atual continua (OWASP A07)
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();
        $request->session()->regenerate();

        $audit->log('auth.password_changed', $user);

        return redirect()->route('profile.edit')->with('success', __('profile.password_updated'));
    }
}

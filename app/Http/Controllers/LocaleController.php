<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Seletor rápido de idioma do cabeçalho e das telas de login (RF-145). */
class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(array_keys(config('app.available_locales')))],
        ]);

        // Logado: vira a preferência pessoal (prioridade sobre o padrão da empresa)
        $request->user()?->forceFill(['locale' => $data['locale']])->save();
        $request->session()->put('locale', $data['locale']);

        return redirect()->to($this->safePreviousUrl($request));
    }

    /** Volta à página anterior só se ela for deste sistema (evita redirecionamento para outro site). */
    private function safePreviousUrl(Request $request): string
    {
        $previous = url()->previous();
        $fallback = $request->user() ? route('dashboard') : route('login');

        return parse_url($previous, PHP_URL_HOST) === $request->getHost() ? $previous : $fallback;
    }
}

<?php

namespace App\Http\Controllers\Organizations;

use App\Http\Controllers\Controller;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Troca a empresa atual de quem pertence a mais de uma (RF-007, RN-002). */
class OrganizationSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['organization_id' => ['required', 'integer']]);

        // Só aceita empresas em que o usuário tem vínculo ativo; outra ID é tratada como inexistente
        $organization = $request->user()->activeOrganizations()
            ->whereKey($data['organization_id'])
            ->firstOrFail();

        $request->session()->put(CurrentOrganization::SESSION_KEY, $organization->id);

        return redirect()->route('dashboard');
    }
}

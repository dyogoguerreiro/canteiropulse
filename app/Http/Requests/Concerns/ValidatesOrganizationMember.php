<?php

namespace App\Http\Requests\Concerns;

use App\Services\Organizations\CurrentOrganization;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rule;

/** RN-008, RN-015, RN-019: responsáveis precisam ter vínculo ATIVO com a empresa atual. */
trait ValidatesOrganizationMember
{
    protected function activeMember(): Exists
    {
        return Rule::exists('organization_users', 'user_id')
            ->where('organization_id', app(CurrentOrganization::class)->id())
            ->where('is_active', true);
    }
}

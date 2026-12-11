<?php

namespace App\Policies;

use App\Models\CatalogItem;
use App\Models\User;

/**
 * Catálogo de materiais e serviços (Quadro 3: E admin, gerente e orçamentista; C técnico).
 * A empresa já foi conferida pelo filtro global: item de outra empresa nem é encontrado (CA-024).
 */
class CatalogItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('materials.view');
    }

    public function view(User $user, CatalogItem $item): bool
    {
        return $user->can('materials.view');
    }

    public function create(User $user): bool
    {
        return $user->can('materials.manage');
    }

    public function update(User $user, CatalogItem $item): bool
    {
        return $user->can('materials.manage');
    }
}

<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

/** Fornecedores (Quadro 3: E admin, gerente e orçamentista; C técnico). Isolados por empresa (CA-024). */
class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('suppliers.view');
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->can('suppliers.view');
    }

    public function create(User $user): bool
    {
        return $user->can('suppliers.manage');
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->can('suppliers.manage');
    }
}

<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;

/**
 * Cotações (Quadro 3: E admin, gerente e orçamentista; C técnico). Vê a cotação quem vê a obra.
 * A escolha da proposta (RN-036) exige "quotations.manage".
 */
class QuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('quotations.view');
    }

    public function view(User $user, Quotation $quotation): bool
    {
        return $user->can('quotations.view') && $user->can('view', $quotation->project);
    }

    public function create(User $user, ?Project $project = null): bool
    {
        return $user->can('quotations.manage') && ! $project?->isArchived();
    }

    /** Itens, propostas, envio, escolha, encerramento e cancelamento. */
    public function update(User $user, Quotation $quotation): bool
    {
        return $user->can('quotations.manage') && $user->can('view', $quotation->project) && ! $quotation->project->isArchived();
    }
}

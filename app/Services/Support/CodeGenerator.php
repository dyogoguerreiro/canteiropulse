<?php

namespace App\Services\Support;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Model;

/**
 * Próximo código sequencial por empresa e ano, como "COT-2026-0001" (Apêndice E, Quadro 45).
 * Deve rodar dentro de uma transação: a linha da empresa fica travada (FOR UPDATE) até o fim,
 * para que dois usuários salvando ao mesmo tempo não recebam o mesmo número.
 */
class CodeGenerator
{
    /** @param class-string<Model> $model */
    public function next(string $model, string $prefix, int $organizationId): string
    {
        Organization::whereKey($organizationId)->lockForUpdate()->first();

        $base = $prefix.'-'.now()->year.'-';
        $last = $model::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('code', 'like', $base.'%')
            ->max('code');

        $number = $last ? (int) substr($last, strlen($base)) + 1 : 1;

        return $base.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}

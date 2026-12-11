<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Unidades padrão do sistema (organization_id NULL), vistas por todas as empresas (RN-023). */
return new class extends Migration
{
    private const UNITS = [
        ['un', 'unidade'], ['m', 'metro'], ['m²', 'metro quadrado'], ['m³', 'metro cúbico'],
        ['kg', 'quilograma'], ['t', 'tonelada'], ['l', 'litro'], ['sc', 'saco'], ['cx', 'caixa'],
        ['pç', 'peça'], ['gl', 'galão'], ['h', 'hora'], ['dia', 'diária'], ['mês', 'mês'], ['vb', 'verba'],
    ];

    public function up(): void
    {
        $now = now();
        DB::table('units')->insert(array_map(
            fn ($u) => ['organization_id' => null, 'symbol' => $u[0], 'name' => $u[1], 'created_at' => $now, 'updated_at' => $now],
            self::UNITS,
        ));
    }

    public function down(): void
    {
        DB::table('units')->whereNull('organization_id')->whereIn('symbol', array_column(self::UNITS, 0))->delete();
    }
};

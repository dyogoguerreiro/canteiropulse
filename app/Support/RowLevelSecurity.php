<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * O Supabase publica o schema "public" pela API REST (chave anônima). Toda tabela fica com
 * RLS ligada e sem política para os papéis da API: assim ninguém lê nada por lá.
 * O Laravel entra como dono das tabelas e não é afetado. Roda ao fim de cada migrate,
 * para valer também nas tabelas criadas depois (SEG: isolamento no banco).
 */
class RowLevelSecurity
{
    public static function enableAll(): int
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return 0;
        }

        $tables = DB::table('pg_tables')
            ->where('schemaname', 'public')
            ->where('rowsecurity', false)
            ->pluck('tablename');

        foreach ($tables as $table) {
            DB::statement('ALTER TABLE public.'.self::quote($table).' ENABLE ROW LEVEL SECURITY');
        }

        return $tables->count();
    }

    private static function quote(string $name): string
    {
        return '"'.str_replace('"', '""', $name).'"';
    }
}

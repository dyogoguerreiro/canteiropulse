<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CanteiroPulse, etapa 3: liga itens de cotação e despesas ao insumo do orçamento importado.
 * A chave é "fonte|código|unidade" (a mesma da lista de insumos), assim o previsto × cotado × realizado
 * continua funcionando quando o orçamento ganha nova revisão.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['quotation_items', 'expenses'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('budget_input_key', 160)->nullable();
                $table->index(['organization_id', 'budget_input_key']);
            });
        }
    }

    public function down(): void
    {
        foreach (['quotation_items', 'expenses'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['organization_id', 'budget_input_key']);
                $table->dropColumn('budget_input_key');
            });
        }
    }
};

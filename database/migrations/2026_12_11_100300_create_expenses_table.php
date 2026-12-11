<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Despesas realizadas (Apêndice E, Quadro 50; RN-046).
 * CanteiroPulse: as tabelas de orçamento (budgets, budget_stages, budget_items) e a coluna
 * expenses.budget_item_id foram retiradas em 11/12/2026 (o produto não faz orçamento).
 */
return new class extends Migration
{
    private const COST_TYPES = "('material','service','labor','equipment','additional')"; // RN-044

    public function up(): void
    {
        // RN-046: o realizado fica em tabela própria, separado do cotado
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->string('cost_type', 20);
            $table->string('description', 255);
            $table->decimal('amount', 14, 2);
            $table->date('expense_date');
            $table->string('document_number', 60)->nullable(); // nota fiscal, recibo
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'project_id', 'expense_date']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects');
            $table->foreign(['organization_id', 'supplier_id'])->references(['organization_id', 'id'])->on('suppliers');
        });
        DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_amount_check CHECK (amount > 0)');
        DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_cost_type_check CHECK (cost_type IN '.self::COST_TYPES.')');
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Orçamentos com etapas, itens e versões, e despesas realizadas (Apêndice E, Quadros 49 e 50; RN-041 a RN-048). */
return new class extends Migration
{
    private const COST_TYPES = "('material','service','labor','equipment','additional')"; // RN-044

    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');                  // RN-041
            $table->string('code', 20);
            $table->string('description', 255);
            $table->unsignedInteger('version')->default(1);            // RN-047
            $table->unsignedBigInteger('parent_budget_id')->nullable(); // versão de que esta foi copiada
            $table->decimal('bdi_percent', 5, 2)->default(0);          // RN-045
            $table->decimal('direct_cost', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('status', 20)->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'code', 'version']);
            $table->index(['organization_id', 'project_id', 'status']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects');
            $table->foreign(['organization_id', 'parent_budget_id'])->references(['organization_id', 'id'])->on('budgets');
        });
        DB::statement("ALTER TABLE budgets ADD CONSTRAINT budgets_status_check CHECK (status IN ('draft','approved','superseded'))");
        DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_money_check CHECK (bdi_percent >= 0 AND direct_cost >= 0 AND total >= 0)');
        DB::statement("ALTER TABLE budgets ADD CONSTRAINT budgets_approval_check CHECK (status = 'draft' OR (approved_by IS NOT NULL AND approved_at IS NOT NULL))");

        Schema::create('budget_stages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('budget_id');
            $table->string('name', 120);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['budget_id', 'id']);
            $table->foreign(['organization_id', 'budget_id'])->references(['organization_id', 'id'])->on('budgets')->cascadeOnDelete();
        });

        Schema::create('budget_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('budget_id');
            $table->unsignedBigInteger('budget_stage_id');
            $table->string('cost_type', 20);
            $table->string('itemable_type', 20)->nullable(); // material/serviço do catálogo (RN-048), opcional
            $table->unsignedBigInteger('itemable_id')->nullable();
            $table->string('description', 255);
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 4);   // RN-042
            $table->decimal('unit_cost', 14, 2);
            $table->decimal('total', 14, 2);      // RN-043
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->foreign(['organization_id', 'budget_id'])->references(['organization_id', 'id'])->on('budgets')->cascadeOnDelete();
            $table->foreign(['budget_id', 'budget_stage_id'])->references(['budget_id', 'id'])->on('budget_stages')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE budget_items ADD CONSTRAINT budget_items_quantity_check CHECK (quantity > 0)');
        DB::statement('ALTER TABLE budget_items ADD CONSTRAINT budget_items_money_check CHECK (unit_cost >= 0 AND total >= 0)');
        DB::statement('ALTER TABLE budget_items ADD CONSTRAINT budget_items_cost_type_check CHECK (cost_type IN '.self::COST_TYPES.')');

        // RN-046: o realizado fica em tabela própria, separado do previsto e do cotado
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('budget_item_id')->nullable();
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
            $table->foreign(['organization_id', 'budget_item_id'])->references(['organization_id', 'id'])->on('budget_items'); // item com despesa não pode ser excluído
            $table->foreign(['organization_id', 'supplier_id'])->references(['organization_id', 'id'])->on('suppliers');
        });
        DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_amount_check CHECK (amount > 0)');
        DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_cost_type_check CHECK (cost_type IN '.self::COST_TYPES.')');
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('budget_items');
        Schema::dropIfExists('budget_stages');
        Schema::dropIfExists('budgets');
    }
};

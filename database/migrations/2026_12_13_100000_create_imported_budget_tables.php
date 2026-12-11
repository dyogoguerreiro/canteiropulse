<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Orçamento IMPORTADO do Excel (CanteiroPulse, etapa 1). O sistema não monta orçamento: ele lê o arquivo,
 * guarda a estrutura (EAP) e as composições, e tudo fica só leitura. Reimportar cria uma nova revisão.
 * Formato lido: docs/FORMATO_ORCAMENTO.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedInteger('revision');                 // 1, 2, 3... a cada reimportação
            $table->string('status', 20)->default('active');     // active | superseded
            $table->string('file_name', 255);
            $table->string('compositions_file_name', 255)->nullable();
            $table->string('sheet', 100);                        // aba lida (ORÇAMENTO, ORC_CD...)
            $table->string('work', 255)->nullable();             // "OBRA:" do cabeçalho
            $table->string('location', 255)->nullable();
            $table->string('municipality', 120)->nullable();
            $table->string('regime', 20)->nullable();            // onerada | desonerada
            $table->decimal('bdi_percent', 7, 4)->nullable();
            $table->jsonb('price_tables')->default('[]');        // [{source, ref, regime, reference}]
            $table->date('budget_date')->nullable();
            $table->decimal('declared_total', 14, 2);            // TOTAL GERAL do Excel
            $table->decimal('computed_total', 14, 2);            // soma dos serviços lidos
            $table->jsonb('warnings')->default('[]');
            $table->foreignId('imported_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['project_id', 'revision']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects');
        });
        DB::statement("ALTER TABLE budgets ADD CONSTRAINT budgets_status_check CHECK (status IN ('active','superseded'))");
        DB::statement("CREATE UNIQUE INDEX budgets_one_active ON budgets (project_id) WHERE status = 'active'");

        // Estrutura do orçamento (EAP): 1 = etapa, 2 = subetapa, 3 = serviço
        Schema::create('budget_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('budget_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedInteger('position');
            $table->unsignedSmallInteger('level');
            $table->string('number', 30)->nullable();
            $table->string('source', 40)->nullable();            // SEINFRA, SINAPI, PRÓPRIA...
            $table->string('code', 40)->nullable();
            $table->text('description');
            $table->string('unit', 20)->nullable();
            $table->decimal('quantity', 14, 4)->nullable();
            $table->decimal('unit_cost', 14, 2)->nullable();     // sem BDI
            $table->decimal('unit_price', 14, 2)->nullable();    // com BDI
            $table->decimal('total', 14, 2)->nullable();
            $table->unsignedInteger('excel_row');

            $table->unique(['organization_id', 'id']);
            $table->index(['budget_id', 'position']);
            $table->foreign(['organization_id', 'budget_id'])->references(['organization_id', 'id'])->on('budgets')->cascadeOnDelete();
            $table->foreign('parent_id')->references('id')->on('budget_items')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE budget_items ADD CONSTRAINT budget_items_level_check CHECK (level BETWEEN 1 AND 3)');

        // Composições de preço unitário lidas do Excel, ligadas ao serviço pelo número e código
        Schema::create('budget_compositions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('budget_id');
            $table->unsignedBigInteger('budget_item_id')->nullable();
            $table->string('number', 30);
            $table->string('code', 40);
            $table->text('description');
            $table->string('unit', 20)->nullable();
            $table->string('source', 40)->nullable();
            $table->decimal('unit_cost', 14, 4)->nullable();     // VALOR da composição, sem BDI
            $table->string('sheet', 120);
            $table->unsignedInteger('excel_row');

            $table->unique(['organization_id', 'id']);
            $table->foreign(['organization_id', 'budget_id'])->references(['organization_id', 'id'])->on('budgets')->cascadeOnDelete();
            $table->foreign('budget_item_id')->references('id')->on('budget_items')->nullOnDelete();
        });

        Schema::create('budget_composition_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('budget_composition_id');
            $table->unsignedInteger('position');
            $table->string('category', 60)->nullable();          // Material, Mão de Obra, Equipamento...
            $table->string('source', 40)->nullable();
            $table->string('code', 40);
            $table->text('description');
            $table->string('unit', 20)->nullable();
            $table->decimal('coefficient', 18, 7)->nullable();
            $table->decimal('unit_price', 14, 4)->nullable();
            $table->decimal('total', 14, 4)->nullable();

            $table->unique(['organization_id', 'id']);
            $table->foreign(['organization_id', 'budget_composition_id'])->references(['organization_id', 'id'])->on('budget_compositions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_composition_items');
        Schema::dropIfExists('budget_compositions');
        Schema::dropIfExists('budget_items');
        Schema::dropIfExists('budgets');
    }
};

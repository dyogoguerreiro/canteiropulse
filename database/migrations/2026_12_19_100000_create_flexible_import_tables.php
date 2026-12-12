<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 9 — importador flexível e cronograma do engenheiro.
 *
 * - budgets: formato lido (padrão do escritório, analítico ou colunas indicadas), tipo (orçamento ou empreitada)
 *   e o cabeçalho do cronograma físico-financeiro que veio no Excel.
 * - budget_schedule_rows / budget_schedule_values: o cronograma do engenheiro (etapa × período, % e valor).
 * - budget_compositions: origem (arquivo, base, manual, adaptada); só uma ativa por serviço.
 * - budget_import_mappings: colunas indicadas pela empresa para uma planilha própria (reaproveitadas).
 * - reference_compositions.search_text: descrição sem acento, para achar composição parecida (pg_trgm).
 */
return new class extends Migration
{
    private const ACCENTS = 'ÁÀÂÃÄÉÈÊËÍÌÎÏÓÒÔÕÖÚÙÛÜÇáàâãäéèêëíìîïóòôõöúùûüç';

    private const PLAIN = 'aaaaaeeeeiiiiooooouuuucaaaaaeeeeiiiiooooouuuuc';

    public function up(): void
    {
        // pg_trgm é extensão "confiável": o dono do banco pode criá-la sem ser superusuário
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement("ALTER TABLE reference_compositions ADD COLUMN search_text text
            GENERATED ALWAYS AS (translate(lower(description), '".self::ACCENTS."', '".self::PLAIN."')) STORED");
        DB::statement('CREATE INDEX reference_compositions_search_trgm ON reference_compositions USING gin (search_text gin_trgm_ops)');

        Schema::table('budgets', function (Blueprint $table) {
            $table->string('source_format', 20)->default('office');   // office | analytic | mapped
            $table->string('kind', 20)->default('budget');            // budget | labor_contract (empreitada)
            $table->string('schedule_sheet', 100)->nullable();        // aba do cronograma físico-financeiro
            $table->unsignedSmallInteger('schedule_period_days')->nullable(); // 30 = mensal
            $table->decimal('schedule_total', 14, 2)->nullable();     // soma dos períodos do cronograma
        });
        DB::statement("ALTER TABLE budgets ADD CONSTRAINT budgets_source_format_check CHECK (source_format IN ('office','analytic','mapped'))");
        DB::statement("ALTER TABLE budgets ADD CONSTRAINT budgets_kind_check CHECK (kind IN ('budget','labor_contract'))");

        Schema::create('budget_schedule_rows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('budget_id');
            $table->unsignedBigInteger('budget_item_id')->nullable(); // etapa do orçamento (nível 1), quando achada
            $table->unsignedInteger('position');
            $table->string('number', 30)->nullable();
            $table->text('description');
            $table->decimal('total', 14, 2);                          // valor da etapa no cronograma
            $table->unique(['organization_id', 'id']);
            $table->index(['budget_id', 'position']);
            $table->foreign(['organization_id', 'budget_id'])->references(['organization_id', 'id'])->on('budgets')->cascadeOnDelete();
            $table->foreign(['organization_id', 'budget_item_id'])->references(['organization_id', 'id'])->on('budget_items');
        });

        Schema::create('budget_schedule_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('budget_schedule_row_id');
            $table->unsignedSmallInteger('period');                   // 1 = primeiros 30 dias
            $table->decimal('percent', 9, 6)->nullable();             // 0,25 = 25%
            $table->decimal('value', 14, 2);
            $table->unique(['budget_schedule_row_id', 'period']);
            $table->foreign(['organization_id', 'budget_schedule_row_id'])->references(['organization_id', 'id'])->on('budget_schedule_rows')->cascadeOnDelete();
        });

        Schema::table('budget_compositions', function (Blueprint $table) {
            $table->string('origin', 12)->default('file');            // file | reference | manual | adapted
            $table->boolean('active')->default(true);
            $table->foreignId('reference_composition_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('based_on_id')->nullable();         // FK composta abaixo
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sheet', 120)->nullable()->change();
            $table->unsignedInteger('excel_row')->nullable()->change();
        });
        DB::statement("ALTER TABLE budget_compositions ADD CONSTRAINT budget_compositions_origin_check CHECK (origin IN ('file','reference','manual','adapted'))");
        // FK composta (mesma empresa); ao apagar a original, só based_on_id vira NULL (PostgreSQL 15+)
        DB::statement('ALTER TABLE budget_compositions ADD CONSTRAINT budget_compositions_based_on_fk FOREIGN KEY (organization_id, based_on_id)
            REFERENCES budget_compositions (organization_id, id) ON DELETE SET NULL (based_on_id)');
        // Composições de um serviço por origem (restaurar, limpar escolhidas) — e acelera o UPDATE abaixo
        DB::statement('CREATE INDEX budget_compositions_item_origin ON budget_compositions (budget_item_id, origin)');
        // Dados antigos: se duas composições do arquivo apontam para o mesmo serviço, fica ativa só a primeira
        DB::statement('UPDATE budget_compositions c SET active = false WHERE budget_item_id IS NOT NULL
            AND EXISTS (SELECT 1 FROM budget_compositions o WHERE o.budget_item_id = c.budget_item_id AND o.id < c.id)');
        DB::statement('CREATE UNIQUE INDEX budget_compositions_one_active ON budget_compositions (budget_item_id) WHERE active AND budget_item_id IS NOT NULL');

        Schema::create('budget_import_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->jsonb('header');                                  // textos do cabeçalho, já normalizados, por coluna
            $table->jsonb('columns');                                 // campo => índice da coluna (0 = A)
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['organization_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_import_mappings');
        DB::statement('DROP INDEX IF EXISTS budget_compositions_one_active');
        DB::statement('DROP INDEX IF EXISTS budget_compositions_item_origin');
        Schema::table('budget_compositions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropForeign('budget_compositions_based_on_fk');
            $table->dropColumn('based_on_id');
            $table->dropConstrainedForeignId('reference_composition_id');
            $table->dropColumn(['origin', 'active']);
        });
        Schema::dropIfExists('budget_schedule_values');
        Schema::dropIfExists('budget_schedule_rows');
        DB::statement('ALTER TABLE budgets DROP CONSTRAINT IF EXISTS budgets_kind_check');
        DB::statement('ALTER TABLE budgets DROP CONSTRAINT IF EXISTS budgets_source_format_check');
        Schema::table('budgets', function (Blueprint $table) {
            $table->dropColumn(['source_format', 'kind', 'schedule_sheet', 'schedule_period_days', 'schedule_total']);
        });
        DB::statement('DROP INDEX IF EXISTS reference_compositions_search_trgm');
        Schema::table('reference_compositions', fn (Blueprint $table) => $table->dropColumn('search_text'));
    }
};

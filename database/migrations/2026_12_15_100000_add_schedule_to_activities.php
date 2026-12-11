<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CanteiroPulse, etapa 4: cronograma.
 * - activities ganha o serviço do orçamento de origem, o item da EAP, ordem, duração, valor e horas de mão de obra;
 * - activity_dependencies: predecessoras "término → início" com folga (lag) em dias.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->unsignedBigInteger('budget_item_id')->nullable();
            $table->string('wbs', 30)->nullable();                     // número do item na EAP (1.2.3)
            $table->unsignedInteger('position')->default(0);
            $table->unsignedSmallInteger('duration_days')->nullable(); // dias corridos
            $table->decimal('planned_value', 14, 2)->nullable();       // valor da atividade (digitado ou do orçamento)
            $table->decimal('labor_hours', 14, 2)->nullable();         // horas de mão de obra da composição
            $table->unsignedSmallInteger('crew_size')->nullable();     // pessoas na equipe (sugestão da duração)
            $table->index(['organization_id', 'project_id', 'position']);
            $table->foreign(['organization_id', 'budget_item_id'])->references(['organization_id', 'id'])->on('budget_items');
        });
        DB::statement('ALTER TABLE activities ADD CONSTRAINT activities_planned_value_check CHECK (planned_value IS NULL OR planned_value >= 0)');
        DB::statement('ALTER TABLE activities ADD CONSTRAINT activities_duration_check CHECK (duration_days IS NULL OR duration_days >= 1)');

        Schema::create('activity_dependencies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('activity_id');     // sucessora
            $table->unsignedBigInteger('predecessor_id');
            $table->smallInteger('lag_days')->default(0);
            $table->unique(['activity_id', 'predecessor_id']);
            $table->foreign(['organization_id', 'activity_id'])->references(['organization_id', 'id'])->on('activities')->cascadeOnDelete();
            $table->foreign(['organization_id', 'predecessor_id'])->references(['organization_id', 'id'])->on('activities')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE activity_dependencies ADD CONSTRAINT activity_dependencies_self_check CHECK (activity_id <> predecessor_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_dependencies');
        Schema::table('activities', function (Blueprint $table) {
            $table->dropForeign(['organization_id', 'budget_item_id']);
            $table->dropIndex(['organization_id', 'project_id', 'position']);
            $table->dropColumn(['budget_item_id', 'wbs', 'position', 'duration_days', 'planned_value', 'labor_hours', 'crew_size']);
        });
        DB::statement('ALTER TABLE activities DROP CONSTRAINT IF EXISTS activities_planned_value_check');
        DB::statement('ALTER TABLE activities DROP CONSTRAINT IF EXISTS activities_duration_check');
    }
};

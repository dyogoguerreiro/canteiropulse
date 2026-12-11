<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CanteiroPulse, etapas 5 e 6.
 * - schedule_baselines: foto do cronograma (datas e valores) para comparar previsto × atual.
 * - measurements / measurement_items: boletins de medição por período (% acumulado por atividade).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_baselines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedInteger('number');
            $table->string('name', 100);
            $table->jsonb('activities');                 // [{id, start, due, value}]
            $table->decimal('total_value', 14, 2)->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['organization_id', 'id']);
            $table->unique(['project_id', 'number']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects');
        });

        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedInteger('number');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->decimal('total', 14, 2)->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'id']);
            $table->unique(['project_id', 'number']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects');
        });
        DB::statement("ALTER TABLE measurements ADD CONSTRAINT measurements_status_check CHECK (status IN ('draft','approved'))");
        DB::statement('ALTER TABLE measurements ADD CONSTRAINT measurements_period_check CHECK (period_end >= period_start)');
        DB::statement("ALTER TABLE measurements ADD CONSTRAINT measurements_approved_check CHECK (status <> 'approved' OR (approved_by IS NOT NULL AND approved_at IS NOT NULL))");
        // Um rascunho por obra de cada vez
        DB::statement("CREATE UNIQUE INDEX measurements_one_draft ON measurements (project_id) WHERE status = 'draft'");

        Schema::create('measurement_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('measurement_id');
            $table->unsignedBigInteger('activity_id');
            $table->decimal('planned_value', 14, 2);
            $table->decimal('previous_percent', 5, 2)->default(0);
            $table->decimal('accumulated_percent', 5, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);   // valor medido no período
            $table->unique(['measurement_id', 'activity_id']);
            $table->foreign(['organization_id', 'measurement_id'])->references(['organization_id', 'id'])->on('measurements')->cascadeOnDelete();
            $table->foreign(['organization_id', 'activity_id'])->references(['organization_id', 'id'])->on('activities');
        });
        DB::statement('ALTER TABLE measurement_items ADD CONSTRAINT measurement_items_percent_check CHECK (previous_percent BETWEEN 0 AND 100 AND accumulated_percent BETWEEN previous_percent AND 100)');
    }

    public function down(): void
    {
        Schema::dropIfExists('measurement_items');
        Schema::dropIfExists('measurements');
        Schema::dropIfExists('schedule_baselines');
    }
};

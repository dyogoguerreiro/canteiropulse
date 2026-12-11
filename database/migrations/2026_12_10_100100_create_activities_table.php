<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Atividades e seu histórico de evolução (Apêndice E, Quadros 37 e 38). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');          // RN-012
            $table->string('name', 150);
            $table->string('stage', 100)->nullable();          // etapa da obra
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('responsible_id')->nullable(); // RN-015
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('progress', 5, 2)->default(0);     // RN-013
            $table->string('status', 20)->default('not_started');
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'project_id', 'status']);
            $table->index(['organization_id', 'due_date']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects');
            $table->foreign(['organization_id', 'responsible_id'])->references(['organization_id', 'user_id'])->on('organization_users');
        });

        DB::statement("ALTER TABLE activities ADD CONSTRAINT activities_status_check CHECK (status IN ('not_started','in_progress','completed','cancelled'))");
        DB::statement('ALTER TABLE activities ADD CONSTRAINT activities_progress_check CHECK (progress BETWEEN 0 AND 100)'); // RN-013
        DB::statement("ALTER TABLE activities ADD CONSTRAINT activities_completed_check CHECK (status <> 'completed' OR progress = 100)"); // RN-014
        DB::statement('ALTER TABLE activities ADD CONSTRAINT activities_dates_check CHECK (due_date IS NULL OR start_date IS NULL OR due_date >= start_date)');

        // Histórico: cada atualização guarda o antes e o depois (RF-043, RN-017)
        Schema::create('activity_updates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('activity_id');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('progress_before', 5, 2);
            $table->decimal('progress_after', 5, 2);
            $table->string('status_before', 20);
            $table->string('status_after', 20);
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['organization_id', 'id']);
            $table->foreign(['organization_id', 'activity_id'])->references(['organization_id', 'id'])->on('activities')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_updates');
        Schema::dropIfExists('activities');
    }
};

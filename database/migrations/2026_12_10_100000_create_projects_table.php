<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Obras e equipes (Apêndice E, Quadros 35 e 36).
 *
 * Isolamento no próprio banco (TCC 4.3.2, RN-011): as tabelas filhas usam chaves estrangeiras
 * compostas (organization_id, ...). Pessoas (responsável técnico, integrantes) apontam para
 * organization_users(organization_id, user_id): só quem tem vínculo com a empresa pode ser escolhido (RN-008).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('code', 30);                       // RN-006
            $table->string('name', 150);
            $table->string('client_name', 150)->nullable();   // RF-023
            $table->string('client_document', 18)->nullable();
            $table->string('client_phone', 20)->nullable();
            $table->string('address', 255);                   // RF-024
            $table->string('city', 100);
            $table->string('state', 2);
            $table->unsignedBigInteger('technical_manager_id')->nullable(); // RF-025
            $table->date('start_date');                       // RF-026
            $table->date('expected_end_date');
            $table->decimal('estimated_value', 14, 2)->default(0); // RF-027
            $table->text('description')->nullable();
            $table->string('status', 20)->default('planning');
            $table->timestamp('archived_at')->nullable();     // RF-032
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'code']);
            $table->unique(['organization_id', 'id']);        // alvo das FKs compostas
            $table->index(['organization_id', 'status']);
            $table->foreign(['organization_id', 'technical_manager_id'])
                ->references(['organization_id', 'user_id'])->on('organization_users');
        });

        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_status_check CHECK (status IN ('planning','in_progress','paused','completed','cancelled'))");
        DB::statement('ALTER TABLE projects ADD CONSTRAINT projects_dates_check CHECK (expected_end_date >= start_date)'); // RN-009
        DB::statement('ALTER TABLE projects ADD CONSTRAINT projects_value_check CHECK (estimated_value >= 0)');

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role_in_project', 50)->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects')->cascadeOnDelete();
            $table->foreign(['organization_id', 'user_id'])->references(['organization_id', 'user_id'])->on('organization_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('projects');
    }
};

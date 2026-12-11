<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pendências e histórico de alterações (Apêndice E, Quadro 39; issue_updates atende RN-022). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');            // RN-018
            $table->string('title', 150);
            $table->text('description');                         // RF-049
            $table->string('location', 150)->nullable();         // RF-050
            $table->string('category', 60)->nullable();
            $table->string('priority', 10)->default('medium');   // RF-051
            $table->unsignedBigInteger('responsible_id')->nullable(); // RN-019
            $table->date('due_date')->nullable();                // RF-053
            $table->string('status', 20)->default('open');
            $table->text('resolution')->nullable();              // RN-021
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'project_id', 'status']);
            $table->index(['organization_id', 'priority']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects');
            $table->foreign(['organization_id', 'responsible_id'])->references(['organization_id', 'user_id'])->on('organization_users');
        });

        DB::statement("ALTER TABLE issues ADD CONSTRAINT issues_priority_check CHECK (priority IN ('low','medium','high','critical'))");
        DB::statement("ALTER TABLE issues ADD CONSTRAINT issues_status_check CHECK (status IN ('open','in_progress','resolved','cancelled'))");
        // RN-021: resolvida exige o registro da resolução, de quem resolveu e de quando
        DB::statement("ALTER TABLE issues ADD CONSTRAINT issues_resolution_check CHECK (status <> 'resolved' OR (resolution IS NOT NULL AND resolved_at IS NOT NULL AND resolved_by IS NOT NULL))");

        Schema::create('issue_updates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('issue_id');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status_before', 20)->nullable();
            $table->string('status_after', 20);
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['organization_id', 'id']);
            $table->foreign(['organization_id', 'issue_id'])->references(['organization_id', 'id'])->on('issues')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_updates');
        Schema::dropIfExists('issues');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CanteiroPulse, etapa 7: diário de obra (RDO), um por obra e dia.
 * client_uuid: identificador gerado no celular para o envio feito sem internet não duplicar o diário.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');
            $table->date('log_date');
            $table->string('weather_morning', 20);
            $table->string('weather_afternoon', 20);
            $table->boolean('workable')->default(true);          // dia praticável
            $table->jsonb('workforce')->default('[]');           // [{role, count}]
            $table->jsonb('equipment')->default('[]');           // [{name, count}]
            $table->text('services_done');
            $table->text('occurrences')->nullable();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['organization_id', 'id']);
            $table->unique(['project_id', 'log_date']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects');
        });
        foreach (['weather_morning', 'weather_afternoon'] as $column) {
            DB::statement("ALTER TABLE daily_logs ADD CONSTRAINT daily_logs_{$column}_check CHECK ($column IN ('sunny','cloudy','rain','heavy_rain'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_logs');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Empresas ou profissionais que usam a plataforma (Apêndice E, Quadros 32 e 34).
 * A organização é a raiz de todos os dados (TCC 4.3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);                 // RF-013
            $table->string('person_type', 2);            // PF ou PJ
            $table->string('document', 18)->nullable()->unique(); // CPF ou CNPJ (RF-014)
            $table->string('email', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('logo_path', 255)->nullable(); // RF-016
            $table->jsonb('settings')->nullable();       // idioma, moeda, tema; futuro plano de assinatura
            $table->timestamps();
        });

        DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_person_type_check CHECK (person_type IN ('PF', 'PJ'))");

        // Vínculo N:N entre usuários e empresas (RF-007, RN-002)
        Schema::create('organization_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();
            $table->unique(['organization_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_users');
        Schema::dropIfExists('organizations');
    }
};

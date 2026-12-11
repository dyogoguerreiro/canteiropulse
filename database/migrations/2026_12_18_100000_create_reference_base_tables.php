<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CanteiroPulse, etapa 2b: base de referência SEINFRA/SINAPI (dado público, igual para todas as empresas).
 * Serve para destrinchar serviços que vêm sem composição no arquivo e composições auxiliares.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reference_compositions', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20);          // SEINFRA, SINAPI
            $table->string('version', 20);         // 028.1, 2026-10
            $table->string('regime', 12);          // onerada, desonerada
            $table->string('code', 30);
            $table->text('description');
            $table->string('unit', 20)->nullable();
            $table->decimal('cost', 16, 4)->nullable();
            $table->unique(['source', 'regime', 'code', 'version']);
        });

        Schema::create('reference_composition_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reference_composition_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('kind', 12);            // INSUMO ou COMPOSICAO (auxiliar)
            $table->string('category', 80)->nullable();
            $table->string('code', 30);
            $table->text('description');
            $table->string('unit', 20)->nullable();
            $table->decimal('coefficient', 18, 7)->default(0);
            $table->decimal('unit_price', 16, 4)->nullable();
            $table->index('reference_composition_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_composition_items');
        Schema::dropIfExists('reference_compositions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Catálogo: unidades, categorias, materiais, serviços e histórico de preços (Apêndice E, Quadros 41 a 43). */
return new class extends Migration
{
    public function up(): void
    {
        // organization_id NULL = unidade padrão do sistema, visível para todas as empresas
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('symbol', 10);
            $table->string('name', 60);
            $table->timestamps();

            $table->index('organization_id');
        });
        // Mesmo símbolo não se repete: nem entre as padrão, nem dentro da mesma empresa
        DB::statement('CREATE UNIQUE INDEX units_symbol_unique ON units (COALESCE(organization_id, 0), lower(symbol))');

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->string('name', 80);
            $table->string('type', 10);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'type', 'name']);
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
        });
        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_type_check CHECK (type IN ('material','service','supplier'))");

        foreach (['materials', 'services'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id');
                $table->string('code', 30);
                $table->string('description', 255);
                $table->unsignedBigInteger('category_id')->nullable();
                $table->foreignId('unit_id')->constrained()->restrictOnDelete();  // RN-023
                $table->decimal('reference_price', 14, 2)->default(0);            // RN-024
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['organization_id', 'id']);
                $table->unique(['organization_id', 'code']);
                $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
                $table->foreign(['organization_id', 'category_id'])->references(['organization_id', 'id'])->on('categories');
            });
            DB::statement("ALTER TABLE $name ADD CONSTRAINT {$name}_price_check CHECK (reference_price >= 0)");
        }

        // RN-025: guarda o preço anterior a cada alteração; cotações copiam o preço e não dependem daqui
        Schema::create('price_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->string('priceable_type', 20);
            $table->unsignedBigInteger('priceable_id');
            $table->decimal('price', 14, 2);
            $table->decimal('new_price', 14, 2);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['organization_id', 'priceable_type', 'priceable_id']);
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_histories');
        Schema::dropIfExists('services');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('units');
    }
};

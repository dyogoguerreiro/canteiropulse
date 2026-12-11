<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Fornecedores, contatos e categorias de fornecimento (Apêndice E, Quadro 44; RF-074 a RF-083). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->string('name', 150);
            $table->string('trade_name', 150)->nullable();
            $table->string('person_type', 2);
            $table->string('document', 18)->nullable();   // só dígitos; CPF ou CNPJ
            $table->string('email', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 2)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'document']); // documento único por empresa (NULL pode repetir)
            $table->index(['organization_id', 'name']);
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
        });
        DB::statement("ALTER TABLE suppliers ADD CONSTRAINT suppliers_person_type_check CHECK (person_type IN ('PF','PJ'))");

        Schema::create('supplier_contacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('supplier_id');
            $table->string('name', 120);
            $table->string('role', 80)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->timestamps();

            $table->foreign(['organization_id', 'supplier_id'])->references(['organization_id', 'id'])->on('suppliers')->cascadeOnDelete();
        });

        Schema::create('category_supplier', function (Blueprint $table) {
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('supplier_id');

            $table->primary(['category_id', 'supplier_id']);
            $table->foreign(['organization_id', 'category_id'])->references(['organization_id', 'id'])->on('categories')->cascadeOnDelete();
            $table->foreign(['organization_id', 'supplier_id'])->references(['organization_id', 'id'])->on('suppliers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_supplier');
        Schema::dropIfExists('supplier_contacts');
        Schema::dropIfExists('suppliers');
    }
};

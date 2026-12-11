<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arquivos anexados, numa tabela polimórfica que serve obras, atualizações de atividades e pendências
 * (Apêndice E, Quadro 40; RN-052 a RN-054). Os arquivos ficam em storage/app/private, fora da pasta pública.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete(); // RN-052
            $table->morphs('attachable');
            $table->string('path', 255);            // nome gerado pelo sistema (UUID)
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'attachable_type', 'attachable_id']);
        });

        // RN-054: só JPG, PNG, WEBP e PDF, até 10 MB (também validado no servidor antes de gravar)
        DB::statement("ALTER TABLE attachments ADD CONSTRAINT attachments_mime_check CHECK (mime IN ('image/jpeg','image/png','image/webp','application/pdf'))");
        DB::statement('ALTER TABLE attachments ADD CONSTRAINT attachments_size_check CHECK (size BETWEEN 1 AND 10485760)');
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};

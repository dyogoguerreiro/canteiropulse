<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Cotações, itens, propostas e preços por item (Apêndice E, Quadros 45 a 48; RN-026 a RN-040). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');                     // RN-027
            $table->string('code', 20);
            $table->text('description');
            $table->date('quotation_date');
            $table->date('deadline')->nullable();                         // prazo para receber propostas
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('selected_proposal_id')->nullable();
            $table->text('selection_justification')->nullable();          // RN-037
            $table->foreignId('selected_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('selected_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'project_id', 'status']);
            $table->foreign(['organization_id', 'project_id'])->references(['organization_id', 'id'])->on('projects');
        });
        DB::statement("ALTER TABLE quotations ADD CONSTRAINT quotations_status_check CHECK (status IN ('draft','awaiting_proposals','under_analysis','approved','closed','cancelled'))");

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('quotation_id');
            $table->string('itemable_type', 20);       // material ou serviço de origem
            $table->unsignedBigInteger('itemable_id');
            $table->string('description', 255);        // copiado na criação: preserva o histórico (RN-025)
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 4);         // RN-029
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['quotation_id', 'id']);
            $table->unique(['quotation_id', 'itemable_type', 'itemable_id']);
            $table->foreign(['organization_id', 'quotation_id'])->references(['organization_id', 'id'])->on('quotations')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE quotation_items ADD CONSTRAINT quotation_items_quantity_check CHECK (quantity > 0)');
        DB::statement("ALTER TABLE quotation_items ADD CONSTRAINT quotation_items_type_check CHECK (itemable_type IN ('material','service'))");

        Schema::create('supplier_proposals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('quotation_id');
            $table->unsignedBigInteger('supplier_id');                   // RN-026: mesma empresa (FK composta)
            $table->unsignedInteger('revision')->default(1);             // RN-039
            $table->decimal('items_total', 14, 2)->default(0);
            $table->decimal('freight', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);                 // RN-032
            $table->unsignedSmallInteger('delivery_days')->nullable();
            $table->string('payment_terms', 120)->nullable();
            $table->date('valid_until')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('received');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->unique(['quotation_id', 'id']);
            $table->unique(['quotation_id', 'supplier_id', 'revision']);
            $table->foreign(['organization_id', 'quotation_id'])->references(['organization_id', 'id'])->on('quotations')->cascadeOnDelete();
            $table->foreign(['organization_id', 'supplier_id'])->references(['organization_id', 'id'])->on('suppliers');
        });
        DB::statement('ALTER TABLE supplier_proposals ADD CONSTRAINT supplier_proposals_money_check CHECK (freight >= 0 AND discount >= 0 AND items_total >= 0)');
        DB::statement('ALTER TABLE supplier_proposals ADD CONSTRAINT supplier_proposals_total_check CHECK (total >= 0)'); // RN-033
        DB::statement("ALTER TABLE supplier_proposals ADD CONSTRAINT supplier_proposals_status_check CHECK (status IN ('received','selected','superseded'))");

        Schema::create('proposal_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('supplier_proposal_id');
            $table->unsignedBigInteger('quotation_item_id');
            $table->decimal('unit_price', 14, 2);   // RN-030
            $table->decimal('subtotal', 14, 2);     // RN-031

            $table->unique(['supplier_proposal_id', 'quotation_item_id']);
            $table->foreign(['organization_id', 'supplier_proposal_id'])->references(['organization_id', 'id'])->on('supplier_proposals')->cascadeOnDelete();
            $table->foreign(['organization_id', 'quotation_item_id'])->references(['organization_id', 'id'])->on('quotation_items')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE proposal_items ADD CONSTRAINT proposal_items_money_check CHECK (unit_price >= 0 AND subtotal >= 0)');

        // A proposta escolhida tem de ser desta mesma cotação
        Schema::table('quotations', function (Blueprint $table) {
            $table->foreign(['id', 'selected_proposal_id'])->references(['quotation_id', 'id'])->on('supplier_proposals');
        });
        // RN-036 / RN-037: aprovada exige proposta, autor e data da seleção
        DB::statement("ALTER TABLE quotations ADD CONSTRAINT quotations_selection_check CHECK (status NOT IN ('approved','closed') OR (selected_proposal_id IS NOT NULL AND selected_by IS NOT NULL AND selected_at IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::table('quotations', fn (Blueprint $table) => $table->dropForeign(['id', 'selected_proposal_id']));
        Schema::dropIfExists('proposal_items');
        Schema::dropIfExists('supplier_proposals');
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
    }
};

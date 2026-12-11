<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notificações por empresa (ERS 10.1, área de notificações): quem participa de mais de uma empresa
 * só vê, no sino, as notificações da empresa em que está trabalhando (RN-001).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('notifiable_id')->constrained()->cascadeOnDelete();
            $table->index(['notifiable_type', 'notifiable_id', 'organization_id', 'read_at'], 'notifications_inbox_index');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_inbox_index');
            $table->dropConstrainedForeignId('organization_id');
        });
    }
};

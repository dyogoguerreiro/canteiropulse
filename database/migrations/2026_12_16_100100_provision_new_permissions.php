<?php

use App\Models\Organization;
use App\Services\Organizations\OrganizationRegistrar;
use Illuminate\Database\Migrations\Migration;

/** Recria os papéis das empresas existentes com as permissões novas (medições e diário de obra). */
return new class extends Migration
{
    public function up(): void
    {
        $registrar = app(OrganizationRegistrar::class);
        Organization::query()->each(fn (Organization $o) => $registrar->provisionRoles($o));
    }

    public function down(): void {}
};

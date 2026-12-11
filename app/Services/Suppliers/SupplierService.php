<?php

namespace App\Services\Suppliers;

use App\Models\Supplier;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/** Regras dos fornecedores (RF-074 a RF-083). O documento é gravado só com dígitos. */
class SupplierService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, array $categoryIds, User $user): Supplier
    {
        return DB::transaction(function () use ($data, $categoryIds, $user) {
            $supplier = new Supplier($this->normalize($data));
            $supplier->save();
            $this->syncCategories($supplier, $categoryIds);
            // O AuditLogger mascara o documento (CPF/CNPJ) antes de gravar
            $this->audit->log('supplier.created', $supplier, new: $supplier->only(['name', 'document']), userId: $user->id);

            return $supplier;
        });
    }

    public function update(Supplier $supplier, array $data, array $categoryIds, User $user): Supplier
    {
        return DB::transaction(function () use ($supplier, $data, $categoryIds, $user) {
            $supplier->fill($this->normalize($data));
            $changes = $supplier->getDirty();
            $old = array_intersect_key($supplier->getRawOriginal(), $changes);
            $supplier->save();
            $this->syncCategories($supplier, $categoryIds);
            if ($changes) {
                $this->audit->log('supplier.updated', $supplier, $old, $changes, $user->id);
            }

            return $supplier;
        });
    }

    /** RF-081: fornecedor desativado some das novas cotações, mas continua nas antigas. */
    public function toggle(Supplier $supplier, User $user): Supplier
    {
        $supplier->is_active = ! $supplier->is_active;
        $supplier->save();
        $this->audit->log($supplier->is_active ? 'supplier.activated' : 'supplier.deactivated', $supplier, userId: $user->id);

        return $supplier;
    }

    private function syncCategories(Supplier $supplier, array $categoryIds): void
    {
        // O pivot guarda a empresa para a FK composta (category_supplier)
        $supplier->categories()->syncWithPivotValues($categoryIds, ['organization_id' => $supplier->organization_id]);
    }

    private function normalize(array $data): array
    {
        if (array_key_exists('document', $data)) {
            $data['document'] = filled($data['document']) ? preg_replace('/\D/', '', $data['document']) : null;
        }
        if (isset($data['state'])) {
            $data['state'] = strtoupper($data['state']);
        }

        return $data;
    }
}

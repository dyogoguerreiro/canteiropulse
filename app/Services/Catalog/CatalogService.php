<?php

namespace App\Services\Catalog;

use App\Models\CatalogItem;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Decimal;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Regras do catálogo de materiais e serviços (RF-059 a RF-073, RN-023 a RN-025). */
class CatalogService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param class-string<CatalogItem> $class */
    public function create(string $class, array $data, User $user): CatalogItem
    {
        $item = new $class(Arr::except($data, 'reference_price'));
        $item->reference_price = Decimal::money((string) ($data['reference_price'] ?? '0'));
        $item->save();
        $this->audit->log($item->kind().'.created', $item, new: $item->only(['code', 'description', 'reference_price']), userId: $user->id);

        return $item;
    }

    /**
     * Atualiza o cadastro. Se o preço de referência mudar, guarda o preço anterior no histórico (RN-025).
     * Cotações e orçamentos já gravados não mudam: eles têm cópia própria dos valores (CA-033).
     */
    public function update(CatalogItem $item, array $data, User $user): CatalogItem
    {
        return DB::transaction(function () use ($item, $data, $user) {
            $item->fill(Arr::except($data, 'reference_price'));
            $newPrice = Decimal::money((string) ($data['reference_price'] ?? $item->reference_price));

            if (Decimal::compare($newPrice, (string) $item->reference_price) !== 0) {
                $item->priceHistories()->create(['price' => $item->reference_price, 'new_price' => $newPrice, 'changed_by' => $user->id]);
                $item->reference_price = $newPrice;
            }

            $changes = $item->getDirty();
            $old = array_intersect_key($item->getRawOriginal(), $changes);
            $item->save();
            if ($changes) {
                $this->audit->log($item->kind().'.updated', $item, $old, $changes, $user->id);
            }

            return $item;
        });
    }

    /** RF-064: desativar em vez de excluir, para não perder o histórico das cotações. */
    public function toggle(CatalogItem $item, User $user): CatalogItem
    {
        $item->is_active = ! $item->is_active;
        $item->save();
        $this->audit->log($item->kind().($item->is_active ? '.activated' : '.deactivated'), $item, userId: $user->id);

        return $item;
    }
}

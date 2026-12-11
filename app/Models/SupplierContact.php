<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Contato comercial do fornecedor (RF-076). */
class SupplierContact extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['name', 'role', 'phone', 'email'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}

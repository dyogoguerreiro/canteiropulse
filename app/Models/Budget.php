<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Orçamento importado do Excel (só leitura). Reimportar cria uma nova revisão; a anterior fica "superseded". */
class Budget extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'revision', 'status', 'file_name', 'compositions_file_name', 'sheet', 'work', 'location', 'municipality',
        'regime', 'bdi_percent', 'price_tables', 'budget_date', 'declared_total', 'computed_total', 'warnings', 'imported_by',
    ];

    protected function casts(): array
    {
        return ['price_tables' => 'array', 'warnings' => 'array', 'budget_date' => 'date', 'bdi_percent' => 'string',
            'declared_total' => 'string', 'computed_total' => 'string'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BudgetItem::class)->orderBy('position');
    }

    public function compositions(): HasMany
    {
        return $this->hasMany(BudgetComposition::class);
    }
}

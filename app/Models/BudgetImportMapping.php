<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/**
 * Colunas de uma planilha própria indicadas pela empresa (etapa 9). Quando outro arquivo tiver o mesmo
 * cabeçalho, o mapeamento é aplicado sozinho.
 */
class BudgetImportMapping extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['name', 'header', 'columns', 'created_by'];

    protected function casts(): array
    {
        return ['header' => 'array', 'columns' => 'array'];
    }
}

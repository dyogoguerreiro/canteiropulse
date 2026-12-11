<?php

namespace App\Models;

/** Material do catálogo da empresa (RF-059 a RF-066). */
class Material extends CatalogItem
{
    protected $table = 'materials';

    public function kind(): string
    {
        return 'material';
    }
}

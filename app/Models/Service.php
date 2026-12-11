<?php

namespace App\Models;

/** Serviço do catálogo da empresa (RF-067 a RF-073). */
class Service extends CatalogItem
{
    protected $table = 'services';

    public function kind(): string
    {
        return 'service';
    }
}

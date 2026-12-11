<?php

use Symfony\Component\Finder\Finder;

// RNF-018: o CSS leva só os ícones usados (scripts/icones.mjs). Ícone novo sem gerar o CSS some da tela.
test('todo ícone usado nas telas está no CSS gerado', function () {
    $scss = file_get_contents(resource_path('scss/_icons.scss'));
    $finder = Finder::create()->files()->name(['*.php', '*.js'])->in([resource_path('views'), resource_path('js'), app_path()]);

    $missing = [];
    foreach ($finder as $file) {
        preg_match_all('/\bbi-[a-z0-9]+(?:-[a-z0-9]+)*/', $file->getContents(), $matches);
        foreach ($matches[0] as $icon) {
            if (! str_contains($scss, '.'.$icon.'::before')) {
                $missing[$icon] = $file->getRelativePathname();
            }
        }
    }

    expect($missing)->toBe([], 'Rode "node scripts/icones.mjs" para incluir os ícones novos.');
});

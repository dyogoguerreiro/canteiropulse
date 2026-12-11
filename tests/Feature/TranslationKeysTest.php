<?php

use Illuminate\Support\Arr;

// RF-145: toda chave de lang/pt_BR precisa existir em todos os outros idiomas cadastrados

function translationKeys(string $locale): array
{
    $keys = [];
    foreach (glob(lang_path("$locale/*.php")) as $file) {
        $group = basename($file, '.php');
        foreach (array_keys(Arr::dot(require $file)) as $key) {
            $keys[] = "$group.$key";
        }
    }

    return $keys;
}

test('RF-145 todas as chaves de tradução do pt_BR existem nos outros idiomas', function () {
    $reference = translationKeys('pt_BR');

    foreach (array_keys(config('app.available_locales')) as $locale) {
        $missing = array_diff($reference, translationKeys($locale));
        expect($missing)->toBeEmpty("Faltam em $locale: ".implode(', ', $missing));
    }
});

test('RF-145 os arquivos JSON de tradução existem para cada idioma', function () {
    foreach (array_keys(config('app.available_locales')) as $locale) {
        expect(file_exists(lang_path("$locale.json")))->toBeTrue("Falta lang/$locale.json");
    }
});

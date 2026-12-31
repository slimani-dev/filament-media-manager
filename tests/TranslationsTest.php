<?php

use Illuminate\Support\Arr;

it('has every English key, and no other, in each language', function (string $locale) {
    $keys = fn (string $locale): array => array_keys(Arr::dot(require __DIR__."/../resources/lang/{$locale}/media-manager.php"));

    expect($keys($locale))->toEqualCanonicalizing($keys('en'));
})->with(array_map('basename', glob(__DIR__.'/../resources/lang/*', GLOB_ONLYDIR)));

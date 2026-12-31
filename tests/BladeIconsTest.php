<?php

use Slimani\MediaManager\Tests\TestCase;

uses(TestCase::class);

it('does not depend on blade icon components, which apps may disable', function () {
    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../resources/views', FilesystemIterator::SKIP_DOTS));

    foreach ($views as $view) {
        expect(file_get_contents($view->getPathname()))->not->toContain('<x-heroicon-');
    }
});

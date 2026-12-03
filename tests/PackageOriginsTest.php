<?php

declare(strict_types=1);

use function DbCms\Distribution\verifyComposerOrigins;

require_once dirname(__DIR__).'/stubs/application/tools/verify-composer-origins.php';

it('requires the published package even when a path repository claims its version', function (): void {
    $package = ['name' => 'dbravoan/dbcms-core', 'version' => 'v0.0.3',
        'source' => ['type' => 'git', 'url' => 'https://example.test/core.git', 'reference' => 'abc'],
        'dist' => ['type' => 'zip', 'url' => 'https://example.test/core.zip', 'reference' => 'abc']];
    $versions = fn () => ['v0.0.3' => $package];
    verifyComposerOrigins(['packages' => [$package]], __DIR__, $versions);
    foreach (['source', 'dist'] as $origin) {
        $copy = $package;
        $copy[$origin]['reference'] = 'another';
        expect(fn () => verifyComposerOrigins(['packages' => [], 'packages-dev' => [$copy]], __DIR__, $versions))
            ->toThrow(RuntimeException::class, "$origin.reference");
    }
    $package['dist']['type'] = 'path';
    expect(fn () => verifyComposerOrigins(['packages' => [$package]], __DIR__, $versions))
        ->toThrow(RuntimeException::class, 'dbravoan/dbcms-core procede de un repositorio path');
});

it('accepts a project-owned relative package and rejects an external path', function (): void {
    $root = dirname(__DIR__);
    $package = ['name' => 'site/example', 'dist' => ['type' => 'path', 'url' => 'vendor/symfony/console']];
    verifyComposerOrigins(['packages' => [$package]], $root, fn () => []);
    $package['dist']['url'] = '../elsewhere';
    expect(fn () => verifyComposerOrigins(['packages' => [$package]], $root, fn () => []))
        ->toThrow(RuntimeException::class, 'site/example');
    $package['dist'] = ['type' => 'zip', 'url' => 'file:///outside/package.zip'];
    expect(fn () => verifyComposerOrigins(['packages' => [$package]], $root, fn () => []))
        ->toThrow(RuntimeException::class, 'origen dist local');
});

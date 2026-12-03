<?php

declare(strict_types=1);

namespace DbCms\Distribution;

/** Check the locked download and its fallback against the same published release. */
function verifyComposerOrigins(array $lock, string $root, callable $publishedVersions): void
{
    if (! isset($lock['packages']) || ! is_array($lock['packages'])) {
        throw new \RuntimeException('composer.lock no contiene un listado de paquetes.');
    }

    foreach (array_merge($lock['packages'], $lock['packages-dev'] ?? []) as $package) {
        $name = $package['name'];
        if (! preg_match('~^[a-z0-9_.-]+/[a-z0-9_.-]+$~D', $name)) {
            throw new \RuntimeException('Nombre de paquete inválido en composer.lock.');
        }
        $official = str_starts_with($name, 'dbravoan/dbcms-');
        $dist = $package['dist'] ?? [];
        if (($dist['type'] ?? '') === 'path') {
            if ($official) {
                throw new \RuntimeException("$name procede de un repositorio path. Instala la versión publicada en Packagist.");
            }
            $url = $dist['url'] ?? '';
            $resolved = realpath($root.'/'.$url);
            if ($url === '' || str_starts_with($url, '/') || str_contains($url, ':') || str_contains($url, '\\')
                || $resolved === false || ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR) || ! is_file($resolved.'/composer.json')) {
                throw new \RuntimeException("$name necesita un módulo versionado dentro del proyecto con una ruta relativa.");
            }

            continue;
        }
        if (! $official) {
            foreach (['source', 'dist'] as $origin) {
                $url = $package[$origin]['url'] ?? null;
                if ($url === null) {
                    continue;
                }
                $remoteUrl = preg_match('~^[a-z][a-z0-9+.-]*://~i', $url) && ! str_starts_with(strtolower($url), 'file:');
                $sshUrl = preg_match('~^(?:[\w.-]+@)?[\w.-]{2,}:[^/].+~', $url) && ! str_starts_with(strtolower($url), 'file:');
                if (! $remoteUrl && ! $sshUrl) {
                    throw new \RuntimeException("$name usa un origen $origin local. Versiona el módulo con una ruta relativa del proyecto.");
                }
            }

            continue;
        }

        $version = $package['version'];
        $published = $publishedVersions($name, $version)[$version] ?? null;
        if ($published === null) {
            throw new \RuntimeException("$name $version no figura en Packagist.");
        }
        foreach (['source', 'dist'] as $origin) {
            foreach (['type', 'url', 'reference'] as $field) {
                $expected = $published[$origin][$field] ?? null;
                if (! is_string($expected) || $expected === '' || ($package[$origin][$field] ?? null) !== $expected) {
                    throw new \RuntimeException("$name $version tiene $origin.$field distinto del publicado en Packagist.");
                }
            }
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $root = getcwd();
        $lock = json_decode(file_get_contents($root.'/composer.lock'), true, flags: JSON_THROW_ON_ERROR);
        verifyComposerOrigins($lock, $root, static function (string $name, string $version): array {
            $suffix = str_starts_with($version, 'dev-') || str_ends_with($version, '-dev') ? '~dev' : '';
            $context = stream_context_create(['http' => ['timeout' => 20, 'user_agent' => 'dbCMS Installer']]);
            $json = @file_get_contents("https://repo.packagist.org/p2/{$name}{$suffix}.json", false, $context);
            if ($json === false) {
                throw new \RuntimeException("No se pudo consultar $name en Packagist.");
            }

            $metadata = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            $previous = [];
            foreach ($metadata['packages'][$name] as $entry) {
                // In Composer 2 metadata, omitted fields inherit the preceding release's value.
                $package = ($metadata['minified'] ?? null) === 'composer/2.0' ? array_replace($previous, $entry) : $entry;
                $previous = array_filter($package, static fn ($value) => $value !== '__unset');
                if ($previous['version'] === $version) {
                    return [$version => $previous];
                }
            }

            return [];
        });
    } catch (\Throwable $error) {
        fwrite(STDERR, 'dbCMS: '.$error->getMessage().PHP_EOL);
        exit(1);
    }
}

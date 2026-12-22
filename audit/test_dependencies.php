<?php

/**
 *  ____        _ _    ___  ____  _  _
 * / ___|  __ _| | |_ / _ \/ ___|| || |
 * \___ \ / _` | | __| | | \___ \| || |_
 *  ___) | (_| | | |_| |_| |___) |__   _|
 * |____/ \__,_|_|\__|\___/|____/   |_|
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (c) 2007-2026 Josep Sanz Campderrós
 * SPDX-License-Identifier: MIT
 * Licensed under the MIT License.
 * See the LICENSE file in the project root for full license information.
 */

declare(strict_types=1);

// phpcs:disable PSR1.Classes.ClassDeclaration
// phpcs:disable Squiz.Classes.ValidClassName
// phpcs:disable PSR1.Methods.CamelCapsMethodName
// phpcs:disable PSR1.Files.SideEffects

/**
 * Audit dependencies
 *
 * This test checks the inventory of the libraries in checklibs.txt, the metadata of the
 * Composer packages and the standalone PHPass library.
 */
use PHPUnit\Framework\TestCase;
use Composer\Semver\Semver;
use Symfony\Component\Yaml\Yaml;

require_once __DIR__ . '/../code/api/lib/semver/vendor/autoload.php';
require_once __DIR__ . '/../code/api/lib/yaml/vendor/autoload.php';

/**
 * Main class of this audit test
 *
 * The class does not need the audit instance.
 */
final class test_dependencies extends TestCase
{
    /**
     * Checklibs
     *
     * Checks that every bundled library is listed in checklibs.txt with its source.
     */
    public function test_checklibs(): void
    {
        $root = dirname(__DIR__);
        $tracked = [];
        $errors = [];
        foreach (file("$root/scripts/checklibs.txt", FILE_IGNORE_NEW_LINES) as $index => $line) {
            if (trim($line) === '' || str_starts_with($line, '#')) {
                continue;
            }
            $fields = explode('|', $line);
            if (count($fields) !== 4) {
                $errors[] = 'Invalid field count on line ' . ($index + 1);
                continue;
            }
            [$id, $url, $pattern, $encoded] = $fields;
            $reference = base64_decode($encoded, true);
            if (
                $id === '' || isset($tracked[$id]) || !filter_var($url, FILTER_VALIDATE_URL) ||
                trim($pattern) === '' || $reference === false || trim($reference) === ''
            ) {
                $errors[] = 'Invalid or duplicate entry on line ' . ($index + 1) . " ($id)";
            }
            $tracked[$id] = true;
        }
        $this->assertSame([], $errors, 'scripts/checklibs.txt');

        $catalogs = glob("$root/code/{api,web,apps/*}/lib/licenses.yaml", GLOB_BRACE);
        $this->assertContains("$root/code/api/lib/licenses.yaml", $catalogs);
        $this->assertContains("$root/code/web/lib/licenses.yaml", $catalogs);
        foreach ($catalogs as $catalog) {
            foreach (Yaml::parseFile($catalog) as $library) {
                // These two bundled fonts have no checklibs feed.
                if (!in_array($library['id'], ['atkinson', 'gorrisans'], true)) {
                    $this->assertArrayHasKey($library['id'], $tracked, $catalog);
                }
            }
        }
    }

    /**
     * Check advisories
     *
     * Checks that scripts/checkadvisories.txt contains the same dependencies than
     * scripts/checklibs.txt, active or commented when they have no advisories source, and that
     * the version of each bundled library is the version of its VERSION file.
     */
    public function test_checkadvisories(): void
    {
        $root = dirname(__DIR__);
        $ids = function (string $file) use ($root): array {
            $result = [];
            foreach (file("$root/scripts/$file", FILE_IGNORE_NEW_LINES) as $line) {
                if (trim($line) !== '') {
                    $result[] = ltrim(explode('|', $line)[0], '#');
                }
            }
            sort($result);
            return $result;
        };
        $this->assertSame($ids('checklibs.txt'), $ids('checkadvisories.txt'));
        $errors = [];
        foreach (file("$root/scripts/checkadvisories.txt", FILE_IGNORE_NEW_LINES) as $index => $line) {
            if (trim($line) === '' || str_starts_with($line, '#')) {
                continue;
            }
            $fields = explode('|', $line);
            if (
                count($fields) !== 4 || !preg_match('~^(npm|Packagist)/\S+$~', $fields[1]) ||
                trim($fields[2]) === '' || base64_decode($fields[3], true) === false
            ) {
                $errors[] = 'Invalid entry on line ' . ($index + 1);
                continue;
            }
            foreach (glob("$root/code/{api,web,apps/*}/lib/{$fields[0]}/VERSION", GLOB_BRACE) as $file) {
                if (trim(file_get_contents($file)) !== $fields[2]) {
                    $errors[] = "Version of {$fields[0]} differs from $file";
                }
            }
        }
        $this->assertSame([], $errors, 'scripts/checkadvisories.txt');
    }

    /**
     * Manifest
     *
     * Returns the decoded composer.json file.
     *
     * @file => the path of the file
     */
    private function manifest(string $file): array
    {
        $this->assertFileExists($file);
        return json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Versions
     *
     * Returns the versions of the installed packages by name.
     *
     * @packages => the packages of the lock or installed file
     */
    private function versions(array $packages): array
    {
        $versions = [];
        foreach ($packages as $package) {
            $versions[$package['name']] = [
                'version' => $package['version'],
                'source' => $package['source']['reference'] ?? null,
                'dist' => $package['dist']['reference'] ?? null,
            ];
        }
        $this->assertCount(count($packages), $versions);
        ksort($versions);
        return $versions;
    }

    /**
     * Composer packages
     *
     * Checks that the installed Composer packages match their manifests.
     */
    public function test_composer_packages(): void
    {
        $code = __DIR__ . '/../code';
        $pattern = "$code/{api,apps/*}/lib/*/{composer.json,composer.lock,vendor/composer/installed.json}";
        $roots = [];
        foreach (glob($pattern, GLOB_BRACE) as $file) {
            $dir = dirname($file, basename($file) === 'installed.json' ? 3 : 1);
            if ($dir !== "$code/api/lib/phpass") {
                $roots[$dir] = true;
            }
        }
        $this->assertNotEmpty($roots);
        foreach (array_keys($roots) as $dir) {
            $project = $this->manifest("$dir/composer.json");
            $locked = $this->manifest("$dir/composer.lock");
            $installed = $this->manifest("$dir/vendor/composer/installed.json");
            $versions = $this->versions($locked['packages']);
            $this->assertSame($versions, $this->versions($installed['packages']), $dir);
            foreach ($project['require'] as $name => $constraint) {
                if (str_contains($name, '/')) {
                    $this->assertArrayHasKey($name, $versions, $dir);
                    $version = $versions[$name]['version'];
                    $matches = Semver::satisfies($version, $constraint);
                    $this->assertTrue($matches, "$dir $name $version $constraint");
                }
            }
            foreach ($installed['packages'] as $package) {
                $path = "$dir/vendor/composer/" . $package['install-path'];
                $manifest = $this->manifest("$path/composer.json");
                $this->assertSame($package['name'], $manifest['name'], $path);
            }
        }
    }

    /**
     * Standalone PHPass
     *
     * Checks that the bundled PHPass library has its manifest, its code and its version.
     */
    public function test_standalone_phpass(): void
    {
        $dir = __DIR__ . '/../code/api/lib/phpass';
        $manifest = $this->manifest("$dir/composer.json");
        $this->assertSame('openwall/phpass', $manifest['name']);
        $this->assertFileExists("$dir/src/PasswordHash.php");
        $this->assertNotEmpty(trim(file_get_contents("$dir/VERSION")));
    }
}

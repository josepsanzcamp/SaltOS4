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
 * Audit deployment
 *
 * This test checks the production packaging of the web with makeapps.php and the gc cleanup
 * task of the temporary files and the attachments.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_deployment extends permission_profiles
{
    /**
     * Deployment
     *
     * Returns the configuration and checks that the runtime directories are inside the
     * private root.
     */
    private function deployment(): array
    {
        $config = $this->instance->configuration();
        foreach (['cache', 'temp', 'upload', 'trash', 'logs', 'files'] as $name) {
            // The data directory of the API is a link to the data of the installation
            $this->assertSame(realpath($config['root'] . "/data/$name"), $config['dirs'][$name . 'dir']);
        }
        return $config;
    }

    /**
     * Web package
     *
     * Builds the production tree twice from a development link and checks that only the
     * published files are copied.
     */
    public function test_web_package(): void
    {
        $base = $this->deployment()['dirs']['tempdir'] . '/audit-package';
        $this->assertTrue(mkdir($base, 0700));
        $public = [
            'example/js/main.min.js', 'example/js/main.js.map', 'example/js/module.mjs',
            'example/js/helper.js', 'example/css/style.css', 'example/locale/en/help.html',
            'tester/files/sample.txt',
        ];
        $excluded = [
            'example/js/main.js', 'example/xml/manifest.yaml', 'example/xml/dbschema.xml',
            'example/php/helper.php', 'example/lib/vendor/package/doc.html', 'example/files/sample.txt',
        ];
        foreach (array_merge($public, $excluded) as $file) {
            $path = "$base/apps/$file";
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0700, true);
            }
            file_put_contents($path, $file);
        }
        // Start with a development link and rebuild the production tree twice.
        mkdir("$base/web");
        $this->assertTrue(symlink('../apps', "$base/web/apps"));
        $script = dirname(__DIR__) . '/scripts/makeapps.php';
        foreach ([1, 2] as $pass) {
            $output = audit_instance::command([PHP_BINARY, $script, 'apps', 'web/apps'], '', $base);
            $this->assertEqualsCanonicalizing($public, explode("\n", trim($output)), "Build $pass");
            $this->assertFalse(is_link("$base/web/apps"));
            foreach ($public as $file) {
                $link = "$base/web/apps/$file";
                $this->assertTrue(is_link($link), $file);
                $this->assertSame("$base/apps/$file", realpath($link));
                $this->assertSame($file, file_get_contents($link));
            }
            foreach ($excluded as $file) {
                $this->assertFileExists("$base/apps/$file");
                $this->assertFileDoesNotExist("$base/web/apps/$file");
                $this->assertFalse(is_link("$base/web/apps/$file"));
            }
        }
    }

    /**
     * Collect files
     *
     * Runs the gc of the installation in its container and returns its answer, with the
     * real paths of the host, the gc reaches the data directory by the link of the API.
     */
    private function collect_files(): array
    {
        $output = $this->instance->php(['index.php', 'gc']);
        clearstatcache(true);
        $result = $this->instance->host_path(json_decode($output, true, 512, JSON_THROW_ON_ERROR));
        array_walk_recursive($result, function (&$path) {
            if (is_string($path) && is_dir(dirname($path))) {
                $path = realpath(dirname($path)) . '/' . basename($path);
            }
        });
        return $result;
    }

    /**
     * Temporary files
     *
     * Creates files of several ages in the runtime directories and checks that gc only
     * removes the expired ones of each directory.
     */
    public function test_temporary_files(): void
    {
        $config = $this->deployment();
        $expired = [];
        $kept = [];
        foreach (['cache', 'temp', 'upload', 'trash', 'logs', 'files'] as $name) {
            $dir = $config['dirs'][$name . 'dir'];
            foreach ([0, 2, 31] as $days) {
                $path = "$dir/audit-$days.txt";
                file_put_contents($path, "$name $days");
                $this->assertTrue(touch($path, time() - $days * 86400));
                $limit = match ($name) {
                    'cache', 'temp', 'upload' => 1,
                    'trash' => 30,
                    default => null,
                };
                if ($limit !== null && $days > $limit) {
                    $expired[] = $path;
                } else {
                    $kept[$path] = "$name $days";
                }
            }
        }
        $result = $this->collect_files();
        foreach ($expired as $path) {
            $this->assertContains($path, $result['gc_exec']['deleted']);
            $this->assertFileDoesNotExist($path);
        }
        foreach ($kept as $path => $contents) {
            $this->assertSame($contents, file_get_contents($path));
        }
    }

    /**
     * Attachment cleanup
     *
     * Checks that gc removes the old attachments of the trash and keeps the recent ones and
     * the files in use.
     */
    public function test_attachment_cleanup(): void
    {
        $config = $this->deployment();
        $id = $this->customers['alice'];
        $trash = [];
        foreach (['old', 'recent'] as $age) {
            $trash[] = $this->upload_text($id, "$age.txt", "Trash $age");
        }
        $update = $this->request('alice', "update/$id", ['addfiles' => $trash]);
        $this->assertSame('ok', $update['status']);
        $this->assertSame('ok', $this->request('eva', "delete/$id")['status']);
        $other = $this->request('alice', 'insert', ['name' => 'Staging', 'code' => 'STAGE']);
        $this->assertSame('ok', $other['status']);
        $uploads = [];
        foreach (['old', 'recent'] as $age) {
            $uploads[] = $this->upload_text((int)$other['created_id'], "$age.txt", "Upload $age");
        }
        $cases = [
            ['tbl_uploads', 'upload', $uploads, 2, 'Upload recent'],
            ['tbl_trash', 'trash', $trash, 31, 'Trash recent'],
        ];
        foreach ($cases as [$table, $dir, $files, $days]) {
            $path = $config['dirs'][$dir . 'dir'] . '/' . $files[0]['file'];
            $this->assertFileExists($path);
            $query = $this->db->prepare("UPDATE $table SET datetime = ? WHERE file = ?");
            $query->execute([date('Y-m-d H:i:s', time() - 86400 * $days), $files[0]['file']]);
            $this->assertSame(1, $query->rowCount());
        }
        $result = $this->collect_files();
        foreach ($cases as [$table, $dir, $files, , $contents]) {
            $base = $config['dirs'][$dir . 'dir'];
            $old = "$base/" . $files[0]['file'];
            $recent = $files[1]['file'];
            $this->assertSame([$old], $result["gc_$dir"]['deleted']);
            $this->assertFileDoesNotExist($old);
            $this->assertSame($contents, file_get_contents("$base/$recent"));
            $query = $this->db->prepare("SELECT file FROM $table WHERE file IN (?, ?)");
            $query->execute([$files[0]['file'], $recent]);
            $this->assertSame([$recent], $query->fetchAll(PDO::FETCH_COLUMN));
        }
    }
}

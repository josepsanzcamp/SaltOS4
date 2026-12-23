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
 * Audit configuration
 *
 * This test checks the configuration of the installation: the database driver, the
 * directories, the checks of Composer, the lifetime of the sessions, the directories of the
 * attachments and the personal filters.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_config extends permission_profiles
{
    /**
     * Installation
     *
     * Checks the database driver, the runtime directories inside the private root and their
     * checks.
     */
    public function test_installation(): void
    {
        $config = $this->instance->configuration();
        $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $this->assertSame("pdo_$driver", $config['driver']);
        $this->assertSame([], $config['composer']);
        $this->assertSame([], $config['errors']);
        $this->assertSame(['data/missing-upload not writable'], array_column($config['missing'], 'error'));

        // Audit creates the private root. SaltOS resolves the runtime directories inside it.
        $root = $config['root'];
        $this->assertSame(0, fileperms($root) & 0077);
        foreach (['logs', 'files', 'cache', 'temp', 'upload', 'trash', 'cron'] as $name) {
            $dir = $config['dirs'][$name . 'dir'];
            // The data directory of the API is a link to the data of the installation
            $this->assertSame(realpath("$root/data/$name"), $dir);
            $this->assertDirectoryIsWritable($dir);
            $this->assertSame(0, fileperms($dir) & 0077, $name);
        }
    }

    /**
     * Session lifetime
     *
     * Logs in the user and checks the lifetime of its session.
     *
     * @user     => the name of the profile
     * @expected => the expected lifetime in seconds
     */
    private function session_lifetime(string $user, int $expected): void
    {
        $login = $this->login($user);
        $this->assertSame('ok', $login['status']);
        $timezone = new DateTimeZone('Europe/Madrid');
        $created = new DateTimeImmutable($login['created_at'], $timezone);
        $expires = new DateTimeImmutable($login['expires_at'], $timezone);
        $seconds = $expires->getTimestamp() - $created->getTimestamp();
        $this->assertEqualsWithDelta($expected, $seconds, 1);
    }

    /**
     * Session policy
     *
     * Checks the default lifetime of the sessions and a short lifetime set in the
     * configuration.
     */
    public function test_session_policy(): void
    {
        $config = $this->instance->configuration();
        $this->assertSame(86400, (int)$config['short']);
        $this->assertSame(30 * 86400, (int)$config['long']);
        $this->session_lifetime('alice', 86400);

        // Override only the short lifetime in this case's private configuration.
        $path = $config['root'] . '/data/files/config.xml';
        $local = simplexml_load_file($path);
        $local->addChild('auth')->addChild('tokenshortexpires', '1800');
        $this->assertTrue($local->asXML($path));
        $changed = $this->instance->configuration();
        $this->assertSame(1800, (int)$changed['short']);
        $this->assertSame($config['long'], $changed['long']);
        $this->session_lifetime('bob', 1800);
    }

    /**
     * Attachment directories
     *
     * Follows an attachment from the upload directory to the files directory and to the
     * trash when its customer is deleted.
     */
    public function test_attachment_directories(): void
    {
        $dirs = $this->instance->configuration()['dirs'];
        $id = $this->customers['alice'];
        $text = "Audit attachment\n";
        $file = $this->upload_text($id, 'terms.txt', $text);
        $name = $file['file'];
        $this->assertNotEmpty($name);
        $this->assertSame(basename($name), $name);
        $upload = $dirs['uploaddir'] . '/' . $name;
        $stored = $dirs['filesdir'] . '/customers/' . $name;
        $trash = $dirs['trashdir'] . '/' . $name;
        $this->assertFileDoesNotExist($stored);
        $this->assertFileDoesNotExist($trash);
        $this->assertSame($text, file_get_contents($upload));

        $update = $this->request('alice', "update/$id", ['addfiles' => [$file]]);
        $this->assertSame('ok', $update['status']);
        clearstatcache(true);
        $this->assertFileDoesNotExist($upload);
        $this->assertSame($stored, realpath($stored));
        $this->assertSame($text, file_get_contents($stored));
        $this->assertFileDoesNotExist($trash);

        $this->assertSame('ok', $this->request('eva', "delete/$id")['status']);
        clearstatcache(true);
        $this->assertFileDoesNotExist($stored);
        $this->assertSame($trash, realpath($trash));
        $this->assertSame($text, file_get_contents($trash));
    }

    /**
     * Personal filters
     *
     * Checks that the saved filters of the list belong to each user.
     */
    public function test_personal_filters(): void
    {
        $key = 'app/customers/filter/region';
        $values = ['alice' => 'Vic', 'bob' => 'Girona', 'carol' => 'Barcelona'];
        foreach ($values as $user => $city) {
            $this->assertArrayNotHasKey($key, $this->request($user, 'list/filter'));
            $this->request($user, 'list/filter', [
                'name' => 'region', 'val' => json_encode(['city' => $city]),
            ]);
        }
        foreach ($values as $user => $city) {
            $filters = $this->request($user, 'list/filter');
            $this->assertSame(['city' => $city], json_decode($filters[$key], true, 512, JSON_THROW_ON_ERROR));
        }
        $this->request('alice', 'list/filter', ['name' => 'region', 'val' => null]);
        $this->assertArrayNotHasKey($key, $this->request('alice', 'list/filter'));
        foreach (['bob', 'carol'] as $user) {
            $filters = $this->request($user, 'list/filter');
            $this->assertSame(['city' => $values[$user]], json_decode($filters[$key], true));
        }
    }
}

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
 * Audit recovery
 *
 * This test checks a PHP restart between writes and the restoration of a backup into a clean
 * directory.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_recovery extends permission_profiles
{
    /**
     * History
     *
     * Returns the versions of the customer stored in the database.
     *
     * @db => the connection to the database
     * @id => the id of the customer
     */
    private function history(PDO $db, int $id): array
    {
        $rows = [];
        foreach (['control', 'version', 'log', 'files', 'notes'] as $table) {
            $field = $table === 'control' ? 'id' : 'reg_id';
            // The row with ver_id -1 is the cache of the last state, not a version
            $where = $table === 'version' ? 'AND ver_id != -1' : '';
            $query = $db->prepare("SELECT * FROM app_customers_$table WHERE $field = ? $where ORDER BY id");
            $query->execute([$id]);
            $rows[$table] = $query->fetchAll(PDO::FETCH_ASSOC);
            $this->assertNotEmpty($rows[$table], $table);
        }
        return $rows;
    }

    /**
     * Sign in
     *
     * Logs in the user in the given instance and returns the token.
     *
     * @target => the instance
     * @user   => the name of the profile
     */
    private function sign_in(audit_instance $target, string $user): string
    {
        $login = $target->request('auth/login', ['user' => "test_$user", 'pass' => $this->password]);
        $this->assertSame('ok', $login['status']);
        return $login['token'];
    }

    /**
     * HTTP restart
     *
     * Checks that the sessions, the permissions and the versions continue after a restart of
     * PHP between two writes.
     */
    public function test_http_restart(): void
    {
        $id = $this->customers['alice'];
        $this->assertSame('alice', $this->request('bob', "view/$id")['data']['name']);
        $this->denied($this->request('carol', "view/$id"), 'Before restart');
        $update = $this->request('alice', "update/$id", ['city' => 'Vic']);
        $this->assertSame('ok', $update['status']);
        $this->instance->restart();

        // Reuse the sessions issued before the server stopped.
        $this->assertSame('Vic', $this->request('bob', "view/$id")['data']['city']);
        $this->denied($this->request('carol', "view/$id"), 'After restart');
        $update = $this->request('alice', "update/$id", ['city' => 'Girona']);
        $this->assertSame('ok', $update['status']);
        $this->assertSame('Girona', $this->request('bob', "view/$id")['data']['city']);
        $query = $this->db->prepare('SELECT ver_id FROM app_customers_version
            WHERE reg_id = ? AND ver_id != -1 ORDER BY ver_id');
        $query->execute([$id]);
        $this->assertSame([1, 2, 3], array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN)));
    }

    /**
     * Customer recovery
     *
     * Restores a backup in a clean directory and checks the customer, its versions and its
     * attachment.
     */
    public function test_customer_recovery(): void
    {
        $id = $this->customers['alice'];
        $text = "Revisió de la còpia\nImport 25 €\n";
        $file = $this->upload_text($id, 'receipt.txt', $text);
        $update = $this->request('alice', "update/$id", [
            'city' => 'Vic', 'addfiles' => [$file], 'addnotes' => 'Before backup',
        ]);
        $this->assertSame('ok', $update['status']);
        $source = $this->instance->configuration()['root'];
        $attachment = "$source/data/files/customers/" . $file['file'];
        $this->assertSame($text, file_get_contents($attachment));
        $history = $this->history($this->db, $id);
        $this->assertSame($this->users['alice'], (int)$history['control'][0]['user_id']);
        $this->assertSame($this->groups['sales_a'], (int)$history['control'][0]['group_id']);
        $this->assertCount(2, $history['version']);
        $this->db = null;
        $this->instance->backup();
        // Remove the original after the archive is sealed, including its attachment.
        $this->assertSame('ok', $this->request('eva', "delete/$id")['status']);
        $this->assertFileDoesNotExist($attachment);

        $this->instance->with_recovery(function (audit_instance $target) use ($id, $source, $history, $text) {
            $config = $target->configuration();
            $this->assertNotSame($source, $config['root']);
            $this->assertSame(realpath($config['root'] . '/data/files'), $config['dirs']['filesdir']);
            $db = $target->connect();
            $this->assertSame($history, $this->history($db, $id));
            $bob = $this->sign_in($target, 'bob');
            $carol = $this->sign_in($target, 'carol');
            $alice = $this->sign_in($target, 'alice');
            $route = 'app/customers';
            $view = $target->request("$route/view/$id", [], $bob);
            $this->assertSame('Vic', $view['data']['city']);
            $this->assertSame(['Before backup'], array_column($view['data#2']['allnotes']['data'], 'note'));
            $files = $view['data#1']['allfiles']['data'];
            $this->assertSame(['receipt.txt'], array_column($files, 'name'));
            $download = "$route/view/download/" . $files[0]['id'];
            $response = $target->request($download, [], $bob);
            $this->assertSame($text, base64_decode($response['data'], true));
            $this->denied($target->request("$route/view/$id", [], $carol), 'Other team');
            $this->denied($target->request($download, [], $carol), 'Other team attachment');
            $changes = ['city' => 'Girona'];
            $this->denied($target->request("$route/update/$id", $changes, $bob), 'Teammate edit');
            $this->assertSame('Vic', $target->request("$route/view/$id", [], $bob)['data']['city']);
            $this->assertSame('ok', $target->request("$route/update/$id", $changes, $alice)['status']);
            $this->assertSame('Girona', $target->request("$route/view/$id", [], $bob)['data']['city']);
            $after = $this->history($db, $id);
            $this->assertSame($history['control'], $after['control']);
            $this->assertCount(3, $after['version']);
            $this->assertSame($history['version'], array_slice($after['version'], 0, 2));
            $this->assertSame($this->users['alice'], (int)$after['version'][2]['user_id']);
        });
    }
}

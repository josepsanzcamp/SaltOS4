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
 * Test perms
 *
 * This test performs some tests to validate the correctness
 * of the perms functions
 */

/**
 * Importing namespaces
 */
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\Depends;

/**
 * Loading helper function
 *
 * This file contains the needed function used by the unit tests
 */
require_once 'lib/utestlib.php';

/**
 * Main class of this unit test
 */
final class test_perms extends TestCase
{
    #[testdox('authtoken action')]
    /**
     * Authtoken
     *
     * This function execute the authtoken rest request, and must to get the
     * json with the valid token to continue in the nexts unit tests
     */
    public function test_authtoken(): array
    {
        $json = test_web_helper('auth/login', [
            'user' => 'admin',
            'pass' => 'admin',
        ], '', '');
        $this->assertSame($json['status'], 'ok');
        $this->assertSame(count($json), 5);
        $this->assertArrayHasKey('token', $json);
        return $json;
    }

    #[Depends('test_authtoken')]
    #[testdox('perms functions')]
    /**
     * perms test
     *
     * This test performs some tests to validate the correctness
     * of the perms functions
     */
    public function test_perms(array $json): void
    {
        $this->assertSame(check_user('dashboard', 'main'), true);
        $this->assertSame(check_user('customers', 'view'), false);
        $this->assertSame(check_sql('customers', 'view'), '1=0');
        $this->assertSame([], check_app_perm_ids('customers', 'view', [1, 2]));
        $this->assertSame(check_app_perm_id('dashboard', 'main'), true);
        $this->assertSame(check_app_perm_id('customers', 'view'), false);

        test_external_exec('php/perms1.php', 'phperror.log', 'app nada not found');
        test_external_exec('php/perms2.php', 'phperror.log', 'perm nada not found');
        test_external_exec('php/perms3.php', 'phperror.log', 'nada(nada) not found');

        $token = $json['token'];
        $row = execute_query("SELECT * FROM tbl_users_tokens WHERE token='$token'");
        // Pass the session only to the child processes and restore the request afterwards.
        $server = [];
        $environment = [];
        try {
            foreach (['token', 'remote_addr', 'user_agent'] as $field) {
                $key = 'SALTOS_TEST_' . strtoupper($field);
                $environment[$key] = getenv($key);
                putenv("$key=" . $row[$field]);
                $server[$field] = get_data("server/$field");
                set_data("server/$field", $row[$field]);
            }
            test_external_exec('php/perms5.php', 'phperror.log', 'internal error for');
            test_external_exec('php/perms6.php', '', '');
            test_external_exec('php/perms7.php', '', '');

            $this->assertSame(check_app_perm_id('users', 'view', null), false);
            $this->assertSame(check_app_perm_id('users', 'view', 0), false);
            $this->assertSame(check_app_perm_id('users', 'view', 1), true);
            $this->assertSame(__user_is_admin('users'), true);
            $this->assertSame('1=1', check_sql('customers', 'view'));
            $this->assertSame([], check_app_perm_ids('customers', 'view', []));

            set_data('server/token', 'a');
            set_data('server/remote_addr', 'b');
            set_data('server/user_agent', 'c');
            $this->assertSame(__user_is_admin('users'), false);
        } finally {
            foreach ($environment as $key => $value) {
                putenv($value === false ? $key : "$key=$value");
            }
            foreach ($server as $field => $value) {
                set_data("server/$field", $value);
            }
        }

        test_external_exec('php/perms4.php', 'phperror.log', 'actions must be an array');

        $this->assertSame(merge_data_actions([], []), []);
        $this->assertSame(merge_data_actions([], [
            [
                'app' => 'configlog',
                'action' => 'create',
            ],
        ]), []);
    }

    #[testdox('Customer permissions for ownership, sharing and batch selection')]
    public function test_customer_permissions(): void
    {
        $user = get_data('server/user');
        $tables = [];
        try {
            // These tables shadow the originals only on the current connection.
            foreach (['user', 'group'] as $type) {
                $table = "tbl_{$type}s_apps_perms";
                db_query("CREATE TEMPORARY TABLE $table (
                    {$type}_id INT, app_id INT, perm_id INT, allow INT, deny INT)");
                $tables[] = $table;
            }
            db_query('CREATE TEMPORARY TABLE app_customers (id INT)');
            $tables[] = 'app_customers';
            db_query('CREATE TEMPORARY TABLE app_customers_control (
                id INT, user_id INT, group_id INT, users_id VARCHAR(64), groups_id VARCHAR(64))');
            $tables[] = 'app_customers_control';

            set_data('server/user', 'admin');
            $uid = current_user();
            $gid = current_group();
            $this->assertGreaterThan(0, $uid);
            $this->assertGreaterThan(0, $gid);
            $app = app2id('customers');
            $query = 'INSERT INTO tbl_users_apps_perms VALUES (?, ?, ?, 1, 0)';
            foreach (['view|user', 'edit|user', 'delete|all'] as $perm) {
                db_query($query, [$uid, $app, perm2id($perm)]);
            }
            $query = 'INSERT INTO tbl_groups_apps_perms VALUES (?, ?, ?, ?, ?)';
            db_query($query, [$gid, $app, perm2id('list|group'), 1, 0]);
            db_query($query, [$gid, $app, perm2id('view|group'), 1, 0]);
            db_query($query, [$gid, $app, perm2id('delete|all'), 0, 1]);

            // Owned, same group, shared with user, shared with group, unrelated.
            $records = [
                1 => [$uid, -1, '', ''],
                2 => [-1, $gid, '', ''],
                3 => [-1, -1, "-1,$uid", ''],
                4 => [-1, -1, '', "-1,$gid"],
                5 => [-1, -1, '', ''],
            ];
            foreach ($records as $id => $control) {
                db_query('INSERT INTO app_customers VALUES (?)', [$id]);
                db_query('INSERT INTO app_customers_control VALUES (?, ?, ?, ?, ?)', [$id, ...$control]);
            }

            // List is group-only, view combines both scopes, edit is user-only.
            // A group denial overrides the individual delete grant.
            $expected = [
                'list' => [2, 4],
                'view' => [1, 2, 3, 4],
                'edit' => [1, 3],
                'delete' => [],
            ];
            $this->assertSame([3], check_app_perm_ids('customers', 'edit', [3, 4]));
            $ids = [1, 2, 3, 4, 5, 6]; // 6 does not exist
            foreach ($expected as $action => $allowed) {
                $batch = check_app_perm_ids('customers', $action, $ids);
                sort($batch);
                $this->assertSame($allowed, $batch, $action);
                foreach ($ids as $id) {
                    $actual = check_app_perm_id('customers', $action, $id);
                    $this->assertSame(in_array($id, $allowed, true), $actual, "$action $id");
                }
            }
        } finally {
            foreach (array_reverse($tables) as $table) {
                $query = "/*MYSQL DROP TEMPORARY TABLE $table *//*SQLITE DROP TABLE temp.$table */";
                db_query(parse_query($query));
            }
            set_data('server/user', $user);
            // Refresh the cached permissions for the restored identity.
            check_user('customers', 'view');
        }
    }
}

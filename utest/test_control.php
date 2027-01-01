<?php

/**
 *  ____        _ _    ___  ____  _  _
 * / ___|  __ _| | |_ / _ \/ ___|| || |
 * \___ \ / _` | | __| | | \___ \| || |_
 *  ___) | (_| | | |_| |_| |___) |__   _|
 * |____/ \__,_|_|\__|\___/|____/   |_|
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (c) 2007-2027 Josep Sanz Campderrós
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
 * Test control
 *
 * This test performs some tests to validate the correctness
 * of the control functions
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
require_once 'php/lib/control.php';
require_once 'php/lib/log.php';
require_once 'php/lib/version.php';
require_once 'php/lib/indexing.php';

/**
 * Main class of this unit test
 */
final class test_control extends TestCase
{
    #[testdox('control functions')]
    /**
     * control test
     *
     * This test performs some tests to validate the correctness
     * of the control functions
     */
    public function test_control(): void
    {
        $this->assertSame(make_control('dashboard', -1), -1);
        $this->assertSame(make_control('configlog', -1), -2);
        $this->assertSame(make_control('customers', -1), -3);
        $this->assertSame(make_control('customers', 1), -4);

        // This is only to force that the index exists
        make_control('customers', 1);

        $query = 'UPDATE app_customers SET id=-1 WHERE id=1';
        db_query($query);

        $this->assertSame(make_control('customers', 1), 2);

        $query = 'UPDATE app_customers SET id=1 WHERE id=-1';
        db_query($query);

        $this->assertSame(make_control('customers', 1), 1);
        $this->assertSame(make_control('customers', 1), -4);
    }

    #[testdox('log functions')]
    /**
     * log test
     *
     * This test performs some tests to validate the correctness
     * of the log functions
     */
    public function test_log(): void
    {
        $this->assertSame(make_log('dashboard', 'utest', -1), -1);
        $this->assertSame(make_log('emails', 'utest', -1), -2);
        $this->assertSame(make_log('customers', 'utest', ''), 1);
        $this->assertSame(make_log('customers', 'utest', '1'), 1);
        $this->assertSame(make_log('customers', 'utest', '1,2,3'), 1);
        $this->assertSame(make_log('customers', 'utest', '1', ''), 1);
        $this->assertSame(make_log('customers', 'utest', '1', '1'), 1);
        $this->assertSame(make_log('customers', 'utest', '1', '1,2,3'), 1);

        $this->assertSame(make_log_bypass('customers', 'utest', ['id' => 1]), ['id' => 1]);
        $this->assertSame(make_log_bypass('customers', 'utest', [['id' => 1]]), [['id' => 1]]);

        $this->assertSame(get_logs('dashboard', -1), -1);
        $this->assertSame(get_logs('emails', -1), -2);
        $this->assertSame(get_logs('customers', -1), []);

        $this->assertSame(del_log('dashboard', -1), -1);
        $this->assertSame(del_log('emails', -1), -2);
        $this->assertSame(del_log('customers', -1), -3);
        $this->assertSame(del_log('customers', 1), 1);
    }

    #[testdox('version functions')]
    /**
     * version test
     *
     * This test performs some tests to validate the correctness
     * of the version functions
     */
    public function test_version(): void
    {
        $this->assertSame(make_version('dashboard', -1), -1);
        $this->assertSame(make_version('emails', -1), -2);
        $this->assertSame(make_version('customers', -1), -3);
        $this->assertSame(make_version('customers', 1), 1);

        $this->assertSame(get_version('dashboard', -1), -1);
        $this->assertSame(get_version('emails', -1), -2);
        $this->assertSame(get_version('customers', -1, -1), -3);
        $this->assertSame(get_version('customers', 1, -1), -3);
        $this->assertSame(get_version('customers', -1), []);

        $this->assertSame(del_version('dashboard', -1), -1);
        $this->assertSame(del_version('emails', -1), -2);
        $this->assertSame(del_version('customers', -1), -3);
        $this->assertSame(del_version('customers', 1), 1);
    }

    #[testdox('version cache')]
    /**
     * version cache test
     *
     * This test checks that the row with ver_id -1 keeps the last state, the same state
     * that get_version restores from all the versions, also after a del_version
     */
    public function test_version_cache(): void
    {
        $table = 'app_emails_accounts';
        $query = prepare_insert_query($table, ['email_name' => 'utest cache']);
        db_query(...$query);
        $id = intval(execute_query("SELECT MAX(id) FROM $table"));
        db_query("DELETE FROM {$table}_version WHERE reg_id = ?", [$id]);
        $cache = function () use ($table, $id) {
            $query = "SELECT data, hash FROM {$table}_version WHERE reg_id = ? AND ver_id = -1";
            $row = execute_query($query, [$id]);
            $query = "SELECT hash FROM {$table}_version
                WHERE reg_id = ? AND ver_id != -1 ORDER BY id DESC LIMIT 1";
            $this->assertSame(execute_query($query, [$id]), $row['hash']);
            return unserialize(base64_decode($row['data'], true));
        };

        // The cache is created by the first version and updated by the next ones
        foreach (['one', 'two', 'three'] as $name) {
            db_query("UPDATE $table SET email_name = ? WHERE id = ?", [$name, $id]);
            $this->assertSame(make_version('emails_accounts', $id), 1);
            $this->assertSame(get_version('emails_accounts', $id, INF), $cache());
        }
        $query = "SELECT id FROM {$table}_version WHERE reg_id = ? AND ver_id = -1";
        $this->assertCount(1, execute_query_array($query, [$id]));
        $this->assertCount(3, get_version('emails_accounts', $id));

        // After a del_version the cache is old, the next version restores all the versions
        $this->assertSame(del_version('emails_accounts', $id), 1);
        db_query("UPDATE $table SET email_name = ? WHERE id = ?", ['four', $id]);
        $this->assertSame(make_version('emails_accounts', $id), 1);
        $this->assertSame(get_version('emails_accounts', $id, INF), $cache());
        $this->assertSame('four', $cache()[$table][$id]['email_name']);
        $this->assertCount(3, get_version('emails_accounts', $id));

        db_query("DELETE FROM $table WHERE id = ?", [$id]);
        db_query("DELETE FROM {$table}_version WHERE reg_id = ?", [$id]);
    }

    #[testdox('version of passwords')]
    /**
     * version passwords test
     *
     * This test checks that the versions keep a hash of the fields that store a password,
     * the same hash while the password is the same and a new hash when it changes
     */
    public function test_version_passwords(): void
    {
        require_once 'php/lib/password.php';
        $query = prepare_insert_query('app_emails_accounts', [
            'email_name' => 'utest',
            'pop3_pass' => 'secret1',
            'smtp_pass' => '',
        ]);
        db_query(...$query);
        $id = intval(execute_query('SELECT MAX(id) FROM app_emails_accounts'));
        $table = 'app_emails_accounts';
        // The id can be used by the versions left by other accounts that were removed
        db_query('DELETE FROM app_emails_accounts_version WHERE reg_id = ?', [$id]);

        // The first version keeps a hash of the password and the empty passwords as is
        $this->assertSame(make_version('emails_accounts', $id), 1);
        $hash1 = get_version('emails_accounts', $id, 1)[$table][$id]['pop3_pass'];
        $this->assertNotSame('secret1', $hash1);
        $this->assertSame(password_version_hash('secret1'), $hash1);
        $this->assertSame('', get_version('emails_accounts', $id, 1)[$table][$id]['smtp_pass']);

        // Other change keeps the same hash, so the password is not in its diff
        db_query('UPDATE app_emails_accounts SET email_name = ? WHERE id = ?', ['utest2', $id]);
        $this->assertSame(make_version('emails_accounts', $id), 1);
        $this->assertSame($hash1, get_version('emails_accounts', $id, 2)[$table][$id]['pop3_pass']);
        $query = 'SELECT data FROM app_emails_accounts_version WHERE reg_id = ? AND ver_id = 2';
        $diff = unserialize(base64_decode(execute_query($query, [$id]), true));
        $this->assertArrayNotHasKey('pop3_pass', $diff[$table][$id]);

        // A new password keeps a new hash
        db_query('UPDATE app_emails_accounts SET pop3_pass = ? WHERE id = ?', ['secret2', $id]);
        $this->assertSame(make_version('emails_accounts', $id), 1);
        $hash3 = get_version('emails_accounts', $id, 3)[$table][$id]['pop3_pass'];
        $this->assertNotSame($hash1, $hash3);
        $this->assertSame(password_version_hash('secret2'), $hash3);

        // No version contains the passwords
        $query = 'SELECT data FROM app_emails_accounts_version WHERE reg_id = ?';
        foreach (execute_query_array($query, [$id]) as $data) {
            $this->assertStringNotContainsString('secret', base64_decode($data, true));
        }

        db_query('DELETE FROM app_emails_accounts WHERE id = ?', [$id]);
        db_query('DELETE FROM app_emails_accounts_version WHERE reg_id = ?', [$id]);
    }

    #[testdox('version of encrypted passwords')]
    /**
     * version of encrypted passwords test
     *
     * This test validates that the password fields are stored encrypted when the config has
     * a key, that they are decrypted to be shown and that the versions keep the hash of the
     * decrypted value, so a new encryption of the same password is not a change
     */
    public function test_version_encrypted_passwords(): void
    {
        require_once 'php/lib/password.php';
        $old = get_config('server/cryptkey');
        set_config('server/cryptkey', 'utest');
        $table = 'app_emails_accounts';

        // The password is stored encrypted and the empty passwords as is
        $query = prepare_insert_query($table, [
            'email_name' => 'utest',
            'pop3_pass' => 'secret1',
            'smtp_pass' => '',
        ]);
        db_query(...$query);
        $id = intval(execute_query("SELECT MAX(id) FROM $table"));
        db_query("DELETE FROM {$table}_version WHERE reg_id = ?", [$id]);
        $row = execute_query("SELECT * FROM $table WHERE id = ?", [$id]);
        $this->assertNotSame('secret1', $row['pop3_pass']);
        $this->assertSame('', $row['smtp_pass']);
        $cipher1 = $row['pop3_pass'];
        $row = password_decrypt_row($table, $row);
        $this->assertSame('secret1', $row['pop3_pass']);
        $this->assertSame('', $row['smtp_pass']);
        $this->assertSame(null, password_decrypt_row($table, null));

        // The versions keep the hash of the decrypted password
        $this->assertSame(make_version('emails_accounts', $id), 1);
        $hash1 = get_version('emails_accounts', $id, 1)[$table][$id]['pop3_pass'];
        $this->assertSame(password_version_hash('secret1'), $hash1);

        // The same password encrypted again is not a change
        $query = prepare_update_query($table, ['pop3_pass' => 'secret1'], ['id' => $id]);
        db_query(...$query);
        $cipher2 = execute_query("SELECT pop3_pass FROM $table WHERE id = ?", [$id]);
        $this->assertNotSame($cipher1, $cipher2);
        $this->assertSame(make_version('emails_accounts', $id), 1);
        $this->assertSame($hash1, get_version('emails_accounts', $id, 2)[$table][$id]['pop3_pass']);

        // The make functions encrypt too, but never the where parts
        $query = make_update_query($table, ['pop3_pass' => 'secret1'], ['id' => $id]);
        $this->assertStringNotContainsString('secret1', $query);
        $query = prepare_where_query($table, ['pop3_pass' => 'secret1']);
        $this->assertSame(['secret1'], $query[1]);

        db_query("DELETE FROM $table WHERE id = ?", [$id]);
        db_query("DELETE FROM {$table}_version WHERE reg_id = ?", [$id]);
        set_config('server/cryptkey', $old);
    }

    #[testdox('change of the key of the passwords')]
    /**
     * change of the key of the passwords test
     *
     * This test validates the change of the key of the password fields, from the values that
     * are not encrypted to a key, from a key to other key and from a key to no encryption,
     * that it can be repeated and that the versions are not changed
     */
    public function test_password_cryptkey(): void
    {
        require_once 'php/lib/password.php';
        $old = get_config('server/cryptkey');
        set_config('server/cryptkey', '');
        $table = 'app_emails_accounts';
        $query = prepare_insert_query($table, [
            'email_name' => 'utest',
            'pop3_pass' => 'secret1',
            'smtp_pass' => '',
        ]);
        db_query(...$query);
        $id = intval(execute_query("SELECT MAX(id) FROM $table"));
        db_query("DELETE FROM {$table}_version WHERE reg_id = ?", [$id]);
        $this->assertSame(make_version('emails_accounts', $id), 1);
        $versions = execute_query_array("SELECT * FROM {$table}_version WHERE reg_id = ?", [$id]);
        $value = fn () => execute_query("SELECT pop3_pass FROM $table WHERE id = ?", [$id]);

        // From the values that are not encrypted to a key, and repeated
        $this->assertGreaterThanOrEqual(1, password_cryptkey('', 'key1')[$table]);
        $this->assertNotSame('secret1', $value());
        $this->assertSame('secret1', password_decrypt($value(), 'key1'));
        $cipher = $value();
        password_cryptkey('', 'key1');
        $this->assertSame($cipher, $value());

        // From a key to other key
        set_config('server/cryptkey', 'key1');
        $this->assertGreaterThanOrEqual(1, password_cryptkey('key1', 'key2')[$table]);
        $this->assertSame('secret1', password_decrypt($value(), 'key2'));
        $this->assertSame($value(), password_decrypt($value(), 'key1'));

        // From a key to no encryption
        set_config('server/cryptkey', 'key2');
        $this->assertGreaterThanOrEqual(1, password_cryptkey('key2', '')[$table]);
        $this->assertSame('secret1', $value());
        $this->assertSame('', execute_query("SELECT smtp_pass FROM $table WHERE id = ?", [$id]));

        // The versions are not changed
        $query = "SELECT * FROM {$table}_version WHERE reg_id = ?";
        $this->assertSame($versions, execute_query_array($query, [$id]));

        db_query("DELETE FROM $table WHERE id = ?", [$id]);
        db_query("DELETE FROM {$table}_version WHERE reg_id = ?", [$id]);
        set_config('server/cryptkey', $old);
    }

    #[testdox('indexing functions')]
    /**
     * indexing test
     *
     * This test performs some tests to validate the correctness
     * of the indexing functions
     */
    public function test_indexing(): void
    {
        $this->assertSame(make_index('dashboard', -1), -1);
        $this->assertSame(make_index('configlog', -1), -2);
        $this->assertSame(make_index('customers', -1), -3);

        // This is only to force that the index exists
        make_index('customers', 1);

        $query = 'UPDATE app_customers SET id=-1 WHERE id=1';
        db_query($query);

        $this->assertSame(make_index('customers', 1), 3);

        $query = 'UPDATE app_customers SET id=1 WHERE id=-1';
        db_query($query);

        $this->assertSame(make_index('customers', 1), 1);
        $this->assertSame(make_index('customers', 1), 2);

        // This is for get coverage in the subtables part
        $this->assertSame(make_index('invoices', 1), 2);
    }

    #[testdox('integrity functions')]
    /**
     * integrity test
     *
     * This test performs some tests to validate the correctness of the
     * integrity function, that periodically scans every app table
     * looking for drift against its control table and repairs it via
     * make_control()
     */
    public function test_integrity(): void
    {
        // Ensure a known-synced starting point
        make_control('customers', 1);

        // Desync: the main row moves to id=-1, leaving a stale control
        // row at id=1 (main table orphan, second loop) and a main row
        // without a control row at id=-1 (control table orphan, first loop)
        $query = 'UPDATE app_customers SET id=-1 WHERE id=1';
        db_query($query);

        $total = integrity();
        $this->assertGreaterThanOrEqual(2, $total);

        // id=1's stale control row must have been removed
        $this->assertSame(make_control('customers', 1), -3);
        // id=-1's control row must have been created
        $this->assertSame(make_control('customers', -1), -4);

        // Restore: move the row back to id=1, drop the now-stale id=-1
        // control row, and recreate id=1's control row so the DB is
        // left exactly as synced as it was found
        $query = 'UPDATE app_customers SET id=1 WHERE id=-1';
        db_query($query);
        $query = 'DELETE FROM app_customers_control WHERE id=-1';
        db_query($query);
        $this->assertSame(make_control('customers', 1), 1);
        $this->assertSame(make_control('customers', 1), -4);
    }
}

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
 * Test dbschema
 *
 * This test performs some tests to validate the correctness
 * of the dbschema functions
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
require_once 'php/lib/dbschema.php';

/**
 * Main class of this unit test
 */
final class test_dbschema extends TestCase
{
    #[testdox('dbschema functions')]
    /**
     * dbschema test
     *
     * This test performs some tests to validate the correctness
     * of the dbschema functions
     */
    public function test_dbschema(): void
    {
        //~ $query = 'CREATE TABLE tbl_one (' .
            //~ 'id INTEGER PRIMARY KEY AUTO_INCREMENT' .
            //~ ') ENGINE=Aria CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
        //~ db_query($query);

        $query = 'CREATE TABLE tbl_utest (' .
            'id INTEGER PRIMARY KEY AUTO_INCREMENT' .
            ') ENGINE=Aria CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
        db_query($query);

        // The changes are detected using the hashes of each table, by this
        // reason the hash of each modified table is invalidated too

        $query = 'ALTER TABLE tbl_config
            ADD nada INTEGER';
        db_query($query);
        set_config('xml/dbschema.xml/tbl_config/fields', 'nada', 0);

        $query = 'DROP INDEX token ON tbl_users_tokens';
        db_query($query);

        $query = 'CREATE INDEX token ON tbl_users_tokens(expires_at)';
        db_query($query);
        set_config('xml/dbschema.xml/tbl_users_tokens/indexes', 'nada', 0);

        $query = 'ALTER TABLE tbl_users
            RENAME TO __tbl_users__';
        db_query($query);

        $query = 'ALTER TABLE tbl_perms
            ADD nada INTEGER';
        db_query($query);

        $query = 'ALTER TABLE tbl_perms
            RENAME TO __tbl_perms__';
        db_query($query);
        set_config('xml/dbschema.xml/tbl_perms/fields', 'nada', 0);

        $query = 'DROP TABLE tbl_apps';
        db_query($query);

        $query = 'CREATE INDEX nada ON tbl_groups(active)';
        db_query($query);
        set_config('xml/dbschema.xml/tbl_groups/indexes', 'nada', 0);

        set_config('xml/dbschema.xml', 'nada', 0);
        set_config('xml/dbstatic.xml', 'nada', 0);
        $this->assertFalse(__dbschema_check());
        $this->assertFalse(__dbstatic_check());
        db_schema();
        db_schema();
        db_static();
        db_static();
        $this->assertTrue(__dbschema_check());
        $this->assertTrue(__dbstatic_check());

        // The hash of the fields must force the regeneration of the table and
        // their indexes, and the hash of the indexes only the indexes
        set_config('xml/dbschema.xml/tbl_groups/fields', 'nada', 0);
        $output = db_schema();
        $this->assertContains('Alter tbl_groups', $output);
        $this->assertSame(strlen(get_config('xml/dbschema.xml/tbl_groups/fields', 0)), 32);
        $this->assertSame([], db_schema());

        $indexes = get_indexes('tbl_users_tokens');
        $this->assertTrue(count($indexes) > 0);
        set_config('xml/dbschema.xml/tbl_users_tokens/indexes', 'nada', 0);
        $output = db_schema();
        $this->assertContains('Create token on tbl_users_tokens', $output);
        $this->assertNotContains('Alter tbl_users_tokens', $output);
        $this->assertEquals($indexes, get_indexes('tbl_users_tokens'));
        $this->assertSame([], db_schema());
        $this->assertSame(strlen(__dbschema_hash()), 32);
        $this->assertSame(strlen(__dbstatic_hash()), 32);

        //~ $query = 'DROP TABLE tbl_one';
        //~ db_query($query);

        $query = 'DROP TABLE __tbl_utest__';
        db_query($query);

        $tables = get_tables_from_dbschema();
        $this->assertIsArray($tables);
        $this->assertTrue(count($tables) > 0);

        $fields = get_fields_from_dbschema('tbl_users');
        $this->assertIsArray($fields);
        $this->assertTrue(count($fields) > 0);

        $fields = get_fields_from_dbschema('nada');
        $this->assertIsArray($fields);
        $this->assertTrue(count($fields) === 0);

        $indexes = get_indexes_from_dbschema('tbl_users');
        $this->assertIsArray($indexes);
        $this->assertTrue(count($indexes) > 0);

        //~ $ignores = get_ignores_from_dbschema();
        //~ $this->assertIsArray($ignores);
        //~ $this->assertTrue(count($ignores) > 0);

        $fulltext = get_fulltext_from_dbschema();
        $this->assertIsArray($fulltext);
        $this->assertTrue(count($fulltext) > 0);

        $fkeys = get_fkeys_from_dbschema('tbl_users');
        $this->assertIsArray($fkeys);
        $this->assertTrue(count($fkeys) > 0);

        $fkeys = get_fkeys_from_dbschema('nada');
        $this->assertIsArray($fkeys);
        $this->assertTrue(count($fkeys) === 0);

        $passwords = get_passwords_from_dbschema('app_emails_accounts');
        $this->assertSame(['pop3_pass', 'smtp_pass'], $passwords);

        $passwords = get_passwords_from_dbschema('nada');
        $this->assertSame([], $passwords);

        $apps = get_apps_from_dbstatic();
        $this->assertIsArray($apps);
        $this->assertTrue(count($apps) > 0);

        $field = get_field_from_dbstatic('customers');
        $this->assertSame($field, 'name');

        test_external_exec('php/dbschema1.php', 'phperror.log', 'Unknown fn nada');
        test_external_exec('php/dbschema2.php', 'phperror.log', 'Unknown fn nada');

        $file = 'data/logs/phperror.log';
        $this->assertFileDoesNotExist($file);

        $json = test_web_helper('setup', [], '', '');
        $this->assertArrayHasKey('error', $json);
        $this->assertFileExists($file);
        $this->assertTrue(words_exists('permission denied', file_get_contents($file)));
        unlink($file);

        $json = test_cli_helper('setup', [], '', '', '');
        $this->assertArrayHasKey('db_schema', $json);
        $this->assertArrayHasKey('db_static', $json);

        // The auth/forcenewpass only applies when the admin is created, never to an existing admin
        global $_CONFIG;
        $old = $_CONFIG['auth'];
        $_CONFIG['auth']['forcenewpass'] = '1';
        $query = 'SELECT id, active FROM tbl_users_passwords WHERE user_id = 1 ORDER BY id DESC LIMIT 1';
        $before = execute_query($query);
        require_once 'php/lib/setup.php';
        $this->assertSame(0, setup()['tbl_users_passwords']);
        $this->assertSame($before, execute_query($query));
        $_CONFIG['auth'] = $old;
    }

    #[testdox('sql functions')]
    /**
     * sql test
     *
     * This test performs some tests to validate the correctness
     * of the sql functions
     */
    public function test_sql(): void
    {
        $xml = '<table name="app_customers_index">
            <fields>
                <field name="id" type="/*MYSQL INTEGER *//*SQLITE INTEGER */" pkey="true"/>
                <field name="search" type="MEDIUMTEXT"/>
            </fields>
            <indexes>
                <index fulltext="true" fields="search"/>
            </indexes>
        </table>';
        $tablespec = xml2array($xml);
        $query = parse_query(__dbschema_create_table($tablespec['table']));
        $this->assertSame($query, 'CREATE TABLE app_customers_index (' .
            'id INTEGER PRIMARY KEY AUTO_INCREMENT,' .
            'search MEDIUMTEXT NULL' .
            ') ENGINE=Mroonga CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

        $xml = '<index name="tbl_utest_search" table="tbl_utest" fulltext="true" fields="search"/>';
        $indexspec = xml2array($xml);
        $query = parse_query(__dbschema_create_index($indexspec['index']));
        $this->assertSame($query, 'CREATE FULLTEXT INDEX tbl_utest_search ON tbl_utest (search) ' .
            "TOKENIZER='TokenBigramSplitSymbolAlphaDigit'");

        $query = 'DROP TABLE tbl_utest';
        db_query($query);

        $xml = '<table name="tbl_utest">
            <fields>
                <field name="id" type="/*MYSQL INTEGER *//*SQLITE INTEGER */" pkey="true"/>
                <field name="user_id" type="INTEGER" fkey="tbl_users"/>
                <field name="key" type="VARCHAR(255)"/>
                <field name="val" type="VARCHAR(255)" null="false" default=""/>
                <field name="val1" type="INTEGER" null="false" default="0"/>
                <field name="val2" type="DECIMAL(9,2)" null="false" default="0"/>
                <field name="val3" type="DATE" null="false" default="0000-00-00"/>
                <field name="val4" type="TIME" null="false" default="00:00:00"/>
                <field name="val5" type="DATETIME" null="false" default="0000-00-00 00:00:00"/>
            </fields>
        </table>';
        $tablespec = xml2array($xml);
        $query = parse_query(__dbschema_create_table($tablespec['table']));
        $this->assertSame($query, 'CREATE TABLE tbl_utest (' .
            'id INTEGER PRIMARY KEY AUTO_INCREMENT,' .
            'user_id INTEGER NULL,' .
            '`key` VARCHAR(255) NULL,' .
            "val VARCHAR(255) NOT NULL DEFAULT ''," .
            'val1 INTEGER NOT NULL DEFAULT 0,' .
            'val2 DECIMAL(9,2) NOT NULL DEFAULT 0,' .
            "val3 DATE NOT NULL DEFAULT '0000-00-00'," .
            "val4 TIME NOT NULL DEFAULT '00:00:00'," .
            "val5 DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00'," .
            'FOREIGN KEY (user_id) REFERENCES tbl_users (id)' .
            ') ENGINE=Aria CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        db_query($query);

        $query = make_insert_query('tbl_utest', [
            'id' => 1,
            'val' => 'nada',
            'val1' => '1',
            'val2' => '3.141592',
            'val3' => '0000-00-00',
            'val4' => '00:00:00',
            'val5' => '0000-00-00 00:00:00',
        ]);
        $this->assertSame($query, 'INSERT INTO tbl_utest(id,val,val1,val2,val3,val4,val5) ' .
            "VALUES('1','nada','1','3.141592','0000-00-00','00:00:00','0000-00-00 00:00:00')");
        db_query($query);

        $query = make_update_query('tbl_utest', [
            'val' => 'nada',
            'val1' => '1',
            'val2' => '3.141592',
            'val3' => '9999-99-99',
            'val4' => '99:99:99',
            'val5' => '9999-99-99 99:99:99',
        ], [
            'id' => 1,
        ]);
        $this->assertSame($query, "UPDATE tbl_utest SET val='nada',val1='1',val2='3.141592'," .
            "val3='9999-12-31',val4='23:59:59',val5='9999-12-31 23:59:59' WHERE (id='1')");
        db_query($query);

        $query = __dbschema_insert_from_select('tbl_utest', 'tbl_utest');
        $this->assertSame($query, 'INSERT INTO tbl_utest(id,user_id,`key`,val,val1,val2,val3,val4,val5) ' .
            'SELECT id,user_id,`key`,val,val1,val2,val3,val4,val5 FROM tbl_utest');

        $query = 'DROP TABLE tbl_utest';
        db_query($query);

        $query = __dbschema_alter_table('a', 'b');
        $this->assertSame($query, 'ALTER TABLE a RENAME TO b');

        $query = __dbschema_insert_from_select('tbl_config', 'tbl_config');
        $this->assertSame($query, 'INSERT INTO tbl_config(id,user_id,`key`,val) ' .
            'SELECT id,user_id,`key`,val FROM tbl_config');

        $query = __dbschema_drop_table('a');
        $this->assertSame($query, 'DROP TABLE a');

        // The new fields must use the default value defined in the dbschema,
        // and the nulls of the source table must be replaced by this value in
        // the fields that not allow nulls, tbl_groups is used because their
        // active field is not null default 0
        $this->assertSame(['active' => '0'], get_defaults_from_dbschema('tbl_groups'));
        $this->assertSame([], get_defaults_from_dbschema('nada'));
        $this->assertSame(['active'], get_notnulls_from_dbschema('tbl_groups'));
        $this->assertSame([], get_notnulls_from_dbschema('nada'));

        $xml = '<table name="tbl_utest">
            <fields>
                <field name="id" type="/*MYSQL INTEGER *//*SQLITE INTEGER */" pkey="true"/>
                <field name="active" type="INTEGER"/>
                <field name="name" type="VARCHAR(255)"/>
            </fields>
        </table>';
        $tablespec = xml2array($xml);
        db_query(__dbschema_create_table($tablespec['table']));

        $id = intval(execute_query('SELECT MAX(id) FROM tbl_groups'));
        $id1 = $id + 1;
        $id2 = $id + 2;
        db_query("INSERT INTO tbl_utest(id,active,name) VALUES($id1,NULL,'utest null')");
        db_query("INSERT INTO tbl_utest(id,active,name) VALUES($id2,1,'utest one')");

        $query = __dbschema_insert_from_select('tbl_groups', 'tbl_utest');
        $this->assertSame($query, 'INSERT INTO tbl_groups(id,active,code,name,description,users_id) ' .
            "SELECT id,IFNULL(active,'0'),'',name,'','' FROM tbl_utest");
        db_query($query);

        $rows = execute_query_array("SELECT active FROM tbl_groups WHERE id IN ($id1,$id2) ORDER BY id ASC");
        $this->assertCount(2, $rows);
        $this->assertEquals(0, $rows[0]);
        $this->assertEquals(1, $rows[1]);

        db_query("DELETE FROM tbl_groups WHERE id IN ($id1,$id2)");
        db_query('DROP TABLE tbl_utest');

        $xml = '<indexes name="tbl_config" table="tbl_config" fields="user_id,key"/>';
        $indexspec = xml2array($xml);
        $query = __dbschema_create_index($indexspec['indexes']);
        $this->assertSame($query, 'CREATE  INDEX tbl_config ON tbl_config (user_id,`key`) ');

        $query = parse_query(__dbschema_drop_index('tbl_config', 'tbl_config'));
        $this->assertSame($query, 'DROP INDEX tbl_config ON tbl_config');
    }
}

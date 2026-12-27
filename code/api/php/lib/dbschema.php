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

/**
 * Database schema helper module
 *
 * This fie contains useful functions related to database schema, allow to manage the entire database
 * schema, and too, allow to maintain contents of some tables using the dbstatic feature
 */

/**
 * DB Schema
 *
 * This function try to maintain the database structure, to do it, this feature uses the dbschema.xml
 * file to store the database structure.
 *
 * The changes are detected using two hashes for each table, one for the fields and another for the
 * indexes, they are computed from the dbschema.xml file and are stored in the config table when the
 * table or their indexes are created, a table without hashes or with different hashes is regenerated.
 */
function db_schema()
{
    $dbschema = eval_attr(xmlfiles2array(detect_apps_files('xml/dbschema.xml')));
    $dbschema = __dbschema_auto_apps($dbschema);
    $dbschema = __dbschema_auto_fkey($dbschema);
    $dbschema = __dbschema_auto_name($dbschema);
    $output = [];
    $hashes = [];
    if (is_array($dbschema) && isset($dbschema['tables']) && is_array($dbschema['tables'])) {
        $ignores = get_ignores_from_dbschema();
        $tables1 = array_diff(get_tables(), $ignores);
        $tables2 = array_diff(get_tables_from_dbschema(), $ignores);
        foreach ($tables1 as $table) {
            $isbackup = (substr($table, 0, 2) === '__' && substr($table, -2, 2) === '__');
            if (!$isbackup && !in_array($table, $tables2, true)) {
                $backup = "__{$table}__";
                db_query(__dbschema_alter_table($table, $backup));
                $output[] = "Rename $table to $backup";
            }
        }
        foreach ($dbschema['tables'] as $tablespec) {
            $table = $tablespec['#attr']['name'];
            if (!in_array($table, $tables2, true)) {
                continue;
            }
            $backup = "__{$table}__";
            $indexes = [];
            if (isset($tablespec['value']['indexes']) && is_array($tablespec['value']['indexes'])) {
                $indexes = $tablespec['value']['indexes'];
            }
            // These hashes identify the structure of the fields and the indexes
            // used to create the table, a table or their indexes are regenerated
            // when their hash is not found or is different to the stored hash
            $key1 = "xml/dbschema.xml/$table/fields";
            $key2 = "xml/dbschema.xml/$table/indexes";
            $hash1 = md5(serialize($tablespec['value']['fields']));
            $hash2 = md5(serialize($indexes));
            $bool1 = get_config($key1, 0) !== $hash1;
            $bool2 = get_config($key2, 0) !== $hash2;
            if (in_array($table, $tables1, true)) {
                if ($bool1) {
                    db_query(__dbschema_alter_table($table, $backup));
                    db_query(__dbschema_create_table($tablespec));
                    db_query(__dbschema_insert_from_select($table, $backup));
                    db_query(__dbschema_drop_table($backup));
                    $output[] = "Alter $table";
                    $bool2 = true;
                }
            } elseif (in_array($backup, $tables1, true)) {
                if ($bool1) {
                    db_query(__dbschema_create_table($tablespec));
                    db_query(__dbschema_insert_from_select($table, $backup));
                    db_query(__dbschema_drop_table($backup));
                    $output[] = "Alter $table from $backup";
                    $bool2 = true;
                } else {
                    db_query(__dbschema_alter_table($backup, $table));
                    $output[] = "Rename $backup to $table";
                }
            } else {
                db_query(__dbschema_create_table($tablespec));
                $output[] = "Create $table";
                $bool2 = true;
            }
            if ($bool2) {
                foreach (get_indexes($table) as $index => $fields) {
                    db_query(__dbschema_drop_index($index, $table));
                }
                foreach ($indexes as $indexspec) {
                    $indexspec['#attr']['table'] = $table;
                    $index = $indexspec['#attr']['name'];
                    db_query(__dbschema_create_index($indexspec));
                    $output[] = "Create $index on $table";
                }
            }
            if ($bool1) {
                $hashes[$key1] = $hash1;
            }
            if ($bool2) {
                $hashes[$key2] = $hash2;
            }
        }
    }
    foreach ($hashes as $key => $hash) {
        set_config($key, $hash, 0);
    }
    set_config('xml/dbschema.xml', __dbschema_hash(), 0);
    return $output;
}

/**
 * DB Schema hash
 *
 * This function returns the hash used by db_schema
 */
function __dbschema_hash()
{
    static $cache = [];
    $files = array_merge(
        detect_apps_files('xml/dbschema.xml'),
        detect_apps_files('xml/dbstatic.xml'),
        detect_apps_files('xml/manifest.yaml')
    );
    foreach ($files as $key => $val) {
        if (!isset($cache[$val])) {
            $cache[$val] = md5_file($val);
        }
        $files[$key] = $cache[$val];
    }
    return md5(serialize($files));
}

/**
 * DB Schema check
 *
 * This function returns the comparison between the old hash and the new hash
 */
function __dbschema_check()
{
    $hash1 = get_config('xml/dbschema.xml', 0);
    $hash2 = __dbschema_hash();
    return $hash1 === $hash2;
}

/**
 * DB Static
 *
 * This function try to maintain the database contents, to do it, this feature
 * uses the dbstatic.xml file to store the database contents that must to be
 * maintaned.
 *
 * This version of the db_static allow you to use a comma separated values in
 * fields as "id", start by "id_" or end by "_id"
 */
function db_static()
{
    $dbstatic = eval_attr(arrays2array(
        xmlfiles2array(detect_apps_files('xml/dbstatic.xml')),
        __manifest2dbstatic(detect_apps_files('xml/manifest.yaml')),
    ));
    $output = [];
    if (is_array($dbstatic) && isset($dbstatic['tables']) && is_array($dbstatic['tables'])) {
        $queries = [];
        foreach ($dbstatic['tables'] as $data) {
            $table = $data['#attr']['name'];
            if (isset($output[$table])) {
                continue;
            }
            $count = execute_query("SELECT COUNT(*) FROM $table");
            $query = "/*MYSQL TRUNCATE TABLE $table *//*SQLITE DELETE FROM $table */";
            $queries[] = [$query, null];
            $output[$table] = [
                'from' => $count,
                'to' => 0,
            ];
        }
        foreach ($dbstatic['tables'] as $data) {
            $table = $data['#attr']['name'];
            $rows = $data['value'];
            foreach ($rows as $row) {
                $temp = __dbstatic_insert($table, $row['#attr']);
                $queries = array_merge($queries, $temp);
                $output[$table]['to'] += count($temp);
            }
        }
        foreach ($queries as $query) {
            db_query(...$query);
        }
    }
    // This part fixes the perms in the tbl_apps_perms
    $queries = [];
    $table = 'tbl_apps_perms';
    $query = "/*MYSQL TRUNCATE TABLE $table *//*SQLITE DELETE FROM $table */";
    $queries[] = [$query, null];
    $output[$table]['to'] = 0;
    $query = "SELECT app_id, allow, deny, perms FROM $table";
    $rows = execute_query_array($query);
    foreach ($rows as $row) {
        $perms = explode(',', $row['perms']);
        $perms_id = [];
        foreach ($perms as $perm) {
            $perm = str_replace('*', '%', $perm);
            $query = "SELECT id FROM tbl_perms WHERE active=1 AND CONCAT(code,IFNULL(owner,'')) LIKE ?";
            $temp = execute_query_array($query, [$perm]);
            $perms_id = array_merge($perms_id, $temp);
            if (!count($temp)) {
                show_php_error(['phperror' => "Unknown perm '$perm'"]);
            }
        }
        $perms_id = implode(',', $perms_id);
        unset($row['perms']);
        $row['perm_id'] = $perms_id;
        $temp = __dbstatic_insert($table, $row);
        $queries = array_merge($queries, $temp);
        $output[$table]['to'] += count($temp);
    }
    foreach ($queries as $query) {
        db_query(...$query);
    }
    // Continue
    set_config('xml/dbstatic.xml', __dbstatic_hash(), 0);
    return $output;
}

/**
 * DB Static hash
 *
 * This function returns the hash used by db_static
 */
function __dbstatic_hash()
{
    static $cache = [];
    $files = array_merge(
        detect_apps_files('xml/dbstatic.xml'),
        detect_apps_files('xml/manifest.yaml')
    );
    foreach ($files as $key => $val) {
        if (!isset($cache[$val])) {
            $cache[$val] = md5_file($val);
        }
        $files[$key] = $cache[$val];
    }
    return md5(serialize($files));
}

/**
 * DB Static check
 *
 * This function returns the comparison between the old hash and the new hash
 */
function __dbstatic_check()
{
    $hash1 = get_config('xml/dbstatic.xml', 0);
    $hash2 = __dbstatic_hash();
    return $hash1 === $hash2;
}

/**
 * DB Static insert
 *
 * This function is a helper of previous function, is intended to be used by db_static and
 * allow to use a comma separated values in fields as "id", start by "id_" or end by "_id"
 *
 * @table => the table that you want to use in the insert process
 * @row   => the row that you want to add in the table
 *
 * Notes:
 *
 * This feature allow to you to use comma separated lists of values, commonly used for id
 * fields as user_id, perms_id, or similar.
 */
function __dbstatic_insert($table, $row)
{
    foreach ($row as $field => $value) {
        if ($field === 'id' || substr($field, 0, 3) === 'id_' || substr($field, -3, 3) === '_id') {
            if (strpos(strval($value), ',') !== false) {
                $a = explode(',', $value);
                $queries = [];
                foreach ($a as $b) {
                    $row[$field] = $b;
                    $queries = array_merge($queries, __dbstatic_insert($table, $row));
                }
                return $queries;
            }
        }
    }
    // Original insert query
    $query = prepare_insert_query($table, $row);
    return [$query];
}

/**
 * Get Tables from DB Schema
 *
 * This function returns the tables from the DB Schema file
 */
function get_tables_from_dbschema()
{
    return __dbschema_helper(__FUNCTION__, '');
}

/**
 * Get Fields from DB Schema
 *
 * This function returns the fields from the DB Schema file
 *
 * @table => the table that you want to request the fields
 */
function get_fields_from_dbschema($table)
{
    return __dbschema_helper(__FUNCTION__, $table);
}

/**
 * Get Indexes from DB Schema
 *
 * This function returns the indexes from the DB Schema file
 *
 * @table => the table that you want to request the indexes
 */
function get_indexes_from_dbschema($table)
{
    return __dbschema_helper(__FUNCTION__, $table);
}

/**
 * Get Ignores from DB Schema
 *
 * This function returns the ignores tables from the DB Schema file
 */
function get_ignores_from_dbschema()
{
    return __dbschema_helper(__FUNCTION__, '');
}

/**
 * Get Fulltext from DB Schema
 *
 * This function returns the fulltext tables from the DB Schema file
 */
function get_fulltext_from_dbschema()
{
    return __dbschema_helper(__FUNCTION__, '');
}

/**
 * Get Fkeys from DB Schema
 *
 * This function returns the fkeys from the DB Schema file
 *
 * @table => the table that you want to request the fkeys
 */
function get_fkeys_from_dbschema($table)
{
    return __dbschema_helper(__FUNCTION__, $table);
}

/**
 * Get Passwords from DB Schema
 *
 * This function returns the fields that store a password from the DB Schema file, the
 * versions keep a hash of these fields instead of their values
 *
 * @table => the table that you want to request the passwords
 */
function get_passwords_from_dbschema($table)
{
    return __dbschema_helper(__FUNCTION__, $table);
}

/**
 * Get Defaults from DB Schema
 *
 * This function returns the defaults from the DB Schema file, the fields
 * that not define a default value are not returned
 *
 * @table => the table that you want to request the defaults
 */
function get_defaults_from_dbschema($table)
{
    return __dbschema_helper(__FUNCTION__, $table);
}

/**
 * Get Not Nulls from DB Schema
 *
 * This function returns the fields that not allow nulls from the DB Schema file
 *
 * @table => the table that you want to request the not nulls
 */
function get_notnulls_from_dbschema($table)
{
    return __dbschema_helper(__FUNCTION__, $table);
}

/**
 * DB Schema helper
 *
 * This function is a helper for the previous functions, is intended to be used
 * to returns the tables of the DB Schema or the fields of a table
 *
 * @fn    => the caller function name
 * @table => the table used by some features
 */
function __dbschema_helper($fn, $table)
{
    static $tables = null;
    static $indexes = null;
    static $ignores = null;
    static $fulltext = null;
    static $fkeys = null;
    static $defaults = null;
    static $notnulls = null;
    static $passwords = null;
    if ($tables === null) {
        $dbschema = eval_attr(xmlfiles2array(detect_apps_files('xml/dbschema.xml')));
        $dbschema = __dbschema_auto_apps($dbschema);
        $dbschema = __dbschema_auto_fkey($dbschema);
        $dbschema = __dbschema_auto_name($dbschema);
        $tables = [];
        $indexes = [];
        $ignores = [];
        $fulltext = [];
        $fkeys = [];
        $defaults = [];
        $notnulls = [];
        $passwords = [];
        if (is_array($dbschema) && isset($dbschema['tables']) && is_array($dbschema['tables'])) {
            foreach ($dbschema['tables'] as $tablespec) {
                if (isset($tablespec['#attr']['ignore']) && eval_bool($tablespec['#attr']['ignore'])) {
                    $ignores[$tablespec['#attr']['name']] = 1;
                    continue;
                }
                $tables[$tablespec['#attr']['name']] = [];
                foreach ($tablespec['value']['fields'] as $fieldspec) {
                    $tables[$tablespec['#attr']['name']][] = [
                        'name' => $fieldspec['#attr']['name'],
                        'type' => strtoupper($fieldspec['#attr']['type']),
                    ];
                    if (isset($fieldspec['#attr']['fkey']) && $fieldspec['#attr']['fkey'] !== '') {
                        $fkeys[$tablespec['#attr']['name']][$fieldspec['#attr']['name']]
                            = $fieldspec['#attr']['fkey'];
                    }
                    if (isset($fieldspec['#attr']['default'])) {
                        $defaults[$tablespec['#attr']['name']][$fieldspec['#attr']['name']]
                            = $fieldspec['#attr']['default'];
                    }
                    if (isset($fieldspec['#attr']['null']) && !eval_bool($fieldspec['#attr']['null'])) {
                        $notnulls[$tablespec['#attr']['name']][] = $fieldspec['#attr']['name'];
                    }
                    if (
                        isset($fieldspec['#attr']['password']) &&
                        eval_bool($fieldspec['#attr']['password'])
                    ) {
                        $passwords[$tablespec['#attr']['name']][] = $fieldspec['#attr']['name'];
                    }
                }
                if (isset($tablespec['value']['indexes'])) {
                    $indexes[$tablespec['#attr']['name']] = [];
                    foreach ($tablespec['value']['indexes'] as $indexspec) {
                        $indexes[$tablespec['#attr']['name']][$indexspec['#attr']['name']]
                            = explode(',', $indexspec['#attr']['fields']);
                        if (
                            isset($indexspec['#attr']['fulltext']) &&
                            eval_bool($indexspec['#attr']['fulltext'])
                        ) {
                            $fulltext[$tablespec['#attr']['name']] = 1;
                        }
                    }
                }
            }
        }
    }
    if (stripos($fn, 'get_tables') !== false) {
        return array_keys($tables);
    } elseif (stripos($fn, 'get_fields') !== false) {
        if (isset($tables[$table])) {
            return $tables[$table];
        }
        return [];
    } elseif (stripos($fn, 'get_indexes') !== false) {
        if (isset($indexes[$table])) {
            return $indexes[$table];
        }
        return [];
    } elseif (stripos($fn, 'get_ignores') !== false) {
        return array_keys($ignores);
    } elseif (stripos($fn, 'get_fulltext') !== false) {
        return array_keys($fulltext);
    } elseif (stripos($fn, 'get_fkeys') !== false) {
        if (isset($fkeys[$table])) {
            return $fkeys[$table];
        }
        return [];
    } elseif (stripos($fn, 'get_defaults') !== false) {
        if (isset($defaults[$table])) {
            return $defaults[$table];
        }
        return [];
    } elseif (stripos($fn, 'get_notnulls') !== false) {
        if (isset($notnulls[$table])) {
            return $notnulls[$table];
        }
        return [];
    } elseif (stripos($fn, 'get_passwords') !== false) {
        if (isset($passwords[$table])) {
            return $passwords[$table];
        }
        return [];
    }
    show_php_error(['phperror' => "Unknown fn '$fn'"]);
}

/**
 * DB Schema Auto Apps
 *
 * This function is a helper to the dbschema functions, to create an indexing table for each app
 *
 * @dbschema => the dbschema array
 *
 * Notes:
 *
 * This feature creates a table and try to use Mroonga storage engine with one field, the main
 * idea of this tables is to store all contents of the register to do quick searchs using a
 * fulltext search engine
 */
function __dbschema_auto_apps($dbschema)
{
    if (is_array($dbschema) && isset($dbschema['tables']) && is_array($dbschema['tables'])) {
        $tables = get_tables_from_dbstatic();
        foreach ($tables as $table) {
            if (eval_bool(get_field_from_dbstatic($table, 'has_index'))) {
                // phpcs:disable Generic.Files.LineLength
                $xml = '<table name="{$table}_index">
                            <fields>
                                <field name="id" type="INTEGER" pkey="true"/>
                                <field name="search" type="MEDIUMTEXT"/>
                            </fields>
                            <indexes>
                                <index fulltext="true" fields="search"/>
                            </indexes>
                        </table>';
                // phpcs:enable Generic.Files.LineLength
                $xml = str_replace('{$table}', $table, $xml);
                $array = xml2array($xml);
                set_array($dbschema['tables'], 'table', $array['table']);
            }
            if (eval_bool(get_field_from_dbstatic($table, 'has_control'))) {
                // phpcs:disable Generic.Files.LineLength
                $xml = '<table name="{$table}_control">
                            <fields>
                                <field name="id" type="INTEGER" pkey="true" fkey="{$table}"/>
                                <field name="user_id" type="INTEGER" fkey="tbl_users"/>
                                <field name="group_id" type="INTEGER" fkey="tbl_groups"/>
                                <field name="datetime" type="DATETIME"/>
                                <field name="users_id" type="TEXT"/>
                                <field name="groups_id" type="TEXT"/>
                            </fields>
                            <indexes>
                                <index fields="user_id"/>
                                <index fields="id,user_id"/>
                            </indexes>
                        </table>';
                // phpcs:enable Generic.Files.LineLength
                $xml = str_replace('{$table}', $table, $xml);
                $array = xml2array($xml);
                set_array($dbschema['tables'], 'table', $array['table']);
            }
            if (eval_bool(get_field_from_dbstatic($table, 'has_version'))) {
                $xml = '<table name="{$table}_version">
                            <fields>
                                <field name="id" type="INTEGER" pkey="true"/>
                                <field name="user_id" type="INTEGER" fkey="tbl_users"/>
                                <field name="datetime" type="DATETIME"/>
                                <field name="reg_id" type="INTEGER" fkey="{$table}"/>
                                <field name="ver_id" type="INTEGER"/>
                                <field name="data" type="MEDIUMTEXT"/>
                                <field name="hash" type="VARCHAR(255)"/>
                            </fields>
                            <indexes>
                                <index fields="user_id"/>
                                <index fields="reg_id"/>
                                <index fields="ver_id"/>
                                <index fields="reg_id,ver_id"/>
                            </indexes>
                        </table>';
                $xml = str_replace('{$table}', $table, $xml);
                $array = xml2array($xml);
                set_array($dbschema['tables'], 'table', $array['table']);
            }
            if (eval_bool(get_field_from_dbstatic($table, 'has_files'))) {
                $xml = '<table name="{$table}_files">
                            <fields>
                                <field name="id" type="INTEGER" pkey="true"/>
                                <field name="user_id" type="INTEGER" fkey="tbl_users"/>
                                <field name="datetime" type="DATETIME"/>
                                <field name="reg_id" type="INTEGER" fkey="{$table}"/>
                                <field name="uniqid" type="VARCHAR(255)"/>
                                <field name="name" type="VARCHAR(255)"/>
                                <field name="size" type="INTEGER"/>
                                <field name="type" type="VARCHAR(255)"/>
                                <field name="file" type="VARCHAR(255)"/>
                                <field name="hash" type="VARCHAR(255)"/>
                                <field name="search" type="MEDIUMTEXT"/>
                                <field name="indexed" type="INTEGER" null="false" default="0"/>
                                <field name="retries" type="INTEGER"/>
                            </fields>
                        </table>';
                $xml = str_replace('{$table}', $table, $xml);
                $array = xml2array($xml);
                set_array($dbschema['tables'], 'table', $array['table']);
            }
            if (eval_bool(get_field_from_dbstatic($table, 'has_notes'))) {
                $xml = '<table name="{$table}_notes">
                            <fields>
                                <field name="id" type="INTEGER" pkey="true"/>
                                <field name="user_id" type="INTEGER" fkey="tbl_users"/>
                                <field name="datetime" type="DATETIME"/>
                                <field name="reg_id" type="INTEGER" fkey="{$table}"/>
                                <field name="note" type="TEXT"/>
                            </fields>
                        </table>';
                $xml = str_replace('{$table}', $table, $xml);
                $array = xml2array($xml);
                set_array($dbschema['tables'], 'table', $array['table']);
            }
            if (eval_bool(get_field_from_dbstatic($table, 'has_log'))) {
                $xml = '<table name="{$table}_log">
                            <fields>
                                <field name="id" type="INTEGER" pkey="true"/>
                                <field name="user_id" type="INTEGER" fkey="tbl_users"/>
                                <field name="datetime" type="DATETIME"/>
                                <field name="log" type="VARCHAR(255)"/>
                                <field name="reg_id" type="INTEGER" fkey="{$table}"/>
                                <field name="reg_ids" type="TEXT"/>
                                <field name="extra_id" type="INTEGER"/>
                                <field name="extra_ids" type="TEXT"/>
                            </fields>
                        </table>';
                $xml = str_replace('{$table}', $table, $xml);
                $array = xml2array($xml);
                set_array($dbschema['tables'], 'table', $array['table']);
            }
        }
    }
    return $dbschema;
}

/**
 * DB Schema Auto Fkey
 *
 * This function is a helper to the dbschema functions, to create an index for each fkey
 *
 * @dbschema => the dbschema array
 *
 * Notes:
 *
 * By default, MariaDB creates an index for each foreign key, but SQLite not does is by default
 * and for this reason, SaltOS creates an index automatically, to improve the performance
 *
 * This function checks that the field not exists in the defined indexes to prevent error in duplicates
 * indexes
 */
function __dbschema_auto_fkey($dbschema)
{
    if (is_array($dbschema) && isset($dbschema['tables']) && is_array($dbschema['tables'])) {
        foreach ($dbschema['tables'] as $tablekey => $tablespec) {
            if (isset($tablespec['#attr']['ignore']) && eval_bool($tablespec['#attr']['ignore'])) {
                continue;
            }
            $indexes = [];
            if (isset($dbschema['tables'][$tablekey]['value']['indexes'])) {
                foreach ($dbschema['tables'][$tablekey]['value']['indexes'] as $index) {
                    $indexes[] = $index['#attr']['fields'];
                }
            }
            foreach ($tablespec['value']['fields'] as $fieldkey => $fieldspec) {
                if (isset($fieldspec['#attr']['fkey']) && $fieldspec['#attr']['fkey'] !== '') {
                    if (in_array($fieldspec['#attr']['name'], $indexes, true)) {
                        continue;
                    }
                    if (!isset($dbschema['tables'][$tablekey]['value']['indexes'])) {
                        $dbschema['tables'][$tablekey]['value']['indexes'] = [];
                    }
                    $xml = '<index fields="__FIELDS__"/>';
                    $xml = str_replace('__FIELDS__', $fieldspec['#attr']['name'], $xml);
                    $array = xml2array($xml);
                    set_array($dbschema['tables'][$tablekey]['value']['indexes'], 'index', $array['index']);
                }
            }
        }
    }
    return $dbschema;
}

/**
 * DB Schema Auto Name
 *
 * This function is a helper to the dbschema functions, to auto name the indexes
 *
 * @dbschema => the dbschema array
 *
 * Notes:
 *
 * This function allow to specify indexes only specifying the fields that you want
 * to conform the index, but the engines as MariaDB and SQLite, requires that each
 * index have a unique name, and for this reason, we add this feature to automate
 * this part of the process
 *
 * You can see how the name of the index is different for MySQL and SQLite, this is
 * because in MySQL, the name can be repeated in different tables, but in SQLite,
 * the name must be unique in the database
 */
function __dbschema_auto_name($dbschema)
{
    if (is_array($dbschema) && isset($dbschema['tables']) && is_array($dbschema['tables'])) {
        foreach ($dbschema['tables'] as $tablekey => $tablespec) {
            if (isset($tablespec['#attr']['ignore']) && eval_bool($tablespec['#attr']['ignore'])) {
                continue;
            }
            if (isset($tablespec['value']['indexes'])) {
                $indexes[$tablespec['#attr']['name']] = [];
                foreach ($tablespec['value']['indexes'] as $indexkey => $indexspec) {
                    if (!isset($indexspec['#attr']['name'])) {
                        $table = $tablespec['#attr']['name'];
                        $fields = $indexspec['#attr']['fields'];
                        $mysql_index_name = substr(str_replace(',', '_', $fields), 0, 64);
                        $sqlite_index_name = substr($table . '_' . str_replace(',', '_', $fields), 0, 64);
                        $dbschema['tables'][$tablekey]['value']['indexes'][$indexkey]['#attr']['name'] =
                            parse_query("/*MYSQL $mysql_index_name *//*SQLITE $sqlite_index_name */");
                    }
                }
            }
        }
    }
    return $dbschema;
}

/**
 * Get Apps From DBStatic
 *
 * This function returns the list of apps that have a table and field defined
 * in the dbstatic file
 */
function get_apps_from_dbstatic()
{
    return __dbstatic_helper(__FUNCTION__, '', '');
}

/**
 * Get Tables From DBStatic
 *
 * This function returns the list of tables that have a table and field defined
 * in the dbstatic file
 */
function get_tables_from_dbstatic()
{
    return __dbstatic_helper(__FUNCTION__, '', '');
}

/**
 * Get Field From DBStatic
 *
 * This function return the field associated to the table in the dbstatic
 * file and associated to the apps table
 *
 * @table => the table of the dbstatic that want to convert to field
 * @field => the field name, field by default
 *
 * Notes:
 *
 * This function uses the special feature in the helper that allow to
 * use as table parameter an app code to retrieve the field, this is
 * useful if you want some field of the app table and you want to use
 * the app code instead of the app table to identify what row do you
 * want to use
 */
function get_field_from_dbstatic($table, $field = 'field')
{
    return __dbstatic_helper(__FUNCTION__, $table, $field);
}

/**
 * DB Static helper
 *
 * This function is intended to act as helper of the dbstatic ecosystem, this
 * function can return the apps that contain table and field definitions and
 * too, can return the field associated to a apps table, useful for the
 * indexing feature
 *
 * @fn    => the caller function name
 * @table => the table used by some features
 * @field => the field used by some features
 */
function __dbstatic_helper($fn, $table, $field)
{
    static $apps = null;
    static $tables = [];
    if ($apps === null) {
        $apps = [];
        $tables = [];
        $dbstatic = eval_attr(arrays2array(
            xmlfiles2array(detect_apps_files('xml/dbstatic.xml')),
            __manifest2dbstatic(detect_apps_files('xml/manifest.yaml')),
        ));
        if (is_array($dbstatic) && isset($dbstatic['tables']) && is_array($dbstatic['tables'])) {
            foreach ($dbstatic['tables'] as $data) {
                if ($data['#attr']['name'] !== 'tbl_apps') {
                    continue;
                }
                $rows = $data['value'];
                foreach ($rows as $row) {
                    if (isset($row['#attr']['table']) && $row['#attr']['table'] !== '') {
                        $apps[$row['#attr']['code']] = $row['#attr'];
                        $tables[$row['#attr']['table']] = $row['#attr'];
                    }
                }
            }
        }
    }
    if (stripos($fn, 'get_apps') !== false) {
        return array_keys($apps);
    } elseif (stripos($fn, 'get_tables') !== false) {
        return array_keys($tables);
    } elseif (stripos($fn, 'get_field') !== false) {
        if (isset($apps[$table][$field])) {
            return $apps[$table][$field];
        }
        if (isset($tables[$table][$field])) {
            return $tables[$table][$field];
        }
        return '';
    }
    show_php_error(['phperror' => "Unknown fn '$fn'"]);
}

/**
 * Manifest to dbstatic
 *
 * This function returns the equivalent dbstatic data using as input the contents
 * of the manifests files.
 *
 * @files => An array with all the manifests files
 */
function __manifest2dbstatic($files)
{
    $dbstatic = ['tables' => []];
    foreach ($files as $file) {
        $data = yaml_parse_file($file);
        if (!is_array($data) || !isset($data['apps']) || !is_array($data['apps'])) {
            show_php_error(['phperror' => "File $file must contains a valid apps node"]);
        }
        foreach ($data['apps'] as $app) {
            $perms = '';
            if (isset($app['perms'])) {
                $perms = $app['perms'];
                unset($app['perms']);
            }
            $allow = 0;
            if (isset($app['allow'])) {
                $allow = $app['allow'];
                unset($app['allow']);
            }
            $deny = 0;
            if (isset($app['deny'])) {
                $deny = $app['deny'];
                unset($app['deny']);
            }
            // Add the apps data package
            $xml = '<table name="tbl_apps">
                        <row id="" active="" code="" name="" description=""
                            table="" subtables="" field=""
                            has_index="0" has_control="0" has_version="0"
                            has_files="0" has_notes="0" has_log="0" folder=""/>
                    </table>';
            $array = xml2array($xml);
            foreach ($app as $key => $val) {
                $array['table']['value']['row']['#attr'][$key] = $val;
            }
            set_array($dbstatic['tables'], 'table', $array['table']);
            // Add the perms data package
            $xml = '<table name="tbl_apps_perms">
                        <row app_id="" perm_id="" allow="0" deny="0" perms=""/>
                    </table>';
            $array = xml2array($xml);
            $array['table']['value']['row']['#attr']['app_id'] = $app['id'];
            $array['table']['value']['row']['#attr']['perms'] = $perms;
            $array['table']['value']['row']['#attr']['allow'] = $allow;
            $array['table']['value']['row']['#attr']['deny'] = $deny;
            set_array($dbstatic['tables'], 'table', $array['table']);
        }
        if (isset($data['groups']) && is_array($data['groups'])) {
            foreach ($data['groups'] as $group) {
                // Add the apps data package
                $xml = '<table name="tbl_apps_groups">
                            <row active="" code="" name="" description=""/>
                        </table>';
                $array = xml2array($xml);
                foreach ($group as $key => $val) {
                    $array['table']['value']['row']['#attr'][$key] = $val;
                }
                set_array($dbstatic['tables'], 'table', $array['table']);
            }
        }
        if (isset($data['widgets']) && is_array($data['widgets'])) {
            foreach ($data['widgets'] as $widget) {
                // Add the apps data package
                $xml = '<table name="tbl_apps_widgets">
                            <row active="" code="" name="" description=""/>
                        </table>';
                $array = xml2array($xml);
                foreach ($widget as $key => $val) {
                    $array['table']['value']['row']['#attr'][$key] = $val;
                }
                set_array($dbstatic['tables'], 'table', $array['table']);
            }
        }
    }
    return $dbstatic;
}

/**
 * DB Schema Create Table
 *
 * This function returns the SQL needed to create the table defined in the
 * tablespec argument
 *
 * @tablespec => the specification for the create table, see the dbschema
 *               file to understand the tablespec structure
 *
 * This function creates the table, supports the primary key, supports the
 * foreign key, and detect fulltext indexes with mroonga engines
 */
function __dbschema_create_table($tablespec)
{
    $table = $tablespec['#attr']['name'];
    $fields = [];
    foreach ($tablespec['value']['fields'] as $field) {
        $name = $field['#attr']['name'];
        $type = $field['#attr']['type'];
        $null = 'NULL';
        if (isset($field['#attr']['null']) && !eval_bool($field['#attr']['null'])) {
            $null = 'NOT NULL';
        }
        $default = '';
        if (isset($field['#attr']['default'])) {
            $default = $field['#attr']['default'];
            $type2 = get_field_type($type);
            if ($type2 === 'int') {
                $default = intval($default);
            } elseif ($type2 === 'float') {
                $default = floatval($default);
            } elseif ($type2 === 'date') {
                $default = "'" . dateval($default) . "'";
            } elseif ($type2 === 'time') {
                $default = "'" . timeval($default) . "'";
            } elseif ($type2 === 'datetime') {
                $default = "'" . datetimeval($default) . "'";
            } elseif ($type2 === 'string') {
                $default = "'" . strval($default) . "'";
            } else {
                // @codeCoverageIgnoreStart
                show_php_error(['phperror' => "Unknown type '$type'"]);
                // @codeCoverageIgnoreEnd
            }
            $default = "DEFAULT $default";
        }
        $name2 = escape_reserved_word($name);
        if (isset($field['#attr']['pkey']) && eval_bool($field['#attr']['pkey'])) {
            $increment = '/*MYSQL AUTO_INCREMENT *//*SQLITE AUTOINCREMENT */';
            $fields[] = "$name2 INTEGER PRIMARY KEY $increment";
        } else {
            $fields[] = trim("$name2 $type $null $default");
        }
    }
    foreach ($tablespec['value']['fields'] as $field) {
        if (isset($field['#attr']['fkey'])) {
            $fkey = $field['#attr']['fkey'];
            if ($fkey !== '') {
                $name = $field['#attr']['name'];
                $fields[] = "FOREIGN KEY ($name) REFERENCES $fkey (id)";
            }
        }
    }
    $fields = implode(',', $fields);
    $post = '/*MYSQL ENGINE=MyISAM CHARSET=utf8mb4 */';
    if (in_array($table, get_fulltext_from_dbschema(), true) && __has_engine('mroonga')) {
        $post = '/*MYSQL ENGINE=Mroonga CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci */';
    } elseif (__has_engine('aria')) {
        $post = '/*MYSQL ENGINE=Aria CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci */';
    }
    $query = "CREATE TABLE $table ($fields) $post";
    return $query;
}

/**
 * DB Schema Alter Table
 *
 * This function returns the alter table command
 *
 * @orig => source table
 * @dest => destination table
 */
function __dbschema_alter_table($orig, $dest)
{
    $query = "ALTER TABLE $orig RENAME TO $dest";
    return $query;
}

/**
 * DB Schema Insert From Select
 *
 * This function returns the insert from select command
 *
 * @orig => source table
 * @dest => destination table
 *
 * Notes:
 *
 * The new fields uses the default value defined in the dbschema, or the
 * void value of their type if the default is not defined, and the same
 * value is used to replace the nulls of the source table in the fields
 * that not allow nulls, otherwise the copy fails when the source has nulls
 */
function __dbschema_insert_from_select($dest, $orig)
{
    $fdest = get_fields($dest);
    $ldest = [];
    foreach ($fdest as $f) {
        $ldest[] = $f['name'];
    }
    $forig = get_fields($orig);
    $lorig = [];
    foreach ($forig as $f) {
        $lorig[] = $f['name'];
    }
    $defs = [];
    foreach ($fdest as $f) {
        $type = $f['type'];
        $type2 = get_field_type($type);
        if ($type2 === 'int') {
            $defs[] = intval(0);
        } elseif ($type2 === 'float') {
            $defs[] = floatval(0);
        } elseif ($type2 === 'date') {
            $defs[] = dateval(0);
        } elseif ($type2 === 'time') {
            $defs[] = timeval(0);
        } elseif ($type2 === 'datetime') {
            $defs[] = datetimeval(0);
        } elseif ($type2 === 'string') {
            $defs[] = '';
        } else {
            // @codeCoverageIgnoreStart
            show_php_error(['phperror' => "Unknown type '$type'"]);
            // @codeCoverageIgnoreEnd
        }
    }
    $defaults = get_defaults_from_dbschema($dest);
    $notnulls = get_notnulls_from_dbschema($dest);
    $keys = [];
    $vals = [];
    foreach ($ldest as $key => $l) {
        $def = $defaults[$l] ?? $defs[$key];
        $l2 = escape_reserved_word($l);
        $keys[] = $l2;
        if (!in_array($l, $lorig, true)) {
            $vals[] = "'$def'";
        } elseif (in_array($l, $notnulls, true)) {
            $vals[] = "IFNULL($l2,'$def')";
        } else {
            $vals[] = $l2;
        }
    }
    $keys = implode(',', $keys);
    $vals = implode(',', $vals);
    $query = "INSERT INTO $dest($keys) SELECT $vals FROM $orig";
    return $query;
}

/**
 * DB Schema Drop Table
 *
 * This function returns the drop table command
 *
 * @table => table that you want to drop
 */
function __dbschema_drop_table($table)
{
    $query = "DROP TABLE $table";
    return $query;
}

/**
 * DB Schema Create Index
 *
 * This function returns the SQL needed to create the index defined in the
 * indexspec argument
 *
 * @indexspec => the specification for the create index, see the dbschema
 *               file to understand the indexspec structure
 *
 * This function creates the index, supports fulltext indexes
 */
function __dbschema_create_index($indexspec)
{
    $name = $indexspec['#attr']['name'];
    $table = $indexspec['#attr']['table'];
    $fields = $indexspec['#attr']['fields'];
    $fields = explode(',', $fields);
    foreach ($fields as $key => $val) {
        $fields[$key] = escape_reserved_word($val);
    }
    $fields = implode(',', $fields);
    $pre = '';
    $post = '';
    if (isset($indexspec['#attr']['fulltext']) && eval_bool($indexspec['#attr']['fulltext'])) {
        $pre = '/*MYSQL FULLTEXT */';
        if (__has_engine('mroonga')) {
            $post = "/*MYSQL TOKENIZER='TokenBigramSplitSymbolAlphaDigit' */";
        }
    }
    $query = "CREATE $pre INDEX $name ON $table ($fields) $post";
    return $query;
}

/**
 * DB Schema Drop Index
 *
 * This function returns the drop index command
 *
 * @index => index that you want to drop
 * @table => table where the indes is part of
 */
function __dbschema_drop_index($index, $table)
{
    $query = "/*MYSQL DROP INDEX $index ON $table *//*SQLITE DROP INDEX $index */";
    return $query;
}

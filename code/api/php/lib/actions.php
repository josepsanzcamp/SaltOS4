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

/**
 * Actions module
 *
 * This file provides the basic actions used by all apps like insert,
 * update and delete, this modules uses features from others modules
 * as controol, log, version, indexing, upload, depend and trash.
 */

/**
 * Check fields helper
 *
 * This function validates the data received by the insert and update actions before
 * any write, the main table never accepts the id, because the id identifies the register
 * and is never changed by the client, and each row of the subtables never accepts the
 * field that links it with the main register, because this link is always set by the
 * server, the id of the rows of the subtables is only accepted by the update action,
 * where it identifies the row to update or to delete
 *
 * @app    => the application involved in the action
 * @data   => the data received by the action
 * @extra  => the extra keys accepted in the data, like addfiles or addnotes
 * @update => true for the update action, false for the insert action
 *
 * Returns an error array if the data is not valid, otherwise returns null
 */
function __check_fields($app, $data, $extra, $update)
{
    $table = app2table($app);
    $fields = array_flip(array_column(get_fields($table), 'name'));
    unset($fields['id']);
    $subtables = [];
    foreach (app2subtables($app) as $temp) {
        if ($temp['alias'] !== '') {
            $subtables[$temp['alias']] = $temp;
        }
    }
    $error = array_diff_key($data, $fields, $subtables, $extra);
    foreach (array_intersect_key($data, $subtables) as $alias => $rows) {
        $temp = $subtables[$alias];
        $fields = array_flip(array_column(get_fields($temp['subtable']), 'name'));
        unset($fields[$temp['field']]);
        if (!$update) {
            unset($fields['id']);
        }
        if (!is_array($rows)) {
            $error[$alias] = $rows;
            continue;
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                $error[$alias] = $row;
                continue;
            }
            $error += array_diff_key($row, $fields);
        }
    }
    if (count($error)) {
        return [
            'status' => 'ko',
            'text' => 'Fields mismatch: ' . implode(', ', array_keys($error)),
            'code' => __get_code_from_trace(),
        ];
    }
    return null;
}

/**
 * Check references
 *
 * This function checks that the fields of the main table and of the subtables that point
 * to the table of another app only point to the records that the user can list, otherwise
 * it ends with a permission denied error, before writing anything
 *
 * @app  => the application involved in the action
 * @data => an array with the data that you want to use for the operation
 * @id   => the id of the register, 0 for a new register
 *
 * Notes:
 *
 * The value that is not changed in a stored register is not checked, as the references
 * written by a user that can list the other records, as a supervisor, and every user can
 * point to itself in the fields that point to the users
 */
function __check_references($app, $data, $id)
{
    require_once 'php/lib/dbschema.php';
    $rows = [[app2table($app), $data, $id]];
    foreach (app2subtables($app) as $temp) {
        if ($temp['alias'] === '' || !isset($data[$temp['alias']]) || !is_array($data[$temp['alias']])) {
            continue;
        }
        foreach ($data[$temp['alias']] as $row) {
            $id2 = intval($row['id'] ?? 0);
            if ($id2 >= 0) {
                $rows[] = [$temp['subtable'], $row, $id2];
            }
        }
    }
    foreach ($rows as [$table, $row, $id2]) {
        foreach (get_fkeys_from_dbschema($table) as $field => $fkey) {
            if (!isset($row[$field]) || !table_exists($fkey)) {
                continue;
            }
            $value = intval($row[$field]);
            if (!$value) {
                continue;
            }
            if ($id2 > 0) {
                $query = "SELECT $field FROM $table WHERE id = ?";
                if ($value === intval(execute_query($query, [$id2]))) {
                    continue;
                }
            }
            // Every user can point to itself, as the owner of its own email account
            if ($fkey === 'tbl_users' && $value === current_user()) {
                continue;
            }
            $query = "SELECT COUNT(*) FROM $fkey WHERE id = ? AND " . check_sql(table2app($fkey), 'list');
            if (!execute_query($query, [$value])) {
                show_json_error('Permission denied', ['status' => 403]);
            }
        }
    }
}

/**
 * Insert action
 *
 * This action allow to insert registers in the database associated to
 * each app
 *
 * @app  => the application involved in the action
 * @data => an array with the data that you want to use for the operation
 *
 * Notes:
 *
 * The data array must contains the fields of the main table, an object
 * with the subtables, and with two fields (addfiles and addnotes)
 */
function insert($app, $data)
{
    require_once 'php/lib/control.php';
    require_once 'php/lib/log.php';
    require_once 'php/lib/version.php';
    require_once 'php/lib/indexing.php';
    require_once 'php/lib/upload.php';

    if (!is_array($data) || !count($data)) {
        return [
            'status' => 'ko',
            'text' => 'Data not found',
            'code' => __get_code_from_trace(),
        ];
    }

    $table = app2table($app);
    $subtables = array_flip(array_diff(array_column(app2subtables($app), 'alias'), ['']));
    $files = app2files($app) ? array_flip(['addfiles']) : [];
    $notes = app2notes($app) ? array_flip(['addnotes']) : [];
    $error = __check_fields($app, $data, $files + $notes, false);
    if ($error) {
        return $error;
    }
    __check_references($app, $data, 0);

    // Separate the data associated to a subtables
    $subdata = array_intersect_key($data, $subtables);
    $filesdata = array_intersect_key($data, $files);
    $notesdata = array_intersect_key($data, $notes);
    $data = array_diff_key($data, $subdata, $files, $notes);

    // Prepare main query
    $query = prepare_insert_query($table, $data);
    db_query(...$query);

    $id = db_last_insert_id();

    // Prepare all subqueries
    $subtables = app2subtables($app);
    foreach ($subtables as $temp) {
        $alias = $temp['alias'];
        $subtable = $temp['subtable'];
        $field = $temp['field'];
        if (isset($subdata[$alias])) {
            foreach ($subdata[$alias] as $temp2) {
                $temp2[$field] = $id;
                $query = prepare_insert_query($subtable, $temp2);
                db_query(...$query);
            }
        }
    }

    // Prepare notes
    if (app2notes($app) && isset($notesdata['addnotes'])) {
        $temp = [
            'user_id' => current_user(),
            'datetime' => current_datetime(),
            'reg_id' => $id,
            'note' => $notesdata['addnotes'],
        ];
        $query = prepare_insert_query("{$table}_notes", $temp);
        db_query(...$query);
    }

    // Prepare files
    if (app2files($app) && isset($filesdata['addfiles'])) {
        foreach ($filesdata['addfiles'] as $file) {
            if (
                check_upload_file([
                    'user_id' => current_user(),
                    'uniqid' => $file['id'],
                    'app' => $file['app'],
                    'name' => $file['name'],
                    'size' => $file['size'],
                    'type' => $file['type'],
                    'file' => $file['file'],
                    'hash' => $file['hash'],
                ])
            ) {
                rename_upload_file($file, $app, $id);
            }
        }
    }

    make_control($app, $id);
    make_log($app, 'insert', $id);
    make_version($app, $id);
    make_index($app, $id);

    return [
        'status' => 'ok',
        'created_id' => $id,
    ];
}

/**
 * Update action
 *
 * This action allow to update registers in the database associated to
 * each app
 *
 * @app  => the application involved in the action
 * @data => an array with the data that you want to use for the operation
 *
 * Notes:
 *
 * The data array must contains the fields of the main table, an object
 * with the subtables, and with four fields (addfiles, delfiles, addnotes
 * and delnotes)
 */
function update($app, $id, $data)
{
    require_once 'php/lib/control.php';
    require_once 'php/lib/log.php';
    require_once 'php/lib/version.php';
    require_once 'php/lib/indexing.php';
    require_once 'php/lib/upload.php';
    require_once 'php/lib/trash.php';

    if (!is_array($data) || !count($data)) {
        return [
            'status' => 'ko',
            'text' => 'Data not found',
            'code' => __get_code_from_trace(),
        ];
    }

    $table = app2table($app);
    $subtables = array_flip(array_diff(array_column(app2subtables($app), 'alias'), ['']));
    $files = app2files($app) ? array_flip(['addfiles', 'delfiles']) : [];
    $notes = app2notes($app) ? array_flip(['addnotes', 'delnotes']) : [];
    $error = __check_fields($app, $data, $files + $notes, true);
    if ($error) {
        return $error;
    }
    __check_references($app, $data, $id);

    // Separate the data associated to a subtables
    $subdata = array_intersect_key($data, $subtables);
    $filesdata = array_intersect_key($data, $files);
    $notesdata = array_intersect_key($data, $notes);
    $data = array_diff_key($data, $subdata, $files, $notes);

    // Prepare main query
    if (count($data)) {
        $query = prepare_update_query($table, $data, [
            'id' => $id,
        ]);
        db_query(...$query);
    }

    // Prepare all subqueries
    $subtables = app2subtables($app);
    foreach ($subtables as $temp) {
        $alias = $temp['alias'];
        $subtable = $temp['subtable'];
        $field = $temp['field'];
        if (isset($subdata[$alias])) {
            foreach ($subdata[$alias] as $temp2) {
                if (!isset($temp2['id'])) {
                    // Insert new subdata
                    $temp2[$field] = $id;
                    $query = prepare_insert_query($subtable, $temp2);
                    db_query(...$query);
                } elseif (intval($temp2['id']) > 0) {
                    // Update the subdata
                    $id2 = intval($temp2['id']);
                    unset($temp2['id']);
                    $query = prepare_update_query($subtable, $temp2, [
                        'id' => $id2,
                        $field => $id,
                    ]);
                    db_query(...$query);
                } elseif (intval($temp2['id']) < 0) {
                    // Delete the subdata
                    $id2 = -intval($temp2['id']);
                    $query = "DELETE FROM $subtable WHERE id = ? AND $field = ?";
                    db_query($query, [$id2, $id]);
                } else {
                    show_php_error(['phperror' => 'subdata found with id=0']);
                }
            }
        }
    }

    // Remove selected notes
    if (app2notes($app) && isset($notesdata['delnotes'])) {
        $ids = check_ids_array($notesdata['delnotes']);
        foreach ($ids as $id2) {
            $query = "DELETE FROM {$table}_notes WHERE reg_id = ? AND id = ?";
            db_query($query, [$id, $id2]);
        }
    }

    // Prepare notes
    if (app2notes($app) && isset($notesdata['addnotes'])) {
        $temp = [
            'user_id' => current_user(),
            'datetime' => current_datetime(),
            'reg_id' => $id,
            'note' => $notesdata['addnotes'],
        ];
        $query = prepare_insert_query("{$table}_notes", $temp);
        db_query(...$query);
    }

    // Remove selected files
    if (app2files($app) && isset($filesdata['delfiles'])) {
        $ids = check_ids_array($filesdata['delfiles']);
        foreach ($ids as $id2) {
            send_trash_file($app, $id, $id2);
        }
    }

    // Prepare files
    if (app2files($app) && isset($filesdata['addfiles'])) {
        foreach ($filesdata['addfiles'] as $file) {
            if (
                check_upload_file([
                    'user_id' => current_user(),
                    'uniqid' => $file['id'],
                    'app' => $file['app'],
                    'name' => $file['name'],
                    'size' => $file['size'],
                    'type' => $file['type'],
                    'file' => $file['file'],
                    'hash' => $file['hash'],
                ])
            ) {
                rename_upload_file($file, $app, $id);
            }
        }
    }

    make_control($app, $id);
    make_log($app, 'update', $id);
    make_version($app, $id);
    make_index($app, $id);

    return [
        'status' => 'ok',
        'updated_id' => $id,
    ];
}

/**
 * Delete action
 *
 * This action allow to delete registers in the database associated to
 * each app
 *
 * @app  => the application involved in the action
 * @data => an array with the data that you want to use for the operation
 *
 * Notes:
 *
 * This action removes the register identified by the id in the main table
 * of the app and the subtables, too removes the related data of the files
 * and notes tables, as an excepcion, the version table maintain all data
 * to allow the recovery action, too, the files of the files feature will
 * be moved to the trash folder to allow the previous recovery from the
 * version table
 */
function delete($app, $id)
{
    require_once 'php/lib/control.php';
    require_once 'php/lib/log.php';
    require_once 'php/lib/version.php';
    require_once 'php/lib/indexing.php';
    require_once 'php/lib/depend.php';
    require_once 'php/lib/trash.php';

    $depend = check_dependencies($app, $id);
    // Remove this app in the dependencies array
    foreach ($depend as $key => $val) {
        if (isset($val['app']) && $val['app'] === $app) {
            unset($depend[$key]);
        }
    }
    // If dependencies are found, break the execution
    if (count($depend)) {
        $apps = [];
        $others = [];
        foreach ($depend as $key => $val) {
            if (isset($val['app'])) {
                $apps[$val['app']] = $val['app'];
            } else {
                $others[$val['table']] = $val['table'];
            }
        }
        $message = [];
        if (count($apps)) {
            foreach ($apps as $key => $val) {
                $apps[$key] = T($val);
            }
            $message[] = implode(', ', $apps);
        }
        $others = count($others);
        if ($others) {
            if ($others === 1) {
                $message[] = $others . ' ' . T('internal table');
            } else {
                $message[] = $others . ' ' . T('internal tables');
            }
        }
        $message = implode(', ', $message);
        return [
            'status' => 'ko',
            'text' => T('Data used by others apps') . ': ' . $message,
            'code' => __get_code_from_trace(),
        ];
    }

    // Prepare main query
    $table = app2table($app);
    $query = "DELETE FROM $table WHERE id = ?";
    db_query($query, [$id]);

    // Prepare all subqueries
    $subtables = app2subtables($app);
    foreach ($subtables as $temp) {
        $subtable = $temp['subtable'];
        $field = $temp['field'];
        $query = "DELETE FROM $subtable WHERE $field = ?";
        db_query($query, [$id]);
    }

    // Remove all notes
    if (app2notes($app)) {
        $query = "DELETE FROM {$table}_notes WHERE reg_id = ?";
        db_query($query, [$id]);
    }

    // Remove all files
    if (app2files($app)) {
        $query = "SELECT id FROM {$table}_files WHERE reg_id = ?";
        $ids = execute_query_array($query, [$id]);
        foreach ($ids as $id2) {
            send_trash_file($app, $id, $id2);
        }
    }

    make_control($app, $id);
    make_log($app, 'delete', $id);
    make_version($app, $id);
    make_index($app, $id);

    return [
        'status' => 'ok',
        'deleted_id' => $id,
    ];
}

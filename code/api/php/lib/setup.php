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
 * Setup helper module
 *
 * This file contains useful functions related to the setup process
 */

/**
 * Setup function
 *
 * This function allow to create the minimal user and group information to do SaltOS
 * usable by the admin user, only do things if the keys tables of the array are void,
 * too is able to maintain the integrity of the tbl_{users,groups}_apps_perms tables
 * by removing the unused registers, usefull when you modify the tbl_apps_perms rows
 *
 * Notes:
 *
 * The auth/forcenewpass of the config creates expired the password of the admin, as the other
 * passwords set by the administrators, so its first login asks for a new password, it only
 * applies when the admin is created
 */
function setup()
{
    $output = [];

    $array = [
        'tbl_users' => fn() => [
            [
                'id' => 1,
                'active' => 1,
                'group_id' => 1,
                'login' => 'admin',
                'name' => 'Admin',
                'description' => 'Admin user',
                'start' => '00:00:00',
                'end' => '23:59:59',
                'days' => '1111111',
            ],
        ],
        'tbl_users_passwords' => fn() => [
            [
                'id' => 1,
                'active' => eval_bool(get_config('auth/forcenewpass') ?? '0') ? 0 : 1,
                'user_id' => 1,
                'created_at' => current_datetime(),
                'remote_addr' => get_data('server/remote_addr'),
                'user_agent' => get_data('server/user_agent'),
                'password' => password_hash('admin', PASSWORD_DEFAULT),
                'expires_at' => current_datetime(get_config('auth/passwordexpires')),
            ],
        ],
        'tbl_groups' => fn() => [
            [
                'id' => 1,
                'active' => 1,
                'code' => 'admin',
                'name' => 'Admin',
                'description' => 'Admin group',
            ],
        ],
        'tbl_users_apps_perms' => fn() => execute_query_array("
            SELECT id, '1' user_id, app_id, perm_id, '1' allow, '0' deny
            FROM tbl_apps_perms WHERE allow = 0 AND deny = 0"),
        'tbl_groups_apps_perms' => fn() => execute_query_array("
            SELECT id, '1' group_id, app_id, perm_id, '1' allow, '0' deny
            FROM tbl_apps_perms WHERE allow = 0 AND deny = 0"),
    ];

    foreach ($array as $table => $rows) {
        $output[$table] = 0;
        $exists = execute_query("SELECT COUNT(*) FROM $table");
        if ($exists) {
            continue;
        }
        foreach ($rows() as $row) {
            $query = prepare_insert_query($table, $row);
            db_query(...$query);
            $output[$table]++;
        }
    }

    require_once 'php/lib/control.php';
    require_once 'php/lib/log.php';
    require_once 'php/lib/version.php';
    require_once 'php/lib/indexing.php';

    if ($output['tbl_users']) {
        make_control('users', 1);
        make_log('users', 'setup', 1);
        make_version('users', 1);
        make_index('users', 1);
    }

    if ($output['tbl_groups']) {
        make_control('groups', 1);
        make_log('groups', 'setup', 1);
        make_version('groups', 1);
        make_index('groups', 1);
    }

    $array = [
        'tbl_users_apps_perms' => execute_query_array("SELECT * FROM tbl_users_apps_perms
            WHERE CONCAT(app_id,'|',perm_id) NOT IN (SELECT CONCAT(app_id,'|',perm_id) FROM tbl_apps_perms)"),
        'tbl_groups_apps_perms' => execute_query_array("SELECT * FROM tbl_groups_apps_perms
            WHERE CONCAT(app_id,'|',perm_id) NOT IN (SELECT CONCAT(app_id,'|',perm_id) FROM tbl_apps_perms)"),
    ];

    foreach ($array as $table => $rows) {
        foreach ($rows as $row) {
            $query = "DELETE FROM $table WHERE id = ?";
            db_query($query, [$row['id']]);
            $output[$table]--;
        }
    }

    return $output;
}

/**
 * Load and initialize sample data for all apps in the given directory.
 *
 * This function is used during the setup or development phase to populate
 * the database with sample data stored in `.sql.gz` files under
 * `apps/<dir>/sample/sql/`. For each file:
 *
 * - It infers the corresponding table and app.
 * - If the table is empty, it loads the data from the SQL file.
 * - It then generates control/version/index/log metadata for each inserted record.
 * - It ensures that subtable and main table mappings are respected.
 *
 * The function returns timing information and the number of records processed
 * per app, which can be used for diagnostics or logging.
 *
 * @dir => The directory under `apps/` (e.g., "crm", "sales", ...)
 *
 * Return an associative array with total execution time and per-app counts
 */
function __setup_helper($dir)
{
    require_once 'php/lib/control.php';
    require_once 'php/lib/log.php';
    require_once 'php/lib/version.php';
    require_once 'php/lib/indexing.php';
    $time1 = microtime(true);

    // Search all files of the requested directory
    $files = glob("apps/$dir/sample/sql/*.sql.gz");
    $total = [];
    foreach ($files as $file) {
        // Prepare the table and app variables
        $table = basename($file, '.sql.gz');
        $app = '';
        if (table_exists($table)) {
            $app = table2app($table);
        }
        if (subtable_exists($table)) {
            $app = subtable2app($table);
        }
        if (!$app) {
            show_php_error(['phperror' => "table $table without app"]);
        }
        if (!isset($total[$app])) {
            $total[$app] = 0;
        }

        // Check if table contains some data
        $exists = execute_query("SELECT COUNT(*) FROM $table");
        if (!$exists) {
            // Load and executes the query
            $query = file_get_contents("compress.zlib://$file");
            db_query($query);

            // Increment the total item
            $count = execute_query("SELECT COUNT(*) FROM $table");
            $total[$app] += $count;
        }
    }

    foreach ($total as $app => $num) {
        if ($num) {
            $table = app2table($app);
            // Add the needed control, version, index and log
            $ids = execute_query_array("SELECT id FROM $table");
            foreach ($ids as $id) {
                make_control($app, $id);
                make_version($app, $id);
                make_index($app, $id);
            }
            make_log($app, 'setup', $ids);
        }
    }

    $time2 = microtime(true);
    return [
        'setup' => [
            'time' => round($time2 - $time1, 6),
            'total' => $total,
        ],
    ];
}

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
 * Setup helper users
 *
 * This function creates the sample groups and users, with fixed data, so the screens of the
 * users and groups apps always show the same contents: a user with the two-factor
 * authentication registered and a previous secret in its history, a user with its password
 * expired and the two-factor authentication pending, and a disabled user with a second
 * group, with the inactive tokens of the sessions of the logins log and some filters in the
 * config log, nothing is done when the sample groups or users already exist
 */
function __setup_helper_users()
{
    require_once 'php/lib/control.php';
    require_once 'php/lib/log.php';
    require_once 'php/lib/version.php';
    require_once 'php/lib/indexing.php';
    $time1 = microtime(true);
    $total = ['groups' => 0, 'users' => 0, 'configlog' => 0];

    $groups = [
        [2, 'sales', 'Sales', 'Sales team', ['core' => ['dashboard'], 'crm' => [], 'sales' => []]],
        [3, 'hr', 'Human resources', 'Human resources team', ['core' => ['dashboard'], 'hr' => []]],
    ];
    if (!execute_query('SELECT COUNT(*) FROM tbl_groups WHERE id > 1')) {
        foreach ($groups as [$id, $code, $name, $description, $apps]) {
            $query = prepare_insert_query('tbl_groups', [
                'id' => $id,
                'active' => 1,
                'code' => $code,
                'name' => $name,
                'description' => $description,
            ]);
            db_query(...$query);
            // The perms of the apps of the group, the core group only with the listed apps
            foreach ($apps as $group => $codes) {
                $query = 'SELECT id FROM tbl_apps WHERE active = 1 AND `group` = ?';
                $args = [$group];
                if (count($codes)) {
                    $query .= ' AND code IN (' . implode(',', array_fill(0, count($codes), '?')) . ')';
                    $args = array_merge($args, $codes);
                }
                $ids = execute_query_array($query, $args);
                foreach ($ids as $app_id) {
                    $query = 'SELECT app_id, perm_id FROM tbl_apps_perms
                        WHERE app_id = ? AND allow = 0 AND deny = 0 ORDER BY id';
                    foreach (execute_query_array($query, [$app_id]) as $perm) {
                        $query = prepare_insert_query('tbl_groups_apps_perms', [
                            'group_id' => $id,
                            'app_id' => $perm['app_id'],
                            'perm_id' => $perm['perm_id'],
                            'allow' => 1,
                            'deny' => 0,
                        ]);
                        db_query(...$query);
                    }
                }
            }
            make_control('groups', $id);
            make_version('groups', $id);
            make_index('groups', $id);
            $total['groups']++;
        }
        make_log('groups', 'setup', array_column($groups, 0));
    }

    $browser = 'Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0';
    $users = [
        [
            'id' => 2,
            'active' => 1,
            'group_id' => 2,
            'login' => 'mlopez',
            'name' => 'Maria Lopez',
            'description' => 'Sales manager',
            'start' => '00:00:00',
            'end' => '23:59:59',
            'days' => '1111111',
            'groups_id' => null,
            'twofactor' => 1,
        ],
        [
            'id' => 3,
            'active' => 1,
            'group_id' => 3,
            'login' => 'jvidal',
            'name' => 'Jordi Vidal',
            'description' => 'Human resources technician',
            'start' => '08:00:00',
            'end' => '18:00:00',
            'days' => '1111100',
            'groups_id' => null,
            'twofactor' => 1,
        ],
        [
            'id' => 4,
            'active' => 0,
            'group_id' => 2,
            'login' => 'lgarcia',
            'name' => 'Laura Garcia',
            'description' => 'Sales assistant',
            'start' => '08:00:00',
            'end' => '15:00:00',
            'days' => '1111100',
            'groups_id' => '3',
            'twofactor' => 0,
        ],
    ];
    // The password of jvidal is expired, so its first login asks for a new password and then
    // for the registration of the authenticator app
    $expired = ['jvidal'];
    $twofactor = [
        [2, 0, '2026-10-02 09:15:00', '192.168.1.20', 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'],
        [2, 1, '2026-11-03 08:40:00', '192.168.1.20', 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'],
    ];
    // The tokens of the sessions of the logins log, always inactive and expired, because an
    // active token allows to use the API without the password
    $tokens = [
        [2, '2026-11-02 09:03:55', '2026-11-02 18:20:10', '192.168.1.20',
            '1f0c6a52-8e3b-4d7a-9c41-2b7e5d90a6f3',
        ],
        [2, '2026-11-03 08:40:30', '2026-11-03 17:55:42', '192.168.1.20',
            '7d2e9b14-3a6f-4c85-b0e2-8f1a4c6d3e57',
        ],
    ];
    if (!execute_query('SELECT COUNT(*) FROM tbl_users WHERE id > 1')) {
        foreach ($users as $user) {
            $id = $user['id'];
            $login = $user['login'];
            $password_active = in_array($login, $expired, true) ? 0 : 1;
            $query = prepare_insert_query('tbl_users', $user);
            db_query(...$query);
            // The password is the login followed by a fixed suffix, the expired one is inactive
            $query = prepare_insert_query('tbl_users_passwords', [
                'active' => $password_active,
                'user_id' => $id,
                'created_at' => '2026-10-01 09:00:00',
                'remote_addr' => '192.168.1.10',
                'user_agent' => $browser,
                'password' => password_hash("{$login}123ASD.", PASSWORD_DEFAULT),
                'expires_at' => $password_active ? '2027-10-01 09:00:00' : '2026-10-01 09:00:00',
            ]);
            db_query(...$query);
            foreach ($twofactor as [$user_id, $active2, $created_at, $remote_addr, $secret]) {
                if ($user_id !== $id) {
                    continue;
                }
                $query = prepare_insert_query('tbl_users_twofactor', [
                    'active' => $active2,
                    'user_id' => $user_id,
                    'created_at' => $created_at,
                    'remote_addr' => $remote_addr,
                    'user_agent' => $browser,
                    'secret' => $secret,
                    'counter' => 0,
                ]);
                db_query(...$query);
            }
            make_control('users', $id);
            make_version('users', $id);
            make_index('users', $id);
            // The tokens are added after the version, as the real ones, that are not versioned
            foreach ($tokens as [$user_id, $created_at, $updated_at, $remote_addr, $token]) {
                if ($user_id !== $id) {
                    continue;
                }
                $query = prepare_insert_query('tbl_users_tokens', [
                    'active' => 0,
                    'user_id' => $user_id,
                    'created_at' => $created_at,
                    'updated_at' => $updated_at,
                    'remote_addr' => $remote_addr,
                    'user_agent' => $browser,
                    'token' => $token,
                    'expires_at' => $updated_at,
                ]);
                db_query(...$query);
            }
            $total['users']++;
        }
        make_log('users', 'setup', array_column($users, 'id'));
        // The last and the saved filters of the sample users, shown by the config log
        $configs = [
            [2, 'app/customers/filter/last', '{"search":"barcelona"}'],
            [2, 'app/customers/filter/Barcelona', '{"search":"barcelona"}'],
            [2, 'app/invoices/filter/last', '{"page":"0","order":"id DESC","search":""}'],
            [2, 'app/quotes/filter/Pending', '{"search":"pending"}'],
            [3, 'app/employees/filter/last', '{"page":"0","order":"id DESC","search":""}'],
            [3, 'app/departments/filter/last', '{"page":"0","order":"id DESC","search":""}'],
        ];
        foreach ($configs as [$user_id, $key, $val]) {
            set_config($key, $val, $user_id);
        }
        $total['configlog'] = count($configs);
    }

    $time2 = microtime(true);
    return [
        'setup' => [
            'time' => round($time2 - $time1, 6),
            'total' => $total,
        ],
    ];
}

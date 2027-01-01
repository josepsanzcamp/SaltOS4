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
 * Users functions
 *
 * This file contain all functions needed by the users app
 */

/**
 * Users bool helper
 *
 * This function returns the boolean value of a switch of the form, or null when the data
 * does not contain the switch
 *
 * @data => the array with the data of the form
 * @key  => the id of the switch
 */
function __users_bool($data, $key)
{
    if (!array_key_exists($key, $data)) {
        return null;
    }
    return eval_bool(strval($data[$key]));
}

/**
 * Insert user action
 *
 * This action allow to insert registers in the database associated to
 * the users app and only requires the data.
 *
 * @data => the array with all data used to create the new user
 */
function insert_user($data)
{
    require_once 'php/lib/actions.php';
    require_once 'php/lib/auth.php';
    require_once 'php/lib/version.php';

    if (!is_array($data) || !count($data)) {
        return [
            'status' => 'ko',
            'text' => 'Data not found',
            'code' => __get_code_from_trace(),
        ];
    }

    $newpass = $data['newpass'] ?? null;
    $renewpass = $data['renewpass'] ?? null;
    $perms = $data['perms'] ?? null;
    $expirepass = __users_bool($data, 'expirepass');
    unset($data['newpass']);
    unset($data['renewpass']);
    unset($data['perms']);
    unset($data['expirepass']);

    // The twofactor switch is locked when the config forces it to all the users
    require_once 'php/lib/twofactor.php';
    if (twofactor_forced()) {
        unset($data['twofactor']);
    }
    if (isset($data['twofactor'])) {
        $data['twofactor'] = __users_bool($data, 'twofactor') ? 1 : 0;
    }

    if (!$newpass || !$renewpass) {
        return [
            'status' => 'ko',
            'text' => 'Do you must enter the new passwords',
            'code' => __get_code_from_trace(),
        ];
    }

    // Password checks
    if ($newpass !== $renewpass) {
        return [
            'status' => 'ko',
            'text' => 'New password differs',
            'code' => __get_code_from_trace(),
        ];
    }

    if (!score_check($newpass)) {
        return [
            'status' => 'ko',
            'text' => 'New password strength error',
            'code' => __get_code_from_trace(),
        ];
    }

    // Real insert using general insert action
    $array = insert('users', $data);
    if ($array['status'] === 'ko') {
        return $array;
    }
    $user_id = $array['created_id'];

    // Continue creating the password entry, expired when the user must set a new one
    newpass_insert($user_id, $newpass, $expirepass || eval_bool(get_config('auth/forcenewpass') ?? '0'));

    // Create the perms entries
    if (is_array($perms)) {
        foreach ($perms as $perm) {
            $query = prepare_insert_query('tbl_users_apps_perms', [
                'user_id' => $user_id,
                'app_id' => $perm['app_id'],
                'perm_id' => $perm['perm_id'],
                'allow' => $perm['allow'],
                'deny' => $perm['deny'],
            ]);
            db_query(...$query);
        }
    }

    // note: the next del_version is because this function add
    // more data and it is executed at the end of the function
    del_version('users', $user_id);
    make_version('users', $user_id);

    return [
        'status' => 'ok',
        'created_id' => $user_id,
    ];
}

/**
 * Update user action
 *
 * This action allow to update registers in the database associated to
 * the users app and requires the user_id and data.
 *
 * @user_id => the user_id desired to be updated
 * @data    => the array with all data used to update the user
 */
function update_user($user_id, $data)
{
    require_once 'php/lib/actions.php';
    require_once 'php/lib/auth.php';
    require_once 'php/lib/log.php';
    require_once 'php/lib/version.php';

    if (!is_array($data) || !count($data)) {
        return [
            'status' => 'ko',
            'text' => 'Data not found',
            'code' => __get_code_from_trace(),
        ];
    }

    $newpass = $data['newpass'] ?? null;
    $renewpass = $data['renewpass'] ?? null;
    $perms = $data['perms'] ?? null;
    $expirepass = __users_bool($data, 'expirepass');
    $resettwofactor = __users_bool($data, 'resettwofactor');
    unset($data['newpass']);
    unset($data['renewpass']);
    unset($data['perms']);
    unset($data['expirepass']);
    unset($data['resettwofactor']);

    // The twofactor switch is locked when the config forces it to all the users
    require_once 'php/lib/twofactor.php';
    if (twofactor_forced()) {
        unset($data['twofactor']);
    }
    if (isset($data['twofactor'])) {
        $data['twofactor'] = __users_bool($data, 'twofactor') ? 1 : 0;
    }
    $twofactor = __users_bool($data, 'twofactor');

    if ($newpass || $renewpass) {
        // Password checks
        if ($newpass !== $renewpass) {
            return [
                'status' => 'ko',
                'text' => 'New password differs',
                'code' => __get_code_from_trace(),
            ];
        }

        if (!score_check($newpass)) {
            return [
                'status' => 'ko',
                'text' => 'New password strength error',
                'code' => __get_code_from_trace(),
            ];
        }

        if (!newpass_check($user_id, $newpass)) {
            return [
                'status' => 'ko',
                'text' => 'New password used previously',
                'code' => __get_code_from_trace(),
            ];
        }
    }

    // Real update using general update action
    if (count($data)) {
        $array = update('users', $user_id, $data);
        if ($array['status'] === 'ko') {
            return $array;
        }
    }

    // Continue creating the password entry, expired when the user must set a new one, and
    // without a new password, the switch expires the current password
    if ($newpass || $renewpass) {
        oldpass_disable($user_id);
        newpass_insert($user_id, $newpass, $expirepass || eval_bool(get_config('auth/forcenewpass') ?? '0'));
    } elseif ($expirepass) {
        oldpass_disable($user_id);
    }

    // Disabling the two-factor authentication deactivates the secret, and the reset only
    // deactivates the secret, so the user registers a new one in the next login
    if ($twofactor === false || $resettwofactor) {
        twofactor_disable($user_id);
    }

    if (is_array($perms)) {
        $query = 'SELECT * FROM tbl_users_apps_perms WHERE user_id = ?';
        $old_perms = execute_query_array($query, [$user_id]);
        foreach ($perms as $key => $val) {
            foreach ($old_perms as $old_key => $old_val) {
                if (
                    $val['app_id'] === $old_val['app_id'] &&
                    $val['perm_id'] === $old_val['perm_id'] &&
                    $val['allow'] === $old_val['allow'] &&
                    $val['deny'] === $old_val['deny']
                ) {
                    unset($perms[$key]);
                    unset($old_perms[$old_key]);
                }
            }
        }

        // Delete the old perms entries
        foreach ($old_perms as $perm) {
            $query = 'DELETE FROM tbl_users_apps_perms WHERE user_id = ? AND id = ?';
            db_query($query, [$user_id, $perm['id']]);
        }

        // Create the perms entries
        foreach ($perms as $perm) {
            $query = prepare_insert_query('tbl_users_apps_perms', [
                'user_id' => $user_id,
                'app_id' => $perm['app_id'],
                'perm_id' => $perm['perm_id'],
                'allow' => $perm['allow'],
                'deny' => $perm['deny'],
            ]);
            db_query(...$query);
        }
    }

    if (count($data)) {
        // note: the next del_version is because this function add
        // more data and it is executed at the end of the function
        del_version('users', $user_id);
        make_version('users', $user_id);
    } else {
        make_log('users', 'update', $user_id);
        make_version('users', $user_id);
    }

    return [
        'status' => 'ok',
        'updated_id' => $user_id,
    ];
}

/**
 * Delete user action
 *
 * This action allow to delete registers in the database associated to
 * the users app and only requires the user_id.
 *
 * @group_id => the user_id desired to be deleted
 */
function delete_user($user_id)
{
    require_once 'php/lib/actions.php';
    require_once 'php/lib/version.php';

    // Real delete using general delete action
    $array = delete('users', $user_id);
    if ($array['status'] === 'ko') {
        return $array;
    }

    // Continue removing the passwords entries
    $query = 'DELETE FROM tbl_users_passwords WHERE user_id = ?';
    db_query($query, [$user_id]);

    // Continue removing the perms entries
    $query = 'DELETE FROM tbl_users_apps_perms WHERE user_id = ?';
    db_query($query, [$user_id]);

    del_version('users', $user_id);
    make_version('users', $user_id);

    return [
        'status' => 'ok',
        'deleted_id' => $user_id,
    ];
}

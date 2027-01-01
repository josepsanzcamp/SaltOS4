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
 * User helper module
 *
 * This file contains the functions associated to the user validation, to
 * improve the performance, all functions are using a cache based trick
 * that performs an important speed up
 */

/**
 * Current Token
 *
 * This function returns the id of the current token, this info is retrieved
 * using the token of the request, for security reasons, this validation only
 * can be performed by the same origin that execute the login action
 */
function current_token()
{
    static $token_id = null;
    static $token = null;
    static $remote_addr = null;
    static $user_agent = null;
    if (
        $token_id === null ||
        $token !== get_data('server/token') ||
        $remote_addr !== get_data('server/remote_addr') ||
        $user_agent !== get_data('server/user_agent')
    ) {
        crontab_users();
        $token = get_data('server/token');
        $remote_addr = get_data('server/remote_addr');
        $user_agent = get_data('server/user_agent');
        $query = 'SELECT id FROM tbl_users_tokens
            WHERE token = ? AND active = 1 AND remote_addr = ? AND user_agent = ?';
        $token_id = execute_query($query, [$token, $remote_addr, $user_agent]);
        $token_id = intval($token_id);
    }
    return $token_id;
}

/**
 * Current User
 *
 * This function returns the id of the current user, this info is retrieved
 * using the token of the request
 *
 * Notes:
 *
 * This function allow to authenticate using the token_id provided by the
 * current_token function and using the server/user variable in the data
 * structure that contains the desired login when executed using the cli
 * sapi, the login of the cli has precedence over the token, and the user is
 * resolved again only when the token or the login change
 */
function current_user()
{
    static $user_id = null;
    static $key = null;
    $token_id = current_token();
    $user = get_data('server/user');
    if ($key !== [$token_id, $user]) {
        $key = [$token_id, $user];
        if ($user !== null) {
            $query = 'SELECT id FROM tbl_users WHERE login = ? AND active = 1';
            $user_id = intval(execute_query($query, [$user]));
        } else {
            $query = 'SELECT user_id FROM tbl_users_tokens WHERE id = ? AND active = 1';
            $user_id = intval(execute_query($query, [$token_id]));
        }
    }
    return $user_id;
}

/**
 * Current Group
 *
 * This function returns the id of the current group, this info is retrieved
 * using the token of the request
 */
function current_group()
{
    static $group_id = null;
    static $user_id = null;
    if ($group_id === null || $user_id !== current_user()) {
        $user_id = current_user();
        $query = 'SELECT group_id FROM tbl_users WHERE id = ? AND active = 1';
        $group_id = execute_query($query, [$user_id]);
        $group_id = intval($group_id);
    }
    return $group_id;
}

/**
 * Current Groups
 *
 * This function returns the id of all current groups, this info is retrieved
 * using the token of the request and the main idea of this function is to
 * returns the list of all groups associated to the current user to facily the
 * permissions checks
 */
function current_groups()
{
    static $groups_id = null;
    static $user_id = null;
    if ($groups_id === null || $user_id !== current_user()) {
        $user_id = current_user();
        if (!$user_id) {
            $groups_id = '0';
            return $groups_id;
        }
        // Get groups from the users table
        $query = 'SELECT group_id, groups_id FROM tbl_users WHERE active = 1 AND id = ?';
        $from_users = execute_query($query, [$user_id]);
        // Get groups from the groups table linked by the users_id field
        $query = 'SELECT id FROM tbl_groups WHERE active = 1 AND FIND_IN_SET(?, users_id)';
        $from_groups = execute_query_array($query, [$user_id]);
        // Compute the resulting array with all ids
        $array = array_merge($from_users, $from_groups);
        $array = array_diff($array, ['']);
        $groups_id = implode(',', $array);
    }
    return $groups_id;
}

/**
 * Crontab Users
 *
 * This function executes the maintenance queries to update the active field
 * in the passwords and tokens tables, it's intended to be used as helper
 *
 * Notes:
 *
 * This function uses an internal static variable to detect repeated executions
 * and only accepts the first execution, this is to prevent that multiples calls
 * to other actions and functions that requires the integrity of the passwords
 * and tokens
 */
function crontab_users()
{
    static $i_am_executed = false;
    if ($i_am_executed) {
        return;
    }
    $i_am_executed = true;
    // Continue
    $datetime = current_datetime();
    $time = current_time();
    $dow = current_dow();
    // Disable tokens that have been expired
    $query = 'UPDATE tbl_users_tokens SET active = 0 WHERE active = 1 AND expires_at <= ?';
    db_query($query, [$datetime]);
    // Disable passwords that have been expired
    $query = 'UPDATE tbl_users_passwords SET active = 0 WHERE active = 1 AND expires_at <= ?';
    db_query($query, [$datetime]);
    // Disable tokens of the users that are not active
    $query = 'UPDATE tbl_users_tokens SET active = 0 WHERE active = 1 AND user_id NOT IN (
        SELECT id FROM tbl_users WHERE active = 1)';
    db_query($query);
    // Disable tokens that have not an active password
    $query = 'UPDATE tbl_users_tokens SET active = 0 WHERE active = 1 AND user_id NOT IN (
        SELECT user_id FROM tbl_users_passwords WHERE active = 1)';
    db_query($query);
    // Disable tokens that have not permission by the user time and day filter
    $query = "UPDATE tbl_users_tokens SET active = 0 WHERE active = 1 AND user_id IN (
        SELECT id FROM tbl_users WHERE (
            start = end OR
            (start < end AND (? < start OR ? > end)) OR
            (start > end AND ? < start AND ? > end) OR
            SUBSTR(days, ?, 1) = '0'))";
    db_query($query, [$time, $time, $time, $time, $dow]);
}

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
 * Authentication helper module
 *
 * This file contains all needed code to do authentications with all features suck as the
 * main authentication using a user and password pair, the checktoken and the deauthtoken
 * to control it.
 */

// fast echo test
if (get_data('rest/1') === 'test') {
    output_handler_json(['token' => get_data('server/token')]);
}

// normal operation
if (!semaphore_acquire('auth')) {
    show_php_error(['phperror' => 'Could not acquire the semaphore']);
}

db_connect();
crontab_users();

require_once 'php/lib/auth.php';
$array = [];
$extra = [];
switch (get_data('rest/1')) {
    case 'login':
        [$array, $extra] = authtoken(
            get_data('json/user'),
            get_data('json/pass'),
            get_data('json/code'),
            get_data('json/secret')
        );
        break;
    case 'logout':
        [$array, $extra] = deauthtoken();
        break;
    case 'check':
        [$array, $extra] = checktoken();
        break;
    case 'update':
        [$array, $extra] = authupdate(
            get_data('json/oldpass'),
            get_data('json/newpass'),
            get_data('json/renewpass')
        );
        break;
    case 'renew':
        [$array, $extra] = authrenew(
            get_data('json/user'),
            get_data('json/oldpass'),
            get_data('json/newpass'),
            get_data('json/renewpass')
        );
        break;
    case 'twofactor':
        [$array, $extra] = authtwofactor(
            get_data('rest/2'),
            get_data('json/code'),
            get_data('json/secret')
        );
        break;
    case 'sessions':
        [$array, $extra] = authsessions(
            get_data('rest/2'),
            get_data('json/ids')
        );
        break;
    default:
        show_php_error(['phperror' => 'Unknown action']);
}

semaphore_release('auth');

// The functions return the answer and the extra options of output_handler_json, as the 429
// status of the blocked logins
output_handler_json($array, $extra);

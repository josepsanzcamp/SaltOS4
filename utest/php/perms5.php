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

// phpcs:disable PSR1.Files.SideEffects

foreach (glob('php/autoload/*.php') as $file) {
    if (basename($file) === 'zindex.php') {
        continue;
    }
    require $file;
}

pcov_start();
program_handlers();
init_timer();

global $_CONFIG;
$_CONFIG = eval_attr(prepare_config_files(xmlfiles2array(detect_config_files('xml/config.xml'))));
db_connect();

set_data('server/token', getenv('SALTOS_TEST_TOKEN'));
set_data('server/remote_addr', getenv('SALTOS_TEST_REMOTE_ADDR'));
set_data('server/user_agent', getenv('SALTOS_TEST_USER_AGENT'));
// Hide the permission catalogue only for this process.
db_query('CREATE TEMPORARY TABLE tbl_apps_perms (app_id INT, perm_id INT, allow INT, deny INT)');
check_user('customers', 'view');

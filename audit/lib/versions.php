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

/**
 * Audit versions
 *
 * This script runs in the temporary installation, receives a JSON list of apps in the
 * standard input and checks the hash chain of the versions of all their records with the
 * same function that the history of the apps uses, it prints as JSON the number of records
 * and versions checked, or the error of the first break.
 */
foreach (glob('php/autoload/*.php') as $file) {
    if (basename($file) !== 'zindex.php') {
        require $file;
    }
}
$_CONFIG = eval_attr(prepare_config_files(xmlfiles2array(detect_config_files('xml/config.xml'))));
db_connect();
require_once 'php/lib/version.php';
$result = [];
foreach (json_decode(file_get_contents('php://stdin'), true, 512, JSON_THROW_ON_ERROR) as $app) {
    $table = app2table($app);
    $result[$app] = ['records' => 0, 'versions' => 0];
    foreach (execute_query_array("SELECT DISTINCT reg_id FROM {$table}_version") as $row) {
        $versions = get_version($app, intval(is_array($row) ? $row['reg_id'] : $row));
        $result[$app]['records']++;
        $result[$app]['versions'] += count($versions);
    }
}
echo json_encode($result, JSON_THROW_ON_ERROR);

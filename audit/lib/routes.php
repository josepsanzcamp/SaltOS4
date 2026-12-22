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
 * Audit routes
 *
 * This script runs in the temporary installation, receives a JSON list of apps in the
 * standard input and prints as JSON the routes of all their actions, including the routes of
 * the nodes with id requested by the id alone.
 */
// List the routes of the actions of the apps received in the standard input, using the same
// files and names that the app action uses to find the node that answers each request.
foreach (glob('php/autoload/*.php') as $file) {
    if (basename($file) !== 'zindex.php') {
        require $file;
    }
}
$_CONFIG = eval_attr(prepare_config_files(xmlfiles2array(detect_config_files('xml/config.xml'))));
$result = [];
foreach (json_decode(file_get_contents('php://stdin'), true, 512, JSON_THROW_ON_ERROR) as $app) {
    $file = detect_app_file($app);
    if (!file_exists($file)) {
        continue;
    }
    foreach (xmlfile2array($file) as $key => $val) {
        $result[] = "app/$app/" . fix_key($key);
        // The nodes with id are also requested by the id alone, as <create id="insert"> by insert
        if (is_attr_value($val) && isset($val['#attr']['id'])) {
            $result[] = "app/$app/" . fix_key($key) . '/' . $val['#attr']['id'];
            $result[] = "app/$app/" . $val['#attr']['id'];
        }
    }
}
echo json_encode(array_values(array_unique($result)), JSON_THROW_ON_ERROR);

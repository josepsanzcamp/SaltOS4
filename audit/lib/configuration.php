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
 * Audit configuration
 *
 * This script runs in the temporary installation and prints as JSON its effective
 * configuration: the database driver, the directories and their checks, the checks of
 * Composer and the session lifetime, and the result of the checks with a missing upload
 * directory, changed only in the memory of this process.
 */
// Read the effective configuration in the temporary installation without dispatching a request.
foreach (glob('php/autoload/*.php') as $file) {
    if (basename($file) !== 'zindex.php') {
        require $file;
    }
}
$_CONFIG = eval_attr(prepare_config_files(xmlfiles2array(detect_config_files('xml/config.xml'))));
$paths = [];
foreach (get_config('dirs') as $key => $dir) {
    $paths[$key] = realpath(get_directory("dirs/$key"));
}
$result = [
    'root' => getcwd(),
    'driver' => get_config('db/type'),
    'dirs' => $paths,
    'errors' => check_directories(),
    'composer' => array_column(check_composer(), 'error'),
    'short' => get_config('auth/tokenshortexpires'),
    'long' => get_config('auth/tokenlongexpires'),
];

// Only change the in-memory configuration of this CLI process.
set_config('dirs/uploaddir', getcwd() . '/data/missing-upload');
$result['missing'] = check_directories();
echo json_encode($result, JSON_THROW_ON_ERROR);

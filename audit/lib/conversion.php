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
 * Audit conversion
 *
 * This script runs in the temporary installation, receives a JSON list of files in the
 * standard input and prints as JSON the text of each file, converted with the same functions
 * that the indexing uses, and whether each file was decoded as an image.
 */
// Convert to text the files received in the standard input, as the indexing of the files does,
// and report if each one was decoded as an image, that leaves its tiff in the cache.
foreach (glob('php/autoload/*.php') as $file) {
    if (basename($file) !== 'zindex.php') {
        require $file;
    }
}
$_CONFIG = eval_attr(prepare_config_files(xmlfiles2array(detect_config_files('xml/config.xml'))));
require_once 'php/lib/unoconv.php';
$result = [];
foreach (json_decode(file_get_contents('php://stdin'), true, 512, JSON_THROW_ON_ERROR) as $file) {
    $text = unoconv2txt($file);
    $result[basename($file)] = ['text' => $text, 'decoded' => file_exists(get_cache_file($file, '.tif'))];
}
echo json_encode($result, JSON_THROW_ON_ERROR);

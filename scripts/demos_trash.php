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

// initial settings
ini_set('date.timezone', 'Europe/Madrid');

// maximum time
$maximum = 86400 * 7;

// compute information
$hashs = glob('*');
foreach ($hashs as $hash) {
    $hash = trim($hash);
    if (strlen($hash) !== 32) {
        continue;
    }
    if (!file_exists("$hash/data/files/saltos.sqlite")) {
        continue;
    }
    $mtime = date('Y-m-d H:i:s', filemtime("$hash/data/files/saltos.sqlite"));
    $diff = time() - strtotime($mtime);
    if ($diff < $maximum) {
        continue;
    }
    $extra = '';
    $count = 0;
    while (file_exists("../removed/$hash$extra")) {
        $count++;
        $extra = ".$count";
    }
    rename($hash, "../removed/$hash$extra");
}

// remove the links of the public directory that point to removed instances
require __DIR__ . '/demos_sync.php';
demos_sync('.', '../public');

die();

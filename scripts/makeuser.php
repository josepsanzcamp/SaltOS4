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

// phpcs:disable PSR1.Files.SideEffects

function ob_passthru($cmd)
{
    ob_start();
    passthru("$cmd 2>&1");
    return ob_get_clean();
}

// Prepare the file to generate
if (!isset($argv)) {
    die();
}
array_shift($argv);
$output = array_shift($argv);

// Prepare all structure by lang, group and app
$files = glob('code/apps/*/locale/*/*.t2t');
$array = [];
foreach ($files as $file) {
    $temp = explode('/', $file);
    $lang = $temp[4];
    $group = $temp[2];
    $app = $temp[5];
    // Fix for notfound
    if ($app === 'notfound.t2t') {
        continue;
    }
    // Continue
    if (!isset($array[$lang])) {
        $array[$lang] = [];
    }
    if (!isset($array[$lang][$group])) {
        $array[$lang][$group] = [];
    }
    $array[$lang][$group][] = $app;
}

// To order the contents by group like dashboard
$orders = [
    'dashboard',
    'crm',
    'sales',
    'purchases',
    'hr',
    'certs',
    'company',
    'emails',
    'users',
    'common',
];
// The lang of the manual is the one of its file name, as en_US for docs/user_en_us.t2t
$lang = '';
foreach (array_keys($array) as $key) {
    if (strtolower("user_$key.t2t") === basename($output)) {
        $lang = $key;
    }
}
if ($lang === '') {
    echo "Unknown lang!!!\n";
    exit(1);
}
$groups = $array[$lang];
$temp = [];
foreach ($orders as $order) {
    $temp[$order] = $groups[$order];
    unset($groups[$order]);
}
if (count($groups)) {
    echo "Internal error!!!\n";
    die();
}
$groups = $temp;
unset($temp);

// To do the real user manual t2t file
$titles = [
    'en_US' => 'User Manual',
    'ca_ES' => 'Manual d\'usuari',
    'es_ES' => 'Manual de usuario',
];
$rev = intval(ob_passthru('git rev-list HEAD --count'));
$date = date('F Y');
$header = implode("\n", [
    $titles[$lang],
    "SaltOS 4.2 r$rev",
    $date,
    '',
    '',
    '',
]);
file_put_contents($output, $header);
foreach ($groups as $group => $apps) {
    foreach ($apps as $app) {
        $file = "code/apps/$group/locale/$lang/$app";
        $buffer = file_get_contents($file);
        $buffer = explode("\n", $buffer);
        foreach ($buffer as $key => $val) {
            if (substr($val, 0, 1) === '=' && substr($val, -1, 1) === '=') {
                $buffer[$key] = str_replace('=', '+', $val);
            }
            if (substr($val, 0, 1) === '[' && substr($val, -1, 1) === ']') {
                $buffer[$key] = str_replace('../../../../../ujest', '../ujest', $val);
            }
        }
        $buffer = implode("\n", $buffer);
        file_put_contents($output, $buffer, FILE_APPEND);
    }
}

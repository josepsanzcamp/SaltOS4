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

chdir('code/api');
foreach (glob('php/autoload/*.php') as $file) {
    if (basename($file) === 'zindex.php') {
        continue;
    }
    require $file;
}

init_timer();

global $_CONFIG;
$_CONFIG = eval_attr(prepare_config_files(xmlfiles2array(detect_config_files('xml/config.xml'))));
db_connect();

$orig = 'apps/tester/xml/tester.xml';
$path = 'main/layout/row';
$dest = '/tmp/tester.json';

$reset = "\e[0m";
$red = "\e[31m";
$green = "\e[32m";

$array = xmlfile2array($orig);
$array = xpath_search_first_value($path, $array);
$array = eval_attr($array);
$label = [];
foreach ($array as $key => $val) {
    $val = join_attr_value($val);
    $widget = fix_key($key);
    if ($widget === 'hidden') {
        unset($array[$key]);
        continue;
    }
    if (!isset($val['id'])) {
        unset($array[$key]);
        continue;
    }
    $array[$key] = [$widget => $val];
    if (isset($label[$val['label']])) {
        echo "{$red}Error: repeated {$val['label']} found!!!{$reset}\n";
        exit(1);
    }
    $label[$val['label']] = $val['label'];
}
$array = array_values($array);
$json = json_encode($array);
file_put_contents($dest, $json);
echo "{$green}Write $dest file{$reset}\n";

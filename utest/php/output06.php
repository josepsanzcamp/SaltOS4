<?php

/**
 *  ____        _ _    ___  ____    _  _    ___
 * / ___|  __ _| | |_ / _ \/ ___|  | || |  / _ \
 * \___ \ / _` | | __| | | \___ \  | || |_| | | |
 *  ___) | (_| | | |_| |_| |___) | |__   _| |_| |
 * |____/ \__,_|_|\__|\___/|____/     |_|(_)___/
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (C) 2007-2024 by Josep Sanz Campderrós
 * More information in https://www.saltos.org or info@saltos.org
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

foreach (glob('php/autoload/*.php') as $file) {
    if (basename($file) == 'zindex.php') {
        continue;
    }
    require $file;
}

pcov_start();
program_handlers();
init_timer();
init_random();

global $_CONFIG;
$_CONFIG = eval_attr(xmlfiles2array(detect_config_files('xml/config.xml')));
eval_iniset(get_config('iniset'));
eval_putenv(get_config('putenv'));
eval_extras(get_config('extras'));

$cache = get_cache_file('../../utest/files/bigsize.xlsx');
if (file_exists($cache)) {
    unlink($cache);
}
$buffer = file_get_contents('../../utest/files/bigsize.xlsx');
for ($i = 0; $i < 50; $i++) {
    file_put_contents($cache, $buffer, FILE_APPEND);
}
output_handler([
    'file' => $cache,
    'cache' => true,
]);

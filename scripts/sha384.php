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

// Adds the sha384 hash to the paths of the files, in the format of the integrity attribute
// (sha384-base64), the same value is used as querystring to force the download of the new
// versions and as integrity to check the contents, it processes two cases, only one by line:
// - the tags of the html with an empty integrity attribute, filling the attribute and the
//   querystring of their src or href, except the templates of the javascript (${...})
// - the strings of the javascript with the files of the libraries ('lib/...'), loaded by the
//   require of the client that uses the querystring as integrity
function sha384($file)
{
    $digest = hash_file('sha384', "code/public/$file", true);
    if ($digest === false) {
        throw new RuntimeException("Cannot hash $file");
    }
    return 'sha384-' . base64_encode($digest);
}

$buffer = file_get_contents('php://stdin');
$buffer = explode("\n", $buffer);
foreach ($buffer as $key => $val) {
    if (strpos($val, 'integrity=""') !== false) {
        $temp = explode(' ', str_replace('"', ' ', $val));
        for ($i = 0; $i < count($temp); $i++) {
            if (in_array($temp[$i], ['src=', 'href='], true) && !str_contains($temp[$i + 1], '${')) {
                $sha384 = sha384($temp[$i + 1]);
                $buffer[$key] = str_replace('integrity=""', "integrity=\"$sha384\"", $buffer[$key]);
                $buffer[$key] = str_replace($temp[$i + 1], $temp[$i + 1] . '?' . $sha384, $buffer[$key]);
            }
        }
    } elseif (strpos($val, "'lib/") !== false) {
        $temp = explode(' ', str_replace("'", ' ', $val));
        for ($i = 0; $i < count($temp); $i++) {
            if (substr($temp[$i], 0, 4) === 'lib/' && substr($temp[$i], -1, 1) !== '/') {
                $sha384 = sha384($temp[$i]);
                $buffer[$key] = str_replace($temp[$i], $temp[$i] . '?' . $sha384, $buffer[$key]);
            }
        }
    }
}
$buffer = implode("\n", $buffer);
echo $buffer;

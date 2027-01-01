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

function encode_bad_chars($cad, $pad = '_', $extra = '')
{
    $orig = [
        'á', 'à', 'ä', 'â', 'é', 'è', 'ë', 'ê', 'í', 'ì', 'ï', 'î',
        'ó', 'ò', 'ö', 'ô', 'ú', 'ù', 'ü', 'û', 'ñ', 'ç',
        'Á', 'À', 'Ä', 'Â', 'É', 'È', 'Ë', 'Ê', 'Í', 'Ì', 'Ï', 'Î',
        'Ó', 'Ò', 'Ö', 'Ô', 'Ú', 'Ù', 'Ü', 'Û', 'Ñ', 'Ç',
    ];
    $dest = [
        'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i',
        'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'n', 'c',
        'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i',
        'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'n', 'c',
    ];
    $cad = str_replace($orig, $dest, $cad);
    $cad = strtolower($cad);
    $len = strlen($cad);
    for ($i = 0; $i < $len; $i++) {
        $letter = $cad[$i];
        $replace = true;
        if ($letter >= 'a' && $letter <= 'z') {
            $replace = false;
        }
        if ($letter >= '0' && $letter <= '9') {
            $replace = false;
        }
        if (strpos($extra, $letter) !== false) {
            $replace = false;
        }
        if ($replace) {
            $cad[$i] = $pad;
        }
    }
    $cad = trim_words($cad, $pad);
    return $cad;
}

function trim_words($cad, $pad = ' ')
{
    do {
        $len1 = strlen($cad);
        $cad = str_replace($pad . $pad, $pad, $cad);
        $len2 = strlen($cad);
    } while ($len1 - $len2 > 0);
    $len = strlen($pad);
    if (substr($cad, 0, $len) === $pad) {
        $cad = substr($cad, $len);
    }
    if (substr($cad, -$len, $len) === $pad) {
        $cad = substr($cad, 0, -$len);
    }
    return $cad;
}

function ob_passthru($cmd)
{
    ob_start();
    passthru("$cmd 2>&1");
    return ob_get_clean();
}

// Prepare the files to use and output variables
if (!isset($argv)) {
    die();
}
array_shift($argv);
$outfile = array_shift($argv);
$jsonfile = array_shift($argv);

// Prepare the json
$json = json_decode(file_get_contents($jsonfile), true);
$images = [];
foreach ($json as $item) {
    $type = array_key_first($item);
    $item = $item[$type];
    if (isset($images[$type])) {
        continue;
    }
    $label = encode_bad_chars($item['label'], '-');
    $file1 = "ujest/snaps/widgets-$label-light.webp";
    $file2 = "ujest/snaps/widgets-$label-dark.webp";
    if (!file_exists($file1) || !file_exists($file2)) {
        continue;
    }
    // The name of the joined image depends on the contents of both snapshots, so a new
    // snapshot never reuses an old image of the cache
    $file3 = 'code/data/cache/' . md5(md5_file($file1) . md5_file($file2)) . '.png';
    if (!file_exists($file3)) {
        passthru("convert $file1 $file2 +append $file3");
    }
    if (file_exists($file3)) {
        $images[$type] = $file3;
    }
}
//~ print_r($images);
//~ die();

// Get the source and process it
$buffer = file_get_contents($outfile);
$hash1 = md5($buffer);
$buffer = explode("\n", $buffer);
// The images of the widgets are added to the sections of the material render
$prefix = 'saltos.material.__field.';
foreach ($buffer as $key => $val) {
    if (strncmp($prefix, $val, strlen($prefix)) === 0) {
        if ($buffer[$key - 1] === '```' && $buffer[$key + 1] === '```') {
            $type = strtok(substr($val, strlen($prefix)), ' ');
            if (isset($images[$type])) {
                $buffer[$key + 2] = "\n[../{$images[$type]}]\n";
            }
        }
    }
}
//~ print_r($buffer);
//~ die();
$buffer = implode("\n", $buffer);
$hash2 = md5($buffer);
if ($hash1 !== $hash2) {
    file_put_contents($outfile, $buffer);
}

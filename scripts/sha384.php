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
// versions and as integrity to check the contents, it processes these cases, only one by line:
// - the tags of the html with an empty integrity attribute, filling the attribute and the
//   querystring of their src or href, except the templates of the javascript (${...})
// - the links of the html to the icons and to the manifest, only as querystring because their
//   tags do not use the integrity attribute
// - the strings of the javascript and the json with the files of the libraries and the images
//   ('lib/...', 'img/...' or "img/..."), the libraries are loaded by the require of the client
//   that uses the querystring as integrity, the images only use it as querystring
// - the urls of the css (url(...)) of local files, all of them in the line, only as querystring
//   to force the download of the new versions of the fonts and the images, only with the css
//   argument, followed by the optional directory of the css inside the public directory
function sha384($file)
{
    $digest = hash_file('sha384', "code/public/$file", true);
    if ($digest === false) {
        throw new RuntimeException("Cannot hash $file");
    }
    return 'sha384-' . base64_encode($digest);
}

$css = isset($argv[1]) && $argv[1] === 'css';
$base = isset($argv[2]) ? $argv[2] . '/' : '';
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
    } elseif (preg_match('~<link rel="(icon|apple-touch-icon|manifest)"~', $val)) {
        $temp = explode(' ', str_replace('"', ' ', $val));
        for ($i = 0; $i < count($temp); $i++) {
            if ($temp[$i] === 'href=') {
                $sha384 = sha384($temp[$i + 1]);
                $buffer[$key] = str_replace($temp[$i + 1], $temp[$i + 1] . '?' . $sha384, $buffer[$key]);
            }
        }
    } elseif (preg_match('~(\'lib|\'img|"img)/~', $val)) {
        $temp = explode(' ', str_replace(["'", '"'], ' ', $val));
        for ($i = 0; $i < count($temp); $i++) {
            $prefix = substr($temp[$i], 0, 4);
            if (in_array($prefix, ['lib/', 'img/'], true) && substr($temp[$i], -1, 1) !== '/') {
                $sha384 = sha384($temp[$i]);
                $buffer[$key] = str_replace($temp[$i], $temp[$i] . '?' . $sha384, $buffer[$key]);
            }
        }
    } elseif ($css && strpos($val, 'url(') !== false) {
        $pattern = '/url\(([\'"]?)([^\'")]+)\1\)/';
        $buffer[$key] = preg_replace_callback($pattern, function ($matches) use ($base) {
            [$url, $quote, $file] = $matches;
            if (str_contains($file, ':') || str_contains($file, '?') || str_starts_with($file, '#')) {
                return $url;
            }
            $sha384 = sha384($base . $file);
            return "url($quote$file?$sha384$quote)";
        }, $val);
    }
}
$buffer = implode("\n", $buffer);
echo $buffer;

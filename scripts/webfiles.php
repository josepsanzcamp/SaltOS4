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

/**
 * Web files
 *
 * The index.html and the proxy.js of the web directory are the sources of the client, they
 * load each file of the client one by one and they work as is in the development mode, this
 * script reads from them the files that make web joins in the bundles, in the same order:
 *
 * - list: prints the css or js files of the libraries (lib) or of the client (app) that
 *   the index loads, separated by spaces and relative to the web directory
 * - proxy: prints the files that the proxy loads with importScripts
 * - index: prints the index of make web, where the files of each bundle are replaced by
 *   one tag of the bundle (lib/index.css, index.css, lib/index.js and index.js), the
 *   policy is added later by csphash.php
 *
 * Each link and script tag of the files must be in its own line
 *
 * Usage: php scripts/webfiles.php list code/web/index.html css|js lib|app
 * Usage: php scripts/webfiles.php proxy code/web/proxy.js
 * Usage: php scripts/webfiles.php index code/web/index.html
 */

/**
 * Fail
 *
 * Writes the message in the error output and ends with an error code, so the makefile stops
 *
 * @message => the message of the error
 */
function fail($message): never
{
    fwrite(STDERR, "$message\n");
    exit(1);
}

/**
 * Tags
 *
 * Returns the css and js files of the lines of the index, indexed by the number of the
 * line, with its type (css or js) and its group (lib or app)
 *
 * @lines => the lines of the index
 */
function tags($lines)
{
    $tags = [];
    foreach ($lines as $key => $line) {
        if (preg_match('~<link href="([^"]+\.css)" rel="stylesheet">~', $line, $match)) {
            $type = 'css';
        } elseif (preg_match('~<script src="([^"]+\.js)"></script>~', $line, $match)) {
            $type = 'js';
        } else {
            continue;
        }
        $group = str_starts_with($match[1], 'lib/') ? 'lib' : 'app';
        $tags[$key] = ['file' => $match[1], 'type' => $type, 'group' => $group];
    }
    return $tags;
}

if (!isset($argv[2]) || !in_array($argv[1], ['list', 'proxy', 'index'], true)) {
    fail('Usage: php scripts/webfiles.php list|proxy|index <file> [css|js lib|app]');
}
$buffer = file_get_contents($argv[2]);
if ($buffer === false) {
    fail("Error: {$argv[2]} not found");
}
$lines = explode("\n", $buffer);

if ($argv[1] === 'list') {
    $files = [];
    foreach (tags($lines) as $tag) {
        if ($tag['type'] === ($argv[3] ?? '') && $tag['group'] === ($argv[4] ?? '')) {
            $files[] = $tag['file'];
        }
    }
    if (!count($files)) {
        fail("Error: no files found in {$argv[2]}");
    }
    echo implode(' ', $files) . "\n";
    die();
}

if ($argv[1] === 'proxy') {
    if (!preg_match('~importScripts\(([^)]+)\)~', $buffer, $match)) {
        fail("Error: importScripts not found in {$argv[2]}");
    }
    echo implode(' ', array_map(fn($file) => trim($file, " '\""), explode(',', $match[1]))) . "\n";
    die();
}

$lines = explode("\n", $buffer);
$bundles = [
    'css' => ['lib' => 'lib/index.css', 'app' => 'index.css'],
    'js' => ['lib' => 'lib/index.js', 'app' => 'index.js'],
];
$done = [];
foreach (tags($lines) as $key => $tag) {
    $bundle = $bundles[$tag['type']][$tag['group']];
    if (isset($done[$bundle])) {
        unset($lines[$key]);
        continue;
    }
    $done[$bundle] = true;
    $html = $tag['type'] === 'css'
        ? "<link href=\"$bundle\" rel=\"stylesheet\" integrity=\"\">"
        : "<script src=\"$bundle\" integrity=\"\"></script>";
    $lines[$key] = preg_replace('~<.*>~', $html, $lines[$key]);
}
echo implode("\n", $lines);

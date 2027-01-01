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

/**
 * Make results
 *
 * This script adds the Results chapter at the end of a t2t document with the summaries of
 * the last runs of the tests, each summary is a section titled with its first line and its
 * text as verbatim with the long lines wrapped, the summaries say when they were run and the
 * code they ran on, so the code of the document can be newer than the results.
 *
 * Usage: php scripts/makeresults.php DOCUMENT [SUMMARY...]
 */

if (!isset($argv)) {
    die();
}
$document = $argv[1] ?? '';
if (!is_file($document)) {
    fwrite(STDERR, "Expected an existing t2t document\n");
    exit(1);
}
$lines = [
    '+Results+',
    '',
    'The results of the last runs of the tests kept when this document was generated. Each one',
    'says when it was run and the code it ran on, the code of this document can be newer.',
    '',
];
$summaries = array_slice($argv, 2);
if (!$summaries) {
    $lines[] = 'No results were kept when this document was generated.';
    $lines[] = '';
}
foreach ($summaries as $file) {
    $text = rtrim((string)file_get_contents($file));
    $title = (string)strtok($text, "\n");
    $body = trim(substr($text, strlen($title)), "\n");
    // The long lines are wrapped to fit in the page, keeping their indentation
    $wrapped = [];
    foreach (explode("\n", $body) as $line) {
        if (strlen($line) <= 90) {
            $wrapped[] = $line;
            continue;
        }
        $lead = str_repeat(' ', strlen($line) - strlen(ltrim($line)));
        $indent = "$lead  ";
        $wrapped[] = $lead . wordwrap(ltrim($line), 90 - strlen($indent), "\n$indent", true);
    }
    $body = implode("\n", $wrapped);
    $lines[] = "++$title++";
    $lines[] = '';
    $lines[] = '```';
    $lines[] = $body;
    $lines[] = '```';
    $lines[] = '';
}
file_put_contents($document, rtrim((string)file_get_contents($document)) . "\n\n\n" . implode("\n", $lines));

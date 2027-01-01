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
 * Make the developer manual
 *
 * This script builds the docs/devel.t2t file using the markdown files of the
 * agents directory, the order of the chapters is the order of the links of the
 * documentation index of AGENTS.md, and the markdown headings and the headers
 * of the tables are translated to the txt2tags syntax
 *
 * Usage: php scripts/makedevel.php docs/devel.t2t
 */

function ob_passthru($cmd)
{
    ob_start();
    passthru("$cmd 2>&1");
    return ob_get_clean();
}

// Prepare the output file
if (!isset($argv)) {
    die();
}
array_shift($argv);
$outfile = array_shift($argv);
if (!$outfile) {
    die("Usage: php scripts/makedevel.php docs/devel.t2t\n");
}

// Get the chapters from the documentation index of AGENTS.md
preg_match_all('~\]\((agents/[a-z0-9-]+\.md)\)~', file_get_contents('AGENTS.md'), $matches);
$files = array_values(array_unique($matches[1]));
if (!count($files)) {
    die("Chapters not found in AGENTS.md\n");
}

// Translate the markdown of each chapter to txt2tags
$chapters = [];
foreach ($files as $file) {
    if (!file_exists($file)) {
        die("File $file not found\n");
    }
    $lines = explode("\n", rtrim(file_get_contents($file)));
    $code = false;
    $list = false;
    foreach ($lines as $key => $line) {
        if (str_starts_with($line, '```')) {
            $code = !$code;
            $list = false;
            continue;
        }
        if ($code) {
            continue;
        }
        // The headings, # Title is +Title+, ## Title is ++Title++, and so on, without inline code
        if (preg_match('~^(#{1,5}) (.+)$~', $line, $match)) {
            $marks = str_repeat('+', strlen($match[1]));
            $lines[$key] = $marks . str_replace('`', '', $match[2]) . $marks;
            $list = false;
            continue;
        }
        // The inline code, `code` is ``code``
        $line = preg_replace('~(?<!`)`([^`]+)`(?!`)~', '``$1``', $line);
        $lines[$key] = $line;
        // The lists end with two blank lines in txt2tags and with one in markdown
        if (preg_match('~^\s*([-*+]|\d+\.) ~', $line)) {
            $list = true;
            continue;
        }
        if ($list && $line === '') {
            $next = $lines[$key + 1] ?? '';
            if ($next !== '' && !preg_match('~^(\s|[-*+] |\d+\. )~', $next)) {
                $lines[$key] = "\n";
                $list = false;
            }
            continue;
        }
        if ($list && !preg_match('~^\s~', $line)) {
            $list = false;
        }
        // The headers of the tables, the separator line is removed
        $next = $lines[$key + 1] ?? '';
        if (str_starts_with($line, '|') && preg_match('~^\|( *:?-+:? *\|)+$~', $next)) {
            $lines[$key] = '|' . $line;
            unset($lines[$key + 1]);
        }
    }
    if ($code) {
        die("Code block not closed in $file\n");
    }
    $chapters[] = implode("\n", $lines);
}

// Compute the gitversion and date
$rev = intval(ob_passthru('git rev-list HEAD --count'));
$date = date('F Y');

// Write the t2t file only if it changes
$buffer = "Devel Documentation\nSaltOS 4.2 r$rev\n$date\n\n\n\n";
$buffer .= implode("\n\n\n", $chapters) . "\n";
if (!file_exists($outfile) || md5_file($outfile) !== md5($buffer)) {
    file_put_contents($outfile, $buffer);
}

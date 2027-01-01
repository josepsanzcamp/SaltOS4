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
 * Test summary
 *
 * This script writes the summary of a full run of the tests from its JUnit files, with the
 * time, the code and the tests and assertions of each file, and the line coverage when there
 * is one:
 *
 * - audit ENGINE: audit/reports/audit-summary-ENGINE.txt of make audit, the ZAP audit writes
 *   its own zap-summary-ENGINE.txt
 * - utest: utest/reports/utest-summary.txt of make utest file=all
 * - ujest: ujest/reports/ujest-summary.txt of make ujest file=all, from the JSON file of Jest
 *   and the coverage summary of nyc, Jest does not count the assertions
 *
 * Usage: php scripts/testsummary.php audit ENGINE | utest | ujest
 */

require_once __DIR__ . '/../audit/lib/revision.php';

if (!isset($argv)) {
    die();
}
$kind = $argv[1] ?? '';
$engine = $argv[2] ?? '';
if ($kind === 'audit' && in_array($engine, ['sqlite', 'mariadb'], true)) {
    $dir = __DIR__ . '/../audit/reports';
    $title = "Audit of SaltOS ($engine)";
    $junits = ["$dir/audit-$engine-main.xml" => '', "$dir/audit-$engine-compact.xml" => ' (compact)'];
    $output = "$dir/audit-summary-$engine.txt";
} elseif ($kind === 'utest' && $engine === '') {
    $dir = __DIR__ . '/../utest/reports';
    $title = 'PHPUnit tests of SaltOS';
    $junits = ["$dir/utest.xml" => ''];
    $output = "$dir/utest-summary.txt";
} elseif ($kind === 'ujest' && $engine === '') {
    $dir = __DIR__ . '/../ujest/reports';
    $title = 'Jest tests of SaltOS';
    $junits = [];
    $output = "$dir/ujest-summary.txt";
} else {
    fwrite(STDERR, "Expected audit sqlite, audit mariadb, utest or ujest\n");
    exit(1);
}
$rows = [];
$total = ['tests' => 0, 'assertions' => 0, 'problems' => 0, 'time' => 0.0];
$end = 0;
$coverage = null;
foreach ($junits as $file => $suffix) {
    if (!file_exists($file)) {
        continue;
    }
    $end = max($end, (int)filemtime($file));
    $xml = simplexml_load_file($file);
    if ($xml === false) {
        fwrite(STDERR, "Cannot read $file\n");
        exit(1);
    }
    // The suites of the classes are the ones with the file attribute
    foreach ($xml->xpath('//testsuite[@file]') as $suite) {
        $problems = (int)$suite['errors'] + (int)$suite['failures'] + (int)$suite['skipped'];
        $name = basename((string)$suite['file']) . $suffix;
        $rows[] = [$name, (int)$suite['tests'], (int)$suite['assertions'], $problems];
        $total['tests'] += (int)$suite['tests'];
        $total['assertions'] += (int)$suite['assertions'];
        $total['problems'] += $problems;
        $total['time'] += (float)$suite['time'];
    }
}
// The clover file gives the executable and the covered lines of the whole code
$clover = "$dir/$kind-clover.xml";
if (file_exists($clover)) {
    $xml = simplexml_load_file($clover);
    if ($xml === false) {
        fwrite(STDERR, "Cannot read $clover\n");
        exit(1);
    }
    $metrics = $xml->project->metrics;
    $coverage = [(int)$metrics['coveredstatements'], (int)$metrics['statements']];
}
if ($kind === 'ujest' && file_exists("$dir/ujest.json")) {
    $json = json_decode((string)file_get_contents("$dir/ujest.json"), true);
    foreach ($json['testResults'] as $result) {
        $tests = count($result['assertionResults']);
        $problems = 0;
        foreach ($result['assertionResults'] as $test) {
            $problems += $test['status'] === 'passed' ? 0 : 1;
        }
        $rows[] = [basename($result['name']), $tests, null, $problems];
        $total['tests'] += $tests;
        $total['problems'] += $problems;
        $total['time'] += ($result['endTime'] - $result['startTime']) / 1000;
    }
    // Jest gives the files in the order of their run
    usort($rows, fn($a, $b) => strcmp($a[0], $b[0]));
    $total['assertions'] = null;
    $total['problems'] += $json['success'] ? 0 : 1;
    $end = (int)($json['startTime'] / 1000 + $total['time']);
    // The coverage summary of nyc, written by jest_coverage.php
    $summary = json_decode((string)file_get_contents('/tmp/jest.report/summary/coverage-summary.json'), true);
    $coverage = [(int)$summary['total']['lines']['covered'], (int)$summary['total']['lines']['total']];
}
if (!$rows) {
    fwrite(STDERR, "No results for the summary\n");
    exit(1);
}
$lines = [
    $title,
    '',
    'Run: ' . date('Y-m-d H:i T', $end - (int)$total['time']) . ', ' . intdiv((int)$total['time'], 60)
        . ' minutes of tests',
    'Code: SaltOS ' . audit_revision(),
    '',
    sprintf('  %-32s %6s %11s  %s', 'File', 'Tests', 'Assertions', 'Result'),
];
foreach ($rows as [$name, $tests, $assertions, $problems]) {
    $assertions = $assertions ?? '-';
    $lines[] = sprintf('  %-32s %6d %11s  %s', $name, $tests, $assertions, $problems ? 'FAILED' : 'PASSED');
}
$lines[] = sprintf('  %-32s %6d %11s', 'Total', $total['tests'], $total['assertions'] ?? '-');
$lines[] = '';
if ($coverage !== null) {
    [$covered, $statements] = $coverage;
    // Truncated to two decimals as the coverage of PHPUnit
    $percent = $statements ? floor($covered * 10000 / $statements) / 100 : 0;
    $lines[] = sprintf('Line coverage: %.2f%% (%d of %d lines)', $percent, $covered, $statements);
    $lines[] = '';
}
$lines[] = 'Result: ' . ($total['problems'] ? 'FAILED' : 'PASSED');
file_put_contents($output, implode("\n", $lines) . "\n");

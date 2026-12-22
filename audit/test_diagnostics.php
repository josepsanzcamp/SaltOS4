<?php

/**
 *  ____        _ _    ___  ____  _  _
 * / ___|  __ _| | |_ / _ \/ ___|| || |
 * \___ \ / _` | | __| | | \___ \| || |_
 *  ___) | (_| | | |_| |_| |___) |__   _|
 * |____/ \__,_|_|\__|\___/|____/   |_|
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (c) 2007-2026 Josep Sanz Campderrós
 * SPDX-License-Identifier: MIT
 * Licensed under the MIT License.
 * See the LICENSE file in the project root for full license information.
 */

declare(strict_types=1);

// phpcs:disable PSR1.Classes.ClassDeclaration
// phpcs:disable Squiz.Classes.ValidClassName
// phpcs:disable PSR1.Methods.CamelCapsMethodName
// phpcs:disable PSR1.Files.SideEffects

/**
 * Audit diagnostics
 *
 * This test checks the reports of events and JavaScript errors and the rotation of the logs.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_diagnostics extends permission_profiles
{
    /**
     * Configure logs
     *
     * Sets a small size for the logs in the private configuration and returns the directory
     * of the logs.
     */
    private function configure_logs(): string
    {
        $config = $this->instance->configuration();
        $path = $config['root'] . '/data/files/config.xml';
        $local = simplexml_load_file($path);
        $debug = $local->addChild('debug');
        $debug->addChild('logfile', 'audit-events.log');
        $debug->addChild('jserrorfile', 'audit-errors.log');
        $debug->addChild('maxfilesize', '1024');
        $this->assertTrue($local->asXML($path));
        return $config['dirs']['logsdir'];
    }

    /**
     * Error reports
     *
     * Checks that the reports of events and errors are stored with their user.
     */
    public function test_error_reports(): void
    {
        $dir = $this->configure_logs();
        $report = [
            'jserror' => 'Audit exception', 'details' => 'Audit details', 'backtrace' => 'Audit frame',
        ];
        foreach (array_keys($report) as $key) {
            $partial = $report;
            unset($partial[$key]);
            $response = $this->api('alice', 'add/error', $partial);
            $this->assertSame(['error'], array_keys($response));
            $this->assertSame("$key not found", $response['error']['text']);
            $this->assertNotEmpty($response['error']['code']);
            $this->assertFileDoesNotExist("$dir/audit-errors.log");
        }
        $this->assertSame(['status' => 'ok'], $this->api('alice', 'add/error', $report));
        $this->assertSame(['status' => 'ok'], $this->api('bob', 'add/log', ['msg' => 'Audit event']));
        $errors = file_get_contents("$dir/audit-errors.log");
        $events = file_get_contents("$dir/audit-events.log");
        $this->assertStringContainsString('Audit event', $events);
        $this->assertStringNotContainsString('Audit event', $errors);
        foreach ($report as $field) {
            $this->assertStringContainsString($field, $errors);
            $this->assertStringNotContainsString($field, $events);
        }
    }

    /**
     * Log rotation
     *
     * Checks that the logs are rotated when they exceed their size.
     */
    public function test_log_rotation(): void
    {
        $dir = $this->configure_logs();
        $expected = [];
        foreach ([1, 2, 3] as $index) {
            $message = "Event $index " . str_repeat('x', 1024);
            $this->assertSame(['status' => 'ok'], $this->api('alice', 'add/log', ['msg' => $message]));
            $current = file_get_contents("$dir/audit-events.log");
            $this->assertStringEndsWith(": $message\n", $current);
            $this->assertSame(1, substr_count($current, "\n"));
            $name = $index === 3 ? 'audit-events.log' : "audit-events.$index.log.gz";
            $expected[$name] = $current;
        }
        $this->assertCount(3, glob("$dir/audit-events*"));
        foreach ($expected as $name => $contents) {
            if (str_ends_with($name, '.gz')) {
                $this->assertSame($contents, gzdecode(file_get_contents("$dir/$name")));
            }
        }

        $this->permission('supervisors', 'list|all', true, 'fileslog');
        $this->permission('supervisors', 'view|all', true, 'fileslog');
        $filter = ['search' => 'audit-events'];
        $this->denied($this->api('alice', 'app/fileslog/list/data', $filter), 'List logs');
        $list = $this->api('eva', 'app/fileslog/list/data', $filter);
        $this->assertEqualsCanonicalizing(array_keys($expected), array_column($list['data'], 'name'));
        foreach ($list['data'] as $row) {
            $route = 'app/fileslog/view/' . $row['id'];
            $this->denied($this->api('alice', $route), $row['name']);
            $view = $this->api('eva', $route);
            $this->assertSame($row['name'], $view['data']['name']);
            $this->assertSame($expected[$row['name']], $view['data']['data']);
        }
    }
}

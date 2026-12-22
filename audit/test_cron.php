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
 * Audit cron
 *
 * This test checks the cron tasks launched for all the users.
 */
require_once __DIR__ . '/lib/instance.php';

use PHPUnit\Framework\TestCase;

/**
 * Main class of this audit test
 *
 * The class uses the audit instance without the reference dataset.
 */
final class test_cron extends TestCase
{
    /**
     * Logins with shell syntax
     *
     * Runs a task of every minute for all the users with a login that contains shell syntax
     * and checks that the syntax is never run, while the task runs for that user.
     */
    public function test_logins_with_shell_syntax(): void
    {
        $instance = audit_instance::get();
        $root = $instance->configuration()['root'];
        $marker = "$root/data/temp/cron-injected";
        // The login can be set by any user with permission on the users app
        $login = 'audit$(touch data/temp/cron-injected)';
        $db = $instance->connect();
        $db->prepare("INSERT INTO tbl_users (active, login, name, group_id, groups_id, start, end, days)
            VALUES (1, ?, 'Cron audit', 1, '', '00:00:00', '23:59:59', '1111111')")->execute([$login]);
        // A task of every minute for all the users, in a temporary app of this installation
        mkdir("$root/apps/auditcron/xml", 0700, true);
        $xml = '<root><tasks><task minute="*"><task cmd="about" user="*"/></task></tasks></root>';
        file_put_contents("$root/apps/auditcron/xml/cron.xml", $xml);
        try {
            audit_instance::command([PHP_BINARY, 'index.php', 'cron'], '', $root);
            // Wait for the commands launched in the background
            for ($i = 0; $i < 60; $i++) {
                $running = false;
                foreach (glob("$root/data/cron/*.pid") as $file) {
                    if (posix_kill(intval(unserialize(file_get_contents($file))['pid']), 0)) {
                        $running = true;
                    }
                }
                if (!$running) {
                    break;
                }
                sleep(1);
            }
            $this->assertFalse($running, 'The cron commands did not finish');
            $outputs = implode('', array_map('file_get_contents', glob("$root/data/cron/*.out")));
            $this->assertFileDoesNotExist($marker);
            $this->assertStringContainsString('"about"', $outputs);
        } finally {
            unlink("$root/apps/auditcron/xml/cron.xml");
            rmdir("$root/apps/auditcron/xml");
            rmdir("$root/apps/auditcron");
            $db->prepare('DELETE FROM tbl_users WHERE login = ?')->execute([$login]);
            if (file_exists($marker)) {
                unlink($marker);
            }
        }
    }
}

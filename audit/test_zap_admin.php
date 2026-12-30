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
 * Audit ZAP admin
 *
 * This test of OWASP ZAP is excluded from the default run because it needs the image of ZAP,
 * use make audit file=zap to run all the tests of ZAP or make audit file=zap_admin to run it.
 */
require_once __DIR__ . '/lib/zap_test.php';

/**
 * Main class of this audit test
 */
final class test_zap_admin extends zap_test
{
    /**
     * Admin
     *
     * Checks that the apps of the admin are denied to the other users, with the sessions,
     * logins, filters, trash, push messages, cron, users and groups of carol, and that a
     * user can not raise her permissions.
     */
    public function test_admin(): void
    {
        $this->isolation('admin');
    }
}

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

// phpcs:disable PSR1.Classes.ClassDeclaration
// phpcs:disable Squiz.Classes.ValidClassName
// phpcs:disable PSR1.Methods.CamelCapsMethodName
// phpcs:disable PSR1.Files.SideEffects


/**
 * Audit ZAP active
 *
 * This test of OWASP ZAP is excluded from the default run because it needs the image of ZAP,
 * use make audit file=zap to run all the tests of ZAP or make audit file=zap_active to run it.
 */
require_once __DIR__ . '/lib/zap_test.php';

/**
 * Main class of this audit test
 */
final class test_zap_active extends zap_test
{
    /**
     * Active scan
     *
     * Sends the same requests than the passive scan, and repeats them with the attacks of
     * the active rules of ZAP, as SQL injection, cross site scripting, command injection or
     * path traversal, and checks that they only give the accepted alerts.
     */
    public function test_active_scan(): void
    {
        $alerts = $this->scan('active');
        foreach (['iris', 'alice'] as $user) {
            $status = $this->api($user, 'auth/check')['status'] ?? null;
            $this->assertSame('ok', $status, "Session of $user");
        }
        $this->check_alerts($alerts);
    }
}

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
 * Audit ZAP emails
 *
 * This test of OWASP ZAP is excluded from the default run because it needs the image of ZAP,
 * use make audit file=zap to run all the tests of ZAP or make audit file=zap_emails to run it.
 */
require_once __DIR__ . '/lib/zap_test.php';

/**
 * Main class of this audit test
 */
final class test_zap_emails extends zap_test
{
    /**
     * Emails
     *
     * Checks the isolation of the email accounts, with their passwords, and of the emails,
     * with their attachments, folders, moves, signatures and addresses, the replies and the
     * forwards are checked by test_zap_sendmail.
     */
    public function test_emails(): void
    {
        $this->isolation('emails');
    }
}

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
 * Test password
 *
 * This test performs some tests to validate the correctness
 * of the password functions
 */

/**
 * Importing namespaces
 */
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\Depends;

/**
 * Loading helper function
 *
 * This file contains the needed function used by the unit tests
 */
require_once 'lib/utestlib.php';
require_once 'php/lib/password.php';

/**
 * Main class of this unit test
 */
final class test_password extends TestCase
{
    #[testdox('password functions')]
    /**
     * password test
     *
     * This test performs some tests to validate the correctness
     * of the password functions
     */
    public function test_password(): void
    {
        $this->assertSame(password_strength('admin'), 0);
        $this->assertSame(password_strength('Admin.123'), 50);
        $this->assertSame(password_strength('#Admin.123.'), 75);
        $this->assertSame(password_strength('#Admin.123..'), 100);
    }

    #[testdox('password encryption')]
    /**
     * password encryption test
     *
     * This test validates the encryption of the password fields, with and without key, the
     * values already encrypted and the values that can not be decrypted
     */
    public function test_password_encryption(): void
    {
        $old = get_config('server/cryptkey');

        // Without key the values are not changed
        set_config('server/cryptkey', '');
        $this->assertSame(password_encrypt('secret'), 'secret');
        $this->assertSame(password_decrypt('secret'), 'secret');

        // With key the values are encrypted with a new nonce each time
        set_config('server/cryptkey', 'utest');
        $cipher = password_encrypt('secret');
        $this->assertNotSame($cipher, 'secret');
        $this->assertNotSame(password_encrypt('secret'), $cipher);
        $this->assertSame(password_decrypt($cipher), 'secret');

        // The empty values and the values already encrypted are not changed
        $this->assertSame(password_encrypt(''), '');
        $this->assertSame(password_decrypt(''), '');
        $this->assertSame(password_encrypt($cipher), $cipher);

        // The values that can not be decrypted are returned as is
        $this->assertSame(password_decrypt('secret'), 'secret');
        $this->assertSame(password_decrypt('c2VjcmV0'), 'c2VjcmV0');
        $this->assertSame(password_decrypt(substr($cipher, 0, -4) . 'AAAA'), substr($cipher, 0, -4) . 'AAAA');

        // Other key can not decrypt the values
        set_config('server/cryptkey', 'other');
        $this->assertSame(password_decrypt($cipher), $cipher);

        set_config('server/cryptkey', $old);
    }

    #[testdox('password cryptkey errors')]
    /**
     * password cryptkey errors test
     *
     * This test validates that the change of the key requires both keys and that the old key
     * is the key of the config
     */
    public function test_password_cryptkey_errors(): void
    {
        test_external_exec('php/password1.php', 'phperror.log', 'old key is not the key of the config');
        test_external_exec('php/password2.php', 'phperror.log', 'old and new keys are required');
    }
}

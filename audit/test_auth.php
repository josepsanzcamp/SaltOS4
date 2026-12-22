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
 * Audit authentication
 *
 * This test checks the login, the disabled accounts, the update of the password and the
 * renewal of an expired password.
 */
require_once __DIR__ . '/lib/auth_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the helpers of the authentication profiles.
 */
final class test_auth extends auth_profiles
{
    /**
     * Login and disabled account
     *
     * Checks that a valid login opens a session and that a disabled account can not log in.
     */
    public function test_login_and_disabled_account(): void
    {
        $this->rejected($this->instance->request('auth/login', ['user' => 'test_alice']));
        $this->rejected($this->login('alice', 'incorrect'));
        $this->db->prepare('UPDATE tbl_users SET active = 0 WHERE id = ?')->execute([$this->users['alice']]);
        $this->rejected($this->login('alice'));
        $this->db->prepare('UPDATE tbl_users SET active = 1 WHERE id = ?')->execute([$this->users['alice']]);
        $this->customer($this->session('alice', $this->login('alice')), 'alice');
    }

    /**
     * Password update
     *
     * Checks that the password can be changed with the current one and that the old password
     * stops working.
     */
    public function test_password_update(): void
    {
        $token = $this->session('alice', $this->login('alice'));
        $new = bin2hex(random_bytes(16));
        $change = ['oldpass' => $this->password, 'newpass' => $new, 'renewpass' => $new];
        $this->rejected($this->instance->request('auth/update', $change));
        $mismatch = ['renewpass' => 'different'] + $change;
        $this->rejected($this->instance->request('auth/update', $mismatch, $token));
        $wrong = ['oldpass' => 'incorrect'] + $change;
        $this->rejected($this->instance->request('auth/update', $wrong, $token));
        $weak = ['newpass' => 'a', 'renewpass' => 'a'] + $change;
        $response = $this->instance->request('auth/update', $weak, $token);
        $this->rejected($response);
        $this->assertSame('New password strength error', $response['text']);
        $this->customer($token, 'alice');

        $updated = $this->session('alice', $this->instance->request('auth/update', $change, $token));
        $this->assertTrue($updated !== $token);
        $this->closed($token);
        $this->rejected($this->login('alice'));
        $reuse = ['oldpass' => $new, 'newpass' => $this->password, 'renewpass' => $this->password];
        $response = $this->instance->request('auth/update', $reuse, $updated);
        $this->rejected($response);
        $this->assertSame('New password used previously', $response['text']);
        $this->customer($updated, 'alice');
        $this->customer($this->session('alice', $this->login('alice', $new)), 'alice');
    }

    /**
     * Expired password renewal
     *
     * Checks that an expired password forces its renewal before giving access.
     */
    public function test_expired_password_renewal(): void
    {
        $token = $this->session('alice', $this->login('alice'));
        // Move only the deadline. The normal request performs expiration.
        $query = $this->db->prepare("UPDATE tbl_users_passwords SET expires_at = '2000-01-01 00:00:00'
            WHERE user_id = ? AND active = 1");
        $query->execute([$this->users['alice']]);
        $this->assertSame(1, $query->rowCount());
        $expired = $this->login('alice');
        $this->rejected($expired);
        $this->assertTrue($expired['expired']);
        $this->closed($token);

        $new = bin2hex(random_bytes(16));
        $renew = [
            'user' => 'test_alice',
            'oldpass' => $this->password,
            'newpass' => $new,
            'renewpass' => $new,
        ];
        $this->rejected($this->instance->request('auth/renew', ['renewpass' => 'different'] + $renew));
        $renewed = $this->session('alice', $this->instance->request('auth/renew', $renew));
        $this->customer($renewed, 'alice');
        $this->rejected($this->login('alice'));
        $this->customer($this->session('alice', $this->login('alice', $new)), 'alice');
    }
}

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
 * Audit sessions
 *
 * This test checks the replacement of the tokens, the logout, the expiration and the refresh
 * of the sessions.
 */
require_once __DIR__ . '/lib/auth_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the helpers of the authentication profiles.
 */
final class test_sessions extends auth_profiles
{
    /**
     * Replacement and logout
     *
     * Checks that a new token replaces the previous one and that the logout closes the
     * session.
     */
    public function test_replacement_and_logout(): void
    {
        $first = $this->session('alice', $this->login('alice'));
        $other = $this->session('carol', $this->login('carol'));
        $this->customer($first, 'alice');
        $this->customer($other, 'carol');

        $second = $this->session('alice', $this->login('alice'));
        $this->assertTrue($second !== $first);
        $this->closed($first);
        $this->customer($second, 'alice');
        $this->customer($other, 'carol');

        $this->assertSame('ok', $this->instance->request('auth/logout', [], $second)['status']);
        $this->closed($second);
        $this->rejected($this->instance->request('auth/logout', [], $second));
        $this->customer($other, 'carol');
    }

    /**
     * Session expiration
     *
     * Checks that an expired session is rejected and closed, while the other sessions
     * continue and a new login works.
     */
    public function test_session_expiration(): void
    {
        $token = $this->session('alice', $this->login('alice'));
        $other = $this->session('carol', $this->login('carol'));
        $query = $this->db->prepare("UPDATE tbl_users_tokens SET expires_at = '2000-01-01 00:00:00'
            WHERE token = ? AND active = 1");
        $query->execute([$token]);
        $this->assertSame(1, $query->rowCount());
        $this->closed($token);
        $this->customer($other, 'carol');
        $this->customer($this->session('alice', $this->login('alice')), 'alice');
    }

    /**
     * Session refresh
     *
     * Checks that the activity refreshes the session within its absolute lifetime of 30
     * days.
     */
    public function test_session_refresh(): void
    {
        $token = $this->session('alice', $this->login('alice'));
        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid'));
        $soon = $now->modify('+5 minutes')->format('Y-m-d H:i:s');
        $this->db->prepare('UPDATE tbl_users_tokens SET expires_at = ? WHERE token = ?')
            ->execute([$soon, $token]);
        $check = $this->instance->request('auth/check', [], $token);
        $this->assertSame('ok', $check['status']);
        $this->assertGreaterThan($soon, $check['expires_at']);

        // The default absolute lifetime is 30 days, even with recent activity.
        $created = $now->modify('+5 minutes')->sub(new DateInterval('PT720H'));
        $this->db->prepare('UPDATE tbl_users_tokens SET created_at = ?, expires_at = ? WHERE token = ?')
            ->execute([$created->format('Y-m-d H:i:s'), $soon, $token]);
        $check = $this->instance->request('auth/check', [], $token);
        $this->assertSame('ok', $check['status']);
        $this->assertSame($soon, $check['expires_at']);
        $query = $this->db->prepare('SELECT expires_at FROM tbl_users_tokens WHERE token = ?');
        $query->execute([$token]);
        $this->assertSame($soon, $query->fetchColumn());
        $query->closeCursor();
        $this->customer($token, 'alice');
    }
}

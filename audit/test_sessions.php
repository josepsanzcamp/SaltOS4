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
 * This test checks the limit of the sessions of a user, the sessions of the profile, the logout,
 * the expiration and the refresh of the sessions.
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
     * Limit and logout
     *
     * Checks that a new login keeps the previous sessions up to the limit of five, closing the
     * oldest one, and that the logout closes only its session.
     */
    public function test_limit_and_logout(): void
    {
        $first = $this->session('alice', $this->login('alice'));
        $other = $this->session('carol', $this->login('carol'));
        $this->customer($first, 'alice');
        $this->customer($other, 'carol');

        $second = $this->session('alice', $this->login('alice'));
        $this->assertTrue($second !== $first);
        $this->customer($first, 'alice');
        $this->customer($second, 'alice');

        $last = $second;
        for ($i = 0; $i < 4; $i++) {
            $last = $this->session('alice', $this->login('alice'));
        }
        $this->closed($first);
        $this->customer($second, 'alice');
        $this->customer($last, 'alice');
        $this->customer($other, 'carol');

        $this->assertSame('ok', $this->instance->request('auth/logout', [], $last)['status']);
        $this->closed($last);
        $this->rejected($this->instance->request('auth/logout', [], $last));
        $this->customer($second, 'alice');
        $this->customer($other, 'carol');
    }

    /**
     * Sessions of the profile
     *
     * Checks that the profile lists only the sessions of the user and closes the other ones,
     * that the current session is not closed by this action and that a user can not close
     * the sessions of another user.
     */
    public function test_profile_sessions(): void
    {
        $first = $this->session('alice', $this->login('alice'));
        $second = $this->session('alice', $this->login('alice'));
        $other = $this->session('carol', $this->login('carol'));

        $list = $this->instance->request('auth/sessions/list', [], $second);
        $this->assertSame('ok', $list['status']);
        $this->assertCount(2, $list['rows']);
        $this->assertSame([true, false], array_column($list['rows'], 'current'));
        $ids = array_column($list['rows'], 'id');
        $this->rejected($this->instance->request('auth/sessions/list'));

        $close = $this->instance->request('auth/sessions/close', ['ids' => $ids], $other);
        $this->assertSame('ok', $close['status']);
        $this->customer($first, 'alice');
        $this->customer($second, 'alice');
        $this->customer($other, 'carol');

        $close = $this->instance->request('auth/sessions/close', ['ids' => $ids], $second);
        $this->assertSame('ok', $close['status']);
        $this->closed($first);
        $this->customer($second, 'alice');
        $list = $this->instance->request('auth/sessions/list', [], $second);
        $this->assertCount(1, $list['rows']);
        $this->rejected($this->instance->request('auth/sessions/close', ['ids' => $ids]));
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

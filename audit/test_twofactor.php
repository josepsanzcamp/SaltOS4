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
 * Audit two-factor authentication
 *
 * This test checks the login with the code of the authenticator app, the registration and
 * the disable from the profile, the registration forced by the configuration, and the reset
 * and the history of the users app.
 */
require_once __DIR__ . '/lib/auth_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the helpers of the authentication profiles, the codes are computed with
 * oathtool, each code can only be used once, so the login after the registration uses the
 * code of the next period.
 */
final class test_twofactor extends auth_profiles
{
    /**
     * Login with code
     *
     * Checks that a user with the two-factor authentication only gets a session with a valid
     * code, and that a code can not be used twice.
     */
    public function test_login_with_code(): void
    {
        [$secret, $used] = $this->enable_twofactor($this->session('alice', $this->login('alice')));
        $this->assertSame(1, $this->flag('alice'));
        $this->assertSame([1], $this->secrets('alice'));

        $response = $this->login('alice');
        $this->rejected($response);
        $this->assertTrue($response['twofactor']);
        $this->assertArrayNotHasKey('enroll', $response);
        $this->rejected($this->code('alice', $this->wrong($secret)));
        $this->rejected($this->code('alice', $used));
        $this->customer($this->session('alice', $this->code('alice', $this->totp($secret, 1))), 'alice');
        $this->rejected($this->code('alice', $this->totp($secret, 1)));
        // A user without the two-factor authentication ignores the code and the secret, they
        // do not register the secret of another user
        $this->customer($this->session('bob', $this->code('bob', $this->totp($secret, 1), $secret)), 'bob');
        $this->assertSame([], $this->secrets('bob'));
    }

    /**
     * Profile disable
     *
     * Checks that the two-factor authentication can only be disabled from the profile with a
     * valid code, and that the secret is kept as inactive.
     */
    public function test_profile_disable(): void
    {
        $token = $this->session('alice', $this->login('alice'));
        [$secret] = $this->enable_twofactor($token);
        $again = $this->instance->request('auth/twofactor/setup', [], $token);
        $this->rejected($again);
        $this->assertSame('Two-factor already enabled', $again['text']);
        $this->rejected($this->instance->request('auth/twofactor/disable', [], $token));
        $wrong = ['code' => $this->wrong($secret)];
        $this->rejected($this->instance->request('auth/twofactor/disable', $wrong, $token));
        // Another session can not use the profile without the code either
        $this->rejected($this->instance->request('auth/twofactor/disable', [], $this->token('bob')));
        $this->assertSame([1], $this->secrets('alice'));

        $code = ['code' => $this->totp($secret, 1)];
        $this->assertSame('ok', $this->instance->request('auth/twofactor/disable', $code, $token)['status']);
        $this->assertSame(0, $this->flag('alice'));
        $this->assertSame([0], $this->secrets('alice'));
        $this->customer($this->session('alice', $this->login('alice')), 'alice');
        $this->rejected($this->instance->request('auth/twofactor/setup', []));
    }

    /**
     * Forced registration
     *
     * Checks that the configuration forces the registration in the next login of each user,
     * that the registration needs a valid code of the offered secret, and that the profile
     * and the users app can not disable it.
     */
    public function test_forced_registration(): void
    {
        // The configuration also forces the registration of the administrator, its session
        // is opened before, the open sessions are not affected
        $this->users_admin('eva');
        $this->token('eva');
        $this->configure('auth', 'forcetwofactor', '1');
        $response = $this->login('bob');
        $this->rejected($response);
        $this->assertTrue($response['twofactor']);
        $secret = $response['enroll']['secret'];
        $this->assertStringStartsWith('data:image/png;base64,', $response['enroll']['qrcode']);
        $this->rejected($this->code('bob', $this->wrong($secret), $secret));
        $this->rejected($this->code('bob', $this->totp($secret)));
        $this->assertSame([], $this->secrets('bob'));
        $token = $this->session('bob', $this->code('bob', $this->totp($secret), $secret));
        $this->assertSame([1], $this->secrets('bob'));

        $code = ['code' => $this->totp($secret, 1)];
        $disable = $this->instance->request('auth/twofactor/disable', $code, $token);
        $this->rejected($disable);
        $this->assertSame('Two-factor required by the configuration', $disable['text']);
        $update = $this->api('eva', "app/users/update/{$this->users['bob']}", ['twofactor' => 0]);
        $this->assertSame('ok', $update['status']);
        $this->assertSame([1], $this->secrets('bob'));
        $this->customer($this->session('bob', $this->code('bob', $this->totp($secret, 1))), 'bob');
    }

    /**
     * Reset and history
     *
     * Checks that only a user with permissions on the users app can reset the two-factor
     * authentication of another user and see its history, that the reset asks for a new
     * registration, and that the versions of the user never contain the secret.
     */
    public function test_reset_and_history(): void
    {
        [$secret] = $this->enable_twofactor($this->session('alice', $this->login('alice')));
        $alice = $this->users['alice'];
        $reset = ['resettwofactor' => 1];
        $this->denied($this->api('bob', "app/users/update/$alice", $reset), 'Reset without permission');
        $this->denied($this->api('bob', "app/users/view/$alice"), 'History without permission');
        $this->assertSame([1], $this->secrets('alice'));

        $this->users_admin('eva');
        $view = json_encode($this->api('eva', "app/users/view/$alice"));
        $this->assertStringContainsString('twofactor', $view);
        $this->assertStringNotContainsString($secret, $view);
        $this->assertSame('ok', $this->api('eva', "app/users/update/$alice", $reset)['status']);
        $this->assertSame(1, $this->flag('alice'));
        $this->assertSame([0], $this->secrets('alice'));
        $response = $this->login('alice');
        $this->rejected($response);
        $this->assertNotSame($secret, $response['enroll']['secret']);
        $this->rejected($this->code('alice', $this->totp($secret, 1)));

        $query = $this->db->prepare('SELECT data FROM tbl_users_version WHERE reg_id = ?');
        $query->execute([$alice]);
        $versions = $query->fetchAll(PDO::FETCH_COLUMN);
        $this->assertNotEmpty($versions);
        foreach ($versions as $data) {
            $this->assertStringNotContainsString($secret, serialize(unserialize(base64_decode($data, true))));
        }
    }

    /**
     * Code
     *
     * Sends the login of the user with a code, and with the secret of the registration.
     *
     * @user   => the name of the profile
     * @code   => the code of the authenticator app
     * @secret => the secret of the registration, empty when the user is registered
     */
    private function code(string $user, string $code, string $secret = ''): array
    {
        $credentials = ['user' => "test_$user", 'pass' => $this->password, 'code' => $code];
        if ($secret !== '') {
            $credentials['secret'] = $secret;
        }
        return $this->instance->request('auth/login', $credentials);
    }

    /**
     * Wrong
     *
     * Returns a code that is not valid for the secret in the accepted periods.
     *
     * @secret => the secret in base32
     */
    private function wrong(string $secret): string
    {
        $valid = [$this->totp($secret, -1), $this->totp($secret), $this->totp($secret, 1)];
        $code = '000000';
        while (in_array($code, $valid, true)) {
            $code = str_pad(strval(intval($code) + 1), 6, '0', STR_PAD_LEFT);
        }
        return $code;
    }

    /**
     * Flag
     *
     * Returns the switch of the two-factor authentication of the user.
     *
     * @user => the name of the profile
     */
    private function flag(string $user): int
    {
        $query = $this->db->prepare('SELECT twofactor FROM tbl_users WHERE id = ?');
        $query->execute([$this->users[$user]]);
        return (int)$query->fetchColumn();
    }

    /**
     * Secrets
     *
     * Returns the active field of the stored secrets of the user, the oldest first.
     *
     * @user => the name of the profile
     */
    private function secrets(string $user): array
    {
        $query = $this->db->prepare('SELECT active FROM tbl_users_twofactor WHERE user_id = ? ORDER BY id');
        $query->execute([$this->users[$user]]);
        return array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Users admin
     *
     * Gives to the user the permissions to list, view and edit all the users.
     *
     * @user => the name of the profile
     */
    private function users_admin(string $user): void
    {
        foreach (['list|all', 'view|all', 'edit|all'] as $perm) {
            $this->permission($user, $perm, true, 'users');
        }
    }
}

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
 * Authentication profiles
 *
 * This file contains the base class of the tests of the authentication and the sessions.
 */
require_once __DIR__ . '/permission_profiles.php';

/**
 * Main class of the authentication profiles
 *
 * Follow the same session through the HTTP API, without the per-user token cache.
 */
abstract class auth_profiles extends permission_profiles
{
    /**
     * Session
     *
     * Checks that the answer of a login is a valid session of the user and that the token is
     * accepted by the check action, returns the token.
     *
     * @user     => the name of the profile
     * @response => the answer of the login
     */
    protected function session(string $user, array $response): string
    {
        $this->assertSame('ok', $response['status']);
        $this->assertSame($this->users[$user], (int)$response['user_id']);
        $this->assertNotEmpty($response['token']);
        $this->assertGreaterThan($response['created_at'], $response['expires_at']);
        $token = $response['token'];
        $check = $this->instance->request('auth/check', [], $token);
        $this->assertSame('ok', $check['status']);
        $this->assertSame($this->users[$user], (int)$check['user_id']);
        $this->assertTrue($token === $check['token']);
        $this->assertSame($response['created_at'], $check['created_at']);
        $this->assertGreaterThanOrEqual($response['created_at'], $check['updated_at']);
        return $token;
    }

    /**
     * Rejected
     *
     * Checks that the answer is a rejected authentication without token.
     *
     * @response => the answer of the authentication action
     */
    protected function rejected(array $response): void
    {
        $this->assertSame('ko', $response['status']);
        $this->assertArrayNotHasKey('token', $response);
    }

    /**
     * Closed
     *
     * Checks that the token is rejected by the API and that it is inactive in the database.
     *
     * @token => the token of the session
     */
    protected function closed(string $token): void
    {
        $this->rejected($this->instance->request('auth/check', [], $token));
        $query = $this->db->prepare('SELECT active FROM tbl_users_tokens WHERE token = ?');
        $query->execute([$token]);
        $this->assertSame(0, $query->fetchColumn());
    }

    /**
     * Customer
     *
     * Checks that the session can view the customer of the owner.
     *
     * @token => the token of the session
     * @owner => the name of the profile that owns the customer
     */
    protected function customer(string $token, string $owner): void
    {
        $id = $this->customers[$owner];
        $view = $this->instance->request("app/customers/view/$id", [], $token);
        $this->assertSame($owner, $view['data']['name']);
    }

    /**
     * Enable two-factor
     *
     * Registers the authenticator app of the user from its profile and returns the secret and
     * the code used, that can not be used again.
     *
     * @token => the token of the session of the user
     */
    protected function enable_twofactor(string $token): array
    {
        $setup = $this->instance->request('auth/twofactor/setup', [], $token);
        $this->assertSame('ok', $setup['status']);
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{16,}$/', $setup['secret']);
        $enable = ['secret' => $setup['secret'], 'code' => $this->totp($setup['secret'])];
        $this->assertSame('ok', $this->instance->request('auth/twofactor/enable', $enable, $token)['status']);
        return [$setup['secret'], $enable['code']];
    }
}

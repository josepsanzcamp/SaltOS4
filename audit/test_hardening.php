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
 * Audit hardening
 *
 * This test checks the limits of the failed logins, the timing of the logins, the address of
 * the client, the disabled users, the anonymous reports and the security headers.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_hardening extends permission_profiles
{
    /**
     * Configure
     *
     * Sets a value of the private configuration.
     *
     * @section => the section of the configuration
     * @key     => the key of the value
     * @value   => the value
     */
    private function configure(string $section, string $key, string $value): void
    {
        $path = $this->instance->configuration()['root'] . '/data/files/config.xml';
        $local = simplexml_load_file($path);
        $local->addChild($section)->addChild($key, $value);
        $this->assertTrue($local->asXML($path));
    }

    /**
     * Blocked
     *
     * Checks that the login is rejected because it is blocked.
     *
     * @response => the answer of the login
     * @context  => the text shown when the check fails
     */
    private function blocked(array $response, string $context): void
    {
        $this->assertSame('ko', $response['status'] ?? null, $context);
        $this->assertSame('Too many attempts', $response['text'] ?? null, $context);
        $this->assertArrayNotHasKey('token', $response, $context);
    }

    private int $now = 0;

    /**
     * Shift
     *
     * Moves the stored attempts of a status back in time, the newest first, to simulate
     * their spread.
     *
     * @status => the status of the attempts
     * @ages   => the ages in seconds
     */
    private function shift(string $status, array $ages): void
    {
        // Move the stored attempts back in time, the newest first, to simulate their spread.
        $rows = $this->db->query("SELECT id FROM tbl_users_logins WHERE status = '$status'
            ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertCount(count($ages), $rows);
        $query = $this->db->prepare('UPDATE tbl_users_logins SET created_at = ? WHERE id = ?');
        foreach ($rows as $key => $id) {
            $query->execute([date('Y-m-d H:i:s', $this->now - $ages[$key]), $id]);
        }
    }

    /**
     * Attempts
     *
     * Returns the stored login attempts.
     */
    private function attempts(): array
    {
        return $this->db->query('SELECT login, remote_addr, user_agent, status FROM tbl_users_logins
            ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Login attempts
     *
     * Checks that the failed logins block the login from the same address, that other logins
     * and addresses keep their access, and that every attempt is kept.
     */
    public function test_login_attempts(): void
    {
        // The setup of the reference dataset already stored its own logins.
        $start = count($this->attempts());
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame('Permission denied', $this->login('alice', "wrong$i")['text']);
        }
        // The right password is not checked while the login is blocked from this address.
        $this->blocked($this->login('alice'), 'Login');
        $this->blocked($this->instance->request('auth/renew', [
            'user' => 'test_alice', 'oldpass' => 'x', 'newpass' => 'y', 'renewpass' => 'y',
        ]), 'Renew');
        // Other logins and other addresses keep their access.
        $this->assertSame('ok', $this->login('bob')['status']);
        $other = ['X-Real-IP: 198.51.100.7', 'User-Agent: Audit browser'];
        $login = ['user' => 'test_alice', 'pass' => $this->password];
        $this->assertSame('ok', $this->instance->request('auth/login', $login, '', $other)['status']);

        // Every attempt is kept for the audit of the accesses.
        $attempts = array_slice($this->attempts(), $start);
        $statuses = array_column($attempts, 'status');
        $this->assertSame(['ko', 'ko', 'ko', 'ko', 'ko', 'blocked', 'blocked', 'ok', 'ok'], $statuses);
        $this->assertSame(['test_alice', '127.0.0.1'], [$attempts[0]['login'], $attempts[0]['remote_addr']]);
        $last = ['login' => 'test_alice', 'remote_addr' => '198.51.100.7', 'user_agent' => 'Audit browser'];
        $this->assertSame([...$last, 'status' => 'ok'], $attempts[8]);
    }

    /**
     * Login lock period
     *
     * Checks that the lock lasts a window after the last failure and that the blocked
     * attempts do not extend it.
     */
    public function test_login_lock_period(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login('alice', "wrong$i");
        }
        // The server stores its local time, the last failure gives the current one.
        $last = $this->db->query('SELECT MAX(created_at) FROM tbl_users_logins')->fetchColumn();
        $this->now = strtotime($last);
        // The logins of the reference dataset happened before the simulated failures.
        $old = date('Y-m-d H:i:s', $this->now - 7200);
        $this->db->exec("UPDATE tbl_users_logins SET created_at = '$old' WHERE status = 'ok'");
        // Five failures spread over fourteen minutes, the last one now.
        $this->shift('ko', [0, 60, 300, 600, 840]);
        $this->blocked($this->login('alice'), 'Spread failures');
        // The first failure leaves the window, the lock still lasts from the last one.
        $this->shift('ko', [600, 660, 900, 1200, 1440]);
        $this->blocked($this->login('alice'), 'First failure outside the window');
        // The blocked attempts do not extend the lock, it ends a window after the last failure.
        $this->shift('ko', [901, 960, 1200, 1500, 1740]);
        $this->assertSame('ok', $this->login('alice')['status']);
        $this->assertSame(5, $this->db->query("SELECT COUNT(*) FROM tbl_users_logins
            WHERE status = 'ko'")->fetchColumn());
    }

    /**
     * Login reset
     *
     * Checks that a successful login resets the failures of its login and address.
     */
    public function test_login_reset(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->login('alice', "wrong$i");
        }
        $this->assertSame('ok', $this->login('alice')['status']);
        // A successful login resets the failures of its login and address.
        for ($i = 0; $i < 4; $i++) {
            $this->assertSame('Permission denied', $this->login('alice', "again$i")['text']);
        }
        $this->assertSame('ok', $this->login('alice')['status']);
        $this->assertSame(8, $this->db->query("SELECT COUNT(*) FROM tbl_users_logins
            WHERE status = 'ko'")->fetchColumn());
    }

    /**
     * Long user agent
     *
     * Checks that a very long user agent does not break the login nor the record of a failed
     * attempt.
     */
    public function test_long_user_agent(): void
    {
        $agent = ['User-Agent: ' . str_repeat('Agent ', 60)];
        $login = ['user' => 'test_alice', 'pass' => $this->password];
        $this->assertSame('ok', $this->instance->request('auth/login', $login, '', $agent)['status']);
        $wrong = ['user' => 'test_alice', 'pass' => 'wrong'];
        $response = $this->instance->request('auth/login', $wrong, '', $agent);
        $this->assertSame('Permission denied', $response['text']);
    }

    /**
     * Logins log
     *
     * Checks that the attempts can only be read with permission and can not be changed by
     * anyone.
     */
    public function test_logins_log(): void
    {
        $this->login('alice', 'wrong');
        $this->permission('supervisors', 'list|all', true, 'loginslog');
        $this->permission('supervisors', 'view|all', true, 'loginslog');
        $list = $this->api('eva', 'app/loginslog/list/data', ['page' => 0]);
        $rows = array_column($list['data'], null, 'id');
        $failure = $this->db->query("SELECT id, login, remote_addr, status FROM tbl_users_logins
            WHERE status = 'ko'")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('test_alice', $rows[$failure['id']]['login']);
        $this->assertSame('ko', $rows[$failure['id']]['status']);
        $view = $this->api('eva', 'app/loginslog/view/' . $failure['id'])['data'];
        $expected = [$failure['login'], $failure['remote_addr']];
        $this->assertSame($expected, [$view['login'], $view['remote_addr']]);
        // The attempts can not be read without permission nor changed by anyone.
        $this->denied($this->api('frank', 'app/loginslog/list/data', ['page' => 0]), 'Frank list');
        $this->denied($this->api('alice', 'app/loginslog/view/' . $failure['id']), 'Alice view');
        $update = $this->api('eva', 'app/loginslog/update/' . $failure['id'], ['status' => 'ok']);
        $this->denied($update, 'Update');
        $this->denied($this->api('eva', 'app/loginslog/delete/' . $failure['id']), 'Delete');
        $this->denied($this->api('eva', 'app/loginslog/insert', ['login' => 'x']), 'Insert');
        $query = $this->db->prepare('SELECT status FROM tbl_users_logins WHERE id = ?');
        $query->execute([$failure['id']]);
        $this->assertSame('ko', $query->fetchColumn());
        $query->closeCursor();
    }

    /**
     * Address attempts
     *
     * Checks that the failures of many unknown logins from the same address block that
     * address, and that another address keeps its access.
     */
    public function test_address_attempts(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->assertSame('Permission denied', $this->instance->request('auth/login', [
                'user' => "unknown$i", 'pass' => 'wrong',
            ])['text']);
        }
        $this->blocked($this->login('bob'), 'Address');
        $other = ['X-Real-IP: 198.51.100.8'];
        $login = ['user' => 'test_bob', 'pass' => $this->password];
        $this->assertSame('ok', $this->instance->request('auth/login', $login, '', $other)['status']);
    }

    /**
     * Unknown login timing
     *
     * Checks that an unknown login is not answered faster than a known one.
     */
    public function test_unknown_login_timing(): void
    {
        $time = function (string $user): float {
            $start = microtime(true);
            for ($i = 0; $i < 4; $i++) {
                $this->instance->request('auth/login', ['user' => $user, 'pass' => 'wrong']);
            }
            return microtime(true) - $start;
        };
        $unknown = $time('test_nobody');
        $known = $time('test_frank');
        // Both paths hash a password, an unknown login is not answered immediately.
        $this->assertGreaterThan($known * 0.75, $unknown);
    }

    /**
     * Client address
     *
     * Checks that the address of the session comes from X-Real-IP only when the request
     * comes from a trusted proxy.
     */
    public function test_client_address(): void
    {
        $token = function (array $headers): string {
            $login = ['user' => 'test_alice', 'pass' => $this->password];
            $response = $this->instance->request('auth/login', $login, '', $headers);
            $this->assertSame('ok', $response['status']);
            $query = $this->db->prepare('SELECT remote_addr FROM tbl_users_tokens WHERE token = ?');
            $query->execute([$response['token']]);
            return $query->fetchColumn();
        };
        // The audit server is a loopback client, a trusted proxy by default.
        $this->assertSame('203.0.113.9', $token(['X-Real-IP: 203.0.113.9']));
        $this->configure('server', 'trustedproxies', '192.0.2.1');
        $this->assertSame('127.0.0.1', $token(['X-Real-IP: 203.0.113.9']));
        $this->assertSame('127.0.0.1', $token([]));
    }

    /**
     * Disabled user
     *
     * Checks that the sessions of a disabled user are closed in its next request, while the
     * other users keep their access.
     */
    public function test_disabled_user(): void
    {
        $id = $this->customers['alice'];
        $this->assertSame('alice', $this->request('bob', "view/$id")['data']['name']);
        $this->db->prepare('UPDATE tbl_users SET active = 0 WHERE id = ?')->execute([$this->users['bob']]);
        $view = $this->request('bob', "view/$id");
        $this->assertSame('Permission denied', $view['error']['text']);
        $this->assertTrue($view['logout']);
        $query = $this->db->prepare('SELECT COUNT(*) FROM tbl_users_tokens WHERE user_id = ? AND active = 1');
        $query->execute([$this->users['bob']]);
        $this->assertSame(0, $query->fetchColumn());
        $query->closeCursor();
        $this->assertSame('alice', $this->request('alice', "view/$id")['data']['name']);
    }

    /**
     * Anonymous reports
     *
     * Checks that the reports of events and errors without a session are denied and not
     * written, while a user with session can write them.
     */
    public function test_anonymous_reports(): void
    {
        $logs = $this->instance->configuration()['dirs']['logsdir'];
        $before = scandir($logs);
        $denied = ['error' => ['text' => 'Permission denied']];
        $log = $this->instance->request('add/log', ['msg' => 'Forged entry']);
        $this->assertSame($denied, ['error' => ['text' => $log['error']['text'] ?? null]]);
        $report = ['jserror' => 'x', 'details' => 'y', 'backtrace' => 'z'];
        $error = $this->instance->request('add/error', $report);
        $this->assertSame('Permission denied', $error['error']['text'] ?? null);
        $this->assertSame($before, scandir($logs));
        $this->assertSame(['status' => 'ok'], $this->api('alice', 'add/log', ['msg' => 'Signed entry']));
    }

    /**
     * Security headers
     *
     * Checks that the answers, the errors and the authentication send the headers that
     * prevent sniffing and framing.
     */
    public function test_security_headers(): void
    {
        // The answers, the errors and the authentication must keep the same protections
        foreach (['about', 'app/customers', 'auth/test'] as $route) {
            $headers = $this->instance->headers($route);
            $this->assertSame('nosniff', $headers['x-content-type-options'] ?? null, $route);
            $this->assertSame('DENY', $headers['x-frame-options'] ?? null, $route);
            $this->assertSame("frame-ancestors 'none'", $headers['content-security-policy'] ?? null, $route);
        }
    }
}

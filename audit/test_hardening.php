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
 * Audit hardening
 *
 * This test checks the limits of the failed logins, the timing of the logins, the address of
 * the client, the disabled users, the anonymous reports, the security headers and the
 * parameters of the lists.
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
     * Blocked
     *
     * Checks that the login is rejected because it is blocked, with the 429 status and
     * without the internal key of the status inside the JSON.
     *
     * @response => the answer of the login
     * @context  => the text shown when the check fails
     */
    private function blocked(array $response, string $context): void
    {
        $this->assertSame('ko', $response['status'] ?? null, $context);
        $this->assertSame('Too many attempts', $response['text'] ?? null, $context);
        $this->assertSame(429, $this->instance->status(), $context);
        $this->assertArrayNotHasKey('http_status', $response, $context);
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
        $client = $this->instance->client();
        $this->assertSame(['test_alice', $client], [$attempts[0]['login'], $attempts[0]['remote_addr']]);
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
     * Injected headers
     *
     * Checks that a user agent and a language with SQL and markup are stored as text in the
     * logins log and in the session, and do not change other data, because ZAP only attacks
     * the query string and the data of the requests.
     */
    public function test_injected_headers(): void
    {
        $agent = "Audit' OR '1'='1'; DROP TABLE tbl_users; -- <script>alert(1)</script>";
        $headers = ["User-Agent: $agent", "Accept-Language: es_ES' OR '1'='1"];
        $users = $this->db->query('SELECT COUNT(*) FROM tbl_users')->fetchColumn();
        $wrong = ['user' => 'test_alice', 'pass' => 'wrong'];
        $response = $this->instance->request('auth/login', $wrong, '', $headers);
        $this->assertSame('Permission denied', $response['text']);
        $login = ['user' => 'test_alice', 'pass' => $this->password];
        $response = $this->instance->request('auth/login', $login, '', $headers);
        $this->assertSame('ok', $response['status']);
        $check = $this->instance->request('auth/check', [], $response['token'], $headers);
        $this->assertSame('ok', $check['status']);
        $attempts = array_slice($this->attempts(), -2);
        $this->assertSame([$agent, $agent], array_column($attempts, 'user_agent'));
        $this->assertSame(['ko', 'ok'], array_column($attempts, 'status'));
        $query = $this->db->prepare('SELECT user_agent FROM tbl_users_tokens WHERE token = ?');
        $query->execute([$response['token']]);
        $this->assertSame($agent, $query->fetchColumn());
        $query->closeCursor();
        $this->assertSame($users, $this->db->query('SELECT COUNT(*) FROM tbl_users')->fetchColumn());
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
        // The tests reach the server through the gateway of its container, a trusted proxy.
        $this->assertSame('203.0.113.9', $token(['X-Real-IP: 203.0.113.9']));
        $this->configure('server', 'trustedproxies', '192.0.2.1');
        $this->assertSame($this->instance->client(), $token(['X-Real-IP: 203.0.113.9']));
        $this->assertSame($this->instance->client(), $token([]));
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
     * prevent sniffing, framing and the load by other sites.
     */
    public function test_security_headers(): void
    {
        // The answers, the errors and the authentication must keep the same protections
        foreach (['about', 'app/customers', 'auth/test'] as $route) {
            $headers = $this->instance->headers($route);
            $this->assertSame('nosniff', $headers['x-content-type-options'] ?? null, $route);
            $this->assertSame('SAMEORIGIN', $headers['x-frame-options'] ?? null, $route);
            $this->assertSame("frame-ancestors 'self'", $headers['content-security-policy'] ?? null, $route);
            $this->assertSame('same-origin', $headers['cross-origin-resource-policy'] ?? null, $route);
        }
    }

    /**
     * Unknown requests
     *
     * Checks that the unknown requests, apps, actions and routes answer 404 with the JSON of
     * the error and the security headers, and that the known routes without permissions keep
     * the 200 with the error inside the JSON.
     */
    public function test_unknown_requests(): void
    {
        $routes = [
            '' => 'Unknown request',
            'nonexistent' => 'Unknown request',
            'app' => 'App not found',
            'app/nonexistent' => 'App nonexistent not found',
            'app/customers/nonexistent' => 'Action nonexistent not found',
        ];
        foreach ($routes as $route => $text) {
            $headers = $this->instance->headers($route);
            $this->assertSame(404, $headers[':status'], $route);
            $this->assertSame('nosniff', $headers['x-content-type-options'] ?? null, $route);
            $this->assertSame($text, $this->instance->request($route)['error']['text'] ?? null, $route);
        }
    }

    /**
     * Malformed requests
     *
     * Checks that the methods other than GET and POST answer 405 with the allowed methods,
     * that the GET with contents and the POST without JSON answer 400, that the requests
     * without the required fields answer 400, and that a file that does not exist answers 403,
     * as the files of other users, to not reveal which files exist.
     */
    public function test_malformed_requests(): void
    {
        foreach (['PUT', 'DELETE', 'PATCH'] as $method) {
            // nginx only runs the index of a directory for GET, HEAD and POST and answers the
            // rest with its own 405, the script of the API answers with the allowed methods
            $this->assertSame(405, $this->instance->headers('about', $method)[':status'], $method);
            $headers = $this->instance->headers('about', $method, 'index.php');
            $this->assertSame(405, $headers[':status'], $method);
            $this->assertSame('GET, POST', $headers['allow'] ?? null, $method);
        }
        $this->instance->request('about', [], '', ['Content-Type: text/plain']);
        $this->assertSame(400, $this->instance->status(), 'GET with contents');
        $json = $this->api('alice', 'image/qrcode', ['format' => 'gif', 'msg' => 'x']);
        $this->assertSame(400, $this->instance->status(), 'Unknown format');
        $this->assertSame('Unknown format gif', $json['error']['text'] ?? null);
        $this->assertSame(400, $this->instance->headers('about', 'POST')[':status'], 'POST without JSON');
        // The required fields
        $this->permission('sales_a', 'main', true);
        $routes = [
            'add/log' => 'msg not found',
            'image/qrcode' => 'msg not found',
            'image/score' => 'pass not found',
            'upload/addfile' => 'Missing id, app, name, size, type, data, error, file, hash',
        ];
        foreach ($routes as $route => $text) {
            $json = $this->api('alice', $route, ['format' => 'json']);
            $this->assertSame(400, $this->instance->status(), $route);
            $this->assertSame($text, $json['error']['text'] ?? null, $route);
        }
        // A file that does not exist is rejected by the check, as the files of other users
        $json = $this->request('alice', 'view/viewpdf/999999');
        $this->assertSame(403, $this->instance->status());
        $this->assertSame('Permission denied', $json['error']['text'] ?? null);
    }

    /**
     * Internal errors
     *
     * Checks that the actions only allowed from the command line answer 403 from the web,
     * and that an internal error answers 500, both with the JSON of the error.
     */
    public function test_internal_errors(): void
    {
        foreach (['setup', 'cron', 'gc', 'integrity', 'indexing'] as $route) {
            $json = $this->instance->request($route);
            $this->assertSame(403, $this->instance->status(), $route);
            $this->assertArrayHasKey('error', $json, $route);
        }
        // The push action fails with a timestamp that is not a number
        $json = $this->api('alice', 'push/get/abc');
        $this->assertSame(500, $this->instance->status());
        $this->assertArrayHasKey('error', $json);
    }

    /**
     * List parameters
     *
     * Sends the search, the order, the page and the dates of the lists of all the apps with
     * values that try to break the SQL or that are not strings, and checks that each list
     * answers its data without errors, that the order is always rebuilt with the allowed
     * fields and that nothing is logged.
     */
    public function test_list_parameters(): void
    {
        // A user with the permissions of the admin, to reach the lists of all the apps
        $this->db->prepare('INSERT INTO tbl_users_apps_perms (user_id, app_id, perm_id, allow, deny)
            SELECT ?, app_id, perm_id, 1, 0 FROM tbl_apps_perms WHERE allow = 0 AND deny = 0')
            ->execute([$this->users['iris']]);
        $apps = $this->db->query('SELECT code FROM tbl_apps WHERE active = 1 ORDER BY code')
            ->fetchAll(PDO::FETCH_COLUMN);
        $routes = array_filter(
            $this->instance->routes($apps),
            fn ($route) => str_ends_with($route, '/list/data')
        );
        $this->assertNotEmpty($routes);
        $searches = ["'", '"', '\\', "' OR 1=1 -- ", '") UNION SELECT 1 -- ', '+"a -b', '%_', '*', '()'];
        $orders = [
            'id desc AND 1=2 -- ',
            'id desc, (SELECT 1) asc',
            'id; DROP TABLE tbl_users',
            '1 desc',
            'id sideways',
        ];
        // The last page is larger than the integers of PHP, as the attacks of ZAP send
        $pages = [-1, '1 OR 1=1', 1000000, '62496860050220872586508432564027095820871955'];
        $dates = ["2026-01-01' OR '1'='1", "'); DROP TABLE tbl_users -- ", '2026-13-45', 'tomorrow', '\\'];
        // Values that are not strings, as arrays and booleans, sent where a string is expected
        $types = [['x'], ['a', 'b'], ['key' => ['x']], true];
        // The DB stats app keeps its rows in its own database, its list must reach its SQL
        $this->create_dbstats();
        $json = $this->api('iris', 'app/dbstats/list/data', ['search' => 'check_user']);
        $this->assertSame(['perms:49:check_user'], array_column($json['data'] ?? [], 'source'));
        $logs = $this->instance->host_path('/opt/saltos4/instance/data/logs');
        $before = glob("$logs/*");
        foreach ($routes as $route) {
            $cases = [];
            foreach ($searches as $search) {
                $cases[] = ['search' => $search];
            }
            foreach ($orders as $order) {
                $cases[] = ['order' => $order];
            }
            foreach ($pages as $page) {
                $cases[] = ['page' => $page];
            }
            foreach ($dates as $date) {
                $cases[] = ['date1' => $date];
                $cases[] = ['date2' => $date];
            }
            foreach ($types as $type) {
                foreach (['search', 'order', 'date1', 'date2'] as $key) {
                    $cases[] = [$key => $type];
                }
            }
            foreach ($cases as $data) {
                $context = "$route " . json_encode($data);
                $json = $this->api('iris', $route, $data);
                $this->assertSame(200, $this->instance->status(), $context);
                $this->assertArrayNotHasKey('error', $json, $context);
                if (isset($json['order'])) {
                    $order = '~^\w+ (ASC|DESC)(,\w+ (ASC|DESC))*$~i';
                    $this->assertMatchesRegularExpression($order, $json['order'], $context);
                }
            }
        }
        $this->assertSame($before, glob("$logs/*"), 'Logs of the list requests');
    }

    /**
     * Permission statuses
     *
     * Checks that the requests without session answer 401, that the requests of a user
     * without the permission answer 403, that the validations of the data answer 409, and
     * that all of them contain the JSON with the text of the error.
     */
    public function test_permission_statuses(): void
    {
        // Without session, the routes of the apps also ask for the logout
        foreach (['app/customers/list', 'add/error', 'upload/addfile', 'push/get/1'] as $route) {
            $json = $this->instance->request($route);
            $this->assertSame(401, $this->instance->status(), $route);
            $this->assertSame('Permission denied', $json['error']['text'] ?? null, $route);
        }
        // A user without permissions
        $json = $this->api('grace', 'app/customers/list');
        $this->assertSame(403, $this->instance->status());
        $this->assertSame('Permission denied', $json['error']['text'] ?? null);
        // A user with the permissions of the admin that repeats the login of other user
        $this->db->prepare('INSERT INTO tbl_users_apps_perms (user_id, app_id, perm_id, allow, deny)
            SELECT ?, app_id, perm_id, 1, 0 FROM tbl_apps_perms WHERE allow = 0 AND deny = 0')
            ->execute([$this->users['iris']]);
        $json = $this->api('iris', 'app/users/insert', ['login' => 'test_alice', 'name' => 'Other']);
        $this->assertSame(409, $this->instance->status());
        $this->assertSame('Code used by other user', $json['error']['text'] ?? null);
        // The question about the session is not an error
        $json = $this->instance->request('auth/check');
        $this->assertSame(200, $this->instance->status());
        $this->assertSame('ko', $json['status'] ?? null);
    }
}

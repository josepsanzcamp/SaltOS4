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
 * Audit ZAP
 *
 * This test sends the requests of the audit through OWASP ZAP and checks its alerts, it is
 * excluded from the default run because it needs the image of ZAP and takes several minutes,
 * use make audit file=zap.
 */
require_once __DIR__ . '/lib/permission_profiles.php';
require_once __DIR__ . '/lib/zap.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_zap extends permission_profiles
{
    /**
     * Accepted alerts
     *
     * The alerts of ZAP that are expected, with the reason of each one, the risk that is
     * accepted and the pattern of the urls where they are accepted.
     */
    private const ACCEPTED = [
        // The names of the routes of the tokens log and the passwords of the users contain the
        // words token and pass, the urls never carry their values, the token is sent in the
        // Authorization header
        10024 => ['Informational', '~/\?/app/(tokenslog|users)/~'],
        // ZAP identifies the request of the login and the screen of the passwords of the users,
        // and the token of the answer of the login
        10111 => ['Informational', '~/\?/(auth/login|app/users/_passwords(/1)?)$~'],
        10112 => ['Informational', '~/\?/(auth/login|app/tokenslog/.*)$~'],
        // ZAP repeats the requests with other user agents and the answers change, because the
        // token is bound to the user agent of the login and is rejected from other browsers,
        // and nginx redirects the directory of the API to its slash with the port 80 of the
        // container instead of the port published for the tests
        10104 => ['Informational', '~(/\?/|/api$)~'],
        // The API returns the stored data as is in the lists, the data and the screens of every
        // app, the escape depends on where it is painted, the JSON is never sniffed as HTML, and
        // the client paints the data as text with a policy that blocks the inline scripts, as
        // the widgets text and the stored markup cases of test_browser.php check
        40014 => ['Low', '~/\?/app/~'],
        // The logins log and the tokens log show the address of each access to the admins, the
        // tests reach the server through the private gateway of its container, as the clients
        // of an intranet do with their private addresses
        2 => ['Low', '~/\?/app/(loginslog|tokenslog)/~'],
    ];

    /**
     * Passive scan
     *
     * Sends through ZAP the requests of a visitor without session, of a user without
     * permissions and of a user with the permissions of the admin to every route of every
     * app, and of a sales user that creates and edits a customer, and checks that the passive
     * rules only give the accepted alerts.
     */
    public function test_passive_scan(): void
    {
        $this->check_alerts($this->scan('passive'));
    }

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

    /**
     * Scan
     *
     * Starts ZAP, sends the traffic through it, runs the scan and returns its alerts, the
     * report and the log of ZAP are kept in audit/reports, out of the reach of the gc, to be
     * reviewed.
     *
     * @mode => passive or active
     */
    private function scan(string $mode): array
    {
        $zap = new audit_zap();
        try {
            $zap->start();
            // The valid logins do not pass through ZAP, the rules that repeat a recorded login
            // would issue a new token and revoke the session used by the recorded requests
            foreach (['iris', 'grace', 'alice'] as $user) {
                $this->api($user, 'auth/check');
            }
            $this->instance->set_proxy($zap->proxy());
            $this->traffic();
            $engine = getenv('SALTOS_AUDIT_DB') ?: 'sqlite';
            $report = __DIR__ . "/reports/zap-$mode-$engine.html";
            $alerts = $mode === 'active'
                ? $zap->active($this->instance->site(), str_replace('.html', '.progress', $report))
                : $zap->passive($this->instance->site());
            file_put_contents($report, $zap->report());
            file_put_contents(str_replace('.html', '.log', $report), $zap->log());
        } finally {
            $this->instance->set_proxy('');
            $zap->stop();
        }
        return $alerts;
    }

    /**
     * Check alerts
     *
     * Checks that the alerts are only the accepted ones, with their risk and urls.
     *
     * @alerts => the alerts of ZAP
     */
    private function check_alerts(array $alerts): void
    {
        $this->assertGreaterThan(0, count($alerts), 'ZAP recorded the requests');
        $found = [];
        foreach ($alerts as $alert) {
            [$risk, $pattern] = self::ACCEPTED[(int)$alert['pluginId']] ?? ['', ''];
            if ($alert['risk'] === $risk && $pattern && preg_match($pattern, $alert['url'])) {
                continue;
            }
            $found[] = "{$alert['pluginId']} {$alert['risk']}: {$alert['alert']} at {$alert['url']}";
        }
        $this->assertSame([], array_values(array_unique($found)));
    }

    /**
     * Traffic
     *
     * Sends the requests that ZAP records and analyzes.
     */
    private function traffic(): void
    {
        foreach (['auth/check', 'app/customers/list', 'app/nonexistent/list', 'about'] as $route) {
            $this->instance->request($route);
        }
        $this->instance->request('auth/login', ['user' => 'nobody', 'pass' => 'wrong']);
        // A user with the permissions that the setup gives to the admin of a new installation
        $this->db->prepare('INSERT INTO tbl_users_apps_perms (user_id, app_id, perm_id, allow, deny)
            SELECT ?, app_id, perm_id, 1, 0 FROM tbl_apps_perms WHERE allow = 0 AND deny = 0')
            ->execute([$this->users['iris']]);
        $apps = $this->db->query('SELECT code FROM tbl_apps WHERE active = 1 ORDER BY code')
            ->fetchAll(PDO::FETCH_COLUMN);
        foreach ($this->instance->routes($apps) as $route) {
            foreach (['iris', 'grace'] as $user) {
                $this->api($user, $route);
                $this->api($user, "$route/1");
            }
        }
        $id = $this->customers['alice'];
        $this->request('alice', 'list/data', ['search' => 'alice']);
        $this->request('alice', "view/$id");
        $this->request('alice', "update/$id", ['name' => 'Alice <b>bold</b>']);
        $this->request('alice', 'insert', ['active' => 1, 'name' => 'Zap', 'code' => 'ZAP']);
    }
}

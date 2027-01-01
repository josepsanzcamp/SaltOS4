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
 * ZAP test
 *
 * This file contains the code shared by the tests of OWASP ZAP: the scans of the routes, the
 * scan of the client, the blocks of the isolation between users, the accepted alerts and the
 * summaries for humans. Each test of ZAP is a file of its own, audit/test_zap_NAME.php, so a
 * failed part is fixed and repeated alone, with make audit file=zap_NAME.
 */
require_once __DIR__ . '/zap_isolation.php';
require_once __DIR__ . '/revision.php';

/**
 * Main class of the tests of ZAP
 *
 * The class uses the reference dataset of the permission profiles and the checks of the
 * isolation between users.
 */
abstract class zap_test extends zap_isolation
{
    /**
     * Writes
     *
     * The regular expression of the urls of the requests that write, the active scan attacks
     * them after the requests that only read, so the data does not change while the rules
     * compare the answers of their attacks: the authentication, that stores the attempts and
     * the sessions, the uploads of the files, and the actions that create, update, delete,
     * send, move, index or save the filters of the records.
     */
    private const WRITES = '.*/api/\\?/(auth/.*|upload/.*|app/[^/]+/(.*/)?'
        . '(insert|update|delete|sendmail|setter|move|indexing|filter|server\\w*|folder\\w*)(/.*)?)';

    /**
     * Accepted alerts
     *
     * The alerts of ZAP that are expected, with the reason of each one: the id of the rule,
     * the risk that is accepted, the pattern of the urls where it is accepted, for the rules
     * with several alerts the pattern of the name of the alert, for the rules that attack
     * the parameters the pattern of the attacked parameters, and for the rules of the data
     * in the answers the pattern of the word of the answer around the evidence. Each test
     * keeps the entries that its alerts used, and the summary lists the entries that no test
     * used.
     */
    private const ACCEPTED = [
        // The names of the routes of the tokens log and the passwords of the users contain the
        // words token and pass, the urls never carry their values, the token is sent in the
        // Authorization header
        [10024, 'Informational', '~/\?/app/(tokenslog|users)/~'],
        // ZAP identifies the request of the login, the screen of the passwords of the users and
        // the requests that create a user or change its password, with the login and the new
        // password in their data, and the token of the answer of the login, and the name of the
        // node of the expire password switch, the nodes that start with an underscore are not
        // actions and the API answers that they are not found
        [
            10111,
            'Informational',
            '~/\?/(auth/login|app/users/(_(passwords|expirepass)(/\d+)?|insert|update/\d+))$~',
        ],
        [10112, 'Informational', '~/\?/(auth/login|app/tokenslog/.*)$~'],
        // ZAP repeats the requests with other user agents and the answers change, because the
        // token is bound to the user agent of the login and is rejected from other browsers,
        // and nginx redirects the directory of the API to its slash with the port 80 of the
        // container instead of the port published for the tests, and nginx pads its pages of
        // errors and redirects for Internet Explorer, as the answers to the directories and the
        // missing files of the client
        [10104, 'Informational', '~(/\?/|/api$|/[^./]*/?$|/missing\.html$)~'],
        // The API returns the stored data as is in the lists, the data and the screens of every
        // app, the escape depends on where it is painted, the JSON is never sniffed as HTML, and
        // the client paints the data as text with a policy that blocks the inline scripts, as
        // the widgets text and the stored markup cases of test_browser.php check
        [40014, 'Low', '~/\?/app/~'],
        // The logins log and the tokens log show the address of each access to the admins, and
        // the source of an email shows to its owner the X-Originating-IP header with the address
        // of the client that sent it, the tests reach the server through the private gateway of
        // its container, as the clients of an intranet do with their private addresses
        [2, 'Low', '~/\?/app/((loginslog|tokenslog)/|emails/view/source/)~'],
        // The help pages of the apps, generated by scripts/makehtml.php, keep their styles in
        // a style block, they have no scripts and no data of the users
        [10055, 'Medium', '~/apps/\w+/locale/\w+/\w+\.html$~', '~style-src unsafe-inline~'],
        // The pages of nginx for the directories and the missing files have no scripts and no
        // contents, their only policy is the frame-ancestors of the headers of the recipe
        [10055, 'Medium', '~/(missing\.html|(lib|js|img)/)$~'],
        // The index of the client allows its inline handlers by their hashes, and the inline
        // styles, created by the libraries and used by the bodies of the emails painted in the
        // iframes, the scripts and the other contents are limited to the site
        [
            10055,
            'Medium',
            '~^http://[^/]+/(index\.html|html/index\.html)?$~',
            '~(script-src unsafe-hashes|style-src unsafe-inline)~',
        ],
        // The comments of the code of the client and of its libraries contain words as select,
        // query, user or admin, the code is public and has no secrets
        [10027, 'Informational', '~/(lib|js)/|/(proxy|index)\.js$~'],
        // The minified code of the client and of its libraries contains numbers that look like
        // dates, they are constants of the code
        [10096, 'Low', '~\.m?js$~'],
        // The config log lists tbl_config, where each list request saves its own filter, so
        // its pages change between two requests of the active scan, the order is rebuilt by
        // check_order with the allowed fields, as the lists case of test_hardening.php checks
        [40018, 'High', '~/\?/app/configlog/list/data$~', '~~', '~^(search|order|page|date1|date2)$~'],
        // The answers of the uploads and the files of the records contain the md5 hashes of the
        // names and the contents of the files, random hexadecimal words, and a run of digits of
        // a hash can look like the number of a credit card
        [10062, 'High', '~/\?/~', '~~', '~~', '~^[0-9a-f]{32}( [0-9a-f]{32})*$~'],
        // ZAP informs which answers can be stored in the caches: the answers of the API carry the
        // data of the user that requests it and forbid their storage, and the static files of
        // the client can be stored, as the recipes of the web server set
        [10049, 'Informational', '~~'],
        // The minified code of a library of the client contains calls to eval, the policy of
        // the index has no unsafe-eval and the browser blocks them
        [10110, 'Low', '~/lib/[^?]+\.js$~'],
        // ZAP sends the root of the site with the X-Original-URL and X-Rewrite-URL headers of
        // other proxies and gets the index, nginx and the API ignore these headers, and the
        // root always answers the index of the client
        [40038, 'Medium', '~^http://[^/]+/$~'],
        // The routes of the API have no file name, so the rule of the source code included by a
        // file name sends an empty value and a random one and compares their answers, that
        // change by design: the answer of an upload is the data of the uploaded file, with its
        // id, its name and its error, the id is only compared with the uploads table and never
        // used as a path, an empty search lists all the records and a random one none, and the
        // answer of a list returns the order that it applied, the default one for a random order,
        // and the signature of an email returns its body and its cc with the new account
        [43, 'High', '~/\?/upload/(addfile|delfile)$~', '~~', '~^(id|name|error)$~'],
        [43, 'High', '~/\?/app/\w+/list/data$~', '~~', '~^(search|order)$~'],
        [43, 'High', '~/\?/app/emails/create/signature$~', '~~', '~^(body|cc)$~'],
        // The screen of the tester app, the demo of the widgets, shows an example of SQL in its
        // codemirror widget
        [10099, 'Medium', '~/\?/app/tester/main$~'],
        // The isolation of the origin, needed only by the shared memory of the browsers, that
        // the client does not use, requires the Cross-Origin-Embedder-Policy header, that would
        // block the contents of the frames of the client that do not send it
        [90004, 'Low', '~~', '~Embedder~'],
        // ZAP detects that the client is a modern web application, painted by its scripts
        [10109, 'Informational', '~^http://[^/]+/(index\.html|html/(index|ping)\.html)?$~'],
    ];

    /**
     * The urls and the parameters of the alerts accepted by each entry of the accepted alerts
     */
    private array $used = [];

    /**
     * Frontend
     *
     * Requests the client as a browser does, the index, every static file of the web
     * directory, a missing file and the directories, and checks that the passive and the
     * active rules of ZAP only give the accepted alerts.
     */
    protected function frontend(): void
    {
        $engine = getenv('SALTOS_AUDIT_DB') ?: 'sqlite';
        $start = time();
        $site = $this->instance->site();
        $zap = new audit_zap();
        try {
            $zap->start();
            $this->instance->set_proxy($zap->proxy());
            $web = dirname(__DIR__, 2) . '/code/public';
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($web, FilesystemIterator::SKIP_DOTS),
            );
            $paths = ['', 'index.html', 'missing.html', 'lib/', 'js/', 'img/'];
            foreach ($files as $file) {
                $paths[] = substr($file->getPathname(), strlen($web) + 1);
            }
            sort($paths);
            $found = 0;
            foreach ($paths as $path) {
                $found += (int)($this->instance->fetch($path) === 200);
            }
            $this->assertGreaterThan(100, $found, 'Static files of the client');
            $report = dirname(__DIR__) . "/reports/zap-frontend-$engine.html";
            $alerts = $zap->active($site, str_replace('.html', '.progress', $report));
            file_put_contents($report, $zap->report());
            file_put_contents(str_replace('.html', '.log', $report), $zap->log());
            $messages = $zap->total($site);
            $attacks = $zap->attacks();
        } catch (Throwable $e) {
            $header = $this->header('frontend', $engine, $start);
            $this->write_summary('frontend', $engine, $header, $e->getMessage());
            throw $e;
        } finally {
            $this->instance->set_proxy('');
            $zap->stop();
        }
        $classified = $this->classify_alerts($alerts);
        $lines = $this->header('frontend', $engine, $start);
        $lines[] = sprintf(
            'Requests: the index, %d static files of the public directory, a missing file',
            count($paths) - 6,
        );
        $lines[] = 'and the directories, as a browser loads the client.';
        $lines[] = sprintf(
            'Messages recorded by ZAP: %d, %d of them attacks of the active scan.',
            $messages,
            $attacks,
        );
        $lines = array_merge($lines, $this->alert_lines($classified));
        $this->write_summary('frontend', $engine, $lines, '', !$classified['new']);
        $this->assertSame([], $classified['new']);
    }

    /**
     * Isolation
     *
     * Starts ZAP, prepares the data of the block, sends its requests through ZAP, runs the
     * active scan and checks the isolation and the alerts, the report, the log of ZAP and a
     * summary for humans are kept in audit/reports.
     *
     * @block => the name of the block
     */
    protected function isolation(string $block): void
    {
        $engine = getenv('SALTOS_AUDIT_DB') ?: 'sqlite';
        $report = dirname(__DIR__) . "/reports/zap-$block-$engine.html";
        $start = time();
        $zap = new audit_zap();
        try {
            $zap->start();
            // The valid logins do not pass through ZAP, as in the scan of the routes
            foreach (['iris', 'grace', 'alice', 'eva'] as $user) {
                $this->api($user, 'auth/check');
            }
            $this->prepare($block);
            $this->instance->set_proxy($zap->proxy());
            $this->attack($block);
            $this->instance->set_proxy('');
            $progress = str_replace('.html', '.progress', $report);
            $alerts = $zap->active($this->instance->site(), $progress, self::WRITES);
            $phases = ['reads' => $zap->sample('reads', 500), 'writes' => $zap->sample('writes', 500)];
            file_put_contents($report, $zap->report());
            file_put_contents(str_replace('.html', '.log', $report), $zap->log());
            $results = $this->isolation_results($zap);
            $results['phases'] = $zap->phases();
            $this->check_phases($phases, $block !== 'widgets');
        } catch (Throwable $e) {
            $this->write_summary($block, $engine, $this->header($block, $engine, $start), $e->getMessage());
            throw $e;
        } finally {
            $this->instance->set_proxy('');
            $zap->stop();
        }
        $alerts = $this->classify_alerts($alerts);
        $this->summary($block, $engine, $start, $results, $alerts);
        $this->assert_isolation($results);
        $this->assertSame([], $alerts['new']);
    }

    /**
     * Summary
     *
     * Writes the summary of a block of the isolation for humans: what was attacked, how
     * many requests and attacks were sent, what was checked and what was found.
     *
     * @block   => the name of the block
     * @engine  => the database engine
     * @start   => the time when the block started
     * @results => the results of the checks of the isolation
     * @alerts  => the new and the accepted alerts of ZAP
     */
    private function summary(string $block, string $engine, int $start, array $results, array $alerts): void
    {
        $lines = $this->header($block, $engine, $start);
        $lines[] = $block === 'certs'
            ? 'Victim: the certificates of eva, shared by the users with permissions. '
                . 'Attackers: alice and grace, without permissions in the app, and a visitor.'
            : 'Victim: carol (sales_b). Attackers: alice (sales_a), grace (no permissions), visitor.';
        $leaks = array_sum(array_map('count', $results['leaks']));
        $versions = $results['versions'];
        $passed = !$leaks && !$results['logs'] && !$results['changed'] && $results['witness'] !== 'yes'
            && !isset($versions['error']) && !$alerts['new'];
        $lines[] = sprintf(
            'Messages recorded by ZAP: %d, %d of them attacks of the active scan.',
            $results['messages'],
            $results['attacks'],
        );
        if ($results['phases']) {
            $lines[] = 'Phases of the active scan, ' . implode(', ', $results['phases']) . '.';
        }
        $lines[] = '';
        $lines[] = 'Isolation';
        $lines[] = sprintf(
            '  Markers of the victim checked: %d (%s).',
            count($results['markers']),
            implode(', ', $results['markers']),
        );
        $lines[] = sprintf(
            '  Answers to the attackers checked: %d, with a marker: %d.',
            $results['checked'],
            $leaks,
        );
        foreach ($results['leaks'] as $what => $urls) {
            $lines[] = "    $what: " . implode('; ', array_slice($urls, 0, 5));
        }
        $lines[] = sprintf(
            '  Access log entries of the attackers: %d, on the data of the victim: %d.',
            $results['entries'],
            count($results['logs']),
        );
        $lines[] = sprintf(
            '  Data of the victim unchanged: %s (%s).',
            $results['changed'] ? 'NO, changed: ' . implode(', ', $results['changed']) : 'yes',
            implode(', ', $results['state']),
        );
        if ($results['witness'] !== '') {
            $lines[] = '  Shell syntax in the name of a certificate ran: ' . $results['witness'] . '.';
        }
        if (isset($versions['error'])) {
            $lines[] = '  Version chains: BROKEN, ' . json_encode($versions['error']);
        } elseif ($versions) {
            $records = array_sum(array_column($versions, 'records'));
            $count = array_sum(array_column($versions, 'versions'));
            $lines[] = "  Version chains checked: $records records, $count versions, all valid.";
        }
        $lines = array_merge($lines, $this->alert_lines($alerts));
        $this->write_summary($block, $engine, $lines, '', $passed);
    }

    /**
     * Header
     *
     * Returns the first lines of a summary: the test, the engine, the start, the time and the
     * code of the run.
     *
     * @name   => the name of the test
     * @engine => the database engine
     * @start  => the time when the test started
     */
    private function header(string $name, string $engine, int $start): array
    {
        $minutes = intdiv(time() - $start, 60);
        return [
            "ZAP audit: $name ($engine), " . date('Y-m-d H:i T', $start) . ", $minutes minutes",
            'Code: SaltOS ' . audit_revision(),
            '',
        ];
    }

    /**
     * Alert lines
     *
     * Returns the lines of a summary with the new and the accepted alerts of ZAP.
     *
     * @alerts => the new and the accepted alerts of ZAP
     */
    private function alert_lines(array $alerts): array
    {
        $lines = ['', 'Alerts of ZAP'];
        $lines[] = sprintf(
            '  New: %d. Accepted by design: %d.',
            count($alerts['new']),
            count($alerts['accepted']),
        );
        foreach ($alerts['new'] as $alert) {
            $lines[] = "    NEW $alert";
        }
        foreach ($alerts['accepted'] as $alert => $count) {
            $lines[] = "    accepted $alert ($count urls)";
        }
        return $lines;
    }

    /**
     * Write summary
     *
     * Writes the summary of a test in audit/reports/zap-NAME-ENGINE.txt, and joins the
     * summaries of all the tests of the engine in audit/reports/zap-summary-ENGINE.txt.
     *
     * @name   => the name of the test
     * @engine => the database engine
     * @lines  => the lines of the summary
     * @error  => the error that stopped the test, if any
     * @passed => if the checks passed
     */
    private function write_summary(
        string $name,
        string $engine,
        array $lines,
        string $error,
        bool $passed = false,
    ): void {
        if ($error !== '') {
            $lines[] = "The test stopped with an error: $error";
        }
        $lines[] = '';
        $lines[] = 'Result: ' . ($passed && $error === '' ? 'PASSED' : 'FAILED');
        file_put_contents(dirname(__DIR__) . "/reports/zap-$name-$engine.txt", implode("\n", $lines) . "\n");
        // The urls and the parameters of the alerts accepted by each entry, for the summary
        $used = array_map(fn($urls) => array_values(array_unique($urls)), $this->used);
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        $accepted = dirname(__DIR__) . "/reports/zap-$name-$engine.accepted";
        file_put_contents($accepted, json_encode($used, $flags));
        $tests = [
            'passive', 'active', 'frontend', 'records', 'emails', 'sendmail', 'certs', 'admin', 'widgets',
        ];
        $parts = [];
        $results = [];
        $entries = [];
        $all = true;
        foreach ($tests as $test) {
            $file = dirname(__DIR__) . "/reports/zap-$test-$engine.txt";
            $accepted = dirname(__DIR__) . "/reports/zap-$test-$engine.accepted";
            if (file_exists($accepted)) {
                $text = (string)file_get_contents($accepted);
                $entries += json_decode($text, true, 512, JSON_THROW_ON_ERROR);
            } else {
                $all = false;
            }
            if (!file_exists($file)) {
                $results[] = sprintf('  %-8s not run', $test);
                continue;
            }
            $text = (string)file_get_contents($file);
            $result = str_contains($text, 'Result: PASSED') ? 'PASSED' : 'FAILED';
            $first = (string)strtok($text, "\n");
            $results[] = sprintf('  %-8s %s, %s', $test, $result, substr($first, strpos($first, '), ') + 3));
            $parts[] = str_repeat('=', 90) . "\n" . $text;
        }
        $unused = [];
        foreach (self::ACCEPTED as $index => [$plugin, $risk, $pattern]) {
            if ($all && !isset($entries[$index])) {
                $unused[] = "  $plugin $risk $pattern";
            }
        }
        if ($unused) {
            $results = [...$results, '', 'Accepted alerts that no test used, to review', ...$unused];
        }
        $summary = array_merge(
            ["ZAP audit of SaltOS ($engine)", '', 'Tests', ...$results, ''],
            [
                'The scans of the routes send the requests of the audit to every route of every app',
                'through ZAP, and repeat them with the attacks of its active rules. The blocks of the',
                'isolation give data with unique markers to a victim, attack it with other users and',
                'check that no answer contains a marker, no access is logged and no data changes.',
                'The details of each test follow, the reports of ZAP are in zap-NAME-ENGINE.html.',
                '',
            ],
            $parts,
        );
        file_put_contents(dirname(__DIR__) . "/reports/zap-summary-$engine.txt", implode("\n", $summary));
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
    protected function scan(string $mode): array
    {
        $engine = getenv('SALTOS_AUDIT_DB') ?: 'sqlite';
        $start = time();
        $zap = new audit_zap();
        try {
            $zap->start();
            // The valid logins do not pass through ZAP, the rules that repeat a recorded login
            // would issue a new token and revoke the session used by the recorded requests
            foreach (['iris', 'grace', 'alice'] as $user) {
                $this->api($user, 'auth/check');
            }
            $twofactor = $this->prepare_twofactor();
            $seeds = $this->seeds();
            $this->instance->set_proxy($zap->proxy());
            $this->traffic($twofactor, $seeds);
            $report = dirname(__DIR__) . "/reports/zap-$mode-$engine.html";
            $progress = str_replace('.html', '.progress', $report);
            $alerts = $mode === 'active'
                ? $zap->active($this->instance->site(), $progress, self::WRITES)
                : $zap->passive($this->instance->site());
            $phases = [];
            if ($mode === 'active') {
                $phases = ['reads' => $zap->sample('reads', 500), 'writes' => $zap->sample('writes', 500)];
                // The sample is kept to review the attacks of each phase
                $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
                file_put_contents(str_replace('.html', '.phases', $report), json_encode($phases, $flags));
            }
            file_put_contents($report, $zap->report());
            file_put_contents(str_replace('.html', '.log', $report), $zap->log());
            $messages = $zap->total($this->instance->site());
            $attacks = $zap->attacks();
            $times = $zap->phases();
        } catch (Throwable $e) {
            $this->write_summary($mode, $engine, $this->header($mode, $engine, $start), $e->getMessage());
            throw $e;
        } finally {
            $this->instance->set_proxy('');
            $zap->stop();
        }
        try {
            $this->check_phases($phases);
        } catch (Throwable $e) {
            $this->write_summary($mode, $engine, $this->header($mode, $engine, $start), $e->getMessage());
            throw $e;
        }
        $classified = $this->classify_alerts($alerts);
        $lines = $this->header($mode, $engine, $start);
        $lines[] = 'Requests: a visitor without session, a user without permissions and the admin to every';
        $lines[] = 'route of every app, with and without a record id, and a sales user with customers.';
        $lines[] = sprintf(
            'Messages recorded by ZAP: %d, %d of them attacks of the active scan.',
            $messages,
            $attacks,
        );
        if ($times) {
            $lines[] = 'Phases of the active scan, ' . implode(', ', $times) . '.';
        }
        $lines = array_merge($lines, $this->alert_lines($classified));
        $this->write_summary($mode, $engine, $lines, '', !$classified['new']);
        return $alerts;
    }

    /**
     * Check phases
     *
     * Checks that the sample of the attacks of each phase of the active scan only contains
     * urls of its phase, the requests that only read in the first scan and the requests
     * that write in the second one. The attacks also change and encode the query, where the
     * route is, so the urls are decoded and compared from their start, and some attacks
     * replace the whole query, as the arguments of PHP-CGI, and can not be classified, at
     * least half of the sample must keep its route. The scan of the writes is empty in the
     * blocks without requests that write, as the widgets.
     *
     * @phases => the urls of the sample of each phase, empty for the passive scan
     * @writes => true when the requests contain writes
     */
    private function check_phases(array $phases, bool $writes = true): void
    {
        foreach ($phases as $phase => $urls) {
            if ($phase === 'writes' && !$writes) {
                $this->assertSame([], $urls, 'Attacks of the writes scan without writes');
                continue;
            }
            $this->assertNotEmpty($urls, "Attacks of the $phase scan");
            $checked = 0;
            foreach ($urls as $url) {
                $url = rawurldecode($url);
                if (!preg_match('~/api/\?/(app|auth|upload)/~', $url)) {
                    continue;
                }
                $checked++;
                $write = preg_match('~^(?:' . self::WRITES . ')~', $url) === 1;
                $this->assertSame($phase === 'writes', $write, "The $phase scan attacked $url");
            }
            $this->assertGreaterThanOrEqual(count($urls) / 2, $checked, "Routes of the $phase scan");
        }
    }

    /**
     * Check alerts
     *
     * Checks that the alerts are only the accepted ones, with their risk and urls.
     *
     * @alerts => the alerts of ZAP
     */
    protected function check_alerts(array $alerts): void
    {
        $this->assertGreaterThan(0, count($alerts), 'ZAP recorded the requests');
        $this->assertSame([], $this->classify_alerts($alerts)['new']);
    }

    /**
     * Classify alerts
     *
     * Returns the new alerts, not accepted, and the number of urls of each accepted alert,
     * and keeps the entries of the accepted alerts that were used.
     *
     * @alerts => the alerts of ZAP
     */
    private function classify_alerts(array $alerts): array
    {
        $new = [];
        $accepted = [];
        foreach ($alerts as $alert) {
            $name = "{$alert['pluginId']} {$alert['risk']}: {$alert['alert']}";
            $param = $alert['param'] ?? '';
            foreach (self::ACCEPTED as $index => $item) {
                [$plugin, $risk, $pattern] = $item;
                if (
                    $plugin === (int)$alert['pluginId'] && $risk === $alert['risk']
                    && preg_match($pattern, $alert['url']) && preg_match($item[3] ?? '~~', $alert['alert'])
                    && preg_match($item[4] ?? '~~', $param)
                    && preg_match($item[5] ?? '~~', $alert['context'] ?? '')
                ) {
                    $accepted[$name] = ($accepted[$name] ?? 0) + 1;
                    $this->used[$index][] = trim("{$alert['url']} $param");
                    continue 2;
                }
            }
            $new[] = trim("$name at {$alert['url']} $param");
        }
        return ['new' => array_values(array_unique($new)), 'accepted' => $accepted];
    }

    /**
     * Seeds
     *
     * Gives to iris the permissions of the admin of a new installation and sends, out of ZAP,
     * the requests of iris, grace and a visitor without session to every route of every app,
     * with and without a record id, and returns the requests that ZAP must record: the routes
     * that exist, without the requests that write, that the traffic sends with their own
     * records. Checks that no request is an internal error and that every app has a valid
     * request of iris, or of the visitor for the apps without session as the login.
     */
    private function seeds(): array
    {
        // A user with the permissions that the setup gives to the admin of a new installation
        $this->db->prepare('INSERT INTO tbl_users_apps_perms (user_id, app_id, perm_id, allow, deny)
            SELECT ?, app_id, perm_id, 1, 0 FROM tbl_apps_perms WHERE allow = 0 AND deny = 0')
            ->execute([$this->users['iris']]);
        $apps = $this->db->query('SELECT code FROM tbl_apps WHERE active = 1 ORDER BY code')
            ->fetchAll(PDO::FETCH_COLUMN);
        // The DB stats app answers empty without its own database
        $this->create_dbstats();
        // The parameters of the lists reach the SQL, the active scan attacks each one
        $list = [
            'search' => 'zap',
            'order' => 'id desc',
            'page' => 1,
            'date1' => '2026-01-01',
            'date2' => '2026-12-31',
        ];
        $seeds = [];
        $valid = [];
        foreach ($this->instance->routes($apps) as $route) {
            if (preg_match('~^(?:' . self::WRITES . ')~', $this->instance->site() . "/api/?/$route")) {
                continue;
            }
            foreach ([$route, "$route/1"] as $path) {
                $cases = str_ends_with($path, '/list/data') ? [[], $list] : [[]];
                foreach ($cases as $data) {
                    foreach (['iris', 'grace', ''] as $user) {
                        $this->seed($user, $path, $data);
                        $status = $this->instance->status();
                        $this->assertNotSame(500, $status, "Request of $user to $path");
                        if ($status === 404) {
                            continue;
                        }
                        $seeds[] = [$user, $path, $data];
                        if ($user !== 'grace' && $status === 200) {
                            $valid[explode('/', $path)[1]] = true;
                        }
                    }
                }
            }
        }
        $missing = array_values(array_diff($apps, array_keys($valid)));
        $this->assertSame([], $missing, 'Apps without a valid request of the admin or the visitor');
        return $seeds;
    }

    /**
     * Seed
     *
     * Sends a request with the session of the user, or without session for an empty user.
     *
     * @user  => the name of the profile, empty for a visitor without session
     * @route => the route of the request
     * @data  => the data of the request
     */
    private function seed(string $user, string $route, array $data): void
    {
        if ($user === '') {
            $this->instance->request($route, $data);
            return;
        }
        $this->api($user, $route, $data);
    }

    /**
     * Traffic
     *
     * Sends the requests that ZAP records and analyzes: the requests of a visitor without
     * session, the seeds of iris, grace and the visitor, the two-factor authentication, and
     * the requests of alice that list, view, update and create customers, and of iris that
     * delete a customer created for it, checking their answers.
     *
     * @twofactor => the token of the session of hugo
     * @seeds     => the user, the route and the data of each seed
     */
    private function traffic(string $twofactor, array $seeds): void
    {
        foreach (['auth/check', 'app/customers/list', 'app/nonexistent/list', 'about'] as $route) {
            $this->instance->request($route);
        }
        $this->instance->request('auth/login', ['user' => 'nobody', 'pass' => 'wrong']);
        foreach ($seeds as [$user, $path, $data]) {
            $this->seed($user, $path, $data);
        }
        $this->twofactor_traffic($twofactor);
        $id = $this->customers['alice'];
        $list = $this->request('alice', 'list/data', ['search' => 'alice']);
        $ids = array_map('intval', array_column($list['data'] ?? [], 'id'));
        $this->assertSame([$id], $ids, 'List of alice');
        $this->assertSame('alice', $this->request('alice', "view/$id")['data']['name'] ?? null);
        $update = $this->request('alice', "update/$id", ['name' => 'Alice <b>bold</b>']);
        $this->assertSame('ok', $update['status'] ?? null, 'Update of alice');
        $insert = $this->request('alice', 'insert', ['active' => 1, 'name' => 'Zap', 'code' => 'ZAP']);
        $this->assertSame('ok', $insert['status'] ?? null, 'Insert of alice');
        // The deletes of the active scan repeat the delete of a customer created for it
        $disposable = ['active' => 1, 'name' => 'Disposable', 'code' => 'DISPOSABLE'];
        $created = $this->request('iris', 'insert', $disposable);
        $this->assertSame('ok', $created['status'] ?? null, 'Insert of iris');
        $delete = $this->request('iris', "delete/{$created['created_id']}");
        $this->assertSame('ok', $delete['status'] ?? null, 'Delete of iris');
    }

    /**
     * Prepare two-factor
     *
     * Registers the authenticator app of hugo and opens a session with its code, out of ZAP,
     * the valid logins do not pass through ZAP, and returns the token of the session. The
     * login with the code is checked by test_twofactor.php.
     */
    private function prepare_twofactor(): string
    {
        $setup = $this->api('hugo', 'auth/twofactor/setup');
        $this->assertSame('ok', $setup['status'] ?? null, 'Setup of the two-factor');
        $enable = ['secret' => $setup['secret'], 'code' => $this->totp($setup['secret'])];
        $this->assertSame('ok', $this->api('hugo', 'auth/twofactor/enable', $enable)['status'] ?? null);
        $login = $this->instance->request('auth/login', [
            'user' => 'test_hugo',
            'pass' => $this->password,
            'code' => $this->totp($setup['secret'], 1),
        ]);
        $this->assertSame('ok', $login['status'] ?? null, 'Login with the two-factor code');
        return $login['token'];
    }

    /**
     * Two-factor traffic
     *
     * Sends through ZAP the requests of the two-factor authentication that never open a
     * session: the status and the disable of the profile, with the session of hugo, and a
     * login with the valid password and a wrong code, so the attacks of the code reach its
     * check without issuing tokens.
     *
     * @token => the token of the session of hugo
     */
    private function twofactor_traffic(string $token): void
    {
        $status = $this->instance->request('auth/twofactor/status', [], $token);
        $this->assertSame('on', $status['twofactor'] ?? null, 'Status of the two-factor');
        $disable = $this->instance->request('auth/twofactor/disable', ['code' => '000000'], $token);
        $this->assertSame('ko', $disable['status'] ?? null, 'Disable with a wrong code');
        $login = $this->instance->request('auth/login', [
            'user' => 'test_hugo',
            'pass' => $this->password,
            'code' => '000000',
        ]);
        $this->assertSame('Two-factor code error', $login['text'] ?? null, 'Login with a wrong code');
    }
}

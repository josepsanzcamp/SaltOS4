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
 * Audit ZAP
 *
 * One ephemeral OWASP ZAP daemon of the official image, listening only on the loopback
 * interface with a random key for its API. The requests of the audit pass through it as a
 * proxy, so it records them, analyzes their answers with the passive rules and can repeat
 * them with the attacks of the active rules.
 */
final class audit_zap
{
    public const IMAGE = 'saltos4-zap';

    /**
     * The rules whose alerts are returned with the word of the answer around their evidence
     */
    private const CONTEXT = ['10062'];

    private string $container = '';
    private int $port;
    private string $key;
    private array $scans = [];

    /**
     * The minutes of the active scan of each phase, and the lines of progress of the phases
     * that already finished
     */
    private array $minutes = [];
    private string $finished = '';

    /**
     * Start
     *
     * Starts the daemon in the network of the host, to reach the server of the audit in the
     * loopback interface, and waits until its API answers. The silent mode avoids the updates
     * of the add-ons and any other request to internet, so the rules are the ones of the image,
     * and the callback service of the out of band attacks only listens on the loopback too.
     */
    public function start(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $this->key = bin2hex(random_bytes(16));
        $this->container = trim(audit_instance::command([
            'docker', 'run', '--rm', '--detach', '--pull=never', '--label', 'saltos.audit',
            '--network', 'host', self::IMAGE,
            'zap.sh', '-daemon', '-silent', '-host', '127.0.0.1', '-port', (string)$this->port,
            '-config', "api.key=$this->key",
            '-config', 'api.addrs.addr.name=127.0.0.1',
            '-config', 'api.addrs.addr.regex=false',
            '-config', 'oast.callback.localaddr=127.0.0.1',
            '-config', 'oast.callback.remoteaddr=127.0.0.1',
        ]));
        for ($i = 0; $i < 90; $i++) {
            try {
                $this->api('core/view/version');
                return;
            } catch (RuntimeException) {
                sleep(2);
            }
        }
        throw new RuntimeException('The audit ZAP daemon failed to start');
    }

    /**
     * Proxy
     *
     * Returns the address of the proxy of the daemon, used by the requests of the audit.
     */
    public function proxy(): string
    {
        return "http://127.0.0.1:$this->port";
    }

    /**
     * API
     *
     * Calls an operation of the API of the daemon and returns its decoded answer.
     *
     * @operation => the component, the type and the name, as core/view/alerts
     * @params    => the parameters of the operation
     */
    public function api(string $operation, array $params = []): array
    {
        $query = http_build_query(['apikey' => $this->key, ...$params]);
        $curl = curl_init("http://127.0.0.1:$this->port/JSON/$operation/?$query");
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_PROXY => '',
        ]);
        $body = curl_exec($curl);
        $code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($body === false || $code !== 200) {
            throw new RuntimeException("ZAP $operation failed: " . ($body ?: curl_error($curl)));
        }
        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Passive
     *
     * Waits until the passive rules have analyzed all the recorded requests and returns the
     * alerts of the site.
     *
     * @site => the address of the audited site
     */
    public function passive(string $site): array
    {
        for ($i = 0; $i < 300; $i++) {
            if ((int)$this->api('pscan/view/recordsToScan')['recordsToScan'] === 0) {
                $alerts = $this->api('core/view/alerts', ['baseurl' => $site])['alerts'];
                foreach ($alerts as $key => $alert) {
                    if (in_array($alert['pluginId'], self::CONTEXT, true) && $alert['evidence'] !== '') {
                        $alerts[$key]['context'] = $this->context($alert);
                    }
                }
                return $alerts;
            }
            sleep(1);
        }
        throw new RuntimeException('The passive scan of ZAP did not finish');
    }

    /**
     * Context
     *
     * Returns the hexadecimal words of the answer that contain the evidence of the alert,
     * separated by spaces, as the hashes where a rule found a number.
     *
     * @alert => the alert of ZAP, with its message and evidence
     */
    private function context(array $alert): string
    {
        $message = $this->api('core/view/message', ['id' => $alert['messageId']])['message'];
        $answer = $message['responseHeader'] . $message['responseBody'];
        $evidence = preg_quote($alert['evidence'], '~');
        preg_match_all('~[0-9a-f]*' . $evidence . '[0-9a-f]*~', $answer, $matches);
        return implode(' ', $matches[0]);
    }

    /**
     * Active
     *
     * Repeats the recorded requests of the site with the attacks of the active rules, writes
     * the progress in the given file and returns the alerts of the site.
     *
     * With the pattern of the writes, the requests are attacked in two scans: first the
     * requests that only read, while nothing changes the data that the rules compare between
     * their attacks, and then the requests that write. Without it, one scan attacks all the
     * requests.
     *
     * @site     => the address of the audited site
     * @progress => the file where the progress is written
     * @writes   => the regular expression of the urls of the requests that write
     */
    public function active(string $site, string $progress, string $writes = ''): array
    {
        $this->finished = '';
        $this->passive($site);
        // The rule of the DOM based cross site scripting opens each answer in a browser, the
        // answers of the API are JSON and never run in a browser, as the client paints them,
        // and of the alpha rules only the time based SQL injection of SQLite (40024) is used
        $ids = ['40026'];
        foreach ($this->api('ascan/view/scanners')['scanners'] as $scanner) {
            if ($scanner['quality'] === 'alpha' && $scanner['id'] !== '40024') {
                $ids[] = $scanner['id'];
            }
        }
        $this->api('ascan/action/disableScanners', ['ids' => implode(',', $ids)]);
        if ($writes === '') {
            $this->run_scan($site, $progress, 'all');
            return $this->passive($site);
        }
        // ZAP skips the urls that match a whole excluded expression
        $this->api('ascan/action/excludeFromScan', ['regex' => $writes]);
        $this->run_scan($site, $progress, 'reads');
        $this->api('ascan/action/clearExcludedFromScan');
        $this->api('ascan/action/excludeFromScan', ['regex' => "(?!(?:$writes)$).*"]);
        $this->run_scan($site, $progress, 'writes');
        $this->api('ascan/action/clearExcludedFromScan');
        return $this->passive($site);
    }

    /**
     * Run scan
     *
     * Starts an active scan of the site with the current exclusions, writes its progress in
     * the given file, after the last line of progress of the phases that already finished,
     * and waits until it finishes.
     *
     * @site     => the address of the audited site
     * @progress => the file where the progress is written
     * @phase    => the name of the scan shown in the progress
     */
    private function run_scan(string $site, string $progress, string $phase): void
    {
        $id = (string)$this->api('ascan/action/scan', ['url' => $site, 'recurse' => 'true'])['scan'];
        $this->scans[$phase] = $id;
        $start = time();
        while (true) {
            $status = (int)$this->api('ascan/view/status', ['scanId' => $id])['status'];
            $minutes = intdiv(time() - $start, 60);
            $line = "$phase: $status% after $minutes minutes\n";
            file_put_contents($progress, $this->finished . $line);
            if ($status >= 100) {
                $this->minutes[$phase] = $minutes;
                $this->finished .= $line;
                return;
            }
            sleep(10);
        }
    }

    /**
     * Scan ids
     *
     * Returns the ids of the messages sent by the active scans, or only by the scan of the
     * given phase.
     *
     * @phase => the name of the scan, all, reads or writes, empty for all the scans
     */
    private function scan_ids(string $phase = ''): array
    {
        $ids = [];
        foreach ($this->scans as $name => $scan) {
            if ($phase === '' || $phase === $name) {
                $answer = $this->api('ascan/view/messagesIds', ['scanId' => $scan]);
                $ids = array_merge($ids, array_map('intval', $answer['messagesIds']));
            }
        }
        return $ids;
    }

    /**
     * Sample
     *
     * Returns the urls of a sample of the messages sent by the scan of the phase, taken at
     * regular intervals from its first message to its last one.
     *
     * @phase => the name of the scan, reads or writes
     * @count => the number of messages of the sample
     */
    public function sample(string $phase, int $count): array
    {
        $ids = $this->scan_ids($phase);
        if (!$ids) {
            return [];
        }
        sort($ids);
        $step = max(1, intdiv(count($ids), $count));
        $picked = [];
        for ($i = 0; $i < count($ids) && count($picked) < $count; $i += $step) {
            $picked[] = $ids[$i];
        }
        $urls = [];
        // The first line of the request is the method, the url and the version of HTTP
        $this->batch($picked, function ($message) use (&$urls) {
            $urls[] = explode(' ', strtok($message['requestHeader'], "\r\n"))[1] ?? '';
        });
        return $urls;
    }

    /**
     * Messages
     *
     * Calls the callback with each request and answer recorded by ZAP, the requests of the
     * audit and the attacks of the active scan, and returns the number of messages. The
     * messages are read by their ids in batches, from the first one to the last one of the
     * active scans, because the pages of all the messages are slow with the offsets of a
     * long scan, and the scan also records messages of other types between its own ones.
     *
     * @callback => the function that receives each message, as returned by ZAP
     */
    public function messages(callable $callback): int
    {
        $last = max($this->scan_ids());
        $total = 0;
        for ($first = 1; $first <= $last; $first += 200) {
            $total += $this->batch(range($first, min($first + 199, $last)), $callback);
        }
        return $total;
    }

    /**
     * Attacks
     *
     * Returns the number of messages sent by the active scan, zero without active scan.
     */
    public function attacks(): int
    {
        return count($this->scan_ids());
    }

    /**
     * Phases
     *
     * Returns the number of messages and the minutes of the active scan of each phase, as
     * reads: 1000 attacks in 10 minutes, empty when the active scan has only one phase.
     */
    public function phases(): array
    {
        if (count($this->scans) < 2) {
            return [];
        }
        $result = [];
        foreach (array_keys($this->scans) as $phase) {
            $count = count($this->scan_ids($phase));
            $result[] = "$phase: $count attacks in {$this->minutes[$phase]} minutes";
        }
        return $result;
    }

    /**
     * Total
     *
     * Returns the number of messages recorded by ZAP for the site, the requests and the
     * attacks.
     *
     * @site => the address of the audited site
     */
    public function total(string $site): int
    {
        return (int)$this->api('core/view/numberOfMessages', ['baseurl' => $site])['numberOfMessages'];
    }

    /**
     * Batch
     *
     * Calls the callback with each message of the ids and returns the number of messages,
     * a batch with an id that does not exist is split until the id is found and skipped.
     *
     * @ids      => the ids of the messages
     * @callback => the function that receives each message
     */
    private function batch(array $ids, callable $callback): int
    {
        try {
            $messages = $this->api('core/view/messagesById', ['ids' => implode(',', $ids)])['messagesById'];
        } catch (RuntimeException $e) {
            if (!str_contains($e->getMessage(), 'does_not_exist')) {
                throw $e;
            }
            if (count($ids) === 1) {
                return 0;
            }
            $half = intdiv(count($ids), 2);
            return $this->batch(array_slice($ids, 0, $half), $callback)
                + $this->batch(array_slice($ids, $half), $callback);
        }
        array_map($callback, $messages);
        return count($messages);
    }

    /**
     * Report
     *
     * Returns the HTML report of ZAP with all the alerts, as shown by its interface.
     */
    public function report(): string
    {
        $curl = curl_init("http://127.0.0.1:$this->port/OTHER/core/other/htmlreport/?apikey=$this->key");
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_PROXY => '',
        ]);
        $body = curl_exec($curl);
        if ($body === false) {
            throw new RuntimeException('ZAP report failed: ' . curl_error($curl));
        }
        return $body;
    }

    /**
     * Log
     *
     * Returns the log of the daemon, with the warnings and the errors of ZAP.
     */
    public function log(): string
    {
        return audit_instance::command(['docker', 'exec', $this->container, 'cat', '/home/zap/.ZAP/zap.log']);
    }

    /**
     * Stop
     *
     * Stops the daemon, the container is removed when it stops.
     */
    public function stop(): void
    {
        if ($this->container !== '') {
            audit_instance::command(['docker', 'stop', $this->container]);
            $this->container = '';
        }
    }
}

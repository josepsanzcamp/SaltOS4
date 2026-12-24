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
 * One ephemeral OWASP ZAP daemon of the official image, listening only on the loopback
 * interface with a random key for its API. The requests of the audit pass through it as a
 * proxy, so it records them, analyzes their answers with the passive rules and can repeat
 * them with the attacks of the active rules.
 */
final class audit_zap
{
    public const IMAGE = 'ghcr.io/zaproxy/zaproxy:stable';

    private string $container = '';
    private int $port;
    private string $key;
    private string $scan = '';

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
                return $this->api('core/view/alerts', ['baseurl' => $site])['alerts'];
            }
            sleep(1);
        }
        throw new RuntimeException('The passive scan of ZAP did not finish');
    }

    /**
     * Active
     *
     * Repeats the recorded requests of the site with the attacks of the active rules, writes
     * the progress in the given file and returns the alerts of the site.
     *
     * @site     => the address of the audited site
     * @progress => the file where the progress is written
     */
    public function active(string $site, string $progress): array
    {
        $this->passive($site);
        // The rule of the DOM based cross site scripting opens each answer in a browser, the
        // answers of the API are JSON and never run in a browser, as the client paints them
        $this->api('ascan/action/disableScanners', ['ids' => '40026']);
        $id = $this->api('ascan/action/scan', ['url' => $site, 'recurse' => 'true'])['scan'];
        $this->scan = (string)$id;
        $start = time();
        while (true) {
            $status = (int)$this->api('ascan/view/status', ['scanId' => $id])['status'];
            $minutes = intdiv(time() - $start, 60);
            file_put_contents($progress, "$status% after $minutes minutes\n");
            if ($status >= 100) {
                break;
            }
            sleep(10);
        }
        return $this->passive($site);
    }

    /**
     * Messages
     *
     * Calls the callback with each request and answer recorded by ZAP, the requests of the
     * audit and the attacks of the active scan, and returns the number of messages. The
     * messages are read by their ids in batches, from the first one to the last one of the
     * active scan, because the pages of all the messages are slow with the offsets of a
     * long scan, and the scan also records messages of other types between its own ones.
     *
     * @callback => the function that receives each message, as returned by ZAP
     */
    public function messages(callable $callback): int
    {
        $ids = $this->api('ascan/view/messagesIds', ['scanId' => $this->scan])['messagesIds'];
        $last = max(array_map('intval', $ids));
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
        if ($this->scan === '') {
            return 0;
        }
        return count($this->api('ascan/view/messagesIds', ['scanId' => $this->scan])['messagesIds']);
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

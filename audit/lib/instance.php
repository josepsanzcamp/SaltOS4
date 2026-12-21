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

use Symfony\Component\Yaml\Yaml;

require_once __DIR__ . '/mariadb.php';
require_once __DIR__ . '/../../code/api/lib/yaml/vendor/autoload.php';

/**
 * One installation and one loopback HTTP server for the whole PHPUnit process.
 */
final class audit_instance
{
    private static self $instance;
    private string $root;
    private $server;
    private string $url;
    private ?audit_mariadb $mariadb = null;

    public static function get(): self
    {
        if (!isset(self::$instance)) {
            $instance = new self();
            $instance->start();
            self::$instance = $instance;
        }
        return self::$instance;
    }

    public static function command(
        array $command,
        string $input = '',
        ?string $cwd = null,
        ?callable $onReady = null
    ): string {
        $pipes = [];
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w']], $pipes, $cwd);
        if (!is_resource($process)) {
            throw new RuntimeException("Could not start $command[0]");
        }
        try {
            $written = fwrite($pipes[0], $input);
            if ($onReady) {
                if (fgets($pipes[1]) !== "ready\n") {
                    throw new RuntimeException("Missing readiness signal from $command[0]");
                }
                $onReady();
                fwrite($pipes[0], "continue\n");
            }
            fclose($pipes[0]);
            $output = stream_get_contents($pipes[1]);
        } finally {
            if (is_resource($pipes[0])) {
                fclose($pipes[0]);
            }
            fclose($pipes[1]);
            $status = proc_close($process);
        }
        if ($status !== 0 || $written !== strlen($input)) {
            throw new RuntimeException('Audit command failed: ' . implode(' ', array_slice($command, 0, 3)));
        }
        return $output;
    }

    private function start(): void
    {
        $api = dirname(__DIR__, 2) . '/code/api';
        $root = dirname($api) . '/data/temp/audit-' . bin2hex(random_bytes(10));
        if (!mkdir($root, 0700)) {
            throw new RuntimeException('Cannot create audit directory');
        }
        $this->root = $root;
        register_shutdown_function([$this, 'stop']);
        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
            foreach ([SIGINT, SIGTERM] as $signal) {
                pcntl_signal($signal, static function (int $signal): void {
                    exit(128 + $signal);
                });
            }
        }
        foreach (['img', 'lib', 'locale', 'php', 'xml'] as $dir) {
            symlink(realpath("$api/$dir"), "$root/$dir");
        }
        // Register the sample app during normal setup without writing to code/apps.
        mkdir("$root/apps", 0700);
        foreach (glob("$api/apps/*", GLOB_ONLYDIR) as $app) {
            symlink(realpath($app), "$root/apps/" . basename($app));
        }
        $fixture = dirname(__DIR__) . '/files/auditcase';
        $sample = Yaml::parseFile("$fixture/xml/manifest.yaml")['apps'][0];
        $identity = array_intersect_key($sample, array_flip(['id', 'code', 'table']));
        foreach (glob("$root/apps/*/xml/manifest.yaml") as $manifest) {
            foreach (Yaml::parseFile($manifest)['apps'] ?? [] as $app) {
                if (array_intersect_assoc($app, $identity)) {
                    throw new RuntimeException("Audit fixture conflicts with $manifest");
                }
            }
        }
        if (file_exists("$root/apps/auditcase")) {
            throw new RuntimeException('The auditcase fixture conflicts with an installed app');
        }
        symlink($fixture, "$root/apps/auditcase");
        copy("$api/index.php", "$root/index.php");
        foreach (['cache', 'cron', 'files', 'inbox', 'logs', 'outbox', 'temp', 'trash', 'upload'] as $dir) {
            mkdir("$root/data/$dir", 0700, true);
        }
        $engine = getenv('SALTOS_AUDIT_DB') ?: 'sqlite';
        $config = match ($engine) {
            'sqlite' => '<type>pdo_sqlite</type>',
            'mariadb' => ($this->mariadb = new audit_mariadb())->start(),
            default => throw new InvalidArgumentException("Invalid audit engine: $engine"),
        };
        file_put_contents("$root/data/files/config.xml", "<root><db>$config</db></root>");
        $output = self::command([PHP_BINARY, 'index.php', 'setup'], '', $root);
        if (!isset(json_decode($output, true)['setup'])) {
            throw new RuntimeException("SaltOS setup failed for $engine: " . substr($output, -300));
        }
        $this->start_server();
    }

    private function start_server(): void
    {
        $root = $this->root;
        // A restart gets a new ephemeral port. Only read the new readiness line.
        clearstatcache(true, "$root/server.log");
        $offset = is_file("$root/server.log") ? filesize("$root/server.log") : 0;
        $log = ['file', "$root/server.log", 'a'];
        $this->server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:0', 'index.php'],
            [1 => $log, 2 => $log],
            $pipes,
            $root
        );
        for ($i = 0; $i < 100; $i++) {
            $log = file_get_contents("$root/server.log", false, null, $offset);
            if (preg_match('~Development Server \((http://127\.0\.0\.1:\d+)\) started~', $log, $match)) {
                $this->url = $match[1];
                return;
            }
            usleep(20000);
        }
        throw new RuntimeException("Audit HTTP server failed to start: $log");
    }

    public function browser(array $profiles, ?callable $expire = null): array
    {
        $command = ['node', __DIR__ . '/browser.js'];
        $input = json_encode(['api' => $this->url, 'profiles' => $profiles], JSON_THROW_ON_ERROR) . "\n";
        $output = self::command($command, $input, $this->root, $expire);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    public function configuration(): array
    {
        $output = self::command([PHP_BINARY, __DIR__ . '/configuration.php'], '', $this->root);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    public function conversion(array $files): array
    {
        $input = json_encode($files, JSON_THROW_ON_ERROR);
        $output = self::command([PHP_BINARY, __DIR__ . '/conversion.php'], $input, $this->root);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    public function routes(array $apps): array
    {
        $input = json_encode($apps, JSON_THROW_ON_ERROR);
        $output = self::command([PHP_BINARY, __DIR__ . '/routes.php'], $input, $this->root);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    public function connect(): PDO
    {
        return $this->mariadb?->connect() ?? new PDO("sqlite:$this->root/data/files/saltos.sqlite");
    }

    public function request(string $route, array $data = [], string $token = '', array $extra = []): array
    {
        $curl = curl_init("$this->url/?/$route");
        $headers = ["Authorization: Bearer $token", ...$extra];
        if ($data) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data, JSON_THROW_ON_ERROR));
        }
        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_PROXY => '',
        ]);
        $body = curl_exec($curl);
        if ($body === false) {
            // A timed-out handler may still write to the data directory during tearDown.
            $this->stop_server();
            throw new RuntimeException("$route: " . curl_error($curl));
        }
        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    public function headers(string $route): array
    {
        $curl = curl_init("$this->url/?/$route");
        $headers = [];
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_PROXY => '',
            CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$headers) {
                $pair = explode(':', $line, 2);
                if (count($pair) === 2) {
                    $headers[strtolower(trim($pair[0]))] = trim($pair[1]);
                }
                return strlen($line);
            },
        ]);
        if (curl_exec($curl) === false) {
            throw new RuntimeException("$route: " . curl_error($curl));
        }
        return $headers;
    }

    public function restart(): void
    {
        $this->stop_server();
        $this->start_server();
    }

    public function backup(): void
    {
        // All test PDO handles must be closed before copying the SQLite files.
        $this->stop_server();
        try {
            $paths = ['data/files', 'data/inbox', 'data/outbox', 'data/logs', 'data/trash', 'data/upload'];
            if ($this->mariadb) {
                $dump = $this->mariadb->dump();
                if (!$dump || file_put_contents("$this->root/database.sql", $dump) !== strlen($dump)) {
                    throw new RuntimeException('Cannot write the audit database dump');
                }
                $paths[] = 'database.sql';
            }
            self::command(['tar', '-czf', 'backup.partial', ...$paths], '', $this->root);
            if (!rename("$this->root/backup.partial", "$this->root/backup.tar.gz")) {
                throw new RuntimeException('Cannot finalize the audit backup');
            }
        } finally {
            $this->start_server();
        }
    }

    public function with_recovery(callable $verify): void
    {
        $target = new self();
        $root = $target->root = "$this->root/recovered-" . bin2hex(random_bytes(5));
        if (!mkdir($root, 0700)) {
            throw new RuntimeException('Cannot create recovery directory');
        }
        try {
            foreach (['apps', 'img', 'lib', 'locale', 'php', 'xml'] as $dir) {
                symlink("$this->root/$dir", "$root/$dir");
            }
            copy("$this->root/index.php", "$root/index.php");
            self::command(['tar', '-xzf', "$this->root/backup.tar.gz"], '', $root);
            foreach (['cache', 'cron', 'temp'] as $dir) {
                mkdir("$root/data/$dir", 0700);
            }
            if ($this->mariadb) {
                $target->mariadb = $this->mariadb->recover(
                    file_get_contents("$root/database.sql"),
                    "$root/data/files/config.xml"
                );
            }
            register_shutdown_function(static fn() => $target->stop_server());
            $target->start_server();
            $verify($target);
        } finally {
            $target->stop();
        }
    }

    public function snapshot(): void
    {
        $this->mariadb?->snapshot();
        self::command(['cp', '-a', 'data', 'baseline'], '', $this->root);
    }

    public function restore(): void
    {
        $this->mariadb?->restore();
        $this->remove_tree("$this->root/data");
        self::command(['cp', '-a', 'baseline', 'data'], '', $this->root);
    }

    private function remove_tree(string $dir): void
    {
        $files = new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($files, RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            if ($file->isLink() || !$file->isDir()) {
                unlink($file->getPathname());
            } else {
                rmdir($file->getPathname());
            }
        }
        rmdir($dir);
    }

    private function stop_server(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }
    }

    public function stop(): void
    {
        $this->stop_server();
        try {
            $this->mariadb?->stop();
        } finally {
            $this->remove_tree($this->root);
        }
    }
}

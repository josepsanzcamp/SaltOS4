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
 * Audit instance
 *
 * This file contains the temporary installation of SaltOS used by all the audit tests, with
 * its own data directory, its own database (SQLite or a MariaDB container) and its own
 * loopback HTTP server, so the tests never use the data of the development installation.
 */
use Symfony\Component\Yaml\Yaml;

require_once __DIR__ . '/mariadb.php';
require_once __DIR__ . '/../../code/api/lib/yaml/vendor/autoload.php';

/**
 * Main class of the audit instance
 *
 * One installation and one loopback HTTP server for the whole PHPUnit process, created by
 * the first test that requests it and removed when the process ends.
 */
final class audit_instance
{
    private static self $instance;
    private string $root;
    private $server;
    private string $url;
    private ?audit_mariadb $mariadb = null;
    private string $proxy = '';

    /**
     * The http status of the last answer of the request function
     */
    private int $status = 0;

    /**
     * Get instance
     *
     * Returns the shared instance, starting the installation and its HTTP server the first
     * time.
     */
    public static function get(): self
    {
        if (!isset(self::$instance)) {
            $instance = new self();
            $instance->start();
            self::$instance = $instance;
        }
        return self::$instance;
    }

    /**
     * Run command
     *
     * Runs a command without a shell, writes the input to its standard input and returns its
     * standard output, an error is thrown if the command fails or does not read all the
     * input. The optional callback is called when the command writes the readiness line, and
     * the command continues when it ends.
     *
     * @command => the command and its arguments
     * @input   => the text written to the standard input
     * @cwd     => the working directory of the command
     * @onReady => the callback called when the command is ready
     */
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

    /**
     * Start installation
     *
     * Creates the temporary directory with links to the code of the API and the apps, adds
     * the auditcase fixture as an app, prepares the data directories and the database, and
     * runs the setup of SaltOS before starting the HTTP server.
     */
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

    /**
     * Start server
     *
     * Starts the development server of PHP on an ephemeral port of the loopback interface
     * and waits for its readiness line, a restart only reads the new lines of the log.
     */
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

    /**
     * Browser
     *
     * Runs the browser cases of browser.js with the given profiles against this installation
     * and returns their results.
     *
     * @profiles => the users and the mode of each browser case
     * @expire   => the callback used to expire the session when the browser is ready
     */
    public function browser(array $profiles, ?callable $expire = null): array
    {
        $command = ['node', __DIR__ . '/browser.js'];
        $input = json_encode(['api' => $this->url, 'profiles' => $profiles], JSON_THROW_ON_ERROR) . "\n";
        $output = self::command($command, $input, $this->root, $expire);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Configuration
     *
     * Returns the effective configuration of the installation, as the database driver, the
     * directories and the session lifetime, read by configuration.php.
     */
    public function configuration(): array
    {
        $output = self::command([PHP_BINARY, __DIR__ . '/configuration.php'], '', $this->root);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Conversion
     *
     * Converts to text the given files with the functions of the indexing, using
     * conversion.php, and returns the text of each file and whether it was decoded as an
     * image.
     *
     * @files => the absolute paths of the files
     */
    public function conversion(array $files): array
    {
        $input = json_encode($files, JSON_THROW_ON_ERROR);
        $output = self::command([PHP_BINARY, __DIR__ . '/conversion.php'], $input, $this->root);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Routes
     *
     * Returns the routes of all the actions of the given apps, using routes.php.
     *
     * @apps => the codes of the apps
     */
    public function routes(array $apps): array
    {
        $input = json_encode($apps, JSON_THROW_ON_ERROR);
        $output = self::command([PHP_BINARY, __DIR__ . '/routes.php'], $input, $this->root);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Connect
     *
     * Returns a PDO connection to the database of the installation.
     */
    public function connect(): PDO
    {
        return $this->mariadb?->connect() ?? new PDO("sqlite:$this->root/data/files/saltos.sqlite");
    }

    /**
     * Request
     *
     * Sends a request to the API of the installation and returns the decoded JSON answer,
     * the data is sent as JSON when it is not empty.
     *
     * @route => the route of the request, as app/customers/list
     * @data  => the data sent as JSON
     * @token => the token of the session
     * @extra => additional headers of the request
     */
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
            CURLOPT_PROXY => $this->proxy,
        ]);
        $body = curl_exec($curl);
        if ($body === false) {
            // A timed-out handler may still write to the data directory during tearDown.
            $this->stop_server();
            throw new RuntimeException("$route: " . curl_error($curl));
        }
        $this->status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Status
     *
     * Returns the http status of the last answer of the request function.
     */
    public function status(): int
    {
        return $this->status;
    }

    /**
     * Site
     *
     * Returns the address of the server of the installation.
     */
    public function site(): string
    {
        return $this->url;
    }

    /**
     * Set proxy
     *
     * Sends the next requests to the API through the given proxy, as the proxy of ZAP, an
     * empty proxy sends them directly.
     *
     * @proxy => the address of the proxy
     */
    public function set_proxy(string $proxy): void
    {
        $this->proxy = $proxy;
    }

    /**
     * Headers
     *
     * Sends a request to the API of the installation and returns the headers of the answer,
     * with the names in lowercase, and the http status in the :status key.
     *
     * @route => the route of the request
     * @verb  => the method of the request, as GET or POST
     */
    public function headers(string $route, string $verb = 'GET'): array
    {
        $curl = curl_init("$this->url/?/$route");
        $headers = [];
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $verb,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_PROXY => $this->proxy,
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
        $headers[':status'] = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        return $headers;
    }

    /**
     * Restart
     *
     * Restarts the HTTP server of the installation, as a PHP restart between two requests.
     */
    public function restart(): void
    {
        $this->stop_server();
        $this->start_server();
    }

    /**
     * Backup
     *
     * Stops the HTTP server and saves the data directories, and the dump of MariaDB, in a
     * compressed file, as a real backup of an installation.
     */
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

    /**
     * With recovery
     *
     * Restores the last backup in a clean directory with its own database and HTTP server,
     * calls the verify callback with the recovered instance and removes it at the end.
     *
     * @verify => the callback that receives the recovered instance
     */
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

    /**
     * Snapshot
     *
     * Saves the data directory and the database, used as the baseline that each test
     * restores.
     */
    public function snapshot(): void
    {
        $this->mariadb?->snapshot();
        self::command(['cp', '-a', 'data', 'baseline'], '', $this->root);
    }

    /**
     * Restore
     *
     * Restores the data directory and the database saved by the snapshot.
     */
    public function restore(): void
    {
        $this->mariadb?->restore();
        $this->remove_tree("$this->root/data");
        self::command(['cp', '-a', 'baseline', 'data'], '', $this->root);
    }

    /**
     * Remove tree
     *
     * Removes a directory and all its contents, without following the links.
     *
     * @dir => the directory to remove
     */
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

    /**
     * Stop server
     *
     * Stops the HTTP server of the installation if it is running.
     */
    private function stop_server(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }
    }

    /**
     * Stop
     *
     * Stops the HTTP server and the database container, and removes the temporary
     * installation.
     */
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

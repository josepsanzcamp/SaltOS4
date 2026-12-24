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
 * its own data directory and database, served by a container of the saltos4server image as
 * in production: nginx with the recipe of the image, php-fpm and, with MariaDB, the database
 * with Mroonga of the image. The tests never use the data of the development installation.
 */
use Symfony\Component\Yaml\Yaml;

require_once __DIR__ . '/mariadb.php';
require_once __DIR__ . '/../../code/api/lib/yaml/vendor/autoload.php';

/**
 * Main class of the audit instance
 *
 * One installation and one container for the whole PHPUnit process, created by the first
 * test that requests it and removed when the process ends. The installation is built by
 * make_instance.sh in a temporary directory of the host, mounted in the container at the
 * path of the production instance, with the code of the repository mounted read only.
 */
final class audit_instance
{
    /**
     * The path of the installation in the container
     */
    private const PATH = '/opt/saltos4/instance';

    private static self $instance;
    private string $root;
    private string $container = '';
    private string $url;
    private string $client;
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
     * Creates the temporary directory, starts its container with the installation built by
     * make_instance.sh and the auditcase fixture as an app, prepares the database and runs
     * the setup of SaltOS before starting the HTTP server.
     */
    private function start(): void
    {
        $repo = dirname(__DIR__, 2);
        $fixture = "$repo/audit/files/auditcase";
        $sample = Yaml::parseFile("$fixture/xml/manifest.yaml")['apps'][0];
        $identity = array_intersect_key($sample, array_flip(['id', 'code', 'table']));
        foreach (glob("$repo/code/apps/*/xml/manifest.yaml") as $manifest) {
            foreach (Yaml::parseFile($manifest)['apps'] ?? [] as $app) {
                if (array_intersect_assoc($app, $identity)) {
                    throw new RuntimeException("Audit fixture conflicts with $manifest");
                }
            }
        }
        if (file_exists("$repo/code/apps/auditcase")) {
            throw new RuntimeException('The auditcase fixture conflicts with an installed app');
        }
        $root = "$repo/code/data/temp/audit-" . bin2hex(random_bytes(10));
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
        $engine = getenv('SALTOS_AUDIT_DB') ?: 'sqlite';
        if (!in_array($engine, ['sqlite', 'mariadb'], true)) {
            throw new InvalidArgumentException("Invalid audit engine: $engine");
        }
        $this->launch($engine === 'mariadb');
        $config = '<type>pdo_sqlite</type>';
        if ($engine === 'mariadb') {
            $config = ($this->mariadb = new audit_mariadb($this->container))->start();
        }
        // The host reaches nginx through the gateway of the container, as the proxy of the
        // installation, so the API trusts the X-Real-IP header of the requests of the tests
        $server = "<server><trustedproxies>$this->client</trustedproxies></server>";
        file_put_contents("$root/data/files/config.xml", "<root><db>$config</db>$server</root>");
        $output = $this->php(['index.php', 'setup']);
        if (!isset(json_decode($output, true)['setup'])) {
            throw new RuntimeException("SaltOS setup failed for $engine: " . substr($output, -300));
        }
        $this->start_server();
    }

    /**
     * Launch
     *
     * Starts the container of the installation without the entrypoint of the image, so no
     * service runs until it is started, gives the uid of the current user to www-data, so the
     * tests can change the files that php-fpm writes, and builds the installation with
     * make_instance.sh and the auditcase fixture.
     *
     * @mariadb => true to publish the port and the memory storage of MariaDB
     */
    private function launch(bool $mariadb): void
    {
        $repo = dirname(__DIR__, 2);
        $database = $mariadb ? [
            '--publish', '127.0.0.1::3306', '--tmpfs', '/var/lib/mysql', '--tmpfs', '/run/mysqld',
        ] : [];
        $this->container = trim(self::command([
            'docker', 'run', '--rm', '--detach', '--pull=never', '--label', 'saltos.audit',
            '--publish', '127.0.0.1::80', ...$database, '--env', 'TZ=Europe/Madrid',
            '--volume', "$this->root:" . self::PATH,
            '--volume', "$repo/code:/opt/saltos4/code:ro",
            '--volume', "$repo/scripts:/opt/saltos4/scripts:ro",
            '--volume', "$repo/audit:/opt/saltos4/audit:ro",
            '--entrypoint', '/usr/bin/tini', 'saltos4server', '--', 'tail', '-f', '/dev/null',
        ]));
        $uid = posix_getuid();
        $gid = posix_getgid();
        $user = "groupmod -o -g $gid www-data && usermod -o -u $uid -g $gid www-data";
        self::command(['docker', 'exec', $this->container, 'sh', '-ec', $user]);
        $build = ['bash', '/opt/saltos4/scripts/make_instance.sh'];
        self::command(['docker', 'exec', '-u', 'www-data', '-w', self::PATH, $this->container, ...$build]);
        // The fixture is registered during the normal setup without writing to code/apps
        symlink('../../audit/files/auditcase', "$this->root/apps/auditcase");
        // make_instance.sh opens the data directories to any user of the web server, the
        // installation keeps them private to www-data, that has the uid of the current user
        $dirs = ["$this->root/api", "$this->root/data", ...glob("$this->root/data/*", GLOB_ONLYDIR)];
        foreach ($dirs as $dir) {
            chmod($dir, 0700);
        }
        $address = trim(self::command(['docker', 'port', $this->container, '80/tcp']));
        if (!preg_match('/^127\.0\.0\.1:(\d+)$/', $address, $match)) {
            throw new RuntimeException("Unexpected audit server binding: $address");
        }
        $this->url = "http://127.0.0.1:$match[1]";
        $format = '{{range .NetworkSettings.Networks}}{{.Gateway}}{{end}}';
        $this->client = trim(self::command(['docker', 'inspect', '-f', $format, $this->container]));
        if (!filter_var($this->client, FILTER_VALIDATE_IP)) {
            throw new RuntimeException("Unexpected audit gateway: $this->client");
        }
    }

    /**
     * Client
     *
     * Returns the address of the tests as seen by the server of the installation, the
     * gateway of its container.
     */
    public function client(): string
    {
        return $this->client;
    }

    /**
     * PHP
     *
     * Runs PHP in the container as www-data from the API of the installation, as the CLI of
     * production, and returns its standard output.
     *
     * @args  => the arguments of PHP
     * @input => the text written to the standard input
     */
    public function php(array $args, string $input = ''): string
    {
        $options = ['-i', '-u', 'www-data', '-w', self::PATH . '/api'];
        return self::command(['docker', 'exec', ...$options, $this->container, 'php', ...$args], $input);
    }

    /**
     * Exec
     *
     * Runs a command in the container as www-data and returns its standard output, or starts
     * it in the background.
     *
     * @command => the command and its arguments
     * @detach  => true to start the command in the background
     */
    public function exec(array $command, bool $detach = false): string
    {
        $options = $detach ? ['--detach', '-u', 'www-data'] : ['-u', 'www-data'];
        return self::command(['docker', 'exec', ...$options, $this->container, ...$command]);
    }

    /**
     * Running
     *
     * Returns whether a process of the container is running, as the commands launched by
     * the cron in the background.
     *
     * @pid => the process id in the container
     */
    public function running(int $pid): bool
    {
        try {
            $this->exec(['kill', '-0', strval($pid)]);
            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    /**
     * Container path
     *
     * Translates a path of the host inside the installation to its path in the container.
     *
     * @path => the path of the host
     */
    public function container_path(string $path): string
    {
        if (!str_starts_with($path, $this->root)) {
            throw new InvalidArgumentException("Path outside of the installation: $path");
        }
        return self::PATH . substr($path, strlen($this->root));
    }

    /**
     * Host path
     *
     * Translates the paths of the container to the paths of the host in a string or in all
     * the strings of an array.
     *
     * @value => the string or the array
     */
    public function host_path(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map([$this, 'host_path'], $value);
        }
        if (is_string($value) && str_starts_with($value, self::PATH)) {
            return $this->root . substr($value, strlen(self::PATH));
        }
        return $value;
    }

    /**
     * Start server
     *
     * Starts php-fpm and nginx in the container and waits until the API answers.
     */
    private function start_server(): void
    {
        $start = '/etc/init.d/php*-fpm start > /dev/null && service nginx start > /dev/null';
        self::command(['docker', 'exec', $this->container, 'sh', '-ec', $start]);
        for ($i = 0; $i < 100; $i++) {
            $curl = curl_init("$this->url/api/?/about");
            curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
            if (curl_exec($curl) !== false && curl_getinfo($curl, CURLINFO_RESPONSE_CODE) > 0) {
                return;
            }
            usleep(50000);
        }
        throw new RuntimeException('Audit HTTP server failed to start');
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
        $input = json_encode(['api' => "$this->url/api", 'profiles' => $profiles], JSON_THROW_ON_ERROR);
        $input .= "\n";
        $output = self::command($command, $input, $this->root, $expire);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Configuration
     *
     * Returns the effective configuration of the installation, as the database driver, the
     * directories and the session lifetime, read by configuration.php in the container, with
     * the paths of the host.
     */
    public function configuration(): array
    {
        $output = $this->php(['/opt/saltos4/audit/lib/configuration.php']);
        return $this->host_path(json_decode($output, true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Conversion
     *
     * Converts to text the given files with the functions of the indexing, using
     * conversion.php, and returns the text of each file and whether it was decoded as an
     * image.
     *
     * @files => the absolute paths of the files in the host, inside the installation
     */
    public function conversion(array $files): array
    {
        $files = array_map([$this, 'container_path'], $files);
        $input = json_encode($files, JSON_THROW_ON_ERROR);
        $output = $this->php(['/opt/saltos4/audit/lib/conversion.php'], $input);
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
        $output = $this->php(['/opt/saltos4/audit/lib/routes.php'], $input);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Versions
     *
     * Checks the hash chain of the versions of all the records of the apps and returns the
     * number of records and versions checked of each app.
     *
     * @apps => the codes of the apps
     */
    public function versions(array $apps): array
    {
        $input = json_encode($apps, JSON_THROW_ON_ERROR);
        $output = $this->php(['/opt/saltos4/audit/lib/versions.php'], $input);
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
        $curl = curl_init("$this->url/api/?/$route");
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
     * @route  => the route of the request
     * @verb   => the method of the request, as GET or POST
     * @script => the script of the url, empty for the index of the directory of the API
     */
    public function headers(string $route, string $verb = 'GET', string $script = ''): array
    {
        $curl = curl_init("$this->url/api/$script?/$route");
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
     * Fetch
     *
     * Requests a path of the site, as the browser does with the static files of the client,
     * and returns the http status of the answer.
     *
     * @path => the path of the request, as index.html or lib/index.js
     */
    public function fetch(string $path): int
    {
        $curl = curl_init("$this->url/$path");
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_PROXY => $this->proxy,
        ]);
        if (curl_exec($curl) === false) {
            throw new RuntimeException("$path: " . curl_error($curl));
        }
        return curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    }

    /**
     * Restart
     *
     * Restarts php-fpm and nginx, as a PHP restart between two requests.
     */
    public function restart(): void
    {
        $this->stop_server();
        $this->start_server();
    }

    /**
     * Backup
     *
     * Stops php-fpm and nginx and saves the data directories, and the dump of MariaDB, in a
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
     * Restores the last backup in a clean installation with its own container and database,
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
            $target->launch((bool)$this->mariadb);
            self::command(['tar', '-xzf', "$this->root/backup.tar.gz"], '', $root);
            if ($this->mariadb) {
                $dump = file_get_contents("$root/database.sql");
                $target->mariadb = $this->mariadb->recover($dump, $target->container);
            }
            register_shutdown_function([$target, 'stop']);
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
     * Stops nginx and php-fpm in the container if it is running.
     */
    private function stop_server(): void
    {
        if ($this->container !== '') {
            $stop = 'service nginx stop > /dev/null; /etc/init.d/php*-fpm stop > /dev/null';
            self::command(['docker', 'exec', $this->container, 'sh', '-ec', $stop]);
        }
    }

    /**
     * Stop
     *
     * Stops the container, that removes it and its database, and removes the temporary
     * installation.
     */
    public function stop(): void
    {
        try {
            if ($this->container !== '') {
                self::command(['docker', 'stop', '-t', '3', $this->container]);
                $this->container = '';
            }
        } finally {
            if (is_dir($this->root)) {
                $this->remove_tree($this->root);
            }
        }
    }
}

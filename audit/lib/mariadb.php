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
 * Audit MariaDB
 *
 * One ephemeral server per audit run. Only the container ID returned by docker run is used
 * for administration. The API gets a separate, database-scoped account.
 */
final class audit_mariadb
{
    private string $container;
    private int $port;
    private string $password;
    private string $snapshot;
    private string $database = 'audit';

    /**
     * Start
     *
     * Starts a container of the saltos4db image with the data in memory, waits for the final
     * service and the Mroonga plugin, creates the database and the account of the API, and
     * returns the database node of the config.xml file.
     */
    public function start(): string
    {
        $this->container = trim(audit_instance::command([
            'docker', 'run', '--rm', '--detach', '--pull=never', '--label', 'saltos.audit',
            '--publish', '127.0.0.1::3306', '--tmpfs', '/var/lib/mysql', '--tmpfs', '/run/mysqld',
            '--env', 'TZ=Europe/Madrid', 'saltos4db',
        ]));
        $address = trim(audit_instance::command(['docker', 'port', $this->container, '3306/tcp']));
        if (!preg_match('/^127\.0\.0\.1:(\d+)$/', $address, $match)) {
            throw new RuntimeException("Unexpected audit database binding: $address");
        }
        $this->port = (int)$match[1];
        // The image starts MariaDB twice. Wait for the final service and the Mroonga plugin.
        $wait = <<<'SH'
            for i in $(seq 1 60); do
                if test -S /run/mysqld/mysqld.sock && grep -qs '^tail$' /proc/[0-9]*/comm &&
                    mariadb -Nse "SELECT SUPPORT FROM information_schema.ENGINES
                        WHERE ENGINE='Mroonga'" | grep -qx YES; then
                    exit 0
                fi
                sleep 1
            done
            exit 1
            SH;
        audit_instance::command(['docker', 'exec', $this->container, 'sh', '-ec', $wait]);
        $this->password = bin2hex(random_bytes(24));
        $this->sql("CREATE DATABASE audit CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
            CREATE USER 'audit'@'%' IDENTIFIED BY '$this->password';
            GRANT ALL ON audit.* TO 'audit'@'%';");
        return '<type>pdo_mysql</type><pdo_mysql host="127.0.0.1" port="' . $this->port .
            '" name="audit" user="audit" pass="' . $this->password . '"/>';
    }

    /**
     * SQL
     *
     * Runs the SQL statements with the administration account of the container.
     *
     * @sql => the statements to run
     */
    private function sql(string $sql): void
    {
        audit_instance::command(['docker', 'exec', '-i', $this->container, 'mariadb'], $sql);
    }

    /**
     * Connect
     *
     * Returns a PDO connection to the database with the account of the API.
     */
    public function connect(): PDO
    {
        $dsn = "mysql:host=127.0.0.1;port=$this->port;dbname=$this->database;charset=utf8mb4";
        return new PDO($dsn, $this->database, $this->password);
    }

    /**
     * Dump
     *
     * Returns the dump of the database, used by the backups.
     */
    public function dump(): string
    {
        return audit_instance::command([
            'docker', 'exec', $this->container, 'mariadb-dump', '--hex-blob', 'audit',
        ]);
    }

    /**
     * Recover
     *
     * Creates a separate database and account in the same container, imports the dump and
     * updates the config.xml file of the recovered installation.
     *
     * @dump   => the dump to import
     * @config => the config.xml file of the recovered installation
     */
    public function recover(string $dump, string $config): self
    {
        // A separate schema and account in the same disposable container.
        $target = new self();
        $target->port = $this->port;
        $target->database = $name = 'restore' . bin2hex(random_bytes(5));
        $target->password = bin2hex(random_bytes(24));
        $this->sql("CREATE DATABASE $name CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
            CREATE USER '$name'@'%' IDENTIFIED BY '$target->password';
            GRANT ALL ON $name.* TO '$name'@'%';");
        audit_instance::command(['docker', 'exec', '-i', $this->container, 'mariadb', $name], $dump);
        $xml = simplexml_load_file($config);
        $connection = $xml->db->pdo_mysql;
        $connection['name'] = $name;
        $connection['user'] = $name;
        $connection['pass'] = $target->password;
        if (!$xml->asXML($config)) {
            throw new RuntimeException('Cannot configure the recovered database');
        }
        return $target;
    }

    /**
     * Snapshot
     *
     * Saves the data of all the tables, the HTTP server uses its own connections and some
     * tables are not transactional, so the data is saved once and the schema is reused
     * between the tests.
     */
    public function snapshot(): void
    {
        // HTTP uses separate connections and some tables are non-transactional.
        // Save the data once and reuse the installed schema between scenarios.
        $tables = $this->connect()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $this->snapshot = "USE audit; SET FOREIGN_KEY_CHECKS=0;\n";
        foreach ($tables as $table) {
            $this->snapshot .= "TRUNCATE TABLE `$table`;\n";
        }
        $this->snapshot .= audit_instance::command([
            'docker', 'exec', $this->container, 'mariadb-dump', '--no-create-info',
            '--skip-triggers', '--hex-blob', 'audit',
        ]);
    }

    /**
     * Restore
     *
     * Restores the data saved by the snapshot.
     */
    public function restore(): void
    {
        $this->sql($this->snapshot);
    }

    /**
     * Stop
     *
     * Stops the container, that removes it and its data.
     */
    public function stop(): void
    {
        if (isset($this->container)) {
            audit_instance::command(['docker', 'stop', '-t', '3', $this->container]);
        }
    }
}

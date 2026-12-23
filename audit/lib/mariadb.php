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
 * The MariaDB server with Mroonga of the saltos4server container of an installation, with its
 * data in memory. Only the container ID returned by docker run is used for administration.
 * The API gets a separate, database-scoped account.
 */
final class audit_mariadb
{
    private int $port;
    private string $password;
    private string $snapshot;
    private string $database = 'audit';

    /**
     * Constructor
     *
     * @container => the saltos4server container of the installation
     */
    public function __construct(private string $container)
    {
    }

    /**
     * Start
     *
     * Prepares the data of the server from the seed of the image, as its entrypoint does but
     * without the demo data, starts the server with the Mroonga plugin, creates the database
     * and the account of the API, and returns the database node of the config.xml file. The
     * API connects inside the container and the tests by the port published in the loopback
     * interface.
     *
     * @password => the password of the account of the API, a new one by default
     */
    public function start(string $password = ''): string
    {
        $address = trim(audit_instance::command(['docker', 'port', $this->container, '3306/tcp']));
        if (!preg_match('/^127\.0\.0\.1:(\d+)$/', $address, $match)) {
            throw new RuntimeException("Unexpected audit database binding: $address");
        }
        $this->port = (int)$match[1];
        $init = <<<'SH'
            cp -a /var/lib/mysql-seed/. /var/lib/mysql/
            chown -R mysql:mysql /var/lib/mysql /run/mysqld
            printf '[mysqld]\nbind-address = 0.0.0.0\n' > /etc/mysql/mariadb.conf.d/99-audit.cnf
            service mariadb start > /dev/null
            mariadb < /usr/lib/mysql/plugin/install.sql
            for i in $(seq 1 60); do
                if mariadb -Nse "SELECT SUPPORT FROM information_schema.ENGINES
                    WHERE ENGINE='Mroonga'" | grep -qx YES; then
                    exit 0
                fi
                sleep 1
            done
            exit 1
            SH;
        audit_instance::command(['docker', 'exec', $this->container, 'sh', '-ec', $init]);
        $this->password = $password ?: bin2hex(random_bytes(24));
        $this->sql("CREATE DATABASE audit CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
            CREATE USER 'audit'@'%' IDENTIFIED BY '$this->password';
            GRANT ALL ON audit.* TO 'audit'@'%';");
        return '<type>pdo_mysql</type><pdo_mysql host="127.0.0.1" port="3306" name="audit" ' .
            'user="audit" pass="' . $this->password . '"/>';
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
     * Starts the server of the container of the recovered installation with the same account,
     * so its config.xml file is valid as it is, and imports the dump.
     *
     * @dump      => the dump to import
     * @container => the container of the recovered installation
     */
    public function recover(string $dump, string $container): self
    {
        $target = new self($container);
        $target->start($this->password);
        audit_instance::command(['docker', 'exec', '-i', $container, 'mariadb', 'audit'], $dump);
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
}

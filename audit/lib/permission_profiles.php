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
 * Permission profiles
 *
 * This file contains the base class of the tests of the permissions, with the reference
 * dataset of groups, users and customers, and the helpers used to send requests as each user
 * and to check the answers.
 */
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/instance.php';

/**
 * Main class of the permission profiles
 *
 * Create the reference dataset once. Each test starts with fresh HTTP sessions.
 */
abstract class permission_profiles extends TestCase
{
    private static array $baseline = [];
    protected audit_instance $instance;
    protected string $password;
    private array $tokens = [];
    protected ?PDO $db = null;
    protected array $users = [];
    protected array $groups = [];
    protected array $customers = [];

    /**
     * Set up
     *
     * Creates the reference dataset the first time and saves it as the baseline, the next
     * tests reuse it.
     */
    protected function setUp(): void
    {
        $this->instance = audit_instance::get();
        $this->db = $this->instance->connect();
        if (!self::$baseline) {
            $this->create_profiles();
            foreach (['alice', 'bob', 'carol', 'david'] as $name) {
                $data = ['active' => 1, 'name' => $name, 'code' => strtoupper($name)];
                $result = $this->request($name, 'insert', $data);
                $this->assertSame('ok', $result['status'] ?? null, "Create customer for $name");
                $this->customers[$name] = (int)$result['created_id'];
            }
            foreach ($this->tokens as $token) {
                $this->assertSame('ok', $this->instance->request('auth/logout', [], $token)['status']);
            }
            $this->tokens = [];
            $this->instance->snapshot();
            self::$baseline = [$this->password, $this->users, $this->groups, $this->customers];
        }
        [$this->password, $this->users, $this->groups, $this->customers] = self::$baseline;
    }

    /**
     * Tear down
     *
     * Closes the connection and restores the baseline, so each test starts with the same
     * data.
     */
    protected function tearDown(): void
    {
        $this->db = null;
        if (self::$baseline) {
            $this->instance->restore();
        }
    }

    /**
     * Create profiles
     *
     * Creates the groups with their permissions on the customers app (sales_a, sales_b,
     * supervisors, readonly, individual and restricted) and their users, hugo also belongs
     * to sales_b as a secondary group.
     */
    private function create_profiles(): void
    {
        $sales = ['list|group', 'view|group', 'create', 'edit|user'];
        $profiles = [
            'sales_a' => $sales,
            'sales_b' => $sales,
            'supervisors' => ['list|all', 'view|all', 'create', 'edit|all', 'delete|all'],
            'readonly' => ['list|all', 'view|all'],
            'individual' => ['list|user', 'view|user'],
            'restricted' => [],
        ];
        foreach ($profiles as $name => $perms) {
            $this->db->prepare('INSERT INTO tbl_groups (active, code, name) VALUES (1, ?, ?)')
                ->execute(["test_$name", $name]);
            $this->groups[$name] = (int)$this->db->lastInsertId();
            foreach ($perms as $perm) {
                $this->permission($name, $perm, true);
            }
        }
        $this->password = bin2hex(random_bytes(16));
        $hash = password_hash($this->password, PASSWORD_DEFAULT);
        $user = $this->db->prepare("INSERT INTO tbl_users
            (active, login, name, group_id, groups_id, start, end, days)
            VALUES (1, ?, ?, ?, ?, '00:00:00', '23:59:59', '1111111')");
        $pass = $this->db->prepare('INSERT INTO tbl_users_passwords
            (active, user_id, password, created_at, expires_at) VALUES (1, ?, ?, ?, ?)');
        $members = [
            'alice' => 'sales_a', 'bob' => 'sales_a', 'carol' => 'sales_b', 'david' => 'sales_b',
            'iris' => 'individual',
            'eva' => 'supervisors', 'frank' => 'readonly', 'grace' => 'restricted', 'hugo' => 'sales_a',
        ];
        $now = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + 86400);
        foreach ($members as $name => $group) {
            $extra = $name === 'hugo' ? $this->groups['sales_b'] : '';
            $user->execute(["test_$name", $name, $this->groups[$group], $extra]);
            $this->users[$name] = (int)$this->db->lastInsertId();
            $pass->execute([$this->users[$name], $hash, $now, $expires]);
        }
    }

    /**
     * Login
     *
     * Sends the login of the user and returns the answer.
     *
     * @user     => the name of the profile
     * @password => the password, the password of the dataset by default
     */
    protected function login(string $user, ?string $password = null): array
    {
        $credentials = ['user' => "test_$user", 'pass' => $password ?? $this->password];
        return $this->instance->request('auth/login', $credentials);
    }

    /**
     * TOTP
     *
     * Returns the code of the authenticator app for the secret, computed by oathtool (SHA1,
     * 6 digits and periods of 30 seconds), so the audit does not depend on the code that it
     * checks.
     *
     * @secret => the secret in base32
     * @period => the offset in periods from the current one
     */
    protected function totp(string $secret, int $period = 0): string
    {
        $time = (intdiv(time(), 30) + $period) * 30;
        $code = trim(audit_instance::command(['oathtool', '--totp', '--base32', "--now=@$time", $secret]));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code, 'Code of oathtool');
        return $code;
    }

    /**
     * Configure
     *
     * Sets a value of the private configuration, the baseline restores it in the next test.
     *
     * @section => the section of the configuration
     * @key     => the key of the value
     * @value   => the value
     */
    protected function configure(string $section, string $key, string $value): void
    {
        $path = $this->instance->configuration()['root'] . '/data/files/config.xml';
        $local = simplexml_load_file($path);
        $node = isset($local->$section) ? $local->$section : $local->addChild($section);
        if (isset($node->$key)) {
            $node->$key = $value;
        } else {
            $node->addChild($key, $value);
        }
        $this->assertTrue($local->asXML($path));
    }

    /**
     * API
     *
     * Sends a request with the session of the user, the login is done the first time.
     *
     * @user  => the name of the profile
     * @route => the route of the request
     * @data  => the data of the request
     */
    protected function api(string $user, string $route, array $data = []): array
    {
        return $this->instance->request($route, $data, $this->token($user));
    }

    /**
     * Token
     *
     * Returns the token of the session of the user, the login is done the first time.
     *
     * @user => the name of the profile
     */
    protected function token(string $user): string
    {
        if (!isset($this->tokens[$user])) {
            $login = $this->login($user);
            $this->assertSame('ok', $login['status'] ?? null, "Login for $user");
            $this->tokens[$user] = $login['token'];
        }
        return $this->tokens[$user];
    }

    /**
     * Request
     *
     * Sends a request to an action of the customers app with the session of the user.
     *
     * @user   => the name of the profile
     * @action => the action and its arguments, as view/1
     * @data   => the data of the request
     */
    protected function request(string $user, string $action, array $data = []): array
    {
        return $this->api($user, "app/customers/$action", $data);
    }

    /**
     * Create company
     *
     * Creates the issuing company of the documents, the clean installation has none.
     */
    protected function create_company(): int
    {
        // The clean installation has no issuing company. The documents can only point to a
        // company that the user can list.
        $this->db->exec("INSERT INTO app_company (active, name, prefix) VALUES (1, 'Audit Company', 'AC')");
        $id = (int)$this->db->lastInsertId();
        foreach (['sales_a', 'sales_b', 'supervisors'] as $group) {
            $this->permission($group, 'list|all', true, 'company');
        }
        return $id;
    }

    /**
     * Create DB stats
     *
     * Creates the isolated database of the DB stats app with two rows, the clean installation
     * has none and its list and its view answer empty without reaching its SQL.
     */
    protected function create_dbstats(): void
    {
        $file = $this->instance->configuration()['root'] . '/data/files/dbstats.sqlite';
        $db = new PDO("sqlite:$file");
        $db->exec('CREATE TABLE tbl_slowqueries (id INTEGER PRIMARY KEY, source TEXT, count INTEGER,
            min REAL, max REAL, sum REAL, datetime TEXT)');
        $db->exec("INSERT INTO tbl_slowqueries VALUES
            (1, 'user:52:current_token', 10, 0.001, 0.003, 0.02, '2026-12-26 10:00:00'),
            (2, 'perms:49:check_user', 20, 0.002, 0.004, 0.05, '2026-12-26 10:00:00')");
    }

    /**
     * Create document
     *
     * Creates a quote or an invoice of the customer of the user with one line and returns
     * its id.
     *
     * @app     => the app of the document
     * @user    => the name of the profile
     * @company => the id of the issuing company
     * @item    => the description of the line
     */
    protected function create_document(string $app, string $user, int $company, string $item): int
    {
        $insert = $this->api($user, "app/$app/insert", [
            'company_id' => $company,
            'customer_id' => $this->customers[$user],
            'customer_name' => $user,
            'customer_address' => 'Street-8352-' . $this->customers[$user],
            'lines' => [[$item, '2', '50', '0', '21', '', '100']],
            'taxes' => [['Tax', 'IVA', '100', '21']],
            'totals' => [[100, 21, 0, 121]],
        ]);
        $this->assertSame('ok', $insert['status']);
        return (int)$insert['created_id'];
    }

    /**
     * Document lines
     *
     * Checks that the lines and the taxes of a document are shown to the users that can view
     * or edit the document.
     *
     * @app => the app of the document
     */
    protected function document_lines(string $app): void
    {
        // The rows of the subtables are checked with the permissions of their document.
        foreach (['create', 'view|group', 'edit|user'] as $perm) {
            $this->permission('sales_a', $perm, true, $app);
        }
        $company = $this->create_company();
        $lines = [
            ['First', '1', '10', '0', '21', '', '10'],
            ['Second', '1', '20', '0', '21', '', '20'],
            ['Third', '1', '30', '0', '21', '', '30'],
        ];
        $insert = $this->api('alice', "app/$app/insert", [
            'company_id' => $company,
            'customer_id' => $this->customers['alice'],
            'customer_name' => 'alice',
            'lines' => $lines,
            'taxes' => [['Tax', 'IVA', '60', '12.6']],
            'totals' => [[60, 12.6, 0, 72.6]],
        ]);
        $this->assertSame('ok', $insert['status']);
        $id = (int)$insert['created_id'];
        foreach (['bob' => "view/$id", 'alice' => "edit/$id"] as $user => $action) {
            $data = $this->api($user, "app/$app/$action")['data'];
            $this->assertSame(['First', 'Second', 'Third'], array_column($data['lines'], 0), "$user $action");
            $this->assertCount(1, $data['taxes'], "$user $action taxes");
        }
    }

    /**
     * Missing company
     *
     * Checks that a document without issuing company, or with an unknown one, is rejected
     * without writing anything.
     *
     * @app => the app of the document
     */
    protected function missing_company(string $app): void
    {
        // A clean installation has no issuing company. Documents need one.
        $this->permission('sales_a', 'create', true, $app);
        $base = [
            'customer_id' => $this->customers['alice'],
            'customer_name' => 'alice',
            'lines' => [['Item', '1', '10', '0', '21', '', '10']],
        ];
        $cases = [
            'absent' => $base,
            'zero' => ['company_id' => 0, ...$base],
            'unknown' => ['company_id' => 999999, ...$base],
        ];
        foreach ($cases as $case => $data) {
            $result = $this->api('alice', "app/$app/insert", $data);
            $this->assertSame(['error'], array_keys($result), "$app $case");
            $this->assertSame('Company not found', $result['error']['text'], "$app $case");
            $this->assertSame(0, $this->db->query("SELECT COUNT(*) FROM app_$app")->fetchColumn());
            $this->assertSame(0, $this->db->query("SELECT COUNT(*) FROM app_{$app}_control")->fetchColumn());
        }
    }

    /**
     * Document text
     *
     * Downloads the PDF of a document with the session of the user and returns its text,
     * extracted by pdftotext.
     *
     * @app  => the app of the document
     * @user => the name of the profile
     * @id   => the id of the document
     */
    protected function document_text(string $app, string $user, int $id): string
    {
        $pdf = $this->api($user, "app/$app/view/download/$id");
        $this->assertSame('application/pdf', $pdf['type']);
        $bytes = base64_decode($pdf['data'], true);
        $this->assertStringStartsWith('%PDF-', $bytes);
        // Poppler reads the generated document directly from stdin.
        return audit_instance::command(['pdftotext', '-layout', '-', '-'], $bytes);
    }

    /**
     * Check document
     *
     * Checks that the text contains the expected values and does not contain the excluded
     * values.
     *
     * @text     => the text of the document
     * @expected => the values that must be found
     * @excluded => the values that must not be found
     */
    protected function check_document(string $text, array $expected, array $excluded): void
    {
        foreach ($expected as $value) {
            $this->assertStringContainsString($value, $text);
        }
        foreach ($excluded as $value) {
            $this->assertStringNotContainsString($value, $text);
        }
    }

    /**
     * Upload text
     *
     * Uploads a text file as alice for the customer and returns the upload, used as an
     * attachment.
     *
     * @id   => the id of the customer
     * @name => the name of the file
     * @text => the contents of the file
     */
    protected function upload_text(int $id, string $name, string $text): array
    {
        $file = $this->api('alice', 'upload/addfile', [
            'id' => bin2hex(random_bytes(16)),
            'app' => "app/customers/edit/$id",
            'name' => $name,
            'type' => 'text/plain',
            'size' => strlen($text),
            'data' => 'data:text/plain;base64,' . base64_encode($text),
            'error' => '',
            'file' => '',
            'hash' => '',
        ]);
        $this->assertSame('', $file['error']);
        return $file;
    }

    /**
     * Permission
     *
     * Grants or denies a permission of an app to a user or a group of the dataset.
     *
     * @name  => the name of the user or the group
     * @perm  => the code of the permission, with the owner after a bar, as view|group
     * @allow => true to grant, false to deny
     * @app   => the code of the app
     */
    protected function permission(string $name, string $perm, bool $allow, string $app = 'customers'): void
    {
        $type = isset($this->users[$name]) ? 'user' : 'group';
        $id = $this->users[$name] ?? $this->groups[$name];
        [$code, $owner] = array_pad(explode('|', $perm), 2, '');
        $query = $this->db->prepare("INSERT INTO tbl_{$type}s_apps_perms
            ({$type}_id, app_id, perm_id, allow, deny)
            SELECT ?, a.id, p.id, ?, ? FROM tbl_apps a CROSS JOIN tbl_perms p
            WHERE a.code = ? AND p.code = ? AND COALESCE(p.owner, '') = ?");
        $query->execute([$id, (int)$allow, (int)!$allow, $app, $code, $owner]);
        $this->assertSame(1, $query->rowCount(), "$name $app $perm");
    }

    /**
     * Denied
     *
     * Checks that the answer is a permission denied error without other data.
     *
     * @result  => the answer of the request
     * @context => the text shown when the check fails
     */
    protected function denied(array $result, string $context): void
    {
        $this->assertSame('Permission denied', $result['error']['text'] ?? null, $context);
        $this->assertSame(['error'], array_keys($result), $context);
    }

    /**
     * Visible
     *
     * Checks that the user lists and views only the given customers, the others are denied.
     *
     * @user  => the name of the profile
     * @names => the names of the visible customers
     */
    protected function visible(string $user, array $names): void
    {
        $list = $this->request($user, 'list/data', ['page' => 0]);
        if (!$names) {
            $this->denied($list, "$user list");
        } else {
            $this->assertEqualsCanonicalizing($names, array_column($list['data'], 'name'), "$user list");
        }
        foreach ($this->customers as $name => $id) {
            $view = $this->request($user, "view/$id");
            if (in_array($name, $names, true)) {
                $this->assertSame($name, $view['data']['name'] ?? null, "$user view $name");
            } else {
                $this->denied($view, "$user view $name");
            }
        }
    }
}

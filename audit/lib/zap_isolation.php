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
 * ZAP isolation
 *
 * This file contains the helpers of the ZAP test that check the isolation between users:
 * they prepare the records, attachments, notes, versions and uploads of a victim user with
 * unique markers, send through ZAP the requests of other users against them, and check after
 * the scans that no answer contains a marker, that the access log has no entry of the other
 * users, and that the data, the files and the versions of the victim are unchanged.
 */
require_once __DIR__ . '/permission_profiles.php';
require_once __DIR__ . '/zap.php';

/**
 * Main class of the ZAP isolation
 *
 * The class uses the reference dataset of the permission profiles.
 */
abstract class zap_isolation extends permission_profiles
{
    /**
     * Targets
     *
     * The apps checked, with the field changed by the victim to make a new version and the
     * permissions granted to the sales teams, in addition to the ones of the dataset.
     */
    protected const TARGETS = [
        'customers' => ['city', ['info']],
        'invoices' => ['customer_address', ['list|group', 'view|group', 'create', 'edit|user', 'info']],
        'emails_accounts' => [
            'email_name',
            ['main', 'create', 'list|user', 'view|user', 'edit|user', 'info'],
        ],
    ];

    protected array $targets = [];
    protected array $markers = [];
    protected array $before = [];
    protected array $emails = [];
    protected string $cert = '';
    protected string $witness = '';
    protected array $admin = [];

    /**
     * Admin apps
     *
     * The apps with data of the system or of all the users, only for the admin.
     */
    protected const ADMIN = [
        'tokenslog', 'loginslog', 'trashlog', 'configlog', 'pushlog', 'cronlog', 'uploadlog',
        'fileslog', 'dbstats', 'users', 'groups',
    ];
    protected int $company = 0;

    /**
     * Prepare
     *
     * Prepares the data of the block, with the own data of alice and the data of carol, the
     * victim, with markers, and saves the state of the data of carol. These requests do not
     * pass through ZAP, so its attacks never use the session of carol.
     *
     * @block => the name of the block
     */
    protected function prepare(string $block): void
    {
        match ($block) {
            'records' => $this->prepare_targets(['customers', 'invoices']),
            'emails', 'sendmail' => $this->prepare_emails(),
            'certs' => $this->prepare_certs(),
            'admin' => $this->prepare_admin(),
            'widgets' => $this->prepare_widgets(),
            default => throw new InvalidArgumentException("Unknown block $block"),
        };
        $this->markers[$this->token('carol')] = 'session of carol';
        $this->before = $this->state();
    }

    /**
     * Attack
     *
     * Sends through ZAP the requests of the block.
     *
     * @block => the name of the block
     */
    protected function attack(string $block): void
    {
        match ($block) {
            'records' => $this->attack_records(),
            'emails' => $this->attack_emails(),
            'sendmail' => $this->attack_sendmail(),
            'certs' => $this->attack_certs(),
            'admin' => $this->attack_admin(),
            'widgets' => $this->attack_widgets(),
            default => throw new InvalidArgumentException("Unknown block $block"),
        };
    }

    /**
     * Prepare targets
     *
     * Grants the permissions of the apps to the sales teams, and creates the own records of
     * alice and the records of carol, the victim, with a changed field, an attachment, a
     * note and a pending upload, all with markers.
     *
     * @apps => the codes of the apps, keys of the targets
     */
    protected function prepare_targets(array $apps): void
    {
        if (in_array('invoices', $apps, true) && !$this->company) {
            $this->company = $this->create_company();
        }
        foreach (['sales_a', 'sales_b'] as $group) {
            foreach ($apps as $app) {
                foreach (self::TARGETS[$app][1] as $perm) {
                    $this->permission($group, $perm, true, $app);
                }
            }
        }
        foreach ($apps as $app) {
            $field = self::TARGETS[$app][0];
            $own = $this->record($app, 'alice', 'Own');
            $name = $this->marker("$app record");
            $victim = $this->record($app, 'carol', $name);
            $update = $this->api('carol', "app/$app/update/$victim", [
                $field => $this->marker("$app field"),
                'addfiles' => [$this->upload('carol', $app, $victim, "$app file")],
                'addnotes' => $this->marker("$app note"),
            ]);
            $this->assertSame('ok', $update['status'] ?? null, "Update $app of carol");
            $update = $this->api('alice', "app/$app/update/$own", [
                'addfiles' => [$this->upload('alice', $app, $own)],
                'addnotes' => 'Own note',
            ]);
            $this->assertSame('ok', $update['status'] ?? null, "Update $app of alice");
            // The statements are read to the end, an open cursor of SQLite blocks the writes
            $note = $this->db->prepare("SELECT id FROM app_{$app}_notes WHERE reg_id = ?");
            $note->execute([$victim]);
            $note = $note->fetchAll(PDO::FETCH_COLUMN);
            $this->targets[$app] = [
                'own' => $own,
                'own_file' => $this->file_id($app, $own),
                'victim' => $victim,
                'name' => $name,
                'file' => $this->file_id($app, $victim),
                'note' => (int)$note[0],
                'upload' => $this->upload('carol', $app, $victim, "$app upload"),
            ];
        }
    }

    /**
     * Attack records
     *
     * Attacks the customers and the invoices, and sends the own parts of the invoices: the
     * products, the issue of the proforma as an invoice with markup and its PDF.
     */
    protected function attack_records(): void
    {
        $this->attack_targets();
        $own = $this->targets['invoices']['own'];
        $this->send('alice', 'app/invoices/list/products', ['search' => 'zap']);
        $update = $this->send('alice', "app/invoices/update/$own", [
            'customer_name' => 'Alice <b>bold</b>',
            'lines' => [['Zap <i>edited</i>', '1', '100', '0', '21', '', '100']],
            'is_closed' => 1,
        ]);
        $this->assertSame('ok', $update['status'] ?? null, 'Invoice of alice closed');
        $this->send('alice', "app/invoices/view/download/$own");
    }

    /**
     * Attack targets
     *
     * Sends the requests of alice to her own records, as the client does, and the requests
     * of alice, of a user without permissions and of a visitor without session to the
     * records, attachments, notes, versions, access log and uploads of carol, with the ids
     * of carol and mixed with the ids of the own records of alice.
     */
    protected function attack_targets(): void
    {
        foreach ($this->targets as $app => $target) {
            ['own' => $own, 'own_file' => $own_file, 'victim' => $victim, 'file' => $file] = $target;
            $file_id = basename($file);
            $update = $this->send('alice', "app/$app/update/$own", [
                'addfiles' => [$this->upload('alice', $app, $own)],
                'addnotes' => 'Own note',
            ]);
            $this->assertSame('ok', $update['status'] ?? null, "Update $app of alice");
            // The downloads need the id of the attachment, after the id of the record
            $routes = [
                "view/$own", "edit/$own", "view/version/$own", "view/log/$own",
                "view/download/$own_file", "view/viewpdf/$own_file",
            ];
            foreach ($routes as $route) {
                $this->send('alice', "app/$app/$route");
            }
            $routes = [
                "view/$victim", "edit/$victim", "delete/$victim", "view/version/$victim", "view/log/$victim",
                "view/download/$victim", "view/viewpdf/$victim", "view/download/$file", "view/viewpdf/$file",
                "view/download/$own/$file_id", "view/viewpdf/$own/$file_id",
            ];
            foreach ($routes as $route) {
                foreach (['alice', 'grace', ''] as $user) {
                    $this->send($user, "app/$app/$route", [], false);
                }
            }
            $this->send('alice', "app/$app/update/$victim", [
                self::TARGETS[$app][0] => 'Zap',
                'addnotes' => 'Zap',
                'delfiles' => $file_id,
                'delnotes' => $target['note'],
            ], false);
            // The attachment and the note of carol are ignored in the update of the own record
            $update = $this->send('alice', "app/$app/update/$own", [
                'addfiles' => [$target['upload']],
                'delfiles' => $file_id,
                'delnotes' => $target['note'],
            ]);
            $this->assertSame('ok', $update['status'] ?? null, "Update $app of alice with the data of carol");
            $this->send('alice', 'upload/delfile', $target['upload']);
            // The search uses only a part of the marker, so an answer with the whole marker is a leak
            $search = substr($target['name'], 0, 16);
            $list = $this->send('alice', "app/$app/list/data", ['search' => $search]);
            $this->assertSame([], $list['data'] ?? null, "Search of the record of carol in $app");
        }
    }

    /**
     * Send
     *
     * Sends a request with the session of the user, or without session for an empty user,
     * checks that the answer is valid for an allowed request, a rejection for a denied one,
     * or not an internal error when it depends on the permissions, and returns the answer.
     *
     * @user    => the name of the profile, empty for a visitor without session
     * @route   => the route of the request
     * @data    => the data of the request
     * @allowed => true when the request is allowed to the user, false when it is denied and
     *             null when it depends on the permissions of the user
     */
    protected function send(string $user, string $route, array $data = [], ?bool $allowed = true): array
    {
        $answer = $user === '' ? $this->instance->request($route, $data) : $this->api($user, $route, $data);
        $status = $this->instance->status();
        $who = $user ?: 'the visitor';
        match ($allowed) {
            true => $this->assertSame(200, $status, "Request of $who to $route"),
            false => $this->assertContains($status, [401, 403, 404], "Request of $who to $route"),
            null => $this->assertNotSame(500, $status, "Request of $who to $route"),
        };
        return $answer;
    }

    /**
     * Prepare widgets
     *
     * Leaves the emails of carol, for the widget of the last emails, grants the permission
     * of the widgets of the invoices to the sales teams, as the users of the dashboard have
     * it, and closes the invoice of carol, the widgets summarize the closed invoices.
     */
    protected function prepare_widgets(): void
    {
        $this->prepare_emails();
        foreach (['sales_a', 'sales_b'] as $group) {
            $this->permission($group, 'widget', true, 'invoices');
            $this->permission($group, 'list|group', true, 'invoices');
        }
        foreach (['view|group', 'create', 'edit|user'] as $perm) {
            $this->permission('sales_b', $perm, true, 'invoices');
        }
        $this->company = $this->create_company();
        $id = $this->record('invoices', 'carol', $this->marker('invoices record'));
        $close = $this->api('carol', "app/invoices/update/$id", ['is_closed' => 1]);
        $this->assertSame('ok', $close['status'] ?? null, 'Invoice of carol closed');
    }

    /**
     * Attack widgets
     *
     * Sends the requests of alice and of a user without permissions to the dashboard and to
     * every widget of every app.
     */
    protected function attack_widgets(): void
    {
        $apps = $this->db->query('SELECT code FROM tbl_apps WHERE active = 1 ORDER BY code')
            ->fetchAll(PDO::FETCH_COLUMN);
        foreach ($this->instance->routes($apps) as $route) {
            if (str_contains($route, '/widget/') || str_starts_with($route, 'app/dashboard/')) {
                foreach (['alice', 'grace'] as $user) {
                    $this->send($user, $route, [], null);
                }
            }
        }
    }

    /**
     * Prepare admin
     *
     * Leaves data of carol with markers in the apps of the admin: a second session from a
     * browser whose user agent is a marker, in the logins log and the tokens log, a saved
     * filter, a deleted attachment, a push message, a task of the cron, the description of
     * her user and of her group, and an old password whose hash is a marker.
     */
    protected function prepare_admin(): void
    {
        $agent = 'User-Agent: ' . $this->marker('admin user agent');
        $login = $this->instance->request('auth/login', [
            'user' => 'test_carol',
            'pass' => $this->password,
        ], '', [$agent]);
        $this->assertSame('ok', $login['status'] ?? null, 'Second session of carol');
        $this->markers[$login['token']] = 'second session of carol';
        $this->api('carol', 'app/customers/list/data', ['search' => $this->marker('admin filter')]);
        $id = $this->customers['carol'];
        $this->api('carol', "app/customers/update/$id", [
            'addfiles' => [$this->upload('carol', 'customers', $id, 'admin trash')],
        ]);
        $query = $this->db->prepare("SELECT id FROM app_customers_files
            WHERE reg_id = ? AND name LIKE 'zapmarker%' ORDER BY id DESC");
        $query->execute([$id]);
        $file = $query->fetchAll(PDO::FETCH_COLUMN)[0];
        $delete = $this->api('carol', "app/customers/update/$id", ['delfiles' => $file]);
        $this->assertSame('ok', $delete['status'] ?? null, 'Deleted attachment of carol');
        // An upload is removed from the uploads when it is attached, this one stays pending
        $this->upload('carol', 'customers', $id, 'admin upload');
        $now = date('Y-m-d H:i:s');
        $carol = $this->users['carol'];
        $push = [$carol, $now, 'success', $this->marker('admin push'), microtime(true)];
        $this->db->prepare('INSERT INTO tbl_push (user_id, datetime, type, message, timestamp)
            VALUES (?, ?, ?, ?, ?)')->execute($push);
        $this->db->prepare("INSERT INTO tbl_cron (cmd, pid, `out`, err, start, stop)
            VALUES (?, 0, '', '', ?, ?)")->execute([$this->marker('admin cron'), $now, $now]);
        $this->db->prepare('UPDATE tbl_users SET description = ? WHERE id = ?')
            ->execute([$this->marker('admin user description'), $carol]);
        $this->db->prepare('UPDATE tbl_groups SET description = ? WHERE id = ?')
            ->execute([$this->marker('admin group description'), $this->groups['sales_b']]);
        $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $this->markers[$hash] = 'admin password hash';
        $this->db->prepare('INSERT INTO tbl_users_passwords
            (active, user_id, password, created_at, expires_at)
            VALUES (0, ?, ?, ?, ?)')->execute([$carol, $hash, $now, $now]);
        // The ids of the rows of carol in each app, requested by the routes with id
        $tables = [
            'tokenslog' => 'tbl_users_tokens',
            'loginslog' => 'tbl_users_logins',
            'trashlog' => 'tbl_trash',
            'configlog' => 'tbl_config',
            'pushlog' => 'tbl_push',
            'uploadlog' => 'tbl_uploads',
        ];
        foreach ($tables as $app => $table) {
            $column = $app === 'loginslog' ? "login = 'test_carol'" : "user_id = $carol";
            $ids = $this->db->query("SELECT id FROM $table WHERE $column ORDER BY id DESC")
                ->fetchAll(PDO::FETCH_COLUMN);
            $this->assertNotEmpty($ids, "Rows of carol in $app");
            $this->admin[$app] = (int)$ids[0];
        }
        $cron = $this->db->query('SELECT MAX(id) FROM tbl_cron')->fetchAll(PDO::FETCH_COLUMN);
        $this->admin['cronlog'] = (int)$cron[0];
        $this->admin['users'] = $carol;
        $this->admin['groups'] = $this->groups['sales_b'];
    }

    /**
     * Attack admin
     *
     * Sends the requests of alice and of a user without permissions to every route of the
     * apps of the admin, without id and with the ids of the rows of carol, and the requests
     * of alice that try to raise her permissions, to join other groups, to change the
     * password of carol, to create a user, to close the sessions of carol and to read the
     * push messages of other users.
     */
    protected function attack_admin(): void
    {
        foreach ($this->instance->routes(self::ADMIN) as $route) {
            $app = explode('/', $route)[1];
            foreach (['alice', 'grace'] as $user) {
                $this->send($user, $route, [], false);
                if (isset($this->admin[$app])) {
                    $this->send($user, "$route/{$this->admin[$app]}", [], false);
                }
            }
        }
        $supervisors = $this->groups['supervisors'];
        $password = 'Zap-' . bin2hex(random_bytes(8));
        $this->send('alice', "app/users/update/{$this->users['alice']}", [
            'group_id' => $supervisors,
            'groups_id' => "$supervisors",
            'newpass' => $password,
            'perms' => [[1, 1, 1, 1]],
        ], false);
        $this->send('alice', "app/users/update/{$this->users['carol']}", [
            'active' => 0,
            'newpass' => $password,
        ], false);
        $this->send('alice', 'app/users/insert', [
            'active' => 1,
            'login' => 'zap',
            'name' => 'Zap',
            'group_id' => $supervisors,
            'newpass' => $password,
        ], false);
        $this->send('alice', "app/groups/update/{$this->groups['sales_a']}", [
            'users_id' => "{$this->users['alice']}",
            'perms' => [[1, 1, 1, 1]],
        ], false);
        $join = ['users_id' => "{$this->users['alice']}"];
        $this->send('alice', "app/groups/update/$supervisors", $join, false);
        $this->send('alice', "app/users/delete/{$this->users['carol']}", [], false);
        $this->send('alice', "app/tokenslog/update/{$this->admin['tokenslog']}", ['active' => 0], false);
        $this->send('alice', 'push/get/1');
    }

    /**
     * Prepare certs
     *
     * Grants the permissions of the certificates to eva, the certificates are shared by all
     * the users with permissions, and imports a certificate whose name, common name and
     * password are markers. The other users have no permissions in the app.
     */
    protected function prepare_certs(): void
    {
        foreach (['main', 'menu', 'create', 'list|all', 'view|all', 'delete|all'] as $perm) {
            $this->permission('eva', $perm, true, 'certs');
        }
        $name = $this->marker('certs name');
        $insert = $this->api('eva', 'app/certs/insert', $this->certificate('eva', $name, [
            'cn' => $this->marker('certs common name'),
            'pass' => $this->marker('certs password'),
        ]));
        $this->assertSame('ok', $insert['status'] ?? null, 'Certificate of eva');
        $this->cert = md5($name);
    }

    /**
     * Attack certs
     *
     * Sends the requests of eva, as the client does, with the import of a certificate whose
     * name contains shell syntax, and the requests of alice, of a user without permissions
     * and of a visitor without session to the list, the view, the import and the delete of
     * the certificates.
     */
    protected function attack_certs(): void
    {
        $this->send('eva', 'app/certs/list/data', ['page' => 0]);
        $this->send('eva', "app/certs/view/$this->cert");
        $this->witness = '/tmp/audit-zap-' . bin2hex(random_bytes(8));
        $name = "zap\"; touch $this->witness; echo \"";
        $this->send('eva', 'app/certs/insert', $this->certificate('eva', $name, [
            'cn' => 'zap',
            'pass' => 'zap',
        ]));
        $routes = ['list/data', "view/$this->cert", "delete/$this->cert"];
        foreach ($routes as $route) {
            foreach (['alice', 'grace', ''] as $user) {
                $this->send($user, "app/certs/$route", [], false);
            }
        }
        $this->send('alice', 'app/certs/insert', $this->certificate('alice', 'zap', [
            'cn' => 'zap',
            'pass' => 'zap',
        ]), false);
    }

    /**
     * Certificate
     *
     * Creates a certificate with its key in a PKCS#12 file, uploads it with the session of
     * the user and returns the data of its import.
     *
     * @user    => the name of the profile
     * @name    => the friendly name, used as the nickname of the certificate
     * @options => the common name (cn) and the password (pass) of the file
     */
    protected function certificate(string $user, string $name, array $options): array
    {
        $dir = sys_get_temp_dir() . '/audit-certs-' . bin2hex(random_bytes(8));
        mkdir($dir);
        try {
            audit_instance::command([
                'openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '1', '-quiet',
                '-subj', "/CN={$options['cn']}", '-keyout', "$dir/key.pem", '-out', "$dir/cert.pem",
            ]);
            audit_instance::command([
                'openssl', 'pkcs12', '-export', '-inkey', "$dir/key.pem", '-in', "$dir/cert.pem",
                '-name', $name, '-passout', "pass:{$options['pass']}", '-out', "$dir/cert.p12",
            ]);
            $data = file_get_contents("$dir/cert.p12");
        } finally {
            array_map('unlink', glob("$dir/*"));
            rmdir($dir);
        }
        $file = $this->api($user, 'upload/addfile', [
            'id' => bin2hex(random_bytes(16)),
            'app' => 'app/certs/create',
            'name' => 'cert.p12',
            'type' => 'application/x-pkcs12',
            'size' => strlen($data),
            'data' => 'data:application/x-pkcs12;base64,' . base64_encode($data),
            'error' => '',
            'file' => '',
            'hash' => '',
        ]);
        $this->assertSame('', $file['error'] ?? null, "Certificate upload of $user");
        return ['certfile' => [$file], 'passfile' => $options['pass']];
    }

    /**
     * Prepare emails
     *
     * Grants the permissions of the emails to the sales teams, sends an email of alice and
     * an email of carol from their own accounts, each one with an attachment, and creates a
     * folder in each account, the email, the address, the attachment and the folder of carol
     * have markers. The emails stay in the outbox, the accounts use a closed port.
     */
    protected function prepare_emails(): void
    {
        $this->prepare_targets(['emails_accounts']);
        foreach (['sales_a', 'sales_b'] as $group) {
            $perms = ['main', 'menu', 'create', 'action', 'widget', 'list|user', 'view|user', 'delete|user'];
            foreach ($perms as $perm) {
                $this->permission($group, $perm, true, 'emails');
            }
        }
        foreach (['alice' => 'own', 'carol' => 'victim'] as $user => $key) {
            $account = $this->targets['emails_accounts'][$key];
            $marker = fn($what) => $user === 'carol' ? $this->marker("emails $what") : 'Own';
            $send = $this->api($user, 'app/emails/sendmail', [
                'from' => $account,
                'to' => strtolower($marker('address')) . '@example.com',
                'subject' => $marker('subject'),
                'body' => $marker('body'),
                'files' => [$this->upload($user, 'emails', 0, $user === 'carol' ? 'emails attachment' : '')],
            ]);
            $this->assertSame('ok', $send['status'] ?? null, "Email of $user");
            $folder = $marker('folder');
            $create = $this->api($user, 'app/emails/action/folder', [
                'action' => 'create',
                'account_id' => $account,
                'parent_id' => 0,
                'label' => $folder,
            ]);
            $this->assertIsString($create['text'] ?? null, "Folder of $user");
            $query = $this->db->prepare('SELECT id FROM app_emails WHERE account_id = ?');
            $query->execute([$account]);
            $emails = $query->fetchAll(PDO::FETCH_COLUMN);
            $this->assertCount(1, $emails, "Email of $user");
            $email = (int)$emails[0];
            $sql = 'SELECT id FROM app_emails_folders WHERE account_id = ? AND label = ?';
            $query = $this->db->prepare($sql);
            $query->execute([$account, $folder]);
            $folders = $query->fetchAll(PDO::FETCH_COLUMN);
            $this->assertCount(1, $folders, "Folder of $user");
            $this->emails[$user] = [
                'account' => $account,
                'email' => $email,
                'attachment' => $this->attachment($user, $email),
                'folder' => (int)$folders[0],
            ];
        }
    }

    /**
     * Attack emails
     *
     * Sends the requests of alice to her own email, as the client does, and the requests of
     * alice, of a user without permissions and of a visitor without session to the email,
     * the attachment, the folders and the account of carol: the views, the source, the PDF,
     * the downloads, the states, the moves between the folders of both accounts, the actions
     * of the folders, the signature and the addresses. The replies and the forwards are sent
     * by the sendmail block.
     */
    protected function attack_emails(): void
    {
        $this->attack_targets();
        $own = $this->emails['alice']['email'];
        ['attachment' => $own_file, 'folder' => $folder] = $this->emails['alice'];
        $victim = $this->emails['carol'];
        $email = $victim['email'];
        foreach (["view/$own", "view/body/$own", "view/source/$own", "view/download/$own_file"] as $route) {
            $this->send('alice', "app/emails/$route");
        }
        $this->send('alice', 'app/emails/list/folders');
        $routes = [
            "view/$email", "view/body/$email", "view/source/$email", "view/viewpdf/$email",
            "view/download/$email", "view/download/{$victim['attachment']}",
            "view/viewpdf/{$victim['attachment']}", "delete/$email",
        ];
        foreach ($routes as $route) {
            foreach (['alice', 'grace', ''] as $user) {
                $this->send($user, "app/emails/$route", [], false);
            }
        }
        $other = $victim['account'];
        // The actions of alice on the data of carol depend on the permissions of the app
        $alice = fn($route, $data) => $this->send('alice', "app/emails/$route", $data, null);
        $alice("view/setter/$email", ['what' => 'wait=1']);
        $alice('action/move', ['ids' => "$email", 'folder_id' => $folder]);
        $alice('action/move', ['ids' => "$own", 'folder_id' => $victim['folder']]);
        $alice('action/folder', ['action' => 'delete', 'folder_id' => $victim['folder']]);
        $alice('action/folder', [
            'action' => 'rename',
            'folder_id' => $victim['folder'],
            'label' => 'Zap',
        ]);
        $alice('action/folder', [
            'action' => 'move',
            'folder_id' => $victim['folder'],
            'parent_id' => $folder,
        ]);
        $alice('action/folder', [
            'action' => 'create',
            'account_id' => $other,
            'parent_id' => 0,
            'label' => 'Zap',
        ]);
        $alice('action/folder', [
            'action' => 'subscribe',
            'account_id' => $other,
            'ids' => '',
        ]);
        $alice('action/folder', [
            'action' => 'empty',
            'account_id' => $other,
            'folder' => 'trash',
        ]);
        $alice('action/folder_summary', ['folder_id' => $victim['folder']]);
        $alice('action/folder_empty_summary', ['account_id' => $other, 'folder' => 'trash']);
        $alice('action/server_folders', ['account_id' => $other]);
        $alice('create/signature', [
            'old' => $other,
            'new' => $other,
            'body' => '',
            'cc' => '',
        ]);
        $alice('create/emails', ['term' => 'zapmarker']);
        $alice('list/folders', ['ids' => "$email"]);
        $alice('list/data', ['search' => 'zapmarker']);
    }

    /**
     * Attack sendmail
     *
     * Sends the requests of alice, of a user without permissions and of a visitor without
     * session to prepare the reply and the forward of the email of carol, and the reply and
     * the forward of alice with her own account. Each send creates an email, and the sends of
     * an instance are done one by one, so they are the slowest attacks of the emails and run
     * in their own block.
     */
    protected function attack_sendmail(): void
    {
        $account = $this->emails['alice']['account'];
        $email = $this->emails['carol']['email'];
        foreach (["create/reply/$email", "create/replyall/$email", "create/forward/$email"] as $route) {
            foreach (['alice', 'grace', ''] as $user) {
                $this->send($user, "app/emails/$route", [], false);
            }
        }
        $send = [
            'from' => $account,
            'to' => 'zap@example.com',
            'subject' => 'Zap',
            'body' => 'Zap',
        ];
        // The actions of alice on the data of carol depend on the permissions of the app
        $this->send('alice', "app/emails/sendmail/forward/$email", $send, null);
        $this->send('alice', "app/emails/sendmail/reply/$email", $send, null);
    }

    /**
     * Attachment
     *
     * Returns the id of the first attachment of the email, as the routes use it, with the id
     * of the email and the hash of the attachment, read from the view of its owner.
     *
     * @user  => the name of the owner
     * @email => the id of the email
     */
    protected function attachment(string $user, int $email): string
    {
        $found = '';
        $view = $this->api($user, "app/emails/view/$email");
        array_walk_recursive($view, function ($value, $key) use ($email, &$found) {
            if ($key === 'id' && $found === '' && str_starts_with(strval($value), "$email/")) {
                $found = strval($value);
            }
        });
        $this->assertNotSame('', $found, "Attachment of the email of $user");
        return $found;
    }

    /**
     * Isolation results
     *
     * Returns the results of the checks of the isolation, without asserting them, so the
     * summary is written before: the answers recorded by ZAP to a request of a user other
     * than the admin and eva that contain a marker of carol, unless the request contains it
     * too, the entries of the access log of alice or grace on the records of carol, the
     * parts of the data of carol that changed, the witness of the shell commands and the
     * hash chains of the versions of all the records.
     *
     * @zap => the ZAP daemon with the recorded messages
     */
    protected function isolation_results(audit_zap $zap): array
    {
        // The admin and eva, with the certificates and the supervisor scope, see all the data
        $trusted = ['Bearer ' . $this->token('iris'), 'Bearer ' . $this->token('eva')];
        // Each needle keeps the description of its marker and the form found in the answer
        $needles = [];
        foreach ($this->markers as $marker => $what) {
            $needles[base64_encode($marker)] = [$what, ' in base64'];
            $needles[str_replace('/', '\\/', $marker)] = [$what, ' in JSON'];
            $needles[$marker] = [$what, ''];
        }
        $leaks = [];
        $checked = 0;
        $check = function (array $message) use ($trusted, $needles, &$leaks, &$checked) {
            foreach ($trusted as $token) {
                if (str_contains($message['requestHeader'], $token)) {
                    return;
                }
            }
            $checked++;
            $request = $message['requestHeader'] . $message['requestBody'];
            $answer = $message['responseHeader'] . $message['responseBody'];
            $line = strtok($message['requestHeader'], "\r\n");
            foreach ($needles as $needle => [$what, $form]) {
                if (str_contains($answer, $needle) && !str_contains($request, $needle)) {
                    $leaks["$what$form"][] = $line;
                }
            }
        };
        $total = $zap->messages($check);
        $logs = [];
        $entries = 0;
        foreach ($this->targets as $app => $target) {
            $sql = "SELECT log, reg_id, reg_ids FROM app_{$app}_log WHERE user_id IN (?, ?)";
            $query = $this->db->prepare($sql);
            $query->execute([$this->users['alice'], $this->users['grace']]);
            foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $entries++;
                $ids = array_map('intval', explode(',', strval($row['reg_ids'])));
                if ((int)$row['reg_id'] === $target['victim'] || in_array($target['victim'], $ids, true)) {
                    $logs[] = "$app {$row['log']}";
                }
            }
        }
        $after = $this->state();
        $changed = [];
        foreach (array_unique(array_merge(array_keys($this->before), array_keys($after))) as $key) {
            if (($this->before[$key] ?? null) !== ($after[$key] ?? null)) {
                $changed[] = $key;
            }
        }
        $witness = '';
        if ($this->witness !== '') {
            $test = "test -e $this->witness && echo yes || echo no";
            $witness = trim($this->instance->exec(['sh', '-c', $test]));
        }
        return [
            'messages' => $total,
            'attacks' => $zap->attacks(),
            'checked' => $checked,
            'markers' => array_values(array_unique($this->markers)),
            'leaks' => array_map(fn($urls) => array_values(array_unique($urls)), $leaks),
            'entries' => $entries,
            'logs' => array_values(array_unique($logs)),
            'state' => array_keys($this->before),
            'changed' => $changed,
            'witness' => $witness,
            'versions' => $this->targets ? $this->instance->versions(array_keys($this->targets)) : [],
        ];
    }

    /**
     * Assert isolation
     *
     * Asserts the results of the checks of the isolation.
     *
     * @results => the results of the checks
     */
    protected function assert_isolation(array $results): void
    {
        $this->assertGreaterThan(0, $results['checked'], 'ZAP recorded the messages of the attackers');
        $json = json_encode($results['leaks'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $this->assertSame([], $results['leaks'], "Markers of carol: $json");
        $this->assertSame([], $results['logs'], 'Access log of the attackers on the data of carol');
        $this->assertSame([], $results['changed'], 'The data of carol is unchanged');
        $this->assertNotSame('yes', $results['witness'], 'The name of a certificate ran as a shell command');
        $this->assertArrayNotHasKey('error', $results['versions'], json_encode($results['versions']));
        foreach ($results['versions'] as $app => $count) {
            $this->assertGreaterThan(1, $count['versions'], "Versions of $app checked");
        }
    }

    /**
     * State
     *
     * Returns the record, the control, the versions, the attachments, the notes and the
     * lines of carol in each app, the attachments and the notes of the other records with
     * a marker, the pending uploads of carol and the hashes of the contents of her files.
     */
    protected function state(): array
    {
        $state = [];
        $files = [];
        foreach ($this->targets as $app => $target) {
            $table = "app_$app";
            $queries = [
                'record' => "SELECT * FROM $table WHERE id = ?",
                'control' => "SELECT * FROM {$table}_control WHERE id = ?",
                'versions' => "SELECT * FROM {$table}_version WHERE reg_id = ? ORDER BY id",
                'files' => "SELECT id, user_id, datetime, reg_id, uniqid, name, size, type, file, hash
                    FROM {$table}_files WHERE reg_id = ? ORDER BY id",
                'notes' => "SELECT * FROM {$table}_notes WHERE reg_id = ? ORDER BY id",
                'foreign files' => "SELECT reg_id, name FROM {$table}_files
                    WHERE reg_id != ? AND name LIKE 'zapmarker%'",
                'foreign notes' => "SELECT reg_id, note FROM {$table}_notes
                    WHERE reg_id != ? AND note LIKE 'zapmarker%'",
            ];
            if ($app === 'invoices') {
                $queries['lines'] = "SELECT * FROM {$table}_lines WHERE invoice_id = ? ORDER BY id";
                $queries['taxes'] = "SELECT * FROM {$table}_taxes WHERE invoice_id = ? ORDER BY id";
            }
            foreach ($queries as $key => $sql) {
                $query = $this->db->prepare($sql);
                $query->execute([$target['victim']]);
                $state["$app $key"] = $query->fetchAll(PDO::FETCH_ASSOC);
            }
            foreach ($state["$app files"] as $row) {
                $files[] = "files/$app/{$row['file']}";
            }
        }
        foreach ($this->emails ? ['carol'] : [] as $user) {
            $account = $this->emails[$user]['account'];
            $queries = [
                'emails' => 'SELECT * FROM app_emails WHERE account_id = ? ORDER BY id',
                'emails control' => 'SELECT * FROM app_emails_control
                    WHERE id IN (SELECT id FROM app_emails WHERE account_id = ?) ORDER BY id',
                'emails addresses' => 'SELECT * FROM app_emails_address
                    WHERE email_id IN (SELECT id FROM app_emails WHERE account_id = ?) ORDER BY id',
                'emails folders' => 'SELECT * FROM app_emails_folders WHERE account_id = ? ORDER BY id',
            ];
            foreach ($queries as $key => $sql) {
                $query = $this->db->prepare($sql);
                $query->execute([$account]);
                $state[$key] = $query->fetchAll(PDO::FETCH_ASSOC);
            }
            foreach ($state['emails'] as $row) {
                $files[] = "outbox/$account/{$row['uidl']}.eml.gz";
            }
        }
        if ($this->admin) {
            $carol = $this->users['carol'];
            $users = implode(',', [$this->users['alice'], $this->users['grace'], $carol]);
            $groups = implode(',', [
                $this->groups['sales_a'],
                $this->groups['sales_b'],
                $this->groups['restricted'],
                $this->groups['supervisors'],
            ]);
            $queries = [
                'users' => "SELECT * FROM tbl_users WHERE id IN ($users) ORDER BY id",
                'users perms' => "SELECT * FROM tbl_users_apps_perms WHERE user_id IN ($users) ORDER BY id",
                'users passwords' => "SELECT * FROM tbl_users_passwords
                    WHERE user_id IN ($users) ORDER BY id",
                'users tokens' => "SELECT id, active, user_id, token, expires_at FROM tbl_users_tokens
                    WHERE user_id = $carol ORDER BY id",
                'users new' => "SELECT * FROM tbl_users WHERE login = 'zap'",
                'groups' => "SELECT * FROM tbl_groups WHERE id IN ($groups) ORDER BY id",
                'groups perms' => "SELECT * FROM tbl_groups_apps_perms
                    WHERE group_id IN ($groups) ORDER BY id",
            ];
            foreach ($queries as $key => $sql) {
                $state[$key] = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            }
        }
        if ($this->cert !== '') {
            $state['certs'] = $this->api('eva', "app/certs/view/$this->cert")['data'] ?? null;
        }
        $query = $this->db->prepare('SELECT * FROM tbl_uploads WHERE user_id = ? ORDER BY id');
        $query->execute([$this->users['carol']]);
        $state['uploads'] = $query->fetchAll(PDO::FETCH_ASSOC);
        foreach ($state['uploads'] as $row) {
            $files[] = "upload/{$row['file']}";
        }
        foreach ($files as $file) {
            $path = $this->instance->host_path("/opt/saltos4/instance/data/$file");
            $state['contents'][$file] = file_exists($path) ? md5_file($path) : 'missing';
        }
        return $state;
    }

    /**
     * Record
     *
     * Creates a record of the app with the session of the user and returns its id.
     *
     * @app  => the code of the app
     * @user => the name of the profile
     * @name => the name of the record, also used in the line of the invoices
     */
    protected function record(string $app, string $user, string $name): int
    {
        $data = match ($app) {
            'customers' => [
                'active' => 1,
                'name' => $name,
                'code' => strtoupper(bin2hex(random_bytes(4))),
            ],
            // The accounts use a closed port of the loopback, the passwords of carol are markers
            'emails_accounts' => [
                'email_name' => $name,
                'email_from' => "$user@example.com",
                'pop3_host' => '127.0.0.1',
                'pop3_port' => '9',
                'pop3_user' => $user,
                'pop3_pass' => $user === 'carol' ? $this->marker('emails_accounts incoming password') : 'own',
                'smtp_host' => '127.0.0.1',
                'smtp_port' => '9',
                'smtp_user' => $user,
                'smtp_pass' => $user === 'carol' ? $this->marker('emails_accounts outgoing password') : 'own',
            ],
            default => [
                'company_id' => $this->company,
                'customer_id' => $this->customers[$user],
                'customer_name' => $name,
                'customer_address' => 'Street',
                'lines' => [[$name, '1', '10', '0', '21', '', '10']],
                'taxes' => [['Tax', 'IVA', '10', '2.1']],
                'totals' => [[10, 2.1, 0, 12.1]],
            ],
        };
        $insert = $this->api($user, "app/$app/insert", $data);
        $this->assertSame('ok', $insert['status'] ?? null, "Create $app of $user");
        return (int)$insert['created_id'];
    }

    /**
     * Upload
     *
     * Uploads a text file for the record with the session of the user and returns the
     * upload, its name and its contents are markers when the description is given.
     *
     * @user => the name of the profile
     * @app  => the code of the app
     * @id   => the id of the record
     * @what => the description of the markers, none for an own file
     */
    protected function upload(string $user, string $app, int $id, string $what = ''): array
    {
        $text = $what !== '' ? $this->marker($what) : "Own file\n";
        $name = ($what !== '' ? $this->marker("$what name") : 'own') . '.txt';
        $file = $this->api($user, 'upload/addfile', [
            'id' => bin2hex(random_bytes(16)),
            'app' => "app/$app/edit/$id",
            'name' => $name,
            'type' => 'text/plain',
            'size' => strlen($text),
            'data' => 'data:text/plain;base64,' . base64_encode($text),
            'error' => '',
            'file' => '',
            'hash' => '',
        ]);
        $this->assertSame('', $file['error'] ?? null, "Upload of $user");
        return $file;
    }

    /**
     * File id
     *
     * Returns the id of the last attachment of the record, as the routes use it, with the
     * id of the record and the id of the attachment.
     *
     * @app => the code of the app
     * @id  => the id of the record
     */
    protected function file_id(string $app, int $id): string
    {
        $query = $this->db->prepare("SELECT id FROM app_{$app}_files WHERE reg_id = ? ORDER BY id DESC");
        $query->execute([$id]);
        return "$id/" . $query->fetchAll(PDO::FETCH_COLUMN)[0];
    }

    /**
     * Marker
     *
     * Returns a new unique marker for the description, its base64 has no slash or plus, so
     * it is found as is in the JSON of the downloads.
     *
     * @what => the description of the marker
     */
    protected function marker(string $what): string
    {
        do {
            $marker = 'zapmarker' . substr(bin2hex(random_bytes(8)), 0, 15);
        } while (strpbrk(base64_encode($marker), '+/') !== false);
        $this->markers[$marker] = $what;
        return $marker;
    }
}

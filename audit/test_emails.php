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
 * Audit emails
 *
 * This test checks the local files requested by the HTML of an email in its PDF and the
 * remote images of the emails.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_emails extends permission_profiles
{
    /**
     * Account
     *
     * Creates an email account for alice and returns its id.
     */
    private function account(): int
    {
        foreach (['create', 'list|user', 'view|user'] as $perm) {
            $this->permission('alice', $perm, true, 'emails');
        }
        $query = $this->db->prepare("INSERT INTO app_emails_accounts (user_id, email_name, email_from,
            smtp_host, smtp_port) VALUES (?, 'Alice', 'alice@example.com', '127.0.0.1', '9')");
        $query->execute([$this->users['alice']]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Account history
     *
     * Checks that the history of an email account never shows its passwords, the versions
     * keep a hash of them and the history masks it, and that the change of the password is
     * marked only in the version where it changes.
     */
    public function test_account_history(): void
    {
        foreach (['create', 'view|user', 'edit|user', 'info'] as $perm) {
            $this->permission('alice', $perm, true, 'emails_accounts');
        }
        $insert = $this->api('alice', 'app/emails_accounts/insert', [
            'email_name' => 'Alice',
            'email_from' => 'alice@example.com',
            'pop3_pass' => 'Secret-One-8352',
        ]);
        $this->assertSame('ok', $insert['status'] ?? null);
        $id = (int)$this->db->query('SELECT MAX(id) FROM app_emails_accounts')->fetchColumn();
        $update = $this->api('alice', "app/emails_accounts/update/$id", ['email_name' => 'Alice Two']);
        $this->assertSame('ok', $update['status'] ?? null);
        $update = $this->api('alice', "app/emails_accounts/update/$id", ['pop3_pass' => 'Secret-Two-8352']);
        $this->assertSame('ok', $update['status'] ?? null);
        $history = $this->api('alice', "app/emails_accounts/view/version/$id");
        $json = json_encode($history, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Secret-', $json);
        $this->assertStringNotContainsString('$2y$', $json);
        $sheet = $history['layout']['value']['row']['value']['jspreadsheet']['value'];
        $row = array_search('pop3_pass', array_column($sheet['rows'], 'title'), true);
        $this->assertIsInt($row);
        $this->assertSame(['********', '********', '********'], $sheet['data'][$row]);
        $marked = [];
        foreach ($sheet['cells'] as $cell) {
            if ($cell['row'] === $row && !empty($cell['strong'])) {
                $marked[] = $cell['col'];
            }
        }
        $this->assertSame([2], $marked);
    }

    /**
     * Account encryption
     *
     * Checks that with the key of the configuration the passwords of an account are stored
     * encrypted, and that its form shows them to the user that can see the account.
     */
    public function test_account_encryption(): void
    {
        $this->configure('server', 'cryptkey', 'audit-key');
        foreach (['create', 'view|user'] as $perm) {
            $this->permission('alice', $perm, true, 'emails_accounts');
        }
        $insert = $this->api('alice', 'app/emails_accounts/insert', [
            'email_name' => 'Alice',
            'pop3_pass' => 'Secret-Pop3-8352',
            'smtp_pass' => 'Secret-Smtp-8352',
        ]);
        $this->assertSame('ok', $insert['status'] ?? null);
        $id = (int)$this->db->query('SELECT MAX(id) FROM app_emails_accounts')->fetchColumn();
        $query = $this->db->prepare('SELECT pop3_pass, smtp_pass FROM app_emails_accounts WHERE id = ?');
        $query->execute([$id]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        // The open cursor keeps a read lock in SQLite that blocks the writes of the API
        $query->closeCursor();
        foreach ($row as $field => $value) {
            $this->assertNotSame('', $value, $field);
            $this->assertStringNotContainsString('Secret-', $value, $field);
        }
        $view = $this->api('alice', "app/emails_accounts/view/$id");
        $this->assertSame('Secret-Pop3-8352', $view['data']['pop3_pass'] ?? null);
        $this->assertSame('Secret-Smtp-8352', $view['data']['smtp_pass'] ?? null);
    }

    /**
     * Send
     *
     * Stores an email with the given HTML body in the account.
     *
     * @account => the id of the account
     * @body    => the HTML body
     */
    private function send(int $account, string $body): void
    {
        // The message is built in the language of the browser.
        $token = $this->login('alice')['token'];
        $send = $this->instance->request('app/emails/sendmail', [
            'from' => $account,
            'to' => 'bob@example.com',
            'subject' => 'Audit',
            'body' => $body,
        ], $token, ['Accept-Language: en-US']);
        $this->assertSame('ok', $send['status'], json_encode($send));
    }

    /**
     * Email PDF local files
     *
     * Checks that the PDF of an email does not include the local files of the server
     * requested by its HTML.
     */
    public function test_email_pdf_local_files(): void
    {
        $account = $this->account();
        $dir = sys_get_temp_dir() . '/audit-emails-' . bin2hex(random_bytes(8));
        mkdir($dir);
        $secret = 'Local secret ' . bin2hex(random_bytes(4));
        file_put_contents("$dir/secret.txt", "$secret\n");
        // The body of an email is HTML of its author, so it can not load files of the server.
        $body = "<p>Visible body</p><iframe src=\"file://$dir/secret.txt\"></iframe>"
            . "<object data=\"file://$dir/secret.txt\" type=\"text/plain\"></object>"
            . "<embed src=\"file://$dir/secret.txt\">";
        try {
            $this->send($account, $body);
            $query = $this->db->prepare('SELECT id FROM app_emails WHERE account_id = ?');
            $query->execute([$account]);
            $id = (int)$query->fetchColumn();
            $query->closeCursor();
            $this->assertGreaterThan(0, $id);
            $pdf = $this->api('alice', "app/emails/view/download/$id");
            $bytes = base64_decode($pdf['data'], true);
            $this->assertStringStartsWith('%PDF-', $bytes);
            $text = audit_instance::command(['pdftotext', '-layout', '-', '-'], $bytes);
            $this->assertStringContainsString('Visible body', $text);
            $this->assertStringNotContainsString($secret, $text, 'The PDF of the email read a local file');
        } finally {
            array_map('unlink', glob("$dir/*"));
            rmdir($dir);
        }
    }

    /**
     * Remote images
     *
     * Checks that the remote images never reach the server, the link local addresses or the
     * private networks that are not allowed, and that an allowed host of the intranet is
     * reached without following redirections to the server.
     */
    public function test_remote_images(): void
    {
        $account = $this->account();
        // The server of the installation runs in its container, so the tiny server that
        // records the paths it receives runs in the same container, with its loopback
        $temp = $this->instance->configuration()['dirs']['tempdir'];
        $dir = "$temp/audit-images-" . bin2hex(random_bytes(8));
        mkdir($dir);
        $port = random_int(20000, 60000);
        file_put_contents("$dir/router.php", '<?php
            file_put_contents(__DIR__ . "/hits.txt", $_SERVER["REQUEST_URI"] . "\n", FILE_APPEND);
            if ($_SERVER["REQUEST_URI"] === "/redirect.png") {
                header("Location: http://127.0.0.1:' . $port . '/secret.png", true, 302);
                exit;
            }
            header("Content-Type: image/gif");
            echo base64_decode("R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7");');
        touch("$dir/hits.txt");
        $router = $this->instance->container_path("$dir/router.php");
        $this->instance->exec(['php', '-S', "0.0.0.0:$port", $router], true);
        $private = '';
        foreach (preg_split('/\s+/', trim($this->instance->exec(['hostname', '-I']))) as $addr) {
            $valid = filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_RES_RANGE);
            if ($valid && !filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE)) {
                $private = $addr;
                break;
            }
        }
        try {
            $ready = false;
            for ($i = 0; $i < 50 && !$ready; $i++) {
                try {
                    $this->instance->exec(['php', '-r', "exit(@fsockopen('127.0.0.1', $port) ? 0 : 1);"]);
                    $ready = true;
                } catch (RuntimeException) {
                    usleep(100000);
                }
            }
            // Without the server the images would never be recorded and the checks would pass
            $this->assertTrue($ready, 'Image server started');
            // The images of an email are urls of its sender, the server must not reach itself,
            // the link local addresses or the private networks that are not allowed.
            $images = [
                "http://127.0.0.1:$port/loopback.png",
                "http://localhost:$port/name.png",
                "http://[::ffff:127.0.0.1]:$port/mapped.png",
                'http://169.254.169.254/metadata.png',
            ];
            if ($private !== '') {
                $images[] = "http://$private:$port/private.png";
            }
            $this->send($account, implode('', array_map(fn($src) => "<img src=\"$src\">", $images)));
            $this->assertSame('', file_get_contents("$dir/hits.txt"));
            if ($private === '') {
                $this->markTestIncomplete('No private address to check the allowed hosts');
            }
            // An allowed host of the intranet is reached, but not the redirections to the server.
            $this->configure_hosts($private);
            $this->send($account, "<img src=\"http://$private:$port/allowed.png\">"
                . "<img src=\"http://$private:$port/redirect.png\">");
            $hits = file("$dir/hits.txt", FILE_IGNORE_NEW_LINES);
            $this->assertEqualsCanonicalizing(['/allowed.png', '/redirect.png'], $hits);
        } finally {
            $this->instance->exec(['pkill', '-f', "php -S 0.0.0.0:$port"]);
            array_map('unlink', glob("$dir/*"));
            rmdir($dir);
        }
    }

    /**
     * Configure hosts
     *
     * Sets the hosts allowed for the remote images in the private configuration.
     *
     * @hosts => the allowed hosts
     */
    private function configure_hosts(string $hosts): void
    {
        $path = $this->instance->configuration()['root'] . '/data/files/config.xml';
        $local = simplexml_load_file($path);
        $local->addChild('emails')->addChild('imageshosts', $hosts);
        $this->assertTrue($local->asXML($path));
    }
}

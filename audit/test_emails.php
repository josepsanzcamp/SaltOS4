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

require_once __DIR__ . '/lib/permission_profiles.php';

final class test_emails extends permission_profiles
{
    public function test_email_pdf_local_files(): void
    {
        foreach (['create', 'list|user', 'view|user'] as $perm) {
            $this->permission('alice', $perm, true, 'emails');
        }
        $query = $this->db->prepare("INSERT INTO app_emails_accounts (user_id, email_name, email_from,
            smtp_host, smtp_port) VALUES (?, 'Alice', 'alice@example.com', '127.0.0.1', '9')");
        $query->execute([$this->users['alice']]);
        $account = (int)$this->db->lastInsertId();
        $dir = sys_get_temp_dir() . '/audit-emails-' . bin2hex(random_bytes(8));
        mkdir($dir);
        $secret = 'Local secret ' . bin2hex(random_bytes(4));
        file_put_contents("$dir/secret.txt", "$secret\n");
        // The body of an email is HTML of its author, so it can not load files of the server.
        $body = "<p>Visible body</p><iframe src=\"file://$dir/secret.txt\"></iframe>"
            . "<object data=\"file://$dir/secret.txt\" type=\"text/plain\"></object>"
            . "<embed src=\"file://$dir/secret.txt\">";
        try {
            // The message is built in the language of the browser.
            $token = $this->login('alice')['token'];
            $send = $this->instance->request('app/emails/sendmail', [
                'from' => $account,
                'to' => 'bob@example.com',
                'subject' => 'Audit',
                'body' => $body,
            ], $token, ['Accept-Language: en-US']);
            $this->assertSame('ok', $send['status'], json_encode($send));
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
}

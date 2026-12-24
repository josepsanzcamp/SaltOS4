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
 * Audit certificates
 *
 * This test checks the certificates app with nicknames that contain shell syntax.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_certs extends permission_profiles
{
    /**
     * Certificate nickname
     *
     * Imports a certificate whose friendly name contains shell syntax and checks that it is
     * never run as a command.
     */
    public function test_certificate_nickname(): void
    {
        foreach (['create', 'list|all', 'view|all', 'delete|all'] as $perm) {
            $this->permission('alice', $perm, true, 'certs');
        }
        $dir = sys_get_temp_dir() . '/audit-certs-' . bin2hex(random_bytes(8));
        mkdir($dir);
        $marker = "$dir/marker";
        // The nickname comes from the friendly name of the uploaded file, so it is data of the user.
        $nick = "audit\"; touch $marker; echo \"";
        try {
            audit_instance::command([
                'openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '1', '-quiet',
                '-subj', '/CN=audit', '-keyout', "$dir/key.pem", '-out', "$dir/cert.pem",
            ]);
            audit_instance::command([
                'openssl', 'pkcs12', '-export', '-inkey', "$dir/key.pem", '-in', "$dir/cert.pem",
                '-name', $nick, '-passout', 'pass:secret', '-out', "$dir/cert.p12",
            ]);
            $data = file_get_contents("$dir/cert.p12");
            $file = $this->api('alice', 'upload/addfile', [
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
            $this->assertSame('', $file['error']);
            $data = ['certfile' => [$file], 'passfile' => 'secret'];
            $insert = $this->api('alice', 'app/certs/insert', $data);
            $this->assertSame('ok', $insert['status']);
            $view = $this->api('alice', 'app/certs/view/' . md5($nick));
            $this->assertSame($nick, $view['data']['name']);
            $this->assertStringContainsString('commonName: audit', $view['data']['subject']);
            $delete = $this->api('alice', 'app/certs/delete/' . md5($nick));
            $this->assertSame('ok', $delete['status']);
            $this->assertFileDoesNotExist($marker, 'The nickname ran as a shell command');
            $list = $this->api('alice', 'app/certs/list/data', ['page' => 0]);
            $this->assertSame([], $list['data'] ?? []);
        } finally {
            array_map('unlink', glob("$dir/*"));
            rmdir($dir);
        }
    }
}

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

/**
 * Tampered requests of authorized users must not change other records or identities.
 */
final class test_tampering extends permission_profiles
{
    private function mismatch(array $result, string $field, string $context): void
    {
        $this->assertSame('ko', $result['status'] ?? null, $context);
        $this->assertStringStartsWith('Fields mismatch: ', $result['text'] ?? '', $context);
        $this->assertStringContainsString($field, $result['text'], $context);
    }

    public function test_record_identity(): void
    {
        $id = $this->customers['alice'];
        $row = $this->db->prepare('SELECT * FROM app_customers WHERE id = ?');
        $row->execute([$id]);
        $before = $row->fetch(PDO::FETCH_ASSOC);
        $row->closeCursor();
        $update = $this->request('alice', "update/$id", ['id' => 9999, 'city' => 'Vic']);
        $this->mismatch($update, 'id', 'Update');
        $insert = $this->request('alice', 'insert', ['id' => 7777, 'name' => 'Forced']);
        $this->mismatch($insert, 'id', 'Insert');
        $query = $this->db->prepare('SELECT COUNT(*) FROM app_customers WHERE id IN (?, 7777, 9999)');
        $query->execute([$id]);
        $this->assertSame(1, $query->fetchColumn());
        $query->closeCursor();
        $row->execute([$id]);
        $this->assertSame($before, $row->fetch(PDO::FETCH_ASSOC));
        $row->closeCursor();
        $this->assertSame(4, $this->db->query('SELECT COUNT(*) FROM app_customers')->fetchColumn());
        $this->assertSame('alice', $this->request('alice', "view/$id")['data']['name']);
    }

    public function test_subtable_link(): void
    {
        foreach (['sales_a', 'sales_b'] as $group) {
            foreach (['create', 'view|group', 'edit|user'] as $perm) {
                $this->permission($group, $perm, true, 'quotes');
            }
        }
        $company = $this->create_company();
        $own = $this->create_document('quotes', 'alice', $company, 'AliceLine');
        $other = $this->create_document('quotes', 'carol', $company, 'CarolLine');
        $lines = $this->db->query('SELECT id, quote_id, description FROM app_quotes_lines ORDER BY id')
            ->fetchAll(PDO::FETCH_ASSOC);
        $line = (int)$lines[0]['id'];
        $this->assertSame($own, (int)$lines[0]['quote_id']);

        // The line of the own quote can not be moved to the quote of another team.
        $route = "app/quotes/update/$own";
        $moved = ['id' => $line, 'quote_id' => $other, 'description' => 'Injected'];
        $this->mismatch($this->api('alice', $route, ['lines' => [$moved]]), 'quote_id', 'Move line');
        $added = ['quote_id' => $other, 'description' => 'Injected'];
        $this->mismatch($this->api('alice', $route, ['lines' => [$added]]), 'quote_id', 'Add line');
        $this->mismatch($this->api('alice', 'app/quotes/insert', [
            'company_id' => $company,
            'customer_id' => $this->customers['alice'],
            'lines' => [['id' => $line, 'description' => 'Injected']],
        ]), 'id', 'Insert with line id');
        $this->assertSame($lines, $this->db->query('SELECT id, quote_id, description
            FROM app_quotes_lines ORDER BY id')->fetchAll(PDO::FETCH_ASSOC));
        $this->assertSame(2, $this->db->query('SELECT COUNT(*) FROM app_quotes')->fetchColumn());
        $text = $this->document_text('quotes', 'carol', $other);
        $this->check_document($text, ['CarolLine'], ['Injected', 'AliceLine']);
    }

    public function test_unknown_attachment(): void
    {
        $id = $this->customers['alice'];
        $text = "Keep this attachment\n";
        $file = $this->upload_text($id, 'keep.txt', $text);
        $this->assertSame('ok', $this->request('alice', "update/$id", ['addfiles' => [$file]])['status']);
        $root = $this->instance->configuration()['root'];
        $stored = "$root/data/files/customers/" . $file['file'];
        $this->assertFileExists($stored);

        // An attachment of another record or a missing one is ignored.
        $other = $this->request('carol', 'view/' . $this->customers['carol']);
        $this->assertSame('carol', $other['data']['name']);
        $result = $this->request('alice', "update/$id", ['delfiles' => [999999]]);
        $this->assertSame('ok', $result['status']);
        clearstatcache();
        $this->assertDirectoryExists("$root/data/files/customers");
        $this->assertSame($text, file_get_contents($stored));
        $this->assertSame(['.', '..'], scandir("$root/data/trash"));
        $view = $this->request('bob', "view/$id");
        $files = $view['data#1']['allfiles']['data'];
        $this->assertSame(['keep.txt'], array_column($files, 'name'));
        $download = $this->request('bob', 'view/download/' . $files[0]['id']);
        $this->assertSame($text, base64_decode($download['data'], true));
    }
}

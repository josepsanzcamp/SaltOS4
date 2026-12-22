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
 * Audit files
 *
 * This test checks the attachments and the notes of a customer.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_files extends permission_profiles
{
    /**
     * Customer attachments and notes
     *
     * Removes one of two attachments and replaces a note, and checks the stored files and
     * notes.
     */
    public function test_customer_attachments_and_notes(): void
    {
        $id = $this->customers['alice'];
        $text = "Revisió del pressupost\nSegona línia\n";
        $update = $this->request('alice', "update/$id", [
            'addfiles' => [
                $this->upload_text($id, 'draft.txt', "Draft\n"),
                $this->upload_text($id, 'review.txt', $text),
            ],
            'addnotes' => 'Review pending',
        ]);
        $this->assertSame('ok', $update['status']);
        $view = $this->request('bob', "view/$id");
        $files = $view['data#1']['allfiles']['data'];
        $notes = $view['data#2']['allnotes']['data'];
        $this->assertCount(2, $files);
        $this->assertSame(['Review pending'], array_column($notes, 'note'));
        $ids = array_column($files, 'id', 'name');
        $this->assertEqualsCanonicalizing(['draft.txt', 'review.txt'], array_keys($ids));
        $this->assertNotSame($ids['draft.txt'], $ids['review.txt']);

        $update = $this->request('alice', "update/$id", [
            'delfiles' => basename($ids['draft.txt']),
            'delnotes' => basename($notes[0]['id']),
            'addnotes' => 'Review complete',
        ]);
        $this->assertSame('ok', $update['status']);
        $view = $this->request('bob', "view/$id");
        $files = $view['data#1']['allfiles']['data'];
        $notes = $view['data#2']['allnotes']['data'];
        $this->assertSame(['Review complete'], array_column($notes, 'note'));
        $this->assertSame(['review.txt'], array_column($files, 'name'));
        $this->assertSame($ids['review.txt'], $files[0]['id']);
        $download = $this->request('bob', 'view/download/' . $files[0]['id']);
        $this->assertSame($text, base64_decode($download['data'], true));

        foreach (['files' => $files, 'notes' => $notes] as $table => $rows) {
            $query = $this->db->prepare("SELECT id FROM app_customers_$table WHERE reg_id = ?");
            $query->execute([$id]);
            $stored = $query->fetchAll(PDO::FETCH_COLUMN);
            $this->assertCount(1, $stored);
            $this->assertSame("$id/" . $stored[0], $rows[0]['id']);
        }
    }
}

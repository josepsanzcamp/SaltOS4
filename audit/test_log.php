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
 * Audit log
 *
 * This test checks the authors of the versions, the access log, the entries of the lists and
 * the downloads of the attachments.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_log extends permission_profiles
{
    /**
     * Events
     *
     * Returns the entries of the access log of the customer.
     *
     * @id => the id of the customer
     */
    private function events(int $id): array
    {
        $query = $this->db->prepare('SELECT user_id, log, datetime, extra_id
            FROM app_customers_log WHERE reg_id = ? ORDER BY id');
        $query->execute([$id]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Customer history
     *
     * Checks the authors of the versions of a customer, that remain available after its
     * deletion.
     */
    public function test_customer_history(): void
    {
        $insert = $this->request('alice', 'insert', ['name' => 'Trace', 'code' => 'TRACE']);
        $this->assertSame('ok', $insert['status']);
        $id = (int)$insert['created_id'];
        $view = $this->request('bob', "view/$id");
        $this->assertSame('Trace', $view['data']['name']);
        $update = $this->request('alice', "update/$id", ['city' => 'Girona']);
        $this->assertSame('ok', $update['status']);
        $delete = $this->request('eva', "delete/$id");
        $this->assertSame('ok', $delete['status']);

        // The access history must remain available after deletion.
        $events = $this->events($id);
        $this->assertSame(['insert', 'view', 'update', 'delete'], array_column($events, 'log'));
        $this->assertSame([
            $this->users['alice'], $this->users['bob'], $this->users['alice'], $this->users['eva'],
        ], array_map('intval', array_column($events, 'user_id')));
        foreach ($events as $event) {
            $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $event['datetime']);
        }
    }

    /**
     * Customer access log
     *
     * Checks the entries of the access log for the list, the views and the changes.
     */
    public function test_customer_access_log(): void
    {
        $id = $this->customers['alice'];
        $this->visible('bob', ['alice', 'bob']);
        $query = $this->db->prepare("SELECT reg_ids FROM app_customers_log
            WHERE user_id = ? AND log = 'list'");
        $query->execute([$this->users['bob']]);
        $lists = $query->fetchAll(PDO::FETCH_COLUMN);
        $this->assertCount(1, $lists);
        $this->assertEqualsCanonicalizing(
            [$id, $this->customers['bob']],
            array_map('intval', explode(',', $lists[0]))
        );

        $route = "view/log/$id";
        $this->denied($this->request('bob', $route), 'No information permission');
        $this->permission('sales_a', 'info', true);
        $this->permission('sales_b', 'info', true);
        $this->denied($this->request('carol', $route), 'Other group log');
        $history = $this->request('bob', $route);
        $this->assertArrayHasKey('layout', $history);
        $rows = $history['layout']['value']['row']['value']['jspreadsheet']['value']['data'];
        $this->assertSame(['alice', 'bob', 'bob', 'bob'], array_column($rows, 'user'));
        $this->assertSame(['insert', 'list', 'view', 'log'], array_column($rows, 'log'));
        $this->assertSame($lists[0], $rows[1]['reg_ids']);
        $events = $this->events($id);
        $this->assertSame(['insert', 'view', 'log'], array_column($events, 'log'));
        $this->assertSame($this->users['bob'], (int)$events[2]['user_id']);
    }

    /**
     * Attachment download
     *
     * Checks the entry of the access log of the download of an attachment.
     */
    public function test_attachment_download(): void
    {
        $id = $this->customers['alice'];
        $other = $this->upload_text($id, 'draft.txt', "Draft\n");
        $file = $this->upload_text($id, 'receipt.txt', "Receipt\n");
        $update = $this->request('alice', "update/$id", ['addfiles' => [$other, $file]]);
        $this->assertSame('ok', $update['status']);
        $view = $this->request('bob', "view/$id");
        $paths = array_column($view['data#1']['allfiles']['data'], 'id', 'name');
        // Choose a file whose ID differs from the customer ID.
        $this->assertCount(2, $paths);
        $receipt = (int)basename($paths['receipt.txt']) !== $id;
        $path = $paths[$receipt ? 'receipt.txt' : 'draft.txt'];
        $download = $this->request('bob', "view/download/$path");
        $this->assertSame($receipt ? "Receipt\n" : "Draft\n", base64_decode($download['data'], true));
        $events = $this->events($id);
        $this->assertSame(['insert', 'update', 'view', 'download'], array_column($events, 'log'));
        $this->assertSame($this->users['bob'], (int)$events[3]['user_id']);
        $this->assertSame($path, "$id/" . $events[3]['extra_id']);
    }
}

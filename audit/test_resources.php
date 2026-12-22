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
 * Audit resources
 *
 * This test checks the notes, the attachments, the permission of the history and the PDF of
 * the meetings.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_resources extends permission_profiles
{
    /**
     * Customer resources
     *
     * Checks the notes and the attachments of a customer, the history needs the visibility
     * of the record and its own permission.
     */
    public function test_customer_resources(): void
    {
        $id = $this->customers['alice'];
        $text = "Customer document\n";
        $file = $this->upload_text($id, 'example.txt', $text);
        $update = $this->request('alice', "update/$id", [
            'name' => 'Alice revised',
            'code' => 'ALICE',
            'addnotes' => 'Customer note',
            'addfiles' => [$file],
        ]);
        $this->assertSame('ok', $update['status']);
        $view = $this->request('bob', "view/$id");
        $this->assertSame('Customer note', $view['data#2']['allnotes']['data'][0]['note']);
        $attachment = $view['data#1']['allfiles']['data'][0];
        $this->assertSame('example.txt', $attachment['name']);
        $download = 'view/download/' . $attachment['id'];
        $result = $this->request('bob', $download);
        $this->assertSame(base64_encode($text), $result['data']);
        $this->denied($this->request('carol', "view/$id"), 'Other group details');
        $this->denied($this->request('carol', $download), 'Other group attachment');

        // History needs both record visibility and the separate information permission.
        $route = "view/version/$id";
        $this->denied($this->request('bob', $route), 'No history permission');
        $this->permission('sales_a', 'info', true);
        $this->permission('sales_b', 'info', true);
        $history = $this->request('bob', $route);
        $this->assertArrayHasKey('layout', $history);
        $this->assertStringContainsString('Alice revised', json_encode($history));
        $this->denied($this->request('carol', $route), 'Other group history');
    }

    /**
     * Meeting PDF
     *
     * Checks the PDF of a meeting with the standard PDF action of the CRM.
     */
    public function test_meeting_pdf(): void
    {
        // Customers has no PDF template. Meetings uses the standard CRM PDF action.
        $this->permission('sales_a', 'create', true, 'meetings');
        $this->permission('sales_a', 'view|group', true, 'meetings');
        $this->permission('sales_b', 'view|group', true, 'meetings');
        $meeting = $this->api('alice', 'app/meetings/insert', [
            'title' => 'Team review',
            'location' => 'Office',
            'customer_id' => $this->customers['alice'],
            'start_time' => '2026-12-20 09:00:00',
            'end_time' => '2026-12-20 10:00:00',
        ]);
        $this->assertSame('ok', $meeting['status']);
        $route = 'app/meetings/view/download/' . $meeting['created_id'];
        $pdf = $this->api('bob', $route);
        $this->assertSame('application/pdf', $pdf['type']);
        $this->assertStringStartsWith('%PDF-', base64_decode($pdf['data'], true));
        $this->denied($this->api('carol', $route), 'Other group PDF');
    }
}

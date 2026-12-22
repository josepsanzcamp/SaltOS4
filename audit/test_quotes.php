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
 * Audit quotes
 *
 * This test checks the isolation of the quotes, the lists of ids, the revisions, the lines
 * and the issuing company.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_quotes extends permission_profiles
{
    /**
     * Quote visibility
     *
     * Checks that each team only reads its own quotes and their PDF.
     */
    public function test_quote_visibility(): void
    {
        foreach (['sales_a', 'sales_b'] as $group) {
            foreach (['create', 'list|group', 'view|group'] as $perm) {
                $this->permission($group, $perm, true, 'quotes');
            }
        }
        $this->permission('supervisors', 'list|all', true, 'quotes');
        $company = $this->create_company();
        $first = $this->create_document('quotes', 'alice', $company, 'Installation');
        $second = $this->create_document('quotes', 'carol', $company, 'Maintenance');
        $this->assertNotSame($first, $second);
        foreach (['bob' => [$first], 'david' => [$second], 'eva' => [$first, $second]] as $user => $ids) {
            $list = $this->api($user, 'app/quotes/list/data', ['page' => 0]);
            $this->assertEqualsCanonicalizing($ids, array_map('intval', array_column($list['data'], 'id')));
        }
        foreach ([['bob', $first, $second], ['david', $second, $first]] as [$user, $own, $other]) {
            $view = $this->api($user, "app/quotes/view/$own");
            $this->assertSame($own, (int)$view['data']['id']);
            $this->denied($this->api($user, "app/quotes/view/$other"), 'Other team quote');
            $this->denied($this->api($user, "app/quotes/view/download/$other"), 'Other team PDF');
        }
    }

    /**
     * Quote id list
     *
     * Checks that a PDF of a list of ids is denied when any id is not allowed.
     */
    public function test_quote_id_list(): void
    {
        foreach (['sales_a', 'sales_b'] as $group) {
            foreach (['create', 'view|group'] as $perm) {
                $this->permission($group, $perm, true, 'quotes');
            }
        }
        $this->permission('supervisors', 'view|all', true, 'quotes');
        $company = $this->create_company();
        $own = $this->create_document('quotes', 'alice', $company, 'Installation');
        $other = $this->create_document('quotes', 'carol', $company, 'Maintenance');
        // A list of ids builds one PDF with all of them, so every id must be allowed.
        foreach (['download', 'viewpdf'] as $subaction) {
            foreach (["$own,$other", "$other,$own"] as $ids) {
                $response = $this->api('bob', "app/quotes/view/$subaction/$ids");
                $this->denied($response, "Bob $subaction $ids");
            }
        }
        $this->check_document($this->document_text('quotes', 'bob', $own), ['Installation'], ['Maintenance']);
        $pdf = $this->api('eva', "app/quotes/view/download/$own,$other");
        $bytes = base64_decode($pdf['data'], true);
        $text = audit_instance::command(['pdftotext', '-layout', '-', '-'], $bytes);
        $this->check_document($text, ['Installation', 'Maintenance'], []);
    }

    /**
     * Quote revision
     *
     * Checks that the revisions of a quote keep the isolation of the original.
     */
    public function test_quote_revision(): void
    {
        foreach (['create', 'view|group', 'edit|user'] as $perm) {
            $this->permission('sales_a', $perm, true, 'quotes');
        }
        $this->permission('sales_b', 'create', true, 'quotes');
        $this->permission('sales_b', 'view|group', true, 'quotes');
        $company = $this->create_company();
        $id = $this->create_document('quotes', 'alice', $company, 'Installation');
        $other = $this->create_document('quotes', 'carol', $company, 'Calibration');
        $other_view = $this->api('david', "app/quotes/view/$other")['data'];
        $this->assertNotEmpty($other_view['code']);
        $foreign = ['carol', 'Street-8352-' . $this->customers['carol'], 'Calibration', $other_view['code']];
        $view = $this->api('bob', "app/quotes/view/$id")['data'];
        $this->assertSame($this->customers['alice'], (int)$view['customer_id']);
        $this->assertSame(121.0, (float)$view['total']);
        $this->assertNotEmpty($view['code']);
        $original = $this->document_text('quotes', 'bob', $id);
        $this->assertMatchesRegularExpression('/\b121(?:[.,]00)?\b/', $original);
        $own = ['alice', 'Street-8352-' . $this->customers['alice'], 'Audit Company', $view['code']];
        $this->check_document($original, [...$own, 'Installation'], $foreign);
        $second = $this->document_text('quotes', 'david', $other);
        $this->check_document($second, $foreign, ['alice', 'Installation', $view['code']]);

        $update = $this->api('alice', "app/quotes/update/$id", [
            'code' => $view['code'],
            'lines' => [['Maintenance', '3', '50', '0', '21', '', '150']],
            'taxes' => [['Tax', 'IVA', '150', '31.5']],
            'totals' => [[150, 31.5, 0, 181.5]],
        ]);
        $this->assertSame('ok', $update['status']);
        $latest = $this->api('bob', "app/quotes/view/$id")['data'];
        $this->assertSame($view['code'], $latest['code']);
        $this->assertSame(150.0, (float)$latest['subtotal']);
        $this->assertSame(31.5, (float)$latest['tax']);
        $this->assertSame(181.5, (float)$latest['total']);
        $revised = $this->document_text('quotes', 'bob', $id);
        $this->assertMatchesRegularExpression('/\b181[.,]50?\b/', $revised);
        $this->check_document($revised, [...$own, 'Maintenance'], [...$foreign, 'Installation']);
        $second = $this->document_text('quotes', 'david', $other);
        $this->check_document($second, $foreign, ['alice', 'Installation', 'Maintenance', $view['code']]);
    }

    /**
     * Quote lines
     *
     * Checks the lines of the quotes with the permissions of their document.
     */
    public function test_quote_lines(): void
    {
        $this->document_lines('quotes');
    }

    /**
     * Quote without company
     *
     * Checks that a quote without issuing company is rejected.
     */
    public function test_quote_without_company(): void
    {
        $this->missing_company('quotes');
    }
}

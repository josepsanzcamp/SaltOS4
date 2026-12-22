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
 * Audit invoices
 *
 * This test checks the isolation of the proformas, the lines of the invoices and the issuing
 * company.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_invoices extends permission_profiles
{
    /**
     * Proforma isolation
     *
     * Checks that each team only reads its own proformas and that each download only
     * contains one document.
     */
    public function test_proforma_isolation(): void
    {
        foreach (['sales_a', 'sales_b'] as $group) {
            foreach (['create', 'view|group'] as $perm) {
                $this->permission($group, $perm, true, 'invoices');
            }
        }
        $this->permission('supervisors', 'view|all', true, 'invoices');
        $company = $this->create_company();
        $first = $this->create_document('invoices', 'alice', $company, 'DeliveryNorth');
        $second = $this->create_document('invoices', 'carol', $company, 'DeliverySouth');
        $documents = [];
        foreach ([['bob', $first, $second, 'alice'], ['david', $second, $first, 'carol']] as $case) {
            [$reader, $id, $other, $owner] = $case;
            $view = $this->api($reader, "app/invoices/view/$id")['data'];
            $this->assertSame($this->customers[$owner], (int)$view['customer_id']);
            $this->assertNotEmpty($view['proforma_code']);
            $documents[$id] = [$owner, 'Street-8352-' . $this->customers[$owner], $view['proforma_code']];
            $this->denied($this->api($reader, "app/invoices/view/$other"), 'Other team proforma');
            $this->denied($this->api($reader, "app/invoices/view/download/$other"), 'Other team PDF');
        }
        $documents[$first][] = 'DeliveryNorth';
        $documents[$second][] = 'DeliverySouth';

        // A supervisor can read both documents. Each download must still contain only one.
        $downloads = [
            ['bob', $first], ['david', $second],
            ['eva', $first], ['eva', $second], ['eva', $first],
        ];
        foreach ($downloads as [$user, $id]) {
            $other = $id === $first ? $second : $first;
            $text = $this->document_text('invoices', $user, $id);
            $this->check_document($text, $documents[$id], $documents[$other]);
        }
    }

    /**
     * Invoice lines
     *
     * Checks the lines of the invoices with the permissions of their document.
     */
    public function test_invoice_lines(): void
    {
        $this->document_lines('invoices');
    }

    /**
     * Proforma without company
     *
     * Checks that a proforma without issuing company is rejected.
     */
    public function test_proforma_without_company(): void
    {
        $this->missing_company('invoices');
    }
}

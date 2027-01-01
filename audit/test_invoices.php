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
 * Audit invoices
 *
 * This test checks the isolation of the proformas and of the charts, the lines of the invoices
 * and the issuing company.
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
     * Widget isolation
     *
     * Checks that the charts of the invoices only summarize the invoices that the user can
     * list, each team only finds the names of its own customers and a user with the
     * widgets but without the list of the invoices finds none.
     */
    public function test_widget_isolation(): void
    {
        foreach (['sales_a', 'sales_b'] as $group) {
            foreach (['create', 'list|group', 'view|group', 'edit|user', 'widget'] as $perm) {
                $this->permission($group, $perm, true, 'invoices');
            }
        }
        $this->permission('readonly', 'widget', true, 'invoices');
        $company = $this->create_company();
        foreach (['alice', 'carol'] as $owner) {
            $id = $this->create_document('invoices', $owner, $company, 'Widget');
            $close = $this->api($owner, "app/invoices/update/$id", ['is_closed' => 1]);
            $this->assertSame('ok', $close['status'] ?? null, "Invoice of $owner closed");
        }
        $widgets = [
            'invoice_total_by_day', 'invoice_avg_by_day', 'top5_customers_by_total',
            'invoice_paid_vs_pending', 'invoice_avg_days_to_pay', 'invoice_open_vs_closed',
        ];
        $cases = [
            'bob' => [['alice'], ['carol']],
            'david' => [['carol'], ['alice']],
            'frank' => [[], ['alice', 'carol']],
        ];
        foreach ($cases as $reader => [$found, $missing]) {
            $top5 = $this->api($reader, 'app/invoices/widget/top5_customers_by_total');
            $labels = $top5['layout']['echarts']['value']['data']['xAxis']['data'] ?? null;
            $this->assertSame($found, $labels, "Top customers of $reader");
            foreach ($widgets as $widget) {
                $json = json_encode($this->api($reader, "app/invoices/widget/$widget"), JSON_THROW_ON_ERROR);
                $this->assertStringNotContainsString('"error"', $json, "$widget of $reader");
                foreach ($missing as $name) {
                    $this->assertStringNotContainsString("\"$name\"", $json, "$widget of $reader");
                }
            }
        }
    }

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

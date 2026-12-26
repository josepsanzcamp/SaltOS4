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
 * Audit references
 *
 * This test checks the select fields of the YAML apps that point to the records of other
 * apps, as the customer of a workorder or a meeting and the invoice of a workorder, and the
 * isolation and the PDF of the workorders.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_references extends permission_profiles
{
    /**
     * Grant
     *
     * Grants to both sales teams the permissions of the workorders, the meetings and the
     * invoices, with the visibility of the group and the edition of the own records.
     */
    private function grant(): void
    {
        foreach (['sales_a', 'sales_b'] as $group) {
            foreach (['workorders', 'meetings', 'invoices'] as $app) {
                foreach (['create', 'list|group', 'view|group', 'edit|user'] as $perm) {
                    $this->permission($group, $perm, true, $app);
                }
            }
        }
    }

    /**
     * Options
     *
     * Returns the values of the options of a select field of the create screen of an app,
     * without the empty option.
     *
     * @user  => the name of the profile
     * @app   => the code of the app
     * @field => the id of the select field
     */
    private function options(string $user, string $app, string $field): array
    {
        $layout = $this->api($user, "app/$app/create/cache");
        $this->assertArrayHasKey('layout', $layout, "$user $app create");
        $stack = [$layout['layout']];
        while ($stack) {
            $node = array_pop($stack);
            if (($node['#attr']['id'] ?? null) === $field && isset($node['value']['rows'])) {
                $values = array_map('intval', array_column($node['value']['rows'], 'value'));
                return array_values(array_diff($values, [0]));
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    $stack[] = $child;
                }
            }
        }
        $this->fail("Select $field not found in $app");
    }

    /**
     * Select options
     *
     * Checks that the selects of the customers and the invoices only offer the records that
     * the user can list: alice gets the customers and the invoices of her team.
     */
    public function test_select_options(): void
    {
        $this->grant();
        $company = $this->create_company();
        $invoices = [
            'alice' => $this->create_document('invoices', 'alice', $company, 'ItemNorth'),
            'carol' => $this->create_document('invoices', 'carol', $company, 'ItemSouth'),
        ];
        $customers = [$this->customers['alice'], $this->customers['bob']];
        $cases = [
            ['workorders', 'client_id', $customers],
            ['meetings', 'customer_id', $customers],
            ['workorders', 'invoice_id', [$invoices['alice']]],
        ];
        foreach ($cases as [$app, $field, $expected]) {
            $options = $this->options('alice', $app, $field);
            $this->assertEqualsCanonicalizing($expected, $options, "alice $app $field");
        }
    }

    /**
     * Foreign references
     *
     * Checks that a user can not point a workorder or a meeting to a customer or an invoice of
     * another team, neither when creating nor when editing, and that nothing changes.
     */
    public function test_foreign_references(): void
    {
        $this->grant();
        $company = $this->create_company();
        $invoice = $this->create_document('invoices', 'carol', $company, 'ItemSouth');
        $own = $this->customers['alice'];
        $foreign = $this->customers['carol'];
        $workorder = ['description' => 'Repair', 'hours' => 1, 'client_id' => $own];
        $meeting = [
            'title' => 'Team review',
            'customer_id' => $own,
            'start_time' => '2026-12-20 09:00:00',
            'end_time' => '2026-12-20 10:00:00',
        ];
        $cases = [
            ['workorders', $workorder, ['client_id' => $foreign]],
            ['workorders', $workorder, ['invoice_id' => $invoice]],
            ['meetings', $meeting, ['customer_id' => $foreign]],
        ];
        foreach ($cases as [$app, $data, $change]) {
            $field = array_key_first($change);
            $count = (int)$this->db->query("SELECT COUNT(*) FROM app_$app")->fetchColumn();
            $insert = $this->api('alice', "app/$app/insert", [...$data, ...$change]);
            $this->assertNotSame('ok', $insert['status'] ?? null, "$app insert $field");
            $this->assertSame($count, (int)$this->db->query("SELECT COUNT(*) FROM app_$app")->fetchColumn());

            // The own record keeps its reference after a rejected update.
            $insert = $this->api('alice', "app/$app/insert", $data);
            $this->assertSame('ok', $insert['status'], "$app insert own");
            $id = (int)$insert['created_id'];
            $update = $this->api('alice', "app/$app/update/$id", $change);
            $this->assertNotSame('ok', $update['status'] ?? null, "$app update $field");
            $stored = $this->db->query("SELECT $field FROM app_$app WHERE id = $id")->fetchColumn();
            $this->assertNotEquals($change[$field], $stored, "$app $field unchanged");
        }
    }

    /**
     * Workorder isolation
     *
     * Checks that each team only reads its own workorders and that each PDF only contains the
     * data of one workorder.
     */
    public function test_workorder_isolation(): void
    {
        $this->grant();
        $this->permission('supervisors', 'view|all', true, 'workorders');
        $ids = [];
        foreach (['alice' => 'RepairNorth', 'carol' => 'RepairSouth'] as $user => $text) {
            $insert = $this->api($user, 'app/workorders/insert', [
                'description' => $text,
                'hours' => 1,
                'client_id' => $this->customers[$user],
            ]);
            $this->assertSame('ok', $insert['status'], "$user insert");
            $ids[$user] = (int)$insert['created_id'];
        }
        $documents = [
            $ids['alice'] => ['alice', 'RepairNorth'],
            $ids['carol'] => ['carol', 'RepairSouth'],
        ];
        foreach ([['bob', 'alice', 'carol'], ['david', 'carol', 'alice']] as [$reader, $owner, $other]) {
            $list = $this->api($reader, 'app/workorders/list/data', ['page' => 0]);
            $this->assertSame([$ids[$owner]], array_map('intval', array_column($list['data'], 'id')));
            $view = $this->api($reader, "app/workorders/view/{$ids[$owner]}")['data'];
            $this->assertSame($this->customers[$owner], (int)$view['client_id']);
            $route = "app/workorders/view/{$ids[$other]}";
            $this->denied($this->api($reader, $route), 'Other team workorder');
            $route = "app/workorders/view/download/{$ids[$other]}";
            $this->denied($this->api($reader, $route), 'Other team PDF');
        }

        // A supervisor can read both workorders. Each download must still contain only one.
        $downloads = [
            ['bob', $ids['alice']], ['david', $ids['carol']],
            ['eva', $ids['alice']], ['eva', $ids['carol']],
        ];
        foreach ($downloads as [$user, $id]) {
            $other = $id === $ids['alice'] ? $ids['carol'] : $ids['alice'];
            $text = $this->document_text('workorders', $user, $id);
            $this->check_document($text, $documents[$id], $documents[$other]);
        }
    }
}

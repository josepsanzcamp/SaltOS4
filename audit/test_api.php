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
 * Audit API
 *
 * This test checks the lifecycle of a customer through the HTTP API, the writes that must be
 * rejected and the search with pagination of the list.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_api extends permission_profiles
{
    /**
     * Stored customer
     *
     * Returns the row of the customer stored in the database.
     *
     * @id => the id of the customer
     */
    private function stored_customer(int $id): array
    {
        $query = $this->db->prepare('SELECT * FROM app_customers WHERE id = ?');
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Check customer
     *
     * Checks that the stored customer contains the given values.
     *
     * @id     => the id of the customer
     * @fields => the expected values of the fields
     */
    private function check_customer(int $id, array $fields): void
    {
        $view = $this->request('bob', "view/$id");
        $this->assertSame($id, (int)$view['data']['id']);
        $stored = $this->stored_customer($id);
        foreach ($fields as $key => $value) {
            $this->assertSame($value, $view['data'][$key], "Customer view: $key");
            $this->assertSame($value, $stored[$key], "Customer database: $key");
        }
    }

    /**
     * Customer lifecycle
     *
     * Creates, reads, updates partially and deletes a customer, the partial update must
     * leave the other fields intact.
     */
    public function test_customer_lifecycle(): void
    {
        $data = [
            'name' => "L'Àngel & Fills",
            'code' => 'A00123',
            'active' => 1,
            'city' => 'Mataró',
            'zip' => '08001',
            'notes' => "Primera línia\nSegona línia amb \"cometes\" i 25 €",
        ];
        $insert = $this->request('alice', 'insert', $data);
        $this->assertSame('ok', $insert['status']);
        $id = (int)$insert['created_id'];
        $this->assertGreaterThan(0, $id);
        $this->check_customer($id, $data);

        // A partial update must leave the other fields intact.
        $changes = ['city' => 'Girona', 'active' => 0];
        $update = $this->request('alice', "update/$id", $changes);
        $this->assertSame('ok', $update['status']);
        $this->assertSame($id, (int)$update['updated_id']);
        $this->check_customer($id, $changes + $data);

        $delete = $this->request('eva', "delete/$id");
        $this->assertSame('ok', $delete['status']);
        $this->assertSame($id, (int)$delete['deleted_id']);
        $query = $this->db->prepare('SELECT COUNT(*) FROM app_customers WHERE id = ?');
        $query->execute([$id]);
        $this->assertSame(0, $query->fetchColumn());
        $query->closeCursor();
        $this->visible('alice', ['alice', 'bob']);
    }

    /**
     * Rejected writes
     *
     * Checks that the writes with unknown fields or without permission are rejected
     * entirely, without changing the stored data.
     */
    public function test_rejected_writes(): void
    {
        $id = $this->customers['alice'];
        $before = $this->stored_customer($id);
        $versions = "SELECT COUNT(*) FROM app_customers_version WHERE reg_id = $id";
        $count = $this->db->query($versions)->fetchColumn();
        foreach (['insert', "update/$id"] as $action) {
            $empty = $this->request('alice', $action);
            $this->assertSame('ko', $empty['status']);
            $this->assertSame('Data not found', $empty['text']);

            // Mixing a real field and an unknown field must reject the entire change.
            $data = ['name' => 'Not saved', 'unknown_field' => 'Unexpected'];
            $result = $this->request('alice', $action, $data);
            $this->assertSame('ko', $result['status']);
            $this->assertSame('Fields mismatch: unknown_field', $result['text']);
            $this->assertSame(4, $this->db->query('SELECT COUNT(*) FROM app_customers')->fetchColumn());
            $this->assertSame($before, $this->stored_customer($id));
            $this->assertSame($count, $this->db->query($versions)->fetchColumn());
        }
    }

    /**
     * Search and pagination
     *
     * Checks that the search and the pages of the list only return the visible customers, in
     * a stable order.
     */
    public function test_search_and_pagination(): void
    {
        // The default list returns 25 rows. Both groups have matching customers.
        $ids = [];
        foreach (range(1, 26) as $number) {
            // Keep the expected sort independent of insertion order.
            $code = sprintf('A%02d', ($number * 7) % 26);
            $data = ['active' => 1, 'name' => "Montseny $number", 'code' => $code];
            $row = $this->request('alice', 'insert', $data);
            $this->assertSame('ok', $row['status']);
            $ids[$code] = (int)$row['created_id'];
        }
        $other = $this->request('carol', 'insert', ['active' => 1, 'name' => 'Montseny Sud', 'code' => 'B1']);
        $this->assertSame('ok', $other['status']);

        ksort($ids);
        $ids = array_values($ids);
        $filter = ['search' => 'Montseny', 'order' => 'code ASC'];
        foreach ([0, 1, 2] as $page) {
            $list = $this->request('bob', 'list/data', ['page' => $page] + $filter);
            $actual = array_map('intval', array_column($list['data'], 'id'));
            $this->assertSame(array_slice($ids, $page * 25, 25), $actual, "Page $page");
            if (!$page) {
                $this->assertSame('code ASC', $list['order']);
                $this->assertMatchesRegularExpression('/\b26$/', $list['footer']);
            }
        }
        $list = $this->request('david', 'list/data', $filter);
        $this->assertSame(['Montseny Sud'], array_column($list['data'], 'name'));
        $filter['order'] = 'code DESC';
        $list = $this->request('bob', 'list/data', $filter);
        $actual = array_map('intval', array_column($list['data'], 'id'));
        $this->assertSame(array_slice(array_reverse($ids), 0, 25), $actual);
    }
}

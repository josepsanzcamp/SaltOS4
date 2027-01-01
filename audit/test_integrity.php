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
 * Audit integrity
 *
 * This test checks the versions of the customers, their ownership and the quotes that block
 * a deletion.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_integrity extends permission_profiles
{
    /**
     * Rows
     *
     * Returns the rows of the query for the id.
     *
     * @sql => the query
     * @id  => the id used by the query
     */
    private function rows(string $sql, int $id): array
    {
        $query = $this->db->prepare($sql);
        $query->execute([$id]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Customer versions
     *
     * Checks the versions, the hash chain and the owner of a customer after its changes.
     */
    public function test_customer_versions(): void
    {
        $this->permission('sales_a', 'info', true);
        $insert = $this->request('alice', 'insert', [
            'name' => 'Delta', 'code' => 'DELTA', 'city' => 'Girona',
        ]);
        $this->assertSame('ok', $insert['status']);
        $id = (int)$insert['created_id'];
        $control = 'SELECT * FROM app_customers_control WHERE id = ?';
        $owner = $this->rows($control, $id);
        $this->assertCount(1, $owner);
        $this->assertSame($this->users['alice'], (int)$owner[0]['user_id']);
        $this->assertSame($this->groups['sales_a'], (int)$owner[0]['group_id']);

        $versions = 'SELECT * FROM app_customers_version WHERE reg_id = ? AND ver_id != -1 ORDER BY ver_id';
        $cache = 'SELECT hash FROM app_customers_version WHERE reg_id = ? AND ver_id = -1';
        $previous = [];
        $steps = [
            ['alice', []],
            ['eva', ['city' => 'Vic']],
            ['alice', ['name' => 'Delta Nord']],
        ];
        foreach ($steps as $step => [$user, $changes]) {
            if ($changes) {
                $update = $this->request($user, "update/$id", $changes);
                $this->assertSame('ok', $update['status']);
            }
            $current = $this->rows($versions, $id);
            $this->assertCount($step + 1, $current);
            $this->assertSame($previous, array_slice($current, 0, $step));
            $this->assertSame($step + 1, (int)$current[$step]['ver_id']);
            $this->assertSame($this->users[$user], (int)$current[$step]['user_id']);
            $last = [['hash' => $current[$step]['hash']]];
            $this->assertSame($last, $this->rows($cache, $id), 'Cache of the last state');
            $this->assertSame($owner, $this->rows($control, $id));
            $view = $this->request('bob', "view/$id");
            $stored = $this->rows('SELECT name, city FROM app_customers WHERE id = ?', $id);
            $this->assertSame($stored[0]['name'], $view['data']['name']);
            $this->assertSame($stored[0]['city'], $view['data']['city']);
            $previous = $current;
        }

        $history = $this->request('bob', "view/version/$id");
        $sheet = $history['layout']['value']['row']['value']['jspreadsheet']['value'];
        $fields = array_combine(array_column($sheet['rows'], 'title'), $sheet['data']);
        $this->assertSame(['Delta', 'Delta', 'Delta Nord'], $fields['name']);
        $this->assertSame(['Girona', 'Vic', 'Vic'], $fields['city']);
        $this->assertSame($fields['name'][2], $view['data']['name']);
        $this->assertSame($fields['city'][2], $view['data']['city']);
    }

    /**
     * Customer dependencies
     *
     * Checks that a customer with quotes can not be deleted and keeps its notes and
     * attachments.
     */
    public function test_customer_dependencies(): void
    {
        $this->permission('supervisors', 'create', true, 'quotes');
        $this->permission('supervisors', 'delete|all', true, 'quotes');
        $id = $this->customers['alice'];
        $file = $this->upload_text($id, 'terms.txt', "Terms\n");
        $update = $this->request('alice', "update/$id", [
            'addnotes' => 'Customer terms', 'addfiles' => [$file],
        ]);
        $this->assertSame('ok', $update['status']);
        $quote = $this->api('eva', 'app/quotes/insert', [
            'company_id' => $this->create_company(),
            'customer_id' => $id,
            'customer_name' => 'alice',
        ]);
        $this->assertSame('ok', $quote['status'] ?? null, json_encode($quote));
        $quote_id = (int)$quote['created_id'];
        $link = 'SELECT customer_id FROM app_quotes WHERE id = ?';
        $this->assertSame($id, (int)$this->rows($link, $quote_id)[0]['customer_id']);

        $queries = [
            'SELECT * FROM app_customers WHERE id = ?',
            'SELECT * FROM app_customers_control WHERE id = ?',
            'SELECT * FROM app_customers_notes WHERE reg_id = ?',
            'SELECT * FROM app_customers_files WHERE reg_id = ?',
        ];
        $before = [];
        foreach ($queries as $sql) {
            $before[$sql] = $this->rows($sql, $id);
            $this->assertCount(1, $before[$sql], $sql);
        }
        $versions = 'SELECT * FROM app_customers_version WHERE reg_id = ? AND ver_id != -1 ORDER BY ver_id';
        $history = $this->rows($versions, $id);
        $this->assertCount(2, $history);
        $blocked = $this->request('eva', "delete/$id");
        $this->assertSame('ko', $blocked['status']);
        $this->assertStringContainsString('Data used by others apps', $blocked['text']);
        foreach ($before as $sql => $rows) {
            $this->assertSame($rows, $this->rows($sql, $id), $sql);
        }
        $this->assertSame($history, $this->rows($versions, $id));
        $this->assertSame($id, (int)$this->rows($link, $quote_id)[0]['customer_id']);
        $view = $this->request('bob', "view/$id");
        $path = $view['data#1']['allfiles']['data'][0]['id'];
        $download = $this->request('bob', "view/download/$path");
        $this->assertSame("Terms\n", base64_decode($download['data'], true));

        $this->assertSame('ok', $this->api('eva', "app/quotes/delete/$quote_id")['status']);
        $this->assertSame([], $this->rows($link, $quote_id));
        $this->assertSame('ok', $this->request('eva', "delete/$id")['status']);
        foreach ($queries as $sql) {
            $this->assertSame([], $this->rows($sql, $id), $sql);
        }
        $this->assertSame($history, $this->rows($versions, $id));
        $trash = $this->rows("SELECT name FROM tbl_trash WHERE reg_id = ?
            AND app_id = (SELECT id FROM tbl_apps WHERE code = 'customers')", $id);
        $this->assertSame([['name' => 'terms.txt']], $trash);
    }
}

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
 * Audit profiles
 *
 * This test checks the visibility, the row actions, the inserts, the updates and the deletes
 * of each profile.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_profiles extends permission_profiles
{
    /**
     * Profile permissions
     *
     * Checks the rows and the actions of each profile, the same rows are used by the Jest
     * tests of the tables.
     */
    public function test_profile_permissions(): void
    {
        $this->visible('eva', ['alice', 'bob', 'carol', 'david']);
        $this->visible('frank', ['alice', 'bob', 'carol', 'david']);
        $this->visible('grace', []);

        // The Material table tests consume the very same rows in Jest.
        $file = __DIR__ . '/files/customer_actions.json';
        $expected = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $id = $this->customers['alice'];
        foreach ($expected as $name => $actions) {
            $list = $this->request($name, 'list/data', ['page' => 0]);
            $rows = array_column($list['data'], 'actions', 'id');
            $this->assertSame($actions, $rows[$id], "$name actions on Alice's customer");
        }

        foreach (['frank', 'grace'] as $name) {
            $result = $this->request($name, 'insert', ['name' => 'New customer', 'code' => 'NEW']);
            $this->denied($result, "$name insert");
            $this->assertSame(4, $this->db->query('SELECT COUNT(*) FROM app_customers')->fetchColumn());
        }
        $result = $this->request('eva', 'insert', ['name' => 'New customer', 'code' => 'NEW']);
        $this->assertSame('ok', $result['status']);
        $this->assertSame(5, $this->db->query('SELECT COUNT(*) FROM app_customers')->fetchColumn());

        $query = $this->db->prepare('SELECT name FROM app_customers WHERE id = ?');
        foreach (['bob', 'carol', 'hugo', 'frank', 'grace'] as $name) {
            $result = $this->request($name, "update/$id", ['name' => 'Updated', 'code' => 'ALICE']);
            $this->denied($result, "$name update");
            $query->execute([$id]);
            $this->assertSame('alice', $query->fetchColumn(), "$name update");
            $query->closeCursor();
        }
        foreach (['alice', 'eva'] as $name) {
            $result = $this->request($name, "update/$id", ['name' => "By $name", 'code' => 'ALICE']);
            $this->assertSame('ok', $result['status'], "$name update");
            $query->execute([$id]);
            $this->assertSame("By $name", $query->fetchColumn());
            $query->closeCursor();
        }
        foreach (['alice', 'bob', 'carol', 'hugo', 'frank', 'grace'] as $name) {
            $this->denied($this->request($name, "delete/$id"), "$name delete");
            $query->execute([$id]);
            $this->assertSame('By eva', $query->fetchColumn(), "$name delete");
            $query->closeCursor();
        }
        $result = $this->request('eva', "delete/$id");
        $this->assertSame('ok', $result['status']);
        $query->execute([$id]);
        $this->assertFalse($query->fetchColumn());
    }
}

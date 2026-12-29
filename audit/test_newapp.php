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
 * Audit new app
 *
 * This test checks the auditcase YAML fixture, a new app with team visibility and owner
 * history.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_newapp extends permission_profiles
{
    /**
     * Create cases
     *
     * Grants the permissions of the fixture to the teams and creates one case for alice and
     * one for carol, returns their ids.
     */
    private function create_cases(): array
    {
        $ids = [];
        foreach (['sales_a' => 'alice', 'sales_b' => 'carol'] as $group => $user) {
            foreach (['create', 'list|group', 'view|group', 'edit|user', 'delete|user'] as $perm) {
                $this->permission($group, $perm, true, 'auditcase');
            }
            $result = $this->api($user, 'app/auditcase/insert', [
                'name' => "Case $user", 'description' => "Details $user",
            ]);
            $this->assertSame('ok', $result['status']);
            $ids[$user] = (int)$result['created_id'];
        }
        $this->assertNotSame($ids['alice'], $ids['carol']);
        return $ids;
    }

    /**
     * Team visibility
     *
     * Checks that each team only sees its own cases.
     */
    public function test_team_visibility(): void
    {
        $ids = $this->create_cases();
        $route = 'app/auditcase/list/data';
        $this->denied($this->api('grace', $route), 'No app permissions');
        foreach (['bob' => 'alice', 'david' => 'carol'] as $reader => $owner) {
            $list = $this->api($reader, $route, ['page' => 0]);
            $this->assertSame([$ids[$owner]], array_map('intval', array_column($list['data'], 'id')));
            foreach ($ids as $author => $id) {
                $view = $this->api($reader, "app/auditcase/view/$id");
                if ($author === $owner) {
                    $this->assertSame("Details $owner", $view['data']['description']);
                } else {
                    $this->denied($view, "$reader outside team");
                }
            }
        }
    }

    /**
     * Owner history
     *
     * Checks the owner and the history of the cases.
     */
    public function test_owner_history(): void
    {
        $id = $this->create_cases()['alice'];
        $update = "app/auditcase/update/$id";
        $delete = "app/auditcase/delete/$id";
        foreach (['bob', 'carol'] as $user) {
            $this->denied($this->api($user, $update, ['name' => 'Rejected']), "$user edit");
            $this->denied($this->api($user, $delete), "$user delete");
        }
        $view = $this->api('alice', "app/auditcase/view/$id");
        $this->assertSame('Case alice', $view['data']['name']);
        $this->assertSame('ok', $this->api('alice', $update, ['name' => 'Revised'])['status']);
        $view = $this->api('bob', "app/auditcase/view/$id");
        $this->assertSame('Revised', $view['data']['name']);
        $this->assertSame('Details alice', $view['data']['description']);

        $owner = $this->db->prepare('SELECT user_id, group_id FROM app_auditcase_control WHERE id = ?');
        $owner->execute([$id]);
        $this->assertSame([$this->users['alice'], $this->groups['sales_a']], $owner->fetch(PDO::FETCH_NUM));
        $owner->closeCursor();
        $versions = $this->db->prepare('SELECT user_id FROM app_auditcase_version
            WHERE reg_id = ? AND ver_id != -1 ORDER BY ver_id');
        $versions->execute([$id]);
        $this->assertSame(array_fill(0, 2, $this->users['alice']), $versions->fetchAll(PDO::FETCH_COLUMN));
        $this->assertSame('ok', $this->api('alice', $delete)['status']);
        $remaining = $this->db->query("SELECT COUNT(*) FROM app_auditcase WHERE id = $id");
        $this->assertSame(0, (int)$remaining->fetchColumn());
        $remaining->closeCursor();
        $history = $this->db->prepare('SELECT log, user_id FROM app_auditcase_log
            WHERE reg_id = ? ORDER BY id');
        $history->execute([$id]);
        $rows = $history->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(['insert', 'view', 'update', 'view', 'delete'], array_column($rows, 'log'));
        $alice = $this->users['alice'];
        $authors = [$alice, $alice, $alice, $this->users['bob'], $alice];
        $this->assertSame($authors, array_column($rows, 'user_id'));
    }
}

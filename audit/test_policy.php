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
 * Audit policy
 *
 * This test checks the individual readers, the denials over the grants, the revocation and
 * the changes of membership.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_policy extends permission_profiles
{
    /**
     * Individual reader
     *
     * Checks that a reader only sees its own records, not the records of its group.
     */
    public function test_individual_reader(): void
    {
        // Assign one existing record without giving the reader permission to create.
        $id = $this->customers['alice'];
        $this->db->prepare('UPDATE app_customers_control SET user_id = ? WHERE id = ?')
            ->execute([$this->users['iris'], $id]);
        // A second record belongs to the reader's group but not to the reader.
        $this->db->prepare('UPDATE app_customers_control SET group_id = ? WHERE id = ?')
            ->execute([$this->groups['individual'], $this->customers['bob']]);
        $this->visible('iris', ['alice']);
        $data = ['name' => 'Other', 'code' => 'OTHER'];
        $this->denied($this->request('iris', 'insert', $data), 'Reader insert');
        $this->denied($this->request('iris', "update/$id", $data), 'Reader update');
        $this->denied($this->request('iris', "delete/$id"), 'Reader delete');
        $this->assertSame(4, $this->db->query('SELECT COUNT(*) FROM app_customers')->fetchColumn());
        $this->visible('iris', ['alice']);
    }

    /**
     * Conflicts and revocation
     *
     * Checks that a denial of a user or a group wins over a grant, and that removing the
     * denials restores the access, using the same open sessions.
     */
    public function test_conflicts_and_revocation(): void
    {
        // Reuse the same HTTP sessions throughout the permission changes.
        $this->visible('alice', ['alice', 'bob']);
        $this->visible('grace', []);
        foreach (['list', 'view'] as $action) {
            $this->permission('alice', "$action|group", false);
            $this->permission('grace', "$action|all", true);
        }
        $this->visible('alice', []);
        $this->visible('bob', ['alice', 'bob']);
        $this->visible('grace', ['alice', 'bob', 'carol', 'david']);
        foreach (['list', 'view'] as $action) {
            $this->permission('restricted', "$action|all", false);
        }
        $this->visible('grace', []);
        $this->db->prepare('DELETE FROM tbl_users_apps_perms WHERE user_id = ?')
            ->execute([$this->users['alice']]);
        $this->visible('alice', ['alice', 'bob']);
    }

    /**
     * Membership changes
     *
     * Checks that the changes of the groups of a user, from the user or from the group,
     * apply to the open sessions.
     */
    public function test_membership_changes(): void
    {
        $this->visible('hugo', ['alice', 'bob', 'carol', 'david']);
        $this->db->prepare("UPDATE tbl_users SET groups_id = '' WHERE id = ?")
            ->execute([$this->users['hugo']]);
        $this->visible('hugo', ['alice', 'bob']);
        // Secondary membership can also be assigned from the group.
        $this->db->prepare('UPDATE tbl_groups SET users_id = ? WHERE id = ?')
            ->execute([$this->users['hugo'], $this->groups['sales_b']]);
        $this->visible('hugo', ['alice', 'bob', 'carol', 'david']);
        $this->db->prepare('UPDATE tbl_groups SET active = 0 WHERE id = ?')
            ->execute([$this->groups['sales_b']]);
        $this->visible('hugo', ['alice', 'bob']);
        $this->db->prepare('UPDATE tbl_users SET active = 0 WHERE id = ?')
            ->execute([$this->users['hugo']]);
        $this->assertSame('ko', $this->login('hugo')['status']);
    }
}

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

require_once __DIR__ . '/lib/permission_profiles.php';

final class test_sharing extends permission_profiles
{
    public function test_customer_sharing(): void
    {
        // Grant Alice the user scope in addition to the group scope inherited from Sales A.
        $this->permission('alice', 'list|user', true);
        $this->permission('alice', 'view|user', true);
        $this->visible('alice', ['alice', 'bob']);

        $sql = 'UPDATE app_customers_control SET users_id = ?, groups_id = ? WHERE id = ?';
        $share = $this->db->prepare($sql);
        $share->execute([$this->users['alice'], '', $this->customers['carol']]);
        $share->execute(['', $this->groups['sales_a'], $this->customers['david']]);
        $this->visible('alice', ['alice', 'bob', 'carol', 'david']);
        $this->visible('bob', ['alice', 'bob', 'david']);

        $share->execute(['', '', $this->customers['carol']]);
        $share->execute(['', '', $this->customers['david']]);
        $this->visible('alice', ['alice', 'bob']);
        $this->visible('bob', ['alice', 'bob']);
    }
}

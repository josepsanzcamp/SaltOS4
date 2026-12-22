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
 * Audit groups
 *
 * This test checks the visibility of the customers of the teams, including a user with a
 * secondary group.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_groups extends permission_profiles
{
    /**
     * Group visibility
     *
     * Checks that each user sees the customers of its groups.
     */
    public function test_group_visibility(): void
    {
        $this->visible('alice', ['alice', 'bob']);
        $this->visible('bob', ['alice', 'bob']);
        $this->visible('carol', ['carol', 'david']);
        $this->visible('david', ['carol', 'david']);
        $this->visible('hugo', ['alice', 'bob', 'carol', 'david']);
    }
}

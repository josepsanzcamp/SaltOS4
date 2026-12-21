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

final class test_denials extends permission_profiles
{
    public function test_actions_without_permissions(): void
    {
        $apps = $this->db->query('SELECT code FROM tbl_apps WHERE active = 1 ORDER BY code')
            ->fetchAll(PDO::FETCH_COLUMN);
        $routes = $this->instance->routes($apps);
        $this->assertGreaterThan(50, count($routes));
        $allowed = [];
        foreach ($routes as $route) {
            // grace belongs to a group without any permission, with and without the id of a record
            foreach (['', '/1'] as $suffix) {
                $result = $this->api('grace', $route . $suffix, ['id' => 1]);
                $text = $result['error']['text'] ?? '';
                if ($text !== 'Permission denied' && !str_ends_with($text, 'not found')) {
                    $allowed[] = $route . $suffix;
                }
            }
        }
        // Only the apps with allow: 1 in their manifest answer to every user: the dashboard, the
        // profile of the own user and the demo screen of the tester, without data of other apps
        sort($allowed);
        $this->assertSame([
            'app/dashboard/config',
            'app/dashboard/main',
            'app/tester/main',
            'app/widgets/profile',
            'app/widgets/widget/profile',
        ], $allowed);
    }
}

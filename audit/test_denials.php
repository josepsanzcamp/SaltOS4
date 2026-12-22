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
 * Audit denials
 *
 * This test checks that every action of every app denies a user without permissions.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_denials extends permission_profiles
{
    /**
     * Actions without permissions
     *
     * Requests every route of every app, with and without the id of a record, as a user of a
     * group without permissions, only the apps open to every user can answer.
     */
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
        // Only the apps with allow: 1 in their manifest answer to every user: the dashboard and
        // the profile of the own user, without data of other apps
        sort($allowed);
        $this->assertSame([
            'app/dashboard/config',
            'app/dashboard/main',
            'app/widgets/profile',
            'app/widgets/widget/profile',
        ], $allowed);
    }

    /**
     * Help of every app
     *
     * Gives to a user the permissions that the setup gives to the admin of a new installation,
     * and requests the help of every app with a screen, the apps that show the Help item of the
     * navbar must declare the help permission in their manifest.
     */
    public function test_help_of_every_app(): void
    {
        $this->db->prepare('INSERT INTO tbl_users_apps_perms (user_id, app_id, perm_id, allow, deny)
            SELECT ?, app_id, perm_id, 1, 0 FROM tbl_apps_perms WHERE allow = 0 AND deny = 0')
            ->execute([$this->users['iris']]);
        // The login and the widgets have no navbar with the Help item
        $apps = $this->db->query("SELECT DISTINCT a.code FROM tbl_apps a
            JOIN tbl_apps_perms ap ON ap.app_id = a.id JOIN tbl_perms p ON p.id = ap.perm_id
            WHERE a.active = 1 AND p.code = 'main' AND a.code NOT IN ('login', 'widgets')
            ORDER BY a.code")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('tester', $apps);
        $denied = [];
        foreach ($apps as $app) {
            $result = $this->api('iris', "app/widgets/help/$app");
            if (!isset($result['layout'])) {
                $denied[] = $app . ': ' . ($result['error']['text'] ?? 'no layout');
            }
        }
        $this->assertSame([], $denied);
    }
}

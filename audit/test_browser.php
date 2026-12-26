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
 * Audit browser
 *
 * This test drives a real browser against the temporary installation, it checks the shared
 * browser between users, the names and the data with markup shown as text, the content
 * security policy, the offline edits and the expiration of the session.
 */
require_once __DIR__ . '/lib/permission_profiles.php';

/**
 * Main class of this audit test
 *
 * The class uses the reference dataset of the permission profiles.
 */
final class test_browser extends permission_profiles
{
    /**
     * Shared browser
     *
     * Logs in several users in the same browser and checks that each one only sees its own
     * customers and buttons online, with the API unavailable, offline and after the logout.
     */
    public function test_shared_browser(): void
    {
        $this->permission('sales_a', 'main', true);
        $this->permission('sales_b', 'main', true);
        $profiles = [];
        foreach (['alice', 'carol'] as $name) {
            $profiles[$name] = ['user' => "test_$name", 'password' => $this->password];
        }
        $sessions = $this->instance->browser($profiles);
        $this->assertCount(2, $sessions);
        foreach (['alice' => ['alice', 'bob'], 'carol' => ['carol', 'david']] as $name => $expected) {
            $session = $sessions[$name];
            $this->assertSame($this->users[$name], $session['id']);
            $this->assertTrue($session['logout']);
            foreach (['online', 'unavailable', 'offline'] as $mode) {
                $this->assertEqualsCanonicalizing($expected, $session[$mode]['names'], "$name $mode data");
                $this->assertEqualsCanonicalizing($expected, $session[$mode]['visible'], "$name $mode UI");
                foreach ($expected as $customer) {
                    $actions = ['view' => true, 'edit' => $customer === $name, 'delete' => false];
                    $context = "$name $mode on $customer";
                    $this->assertSame($actions, $session[$mode]['permissions'][$customer], "$context API");
                    $this->assertSame($actions, $session[$mode]['buttons'][$customer], "$context UI");
                }
            }
        }
    }

    /**
     * Attachment name
     *
     * Checks that the name of an attachment with markup is shown as text in its viewer and
     * in the files table of the edit screen.
     */
    public function test_attachment_name(): void
    {
        $this->permission('sales_a', 'main', true);
        $id = $this->customers['alice'];
        $name = '<img src=x onerror="window.__audit_xss=1">.txt';
        $upload = $this->upload_text($id, $name, "Draft\n");
        $update = $this->request('alice', "update/$id", ['addfiles' => [$upload]]);
        $this->assertSame('ok', $update['status']);
        $file = $this->request('alice', "view/$id")['data#1']['allfiles']['data'][0];
        $this->assertSame($name, $file['name']);
        $route = "app/customers/view/viewpdf/{$file['id']}";
        $this->assertSame($name, $this->request('alice', "view/viewpdf/{$file['id']}")['title']['value']);
        $result = $this->instance->browser([
            'alice' => [
                'user' => 'test_alice',
                'password' => $this->password,
                'visit' => ['route' => $route, 'text' => $name],
            ],
        ]);
        $this->assertSame(['xss' => false, 'shown' => true], $result);
        // The edit screen paints the files with their own actions, as the delete button
        $result = $this->instance->browser([
            'alice' => [
                'user' => 'test_alice',
                'password' => $this->password,
                'visit' => ['route' => "app/customers/edit/$id", 'text' => $name],
            ],
        ]);
        $this->assertSame(['xss' => false, 'shown' => true], $result);
    }

    /**
     * Stored markup
     *
     * Checks that the markup stored by a visitor without session in the login and the browser
     * of a failed attempt, and by a user in the name of a customer, is shown as text in the
     * screens of the logins log and of the customers.
     */
    public function test_stored_markup(): void
    {
        $mark = '<img src=x onerror="window.__audit_xss=1">';
        $credentials = ['user' => "$mark login", 'pass' => 'wrong'];
        $this->instance->request('auth/login', $credentials, '', ["User-Agent: $mark agent"]);
        $query = 'SELECT id, login, user_agent FROM tbl_users_logins ORDER BY id DESC';
        $attempt = $this->db->query($query)->fetch(PDO::FETCH_ASSOC);
        $this->assertSame(["$mark login", "$mark agent"], [$attempt['login'], $attempt['user_agent']]);
        // The browser case logs in by the list of customers, the same user checks both apps
        foreach (['main', 'list|all', 'view|all'] as $perm) {
            $this->permission('sales_a', $perm, true, 'loginslog');
        }
        $this->permission('sales_a', 'main', true);
        $id = $this->customers['alice'];
        $this->assertSame('ok', $this->request('alice', "update/$id", ['name' => "$mark name"])['status']);
        $visits = [
            ['alice', 'app/loginslog', "$mark login"],
            ['alice', "app/loginslog/view/{$attempt['id']}", "$mark agent"],
            ['alice', 'app/customers', "$mark name"],
            ['alice', "app/customers/view/$id", "$mark name"],
            ['alice', "app/customers/edit/$id", "$mark name"],
        ];
        foreach ($visits as [$user, $route, $text]) {
            $result = $this->instance->browser([
                $user => [
                    'user' => "test_$user",
                    'password' => $this->password,
                    'visit' => ['route' => $route, 'text' => $text],
                ],
            ]);
            $this->assertSame(['xss' => false, 'shown' => true], $result, $route);
        }
    }

    /**
     * Widgets text
     *
     * Checks that the widgets paint as text the data that contains markup, and that the
     * frames of the emails are sandboxed.
     */
    public function test_widgets_text(): void
    {
        $this->permission('sales_a', 'main', true);
        $result = $this->instance->browser([
            'alice' => [
                'user' => 'test_alice',
                'password' => $this->password,
                'widgets' => true,
            ],
        ]);
        $this->assertSame([
            'frame' => [
                'sandbox' => 'allow-same-origin allow-popups allow-popups-to-escape-sandbox',
                'height' => true,
                'target' => '_blank',
                'focus' => true,
                'keys' => 1,
            ],
            'xss' => false,
            'images' => 0,
            'links' => 0,
            'shown' => [
                'table' => [4, 1],
                'nodata' => 1,
                'footer' => 1,
                'list' => 3,
                'select' => 2,
                'datalist' => 1,
                'jstree' => 2,
                'raw' => 1,
                'modal' => 2,
                'offcanvas' => 2,
                'toast' => 3,
                'button' => [1, 2],
                'checkbox' => [1, 3],
                'input' => [1, 5],
                'textarea' => [2, 4],
                'password' => [1, 7],
                'alert' => [2, 0],
                'dropdown' => [2, 3],
                'image' => [0, 2],
                'drawer' => [3, 3],
                'topbar' => [2, 0],
                'echarts' => 2,
            ],
        ], $result);
    }

    /**
     * Content security policy
     *
     * Checks that the app and the widgets that load libraries run without violations of its
     * policy, and that the requests and the images to other origins, the injected scripts and
     * the injected event handlers are blocked.
     */
    public function test_content_security_policy(): void
    {
        $this->permission('sales_a', 'main', true);
        $result = $this->instance->browser([
            'alice' => [
                'user' => 'test_alice',
                'password' => $this->password,
                'csp' => true,
            ],
        ]);
        $this->assertSame([
            'policy' => true,
            'during' => [],
            'blocked' => ['connect-src', 'img-src', 'script-src-attr', 'script-src-elem'],
            'executed' => false,
        ], array_diff_key($result, ['loaded' => true]));
        // The widgets loaded their libraries as files
        $this->assertGreaterThan(15, $result['loaded']);
    }

    /**
     * Offline update
     *
     * Edits a customer offline and checks that the change is sent when the browser is online
     * again.
     */
    public function test_offline_update(): void
    {
        $this->permission('sales_a', 'main', true);
        $id = $this->customers['alice'];
        $city = 'Vic';
        $result = $this->instance->browser([
            'alice' => [
                'user' => 'test_alice',
                'password' => $this->password,
                'edit' => ['id' => $id, 'city' => $city],
            ],
        ]);
        $this->assertSame('queue', $result['source']);
        $this->assertSame($result['pending'], $result['retained'], 'Cancel logout preserves the queue');
        $this->assertSame($this->users['alice'], $result['user']);
        $this->assertSame(0, $result['before']);
        $this->assertSame(1, $result['after']);
        $view = $this->request('bob', "view/$id");
        $this->assertSame($city, $view['data']['city']);
        $query = $this->db->prepare("SELECT user_id FROM app_customers_log
            WHERE reg_id = ? AND log = 'update'");
        $query->execute([$id]);
        $this->assertSame([$this->users['alice']], array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN)));
        $this->assertSame(1, $result['pending'], 'Only the customer edit should be queued');
    }

    /**
     * Discard offline update
     *
     * Edits a customer offline, discards the change at the logout and checks that it never
     * reaches the API, even when another user logs in.
     */
    public function test_discard_offline_update(): void
    {
        $this->permission('sales_a', 'main', true);
        $this->permission('sales_b', 'main', true);
        $id = $this->customers['alice'];
        $query = $this->db->prepare('SELECT * FROM app_customers WHERE id = ?');
        $query->execute([$id]);
        $before = $query->fetch(PDO::FETCH_ASSOC);
        $query->closeCursor();
        $result = $this->instance->browser([
            'alice' => [
                'user' => 'test_alice',
                'password' => $this->password,
                'edit' => ['id' => $id, 'city' => 'Vic', 'discard' => true],
            ],
            'carol' => ['user' => 'test_carol', 'password' => $this->password],
        ]);
        $this->assertSame('queue', $result['source']);
        $this->assertGreaterThan(0, $result['pending']);
        $this->assertSame(0, $result['retained'], 'Confirming logout clears the previous queue');
        $this->assertSame($this->users['carol'], $result['user']);
        $this->assertEqualsCanonicalizing(['carol', 'david'], $result['next']['names']);
        $this->assertEqualsCanonicalizing(['carol', 'david'], $result['next']['visible']);
        $this->assertSame(0, $result['after']);
        $query->execute([$id]);
        $this->assertSame($before, $query->fetch(PDO::FETCH_ASSOC));
    }

    /**
     * Session expiration
     *
     * Expires the session in the database and checks that the reload clears the session in
     * the browser.
     */
    public function test_session_expiration(): void
    {
        $this->permission('sales_a', 'main', true);
        $result = $this->instance->browser([
            'alice' => ['user' => 'test_alice', 'password' => $this->password, 'expire' => true],
        ], function () {
            $query = $this->db->prepare("UPDATE tbl_users_tokens SET expires_at = '2000-01-01 00:00:00'
                WHERE user_id = ? AND active = 1");
            $query->execute([$this->users['alice']]);
            $this->assertSame(1, $query->rowCount());
        });
        $this->assertEqualsCanonicalizing(['alice', 'bob'], $result['online']['visible']);
        $this->assertSame('ko', $result['status']);
        $this->assertTrue($result['cleared']);
    }
}

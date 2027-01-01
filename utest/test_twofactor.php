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
 * Test twofactor
 *
 * This test performs some tests to validate the correctness
 * of the two-factor authentication functions
 */

/**
 * Importing namespaces
 */
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Loading helper function
 *
 * This file contains the needed function used by the unit tests
 */
require_once 'lib/utestlib.php';
require_once 'php/lib/auth.php';
require_once 'php/lib/twofactor.php';
require_once 'apps/users/php/users.php';

/**
 * Main class of this unit test
 */
final class test_twofactor extends TestCase
{
    #[testdox('twofactor library')]
    /**
     * twofactor library test
     *
     * This test validates the base32 encoding, the codes with the test vectors of the
     * RFC 6238 (the SHA1 secret 12345678901234567890, truncated to six digits), the window
     * and the replay protection of the verify function, and the enroll data
     */
    public function test_library(): void
    {
        $secret = __twofactor_base32_encode('12345678901234567890');
        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $secret);
        $this->assertSame('12345678901234567890', __twofactor_base32_decode($secret));
        $this->assertSame('12345678901234567890', __twofactor_base32_decode(strtolower($secret)));
        $spaced = implode(' ', str_split($secret, 4));
        $this->assertSame('12345678901234567890', __twofactor_base32_decode($spaced));
        $this->assertSame('', __twofactor_base32_decode(''));
        $this->assertSame('', __twofactor_base32_decode('ABC1'));

        $vectors = [
            59 => '287082',
            1111111109 => '081804',
            1111111111 => '050471',
            1234567890 => '005924',
            2000000000 => '279037',
            20000000000 => '353130',
        ];
        foreach ($vectors as $time => $code) {
            $this->assertSame($code, twofactor_code($secret, $time));
        }

        // The previous, the current and the next period are accepted, the others not
        $time = 1111111111;
        $counter = intdiv($time, 30);
        $this->assertSame($counter, twofactor_verify($secret, '050471', 0, $time));
        $this->assertSame($counter, twofactor_verify($secret, '050 471', 0, $time));
        $prev = twofactor_code($secret, $time - 30);
        $next = twofactor_code($secret, $time + 30);
        $this->assertSame($counter - 1, twofactor_verify($secret, $prev, 0, $time));
        $this->assertSame($counter + 1, twofactor_verify($secret, $next, 0, $time));
        $this->assertFalse(twofactor_verify($secret, twofactor_code($secret, $time - 60), 0, $time));
        $this->assertFalse(twofactor_verify($secret, twofactor_code($secret, $time + 60), 0, $time));

        // A period used before can not be used again
        $this->assertFalse(twofactor_verify($secret, '050471', $counter, $time));
        $this->assertSame($counter + 1, twofactor_verify($secret, $next, $counter, $time));

        // Wrong formats
        $this->assertFalse(twofactor_verify($secret, '', 0, $time));
        $this->assertFalse(twofactor_verify($secret, '05047', 0, $time));
        $this->assertFalse(twofactor_verify($secret, 'abcdef', 0, $time));
        $this->assertFalse(twofactor_verify('', '050471', 0, $time));

        // Secrets
        $secret2 = twofactor_secret();
        $this->assertTrue(twofactor_valid_secret($secret2));
        $this->assertSame(20, strlen(__twofactor_base32_decode($secret2)));
        $this->assertNotSame($secret2, twofactor_secret());
        $this->assertFalse(twofactor_valid_secret(''));
        $this->assertFalse(twofactor_valid_secret(null));
        $this->assertFalse(twofactor_valid_secret(strtolower($secret2)));
        $this->assertFalse(twofactor_valid_secret(substr($secret2, 1)));

        // The uri and the enroll data
        $uri = twofactor_uri('admin', $secret2);
        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString(':admin?', $uri);
        $this->assertStringContainsString("secret=$secret2", $uri);
        $this->assertStringContainsString('digits=6', $uri);
        $this->assertStringContainsString('period=30', $uri);

        $enroll = twofactor_enroll('admin', $secret2);
        $this->assertSame($secret2, $enroll['secret']);
        $this->assertStringStartsWith('data:image/png;base64,', $enroll['qrcode']);
        $png = base64_decode(substr($enroll['qrcode'], 22), true);
        $this->assertStringStartsWith('PNG image data', get_mime($png));

        $enroll = twofactor_enroll('admin', 'nada');
        $this->assertTrue(twofactor_valid_secret($enroll['secret']));
    }

    #[testdox('twofactor workflow')]
    /**
     * twofactor workflow test
     *
     * This test creates a user with an expired password and the two-factor authentication
     * enabled, as the administrators do, and follows the whole workflow using the HTTP
     * actions: the renew of the password, the registration of the secret, the logins with
     * the code, the replay of a code and the actions of the profile
     */
    public function test_workflow(): void
    {
        $user = get_data('server/user');
        set_data('server/user', 'admin');

        $result = insert_user([
            'active' => 1,
            'group_id' => 1,
            'login' => 'twofactor',
            'name' => 'twofactor user',
            'description' => 'twofactor user',
            'start' => '00:00:00',
            'end' => '23:59:59',
            'days' => '1111111',
            'newpass' => 'asd123ASD.',
            'renewpass' => 'asd123ASD.',
            'expirepass' => 1,
            'twofactor' => 1,
        ]);
        $this->assertSame('ok', $result['status']);
        $user_id = $result['created_id'];
        $this->assertSame(['twofactor' => 'pending', 'forced' => false], twofactor_status($user_id));

        // The password set by the administrator is expired
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'asd123ASD.',
        ], '', '');
        $this->assertSame('ko', $json['status']);
        $this->assertTrue($json['expired']);

        // The renew changes the password and asks for the registration of the secret
        $json = test_web_helper('auth/renew', [
            'user' => 'twofactor',
            'oldpass' => 'asd123ASD.',
            'newpass' => 'qwe789ZXC.',
            'renewpass' => 'qwe789ZXC.',
        ], '', '');
        $this->assertSame('ko', $json['status']);
        $this->assertTrue($json['twofactor']);
        $this->assertTrue(twofactor_valid_secret($json['enroll']['secret']));
        $this->assertStringStartsWith('data:image/png;base64,', $json['enroll']['qrcode']);
        $this->assertArrayNotHasKey('token', $json);

        // The new password works, and without code each attempt returns a new secret
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'qwe789ZXC.',
        ], '', '');
        $this->assertSame('ko', $json['status']);
        $this->assertTrue($json['twofactor']);
        $secret = $json['enroll']['secret'];
        $this->assertTrue(twofactor_valid_secret($secret));

        // A wrong code keeps the same secret, and nothing is stored
        $code = twofactor_code($secret);
        $wrong = strval((intval($code[0]) + 1) % 10) . substr($code, 1);
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'qwe789ZXC.',
            'code' => $wrong,
            'secret' => $secret,
        ], '', '');
        $this->assertSame('ko', $json['status']);
        $this->assertTrue($json['twofactor']);
        $this->assertSame($secret, $json['enroll']['secret']);
        $this->assertSame('pending', twofactor_status($user_id)['twofactor']);

        // The right code registers the secret and returns the token
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'qwe789ZXC.',
            'code' => $code,
            'secret' => $secret,
        ], '', '');
        $this->assertSame('ok', $json['status']);
        $this->assertArrayHasKey('token', $json);
        $this->assertSame('on', twofactor_status($user_id)['twofactor']);
        $row = twofactor_row($user_id);
        $this->assertSame($secret, $row['secret']);
        $query = 'SELECT secret FROM tbl_users_twofactor WHERE user_id = ? AND active = 1';
        $stored = execute_query($query, [$user_id]);
        if (strval(get_config('server/cryptkey')) !== '') {
            $this->assertNotSame($secret, $stored);
        }

        // Now the code is required, without enroll data
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'qwe789ZXC.',
        ], '', '');
        $this->assertSame('ko', $json['status']);
        $this->assertTrue($json['twofactor']);
        $this->assertArrayNotHasKey('enroll', $json);
        $this->assertSame(4, count($json));

        // The code used to register the secret can not be used again
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'qwe789ZXC.',
            'code' => $code,
        ], '', '');
        $this->assertSame('ko', $json['status']);
        $this->assertTrue($json['twofactor']);

        // A wrong password never reaches the code
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'nada',
            'code' => twofactor_code($secret, time() + 30),
        ], '', '');
        $this->assertSame('ko', $json['status']);
        $this->assertArrayNotHasKey('twofactor', $json);

        // The code of the next period works
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'qwe789ZXC.',
            'code' => twofactor_code($secret, time() + 30),
        ], '', '');
        $this->assertSame('ok', $json['status']);
        $token = $json['token'];

        // The profile actions
        $json = test_web_helper('auth/twofactor/status', [], $token, '');
        $this->assertSame('ok', $json['status']);
        $this->assertSame('on', $json['twofactor']);
        $this->assertFalse($json['forced']);

        $json = test_web_helper('auth/twofactor/status', [], '', '');
        $this->assertSame('ko', $json['status']);

        $json = test_web_helper('auth/twofactor/setup', ['nada' => 'nada'], $token, '');
        $this->assertSame('ko', $json['status']);

        $json = test_web_helper('auth/twofactor/disable', ['code' => '000000'], $token, '');
        $this->assertSame('ko', $json['status']);
        $this->assertSame('on', twofactor_status($user_id)['twofactor']);

        db_query('UPDATE tbl_users_twofactor SET counter = 0 WHERE user_id = ?', [$user_id]);
        $json = test_web_helper('auth/twofactor/disable', ['code' => twofactor_code($secret)], $token, '');
        $this->assertSame('ok', $json['status']);
        $this->assertSame('off', twofactor_status($user_id)['twofactor']);
        $this->assertFalse(twofactor_flag($user_id));

        // The disabled secret stays in the table as history
        $query = 'SELECT active FROM tbl_users_twofactor WHERE user_id = ?';
        $this->assertSame([0], array_map('intval', execute_query_array($query, [$user_id])));

        // Without the two-factor authentication the login does not ask for the code
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'qwe789ZXC.',
        ], '', '');
        $this->assertSame('ok', $json['status']);
        $token = $json['token'];

        // The user enables it again from the profile
        $json = test_web_helper('auth/twofactor/setup', ['nada' => 'nada'], $token, '');
        $this->assertSame('ok', $json['status']);
        $secret = $json['secret'];
        $this->assertTrue(twofactor_valid_secret($secret));
        $this->assertStringStartsWith('data:image/png;base64,', $json['qrcode']);
        $this->assertSame('off', twofactor_status($user_id)['twofactor']);

        $data = ['code' => '000000', 'secret' => $secret];
        $json = test_web_helper('auth/twofactor/enable', $data, $token, '');
        $this->assertSame('ko', $json['status']);
        $data = ['code' => twofactor_code($secret), 'secret' => 'nada'];
        $json = test_web_helper('auth/twofactor/enable', $data, $token, '');
        $this->assertSame('ko', $json['status']);
        $this->assertSame('off', twofactor_status($user_id)['twofactor']);

        $data = ['code' => twofactor_code($secret), 'secret' => $secret];
        $json = test_web_helper('auth/twofactor/enable', $data, $token, '');
        $this->assertSame('ok', $json['status']);
        $this->assertSame('on', twofactor_status($user_id)['twofactor']);
        $this->assertTrue(twofactor_flag($user_id));
        $this->assertSame([0, 1], array_map('intval', execute_query_array($query, [$user_id])));

        // The versions keep a hash of the secrets, never the secret
        require_once 'php/lib/version.php';
        $version = get_version('users', $user_id, INF);
        $this->assertCount(2, $version['tbl_users_twofactor']);
        $this->assertStringNotContainsString($secret, json_encode($version));

        // The administrator resets, disables and enables it
        $result = update_user($user_id, ['resettwofactor' => 1]);
        $this->assertSame('ok', $result['status']);
        $this->assertSame('pending', twofactor_status($user_id)['twofactor']);
        $this->assertTrue(twofactor_flag($user_id));
        $this->assertSame([0, 0], array_map('intval', execute_query_array($query, [$user_id])));

        $result = update_user($user_id, ['twofactor' => 0]);
        $this->assertSame('ok', $result['status']);
        $this->assertSame('off', twofactor_status($user_id)['twofactor']);
        $this->assertFalse(twofactor_flag($user_id));

        $result = update_user($user_id, ['twofactor' => 1]);
        $this->assertSame('ok', $result['status']);
        $this->assertSame('pending', twofactor_status($user_id)['twofactor']);
        $this->assertTrue(twofactor_flag($user_id));

        // The administrator expires the current password without setting a new one
        $result = update_user($user_id, ['expirepass' => 1]);
        $this->assertSame('ok', $result['status']);
        $json = test_web_helper('auth/login', [
            'user' => 'twofactor',
            'pass' => 'qwe789ZXC.',
        ], '', '');
        $this->assertSame('ko', $json['status']);
        $this->assertTrue($json['expired']);

        // Deleting the user removes its secrets, as the other subtables, the tokens are
        // removed first because a user with tokens can not be deleted
        db_query('DELETE FROM tbl_users_tokens WHERE user_id = ?', [$user_id]);
        $result = delete_user($user_id);
        $this->assertSame('ok', $result['status']);
        $this->assertSame([], execute_query_array($query, [$user_id]));

        // The failures of this test are removed, because the failures from the same address
        // are never reset and the other tests share the address
        db_query('DELETE FROM tbl_users_logins WHERE login = ?', ['twofactor']);

        set_data('server/user', $user);

        // Check for internal error
        $file = 'data/logs/phperror.log';
        $this->assertFileDoesNotExist($file);
    }

    #[testdox('twofactor forced by the config')]
    /**
     * twofactor forced test
     *
     * This test validates the auth/forcetwofactor and auth/forcenewpass keys of the config,
     * changing them in the config of the process
     */
    public function test_forced(): void
    {
        global $_CONFIG;
        $old = $_CONFIG['auth'];
        $user = get_data('server/user');
        set_data('server/user', 'admin');

        $_CONFIG['auth']['forcetwofactor'] = '1';
        $_CONFIG['auth']['forcenewpass'] = '1';
        $this->assertTrue(twofactor_forced());

        $result = insert_user([
            'active' => 1,
            'group_id' => 1,
            'login' => 'twofactor',
            'name' => 'twofactor user',
            'description' => 'twofactor user',
            'start' => '00:00:00',
            'end' => '23:59:59',
            'days' => '1111111',
            'newpass' => 'asd123ASD.',
            'renewpass' => 'asd123ASD.',
        ]);
        $this->assertSame('ok', $result['status']);
        $user_id = $result['created_id'];

        // Without row, the config requires it to the user
        $this->assertNull(twofactor_row($user_id));
        $this->assertTrue(twofactor_required($user_id));
        $this->assertSame(['twofactor' => 'pending', 'forced' => true], twofactor_status($user_id));

        // The password set by the administrator is born expired
        $query = 'SELECT active FROM tbl_users_passwords WHERE user_id = ?';
        $this->assertSame([0], array_map('intval', execute_query_array($query, [$user_id])));

        // The administrator can not disable it while the config forces it
        twofactor_save($user_id, twofactor_secret(), 0);
        $result = update_user($user_id, ['twofactor' => 0]);
        $this->assertSame('ok', $result['status']);
        $this->assertSame('on', twofactor_status($user_id)['twofactor']);

        $_CONFIG['auth'] = $old;
        $this->assertFalse(twofactor_forced());

        $result = delete_user($user_id);
        $this->assertSame('ok', $result['status']);

        set_data('server/user', $user);
    }
}

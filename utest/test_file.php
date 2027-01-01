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
 * Test file
 *
 * This test performs some tests to validate the correctness
 * of the file functions
 */

/**
 * Importing namespaces
 */
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\Depends;

/**
 * Loading helper function
 *
 * This file contains the needed function used by the unit tests
 */
require_once 'lib/utestlib.php';

/**
 * Main class of this unit test
 */
final class test_file extends TestCase
{
    #[testdox('file functions')]
    /**
     * file test
     *
     * This test performs some tests to validate the correctness
     * of the file functions
     */
    public function test_file(): void
    {
        $this->assertSame(get_directory('dirs/tempdir'), getcwd() . '/data/temp/');

        $this->assertSame(get_directory('dirs/tempdir2'), null);

        set_config('dirs/tempdir2', ['#attr' => ['eval' => 'true'], 'value' => "getcwd().'/data/temp/'"]);
        $this->assertSame(get_directory('dirs/tempdir2'), getcwd() . '/data/temp/');

        set_config('dirs/tempdir2', null);
        $this->assertSame(get_directory('dirs/tempdir2'), null);

        $this->assertStringContainsString(getcwd() . '/data/temp/', get_temp_file());
        $this->assertSame(strlen(getcwd() . '/data/temp/') + 32 + 4, strlen(get_temp_file('tmp')));

        $this->assertStringContainsString(getcwd() . '/data/cache/', get_cache_file(''));
        $this->assertSame(strlen(getcwd() . '/data/cache/') + 32 + 4, strlen(get_cache_file([], 'tmp')));
        $this->assertStringEndsWith('.yaml', get_cache_file(['nada' => 'nada.yaml']));
        $this->assertStringEndsWith('.yaml', get_cache_file(['nada' => 'nada.yaml', 'nada2' => 112]));

        $file1 = get_temp_file();
        file_put_contents($file1, '');
        $file2 = get_temp_file();
        file_put_contents($file2, '');
        sleep(1); // the internally filemtime used have one second of resolution
        $file3 = get_temp_file();
        $this->assertSame(cache_exists($file3, [$file1, $file2]), false);
        file_put_contents($file3, '');
        $this->assertSame(cache_exists($file3, $file1), true);
        $this->assertSame(cache_exists($file1, ['nada']), false);
        $this->assertSame(cache_exists($file3, [$file1, $file2]), true);
        $this->assertSame(cache_exists($file1, [$file3, $file2]), false);
        unlink($file1);
        unlink($file2);
        unlink($file3);

        // The php cache is named by the contents of the source file, so a new version of the
        // file uses a new cache even with the same timestamp, and equal contents share it
        $file = get_temp_file('xml');
        file_put_contents($file, '<root><a>1</a></root>');
        $mtime = filemtime($file);
        $this->assertSame(['a' => '1'], xmlfile2array($file));
        $this->assertFileExists(get_cache_file(file_get_contents($file), '.php'));
        file_put_contents($file, '<root><a>2</a></root>');
        touch($file, $mtime);
        clearstatcache();
        $this->assertSame(['a' => '2'], xmlfile2array($file));
        $other = get_temp_file('xml');
        file_put_contents($other, '<root><a>2</a></root>');
        $cache1 = get_cache_file(file_get_contents($file), '.php');
        $cache2 = get_cache_file(file_get_contents($other), '.php');
        $this->assertSame($cache1, $cache2);
        $this->assertSame(['a' => '2'], xmlfile2array($other));
        unlink($file);
        unlink($other);

        $json0 = url_get_contents('127.0.0.1:8080/api/?/auth/check');
        $json = url_get_contents('http://127.0.0.1:8080/api/?/auth/check');
        $this->assertSame($json0, $json);
        $json = json_decode($json, true);
        $this->assertSame($json['status'], 'ko');
        $this->assertSame(count($json), 3);
        $this->assertArrayHasKey('text', $json);

        $this->assertSame(extension('pepe.txt'), 'txt');
        $this->assertSame(extension('pepe.txt;'), 'txt');
        $this->assertSame(extension(serialize(['pepe.txt'])), 'txt');
        $this->assertSame(extension(json_encode(['pepe.txt'])), 'txt');

        $this->assertSame(encode_bad_chars_file('Hola Mundo.txt'), 'hola_mundo.txt');

        $this->assertSame(realpath_protected(getcwd() . '/pepe.txt'), getcwd() . '/pepe.txt');

        $this->assertSame(getcwd_protected(), getcwd());
        $oldcwd = getcwd();
        chdir('/');
        $this->assertSame(getcwd_protected(), dirname(get_server('SCRIPT_FILENAME')));
        chdir($oldcwd);

        $this->assertSame(is_array(glob_protected('*')), true);
        $this->assertSame(count(glob_protected('*')) > 0, true);
        $this->assertSame(is_array(glob_protected('nada')), true);
        $this->assertSame(count(glob_protected('nada')) === 0, true);

        $file = get_temp_file();
        file_put_contents($file, '');
        $this->assertSame(chmod_protected($file, 0666), true);
        $this->assertSame(chmod_protected($file, 0666), false);
        unlink($file);

        $file = get_temp_file();
        file_put_contents($file, '');
        ob_passthru("sudo chown root:root $file");
        ob_passthru("sudo chmod 0777 $file");
        $this->assertSame(chmod_protected($file, 0664), false);
        unlink($file);

        $file = get_temp_file();
        file_put_contents($file, '');
        // The sha384 of the empty file, as the integrity attribute
        $sha384 = 'sha384-OLBgp1GsljhM2TJ+sbHjaiH9txEUvgdDTAzHv2P24donTt6/529l+9Ua0vFImLlb';
        $this->assertSame("$file?$sha384", file_with_hash($file));
        $this->assertSame($file, file_with_min($file));
        unlink($file);

        $file2 = str_replace('.tmp', '.min.tmp', $file);
        file_put_contents($file2, '');
        $this->assertSame($file2, file_with_min($file));
        unlink($file2);

        // The minified files of the apps are in the public directory, written by make web
        $minfile = 'apps/crm/js/quotes.min.js';
        $this->assertSame($minfile, file_with_min('apps/crm/js/quotes.js'));
        $sha384 = 'sha384-' . base64_encode(hash_file('sha384', "../public/$minfile", true));
        $this->assertSame("$minfile?$sha384", file_with_hash($minfile));

        // The files that are not local are returned without hash
        $this->assertSame('', file_with_hash(''));
        $this->assertSame('img/nada.png', file_with_hash('img/nada.png'));
        $this->assertSame('https://example.com/logo.png', file_with_hash('https://example.com/logo.png'));

        $this->assertSame(false, file_get_contents_protected($file));
        $this->assertSame(false, file_get_contents_protected($file2));

        $file = get_temp_file();
        $this->assertSame(4, file_put_contents_with_pid($file, 'test'));
        $this->assertSame('test', file_get_contents($file));
        $this->assertFileDoesNotExist($file . '.' . getmypid());
        unlink($file);

        $file = get_temp_file('php');
        $data = [
            'string' => "a'b\"c\\d\ne",
            'int' => 123,
            'float' => 1.5,
            'bool' => true,
            'null' => null,
            'array' => ['a', 'b' => ['c' => 'd']],
        ];
        file_put_contents_php($file, $data);
        $this->assertStringStartsWith('<?php', file_get_contents($file));
        $this->assertSame($data, include $file);
        $this->assertSame(0666, fileperms($file) & 0777);
        $this->assertFileDoesNotExist($file . '.' . getmypid());
        file_put_contents_php($file, ['new']);
        $this->assertSame(['new'], include $file);
        unlink($file);

        $errno = 0;
        $errstr = '';
        $fd = fsockopen_protected('127.0.0.1', 8080, $errno, $errstr, null);
        $this->assertSame(is_resource($fd), true);

        $buffer = __url_get_contents('http://127.0.0.1nada:8080/api/?/auth/check');
        $this->assertSame($buffer, [
            'body' => '',
            'headers' => [],
            'cookies' => [],
            'code' => 0,
            'error' => 'error 6: Could not resolve host: 127.0.0.1nada',
        ]);

        $buffer = __url_get_contents('nada://127.0.0.1:8080/api/?/auth/check');
        $this->assertSame($buffer, [
            'body' => '',
            'headers' => [],
            'cookies' => [],
            'code' => 0,
            'error' => 'error 1: Protocol "nada" not supported',
        ]);

        //~ $buffer = __url_get_contents('http://127.0.0.1:8080/api/?/auth/check', [
                //~ 'method' => '',
        //~ ]);
        //~ $this->assertSame($buffer['code'], 400);
        //~ $this->assertSame(strlen($buffer['body']) > 0, true);
        //~ $this->assertStringContainsString('400 Bad Request', $buffer['body']);
        //~ $this->assertStringContainsString('HTTP/1.1 400 Bad Request', array_keys($buffer['headers'])[0]);
        //~ $this->assertSame($buffer, [
            //~ 'body' => '',
            //~ 'headers' => [],
            //~ 'cookies' => [],
            //~ 'code' => 0,
            //~ 'error' => 'error 52: Empty reply from server',
        //~ ]);

        $buffer = __url_get_contents('http://127.0.0.1:8080/api/?/auth/check', [
            'method' => 'head',
        ]);
        // The API only accepts GET and POST, the HEAD gets a 405 without body
        $this->assertSame($buffer['code'], 405);
        $this->assertSame($buffer['body'], '');
        $this->assertSame(count($buffer['headers']) > 0, true);

        $buffer = __url_get_contents('http://127.0.0.1:8080/api/?/auth/check', [
            'cookies' => ['nada' => 'nada'],
            'method' => 'get',
            'values' => ['nada' => 'nada'],
            'headers' => [
                'nada' => 'nada',
                'referer' => 'http://127.0.0.1:8080/api/',
                'user-agent' => 'nada',
            ],
            'body' => 'nada',
        ]);
        // The API rejects a GET with body with a 400 and the JSON of the error
        $this->assertSame($buffer['code'], 400);
        $this->assertSame(is_array($buffer), true);
        $this->assertSame(strlen($buffer['body']) > 0, true);

        $buffer = __url_get_contents('http://127.0.0.1:631/admin/');
        $this->assertSame($buffer['code'], 401);
        $this->assertSame(strlen($buffer['body']) > 0, true);
        $this->assertStringContainsString('Unauthorized', $buffer['body']);
        $this->assertStringContainsString('HTTP/1.1 401 Unauthorized', array_keys($buffer['headers'])[0]);
    }
}

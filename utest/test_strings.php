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
 * Test strings
 *
 * This test performs some tests to validate the correctness
 * of the strings functions
 */

/**
 * Importing namespaces
 */
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\Depends;

/**
 * Main class of this unit test
 */
final class test_strings extends TestCase
{
    #[testdox('strings functions')]
    /**
     * strings test
     *
     * This test performs some tests to validate the correctness
     * of the strings functions
     */
    public function test_strings(): void
    {
        $this->assertSame(remove_bad_chars('hola' . chr(8) . 'mundo', '-'), 'hola-mundo');
        $this->assertSame(encode_bad_chars(",áeïoù\nñc|!.", '-', '|!'), 'aeiou-nc|!');
        $this->assertSame(sprintr([1, 2]), "Array\n    [0] => 1\n    [1] => 2\n");
        $this->assertSame(strlen(get_unique_id_md5()), 32);
        $this->assertSame(intelligence_cut('hola, mundo', 0), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 1), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 3), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 4), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 5), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 6), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 7), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 8), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 9), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 10), 'hola...');
        $this->assertSame(intelligence_cut('hola, mundo', 11), 'hola, mundo');
        $this->assertSame(normalize_value('1k'), pow(2, 10));
        $this->assertSame(normalize_value('1m'), pow(2, 20));
        $this->assertSame(normalize_value('1g'), pow(2, 30));
        $this->assertSame(normalize_value('x'), 'x');
        mb_detect_order('UTF-7,ISO-8859-1');
        $this->assertSame(getutf8(iconv('UTF-8', 'ISO-8859-1', 'áeïoù')), 'áeïoù');
        $this->assertSame(words_exists('hola', 'hola mundo'), true);
        $this->assertSame(words_exists('adios', 'hola mundo'), false);
        $this->assertSame(str_replace_assoc([
            'hola' => 'adios',
            'mundo' => 'josep',
        ], 'hola mundo'), 'adios josep');
        $this->assertSame(get_part_from_string('0,1,2,3,4', ',', 0), '0');
        $this->assertSame(get_part_from_string('0,1,2,3,4', ',', 2), '2');
        $this->assertSame(get_part_from_string('0,1,2,3,4', ',', 4), '4');
        $this->assertSame(get_part_from_string('0,1,2,3,4', ',', 5), '');
        $this->assertSame(str_replace_one('', '', 'nada'), 'nada');
        $this->assertSame(str_replace_one('', 'nada', 'nada'), 'nada');
        $this->assertSame(str_replace_one('nada', '', 'nada'), '');
        $this->assertSame(str_replace_one('nada', 'nada', 'nada'), 'nada');
        $this->assertSame(strval_protected(null), '');
        $this->assertSame(strval_protected('hola'), 'hola');
        $this->assertSame(strval_protected(5), '5');
        $this->assertSame(strval_protected(1.5), '1.5');
        $this->assertSame(strval_protected(true), '1');
        $this->assertSame(strval_protected(false), '');
        $this->assertSame(strval_protected(['hola']), 'hola');
        $this->assertSame(strval_protected(['key' => ['hola']]), 'hola');
        $this->assertSame(strval_protected([]), '');
        $this->assertSame(strval_protected(['hola', 'mundo']), '');
        $this->assertSame(strval_protected(new stdClass()), '');
        $this->assertSame(intval_protected(null), 0);
        $this->assertSame(intval_protected('42'), 42);
        $this->assertSame(intval_protected('  -42 '), -42);
        $this->assertSame(intval_protected('42abc'), 42);
        $this->assertSame(intval_protected('abc'), 0);
        $this->assertSame(intval_protected('4.9e3'), 4900);
        $this->assertSame(intval_protected('1.9'), 1);
        $this->assertSame(intval_protected('99999999999999999999'), 2147483647);
        $this->assertSame(intval_protected('-99999999999999999999'), -2147483648);
        $this->assertSame(intval_protected('1e400'), 2147483647);
        $this->assertSame(intval_protected('-1e400'), -2147483648);
        $this->assertSame(intval_protected(str_repeat('9', 1000)), 2147483647);
        $this->assertSame(intval_protected(2147483648), 2147483647);
        $this->assertSame(intval_protected(-2147483649), -2147483648);
        $this->assertSame(intval_protected(1.9), 1);
        $this->assertSame(intval_protected(1e43), 2147483647);
        $this->assertSame(intval_protected(INF), 2147483647);
        $this->assertSame(intval_protected(-INF), -2147483648);
        $this->assertSame(intval_protected(NAN), 0);
        $this->assertSame(intval_protected(true), 1);
        $this->assertSame(intval_protected(false), 0);
        $this->assertSame(intval_protected([42]), 42);
        $this->assertSame(intval_protected(['key' => ['7']]), 7);
        $this->assertSame(intval_protected([]), 0);
        $this->assertSame(intval_protected([1, 2]), 0);
        $this->assertSame(intval_protected(new stdClass()), 0);
        $this->assertSame(intval_protected(300, 0, 255), 255);
        $this->assertSame(intval_protected(-5, 0, 255), 0);
        $this->assertSame(intval_protected('5000000000', PHP_INT_MIN, PHP_INT_MAX), 5000000000);
        $this->assertSame(intval_protected('9007199254740993', PHP_INT_MIN, PHP_INT_MAX), 9007199254740993);
        $this->assertSame(intval_protected('99999999999999999999', PHP_INT_MIN, PHP_INT_MAX), PHP_INT_MAX);
        $this->assertSame(intval_protected(1e19, PHP_INT_MIN, PHP_INT_MAX), PHP_INT_MAX);
        $this->assertSame(intval_protected(-1e19, PHP_INT_MIN, PHP_INT_MAX), PHP_INT_MIN);
        $this->assertSame(floatval_protected(null), 0.0);
        $this->assertSame(floatval_protected('1.5'), 1.5);
        $this->assertSame(floatval_protected('  -2.5 '), -2.5);
        $this->assertSame(floatval_protected('4.5abc'), 4.5);
        $this->assertSame(floatval_protected('abc'), 0.0);
        $this->assertSame(floatval_protected('1e400'), 3.4e38);
        $this->assertSame(floatval_protected('-1e400'), -3.4e38);
        $this->assertSame(floatval_protected(1e39), 3.4e38);
        $this->assertSame(floatval_protected(INF), 3.4e38);
        $this->assertSame(floatval_protected(-INF), -3.4e38);
        $this->assertSame(floatval_protected(NAN), 0.0);
        $this->assertSame(floatval_protected(42), 42.0);
        $this->assertSame(floatval_protected(true), 1.0);
        $this->assertSame(floatval_protected(['2.5']), 2.5);
        $this->assertSame(floatval_protected(['key' => ['7']]), 7.0);
        $this->assertSame(floatval_protected([1, 2]), 0.0);
        $this->assertSame(floatval_protected(new stdClass()), 0.0);
        $this->assertSame(floatval_protected('12345678.9', -9999999.99, 9999999.99), 9999999.99);
        $this->assertSame(floatval_protected(-1e10, -9999999.99, 9999999.99), -9999999.99);
    }
}

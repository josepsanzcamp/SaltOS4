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

/**
 * String utils helper module
 *
 * This fie contains useful functions related to strings manipulations, suck as get the test in
 * UTF8, remove bad chars, of apply filters to the text, manipulate texts of other related tasks
 * with strings
 */

/**
 * Remove Bar Chars
 *
 * This function removes chars from keycodes 0 to 31 except 9, 10, 13 (tab,
 * newline, return)
 *
 * @temp => input string that you want to fix
 * @pad  => padding string used as replacement for bar chars (void by default)
 */
function remove_bad_chars($temp, $pad = '')
{
    static $bad_chars = null;
    if ($bad_chars === null) {
        $bad_chars = [
            0, 1, 2, 3, 4, 5, 6, 7, 8, 11, 12, 14, 15, 16, 17, 18,
            19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31,
        ];
        foreach ($bad_chars as $key => $val) {
            $bad_chars[$key] = chr($val);
        }
    }
    $temp = str_replace($bad_chars, $pad, $temp);
    return $temp;
}

/**
 * Encode Bar Chars
 *
 * This function tries to replace accenteds chars and other extended chars into
 * an ascii chars, to do it, they define an array with the pairs of chars to
 * do a quick replace, too is converted all to lower and are removed all chars
 * that are out of range (valid range are from 0-9 and from a-z), the function
 * allow to specify an extra parameter to add extra chars that must to be
 * allowed in the output, all other chars will be converted to the padding
 * argument, as a bonus extra, all padding repetitions will be removed to
 * only allow one pading char at time
 *
 * @cad   => the input string to encode
 * @pad   => the padding char using to replace the bar chars
 * @extra => the list of chars allowed to appear in the output
 */
function encode_bad_chars($cad, $pad = '_', $extra = '')
{
    $orig = [
        'á', 'à', 'ä', 'â', 'é', 'è', 'ë', 'ê', 'í', 'ì', 'ï', 'î',
        'ó', 'ò', 'ö', 'ô', 'ú', 'ù', 'ü', 'û', 'ñ', 'ç',
        'Á', 'À', 'Ä', 'Â', 'É', 'È', 'Ë', 'Ê', 'Í', 'Ì', 'Ï', 'Î',
        'Ó', 'Ò', 'Ö', 'Ô', 'Ú', 'Ù', 'Ü', 'Û', 'Ñ', 'Ç',
    ];
    $dest = [
        'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i',
        'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'n', 'c',
        'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i',
        'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'n', 'c',
    ];
    $cad = str_replace($orig, $dest, $cad);
    $cad = strtolower($cad);
    $len = strlen($cad);
    for ($i = 0; $i < $len; $i++) {
        $letter = $cad[$i];
        $replace = true;
        if ($letter >= 'a' && $letter <= 'z') {
            $replace = false;
        }
        if ($letter >= '0' && $letter <= '9') {
            $replace = false;
        }
        if (strpos($extra, $letter) !== false) {
            $replace = false;
        }
        if ($replace) {
            $cad[$i] = $pad;
        }
    }
    $cad = trim_words($cad, $pad);
    return $cad;
}

/**
 * Prepare Words
 *
 * This function allow to prepare words removing repetitions in the padding char
 *
 * @cad => the input string to prepare
 * @pad => the padding char using to replace the repetitions
 *
 * Notes:
 *
 * Apart of remove repetitions of the padding char, the function will try to
 * remove padding chars in the start and in the end of the string
 */
function trim_words($cad, $pad = ' ')
{
    do {
        $len1 = strlen($cad);
        $cad = str_replace($pad . $pad, $pad, $cad);
        $len2 = strlen($cad);
    } while ($len1 - $len2 > 0);
    $len = strlen($pad);
    if (substr($cad, 0, $len) === $pad) {
        $cad = substr($cad, $len);
    }
    if (substr($cad, -$len, $len) === $pad) {
        $cad = substr($cad, 0, -$len);
    }
    return $cad;
}

/**
 * Sprintr
 *
 * This function is an improved version of the print_r, allow to convert an
 * array into a string removing some extra lines that not contain information,
 * lines that contains only contains an open or close parenthesis, or nothing,
 * are removed, optimizing the output string
 *
 * @array => the array that do you want to convert into string
 */
function sprintr($array)
{
    $buffer = print_r($array, true);
    $buffer = explode("\n", $buffer);
    foreach ($buffer as $key => $val) {
        if (in_array(trim($val), ['(', ')', ''], true)) {
            unset($buffer[$key]);
        }
    }
    $buffer = implode("\n", $buffer) . "\n";
    return $buffer;
}

/**
 * Get Unique ID MD5
 *
 * This function returns an unique id using the random generator
 *
 * Notes:
 *
 * The md5 of the name comes from the first version of this function, that
 * used the md5 function to format the output, and it is maintained because
 * the output has the same format, an hexadecimal string of 32 characters
 */
function get_unique_id_md5()
{
    return bin2hex(random_bytes(16));
}

/**
 * Intelligence Cut
 *
 * This function allow to cut text by searching spaces to prevent to break words
 *
 * @txt => the text that you want to cut
 * @max => the size of the expected output text
 * @end => the suffix added if the text is cutted
 */
function intelligence_cut($txt, $max, $end = '...')
{
    $len = strlen($txt);
    if ($len > $max) {
        while ($max > 0 && $txt[$max] !== ' ') {
            $max--;
        }
        if ($max === 0) {
            while ($max < $len && $txt[$max] !== ' ') {
                $max++;
            }
        }
        if ($max > 0) {
            if (in_array($txt[$max - 1], [',', '.', '-', '('], true)) {
                $max--;
            }
        }
        $preview = ($max === $len) ? $txt : substr($txt, 0, $max) . $end;
    } else {
        $preview = $txt;
    }
    return $preview;
}

/**
 * Normalize Value
 *
 * This function allow to detect the last letter to detect what magnitude is
 * using (K, M or G) and multiply the numeric part by the needed factor to
 * get the number without factor
 *
 * @value => the string that contain the number, for example "123k"
 */
function normalize_value($value)
{
    $number = intval(substr($value, 0, -1));
    $letter = strtoupper(substr($value, -1, 1));
    if ($letter === 'K') {
        $value = $number * 1024;
    }
    if ($letter === 'M') {
        $value = $number * 1024 * 1024;
    }
    if ($letter === 'G') {
        $value = $number * 1024 * 1024 * 1024;
    }
    return $value;
}

/**
 * HTML to Text
 *
 * This function returns the ascii version of the html
 *
 * @html => HTML code to convert into plain text
 */
function html2text($html)
{
    require_once 'lib/html2text/vendor/autoload.php';
    $text = Soundasleep\Html2Text::convert((string) $html, [
        'ignore_errors' => true,
        'drop_links' => false,
    ]);
    return $text;
}

/**
 * Get UTF-8
 *
 * This function returns the string codified in a UTF-8 encoding
 *
 * @str => the input string that you want to covnert to UTF-8
 */
function getutf8($str)
{
    if ($str !== '' && !mb_check_encoding($str, 'UTF-8')) {
        $str = mb_convert_encoding($str, 'UTF-8', mb_detect_order());
    }
    return $str;
}

/**
 * Words Exists
 *
 * This function check that all words exists in the buffer
 *
 * @words  => the string that contains words separated by spaces
 * @buffer => the string where we must to found the words
 */
function words_exists($words, $buffer)
{
    if (!is_array($words)) {
        $words = explode(' ', $words);
    }
    foreach ($words as $word) {
        if (stripos($buffer, $word) === false) {
            return false;
        }
    }
    return true;
}

/**
 * String Replace Assoc
 *
 * This function do the same that str_replace, but using only one associative
 * array, using the keys as search and the values as replace, intended only
 * to do more prerry the code
 *
 * @array => the associative array with the pairs keys vals
 * @cad   => the string that you want to apply the replacement
 *
 * Notes:
 *
 * This function can be replaced by strtr in the two arguments option, the
 * difference is that str_replace is more efficient that strtr because the
 * strtr tries to prepare the replacement list by ordering by size the
 * replace_pairs and too to prevent repeated replacements in previously
 * replacements, you can see test_strtr.php for more info
 */
function str_replace_assoc($array, $cad)
{
    return str_replace(array_keys($array), array_values($array), $cad);
}

/**
 * Get Part From String
 *
 * This function explodes de input using delim and returns the element of the
 * index position, if the index is negative, then returns the element beginning
 * from the end
 *
 * @input => the string that you want to cut in parts
 * @delim => the delimiter char used to cut in parts
 * @index => the index that you want to request of the explode result
 */
function get_part_from_string($input, $delim, $index)
{
    $temp = explode($delim, $input);
    if ($index < 0) {
        $index = count($temp) + $index;
    }
    return $temp[$index] ?? '';
}

/**
 * Check IDS Helper
 *
 * This function checks the correctness of the list of ids and returns a valid
 * list available to be used in sql queries or as an array of valid ids
 *
 * @ids => the string containing the list of ids
 */
function __check_ids_helper()
{
    $value = [];
    foreach (func_get_args() as $arg) {
        $arg = is_array($arg) ? $arg : explode(',', strval($arg));
        $value = array_merge($value, $arg);
    }
    foreach ($value as $key => $val) {
        $value[$key] = abs(intval($val));
    }
    $value = array_flip(array_flip($value)); // Remove repetitions
    $value = array_diff($value, [0]); // Remove zeroes
    return $value;
}

/**
 * Check IDS
 *
 * This function checks the correctness of the list of ids and returns a valid
 * list available to be used in sql queries
 *
 * @ids => the string containing the list of ids
 */
function check_ids(...$args)
{
    $value = __check_ids_helper(...$args);
    $value = count($value) ? implode(',', $value) : '0';
    return $value;
}

/**
 * Check IDS Array
 *
 * This function checks the correctness of the list of ids and returns a valid
 * list available to be used as array of valid ids
 *
 * @ids => the string containing the list of ids
 */
function check_ids_array(...$args)
{
    $value = __check_ids_helper(...$args);
    $value = array_values($value);
    return $value;
}

/**
 * String Replace One
 *
 * This function tries to do the same that str_repalce but only for the first
 * occurrence
 *
 * @from => the string used as search
 * @to   => the string that you want to use as replacement
 * @cad  => the string that you want to modify
 *
 * Notes:
 *
 * This function can be replaced by preg_replace, but this implementation is
 * more efficient, see the test_replace.php for more info
 */
function str_replace_one($from, $to, $cad)
{
    $len = strlen($from);
    $pos = strpos($cad, $from);
    if ($len && $pos !== false) {
        $cad = substr_replace($cad, $to, $pos, $len);
    }
    return $cad;
}

/**
 * Get String From Quotes
 *
 * This string tries to return the string contained in a single or double
 * quotes, indended to be used for example in the construction of the where
 * used by the search engine
 *
 * @val => the string that you want to process
 */
function get_string_from_quotes($val)
{
    $open = substr($val, 0, 1);
    if (in_array($open, ['"', "'"], true)) {
        $close = substr($val, -1, 1);
        if ($open === $close) {
            $val = substr($val, 1, -1);
        }
    }
    return $val;
}

/**
 * Strval protected
 *
 * This function is a version of strval that never triggers an error, intended to be used
 * with the data sent by the clients, that can contain arrays where a string is expected
 *
 * @x => the input, generally a string, a null returns a void string, an array with only one
 *       element returns the string of that element, and the other arrays return a void string
 */
function strval_protected($x)
{
    if (is_array($x)) {
        if (count($x) === 1) {
            return strval_protected(reset($x));
        }
        return '';
    }
    if (!is_scalar($x) && $x !== null) {
        return '';
    }
    return strval($x);
}

/**
 * Intval protected
 *
 * This function is a version of intval that never triggers an error, intended to be used
 * with the data sent by the clients, and returns an integer inside the range, by default a
 * signed integer of 32 bits as the INT of MariaDB, that fits in the integer fields of all the
 * databases
 *
 * @x   => the input, generally a string or a number, the numeric strings and the numbers out
 *         of the range return the nearest limit, NAN and the other strings return the same as
 *         intval, an array with only one element returns the integer of that element, and the
 *         other arrays return zero
 * @min => the minimum integer returned
 * @max => the maximum integer returned
 */
function intval_protected($x, $min = -2147483648, $max = 2147483647)
{
    if (is_array($x)) {
        if (count($x) === 1) {
            return intval_protected(reset($x), $min, $max);
        }
        return 0;
    }
    if (!is_scalar($x) && $x !== null) {
        return 0;
    }
    // The numbers and the numeric strings are compared as floats, so the huge numbers keep
    // their sign and size, and intval only converts the values inside the range
    if (is_float($x) || (is_string($x) && is_numeric($x))) {
        $float = floatval($x);
        if (is_nan($float)) {
            return 0;
        }
        if ($float >= $max) {
            return $max;
        }
        if ($float <= $min) {
            return $min;
        }
    }
    return min($max, max($min, intval($x)));
}

/**
 * Floatval protected
 *
 * This function is a version of floatval that never triggers an error, intended to be used
 * with the data sent by the clients, and returns a float inside the range, by default the
 * range of the FLOAT of MariaDB, that fits in the float fields of all the databases
 *
 * @x   => the input, generally a string or a number, the numbers out of the range return the
 *         nearest limit, NAN returns zero, the strings return the same as floatval, an array
 *         with only one element returns the float of that element, and the other arrays
 *         return zero
 * @min => the minimum float returned
 * @max => the maximum float returned
 */
function floatval_protected($x, $min = -3.4e38, $max = 3.4e38)
{
    if (is_array($x)) {
        if (count($x) === 1) {
            return floatval_protected(reset($x), $min, $max);
        }
        return 0.0;
    }
    if (!is_scalar($x) && $x !== null) {
        return 0.0;
    }
    $float = floatval($x);
    if (is_nan($float)) {
        return 0.0;
    }
    return floatval(min($max, max($min, $float)));
}

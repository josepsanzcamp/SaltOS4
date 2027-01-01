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

// phpcs:disable PSR1.Files.SideEffects

/**
 * Content security policy
 *
 * Adds the content security policy to a page of the public directory, the sources of the
 * web directory have no policy, so the development mode has no restrictions, and make web
 * adds the policy of the page with the sha384 hash of each inline script in its script-src
 * directive, it must be used after the minify, because the hash depends on the exact
 * contents of the script, the policy is placed after the charset or at the start
 *
 * Usage: php scripts/csphash.php index|ping < page > public page
 */

/**
 * Fail
 *
 * Writes the message in the error output and ends with an error code, so the makefile stops
 *
 * @message => the message of the error
 */
function fail($message): never
{
    fwrite(STDERR, "$message\n");
    exit(1);
}

const POLICIES = [
    'index' => "default-src 'self'; style-src 'self' 'unsafe-inline'; " .
        "script-src 'self' 'unsafe-hashes' " .
        "'sha384-1ehPX0C8RtxdlrkUIReRLn45XLeW3+l0R/fPs7a1m3rQ1XlOzLnYNTyUPoxuRVlR'; " .
        "object-src 'none'; base-uri 'self'; form-action 'self'; connect-src 'self' blob: data:; " .
        "img-src 'self' blob: data:",
    'ping' => "default-src 'none'; script-src; base-uri 'none'; form-action 'none'",
];

if (!isset($argv[1]) || !isset(POLICIES[$argv[1]])) {
    fail('Usage: php scripts/csphash.php ' . implode('|', array_keys(POLICIES)) . ' < page > public page');
}
$buffer = strval(file_get_contents('php://stdin'));
if (stripos($buffer, 'Content-Security-Policy') !== false) {
    fail('Error: the page already contains a policy, the sources must not contain it');
}
preg_match_all('~<script>(.*?)</script>~s', $buffer, $matches);
$hashes = '';
foreach ($matches[1] as $script) {
    $hashes .= " 'sha384-" . base64_encode(hash('sha384', $script, true)) . "'";
}
$policy = preg_replace('~script-src[^;]*~', "\$0$hashes", POLICIES[$argv[1]]);
$meta = "<meta http-equiv=\"Content-Security-Policy\" content=\"$policy\">";
$count = 0;
$buffer = preg_replace('~<meta charset[^>]*>~i', "\$0$meta", $buffer, 1, $count);
if ($count === 0) {
    $buffer = $meta . $buffer;
}
echo $buffer;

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

// Disable the buffering of nginx to show the waiting page immediately
header('X-Accel-Buffering: no');

// Send waiting page
echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Generating demo...</title>
  <style>
    body { font-family: sans-serif; text-align: center; padding-top: 100px; background: #f8f9fa; }
    .loader { font-size: 1.5em; animation: blink 1s steps(1, start) infinite; }
    @keyframes blink { 50% { opacity: 0; } }
  </style>
</head>
<body>
  <h1>SaltOS4 - Preparing the demo</h1>
  <p class="loader">The demo is being generated, please wait a few seconds...</p>
  <p>You will be redirected automatically in a few seconds.</p>
HTML;

// Flush output immediately
@ob_end_flush();
@flush();

function ob_passthru($cmd)
{
    ob_start();
    passthru("$cmd 2>&1");
    return ob_get_clean();
}

// The public directory is the document root and only contains this script and
// the links to the public directory of each instance, the instances live in the
// private directory that is not accessible from the web
$public = getcwd();
$private = dirname($public) . '/private';
if (!file_exists("$private/scripts")) {
    echo 'scripts not found';
    die();
}
if (!file_exists("$private/code")) {
    echo 'code not found';
    die();
}

$hash = md5($_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR']);
if (!file_exists("$private/$hash")) {
    // Create the hash directory
    if (!mkdir("$private/$hash")) {
        echo 'mkdir error';
        die();
    }
    // Set permissions to the hash directory
    if (!chmod("$private/$hash", 0777)) {
        echo 'chmod error';
        die();
    }
    // Create the instance inside the hash directory
    if (!chdir("$private/$hash")) {
        echo 'chdir error';
        die();
    }
    ob_passthru('bash ../scripts/make_instance.sh');
    // Setting the sqlite configuration
    file_put_contents('data/files/config.xml', '<root><db><type>pdo_sqlite</type></db></root>');
    chmod('data/files/config.xml', 0666);
    // Execcute all setups
    ob_passthru('php api/index.php setup');
    ob_passthru('user=admin php api/index.php setup/common');
    ob_passthru('user=admin php api/index.php setup/users');
    ob_passthru('user=admin php api/index.php setup/certs');
    ob_passthru('user=admin php api/index.php setup/company');
    ob_passthru('user=admin php api/index.php setup/emails');
    ob_passthru('user=admin php api/index.php setup/crm');
    ob_passthru('user=admin php api/index.php setup/hr');
    ob_passthru('user=admin php api/index.php setup/purchases');
    ob_passthru('user=admin php api/index.php setup/sales');
    chdir($public);
}

// Publish the public directory of the instance
require __DIR__ . '/demos_sync.php';
demos_sync($private, $public);

// Redirects to the real access url
echo <<<HTML
  <script>
    window.location.href = "$hash/?user=admin&pass=admin";
  </script>
</body>
</html>
HTML;
die();

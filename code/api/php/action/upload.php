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

/**
 * Add files action
 *
 * This file implements the delete files action, requires a POST JSON request
 * with an array of files, and each array must contain the follow entries:
 * id, name, size, type, data, error, file, hash
 *
 * This action checks that not error is found, get the data and clear the
 * data element of the array, check the prefix of the data using the type,
 * check the size of the data, and then, set the file and hash to the
 * array and store the file in the upload directory
 *
 * This action checks that not error is found, checks the file element, the
 * size of the file, the hash of the file, and then, remove the file and
 * clear the file and hash element of the array
 *
 * @file  => array that contains the follow elements:
 * @id    => unique id that is used by the client to identify the response
 * @app   => the hash, used to know the app from where the file is uploaded
 * @name  => the name of the file
 * @size  => the size of the file
 * @type  => the type of the file
 * @data  => the contents of the file encoded as inline base64
 * @error => the error in case of errors
 * @file  => this field is used here to put the local filename used in the file
 * @hash  => this field contains the hash of the contents of the file
 */

db_connect();
$user_id = current_user();
if (!$user_id) {
    show_json_error('Permission denied', ['status' => 401]);
}

$file = get_data('json');
if (!count($file)) {
    show_json_error('file not found', ['status' => 400]);
}

require_once 'php/lib/upload.php';

$array = ['id', 'app', 'name', 'size', 'type', 'data', 'error', 'file', 'hash'];
foreach ($array as $key => $val) {
    if (isset($file[$val])) {
        unset($array[$key]);
    }
}
if (count($array)) {
    show_json_error('Missing ' . implode(', ', $array), ['status' => 400]);
}
if ($file['error'] !== '') {
    show_json_error($file['error'], ['status' => 400]);
}

// Do the action
switch (get_data('rest/1')) {
    case 'addfile':
        $file = add_upload_file($file);
        break;
    case 'delfile':
        $file = del_upload_file($file);
        break;
    default:
        show_php_error(['phperror' => 'Unknown action']);
}

output_handler_json($file);

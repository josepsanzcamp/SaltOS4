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
 * Output helper module
 *
 * This file contains useful functions related to the output of the SaltOS, allow to send contents to
 * the clients using the specified format and configuration, useful to return contents, too implement
 * a specific output for the json format that is the most format used by the new SaltOS
 */

/**
 * Output Handler
 *
 * This function is intended to send data to the output channel, and can have
 * the follow arguments:
 *
 * @array    => array with the follow pairs of key val
 * @data     => contents that you want to send to the output channel
 * @type     => content type header used
 * @status   => the http status of the answer, 200 by default
 * @compress => boolean to compress the data, true by default, the images are already compressed
 */
function output_handler($array)
{
    $data = isset($array['data']) ? $array['data'] : '';
    $type = isset($array['type']) ? $array['type'] : '';
    $status = isset($array['status']) ? $array['status'] : 200;
    $compress = isset($array['compress']) ? $array['compress'] : true;
    if ($type === '') {
        show_php_error(['phperror' => 'output_handler requires the type parameter']);
    }
    __output_status($status);
    __output_header('X-About: ' . get_name_version_revision());
    // The responses are never sniffed as other types, shown inside frames of other sites or
    // loaded by other sites
    __output_header('X-Content-Type-Options: nosniff');
    __output_header('X-Frame-Options: SAMEORIGIN');
    __output_header("Content-Security-Policy: frame-ancestors 'self'");
    __output_header('Cross-Origin-Resource-Policy: same-origin');
    $accept = [];
    if ($compress) {
        $accept = __output_encodings(get_server('HTTP_ACCEPT_ENCODING'));
    }
    if (in_array('zstd', $accept, true) && function_exists('zstd_compress')) {
        __output_header('Content-Encoding: zstd');
        __output_header('Vary: Accept-Encoding');
        $data = zstd_compress($data, 1);
    } elseif (in_array('br', $accept, true) && function_exists('brotli_compress')) {
        __output_header('Content-Encoding: br');
        __output_header('Vary: Accept-Encoding');
        $data = brotli_compress($data, 1);
    } elseif (in_array('gzip', $accept, true) && function_exists('gzencode')) {
        __output_header('Content-Encoding: gzip');
        __output_header('Vary: Accept-Encoding');
        $data = gzencode($data, 1);
    } elseif (in_array('deflate', $accept, true) && function_exists('gzdeflate')) {
        __output_header('Content-Encoding: deflate');
        __output_header('Vary: Accept-Encoding');
        $data = gzdeflate($data, 1);
    }
    // The answers are dynamic, so the browsers and the proxies never store or transform them
    __output_header('Cache-Control: no-store, no-transform');
    __output_header("Content-Type: $type");
    __output_header('Content-Length: ' . strlen($data));
    echo $data;
    pcov_stop();
    // @codeCoverageIgnoreStart
    die();
    // @codeCoverageIgnoreEnd
}

/**
 * Output encodings helper
 *
 * This function returns the names of the encodings accepted by the client, reading the
 * Accept-Encoding header as a list, and removing the encodings with a zero quality, as gzip;q=0
 *
 * @header => The contents of the Accept-Encoding header
 */
function __output_encodings($header)
{
    $accept = [];
    foreach (explode(',', strtolower(strval($header))) as $item) {
        $item = array_map('trim', explode(';', $item));
        $quality = 1;
        foreach (array_slice($item, 1) as $param) {
            if (str_starts_with($param, 'q=')) {
                $quality = floatval(substr($param, 2));
            }
        }
        if ($item[0] !== '' && $quality > 0) {
            $accept[] = $item[0];
        }
    }
    return $accept;
}

/**
 * Output status helper
 *
 * This function sends the http status of the answer, and is a filter to ignore it when CLI
 * SAPI is detected, the last status sent is the one of the answer, and the 405 also sends
 * the allowed methods, because the API only allows GET and POST
 *
 * @status => The http status of the answer
 */
function __output_status($status)
{
    if (get_data('server/request_method') === 'CLI') {
        return;
    }
    http_response_code($status);
    if ($status === 405) {
        __output_header('Allow: GET, POST');
    }
}

/**
 * Output header helper
 *
 * This function is a filter to ignore the headers when CLI SAPI is detected
 *
 * @header  => The header that do you want to send to the client
 * @replace => The boolean used as replace in the original function, true by default
 */
function __output_header($header, $replace = true)
{
    if (get_data('server/request_method') === 'CLI') {
        return;
    }
    header($header, $replace);
}

/**
 * Output Handler JSON
 *
 * This function allow to quickly send json output, the unique argument that it
 * requires is the data that you want to send
 *
 * @array => content to convert to json and send to the output channel
 * @extra => an optional array with these options:
 *           status => the http status of the answer, only sent when it is present, the
 *                     output_handler uses the 200 by default
 *
 * Notes:
 *
 * This function is able to generate a pretty output when stdout is connected to
 * a terminal, intended to be used by humans, in other cases, the output will be
 * minified.
 */
function output_handler_json($array, $extra = [])
{
    $options = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    if (function_exists('posix_isatty') && defined('STDOUT') && posix_isatty(STDOUT)) {
        $data = json_encode($array, $options | JSON_PRETTY_PRINT) . "\n";
        $data = json_colorize($data);
    } else {
        $data = json_encode($array, $options);
    }
    $output = [
        'data' => $data,
        'type' => 'application/json',
    ];
    if (isset($extra['status'])) {
        $output['status'] = $extra['status'];
    }
    output_handler($output);
}

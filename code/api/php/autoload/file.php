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
 * File utils helper module
 *
 * This fie contains useful functions related to the file usage, allow to manage directories, files,
 * caches, paths, permissions, remote files and more
 */

/**
 * Get Directory
 *
 * This function returns the directory configured to the key requested, too can define a default
 * value, useful when the configuration still not loaded and SaltOS need some directory to do
 * something as store data in the log file, for example
 *
 * @key => the key used in get_config to request the configured directory
 */
function get_directory($key)
{
    $dir = get_config($key);
    if (is_attr_value($dir)) {
        $dir = eval_attr($dir);
    }
    if ($dir === null) {
        return $dir;
    }
    if ($dir === '') {
        return $dir;
    }
    if (substr($dir, -1, 1) !== '/') {
        $dir .= '/';
    }
    return $dir;
}

/**
 * Get Temp File
 *
 * This function is intended to get a unique temporary file, used for temporary
 * purposes as put contents to be used as input in a command
 *
 * @ext => the extension of the temporary file, useful for some commands that
 *         try to detect the contents using the extension
 *
 * Notes:
 *
 * This function uses the dirs/tempdir config key
 */
function get_temp_file($ext = '')
{
    if ($ext === '') {
        $ext = '.tmp';
    }
    if (substr($ext, 0, 1) !== '.') {
        $ext = '.' . $ext;
    }
    $dir = get_directory('dirs/tempdir') ?? getcwd_protected() . '/data/temp/';
    for (;;) {
        $uniqid = get_unique_id_md5();
        $file = $dir . $uniqid . $ext;
        if (!file_exists($file)) {
            break;
        }
    }
    return $file;
}

/**
 * Get Cache File
 *
 * This function is intended to get a cache filename, used for caching purposes
 *
 * @data => data used to compute the hash used by the cache, can be an string or
 *          an array with lot of contents
 * @ext  => extension of the cache filename
 *
 * Notes:
 *
 * This function uses the dirs/cachedir config key
 */
function get_cache_file($data, $ext = '')
{
    if (is_array($data)) {
        $data = serialize($data);
    }
    if ($ext === '') {
        $ext = strtolower(extension($data));
    }
    if ($ext === '') {
        $ext = '.tmp';
    }
    if (substr($ext, 0, 1) !== '.') {
        $ext = '.' . $ext;
    }
    $dir = get_directory('dirs/cachedir') ?? getcwd_protected() . '/data/cache/';
    $file = $dir . md5($data) . $ext;
    return $file;
}

/**
 * Cache Exists
 *
 * This function check the existence of valid cache by comparing the timestamp
 * of the filemtime between the cache file and all files of the second argument
 *
 * @cache => cache filename
 * @files => array of files that are considered as dependencies of the cache
 */
function cache_exists($cache, $files)
{
    if (!file_exists($cache) || !is_file($cache)) {
        return false;
    }
    $mtime1 = filemtime($cache);
    if (!is_array($files)) {
        $files = [$files];
    }
    foreach ($files as $file) {
        if (!file_exists($file) || !is_file($file)) {
            return false;
        }
        $mtime2 = filemtime($file);
        if ($mtime2 >= $mtime1) {
            return false;
        }
    }
    return true;
}

/**
 * URL Get Contents
 *
 * This file is an equivalent of the file_get_contents but intended to be used
 * for request remote files using protocols as http or https
 *
 * @url => the url that you want to retrieve
 *
 * Notes:
 *
 * This function only returns the body of the request, if you are interested
 * to get the headers of the request, try to use the __url_get_contents
 */
function url_get_contents($url)
{
    // Check scheme
    $scheme = parse_url($url, PHP_URL_SCHEME);
    if (!$scheme) {
        $url = 'http://' . $url;
    }
    // Do the request
    $response = __url_get_contents($url);
    // Return response's body
    return $response['body'];
}

/**
 * URL Get Contents helper
 *
 * This file is an equivalent of the file_get_contents but intended to be used
 * for request remote files using protocols as http or https
 *
 * @url     => the url that you want to retrieve
 * @args    => Array of arguments, explained in the follow lines
 * @cookies => an array with the cookies to be restored before send the request
 * @_method => method used in the request
 * @values  => an array with the post values, useful when you want to send a POST
 *             request with pairs of variables and values
 * @headers => an array with the headers to be send in the request
 * @body    => the full body used of the request, useful when you want to send a
 *             json file in the body instead of pairs of keys vals
 * @follow  => false to return the redirections instead of following them
 * @resolve => an array of host:port:address used instead of the DNS, to connect
 *             to an address that has been checked before
 * @timeout => maximum seconds of the whole request, without limit by default
 *
 * This function returns an array with four elements, body, headers, cookies and code
 */
function __url_get_contents($url, $args = [])
{
    $void = [
        'body' => '',
        'headers' => [],
        'cookies' => [],
        'code' => 0,
    ];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $args['follow'] ?? true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    if (isset($args['resolve'])) {
        curl_setopt($ch, CURLOPT_RESOLVE, $args['resolve']);
    }
    if (isset($args['timeout'])) {
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $args['timeout']);
        curl_setopt($ch, CURLOPT_TIMEOUT, $args['timeout']);
    }
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_SSL_ENABLE_ALPN, false); // to solve cloudflare 403 forbidden
    if (isset($args['cookies'])) {
        $cookies = http_build_query($args['cookies'], '', '; ');
        curl_setopt($ch, CURLOPT_COOKIE, $cookies);
    }
    if (isset($args['method'])) {
        $method = strtoupper($args['method']);
        if ($method === 'HEAD') {
            curl_setopt($ch, CURLOPT_NOBODY, true);
        } else {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }
    }
    if (isset($args['values'])) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $args['values']);
    }
    if (isset($args['body'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $args['body']);
    }
    if (isset($args['headers'])) {
        $headers = [];
        $user_agent = false;
        foreach ($args['headers'] as $key => $val) {
            $key2 = strtolower($key);
            if ($key2 === 'user-agent') {
                curl_setopt($ch, CURLOPT_USERAGENT, $val);
                $user_agent = true;
            } elseif ($key2 === 'referer') {
                curl_setopt($ch, CURLOPT_REFERER, $val);
            } elseif ($key2 === 'accept-encoding') {
                curl_setopt($ch, CURLOPT_ACCEPT_ENCODING, $val);
            } else {
                $headers[] = "$key: $val";
            }
        }
        if (!$user_agent) {
            curl_setopt($ch, CURLOPT_USERAGENT, get_name_version_revision());
        }
        if (count($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
    }
    $response = curl_exec($ch);
    if ($response === false) {
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        return array_merge($void, ['error' => "error $errno: $error"]);
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $size);
    $body = substr($response, $size);
    // parse headers
    $headers = explode("\r\n", trim($headers));
    $temp = [];
    foreach ($headers as $header) {
        $header = explode(': ', $header, 2);
        if (!isset($header[1])) {
            $header[1] = '';
        }
        $header[0] = trim($header[0]);
        if ($header[0] === '') {
            continue;
        }
        $header[1] = trim($header[1]);
        $temp[$header[0]] = $header[1];
    }
    $headers = $temp;
    // parse cookies
    $key = array_key_search('set-cookie', $headers);
    $cookies = $headers[$key] ?? '';
    unset($headers[$key]);
    $temp = [];
    if ($cookies === '') {
        $cookies = [];
    } else {
        $cookies = explode(';', $cookies);
    }
    foreach ($cookies as $cookie) {
        $cookie = explode('=', $cookie, 2);
        if (!isset($cookie[1])) {
            $cookie[1] = '';
        }
        $cookie[0] = trim($cookie[0]);
        if ($cookie[0] === '') {
            continue;
        }
        $cookie[1] = trim($cookie[1]);
        $temp[$cookie[0]] = $cookie[1];
    }
    $cookies = $temp;
    // end
    return [
        'body' => $body,
        'headers' => $headers,
        'cookies' => $cookies,
        'code' => $code,
    ];
}

/**
 * Extension
 *
 * This function returns the PATHINFO_EXTENSION of the file
 *
 * @file => file used in the pathinfo call
 */
function extension($file)
{
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    preg_match('/^[a-zA-Z0-9]+/', $ext, $matches);
    return $matches[0] ?? '';
}

/**
 * Encode Bar Chars File
 *
 * This function is equivalent to encode_bad_chars but intended to be used
 * with filenames, in this case, the extension and the rest of the filename
 * will be encoded separately and the return value will contain the dot
 * separating the filename with the extension
 *
 * @file => filename used in the encode process
 */
function encode_bad_chars_file($file)
{
    $file = strrev($file);
    $file = explode('.', $file, 2);
    foreach ($file as $key => $val) {
        // Exists multiple strrev to prevent UTF8 data lost
        $file[$key] = strrev(encode_bad_chars(strrev($val)));
    }
    $file = implode('.', $file);
    $file = strrev($file);
    return $file;
}

/**
 * Realpath Protected
 *
 * This function returns the realpath of the path, this version of the function
 * allow to return the path of an unexistent file, this is useful when do you
 * want to get the realpath of a unexistent file, for example, to the output of
 * a command that must to generate the file but at the moment of the execution
 * of this function the file is not found
 *
 * @path => path used in the realpath call
 */
function realpath_protected($path)
{
    return realpath(dirname($path)) . '/' . basename($path);
}

/**
 * Getcwd Protected
 *
 * This function returns the same result that the getcwd function but checking
 * that the result is not an slash, this is an issue in some cases caused by
 * permissions problems, and a good solution for this cases is to get the directory
 * of the script as current work directory
 */
function getcwd_protected()
{
    $dir = getcwd();
    if (in_array($dir, [false, '', '/'], true)) {
        $dir = dirname(get_server('SCRIPT_FILENAME'));
    }
    return $dir;
}

/**
 * Glob Protected
 *
 * This function returns the same result that the glob function but checking
 * that the result is an array, if glob fails or not get a files by the pattern,
 * can return other values that an array, and this can cause problems if you are
 * expecting an array to iterate in each element, this function prevent this
 * problem
 *
 * @pattern => pattern used in the glob command
 */
function glob_protected($pattern)
{
    $array = glob($pattern);
    return is_array($array) ? $array : [];
}

/**
 * Chmod Protected
 *
 * This function tries to change the mode of the file using the chmod function
 * only if the fileperms of the file are different that the requested mode and
 * the fileowner of the file is the same user that is executing the script
 *
 * @file => file used by the chmod function
 * @mode => mode used by the chmod function
 */
function chmod_protected($file, $mode)
{
    clearstatcache(); // needed to see changes
    if (!is_readable($file)) {
        return false;
    }
    if ((fileperms($file) & 0777) === $mode) {
        return false;
    }
    if (fileowner($file) !== posix_getuid()) {
        return false;
    }
    chmod($file, $mode);
    return true;
}

/**
 * Fsockopen Protected
 *
 * This function is only used by the httpclient library to avois problems with
 * the certificates validations
 *
 * Ths arguments is the same that the fsockopen function, in this case, the
 * function uses the stream_socket_client to emulate the original fsockopen
 */
function fsockopen_protected($hostname, $port, &$errno = 0, &$errstr = '', $timeout = null)
{
    if ($timeout === null) {
        $timeout = floatval(ini_get('default_socket_timeout'));
    }
    return stream_socket_client(
        $hostname . ':' . $port,
        $errno,
        $errstr,
        $timeout,
        STREAM_CLIENT_CONNECT,
        stream_context_create(
            [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ]
        )
    );
}

/**
 * File with hash
 *
 * This function returns the name of the file adding as argument the sha384 hash
 * of the file for the http/https requests, using the format of the integrity
 * attribute (sha384-base64), this allow to helps the browser to know when the
 * file has changed and to check its contents, the hash is of the file that the
 * browser receives, the one of the public directory when it exists
 *
 * @file => the file that you want to add the hash querystring argument
 *
 * Notes:
 *
 * The file is returned without hash when it is not a local file, as an url, a data
 * uri or an empty value, for example the brand image of the config of an instance
 */
function file_with_hash($file)
{
    $public = __public_file($file);
    if (!is_file($public)) {
        return $file;
    }
    return $file . '?sha384-' . base64_encode(hash_file('sha384', $public, true));
}

/**
 * File with min
 *
 * This function returns the name of the file adding the .min. between the
 * filename and the extension of the file if the .min. file exists, in the public
 * directory, where make web writes the minified files of the apps, or next to
 * the file
 *
 * @file => the file that you want to add the .min. part if exists
 */
function file_with_min($file)
{
    $ext = extension($file);
    $minfile = str_replace(".$ext", ".min.$ext", $file);
    if (file_exists(__public_file($minfile))) {
        $file = $minfile;
    }
    return $file;
}

/**
 * Public file
 *
 * This function returns the path of the file in the public directory, next to the
 * api directory, when it exists, otherwise the file, the paths of the files that the
 * browser loads are the paths of the public directory
 *
 * @file => the path of the file, relative to the public directory
 */
function __public_file($file)
{
    $public = "../public/$file";
    if (file_exists($public)) {
        return $public;
    }
    return $file;
}

/**
 * File Get Contents Protected
 *
 * This function call the original file_get_contents and returns the buffer
 * returned by the original function, the main idea of this function is to
 * protect the caller to prevent I/O errors like "nohup php index.php" when
 *
 * @args => the original arguments are passed to the file_get_contents
 */
function file_get_contents_protected(...$args)
{
    overload_error_handler('file_get_contents');
    $buffer = file_get_contents(...$args);
    restore_error_handler();
    return $buffer;
}

/**
 * Get human size
 *
 * This function returns an string containing the size in human format
 *
 * @size => the number of bytes to convert to human format
 * @pre  => string added between the number and the unit letter
 * post  => string added after the unit letter at the end
 */
function get_human_size($size, $pre = '', $post = '')
{
    if ($size >= 1073741824) {
        $size = round($size / 1073741824, 2) . $pre . 'G' . $post;
    } elseif ($size >= 1048576) {
        $size = round($size / 1048576, 2) . $pre . 'M' . $post;
    } elseif ($size >= 1024) {
        $size = round($size / 1024, 2) . $pre . 'K' . $post;
    } else {
        $size = round($size, 2) . $pre . $post;
    }
    return $size;
}

/**
 * File put contents with pid
 *
 * This function is an equivalent of the file_put_contents but writing the data
 * in a temporary file and renaming it to the requested file, the rename is an
 * atomic operation, and this guarantees that other processes that read the file
 * at the same time get the old contents or the new contents, never a partial
 * file
 *
 * The temporary file uses the pid of the process as suffix, this allow that
 * multiple processes write the same file at the same time without a semaphore,
 * because each process uses their own temporary file
 *
 * @file => the file that you want to write
 * @data => the contents that you want to write to the file
 *
 * Notes:
 *
 * This function returns the same result that the file_put_contents function
 */
function file_put_contents_with_pid($file, $data)
{
    $pid = getmypid();
    $bytes = file_put_contents("$file.$pid", $data);
    rename("$file.$pid", $file);
    return $bytes;
}

/**
 * File Put Contents PHP
 *
 * This function writes the data as a php file that returns it, this allow to
 * load the data using an include, and when opcache is enabled, the arrays are
 * kept in the shared memory as immutable arrays, and the include returns them
 * without copying or decoding anything
 *
 * The file is written using the file_put_contents_with_pid to do an atomic
 * operation, the opcache entry is not invalidated because the invalidation only
 * reaches the opcache of the current process (not the php-fpm workers when the
 * file is written by the cli) and depends on opcache.restrict_api, instead of
 * this, the name of the file must change when its contents change, as the
 * get_cache_file function does when it receives the contents of the source
 * file
 *
 * @file => the file that you want to write
 * @data => the data that you want to write to the file
 *
 * Notes:
 *
 * The data must contain only scalars and arrays, because the var_export is
 * used to generate the php code
 */
function file_put_contents_php($file, $data)
{
    file_put_contents_with_pid($file, "<?php\n\nreturn " . var_export($data, true) . ";\n");
    chmod_protected($file, 0666);
}

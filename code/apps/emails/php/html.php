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
 * Html helper module
 *
 * This file contain useful html helper functions
 */

/**
 * Defines section
 *
 * This defines allow to define some useful needed resources by this file.
 */
define('__GIF_IMAGE__', 'data:image/gif;base64,R0lGODlhCgABAIABAOns7////ywAAAAACgABAAACA4SPBQA7');
define('__CHARS_MAP__', ['&' => '&amp;', '+' => '&#43;']);

/**
 * Remove Script Tag
 *
 * This function tries to remove all <script> tags of the string
 *
 * @temp => the string that you want to process
 */
function remove_script_tag($html)
{
    $html = preg_replace('@<script[^>]*?.*?</script>@siu', '', $html);
    return $html;
}

/**
 * Remove Style Tag
 *
 * This function tries to remove all <style> tags of the string
 *
 * @temp => the string that you want to process
 */
function remove_style_tag($html)
{
    $html = preg_replace('@<style\b[^>]*?.*?</style>@siu', '', $html);
    return $html;
}

/**
 * Remove Comment Tag
 *
 * This function tries to remove all <!-- --> tags of the string
 *
 * @temp => the string that you want to process
 */
function remove_comment_tag($html)
{
    $html = preg_replace('@<!--[^>]*?.*?-->@siu', '', $html);
    return $html;
}

/**
 * Remove Meta Tag
 *
 * This function tries to remove all <meta > tags of the string
 *
 * @temp => the string that you want to process
 */
function remove_meta_tag($html)
{
    if (trim($html) === '') {
        return $html;
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Trick
    $dom->loadHTML($html);
    libxml_clear_errors(); // Trick
    $items = $dom->getElementsByTagName('meta');
    foreach ($items as $item) {
        foreach ($item->attributes as $attribute) {
            if (strpos($attribute->value, '>') !== false) {
                $from = $attribute->value;
                $to = str_replace('>', '', $attribute->value);
                $html = str_replace($from, $to, $html);
            }
        }
    }
    $html = preg_replace('@<meta\b[^>]*?.*?>@siu', '', $html);
    return $html;
}

/**
 * Remove Link Tag
 *
 * This function tries to remove all <link > tags of the string
 *
 * @temp => the string that you want to process
 */
function remove_link_tag($html)
{
    if (trim($html) === '') {
        return $html;
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Trick
    $dom->loadHTML($html);
    libxml_clear_errors(); // Trick
    $items = $dom->getElementsByTagName('link');
    foreach ($items as $item) {
        foreach ($item->attributes as $attribute) {
            if (strpos($attribute->value, '>') !== false) {
                $from = $attribute->value;
                $to = str_replace('>', '', $attribute->value);
                $html = str_replace($from, $to, $html);
            }
        }
    }
    $html = preg_replace('@<link\b[^>]*?.*?>@siu', '', $html);
    return $html;
}

/**
 * Inline Img Tag
 *
 * This function tries to convert all imgs to an inline imgs
 *
 * @temp => the string that you want to process
 */
function inline_img_tag($html)
{
    if (trim($html) === '') {
        return $html;
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Trick
    $dom->loadHTML($html);
    libxml_clear_errors(); // Trick
    $items = $dom->getElementsByTagName('img');
    foreach ($items as $item) {
        $src = $item->getAttribute('src');
        $img = __inline_img_helper($src);
        if ($img === $src) {
            continue;
        }
        $froms = [
            $src,
            str_replace_assoc(__CHARS_MAP__, $src),
            htmlspecialchars($src),
        ];
        $froms = array_unique($froms);
        foreach ($froms as $from) {
            $html = str_replace_one($from, $img, $html);
        }
    }
    return $html;
}

/**
 * Inline Img Style
 *
 * This function tries to convert all imgs to an inline imgs
 *
 * @temp => the string that you want to process
 */
function inline_img_style($html)
{
    if (trim($html) === '') {
        return $html;
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Trick
    $dom->loadHTML($html);
    libxml_clear_errors(); // Trick
    $items = $dom->getElementsByTagName('*');
    foreach ($items as $item) {
        $style = $item->getAttribute('style');
        preg_match_all('/url\((.*?)\)/', $style, $matches);
        if (!count($matches[1])) {
            continue;
        }
        foreach ($matches[1] as $src) {
            $src = trim($src, '"\''); // Remove surrounding quotes
            $img = __inline_img_helper($src);
            if ($img === $src) {
                continue;
            }
            $froms = [
                $src,
                str_replace_assoc(__CHARS_MAP__, $src),
                htmlspecialchars($src),
            ];
            $froms = array_unique($froms);
            foreach ($froms as $from) {
                $html = str_replace_one($from, $img, $html);
            }
        }
    }
    return $html;
}

/**
 * Inline Img Background
 *
 * This function tries to convert all imgs to an inline imgs
 *
 * @temp => the string that you want to process
 */
function inline_img_background($html)
{
    if (trim($html) === '') {
        return $html;
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Trick
    $dom->loadHTML($html);
    libxml_clear_errors(); // Trick
    $items = $dom->getElementsByTagName('*');
    foreach ($items as $item) {
        $src = $item->getAttribute('background');
        if ($src === '') {
            continue;
        }
        $img = __inline_img_helper($src);
        if ($img === $src) {
            continue;
        }
        $froms = [
            $src,
            str_replace_assoc(__CHARS_MAP__, $src),
            htmlspecialchars($src),
        ];
        $froms = array_unique($froms);
        foreach ($froms as $from) {
            $html = str_replace_one($from, $img, $html);
        }
    }
    return $html;
}

/**
 * Inline Image Helper
 *
 * This function fetches and processes image URLs, ensuring compatibility and resizing
 * where necessary. It also manages caching and handles errors gracefully.
 *
 * @src => Image source URL or path.
 *
 * Returns the inline image data or a placeholder GIF in case of errors.
 */
function __inline_img_helper($src)
{
    $src = trim($src);
    $scheme = parse_url($src, PHP_URL_SCHEME);
    if (!in_array($scheme, ['https', 'http'], true)) {
        return $src;
    }
    $cache = get_cache_file($src, '.b64');
    if (file_exists($cache)) {
        return mime_inline('file/b64', basename($cache));
    }
    $error = get_cache_file($src, '.err');
    if (file_exists($error)) {
        return __GIF_IMAGE__;
    }
    $data = __inline_img_fetch($src);
    if ($data['code'] === 200) {
        $key = array_key_search('content-type', $data['headers']);
        if (isset($data['headers'][$key])) {
            $type = $data['headers'][$key];
        } else {
            $type = saltos_content_type_from_string($data['body']);
        }
        $type0 = saltos_content_type0($type);
        if (in_array($type0, ['image', 'application'], true)) {
            $hash1 = md5($data['body']);
            require_once 'php/lib/gdlib.php';
            $data['body'] = image_resize($data['body'], 1000);
            $hash2 = md5($data['body']);
            if ($hash1 !== $hash2) {
                $type = 'image/jpeg';
            }
            $img = mime_inline($type, $data['body']);
            file_put_contents_with_pid($cache, $img);
            chmod_protected($cache, 0666);
            return mime_inline('file/b64', basename($cache));
        }
    }
    file_put_contents($error, sprintr([
        'src' => $src,
        'data' => $data,
    ]));
    chmod_protected($error, 0666);
    return __GIF_IMAGE__;
}

/**
 * Inline Image Fetch
 *
 * This function downloads a remote image of an email, the url is written by the sender, so
 * each address is checked before the connection and the redirections are followed one by
 * one, to prevent that the server is used to reach itself or the services of its network
 *
 * @src => Image source URL
 *
 * Returns the response of __url_get_contents, or a void response when it is not allowed
 */
function __inline_img_fetch($src)
{
    $void = ['body' => '', 'headers' => [], 'cookies' => [], 'code' => 0];
    for ($hop = 0; $hop < 5; $hop++) {
        $url = parse_url($src);
        $scheme = strtolower($url['scheme'] ?? '');
        $host = strtolower(trim($url['host'] ?? '', '[]'));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return $void;
        }
        $port = intval($url['port'] ?? ($scheme === 'https' ? 443 : 80));
        $addr = __inline_img_address($host, $port);
        if ($addr === '') {
            return $void;
        }
        // Headers added to resolve Akamai 403 forbidden errors
        $data = __url_get_contents($src, [
            'headers' => [
                'User-Agent' => get_data('server/user_agent'),
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => get_data('server/lang'),
                'Accept-Encoding' => 'gzip, deflate, br, zstd',
            ],
            'follow' => false,
            'timeout' => 10,
            'resolve' => ["$host:$port:" . (str_contains($addr, ':') ? "[$addr]" : $addr)],
        ]);
        if (!in_array($data['code'], [301, 302, 303, 307, 308], true)) {
            return $data;
        }
        $key = array_key_search('location', $data['headers']);
        $location = strval($data['headers'][$key] ?? '');
        if (str_starts_with($location, '//')) {
            $location = "$scheme:$location";
        } elseif (str_starts_with($location, '/')) {
            $origin = $url['host'] . (isset($url['port']) ? ":$port" : '');
            $location = "$scheme://$origin$location";
        }
        $src = $location;
    }
    return $void;
}

/**
 * Inline Image Address
 *
 * This function resolves the host of a remote image and returns the address used to
 * connect, or an empty string when it is not allowed: the server itself and the link local
 * addresses are never allowed, the private networks only when the host or the address is
 * listed in emails/imageshosts, and the public addresses only in the ports 80 and 443
 *
 * @host => Host of the url
 * @port => Port of the url
 */
function __inline_img_address($host, $port)
{
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $addrs = [$host];
    } else {
        $addrs = gethostbynamel($host) ?: [];
        if (!count($addrs)) {
            $addrs = array_column(dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');
        }
    }
    $allowed = strtolower(strval(get_config('emails/imageshosts')));
    $allowed = array_filter(array_map('trim', explode(',', $allowed)));
    foreach ($addrs as $addr) {
        // All the addresses of the host must be valid, the connection uses the first one
        if (!filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE)) {
            return '';
        }
        $public = filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) &&
            !__inline_img_network($addr, '100.64.0.0/10');
        if ($public && !in_array($port, [80, 443], true)) {
            return '';
        }
        $listed = in_array($host, $allowed, true) ||
            count(array_filter($allowed, fn($rule) => __inline_img_network($addr, $rule)));
        if (!$public && !$listed) {
            return '';
        }
    }
    return $addrs[0] ?? '';
}

/**
 * Inline Image Network
 *
 * This function returns true if the address is the rule, or is inside the network of the
 * rule when it is written as address/bits
 *
 * @addr => IPv4 or IPv6 address
 * @rule => Address or network, as 192.168.1.20 or 192.168.1.0/24
 */
function __inline_img_network($addr, $rule)
{
    [$net, $bits] = array_pad(explode('/', $rule, 2), 2, null);
    $addr = @inet_pton($addr);
    $net = @inet_pton($net);
    if ($addr === false || $net === false || strlen($addr) !== strlen($net)) {
        return false;
    }
    $bits = $bits === null ? strlen($addr) * 8 : intval($bits);
    $bytes = intdiv($bits, 8);
    if (substr($addr, 0, $bytes) !== substr($net, 0, $bytes)) {
        return false;
    }
    $rest = $bits % 8;
    if (!$rest) {
        return true;
    }
    $mask = chr((0xff << (8 - $rest)) & 0xff);
    return ($addr[$bytes] & $mask) === ($net[$bytes] & $mask);
}

/**
 * Extract Inline Images from Tags
 *
 * This function extracts inline images from HTML `<img>` tags and replaces their `src`
 * attributes with `cid` references for email compatibility.
 *
 * @html => HTML content to parse.
 *
 * Returns the modified HTML content and an array of image files.
 */
function extract_img_tag($html)
{
    if (trim($html) === '') {
        return [$html, []];
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Suppress warnings
    $dom->loadHTML($html);
    libxml_clear_errors(); // Clear warnings
    $items = $dom->getElementsByTagName('img');
    $files = [];
    foreach ($items as $item) {
        $src = $item->getAttribute('src');
        $img = mime_extract(__inline_img_helper($src));
        if ($img['data'] === '' || $img['type'] === '') {
            continue;
        }
        $hash = md5($img['data']);
        $files[$hash] = $img;
        $html = str_replace_one($src, "cid:$hash", $html);
    }
    return [$html, $files];
}

/**
 * Extract Inline Images from Styles
 *
 * This function extracts images embedded in CSS `style` attributes and replaces them
 * with `cid` references for email compatibility.
 *
 * @html => HTML content to parse.
 *
 * Returns the modified HTML content and an array of image files.
 */
function extract_img_style($html)
{
    if (trim($html) === '') {
        return [$html, []];
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Suppress warnings
    $dom->loadHTML($html);
    libxml_clear_errors(); // Clear warnings
    $items = $dom->getElementsByTagName('*');
    $files = [];
    foreach ($items as $item) {
        $style = $item->getAttribute('style');
        preg_match_all('/url\((.*?)\)/', $style, $matches);
        if (!count($matches[1])) {
            continue;
        }
        foreach ($matches[1] as $src) {
            $src = trim($src, '"\''); // Remove surrounding quotes
            $img = mime_extract(__inline_img_helper($src));
            if ($img['data'] === '' || $img['type'] === '') {
                continue;
            }
            $hash = md5($img['data']);
            $files[$hash] = $img;
            $html = str_replace_one($src, "cid:$hash", $html);
        }
    }
    return [$html, $files];
}

/**
 * Extract Inline Images from Backgrounds
 *
 * This function extracts images embedded in HTML `background` attributes and replaces them
 * with `cid` references for email compatibility.
 *
 * @html => HTML content to parse.
 *
 * Returns the modified HTML content and an array of image files.
 */
function extract_img_background($html)
{
    if (trim($html) === '') {
        return [$html, []];
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Suppress warnings
    $dom->loadHTML($html);
    libxml_clear_errors(); // Clear warnings
    $items = $dom->getElementsByTagName('*');
    $files = [];
    foreach ($items as $item) {
        $src = $item->getAttribute('background');
        if ($src === '') {
            continue;
        }
        $img = mime_extract(__inline_img_helper($src));
        if ($img['data'] === '' || $img['type'] === '') {
            continue;
        }
        $hash = md5($img['data']);
        $files[$hash] = $img;
        $html = str_replace_one($src, "cid:$hash", $html);
    }
    return [$html, $files];
}

/**
 * Fix Image Tags
 *
 * This function processes `<img>` tags in the given HTML to replace non-inline image `src` attributes
 * with a placeholder image (`__GIF_IMAGE__`), ensuring compatibility and avoiding external dependencies.
 *
 * @html => The HTML content to process.
 *
 * Returns the updated HTML content with fixed image tags.
 */
function fix_img_tag($html)
{
    if (trim($html) === '') {
        return $html;
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Suppress warnings
    $dom->loadHTML($html);
    libxml_clear_errors(); // Clear warnings
    $items = $dom->getElementsByTagName('img');
    foreach ($items as $item) {
        $src = $item->getAttribute('src');
        $scheme = parse_url($src, PHP_URL_SCHEME);
        if (in_array($scheme, ['data'], true)) {
            continue; // Skip inline images
        }
        $froms = [
            $src,
            str_replace_assoc(__CHARS_MAP__, $src),
            htmlspecialchars($src),
        ];
        $froms = array_unique($froms);
        foreach ($froms as $from) {
            $html = str_replace_one($from, __GIF_IMAGE__, $html);
        }
    }
    return $html;
}

/**
 * Fix Image Styles
 *
 * This function processes CSS `style` attributes in HTML elements to replace non-inline image URLs
 * within `url()` properties with a placeholder image (`__GIF_IMAGE__`).
 *
 * @html => The HTML content to process.
 *
 * Returns the updated HTML content with fixed image styles.
 */
function fix_img_style($html)
{
    if (trim($html) === '') {
        return $html;
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Suppress warnings
    $dom->loadHTML($html);
    libxml_clear_errors(); // Clear warnings
    $items = $dom->getElementsByTagName('*');
    foreach ($items as $item) {
        $style = $item->getAttribute('style');
        preg_match_all('/url\((.*?)\)/', $style, $matches);
        if (!count($matches[1])) {
            continue;
        }
        foreach ($matches[1] as $src) {
            $src = trim($src, '"\''); // Remove surrounding quotes
            $scheme = parse_url($src, PHP_URL_SCHEME);
            if (in_array($scheme, ['data'], true)) {
                continue; // Skip inline images
            }
            $froms = [
                $src,
                str_replace_assoc(__CHARS_MAP__, $src),
                htmlspecialchars($src),
            ];
            $froms = array_unique($froms);
            foreach ($froms as $from) {
                $html = str_replace_one($from, __GIF_IMAGE__, $html);
            }
        }
    }
    return $html;
}

/**
 * Fix Image Backgrounds
 *
 * This function processes `background` attributes in HTML elements to replace non-inline image URLs
 * with a placeholder image (`__GIF_IMAGE__`).
 *
 * @html => The HTML content to process.
 *
 * Returns the updated HTML content with fixed image backgrounds.
 */
function fix_img_background($html)
{
    if (trim($html) === '') {
        return $html;
    }
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // Suppress warnings
    $dom->loadHTML($html);
    libxml_clear_errors(); // Clear warnings
    $items = $dom->getElementsByTagName('*');
    foreach ($items as $item) {
        $src = $item->getAttribute('background');
        if ($src === '') {
            continue;
        }
        $scheme = parse_url($src, PHP_URL_SCHEME);
        if (in_array($scheme, ['data'], true)) {
            continue; // Skip inline images
        }
        $froms = [
            $src,
            str_replace_assoc(__CHARS_MAP__, $src),
            htmlspecialchars($src),
        ];
        $froms = array_unique($froms);
        foreach ($froms as $from) {
            $html = str_replace_one($from, __GIF_IMAGE__, $html);
        }
    }
    return $html;
}

/**
 * Fix Base64-Encoded Files
 *
 * This function replaces inline base64-encoded file data in HTML with the corresponding
 * cached image content, ensuring that embedded images are properly handled.
 *
 * @html => The HTML content to process.
 *
 * Return the updated HTML content with fixed base64-encoded files.
 *
 * Notes:
 *
 * We are using `{48}` to match base64 data of 48 bytes, which decodes into a 36-byte string
 * that matches the MD5 hash style used in cached files (32 bytes plus 4-byte `.b64` extension).
 */
function fix_file_b64($html)
{
    $dir = get_directory('dirs/cachedir') ?? getcwd_protected() . '/data/cache/';
    preg_match_all('/data:file\/b64;base64,[a-zA-Z0-9\+\/=]{48}/', $html, $matches);
    foreach ($matches[0] as $mime) {
        $file = mime_extract($mime)['data'];
        if (file_exists($dir . $file)) {
            $img = file_get_contents($dir . $file);
            $html = str_replace_one($mime, $img, $html);
        }
    }
    return $html;
}

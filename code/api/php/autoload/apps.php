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
 * Apps helper module
 *
 * This file contains functions intended to be used as hepers of other functions, allowing to convert
 * between formats as the name of the app to and app id, or viceversa
 */

/**
 * Apps helper function
 *
 * This function is used by the XXX2YYY functions as helper, it stores the
 * dictionary of all conversions and resolves the data using it
 *
 * @fn  => the caller function
 * @arg => the argument passed to the function
 */
function __apps($fn, $arg)
{
    static $dict = [];
    if (!count($dict)) {
        $query = 'SELECT * FROM tbl_apps WHERE active = 1';
        $result = db_query($query);
        $dict['id2app'] = [];
        $dict['app2id'] = [];
        $dict['id2table'] = [];
        $dict['app2table'] = [];
        $dict['table2id'] = [];
        $dict['table2app'] = [];
        $dict['id2subtables'] = [];
        $dict['app2subtables'] = [];
        $dict['table2subtables'] = [];
        $dict['app2index'] = [];
        $dict['app2control'] = [];
        $dict['app2version'] = [];
        $dict['app2files'] = [];
        $dict['app2notes'] = [];
        $dict['app2log'] = [];
        $dict['subtable2id'] = [];
        $dict['subtable2app'] = [];
        $dict['subtable2table'] = [];
        $dict['id2field'] = [];
        $dict['app2field'] = [];
        $dict['table2field'] = [];
        $dict['id2name'] = [];
        $dict['app2name'] = [];
        $dict['table2name'] = [];
        $dict['app2folder'] = [];
        while ($row = db_fetch_row($result)) {
            $row['subtables'] = __apps_subtables_helper($row['subtables']);
            $dict['id2app'][$row['id']] = $row['code'];
            $dict['app2id'][$row['code']] = $row['id'];
            $dict['id2table'][$row['id']] = $row['table'];
            $dict['app2table'][$row['code']] = $row['table'];
            $dict['table2id'][$row['table']] = $row['id'];
            $dict['table2app'][$row['table']] = $row['code'];
            $dict['id2subtables'][$row['id']] = $row['subtables'];
            $dict['app2subtables'][$row['code']] = $row['subtables'];
            $dict['table2subtables'][$row['table']] = $row['subtables'];
            $dict['app2index'][$row['code']] = $row['has_index'];
            $dict['app2control'][$row['code']] = $row['has_control'];
            $dict['app2version'][$row['code']] = $row['has_version'];
            $dict['app2files'][$row['code']] = $row['has_files'];
            $dict['app2notes'][$row['code']] = $row['has_notes'];
            $dict['app2log'][$row['code']] = $row['has_log'];
            foreach ($row['subtables'] as $subtable) {
                $dict['subtable2id'][$subtable['subtable']] = $row['id'];
                $dict['subtable2app'][$subtable['subtable']] = $row['code'];
                $dict['subtable2table'][$subtable['subtable']] = $row['table'];
            }
            $dict['id2field'][$row['id']] = $row['field'];
            $dict['app2field'][$row['code']] = $row['field'];
            $dict['table2field'][$row['table']] = $row['field'];
            $dict['id2name'][$row['id']] = $row['name'];
            $dict['app2name'][$row['code']] = $row['name'];
            $dict['table2name'][$row['table']] = $row['name'];
            $dict['app2folder'][$row['code']] = $row['folder'];
        }
        db_free($result);
    }
    if ($fn === 'app_exists') {
        return isset($dict['app2id'][$arg]);
    }
    if ($fn === 'table_exists') {
        return isset($dict['table2id'][$arg]);
    }
    if ($fn === 'subtable_exists') {
        return isset($dict['subtable2id'][$arg]);
    }
    if (isset($dict[$fn][$arg])) {
        return $dict[$fn][$arg];
    }
    show_php_error(['phperror' => "$fn($arg) not found"]);
}

/**
 * Subtables helper
 *
 * This function helps the follow apps to returns the subtables information into
 * a structure instead of string, this is very helpfull by the code that consumes
 * this information, allow to use it quickly without parsing the original string.
 *
 * @subtables => the string that contains the subtables specification
 */
function __apps_subtables_helper($subtables)
{
    $subtables = array_diff(explode(',', $subtables), ['']);
    foreach ($subtables as $key => $val) {
        if (strpos($val, ':')) {
            $alias = strtok($val, ':');
            $subtable = strtok('(');
        } else {
            $alias = '';
            $subtable = strtok($val, '(');
        }
        $field = strtok(')');
        $subtables[$key] = [
            'alias' => $alias,
            'subtable' => $subtable,
            'field' => $field,
        ];
    }
    return $subtables;
}

/**
 * Id to App
 *
 * This function resolves the code of the app from the app id
 *
 * @id => the app id used to resolve the code
 */
function id2app($id)
{
    return __apps(__FUNCTION__, $id);
}

/**
 * App to Id
 *
 * This function resolves the id of the app from the app code
 *
 * @app => the code used to resolve the id
 */
function app2id($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * Id to Table
 *
 * This function resolves the table of the app from the app id
 *
 * @id => the app id used to resolve the table
 */
function id2table($id)
{
    return __apps(__FUNCTION__, $id);
}

/**
 * App to Table
 *
 * This function resolves the table of the app from the app code
 *
 * @app => the app code used to resolve the table
 */
function app2table($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * Table to Id
 *
 * This function resolves the id of the app from the app table
 *
 * @table => the app table used to resolve the id
 */
function table2id($table)
{
    return __apps(__FUNCTION__, $table);
}

/**
 * Table to App
 *
 * This function resolves the code of the app from the app table
 *
 * @table => the app table used to resolve the app code
 */
function table2app($table)
{
    return __apps(__FUNCTION__, $table);
}

/**
 * Id to Subtables
 *
 * This function resolves the subtables of the app from the app id
 *
 * @id => the app id used to resolve the subtables
 */
function id2subtables($id)
{
    return __apps(__FUNCTION__, $id);
}

/**
 * App to Subtables
 *
 * This function resolves the subtables of the app from the app code
 *
 * @app => the app code used to resolve the subtables
 */
function app2subtables($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * Table to Subtables
 *
 * This function resolves the subtables of the app from the app table
 *
 * @table => the app table used to resolve the subtables
 */
function table2subtables($table)
{
    return __apps(__FUNCTION__, $table);
}

/**
 * App Exists
 *
 * This function detect if an app exists
 *
 * @app => the app that you want to check if exists
 */
function app_exists($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * App to Index
 *
 * This function returns the has_index of the app
 *
 * @app => the app code used to resolve the index
 */
function app2index($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * App to Control
 *
 * This function returns the has_control of the app
 *
 * @app => the app code used to resolve the control
 */
function app2control($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * App to Version
 *
 * This function returns the has_version of the app
 *
 * @app => the app code used to resolve the version
 */
function app2version($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * App to Files
 *
 * This function returns the has_files of the app
 *
 * @app => the app code used to resolve the files
 */
function app2files($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * App to Notes
 *
 * This function returns the has_notes of the app
 *
 * @app => the app code used to resolve the notes
 */
function app2notes($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * App to Log
 *
 * This function returns the has_log of the app
 *
 * @app => the app code used to resolve the log
 */
function app2log($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * Subtable to Id
 *
 * This function resolves the id of the app from the subtable
 *
 * @subtable => the app subtable used to resolve the id
 */
function subtable2id($subtable)
{
    return __apps(__FUNCTION__, $subtable);
}

/**
 * Subtable to App
 *
 * This function resolves the code of the app from the app subtable
 *
 * @subtable => the app subtable used to resolve the app code
 */
function subtable2app($subtable)
{
    return __apps(__FUNCTION__, $subtable);
}

/**
 * Subtable to table
 *
 * This function resolves the table of the app from the app subtable
 *
 * @subtable => the app subtable used to resolve the table
 */
function subtable2table($subtable)
{
    return __apps(__FUNCTION__, $subtable);
}

/**
 * Table Exists
 *
 * This function detect if a table exists
 *
 * @table => the table that you want to check if exists
 */
function table_exists($table)
{
    return __apps(__FUNCTION__, $table);
}

/**
 * Subtable Exists
 *
 * This function detect if a subtable exists
 *
 * @subtable => the subtable that you want to check if exists
 */
function subtable_exists($subtable)
{
    return __apps(__FUNCTION__, $subtable);
}

/**
 * Id to Field
 *
 * This function resolves the field of the app from the app id
 *
 * @id => the app id used to resolve the field
 */
function id2field($id)
{
    return __apps(__FUNCTION__, $id);
}

/**
 * App to Field
 *
 * This function resolves the field of the app from the app code
 *
 * @app => the app code used to resolve the field
 */
function app2field($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * Table to Field
 *
 * This function resolves the field of the app from the app table
 *
 * @table => the app table used to resolve the field
 */
function table2field($table)
{
    return __apps(__FUNCTION__, $table);
}

/**
 * Id to Name
 *
 * This function resolves the name of the app from the app id
 *
 * @id => the app id used to resolve the name
 */
function id2name($id)
{
    return __apps(__FUNCTION__, $id);
}

/**
 * App to Name
 *
 * This function resolves the name of the app from the app code
 *
 * @app => the app code used to resolve the name
 */
function app2name($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * Table to Name
 *
 * This function resolves the name of the app from the app table
 *
 * @table => the app table used to resolve the name
 */
function table2name($table)
{
    return __apps(__FUNCTION__, $table);
}

/**
 * App to Folder
 *
 * This function resolves the folder of the app from the app code
 *
 * @app => the app code used to resolve the folder
 */
function app2folder($app)
{
    return __apps(__FUNCTION__, $app);
}

/**
 * Detect apps files
 *
 * This function returns the files found in the main path and in the apps path
 *
 * @file => the pattern used to search files
 */
function detect_apps_files($file)
{
    $files = array_merge(glob($file), glob("apps/*/$file"));
    return $files;
}

/**
 * Current app
 *
 * This function returns the current app as string
 */
function current_app()
{
    if (get_data('rest/0') !== 'app') {
        //~ show_php_error(['phperror' => 'unknown app in rest args']);
        return '';
    }
    if (!app_exists(get_data('rest/1') ?? '')) {
        show_php_error(['phperror' => 'unknown app in rest args']);
    }
    return get_data('rest/1');
}

/**
 * Detect app file
 *
 * This function returns the path found for the requested app
 *
 * @app => the app that wants to retrieve the file path
 *
 * Notes:
 *
 * If the app uses the yaml specification instead of the xml, this
 * function call the make_app_file_helper function with the yaml file
 * to get the xml file that must to be used in the app layer
 */
function detect_app_file($app)
{
    $dir = detect_app_folder($app);
    $xmlfile = "apps/$dir/xml/$app.xml";
    if (file_exists($xmlfile)) {
        return $xmlfile;
    }
    $yamlfile = "apps/$dir/xml/$app.yaml";
    if (!file_exists($yamlfile)) {
        return $xmlfile;
    }
    $xmlfile = make_app_file_helper($yamlfile);
    return $xmlfile;
}

/**
 * Detect app folder
 *
 * This function returns the path found for the requested app
 *
 * @app => the app that wants to retrieve the folder path
 */
function detect_app_folder($app)
{
    $exts = ['xml', 'yaml'];
    foreach ($exts as $ext) {
        if (file_exists("apps/$app/xml/$app.$ext")) {
            return $app;
        }
    }
    foreach ($exts as $ext) {
        $files = glob("apps/*/xml/$app.$ext");
        if (count($files) === 1) {
            $dir = explode('/', $files[0])[1];
            return $dir;
        }
    }
    return $app;
}

/**
 * Make Apps File helper
 *
 * function call the make_app_file function defined in the required
 * field of the yaml file to generate the equivalent xml file used
 * as app file and returns the path to the cached file
 *
 * The parsed yaml is cached as a php file that returns the array, in the
 * same way that the xmlfile2array does, to prevent to parse the yaml file
 * in each request
 *
 * @yamlfile => the yaml file desired to be converted to xml
 */
function make_app_file_helper($yamlfile)
{
    $yaml = file_get_contents($yamlfile);
    $cache = get_cache_file($yaml, '.php');
    if (file_exists($cache)) {
        $data = include $cache;
    } else {
        $data = yaml_parse($yaml);
        file_put_contents_php($cache, $data);
    }
    $items = ['require', 'template'];
    foreach ($items as $item) {
        if (!isset($data[$item])) {
            show_php_error(['phperror' => "$item not found in $yamlfile"]);
        }
    }
    $files = [$yamlfile, $data['require'], $data['template']];
    if (isset($data['overload'])) {
        $files[] = $data['overload'];
    }
    $xmlfile = get_cache_file($files, 'xml');
    if (cache_exists($xmlfile, $files)) {
        return $xmlfile;
    }
    require_once $data['require'];
    $array = make_app_file($data);
    // generate the output xml
    $header = file_get_contents($data['template']);
    $header = explode("\n\n", $header);
    if (substr($header[0], 0, 5) !== '<?xml') {
        show_php_error(['phperror' => 'Internal error']);
    }
    if (substr($header[1], 0, 4) !== '<!--') {
        show_php_error(['phperror' => 'Internal error']);
    }
    if (substr($header[2], 0, 6) !== '<root>') {
        show_php_error(['phperror' => 'Internal error']);
    }
    // generate the output xml
    $data['indent'] = $data['indent'] ?? false;
    $xml = $header[0];
    if ($data['indent']) {
        $xml .= "\n\n";
        $xml .= $header[1];
        $xml .= "\n\n";
    }
    $xml .= "<!-- source: $yamlfile -->";
    if ($data['indent']) {
        $xml .= "\n\n";
    }
    require_once 'php/lib/array2xml.php';
    $xml .= array2xml(['root' => $array], $data['indent']);
    file_put_contents_with_pid($xmlfile, $xml);
    chmod_protected($xmlfile, 0666);
    return $xmlfile;
}

/**
 * Decode route
 *
 * This function returns an array with the parts of the request (app, action, subaction, id
 * and sub_id) to prevent the usage of positions in the code that uses the rest of the request
 *
 * @rest => the rest of the request that you want to decode
 *
 * Notes:
 *
 * The route maps the request as is, before the tricks used by the app action to find the node,
 * so app/X/update/ID is the update action with the id and not the edit node with the update id
 *
 * Only the next requests are allowed, otherwise a json error is sent:
 *
 * app/X
 * app/X/ACTION (any action that not requires an id)
 * app/X/list/NAME (and widget and action)
 * app/X/create/cache (and signature and emails)
 * app/X/create/reply/ID (and replyall and forward)
 * app/X/sendmail/reply/ID (and replyall and forward)
 * app/X/edit/ID
 * app/X/edit/cache
 * app/X/view/ID
 * app/X/view/cache
 * app/X/view/viewpdf/ID (and download, version, log, body, setter and source)
 * app/X/view/viewpdf/ID/SUB_ID (and download)
 * app/X/update/ID (and delete)
 * app/widgets/help/APP
 */
function decode_route($rest)
{
    $rest = array_values($rest);
    $count = count($rest);
    $path = implode('/', $rest);
    if (($rest[0] ?? '') !== 'app' || ($rest[1] ?? '') === '') {
        show_json_error("Route $path not found", ['status' => 404]);
    }
    $route = [
        'app' => $rest[1],
        'action' => $rest[2] ?? '',
        'subaction' => '',
        'id' => '',
        'sub_id' => '',
    ];
    switch ($route['action']) {
        case '':
            // app/X
            return $route;
        case 'view':
            // app/X/view/ID and app/X/view/cache
            if ($count === 4) {
                if ($rest[3] === 'cache') {
                    $route['subaction'] = $rest[3];
                } else {
                    $route['id'] = $rest[3];
                }
                return $route;
            }
            // app/X/view/viewpdf/ID
            $items = ['viewpdf', 'download', 'version', 'log', 'body', 'setter', 'source'];
            if ($count === 5 && in_array($rest[3], $items, true)) {
                $route['subaction'] = $rest[3];
                $route['id'] = $rest[4];
                return $route;
            }
            // app/X/view/viewpdf/ID/SUB_ID
            if ($count === 6 && in_array($rest[3], ['viewpdf', 'download'], true)) {
                $route['subaction'] = $rest[3];
                $route['id'] = $rest[4];
                $route['sub_id'] = $rest[5];
                return $route;
            }
            break;
        case 'edit':
            // app/X/edit/ID and app/X/edit/cache
            if ($count === 4) {
                if ($rest[3] === 'cache') {
                    $route['subaction'] = $rest[3];
                } else {
                    $route['id'] = $rest[3];
                }
                return $route;
            }
            break;
        case 'create':
            // app/X/create
            if ($count === 3) {
                return $route;
            }
            // app/X/create/cache
            if ($count === 4 && in_array($rest[3], ['cache', 'signature', 'emails'], true)) {
                $route['subaction'] = $rest[3];
                return $route;
            }
            // app/X/create/reply/ID
            if ($count === 5 && in_array($rest[3], ['reply', 'replyall', 'forward'], true)) {
                $route['subaction'] = $rest[3];
                $route['id'] = $rest[4];
                return $route;
            }
            break;
        case 'sendmail':
            // app/X/sendmail
            if ($count === 3) {
                return $route;
            }
            // app/X/sendmail/reply/ID
            if ($count === 5 && in_array($rest[3], ['reply', 'replyall', 'forward'], true)) {
                $route['subaction'] = $rest[3];
                $route['id'] = $rest[4];
                return $route;
            }
            break;
        case 'update':
        case 'delete':
            // app/X/update/ID
            if ($count === 4) {
                $route['id'] = $rest[3];
                return $route;
            }
            break;
        case 'help':
            // app/widgets/help/APP
            if ($count === 4 && $route['app'] === 'widgets') {
                $route['id'] = $rest[3];
                return $route;
            }
            break;
        case 'list':
        case 'widget':
        case 'action':
            // app/X/list
            if ($count === 3) {
                return $route;
            }
            // app/X/list/NAME
            if ($count === 4) {
                $route['subaction'] = $rest[3];
                return $route;
            }
            break;
        default:
            // app/X/ACTION
            if ($count === 3) {
                return $route;
            }
            break;
    }
    show_json_error("Route $path not found", ['status' => 404]);
}

/**
 * Encode route
 *
 * This function returns the request of the route array (app, action, subaction, id and
 * sub_id), the omitted or empty parts are not added
 *
 * @route => the route array that you want to encode
 *
 * Notes:
 *
 * The result is validated with the decode route, so an unknown route sends a json error
 */
function encode_route($route)
{
    $rest = ['app'];
    foreach (['app', 'action', 'subaction', 'id', 'sub_id'] as $key) {
        $val = strval($route[$key] ?? '');
        if ($val !== '') {
            $rest[] = $val;
        }
    }
    decode_route($rest);
    return implode('/', $rest);
}

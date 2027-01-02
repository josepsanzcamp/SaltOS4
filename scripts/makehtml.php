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

function ob_passthru($cmd)
{
    ob_start();
    passthru("$cmd 2>&1");
    return ob_get_clean();
}

/**
 * Inline svg
 *
 * This function returns the svg diagram ready to be embedded inside the html, the fixed size is
 * removed to fit the width of the page and the ids are renamed with the counter to keep them
 * unique when the page contains more than one diagram
 *
 * @file  => the svg file
 * @count => the number of the diagram inside the page
 */
function inline_svg($file, $count)
{
    $svg = trim(file_get_contents($file));
    $svg = preg_replace('~^<svg([^>]*?) width="[^"]*" height="[^"]*"~', '<svg$1', $svg);
    // Keep the frame at screen height and reserve the overflow in proportion to the rendered width.
    $style = '';
    $pattern = '~<rect x="[^"]*" y="([^"]*)" width="([^"]*)" height="([^"]*)" class="screen"/>~';
    if (preg_match($pattern, $svg, $matches)) {
        $width = round(floatval($matches[2]) + 2 * floatval($matches[1]));
        $height = round(floatval($matches[3]) + 2 * floatval($matches[1]));
        if (
            preg_match('~viewBox="0 0 [0-9.]+ ([0-9.]+)"~', $svg, $view) &&
            is_numeric($view[1]) && $view[1] > $height && $width > 0
        ) {
            $extra = round(100 * ($view[1] - $height) / $width, 5);
            $style = ' style="--extra: ' . $extra . '%"';
        }
        $svg = preg_replace('~viewBox="0 0 [0-9.]+ [0-9.]+"~', "viewBox=\"0 0 $width $height\"", $svg, 1);
    }
    $ids = [];
    preg_match_all('~ id="([^"]+)"~', $svg, $ids);
    foreach (array_unique($ids[1]) as $id) {
        $svg = str_replace([" id=\"$id\"", "url(#$id)"], [" id=\"$id-$count\"", "url(#$id-$count)"], $svg);
    }
    $bar = '<div class="bar"><i></i><i></i><i></i></div>';
    return '<div class="diagram"' . $style . '>' . $bar . $svg . '</div>';
}

/**
 * Help header
 *
 * This function returns the header of the help page, the icon of the app and a label with the
 * word help and the name of the group of the app, both translated, the app is searched by code
 * in the manifests of all apps, the help pages without app or without icon use the help icon
 *
 * @apps   => the apps directory
 * @web    => the web directory
 * @file   => the name of the help, the same that the code of the app
 * @locale => the locale of the help, like en_US
 */
function help_header($apps, $web, $file, $locale)
{
    $groups = [];
    $app = null;
    foreach (glob("$apps/*/xml/manifest.yaml") as $manifest) {
        $yaml = yaml_parse_file($manifest);
        foreach ($yaml['groups'] ?? [] as $group) {
            $groups[$group['code']] = $group;
        }
        foreach ($yaml['apps'] ?? [] as $item) {
            if ($item['code'] === $file) {
                $app = $item;
            }
        }
    }
    $messages = [];
    foreach (["$web/../api/locale/$locale", "$apps/" . ($app['folder'] ?? '') . "/locale/$locale"] as $dir) {
        if (file_exists("$dir/messages.yaml")) {
            $messages = array_merge($messages, yaml_parse_file("$dir/messages.yaml"));
        }
    }
    $label = $messages['help'] ?? 'Help';
    if (isset($app['group'], $groups[$app['group']])) {
        $label .= ' · ' . ($messages[$app['group']] ?? $groups[$app['group']]['name']);
    }
    $icon = '';
    $name = $app['icon'] ?? 'question';
    $js = file_get_contents("$web/js/material/icons.js");
    $symbol = preg_match("~'$name': +'([a-z0-9_]+)'~", $js, $matches) ? $matches[1] : '';
    if ($symbol && preg_match("~\\n +$symbol: +'\\\\u\\{([0-9a-f]+)\\}'~", $js, $matches)) {
        $icon = "<div class=\"icon\"><span aria-hidden=\"true\">&#x{$matches[1]};</span></div>";
    }
    return [$icon, $label];
}

function main($temp)
{
    $outdir = dirname($temp);
    $outfile = basename($temp);

    // Prepare the directory to work
    if (!file_exists($outdir)) {
        mkdir($outdir);
    }
    $olddir = getcwd();
    chdir($outdir);

    // The locale of the page is the name of the directory, like en_US, and the apps
    // directory is three levels up, like apps/crm/locale/en_US
    $locale = basename(getcwd());
    $lang = strtok($locale, '_');
    $apps = dirname(getcwd(), 3);
    $web = dirname($apps) . '/web';

    // The page is only generated when the hash of its help, its header and its diagrams is not
    // the one of the existing page, or when make docs runs with force=1
    $file = str_replace('.t2t', '', $outfile);
    [$icon, $label] = help_header($apps, $web, $file, $locale);
    $source = file_get_contents("$file.t2t");
    preg_match_all('~^\[([^\s\]]+\.svg)\]$~m', $source, $matches);
    $hash = md5(json_encode([$source, $icon, $label, array_map('file_get_contents', $matches[1])]));
    if (
        !getenv('SALTOS_DOCS_FORCE') && file_exists("$file.html") &&
        strpos(file_get_contents("$file.html"), "<!-- source $hash -->") !== false
    ) {
        chdir($olddir);
        return;
    }

    // HTML Section, only the body is generated by txt2tags
    $body = ob_passthru("txt2tags -t html -H -i $file.t2t -o -");
    $title = preg_match('~<h1>(.*?)</h1>~', $body, $matches) ? strip_tags($matches[1]) : $file;

    // The title is replaced by the header with the icon and the label
    $header = "<header>$icon<div><div class=\"label\">$label</div><h1>$1</h1></div></header>";
    $body = preg_replace('~<h1>(.*?)</h1>~', $header, $body, 1);

    // The images of the svg diagrams are replaced by the svg code
    $count = 0;
    $pattern = '~<img class="center" src="([^"]+\.svg)" alt="">~';
    $body = preg_replace_callback($pattern, function ($matches) use (&$count) {
        $count++;
        return inline_svg($matches[1], $count);
    }, $body);

    // Finish, the html output is not code and its lines can be longer
    // phpcs:disable Generic.Files.LineLength
    $buffer = <<<EOF
    <!DOCTYPE html>
    <html lang="$lang">
    <head>
    <!-- source $hash -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self' data:; base-uri 'none'; form-action 'none'">
    <title>$title</title>
    <link rel="stylesheet" href="../../../../lib/atkinson/atkinson.min.css">
    <link rel="stylesheet" href="../../../../lib/symbols/symbols.css">
    <link rel="stylesheet" href="../../../../index.css">
    <style>
    body { padding: 16px 24px; background: var(--md-sys-color-surface); color: var(--md-sys-color-on-surface);
        font: 15px/1.6 "Atkinson Hyperlegible Next", sans-serif; }
    header { display: flex; align-items: center; gap: 16px; margin-bottom: 8px; }
    header .icon { width: 56px; height: 56px; flex: none; border-radius: 16px; display: flex; align-items: center;
        justify-content: center; background: var(--md-sys-color-primary-container); color: var(--md-sys-color-on-primary-container);
        font: 28px/1 "Material Symbols"; }
    header .label { font-size: 12px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase;
        color: var(--md-sys-color-primary); }
    h1 { font-size: 32px; line-height: 1.2; font-weight: 400; margin: 2px 0 0; }
    h2 { font-size: 20px; font-weight: 500; color: var(--md-sys-color-primary); margin: 32px 0 12px;
        padding-bottom: 6px; border-bottom: 1px solid var(--md-sys-color-outline-variant); }
    h3 { font-size: 16px; font-weight: 500; margin: 24px 0 8px; }
    ul, ol { padding-left: 24px; }
    li::marker { color: var(--md-sys-color-primary); }
    a { color: var(--md-sys-color-primary); }
    code, pre { font-family: "Atkinson Hyperlegible Mono", monospace; }
    pre { background: var(--md-sys-color-surface-container); padding: 8px 12px; border-radius: 8px; overflow-x: auto; }
    .diagram { margin: 16px 0 calc(24px + var(--extra, 0%)); border-radius: 16px 16px 4px 4px; background: var(--md-sys-color-surface-container-high);
        border: 1px solid var(--md-sys-color-outline-variant); box-shadow: 0 24px 60px -24px rgb(0 0 0 / 40%); }
    .diagram .bar { display: flex; gap: 8px; align-items: center; height: 36px; padding: 0 14px; }
    .diagram .bar i { width: 11px; height: 11px; border-radius: 50%; background: var(--md-sys-color-outline-variant); }
    .diagram svg { display: block; width: 100%; height: auto; overflow: visible; }
    .diagram text { fill: var(--md-sys-color-on-surface); }
    .diagram text[stroke] { stroke: var(--md-sys-color-surface-container-low); }
    .diagram .screen { fill: var(--md-sys-color-surface); stroke: none; }
    .diagram .bar, .diagram .sheethead { fill: var(--md-sys-color-surface-container); }
    .diagram .zone { fill: var(--md-sys-color-surface-container-low); stroke: var(--md-sys-color-outline-variant); }
    .diagram .focus { fill: var(--md-sys-color-surface-container-low); stroke: var(--md-sys-color-primary); }
    .diagram .backdrop { fill: var(--md-sys-color-scrim); }
    .diagram .chevron { stroke: var(--md-sys-color-on-surface-variant); }
    .diagram .field, .diagram .table { fill: var(--md-sys-color-surface); stroke: var(--md-sys-color-outline); }
    .diagram .button { fill: var(--md-sys-color-secondary-container); stroke: var(--md-sys-color-outline-variant); }
    .diagram .grid, .diagram .grid2 { stroke: var(--md-sys-color-outline-variant); }
    .diagram .stripe { fill: var(--md-sys-color-surface-container-highest); }
    .diagram .stripe2, .diagram .dot { fill: var(--md-sys-color-outline-variant); }
    </style>
    </head>
    <body>
    $body
    </body>
    </html>

    EOF;
    // phpcs:enable Generic.Files.LineLength
    file_put_contents("$file.html", $buffer);
    chdir($olddir);
}

// Trick to detect if the script is included by another script
$trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
if (!count($trace)) {
    // Prepare the files to use and output variables
    if (!isset($argv)) {
        die();
    }
    array_shift($argv);
    if (!count($argv)) {
        die();
    }
    $file = array_shift($argv);
    main($file);
}

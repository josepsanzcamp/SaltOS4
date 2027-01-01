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

// Each line of the file contains the id, the registry (ecosystem/name), the version used by
// SaltOS and the advisories found in the last execution (base64), the published advisories
// of all the versions are requested to the OSV database in one batch query, that only sends
// the names and the versions of the packages, the version used by SaltOS is updated before
// the query when it differs from the version installed in the system

// Returns the version installed in the system: the VERSION file of the library, the version
// field of licenses.yaml or the global package of composer or npm, null if it is not found
function local_version($id, $ecosystem, $name)
{
    static $globals = null;
    $code = dirname(__DIR__) . '/code';
    foreach (array_merge(["{$code}/api/lib", "{$code}/web/lib"], glob("{$code}/apps/*/lib")) as $dir) {
        if (file_exists("{$dir}/{$id}/VERSION")) {
            return trim(file_get_contents("{$dir}/{$id}/VERSION"));
        }
        if (file_exists("{$dir}/licenses.yaml")) {
            foreach (yaml_parse_file("{$dir}/licenses.yaml") as $license) {
                if ($license['id'] === $id && isset($license['version'])) {
                    return strval($license['version']);
                }
            }
        }
    }
    if ($globals === null) {
        $globals = ['Packagist' => [], 'npm' => []];
        $temp = json_decode(strval(shell_exec('composer global show --format=json 2>/dev/null')), true);
        foreach ($temp['installed'] ?? [] as $package) {
            $globals['Packagist'][$package['name']] = ltrim($package['version'], 'v');
        }
        $temp = json_decode(strval(shell_exec('npm ls -g --depth=0 --json 2>/dev/null')), true);
        foreach ($temp['dependencies'] ?? [] as $package => $info) {
            $globals['npm'][$package] = $info['version'];
        }
    }
    return $globals[$ecosystem][$name] ?? null;
}

if (!isset($argv[1])) {
    die("Unknown filename\n");
}
$file = $argv[1];
if (!file_exists($file)) {
    die("{$file} not found\n");
}
$libs = file_get_contents($file);
$hash1 = md5($libs);
$libs = explode("\n", $libs);
array_shift($argv);
array_shift($argv);
$reset = "\e[0m";
$red = "\e[31m";
$green = "\e[32m";
$yellow = "\e[33m";
$queries = [];
foreach ($libs as $key => $lib) {
    $lib = explode('|', $lib);
    if (count($lib) === 4 && $lib[0][0] !== '#' && (count($argv) === 0 || in_array($lib[0], $argv, true))) {
        [$ecosystem, $name] = explode('/', $lib[1], 2);
        $local = local_version($lib[0], $ecosystem, $name);
        if ($local === null) {
            echo "{$lib[0]}: {$red}local version not found{$reset} ({$lib[2]})\n";
        } elseif ($local !== $lib[2]) {
            echo "{$lib[0]}: {$yellow}updated{$reset} ({$lib[2]} -> {$local})\n";
            $lib[2] = $local;
            $libs[$key] = implode('|', $lib);
        }
        $queries[$key] = ['package' => ['name' => $name, 'ecosystem' => $ecosystem], 'version' => $lib[2]];
    }
}
$results = [];
if (count($queries)) {
    $curl = curl_init('https://api.osv.dev/v1/querybatch');
    curl_setopt_array($curl, [
        CURLOPT_POSTFIELDS => json_encode(['queries' => array_values($queries)]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $results = json_decode(strval(curl_exec($curl)), true)['results'] ?? null;
    if (!is_array($results) || count($results) !== count($queries)) {
        die("{$red}error curl(https://api.osv.dev){$reset}\n");
    }
    $results = array_combine(array_keys($queries), $results);
}
foreach ($results as $key => $result) {
    $lib = explode('|', $libs[$key]);
    $vulns = array_column($result['vulns'] ?? [], 'id');
    sort($vulns);
    $temp = implode(', ', $vulns);
    $changed = (base64_decode($lib[3], true) !== $temp) ? ', changed' : '';
    if (count($vulns)) {
        echo "{$lib[0]}: {$red}KO{$reset} ({$lib[2]}: {$temp}{$changed})\n";
    } else {
        echo "{$lib[0]}: {$green}OK{$reset} ({$lib[2]}{$changed})\n";
    }
    $lib[3] = base64_encode($temp);
    $libs[$key] = implode('|', $lib);
}
$libs = implode("\n", $libs);
$hash2 = md5($libs);
if ($hash1 !== $hash2) {
    file_put_contents($file, $libs);
}

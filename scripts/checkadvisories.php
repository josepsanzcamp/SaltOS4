<?php

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects

// Each line of the file contains the id, the registry (ecosystem/name), the version used by
// SaltOS and the advisories found in the last execution (base64), the published advisories
// of all the versions are requested to the OSV database in one batch query, that only sends
// the names and the versions of the packages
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
$queries = [];
foreach ($libs as $key => $lib) {
    $lib = explode('|', $lib);
    if (count($lib) === 4 && $lib[0][0] !== '#' && (count($argv) === 0 || in_array($lib[0], $argv, true))) {
        [$ecosystem, $name] = explode('/', $lib[1], 2);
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

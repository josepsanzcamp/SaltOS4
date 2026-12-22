<?php

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects

// Adds the sha384 hash of each inline script of the page to the script-src directive of the
// content security policy, it must be used after the minify, because the hash depends on the
// exact contents of the script
$buffer = file_get_contents('php://stdin');
preg_match_all('~<script>(.*?)</script>~s', $buffer, $matches);
$hashes = [];
foreach ($matches[1] as $script) {
    $hashes[] = "'sha384-" . base64_encode(hash('sha384', $script, true)) . "'";
}
$count = 0;
$policy = trim("script-src 'self' " . implode(' ', $hashes));
$buffer = str_replace("script-src 'self'", $policy, $buffer, $count);
if ($count !== 1) {
    throw new RuntimeException('Cannot find the script-src directive');
}
echo $buffer;

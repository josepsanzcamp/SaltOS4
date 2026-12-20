<?php

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects

require_once('scripts/makehtml.php');
$files = glob('code/apps/*/locale/*/*.t2t');
foreach ($files as $file) {
    main($file);
}

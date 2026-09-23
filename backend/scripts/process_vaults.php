<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/VaultProcessor.php';

try {
    $summary = processVaults();
    echo "Completed: {$summary['enteredGrace']} entered grace, {$summary['released']} released." . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, "Vault processor failed: {$error->getMessage()}" . PHP_EOL);
    exit(1);
}

<?php
declare(strict_types=1);

/*
 * Local development scheduler. Leave this command running in its own terminal.
 * It processes vault deadlines immediately at startup, then once every 60 seconds.
 */
set_time_limit(0);
ignore_user_abort(true);
ob_implicit_flush(true);
require_once dirname(__DIR__) . '/app/VaultProcessor.php';

echo "SecureVault scheduler started. Checking vaults every 60 seconds. Press Ctrl+C to stop." . PHP_EOL;
while (true) {
    $startedAt = date('Y-m-d H:i:s');
    echo "[{$startedAt}] Running vault processor..." . PHP_EOL;
    try {
        $summary = processVaults();
        echo "[" . date('Y-m-d H:i:s') . "] Completed: {$summary['enteredGrace']} entered grace, {$summary['released']} released. Next check in 60 seconds." . PHP_EOL;
    } catch (Throwable $error) {
        fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] Processor error: {$error->getMessage()}" . PHP_EOL);
    }
    sleep(60);
}

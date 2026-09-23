<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/Mailer.php';

$recipient = $argv[1] ?? env('MAIL_USERNAME');
if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php scripts/test_email.php recipient@example.com" . PHP_EOL);
    exit(1);
}

try {
    sendEmail($recipient, 'Digital Legacy Vault SMTP test', 'This test confirms that SecureVault can send email through its configured SMTP account.');
    echo "Test email sent to {$recipient}. Check Inbox and Spam." . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, "Email failed: {$error->getMessage()}" . PHP_EOL);
    exit(1);
}

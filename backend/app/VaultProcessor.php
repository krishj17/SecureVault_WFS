<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/Mailer.php';

/** Process all overdue vaults once and return a summary for logs/schedulers. */
function processVaults(): array
{
    $pdo = db();
    $time = now();
    $enteredGrace = 0;
    $released = 0;

    $inGrace = $pdo->prepare("SELECT * FROM vaults WHERE status = 'active' AND next_check_at <= ?");
    $inGrace->execute([$time]);
    foreach ($inGrace->fetchAll() as $vault) {
        $endsAt = addMinutes($vault['next_check_at'], (int) $vault['grace_period']);
        $pdo->prepare("UPDATE vaults SET status = 'in_grace_period', grace_period_ends_at = ?, updated_at = ? WHERE id = ?")
            ->execute([$endsAt, $time, $vault['id']]);

        $owner = $pdo->prepare('SELECT email FROM users WHERE id = ?');
        $owner->execute([$vault['owner_id']]);
        $email = $owner->fetchColumn();
        if ($email) {
            try {
                sendEmail($email, 'Digital Vault check-in needed', "Your vault '{$vault['name']}' entered its grace period. Check in before {$endsAt} to prevent release.");
            } catch (Throwable $error) {
                error_log($error->getMessage());
                echo "Could not email the vault owner: {$error->getMessage()}" . PHP_EOL;
            }
        }
        $enteredGrace++;
        echo "Vault {$vault['id']} entered grace period." . PHP_EOL;
    }

    // This second query happens after active vaults have moved to grace, so a
    // late-running scheduler can release a vault immediately if its grace end
    // time has already passed.
    $release = $pdo->prepare("SELECT * FROM vaults WHERE status = 'in_grace_period' AND grace_period_ends_at <= ?");
    $release->execute([$time]);
    foreach ($release->fetchAll() as $vault) {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("UPDATE vaults SET status = 'released', token_hash = ?, released_at = ?, updated_at = ? WHERE id = ?")
            ->execute([password_hash($token, PASSWORD_DEFAULT), $time, $time, $vault['id']]);

        $emails = recipientEmails($pdo, $vault['id']);
        $url = rtrim(env('FRONTEND_URL'), '/') . '/vault/access/' . $vault['id'] . '?token=' . rawurlencode($token);
        foreach ($emails as $email) {
            try {
                sendEmail($email, 'A Digital Vault has been released to you', "The vault '{$vault['name']}' is now available: {$url}");
            } catch (Throwable $error) {
                error_log($error->getMessage());
                echo "Could not email {$email}: {$error->getMessage()}" . PHP_EOL;
            }
        }
        $released++;
        echo "Vault {$vault['id']} released to " . count($emails) . " recipient(s)." . PHP_EOL;
    }

    return ['enteredGrace' => $enteredGrace, 'released' => $released];
}

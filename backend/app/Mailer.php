<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/** Send one plain-text application email through the SMTP account in .env. */
function sendEmail(string $recipient, string $subject, string $message): void
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = env('MAIL_HOST');
        $mail->Port = (int) env('MAIL_PORT', '587');
        $mail->SMTPAuth = true;
        $mail->Username = env('MAIL_USERNAME');
        $mail->Password = env('MAIL_PASSWORD');
        $mail->CharSet = PHPMailer::CHARSET_UTF8;

        $encryption = strtolower(env('MAIL_ENCRYPTION', 'tls'));
        $mail->SMTPSecure = $encryption === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;

        $fromAddress = env('MAIL_FROM_ADDRESS', env('MAIL_USERNAME'));
        $mail->setFrom($fromAddress, env('MAIL_FROM_NAME', 'Digital Legacy Vault'));
        $mail->addAddress($recipient);
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $message;
        $mail->send();
    } catch (Exception $error) {
        throw new RuntimeException('Unable to send email: ' . $mail->ErrorInfo, 0, $error);
    }
}

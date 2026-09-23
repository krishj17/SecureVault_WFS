# SecureVault WFS PHP backend

This is a plain PHP 8.3 REST API designed to work with the existing React frontend without changing it. It uses MySQL through PDO and PHPMailer for SMTP email.

## First-time setup

1.  Copy `.env.example` to `.env` and set `DB_USERNAME`, `DB_PASSWORD`, and a long random `APP_KEY`.
2.  Import `database/schema.sql` into MySQL (phpMyAdmin's **Import** tab is fine).
3.  Ensure PHP has `pdo_mysql` enabled: `php -m | findstr pdo_mysql` in Command Prompt.

## Run locally

From this `backend` folder:

```
php -S localhost:8000 -t public public/router.php
```

Set the existing frontend environment variable to `VITE_API_BASE_URL=http://localhost:8000`, then run the frontend as usual. Use `localhost` for both frontend and backend; mixing `localhost` and `127.0.0.1` can prevent the authentication cookie from being sent.

## Scheduled release processing

For testing, run this command manually after a check-in deadline passes:

```
php scripts/process_vaults.php
```

For continuous local development, leave this running in a third terminal:

```
php scripts/schedule_work.php
```

It runs the processor immediately and then every 60 seconds. For a later Windows deployment, configure Windows Task Scheduler to run `php scripts/process_vaults.php` every minute.

## SMTP email

PHPMailer sends owner warning and recipient release emails using `MAIL_*` values in `.env`. Test the SMTP account before testing a vault release:

```
php scripts/test_email.php your-recipient@example.com
```

Restart the scheduler after changing `.env` or any backend PHP file.
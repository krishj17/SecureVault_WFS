# SecureVault WFS PHP Backend Setup

This folder will contain the PHP replacement backend for the existing React frontend.

The frontend in `../frontend` and all files in `../../SecureVault_AWD` must remain unchanged.

## Recommended Stack

*   PHP 8.2 or newer
*   Laravel 11 or newer
*   Composer 2.6 or newer
*   MySQL 8 or newer
*   Node.js and npm for the existing React frontend
*   SMTP account for vault notification emails

The PHP API will preserve the existing frontend contract:

*   JSON API responses
*   HTTP-only cookie named `token`
*   `credentials: "include"`
*   Existing `/api/auth`, `/api/vault`, and `/access` endpoints

## Windows Prerequisites

### 1\. Install PHP

Install PHP 8.2+ using one of these approaches:

*   Install a PHP package such as Laragon, which includes PHP and MySQL.
*   Install PHP directly and add its directory to the Windows `PATH`.
*   Use another local PHP stack such as XAMPP, provided PHP 8.2+ is available.

With Windows Package Manager, PHP 8.3 can be installed with:

```
winget install --id PHP.PHP.8.3 --accept-source-agreements --accept-package-agreements
```

Enable these PHP extensions in `php.ini`:

```
extension=curl
extension=fileinfo
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=pdo_sqlite
extension=tokenizer
extension=xml
```

Verify PHP from a new terminal:

```
php --version
php -m
```

### 2\. Install Composer

Install Composer from:

```
https://getcomposer.org/download/
```

During installation, select the PHP executable that was installed above.

Verify it:

```
composer --version
```

### 3\. Install MySQL

Install MySQL 8+ using Laragon, XAMPP, or the official MySQL installer.

Create a database:

```
CREATE DATABASE secure_vault_wfs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Record the local MySQL username and password for the Laravel `.env` file.

### 4\. Confirm the existing frontend

From the frontend directory:

```
cd ..\frontend
npm install
npm run dev
```

The frontend should continue running on `http://localhost:5173`.

## Create the Laravel Backend

Run these commands from `SecueVault_WFS/backend` after PHP and Composer are available.

If this directory is empty:

```
cd "D:\KRISH\BCA Sem-5 Local\Project\SecueVault_WFS\backend"
composer create-project laravel/laravel .
```

Install the JWT package used by the existing cookie-based frontend authentication:

```
composer require firebase/php-jwt
```

The PHP backend will use bcrypt-compatible password hashing and a signed JWT stored in an HTTP-only `token` cookie. Do not store the login token in browser local storage.

## Configure Environment

Create the environment file if Laravel has not created it:

```
copy .env.example .env
php artisan key:generate
```

Update `.env`:

```
APP_NAME=SecureVaultWFS
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=secure_vault_wfs
DB_USERNAME=root
DB_PASSWORD=

FRONTEND_URL=http://localhost:5173
JWT_SECRET=replace-with-a-long-random-secret
JWT_TTL_MINUTES=1440

MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@example.com
MAIL_FROM_NAME="Digital Vault"
```

Never commit `.env` or real SMTP credentials.

## Backend Dependencies

### Installed by Laravel

Laravel provides the application framework, routing, middleware, validation, migrations, Eloquent ORM, console commands, scheduling, and mail integration.

### Additional Composer dependency

```
firebase/php-jwt
```

This is required to preserve the existing JWT cookie authentication behavior.

No frontend dependency changes are required for the PHP migration.

## Database Tables

Create migrations and models for:

*   `users`
*   `vaults`
*   `vault_recipients`
*   `vault_items`

The `vaults` table must contain:

```
id
owner_id
name
check_in_interval
grace_period
status
last_active_at
next_check_at
grace_period_ends_at
token_hash
released_at
created_at
updated_at
```

Use UUID string IDs so the API can return `_id` values compatible with the current React components.

The `vault_recipients` table stores one recipient email per row. The `vault_items` table stores each item belonging to a vault.

## API Endpoints To Implement

### Authentication

```
GET    /api/auth/me
POST   /api/auth/register
POST   /api/auth/login
POST   /api/auth/logout
```

### Vaults

```
GET    /api/vault
POST   /api/vault/create
GET    /api/vault/{id}
PUT    /api/vault/update/{id}
DELETE /api/vault/delete/{id}
POST   /api/vault/{id}/checkin
```

### Vault Items

```
POST   /api/vault/{id}/item/create
PUT    /api/vault/{id}/item/{itemId}
DELETE /api/vault/{id}/item/{itemId}
```

### Recipient Access

```
GET /access/{id}?token=release-token
```

Protected routes must verify the `token` cookie and confirm that the authenticated user owns the requested vault.

## Vault Release Scheduler

Create an Artisan command:

```
php artisan make:command ProcessVaults
```

The command must run these transitions:

```
active -> in_grace_period -> released
```

For an active vault whose `next_check_at` has passed:

1.  Set status to `in_grace_period`.
2.  Set `grace_period_ends_at`.
3.  Email the owner.

For a grace-period vault whose deadline has passed:

1.  Generate a cryptographically random token.
2.  Store only a hash of that token.
3.  Set status to `released`.
4.  Set `released_at`.
5.  Email each recipient a URL containing the raw token.

For local development, the scheduler can run with:

```
php artisan schedule:work
```

On Windows, a Task Scheduler job can later run the command every minute:

```
php artisan vaults:process
```

## Build Order

1.  Install and verify PHP, Composer, and MySQL.
2.  Scaffold Laravel in this backend folder.
3.  Configure `.env`, CORS, cookies, and database access.
4.  Create migrations for users, vaults, recipients, and items.
5.  Create Eloquent models and relationships.
6.  Implement JWT cookie authentication.
7.  Implement authentication validation and endpoints.
8.  Implement vault CRUD and check-in.
9.  Implement vault item CRUD.
10.  Implement recipient access and token validation.
11.  Implement SMTP email classes.
12.  Implement the scheduled vault processing command.
13.  Run migrations and endpoint tests.
14.  Connect the unchanged React frontend to the PHP API.

## Local Run Commands

Backend:

```
cd "D:\KRISH\BCA Sem-5 Local\Project\SecueVault_WFS\backend"
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Frontend, in a second terminal:

```
cd "D:\KRISH\BCA Sem-5 Local\Project\SecueVault_WFS\frontend"
npm run dev
```

Set the existing frontend environment value to:

```
VITE_API_BASE_URL=http://127.0.0.1:8000
```

The frontend must continue using `credentials: "include"`.

## Initial Verification Checklist

*   `php --version` works.
*   `composer --version` works.
*   `php artisan --version` works.
*   MySQL database connection succeeds.
*   Migrations complete successfully.
*   Registration sets the `token` cookie.
*   Login and `/api/auth/me` work.
*   Vault creation returns a `vault` object.
*   Vault item operations return an `item` object.
*   Check-in resets `next_check_at`.
*   Recipient access rejects invalid tokens.
*   Scheduler moves expired vaults through the correct statuses.
*   CORS allows only the WFS React origin during local development.
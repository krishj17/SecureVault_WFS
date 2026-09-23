<?php
declare(strict_types=1);

function loadEnvironment(string $file): void
{
    if (!is_file($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) || (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            $value = substr($value, 1, -1);
        }
        if (getenv($key) === false) putenv("{$key}={$value}");
    }
}

loadEnvironment(dirname(__DIR__) . '/.env');
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Kolkata'));

function env(string $key, string $default = ''): string { return getenv($key) === false ? $default : (string) getenv($key); }
function now(): string { return (new DateTimeImmutable('now'))->format('Y-m-d H:i:s'); }
function addMinutes(string $dateTime, int $minutes): string
{
    return (new DateTimeImmutable($dateTime))->modify("+{$minutes} minutes")->format('Y-m-d H:i:s');
}
function uuid(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
function base64url(string $value): string { return rtrim(strtr(base64_encode($value), '+/', '-_'), '='); }
function base64urlDecode(string $value): string|false { return base64_decode(strtr($value, '-_', '+/'), true); }

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306'), env('DB_DATABASE', 'secure_vault_wfs'));
    $pdo = new PDO($dsn, env('DB_USERNAME', 'root'), env('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    return $pdo;
}

function respond(array $body, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}
function fail(string $message, int $status = 400): never { respond(['message' => $message], $status); }
function body(): array
{
    $data = json_decode(file_get_contents('php://input'), true);
    if ($data === null && json_last_error() !== JSON_ERROR_NONE) fail('Invalid JSON request body.');
    return is_array($data) ? $data : [];
}

function makeToken(string $userId): string
{
    $header = base64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64url(json_encode(['sub' => $userId, 'iat' => time(), 'exp' => time() + 86400]));
    $signature = base64url(hash_hmac('sha256', "$header.$payload", env('APP_KEY'), true));
    return "$header.$payload.$signature";
}
function authenticatedUserId(): string
{
    $token = $_COOKIE['token'] ?? '';
    $parts = explode('.', $token);
    if (count($parts) !== 3) fail('Authentication required.', 401);
    [$header, $payload, $signature] = $parts;
    $expected = base64url(hash_hmac('sha256', "$header.$payload", env('APP_KEY'), true));
    if (!hash_equals($expected, $signature)) fail('Invalid authentication token.', 401);
    $claims = json_decode((string) base64urlDecode($payload), true);
    if (!is_array($claims) || !isset($claims['sub'], $claims['exp']) || $claims['exp'] < time()) fail('Authentication token has expired.', 401);
    return (string) $claims['sub'];
}
function setAuthCookie(string $token): void
{
    setcookie('token', $token, ['expires' => time() + 86400, 'path' => '/', 'httponly' => true, 'secure' => env('COOKIE_SECURE') === 'true', 'samesite' => 'Lax']);
}
function clearAuthCookie(): void
{
    setcookie('token', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'secure' => env('COOKIE_SECURE') === 'true', 'samesite' => 'Lax']);
}
function validateVaultInput(array $data): array
{
    $name = trim((string) ($data['name'] ?? ''));
    $recipients = $data['recipients'] ?? [];
    $interval = filter_var($data['checkInInterval'] ?? null, FILTER_VALIDATE_INT);
    $grace = filter_var($data['gracePeriod'] ?? null, FILTER_VALIDATE_INT);
    if ($name === '' || strlen($name) > 150) fail('Vault name is required and must be at most 150 characters.');
    if (!is_array($recipients) || count($recipients) === 0) fail('At least one recipient email is required.');
    $recipients = array_values(array_unique(array_map(fn($email) => strtolower(trim((string) $email)), $recipients)));
    foreach ($recipients as $email) if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Every recipient must have a valid email address.');
    if ($interval === false || $interval < 1) fail('Check-in interval must be at least 1 minute.');
    if ($grace === false || $grace < 0) fail('Grace period must be 0 or more minutes.');
    return [$name, $recipients, $interval, $grace];
}
function recipientEmails(PDO $pdo, string $vaultId): array
{
    $statement = $pdo->prepare('SELECT email FROM vault_recipients WHERE vault_id = ? ORDER BY id');
    $statement->execute([$vaultId]);
    return array_column($statement->fetchAll(), 'email');
}
function vaultItems(PDO $pdo, string $vaultId): array
{
    $statement = $pdo->prepare('SELECT id AS _id, title, content, created_at AS createdAt, updated_at AS updatedAt FROM vault_items WHERE vault_id = ? ORDER BY created_at');
    $statement->execute([$vaultId]);
    return $statement->fetchAll();
}
function vaultView(PDO $pdo, array $vault, bool $includeItems = true): array
{
    return ['_id' => $vault['id'], 'name' => $vault['name'], 'recipients' => recipientEmails($pdo, $vault['id']), 'checkInInterval' => (int) $vault['check_in_interval'], 'gracePeriod' => (int) $vault['grace_period'], 'status' => $vault['status'], 'lastActiveAt' => $vault['last_active_at'], 'nextCheckAt' => $vault['next_check_at'], 'gracePeriodEndsAt' => $vault['grace_period_ends_at'], 'releasedAt' => $vault['released_at'], 'createdAt' => $vault['created_at'], 'updatedAt' => $vault['updated_at'], 'items' => $includeItems ? vaultItems($pdo, $vault['id']) : []];
}

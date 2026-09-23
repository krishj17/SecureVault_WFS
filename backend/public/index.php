<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin === env('FRONTEND_URL', 'http://localhost:5173')) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
}
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/');
$path = $path === '' ? '/' : $path;
$pdo = db();

try {
    // Authentication
    if ($method === 'POST' && $path === '/api/auth/register') {
        $data = body(); $email = strtolower(trim((string) ($data['email'] ?? ''))); $password = (string) ($data['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Please enter a valid email.');
        if (strlen($password) < 6) fail('Password must be at least 6 characters.');
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?'); $exists->execute([$email]);
        if ($exists->fetch()) fail('Email not available.');
        $id = uuid(); $time = now();
        $pdo->prepare('INSERT INTO users (id, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, ?, ?)')->execute([$id, $email, password_hash($password, PASSWORD_DEFAULT), $time, $time]);
        setAuthCookie(makeToken($id)); respond(['message' => 'User registered successfully!'], 201);
    }
    if ($method === 'POST' && $path === '/api/auth/login') {
        $data = body(); $email = strtolower(trim((string) ($data['email'] ?? ''))); $password = (string) ($data['password'] ?? '');
        $find = $pdo->prepare('SELECT * FROM users WHERE email = ?'); $find->execute([$email]); $user = $find->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) fail('Invalid credentials.');
        setAuthCookie(makeToken($user['id'])); respond(['message' => 'Login successful!']);
    }
    if ($method === 'POST' && $path === '/api/auth/logout') { clearAuthCookie(); respond(['message' => 'Logout successful!']); }
    if ($method === 'GET' && $path === '/api/auth/me') {
        $id = authenticatedUserId(); $find = $pdo->prepare('SELECT id, email, created_at, updated_at FROM users WHERE id = ?'); $find->execute([$id]); $user = $find->fetch();
        if (!$user) fail('User not found.', 404);
        respond(['user' => ['_id' => $user['id'], 'email' => $user['email'], 'createdAt' => $user['created_at'], 'updatedAt' => $user['updated_at']]]);
    }

    // Public recipient release access.
    if ($method === 'GET' && preg_match('#^/access/([0-9a-f-]{36})$#', $path, $matches)) {
        $token = (string) ($_GET['token'] ?? ''); if ($token === '') fail('Access token is required.', 401);
        $find = $pdo->prepare('SELECT * FROM vaults WHERE id = ?'); $find->execute([$matches[1]]); $vault = $find->fetch();
        if (!$vault) fail('Vault not found.', 404);
        if ($vault['status'] !== 'released') fail('Vault has not been released.', 403);
        if (!$vault['token_hash'] || !password_verify($token, $vault['token_hash'])) fail('Invalid access token.', 401);
        $view = vaultView($pdo, $vault);
        respond(['message' => 'Vault access granted.', 'vault' => ['id' => $view['_id'], '_id' => $view['_id'], 'name' => $view['name'], 'recipients' => $view['recipients'], 'items' => $view['items'], 'releasedAt' => $view['releasedAt']]]);
    }

    $userId = authenticatedUserId();

    // Vault list and creation.
    if ($method === 'GET' && $path === '/api/vault') {
        $find = $pdo->prepare('SELECT * FROM vaults WHERE owner_id = ? ORDER BY created_at DESC'); $find->execute([$userId]);
        $vaults = array_map(fn($vault) => vaultView($pdo, $vault, false), $find->fetchAll());
        respond(['message' => 'All user vaults', 'vaults' => $vaults]);
    }
    if ($method === 'POST' && $path === '/api/vault/create') {
        [$name, $recipients, $interval, $grace] = validateVaultInput(body()); $id = uuid(); $time = now(); $next = addMinutes($time, $interval);
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO vaults (id, owner_id, name, check_in_interval, grace_period, status, last_active_at, next_check_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, \'active\', ?, ?, ?, ?)')->execute([$id, $userId, $name, $interval, $grace, $time, $next, $time, $time]);
        $add = $pdo->prepare('INSERT INTO vault_recipients (vault_id, email, created_at) VALUES (?, ?, ?)'); foreach ($recipients as $email) $add->execute([$id, $email, $time]);
        $pdo->commit(); $find = $pdo->prepare('SELECT * FROM vaults WHERE id = ?'); $find->execute([$id]); respond(['message' => 'Vault created successfully.', 'vault' => vaultView($pdo, $find->fetch())], 201);
    }

    if (preg_match('#^/api/vault/([0-9a-f-]{36})$#', $path, $matches) && $method === 'GET') {
        $find = $pdo->prepare('SELECT * FROM vaults WHERE id = ? AND owner_id = ?'); $find->execute([$matches[1], $userId]); $vault = $find->fetch();
        if (!$vault) fail('Vault not found.', 404); respond(['message' => 'Found vault', 'vault' => vaultView($pdo, $vault)]);
    }
    if (preg_match('#^/api/vault/update/([0-9a-f-]{36})$#', $path, $matches) && $method === 'PUT') {
        $find = $pdo->prepare('SELECT * FROM vaults WHERE id = ? AND owner_id = ?'); $find->execute([$matches[1], $userId]); $vault = $find->fetch(); if (!$vault) fail('Vault not found.', 404);
        [$name, $recipients, $interval, $grace] = validateVaultInput(body()); $time = now(); $next = addMinutes($time, $interval);
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE vaults SET name = ?, check_in_interval = ?, grace_period = ?, next_check_at = ?, updated_at = ? WHERE id = ?')->execute([$name, $interval, $grace, $next, $time, $vault['id']]);
        $pdo->prepare('DELETE FROM vault_recipients WHERE vault_id = ?')->execute([$vault['id']]); $add = $pdo->prepare('INSERT INTO vault_recipients (vault_id, email, created_at) VALUES (?, ?, ?)'); foreach ($recipients as $email) $add->execute([$vault['id'], $email, $time]);
        $pdo->commit(); $find->execute([$vault['id'], $userId]); respond(['message' => 'Vault updated successfully.', 'vault' => vaultView($pdo, $find->fetch())]);
    }
    if (preg_match('#^/api/vault/delete/([0-9a-f-]{36})$#', $path, $matches) && $method === 'DELETE') {
        $delete = $pdo->prepare('DELETE FROM vaults WHERE id = ? AND owner_id = ?'); $delete->execute([$matches[1], $userId]); if (!$delete->rowCount()) fail('Vault not found or unauthorized.', 404); respond(['message' => 'Vault and all its items deleted successfully.']);
    }
    if (preg_match('#^/api/vault/([0-9a-f-]{36})/checkin$#', $path, $matches) && $method === 'POST') {
        $find = $pdo->prepare('SELECT * FROM vaults WHERE id = ? AND owner_id = ?'); $find->execute([$matches[1], $userId]); $vault = $find->fetch(); if (!$vault) fail('Vault not found.', 404); if ($vault['status'] === 'released') fail('Released vault cannot be checked in.');
        $time = now(); $next = addMinutes($time, (int) $vault['check_in_interval']);
        $pdo->prepare("UPDATE vaults SET status = 'active', last_active_at = ?, next_check_at = ?, grace_period_ends_at = NULL, updated_at = ? WHERE id = ?")->execute([$time, $next, $time, $vault['id']]); $find->execute([$vault['id'], $userId]); respond(['message' => 'Check-in successful! Vault timer has been reset.', 'vault' => vaultView($pdo, $find->fetch())]);
    }

    // Vault item routes.
    if (preg_match('#^/api/vault/([0-9a-f-]{36})/item/create$#', $path, $matches) && $method === 'POST') {
        $data = body(); $title = trim((string) ($data['title'] ?? '')); $content = trim((string) ($data['content'] ?? '')); if ($title === '' || $content === '') fail('Item title and content are required.');
        $owned = $pdo->prepare('SELECT id FROM vaults WHERE id = ? AND owner_id = ?'); $owned->execute([$matches[1], $userId]); if (!$owned->fetch()) fail('Vault not found.', 404);
        $id = uuid(); $time = now(); $pdo->prepare('INSERT INTO vault_items (id, vault_id, title, content, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)')->execute([$id, $matches[1], $title, $content, $time, $time]); respond(['message' => 'Item added.', 'item' => ['_id' => $id, 'title' => $title, 'content' => $content, 'createdAt' => $time, 'updatedAt' => $time]], 201);
    }
    if (preg_match('#^/api/vault/([0-9a-f-]{36})/item/([0-9a-f-]{36})$#', $path, $matches) && in_array($method, ['PUT', 'DELETE'], true)) {
        $owned = $pdo->prepare('SELECT id FROM vaults WHERE id = ? AND owner_id = ?'); $owned->execute([$matches[1], $userId]); if (!$owned->fetch()) fail('Vault not found.', 404);
        if ($method === 'DELETE') { $delete = $pdo->prepare('DELETE FROM vault_items WHERE id = ? AND vault_id = ?'); $delete->execute([$matches[2], $matches[1]]); if (!$delete->rowCount()) fail('Item not found.', 404); respond(['message' => 'Item deleted successfully.']); }
        $data = body(); $title = trim((string) ($data['title'] ?? '')); $content = trim((string) ($data['content'] ?? '')); if ($title === '' || $content === '') fail('Item title and content are required.'); $time = now();
        $update = $pdo->prepare('UPDATE vault_items SET title = ?, content = ?, updated_at = ? WHERE id = ? AND vault_id = ?'); $update->execute([$title, $content, $time, $matches[2], $matches[1]]); if (!$update->rowCount()) fail('Item not found.', 404); respond(['message' => 'Item updated successfully.', 'item' => ['_id' => $matches[2], 'title' => $title, 'content' => $content, 'updatedAt' => $time]]);
    }
    fail('Route not found.', 404);
} catch (PDOException $error) {
    error_log($error->getMessage()); fail('Database server error.', 500);
} catch (Throwable $error) {
    error_log($error->getMessage()); fail('Server error.', 500);
}

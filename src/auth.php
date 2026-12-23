<?php

declare(strict_types=1);

function start_secure_session(array $config): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $sessionConfig = $config['session'] ?? [];
    $name = (string) ($sessionConfig['name'] ?? 'phplink_session');
    $lifetime = (int) ($sessionConfig['lifetime'] ?? 604800);
    $cookiePath = base_path() === '' ? '/' : base_path() . '/';

    session_name($name);
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path' => $cookiePath,
        'domain' => '',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $submitted): bool
{
    if ($submitted === null || $submitted === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals((string) $_SESSION['csrf_token'], $submitted);
}

function current_user(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id']) || !is_string($_SESSION['user_id'])) {
        return null;
    }

    static $cached = false;
    static $user = null;
    if ($cached) {
        return $user;
    }

    $stmt = $pdo->prepare('SELECT id, email, created_at FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $row = $stmt->fetch();

    $cached = true;
    $user = $row ?: null;
    if ($user === null) {
        unset($_SESSION['user_id'], $_SESSION['user_email']);
    }
    return $user;
}

function register_user(PDO $pdo, string $email, string $password): array
{
    $normalized = strtolower(trim($email));

    if ($normalized === '' || filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
        return ['error' => 'Geçerli bir e-posta adresi girin.'];
    }

    if (strlen($password) < 6) {
        return ['error' => 'Şifre en az 6 karakter olmalıdır.'];
    }

    if (strlen($password) > 128) {
        return ['error' => 'Şifre en fazla 128 karakter olabilir.'];
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute([':email' => $normalized]);
    if ($check->fetch()) {
        return ['error' => 'Bu e-posta adresi zaten kayıtlı.'];
    }

    $id = generate_uuid();
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $insert = $pdo->prepare('INSERT INTO users (id, email, password_hash) VALUES (:id, :email, :hash)');
    $insert->execute([
        ':id' => $id,
        ':email' => $normalized,
        ':hash' => $hash,
    ]);

    return ['success' => true, 'user' => ['id' => $id, 'email' => $normalized]];
}

function login_user(PDO $pdo, string $email, string $password): array
{
    $normalized = strtolower(trim($email));

    if ($normalized === '' || $password === '') {
        return ['error' => 'E-posta ve şifre gereklidir.'];
    }

    $stmt = $pdo->prepare('SELECT id, email, password_hash FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $normalized]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return ['error' => 'E-posta veya şifre hatalı.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (string) $user['id'];
    $_SESSION['user_email'] = (string) $user['email'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return ['success' => true, 'user' => ['id' => $user['id'], 'email' => $user['email']]];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'] ?? '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}

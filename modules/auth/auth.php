<?php

function auth_base_url(): string
{
    return str_starts_with($_SERVER['SCRIPT_NAME'] ?? '', '/sarawak-crafts/')
        ? '/sarawak-crafts/' : '/';
}

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (!session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_path' => auth_base_url(),
        'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'cookie_samesite' => 'Lax',
    ])) {
        throw new RuntimeException('Unable to start the session.');
    }
}

function auth_db(): PDO
{
    static $pdo;
    if ($pdo === null) {
        require __DIR__ . '/../../config/db.php';
    }
    return $pdo;
}

function auth_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function auth_redirect(string $path): never
{
    header('Location: ' . auth_base_url() . $path, true, 303);
    exit;
}

function auth_csrf_token(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function auth_assert_csrf(): void
{
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Your session could not be verified. Reload the form and try again.');
    }
}

function auth_form_is_post(): bool
{
    auth_start_session();
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'POST') {
        auth_assert_csrf();
        return true;
    }
    if ($method === 'GET' || $method === 'HEAD') {
        return false;
    }
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}

function auth_regenerate_session(): void
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Unable to renew the session.');
    }
}

function auth_current_user(): ?array
{
    auth_start_session();
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $statement = auth_db()->prepare(
        "SELECT user_id, full_name, email, contact_number, address_line, postcode, city, state, role
         FROM users WHERE user_id = ? AND status = 'active'"
    );
    $statement->execute([$_SESSION['user_id']]);
    $user = $statement->fetch();
    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['full_name'], $_SESSION['role'], $_SESSION['csrf_token']);
        auth_regenerate_session();
        return null;
    }

    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    return $user;
}

// Call before sending output and specify the roles allowed on the route.
function auth_require_role(string ...$roles): array
{
    $user = auth_current_user();
    if ($user === null) {
        auth_redirect('modules/auth/login.php');
    }
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have access to this page.');
    }
    return $user;
}

function auth_post_string(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

function auth_valid_email(string $email): bool
{
    return strlen($email) <= 100 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function auth_is_duplicate(PDOException $error): bool
{
    return ($error->errorInfo[1] ?? null) === 1062;
}

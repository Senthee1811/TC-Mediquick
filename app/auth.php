<?php
/** Registration, login, sessions, roles and permissions. */

function current_user(): ?array
{
    static $user;
    if ($user !== null) {
        return $user ?: null;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $user = null;
    }
    $user = fetch_one(
        'SELECT u.*, r.name AS role_name
           FROM users u JOIN roles r ON r.id = u.role_id
          WHERE u.id = ? AND u.is_active = 1',
        [$id]
    );
    if (!$user) {                       // account disabled or deleted mid-session
        logout_user();
        return null;
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function user_permissions(): array
{
    static $permissions;
    if ($permissions !== null) {
        return $permissions;
    }
    $user = current_user();
    if (!$user) {
        return $permissions = [];
    }
    $rows = fetch_all('SELECT permission FROM role_permissions WHERE role_id = ?', [$user['role_id']]);
    return $permissions = array_column($rows, 'permission');
}

function has_permission(string $permission): bool
{
    return in_array($permission, user_permissions(), true);
}

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? url('/index.php');
        flash('Please log in to continue.', 'info');
        redirect('/login.php');
    }
}

/** Top of every protected page: login first, then the permission. */
function require_permission(string $permission): void
{
    require_login();
    if (!has_permission($permission)) {
        abort(403, 'This page is for pharmacy staff.');
    }
}

function require_customer(): array
{
    require_login();
    $user = current_user();
    if ($user['role_name'] !== 'customer') {
        abort(403, 'Staff accounts cannot place customer orders.');
    }
    return $user;
}

/* ------------------------------------------------------------ throttle */

function login_attempts_left(string $email): int
{
    $key   = strtolower($email);
    $entry = $_SESSION['login_attempts'][$key] ?? null;
    if (!$entry || $entry['until'] < time()) {
        return 5;
    }
    return max(0, 5 - $entry['count']);
}

function record_failed_login(string $email): void
{
    $key   = strtolower($email);
    $entry = $_SESSION['login_attempts'][$key] ?? ['count' => 0, 'until' => 0];
    if ($entry['until'] < time()) {
        $entry = ['count' => 0, 'until' => time() + 900];   // 15 minute window
    }
    $entry['count']++;
    $_SESSION['login_attempts'][$key] = $entry;
}

function clear_failed_logins(string $email): void
{
    unset($_SESSION['login_attempts'][strtolower($email)]);
}

/* --------------------------------------------------------------- login */

/** Returns the user row, or null. The caller shows one generic message. */
function attempt_login(string $email, string $password): ?array
{
    $user = fetch_one(
        'SELECT u.*, r.name AS role_name
           FROM users u JOIN roles r ON r.id = u.role_id
          WHERE u.email = ?',
        [$email]
    );
    if (!$user || !$user['is_active'] || !password_verify($password, $user['password_hash'])) {
        return null;
    }
    return $user;
}

function start_session_for(array $user): void
{
    session_regenerate_id(true);          // a new session ID after login
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['logged_at'] = time();
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* -------------------------------------------------------- registration */

/** @return array{0:?int,1:array} new user id and the errors found */
function register_customer(array $input): array
{
    $errors = [];
    $name    = trim($input['name'] ?? '');
    $email   = strtolower(trim($input['email'] ?? ''));
    $phone   = trim($input['phone'] ?? '');
    $address = trim($input['address'] ?? '');
    $password = (string)($input['password'] ?? '');
    $confirm  = (string)($input['password_confirm'] ?? '');

    if (strlen($name) < 3)                 $errors['name']     = 'Please give your full name.';
    if (!valid_email($email))              $errors['email']    = 'Please give a valid email address.';
    if ($phone !== '' && !valid_phone($phone)) $errors['phone'] = 'Please give a valid phone number.';
    if (!valid_password($password))        $errors['password'] = 'Use at least 8 characters with a letter and a number.';
    if ($password !== $confirm)            $errors['password_confirm'] = 'The two passwords do not match.';
    if (strlen($address) < 5)              $errors['address']  = 'Please give a delivery address.';

    if (!$errors && fetch_value('SELECT id FROM users WHERE email = ?', [$email])) {
        $errors['email'] = 'An account already uses that email address.';
    }
    if ($errors) {
        return [null, $errors];
    }

    q(
        'INSERT INTO users (role_id, name, email, password_hash, phone, address)
         VALUES ((SELECT id FROM roles WHERE name = ?), ?, ?, ?, ?, ?)',
        ['customer', $name, $email, password_hash($password, PASSWORD_DEFAULT), $phone ?: null, $address]
    );
    return [(int)db()->lastInsertId(), []];
}

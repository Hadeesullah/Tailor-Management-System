<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

/** Attempt to log a user in. Returns true on success. */
function attempt_login(string $email, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];
        return true;
    }
    return false;
}

/** Is a user currently logged in? */
function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

/** Return the current logged-in user (or null). */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Guard a page: redirect to login if not authenticated. */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
}

/** Log the current user out. */
function logout(): void
{
    $_SESSION = [];
    session_destroy();
}

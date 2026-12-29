<?php
/**
 * includes/auth.php
 * Sessions, login state and role-based access control (FR-01 to FR-04, NFR-05).
 *
 * Every protected PAGE starts with:      require_role('accountant');
 * Every protected AJAX endpoint starts:  require_role_api('accountant');
 * Hiding a menu item is NOT security. The check must run on the server.
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';

// Start the session with safe cookie settings.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,      // JavaScript cannot read the cookie
        'samesite' => 'Lax',     // basic CSRF protection
    ]);
    session_start();
}

// FR-04: expire the session after inactivity.
if (isset($_SESSION['user'])) {
    $last = $_SESSION['last_activity'] ?? time();
    if (time() - $last > SESSION_TIMEOUT) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = ['type' => 'info', 'message' => t('login.expired')];
    } elseif (!defined('BACKGROUND_POLL')) {
        // Timer-driven AJAX endpoints define BACKGROUND_POLL so they do not keep the session alive.
        $_SESSION['last_activity'] = time();
    }
}

/** The logged-in user as an array (id, name, username, role) or null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Called by login.php after the password is verified. */
function login_user(array $row): void
{
    session_regenerate_id(true);   // prevents session fixation
    $_SESSION['user'] = [
        'id'       => (int)$row['id'],
        'name'     => $row['name'],
        'username' => $row['username'],
        'role'     => $row['role'],
    ];
    $_SESSION['last_activity'] = time();
    $_SESSION['login_failures'] = 0;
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

/** Page guard. Logged out -> login page. Wrong role -> own dashboard. */
function require_role(string ...$roles): array
{
    $user = current_user();
    if (!$user) {
        redirect('/login.php');
    }
    if (!in_array($user['role'], $roles, true)) {
        flash_set('error', t('login.forbidden'));
        redirect(ROLE_HOME[$user['role']]);
    }
    return $user;
}

/** AJAX guard. Returns JSON errors instead of redirecting. */
function require_role_api(string ...$roles): array
{
    $user = current_user();
    if (!$user) {
        json_response(['ok' => false, 'error' => 'Not signed in'], 401);
    }
    if (!in_array($user['role'], $roles, true)) {
        json_response(['ok' => false, 'error' => 'Forbidden'], 403);
    }
    return $user;
}

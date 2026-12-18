<?php
/**
 * login.php  (FR-01, FR-02, FR-04, NFR-01, NFR-02, NFR-04)
 * Shows the login form and handles the submitted username/password.
 */
require_once __DIR__ . '/includes/auth.php';

// Already signed in? Go straight to your dashboard.
if (current_user()) {
    redirect(ROLE_HOME[current_user()['role']]);
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!csrf_verify()) {
        $error = 'Your form expired. Please try again.';
    } elseif (($_SESSION['login_failures'] ?? 0) >= 5 && time() < ($_SESSION['login_locked_until'] ?? 0)) {
        // Basic brute-force slowdown: 5 wrong tries = 2 minute pause.
        $error = t('login.locked');
    } elseif ($username === '' || $password === '') {
        // NFR-04: server-side validation even though login.js checks too.
        $error = t('login.required');
    } else {
        // NFR-02: prepared statement, user input is never placed inside the SQL text.
        $stmt = db()->prepare('SELECT id, name, username, password_hash, role
                               FROM users WHERE username = ? AND is_active = 1');
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        // Verify against a dummy hash when the user is not found, so timing does not reveal usernames.
        $hash = $row['password_hash'] ?? password_hash('dummy-password', PASSWORD_BCRYPT);
        if ($row && password_verify($password, $hash)) {
            login_user($row);
            redirect(ROLE_HOME[$row['role']]);
        }

        $_SESSION['login_failures'] = ($_SESSION['login_failures'] ?? 0) + 1;
        if ($_SESSION['login_failures'] >= 5) {
            $_SESSION['login_locked_until'] = time() + 120;
        }
        $error = t('login.invalid');
    }
}

$flash = flash_get();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url('/assets/img/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body class="login-page">
<a class="corner-logo" href="<?= e(url('/login.php')) ?>"><img src="<?= e(url('/assets/img/logo.png')) ?>" alt="HarvestLink" width="900" height="244"></a>
<div class="auth-shell">

    <!-- Left: welcome text over the tea photo (the photo is the page background in style.css) -->
    <section class="auth-hero" aria-label="About HarvestLink">
        <p class="eyebrow"><?= e(t('login.eyebrow')) ?></p>
        <h1><?= e(t('login.headline_a')) ?> <em><?= e(t('login.headline_b')) ?></em></h1>
        <p class="lead"><?= e(t('login.lead')) ?></p>
    </section>

    <!-- Right: the login form -->
    <main class="login-card">
        <h1><?= e(t('login.title')) ?></h1>
        <p class="sub"><?= e(t('login.intro')) ?></p>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="" id="loginForm" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="username"><?= e(t('login.username')) ?></label>
                <div class="input-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    <input type="text" id="username" name="username" value="<?= e($username) ?>"
                           autocomplete="username" autofocus required>
                </div>
                <small class="field-error" id="usernameError" role="alert"></small>
            </div>
            <div class="field">
                <label for="password"><?= e(t('login.password')) ?></label>
                <div class="input-icon has-toggle">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                    <button type="button" class="toggle-pass" id="togglePassword" aria-pressed="false">Show</button>
                </div>
                <small class="field-error" id="passwordError" role="alert"></small>
            </div>
            <button type="submit" class="btn btn-block"><?= e(t('login.submit')) ?> <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
        </form>
        <p class="role-note"><?= e(t('login.rolenote')) ?></p>

    </main>
</div>
<script src="<?= e(url('/assets/js/login.js')) ?>"></script>
</body>
</html>

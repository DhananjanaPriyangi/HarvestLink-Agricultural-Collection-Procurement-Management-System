<?php
/**
 * includes/header.php
 * Top of every logged-in page. Before including it, set:
 *   $pageTitle = 'Overview';   $activeNav = 'dashboard';
 *   Optional: $pageStyles = ['/assets/css/rates.css'];  (page-specific CSS, like $pageScripts in footer.php)
 * The page must already have called require_role(...).
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/menu.php';

$user      = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';
$flash     = flash_get();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url('/assets/img/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/dark.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
<?php foreach (($pageStyles ?? []) as $href): ?>
    <link rel="stylesheet" href="<?= e(url($href)) ?>">
<?php endforeach; ?>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
</head>
<?php $menuItems = menu_for($user['role']); ?>
<body class="app<?= $menuItems ? '' : ' no-sidebar' ?>">
<a class="skip-link" href="#main"><?= e(t('common.skip')) ?></a>

<header class="topbar">
    <?php if ($menuItems): ?><button class="menu-toggle" id="menuToggle" type="button" aria-label="<?= e(t('nav.open_menu')) ?>" aria-expanded="false" aria-controls="sidebar">&#9776;</button><?php endif; ?>
    <a class="brand" href="<?= e(url(ROLE_HOME[$user['role']])) ?>">
        <img class="brand-logo" src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e(APP_NAME) ?>" width="900" height="244">
    </a>
    <div class="who">
        <span class="who-name"><?= e($user['name']) ?></span>
        <span class="role-chip"><?= e(t('role.' . $user['role'])) ?></span>
        <a class="btn btn-light btn-sm" href="<?= e(url('/logout.php')) ?>"><?= e(t('nav.logout')) ?></a>
    </div>
</header>

<?php if ($menuItems): ?>
<nav class="sidebar" id="sidebar" aria-label="<?= e(t('nav.main')) ?>">
    <ul>
    <?php foreach ($menuItems as $item): ?>
        <li><a href="<?= e(url($item['href'])) ?>" class="<?= $item['key'] === $activeNav ? 'active' : '' ?>"
               <?= $item['key'] === $activeNav ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a></li>
    <?php endforeach; ?>
    </ul>
</nav>
<?php endif; ?>

<main class="content" id="main">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>

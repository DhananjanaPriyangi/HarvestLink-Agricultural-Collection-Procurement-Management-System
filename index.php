<?php
/**
 * index.php: public landing page.
 * Signed-in users are sent straight to their own dashboard.
 */
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect(ROLE_HOME[current_user()['role']]);
}
$crops = ['Tea', 'Cinnamon', 'Cardamom', 'Cloves', 'Butterfly Pea', 'Hibiscus', 'Jasmine'];
$roles = [
    ['t' => 'land.farmer_t', 'd' => 'land.farmer_d',
     'icon' => '<path d="M12 21v-9"/><path d="M12 12c0-4 3-7 8-7 0 5-3 8-8 7z"/><path d="M12 15c0-3-2-5-6-5 0 4 2 6 6 5z"/>'],
    ['t' => 'land.agent_t', 'd' => 'land.agent_d',
     'icon' => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>'],
    ['t' => 'land.acct_t', 'd' => 'land.acct_d',
     'icon' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(APP_NAME) ?> | <?= e(t('land.title')) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url('/assets/img/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/landing.css')) ?>">
</head>
<body class="landing">
<header class="landing-top">
    <a class="brand" href="<?= e(url('/')) ?>"><img class="brand-logo" src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e(APP_NAME) ?>" width="900" height="244"></a>
    <a class="btn btn-sm" href="<?= e(url('/login.php')) ?>"><?= e(t('land.signin')) ?></a>
</header>
<main>
    <section class="hero">
        <div class="hero-inner">
            <p class="eyebrow"><?= e(t('land.eyebrow')) ?></p>
            <h1><?= e(t('land.headline_a')) ?> <em><?= e(t('land.headline_b')) ?></em></h1>
            <p class="lead"><?= e(t('land.lead')) ?></p>
            <a class="btn btn-lg" href="<?= e(url('/login.php')) ?>"><?= e(t('land.cta')) ?></a>
        </div>
    </section>

    <section class="section" aria-labelledby="crops-h">
        <h2 id="crops-h"><?= e(t('land.crops_title')) ?></h2>
        <p class="sub"><?= e(t('land.crops_sub')) ?></p>
        <ul class="crop-list">
            <?php foreach ($crops as $c): ?><li><?= e($c) ?></li><?php endforeach; ?>
        </ul>
    </section>

    <section class="section" aria-labelledby="roles-h">
        <h2 id="roles-h"><?= e(t('land.roles_title')) ?></h2>
        <div class="role-cards">
            <?php foreach ($roles as $r): ?>
            <article class="role-card">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $r['icon'] ?></svg></span>
                <h3><?= e(t($r['t'])) ?></h3>
                <p><?= e(t($r['d'])) ?></p>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<footer class="landing-foot"><?= e(t('land.footer')) ?></footer>
</body>
</html>

<?php
/**
 * index.php: public landing page.
 * Signed-in users are sent straight to their own page.
 * Dark green design: hero photo, the seven crops, the three roles, how it works, sign-in call to action.
 */
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect(ROLE_HOME[current_user()['role']]);
}

// name, photo file, category text key, photo description key
$crops = [
    ['Tea',           'tea',           'land.cat_tea',      'land.alt_tea'],
    ['Cinnamon',      'cinnamon',      'land.cat_spice',    'land.alt_cinnamon'],
    ['Cardamom',      'cardamom',      'land.cat_spice',    'land.alt_cardamom'],
    ['Cloves',        'cloves',        'land.cat_spice',    'land.alt_cloves'],
    ['Butterfly Pea', 'butterfly-pea', 'land.cat_herbal',   'land.alt_butterfly'],
    ['Hibiscus',      'hibiscus',      'land.cat_herbal',   'land.alt_hibiscus'],
    ['Jasmine',       'jasmine',       'land.cat_fragrant', 'land.alt_jasmine'],
];
$roles = [
    ['t' => 'land.farmer_t', 'd' => 'land.farmer_d',
     'icon' => '<path d="M12 21v-9"/><path d="M12 12c0-4 3-7 8-7 0 5-3 8-8 7z"/><path d="M12 15c0-3-2-5-6-5 0 4 2 6 6 5z"/>'],
    ['t' => 'land.agent_t', 'd' => 'land.agent_d',
     'icon' => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>'],
    ['t' => 'land.acct_t', 'd' => 'land.acct_d',
     'icon' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>'],
];
$steps = [1, 2, 3, 4];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(APP_NAME) ?> | <?= e(t('land.title')) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url('/assets/img/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/dark.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/landing.css')) ?>">
</head>
<body class="landing">
<a class="skip-link" href="#main"><?= e(t('common.skip')) ?></a>

<header class="landing-top">
    <a class="brand" href="<?= e(url('/')) ?>"><img class="brand-logo" src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e(APP_NAME) ?>" width="900" height="244"></a>
    <nav class="top-links" aria-label="<?= e(t('land.nav_main')) ?>">
        <a href="#crops"><?= e(t('land.nav_crops')) ?></a>
        <a href="#roles"><?= e(t('land.nav_roles')) ?></a>
        <a href="#how"><?= e(t('land.nav_how')) ?></a>
    </nav>
    <a class="btn btn-sm" href="<?= e(url('/login.php')) ?>"><?= e(t('land.signin')) ?></a>
</header>

<main id="main">
    <section class="hero">
        <div class="hero-inner">
            <p class="pill"><?= e(t('land.eyebrow')) ?></p>
            <h1><?= e(t('land.headline_a')) ?> <em><?= e(t('land.headline_b')) ?></em></h1>
            <p class="lead"><?= e(t('land.lead')) ?></p>
            <div class="hero-actions">
                <a class="btn btn-lg" href="<?= e(url('/login.php')) ?>"><?= e(t('land.cta')) ?>
                    <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                <a class="btn btn-light btn-lg" href="#crops"><?= e(t('land.cta_ghost')) ?></a>
            </div>
        </div>
        <ul class="facts" aria-label="HarvestLink at a glance">
            <li><strong><?= count($crops) ?></strong><span><?= e(t('land.fact1_t')) ?></span></li>
            <li><strong><?= count($roles) ?></strong><span><?= e(t('land.fact2_t')) ?></span></li>
            <li><strong><?= e(t('land.fact3_v')) ?></strong><span><?= e(t('land.fact3_t')) ?></span></li>
            <li><strong><?= e(t('land.fact4_v')) ?></strong><span><?= e(t('land.fact4_t')) ?></span></li>
        </ul>
    </section>

    <section class="section" id="crops" aria-labelledby="crops-h">
        <p class="eyebrow"><?= e(t('land.crops_eyebrow')) ?></p>
        <h2 id="crops-h"><?= e(t('land.crops_title')) ?></h2>
        <p class="sub"><?= e(t('land.crops_sub')) ?></p>
        <ul class="crop-grid">
            <?php foreach ($crops as [$name, $file, $catKey, $altKey]): ?>
            <li class="crop-card">
                <img src="<?= e(url('/assets/img/crops/' . $file . '.jpg')) ?>" alt="<?= e(t($altKey)) ?>" width="560" height="700" loading="lazy">
                <span class="tag"><?= e(t($catKey)) ?></span>
                <h3><?= e($name) ?></h3>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="section" id="roles" aria-labelledby="roles-h">
        <p class="eyebrow"><?= e(t('land.roles_eyebrow')) ?></p>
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

    <section class="section how" id="how" aria-labelledby="how-h">
        <div class="how-text">
            <p class="eyebrow"><?= e(t('land.how_eyebrow')) ?></p>
            <h2 id="how-h"><?= e(t('land.how_title')) ?></h2>
            <ol class="steps">
                <?php foreach ($steps as $n): ?>
                <li>
                    <span class="step-no" aria-hidden="true"><?= $n ?></span>
                    <div><h3><?= e(t('land.step' . $n . '_t')) ?></h3><p><?= e(t('land.step' . $n . '_d')) ?></p></div>
                </li>
                <?php endforeach; ?>
            </ol>
        </div>
        <img class="how-photo" src="<?= e(url('/assets/img/extra/tea-tins.jpg')) ?>" alt="<?= e(t('land.how_alt')) ?>" width="600" height="1067" loading="lazy">
    </section>

    <section class="final" aria-labelledby="final-h">
        <div class="final-text">
            <h2 id="final-h"><?= e(t('land.final_title')) ?></h2>
            <p><?= e(t('land.final_d')) ?></p>
            <a class="btn btn-lg" href="<?= e(url('/login.php')) ?>"><?= e(t('land.signin')) ?>
                <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        </div>
        <img src="<?= e(url('/assets/img/extra/herbs.jpg')) ?>" alt="<?= e(t('land.final_alt')) ?>" width="640" height="960" loading="lazy">
    </section>
</main>

<footer class="landing-foot">
    <a class="brand" href="<?= e(url('/')) ?>"><img class="brand-logo" src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e(APP_NAME) ?>" width="900" height="244"></a>
    <p><?= e(t('land.footer')) ?></p>
    <p class="small"><?= e(t('land.footer_note')) ?></p>
</footer>
</body>
</html>

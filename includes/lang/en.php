<?php
/**
 * includes/lang/en.php
 * All interface text lives here (NFR-19). To add Sinhala or Tamil later,
 * copy this file to si.php / ta.php and translate the values.
 * Use in pages:  <?= e(t('login.title')) ?>
 */
$core = [
    'app.tagline'        => 'Growing together',
    'login.title'        => 'Login',
    'login.intro'        => 'Access your account',
    'login.eyebrow'      => 'Growing together · Connecting harvests',
    'login.headline_a'   => 'Every harvest deserves a',
    'login.headline_b'   => 'better connection.',
    'login.lead'         => 'A smarter way to connect farmers, collection agents, and factory teams.',
    'login.rolenote'     => 'Your workspace opens automatically based on your account.',
    'login.username'     => 'Username',
    'login.password'     => 'Password',
    'login.submit'       => 'Sign in',
    'login.invalid'      => 'Incorrect username or password.',
    'login.required'     => 'Please enter both username and password.',
    'login.locked'       => 'Too many failed attempts. Please wait a few minutes and try again.',
    'login.expired'      => 'You were signed out after a period of inactivity.',
    'login.loggedout'    => 'You have been signed out.',
    'login.forbidden'    => 'You do not have permission to open that page.',
    'nav.logout'         => 'Sign out',
    'role.farmer'        => 'Smallholder Farmer',
    'role.agent'         => 'Collection Agent',
    'role.accountant'    => 'Factory Accountant',
    'common.coming_soon' => 'Coming soon',
    'common.confirm_delete' => 'Are you sure you want to delete this? This cannot be undone.',
];

// Text for each part of the site lives in its own file: lang/en_*.php (layout, dashboards, landing, ...).
// Every file found here is merged in, so a part that is not uploaded yet simply adds nothing.
$strings = $core;
foreach (glob(__DIR__ . '/en_*.php') as $file) {
    $strings = array_merge($strings, require $file);
}
return $strings;

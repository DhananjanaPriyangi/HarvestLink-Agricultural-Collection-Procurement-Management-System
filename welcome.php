<?php
/**
 * includes/welcome.php
 * The "Welcome back" banner at the top of every role page.
 *   welcome_banner('farmer', true)   on a role's home page (the role name is the page heading)
 *   welcome_banner('farmer')         on other pages (they have their own heading)
 * Text comes from includes/lang/en_welcome.php. The banner photos are decoration only (empty alt).
 */
require_once __DIR__ . '/helpers.php';

const WELCOME_IMAGES = [
    'farmer'     => '/assets/img/extra/plantation.jpg',
    'agent'      => '/assets/img/login-bg.jpg',
    'accountant' => '/assets/img/extra/banner-crops.jpg',
];

function welcome_banner(string $role, bool $asHeading = false): string
{
    $tag = $asHeading ? 'h1' : 'p';
    return '<section class="welcome">'
         . '<img class="welcome-img" src="' . e(url(WELCOME_IMAGES[$role] ?? WELCOME_IMAGES['agent'])) . '" alt="">'
         . '<div class="welcome-text">'
         . '<p class="welcome-hi">' . e(t('welcome.back')) . '</p>'
         . '<' . $tag . ' class="welcome-role">' . e(t('role.' . $role)) . '</' . $tag . '>'
         . '<p class="welcome-sub">' . e(t('welcome.' . $role)) . '</p>'
         . '</div></section>';
}

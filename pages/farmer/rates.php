<?php
/**
 * pages/farmer/rates.php  (FR-26: Today's Rates for the farmer)
 * Shows the live rate ticker. The numbers come from includes/rates.php first
 * and are refreshed every 30 seconds by assets/js/ticker.js (AJAX to api/rates.php).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/rates.php';
$user = require_role('farmer');

$pageTitle   = t('rates.farmer_title');
$activeNav   = 'rates';
$pageStyles  = ['/assets/css/rates.css'];
$pageScripts = ['/assets/js/ticker.js'];
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="page-title"><?= e(t('rates.farmer_title')) ?></h1>
<p class="page-intro"><?= e(t('rates.farmer_intro')) ?></p>

<?= rate_ticker_html() ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>

<?php
/**
 * pages/farmer/dashboard.php  (Smallholder Farmer home)
 * Blank for now. Only the signed-in farmer can open it (server-side role check, NFR-05).
 * The real page is built in a later step.
 */
require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('farmer');

$pageTitle = 'Smallholder Farmer';
$activeNav = 'dashboard';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/footer.php';

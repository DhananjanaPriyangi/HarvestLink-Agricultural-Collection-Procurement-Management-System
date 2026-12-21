<?php
/**
 * pages/agent/dashboard.php  (Collection Agent home)
 * Blank for now. Only the signed-in agent can open it (server-side role check, NFR-05).
 * The real page is built in a later step.
 */
require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('agent');

$pageTitle = 'Collection Agent';
$activeNav = 'dashboard';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/footer.php';

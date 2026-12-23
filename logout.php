<?php
/**
 * logout.php (FR-04)
 * Destroys the session, then shows the login page with a message.
 */
require_once __DIR__ . '/includes/auth.php';

logout_user();
session_start();                       // new empty session just to carry the flash message
flash_set('info', t('login.loggedout'));
redirect('/login.php');

<?php
/**
 * config/config.php
 * Central settings for HarvestLink. Change values here, nowhere else.
 * (NFR-14: code is split into config / api / pages / includes)
 */

// Folder name under htdocs. XAMPP: C:\xampp\htdocs\harvestlink  ->  http://localhost/harvestlink
define('BASE_URL', getenv('HARVESTLINK_BASE') !== false ? getenv('HARVESTLINK_BASE') : '/harvestlink');
define('APP_NAME', 'HarvestLink');

// Database (XAMPP defaults: user root, empty password)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'harvestlink');
define('DB_USER', 'root');
define('DB_PASS', '');

// FR-04: log the user out after this many seconds of inactivity
define('SESSION_TIMEOUT', 20 * 60);

// Where each role lands after login (FR-03)
const ROLE_HOME = [
    'farmer'     => '/pages/farmer/dashboard.php',
    'agent'      => '/pages/agent/dashboard.php',
    'accountant' => '/pages/accountant/dashboard.php',
];

// Show PHP errors while developing. Set to false for the final demo.
const DEBUG = true;
error_reporting(E_ALL);
ini_set('display_errors', DEBUG ? '1' : '0');

date_default_timezone_set('Asia/Colombo');

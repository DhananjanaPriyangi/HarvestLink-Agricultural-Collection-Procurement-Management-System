<?php
/**
 * includes/helpers.php
 * Small reusable functions used on every page. Read this file first:
 * it explains the habits the whole project follows.
 */
require_once __DIR__ . '/../config/config.php';

/** Escape text before printing it in HTML (NFR-03, stops XSS). ALWAYS use this for output. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a full URL path inside the app: url('/login.php') -> /harvestlink/login.php */
function url(string $path = '/'): string
{
    return BASE_URL . $path;
}

/** Send the browser to another page and stop running this one. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Interface text lookup (NFR-19). Falls back to the key if text is missing. */
function t(string $key): string
{
    static $strings = null;
    if ($strings === null) {
        $strings = require __DIR__ . '/lang/en.php';
    }
    return $strings[$key] ?? $key;
}

// ---------- CSRF: stops other sites from submitting our forms ----------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Put this inside every <form method="post"> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function csrf_verify(): bool
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

// ---------- Flash messages: one-time notices shown after a redirect ----------

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------- JSON for AJAX endpoints in /api ----------

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- Money / weight formatting (display only, never for calculations) ----------

function fmt_money($amount): string
{
    return 'Rs. ' . number_format((float)$amount, 2);
}

function fmt_kg($kg): string
{
    return number_format((float)$kg, 2) . ' kg';
}

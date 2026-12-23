<?php
/**
 * api/rates.php  (FR-26: real-time rate ticker)
 * AJAX endpoint. Replies with JSON: today's rate for every active crop.
 * Open to every signed-in role. Called every 30 seconds by assets/js/ticker.js.
 *
 * Reply:  { ok: true, today: "2026-12-18", as_of: "14:50:12",
 *           rates: [ { product_id, name, category, rate, rate_date, change, direction }, ... ] }
 */

// This endpoint is called by a timer, not by the person. It must not count as "activity",
// or an open rates page would keep the session alive forever and the 20 minute timeout (FR-04) would never fire.
const BACKGROUND_POLL = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rates.php';

require_role_api('farmer', 'agent', 'accountant');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

json_response([
    'ok'    => true,
    'today' => date('Y-m-d'),
    'as_of' => date('H:i:s'),
    'rates' => todays_rates(),
]);

<?php
/**
 * includes/collections.php
 * Leaf, spice and flower intake: one weighed batch per row (FR-13 to FR-19).
 * Used by pages/agent/intake.php and pages/agent/batches.php.
 *
 * The rules this file follows:
 *  - The server works out net weight and payout itself (FR-17). The browser only sends the four
 *    things the agent typed: gross, tare, moisture and coarse. Any other value it sends is ignored.
 *  - net_kg    = gross - tare - (gross x moisture %) - coarse
 *    payout    = net_kg x rate
 *    All money and weight maths uses WHOLE NUMBERS (hundredths) so there are no rounding surprises.
 *  - The rate is read from the database when the batch is saved and stored with it (FR-18),
 *    so a later rate change never changes an old batch.
 *  - An agent can only record produce for farmers on a route that is assigned to that agent.
 *  - A batch is always dated today (no back-dating), and can only be corrected on the same day
 *    by the agent who recorded it (FR-19). Nothing is deleted.
 *  - Every query is a prepared statement (NFR-02).
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/rates.php';

/** A typing-mistake guard: one batch cannot be heavier than this many kg. */
const BATCH_MAX_KG = 5000;

const CROP_CONDITIONS = ['fresh', 'dried'];

// ---------- Maths (whole numbers: 1 unit = 1/100) ----------

/** '12.5' -> 1250 (hundredths). Null when the text is not a number with up to 2 decimals. */
function to_hundredths($raw): ?int
{
    $raw = trim((string)$raw);
    if (!preg_match('/^(\d{1,6})(?:\.(\d{1,2}))?$/', $raw, $m)) {
        return null;
    }
    return (int)$m[1] * 100 + (int)str_pad($m[2] ?? '0', 2, '0');
}

/** 1250 -> '12.50' */
function from_hundredths(int $n): string
{
    return intdiv($n, 100) . '.' . str_pad((string)($n % 100), 2, '0', STR_PAD_LEFT);
}

/**
 * The calculation (FR-14, FR-15, FR-17). All inputs and the result are in hundredths:
 * gross, tare, coarse in 1/100 kg, moisture in 1/100 %, rate in 1/100 Rs.
 * Returns ['net' => 1/100 kg, 'payout' => 1/100 Rs.]
 */
function calc_batch(int $gross, int $tare, int $moisture, int $coarse, int $rate): array
{
    $moistureKg = intdiv($gross * $moisture + 5000, 10000);   // gross x moisture% , rounded to 1/100 kg
    $net = $gross - $tare - $moistureKg - $coarse;
    $payout = intdiv($net * $rate + 50, 100);                  // net kg x rate, rounded to 1/100 Rs.
    return ['net' => $net, 'payout' => $payout];
}

// ---------- Reading ----------

/** Active farmers on routes assigned to this agent (the only farmers this agent may record for). */
function agent_farmers(int $agentId): array
{
    $stmt = db()->prepare(
        'SELECT f.id, f.farmer_code, u.name, r.name AS route_name
         FROM farmers f
         JOIN users u  ON u.id = f.user_id
         JOIN routes r ON r.id = f.route_id
         WHERE r.agent_id = ? AND r.is_active = 1 AND f.is_active = 1
         ORDER BY r.name, f.farmer_code');
    $stmt->execute([$agentId]);
    return $stmt->fetchAll();
}

/** One of this agent's farmers, or null (not on their route, archived, or does not exist). */
function agent_farmer(int $agentId, int $farmerId): ?array
{
    foreach (agent_farmers($agentId) as $f) {
        if ((int)$f['id'] === $farmerId) {
            return $f;
        }
    }
    return null;
}

/** Active crops with today's rate, for the crop drop-down. Crops with no rate yet are left out. */
function intake_products(): array
{
    $rates = [];
    foreach (todays_rates() as $r) {
        if ($r['rate'] !== null) {
            $rates[(int)$r['product_id']] = $r['rate'];
        }
    }
    $out = [];
    foreach (list_products() as $p) {
        if ((int)$p['is_active'] === 1 && isset($rates[(int)$p['id']])) {
            $p['rate'] = $rates[(int)$p['id']];
            $out[] = $p;
        }
    }
    return $out;
}

/** Today's rate for one product as '120.00', or null if none is set. */
function rate_today_for(int $productId): ?string
{
    foreach (todays_rates() as $r) {
        if ((int)$r['product_id'] === $productId) {
            return $r['rate'];
        }
    }
    return null;
}

/** This agent's batches for one day (default today), newest first, with farmer and crop names. */
function agent_batches(int $agentId, ?string $day = null): array
{
    $stmt = db()->prepare(
        'SELECT c.*, fu.name AS farmer_name, f.farmer_code, p.name AS product_name
         FROM collections c
         JOIN farmers f  ON f.id = c.farmer_id
         JOIN users fu   ON fu.id = f.user_id
         JOIN products p ON p.id = c.product_id
         WHERE c.agent_id = ? AND c.collected_on = ?
         ORDER BY c.id DESC');
    $stmt->execute([$agentId, $day ?? date('Y-m-d')]);
    return $stmt->fetchAll();
}

/** One batch recorded by this agent today (the only batches that may be corrected), or null. */
function correctable_batch(int $agentId, int $batchId): ?array
{
    $stmt = db()->prepare(
        'SELECT c.*, fu.name AS farmer_name, f.farmer_code
         FROM collections c
         JOIN farmers f ON f.id = c.farmer_id
         JOIN users fu  ON fu.id = f.user_id
         WHERE c.id = ? AND c.agent_id = ? AND c.collected_on = ?');
    $stmt->execute([$batchId, $agentId, date('Y-m-d')]);
    return $stmt->fetch() ?: null;
}

// ---------- Validation ----------

/**
 * Check the weights part of the form (used for a new batch and for a correction).
 * $in: product_id, crop_condition, gross_kg, tare_kg, moisture_pct, coarse_kg.
 * Returns [$errors, $clean]. $clean holds the checked inputs plus the SERVER's own results:
 * rate (the rate that will be stored), net_kg and payout_amount.
 * $keepFrom: when correcting a batch, pass the old batch. If the crop is unchanged its stored rate is kept.
 * A blank moisture means "use this crop's default for fresh or dried" (FR-16); tare and coarse default to 0.
 */
function check_batch_input(array $in, ?array $keepFrom = null): array
{
    $errors = [];
    $clean  = [];

    $productId = (int)($in['product_id'] ?? 0);
    $product   = $productId ? get_product($productId) : null;
    if (!$product || !(int)$product['is_active']) {
        $errors['product_id'] = t('intake.err_product');
    }
    $clean['product_id'] = $productId;

    $condition = (string)($in['crop_condition'] ?? '');
    if (!in_array($condition, CROP_CONDITIONS, true)) {
        $errors['crop_condition'] = t('intake.err_condition');
    }
    $clean['crop_condition'] = $condition;

    $gross    = to_hundredths($in['gross_kg'] ?? '');
    $tare     = to_hundredths(($in['tare_kg'] ?? '') === '' ? '0' : $in['tare_kg']);
    $coarse   = to_hundredths(($in['coarse_kg'] ?? '') === '' ? '0' : $in['coarse_kg']);
    $moistureRaw = trim((string)($in['moisture_pct'] ?? ''));
    if ($moistureRaw === '' && $product && in_array($condition, CROP_CONDITIONS, true)) {
        $moistureRaw = (string)$product['moisture_' . $condition];
    }
    $moisture = to_hundredths($moistureRaw === '' ? '0' : $moistureRaw);

    if ($gross === null || $gross <= 0 || $gross > BATCH_MAX_KG * 100) {
        $errors['gross_kg'] = sprintf(t('intake.err_gross'), number_format(BATCH_MAX_KG));
    }
    if ($tare === null) {
        $errors['tare_kg'] = t('intake.err_tare');
    }
    if ($coarse === null) {
        $errors['coarse_kg'] = t('intake.err_coarse');
    }
    if ($moisture === null || $moisture > 9999) {
        $errors['moisture_pct'] = t('intake.err_moisture');
    }

    // The rate: today's rate; or, when correcting a batch and the crop did not change, the rate it already has.
    $rate = null;
    if ($product && (int)$product['is_active']) {
        if ($keepFrom && (int)$keepFrom['product_id'] === $productId) {
            $rate = $keepFrom['rate_used'];
        } else {
            $rate = rate_today_for($productId);
        }
        if ($rate === null) {
            $errors['product_id'] = t('intake.err_no_rate');
        }
    }

    if (!$errors) {
        $calc = calc_batch($gross, $tare, $moisture, $coarse, to_hundredths($rate));
        if ($calc['net'] <= 0) {
            $errors['gross_kg'] = t('intake.err_net');
        } else {
            $clean['gross_kg']      = from_hundredths($gross);
            $clean['tare_kg']       = from_hundredths($tare);
            $clean['coarse_kg']     = from_hundredths($coarse);
            $clean['moisture_pct']  = from_hundredths($moisture);
            $clean['rate_used']     = from_hundredths(to_hundredths($rate));
            $clean['net_kg']        = from_hundredths($calc['net']);
            $clean['payout_amount'] = from_hundredths($calc['payout']);
        }
    }
    return [$errors, $clean];
}

// ---------- Writing ----------

/** Save a new batch (always dated today). Returns its id. */
function add_batch(int $agentId, int $farmerId, array $c): int
{
    $stmt = db()->prepare(
        'INSERT INTO collections (farmer_id, agent_id, product_id, collected_on, crop_condition, gross_kg, tare_kg,
                                  moisture_pct, coarse_kg, net_kg, rate_used, payout_amount)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$farmerId, $agentId, $c['product_id'], date('Y-m-d'), $c['crop_condition'], $c['gross_kg'],
                    $c['tare_kg'], $c['moisture_pct'], $c['coarse_kg'], $c['net_kg'], $c['rate_used'], $c['payout_amount']]);
    return (int)db()->lastInsertId();
}

/** Save a correction to a batch (the caller has already checked it is this agent's batch from today). */
function update_batch(int $batchId, array $c): void
{
    $stmt = db()->prepare(
        'UPDATE collections SET product_id = ?, crop_condition = ?, gross_kg = ?, tare_kg = ?, moisture_pct = ?,
                                coarse_kg = ?, net_kg = ?, rate_used = ?, payout_amount = ?, updated_at = ?
         WHERE id = ?');
    $stmt->execute([$c['product_id'], $c['crop_condition'], $c['gross_kg'], $c['tare_kg'], $c['moisture_pct'],
                    $c['coarse_kg'], $c['net_kg'], $c['rate_used'], $c['payout_amount'], date('Y-m-d H:i:s'), $batchId]);
}

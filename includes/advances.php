<?php
/**
 * includes/advances.php
 * Cash and fertilizer advances given to farmers, and each farmer's running balance (FR-20, FR-21).
 * Used by pages/accountant/advances.php.
 *
 * Rules this file follows:
 *  - An advance is a money record, so it is INSERT ONLY: it is never edited or deleted (nothing is deleted anywhere).
 *  - Running balance = all advances given - advances already taken off in an APPROVED or FINALIZED monthly payout.
 *    (The payouts table is filled by the Monthly Payout function; until then nothing has been recovered.)
 *  - An advance cannot be dated in the future, and cannot be added to a month whose payout is finalized (FR-31).
 *  - Money maths uses whole cents so there are no rounding surprises.
 *  - Every query is a prepared statement (NFR-02); the server validates every field (NFR-04).
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';

const ADVANCE_TYPES = ['cash', 'fertilizer'];
/** A typing-mistake guard: one advance cannot be larger than this many rupees. */
const ADVANCE_MAX_RS = 1000000;
/** How many days back an advance may be dated (for entering a slip late). */
const ADVANCE_MAX_DAYS_BACK = 90;

/** '1234.5' -> 123450 cents. Null when it is not a number with up to 2 decimals. */
function money_to_cents($raw): ?int
{
    $raw = trim((string)$raw);
    if (!preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/', $raw, $m)) {
        return null;
    }
    return (int)$m[1] * 100 + (int)str_pad($m[2] ?? '0', 2, '0');
}

/** A database DECIMAL (or float) -> cents. */
function db_cents($value): int
{
    return (int)round((float)$value * 100);
}

function cents_to_money(int $cents): string
{
    return fmt_money($cents / 100);
}

// ---------- Reading ----------

/**
 * Every farmer with advances given, advances recovered and the balance still owed (all in cents).
 * Ordered by farmer code.
 */
function advance_balances(): array
{
    $rows = db()->query(
        "SELECT f.id, f.farmer_code, f.is_active, u.name,
                COALESCE((SELECT SUM(a.amount) FROM advances a WHERE a.farmer_id = f.id), 0) AS advanced,
                COALESCE((SELECT SUM(p.advances_total) FROM payouts p
                          WHERE p.farmer_id = f.id AND p.status IN ('approved', 'finalized')), 0) AS recovered
         FROM farmers f JOIN users u ON u.id = f.user_id
         ORDER BY f.farmer_code")->fetchAll();
    foreach ($rows as &$r) {
        $r['advanced']  = db_cents($r['advanced']);
        $r['recovered'] = db_cents($r['recovered']);
        $r['balance']   = $r['advanced'] - $r['recovered'];
    }
    return $rows;
}

/** One farmer from advance_balances(), or null. */
function advance_balance_for(int $farmerId): ?array
{
    foreach (advance_balances() as $r) {
        if ((int)$r['id'] === $farmerId) {
            return $r;
        }
    }
    return null;
}

/** One farmer's advances, newest first, with who recorded them. */
function list_advances(int $farmerId): array
{
    $stmt = db()->prepare(
        'SELECT a.id, a.type, a.amount, a.given_on, a.notes, a.created_at, u.name AS recorded_by_name
         FROM advances a JOIN users u ON u.id = a.recorded_by
         WHERE a.farmer_id = ? ORDER BY a.given_on DESC, a.id DESC');
    $stmt->execute([$farmerId]);
    return $stmt->fetchAll();
}

/** Active farmers for the "who is it for" drop-down (with their balance in cents). */
function advance_farmer_options(): array
{
    return array_values(array_filter(advance_balances(), fn($r) => (int)$r['is_active'] === 1));
}

// ---------- Validation ----------

/**
 * Check the advance form. Returns [$errors, $clean].
 * $clean: farmer_id, type, amount ('1500.00'), given_on ('Y-m-d'), notes (string or null).
 */
function check_advance_input(array $in): array
{
    $errors = [];
    $clean  = [];

    $farmerId = (int)($in['farmer_id'] ?? 0);
    $stmt = db()->prepare('SELECT id FROM farmers WHERE id = ? AND is_active = 1');
    $stmt->execute([$farmerId]);
    if (!$farmerId || !$stmt->fetch()) {
        $errors['farmer_id'] = t('advances.err_farmer');
    }
    $clean['farmer_id'] = $farmerId;

    $type = (string)($in['type'] ?? '');
    if (!in_array($type, ADVANCE_TYPES, true)) {
        $errors['type'] = t('advances.err_type');
    }
    $clean['type'] = $type;

    $cents = money_to_cents($in['amount'] ?? '');
    if ($cents === null || $cents <= 0 || $cents > ADVANCE_MAX_RS * 100) {
        $errors['amount'] = sprintf(t('advances.err_amount'), number_format(ADVANCE_MAX_RS));
    } else {
        $clean['amount'] = intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    $date = trim((string)($in['given_on'] ?? ''));
    $today = date('Y-m-d');
    $earliest = date('Y-m-d', strtotime('-' . ADVANCE_MAX_DAYS_BACK . ' days'));
    if (!valid_date_text($date) || $date > $today || $date < $earliest) {
        $errors['given_on'] = sprintf(t('advances.err_date'), ADVANCE_MAX_DAYS_BACK);
    } elseif ($farmerId) {
        $stmt = db()->prepare("SELECT id FROM payouts WHERE farmer_id = ? AND pay_month = ? AND status = 'finalized'");
        $stmt->execute([$farmerId, substr($date, 0, 7)]);
        if ($stmt->fetch()) {
            $errors['given_on'] = t('advances.err_month_closed');
        }
    }
    $clean['given_on'] = $date;

    $notes = trim((string)($in['notes'] ?? ''));
    if (mb_strlen($notes) > 255) {
        $errors['notes'] = t('advances.err_notes');
    }
    $clean['notes'] = $notes === '' ? null : $notes;

    return [$errors, $clean];
}

/** 'YYYY-MM-DD' that is a real calendar date. */
function valid_date_text(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

// ---------- Writing ----------

/** Record an advance (INSERT only). */
function add_advance(int $userId, array $c): void
{
    $stmt = db()->prepare('INSERT INTO advances (farmer_id, type, amount, given_on, notes, recorded_by) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$c['farmer_id'], $c['type'], $c['amount'], $c['given_on'], $c['notes'], $userId]);
}

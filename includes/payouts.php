<?php
/**
 * includes/payouts.php
 * The Monthly Payout (FR-28 to FR-32). Used by pages/accountant/payouts.php.
 *
 * Rules this file follows:
 *  - FR-28: for every farmer with collections in the month, add up the net kg and the gross value
 *           (the value saved with each batch, so old batches never change).
 *  - FR-29: advances taken off = the SMALLER of the farmer's advance balance and the gross value,
 *           so the pay is never below zero. Whatever is left stays on the farmer's balance for next month.
 *  - FR-30: a month goes draft -> approved -> finalized, and the whole month moves together.
 *           A draft can be recalculated; the numbers are frozen when it is approved.
 *  - FR-31: an approved or finalized month never changes. Finalizing locks it for good.
 *  - FR-32: an approved or finalized month can be exported as a CSV list for the bank transfer.
 *  - A month can only be approved once it is over, so no collection can arrive after approval.
 *  - This records payments only. Nothing here moves money.
 *  - Money maths uses whole cents. Every query is a prepared statement (NFR-02).
 */
require_once __DIR__ . '/advances.php';   // db(), helpers and the money helpers (db_cents, cents_to_money)

/** Earliest month the page accepts. */
const PAYOUT_FIRST_MONTH = '2020-01';

// ---------- Months ----------

/** 'YYYY-MM' that is a real month, not before 2020 and not in the future. */
function valid_pay_month(string $month): bool
{
    return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)
        && $month >= PAYOUT_FIRST_MONTH && $month <= date('Y-m');
}

/** '2026-12' -> 'December 2026' */
function month_label(string $month): string
{
    return date('F Y', strtotime($month . '-01'));
}

/** A month is over once the next month has started. */
function month_is_over(string $month): bool
{
    return $month < date('Y-m');
}

/** First day of the month after $month, e.g. '2027-01-01' (when approval opens). */
function month_opens_on(string $month): string
{
    return date('Y-m-d', strtotime($month . '-01 +1 month'));
}

/** Months that have collections or payouts, newest first. The current month is always listed. */
function payout_months(): array
{
    $rows = db()->query(
        "SELECT SUBSTR(collected_on, 1, 7) AS m FROM collections
         UNION SELECT pay_month AS m FROM payouts")->fetchAll(PDO::FETCH_COLUMN);
    $rows[] = date('Y-m');
    $rows = array_values(array_unique(array_filter($rows, 'valid_pay_month')));
    rsort($rows);
    return $rows;
}

/** The month the page opens on: the latest finished month if there is one, otherwise this month. */
function default_pay_month(array $months): string
{
    foreach ($months as $m) {
        if (month_is_over($m)) {
            return $m;
        }
    }
    return date('Y-m');
}

// ---------- Status ----------

/** 'none' (not calculated yet), 'draft', 'approved' or 'finalized'. The whole month moves together. */
function month_status(string $month): string
{
    $stmt = db()->prepare('SELECT status FROM payouts WHERE pay_month = ?');
    $stmt->execute([$month]);
    $found = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach (['finalized', 'approved', 'draft'] as $s) {
        if (in_array($s, $found, true)) {
            return $s;
        }
    }
    return 'none';
}

// ---------- Calculating ----------

/** cents -> '1234.50' for storing in a DECIMAL column. */
function cents_plain(int $cents): string
{
    return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
}

/**
 * Per-farmer totals from the collections of one month (FR-28).
 * Returns rows with farmer_id, net (hundredths of a kg), gross (cents) and the farmer's details.
 */
function month_totals(string $month): array
{
    $first = $month . '-01';
    $last  = date('Y-m-t', strtotime($first));
    $stmt = db()->prepare(
        'SELECT f.id AS farmer_id, f.farmer_code, f.bank_name, f.bank_account, f.is_active, u.name,
                SUM(c.net_kg) AS net, SUM(c.payout_amount) AS gross
         FROM collections c
         JOIN farmers f ON f.id = c.farmer_id
         JOIN users u   ON u.id = f.user_id
         WHERE c.collected_on BETWEEN ? AND ?
         GROUP BY f.id, f.farmer_code, f.bank_name, f.bank_account, f.is_active, u.name
         ORDER BY f.farmer_code');
    $stmt->execute([$first, $last]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['net']   = db_cents($r['net']);    // hundredths of a kg
        $r['gross'] = db_cents($r['gross']);
    }
    return $rows;
}

/**
 * What each farmer still owes in advances for this month's payout, in cents:
 * advances given up to the end of the month, minus what other approved or finalized payouts already took off.
 * Returns [farmer_id => cents] (never below zero).
 */
function advances_outstanding(string $month): array
{
    $last = date('Y-m-t', strtotime($month . '-01'));
    $out  = [];

    $stmt = db()->prepare('SELECT farmer_id, SUM(amount) AS total FROM advances WHERE given_on <= ? GROUP BY farmer_id');
    $stmt->execute([$last]);
    foreach ($stmt->fetchAll() as $r) {
        $out[(int)$r['farmer_id']] = db_cents($r['total']);
    }

    $stmt = db()->prepare("SELECT farmer_id, SUM(advances_total) AS total FROM payouts
                           WHERE pay_month <> ? AND status IN ('approved', 'finalized') GROUP BY farmer_id");
    $stmt->execute([$month]);
    foreach ($stmt->fetchAll() as $r) {
        $id = (int)$r['farmer_id'];
        $out[$id] = ($out[$id] ?? 0) - db_cents($r['total']);
    }
    return array_map(fn($c) => max(0, $c), $out);
}

/**
 * Write (or refresh) the DRAFT rows of a month. Called inside a transaction by the functions below.
 * Rows that are not drafts are never touched. Returns how many farmers the month has.
 */
function save_drafts(PDO $pdo, string $month): int
{
    $totals      = month_totals($month);
    $outstanding = advances_outstanding($month);

    $find   = $pdo->prepare('SELECT id, status FROM payouts WHERE farmer_id = ? AND pay_month = ?');
    $insert = $pdo->prepare("INSERT INTO payouts (farmer_id, pay_month, net_total_kg, gross_value, advances_total, pay_amount, status)
                             VALUES (?, ?, ?, ?, ?, ?, 'draft')");
    $update = $pdo->prepare("UPDATE payouts SET net_total_kg = ?, gross_value = ?, advances_total = ?, pay_amount = ?
                             WHERE id = ? AND status = 'draft'");

    foreach ($totals as $r) {
        $taken = min($r['gross'], $outstanding[(int)$r['farmer_id']] ?? 0);   // FR-29
        $pay   = $r['gross'] - $taken;
        $find->execute([$r['farmer_id'], $month]);
        $row = $find->fetch();
        if (!$row) {
            $insert->execute([$r['farmer_id'], $month, cents_plain($r['net']), cents_plain($r['gross']), cents_plain($taken), cents_plain($pay)]);
        } elseif ($row['status'] === 'draft') {
            $update->execute([cents_plain($r['net']), cents_plain($r['gross']), cents_plain($taken), cents_plain($pay), $row['id']]);
        }
    }
    return count($totals);
}

// ---------- Actions: each returns null when it worked, or the text key of the reason it did not ----------

/** Calculate the month, or recalculate it while it is still a draft. */
function calculate_month(string $month): ?string
{
    if (!valid_pay_month($month)) {
        return 'payouts.err_month';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (in_array(month_status($month), ['approved', 'finalized'], true)) {
            $pdo->rollBack();
            return 'payouts.err_locked';
        }
        if (save_drafts($pdo, $month) === 0) {
            $pdo->rollBack();
            return 'payouts.err_nothing';
        }
        $pdo->commit();
        return null;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Approve the whole month (FR-30). The numbers are worked out once more, then frozen. */
function approve_month(string $month, int $userId): ?string
{
    if (!valid_pay_month($month)) {
        return 'payouts.err_month';
    }
    if (!month_is_over($month)) {
        return 'payouts.err_not_over';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (month_status($month) !== 'draft') {
            $pdo->rollBack();
            return 'payouts.err_not_draft';
        }
        save_drafts($pdo, $month);
        $stmt = $pdo->prepare("UPDATE payouts SET status = 'approved', approved_by = ? WHERE pay_month = ? AND status = 'draft'");
        $stmt->execute([$userId, $month]);
        $pdo->commit();
        return null;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Finalize an approved month: from now on it is locked (FR-31). */
function finalize_month(string $month): ?string
{
    if (!valid_pay_month($month)) {
        return 'payouts.err_month';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (month_status($month) !== 'approved') {
            $pdo->rollBack();
            return 'payouts.err_not_approved';
        }
        $stmt = $pdo->prepare("UPDATE payouts SET status = 'finalized' WHERE pay_month = ? AND status = 'approved'");
        $stmt->execute([$month]);
        $pdo->commit();
        return null;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// ---------- Reading ----------

/** The saved payout rows of a month with the farmer's details. Money is in cents, kg in hundredths. */
function list_payouts(string $month): array
{
    $stmt = db()->prepare(
        'SELECT p.id, p.farmer_id, p.net_total_kg, p.gross_value, p.advances_total, p.pay_amount, p.status,
                f.farmer_code, f.bank_name, f.bank_account, u.name, au.name AS approved_by_name
         FROM payouts p
         JOIN farmers f ON f.id = p.farmer_id
         JOIN users u   ON u.id = f.user_id
         LEFT JOIN users au ON au.id = p.approved_by
         WHERE p.pay_month = ?
         ORDER BY f.farmer_code');
    $stmt->execute([$month]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['net']   = db_cents($r['net_total_kg']);
        $r['gross'] = db_cents($r['gross_value']);
        $r['taken'] = db_cents($r['advances_total']);
        $r['pay']   = db_cents($r['pay_amount']);
        $r['has_bank'] = trim((string)$r['bank_name']) !== '' && trim((string)$r['bank_account']) !== '';
    }
    return $rows;
}

/** Totals for the summary cards (cents and hundredths). */
function payout_summary(array $rows): array
{
    $s = ['farmers' => count($rows), 'net' => 0, 'gross' => 0, 'taken' => 0, 'pay' => 0, 'no_bank' => 0];
    foreach ($rows as $r) {
        $s['net']   += $r['net'];
        $s['gross'] += $r['gross'];
        $s['taken'] += $r['taken'];
        $s['pay']   += $r['pay'];
        if ($r['pay'] > 0 && !$r['has_bank']) {
            $s['no_bank']++;
        }
    }
    return $s;
}

/** The batches behind one farmer's total for the month (so the number can be checked). */
function farmer_month_batches(int $farmerId, string $month): array
{
    $first = $month . '-01';
    $stmt = db()->prepare(
        'SELECT c.collected_on, p.name AS product, c.crop_condition, c.net_kg, c.rate_used, c.payout_amount
         FROM collections c JOIN products p ON p.id = c.product_id
         WHERE c.farmer_id = ? AND c.collected_on BETWEEN ? AND ?
         ORDER BY c.collected_on, c.id');
    $stmt->execute([$farmerId, $first, date('Y-m-t', strtotime($first))]);
    return $stmt->fetchAll();
}

// ---------- Export (FR-32) ----------

/** Rows for the bank-transfer list: only farmers who are actually to be paid. */
function export_rows(string $month): array
{
    return array_values(array_filter(list_payouts($month), fn($r) => $r['pay'] > 0));
}

/** Stop a spreadsheet from running a cell as a formula (a name that starts with = + - @). */
function csv_safe(string $text): string
{
    return preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;
}

/** Send the CSV file for an approved or finalized month and stop. */
function send_payout_csv(string $month): void
{
    $rows = export_rows($month);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="harvestlink-payout-' . $month . '.csv"');
    header('X-Content-Type-Options: nosniff');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // so Excel reads the file as UTF-8
    fputcsv($out, ['Month', 'Farmer ID', 'Name', 'Bank', 'Account number', 'Net kg', 'Gross value (Rs.)', 'Advances taken off (Rs.)', 'Amount to pay (Rs.)']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $month, $r['farmer_code'], csv_safe((string)$r['name']),
            csv_safe((string)$r['bank_name']), csv_safe((string)$r['bank_account']),
            cents_plain($r['net']), cents_plain($r['gross']), cents_plain($r['taken']), cents_plain($r['pay']),
        ]);
    }
    fclose($out);
    exit;
}

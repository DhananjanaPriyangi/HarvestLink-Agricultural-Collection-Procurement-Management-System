<?php
/**
 * pages/accountant/payouts.php  (FR-28 to FR-32)
 * Monthly Payout for the Factory Accountant:
 *   - pick a month; see each farmer's net kg, gross value, advances taken off and amount to pay
 *   - Calculate (draft) -> Approve (frozen) -> Finalize (locked)
 *   - ?farmer=ID shows the batches behind one farmer's total
 *   - ?export=1 downloads the bank list as CSV (only for an approved or finalized month)
 * The page handles its own POST form, then redirects (so Refresh never re-sends it).
 * It records payments only; no money is moved.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/payouts.php';
$user = require_role('accountant');

$self   = '/pages/accountant/payouts.php';
$months = payout_months();

$month = (string)($_GET['month'] ?? '');
if (!valid_pay_month($month)) {
    $month = default_pay_month($months);
}

// ---------- Handle a button press ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pm = (string)($_POST['month'] ?? '');
    $back = $self . (valid_pay_month($pm) ? '?month=' . $pm : '');
    if (!csrf_verify()) {
        flash_set('error', t('payouts.form_expired'));
        redirect($back);
    }
    $action = (string)($_POST['action'] ?? '');
    $err = null;
    $ok  = '';
    if ($action === 'calculate') {
        $err = calculate_month($pm);
        $ok  = sprintf(t('payouts.calculated'), valid_pay_month($pm) ? month_label($pm) : '', (string)count(list_payouts($pm)));
    } elseif ($action === 'approve') {
        $err = approve_month($pm, (int)$user['id']);
        $ok  = sprintf(t('payouts.approved'), valid_pay_month($pm) ? month_label($pm) : '');
    } elseif ($action === 'finalize') {
        $err = finalize_month($pm);
        $ok  = sprintf(t('payouts.finalized'), valid_pay_month($pm) ? month_label($pm) : '');
    } else {
        $err = 'payouts.err_action';
    }
    flash_set($err ? 'error' : 'success', $err ? t($err) : $ok);
    redirect($back);
}

// ---------- Bank list download ----------
$status = month_status($month);
if (isset($_GET['export'])) {
    if (in_array($status, ['approved', 'finalized'], true)) {
        send_payout_csv($month);   // sends the file and stops
    }
    flash_set('error', t('payouts.err_export'));
    redirect($self . '?month=' . $month);
}

// ---------- What to show ----------
$rows = list_payouts($month);
$sum  = payout_summary($rows);
$over = month_is_over($month);
$approver = $rows ? $rows[0]['approved_by_name'] : null;

$detail = null;
$batches = [];
$viewId = (int)($_GET['farmer'] ?? 0);
foreach ($rows as $r) {
    if ($viewId && (int)$r['farmer_id'] === $viewId) {
        $detail  = $r;
        $batches = farmer_month_batches($viewId, $month);
    }
}

$kg = fn(int $hundredths): string => fmt_kg($hundredths / 100);

$pageTitle   = t('payouts.title');
$activeNav   = 'payouts';
$pageStyles  = ['/assets/css/payouts.css'];
$pageScripts = ['/assets/js/payouts.js'];
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="page-title"><?= e(t('payouts.title')) ?></h1>
<p class="page-intro"><?= e(t('payouts.intro')) ?></p>

<section class="panel" aria-labelledby="month-h">
    <h2 id="month-h" class="panel-title"><?= e(month_label($month)) ?>
        <span class="status status-<?= e($status) ?>"><?= e(t('payouts.status_' . $status)) ?></span>
        <?php if ($approver && in_array($status, ['approved', 'finalized'], true)): ?>
            <span class="panel-count"><?= e(sprintf(t('payouts.approved_by'), $approver)) ?></span>
        <?php endif; ?>
    </h2>

    <form method="get" action="<?= e(url($self)) ?>" class="month-form" id="monthForm">
        <div class="field">
            <label for="month"><?= e(t('payouts.field_month')) ?></label>
            <select id="month" name="month">
                <?php foreach ($months as $m): ?>
                    <option value="<?= e($m) ?>" <?= $m === $month ? 'selected' : '' ?>><?= e(month_label($m)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-light btn-sm"><?= e(t('payouts.btn_show')) ?></button>
    </form>

    <?php if ($status === 'none'): ?>
        <p class="muted"><?= e(t('payouts.note_none')) ?></p>
    <?php elseif ($status === 'draft'): ?>
        <p class="muted"><?= e($over ? t('payouts.note_draft') : sprintf(t('payouts.note_not_over'), date('j F Y', strtotime(month_opens_on($month))))) ?></p>
    <?php elseif ($status === 'approved'): ?>
        <p class="muted"><?= e(t('payouts.note_approved')) ?></p>
    <?php else: ?>
        <p class="muted"><?= e(t('payouts.note_finalized')) ?></p>
    <?php endif; ?>

    <?php if ($rows): ?>
    <div class="sum-grid">
        <div class="stat"><small><?= e(t('payouts.sum_farmers')) ?></small><strong><?= (int)$sum['farmers'] ?></strong></div>
        <div class="stat"><small><?= e(t('payouts.sum_net')) ?></small><strong><?= e($kg($sum['net'])) ?></strong></div>
        <div class="stat"><small><?= e(t('payouts.sum_gross')) ?></small><strong><?= e(cents_to_money($sum['gross'])) ?></strong></div>
        <div class="stat"><small><?= e(t('payouts.sum_taken')) ?></small><strong><?= e(cents_to_money($sum['taken'])) ?></strong></div>
        <div class="stat stat-pay"><small><?= e(t('payouts.sum_pay')) ?></small><strong><?= e(cents_to_money($sum['pay'])) ?></strong></div>
    </div>
    <?php endif; ?>

    <div class="toolbar">
        <?php if (in_array($status, ['none', 'draft'], true)): ?>
            <form method="post" action="<?= e(url($self)) ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="month" value="<?= e($month) ?>">
                <input type="hidden" name="action" value="calculate">
                <button type="submit" class="btn btn-light"><?= e(t($status === 'none' ? 'payouts.btn_calculate' : 'payouts.btn_recalculate')) ?></button>
            </form>
        <?php endif; ?>

        <?php if ($status === 'draft'): ?>
            <form method="post" action="<?= e(url($self)) ?>" class="inline-form" data-confirm="<?= e(sprintf(t('payouts.confirm_approve'), month_label($month))) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="month" value="<?= e($month) ?>">
                <input type="hidden" name="action" value="approve">
                <button type="submit" class="btn" <?= $over ? '' : 'disabled' ?>><?= e(t('payouts.btn_approve')) ?></button>
            </form>
        <?php elseif ($status === 'approved'): ?>
            <form method="post" action="<?= e(url($self)) ?>" class="inline-form" data-confirm="<?= e(sprintf(t('payouts.confirm_finalize'), month_label($month))) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="month" value="<?= e($month) ?>">
                <input type="hidden" name="action" value="finalize">
                <button type="submit" class="btn"><?= e(t('payouts.btn_finalize')) ?></button>
            </form>
        <?php endif; ?>

        <?php if (in_array($status, ['approved', 'finalized'], true)): ?>
            <a class="btn btn-light" href="<?= e(url($self . '?month=' . $month . '&export=1')) ?>"><?= e(t('payouts.btn_export')) ?></a>
        <?php endif; ?>
    </div>
    <?php if (in_array($status, ['approved', 'finalized'], true)): ?>
        <p class="muted small-note"><?= e(t('payouts.note_export')) ?></p>
    <?php endif; ?>
    <?php if ($sum['no_bank'] > 0): ?>
        <div class="alert alert-error" role="alert"><?= e(sprintf(t('payouts.no_bank_count'), (string)$sum['no_bank'])) ?></div>
    <?php endif; ?>
</section>

<?php if ($rows): ?>
<section class="panel" aria-labelledby="list-h">
    <h2 id="list-h" class="panel-title"><?= e(sprintf(t('payouts.list_title'), month_label($month))) ?></h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr>
                <th><?= e(t('payouts.col_code')) ?></th><th><?= e(t('payouts.col_name')) ?></th>
                <th class="num"><?= e(t('payouts.col_net')) ?></th><th class="num"><?= e(t('payouts.col_gross')) ?></th>
                <th class="num"><?= e(t('payouts.col_taken')) ?></th><th class="num"><?= e(t('payouts.col_pay')) ?></th>
                <th><?= e(t('payouts.col_actions')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr class="<?= $detail && (int)$detail['farmer_id'] === (int)$r['farmer_id'] ? 'is-selected' : '' ?>">
                    <td class="nowrap"><strong><?= e($r['farmer_code']) ?></strong></td>
                    <td><?= e($r['name']) ?>
                        <?php if ($r['pay'] > 0 && !$r['has_bank']): ?><span class="status status-warn"><?= e(t('payouts.no_bank')) ?></span><?php endif; ?></td>
                    <td class="num"><?= e($kg($r['net'])) ?></td>
                    <td class="num"><?= e(cents_to_money($r['gross'])) ?></td>
                    <td class="num"><?= e(cents_to_money($r['taken'])) ?></td>
                    <td class="num"><strong><?= e(cents_to_money($r['pay'])) ?></strong></td>
                    <td><a class="btn btn-light btn-sm" href="<?= e(url($self . '?month=' . $month . '&farmer=' . (int)$r['farmer_id'] . '#detail')) ?>"><?= e(t('payouts.act_details')) ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr>
                <td colspan="2"><strong><?= e(t('payouts.total')) ?></strong></td>
                <td class="num"><strong><?= e($kg($sum['net'])) ?></strong></td>
                <td class="num"><strong><?= e(cents_to_money($sum['gross'])) ?></strong></td>
                <td class="num"><strong><?= e(cents_to_money($sum['taken'])) ?></strong></td>
                <td class="num"><strong><?= e(cents_to_money($sum['pay'])) ?></strong></td>
                <td></td>
            </tr></tfoot>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if ($detail): ?>
<section class="panel" id="detail" aria-labelledby="detail-h">
    <h2 id="detail-h" class="panel-title"><?= e(sprintf(t('payouts.detail_title'), $detail['name'] . ' (' . $detail['farmer_code'] . ')', month_label($month))) ?>
        <span class="panel-count"><?= e(sprintf(t('payouts.detail_sum'), cents_to_money($detail['gross']), cents_to_money($detail['taken']), cents_to_money($detail['pay']))) ?></span></h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr>
                <th><?= e(t('payouts.col_date')) ?></th><th><?= e(t('payouts.col_crop')) ?></th><th><?= e(t('payouts.col_cond')) ?></th>
                <th class="num"><?= e(t('payouts.col_net')) ?></th><th class="num"><?= e(t('payouts.col_rate')) ?></th><th class="num"><?= e(t('payouts.col_value')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($batches as $b): ?>
                <tr>
                    <td class="nowrap"><?= e($b['collected_on']) ?></td>
                    <td><?= e($b['product']) ?></td>
                    <td><?= e(t('payouts.cond_' . $b['crop_condition'])) ?></td>
                    <td class="num"><?= e(fmt_kg($b['net_kg'])) ?></td>
                    <td class="num"><?= e(fmt_money($b['rate_used'])) ?></td>
                    <td class="num"><?= e(fmt_money($b['payout_amount'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p><a class="btn btn-light btn-sm" href="<?= e(url($self . '?month=' . $month)) ?>"><?= e(t('payouts.detail_close')) ?></a></p>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>

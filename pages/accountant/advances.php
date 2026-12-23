<?php
/**
 * pages/accountant/advances.php  (FR-20, FR-21)
 * Advances for the Factory Accountant:
 *   - every farmer with the advances given, advances already taken off, and the balance still owed
 *   - a form to record a cash or fertilizer advance
 *   - ?farmer=ID shows that farmer's advance history
 * Advances are insert-only: nothing here edits or deletes a record.
 * The page handles its own POST form, then redirects (so Refresh never re-sends it).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/advances.php';
$user = require_role('accountant');

$self      = '/pages/accountant/advances.php';
$errors    = [];
$formError = '';
$old       = [];

// ---------- Handle a submitted form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    if (!csrf_verify()) {
        $formError = t('advances.form_expired');
    } else {
        [$errors, $clean] = check_advance_input($_POST);
        if (!$errors) {
            add_advance((int)$user['id'], $clean);
            $row = advance_balance_for($clean['farmer_id']);
            flash_set('success', sprintf(t('advances.saved'), fmt_money($clean['amount']), $row['name'], cents_to_money($row['balance'])));
            redirect($self . '?farmer=' . (int)$clean['farmer_id']);
        }
    }
}

// ---------- Decide what to show ----------
$balances = advance_balances();
$options  = advance_farmer_options();
$totalOwed = 0;
foreach ($balances as $b) { $totalOwed += $b['balance']; }

$viewId  = (int)($_GET['farmer'] ?? 0);
$viewing = $viewId ? advance_balance_for($viewId) : null;
$history = $viewing ? list_advances($viewId) : [];

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$ff = [
    'farmer_id' => $isPost ? (string)($old['farmer_id'] ?? '') : ($viewing && (int)$viewing['is_active'] === 1 ? (string)$viewId : ''),
    'type'      => $isPost ? (string)($old['type'] ?? '') : '',
    'amount'    => $isPost ? (string)($old['amount'] ?? '') : '',
    'given_on'  => $isPost ? (string)($old['given_on'] ?? '') : date('Y-m-d'),
    'notes'     => $isPost ? (string)($old['notes'] ?? '') : '',
];
$err = fn(string $key): string => $isPost ? ($errors[$key] ?? '') : '';

$pageTitle   = t('advances.title');
$activeNav   = 'advances';
$pageStyles  = ['/assets/css/advances.css'];
$pageScripts = ['/assets/js/advances.js'];
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="page-title"><?= e(t('advances.title')) ?></h1>
<p class="page-intro"><?= e(t('advances.intro')) ?></p>

<?php if ($formError): ?>
    <div class="alert alert-error" role="alert"><?= e($formError) ?></div>
<?php endif; ?>

<section class="panel" aria-labelledby="bal-h">
    <h2 id="bal-h" class="panel-title"><?= e(t('advances.title')) ?>
        <span class="panel-count"><?= e(sprintf(t('advances.outstanding'), cents_to_money($totalOwed))) ?></span></h2>
    <div class="field search-field">
        <label for="q"><?= e(t('advances.search')) ?></label>
        <input type="search" id="q" placeholder="<?= e(t('advances.search_ph')) ?>" autocomplete="off">
    </div>
    <div class="table-wrap">
        <table class="table" id="balanceTable">
            <thead><tr>
                <th><?= e(t('advances.col_code')) ?></th><th><?= e(t('advances.col_name')) ?></th>
                <th class="num"><?= e(t('advances.col_advanced')) ?></th><th class="num"><?= e(t('advances.col_recovered')) ?></th>
                <th class="num"><?= e(t('advances.col_balance')) ?></th><th><?= e(t('advances.col_actions')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($balances as $b): ?>
                <tr class="<?= (int)$b['is_active'] ? '' : 'is-archived' ?> <?= $viewing && (int)$viewing['id'] === (int)$b['id'] ? 'is-selected' : '' ?>"
                    data-search="<?= e(strtolower($b['name'] . ' ' . $b['farmer_code'])) ?>">
                    <td class="nowrap"><strong><?= e($b['farmer_code']) ?></strong></td>
                    <td><?= e($b['name']) ?></td>
                    <td class="num"><?= e(cents_to_money($b['advanced'])) ?></td>
                    <td class="num"><?= e(cents_to_money($b['recovered'])) ?></td>
                    <td class="num"><strong class="<?= $b['balance'] > 0 ? 'owed' : '' ?>"><?= e(cents_to_money($b['balance'])) ?></strong></td>
                    <td><a class="btn btn-light btn-sm" href="<?= e(url($self . '?farmer=' . (int)$b['id'] . '#history')) ?>"><?= e(t('advances.act_history')) ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="muted empty-note" id="emptyNote" hidden><?= e(t('advances.empty')) ?></p>
</section>

<?php if ($viewing): ?>
<section class="panel" id="history" aria-labelledby="hist-h">
    <h2 id="hist-h" class="panel-title"><?= e(sprintf(t('advances.history_title'), $viewing['name'] . ' (' . $viewing['farmer_code'] . ')')) ?>
        <span class="panel-count"><?= e(sprintf(t('advances.history_sum'), cents_to_money($viewing['advanced']), cents_to_money($viewing['recovered']), cents_to_money($viewing['balance']))) ?></span></h2>
    <?php if (!$history): ?>
        <p class="muted"><?= e(t('advances.history_empty')) ?></p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr>
                <th><?= e(t('advances.col_date')) ?></th><th><?= e(t('advances.col_type')) ?></th>
                <th class="num"><?= e(t('advances.col_amount')) ?></th><th><?= e(t('advances.col_notes')) ?></th><th><?= e(t('advances.col_by')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($history as $h): ?>
                <tr>
                    <td class="nowrap"><?= e($h['given_on']) ?></td>
                    <td><?= e(t('advances.type_' . $h['type'])) ?></td>
                    <td class="num"><strong><?= e(fmt_money($h['amount'])) ?></strong></td>
                    <td class="wrap"><?= $h['notes'] === null ? '-' : e($h['notes']) ?></td>
                    <td><?= e($h['recorded_by_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <p><a class="btn btn-light btn-sm" href="<?= e(url($self)) ?>"><?= e(t('advances.history_close')) ?></a></p>
</section>
<?php endif; ?>

<section class="panel" id="advance-form" aria-labelledby="form-h">
    <h2 id="form-h" class="panel-title"><?= e(t('advances.form_title')) ?></h2>
    <form method="post" action="<?= e(url($self)) ?>" id="advanceForm" novalidate
          data-err-farmer="<?= e(t('advances.err_farmer')) ?>" data-err-type="<?= e(t('advances.err_type')) ?>"
          data-err-amount="<?= e(sprintf(t('advances.err_amount'), number_format(ADVANCE_MAX_RS))) ?>"
          data-err-date="<?= e(sprintf(t('advances.err_date'), ADVANCE_MAX_DAYS_BACK)) ?>"
          data-max-rs="<?= (int)ADVANCE_MAX_RS ?>" data-max-days="<?= (int)ADVANCE_MAX_DAYS_BACK ?>"
          data-balance-text="<?= e(t('advances.balance_now')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field">
                <label for="farmer_id"><?= e(t('advances.field_farmer')) ?></label>
                <select id="farmer_id" name="farmer_id" required>
                    <option value=""><?= e(t('advances.choose_farmer')) ?></option>
                    <?php foreach ($options as $o): ?>
                        <option value="<?= (int)$o['id'] ?>" data-balance="<?= (int)$o['balance'] ?>"
                            <?= $ff['farmer_id'] === (string)$o['id'] ? 'selected' : '' ?>><?= e($o['farmer_code'] . ' - ' . $o['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" id="farmer_idError" role="alert"><?= e($err('farmer_id')) ?></small>
            </div>
            <fieldset class="field choice-row">
                <legend><?= e(t('advances.field_type')) ?></legend>
                <?php foreach (ADVANCE_TYPES as $ty): ?>
                    <label class="choice"><input type="radio" name="type" value="<?= e($ty) ?>" <?= $ff['type'] === $ty ? 'checked' : '' ?>> <?= e(t('advances.type_' . $ty)) ?></label>
                <?php endforeach; ?>
                <small class="field-error" id="typeError" role="alert"><?= e($err('type')) ?></small>
            </fieldset>
            <div class="field">
                <label for="amount"><?= e(t('advances.field_amount')) ?></label>
                <input type="text" inputmode="decimal" id="amount" name="amount" value="<?= e($ff['amount']) ?>" autocomplete="off" required>
                <small class="field-hint" id="balanceHint" aria-live="polite"></small>
                <small class="field-error" id="amountError" role="alert"><?= e($err('amount')) ?></small>
            </div>
            <div class="field">
                <label for="given_on"><?= e(t('advances.field_date')) ?></label>
                <input type="date" id="given_on" name="given_on" value="<?= e($ff['given_on']) ?>"
                       min="<?= e(date('Y-m-d', strtotime('-' . ADVANCE_MAX_DAYS_BACK . ' days'))) ?>" max="<?= e(date('Y-m-d')) ?>" required>
                <small class="field-error" id="given_onError" role="alert"><?= e($err('given_on')) ?></small>
            </div>
            <div class="field wide">
                <label for="notes"><?= e(t('advances.field_notes')) ?></label>
                <input type="text" id="notes" name="notes" value="<?= e($ff['notes']) ?>" maxlength="255">
                <small class="field-hint"><?= e(t('advances.hint_notes')) ?></small>
                <small class="field-error" id="notesError" role="alert"><?= e($err('notes')) ?></small>
            </div>
        </div>
        <div class="form-actions"><button type="submit" class="btn"><?= e(t('advances.btn_save')) ?></button></div>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>

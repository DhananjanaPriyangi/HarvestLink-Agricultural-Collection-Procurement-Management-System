<?php
/**
 * pages/agent/batches.php  (FR-19: Today's Batches for the Collection Agent)
 * The batches this agent recorded today, with a total. The agent can correct a batch on the
 * same day only (the server checks: own batch AND recorded today). Nothing is deleted.
 * ?correct=ID opens the correction form for one batch.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/collections.php';
require_once __DIR__ . '/../../includes/batch_fields.php';
$user = require_role('agent');

$self      = '/pages/agent/batches.php';
$agentId   = (int)$user['id'];
$errors    = [];
$formError = '';
$old       = [];
$postedId  = 0;

// ---------- Handle a correction ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old      = $_POST;
    $postedId = (int)($_POST['id'] ?? 0);
    if (!csrf_verify()) {
        $formError = t('intake.form_expired');
    } else {
        $batch = correctable_batch($agentId, $postedId);       // own batch, recorded today
        if (!$batch) {
            flash_set('error', t('batches.not_found'));
            redirect($self);
        }
        [$errors, $clean] = check_batch_input($_POST, $batch);
        if (!$errors) {
            update_batch($postedId, $clean);
            flash_set('success', t('batches.updated'));
            redirect($self);
        }
    }
}

// ---------- Decide what to show ----------
$correctId = (int)($_GET['correct'] ?? $postedId);
$editing   = $correctId ? correctable_batch($agentId, $correctId) : null;
$batches   = agent_batches($agentId);

$totalKg = 0; $totalValue = 0;
foreach ($batches as $b) {
    $totalKg    += to_hundredths($b['net_kg']);
    $totalValue += to_hundredths($b['payout_amount']);
}

// Crops for the correction form. A crop that no longer has a rate today is still listed if this batch uses it.
$products = [];
if ($editing) {
    $products = intake_products();
    $ids = array_column($products, 'id');
    if (!in_array((string)$editing['product_id'], array_map('strval', $ids), true)) {
        $p = get_product((int)$editing['product_id']);
        $p['rate'] = $editing['rate_used'];
        $products[] = $p;
    }
}
$posting = $editing && $_SERVER['REQUEST_METHOD'] === 'POST';
$num = fn($v): string => number_format((float)$v, 2, '.', '');   // always 2 decimals, like 25.50
$bf = [
    'product_id'     => (string)($posting ? ($old['product_id'] ?? '') : ($editing['product_id'] ?? '')),
    'crop_condition' => (string)($posting ? ($old['crop_condition'] ?? '') : ($editing['crop_condition'] ?? '')),
    'gross_kg'       => $posting ? (string)($old['gross_kg'] ?? '')    : ($editing ? $num($editing['gross_kg']) : ''),
    'tare_kg'        => $posting ? (string)($old['tare_kg'] ?? '')     : ($editing ? $num($editing['tare_kg']) : ''),
    'moisture_pct'   => $posting ? (string)($old['moisture_pct'] ?? '') : ($editing ? $num($editing['moisture_pct']) : ''),
    'coarse_kg'      => $posting ? (string)($old['coarse_kg'] ?? '')   : ($editing ? $num($editing['coarse_kg']) : ''),
];
$err = fn(string $key): string => $posting ? ($errors[$key] ?? '') : '';

$pageTitle   = t('batches.title');
$activeNav   = 'batches';
$pageStyles  = ['/assets/css/intake.css'];
$pageScripts = $editing ? ['/assets/js/intake.js'] : [];
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="page-title"><?= e(t('batches.title')) ?></h1>
<p class="page-intro"><?= e(t('batches.intro')) ?></p>

<?php if ($formError): ?>
    <div class="alert alert-error" role="alert"><?= e($formError) ?></div>
<?php endif; ?>

<section class="panel" aria-labelledby="b-h">
    <h2 id="b-h" class="panel-title"><?= e(date('Y-m-d')) ?>
        <span class="panel-count"><?= e(sprintf(t('batches.summary'), count($batches), number_format($totalKg / 100, 2), fmt_money($totalValue / 100))) ?></span></h2>
    <?php if (!$batches): ?>
        <p class="muted"><?= e(t('batches.empty')) ?></p>
        <p><a class="btn btn-sm" href="<?= e(url('/pages/agent/intake.php')) ?>"><?= e(t('batches.new')) ?></a></p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr>
                <th><?= e(t('batches.col_time')) ?></th><th><?= e(t('batches.col_farmer')) ?></th><th><?= e(t('batches.col_crop')) ?></th>
                <th><?= e(t('batches.col_gross')) ?></th><th><?= e(t('batches.col_tare')) ?></th><th><?= e(t('batches.col_moisture')) ?></th>
                <th><?= e(t('batches.col_coarse')) ?></th><th><?= e(t('batches.col_net')) ?></th><th><?= e(t('batches.col_rate')) ?></th>
                <th><?= e(t('batches.col_value')) ?></th><th><?= e(t('batches.col_actions')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($batches as $b): ?>
                <tr>
                    <td><?= e(substr((string)$b['created_at'], 11, 5)) ?></td>
                    <td><strong><?= e($b['farmer_name']) ?></strong><small class="cell-sub"><?= e($b['farmer_code']) ?></small></td>
                    <td><?= e($b['product_name']) ?><small class="cell-sub"><?= e(t('intake.cond_' . $b['crop_condition'])) ?></small></td>
                    <td><?= e(number_format((float)$b['gross_kg'], 2)) ?></td>
                    <td><?= e(number_format((float)$b['tare_kg'], 2)) ?></td>
                    <td><?= e(number_format((float)$b['moisture_pct'], 2)) ?>%</td>
                    <td><?= e(number_format((float)$b['coarse_kg'], 2)) ?></td>
                    <td><strong><?= e(number_format((float)$b['net_kg'], 2)) ?></strong></td>
                    <td><?= e(fmt_money($b['rate_used'])) ?></td>
                    <td><strong><?= e(fmt_money($b['payout_amount'])) ?></strong>
                        <?php if ($b['updated_at']): ?><small class="cell-sub"><?= e(t('batches.edited_mark')) ?></small><?php endif; ?></td>
                    <td><a class="btn btn-light btn-sm" href="<?= e(url($self . '?correct=' . (int)$b['id'] . '#correct')) ?>"><?= e(t('batches.act_correct')) ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php if ($editing): ?>
<section class="panel" id="correct" aria-labelledby="c-h">
    <h2 id="c-h" class="panel-title"><?= e(sprintf(t('batches.edit_title'), $editing['farmer_name'] . ' (' . $editing['farmer_code'] . ')')) ?></h2>
    <p class="muted small"><?= e(t('batches.edit_note')) ?></p>
    <form method="post" action="<?= e(url($self)) ?>" id="batchForm" novalidate
          data-keep-product="<?= (int)$editing['product_id'] ?>" data-keep-rate="<?= e(number_format((float)$editing['rate_used'], 2, '.', '')) ?>"
          data-err-product="<?= e(t('intake.err_product')) ?>" data-err-condition="<?= e(t('intake.err_condition')) ?>"
          data-err-gross="<?= e(sprintf(t('intake.err_gross'), number_format(BATCH_MAX_KG))) ?>"
          data-err-tare="<?= e(t('intake.err_tare')) ?>" data-err-coarse="<?= e(t('intake.err_coarse')) ?>"
          data-err-moisture="<?= e(t('intake.err_moisture')) ?>" data-err-net="<?= e(t('intake.err_net')) ?>"
          data-rate-note="<?= e(t('intake.rate_note')) ?>" data-max-kg="<?= (int)BATCH_MAX_KG ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
        <?php render_crop_fields($bf, $err, $products); ?>
        <?php render_weight_fields($bf, $err); ?>
        <div class="form-actions">
            <button type="submit" class="btn"><?= e(t('batches.btn_update')) ?></button>
            <a class="btn btn-light" href="<?= e(url($self)) ?>"><?= e(t('batches.btn_cancel')) ?></a>
        </div>
    </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>

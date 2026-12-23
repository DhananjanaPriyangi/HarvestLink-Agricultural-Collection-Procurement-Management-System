<?php
/**
 * pages/agent/intake.php  (FR-13 to FR-18: New Intake for the Collection Agent)
 * A four-step form: 1 farmer, 2 crop and condition, 3 weights, 4 review and confirm.
 * assets/js/intake.js shows one step at a time and does the live calculation.
 * The SERVER checks everything again and works out the net weight and value itself (FR-17):
 * the page only reads farmer_id, product_id, crop_condition, gross_kg, tare_kg, moisture_pct and coarse_kg
 * from the form, and ignores anything else the browser sends.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/collections.php';
require_once __DIR__ . '/../../includes/batch_fields.php';
$user = require_role('agent');

$self      = '/pages/agent/intake.php';
$errors    = [];
$formError = '';
$old       = [];
$farmers   = agent_farmers((int)$user['id']);
$products  = intake_products();

// ---------- Handle a submitted form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    if (!csrf_verify()) {
        $formError = t('intake.form_expired');
    } else {
        $farmerId = (int)($_POST['farmer_id'] ?? 0);
        $farmer   = $farmerId ? agent_farmer((int)$user['id'], $farmerId) : null;   // only THIS agent's farmers
        [$errors, $clean] = check_batch_input($_POST);
        if (!$farmer) {
            $errors['farmer_id'] = t('intake.err_farmer');
        }
        if (!$errors) {
            add_batch((int)$user['id'], $farmerId, $clean);
            flash_set('success', sprintf(t('intake.saved'), $farmer['name'], number_format((float)$clean['net_kg'], 2), fmt_money($clean['payout_amount'])));
            redirect($self);
        }
    }
}

// Values to show in the form (what was typed after a failed save, else blanks).
$bf = [
    'farmer_id'      => (string)($old['farmer_id'] ?? ''),
    'product_id'     => (string)($old['product_id'] ?? ''),
    'crop_condition' => (string)($old['crop_condition'] ?? ''),
    'gross_kg'       => (string)($old['gross_kg'] ?? ''),
    'tare_kg'        => (string)($old['tare_kg'] ?? ''),
    'moisture_pct'   => (string)($old['moisture_pct'] ?? ''),
    'coarse_kg'      => (string)($old['coarse_kg'] ?? ''),
];
$err = fn(string $key): string => $errors[$key] ?? '';

// After a failed save, open the step that has the first error.
$startStep = 1;
if (isset($errors['product_id']) || isset($errors['crop_condition'])) { $startStep = 2; }
elseif ($errors && !isset($errors['farmer_id'])) { $startStep = 3; }

$pageTitle   = t('intake.title');
$activeNav   = 'intake';
$pageStyles  = ['/assets/css/intake.css'];
$pageScripts = ['/assets/js/intake.js'];
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="page-title"><?= e(t('intake.title')) ?></h1>
<p class="page-intro"><?= e(t('intake.intro')) ?></p>

<?php if ($formError): ?>
    <div class="alert alert-error" role="alert"><?= e($formError) ?></div>
<?php endif; ?>

<?php if (!$farmers): ?>
    <section class="panel"><p class="muted"><?= e(t('intake.no_farmers')) ?></p></section>
<?php elseif (!$products): ?>
    <section class="panel"><p class="muted"><?= e(t('intake.no_crops')) ?></p></section>
<?php else: ?>
<form method="post" action="<?= e(url($self)) ?>" id="batchForm" novalidate data-steps="1" data-start="<?= (int)$startStep ?>"
      data-err-farmer="<?= e(t('intake.err_farmer')) ?>" data-err-product="<?= e(t('intake.err_product')) ?>"
      data-err-condition="<?= e(t('intake.err_condition')) ?>" data-err-gross="<?= e(sprintf(t('intake.err_gross'), number_format(BATCH_MAX_KG))) ?>"
      data-err-tare="<?= e(t('intake.err_tare')) ?>" data-err-coarse="<?= e(t('intake.err_coarse')) ?>"
      data-err-moisture="<?= e(t('intake.err_moisture')) ?>" data-err-net="<?= e(t('intake.err_net')) ?>"
      data-rate-note="<?= e(t('intake.rate_note')) ?>" data-max-kg="<?= (int)BATCH_MAX_KG ?>">
    <?= csrf_field() ?>

    <ol class="steps" id="stepBar" aria-label="<?= e(t('intake.title')) ?>">
        <li><span>1</span> <?= e(t('intake.step_farmer')) ?></li>
        <li><span>2</span> <?= e(t('intake.step_crop')) ?></li>
        <li><span>3</span> <?= e(t('intake.step_weights')) ?></li>
        <li><span>4</span> <?= e(t('intake.step_review')) ?></li>
    </ol>

    <section class="panel step" data-step="1" aria-labelledby="s1-h">
        <h2 id="s1-h" class="panel-title"><?= e(t('intake.pick_farmer')) ?></h2>
        <div class="field">
            <input type="search" id="farmerSearch" placeholder="<?= e(t('intake.search_farmer')) ?>" autocomplete="off" aria-label="<?= e(t('intake.search_farmer')) ?>">
        </div>
        <div class="farmer-list" role="radiogroup" aria-labelledby="s1-h">
            <?php foreach ($farmers as $f): ?>
                <label class="farmer-option" data-search="<?= e(strtolower($f['name'] . ' ' . $f['farmer_code'])) ?>">
                    <input type="radio" name="farmer_id" value="<?= (int)$f['id'] ?>" data-label="<?= e($f['farmer_code'] . ' ' . $f['name']) ?>"
                        <?= $bf['farmer_id'] === (string)$f['id'] ? 'checked' : '' ?>>
                    <span><strong><?= e($f['name']) ?></strong>
                        <small><?= e($f['farmer_code']) ?> &middot; <?= e(sprintf(t('intake.route'), $f['route_name'])) ?></small></span>
                </label>
            <?php endforeach; ?>
        </div>
        <small class="field-error" id="farmer_idError" role="alert"><?= e($err('farmer_id')) ?></small>
    </section>

    <section class="panel step" data-step="2" aria-labelledby="s2-h">
        <h2 id="s2-h" class="panel-title"><?= e(t('intake.step_crop')) ?></h2>
        <?php render_crop_fields($bf, $err, $products); ?>
    </section>

    <section class="panel step" data-step="3" aria-labelledby="s3-h">
        <h2 id="s3-h" class="panel-title"><?= e(t('intake.step_weights')) ?></h2>
        <?php render_weight_fields($bf, $err); ?>
    </section>

    <section class="panel step" data-step="4" aria-labelledby="s4-h">
        <h2 id="s4-h" class="panel-title"><?= e(t('intake.step_review')) ?></h2>
        <dl class="review">
            <dt><?= e(t('intake.rev_farmer')) ?></dt><dd id="revFarmer">-</dd>
            <dt><?= e(t('intake.rev_crop')) ?></dt><dd id="revCrop">-</dd>
            <dt><?= e(t('intake.rev_gross')) ?></dt><dd id="revGross">-</dd>
            <dt><?= e(t('intake.rev_tare')) ?></dt><dd id="revTare">-</dd>
            <dt><?= e(t('intake.rev_moisture')) ?></dt><dd id="revMoisture">-</dd>
            <dt><?= e(t('intake.rev_coarse')) ?></dt><dd id="revCoarse">-</dd>
            <dt><?= e(t('intake.rev_net')) ?></dt><dd id="revNet" class="big">-</dd>
            <dt><?= e(t('intake.rev_rate')) ?></dt><dd id="revRate">-</dd>
            <dt><?= e(t('intake.rev_payout')) ?></dt><dd id="revPayout" class="big">-</dd>
        </dl>
        <p class="field-hint"><?= e(t('intake.calc_note')) ?></p>
    </section>

    <div class="step-actions">
        <button type="button" class="btn btn-light" id="stepBack" hidden><?= e(t('intake.btn_back')) ?></button>
        <button type="button" class="btn" id="stepNext" hidden><?= e(t('intake.btn_next')) ?></button>
        <button type="submit" class="btn" id="stepSave"><?= e(t('intake.btn_save')) ?></button>
    </div>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>

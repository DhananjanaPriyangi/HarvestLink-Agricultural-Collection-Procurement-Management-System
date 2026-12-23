<?php
/**
 * pages/accountant/products.php  (FR-08, FR-09, FR-10, FR-26)
 * Products and rates for the Factory Accountant:
 *   - the live rate ticker
 *   - set a daily rate (insert only, history is kept)
 *   - add, edit, archive and restore products
 *   - ?history=ID shows the rate history of one product
 *   - ?edit=ID opens the edit form for one product
 * The page handles its own POST forms, then redirects (so Refresh never re-sends a form).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/rates.php';
$user = require_role('accountant');

$self      = '/pages/accountant/products.php';
$errors    = [];          // field errors, keyed by field name
$old       = [];          // what the user typed, so a failed form keeps its values
$formError = '';          // one general message at the top
$formName  = '';          // which form the errors belong to: 'rate' or 'product'

// ---------- Handle a submitted form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $old    = $_POST;

    if (!csrf_verify()) {
        $formError = t('rates.form_expired');
    } elseif ($action === 'set_rate') {
        $formName = 'rate';
        $productId = (int)($_POST['product_id'] ?? 0);
        $errors = save_daily_rate($productId, (string)($_POST['rate_date'] ?? ''), (string)($_POST['rate'] ?? ''), $user['id']);
        if (!$errors) {
            $p = get_product($productId);
            flash_set('success', sprintf(t('rates.saved'), $p['name']));
            redirect($self);
        }
    } elseif ($action === 'add_product') {
        $formName = 'product';
        [$errors, $clean] = check_product_input($_POST);
        if (!$errors) {
            add_product($clean);
            flash_set('success', sprintf(t('rates.product_added'), $clean['name']));
            redirect($self);
        }
    } elseif ($action === 'update_product') {
        $formName = 'product';
        $id = (int)($_POST['id'] ?? 0);
        if (!get_product($id)) {
            flash_set('error', t('rates.not_found'));
            redirect($self);
        }
        [$errors, $clean] = check_product_input($_POST, $id);
        if (!$errors) {
            update_product($id, $clean);
            flash_set('success', sprintf(t('rates.product_updated'), $clean['name']));
            redirect($self);
        }
    } elseif ($action === 'toggle_product') {
        $id = (int)($_POST['id'] ?? 0);
        $p  = get_product($id);
        if (!$p) {
            flash_set('error', t('rates.not_found'));
        } else {
            $makeActive = (int)($_POST['active'] ?? 0) === 1;
            set_product_active($id, $makeActive ? 1 : 0);
            flash_set('success', sprintf(t($makeActive ? 'rates.product_restored' : 'rates.product_archived'), $p['name']));
        }
        redirect($self);
    }
}

// ---------- Decide what to show ----------
$editId    = (int)($_GET['edit'] ?? ($formName === 'product' ? (int)($_POST['id'] ?? 0) : 0));
$editing   = $editId ? get_product($editId) : null;
$historyId = (int)($_GET['history'] ?? 0);
$historyOf = $historyId ? get_product($historyId) : null;

$products = list_products();
$activeProducts = array_filter($products, fn($p) => (int)$p['is_active'] === 1);

// Values for the product form: what was typed, else the product being edited, else blanks.
$pf = [
    'name'           => $old['name']           ?? ($editing['name'] ?? ''),
    'category'       => $old['category']       ?? ($editing['category'] ?? ''),
    'moisture_fresh' => $old['moisture_fresh'] ?? ($editing['moisture_fresh'] ?? '0.00'),
    'moisture_dried' => $old['moisture_dried'] ?? ($editing['moisture_dried'] ?? '0.00'),
];
// Values for the rate form.
$rf = [
    'product_id' => $formName === 'rate' ? (int)($old['product_id'] ?? 0) : 0,
    'rate_date'  => $formName === 'rate' ? ($old['rate_date'] ?? date('Y-m-d')) : date('Y-m-d'),
    'rate'       => $formName === 'rate' ? ($old['rate'] ?? '') : '',
];

$pageTitle   = t('rates.title');
$activeNav   = 'products';
$pageStyles  = ['/assets/css/rates.css'];
$pageScripts = ['/assets/js/ticker.js', '/assets/js/products.js'];
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="page-title"><?= e(t('rates.title')) ?></h1>
<p class="page-intro"><?= e(t('rates.acct_intro')) ?></p>

<?php if ($formError): ?>
    <div class="alert alert-error" role="alert"><?= e($formError) ?></div>
<?php endif; ?>

<section class="panel" aria-labelledby="live-h">
    <h2 id="live-h" class="panel-title"><?= e(t('rates.live_title')) ?></h2>
    <?= rate_ticker_html() ?>
</section>

<div>
    <!-- The product list (or the history of one product) -->
    <div>
    <?php if ($historyOf): $history = rate_history((int)$historyOf['id']); ?>
        <section class="panel" aria-labelledby="hist-h">
            <h2 id="hist-h" class="panel-title"><?= e(sprintf(t('rates.history_title'), $historyOf['name'])) ?></h2>
            <?php if (!$history): ?>
                <p class="muted"><?= e(t('rates.history_empty')) ?></p>
            <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr>
                        <th><?= e(t('rates.col_date')) ?></th><th><?= e(t('rates.col_value')) ?></th>
                        <th><?= e(t('rates.col_set_by')) ?></th><th><?= e(t('rates.col_recorded')) ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><?= e($h['rate_date']) ?></td>
                            <td><?= e(fmt_money($h['rate_per_kg'])) ?></td>
                            <td><?= e($h['set_by_name']) ?></td>
                            <td><?= e($h['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="muted small"><?= e(t('rates.history_note')) ?></p>
            <?php endif; ?>
            <p><a class="btn btn-light btn-sm" href="<?= e(url($self)) ?>"><?= e(t('rates.back')) ?></a></p>
        </section>
    <?php else: ?>
        <section class="panel" aria-labelledby="prod-h">
            <h2 id="prod-h" class="panel-title"><?= e(t('rates.products_title')) ?></h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr>
                        <th><?= e(t('rates.col_crop')) ?></th>
                        <th><?= e(t('rates.col_category')) ?></th>
                        <th><?= e(t('rates.col_fresh')) ?></th>
                        <th><?= e(t('rates.col_dried')) ?></th>
                        <th><?= e(t('rates.col_rate')) ?></th>
                        <th><?= e(t('rates.col_status')) ?></th>
                        <th><?= e(t('rates.col_actions')) ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($products as $p): $isActive = (int)$p['is_active'] === 1; ?>
                        <tr class="<?= $isActive ? '' : 'is-archived' ?>">
                            <td><span class="crop-cell"><?php if ($thumb = crop_photo_url($p['name'])): ?><img class="thumb" src="<?= e($thumb) ?>" alt="" width="40" height="40" loading="lazy"><?php endif; ?><strong><?= e($p['name']) ?></strong></span></td>
                            <td><?= e(category_label($p['category'])) ?></td>
                            <td><?= e(number_format((float)$p['moisture_fresh'], 2)) ?>%</td>
                            <td><?= e(number_format((float)$p['moisture_dried'], 2)) ?>%</td>
                            <td><?= $p['rate_per_kg'] === null ? '-' : e(fmt_money($p['rate_per_kg'])) ?></td>
                            <td><span class="status <?= $isActive ? 'status-active' : 'status-archived' ?>"><?= e(t($isActive ? 'rates.status_active' : 'rates.status_archived')) ?></span></td>
                            <td><div class="row-actions">
                                <a class="btn btn-light btn-sm" href="<?= e(url($self . '?edit=' . (int)$p['id'])) ?>"><?= e(t('rates.act_edit')) ?></a>
                                <a class="btn btn-light btn-sm" href="<?= e(url($self . '?history=' . (int)$p['id'])) ?>"><?= e(t('rates.act_history')) ?></a>
                                <form method="post" action="<?= e(url($self)) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_product">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="active" value="<?= $isActive ? 0 : 1 ?>">
                                    <button type="submit" class="btn btn-light btn-sm"
                                        <?= $isActive ? 'data-confirm="' . e(t('rates.confirm_archive')) . '"' : '' ?>><?= e(t($isActive ? 'rates.act_archive' : 'rates.act_restore')) ?></button>
                                </form>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
    </div>

    <!-- Below: set a rate, and add or edit a product, side by side -->
    <div class="form-row">
        <section class="panel" aria-labelledby="set-h">
            <h2 id="set-h" class="panel-title"><?= e(t('rates.set_title')) ?></h2>
            <form method="post" action="<?= e(url($self)) ?>" id="rateForm" novalidate
                  data-err-product="<?= e(t('rates.err_product')) ?>" data-err-rate="<?= e(t('rates.err_rate')) ?>"
                  data-err-date="<?= e(t('rates.err_date')) ?>" data-hint-current="<?= e(t('rates.hint_current')) ?>"
                  data-hint-none="<?= e(t('rates.hint_none')) ?>" data-max-days="<?= (int)RATE_MAX_DAYS_AHEAD ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="set_rate">
                <div class="field">
                    <label for="product_id"><?= e(t('rates.field_product')) ?></label>
                    <select id="product_id" name="product_id" required>
                        <option value=""><?= e(t('rates.choose')) ?></option>
                        <?php foreach ($activeProducts as $p): ?>
                            <option value="<?= (int)$p['id'] ?>"
                                    data-current="<?= $p['rate_per_kg'] === null ? '' : e(number_format((float)$p['rate_per_kg'], 2, '.', '')) ?>"
                                    <?= $rf['product_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error" id="product_idError" role="alert"><?= e($formName === 'rate' ? ($errors['product'] ?? '') : '') ?></small>
                </div>
                <div class="field">
                    <label for="rate_date"><?= e(t('rates.field_date')) ?></label>
                    <input type="date" id="rate_date" name="rate_date" value="<?= e($rf['rate_date']) ?>"
                           min="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d', strtotime('+' . RATE_MAX_DAYS_AHEAD . ' days'))) ?>" required>
                    <small class="field-hint"><?= e(t('rates.hint_date')) ?></small>
                    <small class="field-error" id="rate_dateError" role="alert"><?= e($formName === 'rate' ? ($errors['date'] ?? '') : '') ?></small>
                </div>
                <div class="field">
                    <label for="rate"><?= e(t('rates.field_rate')) ?></label>
                    <input type="text" inputmode="decimal" id="rate" name="rate" value="<?= e($rf['rate']) ?>" autocomplete="off" required>
                    <small class="field-hint" id="rateHint" aria-live="polite"></small>
                    <small class="field-error" id="rateError" role="alert"><?= e($formName === 'rate' ? ($errors['rate'] ?? '') : '') ?></small>
                </div>
                <button type="submit" class="btn btn-block"><?= e(t('rates.btn_set')) ?></button>
            </form>
        </section>

        <section class="panel" aria-labelledby="add-h">
            <h2 id="add-h" class="panel-title"><?= e(t($editing ? 'rates.edit_title' : 'rates.add_title')) ?></h2>
            <form method="post" action="<?= e(url($self)) ?>" id="productForm" novalidate
                  data-err-name="<?= e(t('rates.err_name')) ?>" data-err-category="<?= e(t('rates.err_category')) ?>"
                  data-err-moisture="<?= e(t('rates.err_moisture')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editing ? 'update_product' : 'add_product' ?>">
                <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>
                <div class="field">
                    <label for="name"><?= e(t('rates.field_name')) ?></label>
                    <input type="text" id="name" name="name" value="<?= e($pf['name']) ?>" maxlength="60" required>
                    <small class="field-error" id="nameError" role="alert"><?= e($formName === 'product' ? ($errors['name'] ?? '') : '') ?></small>
                </div>
                <div class="field">
                    <label for="category"><?= e(t('rates.field_category')) ?></label>
                    <select id="category" name="category" required>
                        <option value=""><?= e(t('rates.choose_category')) ?></option>
                        <?php foreach (PRODUCT_CATEGORIES as $code => $labelKey): ?>
                            <option value="<?= e($code) ?>" <?= $pf['category'] === $code ? 'selected' : '' ?>><?= e(t($labelKey)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error" id="categoryError" role="alert"><?= e($formName === 'product' ? ($errors['category'] ?? '') : '') ?></small>
                </div>
                <div class="form-pair">
                    <div class="field">
                        <label for="moisture_fresh"><?= e(t('rates.field_fresh')) ?></label>
                        <input type="text" inputmode="decimal" id="moisture_fresh" name="moisture_fresh" value="<?= e($pf['moisture_fresh']) ?>" required>
                        <small class="field-error" id="moisture_freshError" role="alert"><?= e($formName === 'product' ? ($errors['moisture_fresh'] ?? '') : '') ?></small>
                    </div>
                    <div class="field">
                        <label for="moisture_dried"><?= e(t('rates.field_dried')) ?></label>
                        <input type="text" inputmode="decimal" id="moisture_dried" name="moisture_dried" value="<?= e($pf['moisture_dried']) ?>" required>
                        <small class="field-error" id="moisture_driedError" role="alert"><?= e($formName === 'product' ? ($errors['moisture_dried'] ?? '') : '') ?></small>
                    </div>
                </div>
                <button type="submit" class="btn btn-block"><?= e(t($editing ? 'rates.btn_update' : 'rates.btn_add')) ?></button>
                <?php if ($editing): ?>
                    <p class="center"><a href="<?= e(url($self)) ?>"><?= e(t('rates.btn_cancel')) ?></a></p>
                <?php endif; ?>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>

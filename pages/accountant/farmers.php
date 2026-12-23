<?php
/**
 * pages/accountant/farmers.php  (FR-05, FR-06, FR-07)
 * Farmers for the Factory Accountant:
 *   - a list with search and filters (GET: q, route, status)
 *   - add a farmer: creates the login AND the profile together
 *   - ?edit=ID edits a farmer (login name and farmer ID stay the same; a new password is optional)
 *   - archive and restore (nothing is deleted)
 * The page handles its own POST forms, then redirects (so Refresh never re-sends a form).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmers.php';
$user = require_role('accountant');

$self      = '/pages/accountant/farmers.php';
$errors    = [];
$old       = [];
$formError = '';

// ---------- Handle a submitted form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $old    = $_POST;

    if (!csrf_verify()) {
        $formError = t('farmers.form_expired');
    } elseif ($action === 'add_farmer') {
        [$errors, $clean] = check_farmer_input($_POST);
        if (!$errors) {
            $code = add_farmer($clean);
            flash_set('success', sprintf(t('farmers.added'), $clean['name'], $code));
            redirect($self);
        }
    } elseif ($action === 'update_farmer') {
        $id = (int)($_POST['id'] ?? 0);
        if (!get_farmer($id)) {
            flash_set('error', t('farmers.not_found'));
            redirect($self);
        }
        [$errors, $clean] = check_farmer_input($_POST, $id);
        if (!$errors) {
            update_farmer($id, $clean);
            flash_set('success', sprintf(t('farmers.updated'), $clean['name']));
            redirect($self);
        }
    } elseif ($action === 'toggle_farmer') {
        $id = (int)($_POST['id'] ?? 0);
        $f  = get_farmer($id);
        if (!$f) {
            flash_set('error', t('farmers.not_found'));
        } else {
            $makeActive = (int)($_POST['active'] ?? 0) === 1;
            set_farmer_active($id, $makeActive ? 1 : 0);
            flash_set('success', sprintf(t($makeActive ? 'farmers.restored' : 'farmers.archived'), $f['name']));
        }
        redirect($self);
    }
}

// ---------- Decide what to show ----------
$filters = [
    'q'      => trim((string)($_GET['q'] ?? '')),
    'route'  => (string)($_GET['route'] ?? ''),
    'status' => in_array($_GET['status'] ?? '', ['active', 'archived'], true) ? $_GET['status'] : 'all',
];
$farmers = list_farmers($filters);
$routes  = list_routes();
$counts  = farmer_counts();

$editId  = (int)($_GET['edit'] ?? (in_array($_POST['action'] ?? '', ['update_farmer'], true) ? (int)($_POST['id'] ?? 0) : 0));
$editing = $editId ? get_farmer($editId) : null;
$isPost  = $_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['add_farmer', 'update_farmer'], true);

// Values for the form: what was typed (never the password), else the farmer being edited, else blanks.
$fieldNames = ['name', 'username', 'nic', 'phone', 'address', 'bank_name', 'bank_account', 'route_id'];
$ff = [];
foreach ($fieldNames as $field) {
    $ff[$field] = $isPost ? (string)($old[$field] ?? '') : (string)($editing[$field] ?? '');
}
if ($editing) {
    $ff['username'] = $editing['username'];     // fixed, never typed again
}
$err = fn(string $key): string => $isPost ? ($errors[$key] ?? '') : '';

$pageTitle   = t('farmers.title');
$activeNav   = 'farmers';
$pageStyles  = ['/assets/css/farmers.css'];
$pageScripts = ['/assets/js/farmers.js'];
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="page-title"><?= e(t('farmers.title')) ?></h1>
<p class="page-intro"><?= e(t('farmers.intro')) ?></p>

<?php if ($formError): ?>
    <div class="alert alert-error" role="alert"><?= e($formError) ?></div>
<?php endif; ?>

<section class="panel" aria-labelledby="list-h">
    <h2 id="list-h" class="panel-title"><?= e(t('farmers.title')) ?>
        <span class="panel-count"><?= e(sprintf(t('farmers.count'), $counts['total'], $counts['active'])) ?></span></h2>

    <form method="get" action="<?= e(url($self)) ?>" class="filter-bar" id="filterForm">
        <div class="field">
            <label for="q"><?= e(t('farmers.search')) ?></label>
            <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('farmers.search_ph')) ?>" autocomplete="off">
        </div>
        <div class="field">
            <label for="route"><?= e(t('farmers.field_route')) ?></label>
            <select id="route" name="route">
                <option value=""><?= e(t('farmers.all_routes')) ?></option>
                <option value="none" <?= $filters['route'] === 'none' ? 'selected' : '' ?>><?= e(t('farmers.no_route')) ?></option>
                <?php foreach ($routes as $r): ?>
                    <option value="<?= (int)$r['id'] ?>" <?= $filters['route'] === (string)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="status"><?= e(t('farmers.col_status')) ?></label>
            <select id="status" name="status">
                <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>><?= e(t('farmers.all_status')) ?></option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>><?= e(t('farmers.only_active')) ?></option>
                <option value="archived" <?= $filters['status'] === 'archived' ? 'selected' : '' ?>><?= e(t('farmers.only_archived')) ?></option>
            </select>
        </div>
        <div class="filter-buttons">
            <button type="submit" class="btn btn-sm"><?= e(t('farmers.btn_filter')) ?></button>
            <a class="btn btn-light btn-sm" href="<?= e(url($self)) ?>"><?= e(t('farmers.btn_clear')) ?></a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table" id="farmerTable">
            <thead><tr>
                <th><?= e(t('farmers.col_code')) ?></th>
                <th><?= e(t('farmers.col_name')) ?></th>
                <th><?= e(t('farmers.col_nic')) ?></th>
                <th><?= e(t('farmers.col_phone')) ?></th>
                <th><?= e(t('farmers.col_route')) ?></th>
                <th><?= e(t('farmers.col_status')) ?></th>
                <th><?= e(t('farmers.col_actions')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($farmers as $f): $isActive = (int)$f['is_active'] === 1; ?>
                <tr class="<?= $isActive ? '' : 'is-archived' ?>"
                    data-search="<?= e(strtolower($f['name'] . ' ' . $f['username'] . ' ' . $f['farmer_code'] . ' ' . $f['nic'] . ' ' . $f['phone'])) ?>">
                    <td class="nowrap"><strong><?= e($f['farmer_code']) ?></strong></td>
                    <td><strong><?= e($f['name']) ?></strong><small class="cell-sub"><?= e($f['username']) ?></small></td>
                    <td class="nowrap"><?= e($f['nic']) ?></td>
                    <td class="nowrap"><?= $f['phone'] === null ? '-' : e($f['phone']) ?></td>
                    <td><?= $f['route_name'] === null ? '<span class="muted">' . e(t('farmers.no_route')) . '</span>' : e($f['route_name']) ?></td>
                    <td><span class="status <?= $isActive ? 'status-active' : 'status-archived' ?>"><?= e(t($isActive ? 'farmers.status_active' : 'farmers.status_archived')) ?></span></td>
                    <td><div class="row-actions">
                        <a class="btn btn-light btn-sm" href="<?= e(url($self . '?edit=' . (int)$f['id'] . '#farmer-form')) ?>"><?= e(t('farmers.act_edit')) ?></a>
                        <form method="post" action="<?= e(url($self)) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_farmer">
                            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                            <input type="hidden" name="active" value="<?= $isActive ? 0 : 1 ?>">
                            <button type="submit" class="btn btn-light btn-sm"
                                <?= $isActive ? 'data-confirm="' . e(t('farmers.confirm_archive')) . '"' : '' ?>><?= e(t($isActive ? 'farmers.act_archive' : 'farmers.act_restore')) ?></button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="muted empty-note" id="emptyNote" <?= $farmers ? 'hidden' : '' ?>><?= e(t('farmers.empty')) ?></p>
</section>

<section class="panel" id="farmer-form" aria-labelledby="form-h">
    <h2 id="form-h" class="panel-title"><?= e($editing ? sprintf(t('farmers.edit_title'), $editing['farmer_code']) : t('farmers.add_title')) ?></h2>
    <form method="post" action="<?= e(url($self)) ?>" id="farmerForm" novalidate
          data-err-name="<?= e(t('farmers.err_name')) ?>" data-err-username="<?= e(t('farmers.err_username')) ?>"
          data-err-password="<?= e(t('farmers.err_password')) ?>" data-err-nic="<?= e(t('farmers.err_nic')) ?>"
          data-err-phone="<?= e(t('farmers.err_phone')) ?>" data-err-account="<?= e(t('farmers.err_bank_account')) ?>"
          data-err-bank="<?= e(t('farmers.err_bank_needed')) ?>" data-editing="<?= $editing ? '1' : '0' ?>"
          data-show="<?= e(t('farmers.show')) ?>" data-hide="<?= e(t('farmers.hide')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editing ? 'update_farmer' : 'add_farmer' ?>">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>

        <div class="form-cols">
            <fieldset>
                <legend><?= e(t('farmers.section_login')) ?></legend>
                <div class="field">
                    <label for="name"><?= e(t('farmers.field_name')) ?></label>
                    <input type="text" id="name" name="name" value="<?= e($ff['name']) ?>" maxlength="100" required>
                    <small class="field-error" id="nameError" role="alert"><?= e($err('name')) ?></small>
                </div>
                <div class="field">
                    <label for="username"><?= e(t('farmers.field_username')) ?></label>
                    <input type="text" id="username" name="username" value="<?= e($ff['username']) ?>" maxlength="30"
                           autocomplete="off" autocapitalize="none" <?= $editing ? 'readonly' : 'required' ?>>
                    <?php if (!$editing): ?><small class="field-hint"><?= e(t('farmers.hint_username')) ?></small><?php endif; ?>
                    <small class="field-error" id="usernameError" role="alert"><?= e($err('username')) ?></small>
                </div>
                <div class="field">
                    <label for="password"><?= e(t($editing ? 'farmers.field_password_edit' : 'farmers.field_password')) ?></label>
                    <div class="pw-row">
                        <input type="password" id="password" name="password" autocomplete="new-password" maxlength="72" <?= $editing ? '' : 'required' ?>>
                        <button type="button" class="btn btn-light btn-sm" id="pwToggle" aria-controls="password"><?= e(t('farmers.show')) ?></button>
                    </div>
                    <small class="field-hint"><?= e(t($editing ? 'farmers.hint_password_edit' : 'farmers.hint_password')) ?></small>
                    <small class="field-error" id="passwordError" role="alert"><?= e($err('password')) ?></small>
                </div>
            </fieldset>

            <fieldset>
                <legend><?= e(t('farmers.section_profile')) ?></legend>
                <div class="field">
                    <label for="nic"><?= e(t('farmers.field_nic')) ?></label>
                    <input type="text" id="nic" name="nic" value="<?= e($ff['nic']) ?>" maxlength="12" autocomplete="off" required>
                    <small class="field-hint"><?= e(t('farmers.hint_nic')) ?></small>
                    <small class="field-error" id="nicError" role="alert"><?= e($err('nic')) ?></small>
                </div>
                <div class="field">
                    <label for="phone"><?= e(t('farmers.field_phone')) ?></label>
                    <input type="text" inputmode="tel" id="phone" name="phone" value="<?= e($ff['phone']) ?>" maxlength="14" autocomplete="off">
                    <small class="field-hint"><?= e(t('farmers.hint_phone')) ?></small>
                    <small class="field-error" id="phoneError" role="alert"><?= e($err('phone')) ?></small>
                </div>
                <div class="field">
                    <label for="address"><?= e(t('farmers.field_address')) ?></label>
                    <input type="text" id="address" name="address" value="<?= e($ff['address']) ?>" maxlength="255">
                    <small class="field-error" id="addressError" role="alert"><?= e($err('address')) ?></small>
                </div>
                <div class="field">
                    <label for="route_id"><?= e(t('farmers.field_route')) ?></label>
                    <select id="route_id" name="route_id">
                        <option value=""><?= e(t('farmers.no_route')) ?></option>
                        <?php foreach ($routes as $r): ?>
                            <option value="<?= (int)$r['id'] ?>" <?= $ff['route_id'] === (string)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error" id="route_idError" role="alert"><?= e($err('route_id')) ?></small>
                </div>
            </fieldset>

            <fieldset>
                <legend><?= e(t('farmers.section_bank')) ?></legend>
                <div class="field">
                    <label for="bank_name"><?= e(t('farmers.field_bank')) ?></label>
                    <input type="text" id="bank_name" name="bank_name" value="<?= e($ff['bank_name']) ?>" maxlength="100">
                    <small class="field-error" id="bank_nameError" role="alert"><?= e($err('bank_name')) ?></small>
                </div>
                <div class="field">
                    <label for="bank_account"><?= e(t('farmers.field_account')) ?></label>
                    <input type="text" inputmode="numeric" id="bank_account" name="bank_account" value="<?= e($ff['bank_account']) ?>" maxlength="24" autocomplete="off">
                    <small class="field-error" id="bank_accountError" role="alert"><?= e($err('bank_account')) ?></small>
                </div>
                <?php if (!$editing): ?>
                    <p class="field-hint"><?= e(sprintf(t('farmers.hint_code'), next_farmer_code())) ?></p>
                <?php endif; ?>
            </fieldset>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn"><?= e(t($editing ? 'farmers.btn_update' : 'farmers.btn_add')) ?></button>
            <?php if ($editing): ?><a class="btn btn-light" href="<?= e(url($self)) ?>"><?= e(t('farmers.btn_cancel')) ?></a><?php endif; ?>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>

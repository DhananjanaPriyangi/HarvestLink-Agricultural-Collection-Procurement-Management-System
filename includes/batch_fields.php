<?php
/**
 * includes/batch_fields.php
 * The form fields shared by the intake page and the "correct a batch" form, so both look and work the same.
 *   render_crop_fields($bf, $err, $products)   crop drop-down + fresh/dried
 *   render_weight_fields($bf, $err)            gross, tare, moisture, coarse + the live net weight and payout
 * $bf = the values to show, $err = a function key -> error text, $products = intake_products() rows (with 'rate').
 * assets/js/intake.js reads the data-* attributes on these fields to do the live calculation (FR-14, FR-15).
 */

function render_crop_fields(array $bf, callable $err, array $products): void
{ ?>
    <div class="field">
        <label for="product_id"><?= e(t('intake.field_crop')) ?></label>
        <select id="product_id" name="product_id" required>
            <option value=""><?= e(t('rates.choose')) ?></option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['id'] ?>"
                        data-fresh="<?= e(number_format((float)$p['moisture_fresh'], 2, '.', '')) ?>" data-dried="<?= e(number_format((float)$p['moisture_dried'], 2, '.', '')) ?>"
                        data-rate="<?= e(number_format((float)$p['rate'], 2, '.', '')) ?>"
                        <?= (string)$bf['product_id'] === (string)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <small class="field-hint" id="rateNote" aria-live="polite"></small>
        <small class="field-error" id="product_idError" role="alert"><?= e($err('product_id')) ?></small>
    </div>
    <fieldset class="field choice-row">
        <legend><?= e(t('intake.field_condition')) ?></legend>
        <?php foreach (CROP_CONDITIONS as $c): ?>
            <label class="choice"><input type="radio" name="crop_condition" value="<?= e($c) ?>"
                <?= $bf['crop_condition'] === $c ? 'checked' : '' ?>> <?= e(t('intake.cond_' . $c)) ?></label>
        <?php endforeach; ?>
        <small class="field-error" id="crop_conditionError" role="alert"><?= e($err('crop_condition')) ?></small>
    </fieldset>
<?php }

function render_weight_fields(array $bf, callable $err): void
{ ?>
    <div class="form-pair">
        <div class="field">
            <label for="gross_kg"><?= e(t('intake.field_gross')) ?></label>
            <input type="text" inputmode="decimal" id="gross_kg" name="gross_kg" value="<?= e($bf['gross_kg']) ?>" autocomplete="off" required>
            <small class="field-error" id="gross_kgError" role="alert"><?= e($err('gross_kg')) ?></small>
        </div>
        <div class="field">
            <label for="tare_kg"><?= e(t('intake.field_tare')) ?></label>
            <input type="text" inputmode="decimal" id="tare_kg" name="tare_kg" value="<?= e($bf['tare_kg']) ?>" autocomplete="off" placeholder="0.00">
            <small class="field-error" id="tare_kgError" role="alert"><?= e($err('tare_kg')) ?></small>
        </div>
        <div class="field">
            <label for="moisture_pct"><?= e(t('intake.field_moisture')) ?></label>
            <input type="text" inputmode="decimal" id="moisture_pct" name="moisture_pct" value="<?= e($bf['moisture_pct']) ?>" autocomplete="off">
            <small class="field-hint"><?= e(t('intake.hint_moisture')) ?></small>
            <small class="field-error" id="moisture_pctError" role="alert"><?= e($err('moisture_pct')) ?></small>
        </div>
        <div class="field">
            <label for="coarse_kg"><?= e(t('intake.field_coarse')) ?></label>
            <input type="text" inputmode="decimal" id="coarse_kg" name="coarse_kg" value="<?= e($bf['coarse_kg']) ?>" autocomplete="off" placeholder="0.00">
            <small class="field-hint"><?= e(t('intake.hint_coarse')) ?></small>
            <small class="field-error" id="coarse_kgError" role="alert"><?= e($err('coarse_kg')) ?></small>
        </div>
    </div>
    <div class="calc-box" aria-live="polite">
        <div><small><?= e(t('intake.calc_net')) ?></small><strong id="outNet">-</strong></div>
        <div><small><?= e(t('intake.calc_rate')) ?></small><strong id="outRate">-</strong></div>
        <div><small><?= e(t('intake.calc_payout')) ?></small><strong id="outPayout">-</strong></div>
    </div>
    <p class="field-hint"><?= e(t('intake.calc_note')) ?></p>
<?php }

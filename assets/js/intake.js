/**
 * assets/js/intake.js  (New Intake page and the "correct a batch" form, agent)
 *  1. Live calculation (FR-14, FR-15):  net = gross - tare - (gross x moisture %) - coarse,  value = net x rate.
 *  2. Fills in the crop's default moisture for fresh or dried (the agent can change it, FR-16).
 *  3. On the intake page only: the four-step form (farmer, crop, weights, review) and the farmer search.
 * This is only a preview. The REAL calculation is done again in PHP (includes/collections.php, FR-17):
 * the server ignores every number shown here.
 * Whole numbers (hundredths) are used so the result matches PHP exactly. Plain JavaScript only.
 */
(function () {
    'use strict';

    var form = document.getElementById('batchForm');
    if (!form) { return; }

    function $(id) { return document.getElementById(id); }
    var product = $('product_id');
    var gross = $('gross_kg'), tare = $('tare_kg'), moisture = $('moisture_pct'), coarse = $('coarse_kg');
    var conditions = form.querySelectorAll('input[name="crop_condition"]');

    // '12.5' -> 1250 (hundredths). null when it is not a number with up to 2 decimals. Empty counts as 0 when allowed.
    function hundredths(text, emptyIsZero) {
        text = String(text).trim();
        if (text === '') { return emptyIsZero ? 0 : null; }
        var m = /^(\d{1,6})(?:\.(\d{1,2}))?$/.exec(text);
        if (!m) { return null; }
        return parseInt(m[1], 10) * 100 + parseInt(((m[2] || '') + '00').slice(0, 2), 10);
    }
    function fmt(n) { return (n / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function money(n) { return 'Rs. ' + fmt(n); }

    function condition() {
        for (var i = 0; i < conditions.length; i++) { if (conditions[i].checked) { return conditions[i].value; } }
        return '';
    }

    // The rate in use: when correcting a batch of the same crop it keeps its own rate, else today's rate.
    function currentRate() {
        var option = product.options[product.selectedIndex];
        if (!option || !option.value) { return null; }
        if (form.getAttribute('data-keep-product') === option.value) { return hundredths(form.getAttribute('data-keep-rate'), false); }
        return hundredths(option.getAttribute('data-rate'), false);
    }

    // Returns {net, payout, rate, ...} in hundredths, or null while something is missing or wrong.
    function calculate() {
        var g = hundredths(gross.value, false), t = hundredths(tare.value, true);
        var m = hundredths(moisture.value, true), c = hundredths(coarse.value, true), r = currentRate();
        if (g === null || t === null || m === null || c === null || r === null || g <= 0) { return null; }
        var net = g - t - Math.floor((g * m + 5000) / 10000) - c;
        return { gross: g, tare: t, moisture: m, coarse: c, rate: r, net: net, payout: Math.floor((net * r + 50) / 100) };
    }

    function showCalc() {
        var c = calculate();
        var r = currentRate();
        $('outRate').textContent = r === null ? '-' : money(r);
        $('outNet').textContent = (c && c.net > 0) ? fmt(c.net) + ' kg' : '-';
        $('outPayout').textContent = (c && c.net > 0) ? money(c.payout) : '-';
        var note = $('rateNote');
        if (note) { note.textContent = r === null ? '' : form.getAttribute('data-rate-note').replace('%s', money(r)); }
    }

    // ---------- Default moisture ----------
    var moistureTouched = moisture.value !== '';
    moisture.addEventListener('input', function () { moistureTouched = true; });

    function defaultMoisture() {
        if (moistureTouched) { return; }
        var option = product.options[product.selectedIndex];
        var cond = condition();
        if (option && option.value && cond) { moisture.value = option.getAttribute('data-' + cond) || ''; }
    }

    product.addEventListener('change', function () { defaultMoisture(); showCalc(); });
    Array.prototype.forEach.call(conditions, function (radio) {
        radio.addEventListener('change', function () { defaultMoisture(); showCalc(); });
    });
    [gross, tare, moisture, coarse].forEach(function (input) { input.addEventListener('input', showCalc); });
    defaultMoisture();
    showCalc();

    // ---------- Checks (the same rules as the server; the server still decides) ----------
    function setError(input, message) {
        var holder = $(input.id + 'Error');
        if (holder) { holder.textContent = message; }
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }
    function setGroupError(id, message) { var holder = $(id + 'Error'); if (holder) { holder.textContent = message; } }

    // Check one part of the form. Returns the first field with a problem, or null.
    function checkCrop() {
        var first = null;
        setError(product, ''); setGroupError('crop_condition', '');
        if (!product.value) { setError(product, form.getAttribute('data-err-product')); first = product; }
        if (!condition()) { setGroupError('crop_condition', form.getAttribute('data-err-condition')); first = first || conditions[0]; }
        return first;
    }
    function checkWeights() {
        var first = null;
        [gross, tare, moisture, coarse].forEach(function (i) { setError(i, ''); });
        var g = hundredths(gross.value, false);
        if (g === null || g <= 0 || g > parseInt(form.getAttribute('data-max-kg'), 10) * 100) { setError(gross, form.getAttribute('data-err-gross')); first = gross; }
        if (hundredths(tare.value, true) === null) { setError(tare, form.getAttribute('data-err-tare')); first = first || tare; }
        var m = hundredths(moisture.value, true);
        if (m === null || m > 9999) { setError(moisture, form.getAttribute('data-err-moisture')); first = first || moisture; }
        if (hundredths(coarse.value, true) === null) { setError(coarse, form.getAttribute('data-err-coarse')); first = first || coarse; }
        if (!first) {
            var c = calculate();
            if (!c || c.net <= 0) { setError(gross, form.getAttribute('data-err-net')); first = gross; }
        }
        return first;
    }

    form.addEventListener('submit', function (event) {
        var bad = checkCrop() || checkWeights();
        if (!bad && form.getAttribute('data-steps') === '1' && !form.querySelector('input[name="farmer_id"]:checked')) { bad = form.querySelector('input[name="farmer_id"]'); }
        if (bad) {
            event.preventDefault();
            if (form.getAttribute('data-steps') === '1') { goTo(bad.name === 'farmer_id' ? 1 : (bad === product || bad.name === 'crop_condition') ? 2 : 3); }
            bad.focus();
        }
    });

    // ---------- Intake page only: steps and farmer search ----------
    if (form.getAttribute('data-steps') !== '1') { return; }

    var steps = form.querySelectorAll('.step');
    var bar = $('stepBar').querySelectorAll('li');
    var back = $('stepBack'), next = $('stepNext'), save = $('stepSave');
    var current = 1;
    form.classList.add('js-steps');

    function selectedFarmer() { return form.querySelector('input[name="farmer_id"]:checked'); }

    function fillReview() {
        var c = calculate();
        var farmer = selectedFarmer();
        var option = product.options[product.selectedIndex];
        $('revFarmer').textContent = farmer ? farmer.getAttribute('data-label') : '-';
        $('revCrop').textContent = (option && option.value ? option.text : '-') + (condition() ? ' (' + (condition() === 'fresh' ? 'Fresh' : 'Dried') + ')' : '');
        $('revGross').textContent = c ? fmt(c.gross) + ' kg' : '-';
        $('revTare').textContent = c ? fmt(c.tare) + ' kg' : '-';
        $('revMoisture').textContent = c ? fmt(c.moisture) + ' %' : '-';
        $('revCoarse').textContent = c ? fmt(c.coarse) + ' kg' : '-';
        $('revNet').textContent = c ? fmt(c.net) + ' kg' : '-';
        $('revRate').textContent = c ? money(c.rate) : '-';
        $('revPayout').textContent = c ? money(c.payout) : '-';
    }

    function goTo(n) {
        current = n;
        Array.prototype.forEach.call(steps, function (s) { s.hidden = parseInt(s.getAttribute('data-step'), 10) !== n; });
        Array.prototype.forEach.call(bar, function (li, i) {
            li.className = i + 1 === n ? 'is-current' : (i + 1 < n ? 'is-done' : '');
            if (i + 1 === n) { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
        });
        back.hidden = n === 1;
        next.hidden = n === 4;
        save.hidden = n !== 4;
        if (n === 4) { fillReview(); }
        form.scrollIntoView({ block: 'start' });
    }

    next.addEventListener('click', function () {
        var bad = null;
        if (current === 1) {
            if (!selectedFarmer()) { $('farmer_idError').textContent = form.getAttribute('data-err-farmer'); bad = true; }
            else { $('farmer_idError').textContent = ''; }
        } else if (current === 2) {
            bad = checkCrop();
        } else if (current === 3) {
            bad = checkWeights();
        }
        if (bad) { if (bad !== true) { bad.focus(); } return; }
        goTo(current + 1);
    });
    back.addEventListener('click', function () { goTo(current - 1); });

    // Farmer search: hide the farmers that do not match what is typed.
    var search = $('farmerSearch');
    search.addEventListener('input', function () {
        var words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
        Array.prototype.forEach.call(form.querySelectorAll('.farmer-option'), function (row) {
            var text = row.getAttribute('data-search') || '';
            row.hidden = !words.every(function (w) { return text.indexOf(w) !== -1; });
        });
    });
    Array.prototype.forEach.call(form.querySelectorAll('input[name="farmer_id"]'), function (radio) {
        radio.addEventListener('change', function () { $('farmer_idError').textContent = ''; });
    });

    goTo(parseInt(form.getAttribute('data-start'), 10) || 1);
    // Keep the page where it is on first load (goTo scrolls the form into view).
    window.scrollTo(0, 0);
})();

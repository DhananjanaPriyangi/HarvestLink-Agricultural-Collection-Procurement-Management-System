/**
 * assets/js/advances.js  (Advances page, accountant)
 *  1. Live search of the farmers table.
 *  2. Shows the farmer's current balance and the balance after this advance while you type.
 *  3. Friendly checks before the form is sent.
 * The REAL validation is in includes/advances.php (NFR-04): never trust the browser.
 * Plain JavaScript only. Messages come from data-* attributes (includes/lang/en_advances.php).
 */
(function () {
    'use strict';

    function $(id) { return document.getElementById(id); }

    // ---------- 1. Live search ----------
    var search = $('q'), table = $('balanceTable'), emptyNote = $('emptyNote');
    if (search && table) {
        var rows = table.querySelectorAll('tbody tr');
        search.addEventListener('input', function () {
            var words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
            var shown = 0;
            Array.prototype.forEach.call(rows, function (row) {
                var text = row.getAttribute('data-search') || '';
                var match = words.every(function (w) { return text.indexOf(w) !== -1; });
                row.hidden = !match;
                if (match) { shown++; }
            });
            if (emptyNote) { emptyNote.hidden = shown !== 0; }
        });
    }

    var form = $('advanceForm');
    if (!form) { return; }
    var farmer = $('farmer_id'), amount = $('amount'), date = $('given_on'), hint = $('balanceHint');

    // '1500.5' -> 150050 cents, or null
    function cents(text) {
        var m = /^(\d{1,9})(?:\.(\d{1,2}))?$/.exec(String(text).trim());
        return m ? parseInt(m[1], 10) * 100 + parseInt(((m[2] || '') + '00').slice(0, 2), 10) : null;
    }
    function money(c) { return 'Rs. ' + (c / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    // ---------- 2. Balance hint ----------
    function showBalance() {
        var option = farmer.options[farmer.selectedIndex];
        if (!option || !option.value) { hint.textContent = ''; return; }
        var now = parseInt(option.getAttribute('data-balance'), 10) || 0;
        var add = cents(amount.value);
        hint.textContent = form.getAttribute('data-balance-text')
            .replace('%s', money(now)).replace('%s', add === null ? '-' : money(now + add));
    }
    farmer.addEventListener('change', showBalance);
    amount.addEventListener('input', showBalance);
    showBalance();

    // ---------- 3. Checks before sending ----------
    function setError(id, message) { var h = $(id + 'Error'); if (h) { h.textContent = message; } }

    form.addEventListener('submit', function (event) {
        var first = null;
        function fail(id, key, focusEl) { setError(id, form.getAttribute(key)); first = first || focusEl; }
        ['farmer_id', 'type', 'amount', 'given_on'].forEach(function (id) { setError(id, ''); });

        if (!farmer.value) { fail('farmer_id', 'data-err-farmer', farmer); }
        if (!form.querySelector('input[name="type"]:checked')) { fail('type', 'data-err-type', form.querySelector('input[name="type"]')); }

        var c = cents(amount.value);
        if (c === null || c <= 0 || c > parseInt(form.getAttribute('data-max-rs'), 10) * 100) { fail('amount', 'data-err-amount', amount); }

        var d = date.value;   // 'YYYY-MM-DD' or ''
        var today = new Date(); today.setHours(0, 0, 0, 0);
        var picked = /^\d{4}-\d{2}-\d{2}$/.test(d) ? new Date(d + 'T00:00:00') : null;
        var oldest = new Date(today.getTime() - parseInt(form.getAttribute('data-max-days'), 10) * 86400000);
        if (!picked || picked > today || picked < oldest) { fail('given_on', 'data-err-date', date); }

        if (first) { event.preventDefault(); first.focus(); }
    });
})();

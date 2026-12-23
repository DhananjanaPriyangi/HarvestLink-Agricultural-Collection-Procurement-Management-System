/**
 * assets/js/farmers.js  (Farmers page, accountant)
 *  1. Live search: rows are hidden or shown while you type (the Show button still works without JavaScript).
 *  2. Show / hide the password you are typing.
 *  3. Friendly checks before the farmer form is sent.
 * The REAL validation is in includes/farmers.php (NFR-04): never trust the browser.
 * Plain JavaScript only. Messages come from data-* attributes (includes/lang/en_farmers.php).
 */
(function () {
    'use strict';

    function setError(input, message) {
        var holder = document.getElementById(input.id + 'Error');
        if (holder) { holder.textContent = message; }
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }

    // ---------- 1. Live search ----------
    var search = document.getElementById('q');
    var table = document.getElementById('farmerTable');
    var emptyNote = document.getElementById('emptyNote');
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

    // ---------- 2. Show / hide password ----------
    var form = document.getElementById('farmerForm');
    if (!form) { return; }
    var toggle = document.getElementById('pwToggle');
    var password = document.getElementById('password');
    if (toggle && password) {
        toggle.addEventListener('click', function () {
            var hidden = password.type === 'password';
            password.type = hidden ? 'text' : 'password';
            toggle.textContent = form.getAttribute(hidden ? 'data-hide' : 'data-show');
        });
    }

    // ---------- 3. Checks before sending ----------
    function field(id) { return document.getElementById(id); }
    var editing = form.getAttribute('data-editing') === '1';

    form.addEventListener('submit', function (event) {
        var first = null;
        function fail(input, key) {
            setError(input, form.getAttribute(key));
            first = first || input;
        }
        ['name', 'username', 'password', 'nic', 'phone', 'bank_account', 'bank_name'].forEach(function (id) {
            setError(field(id), '');
        });

        var name = field('name').value.trim();
        if (name.length < 2 || name.length > 100) { fail(field('name'), 'data-err-name'); }

        if (!editing && !/^[A-Za-z0-9._]{4,30}$/.test(field('username').value.trim())) {
            fail(field('username'), 'data-err-username');
        }

        var pw = password.value;
        var pwGiven = pw !== '';
        if ((!editing || pwGiven) && !(pw.length >= 8 && /[A-Za-z]/.test(pw) && /\d/.test(pw))) {
            fail(password, 'data-err-password');
        }

        if (!/^(\d{9}[VvXx]|\d{12})$/.test(field('nic').value.trim())) { fail(field('nic'), 'data-err-nic'); }

        var phone = field('phone').value.replace(/[\s-]/g, '');
        if (phone !== '' && !/^0\d{9}$/.test(phone)) { fail(field('phone'), 'data-err-phone'); }

        var account = field('bank_account').value.replace(/\s/g, '');
        if (account !== '' && !/^\d{6,20}$/.test(account)) {
            fail(field('bank_account'), 'data-err-account');
        } else if (account !== '' && field('bank_name').value.trim() === '') {
            fail(field('bank_name'), 'data-err-bank');
        }

        if (first) { event.preventDefault(); first.focus(); }
    });
})();

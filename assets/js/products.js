/**
 * assets/js/products.js  (Products and rates page, accountant)
 *  1. Shows the current rate of the chosen crop and the change if you type a new one (live).
 *  2. Friendly checks before the rate form and the product form are sent.
 * The REAL validation is in includes/rates.php (NFR-04): never trust the browser.
 * Plain JavaScript only. Messages come from data-* attributes (includes/lang/en_rates.php).
 */
(function () {
    'use strict';

    function setError(input, message) {
        var holder = document.getElementById(input.id + 'Error');
        if (holder) { holder.textContent = message; }
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }

    // ---------- Rate form ----------
    var rateForm = document.getElementById('rateForm');
    if (rateForm) {
        var product = document.getElementById('product_id');
        var date = document.getElementById('rate_date');
        var rate = document.getElementById('rate');
        var hint = document.getElementById('rateHint');
        var money = function (v) {
            return 'Rs. ' + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };
        var validRate = function (v) { return /^\d{1,8}(\.\d{1,2})?$/.test(v) && parseFloat(v) > 0; };

        function currentRate() {
            var option = product.options[product.selectedIndex];
            return option ? option.getAttribute('data-current') : '';
        }

        function updateHint() {
            if (!product.value) { hint.textContent = ''; return; }
            var current = currentRate();
            if (current === '') { hint.textContent = rateForm.getAttribute('data-hint-none'); return; }
            var message = rateForm.getAttribute('data-hint-current').replace('%s', money(current));
            var typed = rate.value.trim();
            if (validRate(typed) && parseFloat(current) > 0) {
                var pct = (parseFloat(typed) - parseFloat(current)) / parseFloat(current) * 100;
                message += '  (' + (pct > 0 ? '+' : '') + pct.toFixed(1) + '%)';
            }
            hint.textContent = message;
        }

        product.addEventListener('change', updateHint);
        rate.addEventListener('input', updateHint);
        updateHint();

        rateForm.addEventListener('submit', function (event) {
            var first = null;
            setError(product, ''); setError(date, ''); setError(rate, '');
            if (!product.value) { setError(product, rateForm.getAttribute('data-err-product')); first = first || product; }
            if (!date.value || date.value < date.min || date.value > date.max) {
                setError(date, rateForm.getAttribute('data-err-date')); first = first || date;
            }
            if (!validRate(rate.value.trim())) { setError(rate, rateForm.getAttribute('data-err-rate')); first = first || rate; }
            if (first) { event.preventDefault(); first.focus(); }
        });
    }

    // ---------- Product form ----------
    var productForm = document.getElementById('productForm');
    if (productForm) {
        var percent = function (v) { return /^\d{1,3}(\.\d{1,2})?$/.test(v) && parseFloat(v) <= 100; };

        productForm.addEventListener('submit', function (event) {
            var name = document.getElementById('name');
            var category = document.getElementById('category');
            var fresh = document.getElementById('moisture_fresh');
            var dried = document.getElementById('moisture_dried');
            var first = null;
            [name, category, fresh, dried].forEach(function (input) { setError(input, ''); });

            var length = name.value.trim().length;
            if (length < 2 || length > 60) { setError(name, productForm.getAttribute('data-err-name')); first = first || name; }
            if (!category.value) { setError(category, productForm.getAttribute('data-err-category')); first = first || category; }
            if (!percent(fresh.value.trim())) { setError(fresh, productForm.getAttribute('data-err-moisture')); first = first || fresh; }
            if (!percent(dried.value.trim())) { setError(dried, productForm.getAttribute('data-err-moisture')); first = first || dried; }
            if (first) { event.preventDefault(); first.focus(); }
        });
    }
})();

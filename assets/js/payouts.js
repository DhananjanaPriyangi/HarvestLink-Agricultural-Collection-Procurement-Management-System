/**
 * assets/js/payouts.js  (Monthly Payout page, accountant)
 *  1. Changing the month opens that month straight away.
 *  2. Stops a second click from sending an Approve / Calculate / Finalize button twice.
 * The "are you sure?" box before Approve and Finalize comes from app.js (the form's data-confirm).
 * The REAL rules (who may approve, which month, the maths) are in includes/payouts.php: never trust the browser.
 * Plain JavaScript only.
 */
(function () {
    'use strict';

    // ---------- 1. Month drop-down ----------
    var monthForm = document.getElementById('monthForm');
    var month = document.getElementById('month');
    if (monthForm && month) {
        month.addEventListener('change', function () { monthForm.submit(); });
    }

    // ---------- 2. No double clicks ----------
    var forms = document.querySelectorAll('form[method="post"]');
    Array.prototype.forEach.call(forms, function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type="submit"]');
            if (button) {
                // wait one tick so the browser still sends the form, then block a second click
                setTimeout(function () { button.disabled = true; }, 0);
            }
        });
    });
})();

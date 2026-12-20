/**
 * assets/js/app.js
 * Small behaviours shared by every logged-in page. Plain JavaScript only.
 *  1. Mobile menu open/close
 *  2. Confirm before delete: add data-confirm="message" to any link or button
 *  3. A fetch helper for AJAX calls that automatically sends the CSRF token
 */
(function () {
    'use strict';

    // 1. Mobile menu
    var toggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            var open = sidebar.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
        });
    }

    // 2. Confirm before dangerous actions (NFR-10)
    document.addEventListener('click', function (event) {
        var el = event.target.closest('[data-confirm]');
        if (el && !window.confirm(el.getAttribute('data-confirm'))) {
            event.preventDefault();
        }
    });

    // 3. AJAX helper. Usage:  HarvestLink.getJSON('/harvestlink/api/rates.php').then(function (data) {...})
    var meta = document.querySelector('meta[name="csrf-token"]');
    var csrf = meta ? meta.content : '';

    function request(url, options) {
        options = options || {};
        options.credentials = 'same-origin';
        options.headers = Object.assign({ 'X-CSRF-Token': csrf, 'Accept': 'application/json' }, options.headers || {});
        return fetch(url, options).then(function (res) {
            return res.json().then(function (data) {
                if (!res.ok) { throw new Error(data.error || ('Request failed: ' + res.status)); }
                return data;
            });
        });
    }

    window.HarvestLink = {
        csrf: csrf,
        getJSON: function (url) { return request(url); },
        postForm: function (url, formData) { return request(url, { method: 'POST', body: formData }); }
    };
})();

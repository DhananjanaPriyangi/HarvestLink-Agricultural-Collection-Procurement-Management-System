/**
 * assets/js/login.js
 * Client-side checks for the login form. This only makes the page friendlier.
 * The REAL validation is in login.php (NFR-04): never trust the browser.
 */
(function () {
    'use strict';

    var form = document.getElementById('loginForm');
    var username = document.getElementById('username');
    var password = document.getElementById('password');
    var toggle = document.getElementById('togglePassword');

    // Show / hide password button
    toggle.addEventListener('click', function () {
        var show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.textContent = show ? 'Hide' : 'Show';
        toggle.setAttribute('aria-pressed', String(show));
    });

    // Put an error message under a field (or clear it when message is '')
    function setError(input, message) {
        document.getElementById(input.id + 'Error').textContent = message;
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }

    form.addEventListener('submit', function (event) {
        var ok = true;
        setError(username, '');
        setError(password, '');

        if (username.value.trim() === '') {
            setError(username, 'Please enter your username.');
            ok = false;
        }
        if (password.value === '') {
            setError(password, 'Please enter your password.');
            ok = false;
        }
        if (!ok) {
            event.preventDefault();                       // stop the form from being sent
            (username.value.trim() === '' ? username : password).focus();
        }
    });
})();

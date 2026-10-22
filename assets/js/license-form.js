(function () {
    'use strict';

    function initializeLicenseForm() {
        var toggle = document.querySelector('.rsosesu-secret-toggle');
        var tokenInput = document.getElementById('rsosesu-license-token');

        if (!toggle || !tokenInput) {
            return;
        }

        toggle.addEventListener('click', function () {
            var reveal = tokenInput.type === 'password';
            tokenInput.type = reveal ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', reveal ? 'true' : 'false');

            var icon = toggle.querySelector('.dashicons');
            var label = toggle.querySelector('.screen-reader-text');
            if (icon) {
                icon.classList.toggle('dashicons-visibility', !reveal);
                icon.classList.toggle('dashicons-hidden', reveal);
            }
            if (label) {
                label.textContent = reveal ? 'Hide token' : 'Show token';
            }

            tokenInput.focus();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeLicenseForm);
    } else {
        initializeLicenseForm();
    }
}());

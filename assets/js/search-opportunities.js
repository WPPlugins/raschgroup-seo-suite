(function () {
    'use strict';

    function initializeScoreGuide() {
        const dialog = document.getElementById('rsosesu-score-guide-dialog');
        const trigger = document.querySelector('[data-rsosesu-score-guide-open]');

        if (!dialog || !trigger || typeof dialog.showModal !== 'function') {
            return;
        }

        trigger.addEventListener('click', function () {
            if (!dialog.open) {
                dialog.showModal();
            }
        });

        dialog.querySelectorAll('[data-rsosesu-score-guide-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                dialog.close();
            });
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    }

    function initializeHistoryDialogs() {
        document.querySelectorAll('[data-rsosesu-history-open]').forEach(function (trigger) {
            const dialog = document.getElementById(trigger.getAttribute('data-rsosesu-history-open'));
            if (!dialog || typeof dialog.showModal !== 'function') {
                return;
            }

            trigger.setAttribute('aria-controls', dialog.id);
            trigger.addEventListener('click', function () {
                if (!dialog.open) {
                    dialog.showModal();
                }
            });
        });

        document.querySelectorAll('.rsosesu-history-dialog').forEach(function (dialog) {
            dialog.querySelectorAll('[data-rsosesu-history-close]').forEach(function (button) {
                button.addEventListener('click', function () {
                    dialog.close();
                });
            });
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        });
    }

    function initialize() {
        initializeScoreGuide();
        initializeHistoryDialogs();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
}());

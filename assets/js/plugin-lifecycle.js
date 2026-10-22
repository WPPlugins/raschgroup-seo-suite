(function () {
    'use strict';

    if (typeof window.rsosesuPluginLifecycle === 'undefined') {
        return;
    }

    var row = document.querySelector('tr[data-plugin="' + window.rsosesuPluginLifecycle.pluginFile + '"]');
    var deactivateLink = row ? row.querySelector('.deactivate a') : null;
    if (!deactivateLink) {
        return;
    }

    deactivateLink.addEventListener('click', function (event) {
        event.preventDefault();
        showDecisionDialog(function () {
            window.location.assign(deactivateLink.href);
        });
    });

    var bulkForm = document.getElementById('bulk-action-form');
    var allowBulkSubmit = false;
    if (bulkForm) {
        bulkForm.addEventListener('submit', function (event) {
            if (allowBulkSubmit) {
                return;
            }

            var topAction = bulkForm.querySelector('select[name="action"]');
            var bottomAction = bulkForm.querySelector('select[name="action2"]');
            var action = topAction && topAction.value !== '-1'
                ? topAction.value
                : (bottomAction ? bottomAction.value : '-1');
            var pluginSelected = Array.prototype.some.call(
                bulkForm.querySelectorAll('input[name="checked[]"]:checked'),
                function (checkbox) { return checkbox.value === window.rsosesuPluginLifecycle.pluginFile; }
            );

            if (action === 'deactivate-selected' && pluginSelected) {
                event.preventDefault();
                showDecisionDialog(function () {
                    allowBulkSubmit = true;
                    bulkForm.requestSubmit();
                });
            }
        });
    }

    function showDecisionDialog(afterSave) {
        var dialog = document.createElement('dialog');
        dialog.setAttribute('aria-labelledby', 'rsosesu-cleanup-title');
        dialog.innerHTML = [
            '<form method="dialog" style="max-width:620px;padding:8px">',
            '<h2 id="rsosesu-cleanup-title">Deactivate RSO</h2>',
            '<p>Should the RSO configuration and all RSO metadata be retained in the database?</p>',
            '<p><strong>Keep data</strong> allows later reactivation with the current settings. The remote activation remains reserved until the plugin is deleted.</p>',
            '<p><strong>Delete data</strong> releases this license activation and permanently removes settings, SEO metadata, sitemap metadata, cache, and local license data.</p>',
            '<p>Deleting the plugin always releases its remote activation.</p>',
            '<div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;margin-top:20px">',
            '<button type="button" class="button rsosesu-cancel">Cancel</button>',
            '<button type="button" class="button button-secondary rsosesu-keep">Keep data</button>',
            '<button type="button" class="button button-primary rsosesu-delete">Delete data</button>',
            '</div>',
            '</form>'
        ].join('');

        document.body.appendChild(dialog);
        dialog.querySelector('.rsosesu-cancel').addEventListener('click', function () {
            dialog.close();
        });
        dialog.querySelector('.rsosesu-keep').addEventListener('click', function () {
            savePreference('keep', afterSave, dialog);
        });
        dialog.querySelector('.rsosesu-delete').addEventListener('click', function () {
            if (window.confirm('Release this activation and permanently delete RSO settings, metadata, and local license data?')) {
                savePreference('delete', afterSave, dialog);
            }
        });
        dialog.addEventListener('close', function () {
            dialog.remove();
        });
        dialog.showModal();
    }

    function savePreference(preference, afterSave, dialog) {
        var buttons = dialog.querySelectorAll('button');
        buttons.forEach(function (button) { button.disabled = true; });

        var body = new URLSearchParams({
            action: 'rsosesu_set_cleanup_preference',
            nonce: window.rsosesuPluginLifecycle.nonce,
            preference: preference
        });

        fetch(window.rsosesuPluginLifecycle.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
        })
            .then(function (response) { return response.json(); })
            .then(function (response) {
                if (!response.success) {
                    throw new Error(response.data && response.data.message ? response.data.message : 'The selection could not be saved.');
                }
                afterSave();
            })
            .catch(function (error) {
                window.alert(error.message);
                buttons.forEach(function (button) { button.disabled = false; });
            });
    }
}());

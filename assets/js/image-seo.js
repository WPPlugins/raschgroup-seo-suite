(function () {
    'use strict';

    const dialog = document.getElementById('rsosesu-image-action-guide');
    if (!dialog) {
        return;
    }

    document.addEventListener('click', function (event) {
        const opener = event.target.closest('[data-rsosesu-image-action-help]');
        if (opener) {
            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', 'open');
            }
            return;
        }

        if (event.target.closest('[data-rsosesu-dialog-close]')) {
            dialog.close();
        }
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            dialog.close();
        }
    });
}());

(function () {
    'use strict';

    const form = document.getElementById('rsosesu-image-site-scan');
    const progress = document.getElementById('rsosesu-image-scan-progress');
    if (!form || !progress) {
        return;
    }

    const button = form.querySelector('button[type="submit"]');
    const progressBar = progress.querySelector('span');
    const progressText = progress.querySelector('p');

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (button.disabled) {
            return;
        }
        button.disabled = true;
        button.classList.add('is-busy');
        progress.hidden = false;
        progressBar.style.width = '0%';
        progressText.textContent = 'Preparing the local scan…';
        runBatch(0, true);
    });

    function runBatch(offset, reset) {
        const body = new URLSearchParams({
            action: 'rsosesu_image_seo_scan',
            nonce: form.dataset.nonce,
            offset: String(offset),
            reset: reset ? '1' : '0'
        });

        fetch(form.dataset.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
            body: body.toString()
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (payload) {
                if (!payload.success) {
                    throw new Error(payload.data && payload.data.message ? payload.data.message : 'The scan could not be completed.');
                }
                const data = payload.data;
                const percentage = data.total > 0 ? Math.min(100, Math.round((data.processed / data.total) * 100)) : 100;
                progressBar.style.width = percentage + '%';
                progressText.textContent = 'Scanned ' + data.processed + ' of ' + data.total + ' published items · ' + data.placements + ' image placements found';
                if (data.done) {
                    const target = new URL(window.location.href);
                    target.search = '';
                    target.searchParams.set('page', 'rsosesu_image_seo');
                    target.searchParams.set('image_status', 'site_scan_complete');
                    window.location.assign(target.toString());
                    return;
                }
                window.setTimeout(function () {
                    runBatch(data.next_offset, false);
                }, 80);
            })
            .catch(function (error) {
                button.disabled = false;
                button.classList.remove('is-busy');
                progress.classList.add('is-error');
                progressText.textContent = error.message;
            });
    }
}());

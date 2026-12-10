/**
 * SIMBA Dashboard UI Micro-Interactions
 * Auto-dismiss & tombol tutup (×) untuk notifikasi alert (.dash-alert)
 */
(function () {
    'use strict';

    function initDashboardAlerts() {
        const alerts = document.querySelectorAll('.dash-alert');
        if (!alerts.length) return;

        alerts.forEach((alertEl) => {
            if (alertEl.dataset.alertInit === '1') return;
            alertEl.dataset.alertInit = '1';

            const isPersist = alertEl.getAttribute('data-persist') === 'true';
            const noClose   = alertEl.getAttribute('data-no-close') === 'true';

            // Tentukan durasi auto-dismiss berdasarkan tipe alert (ms)
            let dismissMs = parseInt(alertEl.getAttribute('data-dismiss-ms') || '0', 10);
            if (!dismissMs) {
                if (alertEl.classList.contains('alert-error') || alertEl.classList.contains('alert-warning')) {
                    dismissMs = 8000;
                } else {
                    dismissMs = 6000;
                }
            }

            let timerId   = null;
            let remaining = dismissMs;
            let startTime = Date.now();
            let dismissed = false;

            function dismissAlert() {
                if (dismissed) return;
                dismissed = true;
                if (timerId) {
                    clearTimeout(timerId);
                    timerId = null;
                }
                const currentHeight = alertEl.offsetHeight;
                alertEl.style.maxHeight = currentHeight + 'px';
                // Trigger reflow agar transisi max-height halus
                void alertEl.offsetHeight;
                alertEl.classList.add('is-dismissing');
                setTimeout(() => {
                    if (alertEl.parentNode) {
                        alertEl.parentNode.removeChild(alertEl);
                    }
                }, 360);
            }

            // Tambahkan tombol tutup (×) jika belum ada
            if (!noClose && !alertEl.querySelector('.dash-alert-close')) {
                const closeBtn = document.createElement('button');
                closeBtn.type = 'button';
                closeBtn.className = 'dash-alert-close';
                closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
                closeBtn.setAttribute('title', 'Tutup notifikasi');
                closeBtn.innerHTML = '&times;';
                closeBtn.addEventListener('click', dismissAlert);
                alertEl.appendChild(closeBtn);
            } else {
                const existingClose = alertEl.querySelector('.dash-alert-close');
                if (existingClose) {
                    existingClose.addEventListener('click', dismissAlert);
                }
            }

            // Aktifkan auto-dismiss + progress bar + pause-on-hover untuk alert non-persisten
            if (!isPersist) {
                alertEl.classList.add('has-autodismiss');

                const progressBar = document.createElement('span');
                progressBar.className = 'dash-alert-progress';
                progressBar.style.animationDuration = dismissMs + 'ms';
                alertEl.appendChild(progressBar);

                const startTimer = () => {
                    if (dismissed) return;
                    startTime = Date.now();
                    progressBar.style.animationPlayState = 'running';
                    timerId = setTimeout(dismissAlert, remaining);
                };

                const pauseTimer = () => {
                    if (dismissed || !timerId) return;
                    clearTimeout(timerId);
                    timerId = null;
                    remaining = Math.max(800, remaining - (Date.now() - startTime));
                    progressBar.style.animationPlayState = 'paused';
                };

                alertEl.addEventListener('mouseenter', pauseTimer);
                alertEl.addEventListener('mouseleave', startTimer);

                startTimer();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboardAlerts);
    } else {
        initDashboardAlerts();
    }
})();

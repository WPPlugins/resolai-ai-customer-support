(function () {
    'use strict';

    // Chat widget on/off switch
    const toggle = document.getElementById('wpreplai-widget-switch');
    if (!toggle) return;

    const text  = document.getElementById('wpreplai-widget-text');
    const badge = document.getElementById('wpreplai-live-badge');

    function render(on) {
        toggle.setAttribute('aria-checked', on ? 'true' : 'false');
        text.textContent = on ? text.dataset.on : text.dataset.off;
        if (badge) {
            badge.classList.toggle('is-live', on);
            badge.querySelector('.wpreplai-app-badge-text').textContent = on ? badge.dataset.name + ' is live' : 'Widget is off';
        }
    }

    toggle.addEventListener('click', function () {
        const on = toggle.getAttribute('aria-checked') !== 'true';
        render(on);

        fetch(wpreplaiAdmin.ajax_url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'wpreplai_toggle_widget', nonce: wpreplaiAdmin.nonce, enabled: on ? '1' : '0' }),
        })
        .then(r => r.json())
        .then(data => { if (!data.success) render(!on); })
        .catch(() => render(!on));
    });
})();

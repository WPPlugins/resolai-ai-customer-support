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

(function () {
    'use strict';

    // Review request: Maybe later and I already did hide it and say what happens next.
    // Leave a review only opens WordPress.org, so the bar stays until they say they did it.
    const review = document.getElementById('wpreplai-review');
    if (!review) return;

    const note = document.getElementById('wpreplai-review-note');

    review.addEventListener('click', e => {
        const choice = e.target.closest('[data-review]');
        if (!choice) return;

        const later = choice.dataset.review === 'later';
        review.hidden = true;
        note.querySelector('span').textContent = later ? 'No problem. We\u2019ll ask again in a couple of weeks.' : 'Thank you! It means a lot to a small team.';
        note.hidden = false;

        fetch(wpreplaiAdmin.ajax_url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'wpreplai_review', nonce: wpreplaiAdmin.nonce, choice: later ? 'later' : 'done' }),
        });
    });

    note.querySelector('button').addEventListener('click', () => { note.hidden = true; });
})();

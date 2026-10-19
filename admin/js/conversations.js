(function () {
    'use strict';

    const ajaxUrl = wpreplaiAdmin.ajax_url;
    const nonce   = wpreplaiAdmin.nonce;

    function post(action, data) {
        const body = new URLSearchParams({ action, nonce });
        Object.keys(data).forEach(key => {
            [].concat(data[key]).forEach(value => body.append(Array.isArray(data[key]) ? key + '[]' : key, value));
        });

        return fetch(ajaxUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body,
        }).then(r => r.json());
    }

    // ── List: date range applies right away ──
    const range = document.getElementById('conv-range');
    if (range) range.addEventListener('change', () => range.form.submit());

    // ── List: selection and bulk delete ──
    const bar = document.getElementById('wpreplai-selection');
    if (bar) {
        const all     = document.getElementById('wpreplai-select-all');
        const text    = document.getElementById('wpreplai-selection-text');
        const boxes   = () => Array.from(document.querySelectorAll('.wpreplai-select'));
        const checked = () => boxes().filter(b => b.checked);

        function update() {
            const n = checked().length;
            bar.hidden = n === 0;
            text.textContent = n === 1 ? '1 conversation selected' : n + ' conversations selected';
            all.checked = n > 0 && n === boxes().length;
            boxes().forEach(b => b.closest('.wpreplai-conv-row').classList.toggle('is-selected', b.checked));
        }

        all.addEventListener('change', () => {
            boxes().forEach(b => { b.checked = all.checked; });
            update();
        });

        document.addEventListener('change', e => {
            if (e.target.classList.contains('wpreplai-select')) update();
        });

        document.getElementById('wpreplai-selection-cancel').addEventListener('click', () => {
            boxes().forEach(b => { b.checked = false; });
            update();
        });

        document.getElementById('wpreplai-selection-delete').addEventListener('click', function () {
            const ids = checked().map(b => b.value);
            if (!confirm(`Delete ${ids.length === 1 ? 'this conversation' : ids.length + ' conversations'}? This cannot be undone.`)) return;

            const btn = this;
            wpreplaiBusy(btn, true);
            post('wpreplai_delete_conversations', { sessions: ids })
                .then(data => {
                    if (data.success) window.location.reload();
                    else wpreplaiBusy(btn, false);
                })
                .catch(() => wpreplaiBusy(btn, false));
        });
    }

    // ── Detail: delete ──
    const del = document.getElementById('wpreplai-delete-conversation');
    if (del) {
        del.addEventListener('click', function () {
            if (!confirm('Delete this conversation? This cannot be undone.')) return;

            wpreplaiBusy(this, true);
            post('wpreplai_delete_conversations', { sessions: [this.dataset.session] })
                .then(data => {
                    if (data.success) window.location.href = this.dataset.redirect;
                    else wpreplaiBusy(this, false);
                })
                .catch(() => wpreplaiBusy(this, false));
        });
    }

    // ── Detail: change the status ──
    const statusMenu = document.getElementById('wpreplai-status-menu');
    if (statusMenu) {
        const toggle  = document.getElementById('wpreplai-status-toggle');
        const options = statusMenu.querySelector('.wpreplai-status-options');
        const saved   = document.getElementById('wpreplai-status-saved');
        const classes = { open: 'is-open', handed: 'is-handed', resolved: 'is-resolved' };

        const setOpen = open => {
            options.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) (options.querySelector('[aria-selected="true"]') || options.querySelector('[role="option"]')).focus();
        };

        toggle.addEventListener('click', () => {
            saved.hidden = true;
            setOpen(options.hidden);
        });

        document.addEventListener('click', e => { if (!statusMenu.contains(e.target)) setOpen(false); });
        statusMenu.addEventListener('keydown', e => {
            if (e.key === 'Escape') { setOpen(false); toggle.focus(); }
        });

        options.querySelectorAll('[role="option"]').forEach(option => {
            option.addEventListener('click', function () {
                const status = this.dataset.status;
                const label  = this.dataset.label;
                setOpen(false);
                toggle.focus();

                post('wpreplai_set_conversation_status', { session: statusMenu.dataset.session, status }).then(data => {
                    if (!data.success) return;

                    options.querySelectorAll('[role="option"]').forEach(o => o.setAttribute('aria-selected', o === this ? 'true' : 'false'));
                    toggle.querySelector('.wpreplai-status-dot').className = 'wpreplai-status-dot is-' + status;
                    document.getElementById('wpreplai-status-label').textContent = label;

                    const badge = document.getElementById('wpreplai-status-badge');
                    badge.className = 'wpreplai-status ' + classes[status];
                    badge.textContent = label;

                    document.getElementById('wpreplai-status-detail').textContent = label + ' · set by you';
                    saved.hidden = false;
                });
            });
        });
    }

    // ── Detail: write the AI summary when it's missing or out of date ──
    const summary = document.getElementById('wpreplai-summary');
    if (summary && summary.dataset.session) {
        post('wpreplai_summarize_conversation', { session: summary.dataset.session })
            .then(data => {
                summary.textContent = data.success ? data.data.summary : (data.data && data.data.message) || "Couldn't write a summary right now.";
            })
            .catch(() => { summary.textContent = "Couldn't write a summary right now."; });
    }
})();

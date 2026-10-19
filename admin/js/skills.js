(function () {
    'use strict';

    const ajaxUrl = wpreplaiAdmin.ajax_url;
    const nonce   = wpreplaiAdmin.nonce;

    function post(action, data) {
        return fetch(ajaxUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(Object.assign({ action, nonce }, data)),
        }).then(r => r.json());
    }

    function flip(btn) {
        const on = btn.getAttribute('aria-checked') !== 'true';
        btn.setAttribute('aria-checked', on ? 'true' : 'false');
        return on;
    }

    // ── List: on/off switches ──
    const activeText = document.getElementById('wpreplai-skills-active');

    document.querySelectorAll('.wpreplai-skill-switch').forEach(btn => {
        btn.addEventListener('click', function () {
            const on = flip(btn);
            btn.closest('.wpreplai-skill-row').classList.toggle('is-off', !on);

            const active = document.querySelectorAll('.wpreplai-skill-switch[aria-checked="true"]').length;
            activeText.textContent = active + ' of ' + activeText.dataset.total + ' active';

            post('wpreplai_toggle_skill', { skill: btn.dataset.skill, enabled: on ? '1' : '0' });
        });
    });

    // ── List: template search and categories ──
    const templates = document.getElementById('wpreplai-templates');
    if (templates) {
        const search = document.getElementById('tpl-search');
        const pills  = document.querySelectorAll('.wpreplai-pill');
        const empty  = document.getElementById('wpreplai-templates-empty');
        let cat = 'All';

        function filter() {
            const q = search.value.trim().toLowerCase();
            let shown = 0;

            templates.querySelectorAll('.wpreplai-template').forEach(t => {
                const match = (cat === 'All' || t.dataset.cat === cat) && (!q || t.dataset.text.includes(q));
                t.hidden = !match;
                if (match) shown++;
            });

            empty.hidden = shown > 0;
        }

        search.addEventListener('input', filter);
        pills.forEach(pill => {
            pill.addEventListener('click', function () {
                cat = this.dataset.cat;
                pills.forEach(p => p.setAttribute('aria-pressed', p === this ? 'true' : 'false'));
                filter();
            });
        });
    }

    // ── Editor ──
    const form = document.getElementById('wpreplai-skill-form');
    if (!form) return;

    const label     = document.getElementById('skill-label');
    const slug      = document.getElementById('skill-slug');
    const slugHelp  = document.getElementById('skill-slug-help');
    const nameError = document.getElementById('skill-name-error');
    const body      = document.getElementById('skill-body');
    const preview   = document.getElementById('skill-preview');
    const toolbar   = form.querySelector('.wpreplai-md-toolbar');
    const active    = document.getElementById('skill-active');
    const saveBtn   = document.getElementById('wpreplai-skill-save');
    const saved     = document.getElementById('wpreplai-skill-saved');

    function toSlug(text) {
        return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }

    label.addEventListener('input', function () {
        slug.textContent = toSlug(this.value);
        slugHelp.hidden = !slug.textContent;
        nameError.hidden = true;
    });

    form.addEventListener('input', () => { if (saved) saved.hidden = true; });

    // Write / Preview
    form.querySelectorAll('[data-mode]').forEach(tab => {
        tab.addEventListener('click', function () {
            const isPreview = this.dataset.mode === 'preview';

            form.querySelectorAll('[data-mode]').forEach(t => {
                t.classList.toggle('is-active', t === this);
                t.setAttribute('aria-selected', t === this ? 'true' : 'false');
            });

            body.hidden = isPreview;
            preview.hidden = !isPreview;
            if (toolbar) toolbar.hidden = isPreview;

            if (isPreview) {
                preview.textContent = 'Loading preview...';
                post('wpreplai_preview_skill', { body: body.value })
                    .then(data => { preview.innerHTML = data.success && body.value.trim() ? data.data.html : '<p>Nothing to preview yet.</p>'; });
            }
        });
    });

    // Markdown toolbar: wrap the selection or insert at the cursor
    if (toolbar) {
        const formats = {
            heading: sel => ['## ', sel || 'Heading', ''],
            bold:    sel => ['**', sel || 'bold text', '**'],
            italic:  sel => ['_', sel || 'italic text', '_'],
            list:    sel => ['- ', sel ? sel.split('\n').join('\n- ') : 'List item', ''],
            link:    sel => ['[', sel || 'link text', '](https://)'],
        };

        toolbar.querySelectorAll('[data-md]').forEach(btn => {
            btn.addEventListener('click', function () {
                const start = body.selectionStart;
                const end   = body.selectionEnd;
                const [before, text, after] = formats[this.dataset.md](body.value.slice(start, end));
                const lineStart = ['heading', 'list'].includes(this.dataset.md) && start > 0 && body.value[start - 1] !== '\n' ? '\n' : '';

                body.setRangeText(lineStart + before + text + after, start, end, 'end');
                body.focus();
                body.setSelectionRange(start + lineStart.length + before.length, start + lineStart.length + before.length + text.length);
                if (saved) saved.hidden = true;
            });
        });
    }

    // Active switch: applies right away for saved skills, with the save for new ones
    active.addEventListener('click', function () {
        const on   = flip(active);
        const text = document.getElementById('skill-active-text');
        text.textContent = on ? text.dataset.on : text.dataset.off;

        if (active.dataset.skill) {
            post('wpreplai_toggle_skill', { skill: active.dataset.skill, enabled: on ? '1' : '0' });
        }
    });

    // Save
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!saveBtn) return;

        if (!label.value.trim()) {
            nameError.textContent = 'Give the skill a name.';
            nameError.hidden = false;
            label.focus();
            return;
        }

        wpreplaiBusy(saveBtn, true);

        post('wpreplai_save_skill', {
            label:         label.value,
            original_name: form.elements.original_name.value,
            description:   form.elements.description.value,
            body:          body.value,
            enabled:       active.getAttribute('aria-checked') === 'true' ? '1' : '0',
        })
        .then(data => {
            if (data.success && data.data.redirect) {
                window.location.href = data.data.redirect;
                return new Promise(() => {}); // keep loading until the new page opens
            }
            if (data.success) {
                saved.hidden = false;
                return;
            }
            if (data.data && data.data.field === 'name') {
                nameError.textContent = data.data.message;
                nameError.hidden = false;
                label.focus();
            } else {
                alert((data.data && data.data.message) || 'Failed to save skill.');
            }
        })
        .catch(() => alert('Something went wrong. Please try again.'))
        .finally(() => wpreplaiBusy(saveBtn, false));
    });

    // Delete
    const del = document.getElementById('wpreplai-skill-delete');
    if (del) {
        del.addEventListener('click', function () {
            if (!confirm('Delete this skill? This cannot be undone.')) return;

            wpreplaiBusy(del, true);
            post('wpreplai_delete_skill', { skill: del.dataset.skill })
                .then(data => {
                    if (data.success) {
                        window.location.href = data.data.redirect;
                        return;
                    }
                    wpreplaiBusy(del, false);
                    alert((data.data && data.data.message) || 'Failed to delete skill.');
                })
                .catch(() => {
                    wpreplaiBusy(del, false);
                    alert('Something went wrong. Please try again.');
                });
        });
    }
})();

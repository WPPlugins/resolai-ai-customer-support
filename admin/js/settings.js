(function () {
    'use strict';

    const form = document.getElementById('wpreplai-settings-form');
    if (!form) return;

    const saveBtn = document.getElementById('wpreplai-settings-save');
    const saved   = document.getElementById('wpreplai-settings-saved');
    const tabs    = document.querySelectorAll('[data-tab]');
    const panels  = form.querySelectorAll('[data-panel]');

    // ── Tabs, linkable as #agent, #widget, ... ──
    function showTab(name) {
        if (!form.querySelector(`[data-panel="${name}"]`)) name = 'agent';

        panels.forEach(p => { p.hidden = p.dataset.panel !== name; });
        tabs.forEach(t => {
            if (t.dataset.tab === name) t.setAttribute('aria-current', 'page');
            else t.removeAttribute('aria-current');
        });
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', function (e) {
            e.preventDefault();
            history.replaceState(null, '', '#' + this.dataset.tab);
            showTab(this.dataset.tab);
        });
    });

    showTab(window.location.hash.slice(1));
    window.addEventListener('hashchange', () => showTab(window.location.hash.slice(1)));

    // ── Fields that only apply when a switch is on ──
    form.querySelectorAll('[data-show-when]').forEach(block => {
        const toggle = document.getElementById(block.dataset.showWhen);
        const sync   = () => { block.hidden = !toggle.checked; };
        toggle.addEventListener('change', sync);
        sync();
    });

    // ── Widget preview ──
    const preview = {
        's-welcome-on': on => { document.getElementById('pv-welcome').hidden = !on; },
        's-bubble-on':  on => { document.getElementById('pv-bubble').hidden = !on; },
        's-powered':    on => { document.getElementById('pv-powered').hidden = !on; },
    };
    Object.keys(preview).forEach(id => {
        const toggle = document.getElementById(id);
        if (toggle) toggle.addEventListener('change', function () { preview[id](this.checked); });
    });

    const mirror = { 's-welcome': 'pv-welcome-text', 's-bubble': 'pv-bubble', 's-ph': 'pv-placeholder' };
    Object.keys(mirror).forEach(id => {
        document.getElementById(id).addEventListener('input', function () {
            document.getElementById(mirror[id]).textContent = this.value;
        });
    });

    // ── Import ──
    const importBtn     = document.getElementById('wpreplai-import');
    const importMessage = document.getElementById('wpreplai-import-message');
    const showImport    = text => { importMessage.textContent = text; importMessage.hidden = false; };

    // The page reloads after an import, so the form shows the new settings
    const imported = sessionStorage.getItem('wpreplaiImported');
    if (imported) {
        sessionStorage.removeItem('wpreplaiImported');
        showImport(imported);
    }

    importBtn.addEventListener('click', async function () {
        const file = document.getElementById('wpreplai-import-file').files[0];
        if (!file) return showImport('Choose an export file first.');
        if (!confirm('Replace the settings on this site with the ones from this file? Skills with the same name are replaced too. This can\'t be undone.')) return;

        wpreplaiBusy(importBtn, true);
        try {
            const body = new FormData();
            body.append('action', 'wpreplai_import');
            body.append('nonce', wpreplaiAdmin.nonce);
            body.append('file', await file.text());

            const data = await (await fetch(wpreplaiAdmin.ajax_url, { method: 'POST', body })).json();
            if (data.success) {
                sessionStorage.setItem('wpreplaiImported', data.data.message);
                window.location.reload();
                return;
            }
            showImport((data.data && data.data.message) || 'The import failed.');
        } catch (e) {
            showImport('Something went wrong. Please try again.');
        }
        wpreplaiBusy(importBtn, false);
    });

    // ── Save ──
    form.addEventListener('input', () => { saved.hidden = true; });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        wpreplaiBusy(saveBtn, true);

        fetch(wpreplaiAdmin.ajax_url, { method: 'POST', body: new FormData(form) })
            .then(r => r.json())
            .then(data => {
                if (data.success) saved.hidden = false;
                else alert((data.data && data.data.message) || 'Failed to save settings.');
            })
            .catch(() => alert('Something went wrong. Please try again.'))
            .finally(() => wpreplaiBusy(saveBtn, false));
    });
})();

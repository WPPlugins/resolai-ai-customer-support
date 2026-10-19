(function () {
    'use strict';

    // ── Model pickers (AI model, Dictation model) ──
    // Another plugin can mark models it can't use: picker.unavailable = id => 'Reason' or '', then
    // dispatch 'wpreplai:refresh' on the picker (Pro: EU data region). The current model stays selectable.
    document.querySelectorAll('.wpreplai-picker').forEach(picker => {
        const models  = (window.wpreplaiModels && wpreplaiModels[picker.dataset.kind]) || [];
        const field   = picker.querySelector('input[type="hidden"]');
        const trigger = picker.querySelector('.wpreplai-picker-trigger');
        const pop     = picker.querySelector('.wpreplai-picker-pop');
        const search  = picker.querySelector('.wpreplai-picker-search');
        const list    = picker.querySelector('.wpreplai-picker-list');
        const freeBox = picker.querySelector('.wpreplai-picker-free');
        let filter    = 'all';

        const el = (tag, cls, text) => {
            const node = document.createElement(tag);
            if (cls) node.className = cls;
            if (text) node.textContent = text;
            return node;
        };

        const find = id => models.find(m => m.id === id) || { id: id, name: id, meta: '', price: '', rec: false, free: /:free$/.test(id) };

        // Name with its tags, then the slug and a detail line
        function describe(m, withPrice) {
            const wrap = el('span', 'wpreplai-picker-text');
            const name = el('span', 'wpreplai-picker-name', m.name);
            if (m.free) name.appendChild(el('span', 'wpreplai-picker-tag is-free', 'FREE'));
            if (withPrice && m.rec) name.appendChild(el('span', 'wpreplai-picker-tag', 'Recommended'));
            const sub = el('span', 'wpreplai-picker-sub');
            sub.appendChild(el('code', '', m.id));
            const detail = withPrice ? (m.free ? 'Free' : m.price + (m.price && picker.dataset.kind === 'chat' ? ' per 1M tokens' : '')) : m.meta;
            if (detail) sub.appendChild(document.createTextNode(' · ' + detail));
            wrap.append(name, sub);
            return wrap;
        }

        function drawCurrent() {
            const m = find(field.value);
            const current = trigger.querySelector('.wpreplai-picker-current');
            current.replaceChildren(describe(m, true));
            freeBox.hidden = !m.free;
        }

        function row(m) {
            const reason   = picker.unavailable ? picker.unavailable(m.id) : '';
            const selected = m.id === field.value;
            const button   = el('button', 'wpreplai-picker-row');
            button.type = 'button';
            button.dataset.id = m.id;
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            button.disabled = !!reason && !selected;
            button.append(describe(m, false), el('span', 'wpreplai-picker-price', reason || m.price), el('span', 'wpreplai-picker-check', '✓'));
            return button;
        }

        function drawList() {
            const q     = search.value.trim().toLowerCase();
            const match = models.filter(m => (!q || (m.name + ' ' + m.id).toLowerCase().indexOf(q) !== -1)
                && (filter === 'all' || (filter === 'rec' && m.rec) || (filter === 'free' && m.free)));
            const groups = [];

            if (!q && filter === 'all') {
                groups.push(['RECOMMENDED', match.filter(m => m.rec)]);
                groups.push(['MORE COMPATIBLE MODELS', match.filter(m => !m.rec)]);
            } else {
                groups.push([(q ? 'RESULTS' : filter === 'free' ? 'FREE MODELS' : 'RECOMMENDED') + ' · ' + match.length, match]);
            }

            list.replaceChildren();
            groups.forEach(([title, rows]) => {
                if (!rows.length) return;
                list.appendChild(el('div', 'wpreplai-picker-group', title));
                rows.forEach(m => list.appendChild(row(m)));
            });
            if (!match.length) {
                list.appendChild(el('div', 'wpreplai-picker-empty', filter === 'free' && !q ? 'No free models right now.' : 'No compatible models match your search.'));
            }
        }

        function open(on) {
            pop.hidden = !on;
            trigger.setAttribute('aria-expanded', on ? 'true' : 'false');
            if (on) {
                drawList();
                search.focus();
                const current = list.querySelector('[aria-pressed="true"]');
                if (current) current.scrollIntoView({ block: 'nearest' });
            }
        }

        trigger.addEventListener('click', () => open(pop.hidden));

        search.addEventListener('input', drawList);
        search.addEventListener('keydown', e => {
            if (e.key === 'Enter') e.preventDefault(); // Never submit the form from the search box
        });

        picker.querySelectorAll('[data-filter]').forEach(button => {
            button.addEventListener('click', () => {
                filter = button.dataset.filter;
                picker.querySelectorAll('[data-filter]').forEach(b => b.setAttribute('aria-pressed', b === button ? 'true' : 'false'));
                drawList();
            });
        });

        list.addEventListener('click', e => {
            const button = e.target.closest('.wpreplai-picker-row');
            if (!button || button.disabled) return;
            field.value = button.dataset.id;
            field.dispatchEvent(new Event('change', { bubbles: true }));
            if (picker.closest('form')) picker.closest('form').dispatchEvent(new Event('input')); // Unsaved changes
            drawCurrent();
            open(false);
            trigger.focus();
        });

        picker.addEventListener('keydown', e => {
            if (e.key === 'Escape' && !pop.hidden) {
                open(false);
                trigger.focus();
            }
        });
        document.addEventListener('click', e => {
            if (!pop.hidden && !picker.contains(e.target)) open(false);
        });

        picker.addEventListener('wpreplai:refresh', () => {
            drawCurrent();
            if (!pop.hidden) drawList();
        });

        drawCurrent();
    });
})();

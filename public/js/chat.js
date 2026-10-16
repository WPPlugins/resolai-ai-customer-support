(function () {
    'use strict';

    const root = document.getElementById('wpreplai-root');
    if (!root) return;

    const ajaxUrl   = wpreplaiChat.ajax_url;
    const nonce     = wpreplaiChat.nonce;
    const t         = wpreplaiChat.texts;
    const agentName = wpreplaiChat.agent_name;

    const panel     = document.getElementById('wpreplai-widget');
    const launcher  = document.getElementById('wpreplai-launcher');
    const badge     = document.getElementById('wpreplai-badge');
    const greeting  = document.getElementById('wpreplai-greeting');
    const messages  = document.getElementById('wpreplai-messages');
    const welcome   = document.getElementById('wpreplai-welcome');
    const form      = document.getElementById('wpreplai-form');
    const input     = document.getElementById('wpreplai-input');
    const sendBtn   = document.getElementById('wpreplai-send');
    const consent   = document.getElementById('wpreplai-consent');
    const listEl    = document.getElementById('wpreplai-list');
    const pastEl    = document.getElementById('wpreplai-past');
    const avatarTpl = document.getElementById('wpreplai-agent-avatar');
    const isTouch   = window.matchMedia('(pointer: coarse)').matches;
    const store     = { get: storeGet, set: storeSet };

    let sessionId     = store.get('wpreplai_session') || newId();
    let historyLoaded = false;
    let waiting       = false;
    let hasMessages   = false;
    let consentGiven  = !consent || store.get('wpreplai_consent_given') === '1';

    store.set('wpreplai_session', sessionId);

    // ── Storage (can be blocked in private windows) ──
    function storeGet(key) { try { return localStorage.getItem(key); } catch (e) { return null; } }
    function storeSet(key, value) { try { localStorage.setItem(key, value); } catch (e) {} }

    // Past chats live in this browser: [{ id, title, date, handed, last }], newest first
    function getSessions() {
        try { return JSON.parse(store.get('wpreplai_sessions') || '[]'); } catch (e) { return []; }
    }

    function saveSession(update) {
        const list  = getSessions();
        const index = list.findIndex(s => s.id === sessionId);
        const entry = Object.assign(index > -1 ? list[index] : { id: sessionId, date: Date.now() }, update);
        if (index > -1) list.splice(index, 1);
        list.unshift(entry);
        store.set('wpreplai_sessions', JSON.stringify(list.slice(0, 20)));
    }

    function newId() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
            const r = Math.random() * 16 | 0;
            return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
        });
    }

    function post(action, data) {
        return fetch(ajaxUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(Object.assign({ action, nonce }, data)),
        }).then(r => r.json());
    }

    // ── Open and close ──
    function setOpen(open) {
        panel.hidden = !open;
        root.classList.toggle('is-open', open);
        launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
        launcher.setAttribute('aria-label', open ? t.minimize : t.open);

        if (open) {
            hideGreeting();
            if (!historyLoaded) {
                historyLoaded = true;
                loadHistory();
            }
            showView('chat');
        } else {
            launcher.focus();
        }
    }

    launcher.addEventListener('click', () => setOpen(panel.hidden));
    root.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) setOpen(false); });

    // ── Greeting card ──
    if (greeting && store.get('wpreplai_greeting_dismissed') !== '1') {
        greeting.hidden = false;
        badge.hidden = false;
    }

    function hideGreeting() {
        if (greeting) greeting.hidden = true;
        badge.hidden = true;
    }

    if (greeting) {
        document.getElementById('wpreplai-greeting-close').addEventListener('click', () => {
            hideGreeting();
            store.set('wpreplai_greeting_dismissed', '1');
        });
    }

    // ── Buttons with data-action, in every view ──
    root.addEventListener('click', e => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;

        switch (btn.dataset.action) {
            case 'open':    setOpen(true); store.set('wpreplai_greeting_dismissed', '1'); break;
            case 'close':   setOpen(false); break;
            case 'chat':    showView('chat'); break;
            case 'list':
            case 'history': showList(); break;
            case 'new':     showWrapUp(); break;
            case 'start':   startNewChat(); break;
        }
    });

    function showView(name) {
        panel.querySelectorAll('[data-view]').forEach(v => { v.hidden = v.dataset.view !== name; });
        if (name === 'chat') {
            updateHeader();
            if (!isTouch && consentGiven) input.focus();
        }
    }

    function updateHeader() {
        const head = panel.querySelector('[data-view="chat"] .wr-head');
        const past = getSessions().filter(s => s.id !== sessionId).length > 0;
        head.querySelector('[data-action="list"]').hidden = !hasMessages;
        head.querySelector('[data-action="new"]').hidden = !hasMessages;
        head.querySelector('[data-action="history"]').hidden = hasMessages || !past;
    }

    // ── Consent ──
    function setConsent(given) {
        consentGiven = given;
        if (consent) consent.hidden = given;
        input.disabled = !given;
        updateSend();
    }

    if (consent) {
        setConsent(consentGiven);
        document.getElementById('wpreplai-consent-agree').addEventListener('click', () => {
            store.set('wpreplai_consent_given', '1');
            setConsent(true);
            input.focus();
        });
    }

    // ── Messages ──
    function scrollDown(el) { el.scrollTop = el.scrollHeight; }

    function addUser(list, text) {
        const div = document.createElement('div');
        div.className = 'wr-msg-user';
        div.textContent = text;
        list.appendChild(div);
        scrollDown(list);
    }

    // html is sanitized server side (Parsedown safe mode); text is set as plain text
    function addAgent(list, content, opts) {
        opts = opts || {};
        const row = document.createElement('div');
        row.className = 'wr-msg-agent';
        row.appendChild(avatarTpl.content.cloneNode(true));

        const bubble = document.createElement('div');
        bubble.className = 'wr-bubble' + (opts.className ? ' ' + opts.className : '');
        if (opts.text) bubble.textContent = content;
        else bubble.innerHTML = content;

        row.appendChild(bubble);
        list.appendChild(row);
        scrollDown(list);
        return row;
    }

    function addTyping() {
        const row = addAgent(messages, '<span></span><span></span><span></span>', { className: 'wr-typing' });
        row.querySelector('.wr-typing').setAttribute('aria-label', t.typing);
        return row;
    }

    function addHandoffCard() {
        const card = document.createElement('div');
        card.className = 'wr-card';
        card.innerHTML =
            '<div class="wr-card-head">' +
                '<span class="wr-card-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg></span>' +
                '<div><strong></strong><span></span></div>' +
            '</div>' +
            '<span class="wr-success" role="status"></span>' +
            '<span class="wr-card-note"></span>';
        card.querySelector('strong').textContent = t.handoff_title;
        card.querySelector('.wr-card-head span:not(.wr-card-icon)').textContent = t.handoff_time;
        card.querySelector('.wr-success').textContent = t.handoff_sent;
        card.querySelector('.wr-card-note').textContent = t.handoff_note;
        messages.appendChild(card);
        scrollDown(messages);
    }

    function plainText(html) {
        const div = document.createElement('div');
        div.innerHTML = html;
        return (div.textContent || '').trim();
    }

    function markHasMessages() {
        if (welcome.parentNode) welcome.remove();
        hasMessages = true;
        updateHeader();
    }

    function loadHistory() {
        post('wpreplai_get_history', { session_id: sessionId }).then(data => {
            if (!data.success || !data.data.history.length) return;
            markHasMessages();
            data.data.history.forEach(msg => {
                if (msg.role === 'assistant') addAgent(messages, msg.content);
                else addUser(messages, msg.content);
            });
        });
    }

    // ── Sending ──
    function updateSend() {
        sendBtn.disabled = waiting || !consentGiven || !input.value.trim();
    }

    function resizeInput() {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 120) + 'px';
    }

    input.addEventListener('input', () => { resizeInput(); updateSend(); });

    input.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey && !isTouch) {
            e.preventDefault();
            send(input.value);
        }
    });

    form.addEventListener('submit', e => {
        e.preventDefault();
        send(input.value);
    });

    messages.addEventListener('click', e => {
        const quick = e.target.closest('[data-question]');
        if (quick) send(quick.dataset.question);
    });

    function send(raw) {
        const text = (raw || '').trim();
        if (!text || waiting || !consentGiven) return;

        // An email step (Pro plugin) has to be completed first
        const gate = document.getElementById('wpreplai-email-gate');
        if (gate && !gate.hidden) {
            const email = gate.querySelector('input');
            if (email) email.focus();
            return;
        }

        if (!hasMessages) saveSession({ title: text.slice(0, 80) });
        markHasMessages();
        addUser(messages, text);

        input.value = '';
        resizeInput();
        waiting = true;
        updateSend();

        const typing = addTyping();

        post('wpreplai_chat', { session_id: sessionId, message: text, page: window.location.pathname, visitor_email: store.get('wpreplai_visitor_email') || '' })
            .then(data => {
                typing.remove();
                if (data.success && data.data.message) {
                    addAgent(messages, data.data.message);
                    saveSession({ last: plainText(data.data.message).slice(0, 120) });
                    if (data.data.handed_off) {
                        addHandoffCard();
                        saveSession({ handed: true });
                    }
                } else {
                    addAgent(messages, (data.data && data.data.message) || t.error, { text: true, className: 'is-error' });
                }
            })
            .catch(() => {
                typing.remove();
                addAgent(messages, t.offline, { text: true, className: 'is-error' });
            })
            .finally(() => {
                waiting = false;
                updateSend();
                if (!isTouch) input.focus();
            });
    }

    // ── Wrap up: rate the chat, then start a new one ──
    function showWrapUp() {
        if (messages.querySelector('.wr-rate')) {
            scrollDown(messages);
            return;
        }

        const divider = document.createElement('div');
        divider.className = 'wr-divider';
        divider.textContent = t.resolved;

        const rate = document.createElement('div');
        rate.className = 'wr-rate';
        rate.innerHTML =
            '<span class="wr-rate-title"></span>' +
            '<div class="wr-stars" role="group" aria-label="Rate this chat">' +
                [1, 2, 3, 4, 5].map(n =>
                    '<button type="button" class="wr-star" data-rating="' + n + '" aria-label="' + n + (n === 1 ? ' star' : ' stars') + '">' +
                    '<svg width="34" height="34" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.8l2.6 5.5 6 .8c.6.1.9.9.4 1.3l-4.4 4.2 1.1 6c.1.6-.5 1.1-1.1.8L12 18.6l-5.4 2.8c-.6.3-1.2-.2-1.1-.8l1.1-6-4.4-4.2c-.5-.4-.2-1.2.4-1.3l6-.8z"/></svg></button>'
                ).join('') +
            '</div>' +
            '<span class="wr-rate-thanks" role="status"></span>';
        rate.querySelector('.wr-rate-title').textContent = t.rate_ask;
        rate.querySelector('.wr-rate-thanks').textContent = t.rate_hint;

        const start = document.createElement('button');
        start.type = 'button';
        start.className = 'wr-btn-pill';
        start.dataset.action = 'start';
        start.textContent = t.start;

        // Stars preview on hover and keep the chosen rating once clicked
        const stars = rate.querySelectorAll('.wr-star');
        let rated = 0;
        const light = n => stars.forEach(s => {
            s.classList.toggle('is-on', +s.dataset.rating <= n);
            s.setAttribute('aria-pressed', +s.dataset.rating === rated ? 'true' : 'false');
        });

        stars.forEach(star => {
            star.addEventListener('mouseenter', () => light(+star.dataset.rating));
            star.addEventListener('mouseleave', () => light(rated));
            star.addEventListener('click', () => {
                rated = +star.dataset.rating;
                light(rated);
                post('wpreplai_rate', { session_id: sessionId, rating: rated });
                rate.querySelector('.wr-rate-thanks').textContent = t.rate_thanks;
                scrollDown(messages);
            });
        });

        messages.append(divider, rate, start);
        scrollDown(messages);
    }

    function startNewChat() {
        post('wpreplai_new_chat', { session_id: sessionId })
            .then(data => { sessionId = data.success && data.data.session_id ? data.data.session_id : newId(); })
            .catch(() => { sessionId = newId(); })
            .finally(() => {
                store.set('wpreplai_session', sessionId);
                messages.innerHTML = '';
                messages.appendChild(welcome);
                hasMessages = false;
                showView('chat');
            });
    }

    // ── Your conversations ──
    function showList() {
        const sessions = getSessions();
        const current  = sessions.find(s => s.id === sessionId);
        const earlier  = sessions.filter(s => s.id !== sessionId);
        listEl.innerHTML = '';

        if (current && hasMessages) {
            const group = el('div', 'wr-list-group');
            group.appendChild(el('span', 'wr-label', t.current));

            const btn = el('button', 'wr-current');
            btn.type = 'button';
            btn.dataset.action = 'chat';
            btn.appendChild(avatarTpl.content.cloneNode(true));

            const text = el('span', 'wr-list-text');
            const row  = el('span', 'wr-list-row');
            row.append(el('span', 'wr-list-title', current.title || t.current), el('span', 'wr-active', t.active));
            text.append(row, el('span', 'wr-list-meta', current.last ? agentName + ': ' + current.last : t.waiting));
            btn.appendChild(text);

            group.appendChild(btn);
            listEl.appendChild(group);
        }

        const group = el('div', 'wr-list-group');
        group.appendChild(el('span', 'wr-label', t.earlier));

        earlier.forEach(s => {
            const btn = el('button', 'wr-past-btn');
            btn.type = 'button';
            const text = el('span', 'wr-list-text');
            text.append(el('span', 'wr-list-title', s.title || t.list_title), el('span', 'wr-list-meta', shortDate(s.date) + ' · ' + (s.handed ? t.tag_sent : t.tag_resolved)));
            btn.appendChild(text);
            btn.insertAdjacentHTML('beforeend', '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>');
            btn.addEventListener('click', () => showPast(s));
            group.appendChild(btn);
        });

        if (!earlier.length) group.appendChild(el('p', 'wr-empty', t.none));
        listEl.appendChild(group);

        showView('list');
    }

    function showPast(session) {
        document.getElementById('wpreplai-past-title').textContent = session.title || t.list_title;
        document.getElementById('wpreplai-past-date').textContent = longDate(session.date);
        pastEl.innerHTML = '';
        const loading = addAgent(pastEl, '<span></span><span></span><span></span>', { className: 'wr-typing' });
        showView('past');

        post('wpreplai_get_history', { session_id: session.id }).then(data => {
            loading.remove();
            const history = data.success ? data.data.history : [];
            history.forEach(msg => {
                if (msg.role === 'assistant') addAgent(pastEl, msg.content);
                else addUser(pastEl, msg.content);
            });
            if (!history.length) pastEl.appendChild(el('p', 'wr-empty', t.gone));
            else pastEl.appendChild(el('div', 'wr-divider', t.ended + ' · ' + shortDate(session.date)));
            pastEl.scrollTop = 0;
        });
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        node.className = className;
        if (text) node.textContent = text;
        return node;
    }

    function shortDate(ms) {
        return new Date(ms).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
    }

    function longDate(ms) {
        return new Date(ms).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
    }

    updateSend();
})();

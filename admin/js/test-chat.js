(function () {
    'use strict';

    // Test chat, used on the Go live screen and in the admin header drawer.
    // The thread lives in the browser, nothing is saved to Conversations.

    const ajaxUrl = wpreplaiTestChat.ajax_url;
    const nonce   = wpreplaiTestChat.nonce;

    // ── Drawer ──
    const drawer = document.getElementById('wpreplai-test-drawer');
    if (drawer) {
        let opener = null;

        function openDrawer(e) {
            opener = e.currentTarget;
            drawer.hidden = false;
            document.getElementById('ob-test-input').focus();
        }

        function closeDrawer() {
            drawer.hidden = true;
            if (opener) opener.focus();
        }

        document.querySelectorAll('[data-test-chat-open]').forEach(btn => btn.addEventListener('click', openDrawer));
        drawer.querySelectorAll('[data-test-chat-close]').forEach(btn => btn.addEventListener('click', closeDrawer));
        drawer.addEventListener('keydown', e => { if (e.key === 'Escape') closeDrawer(); });
    }

    // ── Upgrade dialog (free plan): buttons with data-upgrade-title open it ──
    const upgrade = document.getElementById('wpreplai-upgrade-dialog');
    if (upgrade) {
        let upgradeOpener = null;

        document.addEventListener('click', e => {
            const btn = e.target.closest('[data-upgrade-title]');
            if (!btn) return;
            upgradeOpener = btn;
            document.getElementById('wpreplai-upgrade-title').textContent = btn.dataset.upgradeTitle;
            document.getElementById('wpreplai-upgrade-text').textContent = btn.dataset.upgradeText || '';
            upgrade.hidden = false;
            upgrade.querySelector('.wpreplai-dialog-close').focus();
        });

        const closeUpgrade = () => {
            upgrade.hidden = true;
            if (upgradeOpener) upgradeOpener.focus();
        };
        upgrade.querySelectorAll('[data-upgrade-close]').forEach(btn => btn.addEventListener('click', closeUpgrade));
        upgrade.addEventListener('keydown', e => { if (e.key === 'Escape') closeUpgrade(); });
    }

    // ── Chat ──
    const testForm = document.getElementById('ob-test-form');
    if (testForm) initTestChat(testForm);

    function initTestChat(form) {
        const list     = document.getElementById('ob-test-messages');
        const input    = document.getElementById('ob-test-input');
        const sendBtn  = form.querySelector('.wpreplai-ob-send');
        const resetBtn = document.getElementById('ob-test-reset');
        const avatar   = list.querySelector('.wpreplai-ob-avatar').outerHTML;
        const greeting = list.dataset.greeting;
        let thread  = [];
        let waiting = false;

        function addAgentMessage(html, extraClass) {
            const row = document.createElement('div');
            row.className = 'wpreplai-ob-msg-row';
            row.innerHTML = avatar + '<div class="wpreplai-ob-msg ' + (extraClass || '') + '"></div>';
            row.lastChild.innerHTML = html;
            list.appendChild(row);
            list.scrollTop = list.scrollHeight;
            return row;
        }

        function addUserMessage(text) {
            const msg = document.createElement('div');
            msg.className = 'wpreplai-ob-msg wpreplai-ob-msg-user';
            msg.textContent = text;
            list.appendChild(msg);
            list.scrollTop = list.scrollHeight;
        }

        function updateSend() {
            sendBtn.disabled = waiting || !input.value.trim();
        }

        input.addEventListener('input', updateSend);

        resetBtn.addEventListener('click', function () {
            thread = [];
            list.innerHTML = '';
            const row = addAgentMessage('');
            row.lastChild.textContent = greeting;
            input.focus();
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const text = input.value.trim();
            if (!text || waiting) return;

            thread.push({ role: 'user', content: text });
            addUserMessage(text);
            input.value = '';
            waiting = true;
            updateSend();

            const typing = addAgentMessage('<span></span><span></span><span></span>', 'wpreplai-ob-typing');

            // Sent as thread[0][role], thread[0][content], ... so PHP reads it as a plain array
            const body = new URLSearchParams({ action: 'wpreplai_test_chat', nonce });
            thread.forEach((msg, i) => {
                body.append(`thread[${i}][role]`, msg.role);
                body.append(`thread[${i}][content]`, msg.content);
            });

            fetch(ajaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body,
            })
            .then(r => r.json())
            .then(data => {
                typing.remove();
                if (data.success) {
                    thread.push({ role: 'assistant', content: data.data.text });
                    addAgentMessage(data.data.message);
                } else {
                    thread.pop();
                    const row = addAgentMessage('', 'is-error');
                    row.lastChild.textContent = (data.data && data.data.message) || 'Something went wrong. Please try again.';
                }
            })
            .catch(() => {
                typing.remove();
                thread.pop();
                const row = addAgentMessage('', 'is-error');
                row.lastChild.textContent = 'Something went wrong. Please try again.';
            })
            .finally(() => {
                waiting = false;
                updateSend();
            });
        });
    }
})();

(function () {
    'use strict';

    // Avatar, brand color, API key check and live name preview.
    // Shared by the Agent onboarding screen and Settings: the page root has data-agent-fields.

    const ajaxUrl = wpreplaiAgentFields.ajax_url;
    const nonce   = wpreplaiAgentFields.nonce;

    const screen = document.querySelector('[data-agent-fields]');
    if (screen) init(screen);

    function init(screen) {
        const nameInput   = document.getElementById('ob-agent-name');
        const avatarUrl   = document.getElementById('ob-avatar-url');
        const uploadBtn   = document.getElementById('ob-avatar-upload');
        const uploadIcon  = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>';
        const styleRadios = screen.querySelectorAll('input[name="avatar_style"]');
        const hexInput    = document.getElementById('ob-brand-hex');
        const swatches    = screen.querySelectorAll('.wpreplai-ob-swatch');
        const keyInput    = document.getElementById('ob-api-key');
        const keyStatus   = document.getElementById('ob-key-status');
        let mediaFrame;

        function setPreviewAvatar(html) {
            screen.querySelectorAll('.wpreplai-ob-avatar-inner').forEach(el => { el.innerHTML = html; });
        }

        // Name (shown in the previews and the letter avatar)
        if (nameInput) nameInput.addEventListener('input', function () {
            const name = this.value.trim() || 'Your agent';
            screen.querySelectorAll('.wpreplai-ob-agent-name').forEach(el => { el.textContent = name; });
            screen.querySelectorAll('.wpreplai-glyph-initial').forEach(el => { el.textContent = name.charAt(0).toUpperCase(); });
        });

        // Avatar presets
        styleRadios.forEach(radio => {
            radio.addEventListener('change', function () {
                avatarUrl.value = '';
                uploadBtn.innerHTML = uploadIcon;
                uploadBtn.classList.remove('is-selected');
                setPreviewAvatar(this.nextElementSibling.querySelector('svg').outerHTML);
            });
        });

        // Avatar upload
        uploadBtn.addEventListener('click', function () {
            if (!mediaFrame) {
                mediaFrame = wp.media({
                    title: 'Choose avatar',
                    button: { text: 'Use this image' },
                    library: { type: 'image' },
                    multiple: false,
                });
                mediaFrame.on('select', function () {
                    const img = document.createElement('img');
                    img.src = mediaFrame.state().get('selection').first().toJSON().url;
                    img.alt = '';
                    avatarUrl.value = img.src;
                    styleRadios.forEach(r => { r.checked = false; });
                    uploadBtn.replaceChildren(img);
                    uploadBtn.classList.add('is-selected');
                    setPreviewAvatar(img.outerHTML);
                });
            }
            mediaFrame.open();
        });

        // Brand color
        function setColor(hex) {
            screen.style.setProperty('--brand', hex);
            swatches.forEach(s => {
                s.setAttribute('aria-pressed', s.dataset.color.toUpperCase() === hex.toUpperCase() ? 'true' : 'false');
            });
        }

        swatches.forEach(s => {
            s.addEventListener('click', function () {
                hexInput.value = this.dataset.color;
                setColor(this.dataset.color);
            });
        });

        hexInput.addEventListener('input', function () {
            let v = this.value.trim();
            if (v && v.charAt(0) !== '#') v = '#' + v;
            if (/^#[0-9a-fA-F]{6}$/.test(v)) setColor(v);
        });

        // API key check
        function verifyKey() {
            const key = keyInput.value.trim();
            keyInput.classList.remove('is-valid', 'is-invalid');
            if (!key) {
                keyStatus.hidden = true;
                return;
            }

            keyStatus.hidden = false;
            keyStatus.className = 'wpreplai-ob-key-status';
            keyStatus.textContent = 'Checking...';

            fetch(ajaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'wpreplai_verify_key', nonce, api_key: key }),
            })
            .then(r => r.json())
            .then(data => {
                if (keyInput.value.trim() !== key) return;
                keyStatus.className = 'wpreplai-ob-key-status ' + (data.success ? 'is-valid' : 'is-invalid');
                keyStatus.textContent = data.success ? 'Key verified' : 'Invalid key';
                keyInput.classList.add(data.success ? 'is-valid' : 'is-invalid');
            })
            .catch(() => { keyStatus.hidden = true; });
        }

        keyInput.addEventListener('change', verifyKey);
        if (keyInput.value.trim()) verifyKey();
    }
})();

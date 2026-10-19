(function () {
    'use strict';

    // ── Business screen: mirror the name into the intro preview ──
    const bizName    = document.getElementById('ob-business-name');
    const bizPreview = document.getElementById('ob-preview-name');
    if (bizName && bizPreview) {
        bizName.addEventListener('input', function () {
            bizPreview.textContent = this.value.trim() || 'your business';
        });
    }

    // ── Agent screen: instructions are required ──
    const roleInput = document.getElementById('ob-agent-role');
    if (roleInput) {
        const roleCount = document.getElementById('ob-role-count');
        const createBtn = document.getElementById('ob-create-agent');
        const createHint = document.getElementById('ob-create-hint');

        roleInput.addEventListener('input', function () {
            const empty = !this.value.trim();
            roleCount.textContent = this.value.length;
            createBtn.disabled = empty;
            createHint.hidden = !empty;
        });
    }
})();

(() => {
    'use strict';
    const destination = document.getElementById('menu-destination');
    const custom = document.getElementById('menu-custom-field');
    const url = document.getElementById('menu-custom-url');
    const draft = document.getElementById('menu-draft-note');
    const toggle = document.querySelector('#menu-editor input[role="switch"]');
    const status = document.getElementById('menu-status-text');
    if (!destination || !custom || !url) return;
    const sync = () => {
        const visible = destination.value === 'custom';
        custom.hidden = !visible;
        url.disabled = !visible;
        url.required = visible;
        if (draft) draft.hidden = destination.selectedOptions[0]?.dataset.draft !== '1';
    };
    destination.addEventListener('change', sync);
    sync();
    if (toggle && status) {
        const syncStatus = () => { status.textContent = toggle.checked ? 'Aktif' : 'Nonaktif'; };
        toggle.addEventListener('change', syncStatus);
        syncStatus();
    }
})();

(() => {
    'use strict';
    const destination = document.getElementById('menu-destination');
    const custom = document.getElementById('menu-custom-field');
    const url = document.getElementById('menu-custom-url');
    if (!destination || !custom || !url) return;
    const sync = () => {
        const visible = destination.value === 'custom';
        custom.hidden = !visible;
        url.disabled = !visible;
        url.required = visible;
    };
    destination.addEventListener('change', sync);
    sync();
})();

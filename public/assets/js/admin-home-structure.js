(() => {
    const modal = document.querySelector('#ws-create');
    if (modal?.showModal) {
        document.querySelector('[data-new-page]').addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            modal.showModal();
        });
        modal.querySelector('[data-cancel]').onclick = () => modal.close();
        if (location.hash === '#new-page') modal.showModal();
    }

    const form = document.querySelector('#home-structure');
    if (!form) return;
    const list = form.querySelector('#home-rows');
    const snapshot = () => JSON.stringify([...new FormData(form)]);
    const original = snapshot();
    const dirty = () => snapshot() !== original;
    const refresh = () => {
        for (const row of list.children) {
            if (row.dataset.key === 'home') continue;
            row.querySelector('[data-shift="-1"]').disabled = row.previousElementSibling === list.firstElementChild;
            row.querySelector('[data-shift="1"]').disabled = !row.nextElementSibling;
            const toggle = row.querySelector('.ws-toggle');
            toggle.querySelector('span').textContent = toggle.querySelector('input').checked ? 'Tampil' : 'Tersembunyi';
        }
        form.querySelector('[type=submit]').disabled = !dirty();
        form.querySelector('#ws-state').textContent = dirty() ? 'Perubahan belum disimpan' : '';
    };
    const warn = event => {
        if (dirty()) {
            event.preventDefault();
            event.returnValue = true;
        }
    };
    window.addEventListener('beforeunload', warn);
    form.addEventListener('submit', () => window.removeEventListener('beforeunload', warn));
    form.addEventListener('change', refresh);
    list.addEventListener('click', event => {
        const button = event.target.closest('[data-shift]');
        if (!button || button.disabled) return;
        const row = button.closest('.ws-row');
        const up = button.dataset.shift === '-1';
        list.insertBefore(row, up ? row.previousElementSibling : row.nextElementSibling.nextElementSibling);
        refresh();
        (button.disabled ? row.querySelector('[data-shift]:enabled') : button)?.focus();
    });
    let moving;
    list.addEventListener('dragstart', event => {
        if (!event.target.closest('.ws-grip[draggable=true]')) return event.preventDefault();
        moving = event.target.closest('.ws-row');
        event.dataTransfer.setData('text/plain', moving.dataset.key);
    });
    const clear = () => list.querySelector('[data-edge]')?.removeAttribute('data-edge');
    list.addEventListener('dragover', event => {
        clear();
        const row = event.target.closest('.ws-row');
        if (!moving || !row || row === moving || row === list.firstElementChild) return;
        event.preventDefault();
        const rect = row.getBoundingClientRect();
        row.dataset.edge = event.clientY < rect.top + rect.height / 2 ? 'before' : 'after';
    });
    list.addEventListener('drop', event => {
        const row = event.target.closest('[data-edge]');
        if (!moving || !row) return;
        event.preventDefault();
        list.insertBefore(moving, row.dataset.edge === 'before' ? row : row.nextElementSibling);
        clear();
        refresh();
    });
    list.addEventListener('dragend', () => { moving = null; clear(); });
    refresh();
})();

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

(() => {
    const table=document.querySelector('.menu-table');
    if (!table) return;
    let source;
    function clear() {
        table.querySelectorAll('.drop-before,.drop-after').forEach(row=>row.classList.remove('drop-before','drop-after'));
    }
    function target(e) {
        const row=e.target.closest('tr[data-menu-id]');
        return source && row && row!==source && row.dataset.pinned==='0' && row.dataset.parent===source.dataset.parent ? row : null;
    }
    table.addEventListener('dragstart',e=>{
        if (!e.target.closest('.menu-grip')) return;
        source=e.target.closest('tr');
        e.dataTransfer.setData('text/plain',source.dataset.menuId);
        e.dataTransfer.effectAllowed='move';
    });
    table.addEventListener('dragover',e=>{
        clear();
        const row=target(e);
        if (!row) return;
        e.preventDefault();
        row.classList.add(row.rowIndex<source.rowIndex?'drop-before':'drop-after');
    });
    table.addEventListener('dragend',()=>{clear();source=null;});
    table.addEventListener('drop',e=>{
        const row=target(e);
        if (!row) return;
        e.preventDefault();
        const form=source.querySelector('.menu-order-controls form');
        const input=form.elements.direction;
        input.name='target';
        input.value=row.dataset.menuId;
        form.submit();
    });
})();

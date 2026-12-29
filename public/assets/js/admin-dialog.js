(() => {
    'use strict';
    const dialog = document.getElementById('admin-confirm');
    const action = document.getElementById('confirm-action');
    const approved = new WeakSet();
    const warnings = new WeakMap();
    let resolveDecision;

    function ask({title, name='', detail='', warning='', label='Hapus', danger=true}) {
        if (resolveDecision) return Promise.resolve(false);
        document.getElementById('confirm-title').textContent = title;
        document.getElementById('confirm-name').textContent = name;
        document.getElementById('confirm-detail').textContent = detail;
        document.getElementById('confirm-warning').textContent = warning;
        action.textContent = label;
        action.classList.toggle('destructive', danger);
        dialog.showModal();
        dialog.querySelector('[autofocus]').focus({preventScroll:true});
        return new Promise(resolve => { resolveDecision = resolve; });
    }
    // Resolve during the interaction. A native close event can arrive a frame later,
    // even after a second confirmation has opened.
    function finish(accepted) {
        if (!dialog.open) return;
        const resolve = resolveDecision;
        resolveDecision = null;
        dialog.close();
        resolve?.(accepted);
    }
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        finish(false);
    });
    dialog.querySelectorAll('[data-dismiss]').forEach(b => b.addEventListener('click', () => finish(false)));
    action.addEventListener('click', () => finish(true));
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) finish(false);
    });

    // Re-submit through normal validation and keep the original button's name/value.
    document.addEventListener('submit', async event => {
        const form = event.target, button = event.submitter;
        if (event.defaultPrevented || approved.has(form)) return;
        const warning = warnings.get(form)?.() || '';
        const options = button?.dataset.confirm ? button.dataset : form.dataset;
        if (!options.confirm && !warning) return;
        event.preventDefault();
        const accepted = await ask({
            title: options.confirm || 'Abaikan perubahan lain?',
            name: options.subject,
            detail: options.detail,
            warning,
            label: options.action || (options.confirm ? 'Hapus' : 'Lanjutkan'),
            danger: !options.action
        });
        if (!accepted || !form.isConnected || (button && (button.disabled || button.form !== form))) return;
        approved.add(form);
        try { form.requestSubmit(button ?? undefined); }
        finally { approved.delete(form); }
    });
    // A delayed or failed script must never turn a delete control into a one-click action.
    document.querySelectorAll('[inert][data-confirm]').forEach(node => node.removeAttribute('inert'));
    window.TCODialog = {
        warn(form, message) { warnings.set(form, message); },
        remove(title, name, detail='Perubahan berlaku setelah halaman disimpan.') {
            return ask({title, name, detail});
        }
    };
})();

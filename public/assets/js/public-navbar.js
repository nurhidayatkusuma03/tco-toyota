(() => {
    const nav = document.querySelector('#main-nav');
    if (!nav || nav.querySelector('.nav-more')) return;
    const items = [...nav.children];


    const more = document.createElement('div');
    more.className = 'nav-more';
    more.hidden = true;
    more.innerHTML = '<button type="button" aria-expanded="false" aria-controls="nav-overflow">Lainnya<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="m3 6 5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></button><div id="nav-overflow" hidden></div>';
    nav.append(more);
    const [button, list] = more.children;
    function toggle(open) {
        list.hidden = !open;
        button.setAttribute('aria-expanded', String(open));
    }
    button.addEventListener('click', () => toggle(list.hidden));
    document.addEventListener('click', e => {
        if (!button.contains(e.target)) toggle(false);
    });
    more.addEventListener('focusout', e => {
        if (!more.contains(e.relatedTarget)) toggle(false);
    });
    more.addEventListener('keydown', e => {
        if (e.key === 'Escape') { toggle(false); button.focus(); }
    });

    function fit() {
        toggle(false);
        while (list.firstChild) nav.insertBefore(list.firstChild, more);
        more.hidden = true;
        if (!nav.clientWidth) return;
        const css = getComputedStyle(nav);
        const gap = parseFloat(css.columnGap);
        const widths = items.map(item => item.getBoundingClientRect().width);
        let needed = widths.reduce((a,b) => a+b,0) + gap * (items.length-1);
        const available = nav.clientWidth - parseFloat(css.paddingLeft) - parseFloat(css.paddingRight);
        if (needed <= available + 1) return;
        more.hidden = false;
        needed += gap + button.getBoundingClientRect().width;
        for (let i=items.length-1; i>=0 && needed > available; i--) {
            list.prepend(items[i]);
            needed -= widths[i]+gap;
        }
    }
    let markup=items.map(item => item.outerHTML).join('');
    nav.addEventListener('preview:menu', event => {
        const next = event.detail;
        const incoming=[...next.children].map(item => item.outerHTML).join('');
        if (incoming === markup) return;
        markup=incoming;
        items.splice(0, items.length, ...next.children);
        list.replaceChildren();
        nav.className = next.className;
        nav.replaceChildren(...items, more);
        fit();
    });
    fit();
    document.fonts.ready.then(fit);
    new ResizeObserver(fit).observe(nav.parentElement);
})();

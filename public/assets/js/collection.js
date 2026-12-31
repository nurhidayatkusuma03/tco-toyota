(() => {
    const normalize = value => value.trim().toLocaleLowerCase('id-ID');
    document.querySelectorAll('[data-collection]').forEach(root => {
        const search = root.querySelector('input[type="search"]');
        const buttons = root.querySelectorAll('[data-filter]');
        const counter = root.querySelector('[data-count]');
        const message = root.querySelector('[data-empty]');
        const items = Array.from(root.querySelectorAll('[data-collection-item]'), node => ({
            node, category: normalize(node.dataset.category),
            text: normalize(node.dataset.category + ' ' + node.textContent)
        }));
        let category = '';
        function filter() {
            const terms = normalize(search?.value ?? '').split(/\s+/);
            let count = 0;
            for (const item of items) {
                item.node.hidden = Boolean(category && item.category !== category) ||
                    !terms.every(term => item.text.includes(term));
                if (!item.node.hidden) count++;
            }
            if (counter) counter.textContent = count;
            message.hidden = count > 0;
        }
        buttons.forEach(button => button.addEventListener('click', () => {
            category = normalize(button.dataset.filter);
            buttons.forEach(b => b.setAttribute('aria-pressed', String(b === button)));
            filter();
        }));
        search?.addEventListener('input', filter);
        filter();
    });
})();

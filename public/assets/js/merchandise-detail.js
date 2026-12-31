(() => {
  'use strict';
  const $ = selector => document.querySelector(selector);
  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({
    '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
  })[c]);
  const money = value => Number.isFinite(value) ? 'Rp ' + value.toLocaleString('id-ID') : 'Harga belum tercantum';
  const menu = $('#menu-button'), mobile = $('#mobile-nav');
  function mobileMenu(open) {
    mobile.hidden = !open;
    menu.setAttribute('aria-expanded', String(open));
  }
  if (menu && mobile) {
    menu.addEventListener('click', () => mobileMenu(mobile.hidden));
    mobile.addEventListener('click', e => { if (e.target.closest('a')) mobileMenu(false); });
  }
  const groups = window.GR_MERCHANDISE || [];
  const id = new URLSearchParams(location.search).get('category') || groups[0]?.id;
  const category = groups.find(group => group.id === id);
  const grid = $('#merch-product-grid');
  const search = $('#merch-product-search');
  const filter = $('#collection-filter');
  const toggle = $('#filter-open');
  const dialog = $('#merch-view');
  const nav = $('.merch-category-switcher');

  nav.innerHTML = groups.map(group => `<a href="merchandise-detail.html?category=${encodeURIComponent(group.id)}"
    ${group === category ? 'aria-current="page"' : ''}>${esc(group.title)}</a>`).join('');
  const active = nav.querySelector('[aria-current]');
  if (active) nav.scrollLeft = active.offsetLeft - (nav.clientWidth - active.offsetWidth) / 2;
  const title = category?.title || 'Kategori tidak ditemukan';
  document.title = title + ' — GR Merchandise | TCO Kalla Toyota';
  $('#merch-breadcrumb-title').textContent = title;
  $('#merch-detail-title').textContent = title;
  const hero = $('#merch-detail-image');
  const model = category?.modelImage || category?.image;
  hero.removeAttribute('src');
  if (model) {
    hero.alt = 'Koleksi ' + title;
    hero.onerror = () => { hero.hidden = true; };
    hero.src = model;
  } else hero.hidden = true;
  if (!category) {
    $('.merch-products-heading').hidden = true;
    return;
  }

  const products = category.products;
  const sizes = p => p.skus.filter(s => s.type === 'size').map(s => s.label);
  function options(name, label, values) {
    const field = $('#' + name + '-options');
    field.hidden = !values.length;
    field.innerHTML = `<legend>${label}</legend>` + [...new Set(values)].map(v =>
      `<label><input type="checkbox" name="${name}" value="${esc(v)}">${esc(v)}</label>`).join('');
  }
  options('size', 'Ukuran', products.flatMap(sizes));
  options('color', 'Warna', products.flatMap(p => p.colors || []));
  const palette = {black:'#191919', white:'#fff', grey:'#909090', red:'#c71d30',
    'black-grey':'linear-gradient(135deg,#191919 50%,#909090 50%)',
    'white-red':'linear-gradient(135deg,#fff 50%,#c71d30 50%)'};
  function colors(p) {
    return (p.colors || []).map(c => {
      const color = palette[String(c).toLowerCase()];
      const dot = typeof color === 'string' ? `<i style="background:${color}"></i>` : '';
      return `<span>${dot}${esc(c)}</span>`;
    }).join('');
  }
  function photo(p) {
    return p.image ? `<img decoding="async" loading="lazy" src="${esc(p.image)}" alt="${esc(p.name)}">` : 'Foto belum tersedia';
  }
  function price(p) {
    if (Number.isFinite(p.price)) return p.price;
    const values = p.skus.map(s => s.price).filter(Number.isFinite);
    return values.length ? Math.min(...values) : null;
  }
  function priceText(p) {
    const base = price(p);
    return (p.skus.some(s => Number.isFinite(s.price) && s.price > base) ? 'Mulai ' : '') + money(base);
  }
  function card(p, data) {
    return `<article class="merch-item-card" data-catalog-record="${esc(p.recordId)}">
      <div class="merch-item-photo">${photo(p)}</div>
      <div class="merch-item-content">
        <h3><button type="button" data-product="${products.indexOf(p)}" aria-haspopup="dialog">${esc(p.name)}</button></h3>
        <strong>${priceText(p)}</strong>
        ${window.workshopStock.merch(p,data).html}
        <div class="item-colors">${colors(p)}</div>
        <small>${sizes(p).map(esc).join(' · ')}</small>
      </div>
    </article>`;
  }
  function render() {
    const query = search.value.trim().toLowerCase();
    const data = new FormData(filter);
    const sort = data.get('sort');
    const matches = (name, values) => !data.has(name) || data.getAll(name).some(v => values.includes(v));
    const results = products.filter(p =>
      (!window.workshopStock.only || window.workshopStock.merch(p,data).available) &&
      matches('color', p.colors || []) && matches('size', sizes(p)) &&
      [p.name, ...(p.colors || []), p.material, ...p.skus.flatMap(s => [s.label, s.sku])].join(' ').toLowerCase().includes(query));
    if (sort !== 'default') results.sort((a,b) => {
      const x = price(a), y = price(b);
      if (x == null || y == null) return Number(x == null) - Number(y == null);
      return sort === 'asc' ? x - y : y - x;
    });
    grid.innerHTML = results.map(p => card(p,data)).join('');
    $('#merch-product-count').textContent = results.length + ' produk';
    $('#merch-empty').hidden = results.length > 0;
    toggle.classList.toggle('filtered', data.has('color') || data.has('size') || sort !== 'default');
  }

  grid.addEventListener('click', e => {
    const button = e.target.closest('[data-product]');
    if (!button || window.TCO_LAYOUT_PREVIEW) return;
    const p = products[button.dataset.product];
    const rows = p.skus.map(s => `<tr><td>${esc(s.label)}</td><td>${esc(s.sku)}${window.workshopStock.status([s]).html}</td>
      <td>${money(s.price ?? p.price)}</td></tr>`).join('');
    $('.item-view').innerHTML = `<div class="item-image">${photo(p)}</div>
      <div class="item-info"><span class="merch-overline">${esc(title)}</span>
        <h2 id="item-title">${esc(p.name)}</h2><strong>${priceText(p)}</strong>
        <div class="item-colors">${colors(p)}</div>
        <p>${esc(p.material || 'Spesifikasi belum tersedia')}</p>
        ${p.note ? '<p>' + esc(p.note) + '</p>' : ''}
        ${rows ? '<table><thead><tr><th>Varian</th><th>Part Number</th><th>Harga</th></tr></thead><tbody>' + rows + '</tbody></table>' : 'Part Number belum tersedia'}
      </div>`;
    dialog.showModal();
    dialog.scrollTop = 0;
  });
  dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
  toggle.addEventListener('click', () => {
    filter.hidden = !filter.hidden;
    toggle.setAttribute('aria-expanded', String(!filter.hidden));
  });
  window.workshopStock.listen(render);
  filter.addEventListener('change', render);
  filter.addEventListener('reset', () => { search.value = ''; queueMicrotask(render); });
  search.addEventListener('input', render);
  document.addEventListener('error', e => {
    if (e.target.matches?.('.merch-item-photo img,.item-image img')) e.target.replaceWith('Foto belum tersedia');
  }, true);
  render();
})();

(() => {
  'use strict';

  const $ = (s, root = document) =>
    root.querySelector(s);

  const $$ = (s, root = document) =>
    Array.from(root.querySelectorAll(s));

  const esc = value =>
    String(value ?? '').replace(
      /[&<>"']/g,
      c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      })[c]
    );

  const rupiah = value =>
    Number.isFinite(value)
      ? 'Rp' + value.toLocaleString('id-ID')
      : 'Harga belum tercantum';

  const norm = value =>
    String(value || '')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-');

  const catalog =
    Array.isArray(window.CATALOG)
      ? window.CATALOG
      : [];

  window.TCO_UNIT_DATA ||= {};

  if (!catalog.length) {
    $('#tab-content').textContent = 'Belum ada unit aktif dalam katalog.';
    $('#hero-title').textContent = 'Katalog belum tersedia';
    $('#hero-visual').hidden = true;
    return;
  }


  const param =
    new URLSearchParams(
      location.search
    ).get('unit') || catalog[0].slug;

  let index = Math.max(
    0,
    catalog.findIndex(
      x => x.slug === param
    )
  );

  let selectedColor = null;
  let tab = 'all';
  let unitToken = 0;
  let popupPinned = null;

  const model = () => catalog[index];

  const unit = () =>
    window.TCO_UNIT_DATA[model().slug] || null;

  const palette = () =>
    Array.isArray(unit()?.colors)
      ? unit().colors
      : [];

  const color = () =>
    palette().find(
      c => c.key === selectedColor
    ) || palette()[0] || null;

  const rawParts = () =>
    Array.isArray(unit()?.parts)
      ? unit().parts
      : [];

  const idOf = p =>
    p.id || norm(p.title || p.name);

  const titleOf = p =>
    p.title ||
    p.name ||
    'Aksesori Toyota';

  const composite = () =>
    unit()?.heroComposite === true;


  const unitRequests = new Map();
  async function loadUnit(slug) {
    if (unitRequests.has(slug)) return unitRequests.get(slug);
    const pending = fetchUnit(slug);
    unitRequests.set(slug, pending);
    try { return await pending; } finally { unitRequests.delete(slug); }
  }
  async function fetchUnit(slug) {
    if(window.TCO_LAYOUT_PREVIEW && window.TCO_UNIT_DATA[slug]) return true;
    try {
      const response = await fetch(window.TCO_UNIT_ENDPOINT + '/' + encodeURIComponent(slug), {cache: 'no-cache'});
      if (!response.ok) return false;
      window.TCO_UNIT_DATA[slug] = await response.json();
      return true;
    } catch (error) {
      console.error('[TCO] Data unit gagal dibaca:', error);
      return false;
    }
  }

  function partForColor(raw) {
    const p = { ...raw };

    p.description =
      raw.descriptionByColor?.[selectedColor] ??
      raw.description ??
      '';

    const variant =
      raw.variants?.[selectedColor];

    p.partsForColor =
      Array.isArray(variant)
        ? variant
        : variant
          ? [variant]
          : [];

    p.variantUnavailable =
      Boolean(raw.variants) &&
      !p.partsForColor.length;

    if (raw.variants) {
      p.sku =
        p.partsForColor.length === 1
          ? p.partsForColor[0].sku
          : null;

      const samePrice =
        p.partsForColor.length &&
        p.partsForColor.every(
          x =>
            Number.isFinite(x.price) &&
            x.price ===
              p.partsForColor[0].price
        );

      p.price = samePrice
        ? p.partsForColor[0].price
        : null;
    }

    return p;
  }

  const parts = () =>
    rawParts().map(partForColor);

  const stockedParts = () => parts().filter(p =>
    !window.workshopStock.only || window.workshopStock.part(p).available
  );
  const visibleParts = () => stockedParts().filter(p => tab === 'all' || p.kind === tab);


  /* ==========================================
     5. RESOLUSI URL FOTO
     ========================================== */

  function urlOf(input) {
    return input ? new URL(input, document.baseURI).href : '';
  }

  function candidatePhotos(p) {
    if (p.imagesByColor) return [urlOf(p.imagesByColor[selectedColor])].filter(Boolean);
    return [urlOf(p.image)].filter(Boolean);
  }

  const deferredPhotos = new WeakMap();
  const photoObserver = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      photoObserver.unobserve(entry.target);
      const start = deferredPhotos.get(entry.target);
      deferredPhotos.delete(entry.target);
      if (entry.target.isConnected) start?.();
    }
  }, {rootMargin: '850px'}) : null;

  function showPhoto(img, candidates, placeholder, eager = true) {
    if (!img) return;
    const source = candidates[0];
    img.hidden = true;
    if (!source) {
      placeholder.textContent = 'Foto part belum tersedia untuk pilihan ini';
      return;
    }

    const media = img.closest('.part-card .part-media');
    function start() {
      // Load directly into the card, without a second probe and src assignment.
      const url = new URL(source);
      if (url.searchParams.get('w') === '960' && url.pathname.includes('/media/')) {
        const pixels = (media?.clientWidth || 280) * (window.devicePixelRatio || 1);
        if (pixels <= 480 || navigator.connection?.saveData) url.searchParams.set('w', '480');
      }
      img.decoding = 'async';
      img.fetchPriority = media ? 'low' : 'auto';
      img.onload = () => {
        placeholder.hidden = true;
        img.hidden = false;
      };
      img.onerror = () => {
        placeholder.textContent = 'Foto tidak dapat dimuat.';
      };
      img.src = url.href;
      if (img.complete && img.naturalWidth) img.onload();
    }
    if (media && photoObserver && !eager) {
      deferredPhotos.set(media, start);
      photoObserver.observe(media);
    } else start();
  }

  /* ==========================================
     8. HARGA DAN PART NUMBER
     ========================================== */

  function partPrice(p) {
    if (p.variantUnavailable) {
      return 'Varian warna belum tersedia';
    }

    if (p.status === 'bulletin') {
      return p.priceLabel ||
        'Mengikuti Part Bulletin';
    }

    if (
      p.options?.length &&
      p.price == null
    ) {
      return 'Lihat pilihan varian';
    }

    return Number.isFinite(p.price)
      ? rupiah(p.price)
      : (
          p.priceLabel ||
          'Harga belum tercantum'
        );
  }

  function partNumber(p) {
    if (p.variantUnavailable) {
      return 'SKU warna ini belum tersedia';
    }

    const sku =
      p.sku ||
      p.partNumber ||
      '';

    if (sku) {
      return p.referenceName ? `P/N TCO ${p.referenceName}: ${sku}` : `P/N: ${sku}`;
    }

    return (p.components?.length || p.partsForColor?.length || p.options?.length)
      ? 'Lihat nomor part pada rincian'
      : 'Nomor part belum tersedia';
  }


  /* ==========================================
     9. DESKRIPSI PART
     ========================================== */

  function partDescription(p) {
    return p.description || '';
  }

  function sourceNote(p) {
    const label = p.priceLabel && !/^Rp[. ]?\s*[0-9.,]+$/i.test(p.priceLabel) ? p.priceLabel : null;
    return [...new Set([label, p.referenceName ? 'Referensi TCO: ' + p.referenceName + (Number.isFinite(p.referencePrice) ? ' (' + rupiah(p.referencePrice) + ')' : '') : null, p.componentsNote, p.note, p.photoStatus, p.sourcePage ? 'Sumber TCO halaman ' + p.sourcePage : null].filter(Boolean))].join(' · ');
  }

  // Each unit has its own selection for the lifetime of this page.
  const simulations = new Map();
  const unitColors = new Map();
  const estimate = $('#part-estimate');
  const summary = $('#estimate-toggle');
  const breakdown = $('#estimate-lines');
  const estimateList = $('#estimate-list');
  const clearSelection = $('#estimate-clear');
  let lastAddedControl;
  const selected = () => simulations.get(model().slug);
  const keyFor = (part, group, entry, i) =>
    JSON.stringify([part.recordId ?? idOf(part), group, entry.sku || i]);
  const icon = path => `<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="${path}"/></svg>`;

  function setExpanded(open) {
    summary.setAttribute('aria-expanded', String(open));
    estimateList.hidden = !open;
  }

  function refreshEstimate() {
    const items = selected();
    const count = items.size;
    if (count && estimate.hidden) setExpanded(true);
    estimate.hidden = !count;
    if (!count) setExpanded(false);
    $('#estimate-model').textContent = model().name;
    $('#estimate-count').textContent = count + ' part';
    $('#estimate-total').textContent = rupiah([...items.values()].reduce((sum, item) => sum + item.price, 0));
    breakdown.innerHTML = [...items].map(([key, item]) => `
      <li>
        <span>${esc(item.name)}<small>${esc(item.sku)}</small></span>
        <strong>${rupiah(item.price)}</strong>
        <button type="button" data-remove="${esc(key)}" aria-label="Hapus ${esc(item.name)} dari total harga">${icon('M6 6l12 12M18 6L6 18')}</button>
      </li>`).join('');
    $$('#tab-content [data-estimate]').forEach(control => {
      const active = control.selectionKeys
        ? control.selectionKeys.every(key => items.has(key))
        : items.has(control.dataset.estimate);
      if (control.type === 'checkbox') {
        control.checked = active;
      } else {
        control.setAttribute('aria-pressed', String(active));
        control.innerHTML = icon(active ? 'M4 12l5 5L20 6' : 'M5 12h14M12 5v14');
        if (!control.disabled) {
          const target = control.selectionKeys ? ' semua komponen' : '';
          control.title = active ? 'Hapus' + target + ' dari total harga' : 'Tambah' + target + ' ke total harga';
          control.setAttribute('aria-label', control.title + ' · ' + control.closest('article').querySelector('h3').textContent.trim());
        }
      }
    });
  }

  summary.addEventListener('click', () => setExpanded(estimateList.hidden));
  clearSelection.addEventListener('click', () => {
    selected().clear();
    refreshEstimate();
    const origin = lastAddedControl?.isConnected ? lastAddedControl : $('.part-add') || $('#workshop-choice');
    origin?.focus({preventScroll:true});
  });
  estimate.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      setExpanded(false);
      summary.focus();
    }
  });
  breakdown.addEventListener('click', e => {
    const button = e.target.closest('[data-remove]');
    if (!button) return;
    const key = button.dataset.remove;
    selected().delete(key);
    refreshEstimate();
    if (estimate.hidden) {
      $$('#tab-content [data-estimate]').find(el => el.dataset.estimate === key)?.focus({preventScroll:true});
    } else summary.focus({preventScroll:true});
  });

  function bindEstimate(card, part) {
    const variants = part.partsForColor;

    const choices = new Map();
    function register(group, entry, i) {
      const key = keyFor(part, group, entry, i);
      if (Number.isFinite(entry.price)) {
        choices.set(key, {
          name:entry.name || entry.title || titleOf(part), sku:entry.sku,
          price:entry.price, variant:group === 'partsForColor'
        });
      }
      return key;
    }

    const inputs = $$('.part-components input', card);
    inputs.forEach(input => {
      const {group, index} = input.dataset;
      const key = register(group, part[group][index], Number(index));
      input.dataset.estimate = key;
      input.disabled = !choices.has(key);
      if (input.disabled) input.title = 'Harga belum tersedia';
      input.addEventListener('change', () => {
        lastAddedControl = input;
        if (input.checked) selected().set(key, choices.get(key));
        else selected().delete(key);
        refreshEstimate();
      });
    });

    // A single color SKU can have optional extras. Never add a bundle price twice.
    if (variants.length === 1) register('partsForColor', variants[0], 0);
    else if (!inputs.length && !part.variants) register('base', part, 0);
    else if (!inputs.length) return;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'part-add';
    const heading = $('h3', card);
    const row = document.createElement('div');
    row.className = 'part-heading';
    heading.before(row);
    row.append(heading, button);
    const keys = [...choices.keys()];
    button.dataset.estimate = keys[0] || '';
    if (keys.length > 1) button.selectionKeys = keys;
    button.disabled = !keys.length;
    if (button.disabled) button.title = 'Harga belum tersedia';
    button.addEventListener('click', () => {
      const items = selected();
      lastAddedControl = button;
      const remove = keys.every(key => items.has(key));
      for (const [key, item] of choices) {
        if (remove) items.delete(key);
        else items.set(key, item);
      }
      refreshEstimate();
    });
  }

  function componentsHTML(
    entries,
    group,
    label
  ) {
    if (
      !Array.isArray(entries) ||
      !entries.length
    ) {
      return '';
    }

    return `
      <div class="part-components">

        <strong>
          ${esc(label)}
        </strong>

        ${entries.map((x, i) => `
          <div>
            <label>
            <input type="checkbox" data-group="${group}" data-index="${i}">
            <span>
              ${esc(
                x.name ||
                x.title ||
                'Komponen'
              )}

              <small>
                ${esc(x.sku || '')}
                ${window.workshopStock.status([x]).html}
              </small>
            </span>

            <b>
              ${esc(
                Number.isFinite(x.price)
                  ? rupiah(x.price)
                  : (
                      x.priceLabel ||
                      'Harga belum tercantum'
                    )
              )}
            </b>
            </label>
          </div>
        `).join('')}

      </div>
    `;
  }


  /* ==========================================
     11. RENDER CARD
     ========================================== */

  window.workshopStock.listen(renderCards);
  function renderCards() {
    if (!simulations.has(model().slug)) simulations.set(model().slug, new Map());
    const list = visibleParts();
    const root = $('#tab-content');

    if (!root) return;

    if ($('#part-count')) {
      $('#part-count').textContent =
        String(stockedParts().length);
    }

    const previous = new Map();
    for (const node of $$('.part-media', root)) {
      photoObserver?.unobserve(node);
      deferredPhotos.delete(node);
      const image = $('img', node);
      if (image?.hasAttribute('src') && (!image.complete || image.naturalWidth)) {
        previous.set(node.closest('.part-card').dataset.partId, node);
      }
    }

    if (!list.length) {
      refreshEstimate();
      root.innerHTML = `
        <div class="empty-state">
          ${window.workshopStock.only ? 'Tidak ada stok tersedia untuk filter ini.' : 'Belum ada sparepart pada kategori ini.'}
        </div>
      `;

      renderHotspots();
      return;
    }

    root.innerHTML = `
      <div class="parts-grid">

        ${list.map(p => `
          <article
            class="part-card" data-catalog-record="${esc(p.recordId)}"
            data-part-id="${esc(idOf(p))}">

            <div class="part-media">
              <img
                alt="Foto ${esc(titleOf(p))} — ${
                  esc(color()?.name || '')
                }">

              <span class="media-placeholder">
                Memuat foto...
              </span>
            </div>

            <div class="part-body">

              <h3>
                ${esc(titleOf(p))}
              </h3>

              <span class="part-sku">
                ${esc(partNumber(p))}
              </span>

              ${window.workshopStock.part(p).html}
              <span class="price${
                p.status === 'bulletin' ||
                p.variantUnavailable
                  ? ' uncertain'
                  : ''
              }">
                ${esc(partPrice(p))}
              </span>

              <p>
                ${esc(partDescription(p))}
              </p>

              ${componentsHTML(
                p.components,
                'components', 'Rincian komponen'
              )}

              ${componentsHTML(
                p.partsForColor?.length > 1
                  ? p.partsForColor
                  : [],
                'partsForColor', 'Rincian SKU varian'
              )}

              ${componentsHTML(
                p.options,
                'options', 'Pilihan varian'
              )}

              ${
                sourceNote(p)
                  ? `
                    <small class="part-photo-status">
                      ${esc(sourceNote(p))}
                    </small>
                  `
                  : ''
              }

              ${
                p.grades?.length
                  ? `
                    <div class="part-grade" aria-label="Kesesuaian tipe Toyota"><small class="part-grade-label">Untuk tipe :</small>
                      ${p.grades.map(g => `
                        <span>${esc(g)}</span>
                      `).join('')}
                    </div>
                  `
                  : ''
              }

            </div>
          </article>
        `).join('')}

      </div>
    `;

    $$('.part-card', root).forEach(
      (card, i) => {
        bindEstimate(card, list[i]);
        const media = $('.part-media', card);
        const old = previous.get(card.dataset.partId);
        const candidates = candidatePhotos(list[i]);
        if (old && old.dataset.photo === candidates[0]) {
          $('img', old).alt = $('img', media).alt;
          media.replaceWith(old);
          return;
        }
        media.dataset.photo = candidates[0] || '';
        showPhoto($('img', media), candidates, $('.media-placeholder', media), i < 3);
      }
    );

    refreshEstimate();
    renderHotspots();
  }


  /* ==========================================
     12. HOTSPOT POPUP
     ========================================== */

  const popup =
    $('#hero-part-tooltip');

  function closePopup() {
    if (popup) {
      popup.hidden = true;
    }

    if (popupPinned) {
      popupPinned.setAttribute(
        'aria-expanded',
        'false'
      );
    }

    popupPinned = null;
  }

  function showPopup(
    p,
    button,
    pin = false
  ) {
    if (!popup) return;

    if (
      pin &&
      popupPinned === button &&
      !popup.hidden
    ) {
      closePopup();
      return;
    }

    if (
      popupPinned &&
      popupPinned !== button
    ) {
      popupPinned.setAttribute(
        'aria-expanded',
        'false'
      );
    }

    if (pin) {
      popupPinned = button;

      button.setAttribute(
        'aria-expanded',
        'true'
      );
    }

    popup.innerHTML = `
      <div class="hotspot-tooltip-media">

        <img alt="${
          esc(titleOf(p))
        }">

        <span class="media-placeholder">
          Memuat foto...
        </span>

      </div>

      <div class="hotspot-tooltip-info">

        <strong>
          ${esc(titleOf(p))}
        </strong>

        <span>
          ${esc(partNumber(p))}
        </span>

        <b>
          ${esc(partPrice(p))}
        </b>

      </div>
    `;

    popup.hidden = false;

    showPhoto(
      $('img', popup),
      candidatePhotos(p),
      $('.media-placeholder', popup)
    );

    const rect =
      button.getBoundingClientRect();

    const size =
      popup.getBoundingClientRect();

    const x = Math.max(
      8,
      Math.min(
        window.innerWidth - size.width - 8,
        rect.left +
          rect.width / 2 -
          size.width / 2
      )
    );

    const y =
      rect.top > size.height + 12
        ? rect.top - size.height - 10
        : rect.bottom + 10;

    popup.style.left =
      `${x}px`;

    popup.style.top = `${
      Math.max(
        8,
        Math.min(
          y,
          window.innerHeight - size.height - 8
        )
      )
    }px`;
  }


  /* ==========================================
     13. KOORDINAT HOTSPOT
     ========================================== */

  function coordForPart(p) {
    if (p.kind !== 'exterior') {
      return null;
    }

    // Tidak membuat hotspot interior/kamera.
    if (
      /horn|camera|kamera|dvr|dashcam/i
        .test(idOf(p))
    ) {
      return null;
    }

    const point = composite()
      ? (
          p.hotspot?.composite ||
          p.pos?.composite
        )
      : (
          p.hotspot?.front ||
          p.pos?.front ||
          p.hotspot?.rear ||
          p.pos?.rear
        );

    if (
      !Array.isArray(point) ||
      point.length < 2 ||
      point.slice(0, 2).some(
        x =>
          !Number.isFinite(Number(x)) ||
          Number(x) < 0 ||
          Number(x) > 100
      )
    ) {
      return null;
    }

    const view =
      composite() ||
      p.hotspot?.front ||
      p.pos?.front
        ? 'front'
        : 'rear';

    return {
      view,
      x: Number(point[0]),
      y: Number(point[1])
    };
  }


  /* ==========================================
     14. RENDER HOTSPOT
     ========================================== */

  function renderHotspots() {
    const front =
      $('#hero-hotspots-front');

    const rear =
      $('#hero-hotspots-rear');

    front?.replaceChildren();
    rear?.replaceChildren();

    visibleParts().forEach(p => {
      const coord = coordForPart(p);

      if (!coord) return;

      const layer =
        coord.view === 'rear'
          ? rear
          : front;

      if (!layer) return;

      const button =
        document.createElement('button');

      button.className = 'hero-hotspot';
      button.type = 'button';

      button.dataset.x = coord.x;
      button.dataset.y = coord.y;
      button.dataset.partId = idOf(p);

      button.setAttribute(
        'aria-label',
        `Lihat ${titleOf(p)}`
      );

      button.setAttribute(
        'aria-expanded',
        'false'
      );

      button.addEventListener(
        'mouseenter',
        () => {
          if (!popupPinned) {
            showPopup(p, button);
          }
        }
      );

      button.addEventListener(
        'mouseleave',
        () => {
          if (!popupPinned) {
            closePopup();
          }
        }
      );

      button.addEventListener(
        'focus',
        () => {
          if (!popupPinned) {
            showPopup(p, button);
          }
        }
      );

      button.addEventListener(
        'blur',
        () => {
          if (!popupPinned) {
            closePopup();
          }
        }
      );

      button.addEventListener(
        'click',
        e => {
          e.stopPropagation();

          showPopup(
            p,
            button,
            true
          );
        }
      );

      layer.appendChild(button);
    });

    requestAnimationFrame(
      positionHotspots
    );
  }


  /* ==========================================
     15. POSISI HOTSPOT
     ========================================== */

  function positionHotspots() {
    const frames =
      $$('.hero-angle');

    frames.forEach(frame => {
      if (
        frame.hidden ||
        getComputedStyle(frame).display === 'none'
      ) {
        return;
      }

      const img =
        $('img', frame);

      if (
        !img ||
        img.hidden ||
        !img.naturalWidth ||
        !img.naturalHeight
      ) {
        return;
      }

      const frameBox =
        frame.getBoundingClientRect();

      const box =
        img.getBoundingClientRect();

      const scale = Math.min(
        box.width / img.naturalWidth,
        box.height / img.naturalHeight
      );

      const width =
        img.naturalWidth * scale;

      const height =
        img.naturalHeight * scale;

      const left =
        box.left -
        frameBox.left +
        (box.width - width) / 2;

      const top =
        box.top -
        frameBox.top +
        (box.height - height);

      $$('.hero-hotspot', frame)
        .forEach(button => {
          button.style.left = `${
            left +
            Number(button.dataset.x) *
              width / 100
          }px`;

          button.style.top = `${
            top +
            Number(button.dataset.y) *
              height / 100
          }px`;
        });
    });

    closePopup();
  }


  /* ==========================================
     16. RENDER FOTO UNIT
     ========================================== */

  let heroVersion = 0;

  async function prepareAngle(src) {
    if (!src) return null;
    const image = new Image();
    image.decoding = 'async';
    image.fetchPriority = 'high';
    image.draggable = false;
    try {
      if (image.decode) {
        image.src = src;
        await image.decode();
      } else {
        await new Promise((resolve, reject) => {
          image.onload = resolve;
          image.onerror = reject;
          image.src = src;
        });
      }
      return image;
    } catch {
      return null;
    }
  }

  function swapAngle(current, next, alt, animate) {
    if (!current) return;
    const frame = current.parentElement;
    frame.querySelector('.outgoing-angle')?.remove();
    if (!next) {
      current.hidden = true;
      current.removeAttribute('src');
      return;
    }
    if (current.src === next.src && !current.hidden && current.naturalWidth) {
      current.alt = alt;
      return;
    }
    next.id = current.id;
    next.alt = alt;
    current.replaceWith(next);
    if (!animate || current.hidden || !current.naturalWidth || !current.animate) return;

    // Keep the decoded replacement underneath so the background never flashes.
    current.removeAttribute('id');
    current.setAttribute('aria-hidden', 'true');
    current.className = 'outgoing-angle';
    next.after(current);
    const fade = current.animate([{opacity:1}, {opacity:0}], {
      duration: 240, easing: 'ease-in-out', fill: 'forwards'
    });
    fade.onfinish = fade.oncancel = () => current.remove();
  }

  async function updateAngles(m, c, changingColor) {
    const version = ++heroVersion;
    const useDefault = !c || c.key === unit().heroColor;
    const front = urlOf(c?.front || (useDefault && (m.frontImage || m.main)));
    const rear = composite() ? '' : urlOf(c?.rear || (useDefault && m.rearImage));
    const visual = $('#hero-visual');
    const warning = $('#hero-image-error');
    const main = $('#hero-car');
    const back = $('#hero-car-rear');
    const rearFrame = $('.hero-angle-rear');
    const toggle = $('#hero-view-toggle');

    function layout(hasRear) {
      visual?.classList.toggle('is-composite', composite());
      visual?.classList.toggle('is-single', !hasRear);
      if (rearFrame) rearFrame.hidden = !hasRear;
      if (toggle) toggle.hidden = !hasRear;
      if (!changingColor || !hasRear) {
        visual?.classList.remove('show-rear');
        $$('#hero-view-toggle [data-hero-view]').forEach(button => {
          button.setAttribute('aria-pressed', String(button.dataset.heroView === 'front'));
        });
      }
    }

    if (warning) warning.hidden = true;
    visual?.setAttribute('aria-busy', 'true');
    if (!changingColor) {
      layout(Boolean(rear));
      for (const image of [main, back]) {
        image?.parentElement.querySelector('.outgoing-angle')?.remove();
        if (image) image.hidden = true;
      }
    }
    const frontReady = prepareAngle(front);
    const rearReady = prepareAngle(rear);
    // Keep paired color changes in sync, but never delay the initial front view for the rear.
    const frontPhoto = await frontReady;
    if (changingColor && rear) await rearReady;
    if (version !== heroVersion) return;
    const fade = changingColor && !matchMedia('(prefers-reduced-motion: reduce)').matches;
    const label = m.name + ' ' + (c?.name || '');
    swapAngle(main, frontPhoto, label + (composite() ? ' depan dan belakang' : ' tampak depan'), fade);
    if (!changingColor && rear) requestAnimationFrame(positionHotspots);
    const rearPhoto = await rearReady;
    if (version !== heroVersion) return;
    if (changingColor || !rearPhoto) layout(Boolean(rearPhoto));
    swapAngle(back, rearPhoto, label + ' tampak belakang', fade);
    visual?.removeAttribute('aria-busy');
    if (warning && !frontPhoto) {
      warning.textContent = 'Foto unit belum tersedia untuk warna ini.';
      warning.hidden = false;
    }
    requestAnimationFrame(positionHotspots);
  }

  function renderHero(changingColor = false) {
    const m = model();
    const d = unit();
    const c = color();
    updateAngles(m, c, changingColor);
    if (!changingColor) {
      const name =
        (d.title || m.name).split('|');

      document.title =
        `${m.name} — TCO Kalla Toyota`;

      if ($('#breadcrumb-unit')) {
        $('#breadcrumb-unit').textContent =
          m.name;
      }

      if ($('#hero-title')) {
        $('#hero-title').innerHTML =
          esc(name[0]) +
          (
            name.length > 1
              ? ` <em>${
                  esc(name.slice(1).join(' '))
                }</em>`
              : ''
          );
      }

      if ($('#hero-tagline')) {
        $('#hero-tagline').textContent =
          d.tagline || '';
      }

      if ($('#hero-category')) {
        $('#hero-category').textContent =
          m.category || '';
      }
    }

    if (changingColor) {
      $$('#color-list [data-color]').forEach(button => {
        button.setAttribute('aria-pressed', String(button.dataset.color === selectedColor));
      });
    } else if ($('#color-list')) {
      $('#color-list').innerHTML =
        palette().map(item => {
          const fill = item.twoTone
            ? (
                `linear-gradient(90deg,` +
                `${item.hex} 0 50%,` +
                `${
                  item.secondHex || '#16191d'
                } 50% 100%)`
              )
            : item.hex;

          return `
            <button
              class="color-swatch${
                item.twoTone
                  ? ' two-tone'
                  : ''
              }"
              type="button"
              data-color="${esc(item.key)}"
              style="--swatch:${esc(fill)}"
              aria-label="${esc(item.name)}"
              title="${esc(item.name)}"
              aria-pressed="${
                item.key === selectedColor
              }">
            </button>
          `;
        }).join('');
    }

    if ($('#color-name')) {
      $('#color-name').textContent = c?.name || '';
      $('#color-name').title = c?.name || '';
    }

    if ($('#color-panel')) {
      $('#color-panel').hidden = !palette().length;
      revealColor();
    }
  }


  /* ==========================================
     17. RENDER HALAMAN
     ========================================== */

  function render() {
    const d = unit();

    if (!d) return;

    if (
      !palette().some(
        x => x.key === selectedColor
      )
    ) {
      selectedColor =
        d.heroColor ||
        palette()[0]?.key ||
        '';
    }

    highlightModel();
    renderHero();
    renderCards();

    $$('.detail-tabs [data-tab]')
      .forEach(button => {
        const active =
          button.dataset.tab === tab;

        button.classList.toggle(
          'active',
          active
        );

        button.setAttribute(
          'aria-selected',
          String(active)
        );
      });
  }


  /* ==========================================
     18. NAVIGASI UNIT
     ========================================== */

  let requestedIndex = index;
  async function selectUnit(
    next,
    scroll = true,
    push = true
  ) {
    const direction = next < requestedIndex ? -1 : 1;
    const target = (next + catalog.length) % catalog.length;
    requestedIndex = target;
    const myToken = ++unitToken;
    const slug = catalog[target].slug;
    const root = $('#tab-content');
    const error = $('#unit-error');
    error.hidden = true;
    root.setAttribute('aria-busy', 'true');
    if (!root.childElementCount) root.textContent = 'Memuat data unit...';

    const ok = (myToken === 1 && window.TCO_UNIT_DATA[slug]) || await loadUnit(slug);
    if (unitToken !== myToken) return;
    root.removeAttribute('aria-busy');
    if (!ok) {
      requestedIndex = index;
      if (!root.childElementCount) root.textContent = '';
      error.hidden = false;
      return;
    }

    // Keep controls bound to the visible unit until the replacement is ready.
    index = target;
    estimate.hidden = true;
    setExpanded(false);
    tab = 'all';
    selectedColor = unitColors.get(slug) ?? null;
    closePopup();

    if (push) {
      try {
        const url =
          new URL(location.href);

        url.searchParams.set(
          'unit',
          slug
        );

        history.pushState(
          null,
          '',
          url
        );
      } catch (_) {}
    }

    render();
    document.dispatchEvent(new CustomEvent('tco:unit', {detail: {direction}}));

    if (scroll) {
      window.scrollTo({
        top: 0,
        behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
      });
    }
  }


  /* ==========================================
     19. EVENT LISTENERS
     ========================================== */

  const strip = $('#model-strip');
  const tiles = $$('.model-tile', strip);
  const back = $('#models-back');
  const nextPage = $('#models-next');
  const motion = () => matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth';

  function updateEdges() {
    back.disabled = strip.scrollLeft <= 1;
    nextPage.disabled = strip.scrollLeft + strip.clientWidth >= strip.scrollWidth - 1;
  }

  function highlightModel() {
    const active = tiles[index];
    if (!active) return;
    tiles.forEach(tile => tile.setAttribute('aria-pressed', String(tile === active)));
    $('#unit-counter').textContent = (index + 1) + ' / ' + tiles.length;
    strip.scrollTo({
      left: active.offsetLeft - (strip.clientWidth - active.offsetWidth) / 2,
      behavior: motion()
    });
    updateEdges();
  }

  for (const [button, direction] of [[back,-1],[nextPage,1]]) {
    button.addEventListener('click', () => {
      const step = tiles[1] ? tiles[1].offsetLeft - tiles[0].offsetLeft : strip.clientWidth;
      strip.scrollBy({left: direction * Math.max(step, strip.clientWidth - step), behavior:motion()});
    });
  }
  strip.addEventListener('scroll', updateEdges, {passive:true});
  new ResizeObserver(updateEdges).observe(strip);
  strip.querySelectorAll('img').forEach(img => {
    const fallback = () => img.remove();
    img.addEventListener('error', fallback, {once:true});
    if (img.complete && !img.naturalWidth) fallback();
  });

  // Touch and trackpads use native scrolling. A mouse drag must not select a model.
  let drag = null;
  let suppressClick = false;
  strip.addEventListener('pointerdown', e => {
    suppressClick = false;
    if (e.pointerType !== 'mouse' || e.button !== 0) return;
    drag = {id:e.pointerId, x:e.clientX, left:strip.scrollLeft};
  });
  strip.addEventListener('pointermove', e => {
    if (drag?.id !== e.pointerId || !(e.buttons & 1)) return;
    const distance = drag.x - e.clientX;
    if (!suppressClick && Math.abs(distance) < 6) return;
    if (!suppressClick) {
      strip.setPointerCapture(e.pointerId);
      strip.classList.add('dragging');
      suppressClick = true;
    }
    strip.scrollLeft = drag.left + distance;
  });
  function stopDrag(e) {
    if (drag?.id !== e.pointerId) return;
    drag = null;
    strip.classList.remove('dragging');
  }
  window.addEventListener('pointerup', stopDrag);
  window.addEventListener('pointercancel', stopDrag);
  strip.addEventListener('lostpointercapture', stopDrag);
  strip.addEventListener('click', e => {
    const tile = e.target.closest('[data-model]');
    if (!tile || (suppressClick && e.detail)) return;
    const target = Number(tile.dataset.model);
    if (target !== requestedIndex || !unit()) selectUnit(target);
  });
  strip.addEventListener('keydown', e => {
    const i = tiles.indexOf(e.target);
    if (i < 0) return;
    const dest = {ArrowLeft:i-1, ArrowRight:i+1, Home:0, End:tiles.length-1}[e.key];
    if (!Number.isInteger(dest)) return;
    e.preventDefault();
    tiles[dest]?.focus();
  });

  function revealColor() {
    const list = $('#color-list');
    const active = $('#color-list [aria-pressed="true"]');
    if (!active || !list.clientWidth) return;
    const box = list.getBoundingClientRect();
    const swatch = active.getBoundingClientRect();
    if (swatch.left < box.left + 5 || swatch.right > box.right - 5) {
      list.scrollLeft += swatch.left - box.left - (list.clientWidth - swatch.width) / 2;
    }
  }
  new ResizeObserver(revealColor).observe($('#color-list'));

  $('#color-list')?.addEventListener(
    'click',
    e => {
      const button =
        e.target.closest(
          '[data-color]'
        );

      if (!button || !unit()) {
        return;
      }

      if (button.dataset.color === selectedColor) return;
      selectedColor = button.dataset.color;
      unitColors.set(model().slug, selectedColor);
      for (const [key, item] of selected()) {
        if (item.variant) selected().delete(key);
      }

      closePopup();
      renderHero(true);
      renderCards();
    }
  );

  $$('.detail-tabs [data-tab]')
    .forEach(button => {
      button.addEventListener(
        'click',
        () => {
          if (
            ![
              'all',
              'interior',
              'exterior'
            ].includes(button.dataset.tab)
          ) {
            return;
          }

          tab = button.dataset.tab;

          renderCards();

          $$('.detail-tabs [data-tab]')
            .forEach(item => {
              item.classList.toggle(
                'active',
                item === button
              );

              item.setAttribute(
                'aria-selected',
                String(item === button)
              );
            });
        }
      );
    });

  // Tampak depan / belakang untuk unit lain.
  $$('#hero-view-toggle [data-hero-view]')
    .forEach(button => {
      button.addEventListener(
        'click',
        () => {
          $('#hero-visual')
            ?.classList.toggle(
              'show-rear',
              button.dataset.heroView === 'rear'
            );

          $$('#hero-view-toggle [data-hero-view]')
            .forEach(item => {
              item.setAttribute(
                'aria-pressed',
                String(item === button)
              );
            });

          requestAnimationFrame(
            positionHotspots
          );
        }
      );
    });


  /* ==========================================
     20. SWIPE ANTARUNIT
     ========================================== */

  function swipe(element) {
    if (!element) return;

    let start = null;

    element.addEventListener(
      'pointerdown',
      e => {
        if (
          e.button !== 0 ||
          e.target.closest(
            'button, a, input'
          )
        ) {
          return;
        }

        start = {
          x: e.clientX,
          y: e.clientY,
          id: e.pointerId
        };
      },
      { passive: true }
    );

    element.addEventListener(
      'pointerup',
      e => {
        if (
          !start ||
          e.pointerId !== start.id
        ) {
          return;
        }

        const dx =
          e.clientX - start.x;

        const dy =
          e.clientY - start.y;

        start = null;

        if (
          Math.abs(dx) > 70 &&
          Math.abs(dx) >
            Math.abs(dy) * 1.4
        ) {
          selectUnit(
            requestedIndex + (
              dx < 0 ? 1 : -1
            )
          );
        }
      },
      { passive: true }
    );

    element.addEventListener(
      'pointercancel',
      () => {
        start = null;
      },
      { passive: true }
    );
  }

  swipe($('#hero-visual'));

  /* ==========================================
     21. HISTORY DAN RESPONSIVE
     ========================================== */

  window.addEventListener(
    'popstate',
    () => {
      const slug =
        new URLSearchParams(
          location.search
        ).get('unit') || catalog[0].slug;

      const next =
        catalog.findIndex(
          x => x.slug === slug
        );

      if (next >= 0) {
        selectUnit(
          next,
          false,
          false
        );
      }
    }
  );

  window.addEventListener(
    'resize',
    () => requestAnimationFrame(
      positionHotspots
    ),
    { passive: true }
  );

  document.addEventListener(
    'pointerdown',
    e => {
      if (
        !e.target.closest(
          '.hero-hotspot'
        )
      ) {
        closePopup();
      }
    }
  );

  document.addEventListener(
    'keydown',
    e => {
      if (e.key === 'Escape') {
        closePopup();
      }
    }
  );


  /* ==========================================
     22. NAVBAR MOBILE
     ========================================== */

  $('#menu-button')?.addEventListener(
    'click',
    () => {
      const nav =
        $('#mobile-nav');

      if (!nav) return;

      nav.hidden = !nav.hidden;

      $('#menu-button').setAttribute(
        'aria-expanded',
        String(!nav.hidden)
      );
    }
  );

  $$('#mobile-nav a').forEach(
    link => {
      link.addEventListener(
        'click',
        () => {
          if ($('#mobile-nav')) {
            $('#mobile-nav').hidden = true;
          }
        }
      );
    }
  );

  /* ==========================================
     23. AUDIT FOTO MELALUI CONSOLE
     ========================================== */

  window.TCOAuditImages = async () => {
    const list = parts();

    const results = await Promise.all(
      list.map(async p => {
        const paths =
          candidatePhotos(p);

        if (!paths.length) {
          return {
            part: titleOf(p),
            color: selectedColor,
            status: 'BELUM ADA FOTO',
            url: ''
          };
        }

        for (const url of paths) {
          const ok = await new Promise(
            resolve => {
              const img = new Image();

              img.onload = () =>
                resolve(true);

              img.onerror = () =>
                resolve(false);

              img.src = url;
            }
          );

          if (ok) {
            return {
              part: titleOf(p),
              color: selectedColor,
              status: 'OK',
              url
            };
          }
        }

        return {
          part: titleOf(p),
          color: selectedColor,
          status: 'GAGAL',
          url: paths[0]
        };
      })
    );

    console.table(results);

    return results;
  };


  /* ==========================================
     24. INITIALIZE
     ========================================== */

  selectUnit(
    index,
    false,
    false
  );

})();

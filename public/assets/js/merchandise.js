/* TCO Toyota — GR Merchandise section. Loaded after app.js. */
(() => {
  "use strict";
  const groups = Array.isArray(window.GR_MERCHANDISE) ? window.GR_MERCHANDISE : [];
  const fmt = n => "Rp " + Number(n).toLocaleString("id-ID");
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
  const section = document.querySelector("#merchandise");
  if (!section) return;

  const grid = section.querySelector("#merch-grid");
  const search = section.querySelector("#merch-search");
  let active = "Semua";
  function render() {
    const q = search.value.trim().toLocaleLowerCase("id-ID");
    const list = groups.filter(g => (active === "Semua" || g.category === active) &&
      (`${g.title} ${g.category} ${g.products.map(p => p.name + " " + p.colors.join(" ") + " " + p.material).join(" ")}`).toLocaleLowerCase("id-ID").includes(q));
    grid.innerHTML = list.map(g => {
      const startingPrice = Math.min(...g.products.flatMap(p => [p.price, ...(p.skus || []).map(s => s.price)]).filter(Number.isFinite));
      return `
      <a class="model-card poster-card merch-category-card" data-catalog-record="${esc(g.recordId)}" href="merchandise-detail.html?category=${encodeURIComponent(g.id)}" aria-label="Lihat koleksi ${esc(g.title)}">
        <div class="model-image poster-image merch-category-image">
          <span class="model-badge">${esc(g.category.toUpperCase())}</span>
          ${g.image ? `<img src="${esc(g.image)}" alt="${esc(g.title)} — Toyota Gazoo Racing" loading="lazy">` : '<span class="catalog-photo-missing">Foto belum tersedia</span>'}
          <span class="merch-count">${g.products.length} PRODUK</span>
        </div>
        <div class="model-info">
          <div><p>TOYOTA GAZOO RACING</p><h3>${esc(g.title)}</h3><small>${Number.isFinite(startingPrice) ? "Mulai " + fmt(startingPrice) : "Harga belum tercantum"}</small></div>
          <span class="model-arrow" aria-hidden="true">↗</span>
        </div>
      </a>`;
    }).join("") || '<p class="catalog-photo-missing">Belum ada merchandise yang sesuai.</p>';
  }
  section.querySelectorAll(".merch-filter").forEach(btn => btn.addEventListener("click", () => {
    active = btn.dataset.filter;
    section.querySelectorAll(".merch-filter").forEach(x => { const on = x === btn; x.classList.toggle("active",on); x.setAttribute("aria-pressed",String(on)); });
    render();
  }));
  search.addEventListener("input", render);
  render();
})();
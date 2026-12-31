@php([$workshops, $balances] = \App\Support\WorkshopStock::snapshot($stockKind))
<style>
.workshop-filter {
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:12px 20px;
    margin:16px 0 22px;
    color:#285243;
    font-size:14px;
}
.workshop-select {
    display:flex;
    align-items:center;
    gap:10px;
    padding:0 16px;
    border:1px solid #c7dfd1;
    border-radius:26px;
    background:#f8fcf9;
    max-width:100%;
    min-width:0;
}
.workshop-select:focus-within { box-shadow:0 0 0 3px #087a4220; border-color:#087a42; }
.workshop-select svg { flex:none; width:18px; fill:none; stroke:#087a42; stroke-width:1.8; }
.workshop-select select {
    width:clamp(190px,22vw,320px);
    min-width:0;
    padding:12px 0;
    cursor:pointer;
    border:0;
    background:transparent;
    color:#104d36;
    font:inherit;
    font-weight:700;
    text-overflow:ellipsis;
}
.workshop-select select:disabled { cursor:default; color:#657872; }
.workshop-only { display:flex; align-items:center; gap:8px; cursor:pointer; }
.workshop-filter input { accent-color:#087a42; margin:0; width:16px; height:16px; }
.workshop-filter small { color:#657872; }
.workshop-filter small:empty { display:none; }
@media(max-width:600px) {
    .workshop-select, .workshop-select select { width:100%; }
    .workshop-filter { font-size:13px; }
}
.stock-text{display:block;font-size:12px;line-height:1.45;margin:5px 0;color:#63736c;font-weight:600}
.stock-text.available{color:#087246}.stock-text.limited{color:#92600a}.stock-text.sold{color:#ae332b}
</style>
<div class="workshop-filter">
    <label class="workshop-select">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.8"/></svg>
        <select id="workshop-choice" aria-label="Pilih cabang bengkel" @disabled($workshops->isEmpty())
                data-stock-url="{{ route('public.stock', ['kind'=>$stockKind]) }}">
            <option value="">{{ $workshops->isEmpty() ? 'Cabang belum tersedia' : 'Semua cabang bengkel' }}</option>
            @foreach($workshops as $workshop)<option value="{{ $workshop->id }}">{{ $workshop->name }}</option>@endforeach
        </select>
    </label>
    @if($workshops->isNotEmpty())
        <label class="workshop-only"><input type="checkbox" id="workshop-only"> Hanya yang tersedia</label>
    @endif
    <small role="status" id="workshop-notice"></small>
</div>
<script>
window.workshopStock = (() => {
    let data = {{ Illuminate\Support\Js::from($balances) }};
    const kind = @json($stockKind);
    const select = document.getElementById('workshop-choice');
    const only = document.getElementById('workshop-only');
    const ids = Array.from(select.options, o => o.value).filter(Boolean);
    try {
        const saved = sessionStorage.getItem('tco-branch');
        if (ids.includes(saved)) select.value = saved;
    } catch {}
    function key(entry, child) {
        const sku = String(entry.sku ?? '').trim().toUpperCase();
        return kind + ':' + (sku ? 'sku:' + sku : (child ? 'entry:' : 'id:') + entry.recordId);
    }
    function status(entries, child = true, bundle = false) {
        if (!ids.length) return {html:'', available:false};
        const keys = [...new Set(entries.map(e => key(e, child)))];
        let total = 0, unknown = !keys.length, low = true;
        for (const id of select.value ? [select.value] : ids) {
            const rows = keys.map(k => data[id]?.[k]);
            if (rows.some(r => !r)) unknown = true;
            const known = rows.filter(Boolean);
            if (!known.length || (bundle && known.length !== rows.length)) continue;
            total += bundle ? Math.min(...known.map(r => r[0])) : known.reduce((n,r) => n+r[0],0);
            if (bundle ? known.every(r => r[0]>r[1]) : known.some(r => r[0]>r[1])) low = false;
        }
        const css = total ? (low ? 'limited' : 'available') : unknown ? '' : 'sold';
        const label = total ? (low ? 'Menipis' : 'Tersedia') + ' · ' + total + (bundle ? ' set' : ' pcs')
            : unknown ? 'Stok belum diisi' : 'Stok habis';
        return {available:total>0, html:'<span class="stock-text '+css+'">'+label+'</span>'};
    }
    function part(p) {
        if (p.components?.length) return status(p.components,true,true);
        if (p.variantUnavailable) return {available:false,html:''};
        if (p.variants) return status(p.partsForColor);
        if (p.options?.length) return status(p.options);
        return status([p],false);
    }
    function merch(p, filters) {
        if (!p.skus.length) return status([p],false);
        return status(p.skus.filter(s => !filters.has(s.type) || filters.getAll(s.type).includes(s.label)));
    }
    function listen(render) {
        if (!ids.length) return;
        const notice = document.getElementById('workshop-notice');
        let requestId = 0;
        select.onchange = async () => {
            const current = ++requestId;
            const branch = select.value;
            try { sessionStorage.setItem('tco-branch',select.value); } catch {}
            render();
            notice.textContent = 'Memperbarui stok…';
            try {
                const url = new URL(select.dataset.stockUrl, document.baseURI);
                if (branch) url.searchParams.set('branch',branch);
                const response = await fetch(url,{cache:'no-store'});
                if (!response.ok) throw new Error();
                const fresh = await response.json();
                if (current !== requestId) return;
                if (branch) data[branch] = fresh[branch] ?? {};
                else data = fresh;
                notice.textContent = '';
                render();
            } catch {
                if (current === requestId) notice.textContent = 'Pembaruan gagal. Menampilkan stok terakhir yang dimuat.';
            }
        };
        only.onchange = render;
    }
    return {part, merch, status, listen, get only(){ return !!only?.checked; }};
})();
</script>

@php([$workshops, $balances] = \App\Support\WorkshopStock::snapshot($stockKind))
<style>
.workshop-filter[hidden]{display:none!important}
.workshop-filter{display:flex;align-items:center;flex-wrap:wrap;gap:12px 22px;margin:16px 0 20px;color:#285243;font-size:14px}
.workshop-filter label{display:flex;align-items:center;gap:8px;max-width:100%;flex-wrap:wrap}
.workshop-filter select{max-width:min(100%,330px);border:1px solid #c7dfd1;padding:10px 18px;border-radius:28px;background:white;color:#104d36;font:inherit}
.workshop-filter input{accent-color:#087a42}
.stock-text{display:block;font-size:12px;line-height:1.45;margin:5px 0;color:#63736c;font-weight:600}
.stock-text.available{color:#087246}.stock-text.limited{color:#92600a}.stock-text.sold{color:#ae332b}
</style>
<div class="workshop-filter" @if($workshops->isEmpty()) hidden @endif>
    <label>Cabang bengkel
        <select id="workshop-choice">
            <option value="">Semua cabang</option>
            @foreach($workshops as $workshop)<option value="{{ $workshop->id }}">{{ $workshop->name }}</option>@endforeach
        </select>
    </label>
    <label><input type="checkbox" id="workshop-only"> Hanya yang tersedia</label>
</div>
<script>
window.workshopStock = (() => {
    const data = {{ Illuminate\Support\Js::from($balances) }};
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
        select.onchange = () => {
            try { sessionStorage.setItem('tco-branch',select.value); } catch {}
            render();
        };
        only.onchange = render;
    }
    return {part, merch, status, listen, get only(){ return only.checked; }};
})();
</script>

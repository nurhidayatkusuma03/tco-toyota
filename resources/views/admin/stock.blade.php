@extends('admin.layout')
@section('title','Stok Bengkel')
@section('body-class','catalog-admin-list')
@section('content')
@php
    $labels = ['ready'=>'Tersedia','low'=>'Menipis','empty'=>'Habis','new'=>'Belum diisi'];
    $base = ['branch'=>$branch?->id,'kind'=>$kind,'q'=>$term];
@endphp
<style>
.stock-tabs,.stock-actions,.stock-summary{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0}
.stock-tabs a,.stock-summary a,.stock-status{padding:8px 14px;border-radius:24px;background:white;color:#48625b;text-decoration:none;font-size:13px}
.stock-tabs a[aria-current],.stock-summary a[aria-current]{background:#075f44;color:white}
.stock-summary b{margin-left:8px}
.stock-status{display:inline-block;white-space:nowrap;background:#edf1f5}
.stock-status.ready{background:#def6ea;color:#056042}
.stock-status.low{background:#fff1d6;color:#865011}
.stock-status.empty{background:#ffe8e5;color:#a73125}
.stock-table small{display:block;color:#657872;margin-top:4px;overflow-wrap:anywhere}
.stock-dialog{width:min(440px,92vw);max-height:88dvh;margin:auto;padding:24px;border:none;border-radius:24px;color:#163c32;box-shadow:0 16px 60px #112e2826}
.stock-dialog::backdrop{background:#142c3466;backdrop-filter:blur(4px)}
.stock-dialog form,.stock-dialog label{display:grid;gap:10px}
.stock-dialog input{width:100%;min-width:0;border:1px solid #d6e3de;border-radius:20px;padding:10px 14px}
.stock-dialog output{padding:14px;background:#eff8f3;border-radius:14px;font-weight:700}
.stock-actions{justify-content:flex-end;margin-bottom:0}
.stock-actions button{cursor:pointer}
.stock-table td{overflow-wrap:anywhere}
</style>
<div class="vehicle-heading">
    <div><h1>Stok Bengkel</h1><p class="muted">{{ $branch?->name ?? 'Tambahkan cabang untuk mulai mencatat stok.' }}</p></div>
    <button type="button" class="vehicle-button" id="add-branch">+ Tambah cabang</button>
</div>
@if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p role="alert" class="error">{{ $error }}</p>@endforeach
<dialog id="branch-form" class="stock-dialog">
    <form method="post" action="{{ route('admin.stock.branch') }}">
        @csrf
        <h2>Tambah cabang</h2>
        <label>Nama bengkel<input name="name" required maxlength="100" placeholder="Contoh: Kalla Toyota Alauddin"></label>
        <div class="stock-actions"><button type="button" class="secondary" data-close>Batal</button><button class="vehicle-button">Simpan</button></div>
    </form>
</dialog>
@if($branch)
<nav class="stock-tabs" aria-label="Persediaan">
    @foreach(['part'=>'Sparepart','merch'=>'Merchandise','history'=>'Riwayat'] as $tab=>$label)
        <a href="{{ route('admin.stock.index',['branch'=>$branch->id,'kind'=>$tab]) }}" @if($kind===$tab) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<section class="panel">
    <form class="media-filters" method="get">
        <input type="hidden" name="kind" value="{{ $kind }}">
        <select name="branch" aria-label="Cabang bengkel" onchange="this.form.requestSubmit()">
            @foreach($branches as $b)<option value="{{ $b->id }}" @selected($b->id===$branch->id)>{{ $b->name }}</option>@endforeach
        </select>
        @if($kind!=='history')
            <input name="q" value="{{ $term }}" maxlength="120" placeholder="Cari nama atau nomor part" aria-label="Cari produk">
            <button class="secondary">Cari</button>
            <a class="cancel" href="{{ route('admin.stock.index',['kind'=>$kind,'branch'=>$branch->id]) }}">Reset</a>
        @endif
    </form>
    @if($kind!=='history')
    <details @if(old('rows')) open @endif>
        <summary style="cursor:pointer;color:#075f44;font-weight:600">Isi stok awal dari Excel</summary>
        <form method="post" action="{{ route('admin.stock.opening') }}">
            @csrf
            <input type="hidden" name="kind" value="{{ $kind }}">
            <input type="hidden" name="branch" value="{{ $branch->id }}">
            <p>Salin dua kolom tanpa judul dari Excel ke {{ $branch->name }}. Kolom pertama berisi nomor part atau SKU, kolom kedua jumlah stok. Maksimal 500 baris. SKU yang sudah memiliki saldo akan membatalkan seluruh impor.</p>
            <textarea name="rows" required maxlength="60000" rows="4" style="width:100%;padding:12px;border-radius:14px" aria-label="SKU dan stok awal" placeholder="75311-BZ470&#9;10&#10;75312-BZ140&#9;8">{{ old('rows') }}</textarea>
            <button class="secondary">Simpan stok awal</button>
        </form>
    </details>
    <div class="stock-summary">
        @foreach([''=>'Semua']+$labels as $s=>$label)
            <a href="{{ route('admin.stock.index',$base+['state'=>$s]) }}" @if((request('state')??'')===$s) aria-current="true" @endif>{{ $label }} <b>{{ $counts[$s] ?? array_sum($counts) }}</b></a>
        @endforeach
    </div>
    @endif
    <div class="table-scroll"><table class="vehicle-table catalog-list-table stock-table">
    @if($kind==='history')
        <thead><tr><th>Waktu / Admin</th><th>Produk</th><th>Aktivitas</th><th>Perubahan</th><th>Saldo</th><th>Catatan</th></tr></thead>
        <tbody>
        @forelse($items as $log)
            <tr><td>{{ $log->created_at }}<small>{{ $log->operator ?? '#'.$log->user_id }}</small></td>
            <td>{{ $log->product }}<small>{{ explode(':',$log->item,3)[2] }}</small></td>
            <td>{{ ucfirst($log->action) }}</td><td>{{ $log->delta>0?'+':'' }}{{ $log->delta }}</td><td>{{ $log->remaining }}</td><td>{{ $log->note ?? '—' }}</td></tr>
        @empty
            <tr><td colspan="6">Belum ada perubahan stok di cabang ini.</td></tr>
        @endforelse
    @else
        <thead><tr><th>Produk / Nomor part</th><th>Stok</th><th>Batas menipis</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($items as $product)
            @php($row = $product['row'])
            <tr><td><strong>{{ $product['name'] }}</strong><small>{{ str_contains($product['key'],':sku:') ? explode(':',$product['key'],3)[2] : 'Tanpa SKU · '.$product['key'] }}</small></td>
            <td>{{ $row?->qty ?? '—' }}</td><td>{{ $row?->minimum ?? '—' }}</td>
            <td><span class="stock-status {{ $product['state'] }}">{{ $labels[$product['state']] }}</span></td>
            <td><button type="button" class="secondary" data-item="{{ $product['key'] }}" data-before="{{ $row?->qty ?? 0 }}" data-minimum="{{ $row?->minimum ?? 2 }}" data-revision="{{ $row?->revision ?? 0 }}">{{ $row?'Ubah stok':'Isi awal' }}</button></td></tr>
        @empty
            <tr><td colspan="5">Tidak ada produk yang sesuai.</td></tr>
        @endforelse
    @endif
    </tbody></table></div>
    @include('admin.partials.pagination')
</section>
<dialog id="stock-editor" class="stock-dialog">
    <form method="post" action="{{ route('admin.stock.save') }}">
        @csrf
        <input type="hidden" name="branch" value="{{ $branch->id }}">
        <input type="hidden" name="kind" value="{{ $kind }}">
        <input type="hidden" name="revision"><input type="hidden" name="item">
        <h2></h2><p class="muted">{{ $branch->name }}</p>
        <label>Aktivitas<select name="action"></select></label>
        <label><span id="quantity-label">Jumlah</span><input type="number" name="qty" required max="1000000000"></label>
        <label>Batas stok menipis<input type="number" name="minimum" min="0" required max="1000000000"></label>
        <label>Catatan<input name="note" maxlength="255" placeholder="Nomor WO, invoice, atau alasan koreksi"></label>
        <output aria-live="polite"></output>
        <div class="stock-actions"><button type="button" class="secondary" data-close>Batal</button><button class="vehicle-button">Simpan stok</button></div>
    </form>
</dialog>
@endif
<script>
(() => {
    document.querySelector('#add-branch').onclick = () => document.querySelector('#branch-form').showModal();
    document.querySelectorAll('.stock-dialog [data-close]').forEach(b => b.onclick = () => b.closest('dialog').close());
    const modal = document.querySelector('#stock-editor');
    if (!modal) return;
    const form = modal.querySelector('form');
    const {action,qty,note,minimum,revision} = form.elements;
    const item = form.elements.namedItem('item');
    let before;
    function preview() {
        const type = action.value;
        const value = Number(qty.value);
        const after = type==='keluar' ? before-value : type==='masuk' ? before+value : value;
        qty.min = ['masuk','keluar'].includes(type) ? 1 : 0;
        qty.max = type==='keluar' ? before : type==='masuk' ? 1000000000-before : 1000000000;
        note.required = type==='koreksi';
        modal.querySelector('#quantity-label').textContent = note.required ? 'Jumlah fisik terbaru' : 'Jumlah barang';
        modal.querySelector('output').textContent = 'Stok saat ini ' + before + ' → ' +
            (!qty.value ? '…' : qty.validity.valid ? after + ' pcs' : 'Jumlah tidak valid');
    }
    form.oninput = form.onchange = preview;
    document.querySelectorAll('button[data-item]').forEach(button => button.onclick = () => {
        const data = button.dataset;
        before = Number(data.before);
        item.value = data.item;
        revision.value = data.revision;
        minimum.value = data.minimum;
        qty.value = note.value = '';
        modal.querySelector('h2').textContent = button.closest('tr').querySelector('strong').textContent;
        action.replaceChildren(...(Number(data.revision)
            ? [new Option('Stok masuk','masuk'),new Option('Stok keluar','keluar'),new Option('Koreksi stok','koreksi')]
            : [new Option('Stok awal','awal')]));
        action.dispatchEvent(new Event('change',{bubbles:true}));
        modal.showModal();
        qty.focus();
    });
})();
</script>
@endsection

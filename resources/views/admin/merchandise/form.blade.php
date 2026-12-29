@extends('admin.layout')
@section('title',$product?'Edit Merchandise':'Tambah Merchandise')
@section('content')
<div class="vehicle-heading"><div class="menu-editor-heading"><a class="menu-back-box" href="{{ route('admin.merchandise.index') }}" aria-label="Kembali ke daftar"><span class="menu-back-chevron" aria-hidden="true"></span></a><h1>{{ $product?'Edit '.$product->name:'Tambah Merchandise' }}</h1></div></div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
@php $value=fn ($key,$default=null)=>old('form')==='product'?old($key,$default):$default; @endphp
<form method="post" action="{{ $product?route('admin.merchandise.update',$product->id):route('admin.merchandise.store') }}">
    @csrf @if($product) @method('PUT') @endif
    <input type="hidden" name="form" value="product">
    <div class="vehicle-form-grid">
        <section class="panel">
            <h2>Informasi produk</h2>
            <label>Grup<select name="merchandise_group_id" required><option value="">Pilih grup</option>@foreach($groups as $group)<option value="{{ $group->id }}" @selected($value('merchandise_group_id',$product->merchandise_group_id??null)==$group->id)>{{ $group->title }} ({{ $group->category }})</option>@endforeach</select></label>
            <a class="cancel" href="{{ route('admin.merchandise.groups') }}">Kelola grup</a>
            <label>Nama produk<input name="name" required maxlength="255" value="{{ $value('name',$product->name??'') }}"></label>
            <label>Harga katalog (Rp)<input type="number" name="price" min="0" max="999999999999" step="1" value="{{ $value('price',$product->price??'') }}"></label>
            <label>Warna (pisahkan dengan koma)<input name="colors" maxlength="1000" value="{{ $value('colors',implode(', ',json_decode($product->colors??'[]',true)??[])) }}"></label>
            <label>Material / spesifikasi<textarea name="material" rows="3" maxlength="10000">{{ $value('material',$product->material??'') }}</textarea></label>
            <label>Catatan<textarea name="note" rows="3" maxlength="10000">{{ $value('note',$product->note??'') }}</textarea></label>
            <label>Sumber<input name="source" maxlength="255" value="{{ $value('source',$product->source??'GR Apparel & Merchandise Catalog') }}"></label>
        </section>
        <section class="panel">
            <h2>Foto dan pengaturan</h2>
            @include('admin.vehicles.media-select',['field'=>'media_id','label'=>'Foto produk','selected'=>$value('media_id',$product->media_id??null)])
            <label>Urutan<input name="sort_order" type="number" required min="0" max="100000" value="{{ $value('sort_order',$product->sort_order??0) }}"></label>
            <input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1" @checked($value('is_active',$product->is_active??false))> Aktif</label>
        </section>
    </div>
    <div class="vehicle-save"><button class="primary">Simpan Produk</button></div>
</form>
@if($product)
<section class="panel vehicle-colors">
    <h2>Ukuran, warna, dan Part Number</h2>
    <p class="muted">Harga varian hanya diisi bila berbeda dan sudah terverifikasi. Jika belum tersedia, kolom dibiarkan kosong.</p>
    <div class="table-scroll"><table><thead><tr><th>Jenis</th><th>Label</th><th>Part Number</th><th>Harga varian</th></tr></thead><tbody>
    @forelse($skus as $sku)
        <tr><td>{{ $types[$sku->type]??$sku->type }}</td><td>{{ $sku->label }}</td><td>{{ $sku->sku }}</td><td>{{ $sku->price!==null?'Rp'.number_format($sku->price,0,',','.'):'—' }}</td></tr>
    @empty<tr><td colspan="4">Part Number belum tersedia.</td></tr>@endforelse
    </tbody></table></div>
    <div class="vehicle-color-grid accessory-details">
        @foreach($skus as $sku)
        <details class="vehicle-color-card" @if(old('form')==='sku-'.$sku->id) open @endif><summary>{{ $sku->label }} · {{ $sku->sku }}</summary>
            @include('admin.merchandise.sku-form',['sku'=>$sku])
            <form method="post" action="{{ route('admin.merchandise.skus.destroy',[$product->id,$sku->id]) }}" inert data-confirm="Hapus nomor part?" data-subject="{{ $sku->sku }}" data-detail="Nomor part ini akan dihapus dari produk.">@csrf @method('DELETE')<button class="delete">Hapus</button></form>
        </details>
        @endforeach
        <details class="vehicle-color-card" @if(old('form')==='sku-new') open @endif><summary>+ Tambah Part Number</summary>@include('admin.merchandise.sku-form',['sku'=>null])</details>
    </div>
</section>
@else<p class="muted">Simpan produk terlebih dahulu untuk menambahkan Part Number.</p>@endif
@endsection

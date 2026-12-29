@extends('admin.layout')
@section('title','Merchandise')
@section('body-class','catalog-admin-list')
@section('content')
<div class="vehicle-heading"><div><h1>Merchandise</h1><p class="muted">{{ $items->total() }} produk</p></div><div class="actions"><a class="secondary merch-link" href="{{ route('admin.merchandise.groups') }}">Kelola grup</a><a class="vehicle-button" href="{{ route('admin.merchandise.create') }}">+ Tambah Produk</a></div></div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<section class="panel">
    <form class="media-filters" method="get" action="{{ route('admin.merchandise.index') }}">
        <input name="q" maxlength="150" aria-label="Cari merchandise" placeholder="Cari nama / part number..." value="{{ $filters['q']??'' }}">
        <select name="group_id" aria-label="Grup"><option value="">Semua grup</option>@foreach($groups as $group)<option value="{{ $group->id }}" @selected(($filters['group_id']??null)==$group->id)>{{ $group->title }}</option>@endforeach</select>
        <select name="category" aria-label="Kategori"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(($filters['category']??'')===$category)>{{ $category }}</option>@endforeach</select>
        <select name="status" aria-label="Status"><option value="">Semua status</option><option value="active" @selected(($filters['status']??'')==='active')>Aktif</option><option value="inactive" @selected(($filters['status']??'')==='inactive')>Nonaktif</option></select>
        <button class="secondary">Filter</button><a class="cancel" href="{{ route('admin.merchandise.index') }}">Reset</a>
    </form>
    <div class="table-scroll"><table class="vehicle-table catalog-list-table"><thead><tr><th>Produk</th><th>Grup</th><th>Warna</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @forelse($items as $item)
        <tr>
            <td><div class="vehicle-summary">@if($item->media_id)<img loading="lazy" decoding="async" src="{{ route('public.media',['id'=>$item->media_id,'w'=>480]) }}" alt="">@else<span class="vehicle-placeholder">—</span>@endif<strong>{{ $item->name }}</strong></div></td>
            <td>{{ $item->group_title }}<small>{{ $item->category }}</small></td>
            <td>{{ implode(', ',json_decode($item->colors??'[]',true)??[]) ?: '—' }}</td>
            <td class="accessory-price">{{ $item->price!==null?'Rp'.number_format($item->price,0,',','.'):'—' }}</td>
            <td><span class="vehicle-status {{ $item->is_active&&$item->group_active?'is-active':'' }}">{{ $item->is_active&&$item->group_active?'Aktif':'Nonaktif' }}</span>@if(!$item->group_active)<small>Grup nonaktif</small>@endif</td>
            <td><div class="catalog-row-actions"><a class="catalog-action" href="{{ route('admin.merchandise.edit',$item->id) }}" aria-label="Edit {{ $item->name }}" title="Edit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m16 3 5 5M4 20l4.5-1 12-12a2 2 0 0 0-4-4l-12 12L4 20Z"/></svg></a><form method="post" action="{{ route('admin.merchandise.destroy',$item->id) }}" inert data-confirm="Hapus produk?" data-subject="{{ $item->name }}" data-detail="Semua nomor part produk ini juga akan dihapus.">@csrf @method('DELETE')<button type="submit" class="delete catalog-action catalog-action-danger" aria-label="Hapus" title="Hapus"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg></button></form></div></td>
        </tr>
        @empty<tr><td colspan="6">Belum ada produk yang sesuai.</td></tr>@endforelse
    </tbody></table></div>
    @include('admin.partials.pagination')
</section>
@endsection

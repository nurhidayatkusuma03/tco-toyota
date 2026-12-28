@extends('admin.layout')
@section('title','Merchandise')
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
    <div class="table-scroll"><table><thead><tr><th>Produk</th><th>Grup</th><th>Warna</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @forelse($items as $item)
        <tr>
            <td><div class="vehicle-summary">@if($item->media_id)<img loading="lazy" src="{{ route('public.media',$item->media_id) }}" alt="">@else<span class="vehicle-placeholder">—</span>@endif<strong>{{ $item->name }}</strong></div></td>
            <td>{{ $item->group_title }}<small>{{ $item->category }}</small></td>
            <td>{{ implode(', ',json_decode($item->colors??'[]',true)??[]) ?: '—' }}</td>
            <td class="accessory-price">{{ $item->price!==null?'Rp'.number_format($item->price,0,',','.'):'—' }}</td>
            <td><span class="vehicle-status {{ $item->is_active&&$item->group_active?'is-active':'' }}">{{ $item->is_active&&$item->group_active?'Aktif':'Nonaktif' }}</span>@if(!$item->group_active)<small>Grup nonaktif</small>@endif</td>
            <td><div class="actions"><a href="{{ route('admin.merchandise.edit',$item->id) }}">Edit</a><form method="post" action="{{ route('admin.merchandise.destroy',$item->id) }}" onsubmit="return confirm('Hapus produk dan semua Part Number-nya?')">@csrf @method('DELETE')<button class="delete">Hapus</button></form></div></td>
        </tr>
        @empty<tr><td colspan="6">Belum ada produk yang sesuai.</td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span> @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif</div>
</section>
@endsection

@extends('admin.layout')
@section('title','Unit Kendaraan')
@section('content')
<div class="vehicle-heading"><div><h1>Unit Kendaraan</h1><p class="muted">{{ $items->total() }} model ditemukan</p></div><a class="vehicle-button" href="{{ route('admin.vehicles.create') }}">+ Tambah Unit</a></div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<section class="panel">
    <form class="media-filters" method="get" action="{{ route('admin.vehicles.index') }}">
        <input name="q" maxlength="150" aria-label="Cari unit" placeholder="Cari nama atau slug..." value="{{ $filters['q']??'' }}">
        <select name="category" aria-label="Kategori"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(($filters['category']??'')===$category)>{{ $category }}</option>@endforeach</select>
        <select name="status" aria-label="Status"><option value="">Semua status</option><option value="active" @selected(($filters['status']??'')==='active')>Aktif</option><option value="inactive" @selected(($filters['status']??'')==='inactive')>Nonaktif</option></select>
        <button type="submit" class="secondary">Filter</button>
        <a class="cancel" href="{{ route('admin.vehicles.index') }}">Reset</a>
    </form>
    <div class="table-scroll"><table class="vehicle-table"><thead><tr><th>Unit</th><th>Kategori</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($items as $item)
        <tr><td><div class="vehicle-summary">@if($item->poster_media_id || $item->hero_media_id)<img loading="lazy" src="{{ route('public.media',$item->poster_media_id ?: $item->hero_media_id) }}" alt="">@else<span class="vehicle-placeholder">—</span>@endif<div><strong>{{ $item->name }}</strong><small>{{ $item->slug }}</small></div></div></td><td>{{ $item->category }}</td><td>{{ $item->sort_order }}</td><td><span class="vehicle-status {{ $item->is_active?'is-active':'' }}">{{ $item->is_active?'Aktif':'Nonaktif' }}</span></td><td><div class="actions"><a href="{{ route('admin.vehicles.edit',$item->id) }}">Edit</a><form method="post" action="{{ route('admin.vehicles.destroy',$item->id) }}" onsubmit="return confirm('Hapus unit dan seluruh data warnanya?')">@csrf @method('DELETE')<button class="delete">Hapus</button></form></div></td></tr>
    @empty
        <tr><td colspan="5">Belum ada unit yang sesuai. Tambahkan unit untuk mengisi katalog.</td></tr>
    @endforelse
    </tbody></table></div>
    <div class="pagination">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span> @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif</div>
</section>
@endsection

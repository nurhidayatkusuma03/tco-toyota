@extends('admin.layout')
@section('title','Unit Kendaraan')
@section('content')
<div class="menu-page-heading page-list-heading vehicle-list-heading">
    <h1>Unit Kendaraan</h1>
    <a class="vehicle-button page-add-button" href="{{ route('admin.vehicles.create') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah Unit
    </a>
</div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach

<section class="panel vehicle-list-panel" aria-label="Daftar unit kendaraan">
    <form class="vehicle-list-filters" method="get" action="{{ route('admin.vehicles.index') }}">
        <div class="vehicle-list-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
            <input type="search" name="q" maxlength="150" aria-label="Cari unit" placeholder="Cari nama atau slug..." value="{{ $filters['q']??'' }}">
        </div>
        <select name="category" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach($categories as $category)<option value="{{ $category }}" @selected(($filters['category']??'')===$category)>{{ $category }}</option>@endforeach
        </select>
        <select name="status" aria-label="Status">
            <option value="">Semua status</option>
            <option value="active" @selected(($filters['status']??'')==='active')>Aktif</option>
            <option value="inactive" @selected(($filters['status']??'')==='inactive')>Nonaktif</option>
        </select>
        <button type="submit" class="secondary vehicle-filter-button">Filter</button>
        @if(!empty($filters['q']) || !empty($filters['category']) || !empty($filters['status']))
            <a class="vehicle-filter-reset" href="{{ route('admin.vehicles.index') }}">Reset</a>
        @endif
    </form>

    <div class="table-scroll page-table-scroll" tabindex="0" role="region" aria-label="Tabel unit kendaraan">
        <table class="vehicle-table vehicle-list-table">
            <colgroup><col class="vehicle-col-name"><col class="vehicle-col-category"><col class="vehicle-col-order"><col class="vehicle-col-status"><col class="vehicle-col-actions"></colgroup>
            <thead>
                <tr><th scope="col">Unit</th><th scope="col">Kategori</th><th scope="col">Urutan</th><th scope="col">Status</th><th scope="col">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td>
                        <div class="vehicle-summary">
                            @if($item->poster_media_id || $item->hero_media_id)
                                <img loading="lazy" src="{{ route('public.media',$item->poster_media_id ?: $item->hero_media_id) }}" alt="">
                            @else
                                <span class="vehicle-placeholder" aria-hidden="true">—</span>
                            @endif
                            <div class="vehicle-list-identity"><strong>{{ $item->name }}</strong><small>{{ $item->slug }}</small></div>
                        </div>
                    </td>
                    <td><span class="vehicle-category">{{ $item->category }}</span></td>
                    <td class="vehicle-order">{{ $item->sort_order }}</td>
                    <td><span class="vehicle-status {{ $item->is_active?'is-active':'' }}"><span class="page-state-dot" aria-hidden="true"></span>{{ $item->is_active?'Aktif':'Nonaktif' }}</span></td>
                    <td>
                        <div class="page-row-actions">
                            <a class="page-action-icon" href="{{ route('admin.vehicles.edit',$item->id) }}" title="Edit unit" aria-label="Edit {{ $item->name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.5-1 11-11a2.8 2.8 0 0 0-4-4l-11 11L4 20Z"/></svg></a>
                            @if($item->is_active)
                                <a class="page-action-icon" href="{{ route('public.detail',['unit'=>$item->slug]) }}" target="_blank" rel="noopener" title="Lihat unit di website" aria-label="Lihat {{ $item->name }} di website (tab baru)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M10 5H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4"/></svg></a>
                            @else
                                <button type="button" class="page-action-icon" disabled title="Unit nonaktif" aria-label="Unit {{ $item->name }} nonaktif"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M10 5H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4"/></svg></button>
                            @endif
                            <form method="post" action="{{ route('admin.vehicles.destroy',$item->id) }}" inert data-confirm="Hapus unit?" data-subject="{{ $item->name }}" data-detail="Seluruh variasi warna unit ini juga akan dihapus.">
                                @csrf @method('DELETE')
                                <button type="submit" class="page-action-icon page-action-delete" title="Hapus unit" aria-label="Hapus {{ $item->name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 10v6M14 10v6"/></svg></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="vehicle-list-empty">Belum ada unit yang sesuai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="vehicle-list-footer">
        <span class="muted vehicle-list-count">Menampilkan {{ $items->firstItem()??0 }}–{{ $items->lastItem()??0 }} dari {{ $items->total() }} unit</span>
        @include('admin.partials.pagination')
    </div>
</section>
@endsection

@extends('admin.layout')
@section('title','Media Library')
@section('content')
<div class="menu-page-heading media-library-heading">
    <div class="menu-editor-heading"><h1>Media Library</h1></div>
    <button type="button" class="vehicle-button" id="media-open-upload">+ Unggah gambar</button>
</div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<section class="panel media-library-panel">
    <div class="media-library-toolbar">
        <form class="media-filters" method="get" action="{{ route('admin.media.index') }}">
            <input aria-label="Cari gambar" name="q" placeholder="Cari nama gambar..." value="{{ $filters['q']??'' }}" maxlength="150">
            <select aria-label="Filter kategori" name="category"><option value="">Semua kategori</option>
                @foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(($filters['category']??'')===$key)>{{ $label }}</option>@endforeach
            </select>
            <button class="secondary" type="submit">Filter</button>
            @if(!empty($filters['q'])||!empty($filters['category']))<a class="cancel" href="{{ route('admin.media.index') }}">Reset</a>@endif
        </form>
        <span class="muted">{{ $items->total() }} gambar</span>
    </div>
    <form id="media-bulk-form" method="post" action="{{ route('admin.media.bulk-destroy') }}">@csrf @method('DELETE')
        <div class="media-bulk-bar">
            <label><input type="checkbox" id="media-select-all"> Pilih semua yang belum digunakan</label>
            <div class="media-bulk-actions"><span id="media-selected" aria-live="polite">0 dipilih</span><button type="submit" id="media-bulk-delete" class="page-action-delete secondary" disabled>Hapus terpilih</button></div>
        </div>
    </form>
    <div class="media-gallery media-gallery-wide">
        @forelse($items as $item)
            @php($inUse=isset($used[$item->id]))
            <article class="media-card">
                <div class="media-thumb-wrap">
                    @unless($inUse)<input class="media-card-check" type="checkbox" name="ids[]" value="{{ $item->id }}" form="media-bulk-form" aria-label="Pilih {{ $item->name }}">@endunless
                    <a class="media-thumb" href="{{ route('public.media',$item->id) }}" target="_blank" rel="noopener" aria-label="Lihat {{ $item->name }}"><img loading="lazy" src="{{ route('public.media',$item->id) }}" alt="{{ $item->alt_text ?? $item->name }}"></a>
                </div>
                <div class="media-info">
                    <strong title="{{ $item->name }}">{{ $item->name }}</strong>
                    <small class="muted">{{ $categories[$item->category] ?? $item->category }} · {{ number_format($item->size/1024,1,',','.') }} KB</small>
                    <div class="media-card-footer">
                        <span class="media-usage {{ $inUse?'is-used':'' }}">{{ $inUse?'Digunakan':'Belum digunakan' }}</span>
                        <div class="page-row-actions">
                            <a class="page-action-icon" href="{{ route('admin.media.edit',$item->id) }}" title="Edit" aria-label="Edit {{ $item->name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.5-1 11-11a2.8 2.8 0 0 0-4-4l-11 11L4 20Z"/></svg></a>
                            <a class="page-action-icon" href="{{ route('public.media',$item->id) }}" target="_blank" rel="noopener" title="Lihat gambar" aria-label="Lihat {{ $item->name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M10 5H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4"/></svg></a>
                            <form method="post" action="{{ route('admin.media.destroy',$item->id) }}" onsubmit="return confirm('Hapus gambar ini?')">@csrf @method('DELETE')
                                <button type="submit" class="page-action-icon page-action-delete" @disabled($inUse) title="{{ $inUse?'Gambar masih digunakan':'Hapus gambar' }}" aria-label="Hapus {{ $item->name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 10v6M14 10v6"/></svg></button>
                            </form>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <p class="muted media-empty">Belum ada gambar yang sesuai.</p>
        @endforelse
    </div>
    @if($items->hasPages())<div class="pagination media-pagination">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span> @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif</div>@endif
</section>
<dialog class="media-dialog" id="media-upload-dialog" aria-labelledby="media-upload-title">
    <div class="media-dialog-head"><h2 id="media-upload-title">Unggah gambar</h2><button type="button" class="media-dialog-close" data-dialog-close aria-label="Tutup">×</button></div>
    <form method="post" enctype="multipart/form-data" action="{{ route('admin.media.store') }}">@csrf
        <label class="media-drop-zone" data-library-drop><input type="file" name="files[]" accept="image/jpeg,image/png,image/webp" required multiple><strong>Pilih atau tarik gambar ke sini</strong><span>JPG, PNG, WEBP · Maks. 10 gambar, 5 MB per gambar</span></label>
        <p id="media-upload-files" class="muted" aria-live="polite"></p>
        <label>Kategori<select name="category" required>@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(old('category',$filters['category']??'other')===$key)>{{ $label }}</option>@endforeach</select></label>
        <p class="muted media-note">Resolusi maksimal 6000 × 6000 piksel. Media dapat dilihat publik.</p>
        <div class="media-dialog-actions"><button type="button" class="secondary" data-dialog-close>Batal</button><button class="primary" type="submit">Unggah</button></div>
    </form>
</dialog>
@if($editing)
<dialog class="media-dialog" id="media-edit-dialog" aria-labelledby="media-edit-title">
    <div class="media-dialog-head"><h2 id="media-edit-title">Edit media</h2><a class="media-dialog-close" href="{{ route('admin.media.index') }}" aria-label="Tutup">×</a></div>
    <img class="media-preview" src="{{ route('public.media',$editing->id) }}" alt="{{ $editing->alt_text??'' }}">
    <form method="post" enctype="multipart/form-data" action="{{ route('admin.media.update',$editing->id) }}">@csrf @method('PUT')
        <label>Nama<input name="name" maxlength="255" required value="{{ old('name',$editing->name) }}"></label>
        <label>Alt text<input name="alt_text" maxlength="255" value="{{ old('alt_text',$editing->alt_text) }}" placeholder="Deskripsi gambar"></label>
        <label>Kategori<select name="category" required>@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(old('category',$editing->category)===$key)>{{ $label }}</option>@endforeach</select></label>
        <label>Ganti gambar<input type="file" name="file" accept="image/jpeg,image/png,image/webp"></label>
        <p class="muted media-note">Tautan tetap sama. Penggantian gambar juga memengaruhi halaman yang memakai gambar ini.</p>
        <div class="media-dialog-actions"><a class="menu-secondary-link" href="{{ route('admin.media.index') }}">Batal</a><button type="submit" class="primary">Simpan perubahan</button></div>
    </form>
</dialog>
@endif
<script src="{{ asset('assets/js/admin-media-library.js') }}" defer></script>
@endsection

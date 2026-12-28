@extends('admin.layout')
@section('title','Media Library')
@section('content')
<h1>Media Library</h1>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<div class="cms-grid media-layout">
    <section class="panel">
        <h2>{{ $editing ? 'Edit media' : 'Unggah gambar' }}</h2>
        @if($editing)
            <img class="media-preview" src="{{ route('public.media',$editing->id) }}" alt="{{ $editing->alt_text ?? '' }}">
            <form method="post" enctype="multipart/form-data" action="{{ route('admin.media.update',$editing->id) }}">
                @csrf @method('PUT')
                <label>Nama<input name="name" maxlength="255" required value="{{ old('name',$editing->name) }}"></label>
                <label>Alt text<input name="alt_text" maxlength="255" value="{{ old('alt_text',$editing->alt_text) }}" placeholder="Deskripsi gambar"></label>
                <label>Ganti gambar<input type="file" name="file" accept="image/jpeg,image/png,image/webp"></label>
                <p class="muted media-note">Kosongkan jika tidak ingin mengganti file. Tautan gambar tetap sama.</p>
        @else
            <form method="post" enctype="multipart/form-data" action="{{ route('admin.media.store') }}">
                @csrf
                <label>Pilih gambar<input type="file" name="files[]" accept="image/jpeg,image/png,image/webp" required multiple></label>
                <p class="muted media-note">JPG, PNG, WEBP. Maksimal 10 gambar, masing-masing 5 MB dan 6000 × 6000 piksel. Media dapat dilihat publik.</p>
        @endif
                <label>Kategori<select name="category" required>
                    @foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(old('category',$editing->category??'other')===$key)>{{ $label }}</option>@endforeach
                </select></label>
                <button type="submit" class="primary">{{ $editing?'Simpan perubahan':'Unggah' }}</button>
                @if($editing)<a class="cancel" href="{{ route('admin.media.index') }}">Batal</a>@endif
            </form>
    </section>
    <section class="panel">
        <div class="media-heading"><h2>Galeri gambar</h2><span class="muted">{{ $items->total() }} gambar</span></div>
        <form class="media-filters" method="get" action="{{ route('admin.media.index') }}">
            <input aria-label="Cari gambar" name="q" placeholder="Cari nama gambar..." value="{{ $filters['q']??'' }}" maxlength="150">
            <select aria-label="Filter kategori" name="category"><option value="">Semua kategori</option>
                @foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(($filters['category']??'')===$key)>{{ $label }}</option>@endforeach
            </select>
            <button class="secondary" type="submit">Filter</button>
            @if(!empty($filters['q'])||!empty($filters['category']))<a class="cancel" href="{{ route('admin.media.index') }}">Reset</a>@endif
        </form>
        <div class="media-gallery">
            @forelse($items as $item)
                <article class="media-card">
                    <a class="media-thumb" href="{{ route('public.media',$item->id) }}" target="_blank" rel="noopener" aria-label="Lihat {{ $item->name }}"><img loading="lazy" src="{{ route('public.media',$item->id) }}" alt="{{ $item->alt_text ?? $item->name }}"></a>
                    <div class="media-info">
                        <strong title="{{ $item->name }}">{{ $item->name }}</strong>
                        <small class="muted">{{ $categories[$item->category] ?? $item->category }} · {{ number_format($item->size/1024,1,',','.') }} KB</small>
                        <div class="actions">
                            <a href="{{ route('admin.media.edit',$item->id) }}">Edit</a>
                            <a href="{{ route('public.media',$item->id) }}" target="_blank" rel="noopener">Lihat</a>
                            <form method="post" action="{{ route('admin.media.destroy',$item->id) }}" onsubmit="return confirm('Hapus gambar ini?')">
                                @csrf @method('DELETE')<button class="delete" type="submit">Hapus</button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <p class="muted">{{ $items->total() ? 'Tidak ada gambar pada halaman ini.' : 'Belum ada gambar yang sesuai.' }}</p>
            @endforelse
        </div>
        <div class="pagination">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span> @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif</div>
    </section>
</div>
@endsection

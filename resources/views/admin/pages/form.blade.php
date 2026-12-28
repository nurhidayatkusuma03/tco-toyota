@extends('admin.layout')
@section('title',$editing?'Edit Halaman':'Tambah Halaman')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/page-builder.css') }}">
<div class="menu-page-heading"><div class="menu-editor-heading"><a class="menu-back-box" aria-label="Kembali" href="{{ route('admin.cms.index','pages') }}"><span class="menu-back-chevron" aria-hidden="true"></span></a><h1>@yield('title')</h1></div>
    @if($editing && $editing->published_at)<a class="menu-secondary-link" href="{{ route('public.page',$editing->slug) }}" target="_blank" rel="noopener">Lihat halaman ↗</a>@endif
</div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<form id="page-editor" action="{{ $editing?route('admin.cms.update',['pages',$editing->id]):route('admin.cms.store','pages') }}" method="post">
    @csrf @if($editing) @method('PUT') @endif
    <input type="hidden" name="blocks" id="builder-data" value="{{ old('blocks',json_encode($blocks,JSON_UNESCAPED_UNICODE)) }}">
    <section class="panel pb-page-settings">
        <div><label for="page-title">Judul halaman</label><input required id="page-title" name="title" maxlength="255" value="{{ old('title',$editing->title??'') }}" placeholder="Contoh: Ban Toyota"></div>
        <div><label for="page-slug">Alamat halaman</label><div class="pb-slug"><span>/pages/</span><input required id="page-slug" name="slug" maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug',$editing->slug??'') }}" placeholder="ban"></div></div>
        <div class="pb-publish-actions"><button class="menu-secondary-link" type="submit" name="published" value="0">Simpan Draft</button><button class="primary" type="submit" name="published" value="1">Publikasikan</button></div>
    </section>
    <div class="pb-workbench">
        <section class="panel pb-block-editor">
            <div class="pb-pane-head"><h2>Komponen Halaman</h2><a class="menu-secondary-link" href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">Media Library ↗</a><button class="secondary pb-media-reload" type="button" id="builder-media-refresh">Muat ulang gambar</button></div>
            <div class="pb-add"><select id="builder-type" aria-label="Jenis komponen">@foreach($types as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select><button class="vehicle-button" type="button" id="builder-add">+ Tambah</button></div>
            <div id="builder-blocks"></div>
            <noscript><p class="error">Aktifkan JavaScript untuk mengedit halaman.</p></noscript>
        </section>
        <section class="panel pb-preview">
            <div class="pb-pane-head"><h2>Pratinjau</h2><div class="pb-preview-controls"><button type="button" class="secondary" id="pb-desktop" aria-pressed="true">Desktop</button><button type="button" class="secondary" id="pb-mobile" aria-pressed="false">Mobile</button><button type="button" class="menu-secondary-link" id="pb-refresh">Perbarui</button></div></div>
            <p class="pb-preview-status" id="pb-preview-status" role="status">Memuat pratinjau halaman…</p>
            <div id="pb-preview-wrap" class="pb-preview-wrap"><iframe title="Pratinjau halaman" id="pb-preview-frame" sandbox="allow-scripts" referrerpolicy="same-origin"></iframe></div>
        </section>
    </div>
</form>
<script>
window.TCO_PAGE_BUILDER = {{ Illuminate\Support\Js::from(['types'=>$types,'media'=>$media,'preview'=>route('admin.cms.page.preview'),'editing'=>(bool)$editing,'published'=>!empty($editing->published_at),'mediaOptions'=>route('admin.cms.page.media')]) }};
</script>
<script src="{{ asset('assets/js/admin-card-editor.js') }}" defer></script>
<script src="{{ asset('assets/js/admin-page-builder.js') }}" defer></script>
@endsection

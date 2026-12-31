@extends('admin.layout')
@section('title',$editing?'Edit Halaman':'Tambah Halaman')
@section('body-class','builder-mode')
@section('content')

@php($onHome = in_array(old('placement',request('placement',$editing->placement??'standalone')),['home','both'],true))
<div class="builder-toolbar">
    <div class="menu-editor-heading"><a class="menu-back-box" aria-label="Kembali" href="{{ $onHome ? route('admin.cms.home') : route('admin.cms.index','pages') }}"><span class="menu-back-chevron" aria-hidden="true"></span></a><div class="builder-title"><span>Page Builder</span><h1>{{ $editing->title ?? request('title','Tambah Halaman') }}</h1></div></div>
    @include('admin.pages.partials.preview-devices')
    <div class="native-toolbar-actions pb-publish-actions">
        @if($editing && $editing->published_at)<a class="menu-secondary-link" href="{{ ($editing->placement??'')==='home' ? route('public.home').'#page-'.$editing->id : route('public.page',$editing->slug) }}" target="_blank" rel="noopener">Lihat</a>@endif
        <button class="menu-secondary-link" type="submit" form="page-editor" name="published" value="0" @if($editing && $editing->published_at) inert data-confirm="Jadikan draf?" data-subject="{{ $editing->title }}" data-detail="Halaman dan tautan menunya akan disembunyikan dari pengunjung hingga diterbitkan kembali." data-action="Jadikan draf" @endif>Draft</button><button class="primary native-save" type="submit" form="page-editor" name="published" value="1">Publikasikan</button>
    </div>
</div>
@include('admin.pages.partials.panel-switch')
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<form id="page-editor" action="{{ $editing?route('admin.cms.update',['pages',$editing->id]):route('admin.cms.store','pages') }}" method="post">
    @csrf @if($editing) @method('PUT') @endif
    <input type="hidden" name="blocks" id="builder-data" value="{{ old('blocks',json_encode($blocks,JSON_UNESCAPED_UNICODE)) }}">
    <div class="pb-workbench builder-workbench">
        <section class="panel builder-pane builder-outline" data-builder-pane="outline">
            <div class="builder-pane-heading"><h2>Komponen</h2></div>
            <input type="search" class="component-search" placeholder="Cari komponen" aria-label="Cari komponen" data-component-search>
            <div class="builder-outline-scroll">
                <p data-no-components hidden role="status">Komponen tidak ditemukan.</p><div class="builder-palette" aria-label="Tambah komponen">
                    @foreach($types as $key=>$label)
                    <button type="button" data-add-block="{{ $key }}" class="builder-palette-tile">{{ $label }}<svg class="canvas-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg></button>
                    @endforeach
                </div>
                <h3 class="builder-layer-title">Struktur halaman</h3>
                <div id="builder-blocks"></div>
                <noscript><p class="error">Aktifkan JavaScript untuk mengedit halaman.</p></noscript>
            </div>
            <div class="builder-outline-foot"><a class="menu-secondary-link" href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">Media Library</a><button class="secondary pb-media-reload" type="button" id="builder-media-refresh">Segarkan media</button></div>
        </section>
        <section class="panel pb-preview builder-pane builder-canvas" data-builder-pane="canvas">
            <div class="builder-canvas-head"><button type="button" class="canvas-expand" aria-pressed="false" data-expand-canvas>Perluas</button>@include('admin.pages.partials.canvas-tools')<p class="pb-preview-status"  id="pb-preview-status" role="status">Memuat pratinjau…</p><button type="button" class="builder-icon-action" id="pb-refresh" title="Perbarui pratinjau" aria-label="Perbarui pratinjau"><svg class="canvas-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4v6h-6M20 10a8 8 0 1 0-1 7"/></svg></button></div>
            <div id="pb-preview-wrap" class="pb-preview-wrap"><iframe title="Pratinjau halaman" id="pb-preview-frame" sandbox="allow-scripts" referrerpolicy="same-origin"></iframe></div>
        </section>
        <section class="panel builder-pane builder-properties" data-builder-pane="properties">
            <div class="builder-pane-heading"><h2>Properti</h2></div>
            <div class="builder-properties-scroll">
                <div class="builder-page-details">
                    <div class="native-field"><label for="page-title">Judul halaman</label><input required id="page-title" name="title" maxlength="255" value="{{ old('title',$editing->title??request('title','')) }}"></div>
                    <div class="native-field"><label for="page-slug">Alamat halaman</label><div class="pb-slug"><span>/pages/</span><input required id="page-slug" name="slug" maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug',$editing->slug??\Illuminate\Support\Str::slug(request('title',''))) }}" placeholder="Huruf kecil, angka, dan tanda hubung"></div></div>
                    @php($placement=old('placement',request('placement')==='both'?'both':($editing->placement??(request('placement')==='home'?'home':'standalone'))))
                    <div class="native-field">
                        <label for="page-placement">Penempatan halaman</label>
                        <select name="placement" id="page-placement">
                            @foreach(['standalone'=>'Halaman terpisah','home'=>'Halaman utama','both'=>'Keduanya'] as $value=>$label)
                                <option value="{{ $value }}" @selected($placement===$value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="native-hint">@if(request('placement')==='both' && ($editing->placement??'')==='standalone')
                                Klik Publikasikan untuk menampilkan konten ini di halaman utama. Tautan lama tetap aktif.
                            @else
                                Setelah halaman diterbitkan, Anda dapat mengatur urutan konten di Kelola Website → Susunan Home.
                            @endif</p>
                    </div>
                    <input type="hidden" name="show_menu" value="0">
                    <label class="placement-toggle"><input type="checkbox" name="show_menu" value="1" @checked(old('show_menu',$menuLink->is_active??request()->boolean('show_menu')))>
                        {{ ($menuLink->parent_id??null)?'Tampilkan di submenu':'Tampilkan di menu navigasi' }}
                    </label>
                    @if($menuLink)<small class="native-hint">Tautan menu · {{ $menuLink->label }}</small>@endif
                </div>
                <div id="builder-properties"></div>
            </div>
        </section>
    </div>
</form>
<script>
window.TCO_PAGE_BUILDER = {{ Illuminate\Support\Js::from(['collection'=>\App\Support\PageBuilder::collection(),'types'=>$types,'media'=>$media,'preview'=>route('admin.cms.page.preview'),'pageId'=>$editing->id??null,'editing'=>(bool)$editing,'published'=>!empty($editing->published_at),'mediaOptions'=>route('admin.cms.page.media')]) }};
</script>
<template id="text-options">@include('admin.pages.text-controls')</template>
<script src="{{ asset('assets/js/admin-builder-shell.js') }}?v=3" defer></script>
<script src="{{ asset('assets/js/admin-card-editor.js') }}?v={{ filemtime(public_path('assets/js/admin-card-editor.js')) }}" defer></script>
<script src="{{ asset('assets/js/admin-page-builder.js') }}?v={{ filemtime(public_path('assets/js/admin-page-builder.js')) }}" defer></script>
@endsection

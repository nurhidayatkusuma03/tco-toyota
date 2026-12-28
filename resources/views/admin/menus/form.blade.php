@extends('admin.layout')
@section('title', $editing ? 'Edit Menu' : 'Tambah Menu')
@section('content')
<div class="menu-page-heading">
    <div><a class="menu-back" href="{{ route('admin.cms.index','menus') }}">← Kembali ke Manajemen Menu</a><h1>@yield('title')</h1></div>
</div>
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
@php
    $savedDestination = $editing ? ($editing->page_id ? 'page:'.$editing->page_id : (isset($sections[$editing->url]) ? 'section:'.$editing->url : 'custom')) : '';
    $destination=old('destination',$savedDestination);
@endphp
<section class="panel menu-form-panel">
    <form method="post" action="{{ $editing?route('admin.cms.update',['menus',$editing->id]):route('admin.cms.store','menus') }}" id="menu-editor">
        @csrf @if($editing) @method('PUT') @endif
        <label for="menu-label">Nama menu</label>
        <input id="menu-label" name="label" required maxlength="255" placeholder="Contoh: Ban" value="{{ old('label',$editing->label??'') }}">
        <label for="menu-destination">Tujuan menu</label>
        <select name="destination" id="menu-destination" required>
            <option value="">Pilih tujuan</option>
            <optgroup label="Bagian website">
                @foreach($sections as $anchor=>$label)<option value="section:{{ $anchor }}" @selected($destination==='section:'.$anchor)>{{ $label }}</option>@endforeach
            </optgroup>
            @if($pages->isNotEmpty())
                <optgroup label="Halaman website">
                    @foreach($pages as $page)<option value="page:{{ $page->id }}" @selected($destination==='page:'.$page->id)>{{ $page->title }}{{ !$page->published_at || \Illuminate\Support\Carbon::parse($page->published_at)->isFuture() ? ' (belum terbit)' : '' }}</option>@endforeach
                </optgroup>
            @endif
            <option value="custom" @selected($destination==='custom')>URL lainnya</option>
        </select>
        <div id="menu-custom-field">
            <label for="menu-custom-url">URL tujuan</label>
            <input id="menu-custom-url" name="custom_url" maxlength="2048" placeholder="/ban atau https://..." value="{{ old('custom_url',$savedDestination==='custom'?$editing->url:'') }}">
        </div>
        <p class="menu-field-note">Halaman baru dibuat di <a href="{{ route('admin.cms.index','pages') }}">Manajemen Halaman</a>. Halaman yang belum terbit tidak tampil di website.</p>
        <label for="menu-parent">Posisi menu</label>
        <select name="parent_id" id="menu-parent">
            <option value="">Menu utama</option>
            @unless($hasChildren)
                @foreach($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id',$editing->parent_id??null)==$parent->id)>Submenu dari {{ $parent->label }}</option>@endforeach
            @endunless
        </select>
        <fieldset class="menu-status-field">
            <legend>Tampilkan di website</legend>
            <label class="menu-toggle"><input type="hidden" name="is_active" value="0"><input type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active',$editing->is_active??true))><span>Aktif</span></label>
        </fieldset>
        <div class="menu-form-actions"><a class="menu-secondary-link" href="{{ route('admin.cms.index','menus') }}">Batal</a><button class="primary">Simpan Menu</button></div>
    </form>
</section>
<script src="{{ asset('assets/js/admin-menu.js') }}" defer></script>
@endsection

@extends('admin.layout')
@section('title', $editing ? 'Edit Menu' : 'Tambah Menu')
@section('content')
<div class="menu-page-heading">
    <div class="menu-editor-heading">
        <a class="menu-back-box" href="{{ route('admin.cms.index','menus') }}" aria-label="Kembali ke Manajemen Menu" title="Kembali ke Manajemen Menu"><span class="menu-back-chevron" aria-hidden="true"></span></a>
        <h1>@yield('title')</h1>
    </div>
</div>
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
@php
    $savedDestination = $editing ? ($editing->page_id ? 'page:'.$editing->page_id : (isset($sections[$editing->url]) ? 'section:'.$editing->url : 'custom')) : '';
    $destination=old('destination',$savedDestination);
@endphp
<section class="panel menu-form-panel">
    <form method="post" action="{{ $editing?route('admin.cms.update',['menus',$editing->id]):route('admin.cms.store','menus') }}" id="menu-editor">
        @csrf @if($editing) @method('PUT') @endif
        <div class="menu-editor-grid">
        <div class="menu-editor-field">
        <label for="menu-label">Nama menu</label>
        <input id="menu-label" name="label" required maxlength="255" placeholder="Contoh: Ban" value="{{ old('label',$editing->label??'') }}">
        </div>
        <div class="menu-editor-field">
        <label for="menu-destination">Tujuan menu</label>
        <select name="destination" id="menu-destination" required>
            <option value="">Pilih tujuan</option>
            <optgroup label="Bagian website">
                @foreach($sections as $anchor=>$label)<option value="section:{{ $anchor }}" @selected($destination==='section:'.$anchor)>{{ $label }}</option>@endforeach
            </optgroup>
            @if($pages->isNotEmpty())
                <optgroup label="Halaman website">
                    @foreach($pages as $page)<option value="page:{{ $page->id }}" data-draft="{{ !$page->published_at || \Illuminate\Support\Carbon::parse($page->published_at)->isFuture() ? '1' : '0' }}" @selected($destination==='page:'.$page->id)>{{ $page->title }}{{ !$page->published_at || \Illuminate\Support\Carbon::parse($page->published_at)->isFuture() ? ' (belum terbit)' : '' }}</option>@endforeach
                </optgroup>
            @endif
            <option value="custom" @selected($destination==='custom')>URL lainnya</option>
        </select>
        <p class="menu-draft-note" id="menu-draft-note" hidden>Halaman belum terbit, sehingga menu ini tidak akan tampil.</p>
        </div>
        <div id="menu-custom-field" class="menu-editor-field menu-editor-wide" @if($destination!=='custom') hidden @endif>
            <label for="menu-custom-url">URL tujuan</label>
            <input id="menu-custom-url" name="custom_url" maxlength="2048" placeholder="/ban atau https://..." value="{{ old('custom_url',$savedDestination==='custom'?$editing->url:'') }}">
        </div>
        <p class="menu-field-note menu-editor-wide">Butuh halaman baru? <a href="{{ route('admin.cms.home').'#new-page' }}">Tambah halaman dan isi kontennya</a></p>
        <div class="menu-editor-field">
        <label for="menu-parent">Posisi menu</label>
        <select name="parent_id" id="menu-parent">
            <option value="">Menu utama</option>
            @unless($hasChildren)
                @foreach($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id',$editing->parent_id??null)==$parent->id)>Submenu dari {{ $parent->label }}</option>@endforeach
            @endunless
        </select>
        </div>
        <fieldset class="menu-status-field">
            <legend>Tampilkan di website</legend>
            <label class="menu-toggle"><input type="hidden" name="is_active" value="0"><input type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active',$editing->is_active??true))><span id="menu-status-text">{{ old('is_active',$editing->is_active??true)?'Aktif':'Nonaktif' }}</span></label>
        </fieldset>
        </div>
        <div class="menu-form-actions"><a class="menu-secondary-link" href="{{ route('admin.cms.index','menus') }}">Batal</a><button class="primary">Simpan Menu</button></div>
    </form>
</section>
<script src="{{ asset('assets/js/admin-menu.js') }}" defer></script>
@endsection

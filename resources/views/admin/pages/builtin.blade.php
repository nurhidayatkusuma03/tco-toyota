@extends('admin.layout')
@section('title','Edit Layout · '.$definition['title'])
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/page-builder.css') }}">
<div class="menu-page-heading"><div class="menu-editor-heading"><a class="menu-back-box" href="{{ route('admin.cms.index','pages') }}" aria-label="Kembali"><span class="menu-back-chevron" aria-hidden="true"></span></a><h1>Edit Layout · {{ $definition['title'] }}</h1></div><a class="menu-secondary-link" href="{{ $publicUrl }}" target="_blank" rel="noopener">Lihat halaman ↗</a></div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<form id="builtin-editor" action="{{ route('admin.builtin.update',$key) }}" method="post" data-preview="{{ route('admin.builtin.preview',$key) }}">
    @csrf @method('PUT')
    <div class="pb-workbench">
        <section class="panel pb-block-editor">
            <div class="pb-pane-head"><h2>Komponen Halaman</h2><span class="vehicle-status is-active">Terbit</span></div>
            <p class="menu-field-note">Komponen sistem tetap tersedia agar fungsi katalog dan navigasi tidak rusak. Data produk diubah melalui menu Katalog.</p>
            <div id="builtin-sections">
            @foreach(old('order',$layout['order']) as $id)
                @continue(!isset($definition['sections'][$id]))
                <section class="pb-block" id="native-{{ $id }}" data-section="{{ $id }}">
                    <input type="hidden" name="order[]" value="{{ $id }}">
                    <div class="pb-block-head">
                        <strong>{{ $definition['sections'][$id]['label'] }}</strong>
                        @if($key==='home' && $id!=='home')
                        <button type="button" data-move="-1" aria-label="Naikkan komponen">↑</button><button type="button" data-move="1" aria-label="Turunkan komponen">↓</button>
                        @endif
                    </div>
                    <div class="pb-block-body">
                        @foreach($definition['sections'][$id]['fields'] as $name=>$spec)
                            <label class="pb-field" for="native-field-{{ $name }}">{{ $spec[0] }}</label>
                            @if($spec[2]==='textarea')
                            <textarea id="native-field-{{ $name }}" name="fields[{{ $name }}]" required maxlength="5000" rows="3">{{ old('fields.'.$name,$layout['fields'][$name]) }}</textarea>
                            @else
                            <input id="native-field-{{ $name }}" name="fields[{{ $name }}]" required type="{{ $spec[2] }}" maxlength="{{ $spec[2]==='url'?2048:255 }}" value="{{ old('fields.'.$name,$layout['fields'][$name]) }}">
                            @endif
                        @endforeach
                        @if(in_array($id,['katalog','merchandise','products'],true))
                            <label class="pb-field" for="native-columns-{{ $id }}">Kolom katalog (desktop)</label>
                            <select id="native-columns-{{ $id }}" name="columns[{{ $id }}]">@foreach(['default'=>'Bawaan','2'=>'2 kolom','3'=>'3 kolom','4'=>'4 kolom'] as $value=>$label)<option value="{{ $value }}" @selected((string)old('columns.'.$id,$layout['columns'][$id])===(string)$value)>{{ $label }}</option>@endforeach</select>
                        @endif
                        @if($key==='home' && $id==='home')
                            <label class="pb-field" for="native-hero-media">Gambar banner</label>
                            <select id="native-hero-media" name="hero_media_id"><option value="">Gambar bawaan</option>@foreach($media as $m)<option value="{{ $m->id }}" @selected((string)old('hero_media_id',$layout['hero_media_id'])===(string)$m->id)>{{ $m->name }}</option>@endforeach</select>
                            <a href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">Media Library ↗</a>
                        @endif
                    </div>
                </section>
            @endforeach
            </div>
            <div class="menu-form-actions"><button class="primary" type="submit">Simpan perubahan</button></div>
        </section>
        <section class="panel pb-preview">
            <div class="pb-pane-head"><h2>Pratinjau</h2><div class="pb-preview-controls"><button type="button" class="secondary" id="pb-desktop" aria-pressed="true">Desktop</button><button type="button" class="secondary" id="pb-mobile" aria-pressed="false">Mobile</button><button type="button" class="menu-secondary-link" id="pb-refresh">Perbarui</button></div></div>
            <p class="pb-preview-status" id="pb-preview-status" role="status">Memuat pratinjau…</p>
            <div id="pb-preview-wrap" class="pb-preview-wrap"><iframe title="Pratinjau halaman bawaan" id="pb-preview-frame" sandbox="allow-scripts" referrerpolicy="same-origin"></iframe></div>
        </section>
    </div>
</form>
<script src="{{ asset('assets/js/admin-builtin-page.js') }}" defer></script>
@endsection

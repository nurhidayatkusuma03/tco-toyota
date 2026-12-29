@extends('admin.layout')
@section('title','Edit Layout · '.$definition['title'])
@section('body-class','builder-mode')
@section('content')

<div class="builder-toolbar native-editor-toolbar">
    <div class="menu-editor-heading"><a class="menu-back-box" href="{{ route('admin.cms.index','pages') }}" aria-label="Kembali"><span class="menu-back-chevron" aria-hidden="true"></span></a><div class="builder-title"><span>Page Builder</span><h1>{{ $definition['title'] }}</h1></div></div>
    @include('admin.pages.partials.preview-devices')
    <div class="native-toolbar-actions">
        <a class="menu-secondary-link" href="{{ $publicUrl }}" target="_blank" rel="noopener">Lihat halaman</a>
        <button class="primary native-save" type="submit" form="builtin-editor">Simpan perubahan</button>
    </div>
</div>
@include('admin.pages.partials.panel-switch')
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
@php
    $order=old('order',$layout['order']);
    if (!is_array($order) || !array_is_list($order) || count($order)!==count($definition['sections']) || count(array_unique(array_filter($order,'is_string')))!==count($definition['sections']) || array_diff(array_keys($definition['sections']),array_filter($order,'is_string')) || ($order[0]??null)!==array_key_first($definition['sections'])) $order=$layout['order'];
@endphp
<form id="builtin-editor" action="{{ route('admin.builtin.update',$key) }}" method="post" data-preview="{{ route('admin.builtin.preview',$key) }}">
    @csrf @method('PUT')
    <input type="hidden" id="canvas-positions" name="positions" value="{{ old('positions',json_encode($layout['positions']??[])) }}">
    <div class="native-workbench builder-workbench">
        <section class="panel builder-pane builder-outline" data-builder-pane="outline">
            <div class="native-outline">
                <div class="native-pane-heading"><h2>Komponen halaman</h2></div>
                @if($key==='home')<p class="native-hint">Urutan bagian mengikuti menu utama. Tarik untuk mengubah keduanya.</p>
                <div class="home-actions">
                    <a href="{{ route('admin.cms.page.create',['placement'=>'home']) }}" class="menu-secondary-link">Tambah bagian</a>
                    @if($availablePages->isNotEmpty())
                    <details class="home-picker"><summary>Pilih halaman yang ada</summary>
                        <p class="native-hint">Buka halaman, lalu publikasikan dengan opsi Keduanya. Muat ulang editor Home setelah menyimpan.</p>
                        @foreach($availablePages as $candidate)
                            <a href="{{ route('admin.cms.edit',['pages',$candidate->id,'placement'=>'both']) }}" target="_blank" rel="noopener">{{ $candidate->title }}</a>
                        @endforeach
                    </details>
                    @endif
                </div>@endif
                <div id="builtin-sections" aria-label="Urutan komponen">
                    @foreach($order as $id)
                    <div class="native-row" id="native-{{ $id }}" data-section="{{ $id }}" data-movable="{{ $key==='home' && $id!=='home'?'1':'0' }}">
                        <input type="hidden" name="order[]" value="{{ $id }}">
                        @if($key==='home' && $id!=='home')
                        <button type="button" class="native-grip" data-grip title="Tarik untuk mengubah urutan" aria-label="Geser {{ $definition['sections'][$id]['label'] }}"><svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="7" cy="5" r="1.4"/><circle cx="13" cy="5" r="1.4"/><circle cx="7" cy="10" r="1.4"/><circle cx="13" cy="10" r="1.4"/><circle cx="7" cy="15" r="1.4"/><circle cx="13" cy="15" r="1.4"/></svg></button>
                        @else
                        <span class="native-lock" title="Posisi tetap"><svg viewBox="0 0 20 20" aria-hidden="true"><rect x="5" y="9" width="10" height="8" rx="2"/><path d="M7 9V6a3 3 0 0 1 6 0v3"/></svg></span>
                        @endif
                        <button type="button" class="native-row-select" data-select="{{ $id }}" aria-controls="native-panel-{{ $id }}" aria-pressed="false">{{ $definition['sections'][$id]['label'] }}</button>
                        @if($key==='home' && $id!=='home')
                        <div class="native-order-buttons"><button type="button" data-move="-1" title="Naikkan" aria-label="Naikkan {{ $definition['sections'][$id]['label'] }}"></button><button type="button" data-move="1" title="Turunkan" aria-label="Turunkan {{ $definition['sections'][$id]['label'] }}"></button></div>
                        @endif
                    </div>
                    @endforeach
                </div>
                <p class="native-sr-only" id="native-order-announcement" aria-live="polite"></p>
            </div>
            <div class="builder-outline-foot"><a class="menu-secondary-link" href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">Media Library</a></div>
        </section>
        <section class="panel native-preview builder-pane builder-canvas" data-builder-pane="canvas">
            <div class="builder-canvas-head"><button type="button" class="canvas-expand" aria-pressed="false" data-expand-canvas>Perluas</button>@include('admin.pages.partials.canvas-tools')<p class="pb-preview-status"  id="pb-preview-status" role="status">Memuat pratinjau…</p><button type="button" class="builder-icon-action" id="pb-refresh" title="Perbarui pratinjau" aria-label="Perbarui pratinjau"><svg class="canvas-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4v6h-6M20 10a8 8 0 1 0-1 7"/></svg></button></div>
            <div id="pb-preview-wrap" class="pb-preview-wrap native-preview-wrap"><iframe title="Pratinjau halaman bawaan" id="pb-preview-frame" sandbox="allow-scripts" referrerpolicy="same-origin"></iframe></div>
        </section>
        <section class="panel builder-pane builder-properties" data-builder-pane="properties">
            <div class="builder-pane-heading"><h2>Properti</h2></div>
            <div class="native-properties">
                <h2 id="native-properties-title" class="native-properties-heading">Pengaturan komponen</h2>
                @foreach($definition['sections'] as $id=>$section)
                    <section class="native-property-panel" id="native-panel-{{ $id }}" data-panel="{{ $id }}" data-label="{{ $section['label'] }}">
                        @if($key==='home' && $id!=='home')
                            <label class="placement-toggle"><input type="checkbox" name="hidden[]" value="{{ $id }}" @checked(in_array($id,(array)(old('order')?old('hidden',[]):($layout['hidden']??[])),true))> Sembunyikan dari Home</label>
                            @if(isset($section['pageId']))
                                <a class="menu-secondary-link" href="{{ route('admin.cms.edit',['pages',$section['pageId']]) }}" target="_blank" rel="noopener">Edit konten halaman</a>
                            @endif
                        @endif
                        @if($key==='home' && $id==='home')
                            <div class="native-property-tabs" aria-label="Pengaturan banner">
                                <button type="button" data-native-tab="content" aria-pressed="true">Konten</button>
                                <button type="button" data-native-tab="appearance" aria-pressed="false">Tampilan</button>
                            </div>
                            <div data-native-tab-panel="content">
                        @endif
                        @if(in_array($id,['katalog','merchandise','products','parts'],true))<details class="native-section-content"><summary>Teks bagian</summary>@endif
                        @foreach($section['fields'] as $name=>$spec)
                            <div class="native-field">
                            <label for="native-field-{{ $name }}">{{ $spec[0] }}</label>
                            @if($spec[2]==='textarea')
                            <textarea id="native-field-{{ $name }}" name="fields[{{ $name }}]" required maxlength="5000" rows="3">{{ old('fields.'.$name,$layout['fields'][$name]) }}</textarea>
                            @include('admin.pages.text-controls',['fieldKey'=>$name])
                            @else
                            <input id="native-field-{{ $name }}" name="fields[{{ $name }}]" required type="{{ $spec[2] }}" maxlength="{{ $spec[2]==='url'?2048:255 }}" value="{{ old('fields.'.$name,$layout['fields'][$name]) }}">
                            @endif
                            </div>
                        @endforeach
                        @if(in_array($id,['katalog','merchandise','products','parts'],true))
                            </details>
                            <details class="native-card-settings" open><summary>Editor card</summary>
                                <div class="native-field" data-catalog-columns><label for="native-columns-{{ $id }}">Kolom katalog · Desktop</label>
                                <select id="native-columns-{{ $id }}" data-card-device="1100" name="columns[{{ $id }}]">@foreach(['default'=>'Bawaan','1'=>'1 kolom','2'=>'2 kolom','3'=>'3 kolom','4'=>'4 kolom'] as $value=>$label)<option value="{{ $value }}" @selected((string)old('columns.'.$id,$layout['columns'][$id])===(string)$value)>{{ $label }}</option>@endforeach</select></div>
                                <input type="hidden" name="card_config[{{ $id }}]" value="{{ old('card_config.'.$id,json_encode($layout['cards'][$id]??(object)[],JSON_UNESCAPED_UNICODE)) }}">
                                <div data-builtin-card-editor data-edit-url="{{ route(match($id){'katalog'=>'admin.vehicles.edit','merchandise'=>'admin.merchandise.groups.edit','parts'=>'admin.accessories.edit',default=>'admin.merchandise.edit'},'__ID__') }}"></div>
                            </details>
                        @endif
                        @if($key==='home' && $id==='home')
                            </div>
                            <div data-native-tab-panel="appearance">
                            <div class="native-field media-field" data-media-field data-category="banner" data-empty-label="Gambar bawaan"><label for="native-hero-media">Gambar banner</label>
                            <select id="native-hero-media" name="hero_media_id"><option value="">Gambar bawaan</option>@foreach($media as $m)<option data-url="{{ route('public.media',$m->id) }}" data-name="{{ $m->name }}" value="{{ $m->id }}" @selected((string)old('hero_media_id',$layout['hero_media_id'])===(string)$m->id)>{{ $m->name }}</option>@endforeach</select>
                            <img class="vehicle-media-preview" data-media-preview hidden alt=""><div class="media-field-actions" data-media-actions hidden><button class="secondary" type="button" data-media-pick>Pilih gambar</button><button class="secondary" type="button" data-media-upload>+ Unggah</button><button class="media-clear" type="button" data-media-clear>Kembalikan bawaan</button></div><p data-media-name class="media-field-name" hidden></p></div>
                            <div class="native-position">
                                <div class="native-pane-heading"><h3>Posisi gambar</h3><button type="button" class="native-reset" id="native-reset-position">Reset</button></div>
                                <p class="native-hint">Geser slider atau tarik gambar pada pratinjau.</p>
                                @foreach(['x'=>['Horizontal',-15,15,0],'y'=>['Vertikal',-15,15,0],'scale'=>['Ukuran',80,120,100]] as $axis=>$spec)
                                <div class="native-field native-range">
                                    <label for="native-position-{{ $axis }}">{{ $spec[0] }} <output for="native-position-{{ $axis }}" id="native-output-{{ $axis }}">{{ old('position.'.$axis,$layout['position'][$axis]) }}%</output></label>
                                    <input type="range" id="native-position-{{ $axis }}" name="position[{{ $axis }}]" min="{{ $spec[1] }}" max="{{ $spec[2] }}" value="{{ old('position.'.$axis,$layout['position'][$axis]) }}" data-position="{{ $axis }}">
                                </div>
                                @endforeach
                            </div>
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
            <noscript><p class="error">Aktifkan JavaScript untuk mengatur urutan dan pratinjau.</p></noscript>
        </section>

    </div>
</form>
<script src="{{ asset('assets/js/admin-builder-shell.js') }}?v=3" defer></script>
<script src="{{ asset('assets/js/admin-card-editor.js') }}?v={{ filemtime(public_path('assets/js/admin-card-editor.js')) }}" defer></script>
<script src="{{ asset('assets/js/admin-builtin-page.js') }}?v=3" defer></script>
@endsection

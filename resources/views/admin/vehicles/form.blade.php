@extends('admin.layout')
@section('title',$vehicle?'Edit Unit':'Tambah Unit')
@section('body-class','unit-studio')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/unit-studio.css') }}?v=20261229b">
@php
    $value = fn ($key,$default=null) => old('form')==='vehicle' ? old($key,$default) : $default;
    $initialTab = str_starts_with((string)old('form'),'color-') ? 'colors' : (old('form')==='vehicle' ? old('editor_tab','info') : session('vehicle_editor_tab','info'));
    if (!in_array($initialTab,['info','photos','colors'],true) || (!$vehicle && $initialTab==='colors')) $initialTab='info';
@endphp
<div class="vehicle-editor" data-vehicle-editor data-initial-tab="{{ $initialTab }}">
    <div class="vehicle-editor-toolbar">
        <div class="menu-editor-heading">
            <a class="menu-back-box" href="{{ route('admin.vehicles.index') }}" aria-label="Kembali ke daftar unit" title="Kembali"><span class="menu-back-chevron" aria-hidden="true"></span></a>
            <div><h1>{{ $vehicle?'Edit '.$vehicle->name:'Tambah Unit' }}</h1>

            </div>
        </div>
        <div class="vehicle-editor-actions">
            @if($vehicle && $vehicle->is_active)
                <a class="menu-secondary-link" href="{{ route('public.detail',['unit'=>$vehicle->slug]) }}" target="_blank" rel="noopener">Lihat di website</a>
            @endif
            <button class="primary vehicle-editor-save" type="submit" form="vehicle-edit-form" data-vehicle-save>Simpan Unit</button>
        </div>
    </div>
    <div class="studio-messages">
    @if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
    @foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach

    </div>
    <div class="studio-workspace">
    <nav class="studio-rail" aria-label="Editor kendaraan">
    <div class="unit-jumps">
        <a href="#vehicle-panel-info">Informasi unit</a>
        <a href="#vehicle-panel-photos">Foto kendaraan</a>
        @if($vehicle)<a href="#vehicle-panel-colors">Variasi warna</a>@endif
    </div>
    <div class="vehicle-editor-tabs"  role="tablist" aria-label="Pengaturan unit" hidden>
        <button type="button" role="tab" id="vehicle-tab-info" aria-controls="vehicle-panel-info" aria-selected="true" data-vehicle-tab="info">Informasi unit</button>
        <button type="button" role="tab" id="vehicle-tab-photos" aria-controls="vehicle-panel-photos" aria-selected="false" data-vehicle-tab="photos">Foto kendaraan</button>
        @if($vehicle)<button type="button" role="tab" id="vehicle-tab-colors" aria-controls="vehicle-panel-colors" aria-selected="false" data-vehicle-tab="colors">Warna <span class="vehicle-tab-count">{{ $colors->count() }}</span></button>@endif
    </div>

    <div data-studio-colors hidden></div>
    </nav>
    <section class="studio-stage" aria-label="Pratinjau kendaraan" hidden>
        <div class="studio-stage-tools" role="group" aria-label="Pilih foto pratinjau"></div>
        <div class="studio-art">
            <div class="studio-copy"><h2></h2><p></p></div>
            <img alt="" hidden>
            <p class="studio-empty" hidden>Belum ada foto</p>
        </div>
        <div class="studio-caption"></div>
    </section>
    <div class="studio-inspector">
    <div class="unit-context">Katalog / Unit kendaraan</div>
    <form id="vehicle-edit-form" method="post" action="{{ $vehicle?route('admin.vehicles.update',$vehicle->id):route('admin.vehicles.store') }}">
        @csrf @if($vehicle) @method('PUT') @endif
        <input type="hidden" name="form" value="vehicle">
        <input type="hidden" name="editor_tab" value="{{ $initialTab==='photos'?'photos':'info' }}">
        <section class="panel vehicle-editor-panel" id="vehicle-panel-info" role="tabpanel" aria-labelledby="vehicle-tab-info" data-vehicle-panel="info">
            <h2>Informasi unit</h2>
            <div class="vehicle-editor-grid">
                <label>Nama model<input name="name" required maxlength="255" value="{{ $value('name',$vehicle->name??'') }}"></label>
                <label>Slug<input name="slug" required maxlength="100" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ $value('slug',$vehicle->slug??'') }}" placeholder="innova-zenix"></label>
                <label>Kategori<select name="category" required>@foreach($categories as $category)<option value="{{ $category }}" @selected($value('category',$vehicle->category??'LCGC')===$category)>{{ $category }}</option>@endforeach</select></label>
                <label>Judul tampilan<input name="title" maxlength="255" value="{{ $value('title',$vehicle->title??'') }}"></label>
                <label>Tagline<input name="tagline" maxlength="255" value="{{ $value('tagline',$vehicle->tagline??'') }}"></label>
                <label>Grade (pisahkan dengan koma)<input name="grades" maxlength="1000" value="{{ $value('grades',implode(', ',json_decode($vehicle->grades??'[]',true)??[])) }}" placeholder="E, G, GR"></label>
                <h3>Referensi katalog</h3>
                <label>Sumber informasi<textarea name="source" rows="3" maxlength="4000">{{ $value('source',$vehicle->source??'') }}</textarea></label>
                <label>Catatan visual<textarea name="visual_note" rows="3" maxlength="4000">{{ $value('visual_note',$vehicle->visual_note??'') }}</textarea></label>
                <h3>Publikasi</h3>
                <label>Urutan<input type="number" name="sort_order" min="0" max="100000" required value="{{ $value('sort_order',$vehicle->sort_order??0) }}"></label>
                <fieldset class="menu-status-field vehicle-editor-status"><legend>Tampilkan di website</legend>
                    <input type="hidden" name="is_active" value="0"><label class="menu-toggle"><input name="is_active" type="checkbox" value="1" @checked($value('is_active',$vehicle->is_active??false))> Aktif</label>
                </fieldset>
            </div>
        </section>

        <section class="panel vehicle-editor-panel" id="vehicle-panel-photos" role="tabpanel" aria-labelledby="vehicle-tab-photos" data-vehicle-panel="photos">
            <h2>Foto kendaraan</h2>
            <div class="vehicle-photo-grid">
                @foreach(['poster_media_id'=>'Poster','hero_media_id'=>'Foto utama','front_media_id'=>'Tampak depan','rear_media_id'=>'Tampak belakang'] as $field=>$label)
                    @include('admin.vehicles.media-select',['field'=>$field,'label'=>$label,'selected'=>$value($field,$vehicle?->{$field})])
                @endforeach
            </div>
            <div class="vehicle-photo-options"><input type="hidden" name="hero_composite" value="0"><label class="menu-toggle"><input name="hero_composite" type="checkbox" value="1" @checked($value('hero_composite',$vehicle->hero_composite??false))> Foto utama gabungan depan dan belakang</label></div>
        </section>
    </form>

    @if($vehicle)
    <section class="panel vehicle-editor-panel" id="vehicle-panel-colors" role="tabpanel" aria-labelledby="vehicle-tab-colors" data-vehicle-panel="colors">
        <div class="vehicle-colors-heading">
            <div><h2>Variasi warna</h2><p class="muted">Perubahan setiap warna disimpan secara terpisah.</p></div>
            <button type="button" class="vehicle-button" data-vehicle-add-color hidden>+ Tambah warna</button>
        </div>
        <div class="vehicle-color-list">
            @foreach($colors as $color)
                <details class="vehicle-color-editor" @if(old('form')==='color-'.$color->id) open @endif>
                    <summary>
                        <div class="vehicle-color-identity">
                            @if($color->front_media_id || $color->rear_media_id)
                                <img loading="lazy" src="{{ route('public.media',$color->front_media_id ?: $color->rear_media_id) }}" alt="">
                            @else
                                <span class="vehicle-color-no-photo" aria-hidden="true">—</span>
                            @endif
                            <div><strong><span class="color-swatch" style="background-color:{{ $color->hex }}"></span>{{ $color->name }}</strong><small>{{ $color->color_key }} · Urutan {{ $color->sort_order }}</small></div>
                        </div>
                        <div class="vehicle-color-summary-actions">
                            @if($color->is_default)<span class="page-state is-published">Default</span>@endif
                            @if($color->two_tone)<span class="vehicle-color-tag">Two-tone</span>@endif
                            <span class="vehicle-color-chevron" aria-hidden="true"></span>
                        </div>
                    </summary>
                    <div class="vehicle-color-editor-body">
                        @include('admin.vehicles.color-form',['color'=>$color])
                        <form class="vehicle-color-delete" method="post" action="{{ route('admin.vehicles.colors.destroy',[$vehicle->id,$color->id]) }}" onsubmit="return confirm('Hapus warna ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="page-action-icon page-action-delete" title="Hapus warna" aria-label="Hapus warna {{ $color->name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 10v6M14 10v6"/></svg></button>
                        </form>
                    </div>
                </details>
            @endforeach
            <details class="vehicle-color-editor vehicle-color-new" id="vehicle-new-color" @if(old('form')==='color-new') open @endif>
                <summary><strong>Tambah warna baru</strong><span class="vehicle-color-chevron" aria-hidden="true"></span></summary>
                <div class="vehicle-color-editor-body">@include('admin.vehicles.color-form',['color'=>null])</div>
            </details>
        </div>
    </section>
    @else
        <p class="muted vehicle-editor-note">Simpan unit terlebih dahulu untuk menambahkan variasi warna.</p>
    @endif
    </div>
    </div>
</div>
<script src="{{ asset('assets/js/admin-vehicle-editor.js') }}?v=20261229b" defer></script>
@endsection

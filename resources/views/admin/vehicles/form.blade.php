@extends('admin.layout')
@section('title',$vehicle?'Edit Unit':'Tambah Unit')
@section('content')
<div class="vehicle-heading"><h1>{{ $vehicle?'Edit '.$vehicle->name:'Tambah Unit' }}</h1><a class="cancel" href="{{ route('admin.vehicles.index') }}">Kembali ke daftar</a></div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
@php
    $value = fn ($key,$default=null) => old('form')==='vehicle' ? old($key,$default) : $default;
@endphp
<form method="post" action="{{ $vehicle?route('admin.vehicles.update',$vehicle->id):route('admin.vehicles.store') }}">
    @csrf @if($vehicle) @method('PUT') @endif
    <input type="hidden" name="form" value="vehicle">
    <div class="vehicle-form-grid">
        <section class="panel">
            <h2>Informasi unit</h2>
            <label>Nama model<input name="name" required maxlength="255" value="{{ $value('name',$vehicle->name??'') }}"></label>
            <label>Slug<input name="slug" required maxlength="100" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ $value('slug',$vehicle->slug??'') }}" placeholder="innova-zenix"></label>
            <label>Kategori<select name="category" required>@foreach($categories as $category)<option value="{{ $category }}" @selected($value('category',$vehicle->category??'LCGC')===$category)>{{ $category }}</option>@endforeach</select></label>
            <label>Judul tampilan<input name="title" maxlength="255" value="{{ $value('title',$vehicle->title??'') }}"></label>
            <label>Tagline<input name="tagline" maxlength="255" value="{{ $value('tagline',$vehicle->tagline??'') }}"></label>
            <label>Grade (pisahkan dengan koma)<input name="grades" maxlength="1000" value="{{ $value('grades',implode(', ',json_decode($vehicle->grades??'[]',true)??[])) }}" placeholder="E, G, GR"></label>
            <label>Sumber informasi<textarea name="source" rows="2" maxlength="4000">{{ $value('source',$vehicle->source??'') }}</textarea></label>
            <label>Catatan visual<textarea name="visual_note" rows="2" maxlength="4000">{{ $value('visual_note',$vehicle->visual_note??'') }}</textarea></label>
            <label>Urutan<input type="number" name="sort_order" min="0" max="100000" required value="{{ $value('sort_order',$vehicle->sort_order??0) }}"></label>
            <input type="hidden" name="is_active" value="0"><label class="check"><input name="is_active" type="checkbox" value="1" @checked($value('is_active',$vehicle->is_active??false))> Aktif</label>
        </section>
        <section class="panel">
            <h2>Foto kendaraan</h2>
            <a class="cancel" href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">Buka Media Library</a>
            @foreach(['poster_media_id'=>'Poster','hero_media_id'=>'Foto utama','front_media_id'=>'Tampak depan','rear_media_id'=>'Tampak belakang'] as $field=>$label)
                @include('admin.vehicles.media-select',['field'=>$field,'label'=>$label,'selected'=>$value($field,$vehicle?->{$field})])
            @endforeach
            <input type="hidden" name="hero_composite" value="0"><label class="check"><input name="hero_composite" type="checkbox" value="1" @checked($value('hero_composite',$vehicle->hero_composite??false))> Foto utama gabungan depan dan belakang</label>
        </section>
    </div>
    <div class="vehicle-save"><button type="submit" class="primary">Simpan Unit</button></div>
</form>
@if($vehicle)
<section class="panel vehicle-colors">
    <h2>Warna kendaraan</h2>
    <div class="vehicle-color-grid">
        @foreach($colors as $color)
            <div class="vehicle-color-card">
                <h3><span class="color-swatch" style="background-color:{{ $color->hex }}"></span>{{ $color->name }}</h3>
                @include('admin.vehicles.color-form',['color'=>$color])
                <form method="post" action="{{ route('admin.vehicles.colors.destroy',[$vehicle->id,$color->id]) }}" onsubmit="return confirm('Hapus warna ini?')">@csrf @method('DELETE')<button class="delete">Hapus warna</button></form>
            </div>
        @endforeach
        <div class="vehicle-color-card"><h3>Tambah warna</h3>@include('admin.vehicles.color-form',['color'=>null])</div>
    </div>
</section>
@else
<p class="muted">Simpan unit terlebih dahulu untuk menambahkan variasi warna.</p>
@endif
@endsection

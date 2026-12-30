@extends('admin.layout')
@section('title','Kelola Website')
@section('content')
<div class="menu-page-heading"><div><h1>Kelola Website</h1><p class="muted">Atur halaman, konten Home dan navigasi website.</p></div><a class="vehicle-button page-add-button" href="#new-page">+ Tambah Halaman</a></div>
@include('admin.cms.tabs')
@if(session('status'))<p class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach
<div class="website-stats"><article>Halaman custom<strong>{{ $pageCount }}</strong></article><article>Bagian Home aktif<strong>{{ count(array_diff($layout['order'],$layout['hidden'])) }}</strong></article><article>Menu aktif<strong>{{ $menuCount }}</strong></article></div>
<section class="panel website-structure">
<h2>Susunan Home</h2><p class="muted">Geser bagian untuk mengubah urutan. Banner selalu di posisi pertama. Simpan untuk menerapkan perubahan.</p>
<form method="post" action="{{ route('admin.cms.home.save') }}" id="home-structure">@csrf
<div id="home-rows">
@foreach($layout['order'] as $key)
<div class="website-row" draggable="{{ $key==='home'?'false':'true' }}" data-key="{{ $key }}">
<input type="hidden" name="order[]" value="{{ $key }}">
<span class="website-grip" aria-hidden="true">{{ $key==='home'?'🔒':'⋮⋮' }}</span>
<div class="website-row-name"><strong>{{ $sections[$key]['label'] }}</strong><small>{{ isset($sections[$key]['pageId'])?'Halaman custom':'Konten bawaan' }}</small></div>
@if($key!=='home')
<label class="website-visible"><input type="checkbox" name="visible[]" value="{{ $key }}" @checked(!in_array($key,$layout['hidden']))> Tampilkan</label>
<button type="button" class="secondary" data-move="-1" aria-label="Naik">↑</button><button type="button" class="secondary" data-move="1" aria-label="Turun">↓</button>
@endif
<a class="menu-secondary-link" href="{{ isset($sections[$key]['pageId'])?route('admin.cms.edit',['pages',$sections[$key]['pageId']]):route('admin.builtin.edit','home').'#native-'.$key }}">Edit konten</a>
</div>
@endforeach
</div><button class="vehicle-button page-add-button" type="submit">Simpan susunan</button>
</form></section>
<section class="panel website-create" id="new-page"><h2>Tambah Halaman Baru</h2>
<form method="get" action="{{ route('admin.cms.page.create') }}">
<label>Nama halaman<input name="title" required maxlength="255" placeholder="Contoh: Ban"></label>
<fieldset><legend>Di mana halaman ditampilkan?</legend>
<label><input type="radio" name="placement" value="home" checked> Bagian halaman utama</label>
<label><input type="radio" name="placement" value="standalone"> Halaman terpisah</label>
<label><input type="radio" name="placement" value="both"> Keduanya</label></fieldset>
<label><input type="checkbox" name="show_menu" value="1" checked> Tampilkan di navbar otomatis</label>
<button class="vehicle-button page-add-button" type="submit">Lanjut ke Page Builder</button>
</form></section>
<script src="{{ asset('assets/js/admin-home-structure.js') }}" defer></script>
@endsection

@extends('admin.layout')
@section('title','Kelola Website')
@section('content')
<div class="menu-page-heading"><h1>Manajemen Menu</h1><a class="vehicle-button" href="{{ route('admin.cms.menu.create') }}">+ Tambah Menu</a></div>
@include('admin.cms.tabs')
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<section class="panel menu-list-panel">
    <p class="native-hint">Geser menu utama untuk mengurutkan bagian Home. Halaman mandiri dan submenu tidak mengubah urutan konten.</p>
    <div class="table-scroll"><table class="menu-table">
        <thead><tr><th scope="col">Urutan</th><th scope="col">Nama Menu</th><th scope="col">Tujuan</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
        @php($pinHome=($menus->get(0,collect())->first()->url??null)==='#home')
        <tbody>
        @forelse($menus->get(0,collect()) as $menu)
            @include('admin.menus.row',['menu'=>$menu,'position'=>$loop->index,'count'=>$loop->count,'child'=>false,'parentVisible'=>true])
            @php($parentVisible=$menu->is_active && (!$menu->page_id || (($pages[$menu->page_id]->published_at??null) && \Illuminate\Support\Carbon::parse($pages[$menu->page_id]->published_at)->isPast())))
            @foreach($menus->get($menu->id,collect()) as $sub)
                @include('admin.menus.row',['menu'=>$sub,'position'=>$loop->index,'count'=>$loop->count,'child'=>true,'parentVisible'=>$parentVisible])
            @endforeach
        @empty
            <tr><td colspan="5" class="menu-empty">Belum ada menu. Klik Tambah Menu untuk membuat menu website.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
<script src="{{ asset('assets/js/admin-menu.js') }}?v={{ filemtime(public_path('assets/js/admin-menu.js')) }}" defer></script>
@endsection

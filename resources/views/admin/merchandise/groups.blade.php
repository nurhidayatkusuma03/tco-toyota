@extends('admin.layout')
@section('title','Grup Merchandise')
@section('content')
<div class="vehicle-heading"><div class="menu-editor-heading"><a class="menu-back-box" href="{{ route('admin.merchandise.index') }}" aria-label="Kembali ke produk"><span class="menu-back-chevron" aria-hidden="true"></span></a><h1>Grup Merchandise</h1></div></div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<div class="cms-grid">
    <section class="panel">
        <h2>{{ $editing?'Edit grup':'Tambah grup' }}</h2>
        <form method="post" action="{{ $editing?route('admin.merchandise.groups.update',$editing->id):route('admin.merchandise.groups.store') }}">
            @csrf @if($editing) @method('PUT') @endif
            <label>Nama grup<input name="title" required maxlength="255" value="{{ old('title',$editing->title??'') }}"></label>
            <label>Slug<input name="slug" required maxlength="100" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug',$editing->slug??'') }}" placeholder="light-jacket"></label>
            <label>Kategori<select name="category" required>@foreach($categories as $category)<option value="{{ $category }}" @selected(old('category',$editing->category??'Apparel')===$category)>{{ $category }}</option>@endforeach</select></label>

            @include('admin.vehicles.media-select',['field'=>'media_id','label'=>'Foto grup','selected'=>old('media_id',$editing->media_id??null)])
            @include('admin.vehicles.media-select',['field'=>'model_media_id','label'=>'Foto model / hero','selected'=>old('model_media_id',$editing->model_media_id??null)])
            <label>Urutan<input type="number" name="sort_order" required min="0" max="100000" value="{{ old('sort_order',$editing->sort_order??0) }}"></label>
            <input type="hidden" name="is_active" value="0"><label class="check"><input name="is_active" type="checkbox" value="1" @checked(old('is_active',$editing->is_active??false))> Aktif</label>
            <button class="primary">Simpan grup</button>@if($editing)<a class="cancel" href="{{ route('admin.merchandise.groups') }}">Batal</a>@endif
        </form>
    </section>
    <section class="panel">
        <h2>Daftar grup</h2>
        <div class="table-scroll"><table><thead><tr><th>Grup</th><th>Kategori</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @forelse($groups as $group)
        <tr><td><div class="vehicle-summary">@if($group->media_id)<img src="{{ route('public.media',$group->media_id) }}" alt="">@endif<div><strong>{{ $group->title }}</strong><small>{{ $group->slug }}</small></div></div></td><td>{{ $group->category }}</td><td><span class="vehicle-status {{ $group->is_active?'is-active':'' }}">{{ $group->is_active?'Aktif':'Nonaktif' }}</span></td><td><div class="actions"><a href="{{ route('admin.merchandise.groups.edit',$group->id) }}">Edit</a><a href="{{ route('admin.merchandise.index',['group_id'=>$group->id]) }}">Produk</a><form method="post" action="{{ route('admin.merchandise.groups.destroy',$group->id) }}" inert data-confirm="Hapus grup?" data-subject="{{ $group->title }}" data-detail="Grup ini akan dihapus dari katalog merchandise.">@csrf @method('DELETE')<button class="delete">Hapus</button></form></div></td></tr>
        @empty<tr><td colspan="4">Belum ada grup.</td></tr>@endforelse
        </tbody></table></div>
    </section>
</div>
@endsection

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
            <label>Slug<input name="slug" required maxlength="100" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug',$editing->slug??'') }}" placeholder="Huruf kecil, angka, dan tanda hubung"></label>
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
        <tr><td><div class="vehicle-summary">@if($group->media_id)<img src="{{ route('public.media',$group->media_id) }}" alt="">@endif<div><strong>{{ $group->title }}</strong><small>{{ $group->slug }}</small></div></div></td><td>{{ $group->category }}</td><td><span class="vehicle-status {{ $group->is_active?'is-active':'' }}">{{ $group->is_active?'Aktif':'Nonaktif' }}</span></td><td><div class="page-row-actions"><a class="page-action-icon" href="{{ route('admin.merchandise.groups.edit',$group->id) }}" title="Edit grup" aria-label="Edit grup"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m16 3 5 5M4 20l4.5-1 12-12a2 2 0 0 0-4-4l-12 12L4 20Z"/></svg></a><a class="page-action-icon" href="{{ route('admin.merchandise.index',['group_id'=>$group->id]) }}" title="Lihat produk" aria-label="Lihat produk"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></a><form method="post" action="{{ route('admin.merchandise.groups.destroy',$group->id) }}" inert data-confirm="Hapus grup?" data-subject="{{ $group->title }}" data-detail="Grup ini akan dihapus dari katalog merchandise.">@csrf @method('DELETE')<button type="submit" class="page-action-icon page-action-delete" title="Hapus grup" aria-label="Hapus grup"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg></button></form></div></td></tr>
        @empty<tr><td colspan="4">Belum ada grup.</td></tr>@endforelse
        </tbody></table></div>
    </section>
</div>
@endsection

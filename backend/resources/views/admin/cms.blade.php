@extends('admin.layout')
@section('title',$kind==='menus'?'Manajemen Menu':'Manajemen Halaman')
@section('content')
<h1>@yield('title')</h1>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<div class="cms-grid"><section class="panel"><h2>{{ $editing?'Edit':'Tambah' }} {{ $kind==='menus'?'Menu':'Halaman' }}</h2>
<form method="post" action="{{ $editing?route('admin.cms.update',[$kind,$editing->id]):route('admin.cms.store',$kind) }}">@csrf @if($editing) @method('PUT') @endif
@if($kind==='menus')
<label>Nama menu<input name="label" required maxlength="255" value="{{ old('label',$editing->label??'') }}"></label>
<label>Halaman tujuan<select name="page_id"><option value="">Pilih halaman</option>@foreach($pages as $page)<option value="{{ $page->id }}" @selected(old('page_id',$editing->page_id??null)==$page->id)>{{ $page->title }}</option>@endforeach</select></label>
<label>Atau URL<input name="url" value="{{ old('url',$editing->url??'') }}" placeholder="/ban atau #katalog"></label>
<label>Menu induk<select name="parent_id"><option value="">Menu utama</option>@foreach($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id',$editing->parent_id??null)==$parent->id)>{{ $parent->label }}</option>@endforeach</select></label>
<label>Urutan<input type="number" min="0" max="100000" name="sort_order" required value="{{ old('sort_order',$editing->sort_order??0) }}"></label>
<input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$editing->is_active??false))> Aktif</label>
@else
<label>Judul<input name="title" required value="{{ old('title',$editing->title??'') }}"></label>
<label>Slug<input name="slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug',$editing->slug??'') }}"></label>
<label>Gambar halaman<select name="media_id"><option value="">Tanpa gambar</option>@foreach($media as $image)<option value="{{ $image->id }}" @selected(old('media_id',$editing->media_id??null)==$image->id)>{{ $image->name }} ({{ $image->category }})</option>@endforeach</select></label>
@if(!empty($editing->media_id))<img src="{{ route('public.media',$editing->media_id) }}" alt="" style="max-width:100%;max-height:160px;object-fit:contain">@endif
<a class="cancel" href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">Buka Media Library</a>
<label>Konten<textarea name="body" rows="8">{{ old('body',json_decode($editing->sections??'[]',true)[0]['body']??'') }}</textarea></label>
<input type="hidden" name="published" value="0"><label class="check"><input type="checkbox" name="published" value="1" @checked(old('published',!empty($editing->published_at)))> Publikasikan</label>
@endif
<button class="primary">Simpan</button>@if($editing)<a class="cancel" href="{{ route('admin.cms.index',$kind) }}">Batal</a>@endif
</form></section><section class="panel"><h2>Daftar {{ $kind==='menus'?'Menu':'Halaman' }}</h2><div class="table-scroll"><table><thead><tr><th>Nama</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($items as $item)<tr><td>{{ $item->label??$item->title }}<small>{{ $kind==='menus'?'Urutan: '.$item->sort_order:'/pages/'.$item->slug }}</small></td><td>{{ $kind==='menus'?($item->is_active?'Aktif':'Nonaktif'):($item->published_at?'Terbit':'Draft') }}</td><td><div class="actions"><a href="{{ route('admin.cms.edit',[$kind,$item->id]) }}">Edit</a>@if($kind==='pages' && $item->published_at)<a href="{{ route('public.page',$item->slug) }}" target="_blank" rel="noopener">Lihat</a>@endif<form method="post" action="{{ route('admin.cms.destroy',[$kind,$item->id]) }}" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button class="delete">Hapus</button></form></div></td></tr>@empty<tr><td colspan="3">Belum ada data.</td></tr>@endforelse
</tbody></table></div><div class="pagination">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span> @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif</div></section></div>
@endsection

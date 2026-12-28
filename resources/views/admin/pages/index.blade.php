@extends('admin.layout')
@section('title','Manajemen Halaman')
@section('content')
<div class="menu-page-heading"><h1>Manajemen Halaman</h1><a class="vehicle-button" href="{{ route('admin.cms.page.create') }}">+ Tambah Halaman</a></div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<section class="panel menu-list-panel">
    <h2>Daftar Halaman</h2>
    <div class="table-scroll"><table class="menu-table">
        <thead><tr><th>Nama Halaman</th><th>URL</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @forelse($items as $item)
            @php($published=$item->published_at && !\Illuminate\Support\Carbon::parse($item->published_at)->isFuture())
            <tr><td><strong>{{ $item->title }}</strong></td><td>{{ '/pages/'.$item->slug }}</td><td><span class="vehicle-status {{ $published?'is-active':'' }}">{{ $published?'Terbit':'Draft' }}</span></td><td><div class="menu-row-actions">
                <a class="menu-edit-link" href="{{ route('admin.cms.edit',['pages',$item->id]) }}">Edit</a>
                @if($published)<a class="menu-edit-link" href="{{ route('public.page',$item->slug) }}" target="_blank" rel="noopener">Lihat ↗</a>@endif
                <form action="{{ route('admin.cms.destroy',['pages',$item->id]) }}" method="post" onsubmit="return confirm('Hapus halaman ini?')">@csrf @method('DELETE')<button class="menu-delete-button">Hapus</button></form>
            </div></td></tr>
        @empty <tr><td colspan="4" class="menu-empty">Belum ada halaman.</td></tr>@endforelse
        </tbody></table>
    </div>
    @if($items->hasPages())<div class="pagination">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span> @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif</div>@endif
</section>
@endsection

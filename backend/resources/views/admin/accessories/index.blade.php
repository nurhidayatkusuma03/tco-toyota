@extends('admin.layout')
@section('title','TCO & Aksesori')
@section('content')
<div class="vehicle-heading"><div><h1>TCO &amp; Aksesori</h1><p class="muted">{{ $items->total() }} aksesori</p></div><a class="vehicle-button" href="{{ route('admin.accessories.create') }}">+ Tambah Aksesori</a></div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<section class="panel">
    <form class="media-filters" method="get" action="{{ route('admin.accessories.index') }}">
        <input name="q" maxlength="150" aria-label="Cari aksesori" placeholder="Cari nama / nomor part..." value="{{ $filters['q']??'' }}">
        <select name="vehicle_id" aria-label="Unit"><option value="">Semua unit</option>@foreach($vehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected(($filters['vehicle_id']??null)==$vehicle->id)>{{ $vehicle->name }}</option>@endforeach</select>
        <select name="kind" aria-label="Jenis"><option value="">Semua jenis</option>@foreach($kinds as $key=>$label)<option value="{{ $key }}" @selected(($filters['kind']??'')===$key)>{{ $label }}</option>@endforeach</select>
        <select name="status" aria-label="Status"><option value="">Semua status</option><option value="active" @selected(($filters['status']??'')==='active')>Aktif</option><option value="inactive" @selected(($filters['status']??'')==='inactive')>Nonaktif</option></select>
        <button class="secondary">Filter</button><a class="cancel" href="{{ route('admin.accessories.index') }}">Reset</a>
    </form>
    <div class="table-scroll"><table class="vehicle-table"><thead><tr><th>Aksesori</th><th>Unit</th><th>Jenis</th><th>RTCO After Tax</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($items as $item)
        <tr><td><div class="vehicle-summary">@if($item->media_id)<img loading="lazy" src="{{ route('public.media',$item->media_id) }}" alt="">@else<span class="vehicle-placeholder">—</span>@endif<div><strong>{{ $item->title }}</strong><small>{{ $item->sku ?? 'Lihat rincian SKU' }}</small></div></div></td><td>{{ $item->vehicle_name }}</td><td>{{ $kinds[$item->kind]??$item->kind }}</td><td class="accessory-price">{{ $item->price!==null?'Rp'.number_format($item->price,0,',','.'):'Lihat rincian' }}@if($item->price_label)<small>{{ $item->price_label }}</small>@endif</td><td><span class="vehicle-status {{ $item->is_active?'is-active':'' }}">{{ $item->is_active?'Aktif':'Nonaktif' }}</span></td><td><div class="actions"><a href="{{ route('admin.accessories.edit',$item->id) }}">Edit</a><form method="post" action="{{ route('admin.accessories.destroy',$item->id) }}" onsubmit="return confirm('Hapus aksesori dan rincian SKU-nya?')">@csrf @method('DELETE')<button class="delete">Hapus</button></form></div></td></tr>
    @empty
        <tr><td colspan="6">Belum ada aksesori yang sesuai.</td></tr>
    @endforelse
    </tbody></table></div>
    <div class="pagination">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span> @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif</div>
</section>
@endsection

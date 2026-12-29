@extends('admin.layout')
@section('title','TCO & Aksesori')
@section('body-class','catalog-admin-list')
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
    <div class="table-scroll"><table class="vehicle-table catalog-list-table"><thead><tr><th>Aksesori</th><th>Unit</th><th>Jenis</th><th>RTCO After Tax</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($items as $item)
        <tr><td><div class="vehicle-summary">@if($item->media_id)<img loading="lazy" decoding="async" src="{{ route('public.media',['id'=>$item->media_id,'w'=>480]) }}" alt="">@else<span class="vehicle-placeholder">—</span>@endif<div><strong>{{ $item->title }}</strong><small>{{ $item->sku ?? 'Lihat rincian SKU' }}</small></div></div></td><td>{{ $item->vehicle_name }}</td><td>{{ $kinds[$item->kind]??$item->kind }}</td><td class="accessory-price">{{ $item->price!==null?'Rp'.number_format($item->price,0,',','.'):'Lihat rincian' }}@if($item->price_label)<small>{{ $item->price_label }}</small>@endif</td><td><span class="vehicle-status {{ $item->is_active?'is-active':'' }}">{{ $item->is_active?'Aktif':'Nonaktif' }}</span></td><td><div class="catalog-row-actions"><a class="catalog-action" href="{{ route('admin.accessories.edit',$item->id) }}" aria-label="Edit {{ $item->title }}" title="Edit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m16 3 5 5M4 20l4.5-1 12-12a2 2 0 0 0-4-4l-12 12L4 20Z"/></svg></a><form method="post" action="{{ route('admin.accessories.destroy',$item->id) }}" inert data-confirm="Hapus aksesori?" data-subject="{{ $item->title }}" data-detail="Semua rincian SKU aksesori ini juga akan dihapus.">@csrf @method('DELETE')<button type="submit" class="delete catalog-action catalog-action-danger" aria-label="Hapus" title="Hapus"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg></button></form></div></td></tr>
    @empty
        <tr><td colspan="6">Belum ada aksesori yang sesuai.</td></tr>
    @endforelse
    </tbody></table></div>
    @include('admin.partials.pagination')
</section>
@endsection

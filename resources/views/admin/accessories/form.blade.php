@extends('admin.layout')
@section('title',$part?'Edit Aksesori':'Tambah Aksesori')
@section('content')
<div class="vehicle-heading"><div class="menu-editor-heading"><a class="menu-back-box" href="{{ route('admin.accessories.index') }}" aria-label="Kembali ke daftar"><span class="menu-back-chevron" aria-hidden="true"></span></a><h1>{{ $part?'Edit '.$part->title:'Tambah Aksesori' }}</h1></div></div>
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
@php
    $value = fn ($key,$default=null) => old('form')==='part' ? old($key,$default) : $default;
    $positions = json_decode($part->positions??'[]',true)??[];
    $model = $part ? $vehicles->firstWhere('id',$part->vehicle_id) : null;
@endphp
<form method="post" action="{{ $part?route('admin.accessories.update',$part->id):route('admin.accessories.store') }}">
    @csrf @if($part) @method('PUT') @endif
    <input type="hidden" name="form" value="part">
    <div class="vehicle-form-grid">
        <section class="panel">
            <h2>Informasi aksesori</h2>
            @if($part)<label>Unit kendaraan<input value="{{ $model->name??'—' }}" disabled></label>@else<label>Unit kendaraan<select name="vehicle_id" required><option value="">Pilih unit</option>@foreach($vehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected($value('vehicle_id')==$vehicle->id)>{{ $vehicle->name }}</option>@endforeach</select></label>@endif
            <label>Nama aksesori<input name="title" required maxlength="255" value="{{ $value('title',$part->title??'') }}"></label>
            <label>Kode kartu / slug<input name="part_key" required maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="Huruf kecil, angka, dan tanda hubung" value="{{ $value('part_key',$part->part_key??'') }}"></label>
            <label>Jenis<select name="kind" required>@foreach($kinds as $key=>$label)<option value="{{ $key }}" @selected($value('kind',$part->kind??'exterior')===$key)>{{ $label }}</option>@endforeach</select></label>
            <label>Deskripsi<textarea name="description" rows="3" maxlength="50000">{{ $value('description',$part->description??'') }}</textarea></label>
            <label>Grade yang sesuai (pisahkan dengan koma)<input name="grades" maxlength="1000" value="{{ $value('grades',implode(', ',json_decode($part->grades??'[]',true)??[])) }}"></label>
            <p class="muted media-note">Kosong berarti grade belum diketahui, bukan semua grade.@if($model && $model->grades) Grade pada master: {{ implode(', ',json_decode($model->grades,true)??[]) }}.@endif</p>
            <label>Catatan<textarea name="note" rows="2" maxlength="10000">{{ $value('note',$part->note??'') }}</textarea></label>
            <label>Catatan foto<textarea name="photo_status" rows="2" maxlength="10000">{{ $value('photo_status',$part->photo_status??'') }}</textarea></label>
            <label>Urutan<input type="number" name="sort_order" min="0" max="100000" required value="{{ $value('sort_order',$part->sort_order??0) }}"></label>
            <input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1" @checked($value('is_active',$part->is_active??false))> Aktif</label>
        </section>
        <section class="panel">
            <h2>Harga dan nomor part</h2>
            <label>Nomor part utama<input name="sku" maxlength="100" value="{{ $value('sku',$part->sku??'') }}"></label>
            <label>RTCO After Tax (Rp)<input type="number" name="price" min="0" max="999999999999" step="1" value="{{ $value('price',$part->price??'') }}"></label>
            <p class="muted media-note">Untuk harga per warna atau pilihan, isi rincian SKU di bawah. Jangan masukkan harga paket yang belum terverifikasi.</p>
            <label>Label / keterangan harga<input name="price_label" maxlength="255" value="{{ $value('price_label',$part->price_label??'') }}"></label>
            <label>Halaman dokumen sumber<input type="number" name="source_page" min="1" max="100000" value="{{ $value('source_page',$part->source_page??'') }}"></label>
            <label>Status / referensi sumber<input name="source_status" maxlength="255" value="{{ $value('source_status',$part->source_status??'') }}"></label>
            <label>Nama referensi harga<input name="reference_name" maxlength="255" value="{{ $value('reference_name',$part->reference_name??'') }}"></label>
            <label>Harga referensi (Rp)<input name="reference_price" type="number" min="0" max="999999999999" value="{{ $value('reference_price',$part->reference_price??'') }}"></label>
            <label>Catatan komponen<textarea name="components_note" rows="2" maxlength="10000">{{ $value('components_note',$part->components_note??'') }}</textarea></label>
            <h2 class="accessory-section-title">Foto dan posisi hotspot</h2>

            @include('admin.vehicles.media-select',['field'=>'media_id','label'=>'Foto utama','selected'=>$value('media_id',$part->media_id??null)])
            @foreach(['front'=>'Depan','rear'=>'Belakang','composite'=>'Gabungan'] as $position=>$label)
            <div class="accessory-position"><span>{{ $label }}</span><label>X (%)<input type="number" name="{{ $position }}_x" min="0" max="100" step="any" value="{{ $value($position.'_x',$positions[$position][0]??'') }}"></label><label>Y (%)<input type="number" name="{{ $position }}_y" min="0" max="100" step="any" value="{{ $value($position.'_y',$positions[$position][1]??'') }}"></label></div>
            @endforeach
        </section>
    </div>
    <div class="vehicle-save"><button type="submit" class="primary">Simpan Aksesori</button></div>
</form>
@if($part)
<section class="panel vehicle-colors">
    <h2>Rincian SKU, varian, dan komponen</h2>
    <div class="table-scroll"><table><thead><tr><th>Jenis</th><th>Nama</th><th>Nomor part</th><th>RTCO After Tax</th></tr></thead><tbody>
    @forelse($entries as $entry)
        <tr><td>{{ $types[$entry->type]??$entry->type }}@if($entry->vehicle_color_id)<small>{{ $colors->firstWhere('id',$entry->vehicle_color_id)->name??'' }}</small>@endif</td><td>{{ $entry->name }}</td><td>{{ $entry->sku??'—' }}</td><td>{{ $entry->price!==null?'Rp'.number_format($entry->price,0,',','.'):'—' }}</td></tr>
    @empty<tr><td colspan="4">Belum ada rincian SKU.</td></tr>@endforelse
    </tbody></table></div>
    <div class="vehicle-color-grid accessory-details">
        @foreach($entries as $entry)
            <details class="vehicle-color-card" @if(old('form')==='entry-'.$entry->id) open @endif><summary>{{ $entry->name }}</summary>
            @include('admin.accessories.entry-form',['entry'=>$entry])
            <form method="post" action="{{ route('admin.accessories.entries.destroy',[$part->id,$entry->id]) }}" inert data-confirm="Hapus rincian aksesori?" data-subject="{{ $entry->name ?: $entry->sku }}" data-detail="Rincian ini akan dihapus dari aksesori.">@csrf @method('DELETE')<button class="delete">Hapus rincian</button></form></details>
        @endforeach
        <details class="vehicle-color-card" @if(old('form')==='entry-new') open @endif><summary>+ Tambah rincian SKU</summary>@include('admin.accessories.entry-form',['entry'=>null])</details>
    </div>
</section>
<section class="panel vehicle-colors">
    <h2>Foto aksesori berdasarkan warna</h2>
    <div class="vehicle-color-grid">
        @forelse($colors as $color)
            @php $colorImageForm='image-'.$color->id; $selected=old('form')===$colorImageForm?old('media_id') : ($colorImages->get($color->id)->media_id??null); @endphp
            <form class="vehicle-color-card" method="post" action="{{ route('admin.accessories.images.save',$part->id) }}">@csrf
                <input type="hidden" name="form" value="{{ $colorImageForm }}"><input type="hidden" name="vehicle_color_id" value="{{ $color->id }}">
                <h3>{{ $color->name }}</h3>
                @include('admin.vehicles.media-select',['field'=>'media_id','label'=>'Foto aksesori','selected'=>$selected])
                <button class="secondary">Simpan foto</button>
            </form>
        @empty<p class="muted">Tambah warna pada Manajemen Unit Kendaraan terlebih dahulu.</p>@endforelse
    </div>
</section>
@else
<p class="muted">Simpan aksesori terlebih dahulu untuk menambahkan varian, komponen, dan foto berdasarkan warna.</p>
@endif
@endsection

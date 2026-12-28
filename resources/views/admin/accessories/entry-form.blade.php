@php
    $entryForm='entry-'.($entry->id??'new');
    $entryValue=fn ($key,$default=null)=>old('form')===$entryForm?old($key,$default):$default;
@endphp
<form method="post" action="{{ $entry?route('admin.accessories.entries.update',[$part->id,$entry->id]):route('admin.accessories.entries.store',$part->id) }}">
    @csrf @if($entry) @method('PUT') @endif
    <input type="hidden" name="form" value="{{ $entryForm }}">
    <label>Jenis rincian<select name="type" required>@foreach($types as $key=>$label)<option value="{{ $key }}" @selected($entryValue('type',$entry->type??'variant')===$key)>{{ $label }}</option>@endforeach</select></label>
    <label>Warna (wajib untuk varian)<select name="vehicle_color_id"><option value="">Tidak terikat warna</option>@foreach($colors as $color)<option value="{{ $color->id }}" @selected($entryValue('vehicle_color_id',$entry->vehicle_color_id??null)==$color->id)>{{ $color->name }}</option>@endforeach</select></label>
    <label>Nama<input name="name" required maxlength="255" value="{{ $entryValue('name',$entry->name??'') }}"></label>
    <label>Nomor part<input name="sku" maxlength="100" value="{{ $entryValue('sku',$entry->sku??'') }}"></label>
    <label>RTCO After Tax (Rp)<input name="price" type="number" min="0" max="999999999999" value="{{ $entryValue('price',$entry->price??'') }}"></label>
    <label>Label harga<input name="price_label" maxlength="255" value="{{ $entryValue('price_label',$entry->price_label??'') }}"></label>
    <label>Halaman sumber<input name="source_page" type="number" min="1" max="100000" value="{{ $entryValue('source_page',$entry->source_page??'') }}"></label>
    <label>Urutan<input name="sort_order" type="number" min="0" max="100000" required value="{{ $entryValue('sort_order',$entry->sort_order??0) }}"></label>
    <button class="secondary">Simpan rincian</button>
</form>

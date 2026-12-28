@php
    $skuForm='sku-'.($sku->id??'new');
    $skuValue=fn ($key,$default=null)=>old('form')===$skuForm?old($key,$default):$default;
@endphp
<form method="post" action="{{ $sku?route('admin.merchandise.skus.update',[$product->id,$sku->id]):route('admin.merchandise.skus.store',$product->id) }}">
    @csrf @if($sku) @method('PUT') @endif
    <input type="hidden" name="form" value="{{ $skuForm }}">
    <label>Jenis<select name="type" required>@foreach($types as $key=>$label)<option value="{{ $key }}" @selected($skuValue('type',$sku->type??'size')===$key)>{{ $label }}</option>@endforeach</select></label>
    <label>Ukuran / warna<input name="label" maxlength="100" placeholder="S, M atau Black" value="{{ $skuValue('label',$sku->label??'') }}"></label>
    <label>Part Number<input name="sku" required maxlength="100" value="{{ $skuValue('sku',$sku->sku??'') }}"></label>
    <label>Harga varian (Rp)<input type="number" name="price" min="0" max="999999999999" step="1" value="{{ $skuValue('price',$sku->price??'') }}"></label>
    <label>Urutan<input type="number" name="sort_order" required min="0" max="100000" value="{{ $skuValue('sort_order',$sku->sort_order??0) }}"></label>
    <button class="secondary">Simpan Part Number</button>
</form>

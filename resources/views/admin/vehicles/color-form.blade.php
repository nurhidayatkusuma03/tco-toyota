@php
    $colorForm = 'color-'.($color->id??'new');
    $colorValue = fn ($field,$default=null) => old('form')===$colorForm ? old($field,$default) : $default;
@endphp
<form class="vehicle-color-form" method="post" action="{{ $color?route('admin.vehicles.colors.update',[$vehicle->id,$color->id]):route('admin.vehicles.colors.store',$vehicle->id) }}">
    @csrf @if($color) @method('PUT') @endif
    <input type="hidden" name="form" value="{{ $colorForm }}">
    <div class="vehicle-color-fields">
        <label>Nama warna<input name="name" required maxlength="255" value="{{ $colorValue('name',$color->name??'') }}"></label>
        <label>Kode warna<input name="color_key" required maxlength="64" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="Huruf kecil, angka, dan tanda hubung" value="{{ $colorValue('color_key',$color->color_key??'') }}"></label>
        <label>HEX<input type="color" name="hex" required value="{{ $colorValue('hex',$color->hex??'#ffffff') }}"></label>
        <label>Urutan<input type="number" name="sort_order" min="0" max="100000" required value="{{ $colorValue('sort_order',$color->sort_order??0) }}"></label>
    </div>
    <div class="vehicle-photo-grid">
        @include('admin.vehicles.media-select',['field'=>'front_media_id','label'=>'Foto depan','selected'=>$colorValue('front_media_id',$color->front_media_id??null)])
        @include('admin.vehicles.media-select',['field'=>'rear_media_id','label'=>'Foto belakang','selected'=>$colorValue('rear_media_id',$color->rear_media_id??null)])
    </div>
    <div class="vehicle-color-form-footer">
        <div class="vehicle-color-options">
            <input type="hidden" name="two_tone" value="0"><label class="menu-toggle"><input name="two_tone" type="checkbox" value="1" @checked($colorValue('two_tone',$color->two_tone??false))> Two-tone</label>
            <input type="hidden" name="is_default" value="0"><label class="menu-toggle"><input name="is_default" type="checkbox" value="1" @checked($colorValue('is_default',$color->is_default??false))> Warna default</label>
        </div>
        <button type="submit" class="primary">{{ $color?'Simpan warna':'Tambah warna' }}</button>
    </div>
</form>

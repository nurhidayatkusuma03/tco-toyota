@php($mediaCategory=request()->routeIs('admin.vehicles.*')?'vehicle':(request()->routeIs('admin.accessories.*')?'accessory':(request()->routeIs('admin.merchandise.*')?'merchandise':'other')))
<div data-media-field data-category="{{ $mediaCategory }}" class="media-field">
    <label>{{ $label }}
        <select name="{{ $field }}">
            <option value="">Tanpa gambar</option>
            @foreach($media as $image)
                <option value="{{ $image->id }}" data-url="{{ route('public.media',$image->id) }}" data-name="{{ $image->name }}" @selected((string)$selected===(string)$image->id)>{{ $image->name }} ({{ $image->category }})</option>
            @endforeach
        </select>
    </label>
    <img class="vehicle-media-preview" data-media-preview @if(!$selected) hidden @else src="{{ route('public.media',$selected) }}" @endif alt="">
    <div class="media-field-actions" hidden data-media-actions>
        <button type="button" class="secondary" data-media-pick>Pilih gambar</button>
        <button type="button" class="secondary" data-media-upload>+ Unggah</button>
        <button type="button" class="media-clear" data-media-clear>Hapus pilihan</button>
    </div>
    <p class="media-field-name" data-media-name hidden></p>
</div>

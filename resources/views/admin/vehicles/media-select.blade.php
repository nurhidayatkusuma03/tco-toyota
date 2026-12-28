<label>{{ $label }}
    <select name="{{ $field }}">
        <option value="">Tanpa gambar</option>
        @foreach($media as $image)
            <option value="{{ $image->id }}" @selected((string)$selected===(string)$image->id)>{{ $image->name }} ({{ $image->category }}) — #{{ $image->id }}</option>
        @endforeach
    </select>
</label>
@if($selected && $media->contains(fn ($image) => (string)$image->id === (string)$selected))
    <img class="vehicle-media-preview" src="{{ route('public.media',$selected) }}" alt="">
@endif

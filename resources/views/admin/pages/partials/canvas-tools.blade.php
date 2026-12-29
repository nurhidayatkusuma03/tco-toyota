<div class="canvas-tools" role="group" aria-label="Atur posisi item">
    @foreach([
        'move'=>['Geser item di canvas','M12 3v18M3 12h18M9 6l3-3 3 3M9 18l3 3 3-3M6 9l-3 3 3 3M18 9l3 3-3 3'],
        'undo'=>['Urungkan posisi','M9 5 3 11l6 6M3 11h12a6 6 0 0 1 6 6v2'],
        'redo'=>['Ulangi posisi','M15 5l6 6-6 6M21 11H9a6 6 0 0 0-6 6v2'],
        'front'=>['Majukan satu lapis','M3 8l9-5 9 5-9 5zM3 13l9 5 9-5M3 17l9 5 9-5'],
        'back'=>['Mundurkan satu lapis','M3 7l9-5 9 5M3 11l9-5 9 5M3 16l9-5 9 5-9 5z'],
        'smaller'=>['Perkecil item','M4 4l6 6M4 10h6V4M20 20l-6-6M14 20v-6h6'],
        'larger'=>['Perbesar item','M10 10 4 4M4 10V4h6M14 14l6 6M14 20h6v-6'],
        'reset'=>['Kembalikan posisi dan ukuran','M4 5v6h6M4 11a8 8 0 1 1 2 7']
    ] as $action=>[$label,$path])
        <button type="button" data-canvas="{{ $action }}" aria-label="{{ $label }}" title="{{ $label }}" @if($action==='move') aria-pressed="false" @else disabled @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $path }}"/></svg>
        </button>
    @endforeach
</div>

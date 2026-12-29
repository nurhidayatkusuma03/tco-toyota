@php
    $kind = $format['kind'] ?? 'default';
    $css = \App\Support\TextFormat::style($format);
    $lines = preg_split('/\R/u', $content, -1, PREG_SPLIT_NO_EMPTY);
    $listTag = $kind === 'ordered' ? 'ol' : 'ul';
@endphp
@if(in_array($kind,['ordered','bullets'],true))
    <{{ $listTag }} class="{{ $textClass }}" style="padding-inline-start:1.4em;list-style:{{ $kind==='ordered'?'decimal':'disc' }} inside;overflow-wrap:anywhere;{{ $css }}">
        @foreach($lines as $line)
            @if(trim($line)!=='')<li>{{ $line }}</li>@endif
        @endforeach
    </{{ $listTag }}>
@elseif($kind==='quote')
    <blockquote class="{{ $textClass }}" style="border-inline-start:3px solid currentColor;padding-inline-start:1em;white-space:pre-line;overflow-wrap:anywhere;{{ $css }}">{{ $content }}</blockquote>
@else
    @foreach(preg_split('/\R(?:[ \t]*\R)+/u',$content) as $paragraph)
        <p class="{{ $textClass }}" style="white-space:pre-line;overflow-wrap:anywhere;{{ $loop->first?'':'margin-top:1em;' }}{{ $css }}">{{ $paragraph }}</p>
    @endforeach
@endif

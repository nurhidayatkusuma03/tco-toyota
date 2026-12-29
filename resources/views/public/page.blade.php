<!doctype html>
<html lang="id">
<head>
    @if(!empty($builderPreview))<base href="{{ rtrim(route('public.home'),'/') }}/">@endif
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $page->title }} | TCO Toyota</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared-navbar.css') }}?v={{ filemtime(public_path('assets/css/shared-navbar.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/public-page.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/card-components.css') }}">
</head>
<body class="tco-content-page">
@include('frontend.partials.navbar')
<main class="tco-page-main">
@if($page->template==='builder')
    @unless(($blocks[0]['type']??null)==='hero')<div class="tco-page-title"><h1>{{ $page->title }}</h1></div>@endunless
    @foreach($blocks as $block)
        @include('public.page-block',['block'=>$block,'previewIndex'=>!empty($builderPreview)?$loop->index:null])
    @endforeach
    @if(!$blocks)<div class="tco-page-title"><p>Belum ada konten.</p></div>@endif
@else
    <div class="tco-legacy-page">
        <h1>{{ $page->title }}</h1>
        @if($page->media_id && isset($blockMedia[$page->media_id]))
            <img class="tco-legacy-cover" src="{{ route('public.media',$page->media_id) }}" alt="{{ $blockMedia[$page->media_id]->alt_text??'' }}">
        @endif
        @foreach($blocks as $block)<p class="tco-preserve">{{ $block['body']??'' }}</p>@endforeach
    </div>
@endif
</main>
<script>const menu=document.querySelector("#menu-button"), nav=document.querySelector("#mobile-nav"); if(menu&&nav)menu.addEventListener("click",()=>{nav.hidden=!nav.hidden;menu.setAttribute("aria-expanded",String(!nav.hidden));});</script>
@if(!empty($builderPreview))<script src="{{ asset('assets/js/custom-builder-preview.js') }}" defer></script>@endif
<script src="{{ asset('assets/js/canvas-layout.js') }}" defer></script>
</body></html>

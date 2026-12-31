<!doctype html>
<html lang="id">
<head>
    @if(!empty($builderPreview))<base href="{{ rtrim(route('public.home'),'/') }}/">@endif
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&amp;family=Manrope:wght@400;500;600;700;800&amp;display=swap">
    <title>{{ $page->title }} | TCO Toyota</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared-navbar.css') }}?v={{ filemtime(public_path('assets/css/shared-navbar.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/public-page.css') }}?v={{ filemtime(public_path('assets/css/public-page.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/card-components.css') }}">
    @include('frontend.partials.motion')
</head>
<body class="tco-content-page">
@include('frontend.partials.navbar')
<main class="tco-page-main">
@include('public.page-content')
</main>
<script>const menu=document.querySelector("#menu-button"), nav=document.querySelector("#mobile-nav"); if(menu&&nav)menu.addEventListener("click",()=>{nav.hidden=!nav.hidden;menu.setAttribute("aria-expanded",String(!nav.hidden));});</script>
@if(!empty($builderPreview))<script src="{{ asset('assets/js/custom-builder-preview.js') }}" defer></script>@endif
@if(!empty($builderPreview))
<script src="{{ asset('assets/js/canvas-layout.js') }}?v={{ filemtime(public_path('assets/js/canvas-layout.js')) }}" defer></script>
@else
<script src="{{ asset('assets/js/public-layout.js') }}?v={{ filemtime(public_path('assets/js/public-layout.js')) }}" defer></script>
@endif
</body></html>

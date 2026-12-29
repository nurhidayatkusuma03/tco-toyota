<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="csrf-token" content="{{ csrf_token() }}"><meta name="media-upload" content="{{ route('admin.media.store') }}"><meta name="media-base" content="{{ url('media') }}"><meta name="media-options" content="{{ route('admin.cms.page.media') }}"><script src="{{ asset('assets/js/admin-media-picker.js') }}" defer></script><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') | TCO Toyota</title><link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}"><link rel="stylesheet" href="{{ asset('assets/css/cms.css') }}">@if(trim($__env->yieldContent('body-class'))==='builder-mode')<link rel="stylesheet" href="{{ asset('assets/css/page-builder.css') }}">@endif
<link rel="stylesheet" href="{{ asset('assets/css/admin-studio.css') }}?v={{ filemtime(public_path('assets/css/admin-studio.css')) }}"><link rel="stylesheet" href="{{ asset('assets/css/admin-select.css') }}?v={{ filemtime(public_path('assets/css/admin-select.css')) }}"><script defer src="{{ asset('assets/js/admin-select.js') }}?v={{ filemtime(public_path('assets/js/admin-select.js')) }}"></script>
<script defer src="{{ asset('assets/js/admin-dialog.js') }}?v={{ filemtime(public_path('assets/js/admin-dialog.js')) }}"></script>
@if(trim($__env->yieldContent('body-class'))==='unit-studio')
    <link rel="stylesheet" href="{{ asset('assets/css/unit-studio.css') }}?v={{ filemtime(public_path('assets/css/unit-studio.css')) }}">
    <script defer src="{{ asset('assets/js/admin-vehicle-editor.js') }}?v={{ filemtime(public_path('assets/js/admin-vehicle-editor.js')) }}"></script>
    <noscript><style>
        body.unit-studio .studio-ready{display:block;height:auto;padding:16px}
        body.unit-studio .studio-ready .studio-workspace{display:block}
        body.unit-studio .studio-ready :is(.studio-stage,.vehicle-editor-tabs){display:none}
        body.unit-studio .studio-ready :is(.unit-jumps,.vehicle-color-editor>summary,.vehicle-editor-panel[hidden],[data-vehicle-save][hidden]){display:block!important}
        body.unit-studio .studio-ready .vehicle-editor-panel{margin-block:24px}
    </style></noscript>
@endif
<link rel="stylesheet" href="{{ asset('assets/css/admin-dialog.css') }}?v={{ filemtime(public_path('assets/css/admin-dialog.css')) }}">
</head>
<body class="admin-page @yield('body-class')">
<aside class="admin-sidebar">
    <a class="brand" href="{{ route('admin.dashboard') }}"><span class="shell-brand-mark" aria-hidden="true">T</span><span class="shell-brand-copy">TCO <span>TOYOTA</span><small>Management console</small></span></a>
    <nav aria-label="Admin" class="shell-nav">
        @php
            $icons=[
                'Dashboard'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
                'Manajemen Menu'=>'M4 6h16M4 12h16M4 18h16',
                'Manajemen Halaman'=>'M6 3h8l4 4v14H6z M14 3v5h4 M9 12h6M9 16h6',
                'Media Library'=>'M3 4h18v16H3z M3 16l5-5 4 4 3-3 6 6 M15 8h.01',
                'Unit Kendaraan'=>'M5 11l2-6h10l2 6 M3 11h18v7H3z M5 18v2M19 18v2M7 14h.01M17 14h.01',
                'TCO & Aksesori'=>'M14 6l4 4 3-3a6 6 0 0 1-8 8l-6 6-4-4 6-6a6 6 0 0 1 8-8z',
                'Merchandise'=>'M5 7h14l2 14H3z M9 8V5a3 3 0 0 1 6 0v3',
            ];
            $navigation=[
                ''=>[['Dashboard',route('admin.dashboard'),request()->routeIs('admin.dashboard')]],
                'Website'=>[
                    ['Manajemen Menu',route('admin.cms.index','menus'),request()->route('kind')==='menus'||request()->routeIs('admin.cms.menu.*')],
                    ['Manajemen Halaman',route('admin.cms.index','pages'),request()->route('kind')==='pages'||request()->routeIs('admin.cms.page.*','admin.builtin.*')],
                    ['Media Library',route('admin.media.index'),request()->routeIs('admin.media.*')],
                ],
                'Katalog'=>[
                    ['Unit Kendaraan',route('admin.vehicles.index'),request()->routeIs('admin.vehicles.*')],
                    ['TCO & Aksesori',route('admin.accessories.index'),request()->routeIs('admin.accessories.*')],
                    ['Merchandise',route('admin.merchandise.index'),request()->routeIs('admin.merchandise.*')],
                ]
            ];
        @endphp
        @foreach($navigation as $group=>$links)
            @if($group)<h2>{{ $group }}</h2>@endif
            @foreach($links as [$label,$url,$active])
                <a href="{{ $url }}" @if($active) class="active" aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icons[$label] }}"/></svg><span>{{ $label }}</span></a>
            @endforeach
        @endforeach
    </nav>
    <div class="shell-sidebar-footer"><form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="shell-logout"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H4v16h6M9 12h12m-4-4 4 4-4 4"/></svg><span>Keluar</span></button></form></div>
</aside>
<main class="workspace">
    <header class="shell-topbar">
        <div class="shell-breadcrumb"><span>Workspace</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg><strong>@yield('title')</strong></div>
        <a class="visit-site" href="{{ route('public.home') }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M10 5H5v14h14v-5"/></svg><span>Lihat website</span></a>
        <div class="account"><span class="shell-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role==='super_admin'?'Super Admin':'Admin Toyota' }}</small></div></div>
    </header>
    <section class="content">@yield('content')</section>
</main>
@include('admin.confirm')
</body></html>

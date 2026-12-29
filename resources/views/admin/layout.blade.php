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
<aside>
    <a class="brand" href="{{ route('admin.dashboard') }}">TCO <span>TOYOTA</span></a>
    <nav aria-label="Admin">
        @php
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
                <a href="{{ $url }}" @if($active) class="active" aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        @endforeach
    </nav>
</aside>
<main class="workspace">
    <header>
        <a class="visit-site" href="{{ route('public.home') }}" target="_blank" rel="noopener">Lihat website</a>
        <div class="account"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role==='super_admin'?'Super Admin':'Admin Toyota' }}</small></div>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="secondary">Keluar</button></form>
    </header>
    <section class="content">@yield('content')</section>
</main>
@include('admin.confirm')
</body></html>

@if(empty($layoutPreview) && empty($builderPreview))
    <link rel="stylesheet" href="{{ asset('assets/css/public-motion.css') }}?v={{ filemtime(public_path('assets/css/public-motion.css')) }}">
    <script defer src="{{ asset('assets/js/public-motion.js') }}?v={{ filemtime(public_path('assets/js/public-motion.js')) }}"></script>
@endif

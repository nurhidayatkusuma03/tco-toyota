<!doctype html>
<html lang="id">
<head>
  <base href="{{ rtrim(route('public.home'), '/') }}/">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8f6">
  <title>Detail Unit — TCO Kalla Toyota</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/css/detail.css') }}?v={{ filemtime(public_path('assets/css/detail.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/shared-navbar.css') }}?v={{ filemtime(public_path('assets/css/shared-navbar.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/card-components.css') }}">
    @include('frontend.partials.motion')
</head>
<body @if(!empty($layout['positions'])) data-positions="{{ json_encode($layout['positions']) }}" @endif>
  @include('frontend.partials.navbar')
  <main>
    <section class="hero" id="hero">
      <div class="hero-inner">
        <div class="breadcrumbs"><a href="index.html#katalog">Aksesori Toyota</a><span>›</span><strong id="breadcrumb-unit">Agya</strong></div>
        <div class="hero-copy"><span class="eyebrow">{{ $copy['detail_kicker'] }}</span><h1 id="hero-title">NEW <em>AGYA</em></h1><p id="hero-tagline" class="tagline">Explore the details.</p></div>
        <div class="hero-visual" id="hero-visual" aria-label="Foto unit depan dan belakang">
          <div class="hero-angle hero-angle-front" data-angle="front">
            <img id="hero-car" src="" alt="Tampak depan unit" draggable="false">
            <div class="hero-hotspots" id="hero-hotspots-front" aria-label="Titik aksesori tampak depan"></div>
          </div>
          <div class="hero-angle hero-angle-rear" data-angle="rear">
            <img id="hero-car-rear" src="" alt="Tampak belakang unit" draggable="false">
            <div class="hero-hotspots" id="hero-hotspots-rear" aria-label="Titik aksesori tampak belakang"></div>
          </div>
          <div class="hero-view-toggle" id="hero-view-toggle" aria-label="Tampak kendaraan">
            <button type="button" data-hero-view="front" aria-pressed="true">Depan</button>
            <button type="button" data-hero-view="rear" aria-pressed="false">Belakang</button>
          </div>
        </div>
        <p id="hero-image-error" class="image-error" hidden>Foto unit belum tersedia.</p>
        <div class="color-panel" id="color-panel" role="group" aria-label="Pilihan warna kendaraan"><strong>PILIH WARNA</strong><div class="color-list" id="color-list"></div><small id="color-name">White</small></div>
        <div class="hero-stats"><div class="stat"><strong id="hero-category">Hatchback</strong><small>Model Toyota</small></div><div class="stat"><strong>Juli 2026</strong><small>Periode harga TCO</small></div><div class="stat"><strong>Katalog Informasi</strong><small>Bukan transaksi</small></div></div>
      </div>
    </section>
    <section class="details-section native-cols-{{ $layout['columns']['parts'] }}" id="parts" @include('frontend.partials.catalog-card-attributes',['config'=>$layout['cards']['parts']??[]])>
      <div class="content-wrap">
        <div class="unit-switcher" id="swipe-zone" aria-label="Navigasi unit"><button class="unit-arrow" id="prev-unit" type="button" aria-label="Unit sebelumnya">←</button><div class="unit-switcher-center"><small>EXPLORE TOYOTA MODELS</small><strong id="unit-switch-label">AGYA</strong><span id="unit-counter">01 / 17</span></div><button class="unit-arrow" id="next-unit" type="button" aria-label="Unit berikutnya">→</button></div>
        <div class="detail-tabs" role="tablist" aria-label="Kategori part"><button type="button" role="tab" data-tab="all" class="active" aria-selected="true">All <span id="part-count" class="tab-count">0</span></button><button type="button" role="tab" data-tab="interior">Interior</button><button type="button" role="tab" data-tab="exterior">Exterior</button></div>

        @if(($layout['cards']['parts']['placement']??'after')==='before') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['parts']??[]]) @endif
        <section class="parts-section"><div class="section-heading"><h2>{{ $copy['parts_title'] }}</h2><p>Harga merupakan <strong>RTCO After Tax (Selling Price to Customer)</strong> pada dokumen National TCO Master Part and Price List Juli 2026. Bukan harga transaksi maupun penawaran aktif.</p></div>@include('frontend.partials.workshop-stock',['stockKind'=>'part'])
        <p id="unit-error" role="alert" hidden>Gagal memuat katalog. Silakan coba lagi.</p><div id="tab-content" role="tabpanel" aria-live="polite"></div></section>
        @if(($layout['cards']['parts']['placement']??'after')==='after') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['parts']??[]]) @endif
        <div class="information-note"><strong>{{ $copy['info_title'] }}</strong>@include('public.formatted-text',['format'=>$layout['formats']['info_body']??[],'content'=>$copy['info_body'],'textClass'=>''])
</div>
      </div>
    </section>
  </main>
  <aside id="part-estimate" aria-label="Total harga sparepart" hidden>
    <button id="estimate-toggle" type="button" aria-expanded="false" aria-controls="estimate-lines">
      <span>Total Harga · <span id="estimate-count"></span></span>
      <strong id="estimate-total" aria-live="polite"></strong>
      <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 15 6-6 6 6"/></svg>
    </button>
    <ul id="estimate-lines" hidden></ul>
  </aside>
  <footer class="footer">© 2026 Kalla Toyota · Katalog Informasi Toyota Customization Option</footer>
  <div id="hero-part-tooltip" class="hero-part-tooltip" role="tooltip" hidden></div>

  <script>
window.TCO_LAYOUT_PREVIEW = {{ $layoutPreview ? 'true' : 'false' }};
window.CATALOG = {{ Illuminate\Support\Js::from($vehicles) }};
@if(!empty($previewUnit))
window.TCO_UNIT_DATA = {{ Illuminate\Support\Js::from($previewUnit) }};
@endif
window.TCO_UNIT_ENDPOINT = {{ Illuminate\Support\Js::from(url('catalog/units')) }};
</script>
<script src="{{ asset('assets/js/detail.js') }}?v={{ filemtime(public_path('assets/js/detail.js')) }}"></script>
@if($layoutPreview)<script src="{{ asset('assets/js/builtin-preview.js') }}" defer></script>@endif
@if(!empty($layoutPreview))
<script src="{{ asset('assets/js/canvas-layout.js') }}?v={{ filemtime(public_path('assets/js/canvas-layout.js')) }}" defer></script>
@else
<script src="{{ asset('assets/js/public-layout.js') }}?v={{ filemtime(public_path('assets/js/public-layout.js')) }}" defer></script>
@endif
</body>
</html>

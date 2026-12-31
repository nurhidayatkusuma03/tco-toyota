<!doctype html>
<html lang="id">
<head>
  <base href="{{ rtrim(route('public.home'), '/') }}/">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8f6">
  @foreach($heroPhotos??[] as $photo)
    <link rel="preload" as="image" fetchpriority="high" href="{{ $photo }}">
  @endforeach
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
        <div class="hero-stats"><div class="stat"><strong id="hero-category">Hatchback</strong><small>Model Toyota</small></div><div class="stat"><strong>Juli 2026</strong><small>Periode harga TCO</small></div><div class="stat"><strong>Katalog Informasi</strong><small>Bukan transaksi</small></div></div>
      </div>
    </section>
    <section class="details-section native-cols-{{ $layout['columns']['parts'] }}" id="parts" @include('frontend.partials.catalog-card-attributes',['config'=>$layout['cards']['parts']??[]])>
      <div class="content-wrap">
        <nav class="model-picker" aria-label="Pilih unit Toyota">
          <div class="model-toolbar">
            <h2>Pilih unit <span id="unit-counter"></span></h2>
            <div class="model-arrows">
              <button id="models-back" type="button" aria-controls="model-strip" aria-label="Geser daftar ke kiri">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg>
              </button>
              <button id="models-next" type="button" aria-controls="model-strip" aria-label="Geser daftar ke kanan">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg>
              </button>
            </div>
          </div>
          <div id="model-strip">
            @foreach($vehicles as $vehicle)
              <button class="model-tile" type="button" data-model="{{ $loop->index }}" aria-pressed="false">
                <span class="model-photo">
                  @if($vehicle['poster'])
                    <img loading="lazy" fetchpriority="low" decoding="async" draggable="false" alt=""
                         src="{{ $vehicle['poster'] }}">
                  @endif
                  <span>Foto belum tersedia</span>
                </span>
                <span>{{ $vehicle['name'] }}</span>
              </button>
            @endforeach
          </div>
        </nav>
        <div class="detail-tabs" role="tablist" aria-label="Kategori part"><button type="button" role="tab" data-tab="all" class="active" aria-selected="true">Semua <span id="part-count" class="tab-count">0</span></button><button type="button" role="tab" data-tab="interior">Interior</button><button type="button" role="tab" data-tab="exterior">Exterior</button></div>

        @if(($layout['cards']['parts']['placement']??'after')==='before') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['parts']??[]]) @endif
        <section class="parts-section"><div class="section-heading"><h2>{{ $copy['parts_title'] }}</h2><p>Harga merupakan <strong>RTCO After Tax (Selling Price to Customer)</strong> pada dokumen National TCO Master Part and Price List Juli 2026. Bukan harga transaksi maupun penawaran aktif.</p></div>@include('frontend.partials.workshop-stock',['stockKind'=>'part'])
        <p id="unit-error" role="alert" hidden>Gagal memuat katalog. Silakan coba lagi.</p><div id="tab-content" role="tabpanel" aria-live="polite"></div></section>
        @if(($layout['cards']['parts']['placement']??'after')==='after') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['parts']??[]]) @endif
        <div class="information-note"><strong>{{ $copy['info_title'] }}</strong>@include('public.formatted-text',['format'=>$layout['formats']['info_body']??[],'content'=>$copy['info_body'],'textClass'=>''])
</div>
      </div>
    </section>
  </main>
  <div id="color-panel" class="color-panel" role="group" aria-label="Pilihan warna kendaraan" hidden>
    <div class="color-caption">
      <span>Warna unit</span>
      <strong id="color-name" aria-live="polite" aria-atomic="true"></strong>
    </div>
    <div class="color-list" id="color-list"></div>
  </div>
  <aside id="part-estimate" aria-label="Total harga sparepart" hidden>
    <button id="estimate-toggle" type="button" aria-expanded="false" aria-controls="estimate-list">
      <span>Total Harga · <span id="estimate-count"></span></span>
      <strong id="estimate-total" aria-live="polite"></strong>
      <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 15 6-6 6 6"/></svg>
    </button>
    <div id="estimate-list" hidden>
      <div class="estimate-heading">
        <strong id="estimate-model"></strong>
        <button id="estimate-clear" type="button">Hapus semua</button>
      </div>
      <ul id="estimate-lines"></ul>
    </div>
  </aside>
  <footer class="footer">© 2026 Kalla Toyota · Katalog Informasi Toyota Customization Option</footer>
  <div id="hero-part-tooltip" class="hero-part-tooltip" role="tooltip" hidden></div>

  <script>
window.TCO_LAYOUT_PREVIEW = {{ $layoutPreview ? 'true' : 'false' }};
window.CATALOG = {{ Illuminate\Support\Js::from($vehicles) }};
@if(!empty($initialUnit))
window.TCO_UNIT_DATA = {{ Illuminate\Support\Js::from($initialUnit) }};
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

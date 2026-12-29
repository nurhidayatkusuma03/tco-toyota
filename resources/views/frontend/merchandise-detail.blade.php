<!doctype html>
<html lang="id">
<head>
  <base href="{{ rtrim(route('public.home'), '/') }}/">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8f6">
  <title>Detail Merchandise GR — TCO Kalla Toyota</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/css/detail.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/shared-navbar.css') }}?v={{ filemtime(public_path('assets/css/shared-navbar.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/merchandise-detail.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/builtin-layout.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/card-components.css') }}">
</head>
<body @if(!empty($layout['positions'])) data-positions="{{ json_encode($layout['positions']) }}" @endif class="merch-detail-page">
  @include('frontend.partials.navbar')
  <main class="merch-detail-main">
    <section class="merch-detail-hero" id="hero">
      <div class="wide-container">
        <div class="merch-breadcrumb"><a href="index.html#merchandise">Merchandise</a><span> / </span><strong id="merch-breadcrumb-title">Koleksi</strong></div>
        <div class="merch-detail-hero-grid">
          <div class="merch-detail-copy">
            <span class="merch-overline">{{ $copy['merch_kicker'] }}</span>
            <h1 id="merch-detail-title">GR Merchandise</h1>
            <p id="merch-detail-description">Jelajahi pilihan produk Toyota Gazoo Racing.</p>
            <div class="merch-detail-meta"><span id="merch-product-count">0 PRODUK</span><span>KOLEKSI GR</span></div>
          </div>
          <div class="merch-detail-visual"><img id="merch-detail-image" src="" alt="Koleksi Toyota Gazoo Racing"></div>
        </div>
      </div>
    </section>
    <section class="merch-products-section" id="products" @include('frontend.partials.catalog-card-attributes',['config'=>$layout['cards']['products']??[]])>
      <div class="wide-container">
        <div class="merch-category-switcher" aria-label="Navigasi kategori merchandise"><button type="button" id="prev-merch-category" aria-label="Kategori sebelumnya">←</button><div><small>EXPLORE GR COLLECTION</small><strong id="merch-category-label">POLO SHIRT</strong><span id="merch-category-counter">01 / 09</span></div><button type="button" id="next-merch-category" aria-label="Kategori berikutnya">→</button></div>
        <div class="merch-products-heading">
          <div><span class="merch-overline">EXPLORE THE ITEMS</span><h2>{{ $copy['products_title'] }} <em>{{ $copy['products_accent'] }}</em></h2>@include('public.formatted-text',['format'=>$layout['formats']['products_body']??[],'content'=>$copy['products_body'],'textClass'=>''])
</div>
          <label class="merch-detail-search"><span class="sr-only">Cari produk</span><input id="merch-product-search" type="search" placeholder="Cari nama produk, warna, atau Part Number..."><span>⌕</span></label>
        </div>
        @if(($layout['cards']['products']['placement']??'after')==='before') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['products']??[]]) @endif
        <div id="merch-product-grid" class="merch-product-grid native-cols-{{ $layout['columns']['products'] }}" aria-live="polite"></div>
        @if(($layout['cards']['products']['placement']??'after')==='after') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['products']??[]]) @endif
        <p id="merch-empty" class="merch-empty" hidden>Produk tidak ditemukan. Coba kata kunci lain.</p>
        @include('public.formatted-text',['format'=>$layout['formats']['products_note']??[],'content'=>$copy['products_note'],'textClass'=>'merch-detail-note'])

        <a class="merch-back-link" href="index.html#merchandise">← Kembali ke semua kategori Merchandise</a>
      </div>
    </section>
  </main>
  <footer class="footer">© 2026 Kalla Toyota · Toyota Gazoo Racing Merchandise Catalogue</footer>

  <script>
window.TCO_LAYOUT_PREVIEW = {{ $layoutPreview ? 'true' : 'false' }};
window.GR_MERCHANDISE = {{ Illuminate\Support\Js::from($merchandise) }};
</script>
<script src="{{ asset('assets/js/merchandise-detail.js') }}"></script>
@if($layoutPreview)<script src="{{ asset('assets/js/builtin-preview.js') }}" defer></script>@endif
<script src="{{ asset('assets/js/canvas-layout.js') }}" defer></script>
</body>
</html>
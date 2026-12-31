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
  <link rel="stylesheet" href="{{ asset('assets/css/merchandise-detail.css') }}?v={{ filemtime(public_path('assets/css/merchandise-detail.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/builtin-layout.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/card-components.css') }}">
    @include('frontend.partials.motion')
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
          </div>
          <div class="merch-detail-visual"><img id="merch-detail-image" src="" alt="Koleksi Toyota Gazoo Racing"></div>
        </div>
      </div>
    </section>
    <section class="merch-products-section" id="products" @include('frontend.partials.catalog-card-attributes',['config'=>$layout['cards']['products']??[]])>
      <div class="wide-container">
        <nav class="merch-category-switcher" aria-label="Kategori merchandise"></nav>
        <div class="merch-products-heading">
          <div>
            <h2>{{ $copy['products_title'] }} <em>{{ $copy['products_accent'] }}</em></h2>
            @include('public.formatted-text',['format'=>$layout['formats']['products_body']??[],'content'=>$copy['products_body'],'textClass'=>''])
          </div>
          <div class="collection-tools">
            <label class="merch-detail-search">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
              <input id="merch-product-search" type="search" aria-label="Cari produk atau nomor part" placeholder="Cari produk atau nomor part">
            </label>
            <button type="button" id="filter-open" aria-controls="collection-filter" aria-expanded="false">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 7h5m5 0h10M2 17h11m5 0h4"/><circle cx="9.5" cy="7" r="2.5"/><circle cx="15.5" cy="17" r="2.5"/></svg>
              Filter &amp; urutkan
            </button>
          </div>
        </div>
        @include('frontend.partials.workshop-stock',['stockKind'=>'merch'])
        <form id="collection-filter" hidden>
          <fieldset id="size-options"></fieldset>
          <fieldset id="color-options"></fieldset>
          <fieldset><legend>Urutan harga</legend>
            <label><input type="radio" name="sort" value="default" checked>Katalog</label>
            <label><input type="radio" name="sort" value="asc">Terendah</label>
            <label><input type="radio" name="sort" value="desc">Tertinggi</label>
          </fieldset>
          <button type="reset">Atur ulang</button>
        </form>
        <div id="merch-product-count" role="status"></div>
        @if(($layout['cards']['products']['placement']??'after')==='before') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['products']??[]]) @endif
        <div id="merch-product-grid" class="merch-product-grid native-cols-{{ $layout['columns']['products'] }}" aria-live="polite"></div>
        @if(($layout['cards']['products']['placement']??'after')==='after') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['products']??[]]) @endif
        <p id="merch-empty" class="merch-empty" hidden>Produk tidak ditemukan. Coba kata kunci lain.</p>
        @include('public.formatted-text',['format'=>$layout['formats']['products_note']??[],'content'=>$copy['products_note'],'textClass'=>'merch-detail-note'])

        <a class="merch-back-link" href="index.html#merchandise">Kembali ke semua kategori Merchandise</a>
      </div>
    </section>
  </main>
  <dialog id="merch-view" aria-labelledby="item-title">
    <form method="dialog"><button aria-label="Tutup detail produk">
      <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 5 14 14M5 19 19 5"/></svg>
    </button></form>
    <div class="item-view"></div>
  </dialog>
  <footer class="footer">© 2026 Kalla Toyota · Toyota Gazoo Racing Merchandise Catalogue</footer>

  <script>
window.TCO_LAYOUT_PREVIEW = {{ $layoutPreview ? 'true' : 'false' }};
window.GR_MERCHANDISE = {{ Illuminate\Support\Js::from($merchandise) }};
</script>
<script src="{{ asset('assets/js/merchandise-detail.js') }}?v={{ filemtime(public_path('assets/js/merchandise-detail.js')) }}"></script>
@if($layoutPreview)<script src="{{ asset('assets/js/builtin-preview.js') }}" defer></script>@endif
@if(!empty($layoutPreview))
<script src="{{ asset('assets/js/canvas-layout.js') }}?v={{ filemtime(public_path('assets/js/canvas-layout.js')) }}" defer></script>
@else
<script src="{{ asset('assets/js/public-layout.js') }}?v={{ filemtime(public_path('assets/js/public-layout.js')) }}" defer></script>
@endif
</body>
</html>
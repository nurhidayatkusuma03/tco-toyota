<!doctype html>
<html lang="id">
<head>
  <base href="{{ rtrim(route('public.home'), '/') }}/">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#f7f9f6">
  <meta name="description" content="Toyota Customization Option — katalog aksesori Toyota interaktif dari Kalla Toyota. Jelajahi model, lihat detail part dan temukan aksesori favorit Anda.">
  <title>Toyota Customization Option — Kalla Toyota</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/catalog-poster.css') }}?v={{ filemtime(public_path('assets/css/catalog-poster.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/shared-navbar.css') }}?v={{ filemtime(public_path('assets/css/shared-navbar.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/merchandise.css') }}?v={{ filemtime(public_path('assets/css/merchandise.css')) }}">

  <link rel="stylesheet" href="{{ asset('assets/css/builtin-layout.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/public-page.css') }}?v={{ filemtime(public_path('assets/css/public-page.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/card-components.css') }}">
    @include('frontend.partials.motion')
</head>
<body @if(!empty($layout['positions'])) data-positions="{{ json_encode($layout['positions']) }}" @endif class="home-page">
  <div id="top"></div>
  @include('frontend.partials.navbar')

  <main>
    @foreach($layout['order'] as $part)
    @switch($part)
    @case('home')
    <section id="home" class="hero-section section-anchor" aria-labelledby="hero-heading">
      <!-- Background grafis dibuat dengan SVG/CSS, bukan disatukan dengan foto mobil. -->
      <svg class="hero-lines" viewBox="0 0 1536 1024" preserveAspectRatio="none" aria-hidden="true">
        <path class="hero-line-white" d="M-36 103 C-19 271 75 460 204 532 C286 579 384 546 458 488" />
      </svg>
      <div class="hero-angle hero-angle-left" aria-hidden="true"></div>
      <div class="hero-angle hero-angle-right" aria-hidden="true"></div>
      <div class="wide-container hero-wrap">
        <div class="hero-copy">
          <p class="hero-kicker">{{ $copy['hero_kicker'] }}</p>
          <h1 id="hero-heading"><span>{{ $copy['hero_title'] }}</span><span class="gradient-text">{{ $copy['hero_accent'] }}</span></h1>
          @if(!\App\Support\TextFormat::customized($layout['formats']['hero_body']??[], $copy['hero_body']))
              <p class="hero-description">@if($copy['hero_body'] === \App\Support\BuiltinPages::PAGES['home']['sections']['home']['fields']['hero_body'][1])Lengkapi perjalananmu dengan berbagai pilihan aksesori original Toyota,<br class="desktop-only"> dirancang untuk gaya, kenyamanan, dan pengalaman berkendara yang lebih maksimal.@else{{ $copy['hero_body'] }}@endif</p>
          @else
              @include('public.formatted-text',['format'=>$layout['formats']['hero_body']??[],'content'=>$copy['hero_body'],'textClass'=>'hero-description'])
          @endif

        </div>
        <nav class="hero-progress" aria-label="Navigasi cepat antar bagian">
          @foreach($layout['order'] as $jump)
          <button class="progress-item {{ $loop->first?'current':'' }}" type="button" data-jump="{{ $jump }}" @if($loop->first) aria-current="step" @endif aria-label="{{ $loop->iteration }} · {{ $sectionLabels[$jump] }}" title="{{ $sectionLabels[$jump] }}"><span class="progress-line" aria-hidden="true"></span><span>{{ str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }}</span></button>
          @endforeach
        </nav>
        <!-- Layer mobil PNG/WebP transparan bisa dianimasikan tanpa menggerakkan background. -->
        <!-- Satu foto gabungan tiga mobil. Background CSS tetap terpisah. -->
        <div class="hero-visual hero-visual-v08">
          <img class="hero-trio-combined" @if($layout['position'] !== ['x'=>0,'y'=>0,'scale'=>100]) style="translate: {{ $layout['position']['x'] }}% {{ $layout['position']['y'] }}%; scale: {{ $layout['position']['scale']/100 }};" @endif data-layout-banner src="{{ $layout['hero_media_id'] ? route('public.media',$layout['hero_media_id']) : asset('assets/branding/hero-trio-combined.png') }}" width="1983" height="793" alt="{{ $layout['hero_media_id'] ? 'Banner Toyota' : 'Toyota Agya putih, Innova Zenix hitam, dan Raize abu-abu' }}" fetchpriority="high" decoding="async">
        </div>
        <div class="hero-bottom">
          @if(count($layout['order'])>1)
          <a href="#{{ $layout['order'][1]??'home' }}" class="scroll-indicator" aria-label="Lihat bagian berikutnya"><span class="mouse-outline"><span class="mouse-wheel"></span></span><span>SCROLL<br>TO EXPLORE</span></a>
          @endif
          @if(in_array('katalog',$layout['order'],true))
          <a href="#katalog" class="explore-catalog"  aria-label="Explore Catalog"><span>EXPLORE<br>CATALOG</span><span class="explore-arrow" aria-hidden="true">↘</span></a>
          @endif
        </div>
      </div>
    </section>

    @break
    @case('katalog')
    <section id="katalog" @include('frontend.partials.catalog-card-attributes',['config'=>$layout['cards']['katalog']??[]]) class="catalog-section section-anchor" aria-labelledby="catalog-title">
      <div class="wide-container">
        <div class="section-intro">
          <div><span class="small-index">EXPLORE THE COLLECTION / {{ str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }}</span><h2 id="catalog-title">{{ $copy['catalog_title'] }} <span>{{ $copy['catalog_accent'] }}</span></h2>@include('public.formatted-text',['format'=>$layout['formats']['catalog_body']??[],'content'=>$copy['catalog_body'],'textClass'=>''])
</div>
          <div class="catalog-counter" id="catalog-counter">0 UNIT <span>↘</span></div>
        </div>
        <div class="catalog-tools">
          <div class="filter-list" id="category-filters" aria-label="Filter kategori kendaraan"></div>
          <div class="search-wrapper" id="search-wrapper"><div class="catalog-search" role="search"><input id="model-search" placeholder="Cari model Toyota..." type="search" autocomplete="off" aria-label="Cari model Toyota" role="combobox" aria-controls="search-suggestions" aria-expanded="false" aria-autocomplete="list"><button type="button" id="search-submit" class="search-submit" aria-label="Cari model Toyota" title="Cari model Toyota"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg></button></div><div class="search-suggestions" id="search-suggestions" role="listbox" hidden></div></div>
        </div>
        @if(($layout['cards']['katalog']['placement']??'after')==='before') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['katalog']??[]]) @endif
        <div class="model-grid native-cols-{{ $layout['columns']['katalog'] }}" id="model-grid" aria-live="polite"></div>
        @if(($layout['cards']['katalog']['placement']??'after')==='after') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['katalog']??[]]) @endif
        <div class="no-results" id="no-results" hidden>Tidak ada unit yang sesuai. Coba kata kunci lain.</div>
      </div>
    </section>

    @break
    @case('merchandise')
    <section id="merchandise" @include('frontend.partials.catalog-card-attributes',['config'=>$layout['cards']['merchandise']??[]]) class="merch-section section-anchor" aria-labelledby="merch-title">
    <div class="wide-container">
      <div class="merch-intro">
        <div><span class="small-index">EXPLORE THE COLLECTION / {{ str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }}</span><h2 id="merch-title">{{ $copy['merch_title'] }} <span>{{ $copy['merch_accent'] }}</span></h2>
        @include('public.formatted-text',['format'=>$layout['formats']['merch_body']??[],'content'=>$copy['merch_body'],'textClass'=>''])
</div>
        <div class="merch-mark">GR <span>COLLECTION</span></div>
      </div>
      <div class="merch-toolbar">
        <div class="merch-filters" role="group" aria-label="Filter merchandise">
          <button class="merch-filter active" data-filter="Semua" aria-pressed="true">Semua</button>
          <button class="merch-filter" data-filter="Apparel" aria-pressed="false">Apparel</button>
          <button class="merch-filter" data-filter="Gears" aria-pressed="false">Gears</button>
        </div>
        <label class="merch-search"><span class="sr-only">Cari merchandise</span><input id="merch-search" type="search" placeholder="Cari merchandise..." autocomplete="off"><span>⌕</span></label>
      </div>
      @if(($layout['cards']['merchandise']['placement']??'after')==='before') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['merchandise']??[]]) @endif
        <div class="merch-grid native-cols-{{ $layout['columns']['merchandise'] }}" id="merch-grid"></div>
        @if(($layout['cards']['merchandise']['placement']??'after')==='after') @include('frontend.partials.custom-cards',['config'=>$layout['cards']['merchandise']??[]]) @endif
      <p class="merch-note">Harga dan spesifikasi mengikuti GR Apparel & Merchandise Catalog yang menjadi referensi. Ketersediaan stok dan harga aktual dapat dikonfirmasi kepada GR Places.</p>
    </div>
    </section>
    @break
    @case('contact')
    <section id="contact" class="contact-section section-anchor" aria-labelledby="contact-heading">
      <div class="wide-container contact-wrap">
        <div class="contact-main">
          <div class="contact-copy">
            <span class="contact-kicker">Hubungi Kami</span>
            <h2 id="contact-heading">{{ $copy['contact_title'] }}<br>{{ $copy['contact_title2'] }} <em>{{ $copy['contact_accent'] }}</em></h2>
            @include('public.formatted-text',['format'=>$layout['formats']['contact_body']??[],'content'=>$copy['contact_body'],'textClass'=>''])
          </div>
          <div class="contact-action">
            <img src="{{ asset('assets/branding/kalla-toyota-white.png') }}" alt="Kalla Toyota" class="contact-deco-logo" loading="lazy" decoding="async">
            <a class="contact-button" href="{{ $copy['contact_url'] }}" target="_blank" rel="noopener noreferrer" aria-describedby="contact-link-hint">
              <span class="contact-button-label">{{ $copy['contact_button'] }}</span>
              <span class="contact-button-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M6 18 18 6M8 6h10v10"/></svg>
              </span>
            </a>
            <p class="contact-link-hint" id="contact-link-hint">Formulir dibuka di tab baru.</p>
          </div>
        </div>
      </div>
    </section>
    @break
    @default
        @if(isset($embedded[$part]))
            <section id="{{ $part }}" class="section-anchor tco-content-page" aria-label="{{ $sectionLabels[$part] }}">
                @include('public.page-content',$embedded[$part])
            </section>
        @endif
    @endswitch
    @endforeach
  </main>

  <footer class="site-footer"><div class="wide-container footer-row"><span>© 2026 Kalla Toyota · TCO Interactive Catalogue</span><a href="#home">BACK TO TOP ↑</a></div></footer>

  <div id="toast" class="toast" role="status" aria-live="polite" hidden></div>

  <script>
window.CATALOG = {{ Illuminate\Support\Js::from($vehicles) }};
window.GR_MERCHANDISE = {{ Illuminate\Support\Js::from($merchandise) }};
</script>
<script src="{{ asset('assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}"></script>

  @if(in_array('merchandise',$layout['order'],true))<script src="{{ asset('assets/js/merchandise.js') }}?v={{ filemtime(public_path('assets/js/merchandise.js')) }}"></script>@endif
@if($layoutPreview)<script src="{{ asset('assets/js/builtin-preview.js') }}?v={{ filemtime(public_path('assets/js/builtin-preview.js')) }}" defer></script>@endif
@if(!empty($layoutPreview))
<script src="{{ asset('assets/js/canvas-layout.js') }}?v={{ filemtime(public_path('assets/js/canvas-layout.js')) }}" defer></script>
@else
<script src="{{ asset('assets/js/public-layout.js') }}?v={{ filemtime(public_path('assets/js/public-layout.js')) }}" defer></script>
@endif
</body>
</html>

<header class="site-header" id="site-header">
  <div class="wide-container topbar">
    <a href="{{ route('public.home') }}#home" class="logo-toyota" aria-label="Toyota Let's Go Beyond, ke home"><img src="{{ asset('assets/branding/toyota-beyond.png') }}" alt="Toyota Let's Go Beyond"></a>
    <nav class="main-nav{{ count($menus) > 4 ? ' public-nav-expanded' : '' }}" id="main-nav" aria-label="Navigasi utama">
      @foreach($menus as $menu)
        <div class="public-nav-item">
          <a href="{{ $menu['url'] }}" data-label="{{ $menu['label'] }}" class="nav-link{{ $section && $menu['section'] === $section ? ' active' : '' }}" data-section="{{ $menu['section'] }}" @if($section && $menu['section'] === $section) aria-current="page" @endif>{{ $menu['label'] }}</a>
          @if($menu['children'])
            <div class="public-submenu">
              @foreach($menu['children'] as $child)
                <a href="{{ $child['url'] }}" class="nav-link{{ $section && $child['section'] === $section ? ' active' : '' }}" data-section="{{ $child['section'] }}" @if($section && $child['section'] === $section) aria-current="page" @endif>{{ $child['label'] }}</a>
              @endforeach
            </div>
          @endif
        </div>
      @endforeach
    </nav>
    <div class="header-right">
      <a class="logo-kalla" href="{{ route('public.home') }}#contact" aria-label="Kalla Toyota, informasi kontak"><img src="{{ asset('assets/branding/kalla-toyota.png') }}" alt="Kalla Toyota"></a>
      <button id="menu-button" class="menu-button" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="mobile-nav"><span></span><span></span><span></span></button>
    </div>
  </div>
  <nav class="mobile-nav" id="mobile-nav" aria-label="Navigasi seluler" hidden>
    @foreach($menus as $menu)
      <a class="mobile-link{{ $section && $menu['section'] === $section ? ' active' : '' }}" data-section="{{ $menu['section'] }}" @if($section && $menu['section'] === $section) aria-current="page" @endif href="{{ $menu['url'] }}">{{ $menu['label'] }}</a>
      @foreach($menu['children'] as $child)
        <a class="public-mobile-child{{ $section && $child['section'] === $section ? ' active' : '' }}" data-section="{{ $child['section'] }}" @if($section && $child['section'] === $section) aria-current="page" @endif href="{{ $child['url'] }}">{{ $child['label'] }}</a>
      @endforeach
    @endforeach
  </nav>
</header>
<script src="{{ asset('assets/js/public-navbar.js') }}?v={{ filemtime(public_path('assets/js/public-navbar.js')) }}" defer></script>

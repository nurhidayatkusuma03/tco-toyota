@php
    $intro=$type==='collection';
    $source=$type==='cards'?'custom':($block['source']??'vehicles');
    $brand=$intro && $block['variant']==='brand';
    $search=$block['show_search']??$intro;
    $entries=match($source) {
        'vehicles'=>$vehicles,
        'merchandise'=>$merchandise,
        default=>$block['cards']['items']??[],
    };
    $categories=collect($entries)->map(fn($entry)=>trim($entry['category']??''))
        ->filter(fn($category)=>$category!=='')->unique(fn($category)=>mb_strtolower($category));
    $tabs=($block['show_categories']??$intro) && $categories->isNotEmpty();
    $mainTitle=trim($heading);
    $accent=trim($block['accent']??'');
    if ($mainTitle==='' && $accent==='') {
        $words=preg_split('/\s+/u',trim($page->title),2);
        $tabs=($block['show_categories']??$intro) && $categories->isNotEmpty();
    $mainTitle=$words[0];
        $accent=$words[1]??'';
    }
@endphp
<div class="collection-view {{ $brand?'collection-brand':'collection-count' }}" data-collection>
    @if($intro)
    <div class="collection-intro">
        <div>
            @if(!empty($block['eyebrow']))<p class="collection-kicker">{{ $block['eyebrow'] }}</p>@endif
            <h2 class="collection-title">{{ $mainTitle }}@if($accent!=='') <span>{{ $accent }}</span>@endif</h2>
            @if($body)<p class="collection-copy">{{ $body }}</p>@endif
        </div>
        @if($brand)
            <div class="collection-sign"><strong>{{ $block['badge']??'' }}</strong><span>{{ $block['caption']??'' }}</span></div>
        @else
            <div class="collection-qty"><span data-count>{{ count($entries) }}</span> {{ $block['unit']??'' }} <span aria-hidden="true">↘</span></div>
        @endif
    </div>
    @endif
    @if($tabs || $search)
    <div class="collection-tools-row">
        @if($tabs)
        <div role="group" aria-label="Filter kategori" class="collection-tabs">
            <button type="button" data-filter="" aria-pressed="true">Semua</button>
            @foreach($categories as $category)
                <button type="button" data-filter="{{ $category }}" aria-pressed="false">{{ $category }}</button>
            @endforeach
        </div>
        @endif
        @if($search)
        <label class="collection-search">
            <input type="search" placeholder="{{ ($block['placeholder']??'') ?: 'Cari produk...' }}" aria-label="Cari di {{ $mainTitle }} {{ $accent }}">
            <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg></span>
        </label>
        @endif
    </div>
    @endif
    @if($source==='custom')
        @include('frontend.partials.custom-cards',['config'=>$block['cards']??[],'filterCollection'=>true])
    @else
        <div class="tco-builder-grid" style="--columns:{{ $columns }}">
            @foreach($entries as $entry)
                @php
                    $vehicleSource=$source==='vehicles';
                    $target=$vehicleSource?route('public.detail',['unit'=>$entry['slug']]):route('public.merchandise',['category'=>$entry['id']]);
                    $image=$vehicleSource?$entry['poster']:$entry['image'];
                @endphp
                <a class="tco-builder-card" data-collection-item data-category="{{ trim($entry['category']??'') }}" href="{{ $target }}">
                    @if($image)<img src="{{ $image }}" alt="" loading="lazy">@else<div class="tco-card-placeholder">Foto belum tersedia</div>@endif
                    <div>
                        @unless($intro)
                            <small>{{ $entry['category']??'' }}{{ $vehicleSource?'':' · '.count($entry['products']).' produk' }}</small>
                        @endunless
                        <h3>{{ $vehicleSource?$entry['name']:$entry['title'] }}</h3>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
    <p data-empty role="status" @if(count($entries)) hidden @endif>{{ count($entries)?'Tidak ada hasil yang sesuai.':match($source){'vehicles'=>'Belum ada kendaraan.','merchandise'=>'Belum ada merchandise.',default=>'Belum ada produk.'} }}</p>
</div>
@once
    <script src="{{ asset('assets/js/collection.js') }}?v={{ filemtime(public_path('assets/js/collection.js')) }}" defer></script>
@endonce

@php
    $type=$block['type']??'text';
    $heading=$block['heading']??'';
    $body=$block['body']??'';
    $media=isset($block['media_id'])?($blockMedia[$block['media_id']]??null):null;
    $align=in_array($block['align']??'', ['left','center','right'],true)?$block['align']:'left';
    $width=in_array($block['width']??'', ['normal','wide','full'],true)?$block['width']:'wide';
    $spacing=in_array($block['spacing']??'', ['compact','normal','spacious'],true)?$block['spacing']:'normal';
    $size=in_array($block['heading_size']??'', ['small','medium','large'],true)?$block['heading_size']:'medium';
    $bg=preg_match('/^#[0-9a-fA-F]{6}$/D',$block['background']??'')?$block['background']:'#ffffff';
    if (!empty($block['transparent'])) $bg='transparent';
    $color=preg_match('/^#[0-9a-fA-F]{6}$/D',$block['color']??'')?$block['color']:'#202923';
    $columns=in_array((int)($block['columns']??3),[2,3,4],true)?(int)($block['columns']??3):3;
@endphp
<section @if(!empty($block['positions'])) data-positions="{{ json_encode($block['positions']) }}" @endif @if(isset($previewIndex)) data-preview-block="{{ $previewIndex }}" @endif class="tco-block tco-spacing-{{ $spacing }} tco-align-{{ $align }} tco-heading-{{ $size }} tco-type-{{ $type }}" style="--block-bg:{{ $bg }};--block-color:{{ $color }}">
    <div class="tco-block-inner tco-width-{{ $width }}">
        @if($type==='hero')
            <div class="tco-builder-hero {{ $media?'has-media':'' }}">
                @if($media)<img src="{{ route('public.media',$media->id) }}" alt="{{ $block['alt']??$media->alt_text??'' }}">@endif
                <div class="tco-hero-copy"><h1>{{ $heading?:$page->title }}</h1>@if($body)@include('public.formatted-text',['format'=>$block['format']??[],'content'=>$body,'textClass'=>'tco-preserve'])@endif</div>
            </div>
        @elseif($type==='collection')
            @include('public.collection')
        @elseif($type==='divider')
            <hr class="tco-divider">
        @elseif($type==='split')
            <div class="tco-split {{ ($block['image_side']??'left')==='right'?'tco-split-right':'' }}">
                @if($media)<img class="tco-block-photo" src="{{ route('public.media',$media->id) }}" alt="{{ $block['alt']??$media->alt_text??'' }}" loading="lazy">@endif
                <div>@if($heading)<h2>{{ $heading }}</h2>@endif @if($body)@include('public.formatted-text',['format'=>$block['format']??[],'content'=>$body,'textClass'=>'tco-preserve'])@endif</div>
            </div>
        @else
            @if($heading)<h2>{{ $heading }}</h2>@endif
            @if($type==='text')
                @include('public.formatted-text',['format'=>$block['format']??[],'content'=>$body,'textClass'=>'tco-preserve'])
            @elseif($type==='image')
                @if($media)<img class="tco-block-photo" src="{{ route('public.media',$media->id) }}" alt="{{ $block['alt']??$media->alt_text??'' }}" loading="lazy">@endif
            @elseif($type==='gallery')
                <div class="tco-builder-grid" style="--columns:{{ $columns }}">
                    @foreach($block['media_ids']??[] as $mediaId)
                        @if(isset($blockMedia[$mediaId]))<img class="tco-block-photo" src="{{ route('public.media',$mediaId) }}" alt="{{ $blockMedia[$mediaId]->alt_text??'' }}" loading="lazy">@endif
                    @endforeach
                </div>
            @elseif($type==='catalog')
                <div class="tco-builder-grid" style="--columns:{{ $columns }}">
                    @if(($block['source']??'vehicles')==='vehicles')
                        @forelse($vehicles as $vehicle)
                            <a class="tco-builder-card" href="{{ route('public.detail',['unit'=>$vehicle['slug']]) }}">
                                @if($vehicle['poster'])<img src="{{ $vehicle['poster'] }}" alt="{{ $vehicle['name'] }}" loading="lazy">@else<div class="tco-card-placeholder">Foto belum tersedia</div>@endif
                                <div><small>{{ $vehicle['category'] }}</small><h3>{{ $vehicle['name'] }}</h3></div>
                            </a>
                        @empty<p>Belum ada kendaraan.</p>@endforelse
                    @else
                        @forelse($merchandise as $group)
                            <a class="tco-builder-card" href="{{ route('public.merchandise',['category'=>$group['id']]) }}">
                                @if($group['image'])<img src="{{ $group['image'] }}" alt="{{ $group['title'] }}" loading="lazy">@else<div class="tco-card-placeholder">Foto belum tersedia</div>@endif
                                <div><small>{{ $group['category'] }} · {{ count($group['products']) }} produk</small><h3>{{ $group['title'] }}</h3></div>
                            </a>
                        @empty<p>Belum ada merchandise.</p>@endforelse
                    @endif
                </div>
            @elseif($type==='cards')
                @include('frontend.partials.custom-cards',['config'=>$block['cards']??[]])
            @elseif($type==='table')
                <div class="tco-table-scroll"><table class="tco-spec-table"><tbody>
                    @foreach($block['rows']??[] as $row)<tr><th scope="row">{{ $row['left']??'' }}</th><td class="tco-preserve">{{ $row['right']??'' }}</td></tr>@endforeach
                </tbody></table></div>
            @elseif($type==='faq')
                <div class="tco-faq">@foreach($block['rows']??[] as $row)<details><summary>{{ $row['left']??'' }}</summary><p class="tco-preserve">{{ $row['right']??'' }}</p></details>@endforeach</div>
            @endif
        @endif
    </div>
</section>

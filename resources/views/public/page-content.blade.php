@if($page->template==='builder')
    @unless(in_array($blocks[0]['type']??null,['hero','collection'],true))
        @php($words=preg_split('/\s+/u',trim($page->title),2))
        <div class="tco-block tco-heading-large tco-spacing-normal tco-page-heading">
            <div class="tco-block-inner tco-width-full collection-view">
                <h1 class="collection-title">{{ $words[0] }}@if(isset($words[1])) <span>{{ $words[1] }}</span>@endif</h1>
            </div>
        </div>
    @endunless
    @foreach($blocks as $block)
        @include('public.page-block',['block'=>$block,'previewIndex'=>!empty($builderPreview)?$loop->index:null])
    @endforeach
@else
    <div class="tco-legacy-page">
        <h1>{{ $page->title }}</h1>
        @if($page->media_id && isset($blockMedia[$page->media_id]))
            <img class="tco-legacy-cover" src="{{ route('public.media',$page->media_id) }}" alt="{{ $blockMedia[$page->media_id]->alt_text??'' }}">
        @endif
        @foreach($blocks as $block)<p class="tco-preserve">{{ $block['body']??'' }}</p>@endforeach
    </div>
@endif

@if($page->template==='builder')
    @unless(in_array($blocks[0]['type']??null,['hero','collection'],true))<div class="tco-page-title"><h1>{{ $page->title }}</h1></div>@endunless
    @foreach($blocks as $block)
        @include('public.page-block',['block'=>$block,'previewIndex'=>!empty($builderPreview)?$loop->index:null])
    @endforeach
    @if(!$blocks)<div class="tco-page-title"><p>Belum ada konten.</p></div>@endif
@else
    <div class="tco-legacy-page">
        <h1>{{ $page->title }}</h1>
        @if($page->media_id && isset($blockMedia[$page->media_id]))
            <img class="tco-legacy-cover" src="{{ route('public.media',$page->media_id) }}" alt="{{ $blockMedia[$page->media_id]->alt_text??'' }}">
        @endif
        @foreach($blocks as $block)<p class="tco-preserve">{{ $block['body']??'' }}</p>@endforeach
    </div>
@endif

@if(!empty($config['items']))
    <div class="tco-custom-grid" aria-label="Card tambahan" style="{{ \App\Support\CardComponents::css($config) }}">
        @foreach($config['items'] as $card)
            <article class="tco-custom-card tco-card-image-{{ $card['image_position']??'top' }}">
                @if(!empty($card['media_id']))
                    <div class="tco-custom-photo"><img src="{{ route('public.media',$card['media_id']) }}" alt="{{ $card['alt']??$card['title'] }}" loading="lazy"></div>
                @endif
                <div class="tco-custom-body">
                    <h3>{{ $card['title'] }}</h3>
                    @if(!empty($card['body']))<p>{{ $card['body'] }}</p>@endif
                    @if(!empty($card['link']))<a class="tco-custom-link" href="{{ $card['link'] }}">{{ $card['label']??'Lihat selengkapnya' }}</a>@endif
                </div>
            </article>
        @endforeach
    </div>
@endif

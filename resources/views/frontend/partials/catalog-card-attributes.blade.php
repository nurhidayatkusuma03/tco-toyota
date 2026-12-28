@php($catalogStyle=\App\Support\CardComponents::catalog($config??[]))
data-catalog-tablet="{{ $catalogStyle['tablet'] }}" data-catalog-mobile="{{ $catalogStyle['mobile'] }}" @if($catalogStyle['enabled']) data-card-style style="{{ \App\Support\CardComponents::css($catalogStyle) }}" @endif

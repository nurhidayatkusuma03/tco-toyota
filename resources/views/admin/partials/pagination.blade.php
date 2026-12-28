@if($items->hasPages())
    @php
        $current = $items->currentPage();
        $last = $items->lastPage();
        $numbers = $last <= 9
            ? range(1, $last)
            : array_values(array_unique(array_merge([1], range(max(2, min($current - 2, $last - 5)), min($last - 1, max(6, $current + 2))), [$last])));
    @endphp
    <nav class="admin-pagination" aria-label="Navigasi halaman">
        @if($items->onFirstPage())
            <span class="pagination-box pagination-disabled" aria-label="Halaman sebelumnya" aria-disabled="true">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </span>
        @else
            <a class="pagination-box" href="{{ $items->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
        @endif
        @foreach($numbers as $index => $number)
            @if($index > 0 && $number - $numbers[$index - 1] > 1)
                <span class="pagination-gap" aria-hidden="true">…</span>
            @endif
            @if($number === $current)
                <span class="pagination-box pagination-current" aria-current="page" aria-label="Halaman {{ $number }}">{{ $number }}</span>
            @else
                <a class="pagination-box" href="{{ $items->url($number) }}" aria-label="Halaman {{ $number }}">{{ $number }}</a>
            @endif
        @endforeach
        @if($items->hasMorePages())
            <a class="pagination-box" href="{{ $items->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @else
            <span class="pagination-box pagination-disabled" aria-label="Halaman berikutnya" aria-disabled="true">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </span>
        @endif
    </nav>
@endif

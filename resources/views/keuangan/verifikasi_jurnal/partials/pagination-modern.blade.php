@if ($paginator->total() > 0)
    <div class="vj-pagination-container">
        <div class="vj-pagination-info">
            <span>
                Menampilkan <strong>{{ $paginator->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $paginator->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> dokumen
            </span>

            <div class="vj-per-page-selector">
                <span>Baris:</span>
                <select class="vj-per-page-control" aria-label="Jumlah baris per halaman" onchange="changeVjPerPage(this.value)">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ ($perPage ?? 15) == $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="vj-pagination-nav">
            @if ($paginator->onFirstPage())
                <span class="vj-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $paginator->appends(request()->except(['ajax_refresh', 'sig']))->previousPageUrl() }}" class="vj-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </a>
            @endif

            <div class="vj-page-numbers">
                @php
                    $currentPage = $paginator->currentPage();
                    $lastPage = $paginator->lastPage();
                    $start = max(1, $currentPage - 1);
                    $end = min($lastPage, $currentPage + 1);

                    if ($currentPage <= 2) {
                        $end = min($lastPage, 4);
                    }
                    if ($currentPage >= $lastPage - 1) {
                        $start = max(1, $lastPage - 3);
                    }
                @endphp

                @if ($start > 1)
                    <a href="{{ $paginator->appends(request()->except(['ajax_refresh', 'sig']))->url(1) }}" class="vj-page-number">1</a>
                    @if ($start > 2)
                        <span class="vj-page-dots">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $currentPage)
                        <span class="vj-page-number active">{{ $page }}</span>
                    @else
                        <a href="{{ $paginator->appends(request()->except(['ajax_refresh', 'sig']))->url($page) }}" class="vj-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="vj-page-dots">&hellip;</span>
                    @endif
                    <a href="{{ $paginator->appends(request()->except(['ajax_refresh', 'sig']))->url($lastPage) }}" class="vj-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->appends(request()->except(['ajax_refresh', 'sig']))->nextPageUrl() }}" class="vj-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="vj-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif

            @if ($paginator->lastPage() > 1)
                <div class="vj-page-jump">
                    <span class="vj-jump-label">Ke:</span>
                    <input type="number"
                           id="vjJumpPageInput"
                           class="vj-jump-input"
                           min="1"
                           max="{{ $paginator->lastPage() }}"
                           value="{{ $paginator->currentPage() }}"
                           onchange="jumpToVjPage(this.value, {{ $paginator->lastPage() }})"
                           onkeydown="if(event.key === 'Enter'){ event.preventDefault(); jumpToVjPage(this.value, {{ $paginator->lastPage() }}); }"
                           title="Ketik nomor halaman atau gunakan panah atas/bawah">
                    <span class="vj-jump-total">/ {{ $paginator->lastPage() }}</span>
                </div>
            @endif
        </div>
    </div>
@endif

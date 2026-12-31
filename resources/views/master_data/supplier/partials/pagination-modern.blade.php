@if ($suppliers->total() > 0)
    <div class="sup-pagination-container">
        <div class="sup-pagination-info">
            <span>
                Menampilkan <strong>{{ $suppliers->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $suppliers->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($suppliers->total(), 0, ',', '.') }}</strong> supplier
            </span>

            <div class="sup-per-page-selector">
                <span>Baris:</span>
                <select class="sup-per-page-control" onchange="changeSupplierPerPage(this.value)" aria-label="Jumlah baris per halaman">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ ($perPage ?? 15) == $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="sup-pagination-nav">
            @if ($suppliers->onFirstPage())
                <span class="sup-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $suppliers->appends(request()->except(['ajax_refresh']))->previousPageUrl() }}" class="sup-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>Prev</span>
                </a>
            @endif

            <div class="sup-page-numbers">
                @php
                    $currentPage = $suppliers->currentPage();
                    $lastPage = $suppliers->lastPage();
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
                    <a href="{{ $suppliers->appends(request()->except(['ajax_refresh']))->url(1) }}" class="sup-page-number">1</a>
                    @if ($start > 2)
                        <span class="sup-page-dots">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $currentPage)
                        <span class="sup-page-number active">{{ $page }}</span>
                    @else
                        <a href="{{ $suppliers->appends(request()->except(['ajax_refresh']))->url($page) }}" class="sup-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="sup-page-dots">&hellip;</span>
                    @endif
                    <a href="{{ $suppliers->appends(request()->except(['ajax_refresh']))->url($lastPage) }}" class="sup-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            @if ($suppliers->hasMorePages())
                <a href="{{ $suppliers->appends(request()->except(['ajax_refresh']))->nextPageUrl() }}" class="sup-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @else
                <span class="sup-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            @endif

            @if ($suppliers->lastPage() > 1)
                <div class="sup-page-jump">
                    <span>Ke:</span>
                    <input type="number"
                           id="supJumpPageInput"
                           class="sup-jump-input"
                           min="1"
                           max="{{ $suppliers->lastPage() }}"
                           value="{{ $suppliers->currentPage() }}"
                           onchange="jumpToSupplierPage({{ $suppliers->lastPage() }})"
                           onkeydown="if(event.key === 'Enter'){ event.preventDefault(); jumpToSupplierPage({{ $suppliers->lastPage() }}); }"
                           title="Ketik nomor halaman">
                    <span>/ {{ $suppliers->lastPage() }}</span>
                </div>
            @endif
        </div>
    </div>
@endif

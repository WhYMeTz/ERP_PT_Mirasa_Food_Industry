@if ($operasionalList->total() > 0)
    @php
        $currentPerPage = $perPage ?? ($filters['per_page'] ?? 15);
        $currentPage = $operasionalList->currentPage();
        $lastPage = $operasionalList->lastPage();
        $start = max(1, $currentPage - 1);
        $end = min($lastPage, $currentPage + 1);

        if ($currentPage <= 2) {
            $end = min($lastPage, 4);
        }
        if ($currentPage >= $lastPage - 1) {
            $start = max(1, $lastPage - 3);
        }
    @endphp
    <div class="bkk-pagination-container">
        <div class="bkk-pagination-info">
            <span>
                Menampilkan <strong>{{ $operasionalList->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $operasionalList->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($operasionalList->total(), 0, ',', '.') }}</strong> voucher
            </span>

            <div class="bkk-per-page-selector">
                <label for="bkkPerPageSelect">Baris:</label>
                <select id="bkkPerPageSelect" class="bkk-per-page-control" onchange="changeBkkPerPage(this.value)">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ (int) $currentPerPage === $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <nav class="bkk-pagination-nav" aria-label="Navigasi halaman daftar kas keluar">
            @if ($operasionalList->onFirstPage())
                <span class="bkk-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $operasionalList->appends(request()->except(['page', 'ajax_refresh']))->previousPageUrl() }}" class="bkk-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>Prev</span>
                </a>
            @endif

            <div class="bkk-page-numbers">
                @if ($start > 1)
                    <a href="{{ $operasionalList->appends(request()->except(['page', 'ajax_refresh']))->url(1) }}" class="bkk-page-number">1</a>
                    @if ($start > 2)
                        <span class="bkk-page-dots" aria-hidden="true">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page === $currentPage)
                        <span class="bkk-page-number active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $operasionalList->appends(request()->except(['page', 'ajax_refresh']))->url($page) }}" class="bkk-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="bkk-page-dots" aria-hidden="true">&hellip;</span>
                    @endif
                    <a href="{{ $operasionalList->appends(request()->except(['page', 'ajax_refresh']))->url($lastPage) }}" class="bkk-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            @if ($operasionalList->hasMorePages())
                <a href="{{ $operasionalList->appends(request()->except(['page', 'ajax_refresh']))->nextPageUrl() }}" class="bkk-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @else
                <span class="bkk-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            @endif

            @if ($lastPage > 1)
                <div class="bkk-page-jump">
                    <label for="bkkJumpPageInput" class="bkk-jump-label">Ke:</label>
                    <input type="number"
                           id="bkkJumpPageInput"
                           class="bkk-jump-input"
                           min="1"
                           max="{{ $lastPage }}"
                           value="{{ $currentPage }}"
                           onchange="jumpToBkkPage({{ $lastPage }})"
                           onkeydown="if (event.key === 'Enter') { event.preventDefault(); jumpToBkkPage({{ $lastPage }}); }"
                           title="Ketik nomor halaman lalu tekan Enter">
                    <span class="bkk-jump-total">/ {{ $lastPage }}</span>
                </div>
            @endif
        </nav>
    </div>
@endif

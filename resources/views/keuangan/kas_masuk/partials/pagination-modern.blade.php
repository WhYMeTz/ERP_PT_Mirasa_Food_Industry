@if ($bkmList->total() > 0)
    @php
        $currentPerPage = $perPage ?? ($filters['per_page'] ?? 15);
        $currentPage = $bkmList->currentPage();
        $lastPage = $bkmList->lastPage();
        $start = max(1, $currentPage - 1);
        $end = min($lastPage, $currentPage + 1);

        if ($currentPage <= 2) {
            $end = min($lastPage, 4);
        }
        if ($currentPage >= $lastPage - 1) {
            $start = max(1, $lastPage - 3);
        }
    @endphp
    <div class="bkm-pagination-container">
        <div class="bkm-pagination-info">
            <span>
                Menampilkan <strong>{{ $bkmList->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $bkmList->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($bkmList->total(), 0, ',', '.') }}</strong> dokumen
            </span>

            <div class="bkm-per-page-selector">
                <label for="bkmPerPageSelect">Baris:</label>
                <select id="bkmPerPageSelect" class="bkm-per-page-control" onchange="changeBkmPerPage(this.value)">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ (int) $currentPerPage === $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <nav class="bkm-pagination-nav" aria-label="Navigasi halaman daftar BKM">
            @if ($bkmList->onFirstPage())
                <span class="bkm-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $bkmList->appends(request()->except(['page', 'ajax_refresh']))->previousPageUrl() }}" class="bkm-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>Prev</span>
                </a>
            @endif

            <div class="bkm-page-numbers">
                @if ($start > 1)
                    <a href="{{ $bkmList->appends(request()->except(['page', 'ajax_refresh']))->url(1) }}" class="bkm-page-number">1</a>
                    @if ($start > 2)
                        <span class="bkm-page-dots" aria-hidden="true">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page === $currentPage)
                        <span class="bkm-page-number active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $bkmList->appends(request()->except(['page', 'ajax_refresh']))->url($page) }}" class="bkm-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="bkm-page-dots" aria-hidden="true">&hellip;</span>
                    @endif
                    <a href="{{ $bkmList->appends(request()->except(['page', 'ajax_refresh']))->url($lastPage) }}" class="bkm-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            @if ($bkmList->hasMorePages())
                <a href="{{ $bkmList->appends(request()->except(['page', 'ajax_refresh']))->nextPageUrl() }}" class="bkm-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @else
                <span class="bkm-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            @endif

            @if ($lastPage > 1)
                <div class="bkm-page-jump">
                    <label for="bkmJumpPageInput" class="bkm-jump-label">Ke:</label>
                    <input type="number"
                           id="bkmJumpPageInput"
                           class="bkm-jump-input"
                           min="1"
                           max="{{ $lastPage }}"
                           value="{{ $currentPage }}"
                           onchange="jumpToBkmPage({{ $lastPage }})"
                           onkeydown="if (event.key === 'Enter') { event.preventDefault(); jumpToBkmPage({{ $lastPage }}); }"
                           title="Ketik nomor halaman lalu tekan Enter">
                    <span class="bkm-jump-total">/ {{ $lastPage }}</span>
                </div>
            @endif
        </nav>
    </div>
@endif

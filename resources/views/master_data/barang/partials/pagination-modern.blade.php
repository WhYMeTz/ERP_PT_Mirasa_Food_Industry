@if ($barangs->total() > 0)
    <div class="brg-pagination-container">
        {{-- Sisi Kiri: Rangkuman Data & Per Page Dropdown --}}
        <div class="brg-pagination-info">
            <span>
                Menampilkan <strong>{{ $barangs->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $barangs->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($barangs->total(), 0, ',', '.') }}</strong> barang
            </span>

            <div class="brg-per-page-selector">
                <span>Baris:</span>
                <select class="brg-per-page-control" onchange="changeBarangPerPage(this.value)" aria-label="Jumlah baris per halaman">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ ($perPage ?? 15) == $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Sisi Kanan: Navigasi Page Number & Quick Jump --}}
        <div class="brg-pagination-nav">
            @if ($barangs->onFirstPage())
                <span class="brg-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $barangs->appends(request()->except(['page']))->previousPageUrl() }}" class="brg-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </a>
            @endif

            <div class="brg-page-numbers">
                @php
                    $currentPage = $barangs->currentPage();
                    $lastPage = $barangs->lastPage();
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
                    <a href="{{ $barangs->appends(request()->except(['page']))->url(1) }}" class="brg-page-number">1</a>
                    @if ($start > 2)
                        <span class="brg-page-dots">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $currentPage)
                        <span class="brg-page-number active">{{ $page }}</span>
                    @else
                        <a href="{{ $barangs->appends(request()->except(['page']))->url($page) }}" class="brg-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="brg-page-dots">&hellip;</span>
                    @endif
                    <a href="{{ $barangs->appends(request()->except(['page']))->url($lastPage) }}" class="brg-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            @if ($barangs->hasMorePages())
                <a href="{{ $barangs->appends(request()->except(['page']))->nextPageUrl() }}" class="brg-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="brg-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif

            @if ($barangs->lastPage() > 1)
                <div class="brg-page-jump">
                    <span class="brg-jump-label">Ke:</span>
                    <input type="number"
                           id="brgJumpPageInput"
                           class="brg-jump-input"
                           min="1"
                           max="{{ $barangs->lastPage() }}"
                           value="{{ $barangs->currentPage() }}"
                           onchange="jumpToBarangPage({{ $barangs->lastPage() }})"
                           onkeydown="if(event.key === 'Enter'){ event.preventDefault(); jumpToBarangPage({{ $barangs->lastPage() }}); }"
                           title="Ketik nomor halaman lalu tekan Enter">
                    <span class="brg-jump-total">/ {{ $barangs->lastPage() }}</span>
                </div>
            @endif
        </div>
    </div>
@endif

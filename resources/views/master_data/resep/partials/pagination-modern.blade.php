@if ($bomList->total() > 0)
    <div class="bom-pagination-container">
        {{-- Sisi Kiri: Rangkuman Data & Per Page Dropdown --}}
        <div class="bom-pagination-info">
            <span>
                Menampilkan <strong>{{ $bomList->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $bomList->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($bomList->total(), 0, ',', '.') }}</strong> resep
            </span>

            <div class="bom-per-page-selector">
                <span>Baris:</span>
                <select class="bom-per-page-control" onchange="changeResepPerPage(this.value)">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ $bomList->perPage() == $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Sisi Kanan: Navigasi Page Number & Quick Jump --}}
        <div class="bom-pagination-nav">
            @if ($bomList->onFirstPage())
                <span class="bom-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $bomList->appends(request()->except('page'))->previousPageUrl() }}" class="bom-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </a>
            @endif

            <div class="bom-page-numbers">
                @php
                    $currentPage = $bomList->currentPage();
                    $lastPage = $bomList->lastPage();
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
                    <a href="{{ $bomList->appends(request()->except('page'))->url(1) }}" class="bom-page-number">1</a>
                    @if ($start > 2)
                        <span class="bom-page-dots">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $currentPage)
                        <span class="bom-page-number active">{{ $page }}</span>
                    @else
                        <a href="{{ $bomList->appends(request()->except('page'))->url($page) }}" class="bom-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="bom-page-dots">&hellip;</span>
                    @endif
                    <a href="{{ $bomList->appends(request()->except('page'))->url($lastPage) }}" class="bom-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            @if ($bomList->hasMorePages())
                <a href="{{ $bomList->appends(request()->except('page'))->nextPageUrl() }}" class="bom-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="bom-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif

            @if ($bomList->lastPage() > 1)
                <div class="bom-page-jump">
                    <span class="bom-jump-label">Ke:</span>
                    <input type="number"
                           id="resepJumpPageInput"
                           class="bom-jump-input"
                           min="1"
                           max="{{ $bomList->lastPage() }}"
                           value="{{ $bomList->currentPage() }}"
                           onchange="jumpToResepPage({{ $bomList->lastPage() }})"
                           onkeydown="if(event.key === 'Enter'){ event.preventDefault(); jumpToResepPage({{ $bomList->lastPage() }}); }"
                           title="Ketik nomor halaman">
                    <span class="bom-jump-total">/ {{ $bomList->lastPage() }}</span>
                </div>
            @endif
        </div>
    </div>
@endif

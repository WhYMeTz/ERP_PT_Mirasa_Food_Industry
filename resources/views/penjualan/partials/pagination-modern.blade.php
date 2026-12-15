@php
    $unitLabel = $unit ?? 'dokumen';
    $activePerPage = (int) ($perPage ?? $paginator->perPage() ?? 15);
    $queryParams = request()->except(['ajax_refresh', 'sig']);
@endphp

@once
<style>
.pj-pagination-container {
    border-top: 1px solid #e2e8f0;
    padding: 0.875rem 1.25rem;
    background: #ffffff;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.pj-pagination-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    font-size: 0.8125rem;
    color: #64748b;
    flex-wrap: wrap;
}
.pj-pagination-info strong {
    color: #0f172a;
    font-weight: 700;
}
.pj-per-page-selector {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.775rem;
    color: #475569;
}
.pj-per-page-control {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 2px 6px;
    height: 28px;
    font-size: 0.775rem;
    font-weight: 600;
    color: #0f172a;
    background: #ffffff;
    cursor: pointer;
    outline: none;
    transition: border-color 0.15s ease;
}
.pj-per-page-control:focus {
    border-color: #0f172a;
}
.pj-pagination-nav {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    flex-wrap: wrap;
}
.pj-page-btn {
    padding: 5px 10px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 0.775rem;
    font-weight: 600;
    color: #475569;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #ffffff;
    transition: all 0.15s ease;
    user-select: none;
}
.pj-page-btn:hover:not(.disabled) {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #0f172a;
}
.pj-page-btn.disabled {
    opacity: 0.4;
    cursor: not-allowed;
    background: #f8fafc;
}
.pj-page-numbers {
    display: inline-flex;
    align-items: center;
    gap: 3px;
}
.pj-page-number {
    min-width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 0.8125rem;
    font-weight: 600;
    color: #475569;
    text-decoration: none;
    background: #ffffff;
    transition: all 0.15s ease;
    user-select: none;
}
.pj-page-number:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.pj-page-number.active {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
    font-weight: 700;
}
.pj-page-dots {
    padding: 0 4px;
    color: #94a3b8;
    font-weight: 700;
    user-select: none;
}
.pj-page-jump {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-left: 0.5rem;
    padding-left: 0.5rem;
    border-left: 1px solid #e2e8f0;
}
.pj-jump-label {
    font-size: 0.75rem;
    color: #64748b;
    font-weight: 600;
}
.pj-jump-input {
    width: 50px;
    height: 30px;
    border: 1.5px solid #cbd5e1;
    border-radius: 6px;
    text-align: center;
    font-size: 0.8125rem;
    font-weight: 700;
    color: #0f172a;
    outline: none;
    background: #ffffff;
    transition: all 0.15s ease;
    padding: 0 4px;
}
.pj-jump-input:focus {
    border-color: #0f172a;
    box-shadow: 0 0 0 1px #0f172a;
}
.pj-jump-total {
    font-size: 0.75rem;
    color: #64748b;
    font-weight: 600;
}
</style>
<script>
window.erpPenjualanChangePerPage = function (perPageVal) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', String(perPageVal));
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
};
window.erpPenjualanJumpPage = function (inputEl, maxPage) {
    let target = parseInt(inputEl.value, 10);
    if (isNaN(target) || target < 1) target = 1;
    if (target > maxPage) target = maxPage;
    inputEl.value = target;
    const url = new URL(window.location.href);
    url.searchParams.set('page', String(target));
    window.location.href = url.toString();
};
</script>
@endonce

@if ($paginator->total() > 0)
    <div class="pj-pagination-container">
        {{-- Sisi Kiri: Rangkuman Data & Per Page Dropdown --}}
        <div class="pj-pagination-info">
            <span>
                Menampilkan <strong>{{ $paginator->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $paginator->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong> {{ $unitLabel }}
            </span>

            <div class="pj-per-page-selector">
                <span>Baris:</span>
                <select class="pj-per-page-control" onchange="erpPenjualanChangePerPage(this.value)" aria-label="Jumlah baris per halaman">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ $activePerPage === $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Sisi Kanan: Navigasi Page Number & Quick Jump --}}
        <div class="pj-pagination-nav">
            {{-- Tombol Sebelumnya (Prev) --}}
            @if ($paginator->onFirstPage())
                <span class="pj-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $paginator->appends($queryParams)->previousPageUrl() }}" class="pj-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </a>
            @endif

            {{-- Nomor Halaman (Sliding Window) --}}
            <div class="pj-page-numbers">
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
                    <a href="{{ $paginator->appends($queryParams)->url(1) }}" class="pj-page-number">1</a>
                    @if ($start > 2)
                        <span class="pj-page-dots">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $currentPage)
                        <span class="pj-page-number active">{{ $page }}</span>
                    @else
                        <a href="{{ $paginator->appends($queryParams)->url($page) }}" class="pj-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="pj-page-dots">&hellip;</span>
                    @endif
                    <a href="{{ $paginator->appends($queryParams)->url($lastPage) }}" class="pj-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            {{-- Tombol Berikutnya (Next) --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->appends($queryParams)->nextPageUrl() }}" class="pj-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="pj-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif

            {{-- Fitur Quick Jump / Lompat Halaman --}}
            @if ($paginator->lastPage() > 1)
                <div class="pj-page-jump">
                    <span class="pj-jump-label">Ke:</span>
                    <input type="number"
                           class="pj-jump-input"
                           min="1"
                           max="{{ $paginator->lastPage() }}"
                           value="{{ $paginator->currentPage() }}"
                           onchange="erpPenjualanJumpPage(this, {{ $paginator->lastPage() }})"
                           onkeydown="if(event.key === 'Enter'){ event.preventDefault(); erpPenjualanJumpPage(this, {{ $paginator->lastPage() }}); }"
                           title="Ketik nomor halaman atau gunakan panah atas/bawah">
                    <span class="pj-jump-total">/ {{ $paginator->lastPage() }}</span>
                </div>
            @endif
        </div>
    </div>
@endif

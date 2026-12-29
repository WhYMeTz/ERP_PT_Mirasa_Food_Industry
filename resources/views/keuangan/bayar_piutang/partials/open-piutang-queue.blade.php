@php
    $hasActiveOpenFilters = !empty($openFilters['open_search'])
        || !empty($openFilters['open_customer_id'])
        || !empty($openFilters['open_tempo'])
        || !empty($openFilters['open_status'])
        || (!empty($openFilters['open_sort']) && $openFilters['open_sort'] !== 'due_asc');
@endphp

<div class="erp-queue-filter-bar">
    <form id="formOpenPiutangFilter" method="GET" action="{{ route('keuangan.bayar_piutang.index') }}" class="erp-queue-filter-controls">
        <input type="hidden" name="tab" value="open">
        <input type="hidden" name="open_per_page" value="{{ (int) ($openPerPage ?? $openPiutangList->perPage() ?? 15) }}">

        <div class="erp-queue-search-wrap">
            <svg class="erp-queue-search-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <label for="openSearchInput" class="sr-only">Cari No. Faktur, PO, atau Customer</label>
            <input type="text"
                   id="openSearchInput"
                   name="open_search"
                   value="{{ $openFilters['open_search'] ?? '' }}"
                   class="ar-search-input erp-queue-search-input"
                   placeholder="Cari No. Faktur, PO, atau Customer..."
                   autocomplete="off">
        </div>

        <select id="openCustomerFilter"
                name="open_customer_id"
                aria-label="Filter customer tagihan terbuka"
                class="ar-select-input erp-queue-select erp-queue-select-partner">
            <option value="">Semua Customer</option>
            @foreach ($customers as $c)
                <option value="{{ $c->customer_id }}" {{ ($openFilters['open_customer_id'] ?? '') == $c->customer_id ? 'selected' : '' }}>
                    {{ $c->customer_nm }}
                </option>
            @endforeach
        </select>

        <select id="openTempoFilter"
                name="open_tempo"
                aria-label="Filter jatuh tempo tagihan terbuka"
                class="ar-select-input erp-queue-select">
            <option value="">Semua Jatuh Tempo</option>
            <option value="overdue" {{ ($openFilters['open_tempo'] ?? '') === 'overdue' ? 'selected' : '' }}>Lewat Jatuh Tempo</option>
            <option value="due_7" {{ ($openFilters['open_tempo'] ?? '') === 'due_7' ? 'selected' : '' }}>Jatuh Tempo &lt;= 7 Hari</option>
            <option value="upcoming" {{ ($openFilters['open_tempo'] ?? '') === 'upcoming' ? 'selected' : '' }}>Belum Jatuh Tempo</option>
        </select>

        <select id="openStatusFilter"
                name="open_status"
                aria-label="Filter status pembayaran tagihan terbuka"
                class="ar-select-input erp-queue-select">
            <option value="">Semua Status</option>
            <option value="BELUM_LUNAS" {{ ($openFilters['open_status'] ?? '') === 'BELUM_LUNAS' ? 'selected' : '' }}>Belum Dibayar</option>
            <option value="SEBAGIAN" {{ ($openFilters['open_status'] ?? '') === 'SEBAGIAN' ? 'selected' : '' }}>Cicilan / Sebagian</option>
        </select>

        <select id="openSortFilter"
                name="open_sort"
                aria-label="Urutkan tagihan terbuka"
                class="ar-select-input erp-queue-select">
            <option value="due_asc" {{ ($openFilters['open_sort'] ?? 'due_asc') === 'due_asc' ? 'selected' : '' }}>Jatuh Tempo Terdekat</option>
            <option value="sisa_desc" {{ ($openFilters['open_sort'] ?? '') === 'sisa_desc' ? 'selected' : '' }}>Sisa Tagihan Terbesar</option>
            <option value="newest" {{ ($openFilters['open_sort'] ?? '') === 'newest' ? 'selected' : '' }}>Terbaru</option>
        </select>

        @if ($hasActiveOpenFilters)
            <a href="{{ route('keuangan.bayar_piutang.index', ['tab' => 'open']) }}" class="btn-filter-reset">Reset</a>
        @endif
    </form>

    <div class="erp-queue-filter-count">
        {{ number_format($openPiutangList->total(), 0, ',', '.') }} tagihan menunggu pelunasan
    </div>
</div>

<div class="ar-table-responsive">
    <table class="ar-table">
        <thead>
            <tr>
                <th style="width: 45px; text-align: center;">No</th>
                <th style="min-width: 170px;">No. Faktur &amp; PO</th>
                <th style="min-width: 115px;">Tgl Faktur</th>
                <th style="min-width: 220px;">Customer</th>
                <th style="min-width: 150px;">Jatuh Tempo</th>
                <th style="min-width: 140px; text-align: right;">Total Tagihan</th>
                <th style="min-width: 140px; text-align: right;">Sisa Piutang</th>
                <th style="width: 150px; text-align: right;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($openPiutangList as $idx => $faktur)
                @php
                    $today = now()->startOfDay();
                    $dueDate = $faktur->tgl_jatuh_tempo ? $faktur->tgl_jatuh_tempo->startOfDay() : null;
                    $diffDays = $dueDate ? (int) $today->diffInDays($dueDate, false) : null;
                    $isOverdue = $diffDays !== null && $diffDays < 0;
                    $canCreate = Auth::user()->canCreateBayarPiutang();
                    $createUrl = $canCreate
                        ? route('keuangan.bayar_piutang.create', ['customer_id' => $faktur->customer_id, 'faktur_id' => $faktur->faktur_id])
                        : null;
                @endphp
                <tr class="{{ trim(($isOverdue ? 'row-overdue ' : '') . ($canCreate ? 'row-clickable' : '')) }}"
                    @if ($createUrl) data-href="{{ $createUrl }}" @endif>
                    <td style="text-align: center; color: #64748b; font-size: 0.775rem;">
                        {{ $openPiutangList->firstItem() + $idx }}
                    </td>
                    <td>
                        <div class="bkm-cell-wrap">
                            <span class="bkm-no-link" style="cursor: default;">{{ $faktur->faktur_no }}</span>
                            @if (!empty($faktur->customer_po_no))
                                <span class="bkm-ref-sub">PO: {{ $faktur->customer_po_no }}</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span style="font-size: 0.8125rem; color: #334155;">
                            {{ $faktur->faktur_tgl ? $faktur->faktur_tgl->format('d/m/Y') : '-' }}
                        </span>
                        @if (!empty($faktur->top_txt))
                            <div style="font-size: 0.7rem; color: #64748b;">TOP: {{ $faktur->top_txt }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="cust-info-wrap">
                            <div class="cust-name">
                                {{ $faktur->customer?->customer_nm ?? '-' }}
                                @if ($faktur->customer?->customer_cd)
                                    <span class="cust-code-pill">{{ $faktur->customer->customer_cd }}</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        @if ($dueDate)
                            <div class="tempo-indicator">
                                <span class="tempo-due-date {{ $isOverdue ? 'tempo-danger' : '' }}">
                                    {{ $dueDate->format('d/m/Y') }}
                                </span>
                                @if ($isOverdue)
                                    <span class="tempo-days-left tempo-danger">Lewat {{ abs($diffDays) }} hari</span>
                                @elseif ($diffDays === 0)
                                    <span class="tempo-days-left tempo-warning">Jatuh Tempo Hari Ini</span>
                                @else
                                    <span class="tempo-days-left {{ $diffDays <= 3 ? 'tempo-warning' : 'tempo-safe' }}">
                                        {{ $diffDays }} hari lagi
                                    </span>
                                @endif
                            </div>
                        @else
                            <span style="color: #94a3b8;">-</span>
                        @endif
                    </td>
                    <td class="nominal-cell" style="color: #475569; font-weight: 600;">
                        Rp {{ number_format((float) $faktur->total_tagihan, 0, ',', '.') }}
                    </td>
                    <td class="nominal-cell">
                        Rp {{ number_format((float) $faktur->sisa_piutang, 0, ',', '.') }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        @if ($canCreate)
                            <a href="{{ $createUrl }}"
                               class="btn-queue-action">
                                <span>Terima Pembayaran</span>
                            </a>
                        @else
                            <span style="font-size: 0.75rem; color: #94a3b8;">Hanya Lihat</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <div class="table-empty-box">
                            <div class="table-empty-title">Tidak ada tagihan piutang terbuka</div>
                            <div class="table-empty-sub">Seluruh faktur penjualan yang sudah diposting telah lunas atau tidak cocok dengan filter.</div>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($openPiutangList->total() > 0)
    @php
        $activeOpenPerPage = (int) ($openPerPage ?? $openPiutangList->perPage() ?? 15);
        $currentPage = $openPiutangList->currentPage();
        $lastPage = $openPiutangList->lastPage();
        $start = max(1, $currentPage - 1);
        $end = min($lastPage, $currentPage + 1);

        if ($currentPage <= 2) {
            $end = min($lastPage, 4);
        }
        if ($currentPage >= $lastPage - 1) {
            $start = max(1, $lastPage - 3);
        }

        $queryParams = array_merge(request()->except(['ajax', 'open_page']), ['tab' => 'open']);
    @endphp
    <div class="erp-pagination-container">
        <div class="erp-pagination-info">
            <span>
                Menampilkan <strong>{{ $openPiutangList->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $openPiutangList->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($openPiutangList->total(), 0, ',', '.') }}</strong> Tagihan
            </span>

            <div class="erp-per-page-selector">
                <span>Baris:</span>
                <select id="openPiutangPerPageSelect" class="erp-per-page-control" aria-label="Jumlah baris tagihan piutang terbuka per halaman">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ $activeOpenPerPage === $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="erp-pagination-nav">
            @if ($openPiutangList->onFirstPage())
                <span class="erp-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $openPiutangList->appends($queryParams)->previousPageUrl() }}" class="erp-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </a>
            @endif

            <div class="erp-page-numbers">
                @if ($start > 1)
                    <a href="{{ $openPiutangList->appends($queryParams)->url(1) }}" class="erp-page-number">1</a>
                    @if ($start > 2)
                        <span class="erp-page-dots">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $currentPage)
                        <span class="erp-page-number active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $openPiutangList->appends($queryParams)->url($page) }}" class="erp-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="erp-page-dots">&hellip;</span>
                    @endif
                    <a href="{{ $openPiutangList->appends($queryParams)->url($lastPage) }}" class="erp-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            @if ($openPiutangList->hasMorePages())
                <a href="{{ $openPiutangList->appends($queryParams)->nextPageUrl() }}" class="erp-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="erp-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif

            @if ($lastPage > 1)
                <div class="erp-page-jump">
                    <span class="erp-jump-label">Ke:</span>
                    <input type="number"
                           id="openPiutangJumpPageInput"
                           class="erp-jump-input"
                           min="1"
                           max="{{ $lastPage }}"
                           value="{{ $currentPage }}"
                           data-last-page="{{ $lastPage }}"
                           aria-label="Lompat ke halaman tagihan piutang terbuka"
                           title="Ketik nomor halaman lalu tekan Enter">
                    <span class="erp-jump-total">/ {{ $lastPage }}</span>
                </div>
            @endif
        </div>
    </div>
@endif

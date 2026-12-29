@php
    $hasActiveOpenFilters = !empty($openFilters['open_search'])
        || !empty($openFilters['open_supplier_id'])
        || !empty($openFilters['open_tempo'])
        || !empty($openFilters['open_status'])
        || (!empty($openFilters['open_sort']) && $openFilters['open_sort'] !== 'due_asc');
@endphp

<div class="erp-queue-filter-bar">
    <form id="formOpenHutangFilter" method="GET" action="{{ route('keuangan.bayar.index') }}" class="erp-queue-filter-controls">
        <input type="hidden" name="tab" value="open">
        <input type="hidden" name="open_per_page" value="{{ (int) ($openPerPage ?? $openHutangList->perPage() ?? 15) }}">

        <div class="erp-queue-search-wrap">
            <svg class="erp-queue-search-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <label for="openSearchInput" class="sr-only">Cari No. AP, Faktur Supplier, No. PO, atau Supplier</label>
            <input type="text"
                   id="openSearchInput"
                   name="open_search"
                   value="{{ $openFilters['open_search'] ?? '' }}"
                   class="bkk-search-input erp-queue-search-input"
                   placeholder="Cari No. AP, Faktur, PO, atau Supplier..."
                   autocomplete="off">
        </div>

        <select id="openSupplierFilter"
                name="open_supplier_id"
                aria-label="Filter supplier tagihan terbuka"
                class="bkk-select-input erp-queue-select erp-queue-select-partner">
            <option value="">Semua Supplier</option>
            @foreach ($suppliers as $sup)
                <option value="{{ $sup->supplier_id }}" {{ ($openFilters['open_supplier_id'] ?? '') == $sup->supplier_id ? 'selected' : '' }}>
                    {{ $sup->supplier_nm }}
                </option>
            @endforeach
        </select>

        <select id="openTempoFilter"
                name="open_tempo"
                aria-label="Filter jatuh tempo tagihan terbuka"
                class="bkk-select-input erp-queue-select">
            <option value="">Semua Jatuh Tempo</option>
            <option value="overdue" {{ ($openFilters['open_tempo'] ?? '') === 'overdue' ? 'selected' : '' }}>Lewat Jatuh Tempo</option>
            <option value="due_7" {{ ($openFilters['open_tempo'] ?? '') === 'due_7' ? 'selected' : '' }}>Jatuh Tempo &lt;= 7 Hari</option>
            <option value="upcoming" {{ ($openFilters['open_tempo'] ?? '') === 'upcoming' ? 'selected' : '' }}>Belum Jatuh Tempo</option>
        </select>

        <select id="openStatusFilter"
                name="open_status"
                aria-label="Filter status pembayaran tagihan terbuka"
                class="bkk-select-input erp-queue-select">
            <option value="">Semua Status</option>
            <option value="BELUM_LUNAS" {{ ($openFilters['open_status'] ?? '') === 'BELUM_LUNAS' ? 'selected' : '' }}>Belum Dibayar</option>
            <option value="SEBAGIAN" {{ ($openFilters['open_status'] ?? '') === 'SEBAGIAN' ? 'selected' : '' }}>Cicilan / Sebagian</option>
        </select>

        <select id="openSortFilter"
                name="open_sort"
                aria-label="Urutkan tagihan terbuka"
                class="bkk-select-input erp-queue-select">
            <option value="due_asc" {{ ($openFilters['open_sort'] ?? 'due_asc') === 'due_asc' ? 'selected' : '' }}>Jatuh Tempo Terdekat</option>
            <option value="sisa_desc" {{ ($openFilters['open_sort'] ?? '') === 'sisa_desc' ? 'selected' : '' }}>Sisa Tagihan Terbesar</option>
            <option value="newest" {{ ($openFilters['open_sort'] ?? '') === 'newest' ? 'selected' : '' }}>Terbaru</option>
        </select>

        @if ($hasActiveOpenFilters)
            <a href="{{ route('keuangan.bayar.index', ['tab' => 'open']) }}" class="btn-filter-reset">Reset</a>
        @endif
    </form>

    <div class="erp-queue-filter-count">
        {{ number_format($openHutangList->total(), 0, ',', '.') }} tagihan menunggu pelunasan
    </div>
</div>

<div class="bkk-table-responsive">
    <table class="bkk-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th style="min-width: 185px;">No. AP &amp; Faktur / PO</th>
                <th style="min-width: 120px;">Tgl Tagihan</th>
                <th style="min-width: 220px;">Supplier</th>
                <th style="min-width: 150px;">Jatuh Tempo</th>
                <th class="col-right" style="min-width: 140px;">Total Tagihan</th>
                <th class="col-right" style="min-width: 140px;">Sisa Hutang</th>
                <th style="width: 145px; text-align: right;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($openHutangList as $idx => $hutang)
                @php
                    $today = now()->startOfDay();
                    $dueDate = $hutang->tgl_jatuh_tempo ? $hutang->tgl_jatuh_tempo->startOfDay() : null;
                    $diffDays = $dueDate ? (int) $today->diffInDays($dueDate, false) : null;
                    $isOverdue = $diffDays !== null && $diffDays < 0;
                    $canCreate = Auth::user()->canCreateBayarHutang();
                    $nominalMenunggu = (float) ($nominalMenungguMap[$hutang->hutang_id] ?? 0);
                    $sisaBisaDibayar = max(0, (float) $hutang->sisa_hutang - $nominalMenunggu);
                    $canBayar = $canCreate && $sisaBisaDibayar > 0;
                    $createUrl = $canBayar
                        ? route('keuangan.bayar.create', ['supplier_id' => $hutang->supplier_id, 'hutang_id' => $hutang->hutang_id])
                        : null;
                    $tipeLabel = match ($hutang->tipe_hutang) {
                        'PEMBELIAN_GRN' => 'Bahan Baku',
                        'GAS_UTILITAS'  => 'Gas Utilitas',
                        default         => 'Beban Ops',
                    };
                @endphp
                <tr class="{{ trim(($isOverdue ? 'row-overdue ' : '') . ($canBayar ? 'row-clickable' : '')) }}"
                    @if ($canBayar && $createUrl) data-href="{{ $createUrl }}" @endif>
                    <td class="col-no">
                        {{ $openHutangList->firstItem() + $idx }}
                    </td>
                    <td>
                        <div class="bkk-cell-wrap">
                            <span class="bkk-no-link" style="cursor: default;">{{ $hutang->hutang_no }}</span>
                            @if (!empty($hutang->no_faktur_supplier))
                                <span class="bkk-ref-sub">Faktur: {{ $hutang->no_faktur_supplier }}</span>
                            @endif
                            @if (!empty($hutang->po_no))
                                <span class="bkk-ref-sub">PO: {{ $hutang->po_no }}</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span style="font-size: 0.8125rem; color: #334155;">
                            {{ $hutang->tgl_tagihan ? $hutang->tgl_tagihan->format('d/m/Y') : '-' }}
                        </span>
                        <div style="font-size: 0.7rem; color: #64748b;">{{ $tipeLabel }}</div>
                    </td>
                    <td>
                        <div class="supp-info-wrap">
                            <div class="supp-name">
                                {{ $hutang->supplier?->supplier_nm ?? '-' }}
                                @if ($hutang->supplier?->supplier_cd)
                                    <span class="supp-code-pill">{{ $hutang->supplier->supplier_cd }}</span>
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
                        Rp {{ number_format((float) $hutang->total_tagihan, 0, ',', '.') }}
                    </td>
                    <td class="nominal-cell">
                        <div>Rp {{ number_format((float) $hutang->sisa_hutang, 0, ',', '.') }}</div>
                        @if ($nominalMenunggu > 0)
                            <div class="sisa-verif-meta">
                                <span class="sisa-verif-pending">Menunggu Verif: Rp {{ number_format($nominalMenunggu, 0, ',', '.') }}</span>
                                <span class="sisa-verif-avail">Sisa Bisa Dibayar: Rp {{ number_format($sisaBisaDibayar, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        @if ($canCreate)
                            @if ($sisaBisaDibayar > 0)
                                <a href="{{ $createUrl }}" class="btn-queue-action">
                                    <span>Bayar Tagihan</span>
                                </a>
                            @else
                                <span class="pill-status pill-status-pending" title="Seluruh sisa hutang sedang menunggu persetujuan atasan">
                                    <span class="pill-dot"></span>
                                    <span>Menunggu Verifikasi</span>
                                </span>
                            @endif
                        @else
                            <span style="font-size: 0.75rem; color: #94a3b8;">Hanya Lihat</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <div class="table-empty-box">
                            <div class="table-empty-title">Tidak ada tagihan hutang terbuka</div>
                            <div class="table-empty-sub">Seluruh tagihan pembelian supplier yang sudah diposting telah lunas atau tidak cocok dengan filter.</div>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($openHutangList->total() > 0)
    @php
        $activeOpenPerPage = (int) ($openPerPage ?? $openHutangList->perPage() ?? 15);
        $currentPage = $openHutangList->currentPage();
        $lastPage = $openHutangList->lastPage();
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
                Menampilkan <strong>{{ $openHutangList->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $openHutangList->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($openHutangList->total(), 0, ',', '.') }}</strong> Tagihan
            </span>

            <div class="erp-per-page-selector">
                <span>Baris:</span>
                <select id="openHutangPerPageSelect" class="erp-per-page-control" aria-label="Jumlah baris tagihan hutang terbuka per halaman">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ $activeOpenPerPage === $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="erp-pagination-nav">
            @if ($openHutangList->onFirstPage())
                <span class="erp-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $openHutangList->appends($queryParams)->previousPageUrl() }}" class="erp-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </a>
            @endif

            <div class="erp-page-numbers">
                @if ($start > 1)
                    <a href="{{ $openHutangList->appends($queryParams)->url(1) }}" class="erp-page-number">1</a>
                    @if ($start > 2)
                        <span class="erp-page-dots">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $currentPage)
                        <span class="erp-page-number active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $openHutangList->appends($queryParams)->url($page) }}" class="erp-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="erp-page-dots">&hellip;</span>
                    @endif
                    <a href="{{ $openHutangList->appends($queryParams)->url($lastPage) }}" class="erp-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            @if ($openHutangList->hasMorePages())
                <a href="{{ $openHutangList->appends($queryParams)->nextPageUrl() }}" class="erp-page-btn" rel="next">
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
                           id="openHutangJumpPageInput"
                           class="erp-jump-input"
                           min="1"
                           max="{{ $lastPage }}"
                           value="{{ $currentPage }}"
                           data-last-page="{{ $lastPage }}"
                           aria-label="Lompat ke halaman tagihan hutang terbuka"
                           title="Ketik nomor halaman lalu tekan Enter">
                    <span class="erp-jump-total">/ {{ $lastPage }}</span>
                </div>
            @endif
        </div>
    </div>
@endif

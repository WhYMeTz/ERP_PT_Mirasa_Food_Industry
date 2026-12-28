@extends('layouts.app')

@section('title', 'Retur Pembelian (Pengembalian Barang ke Supplier) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/retur/retur-index.css') }}?v={{ file_exists(public_path('css/gudang/retur/retur-index.css')) ? filemtime(public_path('css/gudang/retur/retur-index.css')) : time() }}">
@endpush

@section('content')
<div class="retur-page-wrapper">

{{-- 1. TOP HEADER SECTION (STANDAR PO ENTERPRISE) --}}
<div class="retur-top-header">
    <div>
        <div class="retur-header-kicker">Pengadaan &amp; Logistik</div>
        <h1 class="retur-header-title">Retur Pembelian (Outbound Retur)</h1>
        <p class="retur-header-subtitle">
            Catatan pengembalian bahan baku dan bahan penolong cacat mutu ke supplier (pemotongan stok dan penyesuaian PO/tagihan).
        </p>
    </div>
    <div class="retur-header-actions">
        <a id="returExportCsvBtn" href="{{ route('gudang.retur.export', request()->query()) }}" class="btn-pill-outline" title="Export data retur pembelian ke CSV">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>Export CSV</span>
        </a>
        @if (Auth::user()?->canCreateRetur())
            <a href="{{ route('gudang.retur.create') }}" class="btn-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Catat Retur Pembelian</span>
            </a>
        @endif
    </div>
</div>

{{-- 2. METRICS CARDS (4 KOLOM - STANDAR PO ENTERPRISE) --}}
<div class="retur-metrics-grid">
    <div class="retur-metric-card">
        <div class="retur-metric-top">
            <div class="retur-metric-header-left">
                <span class="retur-metric-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </span>
                <span class="retur-metric-label">Semua Dokumen Retur</span>
            </div>
            <span class="retur-metric-dots">&bull;&bull;&bull;</span>
        </div>
        <div class="retur-metric-value">{{ number_format($kpis['total'] ?? 0) }}</div>
        <div class="retur-metric-footer">Total surat jalan pengembalian fisik</div>
    </div>

    <div class="retur-metric-card">
        <div class="retur-metric-top">
            <div class="retur-metric-header-left">
                <span class="retur-metric-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <span class="retur-metric-label">Retur Hari Ini</span>
            </div>
            <span class="retur-metric-dots">&bull;&bull;&bull;</span>
        </div>
        <div class="retur-metric-value">{{ number_format($kpis['today'] ?? 0) }}</div>
        <div class="retur-metric-footer">Barang ditarik ke supplier hari ini</div>
    </div>

    <div class="retur-metric-card">
        <div class="retur-metric-top">
            <div class="retur-metric-header-left">
                <span class="retur-metric-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </span>
                <span class="retur-metric-label">Total Item Diretur</span>
            </div>
            <span class="retur-metric-dots">&bull;&bull;&bull;</span>
        </div>
        <div class="retur-metric-value">
            {{ number_format($ringkasan['total_item_count'] ?? 0) }}
            <span class="retur-metric-unit">Rincian</span>
        </div>
        <div class="retur-metric-footer">
            {{ number_format($ringkasan['singkong_qty'] ?? 0, 0, ',', '.') }} kg singkong &bull; {{ number_format($ringkasan['bumbu_minyak_qty'] ?? 0, 0, ',', '.') }} kg penolong
        </div>
    </div>

    <div class="retur-metric-card">
        <div class="retur-metric-top">
            <div class="retur-metric-header-left">
                <span class="retur-metric-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
                <span class="retur-metric-label">Total Nilai Retur</span>
            </div>
            <span class="retur-metric-dots">&bull;&bull;&bull;</span>
        </div>
        <div class="retur-metric-value">
            Rp {{ number_format($ringkasan['grand_total_nilai'] ?? ($kpis['total_nominal'] ?? 0), 0, ',', '.') }}
        </div>
        <div class="retur-metric-footer">
            {{ $kpis['replace'] ?? 0 }} kirim ulang &bull; {{ $kpis['credit_note'] ?? 0 }} potong tagihan &bull; {{ $kpis['refund_tunai'] ?? 0 }} refund
        </div>
    </div>
</div>

{{-- 3. MAIN DATA CARD (TABS, FILTERS, TABLE, PAGINATION) --}}
<div class="retur-main-card">
    <div class="retur-control-bar">
        {{-- Baris 1: Kategori Pills & View Switcher --}}
        <div class="retur-tabs-row">
            <div class="retur-status-pills">
                <a href="{{ route('gudang.retur.index', array_merge(request()->except('kategori', 'page'), ['kategori' => null])) }}"
                   data-retur-kategori=""
                   class="retur-status-tab {{ empty($kategori) ? 'active' : '' }}">
                    <span>Semua Bahan</span>
                    <span class="badge-count">{{ number_format($ringkasan['total_item_count'] ?? 0) }}</span>
                </a>

                <a href="{{ route('gudang.retur.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'BAHAN_BAKU'])) }}"
                   data-retur-kategori="BAHAN_BAKU"
                   class="retur-status-tab {{ $kategori === 'BAHAN_BAKU' ? 'active' : '' }}">
                    <span class="retur-cat-dot is-amber"></span>
                    <span>Bahan Baku (Singkong)</span>
                    <span class="badge-count">{{ number_format($ringkasan['singkong_qty'] ?? 0, 0, ',', '.') }} kg</span>
                </a>

                <a href="{{ route('gudang.retur.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'BAHAN_PENOLONG'])) }}"
                   data-retur-kategori="BAHAN_PENOLONG"
                   class="retur-status-tab {{ $kategori === 'BAHAN_PENOLONG' ? 'active' : '' }}">
                    <span class="retur-cat-dot is-emerald"></span>
                    <span>Bahan Penolong &amp; Bumbu</span>
                    <span class="badge-count">{{ number_format($ringkasan['bumbu_minyak_qty'] ?? 0, 0, ',', '.') }} kg</span>
                </a>

                <a href="{{ route('gudang.retur.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'KEMASAN'])) }}"
                   data-retur-kategori="KEMASAN"
                   class="retur-status-tab {{ $kategori === 'KEMASAN' ? 'active' : '' }}">
                    <span class="retur-cat-dot is-slate"></span>
                    <span>Kemasan &amp; Dus</span>
                    <span class="badge-count">{{ number_format($ringkasan['kemasan_qty'] ?? 0, 0, ',', '.') }} unit</span>
                </a>
            </div>

            <div class="retur-view-controls">
                <span id="returLiveLoadingText" class="retur-live-loading is-hidden" role="status" aria-live="polite">
                    Memuat data...
                </span>
                <div class="retur-total-badge">
                    Total: <strong id="returTotalBadgeCount">{{ number_format($dataList->total(), 0, ',', '.') }}</strong> <span id="returTotalUnitLabel">{{ $viewType === 'item' ? 'baris' : 'dokumen' }}</span>
                </div>
                <div class="retur-view-switcher">
                    <a href="{{ route('gudang.retur.index', array_merge(request()->except('page'), ['view' => 'item'])) }}"
                       data-retur-view="item"
                       class="retur-view-btn {{ $viewType === 'item' ? 'active' : '' }}">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Buku Rekap Retur</span>
                    </a>
                    <a href="{{ route('gudang.retur.index', array_merge(request()->except('page'), ['view' => 'header'])) }}"
                       data-retur-view="header"
                       class="retur-view-btn {{ $viewType === 'header' ? 'active' : '' }}">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Daftar Dokumen</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Baris 2: Filter Form 1 Baris (Live Filter Otomatis) --}}
        <form id="formReturFilter" action="{{ route('gudang.retur.index') }}" method="GET" class="retur-filter-form">
            <input type="hidden" id="returFilterView" name="view" value="{{ $viewType }}">
            <input type="hidden" id="returFilterKategori" name="kategori" value="{{ $kategori ?? '' }}">
            <input type="hidden" id="returFilterPerPage" name="per_page" value="{{ $perPage ?? 15 }}">

            <div class="retur-search-wrapper">
                <span class="retur-search-icon" aria-hidden="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text"
                       id="returSearchInput"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="Cari No Retur, Batch, Supplier, Alasan..."
                       autocomplete="off"
                       class="retur-search-input">
            </div>

            <div class="retur-date-range-group">
                <input type="date"
                       id="returFilterStartDate"
                       name="start_date"
                       value="{{ $startDate ?? '' }}"
                       class="retur-date-input"
                       title="Tanggal Awal"
                       aria-label="Tanggal Awal">
                <span class="retur-date-sep">s/d</span>
                <input type="date"
                       id="returFilterEndDate"
                       name="end_date"
                       value="{{ $endDate ?? '' }}"
                       class="retur-date-input"
                       title="Tanggal Akhir"
                       aria-label="Tanggal Akhir">
            </div>

            <select id="returFilterBarang" name="barang_id" class="retur-select-control retur-select-barang" aria-label="Filter Barang">
                <option value="">Semua Barang</option>
                @foreach ($barangList as $b)
                    <option value="{{ $b->barang_id }}" {{ (string) $barangId === (string) $b->barang_id ? 'selected' : '' }}>
                        {{ $b->barang_nm }} ({{ $b->barang_cd }})
                    </option>
                @endforeach
            </select>

            <select id="returFilterSupplier" name="supplier_id" class="retur-select-control retur-select-supplier" aria-label="Filter Supplier">
                <option value="">Semua Supplier</option>
                @foreach ($suppliers as $sup)
                    <option value="{{ $sup->supplier_id }}" {{ (string) $supplierId === (string) $sup->supplier_id ? 'selected' : '' }}>
                        {{ $sup->supplier_nm }}
                    </option>
                @endforeach
            </select>

            <select id="returFilterTindakan" name="tindakan" class="retur-select-control retur-select-tindakan" aria-label="Filter Tindakan">
                <option value="">Semua Tindakan</option>
                <option value="REPLACE" {{ $tindakan === 'REPLACE' ? 'selected' : '' }}>Minta Kirim Ulang (Replace)</option>
                <option value="CREDIT_NOTE" {{ $tindakan === 'CREDIT_NOTE' ? 'selected' : '' }}>Potong Tagihan (Credit Note)</option>
                <option value="REFUND_TUNAI" {{ $tindakan === 'REFUND_TUNAI' ? 'selected' : '' }}>Refund Tunai / Transfer</option>
            </select>

            <select id="returFilterStatus" name="status" class="retur-select-control retur-select-status" title="Filter Status Dokumen" aria-label="Filter Status Dokumen">
                <option value="">Semua Status</option>
                <option value="COMPLETED" {{ ($status ?? '') === 'COMPLETED' ? 'selected' : '' }}>COMPLETED</option>
                <option value="CANCELLED" {{ ($status ?? '') === 'CANCELLED' ? 'selected' : '' }}>CANCELLED</option>
            </select>

            <select id="returFilterClaimStatus" name="claim_status" class="retur-select-control retur-select-claim" title="Filter Status Klaim / Penyelesaian" aria-label="Filter Status Klaim">
                <option value="">Semua Klaim</option>
                <option value="PENDING" {{ ($claimStatus ?? '') === 'PENDING' ? 'selected' : '' }}>Belum Diklaim / Menunggu</option>
                <option value="SETTLED" {{ ($claimStatus ?? '') === 'SETTLED' ? 'selected' : '' }}>Sudah Diklaim / Selesai</option>
            </select>

            @if ($gudangList->count() > 1)
                <select id="returFilterGudang" name="gudang_id" class="retur-select-control retur-select-gudang" aria-label="Filter Gudang">
                    <option value="">Semua Gudang</option>
                    @foreach ($gudangList as $gd)
                        <option value="{{ $gd->gudang_id }}" {{ (string) $gudangId === (string) $gd->gudang_id ? 'selected' : '' }}>
                            {{ $gd->gudang_nm }}
                        </option>
                    @endforeach
                </select>
            @endif

            <a href="{{ route('gudang.retur.index', ['view' => $viewType]) }}"
               id="returResetFilterBtn"
               data-retur-reset="true"
               class="btn-retur-reset {{ !empty($hasActiveFilter) ? '' : 'is-hidden' }}"
               title="Hapus Semua Filter">
                Reset
            </a>
        </form>
    </div>

    <div id="returLiveFilterError" class="retur-live-error is-hidden" role="alert">
        <span id="returLiveFilterErrorText">Gagal memuat daftar Retur Pembelian. Periksa koneksi jaringan lalu coba lagi.</span>
        <button type="button" id="returLiveFilterRetry" class="btn-retur-retry">Coba Lagi</button>
    </div>

    <div id="returTableWrapper" class="retur-table-region">
        @include('gudang.retur.partials.table-content')
    </div>
</div>
</div>

@include('gudang.retur.partials.modal-void-retur')
@include('gudang.retur.partials.modal-preview-berita-acara')
@endsection

@push('scripts')
    <script>
        window.returIndexConfig = {
            voidBaseUrl: "{{ url('/gudang/retur') }}",
            exportCsvBaseUrl: @json(route('gudang.retur.export'))
        };
    </script>
    <script src="{{ asset('js/gudang/retur/retur-index.js') }}?v={{ file_exists(public_path('js/gudang/retur/retur-index.js')) ? filemtime(public_path('js/gudang/retur/retur-index.js')) : time() }}"></script>
@endpush

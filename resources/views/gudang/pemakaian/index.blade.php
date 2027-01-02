@extends('layouts.app')

@section('title', 'Pemakaian Bahan (Outbound) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/pemakaian/pemakaian-index.css') }}?v={{ file_exists(public_path('css/gudang/pemakaian/pemakaian-index.css')) ? filemtime(public_path('css/gudang/pemakaian/pemakaian-index.css')) : time() }}">
@endpush

@section('content')
<div class="pk-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="pk-top-header">
        <div class="pk-header-left">
            <div class="pk-header-kicker">Produksi &amp; Gudang</div>
            <h1 class="pk-header-title">Pemakaian Bahan (Outbound)</h1>
            <p class="pk-header-subtitle">
                Buku catatan fisik pengeluaran bahan baku &amp; bahan penolong ke proses produksi, packing, seasoning, atau afkir ulang (FIFO per Batch).
            </p>
        </div>

        <div class="pk-header-actions">
            <a id="pkExportPdfBtn" href="{{ route('gudang.pemakaian.export-rekap-pdf', request()->query()) }}" target="_blank" class="btn-pill-outline" title="Buka &amp; Cetak Rekap Barang Keluar PDF Resmi">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Cetak Rekap (PDF)</span>
            </a>

            <a id="pkExportExcelBtn" href="{{ route('gudang.pemakaian.export-excel', request()->query()) }}" class="btn-pill-outline" title="Download Rekap Barang Keluar format Excel (.xlsx)">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>

            @if (Auth::user()?->canCreatePemakaian())
                <button type="button" onclick="openImportPemakaianModal()" class="btn-pill-outline" title="Import data pemakaian dari file Excel">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Import Excel</span>
                </button>

                <a href="{{ route('gudang.pemakaian.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Catat Pemakaian Bahan</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 2. METRICS CARDS (4 KOLOM ENTERPRISE MINIMALIS) --}}
    <div class="pk-metrics-grid">
        {{-- Card 1: Semua Dokumen Keluar --}}
        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Semua Dokumen Keluar</span>
                </div>
                <span class="pk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="pk-metric-value">{{ number_format($kpiCounts['total'] ?? 0) }}</div>
            <div class="pk-metric-footer">Total bukti pengeluaran bahan tercatat</div>
        </div>

        {{-- Card 2: Pengeluaran Hari Ini --}}
        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Pengeluaran Hari Ini</span>
                </div>
                <span class="pk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="pk-metric-value">{{ number_format($kpiCounts['today'] ?? 0) }}</div>
            <div class="pk-metric-footer">Bongkar ke lantai produksi hari ini</div>
        </div>

        {{-- Card 3: Total Item Bahan Keluar --}}
        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Total Item Bahan Keluar</span>
                </div>
                <span class="pk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="pk-metric-value">
                {{ number_format($ringkasan['total_item_count'] ?? 0) }}
                <span class="pk-metric-unit">Rincian</span>
            </div>
            <div class="pk-metric-footer">
                {{ number_format($ringkasan['singkong_qty'] ?? 0, 0, ',', '.') }} kg singkong &bull; {{ number_format(($ringkasan['bumbu_qty'] ?? 0) + ($ringkasan['minyak_qty'] ?? 0), 0, ',', '.') }} kg penolong
            </div>
        </div>

        {{-- Card 4: Proses Produksi --}}
        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Proses Produksi</span>
                </div>
                <span class="pk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="pk-metric-value">
                {{ number_format($kpiCounts['draft'] ?? 0) }}
                <span class="pk-metric-unit">Dokumen</span>
            </div>
            <div class="pk-metric-footer">
                {{ number_format($kpiCounts['posted'] ?? 0) }} dokumen telah selesai produksi
            </div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD (TABS, FILTERS, TABLE, PAGINATION) --}}
    <div class="pk-main-card">
        <div class="pk-control-bar">

            {{-- Baris 1: Kategori Pills & View Switcher --}}
            <div class="pk-tabs-row">
                <div class="pk-status-pills">
                    <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('kategori', 'page'), ['kategori' => null])) }}"
                       data-pk-kategori=""
                       class="pk-status-tab {{ empty($kategori) ? 'active' : '' }}">
                        <span>Semua Bahan</span>
                        <span class="badge-count">{{ number_format($ringkasan['total_item_count'] ?? 0) }}</span>
                    </a>

                    <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'BAHAN_BAKU'])) }}"
                       data-pk-kategori="BAHAN_BAKU"
                       class="pk-status-tab {{ $kategori === 'BAHAN_BAKU' ? 'active' : '' }}">
                        <span class="pk-cat-dot is-amber"></span>
                        <span>Bahan Baku (Singkong)</span>
                        <span class="badge-count">{{ number_format($ringkasan['singkong_qty'] ?? 0, 0, ',', '.') }} kg</span>
                    </a>

                    <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'BAHAN_PENOLONG'])) }}"
                       data-pk-kategori="BAHAN_PENOLONG"
                       class="pk-status-tab {{ $kategori === 'BAHAN_PENOLONG' ? 'active' : '' }}">
                        <span class="pk-cat-dot is-emerald"></span>
                        <span>Bahan Penolong &amp; Bumbu</span>
                        <span class="badge-count">{{ number_format(($ringkasan['bumbu_qty'] ?? 0) + ($ringkasan['minyak_qty'] ?? 0), 0, ',', '.') }} kg</span>
                    </a>

                    <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'KEMASAN'])) }}"
                       data-pk-kategori="KEMASAN"
                       class="pk-status-tab {{ $kategori === 'KEMASAN' ? 'active' : '' }}">
                        <span class="pk-cat-dot is-slate"></span>
                        <span>Kemasan &amp; Dus</span>
                        <span class="badge-count">{{ number_format($ringkasan['kemasan_qty'] ?? 0, 0, ',', '.') }} unit</span>
                    </a>
                </div>

                <div class="pk-view-controls">
                    <span id="pkLiveLoadingText" class="pk-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="pk-total-badge">
                        Total: <strong id="pkTotalBadgeCount">{{ number_format($dataList->total(), 0, ',', '.') }}</strong> <span id="pkTotalUnitLabel">{{ $viewType === 'item' ? 'baris' : 'dokumen' }}</span>
                    </div>
                    <div class="pk-view-switcher">
                        <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('page'), ['view' => 'header'])) }}"
                           data-pk-view="header"
                           class="pk-view-btn {{ ($viewType !== 'item') ? 'active' : '' }}">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Daftar Dokumen</span>
                        </a>
                        <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('page'), ['view' => 'item'])) }}"
                           data-pk-view="item"
                           class="pk-view-btn {{ $viewType === 'item' ? 'active' : '' }}">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span>Buku Rekap Bahan</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Baris 2: Filter Form 1 Baris (Live Filter Otomatis) --}}
            <form id="formPkFilter" action="{{ route('gudang.pemakaian.index') }}" method="GET" class="pk-filter-form">
                <input type="hidden" id="pkFilterView" name="view" value="{{ $viewType }}">
                <input type="hidden" id="pkFilterKategori" name="kategori" value="{{ $kategori ?? '' }}">
                <input type="hidden" id="pkFilterPerPage" name="per_page" value="{{ $perPage }}">

                <div class="pk-search-wrapper">
                    <span class="pk-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="pkSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari No. Dokumen, Batch, Bahan..."
                           autocomplete="off"
                           class="pk-search-input">
                </div>

                <div class="pk-date-range-group">
                    <input type="date"
                           id="pkFilterStartDate"
                           name="start_date"
                           value="{{ $startDate ?? '' }}"
                           title="Dari Tanggal"
                           aria-label="Dari Tanggal"
                           class="pk-date-input">
                    <span class="pk-date-sep">s/d</span>
                    <input type="date"
                           id="pkFilterEndDate"
                           name="end_date"
                           value="{{ $endDate ?? '' }}"
                           title="Sampai Tanggal"
                           aria-label="Sampai Tanggal"
                           class="pk-date-input">
                </div>

                @if(($gudangList ?? collect())->count() === 1)
                    @php $singleGdg = $gudangList->first(); @endphp
                    <input type="hidden" id="pkFilterGudang" name="gudang_id" value="{{ $singleGdg->gudang_id }}">
                    <span title="Cakupan entitas / gudang akun Anda" style="display: inline-flex; align-items: center; gap: 0.4rem; height: 36px; padding: 0 0.75rem; border-radius: 8px; background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; font-size: 0.8rem; font-weight: 600; white-space: nowrap; flex-shrink: 0;">
                        <svg width="13" height="13" fill="none" stroke="#475569" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span>{{ $singleGdg->display_name }}</span>
                    </span>
                @else
                    <select id="pkFilterGudang" name="gudang_id" class="pk-select-control pk-select-gudang" aria-label="Filter Gudang">
                        <option value="">Semua Gudang</option>
                        @foreach ($gudangList as $gdg)
                            <option value="{{ $gdg->gudang_id }}" {{ ($gudangId == $gdg->gudang_id) ? 'selected' : '' }}>
                                {{ $gdg->display_name }}
                            </option>
                        @endforeach
                    </select>
                @endif

                @if(count($tujuanOptions ?? []) === 1)
                    <input type="hidden" id="pkFilterTujuan" name="tujuan" value="{{ $tujuanOptions[0] }}">
                    <span title="Cakupan lini produksi akun Anda" style="display: inline-flex; align-items: center; gap: 0.4rem; height: 36px; padding: 0 0.75rem; border-radius: 8px; background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; font-size: 0.8rem; font-weight: 600; white-space: nowrap; flex-shrink: 0;">
                        <svg width="13" height="13" fill="none" stroke="#475569" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                        <span>{{ $tujuanOptions[0] }}</span>
                    </span>
                @else
                    <select id="pkFilterTujuan" name="tujuan" class="pk-select-control pk-select-tujuan" aria-label="Filter Lini Tujuan">
                        <option value="">Semua Lini Tujuan</option>
                        @foreach ($tujuanOptions as $opt)
                            <option value="{{ $opt }}" {{ ($tujuan === $opt) ? 'selected' : '' }}>
                                {{ $opt }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <select id="pkFilterTipe" name="tipe_pemakaian" class="pk-select-control pk-select-tipe" aria-label="Filter Tipe Pemakaian">
                    <option value="">Semua Tipe</option>
                    <option value="WIP" {{ strtoupper((string) ($tipePemakaian ?? '')) === 'WIP' ? 'selected' : '' }}>Pemakaian WIP</option>
                    <option value="FG" {{ strtoupper((string) ($tipePemakaian ?? '')) === 'FG' ? 'selected' : '' }}>Pemakaian FG</option>
                </select>

                <select id="pkFilterStatus" name="status" class="pk-select-control pk-select-status" aria-label="Filter Status">
                    <option value="">Semua Status</option>
                    <option value="DRAFT" {{ strtoupper((string) ($status ?? '')) === 'DRAFT' ? 'selected' : '' }}>DRAFT</option>
                    <option value="POSTED" {{ strtoupper((string) ($status ?? '')) === 'POSTED' ? 'selected' : '' }}>POSTED</option>
                </select>

                <a href="{{ route('gudang.pemakaian.index', ['view' => $viewType]) }}"
                   id="pkResetFilterBtn"
                   data-pk-reset="true"
                   class="btn-pk-reset {{ !empty($hasActiveFilter) ? '' : 'is-hidden' }}"
                   title="Hapus Semua Filter">
                    Reset
                </a>
            </form>
        </div>

        <div id="pkLiveFilterError" class="pk-live-error is-hidden" role="alert">
            <span id="pkLiveFilterErrorText">Gagal memuat daftar Pemakaian Bahan. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="pkLiveFilterRetry" class="btn-pk-retry">Coba Lagi</button>
        </div>

        <div id="pkTableWrapper" class="pk-table-region">
            @include('gudang.pemakaian.partials.table-content')
        </div>
    </div>
</div>

{{-- MODAL IMPORT EXCEL PEMAKAIAN BAHAN --}}
@include('gudang.pemakaian.partials.modal-import-pemakaian')

{{-- MODAL DETAIL PEMAKAIAN BAHAN / BPPB --}}
@include('gudang.pemakaian.partials.modal-detail-pemakaian')

{{-- MODAL HAPUS TRANSAKSI PEMAKAIAN BAHAN (DRAFT) --}}
@include('gudang.pemakaian.partials.modal-delete-confirm')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            baseUrl: @json(url('')),
            exportPdfBaseUrl: @json(route('gudang.pemakaian.export-rekap-pdf')),
            exportExcelBaseUrl: @json(route('gudang.pemakaian.export-excel'))
        };
    </script>
    <script src="{{ asset('js/gudang/pemakaian/pemakaian-index.js') }}?v={{ file_exists(public_path('js/gudang/pemakaian/pemakaian-index.js')) ? filemtime(public_path('js/gudang/pemakaian/pemakaian-index.js')) : time() }}"></script>
@endpush

@extends('layouts.app')

@section('title', 'Penerimaan Barang (GRN) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/terima/terima-index.css') }}?v={{ file_exists(public_path('css/gudang/terima/terima-index.css')) ? filemtime(public_path('css/gudang/terima/terima-index.css')) : time() }}">
@endpush

@section('content')
<div class="terima-page-wrapper">
    {{-- 1. TOP HEADER (STANDAR PURCHASE ORDER ENTERPRISE) --}}
    <div class="terima-top-header">
        <div>
            <div class="terima-header-kicker">LOGISTIK &amp; INBOUND WAREHOUSE</div>
            <h1 class="terima-header-title">Penerimaan Barang (GRN)</h1>
            <p class="terima-header-subtitle">
                Pencatatan fisik bongkar muat barang masuk ke gudang, nomor batch, dan kedaluwarsa (Inbound FIFO).
            </p>
        </div>
        <div class="terima-header-actions">
            <a href="{{ route('gudang.terima.export-rekap-pdf', request()->query()) }}" target="_blank" class="btn-pill-outline" title="Buka &amp; Cetak Laporan Rekapitulasi Dokumen PDF Resmi">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>Cetak Rekap PDF</span>
            </a>
            <a href="{{ route('gudang.terima.export-excel', request()->query()) }}" class="btn-pill-outline" title="Download Rekap Barang Masuk format Excel (.xlsx)">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export Excel</span>
            </a>
            @if (Auth::user()?->canCreateTerima())
                <button type="button" onclick="document.getElementById('modal-import-excel').style.display='flex'" class="btn-pill-outline" title="Import data GRN dari file Excel">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Import Excel</span>
                </button>
                <a href="{{ route('gudang.terima.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Catat Penerimaan Barang</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 2. 4 KARTU METRIK OPERASIONAL (KPI CARDS MONOKROMATIK SESUAI PO) --}}
    <div class="terima-metrics-grid">
        {{-- CARD 1: SEMUA PENERIMAAN --}}
        <div class="terima-metric-card">
            <div class="terima-metric-top">
                <div class="terima-metric-header-left">
                    <span class="terima-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <span class="terima-metric-label">Semua Dokumen GRN</span>
                </div>
                <span class="terima-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="terima-metric-value" data-terima-metric="total">{{ number_format($kpiCounts['total'] ?? 0, 0, ',', '.') }}</div>
            <div class="terima-metric-footer">Total fisik bongkar muat tercatat</div>
        </div>

        {{-- CARD 2: PENERIMAAN HARI INI --}}
        <div class="terima-metric-card">
            <div class="terima-metric-top">
                <div class="terima-metric-header-left">
                    <span class="terima-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="terima-metric-label">Penerimaan Hari Ini</span>
                </div>
                <span class="terima-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="terima-metric-value" data-terima-metric="today">{{ number_format($kpiCounts['today'] ?? 0, 0, ',', '.') }}</div>
            <div class="terima-metric-footer">Armada / truk tiba hari ini</div>
        </div>

        {{-- CARD 3: VIA PO RESMI --}}
        <div class="terima-metric-card">
            <div class="terima-metric-top">
                <div class="terima-metric-header-left">
                    <span class="terima-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="terima-metric-label">Penerimaan via PO</span>
                </div>
                <span class="terima-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="terima-metric-value" data-terima-metric="po">{{ number_format($kpiCounts['po'] ?? 0, 0, ',', '.') }}</div>
            <div class="terima-metric-footer">Realisasi pesanan resmi pabrik</div>
        </div>

        {{-- CARD 4: NON-PO / LANGSUNG --}}
        <div class="terima-metric-card">
            <div class="terima-metric-top">
                <div class="terima-metric-header-left">
                    <span class="terima-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <span class="terima-metric-label">Penerimaan Non-PO</span>
                </div>
                <span class="terima-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="terima-metric-value" data-terima-metric="direct">{{ number_format($kpiCounts['direct'] ?? 0, 0, ',', '.') }}</div>
            <div class="terima-metric-footer">Pembelian langsung / darurat</div>
        </div>
    </div>

    {{-- 3. MAIN CARD & CONTROL BAR --}}
    <div class="terima-main-card">
        <div class="terima-control-bar">
            {{-- Row 1: View Switcher Tabs & Total Counter --}}
            <div class="terima-tabs-row">
                <div class="terima-switcher-pills">
                    <a href="{{ route('gudang.terima.index', ['view' => 'antrean']) }}"
                       data-view="antrean"
                       class="terima-switcher-tab terima-view-tab {{ $viewType === 'antrean' ? 'active' : '' }}">
                        <span>Perlu Diterima</span>
                        @if (($pendingReceiveCount ?? 0) > 0)
                            <span class="terima-tab-badge" id="terimaQueueTabBadge">{{ $pendingReceiveCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('gudang.terima.index', array_merge(request()->except(['page']), ['view' => 'header'])) }}"
                       data-view="header"
                       class="terima-switcher-tab terima-view-tab {{ $viewType === 'header' ? 'active' : '' }}">
                        Daftar Dokumen GRN
                    </a>
                    <a href="{{ route('gudang.terima.index', array_merge(request()->except(['page']), ['view' => 'item'])) }}"
                       data-view="item"
                       class="terima-switcher-tab terima-view-tab {{ $viewType === 'item' ? 'active' : '' }}">
                        Buku Rekap Bahan (Per Item)
                    </a>
                </div>

                <div class="terima-view-controls">
                    <span id="terimaLiveLoadingText" class="terima-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="terima-total-badge">
                        Total: <strong id="terimaTotalBadgeCount">{{ number_format($viewType === 'antrean' ? ($pendingReceiveCount ?? 0) : ($dataList?->total() ?? 0), 0, ',', '.') }}</strong>
                        <span id="terimaTotalBadgeUnit">
                            @if ($viewType === 'antrean')
                                antrean
                            @elseif ($viewType === 'item')
                                baris item
                            @else
                                dokumen
                            @endif
                        </span>
                    </div>
                </div>
            </div>

            {{-- Row 2: Search & Filter Form (untuk tab Daftar Dokumen GRN & Buku Rekap Bahan) --}}
            <form action="{{ route('gudang.terima.index') }}"
                  method="GET"
                  id="terimaFilterForm"
                  class="terima-filter-form {{ $viewType === 'antrean' ? 'is-hidden' : '' }}">
                <input type="hidden" id="terimaFilterView" name="view" value="{{ $viewType }}">
                <input type="hidden" id="terimaFilterPerPage" name="per_page" value="{{ $perPage ?? 20 }}">

                <div class="terima-search-wrapper">
                    <span class="terima-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text"
                           id="terimaSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari No GRN, SJ, supplier, batch, atau bahan..."
                           autocomplete="off"
                           class="terima-search-input">
                </div>

                <div class="terima-date-range-group">
                    <input type="date"
                           id="terimaFilterTglDari"
                           name="tgl_dari"
                           value="{{ $filters['tgl_dari'] ?? '' }}"
                           title="Tanggal Terima Dari"
                           aria-label="Tanggal Terima Dari"
                           class="terima-date-input">
                    <span class="terima-date-sep">s/d</span>
                    <input type="date"
                           id="terimaFilterTglSampai"
                           name="tgl_sampai"
                           value="{{ $filters['tgl_sampai'] ?? '' }}"
                           title="Tanggal Terima Sampai"
                           aria-label="Tanggal Terima Sampai"
                           class="terima-date-input">
                </div>

                <select id="terimaFilterSupplier" name="supplier_id" class="terima-select-control terima-select-supplier" aria-label="Filter Supplier">
                    <option value="">Semua Supplier</option>
                    @foreach (($suppliers ?? collect()) as $sup)
                        <option value="{{ $sup->supplier_id }}" {{ ($filters['supplier_id'] ?? '') == $sup->supplier_id ? 'selected' : '' }}>
                            {{ $sup->supplier_nm }}
                        </option>
                    @endforeach
                </select>

                <select id="terimaFilterGudang" name="gudang_id" class="terima-select-control terima-select-gudang" aria-label="Filter Gudang">
                    <option value="">Semua Gudang</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ ($gudangId == $gdg->gudang_id) ? 'selected' : '' }}>
                            {{ $gdg->display_name }}
                        </option>
                    @endforeach
                </select>

                <select id="terimaFilterSumber" name="sumber" class="terima-select-control terima-select-sumber" aria-label="Filter Sumber">
                    <option value="">Semua Sumber</option>
                    <option value="po" {{ ($filters['sumber'] ?? '') === 'po' ? 'selected' : '' }}>Via PO</option>
                    <option value="non_po" {{ ($filters['sumber'] ?? '') === 'non_po' ? 'selected' : '' }}>Non-PO</option>
                </select>

                <label class="filter-reject-label" title="Tampilkan hanya penerimaan dengan barang reject">
                    <input type="checkbox" id="terimaFilterHasReject" name="has_reject" value="1" {{ !empty($hasReject) ? 'checked' : '' }}>
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Ada Reject</span>
                </label>

                @php
                    $hasActiveTerimaFilter = !empty($search) || !empty($gudangId) || !empty($hasReject) || !empty($filters['tgl_dari']) || !empty($filters['tgl_sampai']) || !empty($filters['supplier_id']) || !empty($filters['sumber']);
                @endphp
                <a href="{{ route('gudang.terima.index', ['view' => $viewType, 'per_page' => $perPage ?? 20]) }}"
                   id="terimaResetFilterBtn"
                   class="btn-terima-reset {{ $hasActiveTerimaFilter ? '' : 'is-hidden' }}"
                   title="Hapus Semua Filter">Reset</a>
            </form>
        </div>

        <div id="terimaLiveFilterError" class="terima-live-error is-hidden" role="alert">
            <span id="terimaLiveFilterErrorText">Gagal memuat daftar Penerimaan Barang. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="terimaLiveFilterRetry" class="btn-terima-retry">Coba Lagi</button>
        </div>

        <div id="terimaTableWrapper" class="terima-table-region" data-sig="{{ $initialSig ?? '' }}">
            @if ($viewType === 'antrean')
                @include('gudang.terima.partials.queue-content')
            @else
                @include('gudang.terima.partials.table-content')
            @endif
        </div>
    </div>
</div>
@endsection

@include('gudang.terima.partials.modal-import-excel')
@include('gudang.terima.partials.modal-delete-confirm')
@include('gudang.qc.partials.common.modal-preview-berita-acara')

@push('scripts')
<script src="{{ asset('js/gudang/terima/terima-index.js') }}?v={{ file_exists(public_path('js/gudang/terima/terima-index.js')) ? filemtime(public_path('js/gudang/terima/terima-index.js')) : time() }}"></script>
@endpush

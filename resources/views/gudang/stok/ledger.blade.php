@extends('layouts.app')

@section('title', 'Kartu Stok Bahan Baku & Penolong - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/batch-detail-modal.css') }}?v={{ file_exists(public_path('css/gudang/stok/batch-detail-modal.css')) ? filemtime(public_path('css/gudang/stok/batch-detail-modal.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/stok-ledger.css') }}?v={{ file_exists(public_path('css/gudang/stok/stok-ledger.css')) ? filemtime(public_path('css/gudang/stok/stok-ledger.css')) : time() }}">
@endpush

@section('content')
<div class="ledger-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="ledger-top-header">
        <div>
            <div class="ledger-header-kicker">Gudang Bahan &amp; Material</div>
            <h1 class="ledger-header-title">Kartu Stok Bahan Baku &amp; Penolong</h1>
            <p class="ledger-header-subtitle">
                Histori audit trail mutasi masuk (IN dari supplier) dan keluar (OUT ke produksi) bahan mentah, bumbu, minyak &amp; kemasan.
            </p>
        </div>

        <div class="ledger-header-actions">
            <a id="ledgerExportExcelBtn"
               href="{{ route('gudang.stok.ledger.export-excel', request()->only(['barang_id', 'gudang_id', 'start_date', 'end_date'])) }}"
               class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>
            <a id="ledgerExportPdfBtn"
               href="{{ route('gudang.stok.ledger.export-pdf', request()->only(['barang_id', 'gudang_id', 'start_date', 'end_date'])) }}"
               target="_blank"
               class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Export PDF</span>
            </a>
            <a href="{{ route('gudang.stok.index') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Lacak Stok</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS --}}
    <div id="ledgerKpiWrapper">
        @include('gudang.stok.partials.ledger-kpi-cards')
    </div>

    {{-- 3. MAIN CARD (CONTROL BAR + LEDGER TABLE + PAGINATION) --}}
    <div class="stok-main-card">
        <div class="ledger-control-bar">
            <div class="ledger-header-row">
                <h3 class="ledger-table-title">Mutasi &amp; Kartu Stok Fisik</h3>
                <div class="ledger-view-controls">
                    <span id="ledgerLiveLoadingText" class="ledger-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="ledger-total-badge">
                        Total Mutasi: <strong id="ledgerTotalBadgeCount">{{ $ledgerList ? number_format($ledgerList->total(), 0, ',', '.') : 0 }}</strong> Transaksi
                    </div>
                </div>
            </div>

            <form id="formLedgerFilter" action="{{ route('gudang.stok.ledger') }}" method="GET" class="ledger-filter-form">
                <input type="hidden" name="barang_id" id="ledgerBarangSelect" value="{{ $selectedBarang ? $selectedBarang->barang_id : '' }}">
                <button type="button"
                        id="ledgerBarangPickerBtn"
                        class="ledger-barang-picker-btn"
                        aria-haspopup="listbox"
                        aria-expanded="false"
                        aria-label="Pilih Bahan Baku / Penolong">
                    <span class="ledger-barang-picker-text">
                        @if ($selectedBarang)
                            {{ $selectedBarang->barang_nm }} ({{ $selectedBarang->barang_cd }})
                        @else
                            Pilih Bahan Baku / Penolong
                        @endif
                    </span>
                    <svg class="ledger-barang-picker-chevron" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <select id="ledgerGudangSelect" name="gudang_id" class="ledger-select-control ledger-select-gudang" aria-label="Filter Perusahaan / Lokasi">
                    <option value="">Semua Perusahaan / Cabang</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ ($gudangId == $gdg->gudang_id) ? 'selected' : '' }}>
                            {{ $gdg->display_name }} ({{ $gdg->gudang_cd }})
                        </option>
                    @endforeach
                </select>

                <div class="ledger-date-range-group">
                    <input type="date"
                           id="ledgerStartDate"
                           name="start_date"
                           value="{{ $startDate ?? '' }}"
                           title="Dari Tanggal"
                           aria-label="Dari Tanggal"
                           class="ledger-date-input">
                    <span class="ledger-date-sep">s/d</span>
                    <input type="date"
                           id="ledgerEndDate"
                           name="end_date"
                           value="{{ $endDate ?? '' }}"
                           title="Sampai Tanggal"
                           aria-label="Sampai Tanggal"
                           class="ledger-date-input">
                </div>

                <a href="{{ route('gudang.stok.ledger', ['barang_id' => $selectedBarang?->barang_id]) }}"
                   id="ledgerResetFilterBtn"
                   data-ledger-reset="true"
                   class="btn-ledger-reset {{ !empty($hasActiveFilter) ? '' : 'is-hidden' }}"
                   title="Hapus Filter Tanggal &amp; Lokasi">
                    Reset
                </a>
            </form>
        </div>

        <div id="ledgerLiveFilterError" class="ledger-live-error is-hidden" role="alert">
            <span id="ledgerLiveFilterErrorText">Gagal memuat Kartu Stok. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="ledgerLiveFilterRetry" class="btn-ledger-retry">Coba Lagi</button>
        </div>

        <div id="ledgerTableWrapper" class="ledger-table-region">
            @include('gudang.stok.partials.ledger-table-content')
        </div>
    </div>

</div>

@include('gudang.stok.partials.modal-batch-detail')

@php
    $barangPickerData = $barangList->map(function ($b) {
        return [
            'id' => (string) $b->barang_id,
            'kode' => (string) $b->barang_cd,
            'nama' => (string) $b->barang_nm,
        ];
    })->values();
@endphp

@push('scripts')
    <script>
        window.appConfig = {
            exportExcelBaseUrl: @json(route('gudang.stok.ledger.export-excel')),
            exportPdfBaseUrl: @json(route('gudang.stok.ledger.export-pdf')),
            barangList: {!! json_encode($barangPickerData, JSON_UNESCAPED_UNICODE) !!}
        };
    </script>
    <script src="{{ asset('js/gudang/stok/batch-detail-modal.js') }}?v={{ file_exists(public_path('js/gudang/stok/batch-detail-modal.js')) ? filemtime(public_path('js/gudang/stok/batch-detail-modal.js')) : time() }}"></script>
    <script src="{{ asset('js/gudang/stok/stok-ledger.js') }}?v={{ file_exists(public_path('js/gudang/stok/stok-ledger.js')) ? filemtime(public_path('js/gudang/stok/stok-ledger.js')) : time() }}"></script>
@endpush
@endsection

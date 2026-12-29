@extends('layouts.app')

@section('title', 'Kartu Stok Hasil Produksi (WIP & FG) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/batch-detail-modal.css') }}?v={{ file_exists(public_path('css/gudang/stok/batch-detail-modal.css')) ? filemtime(public_path('css/gudang/stok/batch-detail-modal.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/stok/stok-ledger.css') }}?v={{ file_exists(public_path('css/produksi/stok/stok-ledger.css')) ? filemtime(public_path('css/produksi/stok/stok-ledger.css')) : time() }}">
@endpush

@section('content')
<div class="ledger-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="ledger-top-header">
        <div>
            <div class="ledger-header-kicker">Produksi</div>
            <h1 class="ledger-header-title">Kartu Stok Hasil Produksi (WIP &amp; FG)</h1>
            <p class="ledger-header-subtitle">
                Histori audit trail mutasi masuk (hasil masak/goreng) dan keluar (proses kemas / kirim penjualan) untuk olahan setengah jadi (WIP) dan barang jadi (FG).
            </p>
        </div>

        <div class="ledger-header-actions">
            <a href="{{ route('produksi.stok.index') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Stok WIP &amp; FG</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS --}}
    @if ($selectedBarang)
        <div class="ledger-metrics-grid">
            <div class="ledger-metric-card">
                <div class="ledger-metric-top">
                    <span class="ledger-metric-label">Item Output Aktif</span>
                    <span class="ledger-metric-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                </div>
                <div class="ledger-metric-title-row">
                    <span class="ledger-metric-value">{{ $selectedBarang->barang_nm }}</span>
                    <span class="ledger-code-pill">{{ $selectedBarang->barang_cd }}</span>
                </div>
                <div class="ledger-metric-footer">
                    Kategori: <strong>{{ $selectedBarang->jenisBarang?->jenis_barang_nm ?? '-' }}</strong> &middot;
                    Satuan Output: <strong>{{ $selectedBarang->satuanDasar?->satuan_nm ?? '-' }} ({{ $selectedBarang->satuanDasar?->satuan_cd ?? '-' }})</strong> &middot;
                    Buffer Min: <strong>{{ number_format((float) $selectedBarang->batas_minimum_qty, 0, ',', '.') }}</strong>
                </div>
            </div>

            <div class="ledger-metric-card">
                <div class="ledger-metric-top">
                    <span class="ledger-metric-label">Total Saldo On-Hand</span>
                    <span class="ledger-metric-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                        </svg>
                    </span>
                </div>
                <div class="ledger-metric-value ledger-metric-value-lg">
                    {{ number_format((float) $totalStok, 2, ',', '.') }}
                    <span class="ledger-metric-unit">{{ $selectedBarang->satuanDasar?->satuan_cd ?? '' }}</span>
                </div>
                <div class="ledger-metric-footer">
                    @if(($totalReturHold ?? 0) > 0)
                        Siap Kirim: <strong style="color: #059669;">{{ number_format((float) ($totalReleased ?? 0), 2, ',', '.') }}</strong> &middot;
                        Retur / Hold: <strong style="color: #b45309;">{{ number_format((float) $totalReturHold, 2, ',', '.') }}</strong>
                    @else
                        Akumulasi saldo fisik on-hand sesuai filter lokasi
                    @endif
                </div>
            </div>

            <div class="ledger-metric-card">
                <div class="ledger-metric-top">
                    <span class="ledger-metric-label">Total Mutasi Tercatat</span>
                    <span class="ledger-metric-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </span>
                </div>
                <div id="ledgerKpiTotalMutasi" class="ledger-metric-value ledger-metric-value-lg">
                    {{ $ledgerList ? $ledgerList->total() : 0 }}
                    <span class="ledger-metric-unit">Transaksi</span>
                </div>
                <div class="ledger-metric-footer">
                    Riwayat audit trail pergerakan stok masuk &amp; keluar
                </div>
            </div>
        </div>
    @endif

    {{-- 3. MAIN CARD (FILTER BAR + LEDGER TABLE + PAGINATION) --}}
    <div class="stok-main-card">
        @php
            $hasActiveFilter = $hasFilter ?? (!empty($startDate) || !empty($endDate) || !empty($gudangId));
            $selectedBarangId = $selectedBarang?->barang_id ?? ($barangId ?? '');
            $selectedBarangLabel = $selectedBarang
                ? '[' . ($selectedBarang->jenisBarang?->jenis_barang_cd ?? 'PROD') . '] ' . $selectedBarang->barang_nm . ' (' . $selectedBarang->barang_cd . ')'
                : 'Pilih Barang...';
            $barangListData = $barangList->map(function ($b) {
                return [
                    'id' => (string) $b->barang_id,
                    'kode' => (string) $b->barang_cd,
                    'nama' => (string) $b->barang_nm,
                    'jenis' => (string) ($b->jenisBarang?->jenis_barang_cd ?? 'PROD'),
                ];
            })->values()->all();
        @endphp

        <div class="ledger-filter-bar">
            <form id="formLedgerFilter" action="{{ route('produksi.stok.ledger') }}" method="GET" class="ledger-filter-form">
                <input type="hidden" name="barang_id" id="ledgerBarangSelect" value="{{ $selectedBarangId }}">
                <button type="button"
                        id="ledgerBarangPickerBtn"
                        class="ledger-barang-picker-btn ledger-select-barang"
                        aria-haspopup="listbox"
                        aria-expanded="false"
                        aria-label="Pilih Hasil Olahan (WIP) atau Barang Jadi (FG)">
                    <span class="ledger-picker-btn-text">{{ $selectedBarangLabel }}</span>
                    <svg class="ledger-picker-chevron" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <select id="ledgerGudangSelect" name="gudang_id" class="ledger-select-control ledger-select-gudang" aria-label="Filter Perusahaan atau Lokasi Gudang">
                    <option value="">Semua Lokasi Pabrik / Gudang</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ ($gudangId == $gdg->gudang_id) ? 'selected' : '' }}>
                            {{ $gdg->display_name }} ({{ $gdg->gudang_cd }})
                        </option>
                    @endforeach
                </select>

                <div class="ledger-date-range-group">
                    <input id="ledgerStartDate"
                           type="date"
                           name="start_date"
                           value="{{ $startDate ?? '' }}"
                           title="Dari Tanggal"
                           aria-label="Dari Tanggal"
                           class="ledger-date-input">
                    <span class="ledger-date-sep">s/d</span>
                    <input id="ledgerEndDate"
                           type="date"
                           name="end_date"
                           value="{{ $endDate ?? '' }}"
                           title="Sampai Tanggal"
                           aria-label="Sampai Tanggal"
                           class="ledger-date-input">
                </div>

                <a href="{{ route('produksi.stok.ledger', ['barang_id' => $selectedBarang?->barang_id]) }}"
                   id="ledgerResetFilterBtn"
                   data-ledger-reset="true"
                   class="btn-ledger-reset {{ $hasActiveFilter ? '' : 'is-hidden' }}"
                   title="Hapus Filter Lokasi &amp; Tanggal">
                    Reset
                </a>
            </form>
        </div>

        <div class="ledger-table-header">
            <h3 class="ledger-table-title">Mutasi &amp; Kartu Stok Fisik</h3>
            <div class="ledger-table-meta">
                <span id="ledgerLiveLoadingText" class="ledger-live-loading is-hidden" role="status" aria-live="polite">
                    Memuat data...
                </span>
                <span class="ledger-total-text">
                    Total Mutasi: <strong id="ledgerTotalBadgeCount">{{ $ledgerList ? number_format($ledgerList->total(), 0, ',', '.') : 0 }}</strong> Transaksi
                </span>
            </div>
        </div>

        <div id="ledgerLiveFilterError" class="ledger-live-error is-hidden" role="alert">
            <span id="ledgerLiveFilterErrorText">Gagal memuat Kartu Stok WIP &amp; FG. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="ledgerLiveFilterRetry" class="btn-ledger-retry">Coba Lagi</button>
        </div>

        <div id="ledgerTableWrapper" class="ledger-table-region">
            @include('produksi.stok.partials.ledger-table-content')
        </div>
    </div>

</div>

@include('gudang.stok.partials.modal-batch-detail')

@push('scripts')
    <script>
        window.appConfig = Object.assign(window.appConfig || {}, {
            barangList: {!! json_encode($barangListData) !!}
        });
    </script>
    <script src="{{ asset('js/gudang/stok/batch-detail-modal.js') }}?v={{ file_exists(public_path('js/gudang/stok/batch-detail-modal.js')) ? filemtime(public_path('js/gudang/stok/batch-detail-modal.js')) : time() }}"></script>
    <script src="{{ asset('js/produksi/stok/stok-ledger.js') }}?v={{ file_exists(public_path('js/produksi/stok/stok-ledger.js')) ? filemtime(public_path('js/produksi/stok/stok-ledger.js')) : time() }}"></script>
@endpush
@endsection

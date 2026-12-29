@extends('layouts.app')

@section('title', 'Bayar Hutang Supplier (BKK Pembelian) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/bayar/bayar-index.css') }}?v={{ file_exists(public_path('css/keuangan/bayar/bayar-index.css')) ? filemtime(public_path('css/keuangan/bayar/bayar-index.css')) : time() }}">
@endpush

@section('content')
@php
    $totalSaldoKasBank = $kasBanks->sum('saldo_berjalan');
@endphp

<div class="bkk-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="bkk-top-header">
        <div>
            <div class="bkk-header-kicker">KAS &amp; PERBANKAN PEMBELIAN</div>
            <h1 class="bkk-header-title">Bayar Hutang Supplier</h1>
            <p class="bkk-header-subtitle">
                Pelunasan tagihan pembelian bahan baku &amp; gas supplier dan monitoring pengeluaran kas hutang usaha (BKK AP).
            </p>
        </div>

        <div class="bkk-header-actions">
            @if (Auth::user()->canAccessHutang())
                <a href="{{ route('keuangan.hutang.index') }}" class="btn-pill-outline">
                    <span>Tagihan Pembelian</span>
                </a>
            @endif

            <a href="{{ route('keuangan.kas_keluar.index') }}" class="btn-pill-outline">
                <span>Kas Keluar Operasional</span>
            </a>

            @if (Auth::user()->canCreateBayarHutang())
                <a href="{{ route('keuangan.bayar.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Bayar Tagihan Baru</span>
                </a>
            @endif
        </div>
    </div>

    @include('keuangan.bayar.partials.status-pengajuan')

    {{-- 2. METRICS CARDS (4 KOLOM ENTERPRISE MINIMALIS) --}}
    <div class="bkk-metrics-grid">
        <div class="bkk-metric-card">
            <div class="bkk-metric-top">
                <div class="bkk-metric-header-left">
                    <span class="bkk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </span>
                    <span class="bkk-metric-label">Total Voucher BKK</span>
                </div>
                <span class="bkk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="bkk-metric-value">{{ number_format($countHutang) }}</div>
            <div class="bkk-metric-footer">
                {{ number_format($countPosted) }} aktif &bull; {{ number_format($countVoid) }} dibatalkan
            </div>
        </div>

        <div class="bkk-metric-card">
            <div class="bkk-metric-top">
                <div class="bkk-metric-header-left">
                    <span class="bkk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                    <span class="bkk-metric-label">Total Pelunasan (POSTED)</span>
                </div>
                <span class="bkk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="bkk-metric-value">Rp {{ number_format($totalHutang, 0, ',', '.') }}</div>
            <div class="bkk-metric-footer">
                Dana teralokasi pelunasan faktur AP
            </div>
        </div>

        <div class="bkk-metric-card">
            <div class="bkk-metric-top">
                <div class="bkk-metric-header-left">
                    <span class="bkk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span class="bkk-metric-label">Sisa Hutang Terbuka</span>
                </div>
                <span class="bkk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="bkk-metric-value">Rp {{ number_format($totalSisaHutang, 0, ',', '.') }}</div>
            <div class="bkk-metric-footer">
                Tagihan supplier belum lunas
            </div>
        </div>

        <div class="bkk-metric-card">
            <div class="bkk-metric-top">
                <div class="bkk-metric-header-left">
                    <span class="bkk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </span>
                    <span class="bkk-metric-label">Total Saldo Kas &amp; Bank</span>
                </div>
                <span class="bkk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="bkk-metric-value">Rp {{ number_format($totalSaldoKasBank, 0, ',', '.') }}</div>
            <div class="bkk-metric-footer">
                Dari {{ $kasBanks->count() }} rekening operasional
            </div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD (2 TAB UTAMA) --}}
    <div class="bkk-main-card">
        <div class="erp-mode-header">
            <div class="erp-mode-tabs" id="hutangModeTabs" role="tablist" aria-label="Mode tampilan pembayaran hutang">
                <button type="button"
                        id="tabHutangOpen"
                        class="erp-mode-tab {{ $activeMainTab === 'open' ? 'is-active' : '' }}"
                        data-tab="open"
                        role="tab"
                        aria-selected="{{ $activeMainTab === 'open' ? 'true' : 'false' }}"
                        aria-controls="hutangOpenPane">
                    <span>Tagihan Hutang Terbuka</span>
                    <span class="erp-mode-badge {{ $openHutangList->total() > 0 ? 'erp-mode-badge--dark' : 'erp-mode-badge--zero' }}">
                        {{ $openHutangList->total() }}
                    </span>
                </button>
                <button type="button"
                        id="tabHutangRiwayat"
                        class="erp-mode-tab {{ $activeMainTab === 'riwayat' ? 'is-active' : '' }}"
                        data-tab="riwayat"
                        role="tab"
                        aria-selected="{{ $activeMainTab === 'riwayat' ? 'true' : 'false' }}"
                        aria-controls="hutangRiwayatPane">
                    <span>Riwayat Pembayaran (BKK)</span>
                    <span class="erp-mode-badge erp-mode-badge--neutral">
                        {{ $bayarList->total() + $pengajuanList->count() }}
                    </span>
                </button>
            </div>

            <div class="erp-mode-actions">
                <a href="{{ route('keuangan.bayar.export_csv', request()->query()) }}"
                   id="btnExportBayarHutangCsv"
                   class="btn-pill-outline btn-pill-sm"
                   title="Export riwayat pembayaran ke CSV (Excel)">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Export CSV</span>
                </a>
                <button type="button"
                        onclick="window.print()"
                        class="btn-pill-outline btn-pill-sm"
                        title="Cetak daftar pembayaran hutang">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak</span>
                </button>
            </div>
        </div>

        {{-- TAB 1: TAGIHAN HUTANG TERBUKA --}}
        <div id="hutangOpenPane"
             class="erp-mode-pane {{ $activeMainTab === 'open' ? 'is-active' : '' }}"
             role="tabpanel"
             aria-labelledby="tabHutangOpen"
             @if($activeMainTab !== 'open') hidden @endif>
            @include('keuangan.bayar.partials.open-hutang-queue')
        </div>

        {{-- TAB 2: RIWAYAT PEMBAYARAN (BKK) --}}
        <div id="hutangRiwayatPane"
             class="erp-mode-pane {{ $activeMainTab === 'riwayat' ? 'is-active' : '' }}"
             role="tabpanel"
             aria-labelledby="tabHutangRiwayat"
             @if($activeMainTab !== 'riwayat') hidden @endif>

            {{-- AP Aging Strip --}}
            @if (!empty($apAging['buckets']))
                <div class="ap-aging-strip" id="apAgingSummaryBar" aria-label="Ringkasan Umur Hutang (AP Aging)">
                    <div class="ap-aging-head">
                        <span class="ap-aging-title">Umur Hutang (AP Aging)</span>
                        <span class="ap-aging-total">
                            Total Terbuka: <strong>Rp {{ number_format(round($apAging['total_all'] ?? 0), 0, ',', '.') }}</strong> ({{ $apAging['count_all'] ?? 0 }} tagihan)
                        </span>
                    </div>
                    <div class="ap-aging-grid">
                        @foreach ($apAging['buckets'] as $bKey => $bucket)
                            <div class="ap-aging-cell {{ $bKey !== 'belum_jatuh_tempo' && ($bucket['total'] ?? 0) > 0 ? 'ap-aging-cell--overdue' : '' }}">
                                <span class="ap-aging-label">{{ $bucket['label'] }}</span>
                                <strong class="ap-aging-val">Rp {{ number_format(round($bucket['total'] ?? 0), 0, ',', '.') }}</strong>
                                <span class="ap-aging-count">{{ $bucket['count'] ?? 0 }} tagihan</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bkk-control-bar">
                {{-- Status Tabs Row --}}
                <div class="bkk-tabs-row">
                    <div class="bkk-status-pills">
                        <a href="javascript:void(0)"
                           onclick="switchStatusFilter('')"
                           class="bkk-status-tab {{ empty($filters['status_cd']) ? 'active' : '' }}">
                            <span>Semua</span>
                            <span class="badge-count">{{ $countHutang + $countMenunggu + $countDitolak }}</span>
                        </a>
                        <a href="javascript:void(0)"
                           onclick="switchStatusFilter('MENUNGGU')"
                           class="bkk-status-tab {{ ($filters['status_cd'] ?? '') === 'MENUNGGU' ? 'active' : '' }}">
                            <span>Menunggu Approval</span>
                            <span class="badge-count {{ $countMenunggu > 0 ? 'badge-count-pending' : '' }}">{{ $countMenunggu }}</span>
                        </a>
                        <a href="javascript:void(0)"
                           onclick="switchStatusFilter('POSTED')"
                           class="bkk-status-tab {{ ($filters['status_cd'] ?? '') === 'POSTED' ? 'active' : '' }}">
                            <span>Aktif (POSTED)</span>
                            <span class="badge-count">{{ $countPosted }}</span>
                        </a>
                        <a href="javascript:void(0)"
                           onclick="switchStatusFilter('VOID')"
                           class="bkk-status-tab {{ ($filters['status_cd'] ?? '') === 'VOID' ? 'active' : '' }}">
                            <span>Dibatalkan (VOID)</span>
                            <span class="badge-count">{{ $countVoid }}</span>
                        </a>
                    </div>

                    <div class="bkk-total-summary">
                        Menampilkan <strong>{{ $bayarList->total() + $pengajuanList->count() }}</strong> dokumen
                    </div>
                </div>

                {{-- Auto-Filter Form Row (Tanpa Tombol Terapkan) --}}
                <form id="formBayarFilter" action="{{ route('keuangan.bayar.index') }}" method="GET" class="bkk-filter-form">
                    <input type="hidden" name="tab" value="riwayat">
                    <input type="hidden" id="inputFilterStatusCd" name="status_cd" value="{{ $filters['status_cd'] ?? '' }}">
                    <input type="hidden" id="inputFilterPerPage" name="per_page" value="{{ $perPage }}">

                    <div class="bkk-search-wrapper">
                        <span class="bkk-search-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input id="bayarSearch"
                               type="text"
                               name="search"
                               value="{{ $filters['search'] ?? '' }}"
                               placeholder="Cari no. BKK, referensi bank, supplier..."
                               class="bkk-search-input">
                    </div>

                    <select id="bayarSupplier" name="supplier_id" class="bkk-select-input" aria-label="Filter Supplier">
                        <option value="">Semua Supplier</option>
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->supplier_id }}" {{ ($filters['supplier_id'] ?? '') == $sup->supplier_id ? 'selected' : '' }}>
                                {{ $sup->supplier_nm }}
                            </option>
                        @endforeach
                    </select>

                    <select id="bayarKasBank" name="kas_bank_id" class="bkk-select-input" aria-label="Filter Rekening Kas/Bank">
                        <option value="">Semua Rekening</option>
                        @foreach ($kasBanks as $kb)
                            <option value="{{ $kb->kas_bank_id }}" {{ ($filters['kas_bank_id'] ?? '') == $kb->kas_bank_id ? 'selected' : '' }}>
                                {{ $kb->nama_akun }}
                            </option>
                        @endforeach
                    </select>

                    <select id="bayarMetode" name="metode_bayar" class="bkk-select-input" aria-label="Filter Metode Bayar">
                        <option value="">Semua Metode</option>
                        <option value="TRANSFER" {{ ($filters['metode_bayar'] ?? '') === 'TRANSFER' ? 'selected' : '' }}>Transfer Bank</option>
                        <option value="CASH" {{ ($filters['metode_bayar'] ?? '') === 'CASH' ? 'selected' : '' }}>Tunai / Kas</option>
                        <option value="GIRO" {{ ($filters['metode_bayar'] ?? '') === 'GIRO' ? 'selected' : '' }}>Giro</option>
                        <option value="CEK" {{ ($filters['metode_bayar'] ?? '') === 'CEK' ? 'selected' : '' }}>Cek Bank</option>
                    </select>

                    <input id="bayarTglMulai"
                           type="date"
                           name="tgl_mulai"
                           value="{{ $filters['tgl_mulai'] ?? '' }}"
                           class="bkk-date-input"
                           title="Tanggal Mulai">

                    <input id="bayarTglSelesai"
                           type="date"
                           name="tgl_selesai"
                           value="{{ $filters['tgl_selesai'] ?? '' }}"
                           class="bkk-date-input"
                           title="Tanggal Selesai">

                    @if (!empty(array_filter($filters)))
                        <a href="{{ route('keuangan.bayar.index', ['tab' => 'riwayat']) }}" class="btn-filter-reset">Reset</a>
                    @endif
                </form>
            </div>

            {{-- Table & Custom Pagination --}}
            @include('keuangan.bayar.partials.table-list')
        </div>
    </div>
</div>

{{-- MODAL VOID BKK --}}
@include('keuangan.bayar.partials.modal-void-bayar')

{{-- MODAL DETAIL PENGAJUAN PEMBAYARAN --}}
@include('keuangan.bayar.partials.modal-detail-pengajuan')

{{-- MODAL BATALKAN PENGAJUAN PEMBAYARAN --}}
@include('keuangan.bayar.partials.modal-batal-pengajuan')

@endsection

@push('scripts')
<script>
    window.appConfig = {
        baseUrl: '{{ url('') }}'
    };
</script>
<script src="{{ asset('js/keuangan/bayar/bayar-index.js') }}?v={{ file_exists(public_path('js/keuangan/bayar/bayar-index.js')) ? filemtime(public_path('js/keuangan/bayar/bayar-index.js')) : time() }}"></script>
@endpush

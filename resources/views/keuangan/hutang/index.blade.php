@extends('layouts.app')

@section('title', 'Faktur Pembelian - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/hutang/hutang-index.css') }}?v={{ filemtime(public_path('css/keuangan/hutang/hutang-index.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/akuntansi/jurnal/modal-detail-jurnal.css') }}?v={{ file_exists(public_path('css/akuntansi/jurnal/modal-detail-jurnal.css')) ? filemtime(public_path('css/akuntansi/jurnal/modal-detail-jurnal.css')) : time() }}">
@endpush

@section('content')
@php
    $activeStatusCd = $filters['status_cd'] ?? '';
    $activeStatusPay = $filters['status_pembayaran'] ?? '';
    $activeStatusPajak = $filters['status_pajak'] ?? '';
    $activeGudangId = $gudangId ?? ($filters['gudang_id'] ?? '');
    $isTabAll = empty($activeStatusCd) && empty($activeStatusPay);
    $unbilledCount = ($unbilledGrnList ?? collect())->count() + ($unbilledGasPeriods ?? collect())->count();
    $requestedTab = request('tab');
    $hasActiveFilter = !empty($activeStatusPay)
        || !empty($activeStatusCd)
        || !empty($activeStatusPajak)
        || !empty($activeGudangId)
        || !empty($filters['supplier_id'])
        || !empty($filters['tipe_hutang'])
        || !empty($filters['search'])
        || !empty($filters['tgl_dari'])
        || !empty($filters['tgl_sampai']);
    $hasInvoiceFilter = $hasActiveFilter
        || request()->filled('tgl_mulai')
        || request()->filled('tgl_selesai')
        || request()->filled('page')
        || $requestedTab === 'faktur';
    $defaultTab = ($requestedTab === 'antrean' || ($unbilledCount > 0 && !$hasInvoiceFilter && $requestedTab !== 'faktur'))
        ? 'antrean'
        : 'faktur';
@endphp

<div class="erp-index-container">
    {{-- 1. TOP HEADER --}}
    <div class="erp-top-header">
        <div class="erp-title-group">
            <div class="erp-kicker">PENGADAAN &bull; ACCOUNTS PAYABLE</div>
            <h1>Faktur Pembelian</h1>
            <p class="erp-subtitle">
                Kelola faktur pembelian dari penerimaan barang (GRN), tagihan utilitas gas, jatuh tempo, dan status verifikasi jurnal.
            </p>
        </div>

        <div class="erp-header-actions">
            @if (Auth::user()->canCreateHutang())
                <a href="{{ route('keuangan.hutang.create_gas') }}" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span>Tagihan Gas Bulanan</span>
                </a>

                <a href="{{ route('keuangan.hutang.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Buat Faktur Pembelian</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 2. KPI METRIC CARDS (4 KOLOM) --}}
    <div class="erp-metrics-grid erp-metrics-grid--4">
        <div class="erp-metric-card">
            <div class="erp-metric-header">
                <div class="erp-metric-title">
                    <svg class="erp-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>TOTAL HUTANG AKTIF</span>
                </div>
                <span class="erp-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="erp-metric-value">
                Rp {{ number_format(round($metrics['total_hutang_aktif'] ?? 0), 0, ',', '.') }}
            </div>
            <div class="erp-metric-footer">
                <span class="dot dot-sky" aria-hidden="true"></span>
                <span>{{ $metrics['count_belum_lunas'] ?? 0 }} faktur belum lunas</span>
            </div>
        </div>

        <div class="erp-metric-card {{ ($metrics['count_jatuh_tempo'] ?? 0) > 0 ? 'erp-metric-card--alert' : '' }}">
            <div class="erp-metric-header">
                <div class="erp-metric-title">
                    <svg class="erp-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>LEWAT JATUH TEMPO</span>
                </div>
                <span class="erp-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="erp-metric-value {{ ($metrics['count_jatuh_tempo'] ?? 0) > 0 ? 'erp-metric-value--danger' : '' }}">
                Rp {{ number_format(round($metrics['total_jatuh_tempo'] ?? 0), 0, ',', '.') }}
            </div>
            <div class="erp-metric-footer {{ ($metrics['count_jatuh_tempo'] ?? 0) > 0 ? 'erp-metric-footer--danger' : '' }}">
                <span class="dot dot-rose" aria-hidden="true"></span>
                <span>{{ $metrics['count_jatuh_tempo'] ?? 0 }} faktur melewati batas tempo</span>
            </div>
        </div>

        <div class="erp-metric-card">
            <div class="erp-metric-header">
                <div class="erp-metric-title">
                    <svg class="erp-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>TERBAYAR BULAN INI</span>
                </div>
                <span class="erp-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="erp-metric-value erp-metric-value--emerald">
                Rp {{ number_format(round($metrics['total_bayar_bulan_ini'] ?? 0), 0, ',', '.') }}
            </div>
            <div class="erp-metric-footer">
                <span class="dot dot-emerald" aria-hidden="true"></span>
                <span>Realisasi pembayaran periode {{ date('F Y') }}</span>
            </div>
        </div>

        <div class="erp-metric-card">
            <div class="erp-metric-header">
                <div class="erp-metric-title">
                    <svg class="erp-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>KAS &amp; BANK TERSEDIA</span>
                </div>
                <span class="erp-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="erp-metric-value">
                Rp {{ number_format(round($kasBanks->sum('saldo_berjalan')), 0, ',', '.') }}
            </div>
            <div class="erp-metric-footer">
                <span class="dot dot-slate" aria-hidden="true"></span>
                <span>{{ count($kasBanks) }} rekening aktif operasional</span>
            </div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD (SMART DEFAULT TAB) --}}
    <div class="erp-main-card">
        <div class="erp-mode-header">
            <div class="erp-mode-tabs" id="hutangModeTabs" role="tablist" aria-label="Mode tampilan faktur pembelian">
                <button type="button"
                        id="tabHutangQueue"
                        class="erp-mode-tab {{ $defaultTab === 'antrean' ? 'is-active' : '' }}"
                        data-tab="antrean"
                        role="tab"
                        aria-selected="{{ $defaultTab === 'antrean' ? 'true' : 'false' }}"
                        aria-controls="hutangQueuePane">
                    <span>Perlu Dibuat Faktur</span>
                    <span class="erp-mode-badge {{ $unbilledCount > 0 ? 'erp-mode-badge--dark' : 'erp-mode-badge--zero' }}">
                        {{ $unbilledCount }}
                    </span>
                </button>
                <button type="button"
                        id="tabHutangFaktur"
                        class="erp-mode-tab {{ $defaultTab === 'faktur' ? 'is-active' : '' }}"
                        data-tab="faktur"
                        role="tab"
                        aria-selected="{{ $defaultTab === 'faktur' ? 'true' : 'false' }}"
                        aria-controls="hutangFakturPane">
                    <span>Daftar Faktur</span>
                    <span class="erp-mode-badge erp-mode-badge--neutral" id="hutangModeFakturCount">
                        {{ $hutangList->total() }}
                    </span>
                </button>
            </div>
            <div class="erp-mode-actions">
                <a href="{{ route('keuangan.hutang.export', request()->query()) }}"
                   id="btnExportHutangCsv"
                   class="btn-pill-outline btn-pill-sm"
                   title="Export daftar faktur ke CSV (Excel)">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Export Excel (CSV)</span>
                </a>
                <button type="button"
                        onclick="window.print()"
                        class="btn-pill-outline btn-pill-sm"
                        title="Cetak daftar faktur">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak</span>
                </button>
            </div>
        </div>

        <div id="hutangQueuePane"
             class="erp-mode-pane {{ $defaultTab === 'antrean' ? 'is-active' : '' }}"
             role="tabpanel"
             aria-labelledby="tabHutangQueue"
             @if($defaultTab !== 'antrean') hidden @endif>
            @include('keuangan.hutang.partials.unbilled-grn-queue')
        </div>

        <div id="hutangFakturPane"
             class="erp-mode-pane {{ $defaultTab === 'faktur' ? 'is-active' : '' }}"
             role="tabpanel"
             aria-labelledby="tabHutangFaktur"
             @if($defaultTab !== 'faktur') hidden @endif>
            @if (!empty($agingSummary['buckets']))
                <div class="ap-aging-strip" id="apAgingSummaryBar" aria-label="Ringkasan Umur Hutang (AP Aging)">
                    <div class="ap-aging-head">
                        <span class="ap-aging-title">Umur Hutang (AP Aging)</span>
                        <span class="ap-aging-total">
                            Total Aktif: <strong>Rp {{ number_format(round($agingSummary['total_all'] ?? 0), 0, ',', '.') }}</strong> ({{ $agingSummary['count_all'] ?? 0 }} faktur)
                        </span>
                    </div>
                    <div class="ap-aging-grid">
                        @foreach ($agingSummary['buckets'] as $bKey => $bucket)
                            <div class="ap-aging-cell {{ $bKey !== 'belum_jatuh_tempo' && ($bucket['total'] ?? 0) > 0 ? 'ap-aging-cell--overdue' : '' }}">
                                <span class="ap-aging-label">{{ $bucket['label'] }}</span>
                                <strong class="ap-aging-val">Rp {{ number_format(round($bucket['total'] ?? 0), 0, ',', '.') }}</strong>
                                <span class="ap-aging-count">{{ $bucket['count'] ?? 0 }} faktur</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="erp-control-bar">
            <div class="erp-status-pills" id="hutangStatusTabs" role="tablist" aria-label="Filter status faktur pembelian">
                <a href="{{ route('keuangan.hutang.index') }}"
                   class="erp-pill-tab {{ $isTabAll ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $isTabAll ? 'true' : 'false' }}">
                    <span>Semua</span>
                    <span class="badge-count">{{ ($countDraft ?? 0) + ($countPosted ?? 0) }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['status_cd' => 'DRAFT', 'status_pembayaran' => null, 'page' => 1]) }}"
                   class="erp-pill-tab {{ $activeStatusCd === 'DRAFT' ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $activeStatusCd === 'DRAFT' ? 'true' : 'false' }}">
                    <span>Menunggu Verifikasi</span>
                    <span class="badge-count">{{ $countDraft ?? 0 }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['status_cd' => 'POSTED', 'status_pembayaran' => null, 'page' => 1]) }}"
                   class="erp-pill-tab {{ $activeStatusCd === 'POSTED' ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $activeStatusCd === 'POSTED' ? 'true' : 'false' }}">
                    <span>Terverifikasi</span>
                    <span class="badge-count">{{ $countPosted ?? 0 }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['status_cd' => null, 'status_pembayaran' => 'JATUH_TEMPO', 'page' => 1]) }}"
                   class="erp-pill-tab {{ $activeStatusPay === 'JATUH_TEMPO' ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $activeStatusPay === 'JATUH_TEMPO' ? 'true' : 'false' }}">
                    <span>Jatuh Tempo</span>
                    <span class="badge-count">{{ $metrics['count_jatuh_tempo'] ?? 0 }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['status_cd' => null, 'status_pembayaran' => 'LUNAS', 'page' => 1]) }}"
                   class="erp-pill-tab {{ $activeStatusPay === 'LUNAS' ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $activeStatusPay === 'LUNAS' ? 'true' : 'false' }}">
                    <span>Lunas</span>
                </a>
            </div>

            <form method="GET" action="{{ route('keuangan.hutang.index') }}" id="hutangFilterForm" class="erp-filter-form">
                <input type="hidden" name="status_cd" id="filterStatusCd" value="{{ $activeStatusCd }}">

                <div class="erp-search-wrap">
                    <svg class="erp-search-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <label for="filterSearchHutang" class="sr-only">Cari nomor faktur, PO, dokumen, atau supplier</label>
                    <input type="text"
                           id="filterSearchHutang"
                           name="search"
                           class="erp-search-input"
                           placeholder="Cari Faktur, PO, INV, SJ, Pajak, Supplier..."
                           value="{{ $filters['search'] ?? '' }}">
                </div>

                <input type="date"
                       name="tgl_dari"
                       class="erp-date-input"
                       title="Dari Tanggal Faktur"
                       aria-label="Dari Tanggal Faktur"
                       value="{{ $filters['tgl_dari'] ?? '' }}">

                <input type="date"
                       name="tgl_sampai"
                       class="erp-date-input"
                       title="Sampai Tanggal Faktur"
                       aria-label="Sampai Tanggal Faktur"
                       value="{{ $filters['tgl_sampai'] ?? '' }}">

                <select name="status_pajak" aria-label="Filter status faktur pajak" class="erp-select-input">
                    <option value="">Semua Pajak</option>
                    <option value="ADA" {{ $activeStatusPajak === 'ADA' ? 'selected' : '' }}>Ada Faktur Pajak</option>
                    <option value="BELUM" {{ $activeStatusPajak === 'BELUM' ? 'selected' : '' }}>Belum Ada Pajak</option>
                </select>

                <select name="status_pembayaran" aria-label="Filter status pembayaran" class="erp-select-input">
                    <option value="">Semua Pembayaran</option>
                    <option value="BELUM_LUNAS" {{ $activeStatusPay === 'BELUM_LUNAS' ? 'selected' : '' }}>Belum Lunas</option>
                    <option value="SEBAGIAN" {{ $activeStatusPay === 'SEBAGIAN' ? 'selected' : '' }}>Cicilan / Parsial</option>
                    <option value="LUNAS" {{ $activeStatusPay === 'LUNAS' ? 'selected' : '' }}>Lunas</option>
                    <option value="JATUH_TEMPO" {{ $activeStatusPay === 'JATUH_TEMPO' ? 'selected' : '' }}>Lewat Jatuh Tempo</option>
                </select>

                <select name="gudang_id" aria-label="Filter gudang atau pabrik" class="erp-select-input">
                    <option value="">Semua Gudang / Pabrik</option>
                    @foreach (($gudangList ?? collect()) as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ (string) $activeGudangId === (string) $gdg->gudang_id ? 'selected' : '' }}>
                            {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                        </option>
                    @endforeach
                </select>

                <select name="supplier_id" aria-label="Filter supplier" class="erp-select-input">
                    <option value="">Semua Supplier</option>
                    @foreach ($suppliers as $supp)
                        <option value="{{ $supp->supplier_id }}" {{ ($filters['supplier_id'] ?? '') == $supp->supplier_id ? 'selected' : '' }}>
                            {{ $supp->supplier_nm }}
                        </option>
                    @endforeach
                </select>

                <select name="tipe_hutang" aria-label="Filter tipe faktur" class="erp-select-input">
                    <option value="">Semua Tipe</option>
                    <option value="PEMBELIAN_GRN" {{ ($filters['tipe_hutang'] ?? '') === 'PEMBELIAN_GRN' ? 'selected' : '' }}>Pembelian Bahan</option>
                    <option value="GAS_UTILITAS" {{ ($filters['tipe_hutang'] ?? '') === 'GAS_UTILITAS' ? 'selected' : '' }}>Gas Utilitas</option>
                    <option value="OPERASIONAL_UMUM" {{ ($filters['tipe_hutang'] ?? '') === 'OPERASIONAL_UMUM' ? 'selected' : '' }}>Operasional</option>
                </select>

                <a href="{{ route('keuangan.hutang.index') }}"
                   class="btn-erp-reset"
                   style="{{ $hasActiveFilter ? '' : 'display: none;' }}">Reset</a>

                <div class="erp-total-badge">
                    Total: <strong id="hutangTotalDocCount">{{ $hutangList->total() }}</strong> dokumen
                </div>
            </form>
        </div>

        <div id="hutangTableSection">
            @include('keuangan.hutang.partials.table-list')
        </div>
        </div>
    </div>
</div>

{{-- MODAL PEMBATALAN TAGIHAN & BAYAR CEPAT --}}
@include('keuangan.hutang.partials.modal-delete-hutang')
@include('keuangan.hutang.partials.modal-quick-pay')
@include('akuntansi.jurnal.partials.modal-detail-jurnal')

@endsection

@push('scripts')
<script>
    window.appConfig = {
        baseUrl: @json(url(''))
    };
</script>
<script src="{{ asset('js/keuangan/hutang/hutang-index.js') }}?v={{ file_exists(public_path('js/keuangan/hutang/hutang-index.js')) ? filemtime(public_path('js/keuangan/hutang/hutang-index.js')) : time() }}"></script>
@endpush

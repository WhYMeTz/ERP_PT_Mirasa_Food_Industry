@extends('layouts.app')

@section('title', 'Terima Pembayaran Customer (BKM AR) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/bayar_piutang/bayar-piutang-index.css') }}?v={{ file_exists(public_path('css/keuangan/bayar_piutang/bayar-piutang-index.css')) ? filemtime(public_path('css/keuangan/bayar_piutang/bayar-piutang-index.css')) : time() }}">
@endpush

@section('content')
<div class="ar-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="ar-top-header">
        <div>
            <div class="ar-header-kicker">KAS &amp; PERBANKAN PENJUALAN</div>
            <h1 class="ar-header-title">Terima Pembayaran Customer</h1>
            <p class="ar-header-subtitle">
                Pelunasan faktur penjualan toko &amp; distributor dan monitoring arus kas piutang usaha (BKM AR).
            </p>
        </div>

        <div class="ar-header-actions">
            @if (Auth::user()->canCreateBayarPiutang())
                <a href="{{ route('keuangan.bayar_piutang.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Terima Pembayaran Baru</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 2. METRICS CARDS (4 KOLOM) --}}
    <div class="ar-metrics-grid">
        <div class="ar-metric-card">
            <div class="ar-metric-top">
                <div class="ar-metric-header-left">
                    <span class="ar-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </span>
                    <span class="ar-metric-label">Total Transaksi BKM</span>
                </div>
                <span class="ar-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="ar-metric-value">{{ number_format($countBkm) }}</div>
            <div class="ar-metric-footer">
                {{ number_format($countLunas) }} pelunasan faktur penuh
            </div>
        </div>

        <div class="ar-metric-card">
            <div class="ar-metric-top">
                <div class="ar-metric-header-left">
                    <span class="ar-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span class="ar-metric-label">Cicilan / Sebagian</span>
                </div>
                <span class="ar-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="ar-metric-value">{{ number_format($countSebagian) }}</div>
            <div class="ar-metric-footer">
                Faktur dengan saldo bertahap
            </div>
        </div>

        <div class="ar-metric-card">
            <div class="ar-metric-top">
                <div class="ar-metric-header-left">
                    <span class="ar-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                    <span class="ar-metric-label">Total Kas Diterima</span>
                </div>
                <span class="ar-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="ar-metric-value">Rp {{ number_format($totalDiterima, 0, ',', '.') }}</div>
            <div class="ar-metric-footer">
                Dari {{ $kasBanks->count() }} rekening kas/bank
            </div>
        </div>

        <div class="ar-metric-card">
            <div class="ar-metric-top">
                <div class="ar-metric-header-left">
                    <span class="ar-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                    <span class="ar-metric-label">Customer Aktif</span>
                </div>
                <span class="ar-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="ar-metric-value">{{ number_format($countCustomerAktif) }}</div>
            <div class="ar-metric-footer">
                Sisa tagihan: Rp {{ number_format($totalSisaPiutang, 0, ',', '.') }}
            </div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD (2 TAB UTAMA) --}}
    <div class="ar-main-card">
        <div class="erp-mode-header">
            <div class="erp-mode-tabs" id="piutangModeTabs" role="tablist" aria-label="Mode tampilan pembayaran piutang">
                <button type="button"
                        id="tabPiutangOpen"
                        class="erp-mode-tab {{ $activeMainTab === 'open' ? 'is-active' : '' }}"
                        data-tab="open"
                        role="tab"
                        aria-selected="{{ $activeMainTab === 'open' ? 'true' : 'false' }}"
                        aria-controls="piutangOpenPane">
                    <span>Tagihan Piutang Terbuka</span>
                    <span class="erp-mode-badge {{ $openPiutangList->total() > 0 ? 'erp-mode-badge--dark' : 'erp-mode-badge--zero' }}">
                        {{ $openPiutangList->total() }}
                    </span>
                </button>
                <button type="button"
                        id="tabPiutangRiwayat"
                        class="erp-mode-tab {{ $activeMainTab === 'riwayat' ? 'is-active' : '' }}"
                        data-tab="riwayat"
                        role="tab"
                        aria-selected="{{ $activeMainTab === 'riwayat' ? 'true' : 'false' }}"
                        aria-controls="piutangRiwayatPane">
                    <span>Riwayat Pembayaran (BKM)</span>
                    <span class="erp-mode-badge erp-mode-badge--neutral">
                        {{ $bayarList->total() }}
                    </span>
                </button>
            </div>

            <div class="erp-mode-actions">
                <a href="{{ route('keuangan.bayar_piutang.export_csv', request()->query()) }}"
                   id="btnExportBayarPiutangCsv"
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
                        title="Cetak daftar pembayaran piutang">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak</span>
                </button>
            </div>
        </div>

        {{-- TAB 1: TAGIHAN PIUTANG TERBUKA --}}
        <div id="piutangOpenPane"
             class="erp-mode-pane {{ $activeMainTab === 'open' ? 'is-active' : '' }}"
             role="tabpanel"
             aria-labelledby="tabPiutangOpen"
             @if($activeMainTab !== 'open') hidden @endif>
            @include('keuangan.bayar_piutang.partials.open-piutang-queue')
        </div>

        {{-- TAB 2: RIWAYAT PEMBAYARAN (BKM) --}}
        <div id="piutangRiwayatPane"
             class="erp-mode-pane {{ $activeMainTab === 'riwayat' ? 'is-active' : '' }}"
             role="tabpanel"
             aria-labelledby="tabPiutangRiwayat"
             @if($activeMainTab !== 'riwayat') hidden @endif>

            {{-- AR Aging Strip --}}
            @if (!empty($arAging['buckets']))
                <div class="ar-aging-strip" id="arAgingSummaryBar" aria-label="Ringkasan Umur Piutang (AR Aging)">
                    <div class="ar-aging-head">
                        <span class="ar-aging-title">Umur Piutang (AR Aging)</span>
                        <span class="ar-aging-total">
                            Total Terbuka: <strong>Rp {{ number_format(round($arAging['total_all'] ?? 0), 0, ',', '.') }}</strong> ({{ $arAging['count_all'] ?? 0 }} faktur)
                        </span>
                    </div>
                    <div class="ar-aging-grid">
                        @foreach ($arAging['buckets'] as $bKey => $bucket)
                            <div class="ar-aging-cell {{ $bKey !== 'belum_jatuh_tempo' && ($bucket['total'] ?? 0) > 0 ? 'ar-aging-cell--overdue' : '' }}">
                                <span class="ar-aging-label">{{ $bucket['label'] }}</span>
                                <strong class="ar-aging-val">Rp {{ number_format(round($bucket['total'] ?? 0), 0, ',', '.') }}</strong>
                                <span class="ar-aging-count">{{ $bucket['count'] ?? 0 }} faktur</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Controls Bar --}}
            <div class="ar-control-bar">
                <div class="ar-tabs-row">
                    <div class="ar-status-pills">
                        <a href="javascript:void(0)" onclick="switchStatusFilter('')"
                           class="ar-status-tab {{ empty($filters['status_cd']) ? 'active' : '' }}">
                            <span>Semua</span>
                            <span class="badge-count">{{ $countBkm }}</span>
                        </a>
                        <a href="javascript:void(0)" onclick="switchStatusFilter('LUNAS')"
                           class="ar-status-tab {{ ($filters['status_cd'] ?? '') === 'LUNAS' ? 'active' : '' }}">
                            <span>Lunas Penuh</span>
                            <span class="badge-count">{{ $countLunas }}</span>
                        </a>
                        <a href="javascript:void(0)" onclick="switchStatusFilter('SEBAGIAN')"
                           class="ar-status-tab {{ ($filters['status_cd'] ?? '') === 'SEBAGIAN' ? 'active' : '' }}">
                            <span>Cicilan / Sebagian</span>
                            <span class="badge-count">{{ $countSebagian }}</span>
                        </a>
                        <a href="javascript:void(0)" onclick="switchStatusFilter('VOID')"
                           class="ar-status-tab {{ ($filters['status_cd'] ?? '') === 'VOID' ? 'active' : '' }}">
                            <span>Dibatalkan</span>
                            <span class="badge-count">{{ $countVoid }}</span>
                        </a>
                    </div>
                </div>

                <form id="formBayarPiutangFilter" action="{{ route('keuangan.bayar_piutang.index') }}" method="GET" class="ar-filter-form">
                    <input type="hidden" name="tab" value="riwayat">
                    <input type="hidden" id="inputFilterStatusCd" name="status_cd" value="{{ $filters['status_cd'] ?? '' }}">
                    <input type="hidden" id="inputFilterPerPage" name="per_page" value="{{ $perPage }}">

                    <div class="ar-search-wrapper">
                        <span class="ar-search-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input type="text"
                               name="search"
                               value="{{ $filters['search'] ?? '' }}"
                               placeholder="Cari no BKM, referensi bank, customer..."
                               class="ar-search-input">
                    </div>

                    <select name="customer_id" class="ar-select-input" onchange="this.form.submit()">
                        <option value="">Semua Customer</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->customer_id }}" {{ ($filters['customer_id'] ?? '') == $c->customer_id ? 'selected' : '' }}>
                                {{ $c->customer_nm }}
                            </option>
                        @endforeach
                    </select>

                    <select name="kas_bank_id" class="ar-select-input" onchange="this.form.submit()">
                        <option value="">Semua Rekening Kas/Bank</option>
                        @foreach ($kasBanks as $kb)
                            <option value="{{ $kb->kas_bank_id }}" {{ ($filters['kas_bank_id'] ?? '') == $kb->kas_bank_id ? 'selected' : '' }}>
                                {{ $kb->nama_akun }}
                            </option>
                        @endforeach
                    </select>

                    <select name="metode_bayar" class="ar-select-input" onchange="this.form.submit()">
                        <option value="">Semua Metode</option>
                        <option value="TRANSFER" {{ ($filters['metode_bayar'] ?? '') === 'TRANSFER' ? 'selected' : '' }}>Transfer Bank</option>
                        <option value="CASH" {{ ($filters['metode_bayar'] ?? '') === 'CASH' ? 'selected' : '' }}>Tunai / Cash</option>
                        <option value="GIRO" {{ ($filters['metode_bayar'] ?? '') === 'GIRO' ? 'selected' : '' }}>Bilyet Giro</option>
                        <option value="LAINNYA" {{ ($filters['metode_bayar'] ?? '') === 'LAINNYA' ? 'selected' : '' }}>Lainnya</option>
                    </select>

                    <input type="date" name="tgl_mulai" value="{{ $filters['tgl_mulai'] ?? '' }}" class="ar-date-input" title="Tanggal Mulai">
                    <input type="date" name="tgl_selesai" value="{{ $filters['tgl_selesai'] ?? '' }}" class="ar-date-input" title="Tanggal Selesai">

                    @if (!empty(array_filter($filters)))
                        <a href="{{ route('keuangan.bayar_piutang.index', ['tab' => 'riwayat']) }}" class="btn-filter-reset">Reset</a>
                    @endif
                </form>
            </div>

            {{-- Table & Custom Pagination --}}
            @include('keuangan.bayar_piutang.partials.table-list')
        </div>
    </div>
</div>

{{-- Include Modal Konfirmasi VOID --}}
@include('keuangan.bayar_piutang.partials.modal-void')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            baseUrl: '{{ url('') }}'
        };
    </script>
    <script src="{{ asset('js/keuangan/bayar_piutang/bayar-piutang-index.js') }}?v={{ file_exists(public_path('js/keuangan/bayar_piutang/bayar-piutang-index.js')) ? filemtime(public_path('js/keuangan/bayar_piutang/bayar-piutang-index.js')) : time() }}"></script>
@endpush

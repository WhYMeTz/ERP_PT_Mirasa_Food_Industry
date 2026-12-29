@extends('layouts.app')

@php
    $isPenjualanTab = $activeTab === 'penjualan';
    $pageTitleTab = $isPenjualanTab
        ? 'Verifikasi Jurnal Penjualan'
        : 'Verifikasi Jurnal Pembelian';

    $hasActiveFilters = !empty($filters['search'])
        || !empty($filters['start_date'])
        || !empty($filters['end_date']);

    $pendingPembelianCount = (int) ($summaryMetricsPembelian['total_dokumen'] ?? 0);
    $pendingPenjualanCount = (int) ($summaryMetricsPenjualan['total_dokumen'] ?? 0);
@endphp

@section('title', $pageTitleTab . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/akuntansi/verifikasi_jurnal/verifikasi-jurnal.css') }}?v={{ filemtime(public_path('css/akuntansi/verifikasi_jurnal/verifikasi-jurnal.css')) }}">
@endpush

@section('content')
<div class="vj-page-wrapper">
    {{-- 1. TOP HEADER SECTION (PO PEMBELIAN STANDARD) --}}
    <div class="vj-top-header">
        <div class="vj-header-left">
            <div class="vj-header-kicker">Akuntansi &amp; Pembukuan</div>
            <div class="vj-title-row">
                <h1 class="vj-header-title">Verifikasi Jurnal</h1>
                @if ($isPenjualanTab)
                    @if ($pendingPenjualanCount > 0)
                        <span class="vj-pending-pill">
                            <span class="vj-status-dot-solid" aria-hidden="true"></span>
                            {{ number_format($pendingPenjualanCount, 0, ',', '.') }} Menunggu Verifikasi
                        </span>
                    @else
                        <span class="vj-badge-live">Semua Faktur Penjualan Telah Dijurnal</span>
                    @endif
                @elseif ($pendingPembelianCount > 0)
                    <span class="vj-pending-pill">
                        <span class="vj-status-dot-solid" aria-hidden="true"></span>
                        {{ number_format($pendingPembelianCount, 0, ',', '.') }} Menunggu Verifikasi
                    </span>
                @else
                    <span class="vj-badge-live">Semua Faktur Pembelian Telah Dijurnal</span>
                @endif
            </div>
            <p class="vj-header-subtitle">
                Verifikasi dan posting jurnal umum untuk Faktur Pembelian dan Faktur Penjualan. Transaksi BKK Operasional dan BKM Kasir kini menerbitkan jurnal otomatis saat disimpan.
            </p>
        </div>

        <div class="vj-header-actions">
            <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => $activeTab]) }}" class="vj-btn-pill-outline" title="Segarkan Antrean">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Segarkan</span>
            </a>

            @if (Auth::user()->canAccessJurnal())
                <a href="{{ route('keuangan.jurnal.index') }}" class="vj-btn-pill-outline" title="Buka Jurnal Umum">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Jurnal Umum</span>
                </a>
            @endif

            @if (Auth::user()->canAccessJurnal() || Auth::user()->canAccessCoa() || Auth::user()->canAccessLaporanKeuangan())
                <a href="{{ route('keuangan.buku_besar.index') }}" class="vj-btn-pill-outline" title="Buka Buku Besar">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span>Buku Besar</span>
                </a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="vj-flash-alert vj-flash-success" role="status">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="vj-flash-alert vj-flash-error" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- 2. METRICS CARDS (3 KOLOM VERTIKAL MINIMALIS - PO PEMBELIAN STANDARD) --}}
    @if (!$isPenjualanTab)
        <section class="vj-metrics-grid" aria-label="Ringkasan Antrean Faktur Pembelian">
            <div class="vj-metric-card">
                <div class="vj-metric-top">
                    <div class="vj-metric-header-left">
                        <span class="vj-metric-icon" aria-hidden="true">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </span>
                        <span class="vj-metric-label">Antrean Verifikasi</span>
                    </div>
                    <span class="vj-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
                </div>
                <div class="vj-metric-value">{{ number_format($pendingPembelianCount, 0, ',', '.') }} Dokumen</div>
                <div class="vj-metric-footer">Faktur Pembelian DRAFT belum terposting</div>
            </div>

            <div class="vj-metric-card">
                <div class="vj-metric-top">
                    <div class="vj-metric-header-left">
                        <span class="vj-metric-icon" aria-hidden="true">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                            </svg>
                        </span>
                        <span class="vj-metric-label">Total Nilai Faktur Pembelian</span>
                    </div>
                    <span class="vj-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
                </div>
                <div class="vj-metric-value">Rp {{ number_format($summaryMetricsPembelian['total_nominal'] ?? 0, 0, ',', '.') }}</div>
                <div class="vj-metric-footer">Akumulasi tagihan supplier menunggu verifikasi</div>
            </div>

            <div class="vj-metric-card">
                <div class="vj-metric-top">
                    <div class="vj-metric-header-left">
                        <span class="vj-metric-icon" aria-hidden="true">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </span>
                        <span class="vj-metric-label">Supplier Terlibat</span>
                    </div>
                    <span class="vj-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
                </div>
                <div class="vj-metric-value">{{ number_format($summaryMetricsPembelian['total_supplier'] ?? 0, 0, ',', '.') }} Supplier</div>
                <div class="vj-metric-footer">Rekanan pemasok pada antrean faktur pembelian</div>
            </div>
        </section>
    @else
        <section class="vj-metrics-grid" aria-label="Ringkasan Antrean Faktur Penjualan">
            <div class="vj-metric-card">
                <div class="vj-metric-top">
                    <div class="vj-metric-header-left">
                        <span class="vj-metric-icon" aria-hidden="true">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </span>
                        <span class="vj-metric-label">Antrean Verifikasi</span>
                    </div>
                    <span class="vj-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
                </div>
                <div class="vj-metric-value">{{ number_format($pendingPenjualanCount, 0, ',', '.') }} Dokumen</div>
                <div class="vj-metric-footer">Faktur Penjualan belum terposting ke jurnal</div>
            </div>

            <div class="vj-metric-card">
                <div class="vj-metric-top">
                    <div class="vj-metric-header-left">
                        <span class="vj-metric-icon" aria-hidden="true">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </span>
                        <span class="vj-metric-label">Total Nilai Faktur Penjualan</span>
                    </div>
                    <span class="vj-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
                </div>
                <div class="vj-metric-value">Rp {{ number_format($summaryMetricsPenjualan['total_nominal'] ?? 0, 0, ',', '.') }}</div>
                <div class="vj-metric-footer">Akumulasi piutang penjualan menunggu verifikasi</div>
            </div>

            <div class="vj-metric-card">
                <div class="vj-metric-top">
                    <div class="vj-metric-header-left">
                        <span class="vj-metric-icon" aria-hidden="true">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <span class="vj-metric-label">Customer Terlibat</span>
                    </div>
                    <span class="vj-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
                </div>
                <div class="vj-metric-value">{{ number_format($summaryMetricsPenjualan['total_customer'] ?? 0, 0, ',', '.') }} Customer</div>
                <div class="vj-metric-footer">Pelanggan pada antrean faktur penjualan</div>
            </div>
        </section>
    @endif

    {{-- 3. MAIN DATA CARD TERPADU --}}
    @php
        $activePaginator = $isPenjualanTab ? $fakturPenjualanList : $fakturList;
    @endphp
    <div class="vj-main-card">
        {{-- Control Bar: Tabs + Filter Form --}}
        <div class="vj-control-bar">
            <div class="vj-tabs-row">
                <nav class="vj-status-pills" aria-label="Kategori Verifikasi Jurnal">
                    <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'pembelian']) }}"
                       class="vj-status-tab {{ !$isPenjualanTab ? 'active' : '' }}"
                       aria-current="{{ !$isPenjualanTab ? 'page' : 'false' }}">
                        <span>Faktur Pembelian</span>
                        <span class="badge-count">{{ number_format($pendingPembelianCount, 0, ',', '.') }}</span>
                    </a>

                    <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'penjualan']) }}"
                       class="vj-status-tab {{ $isPenjualanTab ? 'active' : '' }}"
                       aria-current="{{ $isPenjualanTab ? 'page' : 'false' }}">
                        <span>Faktur Penjualan</span>
                        <span class="badge-count">{{ number_format($pendingPenjualanCount, 0, ',', '.') }}</span>
                    </a>
                </nav>

                <div class="vj-view-controls">
                    <span id="vjLiveLoadingText" class="vj-live-loading is-hidden" aria-live="polite">Memuat data...</span>
                    <div class="vj-total-badge">
                        Total Antrean: <strong id="vjTotalBadgeCount">{{ number_format($activePaginator->total(), 0, ',', '.') }}</strong> dokumen
                    </div>
                </div>
            </div>

            <form method="GET" action="{{ route('keuangan.verifikasi_jurnal.index') }}" id="vjFilterForm" class="vj-filter-form">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="hidden" name="per_page" value="{{ $perPage }}">

                <div class="vj-search-wrapper">
                    <span class="vj-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text"
                           id="filterSearch"
                           name="search"
                           value="{{ $filters['search'] }}"
                           placeholder="{{ $isPenjualanTab ? 'Cari No. Faktur, Customer, No. SO, Surat Jalan...' : 'Cari No. Faktur, Supplier, No. PO, Surat Jalan...' }}"
                           aria-label="{{ $isPenjualanTab ? 'Cari No. Faktur, Customer, No. SO, atau Surat Jalan' : 'Cari No. Faktur, Supplier, No. PO, atau Surat Jalan' }}"
                           class="vj-search-input">
                </div>

                <div class="vj-date-range-group">
                    <input type="date"
                           id="filterStartDate"
                           name="start_date"
                           value="{{ $filters['start_date'] }}"
                           title="Tanggal Mulai"
                           aria-label="Tanggal Mulai"
                           class="vj-date-input">
                    <span class="vj-date-sep">s/d</span>
                    <input type="date"
                           id="filterEndDate"
                           name="end_date"
                           value="{{ $filters['end_date'] }}"
                           title="Tanggal Selesai"
                           aria-label="Tanggal Selesai"
                           class="vj-date-input">
                </div>

                <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => $activeTab]) }}"
                   id="vjResetFilterBtn"
                   class="btn-vj-reset {{ $hasActiveFilters ? '' : 'is-hidden' }}"
                   title="Hapus Filter">
                    Reset
                </a>
            </form>
        </div>

        <div id="vjLiveFilterError" class="vj-live-error is-hidden" role="alert">
            <span id="vjLiveFilterErrorText">Gagal memuat data verifikasi jurnal.</span>
            <button type="button" id="vjLiveFilterRetry" class="btn-vj-retry">Coba Lagi</button>
        </div>

        <div id="vjTableWrapper" class="vj-table-region">
            @include('akuntansi.verifikasi_jurnal.partials.table-content')
        </div>
    </div>
</div>

<div id="vjToastContainer" class="vj-toast-container" aria-live="polite"></div>

@include('akuntansi.verifikasi_jurnal.partials.modal-preview-faktur')
@include('akuntansi.verifikasi_jurnal.partials.modal-confirm-batch-faktur')
@include('akuntansi.verifikasi_jurnal.partials.modal-preview-penjualan')
@include('akuntansi.verifikasi_jurnal.partials.modal-confirm-batch-penjualan')
@endsection

@push('scripts')
    <script>
        window.vjConfig = {
            activeTab: @json($activeTab),
            batchFakturUrl: @json(route('keuangan.verifikasi_jurnal.faktur.batch')),
            fakturPreviewBaseUrl: @json(url('keuangan/verifikasi-jurnal/faktur')),
            fakturVerifyBaseUrl: @json(url('keuangan/verifikasi-jurnal/faktur')),
            batchPenjualanUrl: @json(route('keuangan.verifikasi_jurnal.penjualan.batch')),
            penjualanPreviewBaseUrl: @json(url('keuangan/verifikasi-jurnal/penjualan')),
            penjualanVerifyBaseUrl: @json(url('keuangan/verifikasi-jurnal/penjualan')),
            csrfToken: @json(csrf_token()),
            allCoas: {!! json_encode($allCoas->map(fn($c) => ['coa_id' => $c->coa_id, 'kode_akun' => $c->kode_akun, 'nama_akun' => $c->nama_akun, 'kategori_akun' => $c->kategori_akun ?? ''])->values()) !!}
        };
    </script>
    <script src="{{ asset('js/akuntansi/verifikasi_jurnal/verifikasi-jurnal.js') }}?v={{ filemtime(public_path('js/akuntansi/verifikasi_jurnal/verifikasi-jurnal.js')) }}"></script>
@endpush

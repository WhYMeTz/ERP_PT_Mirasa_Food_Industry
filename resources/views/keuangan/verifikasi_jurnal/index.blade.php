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
    <link rel="stylesheet" href="{{ asset('css/keuangan/verifikasi_jurnal/verifikasi-jurnal.css') }}?v={{ filemtime(public_path('css/keuangan/verifikasi_jurnal/verifikasi-jurnal.css')) }}">
@endpush

@section('content')
<div class="vj-page-wrapper">
    <div class="vj-header-banner">
        <div class="vj-header-left">
            <span class="vj-kicker">AKUNTANSI &amp; PEMBUKUAN</span>
            <div class="vj-title-row">
                <h1 class="vj-title">Verifikasi Jurnal</h1>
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
            <p class="vj-subtitle">
                Verifikasi dan posting jurnal umum untuk Faktur Pembelian dan Faktur Penjualan. Transaksi BKK Operasional dan BKM Kasir kini menerbitkan jurnal otomatis saat disimpan.
            </p>
        </div>

        <div class="vj-header-actions">
            <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => $activeTab]) }}" class="vj-btn vj-btn-secondary" title="Segarkan Antrean">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Segarkan</span>
            </a>

            @if (Auth::user()->canAccessJurnal())
                <a href="{{ route('keuangan.jurnal.index') }}" class="vj-btn vj-btn-secondary" title="Buka Jurnal Umum">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Jurnal Umum</span>
                </a>
            @endif

            @if (Auth::user()->canAccessJurnal() || Auth::user()->canAccessCoa() || Auth::user()->canAccessLaporanKeuangan())
                <a href="{{ route('keuangan.buku_besar.index') }}" class="vj-btn vj-btn-secondary" title="Buka Buku Besar">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span>Buku Besar</span>
                </a>
            @endif

            @if ($isPenjualanTab)
                @if (Auth::user()->canAccessFaktur())
                    <a href="{{ route('penjualan.faktur.index') }}" class="vj-btn vj-btn-secondary" title="Daftar Faktur Penjualan">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Daftar Faktur Penjualan</span>
                    </a>
                @endif
            @else
                @if (Auth::user()->canAccessHutang())
                    <a href="{{ route('keuangan.hutang.index') }}" class="vj-btn vj-btn-secondary" title="Daftar Faktur Pembelian">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                        <span>Daftar Faktur Pembelian</span>
                    </a>
                @endif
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

    <div class="vj-segmented-container">
        <nav class="vj-segmented-tabs" aria-label="Kategori Verifikasi Jurnal">
            <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'pembelian']) }}"
               class="vj-segment-btn {{ !$isPenjualanTab ? 'active' : '' }}"
               aria-current="{{ !$isPenjualanTab ? 'page' : 'false' }}">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                </svg>
                <span>Faktur Pembelian</span>
                <span class="vj-tab-badge {{ $pendingPembelianCount > 0 ? 'vj-badge-faktur' : 'vj-badge-zero' }}">
                    {{ number_format($pendingPembelianCount, 0, ',', '.') }}
                </span>
            </a>

            <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'penjualan']) }}"
               class="vj-segment-btn {{ $isPenjualanTab ? 'active' : '' }}"
               aria-current="{{ $isPenjualanTab ? 'page' : 'false' }}">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Faktur Penjualan</span>
                <span class="vj-tab-badge {{ $pendingPenjualanCount > 0 ? 'vj-badge-faktur' : 'vj-badge-zero' }}">
                    {{ number_format($pendingPenjualanCount, 0, ',', '.') }}
                </span>
            </a>
        </nav>
    </div>

    @if (!$isPenjualanTab)
        <section class="vj-metrics-grid" aria-label="Ringkasan Antrean Faktur Pembelian">
            <div class="vj-metric-card">
                <div class="vj-metric-icon" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <div class="vj-metric-info">
                    <span class="vj-metric-label">Antrean Verifikasi</span>
                    <span class="vj-metric-val">
                        {{ number_format($pendingPembelianCount, 0, ',', '.') }} Dokumen
                    </span>
                    <span class="vj-metric-desc">Faktur Pembelian DRAFT belum terposting</span>
                </div>
            </div>

            <div class="vj-metric-card">
                <div class="vj-metric-icon" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                    </svg>
                </div>
                <div class="vj-metric-info">
                    <span class="vj-metric-label">Total Nilai Faktur Pembelian</span>
                    <span class="vj-metric-val">
                        Rp {{ number_format($summaryMetricsPembelian['total_nominal'] ?? 0, 0, ',', '.') }}
                    </span>
                    <span class="vj-metric-desc">Akumulasi tagihan supplier menunggu verifikasi</span>
                </div>
            </div>

            <div class="vj-metric-card">
                <div class="vj-metric-icon" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <div class="vj-metric-info">
                    <span class="vj-metric-label">Supplier Terlibat</span>
                    <span class="vj-metric-val">
                        {{ number_format($summaryMetricsPembelian['total_supplier'] ?? 0, 0, ',', '.') }} Supplier
                    </span>
                    <span class="vj-metric-desc">Rekanan pemasok pada antrean faktur pembelian</span>
                </div>
            </div>
        </section>

        <div class="vj-filter-card">
            <form method="GET" action="{{ route('keuangan.verifikasi_jurnal.index') }}" id="vjFilterForm" class="vj-filter-form">
                <input type="hidden" name="tab" value="pembelian">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <div class="vj-filter-grid">
                    <div class="vj-filter-field vj-filter-search">
                        <label for="filterSearch" class="vj-filter-label">
                            Cari No. Faktur / Supplier / No. PO / Surat Jalan
                        </label>
                        <div class="vj-input-with-icon">
                            <svg class="vj-input-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input type="text"
                                   id="filterSearch"
                                   name="search"
                                   value="{{ $filters['search'] }}"
                                   placeholder="Ketik no. dokumen, faktur supplier, PO..."
                                   class="vj-filter-input">
                        </div>
                    </div>

                    <div class="vj-filter-field vj-field-date">
                        <label for="filterStartDate" class="vj-filter-label">Tgl Mulai</label>
                        <input type="date"
                               id="filterStartDate"
                               name="start_date"
                               value="{{ $filters['start_date'] }}"
                               class="vj-filter-input">
                    </div>

                    <div class="vj-filter-field vj-field-date">
                        <label for="filterEndDate" class="vj-filter-label">Tgl Selesai</label>
                        <input type="date"
                               id="filterEndDate"
                               name="end_date"
                               value="{{ $filters['end_date'] }}"
                               class="vj-filter-input">
                    </div>

                    <div class="vj-filter-actions">
                        <button type="submit" class="vj-btn-filter">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <span>Cari</span>
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'pembelian']) }}" class="vj-btn-reset" title="Hapus Filter">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        @if ($fakturList->count() > 0)
            <div class="vj-batch-toolbar">
                <div class="vj-batch-left">
                    <label class="vj-checkbox-container" title="Pilih seluruh Faktur Pembelian pada halaman ini">
                        <input type="checkbox" id="checkAllFaktur" class="vj-checkbox" onchange="toggleSelectAllFaktur(this)">
                        <span class="vj-checkbox-mark"></span>
                        <span class="vj-checkbox-text">Pilih Semua Faktur</span>
                    </label>
                    <div class="vj-batch-indicators">
                        <span id="selectedCountBadgeFaktur" class="vj-batch-badge">0 Faktur Terpilih</span>
                        <span id="selectedTotalBadgeFaktur" class="vj-batch-total vj-hidden">(Rp 0)</span>
                    </div>
                </div>

                <div class="vj-batch-right">
                    @if (Auth::user()->canCreateJurnal() || Auth::user()->canManageCoa())
                        <button type="button"
                                id="btnBatchVerifyFaktur"
                                class="vj-btn-batch-primary"
                                disabled
                                onclick="openBatchConfirmModalFaktur()">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Posting Jurnal Terpilih</span>
                        </button>
                    @endif
                </div>
            </div>
        @endif

        <div class="vj-table-card">
            @if ($fakturList->count() > 0)
                <div class="vj-table-scroll">
                    <table class="vj-table" id="vjFakturTable">
                        <thead>
                            <tr>
                                <th class="vj-col-doc">No. Dokumen &amp; Tgl</th>
                                <th class="vj-col-supplier">Supplier &amp; No. PO</th>
                                <th class="vj-col-supplier-doc">Dokumen Supplier</th>
                                <th class="text-right vj-col-amount">Total Tagihan</th>
                                <th class="text-center vj-col-act">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($fakturList as $f)
                                @php
                                    $menuFakturId = 'menu-faktur-' . $f->hutang_id;
                                @endphp
                                <tr class="vj-table-row"
                                    data-hutang-id="{{ $f->hutang_id }}"
                                    data-hutang-no="{{ $f->hutang_no }}"
                                    data-nominal="{{ (float) $f->total_tagihan }}">
                                    <td>
                                        <div class="vj-col-bkk">
                                            <div class="vj-bkk-select-wrap">
                                                <label class="vj-checkbox-container" title="Pilih Faktur {{ $f->hutang_no }}">
                                                    <input type="checkbox"
                                                           class="vj-checkbox vj-row-check-faktur"
                                                           value="{{ $f->hutang_id }}"
                                                           aria-label="Pilih Faktur {{ $f->hutang_no }}"
                                                           onchange="onRowCheckboxChangeFaktur()">
                                                    <span class="vj-checkbox-mark"></span>
                                                </label>
                                                <div class="vj-bkk-info">
                                                    <a href="{{ route('keuangan.hutang.show', $f->hutang_id) }}" class="vj-bkk-no" title="Buka detail faktur">
                                                        {{ $f->hutang_no }}
                                                    </a>
                                                    <span class="vj-bkk-date">
                                                        {{ \Carbon\Carbon::parse($f->tgl_tagihan)->format('d M Y') }}
                                                        @if ($f->tgl_jatuh_tempo)
                                                            &bull; Tempo: {{ \Carbon\Carbon::parse($f->tgl_jatuh_tempo)->format('d/m/Y') }}
                                                        @endif
                                                    </span>
                                                </div>
                                            </div>
                                            @if ($f->tipe_hutang === 'GAS_UTILITAS')
                                                <div class="vj-faktur-type-wrap">
                                                    <span class="vj-badge-gas">Tagihan Gas - {{ $f->lokasi_pabrik ?: 'MFI' }}</span>
                                                    @if (!empty($f->periode_bulan))
                                                        <span class="vj-doc-date">Periode {{ $f->periode_bulan }}</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="vj-entity-name">{{ $f->supplier?->supplier_nm ?? 'Operasional Pabrik' }}</div>
                                        <div class="vj-doc-date">
                                            PO: <strong>{{ $f->po_no ?: '-' }}</strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="vj-faktur-doc-stack">
                                            <div class="vj-faktur-doc-item">
                                                <span class="vj-faktur-doc-label">Faktur:</span>
                                                <span>{{ $f->no_faktur_supplier ?: '-' }}</span>
                                            </div>
                                            <div class="vj-faktur-doc-item">
                                                <span class="vj-faktur-doc-label">SJ:</span>
                                                <span>{{ $f->no_surat_jalan_supplier ?: '-' }}</span>
                                            </div>
                                            <div class="vj-faktur-doc-item">
                                                <span class="vj-faktur-doc-label">Pajak Coretax:</span>
                                                <span>{{ $f->no_faktur_pajak ?: '-' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <strong class="vj-amount-cell">Rp {{ number_format(round($f->total_tagihan), 0, ',', '.') }}</strong>
                                    </td>
                                    <td>
                                        <div class="vj-col-actions">
                                            <button type="button"
                                                    class="btn-action-trigger"
                                                    aria-haspopup="true"
                                                    aria-label="Menu aksi {{ $f->hutang_no }}"
                                                    onclick="toggleSmartActionDropdown(this, event, '{{ $menuFakturId }}')">
                                                <span>Aksi</span>
                                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>

                                            <div id="{{ $menuFakturId }}" class="action-dropdown-menu" role="menu">
                                                @if (Auth::user()->canCreateJurnal() || Auth::user()->canManageCoa())
                                                    <button type="button" class="action-dropdown-item" role="menuitem" onclick="openFakturPreviewModal({{ $f->hutang_id }})">
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                        <span>Review &amp; Posting Jurnal</span>
                                                    </button>
                                                @endif

                                                <a href="{{ route('keuangan.hutang.show', $f->hutang_id) }}" class="action-dropdown-item" role="menuitem">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>
                                                    <span>Lihat Detail Faktur</span>
                                                </a>

                                                @if (Auth::user()?->canCreateHutang())
                                                    <a href="{{ route('keuangan.hutang.edit', $f->hutang_id) }}" class="action-dropdown-item" role="menuitem">
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                        <span>Edit Faktur Draft</span>
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('keuangan.verifikasi_jurnal.partials.pagination-modern', ['paginator' => $fakturList, 'perPage' => $perPage])
            @else
                <div class="vj-empty-state">
                    <div class="vj-empty-icon-wrap {{ $hasActiveFilters ? 'vj-empty-icon-neutral' : '' }}" aria-hidden="true">
                        @if ($hasActiveFilters)
                            <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        @else
                            <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        @endif
                    </div>

                    @if ($hasActiveFilters)
                        <h2 class="vj-empty-title">Tidak Ada Faktur Pembelian yang Cocok</h2>
                        <p class="vj-empty-text">
                            Pencarian atau rentang tanggal yang dipilih tidak menemukan Faktur Pembelian DRAFT pada antrean saat ini.
                        </p>
                        <div class="vj-empty-actions">
                            <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'pembelian']) }}" class="vj-btn vj-btn-primary">
                                <span>Reset Filter</span>
                            </a>
                        </div>
                    @else
                        <h2 class="vj-empty-title">Semua Faktur Pembelian Sudah Diverifikasi</h2>
                        <p class="vj-empty-text">
                            Tidak ada antrean Faktur Pembelian berstatus DRAFT yang menunggu verifikasi jurnal umum.
                        </p>
                        <div class="vj-empty-actions">
                            @if (Auth::user()->canAccessHutang())
                                <a href="{{ route('keuangan.hutang.index') }}" class="vj-btn vj-btn-secondary">
                                    <span>Lihat Daftar Faktur Pembelian</span>
                                </a>
                            @endif
                            @if (Auth::user()->canAccessJurnal())
                                <a href="{{ route('keuangan.jurnal.index') }}" class="vj-btn vj-btn-secondary">
                                    <span>Buka Jurnal Umum</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @else
        <section class="vj-metrics-grid" aria-label="Ringkasan Antrean Faktur Penjualan">
            <div class="vj-metric-card">
                <div class="vj-metric-icon" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <div class="vj-metric-info">
                    <span class="vj-metric-label">Antrean Verifikasi</span>
                    <span class="vj-metric-val">
                        {{ number_format($pendingPenjualanCount, 0, ',', '.') }} Dokumen
                    </span>
                    <span class="vj-metric-desc">Faktur Penjualan belum terposting ke jurnal</span>
                </div>
            </div>

            <div class="vj-metric-card">
                <div class="vj-metric-icon" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div class="vj-metric-info">
                    <span class="vj-metric-label">Total Nilai Faktur Penjualan</span>
                    <span class="vj-metric-val">
                        Rp {{ number_format($summaryMetricsPenjualan['total_nominal'] ?? 0, 0, ',', '.') }}
                    </span>
                    <span class="vj-metric-desc">Akumulasi piutang penjualan menunggu verifikasi</span>
                </div>
            </div>

            <div class="vj-metric-card">
                <div class="vj-metric-icon" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div class="vj-metric-info">
                    <span class="vj-metric-label">Customer Terlibat</span>
                    <span class="vj-metric-val">
                        {{ number_format($summaryMetricsPenjualan['total_customer'] ?? 0, 0, ',', '.') }} Customer
                    </span>
                    <span class="vj-metric-desc">Pelanggan pada antrean faktur penjualan</span>
                </div>
            </div>
        </section>

        <div class="vj-filter-card">
            <form method="GET" action="{{ route('keuangan.verifikasi_jurnal.index') }}" id="vjFilterForm" class="vj-filter-form">
                <input type="hidden" name="tab" value="penjualan">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <div class="vj-filter-grid">
                    <div class="vj-filter-field vj-filter-search">
                        <label for="filterSearch" class="vj-filter-label">
                            Cari No. Faktur / Customer / No. SO / Surat Jalan
                        </label>
                        <div class="vj-input-with-icon">
                            <svg class="vj-input-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input type="text"
                                   id="filterSearch"
                                   name="search"
                                   value="{{ $filters['search'] }}"
                                   placeholder="Ketik no. faktur, customer, SO, surat jalan..."
                                   class="vj-filter-input">
                        </div>
                    </div>

                    <div class="vj-filter-field vj-field-date">
                        <label for="filterStartDate" class="vj-filter-label">Tgl Mulai</label>
                        <input type="date"
                               id="filterStartDate"
                               name="start_date"
                               value="{{ $filters['start_date'] }}"
                               class="vj-filter-input">
                    </div>

                    <div class="vj-filter-field vj-field-date">
                        <label for="filterEndDate" class="vj-filter-label">Tgl Selesai</label>
                        <input type="date"
                               id="filterEndDate"
                               name="end_date"
                               value="{{ $filters['end_date'] }}"
                               class="vj-filter-input">
                    </div>

                    <div class="vj-filter-actions">
                        <button type="submit" class="vj-btn-filter">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <span>Cari</span>
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'penjualan']) }}" class="vj-btn-reset" title="Hapus Filter">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        @if ($fakturPenjualanList->count() > 0)
            <div class="vj-batch-toolbar">
                <div class="vj-batch-left">
                    <label class="vj-checkbox-container" title="Pilih seluruh Faktur Penjualan pada halaman ini">
                        <input type="checkbox" id="checkAllPenjualan" class="vj-checkbox" onchange="toggleSelectAllPenjualan(this)">
                        <span class="vj-checkbox-mark"></span>
                        <span class="vj-checkbox-text">Pilih Semua Faktur</span>
                    </label>
                    <div class="vj-batch-indicators">
                        <span id="selectedCountBadgePenjualan" class="vj-batch-badge">0 Faktur Terpilih</span>
                        <span id="selectedTotalBadgePenjualan" class="vj-batch-total vj-hidden">(Rp 0)</span>
                    </div>
                </div>

                <div class="vj-batch-right">
                    @if (Auth::user()->canCreateJurnal() || Auth::user()->canManageCoa())
                        <button type="button"
                                id="btnBatchVerifyPenjualan"
                                class="vj-btn-batch-primary"
                                disabled
                                onclick="openBatchConfirmModalPenjualan()">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Posting Jurnal Terpilih</span>
                        </button>
                    @endif
                </div>
            </div>
        @endif

        <div class="vj-table-card">
            @if ($fakturPenjualanList->count() > 0)
                <div class="vj-table-scroll">
                    <table class="vj-table" id="vjPenjualanTable">
                        <thead>
                            <tr>
                                <th class="vj-col-doc">No. Faktur &amp; Tgl</th>
                                <th class="vj-col-supplier">Customer &amp; No. SO</th>
                                <th class="vj-col-supplier-doc">Surat Jalan &amp; Pajak</th>
                                <th class="text-right vj-col-amount">Nilai DPP / PPN / Tagihan</th>
                                <th class="text-center vj-col-act">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($fakturPenjualanList as $fp)
                                @php
                                    $menuPenjualanId = 'menu-penjualan-' . $fp->faktur_id;
                                @endphp
                                <tr class="vj-table-row"
                                    data-faktur-id="{{ $fp->faktur_id }}"
                                    data-faktur-no="{{ $fp->faktur_no }}"
                                    data-nominal="{{ (float) $fp->total_tagihan }}">
                                    <td>
                                        <div class="vj-col-bkk">
                                            <div class="vj-bkk-select-wrap">
                                                <label class="vj-checkbox-container" title="Pilih Faktur {{ $fp->faktur_no }}">
                                                    <input type="checkbox"
                                                           class="vj-checkbox vj-row-check-penjualan"
                                                           value="{{ $fp->faktur_id }}"
                                                           aria-label="Pilih Faktur {{ $fp->faktur_no }}"
                                                           onchange="onRowCheckboxChangePenjualan()">
                                                    <span class="vj-checkbox-mark"></span>
                                                </label>
                                                <div class="vj-bkk-info">
                                                    <a href="{{ route('penjualan.faktur.show', $fp->faktur_id) }}" class="vj-bkk-no" title="Lihat detail faktur penjualan">
                                                        {{ $fp->faktur_no }}
                                                    </a>
                                                    <span class="vj-bkk-date">
                                                        {{ \Carbon\Carbon::parse($fp->faktur_tgl)->format('d M Y') }}
                                                        @if ($fp->tgl_jatuh_tempo)
                                                            &bull; Tempo: {{ \Carbon\Carbon::parse($fp->tgl_jatuh_tempo)->format('d/m/Y') }}
                                                        @endif
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="vj-entity-name">{{ $fp->customer?->customer_nm ?? 'Pelanggan' }}</div>
                                        <div class="vj-doc-date">
                                            SO: <strong>{{ $fp->order?->so_no ?: '-' }}</strong>
                                            @if (!empty($fp->customer_po_no))
                                                &bull; PO: {{ $fp->customer_po_no }}
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="vj-faktur-doc-stack">
                                            <div class="vj-faktur-doc-item">
                                                <span class="vj-faktur-doc-label">SJ:</span>
                                                <span>{{ $fp->pengeluaran?->pengeluaran_no ?: '-' }}</span>
                                            </div>
                                            <div class="vj-faktur-doc-item">
                                                <span class="vj-faktur-doc-label">Pajak:</span>
                                                <span>{{ $fp->ppn_tipe === 'PPN_11' ? 'PPN 11%' : 'Non-PPN' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <strong class="vj-amount-cell">Rp {{ number_format(round($fp->total_tagihan), 0, ',', '.') }}</strong>
                                        <div class="vj-doc-date">
                                            DPP: Rp {{ number_format(round($fp->dpp_nominal), 0, ',', '.') }}
                                            @if ((float) $fp->ppn_nominal > 0)
                                                &bull; PPN: Rp {{ number_format(round($fp->ppn_nominal), 0, ',', '.') }}
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="vj-col-actions">
                                            <button type="button"
                                                    class="btn-action-trigger"
                                                    aria-haspopup="true"
                                                    aria-label="Menu aksi {{ $fp->faktur_no }}"
                                                    onclick="toggleSmartActionDropdown(this, event, '{{ $menuPenjualanId }}')">
                                                <span>Aksi</span>
                                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>

                                            <div id="{{ $menuPenjualanId }}" class="action-dropdown-menu" role="menu">
                                                @if (Auth::user()->canCreateJurnal() || Auth::user()->canManageCoa())
                                                    <button type="button" class="action-dropdown-item" role="menuitem" onclick="openPenjualanPreviewModal({{ $fp->faktur_id }})">
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                        <span>Preview &amp; Verifikasi Jurnal</span>
                                                    </button>
                                                @endif

                                                <a href="{{ route('penjualan.faktur.show', $fp->faktur_id) }}" class="action-dropdown-item" role="menuitem">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>
                                                    <span>Lihat Faktur</span>
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('keuangan.verifikasi_jurnal.partials.pagination-modern', ['paginator' => $fakturPenjualanList, 'perPage' => $perPage])
            @else
                <div class="vj-empty-state">
                    <div class="vj-empty-icon-wrap {{ $hasActiveFilters ? 'vj-empty-icon-neutral' : '' }}" aria-hidden="true">
                        @if ($hasActiveFilters)
                            <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        @else
                            <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        @endif
                    </div>

                    @if ($hasActiveFilters)
                        <h2 class="vj-empty-title">Tidak Ada Faktur Penjualan yang Cocok</h2>
                        <p class="vj-empty-text">
                            Pencarian atau rentang tanggal yang dipilih tidak menemukan Faktur Penjualan pada antrean saat ini.
                        </p>
                        <div class="vj-empty-actions">
                            <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'penjualan']) }}" class="vj-btn vj-btn-primary">
                                <span>Reset Filter</span>
                            </a>
                        </div>
                    @else
                        <h2 class="vj-empty-title">Semua Faktur Penjualan Sudah Diverifikasi</h2>
                        <p class="vj-empty-text">
                            Tidak ada antrean Faktur Penjualan yang menunggu verifikasi jurnal umum.
                        </p>
                        <div class="vj-empty-actions">
                            @if (Auth::user()->canAccessFaktur())
                                <a href="{{ route('penjualan.faktur.index') }}" class="vj-btn vj-btn-secondary">
                                    <span>Lihat Daftar Faktur Penjualan</span>
                                </a>
                            @endif
                            @if (Auth::user()->canAccessJurnal())
                                <a href="{{ route('keuangan.jurnal.index') }}" class="vj-btn vj-btn-secondary">
                                    <span>Buka Jurnal Umum</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>

<div id="vjToastContainer" class="vj-toast-container" aria-live="polite"></div>

@include('keuangan.verifikasi_jurnal.partials.modal-preview-faktur')
@include('keuangan.verifikasi_jurnal.partials.modal-confirm-batch-faktur')
@include('keuangan.verifikasi_jurnal.partials.modal-preview-penjualan')
@include('keuangan.verifikasi_jurnal.partials.modal-confirm-batch-penjualan')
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
            allCoas: @json($allCoas->map(fn($c) => ['coa_id' => $c->coa_id, 'kode_akun' => $c->kode_akun, 'nama_akun' => $c->nama_akun])->values())
        };
    </script>
    <script src="{{ asset('js/keuangan/verifikasi_jurnal/verifikasi-jurnal.js') }}?v={{ filemtime(public_path('js/keuangan/verifikasi_jurnal/verifikasi-jurnal.js')) }}"></script>
@endpush

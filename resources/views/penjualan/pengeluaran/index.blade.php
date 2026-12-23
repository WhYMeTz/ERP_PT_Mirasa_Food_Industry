@extends('layouts.app')

@section('title', 'Pengeluaran Barang - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-index.css') }}?v={{ file_exists(public_path('css/gudang/po/po-index.css')) ? filemtime(public_path('css/gudang/po/po-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-index.css') }}?v={{ file_exists(public_path('css/penjualan/so/so-index.css')) ? filemtime(public_path('css/penjualan/so/so-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/pengeluaran/pengeluaran-index.css') }}?v={{ filemtime(public_path('css/penjualan/pengeluaran/pengeluaran-index.css')) }}">
@endpush

@section('content')
<div class="sj-index-container">

    {{-- HEADER HALAMAN --}}
    <div class="sj-header-row">
        <div>
            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Komersial &amp; Penjualan</div>
            <h1 class="sj-page-title">Pengeluaran Barang</h1>
            <p class="sj-page-subtitle">
                Monitoring fisik pengeluaran barang, alokasi batch FEFO, dan penerbitan Surat Jalan resmi.
            </p>
        </div>
    </div>

    {{-- 4 KARTU KPI STANDAR MONOKROM OBSIDIAN SLATE (SELARAS PENJUALAN LANGSUNG & PO PENJUALAN) --}}
    <div class="po-metrics-grid so-metrics-grid-4" style="margin-bottom: 1.5rem;">
        {{-- KARTU 1: ANTREAN PENGELUARAN (FG) --}}
        <div class="po-metric-card" onclick="switchSjTab('antrean')" style="cursor: pointer;" title="Klik untuk membuka Antrean Pengeluaran">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </span>
                    <span class="po-metric-label">Antrean Pengeluaran</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">
                {{ number_format($metrics['ready_orders_count'] ?? 0, 0, ',', '.') }}
                <span style="font-size: 0.9rem; font-weight: 600; color: #64748b;">PO</span>
            </div>
            <div class="po-metric-footer">Menunggu pengeluaran fisik &bull; Klik buka tab</div>
        </div>

        {{-- KARTU 2: PENGIRIMAN HARI INI --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <span class="po-metric-label">Pengiriman Hari Ini</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">
                {{ number_format($metrics['kirim_hari_ini'] ?? 0, 0, ',', '.') }}
                <span style="font-size: 0.9rem; font-weight: 600; color: #64748b;">SJ</span>
            </div>
            <div class="po-metric-footer">Truk diberangkatkan hari ini</div>
        </div>

        {{-- KARTU 3: FISIK KELUAR HARI INI --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <span class="po-metric-label">Fisik Keluar Hari Ini</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">
                {{ number_format($metrics['qty_hari_ini'] ?? 0, 0, ',', '.') }}
                <span style="font-size: 0.9rem; font-weight: 600; color: #64748b;">Karton</span>
            </div>
            <div class="po-metric-footer">Volume produk keluar hari ini</div>
        </div>

        {{-- KARTU 4: TOTAL PENGELUARAN BULAN INI --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    </span>
                    <span class="po-metric-label">Total Keluar Bulan Ini</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">
                {{ number_format($metrics['qty_bulan_ini'] ?? 0, 0, ',', '.') }}
                <span style="font-size: 0.9rem; font-weight: 600; color: #64748b;">Karton</span>
            </div>
            <div class="po-metric-footer">{{ now()->locale('id')->translatedFormat('F Y') }} &bull; {{ number_format($metrics['sj_bulan_ini'] ?? 0, 0, ',', '.') }} Surat Jalan</div>
        </div>
    </div>

    {{-- MAIN UNIFIED CARD: TAB SWITCHER + FILTER BAR + TABEL DATA (SELARAS FAKTUR PENJUALAN & PENERIMAAN GRN) --}}
    @php
        $activeTab = $tab ?? 'antrean';
        $antreanCount = isset($readyOrders) ? $readyOrders->count() : 0;
        $sjTotalCount = $suratJalanList->total();
    @endphp
    <div class="sj-main-card">
        <div class="sj-control-bar">
            {{-- Row 1: Tab Switcher & Total Counter --}}
            <div class="sj-tabs-row">
                <div class="sj-switcher-pills">
                    <button type="button"
                            class="sj-switcher-tab {{ $activeTab === 'antrean' ? 'active' : '' }}"
                            onclick="switchSjTab('antrean')"
                            id="tabBtnAntrean">
                        <span>Antrean Pengeluaran</span>
                        <span class="sj-switcher-badge" id="sjAntreanTabBadge">{{ number_format($antreanCount, 0, ',', '.') }}</span>
                    </button>

                    <button type="button"
                            class="sj-switcher-tab {{ $activeTab === 'sj' ? 'active' : '' }}"
                            onclick="switchSjTab('sj')"
                            id="tabBtnSj">
                        <span>Riwayat Pengeluaran</span>
                        <span class="sj-switcher-badge" id="sjRiwayatTabBadge">{{ number_format($sjTotalCount, 0, ',', '.') }}</span>
                    </button>
                </div>

                <div class="sj-total-badge"
                     data-antrean-count="{{ $antreanCount }}"
                     data-sj-count="{{ $sjTotalCount }}"
                     id="sjTotalBadgeWrap">
                    Total: <strong id="sjTotalCountValue">{{ number_format($activeTab === 'antrean' ? $antreanCount : $sjTotalCount, 0, ',', '.') }}</strong>
                    <span id="sjTotalCountUnit">{{ $activeTab === 'antrean' ? 'antrean' : 'dokumen' }}</span>
                </div>
            </div>

            {{-- Row 2A: Search & Filter Bar untuk Tab Antrean Pengeluaran --}}
            <div id="sjAntreanSearchBar" class="sj-filter-bar" style="{{ $activeTab === 'antrean' ? '' : 'display: none;' }}">
                <div class="sj-search-wrapper">
                    <span class="sj-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" id="sjAntreanSearchInput" class="sj-search-input" autocomplete="off"
                           placeholder="Cari No. PO, Customer, atau Produk...">
                </div>

                <select id="sjAntreanStockFilter" class="sj-select-control" aria-label="Filter Kesiapan Stok">
                    <option value="">Semua Kesiapan Stok</option>
                    <option value="READY">Siap Kirim</option>
                    <option value="PARTIAL">Stok Sebagian</option>
                    <option value="EMPTY">Menunggu Produksi</option>
                </select>

                <input type="date" id="sjAntreanDateFilter" class="sj-date-input"
                       title="Filter Tanggal PO" aria-label="Filter Tanggal PO">

                <button type="button" id="btnResetAntreanFilter" class="btn-sj-reset">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Reset</span>
                </button>
            </div>

            {{-- Row 2B: Search & Filter Bar untuk Tab Riwayat Pengeluaran (Smart Live Search) --}}
            <form id="sjFilterForm" method="GET" action="{{ route('penjualan.pengeluaran.index') }}" class="sj-filter-bar"
                  onsubmit="return false;" style="{{ $activeTab === 'sj' ? '' : 'display: none;' }}">
                <input type="hidden" name="tab" value="sj">

                <div class="sj-search-wrapper">
                    <span class="sj-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" name="search" id="search" value="{{ $search }}" autocomplete="off"
                           placeholder="Cari No. SJ, No. PO, Supir, Nopol, atau Customer..." class="sj-search-input">
                </div>

                <select name="status" id="status" class="sj-select-control" aria-label="Status Dokumen">
                    <option value="">Semua Status</option>
                    <option value="DIKELUARKAN" {{ $status === 'DIKELUARKAN' ? 'selected' : '' }}>Dikeluarkan</option>
                    <option value="BATAL" {{ $status === 'BATAL' ? 'selected' : '' }}>Dibatalkan (Void)</option>
                </select>

                <input type="date" name="date" id="date" value="{{ $date ?? '' }}"
                       title="Tanggal Pengeluaran" aria-label="Tanggal Pengeluaran" class="sj-date-input">

                <button type="button" id="btnResetSjFilter" class="btn-sj-reset">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Reset</span>
                </button>
            </form>
        </div>

        {{-- ==============================================================
             TAB PANE 1: DAFTAR DOKUMEN SURAT JALAN
             ============================================================== --}}
        <div id="paneSj" class="sj-tab-pane {{ $activeTab === 'sj' ? 'active' : '' }}" style="{{ $activeTab === 'sj' ? '' : 'display: none;' }}">

        {{-- TABEL DATA SURAT JALAN --}}
        <div id="sjTableCardContainer" class="sj-table-card">
        <div class="sj-table-responsive">
            <table class="sj-table">
                <thead>
                    <tr>
                        <th style="width: 44px; text-align: center; white-space: nowrap;">No.</th>
                        <th style="width: 150px; white-space: nowrap;">No. Surat Jalan</th>
                        <th style="width: 145px; white-space: nowrap;">No. PO</th>
                        <th style="min-width: 200px; white-space: nowrap;">Mitra Customer</th>
                        <th style="min-width: 140px; white-space: nowrap;">Produk</th>
                        <th style="width: 145px; white-space: nowrap;">Armada &amp; Supir</th>
                        <th style="text-align: right; width: 100px; white-space: nowrap;">Total Qty</th>
                        <th style="text-align: center; width: 120px; white-space: nowrap;">Status</th>
                        <th style="text-align: center; width: 85px; white-space: nowrap;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suratJalanList as $idx => $sj)
                        @php
                            $order = $sj->order;
                            $customer = $sj->customer;
                            $menuId = 'actionMenuSj_' . $sj->pengeluaran_id;
                            $klasifikasi = $customer?->klasifikasi ?? 'MANUAL';
                        @endphp
                        <tr>
                            {{-- No. Urut --}}
                            <td style="text-align: center; color: #94a3b8; font-weight: 600;">
                                {{ $suratJalanList->firstItem() + $idx }}
                            </td>

                            {{-- Dokumen Surat Jalan --}}
                            <td style="white-space: nowrap;">
                                <a href="{{ route('penjualan.pengeluaran.show', $sj->pengeluaran_id) }}" style="font-weight: 700; color: #0f172a; text-decoration: none; font-family: monospace; font-size: 0.85rem;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
                                    {{ $sj->pengeluaran_no }}
                                </a>
                                <div style="font-size: 0.74rem; color: #64748b; margin-top: 0.15rem;">
                                    {{ \Carbon\Carbon::parse($sj->pengeluaran_tgl)->locale('id')->translatedFormat('d M Y') }}
                                </div>
                            </td>

                            {{-- Referensi PO Penjualan --}}
                            <td style="white-space: nowrap;">
                                @if ($sj->isSample())
                                    <span style="display: inline-block; background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; font-weight: 700; font-size: 0.7rem; padding: 2px 7px; border-radius: 4px;">
                                        SAMPEL / PROMOSI
                                    </span>
                                    <div style="font-size: 0.725rem; color: #64748b; margin-top: 2px;">
                                        {{ $sj->keperluan_txt ?: 'Pengeluaran Non-PO' }}
                                    </div>
                                @elseif ($order)
                                    @if(Auth::user()?->canAccessSo() ?? false)
                                        <a href="{{ route('penjualan.so.show', $order->so_id) }}" style="font-weight: 600; color: #334155; text-decoration: none; font-size: 0.8125rem;">
                                            {{ $order->so_no }}
                                        </a>
                                    @else
                                        <span style="font-weight: 600; color: #334155; font-size: 0.8125rem;">
                                            {{ $order->so_no }}
                                        </span>
                                    @endif
                                    @if ($order->customer_po_no)
                                        <div style="font-size: 0.725rem; color: #64748b; font-family: monospace;">
                                            PO Ext: {{ $order->customer_po_no }}
                                        </div>
                                    @endif
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>

                            {{-- Mitra Customer / Penerima --}}
                            <td>
                                @if ($sj->isSample())
                                    <div style="font-weight: 700; color: #1e293b;">
                                        {{ $sj->penerima_nm ?: ($customer?->customer_nm ?? 'Penerima Sampel') }}
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.4rem; margin-top: 0.2rem;">
                                        <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 0.675rem; font-weight: 700; padding: 1px 5px; border-radius: 4px;">NON-KOMERSIAL</span>
                                        @if($sj->otorisasi_oleh)
                                            <span style="font-size: 0.725rem; color: #64748b;">
                                                Izin: {{ $sj->otorisasi_oleh }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <div style="font-weight: 700; color: #1e293b;">
                                        {{ $customer?->customer_nm ?? 'Customer Non-Aktif' }}
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.4rem; margin-top: 0.2rem;">
                                        @php
                                            $katLabel = match ($klasifikasi) {
                                                'IFM'                   => 'IFM',
                                                'MIDI_ALFA', 'IDM_ALFA' => 'Midi / Alfa',
                                                'IDM'                   => 'IDM',
                                                'SALES'                 => 'Sales',
                                                'UMUM'                  => 'Umum',
                                                'TOKO_MITRA'            => 'Toko / Mitra',
                                                default                 => 'Manual',
                                            };
                                            $katBadgeStyle = 'background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0;';
                                        @endphp
                                        <span style="display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.675rem; font-weight: 700; white-space: nowrap; {{ $katBadgeStyle }}">
                                            {{ $katLabel }}
                                        </span>
                                        <span style="font-size: 0.725rem; color: #64748b;">
                                            {{ $customer?->wilayah ?: ($customer?->alamat_txt ? Str::limit($customer->alamat_txt, 25) : '-') }}
                                        </span>
                                    </div>
                                @endif
                            </td>

                            {{-- Rincian Barang Dikeluarkan (Ringkas: Nama Produk Unik Saja) --}}
                            <td>
                                @php
                                    $uniqueProducts = $sj->details
                                        ->map(fn($d) => $d->barang?->barang_nm)
                                        ->filter()
                                        ->unique()
                                        ->values();
                                @endphp
                                <div style="font-size: 0.8rem; color: #0f172a; line-height: 1.45;">
                                    @forelse($uniqueProducts->take(2) as $prodNm)
                                        <div style="font-weight: 600; color: #0f172a;">{{ $prodNm }}</div>
                                    @empty
                                        <span style="color: #94a3b8; font-style: italic; font-size: 0.75rem;">Tanpa rincian barang</span>
                                    @endforelse

                                    @if($uniqueProducts->count() > 2)
                                        <div style="color: #64748b; font-size: 0.725rem; margin-top: 0.1rem;">
                                            +{{ $uniqueProducts->count() - 2 }} produk lainnya
                                        </div>
                                    @endif
                                </div>
                            </td>

                            {{-- Armada & Supir / Pengeluaran Internal --}}
                            <td style="white-space: nowrap;">
                                @if ($sj->isSample())
                                    <div style="font-weight: 600; color: #475569; font-size: 0.8rem;">
                                        Internal (Non-Ekspedisi)
                                    </div>
                                    <div style="font-size: 0.725rem; color: #64748b;">
                                        Oleh: {{ $sj->created_by ?? 'Gudang' }}
                                    </div>
                                @else
                                    @if ($sj->supir_nm)
                                        <div style="font-weight: 600; color: #0f172a;">
                                            {{ $sj->supir_nm }}
                                        </div>
                                    @else
                                        <div style="font-size: 0.78rem; color: #94a3b8; font-style: italic;">
                                            Belum dicatat
                                        </div>
                                    @endif
                                    @if ($sj->nopol_kendaraan)
                                        <div style="font-size: 0.74rem; color: #64748b; font-family: monospace; margin-top: 0.1rem;">
                                            {{ $sj->nopol_kendaraan }}
                                        </div>
                                    @endif
                                @endif
                            </td>

                            {{-- Total Kuantitas (Karton) --}}
                            <td style="text-align: right; white-space: nowrap; font-weight: 700; color: #0f172a; font-feature-settings: 'tnum';">
                                {{ number_format($sj->total_qty, 0, ',', '.') }}
                                <span style="font-size: 0.75rem; font-weight: 500; color: #64748b;">Karton</span>
                            </td>

                            {{-- Status Dokumen Pengeluaran --}}
                            <td style="text-align: center;">
                                @if ($sj->status_cd === 'BATAL')
                                    <span class="badge-status batal">
                                        <svg width="8" height="8" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                        Batal (Void)
                                    </span>
                                @else
                                    <span class="badge-status dikeluarkan">
                                        <svg width="8" height="8" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                        Dikeluarkan
                                    </span>
                                @endif
                            </td>

                            {{-- Aksi (SMART ACTION DROPDOWN) --}}
                            <td style="text-align: center; position: relative;">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>

                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    {{-- Lihat Detail --}}
                                    <a href="{{ route('penjualan.pengeluaran.show', $sj->pengeluaran_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>{{ $sj->isSample() ? 'Lihat Detail Sampel' : 'Lihat Detail' }}</span>
                                    </a>

                                    {{-- Cetak Picking List (untuk SJ aktif) / Bukti Sampel --}}
                                    @if ($sj->isSample())
                                        <a href="{{ route('penjualan.pengeluaran.export-pdf', $sj->pengeluaran_id) }}" data-pdf-preview data-pdf-title="Bukti Pengeluaran Sampel — {{ $sj->pengeluaran_no }}" target="_blank" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            <span>Cetak Bukti Sampel (PDF)</span>
                                        </a>
                                    @elseif ($sj->status_cd !== 'BATAL')
                                        <a href="{{ route('penjualan.pengeluaran.picking-list', $sj->pengeluaran_id) }}" data-pdf-preview data-pdf-title="Daftar Muat Barang — {{ $sj->pengeluaran_no }}" target="_blank" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                            <span>Cetak Daftar Muat (PDF)</span>
                                        </a>
                                    @endif

                                    {{-- Batalkan Pengiriman (Void SJ - Khusus Supervisor / Berwenang) --}}
                                    @if ($sj->status_cd !== 'BATAL' && (Auth::user()?->canVoidPengeluaran() ?? false))
                                        <div class="action-dropdown-divider"></div>
                                        @if ($sj->faktur && (float) $sj->faktur->total_dibayar > 0)
                                            <div class="action-dropdown-item" style="color: #94a3b8; font-size: 0.75rem; cursor: not-allowed;" title="SJ terkunci karena Faktur Penjualan sudah ada pembayaran piutang.">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                <span>Terkunci (Ada Bayar)</span>
                                            </div>
                                        @else
                                            <button type="button" class="action-dropdown-item danger-item" onclick="openVoidModal('{{ $sj->pengeluaran_id }}', '{{ $sj->pengeluaran_no }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Batalkan (Void SJ)</span>
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="sj-empty-state">
                                    <svg class="sj-empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <div style="font-weight: 700; font-size: 1rem; color: #334155;">Belum Ada Dokumen Surat Jalan</div>
                                    <p style="font-size: 0.8125rem; margin: 0.35rem 0 1rem 0;">
                                        Dokumen pengeluaran fisik barang akan tercatat di halaman ini.
                                    </p>
                                    <a href="{{ route('penjualan.pengeluaran.create') }}" class="btn btn-primary" style="font-size: 0.825rem; font-weight: 700;">
                                        + Buat Surat Jalan Baru
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Standar ERP --}}
        @include('penjualan.partials.pagination-modern', [
            'paginator' => $suratJalanList,
            'unit' => 'dokumen',
        ])
    </div>
    </div>{{-- /#paneSj --}}

        {{-- ==============================================================
             TAB PANE 2: ANTREAN PO SIAP KIRIM (STANDARD ERP WORKLIST)
             ============================================================== --}}
        <div id="paneAntrean" class="sj-tab-pane {{ $activeTab === 'antrean' ? 'active' : '' }}" style="{{ $activeTab === 'antrean' ? '' : 'display: none;' }}">
            <div class="sj-table-responsive">
                <table class="sj-table" id="sjAntreanTable">
                    <thead>
                        <tr>
                            <th style="width: 140px;">No. PO Penjualan</th>
                            <th style="width: 100px;">Tanggal PO</th>
                            <th style="min-width: 170px;">Mitra Customer &amp; Klasifikasi</th>
                            <th style="min-width: 220px;">Rincian Produk Dipesan</th>
                            <th style="min-width: 185px; text-align: left;">Kesiapan Stok</th>
                            <th style="text-align: right; width: 110px;">Total Pesan</th>
                            <th style="width: 115px;">Jadwal Kirim</th>
                            <th style="width: 140px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($readyOrders as $ro)
                            @php
                                $klasifikasi = $ro->customer?->klasifikasi ?? 'MANUAL';
                                $katLabelRo = match ($klasifikasi) {
                                    'IFM'                   => 'IFM',
                                    'MIDI_ALFA', 'IDM_ALFA' => 'Midi / Alfa',
                                    'IDM'                   => 'IDM',
                                    'SALES'                 => 'Sales',
                                    'UMUM'                  => 'Umum',
                                    'TOKO_MITRA'            => 'Toko / Mitra',
                                    default                 => 'Manual',
                                };
                                $badgeStyle = 'background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0;';
                                $totalKarton = (float) $ro->details->sum('pesan_qty');
                                $kirimQty = (float) $ro->details->sum('kirim_qty');
                                $sisaKarton = max(0, $totalKarton - $kirimQty);
                                $stockSt = $ro->stock_status ?? 'EMPTY';
                            @endphp
                            <tr class="sj-antrean-row"
                                data-stock-status="{{ $stockSt }}"
                                data-so-tgl="{{ \Carbon\Carbon::parse($ro->so_tgl)->format('Y-m-d') }}">
                                <td>
                                    <span style="font-weight: 700; color: #0f172a; font-family: monospace; font-size: 0.85rem;">
                                        {{ $ro->so_no }}
                                    </span>
                                </td>
                                <td>
                                    {{ \Carbon\Carbon::parse($ro->so_tgl)->format('d/m/Y') }}
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #1e293b; margin-bottom: 0.2rem;">
                                        {{ $ro->customer?->customer_nm ?? '-' }}
                                    </div>
                                    <span style="display: inline-block; font-size: 0.675rem; font-weight: 700; padding: 1px 6px; border-radius: 4px; {{ $badgeStyle }}">
                                        {{ $katLabelRo }}
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size: 0.775rem; color: #475569; line-height: 1.55;">
                                        @if(!empty($ro->stock_item_summary))
                                            @foreach(array_slice($ro->stock_item_summary, 0, 3) as $itemSum)
                                                <div style="margin-bottom: 2px;">
                                                    <span style="color: #0f172a; font-weight: 600;">{{ $itemSum['barang_nm'] }}</span>: 
                                                    <span>{{ number_format($itemSum['sisa'], 0) }} ctn</span>
                                                    @if($itemSum['stok'] >= $itemSum['sisa'] && $itemSum['stok'] > 0)
                                                        <span style="color: #166534; font-size: 0.725rem; font-weight: 600;">(Stok: {{ number_format($itemSum['stok'], 0) }})</span>
                                                    @elseif($itemSum['stok'] > 0)
                                                        <span style="color: #b45309; font-size: 0.725rem; font-weight: 600;">(Stok: {{ number_format($itemSum['stok'], 0) }}, Kurang {{ number_format($itemSum['kurang'], 0) }})</span>
                                                    @else
                                                        <span style="color: #dc2626; font-size: 0.725rem; font-weight: 600;">(Stok: 0)</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                            @if(count($ro->stock_item_summary) > 3)
                                                <div style="color: #64748b; font-size: 0.725rem; font-style: italic;">
                                                    +{{ count($ro->stock_item_summary) - 3 }} item lainnya...
                                                </div>
                                            @endif
                                        @else
                                            @foreach($ro->details->take(3) as $dtl)
                                                @php $sisaItem = max(0, (float)$dtl->pesan_qty - (float)$dtl->kirim_qty); @endphp
                                                <div>&bull; {{ $dtl->barang?->barang_nm ?? '-' }} <span style="font-weight: 600; color: #0f172a;">({{ number_format($sisaItem, 0, ',', '.') }} ctn)</span></div>
                                            @endforeach
                                        @endif
                                    </div>
                                </td>

                                {{-- Kesiapan Stok: Badge Enterprise Rapi & Informatif --}}
                                <td style="white-space: nowrap; vertical-align: middle;">
                                    @if($stockSt === 'READY')
                                        <div style="display: flex; flex-direction: column; gap: 3px; align-items: flex-start; white-space: nowrap;">
                                            <span style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; font-size: 0.725rem; font-weight: 700; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 4px; white-space: nowrap;">
                                                <svg width="7" height="7" fill="#059669" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                                Siap Kirim
                                            </span>
                                            <div style="font-size: 0.75rem; color: #166534; font-weight: 600; white-space: nowrap;">
                                                Stok Lengkap: {{ number_format($ro->total_ready_stok ?? $totalKarton, 0) }} / {{ number_format($totalKarton, 0) }} ctn
                                            </div>
                                        </div>
                                    @elseif($stockSt === 'PARTIAL')
                                        <div style="display: flex; flex-direction: column; gap: 3px; align-items: flex-start; white-space: nowrap;">
                                            <span style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; font-size: 0.725rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; border-radius: 4px; white-space: nowrap;">
                                                <svg width="7" height="7" fill="#d97706" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                                Stok Sebagian
                                            </span>
                                            <div style="font-size: 0.75rem; color: #334155; white-space: nowrap;">
                                                <span style="color: #b45309; font-weight: 600;">Ada {{ number_format($ro->total_ready_stok ?? 0, 0) }} ctn</span>
                                                <span style="color: #94a3b8; margin: 0 3px;">&bull;</span>
                                                <span style="color: #dc2626; font-weight: 600;">Kurang {{ number_format($ro->total_kurang_stok ?? 0, 0) }} ctn</span>
                                            </div>
                                        </div>
                                    @else
                                        <div style="display: flex; flex-direction: column; gap: 3px; align-items: flex-start; white-space: nowrap;">
                                            <span style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; font-size: 0.725rem; font-weight: 700; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 4px; white-space: nowrap;">
                                                <svg width="7" height="7" fill="#dc2626" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                                Menunggu Produksi
                                            </span>
                                            <div style="font-size: 0.75rem; color: #64748b; white-space: nowrap;">
                                                Stok Gudang: <strong style="color: #dc2626;">0 ctn</strong>
                                                <span style="color: #94a3b8; margin: 0 3px;">&bull;</span>
                                                <span>Kurang {{ number_format($totalKarton, 0) }} ctn</span>
                                            </div>
                                        </div>
                                    @endif
                                </td>

                                <td style="text-align: right;">
                                    <span style="font-weight: 700; color: #0f172a; font-size: 0.875rem;">
                                        {{ number_format($totalKarton, 0, ',', '.') }}
                                    </span>
                                    <span style="font-size: 0.725rem; color: #64748b;">Karton</span>
                                    @if ($ro->status_cd === 'PARTIAL' || ($kirimQty > 0 && $sisaKarton > 0))
                                        <div style="margin-top: 0.2rem;">
                                            <span style="display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.675rem; font-weight: 700; background: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                                                Sisa: {{ number_format($sisaKarton, 0, ',', '.') }} ctn
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($ro->tgl_kirim_estimasi)
                                        @php
                                            $estDate = \Carbon\Carbon::parse($ro->tgl_kirim_estimasi)->startOfDay();
                                            $today = \Carbon\Carbon::today();
                                            $isOverdue = $estDate->lt($today);
                                            $isToday = $estDate->equalTo($today);
                                        @endphp
                                        <div style="font-size: 0.8rem; font-weight: 600; color: #0f172a;">
                                            {{ $estDate->format('d/m/Y') }}
                                        </div>
                                        @if($isOverdue)
                                            <span style="display: inline-block; font-size: 0.675rem; font-weight: 700; color: #b45309; background: #fef3c7; border: 1px solid #fde68a; padding: 1px 5px; border-radius: 4px; margin-top: 0.15rem;">
                                                Lewat Jadwal
                                            </span>
                                        @elseif($isToday)
                                            <span style="display: inline-block; font-size: 0.675rem; font-weight: 700; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 1px 5px; border-radius: 4px; margin-top: 0.15rem;">
                                                Kirim Hari Ini
                                            </span>
                                        @endif
                                    @else
                                        <span style="color: #94a3b8; font-size: 0.75rem;">-</span>
                                    @endif
                                </td>
                                <td style="text-align: center; vertical-align: middle; white-space: nowrap;">
                                    @if($stockSt === 'READY')
                                        <a href="{{ route('penjualan.pengeluaran.create', ['so_id' => $ro->so_id]) }}"
                                           style="font-size: 0.78rem; font-weight: 600; padding: 0.42rem 0.95rem; border-radius: 9999px; background: #0f172a; border: 1px solid #0f172a; color: #ffffff; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; white-space: nowrap;"
                                           title="Keluarkan fisik barang dan terbitkan Surat Jalan">
                                            Keluarkan Barang
                                        </a>
                                    @elseif($stockSt === 'PARTIAL')
                                        <a href="{{ route('penjualan.pengeluaran.create', ['so_id' => $ro->so_id]) }}"
                                           style="font-size: 0.78rem; font-weight: 600; padding: 0.42rem 0.95rem; border-radius: 9999px; background: #ffffff; border: 1px solid #0f172a; color: #0f172a; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; white-space: nowrap;"
                                           title="Keluarkan sebagian barang yang sudah tersedia di gudang">
                                            Kirim Sebagian
                                        </a>
                                    @else
                                        <button type="button"
                                                disabled
                                                style="font-size: 0.78rem; font-weight: 600; padding: 0.42rem 0.9rem; border-radius: 9999px; border: 1px solid #e2e8f0; background: #f8fafc; color: #94a3b8; cursor: not-allowed; display: inline-flex; align-items: center; justify-content: center; white-space: nowrap;"
                                                title="Stok fisik belum tersedia di gudang (Menunggu Produksi)">
                                            Keluarkan Barang
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                                    <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
                                        <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span style="font-weight: 600; color: #475569;">Tidak ada PO dalam antrean siap kirim</span>
                                        <span style="font-size: 0.775rem; color: #94a3b8;">Semua pesanan penjualan yang disetujui telah diproses pengeluarannya.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Empty State Hasil Filter Antrean --}}
            <div id="sjAntreanNoMatch" style="display: none; text-align: center; padding: 2.25rem 1rem; color: #64748b; border-top: 1px solid #f1f5f9;">
                <div style="font-weight: 600; color: #475569; margin-bottom: 0.25rem;">Tidak ada antrean yang cocok dengan filter</div>
                <div style="font-size: 0.775rem; color: #94a3b8;">Ubah kata kunci pencarian, kesiapan stok, atau klik tombol Reset.</div>
            </div>

            {{-- Footer Pagination Standar ERP (100% Identik pagination-modern.blade.php) --}}
            <div id="sjAntreanPaginationBar" class="pj-pagination-container" style="{{ $antreanCount > 0 ? '' : 'display: none;' }}">
                <div class="pj-pagination-info">
                    <span id="sjAntreanPageInfo">
                        Menampilkan <strong>{{ $antreanCount > 0 ? 1 : 0 }}</strong> &ndash; <strong>{{ min($antreanCount, 15) }}</strong> dari <strong>{{ number_format($antreanCount, 0, ',', '.') }}</strong> antrean
                    </span>
                    <div class="pj-per-page-selector">
                        <span>Baris:</span>
                        <select id="sjAntreanPerPage" class="pj-per-page-control" aria-label="Jumlah baris per halaman">
                            @foreach ([10, 15, 25, 50, 100] as $size)
                                <option value="{{ $size }}" {{ $size === 15 ? 'selected' : '' }}>{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div id="sjAntreanPageButtons" class="pj-pagination-nav"></div>
            </div>
        </div>
    </div>

{{-- MODAL VOID / PEMBATALAN SURAT JALAN (Hanya untuk Pengguna Berwenang) --}}
@if (Auth::user()?->canVoidPengeluaran() ?? false)
    @include('penjualan.pengeluaran.partials.modal-void')
@endif
@include('penjualan.partials.modal-preview-pdf')

@endsection

@push('scripts')
    <script src="{{ asset('js/penjualan/pengeluaran/pengeluaran-index.js') }}?v={{ filemtime(public_path('js/penjualan/pengeluaran/pengeluaran-index.js')) }}"></script>
@endpush

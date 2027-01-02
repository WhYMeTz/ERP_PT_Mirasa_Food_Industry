@extends('layouts.app')

@section('title', 'Lacak Stok Bahan Baku & Penolong - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/batch-detail-modal.css') }}?v={{ file_exists(public_path('css/gudang/stok/batch-detail-modal.css')) ? filemtime(public_path('css/gudang/stok/batch-detail-modal.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/stok-index.css') }}?v={{ file_exists(public_path('css/gudang/stok/stok-index.css')) ? filemtime(public_path('css/gudang/stok/stok-index.css')) : time() }}">
@endpush

@section('content')
<div class="stok-page-wrapper">

    {{-- 1. TOP HEADER SECTION (HARMONIZED WITH PO PEMBELIAN) --}}
    <div class="stok-top-header">
        <div>
            <div class="stok-header-kicker">Gudang Bahan &amp; Material</div>
            <h1 class="stok-header-title">Lacak Stok Bahan Baku &amp; Penolong</h1>
            <p class="stok-header-subtitle">
                Pantau saldo fisik on-hand bahan mentah, minyak, bumbu, dan kemasan sesuai prioritas batch FIFO/FEFO.
            </p>
        </div>

        <div class="stok-header-actions">
            <a href="{{ route('gudang.stok.export-excel', request()->only(['gudang_id', 'search', 'status', 'fefo', 'jenis_barang_id'])) }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>
            <a href="{{ route('gudang.stok.export-pdf', request()->only(['gudang_id', 'search', 'status', 'fefo', 'jenis_barang_id'])) }}" target="_blank" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Export PDF</span>
            </a>
            <a href="{{ route('gudang.stok.rekonsiliasi', request()->only(['gudang_id'])) }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Rekonsiliasi COA</span>
            </a>
            <a href="{{ route('gudang.pemakaian.create') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M20 12H4"/>
                </svg>
                <span>Catat Keluar</span>
            </a>
            <a href="{{ route('gudang.terima.create') }}" class="btn-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Terima Masuk</span>
            </a>
        </div>
    </div>

    {{-- 2. 4 KPI CARDS (SERAGAM MONOKROMATIK DENGAN PO PEMBELIAN) --}}
    <div class="stok-metrics-grid">
        {{-- Card 1: Total Nilai Persediaan --}}
        @if($canViewNilai ?? false)
        <div class="stok-metric-card">
            <div class="stok-metric-top">
                <span class="stok-metric-label">Total Nilai Persediaan</span>
                <span class="stok-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
            </div>
            <div class="stok-metric-value">
                Rp {{ number_format($kpiMetrics['total_nilai'], 0, ',', '.') }}
            </div>
            <div class="stok-metric-footer">
                Total estimasi nilai nominal bahan di gudang
            </div>
        </div>
        @endif

        {{-- Card 2: Total Komoditas (SKU) --}}
        <div class="stok-metric-card">
            <div class="stok-metric-top">
                <span class="stok-metric-label">Total Komoditas (SKU)</span>
                <span class="stok-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </span>
            </div>
            <div class="stok-metric-value">
                {{ $kpiMetrics['total_sku'] }} <span class="stok-metric-unit">({{ $kpiMetrics['sku_tersedia'] }} Ada Stok)</span>
            </div>
            <div class="stok-metric-footer">
                Bahan baku &amp; penolong terdaftar
            </div>
        </div>

        {{-- Card 3: Stok Menipis --}}
        <div class="stok-metric-card">
            <div class="stok-metric-top">
                <span class="stok-metric-label-wrap">
                    @if (($kpiMetrics['sku_menipis'] ?? 0) > 0)
                        <span class="stok-dot-indicator stok-dot-warning" aria-hidden="true"></span>
                    @endif
                    <span class="stok-metric-label">Stok Menipis (Kritis)</span>
                </span>
                <span class="stok-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </span>
            </div>
            <div class="stok-metric-value">
                {{ $kpiMetrics['sku_menipis'] }} <span class="stok-metric-unit">Komoditas</span>
            </div>
            <div class="stok-metric-footer">
                {{ ($kpiMetrics['sku_menipis'] ?? 0) > 0 ? 'Perlu diterbitkan Purchase Order (PO)' : 'Semua bahan di atas safety stock' }}
            </div>
        </div>

        {{-- Card 4: Batch Aktif (FIFO) --}}
        <div class="stok-metric-card">
            <div class="stok-metric-top">
                <span class="stok-metric-label">Batch Aktif (Inbound FIFO)</span>
                <span class="stok-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                </span>
            </div>
            <div class="stok-metric-value">
                {{ $kpiMetrics['batch_aktif'] }} <span class="stok-metric-unit">Batch</span>
            </div>
            <div class="stok-metric-footer">
                Lot nomor batch siap alokasi produksi
            </div>
        </div>
    </div>

    {{-- 3. CONTROL BAR: VIEW SWITCHER + MONITORING FEFO & KARANTINA BATCH --}}
    <div class="stok-control-bar">
        <div class="stok-control-group">
            <span class="stok-control-label">Tampilan</span>
            <div class="po-status-pills">
                <a href="{{ route('gudang.stok.index', array_merge(request()->except(['view', 'page']), ['view' => 'split'])) }}"
                   class="po-status-tab {{ $viewType === 'split' ? 'active' : '' }}">
                    Split-Screen
                </a>
                <a href="{{ route('gudang.stok.index', array_merge(request()->except(['view', 'page']), ['view' => 'summary'])) }}"
                   class="po-status-tab {{ $viewType === 'summary' ? 'active' : '' }}">
                    Tabel Ringkas
                </a>
                <a href="{{ route('gudang.stok.index', array_merge(request()->except(['view', 'page']), ['view' => 'batch'])) }}"
                   class="po-status-tab {{ $viewType === 'batch' ? 'active' : '' }}">
                    Sheet per-Batch
                </a>
            </div>
        </div>

        <div class="stok-control-group">
            <span class="stok-control-label">Monitoring FEFO &amp; Karantina</span>
            <div class="po-status-pills">
                <a href="{{ route('gudang.stok.index', request()->except(['fefo', 'page'])) }}"
                   class="po-status-tab {{ empty($fefoFilter) ? 'active' : '' }}">
                    <span>Semua Batch</span>
                </a>
                <a href="{{ route('gudang.stok.index', array_merge(request()->except(['page']), ['fefo' => 'expired'])) }}"
                   class="po-status-tab {{ ($fefoFilter ?? '') === 'expired' ? 'active' : '' }}">
                    @if (($kpiMetrics['expired_count'] ?? 0) > 0)
                        <span class="stok-dot-indicator stok-dot-danger" aria-hidden="true"></span>
                    @endif
                    <span>Expired</span>
                    <span class="badge-count">{{ $kpiMetrics['expired_count'] ?? 0 }}</span>
                </a>
                <a href="{{ route('gudang.stok.index', array_merge(request()->except(['page']), ['fefo' => 'h7'])) }}"
                   class="po-status-tab {{ ($fefoFilter ?? '') === 'h7' ? 'active' : '' }}">
                    @if (($kpiMetrics['near_expired_7'] ?? 0) > 0)
                        <span class="stok-dot-indicator stok-dot-warning" aria-hidden="true"></span>
                    @endif
                    <span>Exp &le; 7 Hari</span>
                    <span class="badge-count">{{ $kpiMetrics['near_expired_7'] ?? 0 }}</span>
                </a>
                <a href="{{ route('gudang.stok.index', array_merge(request()->except(['page']), ['fefo' => 'h30'])) }}"
                   class="po-status-tab {{ ($fefoFilter ?? '') === 'h30' ? 'active' : '' }}">
                    @if (($kpiMetrics['near_expired_30'] ?? 0) > 0)
                        <span class="stok-dot-indicator stok-dot-neutral" aria-hidden="true"></span>
                    @endif
                    <span>Exp &le; 30 Hari</span>
                    <span class="badge-count">{{ $kpiMetrics['near_expired_30'] ?? 0 }}</span>
                </a>
                <a href="{{ route('gudang.stok.index', array_merge(request()->except(['page']), ['fefo' => 'quarantine'])) }}"
                   class="po-status-tab {{ ($fefoFilter ?? '') === 'quarantine' ? 'active' : '' }}">
                    @if (($kpiMetrics['quarantine_count'] ?? 0) > 0)
                        <span class="stok-dot-indicator stok-dot-danger" aria-hidden="true"></span>
                    @endif
                    <span>Karantina / Hold</span>
                    <span class="badge-count">{{ $kpiMetrics['quarantine_count'] ?? 0 }}</span>
                </a>
            </div>
        </div>
    </div>

    {{-- ======================================================== --}}
    {{-- MODE 1: SPLIT-SCREEN MASTER-DETAIL                       --}}
    {{-- ======================================================== --}}
    @if ($viewType === 'split')
    <div class="stok-split-layout">

        {{-- PANEL KIRI: DAFTAR BARANG --}}
        <div class="stok-master-panel">
            <div class="stok-master-toolbar">
                <div class="stok-search-box">
                    <input type="text" id="masterSearchInput" placeholder="Ketik nama atau kode barang..."
                           class="stok-search-input"
                           oninput="filterMasterList()">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="stok-search-icon" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <div class="stok-master-filters-row">
                    <div class="stok-chip-track">
                        <button type="button" class="btn-chip active" data-filter="all" onclick="setChipFilter('all', this)">
                            Semua
                        </button>
                        <button type="button" class="btn-chip" data-filter="ada" onclick="setChipFilter('ada', this)">
                            Ada Stok
                        </button>
                        <button type="button" class="btn-chip" data-filter="menipis" onclick="setChipFilter('menipis', this)">
                            Menipis
                        </button>
                        <button type="button" class="btn-chip" data-filter="habis" onclick="setChipFilter('habis', this)">
                            Habis
                        </button>
                    </div>

                    <form action="{{ route('gudang.stok.index') }}" method="GET" style="margin: 0;">
                        <input type="hidden" name="view" value="split">
                        <select name="gudang_id" class="stok-gudang-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Lokasi / Entitas</option>
                            @foreach ($gudangList as $gdg)
                                <option value="{{ $gdg->gudang_id }}" {{ $gudangId == $gdg->gudang_id ? 'selected' : '' }}>
                                    {{ $gdg->display_name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>

            <div id="masterListContainer" class="stok-master-list">
                @php $firstItemJson = null; @endphp
                @forelse ($summaryList as $index => $item)
                    @php
                        $sisaQty = (float) $item->total_sisa_qty;
                        $minStok = (float) ($item->batas_minimum_qty ?? 0);
                        $isHabis = $sisaQty <= 0;
                        $isMenipis = !$isHabis && $minStok > 0 && $sisaQty <= $minStok;
                        $statusCat = $isHabis ? 'habis' : ($isMenipis ? 'menipis' : 'ada');

                        $itemData = [
                            'barang_id'          => $item->barang_id,
                            'barang_cd'          => $item->barang_cd,
                            'barang_nm'          => $item->barang_nm,
                            'jenis_nm'           => $item->jenisBarang?->jenis_barang_nm ?? 'Umum',
                            'satuan_nm'          => $item->satuanDasar?->satuan_nm ?? 'Unit',
                            'sisa_qty'           => $sisaQty,
                            'min_stok'           => $minStok,
                            'qty_awal'           => (float) $item->total_qty_awal,
                            'qty_keluar'         => max(0, (float) $item->total_qty_awal - $sisaQty),
                            'nilai_total'        => ($canViewNilai ?? false) ? (float) $item->total_sisa_nilai : null,
                            'active_batch_count' => (int) $item->active_batch_count,
                            'status'             => $statusCat,
                            'batches'            => $item->stokBatches->map(function($b) use ($item, $canViewHarga, $canViewNilai) {
                                $expDate = $b->expired_tgl ? \Carbon\Carbon::parse($b->expired_tgl)->startOfDay() : null;
                                $today = \Carbon\Carbon::today();
                                $isExpired = $expDate ? $expDate->lt($today) : false;
                                $isH7 = $expDate && !$isExpired ? $expDate->lte($today->copy()->addDays(7)) : false;
                                $isH30 = $expDate && !$isExpired && !$isH7 ? $expDate->lte($today->copy()->addDays(30)) : false;

                                $resolvedGrade = $b->grade_cd ?: $item->getDefaultGrade();
                                $gradeBadge = \App\Models\MasterData\MstBarang::resolveGradeBadge($resolvedGrade);

                                return [
                                    'stok_id'      => $b->stok_id,
                                    'batch_no'     => $b->batch_no,
                                    'grade_cd'     => $gradeBadge['code'],
                                    'grade_label'  => $gradeBadge['label'],
                                    'grade_tone'   => $gradeBadge['tone'],
                                    'has_grade'    => $item->hasGrade(),
                                    'gudang_nm'    => $b->gudang?->gudang_nm ?? '-',
                                    'sisa_qty'     => (float) $b->sisa_qty,
                                    'qty_awal'     => (float) $b->qty_awal,
                                    'harga_satuan' => ($canViewHarga ?? false) ? (float) $b->harga_satuan : null,
                                    'nilai'        => ($canViewNilai ?? false) ? ((float) $b->sisa_qty * (float) $b->harga_satuan) : null,
                                    'expired_tgl'  => $expDate ? $expDate->format('d/m/Y') : '-',
                                    'tgl_terima'   => $b->created_at ? $b->created_at->format('d/m/Y') : '-',
                                    'is_habis'     => (float) $b->sisa_qty <= 0,
                                    'status_batch' => strtoupper($b->status_batch ?? 'RELEASED'),
                                    'is_expired'   => $isExpired,
                                    'is_h7'        => $isH7,
                                    'is_h30'       => $isH30,
                                ];
                            })->toArray()
                        ];

                        if ($index === 0) {
                            $firstItemJson = $itemData;
                        }
                    @endphp

                    <div class="master-item-card {{ $index === 0 ? 'selected' : '' }}"
                         id="item-card-{{ $item->barang_id }}"
                         data-id="{{ $item->barang_id }}"
                         data-status="{{ $statusCat }}"
                         data-search="{{ strtolower($item->barang_cd . ' ' . $item->barang_nm . ' ' . ($item->jenisBarang?->jenis_barang_nm ?? '')) }}"
                         onclick="selectBarang({{ json_encode($itemData) }})">

                        <div class="stok-master-item-top">
                            <span class="stok-master-code">{{ $item->barang_cd }}</span>
                            <div>
                                @if ($isHabis)
                                    <span class="stok-pill-badge stok-pill-habis"><span class="dot"></span><span>Habis</span></span>
                                @elseif ($isMenipis)
                                    <span class="stok-pill-badge stok-pill-menipis"><span class="dot"></span><span>Menipis</span></span>
                                @else
                                    <span class="stok-pill-badge stok-pill-aman"><span class="dot"></span><span>Aman</span></span>
                                @endif
                            </div>
                        </div>

                        <div class="stok-master-name">{{ $item->barang_nm }}</div>

                        <div class="stok-master-bottom">
                            <span class="stok-master-category">
                                {{ $item->jenisBarang?->jenis_barang_nm ?? 'Umum' }}
                            </span>
                            <span class="stok-master-qty {{ $isHabis ? 'is-habis' : ($isMenipis ? 'is-menipis' : 'is-aman') }}">
                                {{ number_format($sisaQty, 2, ',', '.') }} {{ $item->satuanDasar?->satuan_nm }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="stok-master-empty">
                        Tidak ada barang yang cocok.
                    </div>
                @endforelse
            </div>

            <div class="stok-master-footer">
                <span id="itemCountLabel">Menampilkan {{ count($summaryList) }} barang</span>
                <span>Klik barang untuk melihat rincian batch</span>
            </div>
        </div>

        {{-- PANEL KANAN: DETAIL BARANG & BATCH FIFO --}}
        <div id="detailPanel" class="stok-detail-panel">
            <div class="stok-detail-header">
                <div>
                    <div class="stok-detail-badges">
                        <span id="dtlCd" class="stok-code-pill">-</span>
                        <span id="dtlJenis" class="stok-category-pill">-</span>
                        <span id="dtlStatusBadge"></span>
                    </div>
                    <h2 id="dtlNm" class="stok-detail-title">Pilih barang di sebelah kiri</h2>
                </div>

                <div class="stok-detail-actions">
                    <a id="dtlBtnKeluar" href="{{ route('gudang.pemakaian.create') }}" class="btn-pill-outline btn-pill-sm">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M20 12H4"/>
                        </svg>
                        <span>Catat Keluar</span>
                    </a>
                    <a id="dtlBtnLedger" href="#" class="btn-pill-dark btn-pill-sm">
                        <span>Kartu Stok</span>
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="stok-detail-body">
                {{-- 4 Mini-Stat Cards --}}
                <div class="stok-mini-stats-grid">
                    <div class="stok-mini-stat-card">
                        <div class="stok-mini-stat-label">Sisa Fisik On-Hand</div>
                        <div id="dtlSisaQty" class="stok-mini-stat-value">-</div>
                    </div>

                    <div class="stok-mini-stat-card">
                        <div class="stok-mini-stat-label">Safety Stock (Min)</div>
                        <div id="dtlMinStok" class="stok-mini-stat-value">-</div>
                    </div>

                    <div class="stok-mini-stat-card">
                        <div class="stok-mini-stat-label">Riwayat Masuk / Keluar</div>
                        <div id="dtlAwalKeluar" class="stok-mini-stat-value-sm">-</div>
                    </div>

                    @if($canViewNilai ?? false)
                    <div class="stok-mini-stat-card">
                        <div class="stok-mini-stat-label">Estimasi Nilai Stok</div>
                        <div id="dtlNilaiTotal" class="stok-mini-stat-value">-</div>
                    </div>
                    @endif
                </div>

                {{-- Tabel Rincian Batch FIFO & FEFO --}}
                <div class="stok-batch-card">
                    <div class="stok-batch-card-header">
                        <div class="stok-batch-card-title">
                            <span>Rincian Batch FIFO &amp; FEFO</span>
                            <span id="dtlBatchCountBadge" class="stok-batch-count-badge">0 Batch</span>
                        </div>
                        <div class="stok-batch-note">
                            Urutan teratas wajib digunakan terlebih dahulu
                        </div>
                    </div>

                    <div class="stok-batch-table-scroll">
                        <table class="stok-batch-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center; width: 36px;">No</th>
                                    <th style="text-align: left;">Batch &amp; Grade</th>
                                    <th style="text-align: left;">Lokasi</th>
                                    <th style="text-align: left;">Masuk &amp; Exp</th>
                                    <th style="text-align: right;">Sisa Fisik</th>
                                    @if(($canViewNilai ?? false) || ($canViewHarga ?? false))
                                        <th style="text-align: right;">Nilai Stok</th>
                                    @endif
                                    <th style="text-align: center;">Status</th>
                                </tr>
                            </thead>
                            <tbody id="dtlBatchTbody">
                                {{-- Diisi secara dinamis oleh JavaScript --}}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ======================================================== --}}
    {{-- MODE 2: TABEL RINGKASAN PER BARANG (2-LEVEL)             --}}
    {{-- ======================================================== --}}
    @elseif ($viewType === 'summary')
    <div class="stok-main-card">
        <div class="stok-table-toolbar">
            <form action="{{ route('gudang.stok.index') }}" method="GET" class="stok-filter-form">
                <input type="hidden" name="view" value="summary">

                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama, kode komoditas..." class="stok-filter-input">

                <select name="gudang_id" class="stok-select-control" onchange="this.form.submit()">
                    <option value="">Semua Perusahaan / Cabang</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ $gudangId == $gdg->gudang_id ? 'selected' : '' }}>
                            {{ $gdg->display_name }}
                        </option>
                    @endforeach
                </select>

                <select name="jenis_barang_id" class="stok-select-control" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach ($jenisBarangList as $jb)
                        <option value="{{ $jb->jenis_barang_id }}" {{ ($jenisBarangId == $jb->jenis_barang_id) ? 'selected' : '' }}>
                            {{ $jb->jenis_barang_nm }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="stok-select-control" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="tersedia" {{ ($status == 'tersedia') ? 'selected' : '' }}>Tersedia</option>
                    <option value="menipis" {{ ($status == 'menipis') ? 'selected' : '' }}>Menipis</option>
                    <option value="habis" {{ ($status == 'habis') ? 'selected' : '' }}>Habis</option>
                    <option value="aman" {{ ($status == 'aman') ? 'selected' : '' }}>Aman (&gt; Min)</option>
                </select>

                <select name="fefo" class="stok-select-control" onchange="this.form.submit()">
                    <option value="">Semua FEFO</option>
                    <option value="expired" {{ (($fefoFilter ?? '') == 'expired') ? 'selected' : '' }}>Expired</option>
                    <option value="h7" {{ (($fefoFilter ?? '') == 'h7') ? 'selected' : '' }}>Exp &le; 7 Hari</option>
                    <option value="h30" {{ (($fefoFilter ?? '') == 'h30') ? 'selected' : '' }}>Exp &le; 30 Hari</option>
                    <option value="quarantine" {{ (($fefoFilter ?? '') == 'quarantine') ? 'selected' : '' }}>Karantina / Hold</option>
                    <option value="released" {{ (($fefoFilter ?? '') == 'released') ? 'selected' : '' }}>Released</option>
                </select>

                <button type="submit" class="btn-pill-dark btn-pill-sm">Filter</button>
                @if(!empty($search) || !empty($gudangId) || !empty($jenisBarangId) || !empty($status) || !empty($fefoFilter))
                    <a href="{{ route('gudang.stok.index', ['view' => 'summary']) }}" class="btn-pill-outline btn-pill-sm">Reset</a>
                @endif
            </form>

            <div class="stok-toolbar-meta">
                <span class="stok-total-text">
                    Total: <strong>{{ $summaryList->total() }}</strong> Komoditas
                </span>
                <div style="display: flex; gap: 0.35rem;">
                    <button type="button" class="btn-pill-outline btn-pill-sm" onclick="toggleAllBatches(true)">
                        Buka Semua Batch
                    </button>
                    <button type="button" class="btn-pill-outline btn-pill-sm" onclick="toggleAllBatches(false)">
                        Tutup Semua
                    </button>
                </div>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="stok-data-table">
                <thead>
                    <tr>
                        <th style="width: 36px; text-align: center;"></th>
                        <th style="text-align: left;">Kode</th>
                        <th style="text-align: left;">Nama Komoditas &amp; Kategori</th>
                        <th style="text-align: center;">Satuan</th>
                        <th style="text-align: right;">Min. Stok</th>
                        <th style="text-align: right;">Masuk</th>
                        <th style="text-align: right;">Keluar</th>
                        <th style="text-align: right;">Sisa Fisik</th>
                        @if($canViewNilai ?? false)
                            <th style="text-align: right;">Nilai Persediaan</th>
                        @endif
                        <th style="text-align: center;">Status</th>
                        <th style="text-align: center;">Batch</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summaryList as $item)
                        @php
                            $sisaQty = (float) $item->total_sisa_qty;
                            $qtyAwal = (float) $item->total_qty_awal;
                            $qtyKeluar = max(0, $qtyAwal - $sisaQty);
                            $minStok = (float) ($item->batas_minimum_qty ?? 0);
                            $isHabis = $sisaQty <= 0;
                            $isMenipis = !$isHabis && $minStok > 0 && $sisaQty <= $minStok;
                        @endphp
                        <tr class="stok-row-hover" style="cursor: pointer;" onclick="toggleBatchRow({{ $item->barang_id }})">
                            <td style="text-align: center;">
                                <span id="icon-chevron-{{ $item->barang_id }}" style="display: inline-flex; color: #64748b; transition: transform 0.2s;">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </span>
                            </td>
                            <td style="font-family: ui-monospace, monospace; font-weight: 700; color: #0f172a;">{{ $item->barang_cd }}</td>
                            <td>
                                <strong style="color: #0f172a;">{{ $item->barang_nm }}</strong>
                                <span style="display: block; font-size: 0.725rem; color: #64748b; font-weight: 500;">
                                    {{ $item->jenisBarang?->jenis_barang_nm ?? 'Komoditas Umum' }}
                                </span>
                            </td>
                            <td style="text-align: center;">{{ $item->satuanDasar?->satuan_nm }}</td>
                            <td style="text-align: right; color: #64748b;">{{ $minStok > 0 ? number_format($minStok, 0, ',', '.') : '-' }}</td>
                            <td style="text-align: right;">{{ number_format($qtyAwal, 2, ',', '.') }}</td>
                            <td style="text-align: right; color: #64748b;">{{ number_format($qtyKeluar, 2, ',', '.') }}</td>
                            <td style="text-align: right; font-weight: 700; color: {{ $isHabis ? '#94a3b8' : ($isMenipis ? '#b45309' : '#0f172a') }};">
                                {{ number_format($sisaQty, 2, ',', '.') }}
                            </td>
                            @if($canViewNilai ?? false)
                                <td style="text-align: right; font-weight: 700; color: #0f172a;">Rp {{ number_format((float) $item->total_sisa_nilai, 0, ',', '.') }}</td>
                            @endif
                            <td style="text-align: center;">
                                @if ($isHabis)
                                    <span class="stok-pill-badge stok-pill-habis"><span class="dot"></span><span>Habis</span></span>
                                @elseif ($isMenipis)
                                    <span class="stok-pill-badge stok-pill-menipis"><span class="dot"></span><span>Menipis</span></span>
                                @else
                                    <span class="stok-pill-badge stok-pill-aman"><span class="dot"></span><span>Aman</span></span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                <span class="stok-pill-badge stok-pill-neutral">
                                    <span class="dot"></span><span>{{ $item->active_batch_count }} Batch</span>
                                </span>
                            </td>
                            <td style="text-align: right;" onclick="event.stopPropagation();">
                                <a href="{{ route('gudang.stok.ledger', ['barang_id' => $item->barang_id, 'gudang_id' => $gudangId]) }}" class="btn-pill-outline btn-pill-sm">
                                    Kartu &rarr;
                                </a>
                            </td>
                        </tr>

                        {{-- Drawer Sub-tabel Batch --}}
                        <tr id="drawer-batch-{{ $item->barang_id }}" class="stok-drawer-row">
                            <td colspan="{{ ($canViewNilai ?? false) ? 12 : 11 }}" style="padding: 0.75rem 1.25rem;">
                                <div class="stok-drawer-box">
                                    <table class="stok-drawer-table">
                                        <thead>
                                            <tr>
                                                <th style="text-align: left;">No. Batch</th>
                                                <th style="text-align: center; width: 85px;">Grade</th>
                                                <th style="text-align: left;">Perusahaan / Lokasi</th>
                                                <th style="text-align: left;">Tgl Terima</th>
                                                <th style="text-align: right;">Sisa Qty</th>
                                                @if($canViewHarga ?? false)
                                                    <th style="text-align: right;">Harga Satuan</th>
                                                @endif
                                                @if($canViewNilai ?? false)
                                                    <th style="text-align: right;">Total Nilai</th>
                                                @endif
                                                <th style="text-align: center;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($item->stokBatches as $b)
                                                <tr>
                                                    <td>
                                                        <span class="batch-clickable" onclick="showBatchDetailModal('{{ $b->batch_no }}', {{ $b->barang_id }})" title="Klik untuk menelusuri isi detail &amp; riwayat batch">
                                                            {{ $b->batch_no }}
                                                        </span>
                                                    </td>
                                                    <td style="text-align: center;">
                                                        @php $gBadge = \App\Models\MasterData\MstBarang::resolveGradeBadge($b->grade_cd); @endphp
                                                        <span class="stok-pill-badge stok-pill-grade-{{ $gBadge['tone'] }}"><span class="dot"></span><span>{{ $gBadge['label'] }}</span></span>
                                                    </td>
                                                    <td>{{ $b->gudang?->gudang_nm ?? '-' }}</td>
                                                    <td style="color: #64748b;">{{ $b->created_at ? $b->created_at->format('d/m/Y') : '-' }}</td>
                                                    <td style="text-align: right; font-weight: 700; color: {{ (float)$b->sisa_qty <= 0 ? '#94a3b8' : '#0f172a' }};">
                                                        {{ number_format((float)$b->sisa_qty, 2, ',', '.') }}
                                                    </td>
                                                    @if($canViewHarga ?? false)
                                                        <td style="text-align: right;">Rp {{ number_format((float)$b->harga_satuan, 0, ',', '.') }}</td>
                                                    @endif
                                                    @if($canViewNilai ?? false)
                                                        <td style="text-align: right; font-weight: 700;">Rp {{ number_format((float)$b->sisa_qty * (float)$b->harga_satuan, 0, ',', '.') }}</td>
                                                    @endif
                                                    <td style="text-align: center;">
                                                        @if ((float)$b->sisa_qty <= 0)
                                                            <span class="stok-pill-badge stok-pill-habis"><span class="dot"></span><span>Habis</span></span>
                                                        @else
                                                            <span class="stok-pill-badge stok-pill-aman"><span class="dot"></span><span>Tersedia</span></span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="{{ 6 + (($canViewHarga ?? false) ? 1 : 0) + (($canViewNilai ?? false) ? 1 : 0) }}" style="text-align: center; padding: 1rem; color: #94a3b8;">Belum ada riwayat batch untuk barang ini.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ ($canViewNilai ?? false) ? 12 : 11 }}" style="text-align: center; padding: 2.5rem; color: #64748b;">Tidak ada data komoditas stok ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($summaryList->hasPages())
            <div class="stok-pagination-footer">
                {{ $summaryList->withQueryString()->links() }}
            </div>
        @endif
    </div>

    {{-- ======================================================== --}}
    {{-- MODE 3: DETAIL SHEET PER-BATCH (FLAT FORMAT)             --}}
    {{-- ======================================================== --}}
    @else
    <div class="stok-main-card">
        <div class="stok-table-toolbar">
            <form action="{{ route('gudang.stok.index') }}" method="GET" class="stok-filter-form">
                <input type="hidden" name="view" value="batch">

                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nomor batch, kode atau nama..." class="stok-filter-input">

                <select name="gudang_id" class="stok-select-control" onchange="this.form.submit()">
                    <option value="">Semua Perusahaan / Cabang</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ $gudangId == $gdg->gudang_id ? 'selected' : '' }}>
                            {{ $gdg->display_name }}
                        </option>
                    @endforeach
                </select>

                <select name="jenis_barang_id" class="stok-select-control" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach ($jenisBarangList as $jb)
                        <option value="{{ $jb->jenis_barang_id }}" {{ ($jenisBarangId == $jb->jenis_barang_id) ? 'selected' : '' }}>
                            {{ $jb->jenis_barang_nm }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="stok-select-control" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="tersedia" {{ ($status == 'tersedia') ? 'selected' : '' }}>Tersedia</option>
                    <option value="habis" {{ ($status == 'habis') ? 'selected' : '' }}>Habis</option>
                </select>

                <select name="fefo" class="stok-select-control" onchange="this.form.submit()">
                    <option value="">Semua FEFO</option>
                    <option value="expired" {{ (($fefoFilter ?? '') == 'expired') ? 'selected' : '' }}>Expired</option>
                    <option value="h7" {{ (($fefoFilter ?? '') == 'h7') ? 'selected' : '' }}>Exp &le; 7 Hari</option>
                    <option value="h30" {{ (($fefoFilter ?? '') == 'h30') ? 'selected' : '' }}>Exp &le; 30 Hari</option>
                    <option value="quarantine" {{ (($fefoFilter ?? '') == 'quarantine') ? 'selected' : '' }}>Karantina / Hold</option>
                    <option value="released" {{ (($fefoFilter ?? '') == 'released') ? 'selected' : '' }}>Released</option>
                </select>

                <button type="submit" class="btn-pill-dark btn-pill-sm">Filter</button>
                @if(!empty($search) || !empty($gudangId) || !empty($jenisBarangId) || !empty($status) || !empty($fefoFilter))
                    <a href="{{ route('gudang.stok.index', ['view' => 'batch']) }}" class="btn-pill-outline btn-pill-sm">Reset</a>
                @endif
            </form>

            <span class="stok-total-text">
                Total: <strong>{{ $stokList->total() }}</strong> Baris Lot Batch
            </span>
        </div>

        <div style="overflow-x: auto;">
            <table class="stok-data-table">
                <thead>
                    <tr>
                        <th style="text-align: left;">Kode Batch</th>
                        <th style="text-align: left;">Kode Komoditas</th>
                        <th style="text-align: left;">Nama Komoditas &amp; Gudang</th>
                        <th style="text-align: right;">Qty Awal</th>
                        @if($canViewHarga ?? false)
                            <th style="text-align: right;">Harga Satuan</th>
                        @endif
                        <th style="text-align: right;">Qty Keluar</th>
                        <th style="text-align: right;">Sisa Qty</th>
                        @if($canViewNilai ?? false)
                            <th style="text-align: right;">Sisa Nilai</th>
                        @endif
                        <th style="text-align: center;">Status</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stokList as $b)
                        @php
                            $isHabis = (float) $b->sisa_qty <= 0;
                            $qtyAwal = (float) ($b->qty_awal > 0 ? $b->qty_awal : $b->sisa_qty);
                            $qtyKeluar = max(0, $qtyAwal - (float) $b->sisa_qty);
                        @endphp
                        <tr class="stok-row-hover" style="background: {{ $isHabis ? '#fafafa' : '#ffffff' }};">
                            <td>
                                <span class="batch-clickable" onclick="showBatchDetailModal('{{ $b->batch_no }}', {{ $b->barang_id }})" title="Klik untuk menelusuri isi detail &amp; riwayat batch">
                                    {{ $b->batch_no }}
                                </span>
                                @php
                                    $stBatch = strtoupper($b->status_batch ?? 'RELEASED');
                                @endphp
                                @if ($stBatch !== 'RELEASED')
                                    <div style="margin-top: 0.25rem;">
                                        @if ($stBatch === 'EXPIRED')
                                            <span class="stok-badge-status stok-badge-expired"><span class="dot"></span><span>Expired</span></span>
                                        @elseif ($stBatch === 'QUARANTINE')
                                            <span class="stok-badge-status stok-badge-quarantine"><span class="dot"></span><span>Karantina</span></span>
                                        @else
                                            <span class="stok-badge-status stok-badge-hold"><span class="dot"></span><span>{{ ucfirst(strtolower($stBatch)) }}</span></span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td style="font-family: ui-monospace, monospace;">{{ $b->barang?->barang_cd }}</td>
                            <td>
                                <strong style="color: #0f172a;">{{ $b->barang?->barang_nm }}</strong>
                                <div style="font-size: 0.725rem; color: #64748b; margin-top: 0.1rem;">
                                    <span>{{ $b->gudang?->gudang_nm }}</span>
                                    @if($b->barang?->jenisBarang)
                                        &bull; <span>{{ $b->barang->jenisBarang->jenis_barang_nm }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: right;">{{ number_format($qtyAwal, 2, ',', '.') }}</td>
                            @if($canViewHarga ?? false)
                                <td style="text-align: right;">Rp {{ number_format((float)$b->harga_satuan, 0, ',', '.') }}</td>
                            @endif
                            <td style="text-align: right; color: #64748b;">{{ number_format($qtyKeluar, 2, ',', '.') }}</td>
                            <td style="text-align: right; font-weight: 700; color: {{ $isHabis ? '#94a3b8' : '#0f172a' }};">
                                {{ number_format((float)$b->sisa_qty, 2, ',', '.') }}
                            </td>
                            @if($canViewNilai ?? false)
                                <td style="text-align: right; font-weight: 700; color: #0f172a;">
                                    Rp {{ number_format((float)$b->sisa_qty * (float)$b->harga_satuan, 0, ',', '.') }}
                                </td>
                            @endif
                            <td style="text-align: center;">
                                @if ($isHabis)
                                    <span class="stok-pill-badge stok-pill-habis"><span class="dot"></span><span>Habis</span></span>
                                @else
                                    <span class="stok-pill-badge stok-pill-aman"><span class="dot"></span><span>Tersedia</span></span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                @php
                                    $batchMenuId = 'dropdown-batch-' . $b->stok_id;
                                    $stBatchRow = strtoupper($b->status_batch ?? 'RELEASED');
                                    $isQuarantinedRow = in_array($stBatchRow, ['QUARANTINE', 'HOLD'], true);
                                @endphp
                                <button type="button"
                                        class="btn-action-trigger"
                                        onclick="toggleSmartActionDropdown(this, event, '{{ $batchMenuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $batchMenuId }}" class="action-dropdown-menu">
                                    <button type="button" class="action-dropdown-item" onclick="showBatchDetailModal('{{ $b->batch_no }}', {{ $b->barang_id }})">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                                        <span>Dossier Batch</span>
                                    </button>
                                    <a href="{{ route('gudang.stok.ledger', ['barang_id' => $b->barang_id, 'gudang_id' => $b->gudang_id]) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Buku Kartu Stok</span>
                                    </a>
                                    @if (!$isHabis)
                                        @if ($isQuarantinedRow)
                                            <button type="button" class="action-dropdown-item" onclick="openBatchStatusModal({{ $b->stok_id }}, '{{ $b->batch_no }}', 'RELEASED')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>Lepas Karantina</span>
                                            </button>
                                        @else
                                            <button type="button" class="action-dropdown-item danger-item" onclick="openBatchStatusModal({{ $b->stok_id }}, '{{ $b->batch_no }}', 'QUARANTINE')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                <span>Karantina Batch</span>
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 8 + (($canViewHarga ?? false) ? 1 : 0) + (($canViewNilai ?? false) ? 1 : 0) }}" style="text-align: center; padding: 2.5rem; color: #64748b;">Tidak ada data batch ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($stokList->hasPages())
            <div class="stok-pagination-footer">
                {{ $stokList->withQueryString()->links() }}
            </div>
        @endif
    </div>
    @endif

</div>

@include('gudang.stok.partials.modal-batch-detail')
@include('gudang.stok.partials.modal-batch-status')

@push('scripts')
    <script>
        window.stokIndexConfig = {
            ledgerUrl: "{{ route('gudang.stok.ledger') }}",
            batchStatusBaseUrl: "{{ url('gudang/stok/batch/__ID__/status') }}",
            csrfToken: "{{ csrf_token() }}",
            firstItem: @json($firstItemJson ?? null),
            canViewHarga: @json($canViewHarga ?? false),
            canViewNilai: @json($canViewNilai ?? false)
        };
    </script>
    <script src="{{ asset('js/gudang/stok/batch-detail-modal.js') }}?v={{ file_exists(public_path('js/gudang/stok/batch-detail-modal.js')) ? filemtime(public_path('js/gudang/stok/batch-detail-modal.js')) : time() }}"></script>
    <script src="{{ asset('js/gudang/stok/stok-index.js') }}?v={{ file_exists(public_path('js/gudang/stok/stok-index.js')) ? filemtime(public_path('js/gudang/stok/stok-index.js')) : time() }}"></script>
@endpush

@endsection

@extends('layouts.app')

@section('title', 'Modul Pengemasan & HPP Barang Jadi (Packaging) - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-index.css') }}?v={{ filemtime(public_path('css/produksi/produksi-index.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/packaging/packaging-index.css') }}?v={{ filemtime(public_path('css/produksi/packaging/packaging-index.css')) }}">
@endpush

@section('content')
<div class="packaging-index-container">
    {{-- Header Halaman (Seragam dengan Pencatatan Hasil Produksi) --}}
    <div style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <div>
            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Produksi</div>
            <h1 style="font-size: 1.625rem; font-weight: 700; color: #0f172a; margin: 0; letter-spacing: -0.025em; line-height: 1.25;">
                Riwayat Pengemasan Barang Jadi (FG)
            </h1>
            <p style="margin: 0.35rem 0 0 0; font-size: 0.8125rem; color: #64748b; line-height: 1.45;">
                Monitoring hasil pengemasan (FG) dari Form Packaging, verifikasi penerimaan gudang, dan histori konversi WIP.
            </p>
        </div>

        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <a id="btnExportPackagingExcel"
               href="{{ route('produksi.packaging.export-excel', request()->all()) }}"
               class="btn-pill-outline"
               title="Download data riwayat pengemasan format Excel (.xlsx)">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Export Excel</span>
            </a>

            @if(Auth::user()->canCreateProduksi() || Auth::user()->canCreatePackaging())
                <button type="button"
                        onclick="document.getElementById('modal-import-packaging').style.display='flex'"
                        class="btn-pill-outline"
                        title="Import data riwayat pengemasan dari berkas Excel">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Import Excel</span>
                </button>
            @endif
        </div>
    </div>



    {{-- 4 KARTU METRIK EKSEKUTIF (SERAGAM 100% DENGAN REKAP PRODUKSI & MODUL LAIN) --}}
    <div class="executive-stat-grid">
        {{-- METRIK 1: TOTAL DOKUMEN --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        Total Dokumen
                    </span>
                    <div class="executive-stat-value">
                        {{ number_format($metrics['total_dokumen'], 0, ',', '.') }}
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #334155;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Siklus pengemasan tercatat
            </div>
        </div>

        {{-- METRIK 2: HASIL KEMAS FINISH GOOD --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        Hasil Kemas (FG)
                    </span>
                    <div class="executive-stat-value">
                        {{ number_format($metrics['total_karton'], 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Karton</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #334155;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Siap jual di gudang barang jadi
            </div>
        </div>

        {{-- METRIK 3: TOTAL CURAH (WIP) TERPAKAI --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        Curah WIP Terpakai
                    </span>
                    <div class="executive-stat-value">
                        {{ number_format($metrics['total_wip_kg'] ?? 0, 1, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #334155;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Keripik curah terkonversi
            </div>
        </div>

        {{-- METRIK 4: TOTAL HASIL ECERAN (PCS) --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        Hasil Kemas (Eceran)
                    </span>
                    <div class="executive-stat-value" style="color: #0f172a;">
                        {{ number_format($metrics['total_pcs'] ?? 0, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Pcs</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #334155;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Akumulasi unit pack kecil
            </div>
        </div>
    </div>

    {{-- Filter Toolbar (PO-Style Status Pills + Live Smart Search + Rentang Tanggal — Seragam dengan Hasil Produksi) --}}
    @php
        $sc = $statusCounts ?? ['ALL' => 0, 'PENDING_VERIF' => 0, 'REVISI' => 0, 'POSTED' => 0, 'VOID' => 0];
        $curStatus = $filters['status_cd'] ?? '';
        $todayStr = date('Y-m-d');
        $sevenDaysAgoStr = date('Y-m-d', strtotime('-6 days'));
        $monthStartStr = date('Y-m-01');
        $monthEndStr = date('Y-m-t');
        $fDari = $filters['tgl_dari'] ?? '';
        $fSampai = $filters['tgl_sampai'] ?? '';
        $curPeriode = 'all';
        if ($fDari === $todayStr && $fSampai === $todayStr) {
            $curPeriode = 'today';
        } elseif ($fDari === $sevenDaysAgoStr && $fSampai === $todayStr) {
            $curPeriode = '7d';
        } elseif ($fDari === $monthStartStr && $fSampai === $monthEndStr) {
            $curPeriode = 'month';
        } elseif ($fDari !== '' || $fSampai !== '') {
            $curPeriode = 'custom';
        }
        $baseStatusQuery = array_filter([
            'search'     => $filters['search'] ?? null,
            'tgl_dari'   => $fDari ?: null,
            'tgl_sampai' => $fSampai ?: null,
        ]);
    @endphp
    <div class="card" style="margin-bottom: 1.25rem; overflow: visible;">
        <div class="po-control-bar" style="overflow: visible;">
            {{-- Status Pills --}}
            <div class="po-tabs-row">
                <div class="po-status-pills" id="packagingStatusPills">
                    @foreach([
                        ['key' => '',              'label' => 'Semua',            'count' => $sc['ALL'] ?? 0,           'badgeClass' => ''],
                        ['key' => 'PENDING_VERIF', 'label' => 'Belum Verifikasi', 'count' => $sc['PENDING_VERIF'] ?? 0, 'badgeClass' => (($sc['PENDING_VERIF'] ?? 0) > 0 ? 'badge-amber-alert' : 'badge-amber')],
                        ['key' => 'REVISI',        'label' => 'Perlu Cek Ulang',  'count' => $sc['REVISI'] ?? 0,        'badgeClass' => (($sc['REVISI'] ?? 0) > 0 ? 'badge-red-alert' : '')],
                        ['key' => 'POSTED',        'label' => 'Terverifikasi',    'count' => $sc['POSTED'] ?? 0,        'badgeClass' => ''],
                    ] as $stPill)
                        @php
                            $isStActive = $curStatus === $stPill['key'];
                            $pillParams = $stPill['key'] === '' ? $baseStatusQuery : array_merge($baseStatusQuery, ['status_cd' => $stPill['key']]);
                        @endphp
                        <a href="{{ route('produksi.packaging.index', $pillParams) }}"
                           class="po-status-tab {{ $isStActive ? 'active' : '' }}">
                            <span>{{ $stPill['label'] }}</span>
                            <span class="badge-count {{ $stPill['badgeClass'] }}">{{ number_format((int) $stPill['count'], 0, ',', '.') }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Filter Form Row --}}
            <form method="GET" action="{{ route('produksi.packaging.index') }}" id="packagingFilterForm" class="po-filter-form">
                <input type="hidden" id="pckFilterStatus" name="status_cd" value="{{ $curStatus }}">

                <div class="po-search-wrapper pck-smart-search-wrap" style="position: relative;">
                    <span class="po-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text"
                           id="pckSmartSearchInput"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           autocomplete="off"
                           placeholder="Cari No. PCK, Batch, Produk FG, WIP, atau SPK..."
                           class="po-search-input">
                    <div id="pckSmartSearchList" style="display: none; position: absolute; left: 0; right: 0; top: 100%; margin-top: 3px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 12px 24px rgba(15, 23, 42, 0.14); max-height: 240px; overflow-y: auto; z-index: 60;"></div>
                </div>

                <select class="po-select-control" id="pckQuickPeriode" onchange="applyPackagingQuickPeriode(this.value)" title="Periode Cepat">
                    <option value="all" {{ $curPeriode === 'all' ? 'selected' : '' }}>Semua Periode</option>
                    <option value="today" {{ $curPeriode === 'today' ? 'selected' : '' }}>Hari Ini</option>
                    <option value="7d" {{ $curPeriode === '7d' ? 'selected' : '' }}>7 Hari Terakhir</option>
                    <option value="month" {{ $curPeriode === 'month' ? 'selected' : '' }}>Bulan Ini</option>
                    @if($curPeriode === 'custom')
                        <option value="custom" selected>Rentang Kustom</option>
                    @endif
                </select>

                <input type="date" name="tgl_dari" id="pckFilterTglDari" class="po-date-control" value="{{ $fDari }}" title="Tanggal Dari">
                <input type="date" name="tgl_sampai" id="pckFilterTglSampai" class="po-date-control" value="{{ $fSampai }}" title="Tanggal Sampai">

                <a href="{{ route('produksi.packaging.index') }}" class="btn-po-reset">Reset</a>
            </form>
        </div>
    </div>

    {{-- TABEL DATA HASIL PENGEMASAN (IDENTIK DENGAN TABEL HASIL PRODUKSI) --}}
    <div id="packagingTableWrapper" class="card" style="margin-bottom: 1.5rem; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 8px;">
        <div style="overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse; margin: 0; font-size: 0.85rem;">
                <thead style="background: #f8fafc; color: #475569; font-weight: 700; border-bottom: 1px solid #e2e8f0;">
                    <tr>
                        <th style="padding: 0.75rem 0.75rem; width: 48px; text-align: center;">NO</th>
                        <th style="padding: 0.75rem 1rem; min-width: 210px; text-align: left;">DOKUMEN &amp; TANGGAL</th>
                        <th style="padding: 0.75rem 1rem; min-width: 195px; text-align: left;">PRODUK JADI (FG) &amp; GUDANG</th>
                        <th style="padding: 0.75rem 1rem; min-width: 220px; text-align: left;">WIP &amp; BAHAN TERPAKAI</th>
                        <th style="padding: 0.75rem 1rem; width: 135px; text-align: left;">SETOR PACKING</th>
                        <th style="padding: 0.75rem 1rem; width: 135px; text-align: left;">TERIMA GUDANG</th>
                        <th style="padding: 0.75rem 1rem; text-align: center; width: 90px;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dataList as $index => $row)
                        @php
                            $menuId = 'actionMenu_' . $row->pack_id;
                            $isEven = ($index % 2 === 1);
                            $rowBg = $isEven ? '#f8fafc' : '#ffffff';
                            $wipList = $row->details->filter(fn($d) => strtoupper($d->kategori_bahan) === 'WIP');
                            $bumbuList = $row->details->filter(fn($d) => strtoupper($d->kategori_bahan) === 'BUMBU' && (float) $d->qty_aktual > 0);
                            $isFinal = $row->isHppFinal();
                            $canCalc = $row->canCalculateHpp();
                        @endphp
                        <tr class="prod-main-row" style="background: {{ $rowBg }}; border-bottom: 1px solid #e2e8f0; transition: background 0.15s ease;">
                            {{-- 1. No --}}
                            <td style="padding: 0.75rem 0.75rem; text-align: center; color: #64748b; font-size: 0.825rem; vertical-align: top;">
                                {{ $dataList->firstItem() + $index }}
                            </td>

                            {{-- 2. Dokumen, Status, Tanggal & Batch --}}
                            <td style="padding: 0.75rem 1rem; vertical-align: top;">
                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <a href="{{ route('produksi.packaging.show', $row->pack_id) }}" style="font-weight: 700; color: {{ $row->status_cd === 'VOID' ? '#94a3b8; text-decoration: line-through;' : '#0f172a; text-decoration: none;' }} font-size: 0.86rem;">
                                        {{ $row->pack_no }}
                                    </a>
                                    @if($row->status_cd === 'VOID')
                                        <span style="font-size: 0.68rem; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 1px 6px; border-radius: 4px; font-weight: 700;">
                                            VOID
                                        </span>
                                    @elseif(($row->verif_status ?? '') === 'REVISI')
                                        <span style="font-size: 0.68rem; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 1px 6px; border-radius: 4px; font-weight: 700;">
                                            Perlu Cek Ulang
                                        </span>
                                    @elseif($row->status_cd === 'PENDING_VERIF')
                                        <span style="font-size: 0.68rem; background: #fffbeb; color: #92400e; border: 1px solid #fde68a; padding: 1px 6px; border-radius: 4px; font-weight: 700;">
                                            Menunggu Gudang
                                        </span>
                                    @else
                                        <span style="font-size: 0.68rem; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; padding: 1px 6px; border-radius: 4px; font-weight: 700;">
                                            Terverifikasi
                                        </span>
                                    @endif
                                    @if($bumbuList->isNotEmpty())
                                        <span style="font-size: 0.68rem; background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; padding: 1px 6px; border-radius: 4px; font-weight: 700;" title="Proses Pengemasan + Pembumbuan (Seasoning)">
                                            Seasoning
                                        </span>
                                    @endif
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; margin-top: 0.3rem; font-size: 0.76rem; color: #64748b;">
                                    <span style="font-weight: 600; color: #475569;">{{ date('d/m/Y', strtotime($row->pack_tgl)) }}</span>
                                    @if($row->shift)
                                        <span>&bull; Shift {{ $row->shift }}</span>
                                    @endif
                                    @if($row->batch_no)
                                        <span style="font-family: monospace; font-size: 0.72rem; font-weight: 700; color: #334155; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 1px 6px; border-radius: 4px;">
                                            Batch: {{ $row->batch_no }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- 3. Produk Jadi (FG) & Gudang Simpan --}}
                            <td style="padding: 0.75rem 1rem; vertical-align: top;">
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.85rem;">
                                    {{ $row->barangJadi?->barang_nm ?? '-' }}
                                </div>
                                <div style="font-size: 0.73rem; color: #64748b; margin-top: 2px;">
                                    {{ $row->barangJadi?->barang_cd ?? '-' }}
                                    @if($row->isi_per_karton_pcs > 1)
                                        &bull; {{ number_format($row->isi_per_karton_pcs, 0) }} Pcs/Ktn
                                    @endif
                                </div>
                                <div style="font-size: 0.73rem; color: #475569; margin-top: 3px;">
                                    {{ $row->gudang?->gudang_nm ?? 'Gudang FG' }}
                                </div>
                            </td>

                            {{-- WIP & Bahan Terpakai --}}
                            <td style="padding: 0.75rem 1rem; vertical-align: top;">
                                @if($wipList->isNotEmpty())
                                    @foreach($wipList as $wip)
                                        <div style="font-size: 0.8rem; font-weight: 600; color: #0f172a; margin-bottom: 2px;">
                                            {{ $wip->barang?->barang_nm ?? 'Keripik Curah' }} ({{ number_format($wip->qty_aktual, 1, ',', '.') }} kg)
                                            @if($wip->batch_no)
                                                <span style="font-size: 0.6875rem; color: #64748b; font-weight: normal; font-family: monospace;">[{{ $wip->batch_no }}]</span>
                                            @endif
                                        </div>
                                    @endforeach
                                    @if($wipList->count() > 1)
                                        <div style="font-size: 0.725rem; font-weight: 700; color: #0369a1; border-top: 1px dashed #cbd5e1; padding-top: 2px; margin-top: 2px;">
                                            Total Curah: {{ number_format($wipList->sum('qty_aktual'), 1, ',', '.') }} kg
                                        </div>
                                    @endif
                                @else
                                    <div style="font-size: 0.8rem; color: #94a3b8;">-</div>
                                @endif

                                @if($bumbuList->isNotEmpty())
                                    @foreach($bumbuList as $bmb)
                                        <div style="font-size: 0.74rem; color: #475569; margin-top: 2px;">
                                            Seasoning: <strong style="color: #0f172a;">{{ $bmb->barang?->barang_nm ?? 'Bumbu' }}</strong> ({{ number_format($bmb->qty_aktual, 1, ',', '.') }} kg)
                                        </div>
                                    @endforeach
                                @endif

                                @if($row->produksi)
                                    <div style="margin-top: 0.25rem;">
                                        <a href="{{ route('produksi.show', $row->produksi->produksi_id) }}" style="display: inline-flex; align-items: center; gap: 0.25rem; font-size: 0.68rem; font-weight: 700; color: #334155; background: #f8fafc; padding: 0.1rem 0.45rem; border-radius: 4px; text-decoration: none; border: 1px solid #cbd5e1;" title="Lihat Dokumen Hasil Masak Dapur">
                                            <span>SPK {{ $row->produksi->produksi_no }}</span>
                                            @if($row->produksi->shift)
                                                <span>&bull; Shift {{ $row->produksi->shift }}</span>
                                            @endif
                                        </a>
                                    </div>
                                @else
                                    <span style="font-size: 0.7rem; color: #94a3b8;">Konsumsi Bebas / Gudang</span>
                                @endif
                            </td>

                            {{-- 5. Setor Packing --}}
                            <td style="padding: 0.75rem 1rem; text-align: left; vertical-align: top;">
                                <div style="font-weight: 800; color: #0f172a; font-size: 0.9rem;">
                                    {{ number_format($row->hasil_karton_qty, 0, ',', '.') }} <span style="font-size: 0.725rem; font-weight: 600; color: #64748b;">Ktn</span>
                                </div>
                                <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                                    {{ number_format($row->hasil_pcs_qty, 0, ',', '.') }} Pcs
                                    @if($row->hasil_pack_qty > 0)
                                        <span style="color: #475569; font-weight: 600; display: block;" title="Sisa pack di ruang kemas (Buffer)">+{{ number_format($row->hasil_pack_qty, 0) }} Pack Sisa</span>
                                    @endif
                                    @if($row->tarik_pack_lalu_qty > 0)
                                        <span style="color: #64748b; font-weight: 600; font-size: 0.66rem; display: block;" title="Menggabungkan sisa pack sesi sebelumnya">(Pakai {{ number_format($row->tarik_pack_lalu_qty, 0) }} Pack lalu)</span>
                                    @endif
                                </div>
                            </td>

                            {{-- 6. Terima Gudang --}}
                            <td style="padding: 0.75rem 1rem; text-align: left; vertical-align: top;">
                                @if($row->status_cd === 'VOID')
                                    <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                @elseif($row->isVerified() && $row->qty_terima_gudang !== null)
                                    @php $selKtn = (float) ($row->selisih_karton ?? 0); @endphp
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.9rem;">
                                        {{ number_format((float) $row->qty_terima_gudang, 0, ',', '.') }} <span style="font-size: 0.725rem; font-weight: 600; color: #64748b;">Ktn</span>
                                    </div>
                                    @if(abs($selKtn) > 0.0001)
                                        <div style="font-size: 0.72rem; font-weight: 700; color: {{ $selKtn < 0 ? '#dc2626' : '#334155' }}; margin-top: 2px;">
                                            Selisih: {{ $selKtn > 0 ? '+' : '' }}{{ number_format($selKtn, 0, ',', '.') }} Ktn
                                        </div>
                                    @else
                                        <div style="font-size: 0.72rem; font-weight: 600; color: #166534; margin-top: 2px;">
                                            Sesuai
                                        </div>
                                    @endif
                                @elseif(($row->verif_status ?? '') === 'REVISI')
                                    <div style="font-size: 0.76rem; font-weight: 700; color: #991b1b;">Perlu Cek Ulang</div>
                                @else
                                    <div style="font-size: 0.76rem; color: #94a3b8; font-weight: 600;">Menunggu</div>
                                @endif
                            </td>

                            {{-- Aksi Dropdown --}}
                            <td style="padding: 0.75rem 1rem; text-align: center; vertical-align: top; position: relative;">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('produksi.packaging.show', $row->pack_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Lihat Bukti Hasil Kemas</span>
                                    </a>

                                    @if($row->status_cd === 'POSTED')
                                        @if(!$isFinal && (Auth::user()->canCreateProduksi() || Auth::user()->canCreatePackaging()))
                                            <div class="action-dropdown-divider"></div>
                                            <button type="button" class="action-dropdown-item danger-item" 
                                                    onclick="openVoidPackagingModal({{ $row->pack_id }}, '{{ $row->pack_no }}', '{{ addslashes($row->barangJadi?->barang_nm ?? '') }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Batalkan (Void)</span>
                                            </button>
                                        @elseif($isFinal)
                                            <div class="action-dropdown-divider"></div>
                                            <div style="padding: 0.35rem 0.75rem; font-size: 0.7rem; color: #64748b; background: #f8fafc; display: flex; align-items: center; gap: 5px;">
                                                <svg width="12" height="12" fill="none" stroke="#059669" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                <span>Terkunci (HPP Final)</span>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
                                    <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <span style="font-weight: 600; font-size: 0.95rem; color: #64748b;">Belum ada dokumen pengemasan yang tercatat</span>
                                    <span style="font-size: 0.8rem; color: #94a3b8;">Data pengemasan akan otomatis muncul di sini setelah operator mengirim laporan melalui menu <strong>Form Packaging</strong>.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination (Model Modern Monokrom Seragam Portal Pimpinan & Hasil Produksi) --}}
        @if($dataList->total() > 0)
            @php
                $curPerPage = (int) ($perPage ?? request('per_page', 10));
                $baseQuery = request()->except(['page', 'per_page']);
                $curPage = $dataList->currentPage();
                $lastPg = $dataList->lastPage();
                $pgStart = max(1, $curPage - 1);
                $pgEnd = min($lastPg, $curPage + 1);
                if ($curPage <= 2) {
                    $pgEnd = min($lastPg, 4);
                }
                if ($curPage >= $lastPg - 1) {
                    $pgStart = max(1, $lastPg - 3);
                }
            @endphp
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 0.85rem 1.25rem; background: #ffffff; border-top: 1px solid #e2e8f0;">
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; font-size: 0.8125rem; color: #64748b;">
                    <span>
                        Menampilkan <strong style="color: #0f172a;">{{ $dataList->firstItem() ?? 0 }}&ndash;{{ $dataList->lastItem() ?? 0 }}</strong> dari <strong style="color: #0f172a;">{{ number_format($dataList->total(), 0, ',', '.') }}</strong> dokumen
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 0.4rem;">
                        <span>Baris:</span>
                        <select aria-label="Jumlah baris per halaman" onchange="window.location.href = this.value" style="height: 30px; padding: 0 0.55rem; font-size: 0.8rem; font-weight: 700; color: #0f172a; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 7px; cursor: pointer; outline: none;">
                            @foreach ([10, 25, 50] as $optPerPage)
                                <option value="{{ request()->url() . '?' . http_build_query(array_merge($baseQuery, ['per_page' => $optPerPage, 'page' => 1])) }}" {{ $curPerPage === $optPerPage ? 'selected' : '' }}>
                                    {{ $optPerPage }}
                                </option>
                            @endforeach
                        </select>
                    </span>
                </div>

                <div style="display: inline-flex; align-items: center; gap: 0.3rem;">
                    @if ($dataList->onFirstPage())
                        <span aria-disabled="true" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #f1f5f9; background: #ffffff; color: #cbd5e1; font-size: 0.85rem; cursor: not-allowed;">&lsaquo;</span>
                    @else
                        <a href="{{ $dataList->appends(request()->query())->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.85rem; text-decoration: none;">&lsaquo;</a>
                    @endif

                    @if ($pgStart > 1)
                        <a href="{{ $dataList->appends(request()->query())->url(1) }}" style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 600; text-decoration: none;">1</a>
                        @if ($pgStart > 2)
                            <span style="padding: 0 0.25rem; color: #94a3b8; font-size: 0.8rem;">&hellip;</span>
                        @endif
                    @endif

                    @for ($pg = $pgStart; $pg <= $pgEnd; $pg++)
                        @if ($pg == $curPage)
                            <span style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #0f172a; background: #0f172a; color: #ffffff; font-size: 0.8rem; font-weight: 700;">{{ $pg }}</span>
                        @else
                            <a href="{{ $dataList->appends(request()->query())->url($pg) }}" style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 600; text-decoration: none;">{{ $pg }}</a>
                        @endif
                    @endfor

                    @if ($pgEnd < $lastPg)
                        @if ($pgEnd < $lastPg - 1)
                            <span style="padding: 0 0.25rem; color: #94a3b8; font-size: 0.8rem;">&hellip;</span>
                        @endif
                        <a href="{{ $dataList->appends(request()->query())->url($lastPg) }}" style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 600; text-decoration: none;">{{ $lastPg }}</a>
                    @endif

                    @if ($dataList->hasMorePages())
                        <a href="{{ $dataList->appends(request()->query())->nextPageUrl() }}" rel="next" aria-label="Berikutnya" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.85rem; text-decoration: none;">&rsaquo;</a>
                    @else
                        <span aria-disabled="true" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #f1f5f9; background: #ffffff; color: #cbd5e1; font-size: 0.85rem; cursor: not-allowed;">&rsaquo;</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

{{-- MODAL VOID DANGER --}}
@include('produksi.packaging.partials.modal-void')

{{-- MODAL FINALISASI HPP & PERINGATAN HPP PRODUKSI --}}
@include('produksi.packaging.partials.modal-finalize-hpp')
@include('produksi.packaging.partials.modal-warning-prod-hpp')
@include('produksi.packaging.partials.modal-import')
@endsection

@push('scripts')
    <script>
        function applyPackagingQuickPeriode(val) {
            const dari = document.getElementById('pckFilterTglDari');
            const sampai = document.getElementById('pckFilterTglSampai');
            if (!dari || !sampai) return;
            if (val === 'all') {
                dari.value = '';
                sampai.value = '';
            } else if (val === 'today') {
                dari.value = '{{ $todayStr }}';
                sampai.value = '{{ $todayStr }}';
            } else if (val === '7d') {
                dari.value = '{{ $sevenDaysAgoStr }}';
                sampai.value = '{{ $todayStr }}';
            } else if (val === 'month') {
                dari.value = '{{ $monthStartStr }}';
                sampai.value = '{{ $monthEndStr }}';
            }
            if (val !== 'custom' && typeof window.runPackagingLiveFilter === 'function') {
                window.runPackagingLiveFilter();
            }
        }

        (function() {
            const fgItems = [
                @foreach($barangJadiList as $b)
                    { nm: @json($b->barang_nm), cd: @json($b->barang_cd) },
                @endforeach
            ];

            const inputEl = document.getElementById('pckSmartSearchInput');
            const listEl = document.getElementById('pckSmartSearchList');
            const tglDariEl = document.getElementById('pckFilterTglDari');
            const tglSampaiEl = document.getElementById('pckFilterTglSampai');
            const statusEl = document.getElementById('pckFilterStatus');
            const formEl = document.getElementById('packagingFilterForm');
            const tableWrap = document.getElementById('packagingTableWrapper');
            const pillsWrap = document.getElementById('packagingStatusPills');
            const exportBtn = document.getElementById('btnExportPackagingExcel');
            const baseIndexUrl = @json(route('produksi.packaging.index'));
            const baseExportUrl = @json(route('produksi.packaging.export-excel'));
            if (!inputEl || !listEl || !tableWrap) return;

            const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            let filterTimer = null;
            let activeController = null;

            async function runLiveFilter() {
                const params = new URLSearchParams();
                if (inputEl.value.trim() !== '') params.set('search', inputEl.value.trim());
                if (tglDariEl && tglDariEl.value) params.set('tgl_dari', tglDariEl.value);
                if (tglSampaiEl && tglSampaiEl.value) params.set('tgl_sampai', tglSampaiEl.value);
                if (statusEl && statusEl.value) params.set('status_cd', statusEl.value);

                const qs = params.toString();
                const fetchUrl = qs ? `${baseIndexUrl}?${qs}` : baseIndexUrl;
                if (exportBtn) {
                    exportBtn.href = qs ? `${baseExportUrl}?${qs}` : baseExportUrl;
                }
                window.history.replaceState({}, '', fetchUrl);

                if (activeController) activeController.abort();
                activeController = new AbortController();

                tableWrap.style.opacity = '0.55';
                try {
                    const res = await fetch(fetchUrl, {
                        signal: activeController.signal,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextWrap = doc.getElementById('packagingTableWrapper');
                    const nextPills = doc.getElementById('packagingStatusPills');
                    if (nextWrap) tableWrap.innerHTML = nextWrap.innerHTML;
                    if (pillsWrap && nextPills) pillsWrap.innerHTML = nextPills.innerHTML;
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        console.warn('Live filter packaging gagal:', err);
                    }
                } finally {
                    tableWrap.style.opacity = '1';
                }
            }

            window.runPackagingLiveFilter = runLiveFilter;

            function scheduleLiveFilter() {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(runLiveFilter, 250);
            }

            function renderSuggestions(query) {
                const q = (query || '').trim();
                const terms = q.toLowerCase().split(/\s+/).filter(Boolean);
                const matches = fgItems.filter(it => {
                    if (terms.length === 0) return true;
                    const hay = (it.nm + ' ' + it.cd).toLowerCase();
                    return terms.every(t => hay.includes(t));
                }).slice(0, 10);

                if (matches.length === 0) {
                    listEl.style.display = 'none';
                    return;
                }

                listEl.innerHTML = matches.map(it => `
                    <div data-val="${esc(it.nm)}" style="padding: 0.55rem 0.8rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; font-size: 0.82rem; color: #0f172a;">
                        <span style="font-weight: 600;">${esc(it.nm)}</span>
                        <span style="font-size: 0.72rem; color: #64748b; font-family: monospace; white-space: nowrap;">${esc(it.cd)}</span>
                    </div>
                `).join('');

                listEl.querySelectorAll('[data-val]').forEach(el => {
                    el.addEventListener('mouseenter', () => { el.style.background = '#f8fafc'; });
                    el.addEventListener('mouseleave', () => { el.style.background = '#ffffff'; });
                    el.addEventListener('click', () => {
                        inputEl.value = el.getAttribute('data-val');
                        listEl.style.display = 'none';
                        runLiveFilter();
                    });
                });

                listEl.style.display = 'block';
            }

            inputEl.addEventListener('focus', () => renderSuggestions(inputEl.value));
            inputEl.addEventListener('input', () => {
                renderSuggestions(inputEl.value);
                scheduleLiveFilter();
            });
            if (tglDariEl) tglDariEl.addEventListener('change', runLiveFilter);
            if (tglSampaiEl) tglSampaiEl.addEventListener('change', runLiveFilter);
            if (formEl) {
                formEl.addEventListener('submit', (e) => {
                    e.preventDefault();
                    listEl.style.display = 'none';
                    runLiveFilter();
                });
            }
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.pck-smart-search-wrap')) {
                    listEl.style.display = 'none';
                }
            });
        })();
    </script>
    <script src="{{ asset('js/produksi/packaging/packaging-index.js') }}"></script>
@endpush

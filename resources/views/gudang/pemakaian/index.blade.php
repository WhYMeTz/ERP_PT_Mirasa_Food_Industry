@extends('layouts.app')

@section('title', 'Pemakaian Bahan (Outbound) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/pemakaian/pemakaian-index.css') }}?v={{ file_exists(public_path('css/gudang/pemakaian/pemakaian-index.css')) ? filemtime(public_path('css/gudang/pemakaian/pemakaian-index.css')) : time() }}">
@endpush

@section('content')
<div class="pk-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="pk-top-header">
        <div>
            <div class="pk-header-kicker">Produksi &amp; Gudang</div>
            <h1 class="pk-header-title">Pemakaian Bahan (Outbound)</h1>
            <p class="pk-header-subtitle">
                Buku catatan fisik pengeluaran bahan baku &amp; bahan penolong ke proses produksi, packing, seasoning, atau afkir ulang (FIFO per Batch).
            </p>
        </div>

        <div class="pk-header-actions">
            <a href="{{ route('gudang.pemakaian.export-rekap-pdf', request()->query()) }}" target="_blank" class="btn-pill-outline" title="Buka &amp; Cetak Rekap Barang Keluar PDF Resmi">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Cetak Rekap (PDF)</span>
            </a>

            <a href="{{ route('gudang.pemakaian.export-excel', request()->query()) }}" class="btn-pill-outline" title="Download Rekap Barang Keluar format Excel (.xlsx)">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>

            @if (Auth::user()?->canCreatePemakaian())
                <button type="button" onclick="openImportPemakaianModal()" class="btn-pill-outline" title="Import data pemakaian dari file Excel">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Import Excel</span>
                </button>

                <a href="{{ route('gudang.pemakaian.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Catat Pemakaian Bahan</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 2. METRICS CARDS (4 KOLOM ENTERPRISE MINIMALIS) --}}
    <div class="pk-metrics-grid">
        {{-- Card 1: Semua Dokumen Keluar --}}
        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Semua Dokumen Keluar</span>
                </div>
                <span class="pk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="pk-metric-value">{{ number_format($kpiCounts['total'] ?? 0) }}</div>
            <div class="pk-metric-footer">Total bukti pengeluaran bahan tercatat</div>
        </div>

        {{-- Card 2: Pengeluaran Hari Ini --}}
        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Pengeluaran Hari Ini</span>
                </div>
                <span class="pk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="pk-metric-value">{{ number_format($kpiCounts['today'] ?? 0) }}</div>
            <div class="pk-metric-footer">Bongkar ke lantai produksi hari ini</div>
        </div>

        {{-- Card 3: Total Item Bahan Keluar --}}
        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Total Item Bahan Keluar</span>
                </div>
                <span class="pk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="pk-metric-value">
                {{ number_format($ringkasan['total_item_count'] ?? 0) }}
                <span class="pk-metric-unit">Rincian</span>
            </div>
            <div class="pk-metric-footer">
                {{ number_format($ringkasan['singkong_qty'] ?? 0, 0, ',', '.') }} kg singkong &bull; {{ number_format(($ringkasan['bumbu_qty'] ?? 0) + ($ringkasan['minyak_qty'] ?? 0), 0, ',', '.') }} kg penolong
            </div>
        </div>

        {{-- Card 4: Proses Produksi --}}
        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Proses Produksi</span>
                </div>
                <span class="pk-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="pk-metric-value">
                {{ number_format($kpiCounts['draft'] ?? 0) }}
                <span class="pk-metric-unit">Dokumen</span>
            </div>
            <div class="pk-metric-footer">
                {{ number_format($kpiCounts['posted'] ?? 0) }} dokumen telah selesai produksi
            </div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD (TABS, FILTERS, TABLE, PAGINATION) --}}
    <div class="pk-main-card">
        <div class="pk-control-bar">

            {{-- Baris 1: Kategori Pills & View Switcher --}}
            <div class="pk-tabs-row">
                <div class="pk-status-pills">
                    <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('kategori', 'page'), ['kategori' => null])) }}"
                       class="pk-status-tab {{ empty($kategori) ? 'active' : '' }}">
                        <span>Semua Bahan</span>
                        <span class="badge-count">{{ number_format($ringkasan['total_item_count'] ?? 0) }}</span>
                    </a>

                    <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'BAHAN_BAKU'])) }}"
                       class="pk-status-tab {{ $kategori === 'BAHAN_BAKU' ? 'active' : '' }}">
                        <span class="pk-cat-dot is-amber"></span>
                        <span>Bahan Baku (Singkong)</span>
                        <span class="badge-count">{{ number_format($ringkasan['singkong_qty'] ?? 0, 0, ',', '.') }} kg</span>
                    </a>

                    <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'BAHAN_PENOLONG'])) }}"
                       class="pk-status-tab {{ $kategori === 'BAHAN_PENOLONG' ? 'active' : '' }}">
                        <span class="pk-cat-dot is-emerald"></span>
                        <span>Bahan Penolong &amp; Bumbu</span>
                        <span class="badge-count">{{ number_format(($ringkasan['bumbu_qty'] ?? 0) + ($ringkasan['minyak_qty'] ?? 0), 0, ',', '.') }} kg</span>
                    </a>

                    <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'KEMASAN'])) }}"
                       class="pk-status-tab {{ $kategori === 'KEMASAN' ? 'active' : '' }}">
                        <span class="pk-cat-dot is-slate"></span>
                        <span>Kemasan &amp; Dus</span>
                        <span class="badge-count">{{ number_format($ringkasan['kemasan_qty'] ?? 0, 0, ',', '.') }} unit</span>
                    </a>
                </div>

                <div class="pk-view-controls">
                    <div class="pk-view-switcher">
                        <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('page'), ['view' => 'header'])) }}"
                           class="pk-view-btn {{ ($viewType !== 'item') ? 'active' : '' }}">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Daftar Dokumen</span>
                        </a>
                        <a href="{{ route('gudang.pemakaian.index', array_merge(request()->except('page'), ['view' => 'item'])) }}"
                           class="pk-view-btn {{ $viewType === 'item' ? 'active' : '' }}">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span>Buku Rekap Bahan</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Baris 2: Filter Form --}}
            <form action="{{ route('gudang.pemakaian.index') }}" method="GET" class="pk-filter-form">
                <input type="hidden" name="view" value="{{ $viewType }}">
                <input type="hidden" name="kategori" value="{{ $kategori ?? '' }}">
                <input type="hidden" name="per_page" value="{{ $perPage }}">

                <div class="pk-search-wrapper">
                    <span class="pk-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari No. Dokumen, Batch, SPK, atau Nama Bahan..."
                           class="pk-search-input">
                </div>

                <div class="pk-date-range-group">
                    <input type="date"
                           name="start_date"
                           value="{{ $startDate ?? '' }}"
                           title="Dari Tanggal"
                           aria-label="Dari Tanggal"
                           class="pk-date-input">
                    <span class="pk-date-sep">s/d</span>
                    <input type="date"
                           name="end_date"
                           value="{{ $endDate ?? '' }}"
                           title="Sampai Tanggal"
                           aria-label="Sampai Tanggal"
                           class="pk-date-input">
                </div>

                <select name="gudang_id" class="pk-select-control" onchange="this.form.submit()">
                    <option value="">Semua Gudang</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ ($gudangId == $gdg->gudang_id) ? 'selected' : '' }}>
                            {{ $gdg->display_name }}
                        </option>
                    @endforeach
                </select>

                <select name="tujuan" class="pk-select-control" onchange="this.form.submit()">
                    <option value="">Semua Lini Tujuan</option>
                    @foreach ($tujuanOptions as $opt)
                        <option value="{{ $opt }}" {{ ($tujuan === $opt) ? 'selected' : '' }}>
                            {{ $opt }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="pk-filter-select" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="DRAFT" {{ strtoupper((string) ($status ?? '')) === 'DRAFT' ? 'selected' : '' }}>DRAFT</option>
                    <option value="POSTED" {{ strtoupper((string) ($status ?? '')) === 'POSTED' ? 'selected' : '' }}>POSTED</option>
                </select>

                <button type="submit" class="btn-pk-filter">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    <span>Filter</span>
                </button>

                @if(!empty($search) || !empty($gudangId) || !empty($tujuan) || !empty($kategori) || !empty($status) || !empty($startDate) || !empty($endDate))
                    <a href="{{ route('gudang.pemakaian.index', ['view' => $viewType]) }}" class="btn-pk-reset" title="Hapus Semua Filter">
                        Reset
                    </a>
                @endif

                <div class="pk-total-badge">
                    Total: <strong>{{ $dataList->total() }}</strong> {{ $viewType === 'item' ? 'baris' : 'dokumen' }}
                </div>
            </form>
        </div>

        @if ($viewType === 'item')
            {{-- VIEW 1: BUKU REKAP BAHAN KELUAR --}}
            <div class="pk-table-scroll">
                <table class="pk-table-items">
                    <thead>
                        <tr>
                            <th class="col-center" style="width: 42px;">No</th>
                            <th>Tgl &amp; No. Dokumen</th>
                            <th>Gudang &amp; Tujuan / SPK</th>
                            <th>Bahan Keluar</th>
                            <th>No. Batch (FIFO)</th>
                            <th class="col-right">Qty Keluar</th>
                            <th class="col-right">Sisa Barang</th>
                            <th class="col-center">Status</th>
                            <th class="col-right" style="width: 95px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataList as $index => $row)
                            <tr>
                                <td class="col-center" style="color: #64748b;">
                                    {{ $dataList->firstItem() + $index }}
                                </td>
                                <td>
                                    <div class="pk-table-date">
                                        {{ \Carbon\Carbon::parse($row->header?->pakai_tgl)->format('d/m/Y') }}
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap; margin-top: 2px;">
                                        <a href="{{ route('gudang.pemakaian.show', $row->header?->pakai_id) }}" class="pk-table-no">
                                            {{ $row->header?->pakai_no ?? '-' }}
                                        </a>
                                        @if(($row->header?->status_st ?? 'POSTED') === 'DRAFT')
                                            <span class="pk-pill-tag is-koreksi">PROSES</span>
                                        @endif
                                        @if($row->header?->is_ada_koreksi)
                                            <span class="pk-pill-tag is-koreksi" title="Data telah dikoreksi verifikator">Koreksi</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="pk-entity-name">{{ $row->header?->gudang?->gudang_nm ?? '-' }}</span>
                                    @php
                                        $rowPabrik = !empty($row->header?->lokasi_pabrik) ? strtoupper($row->header?->lokasi_pabrik) : (str_contains(strtoupper($row->header?->pakai_no ?? ''), 'BMB') ? 'BMB' : (str_contains(strtoupper($row->header?->pakai_no ?? ''), 'MFI') ? 'MFI' : null));
                                        $rowProdNo = $row->header?->produksi?->produksi_no ?? $row->header?->produksiTerkait?->produksi_no;
                                        $rowPackNo = $row->header?->packaging?->pack_no;
                                    @endphp
                                    <div style="margin-top: 3px; display: flex; flex-wrap: wrap; gap: 0.3rem; align-items: center;">
                                        @if($rowPabrik === 'BMB')
                                            <span class="pk-pill-tag is-pabrik" title="CV Bahtera Mandiri Bersama">BMB</span>
                                        @elseif($rowPabrik === 'MFI')
                                            <span class="pk-pill-tag is-pabrik" title="PT Mirasa Food Industry">MFI</span>
                                        @endif
                                        @if(!empty($row->header?->shift_cd))
                                            <span class="pk-pill-tag is-shift">Shift {{ strtoupper($row->header->shift_cd) }}</span>
                                        @endif
                                        <span class="pk-pill-tag is-tujuan">
                                            {{ $row->keterangan_txt ?? ($row->header?->tujuan_pemakaian ?? '-') }}
                                        </span>
                                        @if($row->header?->gudangTujuan)
                                            <span class="pk-pill-tag" title="Gudang Tujuan Produksi: {{ $row->header->gudangTujuan->gudang_nm }}">
                                                {{ $row->header->gudangTujuan->gudang_nm }}
                                            </span>
                                        @endif
                                        @if(!empty($rowProdNo))
                                            <span class="pk-pill-tag is-ticket" title="Tiket Produksi Terkait">{{ $rowProdNo }}</span>
                                        @endif
                                        @if(!empty($rowPackNo))
                                            <span class="pk-pill-tag is-ticket" title="Tiket Packaging Terkait">{{ $rowPackNo }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="pk-entity-name">{{ $row->barang?->barang_nm ?? '-' }}</span>
                                    <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 2px; flex-wrap: wrap;">
                                        <span class="pk-code-mono">{{ $row->barang?->barang_cd ?? '-' }}</span>
                                        <span class="pk-pill-tag">
                                            {{ $row->barang?->jenisBarang?->jenis_barang_nm ?? ($row->barang?->jenisBarang?->jenis_barang_cd ?? '-') }}
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap;">
                                        <span class="pk-batch-chip">{{ $row->batch_no }}</span>
                                        @if(!empty($row->grade_cd))
                                            @php
                                                $gBadge = \App\Models\MasterData\MstBarang::resolveGradeBadge($row->grade_cd);
                                                $gDot = ($gBadge['tone'] === 'a') ? 'is-a' : (($gBadge['tone'] === 'b') ? 'is-b' : 'is-c');
                                            @endphp
                                            <span class="pk-grade-pill">
                                                <span class="pk-grade-dot {{ $gDot }}"></span>
                                                <span>{{ $gBadge['label'] }}</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="col-right">
                                    <span class="pk-qty-value">{{ number_format((float) $row->qty_keluar, 2, ',', '.') }}</span>
                                    <span class="pk-qty-unit">{{ $row->barang?->satuanDasar?->satuan_nm ?? '-' }}</span>
                                </td>
                                <td class="col-right">
                                    <span class="pk-qty-value {{ ($row->sisa_gudang_qty ?? 0) > 0 ? 'is-positive' : 'is-zero' }}">
                                        {{ number_format((float) ($row->sisa_gudang_qty ?? 0), 2, ',', '.') }}
                                    </span>
                                    <span class="pk-qty-unit">{{ $row->barang?->satuanDasar?->satuan_nm ?? '-' }}</span>
                                    @if(!empty($row->batch_no) && isset($row->sisa_batch_qty))
                                        <div class="pk-table-subtext">
                                            Batch: {{ number_format((float) $row->sisa_batch_qty, 2, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="col-center">
                                    @if(($row->header?->status_st ?? 'POSTED') === 'DRAFT')
                                        <span class="pk-status-indicator pk-status-proses">
                                            <span class="pk-status-dot"></span>
                                            <span>PROSES</span>
                                        </span>
                                    @else
                                        <span class="pk-status-indicator pk-status-selesai">
                                            <span class="pk-status-dot"></span>
                                            <span>SELESAI</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="col-right" style="position: relative;">
                                    @php $rowMenuId = 'dropdown-pakai-item-' . $row->pakaidtl_id; @endphp
                                    <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $rowMenuId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="{{ $rowMenuId }}" class="action-dropdown-menu">
                                        <a href="{{ route('gudang.pemakaian.show', $row->header?->pakai_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Detail BPPB</span>
                                        </a>
                                        <a href="{{ route('gudang.pemakaian.export-pdf', $row->header?->pakai_id) }}" target="_blank" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                            <span>Cetak BPPB (PDF)</span>
                                        </a>
                                        @if(Auth::user()?->canEditPemakaian() && ($row->header?->status_st ?? 'POSTED') === 'DRAFT')
                                            <a href="{{ route('gudang.pemakaian.edit', $row->header?->pakai_id) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit Dokumen</span>
                                            </a>
                                        @endif
                                        @if(Auth::user()?->canDeletePemakaian() && ($row->header?->status_st ?? 'POSTED') === 'DRAFT')
                                            <div class="action-dropdown-divider"></div>
                                            <button type="button" class="action-dropdown-item danger-item" onclick="openDeletePemakaianModal({{ $row->header?->pakai_id }}, '{{ $row->header?->pakai_no }}', '{{ addslashes($row->header?->tujuan_pemakaian ?? '') }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Hapus Dokumen</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="pk-empty-cell">
                                    Belum ada riwayat transaksi pengeluaran barang. Klik tombol <strong>Catat Pemakaian Bahan</strong> di atas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            {{-- VIEW 2: DAFTAR DOKUMEN PENGELUARAN (STANDAR PO PEMBELIAN) --}}
            <div class="pk-table-scroll">
                <table class="pk-table-items">
                    <thead>
                        <tr>
                            <th class="col-center" style="width: 42px;">No</th>
                            <th>Nomor Pengeluaran (BPPB)</th>
                            <th>Tanggal Keluar</th>
                            <th>Gudang Asal</th>
                            <th>Tujuan Pemakaian / SPK</th>
                            <th class="col-center">Status Dokumen</th>
                            <th class="col-right">Total Fisik Keluar</th>
                            <th class="col-right" style="width: 95px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataList as $index => $hdr)
                            @php
                                $sumQty = (float) $hdr->details->sum('qty_keluar');
                                $satuanFirst = $hdr->details->first()?->barang?->satuanDasar?->satuan_nm ?? 'Kg';
                            @endphp
                            <tr>
                                <td class="col-center" style="color: #64748b;">
                                    {{ $dataList->firstItem() + $index }}
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                        <a href="javascript:void(0)"
                                           onclick="openPakaiDetailModal({{ $hdr->pakai_id }})"
                                           class="pk-table-no"
                                           title="Klik untuk membuka popup detail dokumen BPPB">
                                            {{ $hdr->pakai_no }}
                                        </a>
                                        @if($hdr->is_ada_koreksi)
                                            <span class="pk-pill-tag is-koreksi" title="Dokumen ini telah disesuaikan">Ada Koreksi</span>
                                        @endif
                                    </div>
                                    <span class="pk-table-subtext" style="display: block; margin-top: 2px;">
                                        {{ $hdr->details->count() }} item bahan fisik
                                    </span>
                                </td>
                                <td>
                                    <div class="pk-table-date">
                                        {{ \Carbon\Carbon::parse($hdr->pakai_tgl)->format('d/m/Y') }}
                                    </div>
                                    @if(!empty($hdr->created_dt))
                                        <span class="pk-table-subtext" style="display: block;">
                                            {{ \Carbon\Carbon::parse($hdr->created_dt)->format('H:i') }} WIB
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="pk-entity-name">{{ $hdr->gudang?->gudang_nm ?? '-' }}</span>
                                    <span class="pk-code-mono">{{ $hdr->gudang?->gudang_cd ?? '' }}</span>
                                </td>
                                <td>
                                    @php
                                        $hdrPabrik = !empty($hdr->lokasi_pabrik) ? strtoupper($hdr->lokasi_pabrik) : (str_contains(strtoupper($hdr->pakai_no), 'BMB') ? 'BMB' : (str_contains(strtoupper($hdr->pakai_no), 'MFI') ? 'MFI' : null));
                                        $hdrProdNo = $hdr->produksi?->produksi_no ?? $hdr->produksiTerkait?->produksi_no;
                                        $hdrPackNo = $hdr->packaging?->pack_no;
                                    @endphp
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; align-items: center;">
                                        @if($hdrPabrik === 'BMB')
                                            <span class="pk-pill-tag is-pabrik" title="CV Bahtera Mandiri Bersama">BMB</span>
                                        @elseif($hdrPabrik === 'MFI')
                                            <span class="pk-pill-tag is-pabrik" title="PT Mirasa Food Industry">MFI</span>
                                        @endif
                                        @if(!empty($hdr->shift_cd))
                                            <span class="pk-pill-tag is-shift">Shift {{ strtoupper($hdr->shift_cd) }}</span>
                                        @endif
                                        <span class="pk-pill-tag is-tujuan">
                                            {{ $hdr->tujuan_pemakaian }}
                                        </span>
                                        @if($hdr->gudangTujuan)
                                            <span class="pk-pill-tag" title="Gudang Tujuan Produksi: {{ $hdr->gudangTujuan->gudang_nm }}">
                                                {{ $hdr->gudangTujuan->gudang_nm }}
                                            </span>
                                        @endif
                                        @if(!empty($hdrProdNo))
                                            <span class="pk-pill-tag is-ticket" title="Tiket Produksi Terkait">{{ $hdrProdNo }}</span>
                                        @endif
                                        @if(!empty($hdrPackNo))
                                            <span class="pk-pill-tag is-ticket" title="Tiket Packaging Terkait">{{ $hdrPackNo }}</span>
                                        @endif
                                    </div>
                                    @if(!empty($hdr->catatan_txt))
                                        <span class="pk-table-subtext-truncate" title="{{ $hdr->catatan_txt }}">
                                            Memo: {{ $hdr->catatan_txt }}
                                        </span>
                                    @endif
                                </td>
                                <td class="col-center" style="white-space: nowrap;">
                                    @php
                                        $sb = $hdr->status_badge;
                                        $isDone = $hdr->isSelesaiProduksi();
                                    @endphp
                                    <span class="pk-status-indicator {{ $isDone ? 'pk-status-selesai' : 'pk-status-proses' }}">
                                        <span class="pk-status-dot"></span>
                                        <span>{{ $sb['label'] }}</span>
                                    </span>
                                    <span class="pk-table-subtext" style="display: block; margin-top: 2px;">
                                        @if(!$isDone)
                                            {{ $hdr->isPackagingTujuan() ? 'Bahan di Ruang Kemas' : 'Bahan di Lantai Kerja' }}
                                        @else
                                            Output Tercatat
                                        @endif
                                    </span>
                                </td>
                                <td class="col-right">
                                    <span class="pk-qty-value">{{ number_format($sumQty, 2, ',', '.') }}</span>
                                    <span class="pk-qty-unit">{{ $satuanFirst }}</span>
                                </td>
                                <td class="col-right" style="position: relative;">
                                    @php $hdrMenuId = 'dropdown-pakai-hdr-' . $hdr->pakai_id; @endphp
                                    <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $hdrMenuId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="{{ $hdrMenuId }}" class="action-dropdown-menu">
                                        <button type="button" class="action-dropdown-item" onclick="openPakaiDetailModal({{ $hdr->pakai_id }})">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Detail BPPB (Popup)</span>
                                        </button>
                                        <a href="{{ route('gudang.pemakaian.show', $hdr->pakai_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                            <span>Buka Halaman Lengkap</span>
                                        </a>
                                        <a href="{{ route('gudang.pemakaian.export-pdf', $hdr->pakai_id) }}" target="_blank" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                            <span>Cetak BPPB (PDF)</span>
                                        </a>
                                        @if(Auth::user()?->canEditPemakaian() && ($hdr->status_st ?? 'POSTED') === 'DRAFT')
                                            <a href="{{ route('gudang.pemakaian.edit', $hdr->pakai_id) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit Dokumen</span>
                                            </a>
                                        @endif
                                        @if(Auth::user()?->canDeletePemakaian() && ($hdr->status_st ?? 'POSTED') === 'DRAFT')
                                            <div class="action-dropdown-divider"></div>
                                            <button type="button" class="action-dropdown-item danger-item" onclick="openDeletePemakaianModal({{ $hdr->pakai_id }}, '{{ $hdr->pakai_no }}', '{{ addslashes($hdr->tujuan_pemakaian ?? '') }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Hapus Dokumen</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="pk-empty-cell">
                                    Belum ada riwayat dokumen pengeluaran barang.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @include('gudang.pemakaian.partials.pagination-modern')
    </div>
</div>

{{-- MODAL IMPORT EXCEL PEMAKAIAN BAHAN --}}
@include('gudang.pemakaian.partials.modal-import-pemakaian')

{{-- MODAL DETAIL PEMAKAIAN BAHAN / BPPB --}}
@include('gudang.pemakaian.partials.modal-detail-pemakaian')

{{-- MODAL HAPUS TRANSAKSI PEMAKAIAN BAHAN (DRAFT) --}}
@include('gudang.pemakaian.partials.modal-delete-confirm')

@endsection

@push('scripts')
    <script src="{{ asset('js/gudang/pemakaian/pemakaian-index.js') }}?v={{ file_exists(public_path('js/gudang/pemakaian/pemakaian-index.js')) ? filemtime(public_path('js/gudang/pemakaian/pemakaian-index.js')) : time() }}"></script>
@endpush

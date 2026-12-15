@extends('layouts.app')

@section('title', 'Penyesuaian Stok (Stock Adjustment) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/adjustment/adjustment-index.css') }}?v={{ file_exists(public_path('css/gudang/adjustment/adjustment-index.css')) ? filemtime(public_path('css/gudang/adjustment/adjustment-index.css')) : time() }}">
@endpush

@section('content')
<div class="adj-page-wrapper">

    {{-- 1. TOP HEADER --}}
    <div class="adj-top-header">
        <div>
            <div class="adj-header-kicker">Gudang Bahan &amp; Material</div>
            <h1 class="adj-header-title">Penyesuaian Stok (Stock Adjustment)</h1>
            <p class="adj-header-subtitle">
                Kelola berita acara hasil stock opname fisik dan koreksi saldo kartu stok gudang.
            </p>
        </div>
        <div class="adj-header-actions">
            <a href="{{ route('gudang.stok.rekap') }}" class="btn-pill-outline" title="Buka Rekapitulasi Saldo Stok Komoditas">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Rekap Stok</span>
            </a>
            @if(auth()->user()?->canCreateAdjustment())
                <a href="{{ route('gudang.adjustment.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Catat Stok Opname</span>
                </a>
            @endif
        </div>
    </div>

    {{-- FLASH MESSAGES --}}
    @if(session('success'))
        <div class="adj-alert adj-alert-success">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="adj-alert adj-alert-error">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- 2. 4 KPI CARDS --}}
    <div class="adj-metrics-grid">
        <div class="adj-metric-card">
            <div class="adj-metric-top">
                <div class="adj-metric-header-left">
                    <span class="adj-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="adj-metric-label">Total Dokumen</span>
                </div>
                <span class="adj-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="adj-metric-value">{{ number_format($metrics['total_dokumen']) }}</div>
            <div class="adj-metric-footer">{{ number_format($metrics['total_item']) }} baris komoditas disesuaikan</div>
        </div>

        <div class="adj-metric-card">
            <div class="adj-metric-top">
                <div class="adj-metric-header-left">
                    <span class="adj-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/>
                        </svg>
                    </span>
                    <span class="adj-metric-label">Nilai Defisit (Susut)</span>
                </div>
                <span class="adj-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="adj-metric-value is-deficit">-Rp {{ number_format($metrics['total_defisit_nilai'], 0, ',', '.') }}</div>
            <div class="adj-metric-footer">Penyusutan alami, rusak &amp; selisih kurang</div>
        </div>

        <div class="adj-metric-card">
            <div class="adj-metric-top">
                <div class="adj-metric-header-left">
                    <span class="adj-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                    </span>
                    <span class="adj-metric-label">Nilai Surplus (Lebih)</span>
                </div>
                <span class="adj-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="adj-metric-value is-surplus">+Rp {{ number_format($metrics['total_surplus_nilai'], 0, ',', '.') }}</div>
            <div class="adj-metric-footer">Kelebihan fisik &amp; temuan opname</div>
        </div>

        <div class="adj-metric-card">
            <div class="adj-metric-top">
                <div class="adj-metric-header-left">
                    <span class="adj-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                        </svg>
                    </span>
                    <span class="adj-metric-label">Net Dampak Persediaan</span>
                </div>
                <span class="adj-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="adj-metric-value {{ $metrics['net_selisih_nilai'] < 0 ? 'is-deficit' : ($metrics['net_selisih_nilai'] > 0 ? 'is-surplus' : '') }}">
                {{ $metrics['net_selisih_nilai'] < 0 ? '-' : ($metrics['net_selisih_nilai'] > 0 ? '+' : '') }}Rp {{ number_format(abs($metrics['net_selisih_nilai']), 0, ',', '.') }}
            </div>
            <div class="adj-metric-footer">Dampak nilai buku persediaan bersih</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD --}}
    <div class="adj-main-card">
        <div class="adj-control-bar">
            <div class="adj-tabs-row">
                <div class="po-status-pills">
                    <a href="{{ route('gudang.adjustment.index', array_merge(request()->query(), ['view' => 'item'])) }}"
                       class="po-status-tab {{ $viewType === 'item' ? 'active' : '' }}">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Per Item</span>
                    </a>
                    <a href="{{ route('gudang.adjustment.index', array_merge(request()->query(), ['view' => 'header'])) }}"
                       class="po-status-tab {{ $viewType === 'header' ? 'active' : '' }}">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Per Dokumen</span>
                    </a>
                </div>

                <div class="adj-total-meta">
                    <span>Total:</span>
                    <strong>{{ $dataList->total() }}</strong>
                    <span>{{ $viewType === 'item' ? 'baris rincian' : 'dokumen' }}</span>
                </div>
            </div>

            <form action="{{ route('gudang.adjustment.index') }}" method="GET" class="adj-filter-form">
                <input type="hidden" name="view" value="{{ $viewType }}">

                <div class="adj-search-wrapper">
                    <span class="adj-search-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari nama barang, kode barang, atau no. dokumen..."
                           class="adj-filter-input adj-search-input">
                </div>

                <div class="adj-filter-gudang">
                    <select name="gudang_id" class="adj-filter-select" onchange="this.form.submit()" aria-label="Filter Gudang">
                        <option value="">Semua Gudang</option>
                        @foreach ($gudangList as $gdg)
                            <option value="{{ $gdg->gudang_id }}" {{ (($filters['gudang_id'] ?? '') == $gdg->gudang_id) ? 'selected' : '' }}>
                                {{ $gdg->display_name ?? $gdg->gudang_nm }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="adj-filter-selisih">
                    <select name="tipe_selisih" class="adj-filter-select" onchange="this.form.submit()" aria-label="Filter Tipe Selisih">
                        <option value="">Semua Selisih</option>
                        <option value="DEFISIT" {{ (($filters['tipe_selisih'] ?? '') === 'DEFISIT') ? 'selected' : '' }}>Defisit / Susut</option>
                        <option value="SURPLUS" {{ (($filters['tipe_selisih'] ?? '') === 'SURPLUS') ? 'selected' : '' }}>Surplus / Lebih</option>
                        <option value="MATCH" {{ (($filters['tipe_selisih'] ?? '') === 'MATCH') ? 'selected' : '' }}>Cocok / Imbang</option>
                    </select>
                </div>

                <div class="adj-filter-date">
                    <input type="date" name="adj_tgl" value="{{ $filters['adj_tgl'] ?? '' }}"
                           class="adj-filter-input" title="Filter Tanggal Penyesuaian"
                           onchange="this.form.submit()">
                </div>

                <button type="submit" class="adj-btn-filter">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    <span>Filter</span>
                </button>

                @if(!empty($filters['search']) || !empty($filters['gudang_id']) || !empty($filters['tipe_selisih']) || !empty($filters['adj_tgl']) || !empty($filters['tgl_mulai']) || !empty($filters['tgl_selesai']))
                    <a href="{{ route('gudang.adjustment.index', ['view' => $viewType]) }}" class="adj-btn-reset">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @if ($viewType === 'item')
            <div class="adj-table-wrap">
                <table class="adj-table">
                    <thead>
                        <tr>
                            <th class="adj-th-center adj-col-no">No</th>
                            <th>Dokumen &amp; Tgl</th>
                            <th>Gudang</th>
                            <th>Komoditas &amp; Batch</th>
                            <th class="adj-th-right">Stok Sistem</th>
                            <th class="adj-th-right">Stok Fisik</th>
                            <th class="adj-th-right">Selisih Qty</th>
                            <th class="adj-th-right">Nilai Selisih</th>
                            <th>Catatan</th>
                            <th class="adj-th-center adj-col-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataList as $index => $row)
                            @php
                                $hdr = $row->header;
                                $barang = $row->barang;
                                $stokSistem = (float) $row->stok_sistem_qty;
                                $stokFisik = (float) $row->stok_fisik_qty;
                                $hargaSatuan = (float) $row->harga_satuan;
                                $totalSistemNilai = (float) ($row->total_sistem_nilai ?: ($stokSistem * $hargaSatuan));
                                $totalFisikNilai = (float) ($row->total_fisik_nilai ?: ($stokFisik * $hargaSatuan));
                                $selisihQty = (float) $row->selisih_qty;
                                $selisihNilai = (float) $row->total_selisih_nilai;
                                $satuan = $barang->satuanDasar->satuan_cd ?? 'KG';
                                $gradeCd = strtoupper(trim((string) ($row->grade_cd ?? '')));
                                $gradeClass = match ($gradeCd) {
                                    'A' => 'is-grade-a',
                                    'B' => 'is-grade-b',
                                    'C', 'REJECT' => 'is-grade-c',
                                    default => 'is-match',
                                };
                            @endphp
                            <tr>
                                <td class="adj-td-center adj-col-no">
                                    {{ $dataList->firstItem() + $index }}
                                </td>
                                <td>
                                    <div class="adj-doc-date">{{ $hdr && $hdr->adj_tgl ? $hdr->adj_tgl->format('d/m/Y') : '-' }}</div>
                                    <a href="{{ route('gudang.adjustment.show', $hdr->adj_id ?? 0) }}" class="adj-doc-link">
                                        {{ $hdr->adj_no ?? '-' }}
                                    </a>
                                </td>
                                <td>
                                    <span class="adj-gudang-name">{{ $hdr->gudang->gudang_nm ?? '-' }}</span>
                                </td>
                                <td>
                                    <span class="adj-item-name">{{ $barang->barang_nm ?? '-' }}</span>
                                    <div class="adj-item-meta">
                                        <span class="adj-item-code">{{ $barang->barang_cd ?? '-' }}</span>
                                        @if($row->batch_no)
                                            <span class="adj-batch-tag">{{ $row->batch_no }}</span>
                                        @else
                                            <span class="adj-akumulatif-tag">[Akumulatif]</span>
                                        @endif
                                        @if($gradeCd !== '' && $gradeCd !== 'NON-GRADE')
                                            <span class="adj-pill-dot {{ $gradeClass }}">
                                                <span class="dot"></span>
                                                <span>Grade {{ $gradeCd }}</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="adj-td-right">
                                    <div class="adj-num-main">{{ number_format($stokSistem, 2, ',', '.') }} <span class="adj-num-unit">{{ $satuan }}</span></div>
                                    <div class="adj-num-sub">Rp {{ number_format($totalSistemNilai, 0, ',', '.') }}</div>
                                </td>
                                <td class="adj-td-right">
                                    <div class="adj-num-main">{{ number_format($stokFisik, 2, ',', '.') }} <span class="adj-num-unit">{{ $satuan }}</span></div>
                                    <div class="adj-num-sub">Rp {{ number_format($totalFisikNilai, 0, ',', '.') }}</div>
                                </td>
                                <td class="adj-td-right">
                                    <div class="adj-selisih-qty {{ $selisihQty < 0 ? 'is-deficit' : ($selisihQty > 0 ? 'is-surplus' : 'is-match') }}">
                                        {{ $selisihQty > 0 ? '+' : '' }}{{ number_format($selisihQty, 2, ',', '.') }} {{ $satuan }}
                                    </div>
                                    <div class="adj-num-sub">
                                        @if($hargaSatuan > 0)
                                            @Rp {{ number_format($hargaSatuan, 0, ',', '.') }}
                                        @else
                                            -
                                        @endif
                                    </div>
                                </td>
                                <td class="adj-td-right">
                                    <div class="adj-nilai-diff {{ $selisihNilai < 0 ? 'is-deficit' : ($selisihNilai > 0 ? 'is-surplus' : 'is-match') }}">
                                        {{ $selisihNilai < 0 ? '-' : ($selisihNilai > 0 ? '+' : '') }}Rp {{ number_format(abs($selisihNilai), 0, ',', '.') }}
                                    </div>
                                    @if($selisihNilai < 0)
                                        <span class="adj-pill-dot is-deficit"><span class="dot"></span><span>DEFISIT</span></span>
                                    @elseif($selisihNilai > 0)
                                        <span class="adj-pill-dot is-surplus"><span class="dot"></span><span>SURPLUS</span></span>
                                    @else
                                        <span class="adj-pill-dot is-match"><span class="dot"></span><span>IMBANG</span></span>
                                    @endif
                                </td>
                                <td>
                                    @if($row->alasan_txt || ($hdr && $hdr->catatan_txt))
                                        <span class="adj-catatan-text">{{ $row->alasan_txt ?: $hdr->catatan_txt }}</span>
                                    @else
                                        <span class="adj-catatan-empty">-</span>
                                    @endif
                                </td>
                                <td class="adj-td-center adj-col-aksi">
                                    <button type="button" class="btn-action-trigger"
                                            onclick="toggleSmartActionDropdown(this, event, 'menuAdj_{{ $row->adjdtl_id }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div id="menuAdj_{{ $row->adjdtl_id }}" class="action-dropdown-menu">
                                        <a href="{{ route('gudang.adjustment.show', $hdr->adj_id ?? 0) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Dokumen</span>
                                        </a>

                                        @if($hdr)
                                            <a href="{{ route('gudang.adjustment.worksheet-pdf', $hdr->adj_id) }}" target="_blank" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                <span>Cetak Worksheet</span>
                                            </a>
                                        @endif

                                        @if($hdr && $hdr->status_cd === 'DRAFT')
                                            @if(auth()->user()?->canCreateAdjustment())
                                                <a href="{{ route('gudang.adjustment.edit', $hdr->adj_id) }}" class="action-dropdown-item">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    <span>Edit Draft</span>
                                                </a>
                                            @endif
                                            @if(auth()->user()?->canApproveAdjustment())
                                                <button type="button" class="action-dropdown-item"
                                                        onclick="openApproveModal({{ $hdr->adj_id }}, '{{ $hdr->adj_no }}')">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                    <span>Setujui &amp; Posting</span>
                                                </button>
                                            @endif
                                        @endif

                                        @if($hdr && $hdr->status_cd !== 'VOID' && auth()->user()?->canVoidAdjustment())
                                            <button type="button" class="action-dropdown-item danger-item"
                                                    onclick="openVoidModal({{ $hdr->adj_id }}, '{{ $hdr->adj_no }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                <span>Batalkan (Void)</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="adj-empty-cell">
                                    Belum ada riwayat penyesuaian stok. Klik tombol <strong>+ Catat Stok Opname</strong> untuk membuat dokumen baru.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="adj-table-wrap">
                <table class="adj-table">
                    <thead>
                        <tr>
                            <th class="adj-th-center adj-col-no">No</th>
                            <th>No. Berita Acara</th>
                            <th class="adj-th-center">Tanggal</th>
                            <th>Gudang Simpan</th>
                            <th class="adj-th-center">Item</th>
                            <th class="adj-th-right">Net Qty</th>
                            <th class="adj-th-right">Net Nilai</th>
                            <th class="adj-th-center">Status</th>
                            <th>Catatan Berita Acara</th>
                            <th class="adj-th-center adj-col-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataList as $index => $hdr)
                            @php
                                $netQty = (float) $hdr->total_selisih_qty;
                                $netNilai = (float) $hdr->total_selisih_nilai;
                            @endphp
                            <tr>
                                <td class="adj-td-center adj-col-no">
                                    {{ $dataList->firstItem() + $index }}
                                </td>
                                <td>
                                    <a href="{{ route('gudang.adjustment.show', $hdr->adj_id) }}" class="adj-doc-link">
                                        {{ $hdr->adj_no }}
                                    </a>
                                </td>
                                <td class="adj-td-center">
                                    <span class="adj-doc-date">{{ $hdr->adj_tgl ? $hdr->adj_tgl->format('d/m/Y') : '-' }}</span>
                                </td>
                                <td>
                                    <span class="adj-gudang-name">{{ $hdr->gudang->gudang_nm ?? '-' }}</span>
                                </td>
                                <td class="adj-td-center">
                                    <span class="adj-item-count-pill">{{ $hdr->total_item }} Bahan</span>
                                </td>
                                <td class="adj-td-right">
                                    <span class="adj-selisih-qty {{ $netQty < 0 ? 'is-deficit' : ($netQty > 0 ? 'is-surplus' : 'is-match') }}">
                                        {{ $netQty > 0 ? '+' : '' }}{{ number_format($netQty, 2, ',', '.') }}
                                    </span>
                                </td>
                                <td class="adj-td-right">
                                    <span class="adj-nilai-diff {{ $netNilai < 0 ? 'is-deficit' : ($netNilai > 0 ? 'is-surplus' : 'is-match') }}">
                                        {{ $netNilai < 0 ? '-' : ($netNilai > 0 ? '+' : '') }}Rp {{ number_format(abs($netNilai), 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="adj-td-center">
                                    @if($hdr->status_cd === 'VOID')
                                        <span class="adj-pill-dot is-void"><span class="dot"></span><span>VOID</span></span>
                                    @elseif($hdr->status_cd === 'DRAFT')
                                        <span class="adj-pill-dot is-draft"><span class="dot"></span><span>DRAFT</span></span>
                                    @elseif($hdr->status_cd === 'COMPLETED')
                                        <span class="adj-pill-dot is-completed"><span class="dot"></span><span>COMPLETED</span></span>
                                    @else
                                        <span class="adj-pill-dot is-posted"><span class="dot"></span><span>POSTED</span></span>
                                    @endif
                                </td>
                                <td>
                                    @if($hdr->catatan_txt)
                                        <span class="adj-catatan-text">{{ $hdr->catatan_txt }}</span>
                                    @else
                                        <span class="adj-catatan-empty">-</span>
                                    @endif
                                </td>
                                <td class="adj-td-center adj-col-aksi">
                                    <button type="button" class="btn-action-trigger"
                                            onclick="toggleSmartActionDropdown(this, event, 'menuHdr_{{ $hdr->adj_id }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div id="menuHdr_{{ $hdr->adj_id }}" class="action-dropdown-menu">
                                        <a href="{{ route('gudang.adjustment.show', $hdr->adj_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Berita Acara</span>
                                        </a>

                                        <a href="{{ route('gudang.adjustment.worksheet-pdf', $hdr->adj_id) }}" target="_blank" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                            <span>Cetak Worksheet</span>
                                        </a>

                                        @if($hdr->status_cd === 'DRAFT')
                                            @if(auth()->user()?->canCreateAdjustment())
                                                <a href="{{ route('gudang.adjustment.edit', $hdr->adj_id) }}" class="action-dropdown-item">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    <span>Edit Draft</span>
                                                </a>
                                            @endif
                                            @if(auth()->user()?->canApproveAdjustment())
                                                <button type="button" class="action-dropdown-item"
                                                        onclick="openApproveModal({{ $hdr->adj_id }}, '{{ $hdr->adj_no }}')">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                    <span>Setujui &amp; Posting</span>
                                                </button>
                                            @endif
                                        @endif

                                        @if($hdr->status_cd !== 'VOID' && auth()->user()?->canVoidAdjustment())
                                            <button type="button" class="action-dropdown-item danger-item"
                                                    onclick="openVoidModal({{ $hdr->adj_id }}, '{{ $hdr->adj_no }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                <span>Batalkan (Void)</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="adj-empty-cell">
                                    Belum ada riwayat berita acara penyesuaian stok. Klik tombol <strong>+ Catat Stok Opname</strong> untuk membuat dokumen baru.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($dataList->hasPages())
            <div class="adj-pagination-wrap">
                {{ $dataList->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>

@include('gudang.adjustment.partials.modal-void')
@include('gudang.adjustment.partials.modal-approve')
@endsection

@push('scripts')
    <script>
        window.adjIndexConfig = {
            voidUrlTemplate: "{{ route('gudang.adjustment.void', ['id' => '__ID__']) }}",
            approveUrlTemplate: "{{ route('gudang.adjustment.approve', ['id' => '__ID__']) }}"
        };
    </script>
    <script src="{{ asset('js/gudang/adjustment/adjustment-index.js') }}?v={{ file_exists(public_path('js/gudang/adjustment/adjustment-index.js')) ? filemtime(public_path('js/gudang/adjustment/adjustment-index.js')) : time() }}"></script>
@endpush

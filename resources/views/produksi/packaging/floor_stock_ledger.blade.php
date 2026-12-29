@extends('layouts.app')

@section('title', 'Kartu Buffer Ruang Kemas - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/stok/stok-ledger.css') }}?v={{ file_exists(public_path('css/produksi/stok/stok-ledger.css')) ? filemtime(public_path('css/produksi/stok/stok-ledger.css')) : time() }}">
    <style>
        .fs-table-tools {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            flex-wrap: wrap;
        }
        .fs-inline-search-form {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            flex-wrap: wrap;
        }
        .fs-inline-input {
            height: 32px;
            padding: 0.25rem 0.65rem;
            font-size: 0.775rem;
            color: #0f172a;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            min-width: 195px;
        }
        .fs-inline-select {
            height: 32px;
            padding: 0.25rem 0.55rem;
            font-size: 0.775rem;
            color: #0f172a;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
        }
        .fs-inline-input:focus,
        .fs-inline-select:focus {
            border-color: #0f172a;
            outline: none;
        }
        .fs-ket-cell {
            color: #64748b;
            font-size: 0.775rem;
            line-height: 1.4;
            min-width: 240px;
            max-width: 380px;
        }
        .fs-actor-text {
            font-size: 0.775rem;
            color: #475569;
            font-weight: 500;
            white-space: nowrap;
        }
        .fs-breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.8125rem;
            color: #64748b;
            margin-bottom: 0.75rem;
        }
        .fs-breadcrumb a {
            color: #64748b;
            text-decoration: none;
            transition: color 0.15s ease;
        }
        .fs-breadcrumb a:hover {
            color: #0f172a;
        }
        .fs-breadcrumb-sep {
            color: #cbd5e1;
            font-size: 0.75rem;
        }
        .fs-breadcrumb-current {
            color: #0f172a;
            font-weight: 600;
        }
        .fs-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .fs-header-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .fs-back-link {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            text-decoration: none;
            transition: all 0.15s ease;
            cursor: pointer;
            flex-shrink: 0;
        }
        .fs-back-link:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }
        .fs-filter-row {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            flex-wrap: wrap;
            width: 100%;
        }
        .fs-search-wrap {
            position: relative;
            flex: 1 1 190px;
            min-width: 180px;
        }
        .fs-search-icon {
            position: absolute;
            left: 0.7rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
            display: inline-flex;
        }
        .fs-search-input {
            height: 36px;
            width: 100%;
            padding: 0 0.75rem 0 2.15rem;
            font-size: 0.8rem;
            color: #0f172a;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            box-sizing: border-box;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .fs-search-input:focus {
            outline: none;
            border-color: #0f172a;
            box-shadow: 0 0 0 1px #0f172a;
        }
        .fs-filter-control {
            height: 36px;
            padding: 0 0.65rem;
            font-size: 0.8rem;
            color: #0f172a;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            box-sizing: border-box;
            cursor: pointer;
            max-width: 220px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .fs-filter-control:focus {
            outline: none;
            border-color: #0f172a;
            box-shadow: 0 0 0 1px #0f172a;
        }
        .fs-date-range-group {
            display: inline-flex;
            align-items: center;
            gap: 0.15rem;
            height: 36px;
            padding: 0 0.45rem;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            box-sizing: border-box;
            flex-shrink: 0;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .fs-date-range-group:focus-within {
            border-color: #0f172a;
            box-shadow: 0 0 0 1px #0f172a;
        }
        .fs-date-range-group .fs-date-input {
            height: 100%;
            width: 108px;
            min-width: 0;
            padding: 0 0.1rem;
            font-size: 0.76rem;
            color: #0f172a;
            background: transparent;
            border: none;
            outline: none;
            cursor: pointer;
        }
        .fs-date-range-group .fs-date-sep {
            font-size: 0.7rem;
            font-weight: 600;
            color: #64748b;
            flex-shrink: 0;
            padding: 0 0.1rem;
            user-select: none;
        }
        @media (max-width: 640px) {
            .fs-filter-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
@php
    $fmtQty = fn ($val) => number_format((float) $val, 2, ',', '.');
    $isPack = ($jenis ?? 'material') === 'pack';
    $activeOptions = $isPack ? $packOptions : $materialOptions;
    $hasActiveFilter = !empty($filters['tgl_dari'])
        || !empty($filters['tgl_sampai'])
        || !empty($filters['arah'])
        || !empty($filters['search'])
        || ($filters['sort_dir'] ?? 'desc') !== 'desc';
@endphp

<div class="ledger-page-wrapper">

    @php
        $backToSisaUrl = route('produksi.packaging.index', array_filter([
            'tab' => 'floor_stock',
            'pabrik' => (($pabrikFilter ?? 'ALL') !== 'ALL') ? $pabrikFilter : null,
        ]));
        $pageHeading = $isPack ? 'Kartu Sisa Eceran Pack' : 'Kartu Mutasi Buffer Ruang Kemas';
    @endphp

    {{-- 1. BREADCRUMB & HEADER BAR (STANDAR HALAMAN DETAIL ERP) --}}
    <nav class="fs-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('produksi.packaging.index') }}">Pengemasan</a>
        <span class="fs-breadcrumb-sep">/</span>
        <a href="{{ $backToSisaUrl }}">Buffer Ruang Kemas</a>
        <span class="fs-breadcrumb-sep">/</span>
        <span class="fs-breadcrumb-current">{{ $pageHeading }}</span>
    </nav>

    <div class="fs-header-bar">
        <div class="fs-header-left">
            <a href="{{ $backToSisaUrl }}"
               class="fs-back-link"
               aria-label="Kembali ke Buffer Ruang Kemas"
               title="Kembali ke Buffer Ruang Kemas">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <h1 class="ledger-header-title" style="margin: 0; font-size: 1.375rem;">{{ $pageHeading }}</h1>
                <p class="ledger-header-subtitle" style="margin: 0.2rem 0 0 0;">
                    Riwayat mutasi masuk (dari BPPB / sisa eceran pack) dan keluar (pemakaian pada proses pengemasan).
                </p>
            </div>
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS (IDENTIK DENGAN KARTU STOK GUDANG) --}}
    @if ($selectedItem)
        <div class="ledger-metrics-grid">
            <div class="ledger-metric-card">
                <div class="ledger-metric-top">
                    <span class="ledger-metric-label">{{ $isPack ? 'Produk Jadi (FG) Aktif' : 'Komoditas Aktif' }}</span>
                    <span class="ledger-metric-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                </div>
                <div class="ledger-metric-title-row">
                    <span class="ledger-metric-value">{{ $selectedItem['barang_nm'] }}</span>
                    <span class="ledger-code-pill">{{ $selectedItem['barang_cd'] }}</span>
                </div>
                <div class="ledger-metric-footer">
                    Kategori: <strong>{{ $selectedItem['kategori_nm'] }}</strong> &middot;
                    Satuan Dasar: <strong>{{ $selectedItem['satuan'] }}</strong>
                </div>
            </div>

            <div class="ledger-metric-card">
                <div class="ledger-metric-top">
                    <span class="ledger-metric-label">Saldo Ruang Kemas Saat Ini</span>
                    <span class="ledger-metric-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                        </svg>
                    </span>
                </div>
                <div class="ledger-metric-value ledger-metric-value-lg">
                    {{ $fmtQty($summary['saldo_saat_ini']) }}
                    <span class="ledger-metric-unit">{{ $selectedItem['satuan'] }}</span>
                </div>
                <div class="ledger-metric-footer">
                    Total Masuk: <strong>+{{ $fmtQty($summary['total_masuk']) }}</strong> &middot;
                    Total Keluar: <strong>-{{ $fmtQty($summary['total_keluar']) }}</strong>
                </div>
            </div>

            <div class="ledger-metric-card">
                <div class="ledger-metric-top">
                    <span class="ledger-metric-label">Total Mutasi Tercatat</span>
                    <span class="ledger-metric-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </span>
                </div>
                <div class="ledger-metric-value ledger-metric-value-lg">
                    {{ $summary['total_transaksi'] }}
                    <span class="ledger-metric-unit">Transaksi</span>
                </div>
                <div class="ledger-metric-footer">
                    Riwayat audit trail pergerakan stok masuk &amp; keluar
                </div>
            </div>
        </div>
    @endif

    {{-- 3. MAIN CARD (1 BARIS FILTER TERPADU + TABLE + PAGINATION) --}}
    @php
        $hasOptionalFsFilter = !empty($filters['arah'])
            || !empty($filters['tgl_dari'])
            || !empty($filters['tgl_sampai'])
            || !empty($filters['search'])
            || !empty($filters['batch_no'])
            || (($filters['sort_dir'] ?? 'desc') !== 'desc');
    @endphp
    <div class="stok-main-card">
        <div class="ledger-filter-bar" style="padding: 0.9rem 1.25rem; border-bottom: 1px solid #e2e8f0; background: #ffffff;">
            <form action="{{ route('produksi.packaging.floor-stock-ledger') }}" method="GET" class="fs-filter-row">
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                @if(!empty($filters['batch_no']))
                    <input type="hidden" name="batch_no" value="{{ $filters['batch_no'] }}">
                @endif

                <div class="fs-search-wrap">
                    <span class="fs-search-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari no. PCK / BPPB / batch / catatan..."
                           class="fs-search-input"
                           aria-label="Cari nomor dokumen, batch, atau keterangan"
                           oninput="clearTimeout(window.__fsLedgerSearchTmr); window.__fsLedgerSearchTmr = setTimeout(() => this.form.submit(), 400);">
                </div>

                <select id="fsItemSelect" name="barang_id" class="fs-filter-control" onchange="this.form.submit()" title="{{ $isPack ? 'Pilih Produk Jadi (FG)' : 'Pilih Bahan Kemas / Penolong' }}" aria-label="{{ $isPack ? 'Produk Jadi (FG)' : 'Bahan Kemas / Penolong' }}">
                    @forelse ($activeOptions as $opt)
                        <option value="{{ $opt->barang_id }}" {{ (int) $barangId === (int) $opt->barang_id ? 'selected' : '' }}>
                            {{ $opt->barang_nm }} ({{ $opt->barang_cd }})
                        </option>
                    @empty
                        <option value="">Belum ada item tercatat</option>
                    @endforelse
                </select>

                <select id="fsPabrikSelect" name="pabrik" class="fs-filter-control" onchange="this.form.submit()" title="Lokasi Pabrik" aria-label="Lokasi Pabrik">
                    <option value="ALL" {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Lokasi</option>
                    @foreach(($entitasOptions ?? []) as $ent)
                        <option value="{{ $ent['code'] }}" {{ ($pabrikFilter ?? 'ALL') === $ent['code'] ? 'selected' : '' }}>
                            {{ $ent['label'] }}
                        </option>
                    @endforeach
                </select>

                <select id="fsArahSelect" name="arah" class="fs-filter-control" onchange="this.form.submit()" title="Tipe Mutasi" aria-label="Tipe Mutasi">
                    <option value="">Semua Mutasi</option>
                    <option value="IN" {{ ($filters['arah'] ?? '') === 'IN' ? 'selected' : '' }}>Masuk (+) BPPB / Kembali</option>
                    <option value="OUT" {{ ($filters['arah'] ?? '') === 'OUT' ? 'selected' : '' }}>Keluar (-) Dipakai / Retur / Afkir</option>
                    @if (!$isPack)
                        <option value="OUT_RETUR" {{ ($filters['arah'] ?? '') === 'OUT_RETUR' ? 'selected' : '' }}>Retur ke Gudang</option>
                        <option value="OUT_AFKIR" {{ ($filters['arah'] ?? '') === 'OUT_AFKIR' ? 'selected' : '' }}>Afkir / Dihapuskan</option>
                    @endif
                </select>

                <div class="fs-date-range-group" title="Rentang Tanggal Mutasi">
                    <input id="fsTglDari" type="date" name="tgl_dari" value="{{ $filters['tgl_dari'] ?? '' }}" class="fs-date-input" onchange="this.form.submit()" title="Tanggal Dari" aria-label="Tanggal Dari">
                    <span class="fs-date-sep">s/d</span>
                    <input id="fsTglSampai" type="date" name="tgl_sampai" value="{{ $filters['tgl_sampai'] ?? '' }}" class="fs-date-input" onchange="this.form.submit()" title="Tanggal Sampai" aria-label="Tanggal Sampai">
                </div>

                <select name="sort_dir" class="fs-filter-control" style="max-width: 145px;" onchange="this.form.submit()" title="Urutan Log" aria-label="Urutan Log">
                    <option value="desc" {{ ($filters['sort_dir'] ?? 'desc') === 'desc' ? 'selected' : '' }}>Urutan: Terbaru</option>
                    <option value="asc" {{ ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'selected' : '' }}>Urutan: Kronologis</option>
                </select>

                @if ($hasOptionalFsFilter)
                    <x-btn-reset :href="route('produksi.packaging.floor-stock-ledger', array_filter(['jenis' => $jenis, 'barang_id' => $barangId, 'pabrik' => (($pabrikFilter ?? 'ALL') !== 'ALL') ? $pabrikFilter : null]))" title="Reset filter tipe mutasi, tanggal, urutan, batch & pencarian" />
                @endif
            </form>
        </div>

        <div class="ledger-table-header">
            <h3 class="ledger-table-title">Mutasi &amp; Kartu Sisa Bahan Fisik</h3>
            <span class="ledger-total-text">Total Mutasi: <strong>{{ $ledgerList ? $ledgerList->total() : 0 }}</strong> Transaksi</span>
        </div>

        <div class="ledger-table-wrap">
            <table class="ledger-data-table">
                <thead>
                    <tr>
                        <th class="ledger-col-no">No</th>
                        <th>Tanggal</th>
                        <th>No. Dokumen Ref</th>
                        <th>Tipe Transaksi</th>
                        <th class="ledger-col-right">Masuk (+)</th>
                        <th class="ledger-col-right">Keluar (-)</th>
                        <th class="ledger-col-right">Saldo Berjalan</th>
                        <th>Keterangan</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($ledgerList && $ledgerList->count() > 0)
                        @foreach ($ledgerList as $idx => $row)
                            <tr>
                                <td class="ledger-col-no">{{ $ledgerList->firstItem() + $idx }}</td>
                                <td class="ledger-date-cell">
                                    {{ $row['tgl'] }}
                                    <span class="ledger-time-sub">{{ $row['created_at'] }}</span>
                                </td>
                                <td>
                                    @php
                                        $rowEntCd = $row['entity_cd'] ?? 'MFI';
                                        $rowEntStyle = $rowEntCd === 'BMB'
                                            ? 'background: #ede9fe; color: #6d28d9; border: 1px solid #c4b5fd;'
                                            : ($rowEntCd === 'MFI'
                                                ? 'background: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc;'
                                                : 'background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;');
                                    @endphp
                                    <div style="display: flex; align-items: center; gap: 5px; flex-wrap: wrap;">
                                        @if ($row['ref_url'])
                                            <a href="{{ $row['ref_url'] }}" class="ledger-doc-link">
                                                {{ $row['ref_no'] }}
                                            </a>
                                        @else
                                            <span class="ledger-doc-text">{{ $row['ref_no'] }}</span>
                                        @endif
                                        <span style="font-size: 0.65rem; padding: 1px 5px; border-radius: 4px; font-weight: 800; {{ $rowEntStyle }}">{{ $rowEntCd }}</span>
                                    </div>
                                    @if (!empty($row['batch_no']))
                                        <div style="font-size: 0.7rem; color: #475569; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; margin-top: 2px;">
                                            Batch: {{ $row['batch_no'] }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if ($row['is_in'])
                                        <span class="ledger-pill-badge ledger-badge-in"><span class="dot"></span><span>{{ $row['tipe_label'] }}</span></span>
                                    @else
                                        <span class="ledger-pill-badge ledger-badge-out"><span class="dot"></span><span>{{ $row['tipe_label'] }}</span></span>
                                    @endif
                                </td>
                                <td class="ledger-col-right ledger-qty-in">
                                    @if ($row['is_in'])
                                        +{{ $fmtQty($row['qty']) }}
                                    @else
                                        <span class="ledger-qty-dash">-</span>
                                    @endif
                                </td>
                                <td class="ledger-col-right ledger-qty-out">
                                    @if (!$row['is_in'])
                                        -{{ $fmtQty($row['qty']) }}
                                    @else
                                        <span class="ledger-qty-dash">-</span>
                                    @endif
                                </td>
                                <td class="ledger-col-right ledger-saldo-val">
                                    {{ $fmtQty($row['saldo_akhir']) }}
                                </td>
                                <td class="fs-ket-cell">
                                    {{ $row['keterangan'] ?: '-' }}
                                </td>
                                <td>
                                    <span class="fs-actor-text">{{ $row['actor'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="9" class="ledger-empty-cell">
                                {{ $selectedItem ? 'Belum ada riwayat mutasi sisa bahan untuk item dan filter yang dipilih.' : 'Belum ada data sisa bahan yang tercatat di ruang kemas.' }}
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if ($ledgerList && $ledgerList->hasPages())
            <div class="stok-pagination-footer">
                {{ $ledgerList->withQueryString()->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

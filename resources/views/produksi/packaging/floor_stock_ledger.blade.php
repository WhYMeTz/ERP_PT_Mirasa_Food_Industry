@extends('layouts.app')

@section('title', 'Kartu Floor Stock Ruang Kemas - ERP PT Mirasa')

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

    {{-- 1. TOP HEADER SECTION (SERAGAM DENGAN KARTU STOK GUDANG & PRODUKSI) --}}
    <div class="ledger-top-header">
        <div>
            <div class="ledger-header-kicker">Produksi &bull; Ruang Kemas</div>
            <h1 class="ledger-header-title">Kartu Floor Stock Ruang Kemas</h1>
            <p class="ledger-header-subtitle">
                Histori audit trail mutasi masuk (dari BPPB / sisa eceran pack) dan keluar (pemakaian pada proses pengemasan).
            </p>
        </div>

        <div class="ledger-header-actions">
            <a href="{{ route('produksi.packaging.index', array_filter(['tab' => 'floor_stock', 'pabrik' => (($pabrikFilter ?? 'ALL') !== 'ALL') ? $pabrikFilter : null])) }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Floor Stock Ruang Kemas</span>
            </a>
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

    {{-- 3. MAIN CARD (4-KOLOM FILTER LEGA SEPERTI KARTU STOK GUDANG + TABLE + PAGINATION) --}}
    <div class="stok-main-card">
        <div class="ledger-filter-bar">
            <form action="{{ route('produksi.packaging.floor-stock-ledger') }}" method="GET" class="ledger-filter-form">
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                @if(!empty($filters['search']))
                    <input type="hidden" name="search" value="{{ $filters['search'] }}">
                @endif
                @if(($filters['sort_dir'] ?? 'desc') !== 'desc')
                    <input type="hidden" name="sort_dir" value="{{ $filters['sort_dir'] }}">
                @endif

                <div class="ledger-filter-field">
                    <label for="fsItemSelect" class="ledger-filter-label">{{ $isPack ? 'Produk Jadi (FG)' : 'Bahan Kemas / Penolong' }}</label>
                    <select id="fsItemSelect" name="barang_id" class="ledger-filter-control" onchange="this.form.submit()">
                        @forelse ($activeOptions as $opt)
                            <option value="{{ $opt->barang_id }}" {{ (int) $barangId === (int) $opt->barang_id ? 'selected' : '' }}>
                                {{ $opt->barang_nm }} ({{ $opt->barang_cd }})
                            </option>
                        @empty
                            <option value="">Belum ada item tercatat</option>
                        @endforelse
                    </select>
                </div>

                <div class="ledger-filter-field">
                    <label for="fsPabrikSelect" class="ledger-filter-label">Lokasi Pabrik</label>
                    <select id="fsPabrikSelect" name="pabrik" class="ledger-filter-control" onchange="this.form.submit()">
                        <option value="ALL" {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Lokasi</option>
                        @foreach(($entitasOptions ?? []) as $ent)
                            <option value="{{ $ent['code'] }}" {{ ($pabrikFilter ?? 'ALL') === $ent['code'] ? 'selected' : '' }}>
                                {{ $ent['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ledger-filter-field">
                    <label for="fsArahSelect" class="ledger-filter-label">Tipe Mutasi</label>
                    <select id="fsArahSelect" name="arah" class="ledger-filter-control" onchange="this.form.submit()">
                        <option value="">Semua Mutasi (Masuk &amp; Keluar)</option>
                        <option value="IN" {{ ($filters['arah'] ?? '') === 'IN' ? 'selected' : '' }}>Masuk (+) BPPB / Kembali</option>
                        <option value="OUT" {{ ($filters['arah'] ?? '') === 'OUT' ? 'selected' : '' }}>Keluar (-) Dipakai / Batal</option>
                    </select>
                </div>

                <div class="ledger-filter-field">
                    <label for="fsTglDari" class="ledger-filter-label">Dari Tanggal</label>
                    <input id="fsTglDari" type="date" name="tgl_dari" value="{{ $filters['tgl_dari'] ?? '' }}" class="ledger-filter-control">
                </div>

                <div class="ledger-filter-field">
                    <label for="fsTglSampai" class="ledger-filter-label">Sampai Tanggal</label>
                    <input id="fsTglSampai" type="date" name="tgl_sampai" value="{{ $filters['tgl_sampai'] ?? '' }}" class="ledger-filter-control">
                </div>

                <div class="ledger-filter-actions">
                    <button type="submit" class="btn-pill-dark btn-pill-sm">Terapkan</button>
                    @if($hasActiveFilter)
                        <a href="{{ route('produksi.packaging.floor-stock-ledger', array_filter(['jenis' => $jenis, 'barang_id' => $barangId, 'pabrik' => (($pabrikFilter ?? 'ALL') !== 'ALL') ? $pabrikFilter : null])) }}" class="btn-pill-outline btn-pill-sm">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="ledger-table-header">
            <h3 class="ledger-table-title">Mutasi &amp; Kartu Floor Stock Fisik</h3>
            <div class="fs-table-tools">
                <form action="{{ route('produksi.packaging.floor-stock-ledger') }}" method="GET" class="fs-inline-search-form">
                    <input type="hidden" name="jenis" value="{{ $jenis }}">
                    <input type="hidden" name="barang_id" value="{{ $barangId }}">
                    <input type="hidden" name="pabrik" value="{{ $pabrikFilter ?? 'ALL' }}">
                    <input type="hidden" name="arah" value="{{ $filters['arah'] ?? '' }}">
                    <input type="hidden" name="tgl_dari" value="{{ $filters['tgl_dari'] ?? '' }}">
                    <input type="hidden" name="tgl_sampai" value="{{ $filters['tgl_sampai'] ?? '' }}">
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari no. PCK / BPPB / catatan..."
                           class="fs-inline-input"
                           aria-label="Cari nomor dokumen atau keterangan">
                    <select name="sort_dir" class="fs-inline-select" onchange="this.form.submit()" aria-label="Urutan log">
                        <option value="desc" {{ ($filters['sort_dir'] ?? 'desc') === 'desc' ? 'selected' : '' }}>Urutan: Terbaru</option>
                        <option value="asc" {{ ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'selected' : '' }}>Urutan: Kronologis</option>
                    </select>
                </form>
                <span class="ledger-total-text">Total Mutasi: <strong>{{ $ledgerList ? $ledgerList->total() : 0 }}</strong> Transaksi</span>
            </div>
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
                                {{ $selectedItem ? 'Belum ada riwayat mutasi floor stock untuk item dan filter yang dipilih.' : 'Belum ada data floor stock yang tercatat di ruang kemas.' }}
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

@extends('layouts.app')

@section('title', 'Penjualan Langsung - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-index.css') }}?v={{ file_exists(public_path('css/gudang/po/po-index.css')) ? filemtime(public_path('css/gudang/po/po-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-index.css') }}?v={{ file_exists(public_path('css/penjualan/so/so-index.css')) ? filemtime(public_path('css/penjualan/so/so-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/direct-sales-index.css') }}?v={{ filemtime(public_path('css/penjualan/direct-sales-index.css')) }}">
@endpush

@section('content')
<div class="po-page-wrapper">

    {{-- 1. HEADER HALAMAN STANDAR MONOKROM OBSIDIAN SLATE --}}
    <div class="po-top-header">
        <div>
            <div class="po-header-kicker">Komersial &amp; Penjualan</div>
            <h1 class="po-header-title">Penjualan Langsung</h1>
            <p class="po-header-subtitle">
                Kelola transaksi penjualan langsung gudang pabrik dan setoran sales tanpa PO pelanggan.
            </p>
        </div>
        <div class="po-header-actions">
            <a href="{{ route('penjualan.langsung.export-excel', request()->query()) }}"
               class="btn-pill-outline"
               title="Export Data Penjualan Langsung ke Format Excel (.xlsx) sesuai filter aktif">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>
            <a href="{{ route('penjualan.langsung.create') }}" class="btn-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buat Penjualan Langsung</span>
            </a>
        </div>
    </div>

    {{-- 2. 4 KARTU KPI STANDAR MONOKROM OBSIDIAN SLATE --}}
    <div class="po-metrics-grid so-metrics-grid-4">
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Semua Transaksi</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($metrics['total_count'] ?? 0) }}</div>
            <div class="po-metric-footer">Total transaksi penjualan non-PO</div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Omzet Hari Ini</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">Rp {{ number_format($metrics['today_omzet'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer"><strong>{{ number_format($metrics['today_count'] ?? 0) }}</strong> transaksi hari ini</div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Omzet Bulan Ini</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">Rp {{ number_format($metrics['month_omzet'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer"><strong>{{ number_format($metrics['month_count'] ?? 0) }}</strong> transaksi bulan ini</div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Total Akumulasi Omzet</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">Rp {{ number_format($metrics['total_omzet'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">Akumulasi transaksi penjualan tercatat</div>
        </div>
    </div>

    {{-- 3. KARTU TABEL UTAMA + SMART LIVE SEARCH (TANPA TOMBOL FILTER) --}}
    <div class="po-main-card">
        <div class="po-control-bar">
            <form action="{{ route('penjualan.langsung.index') }}" method="GET" id="dsFilterForm" class="po-filter-form">
                <div class="po-search-wrapper">
                    <span class="po-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="dsSmartSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           autocomplete="off"
                           placeholder="Ketik no. transaksi, dokumen, pelanggan, atau sales..."
                           class="po-search-input">
                </div>

                <input type="date"
                       id="dsStartDate"
                       name="start_date"
                       value="{{ $startDate ?? '' }}"
                       class="po-select-control"
                       style="min-width: 145px; max-width: 165px;"
                       title="Dari Tanggal">

                <input type="date"
                       id="dsEndDate"
                       name="end_date"
                       value="{{ $endDate ?? '' }}"
                       class="po-select-control"
                       style="min-width: 145px; max-width: 165px;"
                       title="Sampai Tanggal">

                <a href="{{ route('penjualan.langsung.index') }}" id="btnDsResetFilter" class="btn-po-reset" title="Reset Semua Filter">Reset</a>

                <div class="po-total-badge" id="dsTotalCountBadge">
                    Total Transaksi: <strong>{{ $sales->total() }}</strong> data
                </div>
            </form>
        </div>

        {{-- TABEL TRANSAKSI PENJUALAN LANGSUNG --}}
        <div id="dsTableRegion">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="width: 45px; text-align: center;">No</th>
                            <th style="min-width: 155px; text-align: left;">No. Transaksi</th>
                            <th style="min-width: 105px; text-align: left;">Tanggal</th>
                            <th style="min-width: 190px; text-align: left;">Pelanggan / Pembeli</th>
                            <th style="min-width: 190px; text-align: left;">Item Produk</th>
                            <th style="min-width: 130px; text-align: right;">Total Tagihan</th>
                            <th style="min-width: 115px; text-align: center;">Metode Bayar</th>
                            <th style="width: 100px; text-align: center; white-space: nowrap;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sales as $index => $sale)
                            @php
                                $menuId = 'actionMenuDirect_' . $sale->so_id;
                                $firstPengeluaran = $sale->pengeluaran ? $sale->pengeluaran->first() : null;
                                $firstFaktur = $sale->faktur;
                            @endphp
                            <tr>
                                <td style="text-align: center; color: #64748b; font-size: 0.85rem;">
                                    {{ $sales->firstItem() + $index }}
                                </td>
                                <td>
                                    <a href="{{ route('penjualan.langsung.show', $sale->so_id) }}" class="po-table-no">
                                        {{ $sale->so_no }}
                                    </a>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: #334155; font-size: 0.825rem; font-variant-numeric: tabular-nums;">
                                        {{ \Carbon\Carbon::parse($sale->so_tgl)->format('d/m/Y') }}
                                    </div>
                                    <div style="font-size: 0.7rem; color: #94a3b8; margin-top: 1px;">
                                        {{ $sale->created_at ? \Carbon\Carbon::parse($sale->created_at)->format('H:i') . ' WIB' : '-' }}
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $custDisplay = trim((string) ($sale->customer->customer_nm ?? 'Pelanggan Umum'));
                                        $pembeliDisplay = trim((string) ($sale->supir_nm ?? ''));
                                        $isDistinctPembeli = $pembeliDisplay !== ''
                                            && $pembeliDisplay !== '-'
                                            && strcasecmp($pembeliDisplay, $custDisplay) !== 0;
                                    @endphp
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.85rem; margin-bottom: 2px;">
                                        {{ $custDisplay }}
                                    </div>
                                    @if ($isDistinctPembeli)
                                        <div style="font-size: 0.75rem; color: #64748b;">
                                            Pembeli: <strong style="color: #334155;">{{ $pembeliDisplay }}</strong>
                                            @if (!empty($sale->nopol_kendaraan) && $sale->nopol_kendaraan !== 'AMBIL SENDIRI') ({{ $sale->nopol_kendaraan }}) @endif
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-size: 0.8rem; color: #334155;">
                                        @php
                                            $itemCount = $sale->details->count();
                                            $firstItem = $sale->details->first();
                                        @endphp
                                        @if ($firstItem)
                                            <div style="font-weight: 600; color: #0f172a;">{{ $firstItem->barang->barang_nm ?? "Barang #{$firstItem->barang_id}" }}</div>
                                            <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                                {{ number_format((float) ($firstItem->pesan_qty ?? 0), 0) }} {{ $firstItem->satuan ?: ($firstItem->barang->satuanDasar?->satuan_nm ?? 'Karton') }}
                                                @if ($itemCount > 1)
                                                    <span style="background: #f1f5f9; color: #475569; font-size: 0.68rem; padding: 1px 6px; border-radius: 9999px; margin-left: 0.25rem;">+{{ $itemCount - 1 }} item lainnya</span>
                                                @endif
                                            </div>
                                        @else
                                            <span style="color: #94a3b8;">-</span>
                                        @endif
                                    </div>
                                </td>
                                <td style="text-align: right; vertical-align: middle;">
                                    <div class="po-nominal-value" style="white-space: nowrap;">
                                        Rp {{ number_format($sale->total_tagihan, 0, ',', '.') }}
                                    </div>
                                </td>
                                <td style="text-align: center; vertical-align: middle;">
                                    @if (strtoupper((string) $sale->top_txt) === 'TRANSFER')
                                        <span class="po-status-indicator po-status-approved">
                                            <span class="po-status-dot"></span>
                                            <span>Transfer</span>
                                        </span>
                                    @elseif (strtoupper((string) $sale->top_txt) === 'QRIS')
                                        <span class="po-status-indicator po-status-partial">
                                            <span class="po-status-dot"></span>
                                            <span>QRIS</span>
                                        </span>
                                    @else
                                        <span class="po-status-indicator po-status-completed">
                                            <span class="po-status-dot"></span>
                                            <span>Tunai</span>
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align: center; vertical-align: middle; white-space: nowrap;">
                                    <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')" title="Pilihan Aksi">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="{{ $menuId }}" class="action-dropdown-menu">
                                        <a href="{{ route('penjualan.langsung.show', $sale->so_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Detail</span>
                                        </a>
                                        <button type="button"
                                                onclick="closeAllActionDropdowns(); openNotaPdfModal('{{ route('penjualan.langsung.cetak-nota', $sale->so_id) }}', '{{ $sale->so_no }}')"
                                                class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            <span>Cetak Nota Penjualan</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #94a3b8; font-size: 0.875rem;">
                                    Tidak ada riwayat transaksi penjualan langsung yang sesuai kriteria pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($sales->hasPages())
                <div class="po-pagination-bar">
                    <div class="po-pagination-info">
                        Menampilkan <strong>{{ $sales->firstItem() }}</strong>&ndash;<strong>{{ $sales->lastItem() }}</strong> dari <strong>{{ $sales->total() }}</strong> transaksi
                    </div>
                    <div>
                        {{ $sales->withQueryString()->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>

</div>

@include('penjualan.langsung.partials.modal-preview-nota')
@endsection

@push('scripts')
    <script src="{{ asset('js/penjualan/direct-sales-index.js') }}?v={{ filemtime(public_path('js/penjualan/direct-sales-index.js')) }}"></script>
@endpush

@extends('layouts.app')

@section('title', 'Kartu Stok Bahan Baku & Penolong - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/batch-detail-modal.css') }}?v={{ file_exists(public_path('css/gudang/stok/batch-detail-modal.css')) ? filemtime(public_path('css/gudang/stok/batch-detail-modal.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/stok-ledger.css') }}?v={{ file_exists(public_path('css/gudang/stok/stok-ledger.css')) ? filemtime(public_path('css/gudang/stok/stok-ledger.css')) : time() }}">
@endpush

@section('content')
<div class="ledger-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="ledger-top-header">
        <div>
            <div class="ledger-header-kicker">Gudang Bahan &amp; Material</div>
            <h1 class="ledger-header-title">Kartu Stok Bahan Baku &amp; Penolong</h1>
            <p class="ledger-header-subtitle">
                Histori audit trail mutasi masuk (IN dari supplier) dan keluar (OUT ke produksi) bahan mentah, bumbu, minyak &amp; kemasan.
            </p>
        </div>

        <div class="ledger-header-actions">
            <a href="{{ route('gudang.stok.ledger.export-excel', request()->only(['barang_id', 'gudang_id', 'start_date', 'end_date'])) }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>
            <a href="{{ route('gudang.stok.ledger.export-pdf', request()->only(['barang_id', 'gudang_id', 'start_date', 'end_date'])) }}" target="_blank" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Export PDF</span>
            </a>
            <a href="{{ route('gudang.stok.index') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Lacak Stok</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS --}}
    @if ($selectedBarang)
        <div class="ledger-metrics-grid">
            <div class="ledger-metric-card">
                <div class="ledger-metric-top">
                    <span class="ledger-metric-label">Komoditas Aktif</span>
                    <span class="ledger-metric-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                </div>
                <div class="ledger-metric-title-row">
                    <span class="ledger-metric-value">{{ $selectedBarang->barang_nm }}</span>
                    <span class="ledger-code-pill">{{ $selectedBarang->barang_cd }}</span>
                </div>
                <div class="ledger-metric-footer">
                    Kategori: <strong>{{ $selectedBarang->jenisBarang?->jenis_barang_nm ?? '-' }}</strong> &middot;
                    Satuan Dasar: <strong>{{ $selectedBarang->satuanDasar?->satuan_nm ?? '-' }} ({{ $selectedBarang->satuanDasar?->satuan_cd ?? '-' }})</strong>
                </div>
            </div>

            <div class="ledger-metric-card">
                <div class="ledger-metric-top">
                    <span class="ledger-metric-label">Total Saldo Fisik Gudang</span>
                    <span class="ledger-metric-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                        </svg>
                    </span>
                </div>
                <div class="ledger-metric-value ledger-metric-value-lg">
                    {{ number_format((float) $totalStok, 2, ',', '.') }}
                    <span class="ledger-metric-unit">{{ $selectedBarang->satuanDasar?->satuan_cd ?? '' }}</span>
                </div>
                <div class="ledger-metric-footer">
                    Akumulasi saldo fisik on-hand sesuai filter lokasi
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
                    {{ $ledgerList ? $ledgerList->total() : 0 }}
                    <span class="ledger-metric-unit">Transaksi</span>
                </div>
                <div class="ledger-metric-footer">
                    Riwayat audit trail pergerakan stok masuk &amp; keluar
                </div>
            </div>
        </div>
    @endif

    {{-- 3. MAIN CARD (FILTER BAR + LEDGER TABLE + PAGINATION) --}}
    <div class="stok-main-card">
        <div class="ledger-filter-bar">
            <form action="{{ route('gudang.stok.ledger') }}" method="GET" class="ledger-filter-form">
                <div class="ledger-filter-field">
                    <label for="ledgerBarangSelect" class="ledger-filter-label">Bahan Baku / Penolong</label>
                    <select id="ledgerBarangSelect" name="barang_id" class="ledger-filter-control" onchange="this.form.submit()" required>
                        @foreach ($barangList as $b)
                            <option value="{{ $b->barang_id }}" {{ ($selectedBarang && $selectedBarang->barang_id == $b->barang_id) ? 'selected' : '' }}>
                                {{ $b->barang_nm }} ({{ $b->barang_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ledger-filter-field">
                    <label for="ledgerGudangSelect" class="ledger-filter-label">Perusahaan / Lokasi</label>
                    <select id="ledgerGudangSelect" name="gudang_id" class="ledger-filter-control" onchange="this.form.submit()">
                        <option value="">Semua Perusahaan / Cabang</option>
                        @foreach ($gudangList as $gdg)
                            <option value="{{ $gdg->gudang_id }}" {{ ($gudangId == $gdg->gudang_id) ? 'selected' : '' }}>
                                {{ $gdg->display_name }} ({{ $gdg->gudang_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ledger-filter-field">
                    <label for="ledgerStartDate" class="ledger-filter-label">Dari Tanggal</label>
                    <input id="ledgerStartDate" type="date" name="start_date" value="{{ $startDate ?? '' }}" class="ledger-filter-control">
                </div>

                <div class="ledger-filter-field">
                    <label for="ledgerEndDate" class="ledger-filter-label">Sampai Tanggal</label>
                    <input id="ledgerEndDate" type="date" name="end_date" value="{{ $endDate ?? '' }}" class="ledger-filter-control">
                </div>

                <div class="ledger-filter-actions">
                    <button type="submit" class="btn-pill-dark btn-pill-sm">Terapkan</button>
                    @if(!empty($startDate) || !empty($endDate) || !empty($gudangId))
                        <a href="{{ route('gudang.stok.ledger', ['barang_id' => $selectedBarang?->barang_id]) }}" class="btn-pill-outline btn-pill-sm">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="ledger-table-header">
            <h3 class="ledger-table-title">Mutasi &amp; Kartu Stok Fisik</h3>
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
                        <th>Nomor Batch</th>
                        <th class="ledger-col-center">Grade</th>
                        <th>Perusahaan / Lokasi</th>
                        <th class="ledger-col-right">Masuk (+)</th>
                        <th class="ledger-col-right">Keluar (-)</th>
                        <th class="ledger-col-right">Saldo Berjalan</th>
                        <th>Keterangan</th>
                        <th class="ledger-col-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($ledgerList)
                        @forelse ($ledgerList as $index => $row)
                            <tr>
                                <td class="ledger-col-no">{{ $ledgerList->firstItem() + $index }}</td>
                                <td class="ledger-date-cell">
                                    {{ \Carbon\Carbon::parse($row->transaksi_tgl)->format('d/m/Y') }}
                                    <span class="ledger-time-sub">
                                        {{ \Carbon\Carbon::parse($row->created_at)->format('H:i') }}
                                    </span>
                                </td>
                                <td>
                                    @if (str_starts_with($row->dokumen_no, 'GR-'))
                                        <a href="{{ route('gudang.terima.index', ['search' => $row->dokumen_no]) }}" class="ledger-doc-link">
                                            {{ $row->dokumen_no }}
                                        </a>
                                    @else
                                        <span class="ledger-doc-text">{{ $row->dokumen_no }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($row->tipe_transaksi_cd === 'IN')
                                        <span class="ledger-pill-badge ledger-badge-in"><span class="dot"></span><span>MASUK (IN)</span></span>
                                    @else
                                        <span class="ledger-pill-badge ledger-badge-out"><span class="dot"></span><span>KELUAR (OUT)</span></span>
                                    @endif
                                </td>
                                <td>
                                    <span class="batch-clickable" onclick="showBatchDetailModal('{{ $row->batch_no }}', {{ $row->barang_id }})" title="Klik untuk menelusuri isi detail &amp; riwayat batch">
                                        {{ $row->batch_no }}
                                    </span>
                                </td>
                                <td class="ledger-col-center">
                                    @php
                                        $lgUpper = strtoupper(trim((string)$row->grade_cd));
                                        $lgIsSpecial = in_array($lgUpper, ['RETUR', 'KW2', 'KW 2', 'REJECT', 'R'], true);
                                        $lgIsNonGrade = !$lgIsSpecial && (in_array($lgUpper, ['NON-GRADE', 'NON_GRADE', 'NON GRADE', '']) || ($row->barang && !$row->barang->hasGrade()));
                                    @endphp
                                    @if ($lgUpper === 'RETUR')
                                        <span class="ledger-pill-badge ledger-badge-grade-b"><span class="dot"></span><span>Retur</span></span>
                                    @elseif (in_array($lgUpper, ['KW2', 'KW 2'], true))
                                        <span class="ledger-pill-badge ledger-badge-grade-b"><span class="dot"></span><span>KW 2</span></span>
                                    @elseif ($lgIsNonGrade)
                                        <span class="ledger-pill-badge ledger-badge-grade-none"><span class="dot"></span><span>Non-Grade</span></span>
                                    @elseif ($lgUpper === 'B')
                                        <span class="ledger-pill-badge ledger-badge-grade-b"><span class="dot"></span><span>Grade B</span></span>
                                    @elseif (in_array($lgUpper, ['REJECT', 'R']))
                                        <span class="ledger-pill-badge ledger-badge-grade-reject"><span class="dot"></span><span>Afkir</span></span>
                                    @else
                                        <span class="ledger-pill-badge ledger-badge-grade-a"><span class="dot"></span><span>Grade A</span></span>
                                    @endif
                                </td>
                                <td>
                                    <span class="ledger-lokasi-text">{{ $row->gudang?->gudang_nm }}</span>
                                </td>
                                <td class="ledger-col-right ledger-qty-in">
                                    @if ($row->tipe_transaksi_cd === 'IN')
                                        +{{ number_format((float) $row->qty, 2, ',', '.') }}
                                    @else
                                        <span class="ledger-qty-dash">-</span>
                                    @endif
                                </td>
                                <td class="ledger-col-right ledger-qty-out">
                                    @if ($row->tipe_transaksi_cd === 'OUT')
                                        -{{ number_format((float) $row->qty, 2, ',', '.') }}
                                    @else
                                        <span class="ledger-qty-dash">-</span>
                                    @endif
                                </td>
                                <td class="ledger-col-right ledger-saldo-val">
                                    {{ number_format((float) $row->saldoakhir_qty, 2, ',', '.') }}
                                </td>
                                <td class="ledger-ket-text">
                                    {{ $row->keterangan_txt ?? '-' }}
                                </td>
                                <td class="ledger-col-center">
                                    @php
                                        $menuId = 'dropdown-ledger-' . $row->ledger_id;
                                    @endphp
                                    <button type="button"
                                            class="btn-action-trigger"
                                            onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="{{ $menuId }}" class="action-dropdown-menu">
                                        <button type="button" class="action-dropdown-item" onclick="showBatchDetailModal('{{ $row->batch_no }}', {{ $row->barang_id }})">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                                            <span>Dossier Batch</span>
                                        </button>
                                        @if (str_starts_with($row->dokumen_no, 'GR-'))
                                            <a href="{{ route('gudang.terima.index', ['search' => $row->dokumen_no]) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Lihat Penerimaan</span>
                                            </a>
                                        @elseif (str_starts_with($row->dokumen_no, 'PK-') || str_starts_with($row->dokumen_no, 'OUT-'))
                                            <a href="{{ route('gudang.pemakaian.index', ['search' => $row->dokumen_no]) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Lihat Pemakaian</span>
                                            </a>
                                        @elseif (str_starts_with($row->dokumen_no, 'ADJ-'))
                                            <a href="{{ route('gudang.adjustment.index', ['search' => $row->dokumen_no]) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Lihat Adjustment</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="ledger-empty-cell">
                                    Belum ada riwayat mutasi stok untuk barang dan filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    @else
                        <tr>
                            <td colspan="12" class="ledger-empty-cell">
                                Silakan pilih barang terlebih dahulu untuk melihat kartu stok.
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

@include('gudang.stok.partials.modal-batch-detail')

@push('scripts')
    <script src="{{ asset('js/gudang/stok/batch-detail-modal.js') }}?v={{ file_exists(public_path('js/gudang/stok/batch-detail-modal.js')) ? filemtime(public_path('js/gudang/stok/batch-detail-modal.js')) : time() }}"></script>
@endpush
@endsection

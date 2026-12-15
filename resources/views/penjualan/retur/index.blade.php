@extends('layouts.app')

@section('title', 'Retur Penjualan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/penjualan/retur/retur-index.css') }}?v={{ filemtime(public_path('css/penjualan/retur/retur-index.css')) }}">
@endpush

@section('content')

{{-- TOP HEADER COMMAND --}}
<div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Komersial &amp; Penjualan</div>
        <h1 style="font-size: 1.625rem; font-weight: 700; color: #0f172a; letter-spacing: -0.025em; line-height: 1.25; margin: 0;">
            Retur Penjualan
        </h1>
        <p style="font-size: 0.8125rem; color: #64748b; margin: 0.35rem 0 0 0; line-height: 1.45;">
            Monitoring penerimaan barang retur, disposisi fisik (sortir / pemusnahan), dan penyesuaian piutang customer.
        </p>
    </div>

    <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
        <a href="{{ route('penjualan.retur.export-excel', request()->query()) }}" class="btn-rt-pill-outline" title="Export Rekap Retur Penjualan ke Excel (.xlsx)">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            <span>Export Excel</span>
        </a>
        <a href="{{ route('penjualan.retur.create') }}" class="btn-rt-pill-dark">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Catat Retur Baru</span>
        </a>
    </div>
</div>

{{-- 4 KARTU METRIK OPERASIONAL RETUR (MONOKROM OBSIDIAN SLATE) --}}
<div class="retur-metrics-grid">
    <div class="retur-metric-card">
        <div class="retur-metric-header">
            <span class="retur-metric-title">Total Berita Acara</span>
            <div class="retur-metric-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
        </div>
        <div class="retur-metric-val">{{ number_format($kpi['total_trx'], 0, ',', '.') }}</div>
        <div class="retur-metric-subtext">Dokumen klaim retur pelanggan</div>
    </div>

    <div class="retur-metric-card">
        <div class="retur-metric-header">
            <span class="retur-metric-title">Total Barang Diretur</span>
            <div class="retur-metric-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
        </div>
        <div class="retur-metric-val">{{ number_format($kpi['total_qty'], 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Karton</span></div>
        <div class="retur-metric-subtext">Total kuantitas retur tercatat</div>
    </div>

    <div class="retur-metric-card">
        <div class="retur-metric-header">
            <span class="retur-metric-title">Total Nilai Retur</span>
            <div class="retur-metric-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
        <div class="retur-metric-val">Rp {{ number_format($kpi['total_nilai'], 0, ',', '.') }}</div>
        <div class="retur-metric-subtext">Akumulasi nilai komersial retur</div>
    </div>

    <div class="retur-metric-card">
        <div class="retur-metric-header">
            <span class="retur-metric-title">Retur Bulan Ini</span>
            <div class="retur-metric-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
        </div>
        <div class="retur-metric-val">{{ number_format($kpi['qty_bulan_ini'], 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Karton</span></div>
        <div class="retur-metric-subtext">Periode: {{ now()->translatedFormat('F Y') }}</div>
    </div>
</div>

{{-- MAIN UNIFIED CARD: SMART LIVE SEARCH + TABEL + PAGINATION (SELARAS GRN & FAKTUR) --}}
<div class="rt-main-card">
    <div class="rt-control-bar">
        <div class="rt-top-row">
            <h2 class="rt-card-title">Daftar Dokumen Retur Penjualan</h2>
            <div class="rt-total-badge">
                Total: <strong id="rtTotalCountValue">{{ number_format($returns->total(), 0, ',', '.') }}</strong> dokumen
            </div>
        </div>

        <form id="rtFilterForm" action="{{ route('penjualan.retur.index') }}" method="GET" class="rt-filter-form" onsubmit="return false;">
            <div class="rt-search-wrapper">
                <span class="rt-search-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="text" id="rtSearchInput" name="search" value="{{ $search }}" autocomplete="off"
                       placeholder="Cari No. Retur, No. SO, Customer, atau catatan..." class="rt-search-input">
            </div>

            <div class="rt-date-range-group">
                <input type="date" id="rtDateFrom" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="rt-date-input" title="Dari Tanggal" aria-label="Dari Tanggal">
                <span class="rt-date-sep">s/d</span>
                <input type="date" id="rtDateTo" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="rt-date-input" title="Sampai Tanggal" aria-label="Sampai Tanggal">
            </div>

            <select id="rtTindakanSelect" name="tindakan_cd" class="rt-select-control" aria-label="Tindakan Komersial">
                <option value="">Semua Tindakan</option>
                <option value="TUKAR_GULING" {{ ($filters['tindakan_cd'] ?? '') === 'TUKAR_GULING' ? 'selected' : '' }}>Kirim Ulang (Replace)</option>
                <option value="POTONG_TAGIHAN" {{ ($filters['tindakan_cd'] ?? '') === 'POTONG_TAGIHAN' ? 'selected' : '' }}>Potong Tagihan (Credit Note)</option>
                <option value="REFUND_TUNAI" {{ ($filters['tindakan_cd'] ?? '') === 'REFUND_TUNAI' ? 'selected' : '' }}>Refund Tunai / Transfer</option>
            </select>

            <select id="rtStatusSelect" name="status_cd" class="rt-select-control" aria-label="Status Retur">
                <option value="">Semua Status</option>
                <option value="CONFIRMED" {{ ($filters['status_cd'] ?? '') === 'CONFIRMED' ? 'selected' : '' }}>Terkonfirmasi</option>
                <option value="VOID" {{ ($filters['status_cd'] ?? '') === 'VOID' ? 'selected' : '' }}>Dibatalkan (Void)</option>
            </select>

            <select id="rtSettleSelect" name="settle_status" class="rt-select-control" aria-label="Status Penyelesaian">
                <option value="">Semua Penyelesaian</option>
                <option value="PENDING" {{ ($filters['settle_status'] ?? '') === 'PENDING' ? 'selected' : '' }}>Menunggu Proses</option>
                <option value="SETTLED" {{ ($filters['settle_status'] ?? '') === 'SETTLED' ? 'selected' : '' }}>Selesai</option>
            </select>

            <button type="button" id="btnResetRtFilter" class="btn-rt-reset">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset</span>
            </button>
        </form>
    </div>

    <div id="rtTableCardContainer">
        <div style="width: 100%; overflow-x: hidden;">
            <table class="table-retur" style="width: 100%; table-layout: auto;">
                <thead>
                    <tr>
                        <th style="width: 36px; text-align: center;">No.</th>
                        <th>Dokumen Retur &amp; Ref SO</th>
                        <th>Mitra Customer &amp; Tindakan</th>
                        <th>Rincian Barang &amp; Disposisi</th>
                        <th style="text-align: right; white-space: nowrap;">Qty</th>
                        <th style="text-align: right; white-space: nowrap;">Total Nilai</th>
                        <th style="text-align: center; white-space: nowrap;">Status</th>
                        <th style="width: 78px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($returns as $idx => $item)
                        @php
                            $menuId = 'smartActionRetur_' . $item->retur_id;
                            $qtyMasuk = (float) $item->total_qty_masuk_persediaan;
                            $qtyMusnah = (float) $item->total_qty_dimusnahkan;
                            if ($qtyMasuk == 0 && $qtyMusnah == 0) {
                                $qtyMasuk = (float) $item->total_qty;
                            }
                            $firstMasukDtl = $item->details->first(fn($d) => (float) ($d->qty_masuk_persediaan ?? 0) > 0) ?? $item->details->first();
                            $isJbpRetur = str_contains((string) ($item->order?->so_no ?? ''), '/JBP/');
                            $kartuStokUrl = ($qtyMasuk > 0 && $firstMasukDtl)
                                ? route($isJbpRetur ? 'gudang.stok.ledger' : 'produksi.stok.ledger', [
                                    'barang_id' => $firstMasukDtl->barang_id,
                                    'gudang_id' => $item->gudang_id,
                                ])
                                : null;
                            $canEditRetur = $item->status_cd === 'CONFIRMED'
                                && !($item->tindakan_cd === 'REFUND_TUNAI' && strtoupper((string) $item->refund_status) === 'SETTLED')
                                && !($item->tindakan_cd === 'TUKAR_GULING' && ((float) ($item->replace_qty_sent ?? 0) > 0.0001 || in_array(strtoupper((string) $item->replace_status), ['PARTIAL', 'SETTLED'], true)));
                        @endphp
                        <tr class="{{ $item->status_cd === 'VOID' ? 'tr-void' : '' }}">
                            <td style="text-align: center; color: #94a3b8; font-weight: 600; font-size: 0.8rem;">
                                {{ $returns->firstItem() + $idx }}
                            </td>
                            <td>
                                <a href="{{ route('penjualan.retur.show', $item->retur_id) }}" class="retur-code-link" style="white-space: nowrap;">
                                    {{ $item->retur_no }}
                                </a>
                                <span class="retur-date-sub">
                                    {{ $item->retur_tgl ? $item->retur_tgl->format('d/m/Y') : '-' }}
                                    @if ($item->order)
                                        @php
                                            $refSoNo = (string) ($item->order->so_no ?? '');
                                            $refRoute = str_contains($refSoNo, '/PJL/')
                                                ? route('penjualan.direct.show', $item->so_id)
                                                : (str_contains($refSoNo, '/JBP/')
                                                    ? route('penjualan.bahan-penolong.show', $item->so_id)
                                                    : route('penjualan.so.show', $item->so_id));
                                        @endphp
                                        &bull; <a href="{{ $refRoute }}" style="color: #475569; font-weight: 600; text-decoration: none;">{{ $refSoNo }}</a>
                                    @endif
                                </span>
                                @if($item->alasan_txt)
                                    <div class="retur-note-tag" title="{{ $item->alasan_txt }}">
                                        <span>{{ Str::limit($item->alasan_txt, 32) }}</span>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="customer-nm">{{ $item->customer?->customer_nm ?? '-' }}</div>
                                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.25rem;">
                                    @if($item->tindakan_cd === 'POTONG_TAGIHAN')
                                        <span class="badge-tindakan-potong" title="Pengurangan saldo piutang customer / credit note">Potong Tagihan (Credit Note)</span>
                                        @if($item->status_cd === 'CONFIRMED')
                                            <span class="badge-settle-done">Piutang Terpotong</span>
                                        @endif
                                    @elseif($item->tindakan_cd === 'REFUND_TUNAI')
                                        <span class="badge-tindakan-refund" title="Pengembalian dana tunai / transfer bank (BKK)">Refund Tunai / Transfer</span>
                                        @if($item->status_cd === 'CONFIRMED')
                                            @if(strtoupper((string) $item->refund_status) === 'SETTLED')
                                                <span class="badge-settle-done" title="Dicairkan via {{ $item->refundKasBank?->nama_akun ?? 'Kas/Bank' }}">Refund Lunas</span>
                                            @else
                                                <span class="badge-settle-pending">Menunggu Refund</span>
                                            @endif
                                        @endif
                                    @else
                                        <span class="badge-tindakan-tukar" title="Kirim ulang / ganti barang fisik (Replace)">Kirim Ulang (Replace)</span>
                                        @if($item->status_cd === 'CONFIRMED')
                                            @if(strtoupper((string) $item->replace_status) === 'SETTLED')
                                                <span class="badge-settle-done">Pengganti Terkirim</span>
                                            @elseif(strtoupper((string) $item->replace_status) === 'PARTIAL')
                                                <span class="badge-settle-pending">Kirim {{ number_format((float) $item->replace_qty_sent, 0, ',', '.') }}/{{ number_format((float) $item->total_qty, 0, ',', '.') }}</span>
                                            @else
                                                <span class="badge-settle-pending">Menunggu Kirim Ganti</span>
                                            @endif
                                        @endif
                                    @endif
                                    @if ($item->order?->faktur_no)
                                        <span style="font-size: 0.7rem; color: #64748b;">{{ $item->order->faktur_no }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="retur-item-list">
                                    @foreach($item->details as $dtl)
                                        <div class="retur-item-row">
                                            <span class="retur-item-name">{{ $dtl->barang?->barang_nm ?? '-' }}</span>
                                            <span class="retur-item-qty">{{ number_format((float) $dtl->qty_retur, 0, ',', '.') }} unit</span>
                                            <span class="retur-item-cond">({{ $dtl->kondisi_label }})</span>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="disposisi-tags-wrapper" style="margin-top: 0.3rem;">
                                    @if($qtyMasuk > 0)
                                        @if($kartuStokUrl)
                                            <a href="{{ $kartuStokUrl }}" class="disposisi-tag disposisi-tag-kw2" style="text-decoration: none;" title="Klik untuk lacak mutasi masuk di Kartu Stok Gudang">
                                                <span>Masuk Stok: <strong>{{ number_format($qtyMasuk, 0, ',', '.') }}</strong> &rarr;</span>
                                            </a>
                                        @else
                                            <span class="disposisi-tag disposisi-tag-kw2">
                                                <span>Masuk Stok: <strong>{{ number_format($qtyMasuk, 0, ',', '.') }}</strong></span>
                                            </span>
                                        @endif
                                    @endif
                                    @if($qtyMusnah > 0)
                                        <span class="disposisi-tag disposisi-tag-musnah">
                                            <span>Dimusnahkan: <strong>{{ number_format($qtyMusnah, 0, ',', '.') }}</strong></span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: right; white-space: nowrap;" class="col-tabular">
                                {{ number_format((float) $item->total_qty, 0, ',', '.') }}
                            </td>
                            <td style="text-align: right; white-space: nowrap;" class="col-tabular">
                                Rp {{ number_format((float) $item->total_nilai, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                {!! $item->status_badge !!}
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('penjualan.retur.show', $item->retur_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Detail Retur</span>
                                    </a>

                                    @if($kartuStokUrl)
                                        <a href="{{ $kartuStokUrl }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                            <span>Lacak di Kartu Stok</span>
                                        </a>
                                    @endif

                                    <a href="{{ route('penjualan.retur.export-pdf', $item->retur_id) }}" target="_blank" rel="noopener" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak BA Retur (PDF)</span>
                                    </a>

                                    @if($qtyMusnah > 0)
                                        <a href="{{ route('penjualan.retur.berita-acara-pemusnahan', $item->retur_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>BAP Pemusnahan</span>
                                        </a>
                                    @endif

                                    @if($item->status_cd === 'CONFIRMED' && $item->tindakan_cd === 'REFUND_TUNAI' && strtoupper((string) $item->refund_status) !== 'SETTLED')
                                        <button type="button" class="action-dropdown-item" style="color: #0f172a; font-weight: 600;"
                                            onclick='openRefundReturModal({{ $item->retur_id }}, @json($item->retur_no), @json($item->order?->so_no ?? "-"), @json($item->customer?->customer_nm ?? "Customer"), {{ (float) $item->total_nilai }})'>
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            <span>Catat Refund (BKK)</span>
                                        </button>
                                    @endif

                                    @if($canEditRetur)
                                        <a href="{{ route('penjualan.retur.edit', $item->retur_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Retur</span>
                                        </a>
                                    @endif

                                    @if($item->status_cd === 'CONFIRMED')
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" class="action-dropdown-item danger-item" onclick="openVoidModal({{ $item->retur_id }}, '{{ $item->retur_no }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Batalkan (Void)</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2.75rem 1rem; color: #94a3b8;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 0.45rem;">
                                    <svg width="34" height="34" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 15v-1a4 4 0 00-4-4H4m0 0l4 4m-4-4l4-4m12 11a4 4 0 004-4v-1a4 4 0 00-4-4h-4"/></svg>
                                    <span style="font-weight: 600; color: #64748b;">Belum Ada Dokumen Retur Penjualan</span>
                                    <span style="font-size: 0.775rem;">Semua barang terkirim ke customer aman dan belum ada klaim pengembalian.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('penjualan.partials.pagination-modern', [
            'paginator' => $returns,
            'unit' => 'dokumen',
        ])
    </div>
</div>

{{-- MODAL VOID RETUR & MODAL PENCAIRAN REFUND --}}
@include('penjualan.retur.partials.modal-void-retur')
@include('penjualan.retur.partials.modal-refund-retur')

@endsection

@push('scripts')
    <script src="{{ asset('js/penjualan/retur/retur-index.js') }}?v={{ filemtime(public_path('js/penjualan/retur/retur-index.js')) }}"></script>
@endpush

@extends('layouts.executive')

@section('title', 'Tinjauan PO Penjualan ' . $so->so_no . ' - Mirasa Executive')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-review.css') }}?v={{ filemtime(public_path('css/gudang/po/po-review.css')) }}">
    <style>
        .po-review-wrapper .mac-doc-title-block h1 { font-size: 1.15rem; }
        .po-review-wrapper .mac-kpi-value { font-size: 1.32rem; line-height: 1.25; }
        .po-review-wrapper .mac-vendor-name { font-size: 0.95rem; }
        .po-review-wrapper .mac-card-title { font-size: 0.76rem; }
        .po-review-wrapper .mac-kv-row { font-size: 0.8rem; }
        .po-review-wrapper .mac-table-title { font-size: 0.9rem; }

        /* Modal revisi: tampil lewat class .so-open */
        #modalRevisionSo { display: none !important; }
        #modalRevisionSo.so-open { display: flex !important; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; opacity: 1 !important; visibility: visible !important; pointer-events: auto !important; }
        #modalRevisionSo.so-open .modal-review-content { opacity: 1 !important; transform: none !important; }
    </style>
@endpush

@php
    $st = $so->status_cd;
    $isApprovedState = in_array($st, ['APPROVED', 'PROCESSING', 'PARTIAL', 'COMPLETED'], true);
    $canDecide = in_array($st, ['PENDING_APPROVAL', 'REVISION'], true);

    $tglSo = $so->so_tgl ? $so->so_tgl->translatedFormat('d F Y') : '-';
    $tglEta = $so->tgl_kirim_estimasi ? $so->tgl_kirim_estimasi->translatedFormat('d F Y') : 'Sesuai Jadwal';

    $totalDiskon = (float) $so->diskon_total + (float) $so->potongan_nominal;
    $kurangStokCount = 0;
    $rugiCount = 0;
    $analyzedItems = [];
    foreach ($so->details as $dtl) {
        $qtyPesan = (float) $dtl->pesan_qty;
        $satuan = strtoupper($dtl->satuan ?: ($dtl->barang?->satuanDasar?->satuan_cd ?? 'KTN'));
        $stokInfo = $stockMap[$dtl->barang_id] ?? null;
        $stokAvail = is_array($stokInfo)
            ? (float) ($stokInfo['available_qty'] ?? $stokInfo['total_stok'] ?? 0)
            : (float) ($stokInfo ?? 0);
        $isCukup = $stokAvail >= $qtyPesan;
        if (!$isCukup) {
            $kurangStokCount++;
        }

        $hargaSatuan = (float) $dtl->harga_satuan;
        $diskonRow = (float) $dtl->diskon_nominal + (float) $dtl->potongan_nominal;
        $hargaNet = $qtyPesan > 0 ? max(0, $hargaSatuan - ($diskonRow / $qtyPesan)) : $hargaSatuan;
        $hppSatuan = (float) ($hppMap[$dtl->barang_id] ?? 0);
        $marginUnit = $hppSatuan > 0 ? ($hargaNet - $hppSatuan) : null;
        $marginPct = $hppSatuan > 0 ? round(($marginUnit / $hppSatuan) * 100, 1) : null;
        $isRugi = $hppSatuan > 0 && $marginUnit < 0;
        if ($isRugi) {
            $rugiCount++;
        }

        $analyzedItems[] = [
            'barang_cd'    => $dtl->barang?->barang_cd ?? '-',
            'barang_nm'    => $dtl->barang?->barang_nm ?? '-',
            'satuan'       => $satuan,
            'pesan_qty'    => $qtyPesan,
            'stok_avail'   => $stokAvail,
            'is_cukup'     => $isCukup,
            'harga_satuan' => $hargaSatuan,
            'diskon_row'   => $diskonRow,
            'hpp_satuan'   => $hppSatuan,
            'margin_unit'  => $marginUnit,
            'margin_pct'   => $marginPct,
            'is_rugi'      => $isRugi,
            'subtotal'     => (float) $dtl->subtotal_tagihan,
        ];
    }

    $recStatusCode = strtoupper((string) ($receivableStatus['status'] ?? 'SAFE'));
    $recHasWarning = $recStatusCode !== 'SAFE';
@endphp

@section('content')
<div class="po-review-wrapper anim-fade-up">

    {{-- 1. Header Toolbar (100% Identik dengan Review PO Pembelian) --}}
    <div class="mac-review-header">
        <div class="mac-header-left">
            <a href="{{ route('gudang.po.approval_center.so') }}" class="btn-mac-back">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Antrean PO Penjualan</span>
            </a>

            <div class="mac-doc-title-block">
                <h1>
                    <span>{{ $so->so_no }}</span>
                </h1>
            </div>

            <div>
                @if($st === 'PENDING_APPROVAL')
                    <span class="mac-status-chip">
                        &#9679; Menunggu Keputusan Atasan
                    </span>
                @elseif($isApprovedState)
                    <span class="mac-status-chip approved">
                        &#10003; Telah Disahkan (Approved)
                    </span>
                @elseif($st === 'REVISION')
                    <span class="mac-status-chip">
                        Dalam Arahan Revisi
                    </span>
                @elseif($st === 'REJECTED')
                    <span class="mac-status-chip" style="color: #dc2626;">
                        &#10005; Ditolak Manajemen
                    </span>
                @else
                    <span class="mac-status-chip">
                        {{ $st }}
                    </span>
                @endif
            </div>
        </div>

    </div>

    {{-- Feedback Alerts --}}
    @if(session('success'))
        <div style="background: #18181b; color: #ffffff; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; font-size: 0.85rem; display: flex; align-items: center; gap: 0.65rem;">
            <svg width="18" height="18" fill="none" stroke="#4ade80" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991c1c; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; font-size: 0.85rem; display: flex; align-items: center; gap: 0.65rem;">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>{{ session('error') ?: $errors->first() }}</div>
        </div>
    @endif

    {{-- 2. Top 3 Minimal macOS KPI Cards (100% Identik dengan Review PO Pembelian) --}}
    <div class="mac-kpi-grid">
        {{-- Card 1: Total Tagihan PO Penjualan (Solid Black) --}}
        <div class="mac-kpi-card kpi-dark-highlight">
            <div class="mac-kpi-card-header">
                <span class="mac-kpi-label">Total Tagihan PO Penjualan</span>
                <span style="font-size: 0.725rem; color: #a1a1aa; font-weight: 600;">{{ $so->ppn_tipe === 'PPN_11' ? 'PPN 11%' : 'Non-PPN' }}</span>
            </div>
            <div class="mac-kpi-value">
                Rp {{ number_format((float) $so->total_tagihan, 0, ',', '.') }}
            </div>
            <p class="mac-kpi-subtext">
                Termin: <strong>{{ $so->top_txt ?: ($so->customer?->top_txt ?: 'Tunai / Standar') }}</strong>
            </p>
        </div>

        {{-- Card 2: Ketersediaan Stok FG Gudang --}}
        <div class="mac-kpi-card">
            <div class="mac-kpi-card-header">
                <span class="mac-kpi-label">Ketersediaan Stok FG</span>
                <span style="font-size: 0.725rem; color: #71717a; font-weight: 600;">Audit Gudang FG</span>
            </div>
            <div class="mac-kpi-value">
                {{ $kurangStokCount > 0 ? ($kurangStokCount . ' Item Kurang') : 'Stok Siap Kirim' }}
            </div>
            <p class="mac-kpi-subtext">
                @if($kurangStokCount > 0)
                    Terdapat {{ $kurangStokCount }} dari {{ count($analyzedItems) }} produk dengan stok gudang di bawah kuantitas pesanan.
                @else
                    Seluruh {{ count($analyzedItems) }} produk jadi tersedia cukup di Gudang FG untuk dikirim.
                @endif
            </p>
        </div>

        {{-- Card 3: Status Piutang Pelanggan --}}
        <div class="mac-kpi-card">
            <div class="mac-kpi-card-header">
                <span class="mac-kpi-label">Status Piutang Pelanggan</span>
                <span style="font-size: 0.725rem; color: #71717a; font-weight: 600;">Credit Check</span>
            </div>
            <div class="mac-kpi-value">
                @if($recHasWarning)
                    {{ (int) ($receivableStatus['unpaid_count'] ?? 0) }} Faktur Lewat Tempo
                @else
                    Lancar
                @endif
            </div>
            <p class="mac-kpi-subtext">
                Piutang berjalan: <strong>{{ $receivableStatus['total_formatted'] ?? 'Rp 0' }}</strong> ({{ (int) ($receivableStatus['unpaid_count'] ?? 0) }} faktur belum lunas).
            </p>
        </div>
    </div>

    {{-- 3. Detail Grid Layout (Left: Pelanggan & Pengiriman, Right: Catatan & Rekap Finansial) --}}
    <div class="mac-detail-grid">

        {{-- Card A: Pelanggan & Pengiriman --}}
        <div class="mac-card">
            <h3 class="mac-card-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                Pelanggan &amp; Pengiriman
            </h3>

            <div class="mac-vendor-name">
                {{ $so->customer?->customer_nm ?? 'Pelanggan Umum' }}
            </div>
            <div class="mac-vendor-address">
                {{ $so->customer?->alamat_txt ?? $so->customer?->alamat ?? 'Alamat pelanggan belum terdata' }}<br>
                Kode: {{ $so->customer?->customer_cd ?? '-' }} &bull; Telp: {{ $so->customer?->telp_no ?? $so->customer?->kontak_no ?? '-' }}
            </div>

            <div class="mac-key-value-list">
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Tanggal PO Penjualan</span>
                    <span class="mac-kv-val">{{ $tglSo }}</span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">No. PO Customer</span>
                    <span class="mac-kv-val">{{ $so->customer_po_no ?: '-' }}</span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Estimasi Kirim</span>
                    <span class="mac-kv-val">{{ $tglEta }}</span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Armada / Supir</span>
                    <span class="mac-kv-val">{{ ($so->supir_nm || $so->nopol_kendaraan) ? trim(($so->supir_nm ?: '-') . ' / ' . ($so->nopol_kendaraan ?: '-')) : 'Belum dijadwalkan' }}</span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Admin Pembuat</span>
                    <span class="mac-kv-val">{{ $so->created_by ?: '-' }}</span>
                </div>
            </div>
        </div>

        {{-- Card B: Catatan & Rekap Finansial --}}
        <div class="mac-card">
            <h3 class="mac-card-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Catatan Penjualan &amp; Rekap Finansial
            </h3>

            <div class="mac-memo-box">
                <strong style="display: block; font-size: 0.775rem; text-transform: uppercase; letter-spacing: 0.03em; color: #71717a; margin-bottom: 4px;">
                    Catatan dari Admin Penjualan:
                </strong>
                @if(!empty(trim((string) $so->catatan_txt)))
                    "{{ $so->catatan_txt }}"
                @else
                    <span style="color: #71717a; font-style: italic;">Tidak ada catatan tambahan.</span>
                @endif
            </div>

            @if($recHasWarning)
                <div class="mac-memo-box" style="background: #fffbeb; color: #92400e; margin-top: 0.65rem; border: 1px solid #fde68a;">
                    <strong style="display: block; font-size: 0.775rem; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">
                        Perhatian Piutang Pelanggan:
                    </strong>
                    {{ $receivableStatus['message'] ?? 'Pelanggan memiliki tagihan belum lunas.' }}
                </div>
            @endif

            @if($rugiCount > 0)
                <div class="mac-memo-box" style="background: #fef2f2; color: #991b1b; margin-top: 0.65rem; border: 1px solid #fecaca;">
                    <strong style="display: block; font-size: 0.775rem; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">
                        Perhatian Harga di Bawah HPP:
                    </strong>
                    Terdapat {{ $rugiCount }} dari {{ count($analyzedItems) }} produk dengan harga jual lebih rendah dari HPP acuan pabrik. Mohon tinjau sebelum menyetujui.
                </div>
            @endif

            @if($isApprovedState && !empty($so->approved_by))
                <div class="mac-memo-box" style="background: #18181b; color: #ffffff; margin-top: 0.65rem;">
                    <strong style="display: block; font-size: 0.775rem; text-transform: uppercase; letter-spacing: 0.03em; color: #a1a1aa; margin-bottom: 4px;">
                        Disahkan oleh {{ $so->approved_by }}{{ $so->approved_at ? ' (' . $so->approved_at->format('d/m/Y H:i') . ')' : '' }}:
                    </strong>
                    @if(!empty(trim((string) $so->approval_notes)))
                        "{{ $so->approval_notes }}"
                    @else
                        <span style="color: #a1a1aa; font-style: italic;">Tanpa catatan tambahan.</span>
                    @endif
                </div>
            @elseif(in_array($st, ['REVISION', 'REJECTED'], true) && !empty($so->approval_notes))
                <div class="mac-memo-box" style="background: #fef2f2; color: #991c1c; margin-top: 0.65rem; border: 1px solid #fecaca;">
                    <strong style="display: block; font-size: 0.775rem; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">
                        {{ $st === 'REVISION' ? 'Arahan Revisi' : 'Alasan Penolakan' }} ({{ $so->approved_by ?: 'Pimpinan' }}):
                    </strong>
                    "{{ $so->approval_notes }}"
                </div>
            @endif

            <div class="mac-key-value-list" style="margin-top: 1rem;">
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Subtotal Bruto</span>
                    <span class="mac-kv-val">Rp {{ number_format((float) $so->subtotal_bruto, 0, ',', '.') }}</span>
                </div>
                @if($totalDiskon > 0)
                    <div class="mac-kv-row">
                        <span class="mac-kv-key">Diskon &amp; Potongan</span>
                        <span class="mac-kv-val" style="color: #b45309;">- Rp {{ number_format($totalDiskon, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="mac-kv-row">
                    <span class="mac-kv-key">PPN ({{ number_format((float) $so->ppn_persen, 0) }}%)</span>
                    <span class="mac-kv-val">Rp {{ number_format((float) $so->ppn_nominal, 0, ',', '.') }}</span>
                </div>
                <div class="mac-kv-row" style="padding-top: 0.5rem; border-top: 1px solid var(--mac-border); font-size: 0.88rem;">
                    <span class="mac-kv-key" style="font-weight: 700; color: var(--mac-black);">Grand Total Tagihan</span>
                    <span class="mac-kv-val" style="font-size: 1rem; font-weight: 800; color: var(--mac-black);">Rp {{ number_format((float) $so->total_tagihan, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Full Table: Lembar Verifikasi Produk Jadi (100% Identik dengan Review PO Pembelian) --}}
    <div class="mac-table-card">
        <div class="mac-table-header">
            <h3 class="mac-table-title">Lembar Verifikasi Kuantitas &amp; Harga Produk Jadi (FG)</h3>
            <span style="font-size: 0.75rem; color: #71717a; font-weight: 600; background: #f4f4f5; padding: 4px 10px; border-radius: 9999px;">
                Total {{ count($analyzedItems) }} Produk Terdaftar
            </span>
        </div>

        <div class="mac-table-responsive">
            <table class="mac-modern-table">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">#</th>
                        <th>Produk Jadi (FG)</th>
                        <th style="text-align: right;">Kuantitas Pesan</th>
                        <th style="text-align: center;">Stok Gudang FG</th>
                        <th style="text-align: right;">Harga Satuan</th>
                        <th style="text-align: right;">Acuan HPP &amp; Margin</th>
                        <th style="text-align: right;">Subtotal (Rp)</th>
                        <th style="text-align: center;">Ketersediaan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analyzedItems as $index => $item)
                        <tr>
                            <td style="text-align: center; color: #a1a1aa; font-weight: 700;">
                                {{ $index + 1 }}
                            </td>
                            <td>
                                <span style="font-weight: 700; color: var(--mac-black); font-size: 0.9rem; display: block;">
                                    {{ $item['barang_nm'] }}
                                </span>
                                <span style="font-size: 0.75rem; color: #71717a;">
                                    {{ $item['barang_cd'] }} &bull; Satuan: <strong>{{ $item['satuan'] }}</strong>
                                </span>
                            </td>
                            <td style="text-align: right; font-weight: 800; color: var(--mac-black);">
                                {{ number_format($item['pesan_qty'], fmod($item['pesan_qty'], 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $item['satuan'] }}
                            </td>
                            <td style="text-align: center;">
                                <div style="font-weight: 700; color: var(--mac-black);">
                                    {{ number_format($item['stok_avail'], fmod($item['stok_avail'], 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $item['satuan'] }}
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <div style="font-weight: 700; color: var(--mac-black);">
                                    Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }}
                                </div>
                                @if($item['diskon_row'] > 0)
                                    <div style="font-size: 0.725rem; color: #b45309;">
                                        Diskon: Rp {{ number_format($item['diskon_row'], 0, ',', '.') }}
                                    </div>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                @if($item['hpp_satuan'] > 0)
                                    <div style="font-size: 0.76rem; color: #52525b;">
                                        HPP: <strong style="color: var(--mac-black);">Rp {{ number_format($item['hpp_satuan'], 0, ',', '.') }}</strong>
                                    </div>
                                    @if($item['is_rugi'])
                                        <span style="display: inline-block; margin-top: 2px; padding: 1px 7px; border-radius: 9999px; background: #fee2e2; color: #991b1b; font-size: 0.7rem; font-weight: 700;">
                                            Di Bawah HPP (-Rp {{ number_format(abs($item['margin_unit']), 0, ',', '.') }})
                                        </span>
                                    @else
                                        <span style="display: inline-block; margin-top: 2px; padding: 1px 7px; border-radius: 9999px; background: #ecfdf5; color: #047857; font-size: 0.7rem; font-weight: 700;">
                                            +Rp {{ number_format($item['margin_unit'], 0, ',', '.') }} ({{ number_format($item['margin_pct'], 1, ',', '.') }}%)
                                        </span>
                                    @endif
                                @else
                                    <span style="font-size: 0.75rem; color: #a1a1aa;">Belum ada HPP</span>
                                @endif
                            </td>
                            <td style="text-align: right; font-weight: 800; color: var(--mac-black); font-size: 0.925rem;">
                                Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                            </td>
                            <td style="text-align: center;">
                                @if($item['is_cukup'])
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; background: #f4f4f5; color: #27272a; font-size: 0.725rem; font-weight: 700;">
                                        Cukup
                                    </span>
                                @else
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; background: #fee2e2; color: #991c1c; font-size: 0.725rem; font-weight: 700;">
                                        Stok Kurang
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 5. Sticky Floating Decision Dock (100% Identik dengan Review PO Pembelian) --}}
    <div class="mac-decision-dock no-print">
            <button type="button" class="btn-dock-item btn-dock-glass" onclick="openSoDoc()">
                <span>Lihat Dokumen</span>
            </button>
        @if($canDecide)
            @if($st === 'PENDING_APPROVAL')
                <button type="button" class="btn-dock-item btn-dock-glass" onclick="openSoModal('modalRevisionSo')">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Minta Revisi</span>
                </button>
            @endif

            <button type="button" class="btn-dock-item btn-dock-danger" onclick="openSoModal('modalRejectSo')">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <span>Tolak</span>
            </button>

            <button type="button" class="btn-dock-item btn-dock-primary-white" onclick="openSoModal('modalApproveSo')">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                <span>Setujui Dokumen (Approve)</span>
            </button>
        @else
            <span style="font-size: 0.8125rem; color: #a1a1aa; padding: 0 0.5rem;">
                Status: <strong style="color: #ffffff;">{{ $st }}</strong>
            </span>
        @endif
    </div>

</div>

@include('approval.so.partial.modal-document-preview-so')

{{-- MODALS (Menggunakan Gaya Minimalis Monokrom Portal Atasan) --}}
<div id="modalApproveSo" class="mac-modal-overlay" onclick="if (event.target === this) closeSoModal('modalApproveSo')" style="display:none; position:fixed; inset:0; background:rgba(9,9,11,0.55); z-index:9999; align-items:center; justify-content:center; padding:1.25rem;">
    <div style="background:#ffffff; border:1px solid #e4e4e7; border-radius:14px; width:100%; max-width:460px; overflow:hidden; box-shadow:0 20px 40px rgba(0,0,0,0.18);" role="dialog" aria-modal="true" aria-labelledby="modalApproveSoTitle">
        <form method="POST" action="{{ route('gudang.po.approval_center.so_approve', $so->so_id) }}">
            @csrf
            <div style="padding:1rem 1.25rem; border-bottom:1px solid #e4e4e7; display:flex; align-items:center; justify-content:space-between;">
                <strong id="modalApproveSoTitle" style="font-size:0.95rem; color:#09090b;">Setujui PO Penjualan {{ $so->so_no }}</strong>
                <button type="button" onclick="closeSoModal('modalApproveSo')" aria-label="Tutup" style="background:none; border:none; font-size:1.2rem; color:#71717a; cursor:pointer;">&times;</button>
            </div>
            <div style="padding:1.1rem 1.25rem;">
                <p style="font-size:0.82rem; color:#52525b; margin:0 0 0.8rem 0; line-height:1.5;">
                    PO Penjualan ini akan disahkan dan langsung masuk antrean <strong>Pengeluaran Barang (Surat Jalan)</strong> Gudang FG.
                </p>
                <label for="approveNotesInput" style="display:block; font-size:0.78rem; font-weight:700; color:#27272a; margin-bottom:0.35rem;">Catatan Persetujuan (Opsional)</label>
                <textarea id="approveNotesInput" name="approval_notes" rows="3" style="width:100%; box-sizing:border-box; border:1px solid #d4d4d8; border-radius:8px; padding:0.6rem 0.75rem; font-size:0.82rem; font-family:inherit;" placeholder="Tambahkan catatan jika diperlukan..."></textarea>
            </div>
            <div style="padding:0.85rem 1.25rem; border-top:1px solid #e4e4e7; background:#fafafa; display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" onclick="closeSoModal('modalApproveSo')" class="btn-mac-back">Batal</button>
                <button type="submit" class="btn-mac-back" style="background:#18181b; color:#ffffff; border-color:#18181b;">Ya, Setujui PO</button>
            </div>
        </form>
    </div>
</div>

<div id="modalRevisionSo" class="modal-review-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalRevisionSoTitle" onclick="if (event.target === this) closeSoModal('modalRevisionSo')">
    <div class="modal-review-content modal-review-wide">
        {{-- macOS Window Titlebar --}}
        <div class="macos-doc-modal-header">
            <div class="mac-traffic-lights" aria-label="Window Controls">
                <button type="button" class="mac-traffic-dot red" onclick="closeSoModal('modalRevisionSo')" title="Tutup (Esc)"><span class="mac-traffic-icon">&times;</span></button>
                <button type="button" class="mac-traffic-dot yellow" onclick="closeSoModal('modalRevisionSo')" title="Minimalkan"><span class="mac-traffic-icon">&minus;</span></button>
                <button type="button" class="mac-traffic-dot green" title="Revisi"><span class="mac-traffic-icon">&plus;</span></button>
            </div>

            <div class="mac-window-title-center" id="modalRevisionSoTitle">
                <svg class="mac-window-file-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span class="mac-window-filename">PO #{{ $so->so_no }} &mdash; Instruksi Revisi</span>
                <span class="modal-status-chip" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">🔄 Perlu Revisi</span>
            </div>

            <div class="modal-header-actions">
                <button type="button" class="btn-mac-seg" onclick="closeSoModal('modalRevisionSo')" title="Tutup (Esc)" style="font-size: 0.75rem; padding: 0.2rem 0.65rem; border-radius: 6px;">Esc</button>
            </div>
        </div>

        <form method="POST" action="{{ route('gudang.po.approval_center.so_revision', $so->so_id) }}">
            @csrf
            <div class="modal-review-scroll-body">

                {{-- 1. RINGKASAN DATA PO YANG DITINJAU --}}
                <div class="rev-summary-grid">
                    <div class="rev-summary-item">
                        <span class="rev-summary-label">Nomor Dokumen PO</span>
                        <span class="rev-summary-val" style="color: #2563eb;">{{ $so->so_no }}</span>
                    </div>
                    <div class="rev-summary-item">
                        <span class="rev-summary-label">Tanggal PO</span>
                        <span class="rev-summary-val">{{ $tglSo }}</span>
                    </div>
                    <div class="rev-summary-item">
                        <span class="rev-summary-label">Pelanggan</span>
                        <span class="rev-summary-val">{{ $so->customer?->customer_nm ?? 'Pelanggan Umum' }}</span>
                    </div>
                    <div class="rev-summary-item">
                        <span class="rev-summary-label">Estimasi Kirim</span>
                        <span class="rev-summary-val">{{ $tglEta }}</span>
                    </div>
                    <div class="rev-summary-item">
                        <span class="rev-summary-label">Pemohon / Pengaju</span>
                        <span class="rev-summary-val">{{ $so->created_by ?: 'Admin Penjualan' }}</span>
                    </div>
                    <div class="rev-summary-item">
                        <span class="rev-summary-label">Total Tagihan PO</span>
                        <span class="rev-summary-val" style="color: #059669;">Rp {{ number_format((float) $so->total_tagihan, 0, ',', '.') }}</span>
                    </div>
                </div>

                {{-- 2. TABEL RINCIAN PRODUK YANG DIPESAN --}}
                <div class="rev-items-card">
                    <div class="rev-items-header">
                        <span>Rincian Barang Diajukan ({{ count($analyzedItems) }} Produk)</span>
                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 600;">Periksa data sebelum memberi arahan</span>
                    </div>
                    <div style="overflow-x: auto;">
                        <table class="rev-table">
                            <thead>
                                <tr>
                                    <th style="width: 35px; text-align: center;">#</th>
                                    <th>Nama Produk / Barang</th>
                                    <th style="text-align: right;">Qty Pesan</th>
                                    <th style="text-align: right;">Harga Satuan</th>
                                    <th style="text-align: right;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($analyzedItems as $index => $item)
                                    <tr>
                                        <td style="text-align: center; color: #64748b; font-weight: 700;">{{ $index + 1 }}</td>
                                        <td>
                                            <div style="font-weight: 700; color: #0f172a;">{{ $item['barang_nm'] }}</div>
                                            <div style="font-size: 0.725rem; color: #64748b;">Kode: {{ $item['barang_cd'] }}</div>
                                        </td>
                                        <td style="text-align: right; font-weight: 700; white-space: nowrap;">
                                            {{ number_format($item['pesan_qty'], fmod($item['pesan_qty'], 1) === 0.0 ? 0 : 2, ',', '.') }}
                                            <span style="font-size: 0.75rem; color: #64748b; font-weight: 500;">{{ $item['satuan'] }}</span>
                                        </td>
                                        <td style="text-align: right; white-space: nowrap;">Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }}</td>
                                        <td style="text-align: right; font-weight: 800; color: #0f172a; white-space: nowrap;">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- 3. FORMULIR CATATAN / INSTRUKSI REVISI KE ADMIN PENJUALAN --}}
                <div style="background: #eff6ff; border: 1.5px solid #bfdbfe; border-left: 4px solid #2563eb; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 0.85rem;">
                    <div style="display: flex; gap: 0.5rem; align-items: flex-start;">
                        <svg width="18" height="18" fill="none" stroke="#2563eb" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px;" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p style="margin: 0; font-size: 0.8125rem; color: #1e40af; line-height: 1.45;">
                            Dokumen PO ini akan dikembalikan ke status <strong>PERLU REVISI</strong>. Tuliskan poin instruksi koreksi yang jelas agar admin penjualan mengetahui perbaikan yang harus dilakukan sebelum diajukan kembali.
                        </p>
                    </div>
                </div>

                <div>
                    <label for="revisionNotesInput" style="display: block; font-size: 0.8125rem; font-weight: 800; color: #0f172a; margin-bottom: 0.35rem;">
                        Poin Koreksi &amp; Arahan Revisi untuk Admin Penjualan: <span style="color: #dc2626;">*</span>
                    </label>

                    <div class="rev-chip-group">
                        <button type="button" class="rev-quick-chip" onclick="insertSoRevisionTemplate('Mohon sesuaikan kuantitas pesanan dengan ketersediaan stok gudang FG.')">+ Koreksi Kuantitas</button>
                        <button type="button" class="rev-quick-chip" onclick="insertSoRevisionTemplate('Mohon cek kembali harga jual satuan dan diskon terhadap HPP acuan.')">+ Koreksi Harga</button>
                        <button type="button" class="rev-quick-chip" onclick="insertSoRevisionTemplate('Sesuaikan jadwal estimasi pengiriman pesanan.')">+ Jadwal Pengiriman</button>
                        <button type="button" class="rev-quick-chip" onclick="insertSoRevisionTemplate('Cek kembali syarat pembayaran (Term of Payment) dan PPN.')">+ Termin / Pajak</button>
                    </div>

                    <textarea name="approval_notes" id="revisionNotesInput" class="modal-textarea" required rows="4"
                        placeholder="Tuliskan arahan revisi spesifik di sini, misalnya: kuantitas produk dikurangi karena stok terbatas, atau harga jual disesuaikan karena di bawah HPP..."></textarea>
                </div>
            </div>

            <div class="modal-review-footer">
                <button type="button" class="btn-executive btn-executive-secondary" onclick="closeSoModal('modalRevisionSo')">Batal</button>
                <button type="submit" class="btn-executive btn-executive-revision" style="background: #2563eb; color: #ffffff; border-color: #1d4ed8;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                    Kirim Instruksi Revisi ke Admin Penjualan
                </button>
            </div>
        </form>
    </div>
</div>

<div id="modalRejectSo" class="mac-modal-overlay" onclick="if (event.target === this) closeSoModal('modalRejectSo')" style="display:none; position:fixed; inset:0; background:rgba(9,9,11,0.55); z-index:9999; align-items:center; justify-content:center; padding:1.25rem;">
    <div style="background:#ffffff; border:1px solid #e4e4e7; border-radius:14px; width:100%; max-width:460px; overflow:hidden; box-shadow:0 20px 40px rgba(0,0,0,0.18);" role="dialog" aria-modal="true" aria-labelledby="modalRejectSoTitle">
        <form method="POST" action="{{ route('gudang.po.approval_center.so_reject', $so->so_id) }}">
            @csrf
            <div style="padding:1rem 1.25rem; border-bottom:1px solid #e4e4e7; display:flex; align-items:center; justify-content:space-between;">
                <strong id="modalRejectSoTitle" style="font-size:0.95rem; color:#09090b;">Tolak PO Penjualan {{ $so->so_no }}</strong>
                <button type="button" onclick="closeSoModal('modalRejectSo')" aria-label="Tutup" style="background:none; border:none; font-size:1.2rem; color:#71717a; cursor:pointer;">&times;</button>
            </div>
            <div style="padding:1.1rem 1.25rem;">
                <p style="font-size:0.82rem; color:#52525b; margin:0 0 0.8rem 0; line-height:1.5;">
                    PO Penjualan yang ditolak tidak dapat dikirim atau diproses lebih lanjut.
                </p>
                <label for="rejectNotesInput" style="display:block; font-size:0.78rem; font-weight:700; color:#27272a; margin-bottom:0.35rem;">Alasan Penolakan <span style="color:#dc2626;">*</span></label>
                <textarea id="rejectNotesInput" name="approval_notes" rows="3" required style="width:100%; box-sizing:border-box; border:1px solid #d4d4d8; border-radius:8px; padding:0.6rem 0.75rem; font-size:0.82rem; font-family:inherit;" placeholder="Tuliskan alasan penolakan..."></textarea>
            </div>
            <div style="padding:0.85rem 1.25rem; border-top:1px solid #e4e4e7; background:#fafafa; display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" onclick="closeSoModal('modalRejectSo')" class="btn-mac-back">Batal</button>
                <button type="submit" class="btn-mac-back" style="background:#dc2626; color:#ffffff; border-color:#dc2626;">Tolak PO Penjualan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openSoModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.display = 'flex';
    el.classList.add('so-open');
    const ta = el.querySelector('textarea');
    if (ta) setTimeout(() => ta.focus(), 50);
}
function closeSoModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.style.display = 'none';
        el.classList.remove('so-open');
    }
}
function insertSoRevisionTemplate(text) {
    const ta = document.getElementById('revisionNotesInput');
    if (!ta) return;
    const isi = ta.value.trim();
    ta.value = isi ? isi + '\n' + text : text;
    ta.focus();
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        ['modalApproveSo', 'modalRevisionSo', 'modalRejectSo'].forEach(closeSoModal);
    }
});
</script>
@endsection

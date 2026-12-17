@extends('layouts.executive')

@section('title', 'Detail Retur Penjualan ' . $retur->retur_no . ' - Portal Atasan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-review.css') }}?v={{ filemtime(public_path('css/gudang/po/po-review.css')) }}">
    <style>
        .po-review-wrapper .mac-doc-title-block h1 { font-size: 1.18rem; }
        .po-review-wrapper .mac-kpi-value { font-size: 1.32rem; line-height: 1.25; }
        .po-review-wrapper .mac-vendor-name { font-size: 0.96rem; }
        .po-review-wrapper .mac-card-title { font-size: 0.76rem; }
        .po-review-wrapper .mac-kv-row { font-size: 0.8rem; }
        .po-review-wrapper .mac-table-title { font-size: 0.9rem; }

        .ret-chip-pending {
            background: #fef3c7;
            border-color: #fde68a;
            color: #92400e;
        }
        .ret-chip-danger {
            background: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
        }
        .ret-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 0.71rem;
            font-weight: 700;
            line-height: 1.4;
        }
        .ret-pill-green { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .ret-pill-red   { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .ret-pill-amber { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .ret-pill-gray  { background: #f4f4f5; color: #3f3f46; border: 1px solid #e4e4e7; }

        @media print {
            .no-print { display: none !important; }
            .po-review-wrapper { padding-bottom: 0; }
        }
    </style>
@endpush

@php
    $fmtNum = fn (float $n): string => number_format($n, fmod($n, 1.0) === 0.0 ? 0 : 2, ',', '.');

    $tglRetur = $retur->retur_tgl ? \Carbon\Carbon::parse($retur->retur_tgl)->locale('id')->translatedFormat('d F Y') : '-';
    $so = $retur->order;
    $soNo = $so?->so_no ?: '-';
    $tglSo = $so?->so_tgl ? \Carbon\Carbon::parse($so->so_tgl)->locale('id')->translatedFormat('d F Y') : '-';

    if (str_contains($soNo, '/PJL/')) {
        $channelLabel = 'Penjualan Langsung';
    } elseif (str_contains($soNo, '/JBP/')) {
        $channelLabel = 'Penjualan Bahan Penolong';
    } else {
        $channelLabel = 'PO Penjualan Reguler';
    }

    $fakturNo = $so?->faktur?->faktur_no
        ?: ($so?->fakturs?->first()?->faktur_no ?? ($so?->faktur_no ?? '-'));
    $sjNo = $so?->pengeluaran?->first()?->pengeluaran_no ?: ($so?->surat_jalan_no ?? '-');

    $customerNm = $retur->customer?->customer_nm ?: ($so?->customer?->customer_nm ?: 'Pelanggan Umum');
    $customerCd = $retur->customer?->customer_cd ?: '-';
    $customerAddr = $retur->customer?->alamat_txt ?: ($retur->customer?->alamat ?? 'Alamat pelanggan belum terdata');
    $customerTelp = $retur->customer?->telp_no ?: ($retur->customer?->kontak_no ?? '-');

    $totalQtyRetur = (float) ($retur->total_qty ?: $retur->details->sum('qty_retur'));
    $qtyMasuk = (float) ($retur->total_qty_masuk_persediaan ?: $retur->details->sum('qty_masuk_persediaan'));
    $qtyMusnah = (float) ($retur->total_qty_dimusnahkan ?: $retur->details->sum('qty_dimusnahkan'));
    $totalNilai = (float) ($retur->total_nilai ?? 0);

    $nilaiMusnah = 0.0;
    $nilaiMasuk = 0.0;
    $unitSet = [];
    foreach ($retur->details as $dtl) {
        $qM = (float) ($dtl->qty_dimusnahkan ?? 0);
        $qIn = (float) ($dtl->qty_masuk_persediaan ?? 0);
        $hargaUnit = (float) ($dtl->harga_satuan ?? 0);
        $nilaiMusnah += $qM * $hargaUnit;
        $nilaiMasuk += $qIn * $hargaUnit;
        $u = strtoupper((string) ($dtl->orderDetail?->satuan ?: ($dtl->barang?->satuanDasar?->satuan_cd ?? '')));
        if ($u !== '') {
            $unitSet[$u] = true;
        }
    }
    $unitLabel = count($unitSet) === 1 ? array_key_first($unitSet) : 'Unit';

    $soTotalTagihan = (float) ($so?->total_tagihan ?? 0);
    $soNetTagihan = (float) ($so?->net_tagihan ?? max(0, $soTotalTagihan - $totalNilai));
    $returPctOfSo = $soTotalTagihan > 0 ? round(($totalNilai / $soTotalTagihan) * 100, 1) : null;

    $isRefundSettled = strtoupper((string) $retur->refund_status) === 'SETTLED';
    $isReplaceSettled = strtoupper((string) $retur->replace_status) === 'COMPLETED';
    $isReviewed = (bool) $retur->atasan_reviewed_st;
    $isVoid = strtoupper((string) $retur->status_cd) !== 'CONFIRMED';

    $settlementStatusLabel = match ($retur->tindakan_cd) {
        'POTONG_TAGIHAN' => 'Otomatis Memotong Piutang SO',
        'REFUND_TUNAI'   => $isRefundSettled ? 'Dana Refund Sudah Dicairkan' : 'Menunggu Pencairan Refund',
        'TUKAR_GULING'   => $isReplaceSettled ? 'Barang Pengganti Sudah Dikirim' : 'Menunggu Pengiriman Pengganti',
        default          => $retur->status_cd ?: '-',
    };
@endphp

@section('content')
<div class="po-review-wrapper anim-fade-up">

    {{-- 1. Header Toolbar --}}
    <div class="mac-review-header">
        <div class="mac-header-left">
            <a href="{{ route('gudang.po.approval_center.retur_penjualan') }}" class="btn-mac-back">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Daftar Retur &amp; Pemusnahan</span>
            </a>

            <div class="mac-doc-title-block">
                <h1>
                    <span>{{ $retur->retur_no }}</span>
                </h1>
            </div>

            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                @if($isVoid)
                    <span class="mac-status-chip ret-chip-danger">&#10005; Dibatalkan (VOID)</span>
                @else
                    <span class="mac-status-chip">Terkonfirmasi</span>
                @endif

                <span id="returHeaderReviewChip" class="mac-status-chip {{ $isReviewed ? 'approved' : 'ret-chip-pending' }}">
                    @if($isReviewed)
                        &#10003; Sudah Ditinjau Atasan
                    @else
                        &#9679; Perlu Ditinjau Atasan
                    @endif
                </span>
            </div>
        </div>
    </div>

    {{-- 2. Top 3 Minimal macOS KPI Cards --}}
    <div class="mac-kpi-grid">
        {{-- Card 1: Nilai Retur & Penyelesaian --}}
        <div class="mac-kpi-card kpi-dark-highlight">
            <div class="mac-kpi-card-header">
                <span class="mac-kpi-label">Total Nilai Retur</span>
                <span style="font-size: 0.725rem; color: #a1a1aa; font-weight: 600;">{{ $retur->tindakan_label }}</span>
            </div>
            <div class="mac-kpi-value">
                Rp {{ number_format($totalNilai, 0, ',', '.') }}
            </div>
            <p class="mac-kpi-subtext">
                Status: <strong>{{ $settlementStatusLabel }}</strong>
            </p>
        </div>

        {{-- Card 2: Disposisi Fisik & Kerugian Pemusnahan --}}
        <div class="mac-kpi-card">
            <div class="mac-kpi-card-header">
                <span class="mac-kpi-label">Disposisi Fisik Barang</span>
                <span style="font-size: 0.725rem; color: #71717a; font-weight: 600;">{{ $retur->details->count() }} Item Produk</span>
            </div>
            <div class="mac-kpi-value">
                {{ $fmtNum($totalQtyRetur) }} {{ $unitLabel }}
            </div>
            <p class="mac-kpi-subtext">
                Masuk stok / sortir: <strong>{{ $fmtNum($qtyMasuk) }}</strong> &bull;
                Musnah: <strong style="color: {{ $qtyMusnah > 0 ? '#dc2626' : '#18181b' }};">{{ $fmtNum($qtyMusnah) }}</strong>
                @if($nilaiMusnah > 0)
                    (Rugi Rp {{ number_format($nilaiMusnah, 0, ',', '.') }})
                @endif
            </p>
        </div>

        {{-- Card 3: Audit Tinjauan & Dampak Transaksi --}}
        <div class="mac-kpi-card">
            <div class="mac-kpi-card-header">
                <span class="mac-kpi-label">Status Tinjauan Pimpinan</span>
                <span style="font-size: 0.725rem; color: #71717a; font-weight: 600;">Audit Internal</span>
            </div>
            <div id="kpiReviewStateValue" class="mac-kpi-value" style="color: {{ $isReviewed ? '#15803d' : '#b45309' }};">
                {{ $isReviewed ? 'Sudah Ditinjau' : 'Perlu Ditinjau' }}
            </div>
            <p id="kpiReviewStateSubtext" class="mac-kpi-subtext">
                @if($isReviewed)
                    Oleh <strong>{{ $retur->atasan_reviewed_by ?: 'Pimpinan' }}</strong>
                    @if($retur->atasan_reviewed_at)
                        ({{ $retur->atasan_reviewed_at->format('d/m/Y H:i') }})
                    @endif
                @else
                    Ref. SO: <strong>{{ $soNo }}</strong>@if($returPctOfSo !== null) ({{ number_format($returPctOfSo, 1, ',', '.') }}% dari tagihan awal)@endif
                @endif
            </p>
        </div>
    </div>

    {{-- 3. Detail Grid Layout (Kiri: Pelanggan & Sumber Dokumen, Kanan: Alasan, Audit & Dampak Finansial) --}}
    <div class="mac-detail-grid">

        {{-- Card A: Pelanggan & Dokumen Referensi --}}
        <div class="mac-card">
            <h3 class="mac-card-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                Pelanggan &amp; Dokumen Referensi
            </h3>

            <div class="mac-vendor-name">
                {{ $customerNm }}
            </div>
            <div class="mac-vendor-address">
                {{ $customerAddr }}<br>
                Kode: {{ $customerCd }} &bull; Telp: {{ $customerTelp }}
            </div>

            <div class="mac-key-value-list">
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Tanggal Retur</span>
                    <span class="mac-kv-val">{{ $tglRetur }}</span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Saluran Penjualan</span>
                    <span class="mac-kv-val">{{ $channelLabel }}</span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">No. SO / Penjualan Asal</span>
                    <span class="mac-kv-val">{{ $soNo }} <span style="color: #71717a; font-weight: 500;">({{ $tglSo }})</span></span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">No. Surat Jalan / Faktur</span>
                    <span class="mac-kv-val">{{ $sjNo }} &bull; {{ $fakturNo }}</span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Gudang Penerima Retur</span>
                    <span class="mac-kv-val">{{ $retur->gudang?->gudang_nm ?? '-' }}</span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Dicatat Oleh</span>
                    <span class="mac-kv-val">{{ $retur->created_by ?: '-' }}</span>
                </div>
            </div>
        </div>

        {{-- Card B: Alasan Retur, Catatan Audit & Rekap Finansial --}}
        <div class="mac-card">
            <h3 class="mac-card-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Alasan Retur, Audit &amp; Dampak Finansial
            </h3>

            <div class="mac-memo-box">
                <strong style="display: block; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.03em; color: #71717a; margin-bottom: 4px;">
                    Alasan Retur / Keluhan Pelanggan:
                </strong>
                @if(!empty(trim((string) $retur->alasan_txt)))
                    "{{ $retur->alasan_txt }}"
                @else
                    <span style="color: #71717a; font-style: italic;">Tidak ada catatan alasan tambahan.</span>
                @endif
            </div>

            @if($qtyMusnah > 0)
                <div class="mac-memo-box" style="background: #fef2f2; color: #991b1b; margin-top: 0.65rem; border: 1px solid #fecaca;">
                    <strong style="display: block; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">
                        Perhatian Pemusnahan Barang (Scrap):
                    </strong>
                    Sebanyak <strong>{{ $fmtNum($qtyMusnah) }} {{ $unitLabel }}</strong> dimusnahkan dan tidak dikembalikan ke persediaan gudang, dengan estimasi nilai kerugian sebesar <strong>Rp {{ number_format($nilaiMusnah, 0, ',', '.') }}</strong>.
                </div>
            @endif

            <div id="returAuditMemoContainer">
                @if($isReviewed)
                    <div class="mac-memo-box" style="background: #18181b; color: #ffffff; margin-top: 0.65rem;">
                        <strong style="display: block; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.03em; color: #a1a1aa; margin-bottom: 4px;">
                            Ditinjau oleh {{ $retur->atasan_reviewed_by ?: 'Pimpinan' }}{{ $retur->atasan_reviewed_at ? ' (' . $retur->atasan_reviewed_at->format('d/m/Y H:i') . ')' : '' }}:
                        </strong>
                        @if(!empty(trim((string) $retur->atasan_catatan)))
                            "{{ $retur->atasan_catatan }}"
                        @else
                            <span style="color: #a1a1aa; font-style: italic;">Telah ditinjau tanpa catatan tambahan.</span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="mac-key-value-list" style="margin-top: 1rem;">
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Tindakan Penyelesaian</span>
                    <span class="mac-kv-val">{{ $retur->tindakan_label }}</span>
                </div>
                <div class="mac-kv-row">
                    <span class="mac-kv-key">Status Penyelesaian</span>
                    <span class="mac-kv-val">{{ $settlementStatusLabel }}</span>
                </div>
                @if($retur->tindakan_cd === 'REFUND_TUNAI' && $isRefundSettled)
                    <div class="mac-kv-row">
                        <span class="mac-kv-key">Detail Pencairan Refund</span>
                        <span class="mac-kv-val">
                            {{ $retur->refund_metode_bayar ?: '-' }} &bull; {{ $retur->refundKasBank?->nama_akun ?: '-' }}
                            @if($retur->refund_settled_at) ({{ $retur->refund_settled_at->format('d/m/Y') }})@endif
                        </span>
                    </div>
                @elseif($retur->tindakan_cd === 'TUKAR_GULING' && $isReplaceSettled)
                    <div class="mac-kv-row">
                        <span class="mac-kv-key">SJ Pengganti</span>
                        <span class="mac-kv-val">
                            {{ $retur->replacePengeluaran?->pengeluaran_no ?: '-' }}
                            @if($retur->replace_settled_at) ({{ $retur->replace_settled_at->format('d/m/Y') }})@endif
                        </span>
                    </div>
                @endif
                @if($soTotalTagihan > 0)
                    <div class="mac-kv-row">
                        <span class="mac-kv-key">Nilai Tagihan Awal SO</span>
                        <span class="mac-kv-val">Rp {{ number_format($soTotalTagihan, 0, ',', '.') }}</span>
                    </div>
                    <div class="mac-kv-row">
                        <span class="mac-kv-key">Net Tagihan SO Setelah Retur</span>
                        <span class="mac-kv-val">Rp {{ number_format($soNetTagihan, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="mac-kv-row" style="padding-top: 0.5rem; border-top: 1px solid var(--mac-border); font-size: 0.88rem;">
                    <span class="mac-kv-key" style="font-weight: 700; color: var(--mac-black);">Total Nilai Dokumen Retur</span>
                    <span class="mac-kv-val" style="font-size: 1rem; font-weight: 800; color: var(--mac-black);">Rp {{ number_format($totalNilai, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Full Table: Rincian Produk Diretur & Disposisi Fisik --}}
    <div class="mac-table-card">
        <div class="mac-table-header">
            <h3 class="mac-table-title">Rincian Produk Diretur, Kondisi &amp; Disposisi Fisik</h3>
            <span style="font-size: 0.75rem; color: #71717a; font-weight: 600; background: #f4f4f5; padding: 4px 10px; border-radius: 9999px;">
                {{ $retur->details->count() }} Baris Produk
            </span>
        </div>

        <div class="mac-table-responsive">
            <table class="mac-modern-table">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">#</th>
                        <th>Produk &amp; Kode Batch</th>
                        <th>Kondisi Barang</th>
                        <th style="text-align: right;">Qty Retur</th>
                        <th>Disposisi &amp; Pelacakan Stok</th>
                        <th style="text-align: right;">Harga Satuan</th>
                        <th style="text-align: right;">Subtotal Nilai (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($retur->details as $idx => $dtl)
                        @php
                            $satuan = strtoupper($dtl->orderDetail?->satuan ?: ($dtl->barang?->satuanDasar?->satuan_cd ?? 'KTN'));
                            $qRet = (float) ($dtl->qty_retur ?? 0);
                            $qIn = (float) ($dtl->qty_masuk_persediaan ?? 0);
                            $qScrap = (float) ($dtl->qty_dimusnahkan ?? 0);
                            $batchDisplay = $dtl->production_batch_no ?: ($dtl->batch_no ?: '-');
                            $stokInfo = $stokReturMap[$dtl->retur_dtl_id] ?? null;
                            $rowLoss = $qScrap * (float) ($dtl->harga_satuan ?? 0);
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #a1a1aa; font-weight: 700;">{{ $idx + 1 }}</td>
                            <td>
                                <span style="font-weight: 700; color: var(--mac-black); font-size: 0.9rem; display: block;">
                                    {{ $dtl->barang?->barang_nm ?? 'Produk' }}
                                </span>
                                <span style="font-size: 0.75rem; color: #71717a;">
                                    {{ $dtl->barang?->barang_cd ?? '-' }} &bull; Batch: <strong style="color: #27272a;">{{ $batchDisplay }}</strong>
                                </span>
                            </td>
                            <td>
                                <span class="ret-pill ret-pill-gray">{{ $dtl->kondisi_label }}</span>
                                @if(!empty(trim((string) $dtl->catatan_txt)))
                                    <div style="font-size: 0.74rem; color: #71717a; margin-top: 4px; max-width: 240px;">
                                        {{ $dtl->catatan_txt }}
                                    </div>
                                @endif
                            </td>
                            <td style="text-align: right; font-weight: 800; color: var(--mac-black); white-space: nowrap;">
                                {{ $fmtNum($qRet) }} {{ $satuan }}
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                    @if($qIn > 0)
                                        <span class="ret-pill ret-pill-green">
                                            Masuk Stok: {{ $fmtNum($qIn) }} {{ $satuan }}
                                        </span>
                                    @endif
                                    @if($qScrap > 0)
                                        <span class="ret-pill ret-pill-red">
                                            Musnah: {{ $fmtNum($qScrap) }} {{ $satuan }}
                                        </span>
                                    @endif
                                </div>
                                @if($qIn > 0 && $stokInfo)
                                    <div style="font-size: 0.72rem; color: #52525b; margin-top: 4px;">
                                        Grade {{ $stokInfo['grade_cd'] }} &bull; Status {{ $stokInfo['status_batch'] }} &bull;
                                        @if($stokInfo['sisa_qty'] > 0)
                                            Sisa batch: <strong>{{ $fmtNum($stokInfo['sisa_qty']) }} {{ $satuan }}</strong>
                                        @else
                                            <span style="color: #047857; font-weight: 600;">Sudah disortir / terpakai habis</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td style="text-align: right; color: #3f3f46; font-weight: 600; white-space: nowrap;">
                                Rp {{ number_format((float) $dtl->harga_satuan, 0, ',', '.') }}
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div style="font-weight: 800; color: var(--mac-black); font-size: 0.92rem;">
                                    Rp {{ number_format((float) $dtl->subtotal_nilai, 0, ',', '.') }}
                                </div>
                                @if($rowLoss > 0)
                                    <div style="font-size: 0.72rem; color: #b91c1c;">
                                        Rugi scrap: Rp {{ number_format($rowLoss, 0, ',', '.') }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 1.5rem; color: #71717a;">
                                Tidak ada rincian item pada dokumen retur ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($retur->details->isNotEmpty())
                    <tfoot>
                        <tr style="background: #fafafa; border-top: 2px solid var(--mac-border);">
                            <td colspan="3" style="font-weight: 700; color: #3f3f46; text-align: right;">Total Keseluruhan:</td>
                            <td style="text-align: right; font-weight: 800; color: var(--mac-black);">
                                {{ $fmtNum($totalQtyRetur) }} {{ $unitLabel }}
                            </td>
                            <td style="font-size: 0.76rem; color: #52525b;">
                                Masuk: <strong>{{ $fmtNum($qtyMasuk) }}</strong> &bull;
                                Musnah: <strong style="color: {{ $qtyMusnah > 0 ? '#b91c1c' : '#18181b' }};">{{ $fmtNum($qtyMusnah) }}</strong>
                            </td>
                            <td style="text-align: right; color: #71717a; font-size: 0.76rem;">Total Retur:</td>
                            <td style="text-align: right; font-weight: 800; color: var(--mac-black); font-size: 0.96rem;">
                                Rp {{ number_format($totalNilai, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- 5. Sticky Floating Decision Dock --}}
    <div class="mac-decision-dock no-print">
        <span id="dockStatusLabel" style="font-size: 0.8125rem; color: #a1a1aa; padding: 0 0.5rem;">
            Tinjauan Atasan:
            <strong style="color: #ffffff;">
                {{ $isReviewed ? ('Ditinjau (' . ($retur->atasan_reviewed_by ?: 'Pimpinan') . ')') : 'Perlu Ditinjau' }}
            </strong>
        </span>

        <a href="{{ route('penjualan.retur.export-pdf', $retur->retur_id) }}" target="_blank" rel="noopener" class="btn-dock-item btn-dock-glass">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            <span>BA Retur PDF</span>
        </a>

        @if($qtyMusnah > 0)
            <a href="{{ route('penjualan.retur.export-pemusnahan-pdf', $retur->retur_id) }}" target="_blank" rel="noopener" class="btn-dock-item btn-dock-danger">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>BA Pemusnahan PDF</span>
            </a>
        @endif

        @if(!$isReviewed && !$isVoid)
            <button type="button" id="btnOpenReviewModalDock" class="btn-dock-item btn-dock-primary-white" onclick="openDetailReviewModal()">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                <span>Tandai Sudah Ditinjau</span>
            </button>
        @endif
    </div>

</div>

{{-- Modal Konfirmasi Tinjauan Atasan --}}
@if(!$isReviewed && !$isVoid)
<div id="modalDetailReviewRetur" onclick="if (event.target === this) closeDetailReviewModal()" style="display:none; position:fixed; inset:0; background:rgba(9,9,11,0.55); z-index:9999; align-items:center; justify-content:center; padding:1.25rem;">
    <div style="background:#ffffff; border:1px solid #e4e4e7; border-radius:14px; width:100%; max-width:460px; overflow:hidden; box-shadow:0 20px 40px rgba(0,0,0,0.18);" role="dialog" aria-modal="true" aria-labelledby="modalDetailReviewTitle">
        <div style="padding:1rem 1.25rem; border-bottom:1px solid #e4e4e7; display:flex; align-items:center; justify-content:space-between;">
            <strong id="modalDetailReviewTitle" style="font-size:0.95rem; color:#09090b;">Konfirmasi Tinjauan Retur {{ $retur->retur_no }}</strong>
            <button type="button" onclick="closeDetailReviewModal()" aria-label="Tutup" style="background:none; border:none; font-size:1.25rem; color:#71717a; cursor:pointer;">&times;</button>
        </div>
        <div style="padding:1.1rem 1.25rem;">
            <div style="font-size:0.82rem; color:#52525b; margin-bottom:0.85rem; line-height:1.5;">
                {{ $customerNm }} &bull; Total Nilai <strong>Rp {{ number_format($totalNilai, 0, ',', '.') }}</strong>
            </div>
            @if($qtyMusnah > 0)
                <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:8px; padding:0.65rem 0.8rem; font-size:0.78rem; margin-bottom:0.85rem;">
                    Dokumen ini mencakup pemusnahan sebanyak <strong>{{ $fmtNum($qtyMusnah) }} {{ $unitLabel }}</strong> (kerugian Rp {{ number_format($nilaiMusnah, 0, ',', '.') }}).
                </div>
            @endif
            <label for="detailReviewCatatan" style="display:block; font-size:0.78rem; font-weight:700; color:#27272a; margin-bottom:0.35rem;">Catatan / Arahan Atasan (Opsional)</label>
            <textarea id="detailReviewCatatan" rows="3" style="width:100%; box-sizing:border-box; border:1px solid #d4d4d8; border-radius:8px; padding:0.6rem 0.75rem; font-size:0.82rem; font-family:inherit;" placeholder="Tambahkan catatan evaluasi retur bila ada..."></textarea>
        </div>
        <div style="padding:0.85rem 1.25rem; border-top:1px solid #e4e4e7; background:#fafafa; display:flex; justify-content:flex-end; gap:0.5rem;">
            <button type="button" onclick="closeDetailReviewModal()" class="btn-mac-back">Batal</button>
            <button type="button" id="btnSubmitDetailReview" onclick="submitDetailReview()" class="btn-mac-back" style="background:#18181b; color:#ffffff; border-color:#18181b;">Konfirmasi Ditinjau</button>
        </div>
    </div>
</div>

<script>
(function () {
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    window.openDetailReviewModal = function () {
        const modal = document.getElementById('modalDetailReviewRetur');
        if (modal) modal.style.display = 'flex';
    };

    window.closeDetailReviewModal = function () {
        const modal = document.getElementById('modalDetailReviewRetur');
        if (modal) modal.style.display = 'none';
    };

    window.submitDetailReview = async function () {
        const btn = document.getElementById('btnSubmitDetailReview');
        const noteEl = document.getElementById('detailReviewCatatan');
        const catatan = noteEl ? noteEl.value.trim() : '';

        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        }

        try {
            const url = @json(route('gudang.po.approval_center.retur_penjualan_review', $retur->retur_id));
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({ atasan_catatan: catatan })
            });
            const data = await res.json();
            if (!res.ok || data.status !== 'success') {
                throw new Error(data.message || 'Gagal menyimpan tinjauan retur.');
            }

            const chip = document.getElementById('returHeaderReviewChip');
            if (chip) {
                chip.className = 'mac-status-chip approved';
                chip.innerHTML = '&#10003; Sudah Ditinjau Atasan';
            }

            const kpiVal = document.getElementById('kpiReviewStateValue');
            if (kpiVal) {
                kpiVal.textContent = 'Sudah Ditinjau';
                kpiVal.style.color = '#15803d';
            }
            const kpiSub = document.getElementById('kpiReviewStateSubtext');
            if (kpiSub) {
                kpiSub.innerHTML = `Oleh <strong>${esc(data.reviewed_by)}</strong> (${esc(data.reviewed_at)})`;
            }

            const memoBox = document.getElementById('returAuditMemoContainer');
            if (memoBox) {
                const noteHtml = data.catatan
                    ? `"${esc(data.catatan)}"`
                    : `<span style="color: #a1a1aa; font-style: italic;">Telah ditinjau tanpa catatan tambahan.</span>`;
                memoBox.innerHTML = `
                    <div class="mac-memo-box" style="background: #18181b; color: #ffffff; margin-top: 0.65rem;">
                        <strong style="display: block; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.03em; color: #a1a1aa; margin-bottom: 4px;">
                            Ditinjau oleh ${esc(data.reviewed_by)} (${esc(data.reviewed_at)}):
                        </strong>
                        ${noteHtml}
                    </div>
                `;
            }

            const dockLabel = document.getElementById('dockStatusLabel');
            if (dockLabel) {
                dockLabel.innerHTML = `Tinjauan Atasan: <strong style="color: #ffffff;">Ditinjau (${esc(data.reviewed_by)})</strong>`;
            }

            const dockBtn = document.getElementById('btnOpenReviewModalDock');
            if (dockBtn) dockBtn.remove();

            const badge = document.getElementById('sidebarReturBadge');
            if (badge) {
                const nextVal = Math.max(0, (parseInt(badge.textContent || '0', 10) || 0) - 1);
                badge.textContent = String(nextVal);
                if (nextVal <= 0) badge.style.display = 'none';
            }

            closeDetailReviewModal();
        } catch (err) {
            alert(err.message || 'Gagal menyimpan tinjauan retur.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Konfirmasi Ditinjau';
            }
        }
    };
})();
</script>
@endif
@endsection

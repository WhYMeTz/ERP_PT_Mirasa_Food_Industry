@extends('layouts.app')

@section('title', 'Detail PO Penjualan ' . $order->so_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-show.css') }}?v={{ file_exists(public_path('css/gudang/po/po-show.css')) ? filemtime(public_path('css/gudang/po/po-show.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-show.css') }}?v={{ file_exists(public_path('css/penjualan/so/so-show.css')) ? filemtime(public_path('css/penjualan/so/so-show.css')) : time() }}">
@endpush

@section('content')
@php
    $isOrderPpn = (float) ($order->ppn_nominal ?? 0) > 0 || strtoupper((string) ($order->ppn_tipe ?? '')) === 'PPN_11';
    $ppnRateNum = (float) ($order->ppn_persen ?? 0);
    $ppnRateStr = $ppnRateNum > 0 ? rtrim(rtrim(number_format($ppnRateNum, 2, '.', ''), '0'), '.') : '11';

    $validSjs = $order->pengeluaran
        ? $order->pengeluaran->where('deleted_st', false)->where('status_cd', '!=', 'BATAL')->values()
        : collect();
    $activeSj = $validSjs->first();

    $validFakturs = \App\Models\Penjualan\DatFakturHdr::where('so_id', $order->so_id)
        ->where('deleted_st', false)
        ->where('status_pembayaran', '!=', 'BATAL')
        ->orderBy('faktur_id')
        ->get();
    $activeFaktur = $validFakturs->first();

    $revisiLogs = $order->revisiLog ?? collect();
    $returns = $order->returns ?? collect();

    $namaGdg = $activeSj?->gudang?->gudang_nm ?? 'PT Mirasa Food Industry';
    $totalItem = $order->details->count();
    $totalPesanQty = (float) ($order->total_pesan_qty ?: $order->details->sum('pesan_qty'));
    $totalKirimQty = (float) ($order->total_kirim_qty ?: $order->details->sum('kirim_qty'));
    $totalSisaQty = max(0, $totalPesanQty - $totalKirimQty);
    $pctKirim = $totalPesanQty > 0 ? min(100, round(($totalKirimQty / $totalPesanQty) * 100, 1)) : 0;
    $statusCd = $order->status_cd;

    $klas = $order->customer?->klasifikasi;
    $klasLabel = match ($klas) {
        'IFM'                   => 'Indofood (IFM)',
        'IDM'                   => 'Modern Trade (IDM)',
        'MIDI_ALFA', 'IDM_ALFA' => 'Midi / Alfa',
        'SALES'                 => 'Sales',
        'UMUM'                  => 'Umum',
        'TOKO_MITRA'            => 'Toko / Mitra',
        default                 => 'Customer',
    };

    $isLateEta = $order->tgl_kirim_estimasi
        && !in_array($statusCd, ['COMPLETED', 'CANCELLED', 'REJECTED'])
        && $totalSisaQty > 0
        && \Carbon\Carbon::parse($order->tgl_kirim_estimasi)->endOfDay()->lt(now());

    $hasKurangStok = false;
    foreach ($order->details as $d) {
        $s = max(0, (float) $d->pesan_qty - (float) $d->kirim_qty);
        $stk = (float) ($stockMap[$d->barang_id] ?? 0);
        if ($s > $stk) {
            $hasKurangStok = true;
            break;
        }
    }

    $formatQty = static function ($qty): string {
        $val = (float) $qty;
        return fmod($val, 1.0) === 0.0
            ? number_format($val, 0, ',', '.')
            : number_format($val, 2, ',', '.');
    };

    $calcSubtotalBruto = (float) ($order->subtotal_bruto ?: $order->details->sum(fn($d) => (float) $d->pesan_qty * (float) $d->harga_satuan));
    $calcDiskonItem = (float) ($order->diskon_total ?? 0);
    $calcPotongan = (float) ($order->potongan_nominal ?? 0);
    $calcDpp = (float) ($order->dpp_nominal ?: max(0, $calcSubtotalBruto - $calcDiskonItem - $calcPotongan));
    $calcPpn = (float) ($order->ppn_nominal ?? 0);
    $grandTotalTagihan = (float) ($order->total_tagihan ?: ($calcDpp + $calcPpn));

    $createdByDisplay = $order->created_by ?: 'System';
    if (is_numeric($createdByDisplay)) {
        $createdByDisplay = \App\Models\User::where('id', (int) $createdByDisplay)->value('name') ?: $createdByDisplay;
    }
    $updatedByDisplay = $order->updated_by;
    if (is_numeric($updatedByDisplay)) {
        $updatedByDisplay = \App\Models\User::where('id', (int) $updatedByDisplay)->value('name') ?: $updatedByDisplay;
    }
@endphp

<div class="po-show-wrapper">

    {{-- PRINT-ONLY HEADER --}}
    <div class="print-only" style="margin-bottom: 1.5rem; border-bottom: 2px solid #0f172a; padding-bottom: 0.75rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0;">PT. MIRASA FOOD INDUSTRY</h2>
                <p style="font-size: 0.75rem; color: #475569; margin: 0.2rem 0 0 0;">
                    Pabrik Pengolahan F&amp;B Singkong &bull; Jl. Munggur No. 2 Ambartawang, Magelang
                </p>
            </div>
            <div style="text-align: right;">
                <strong style="font-size: 1.1rem; color: #0f172a; display: block;">PURCHASE ORDER PENJUALAN (SO)</strong>
                <span style="font-variant-numeric: tabular-nums; font-size: 0.9rem; font-weight: 700;">{{ $order->so_no }}</span>
            </div>
        </div>
    </div>

    {{-- 1. BREADCRUMB --}}
    <nav class="po-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('penjualan.so.index') }}">Penjualan &amp; Distribusi</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('penjualan.so.index') }}">PO Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $order->so_no }}</span>
    </nav>

    {{-- 2. HEADER BAR (SELARAS DENGAN PO PEMBELIAN) --}}
    <div class="po-header-bar no-print">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ route('penjualan.so.index') }}"
                   class="po-back-link"
                   aria-label="Kembali ke daftar PO penjualan"
                   title="Kembali ke Daftar PO Penjualan">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                <h1>{{ $order->so_no }}</h1>

                <div class="po-header-pills">
                    @if ($statusCd === 'COMPLETED')
                        <span class="po-badge po-badge-completed">Dikeluarkan (100%)</span>
                    @elseif ($statusCd === 'PARTIAL')
                        <span class="po-badge po-badge-partial">Sebagian Dikeluarkan ({{ $pctKirim }}%)</span>
                    @elseif ($statusCd === 'PROCESSING')
                        <span class="po-badge po-badge-revision">Diproses</span>
                    @elseif ($statusCd === 'PENDING_APPROVAL')
                        <span class="po-badge po-badge-pending">Menunggu Approval</span>
                    @elseif ($statusCd === 'REVISION')
                        <span class="po-badge po-badge-revision">Perlu Revisi</span>
                    @elseif ($statusCd === 'REJECTED')
                        <span class="po-badge po-badge-rejected">Ditolak</span>
                    @elseif ($statusCd === 'APPROVED')
                        <span class="po-badge po-badge-approved">Disetujui</span>
                    @elseif ($statusCd === 'DRAFT')
                        <span class="po-badge po-badge-draft">Draft</span>
                    @else
                        <span class="po-badge po-badge-rejected">Dibatalkan</span>
                    @endif

                    <span class="po-badge po-badge-draft">{{ $isOrderPpn ? 'PPN ' . $ppnRateStr . '%' : 'Non-PPN' }}</span>

                    @if ($order->is_ada_revisi || $revisiLogs->count() > 0)
                        <span class="po-badge po-badge-draft">Rev {{ max((int) ($order->total_revisi_count ?? 0), $revisiLogs->count()) }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="po-header-actions">
            @if ($validSjs->count() > 1)
                @if ($activeFaktur)
                    <a href="{{ route('penjualan.faktur.export-pdf', $activeFaktur->faktur_id) }}" data-pdf-preview data-pdf-title="Faktur Penjualan — {{ preg_replace('/-\d+$/', '', $activeFaktur->faktur_no) }}" target="_blank" class="btn-pill-outline" title="Pratinjau & Cetak Faktur Penjualan">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Faktur (PDF)</span>
                    </a>
                @endif
                @if (!in_array($statusCd, ['COMPLETED', 'CANCELLED', 'REJECTED']))
                    <a href="{{ route('penjualan.so.edit', $order->so_id) }}" class="btn-pill-outline">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Edit PO</span>
                    </a>
                @endif
            @elseif ($activeSj)
                <a href="{{ route('penjualan.pengeluaran.export-pdf', $activeSj->pengeluaran_id) }}" data-pdf-preview data-pdf-title="Surat Jalan — {{ $activeSj->pengeluaran_no }}" target="_blank" class="btn-pill-outline" title="Pratinjau & Cetak Surat Jalan Resmi (PDF)">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Surat Jalan</span>
                </a>

                @if ($activeFaktur)
                    <a href="{{ route('penjualan.faktur.export-pdf', $activeFaktur->faktur_id) }}" data-pdf-preview data-pdf-title="Faktur Penjualan — {{ preg_replace('/-\d+$/', '', $activeFaktur->faktur_no) }}" target="_blank" class="btn-pill-outline" title="Pratinjau & Cetak Faktur Penjualan Resmi (PDF)">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Faktur (PDF)</span>
                    </a>
                @else
                    <a href="{{ route('penjualan.faktur.create', ['pengeluaran_id' => $activeSj->pengeluaran_id]) }}" class="btn-pill-outline" title="Terbitkan Faktur Penjualan">
                        <span>+ Terbitkan Faktur</span>
                    </a>
                @endif

                @if (!in_array($statusCd, ['COMPLETED', 'CANCELLED', 'REJECTED']))
                    <a href="{{ route('penjualan.so.edit', $order->so_id) }}" class="btn-pill-outline">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Edit PO</span>
                    </a>
                @endif

                <button type="button" class="btn-pill-outline" style="color: #b91c1c; border-color: #fecaca; background: #ffffff;" onclick="openVoidDeliveryModal({{ $order->so_id }}, '{{ $order->so_no }}')" title="Batalkan pengiriman dan kembalikan stok fisik ke Gudang FG">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Batalkan Pengiriman</span>
                </button>
            @elseif (!in_array($statusCd, ['COMPLETED', 'CANCELLED', 'REJECTED']))
                @if ($statusCd === 'REVISION')
                    <form method="POST" action="{{ route('penjualan.so.resubmit', $order->so_id) }}" style="margin: 0; display: inline;">
                        @csrf
                        <button type="submit" class="btn-pill-outline">
                            <span>Ajukan Ulang ke Atasan</span>
                        </button>
                    </form>
                @endif

                <a href="{{ route('penjualan.so.edit', $order->so_id) }}" class="btn-pill-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit PO</span>
                </a>

                <button type="button" class="btn-pill-outline" style="color: #b91c1c; border-color: #fecaca; background: #ffffff;" onclick="openCancelSoModal({{ $order->so_id }}, '{{ $order->so_no }}')">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Batalkan PO</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 3. OPERATIONAL STATUS BANNERS --}}
    <div class="no-print">
        @if ($statusCd === 'PENDING_APPROVAL')
            <div class="po-alert-banner po-alert-warning">
                <div class="po-alert-inner">
                    <div class="po-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h4 class="po-alert-title">Menunggu Persetujuan Atasan</h4>
                        <p class="po-alert-desc">
                            PO Penjualan ini belum dapat diproses ke Pengeluaran Barang (Surat Jalan) Gudang FG sebelum disetujui di Portal Atasan.
                        </p>
                    </div>
                </div>
            </div>
        @elseif ($statusCd === 'REVISION')
            <div class="po-alert-banner po-alert-info">
                <div class="po-alert-inner">
                    <div class="po-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <h4 class="po-alert-title">Permintaan Revisi dari Atasan</h4>
                        <p class="po-alert-desc">
                            {{ $order->approval_notes ?: 'Atasan meminta penyesuaian dokumen. Periksa catatan revisi dan perbarui data PO.' }}
                        </p>
                    </div>
                </div>
                <div class="po-alert-actions">
                    <a href="{{ route('penjualan.so.edit', $order->so_id) }}" class="btn-pill-dark">
                        <span>Edit PO Sekarang</span>
                    </a>
                </div>
            </div>
        @elseif ($statusCd === 'REJECTED')
            <div class="po-alert-banner po-alert-danger">
                <div class="po-alert-inner">
                    <div class="po-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </div>
                    <div>
                        <h4 class="po-alert-title">Dokumen PO Ditolak Atasan</h4>
                        <p class="po-alert-desc">
                            Alasan: {{ $order->approval_notes ?: 'Permohonan PO Penjualan ditolak oleh Atasan.' }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        {{-- 4. KPI METRICS CARDS (4 CLEAN CARDS — SELARAS DENGAN PO PEMBELIAN) --}}
        <div class="po-metrics-grid">
            {{-- KPI 1: Total Nilai Tagihan --}}
            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <span class="po-metric-label">Total Nilai Tagihan</span>
                    </div>
                </div>
                <div class="po-metric-value">Rp {{ number_format($grandTotalTagihan, 0, ',', '.') }}</div>
                <div class="po-metric-footer tabular-nums">{{ $totalItem }} item produk &middot; {{ $formatQty($totalPesanQty) }} karton</div>
            </div>

            {{-- KPI 2: Realisasi Pengiriman --}}
            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <span class="po-metric-label">Realisasi Pengeluaran</span>
                    </div>
                    <span class="po-badge tabular-nums {{ $pctKirim >= 100 ? 'po-badge-completed' : ($pctKirim > 0 ? 'po-badge-pending' : 'po-badge-draft') }}">{{ $pctKirim }}%</span>
                </div>
                <div class="po-metric-value {{ $pctKirim >= 100 ? 'po-metric-value-emerald' : '' }}">
                    {{ $formatQty($totalKirimQty) }} / {{ $formatQty($totalPesanQty) }}
                    <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">ctn</span>
                </div>
                <div class="po-metric-footer">
                    <div class="po-progress-bar">
                        <div class="po-progress-fill {{ $pctKirim >= 100 ? 'po-progress-fill-emerald' : ($pctKirim > 0 ? 'po-progress-fill-dark' : 'po-progress-fill-muted') }}" style="width: {{ min(100, $pctKirim) }}%;"></div>
                    </div>
                    <span class="tabular-nums">Dikeluarkan fisik dari Gudang FG</span>
                </div>
            </div>

            {{-- KPI 3: Sisa Belum Dikirim --}}
            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM4 17h1m4 0h6m4 0h1m-1-4V6a1 1 0 00-1-1H4a1 1 0 00-1 1v7m14 0h3l2 3v1a1 1 0 01-1 1h-1m-17 0H3a1 1 0 01-1-1v-1l2-3h12"/>
                            </svg>
                        </span>
                        <span class="po-metric-label">Sisa Belum Dikeluarkan</span>
                    </div>
                </div>
                <div class="po-metric-value {{ $totalSisaQty > 0 ? 'po-metric-value-amber' : 'po-metric-value-emerald' }}">{{ $formatQty($totalSisaQty) }}</div>
                <div class="po-metric-footer">
                    @if ($totalSisaQty > 0)
                        Menunggu pengeluaran Gudang FG
                    @else
                        Lengkap seluruhnya (100%)
                    @endif
                </div>
            </div>

            {{-- KPI 4: Tanggal PO & Estimasi Kirim --}}
            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <span class="po-metric-label">Tanggal PO &amp; Kirim</span>
                    </div>
                    @if ($isLateEta)
                        <span class="po-badge po-badge-rejected">Lewat Jadwal</span>
                    @endif
                </div>
                <div class="po-metric-value po-metric-value-sm">{{ \Carbon\Carbon::parse($order->so_tgl)->format('d/m/Y') }}</div>
                <div class="po-metric-footer tabular-nums">
                    @if ($order->tgl_kirim_aktual)
                        Terkirim: <span class="po-metric-footer-strong">{{ \Carbon\Carbon::parse($order->tgl_kirim_aktual)->format('d/m/Y') }}</span>
                    @elseif ($order->tgl_kirim_estimasi)
                        Estimasi kirim: <span class="po-metric-footer-strong">{{ \Carbon\Carbon::parse($order->tgl_kirim_estimasi)->format('d/m/Y') }}</span>
                    @else
                        Estimasi kirim: <span>-</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- 5. WORKSPACE GRID (2 KOLOM: KIRI UTAMA + KANAN SIDEBAR STICKY) --}}
        <div class="po-workspace-grid">

            {{-- LEFT MAIN COLUMN --}}
            <div class="po-main-column">

                {{-- CARD 1: RINCIAN BARANG YANG DIPESAN + RINGKASAN FINANSIAL --}}
                <div class="po-card">
                    <div class="po-card-header">
                        <h3 class="po-card-title">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <span>Rincian Barang yang Dipesan</span>
                            <span class="po-card-subtitle">({{ $totalItem }} item)</span>
                        </h3>
                    </div>

                    <div class="po-table-responsive">
                        <table class="po-table">
                            <thead>
                                <tr>
                                    <th class="col-no">#</th>
                                    <th>Produk Jadi (FG)</th>
                                    <th class="col-right">Pesan</th>
                                    <th class="col-right">Dikeluarkan</th>
                                    <th class="col-right">Sisa</th>
                                    <th class="col-right">Harga Satuan</th>
                                    <th class="col-center">Pajak</th>
                                    <th class="col-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->details as $index => $item)
                                    @php
                                        $pesanQty = (float) $item->pesan_qty;
                                        $kirimQty = (float) $item->kirim_qty;
                                        $sisaQty = max(0, $pesanQty - $kirimQty);
                                        $diskonPct = (float) ($item->diskon_persen ?? 0);
                                        $potNom = (float) ($item->potongan_nominal ?? 0);
                                        $itemHasPpn = strtoupper((string) ($item->ppn_tipe ?? '')) === 'PPN_11' || $isOrderPpn;
                                        $subtotalNetto = (float) ($item->subtotal_netto ?: ($pesanQty * (float) $item->harga_satuan));
                                        $satuanTxt = $item->satuan ?: ($item->barang?->satuanDasar?->satuan_cd ?? ($item->barang?->satuanDasar?->satuan_nm ?? 'KTN'));
                                        $stokFg = (float) ($stockMap[$item->barang_id] ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="col-no">{{ $index + 1 }}</td>
                                        <td>
                                            <span class="po-item-name">{{ $item->barang?->barang_nm ?? '-' }}</span>
                                            <span class="po-item-code">{{ $item->barang?->barang_cd ?: '-' }}</span>
                                            @if (!$order->isCompleted() && $sisaQty > 0)
                                                <div style="font-size: 0.7rem; margin-top: 2px; color: {{ $stokFg >= $sisaQty ? '#059669' : '#d97706' }}; font-weight: 600;">
                                                    Stok FG: {{ $formatQty($stokFg) }} {{ $satuanTxt }}
                                                    @if ($stokFg < $sisaQty)
                                                        (Kurang {{ $formatQty($sisaQty - $stokFg) }})
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="col-right text-mono">
                                            <span class="po-qty-val">{{ $formatQty($pesanQty) }}</span>
                                            <span class="po-qty-unit">{{ $satuanTxt }}</span>
                                        </td>
                                        <td class="col-right text-mono">
                                            <span class="po-qty-val {{ $kirimQty > 0 ? 'po-qty-received' : 'po-qty-sisa-muted' }}">{{ $formatQty($kirimQty) }}</span>
                                            <span class="po-qty-unit">{{ $satuanTxt }}</span>
                                        </td>
                                        <td class="col-right text-mono">
                                            <span class="po-qty-val {{ $sisaQty > 0 ? 'po-qty-sisa-open' : 'po-qty-sisa-muted' }}">{{ $formatQty($sisaQty) }}</span>
                                            <span class="po-qty-unit">{{ $satuanTxt }}</span>
                                        </td>
                                        <td class="col-right text-mono">
                                            <div style="color: #0f172a; font-weight: 600;">Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</div>
                                            @if ($diskonPct > 0)
                                                <div style="font-size: 0.7rem; color: #dc2626;">Disk. {{ number_format($diskonPct, 1, ',', '.') }}%</div>
                                            @elseif ($potNom > 0)
                                                <div style="font-size: 0.7rem; color: #dc2626;">Pot. -Rp {{ number_format($potNom, 0, ',', '.') }}</div>
                                            @endif
                                        </td>
                                        <td class="col-center">
                                            @if ($itemHasPpn)
                                                <span class="po-badge po-badge-approved" style="font-size: 0.68rem;">PPN {{ $ppnRateStr }}%</span>
                                            @else
                                                <span class="po-qty-sisa-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="col-right po-subtotal-val">
                                            Rp {{ number_format($subtotalNetto, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- RINGKASAN FINANSIAL --}}
                    <div class="po-items-footer-bar">
                        <div class="po-items-footer-meta">
                            <div class="po-footer-meta-title">Ringkasan Dokumen</div>
                            <div class="po-footer-meta-list">
                                <span>{{ $totalItem }} baris item &middot; Total pesan {{ $formatQty($totalPesanQty) }} karton</span>
                                <span>Pajak: {{ $isOrderPpn ? 'PPN ' . $ppnRateStr . '%' : 'Tanpa Pajak (Non-PPN)' }}</span>
                                <span>Seluruh nominal dalam Rupiah (IDR)</span>
                            </div>
                        </div>

                        <div class="po-financial-breakdown">
                            <div class="po-breakdown-row">
                                <span>Subtotal Bruto</span>
                                <strong>Rp {{ number_format($calcSubtotalBruto, 0, ',', '.') }}</strong>
                            </div>

                            @if ($calcDiskonItem > 0)
                                <div class="po-breakdown-row po-breakdown-row-deduct">
                                    <span>Diskon Item</span>
                                    <strong>- Rp {{ number_format($calcDiskonItem, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            @if ($calcPotongan > 0)
                                <div class="po-breakdown-row po-breakdown-row-deduct">
                                    <span>Potongan Harga</span>
                                    <strong>- Rp {{ number_format($calcPotongan, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            <div class="po-breakdown-divider"></div>

                            <div class="po-breakdown-row">
                                <span>Dasar Pengenaan Pajak (DPP)</span>
                                <strong>Rp {{ number_format($calcDpp, 0, ',', '.') }}</strong>
                            </div>

                            @if ($calcPpn > 0)
                                <div class="po-breakdown-row">
                                    <span>PPN ({{ $ppnRateStr }}%)</span>
                                    <strong>+ Rp {{ number_format($calcPpn, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            <div class="po-breakdown-grand-total">
                                <span>Total Tagihan PO</span>
                                <strong>Rp {{ number_format($grandTotalTagihan, 0, ',', '.') }}</strong>
                            </div>

                            @if ($order->total_retur_nominal > 0)
                                <div class="po-breakdown-row po-breakdown-row-deduct" style="margin-top: 0.35rem;">
                                    <span>Retur Penjualan (Potong)</span>
                                    <strong>- Rp {{ number_format((float) $order->total_retur_nominal, 0, ',', '.') }}</strong>
                                </div>
                                <div class="po-breakdown-row" style="border-top: 1px dashed #cbd5e1; padding-top: 0.35rem; margin-top: 0.25rem;">
                                    <span style="font-weight: 700; color: #0f172a;">Sisa Tagihan Bersih</span>
                                    <strong style="color: #0f172a;">Rp {{ number_format((float) $order->net_tagihan, 0, ',', '.') }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- CARD 2: TAB TERPADU (PENGELUARAN SJ / FAKTUR / RIWAYAT REVISI / RETUR PENJUALAN) --}}
                <div class="po-card">
                    <div class="po-tabs-header">
                        <div class="po-segmented-tabs" role="tablist" aria-label="Riwayat Dokumen PO Penjualan">
                            <button type="button" class="po-tab-btn active" role="tab" aria-selected="true" data-tab-target="sj">
                                <span>Pengeluaran / SJ</span>
                                <span class="po-tab-count">{{ $validSjs->count() }}</span>
                            </button>
                            <button type="button" class="po-tab-btn" role="tab" aria-selected="false" data-tab-target="faktur">
                                <span>Faktur &amp; Piutang</span>
                                <span class="po-tab-count">{{ $validFakturs->count() }}</span>
                            </button>
                            <button type="button" class="po-tab-btn" role="tab" aria-selected="false" data-tab-target="revisi">
                                <span>Riwayat Revisi</span>
                                <span class="po-tab-count">{{ $revisiLogs->count() }}</span>
                            </button>
                            <button type="button" class="po-tab-btn" role="tab" aria-selected="false" data-tab-target="retur">
                                <span>Retur Penjualan</span>
                                <span class="po-tab-count">{{ $returns->count() }}</span>
                            </button>
                        </div>

                        <a href="{{ route('penjualan.pengeluaran.index') }}" class="btn-table-sm">
                            <span>Antrean Pengeluaran</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>

                    {{-- TAB PANEL 1: PENGELUARAN / SURAT JALAN --}}
                    <div class="po-tab-panel active" data-tab-panel="sj" role="tabpanel">
                        @if ($validSjs->isNotEmpty())
                            <div class="po-table-responsive">
                                <table class="po-table">
                                    <thead>
                                        <tr>
                                            <th>No. Surat Jalan</th>
                                            <th>Tanggal Kirim</th>
                                            <th>Supir &amp; Armada</th>
                                            <th>Rincian Barang &amp; Batch</th>
                                            <th class="col-center">Status</th>
                                            <th class="col-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($validSjs as $sj)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('penjualan.pengeluaran.export-pdf', $sj->pengeluaran_id) }}" data-pdf-preview data-pdf-title="Surat Jalan — {{ $sj->pengeluaran_no }}" target="_blank" class="po-link-code" title="Pratinjau PDF Surat Jalan">
                                                        {{ $sj->pengeluaran_no }}
                                                    </a>
                                                    <div class="po-cell-sub">Total: {{ $formatQty($sj->total_qty) }} Karton</div>
                                                </td>
                                                <td class="tabular-nums">
                                                    {{ $sj->pengeluaran_tgl ? \Carbon\Carbon::parse($sj->pengeluaran_tgl)->format('d/m/Y') : '-' }}
                                                </td>
                                                <td>
                                                    <span class="po-item-name">{{ $sj->supir_nm ?: '-' }}</span>
                                                    <span class="po-cell-sub">{{ $sj->nopol_kendaraan ?: ($sj->ekspedisi_nm ?: 'Armada Internal') }}</span>
                                                </td>
                                                <td>
                                                    @foreach ($sj->details as $sjd)
                                                        <div style="font-size: 0.78rem; padding: 2px 0;">
                                                            <strong style="color: #0f172a;">{{ $sjd->barang?->barang_nm ?? 'Produk' }}</strong>
                                                            <span style="color: #475569;">({{ $formatQty($sjd->kirim_qty) }} ctn)</span>
                                                            @if ($sjd->batch_no)
                                                                <span class="po-cell-sub" style="display: block;">Batch: {{ $sjd->batch_no }}</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </td>
                                                <td class="col-center">
                                                    <span class="po-badge po-badge-completed">{{ $sj->status_cd ?: 'DIKELUARKAN' }}</span>
                                                </td>
                                                <td class="col-right" style="white-space: nowrap;">
                                                    <a href="{{ route('penjualan.pengeluaran.export-pdf', $sj->pengeluaran_id) }}" data-pdf-preview data-pdf-title="Surat Jalan — {{ $sj->pengeluaran_no }}" target="_blank" class="btn-table-sm">
                                                        Cetak SJ
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="po-empty-compact">
                                <div class="po-empty-icon">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                                </div>
                                <div>
                                    <span class="po-empty-title">Belum ada riwayat pengeluaran barang</span>
                                    <p class="po-empty-desc">Surat Jalan pengiriman fisik dari Gudang FG akan tercatat di sini setelah barang dialokasikan dan dikeluarkan.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- TAB PANEL 2: FAKTUR & PIUTANG --}}
                    <div class="po-tab-panel" data-tab-panel="faktur" role="tabpanel">
                        @if ($validFakturs->isNotEmpty())
                            <div class="po-table-responsive">
                                <table class="po-table">
                                    <thead>
                                        <tr>
                                            <th>No. Faktur</th>
                                            <th>Tanggal Faktur</th>
                                            <th class="col-right">Total Tagihan</th>
                                            <th class="col-center">Status Pembayaran</th>
                                            <th class="col-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($validFakturs as $fk)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('penjualan.faktur.export-pdf', $fk->faktur_id) }}" data-pdf-preview data-pdf-title="Faktur Penjualan — {{ preg_replace('/-\d+$/', '', $fk->faktur_no) }}" target="_blank" class="po-link-code" title="Pratinjau PDF Faktur">
                                                        {{ preg_replace('/-\d+$/', '', $fk->faktur_no) }}
                                                    </a>
                                                </td>
                                                <td class="tabular-nums">
                                                    {{ $fk->faktur_tgl ? \Carbon\Carbon::parse($fk->faktur_tgl)->format('d/m/Y') : '-' }}
                                                </td>
                                                <td class="col-right po-subtotal-val">
                                                    Rp {{ number_format((float) $fk->total_tagihan, 0, ',', '.') }}
                                                </td>
                                                <td class="col-center">
                                                    <span class="po-badge {{ $fk->status_pembayaran === 'LUNAS' ? 'po-badge-completed' : 'po-badge-pending' }}">
                                                        {{ $fk->status_pembayaran === 'LUNAS' ? 'Lunas' : 'Belum Lunas' }}
                                                    </span>
                                                </td>
                                                <td class="col-right" style="white-space: nowrap;">
                                                    <a href="{{ route('penjualan.faktur.export-pdf', $fk->faktur_id) }}" data-pdf-preview data-pdf-title="Faktur Penjualan — {{ preg_replace('/-\d+$/', '', $fk->faktur_no) }}" target="_blank" class="btn-table-sm">
                                                        Cetak Faktur
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="po-empty-compact">
                                <div class="po-empty-icon">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <div>
                                    <span class="po-empty-title">Belum ada faktur penjualan</span>
                                    <p class="po-empty-desc">Faktur penjualan &amp; status piutang akan muncul di sini setelah diterbitkan dari Surat Jalan.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- TAB PANEL 3: RIWAYAT REVISI & AUDIT TRAIL --}}
                    <div class="po-tab-panel" data-tab-panel="revisi" role="tabpanel">
                        @if ($revisiLogs->isNotEmpty())
                            <div style="padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: 0.75rem;">
                                @foreach ($revisiLogs as $log)
                                    @php
                                        $diffs = is_array($log->perubahan_json) ? $log->perubahan_json : [];
                                    @endphp
                                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.9rem; font-size: 0.8rem;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem; flex-wrap: wrap; gap: 0.35rem;">
                                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                                <span class="po-badge po-badge-completed text-mono" style="font-size: 0.7rem;">{{ $log->revisi_no ?: 'REV' }}</span>
                                                <strong style="color: #0f172a;">{{ $log->user_nama ?: 'System' }}</strong>
                                                <span style="color: #64748b; font-size: 0.725rem;">({{ $log->user_role ?: 'Staf' }})</span>
                                                <span style="color: #94a3b8; font-size: 0.725rem;">&bull; {{ $log->revisi_tgl ? \Carbon\Carbon::parse($log->revisi_tgl)->locale('id')->translatedFormat('d M Y, H:i') : '-' }}</span>
                                            </div>
                                            <span class="po-badge po-badge-draft" style="font-size: 0.68rem;">
                                                {{ str_replace('_', ' ', $log->kategori_perubahan ?: 'KOMPREHENSIF') }}
                                            </span>
                                        </div>
                                        @if ($log->alasan_edit)
                                            <div style="font-size: 0.75rem; color: #64748b; font-style: italic; margin-bottom: 0.4rem;">
                                                Alasan: &ldquo;{{ $log->alasan_edit }}&rdquo;
                                            </div>
                                        @endif
                                        @if (!empty($diffs))
                                            <div style="display: flex; flex-direction: column; gap: 4px; margin-top: 4px;">
                                                @foreach ($diffs as $df)
                                                    <div style="font-size: 0.75rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 4px 8px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                                                        <span style="color: #475569; font-weight: 600;">{{ $df['label'] ?? $df['field'] ?? 'Perubahan' }}:</span>
                                                        <div style="font-family: monospace; font-size: 0.725rem;">
                                                            <span style="color: #dc2626; text-decoration: line-through; background: #fef2f2; padding: 1px 4px; border-radius: 3px;">{{ $df['sebelum'] ?? '-' }}</span>
                                                            <span style="color: #64748b; margin: 0 4px;">&rarr;</span>
                                                            <span style="color: #15803d; font-weight: 700; background: #f0fdf4; padding: 1px 4px; border-radius: 3px;">{{ $df['sesudah'] ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @elseif ($log->ringkasan_perubahan)
                                            <div style="font-size: 0.75rem; color: #64748b;">{{ $log->ringkasan_perubahan }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="po-empty-compact">
                                <div class="po-empty-icon">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <div>
                                    <span class="po-empty-title">Dokumen Masih Versi Orisinal</span>
                                    <p class="po-empty-desc">PO Penjualan ini belum pernah mengalami pengubahan data sejak pertama kali diterbitkan.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- TAB PANEL 4: RETUR PENJUALAN --}}
                    <div class="po-tab-panel" data-tab-panel="retur" role="tabpanel">
                        @if ($returns->isNotEmpty())
                            <div class="po-table-responsive">
                                <table class="po-table">
                                    <thead>
                                        <tr>
                                            <th>No. Retur</th>
                                            <th>Tanggal</th>
                                            <th>Gudang Masuk</th>
                                            <th>Tindakan &amp; Barang</th>
                                            <th class="col-right">Nilai</th>
                                            <th class="col-center">Status</th>
                                            <th class="col-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($returns as $retur)
                                            <tr>
                                                <td class="text-mono" style="font-weight: 700; color: #dc2626;">{{ $retur->retur_no }}</td>
                                                <td class="tabular-nums">{{ $retur->retur_tgl ? \Carbon\Carbon::parse($retur->retur_tgl)->format('d/m/Y') : '-' }}</td>
                                                <td>{{ $retur->gudang?->gudang_nm ?? '-' }}</td>
                                                <td>
                                                    <span class="po-badge po-badge-rejected" style="margin-bottom: 4px;">
                                                        {{ $retur->tindakan_cd === 'POTONG_TAGIHAN' ? 'Potong Tagihan' : 'Ganti Barang' }}
                                                    </span>
                                                    @foreach ($retur->details as $rdtl)
                                                        <div style="font-size: 0.75rem; color: #334155;">
                                                            &bull; <strong>{{ $rdtl->barang?->barang_nm }}</strong>: {{ $formatQty($rdtl->qty_retur) }} {{ $rdtl->orderDetail?->satuan_cd ?: 'Karton' }}
                                                        </div>
                                                    @endforeach
                                                </td>
                                                <td class="col-right po-subtotal-val">Rp {{ number_format((float) $retur->total_nilai, 0, ',', '.') }}</td>
                                                <td class="col-center">{!! $retur->status_badge !!}</td>
                                                <td class="col-right" style="white-space: nowrap;">
                                                    <a href="{{ route('penjualan.retur.export-pdf', $retur->retur_id) }}" data-pdf-preview data-pdf-title="Retur Penjualan — {{ $retur->retur_no ?? $retur->retur_id }}" target="_blank" class="btn-table-sm">
                                                        PDF Retur
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="po-empty-compact">
                                <div class="po-empty-icon">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                </div>
                                <div>
                                    <span class="po-empty-title">Belum ada retur penjualan</span>
                                    <p class="po-empty-desc">Riwayat pengembalian barang dari customer untuk PO ini akan tercatat di sini.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            {{-- RIGHT STICKY SIDEBAR (1 PANEL TERPADU BER-DIVIDER RAPI — SELARAS DENGAN PO PEMBELIAN) --}}
            <aside class="po-side-column">
                <div class="po-side-card">

                    {{-- SEKSI 1: MITRA CUSTOMER & TOP --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <h4 class="po-side-section-title">Mitra Customer &amp; TOP</h4>
                        </div>
                        <span class="po-side-primary-name">{{ $order->customer?->customer_nm ?: 'Pelanggan Umum' }}</span>
                        <span class="po-side-code">{{ $order->customer?->customer_cd ?: '-' }} &middot; {{ $klasLabel }}</span>

                        <div class="po-side-dl">
                            <div>
                                <span class="po-side-label">Alamat</span>
                                <span class="po-side-value-left">{{ $order->customer?->alamat_txt ?: ($order->customer?->wilayah ?: '-') }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Kontak</span>
                                <span class="po-side-value po-side-value-strong">{{ $order->customer?->kontak_no ?: '-' }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">No. PO Customer</span>
                                <span class="po-side-value po-side-value-strong">{{ $order->customer_po_no ?: '-' }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Term of Payment</span>
                                <span class="po-side-value po-side-value-strong">{{ $order->top_txt ?: ($order->customer?->top_txt ?: 'Standar Customer') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- SEKSI 2: PENGIRIMAN & ARMADA --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                            <h4 class="po-side-section-title">Pengiriman &amp; Armada</h4>
                        </div>
                        <span class="po-side-primary-name">{{ $namaGdg }}</span>
                        <span class="po-side-code">Gudang Barang Jadi (FG)</span>

                        <div class="po-side-dl">
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Status FEFO</span>
                                <span class="po-side-value">
                                    @if ($order->isCompleted())
                                        <span class="po-badge po-badge-completed">Terpotong FEFO</span>
                                    @elseif ($hasKurangStok)
                                        <span class="po-badge po-badge-rejected">Stok Kurang</span>
                                    @else
                                        <span class="po-badge po-badge-pending">Menunggu Kirim</span>
                                    @endif
                                </span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">No. Surat Jalan</span>
                                <span class="po-side-value">
                                    @if ($activeSj)
                                        <a href="{{ route('penjualan.pengeluaran.export-pdf', $activeSj->pengeluaran_id) }}" data-pdf-preview data-pdf-title="Surat Jalan — {{ $activeSj->pengeluaran_no }}" target="_blank" class="po-link-code">
                                            {{ $activeSj->pengeluaran_no }}
                                        </a>
                                        @if ($validSjs->count() > 1)
                                            <span style="font-size: 0.7rem; color: #64748b;">(+{{ $validSjs->count() - 1 }})</span>
                                        @endif
                                    @else
                                        <span style="color: #94a3b8;">Belum Terbit</span>
                                    @endif
                                </span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Armada &amp; Sopir</span>
                                <span class="po-side-value" style="display: inline-flex; align-items: center; gap: 6px; justify-content: flex-end; flex-wrap: wrap;">
                                    <span class="po-side-value-strong">{{ $order->supir_nm ?: '-' }}{{ $order->nopol_kendaraan ? " ({$order->nopol_kendaraan})" : '' }}</span>
                                    <button type="button" onclick="openModalArmada()" class="btn-xs-armada" title="Atur Sopir / Armada">Atur</button>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SEKSI 3: METADATA DOKUMEN --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <h4 class="po-side-section-title">Metadata Dokumen</h4>
                        </div>
                        <div class="po-side-dl">
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Dibuat oleh</span>
                                <span class="po-side-value po-side-value-strong">{{ $createdByDisplay }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Approver</span>
                                <span class="po-side-value">{{ $order->approved_by ?: '-' }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Tanggal Approve</span>
                                <span class="po-side-value tabular-nums">
                                    {{ $order->approved_at ? \Carbon\Carbon::parse($order->approved_at)->format('d/m/Y H:i') : '-' }}
                                </span>
                            </div>
                            @if ($revisiLogs->count() > 0)
                                <div class="po-side-dl-row">
                                    <span class="po-side-label">Total Revisi</span>
                                    <span class="po-side-value tabular-nums">{{ $revisiLogs->count() }} kali</span>
                                </div>
                            @endif
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Faktur Utama</span>
                                <span class="po-side-value">
                                    @if ($activeFaktur)
                                        <a href="{{ route('penjualan.faktur.export-pdf', $activeFaktur->faktur_id) }}" data-pdf-preview data-pdf-title="Faktur Penjualan — {{ preg_replace('/-\d+$/', '', $activeFaktur->faktur_no) }}" target="_blank" class="po-link-code">
                                            {{ preg_replace('/-\d+$/', '', $activeFaktur->faktur_no) }}
                                        </a>
                                    @else
                                        <span class="po-badge po-badge-draft">Belum Terbit</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SEKSI 4: CATATAN / INSTRUKSI PO --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                            <h4 class="po-side-section-title">Catatan / Instruksi PO</h4>
                        </div>
                        <div>
                            <span class="po-side-label">Catatan Pesanan</span>
                            @if ($order->catatan_txt)
                                <p class="po-side-note">{!! nl2br(e($order->catatan_txt)) !!}</p>
                            @else
                                <span class="po-side-note-muted">Tidak ada catatan khusus.</span>
                            @endif
                        </div>
                    </div>

                </div>
            </aside>

        </div>
    </div>

</div>

{{-- MODAL DIALOGS LENGKAP --}}
@include('penjualan.so.partials.modal-void-delivery')
@include('penjualan.so.partials.modal-cancel-so')
@include('penjualan.so.partials.modal-update-armada')
@include('penjualan.partials.modal-preview-pdf')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            autoOpenPdf: @json(session('auto_open_pdf'))
        };
    </script>
    <script src="{{ asset('js/penjualan/so/so-show.js') }}?v={{ file_exists(public_path('js/penjualan/so/so-show.js')) ? filemtime(public_path('js/penjualan/so/so-show.js')) : time() }}"></script>
@endpush

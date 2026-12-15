@extends('layouts.qc-mobile')

@section('title', 'Detail QC ' . ($qc->kategori_barang ?? 'Bahan Penolong') . ': ' . $qc->qc_no . ' - PT Mirasa')
@section('hide_bottom_nav', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/bahan-penolong/bahan-penolong-detail.css') }}?v={{ filemtime(public_path('css/gudang/qc/bahan-penolong/bahan-penolong-detail.css')) }}">
@endpush

@php
    $firstDetail = $qc->details->first();
    $totalGross = (float) $qc->details->sum('qty_timbang_gross');
    $totalReject = (float) $qc->details->sum('qty_reject');
    $totalNetto = (float) $qc->details->sum('qty_netto_lolos');
    $isLocked = !empty($qc->terima) && !Auth::user()?->isSuperAdmin();

    $curKomoditas = strtoupper($qc->kategori_barang ?? 'MSG');
    if (!in_array($curKomoditas, ['MSG', 'GARAM', 'PERENYAH', 'BUMBU'])) {
        $curKomoditas = 'BAHAN_PENOLONG';
    }

    $docCodes = [
        'MSG'            => 'QC-MSG-032',
        'GARAM'          => 'QC-GRM-033',
        'PERENYAH'       => 'QC-PRY-063',
        'BUMBU'          => 'QC-BMB-032',
        'BAHAN_PENOLONG' => 'QC-BP-032',
    ];
    $docCode = $docCodes[$curKomoditas] ?? 'QC-BP-032';

    $commodityLabels = [
        'MSG'            => 'MSG (MONOSODIUM)',
        'GARAM'          => 'GARAM INDUSTRI',
        'PERENYAH'       => 'PERENYAH (STPP)',
        'BUMBU'          => 'BUMBU TABUR',
        'BAHAN_PENOLONG' => 'BAHAN PENOLONG',
    ];
    $commodityLabel = $commodityLabels[$curKomoditas] ?? 'BAHAN PENOLONG';

    $commodityShortLabels = [
        'MSG'            => 'MSG',
        'GARAM'          => 'Garam',
        'PERENYAH'       => 'Perenyah',
        'BUMBU'          => 'Bumbu',
        'BAHAN_PENOLONG' => 'Bahan Penolong',
    ];
    $commodityShortLabel = $commodityShortLabels[$curKomoditas] ?? 'Bahan Penolong';

    $commodityClassMap = [
        'MSG'            => 'is-msg',
        'GARAM'          => 'is-garam',
        'PERENYAH'       => 'is-perenyah',
        'BUMBU'          => 'is-bumbu',
        'BAHAN_PENOLONG' => 'is-bp',
    ];
    $commodityClass = $commodityClassMap[$curKomoditas] ?? 'is-bp';

    // Evaluasi Parameter Mutu Bahan Penolong
    $rawMaterialOk = ($firstDetail?->status_raw_material ?? 'OK') === 'OK';
    $kemasanKondisiOk = ($firstDetail?->kemasan_kondisi ?? 'OK') === 'OK';

    // 4 Kondisi Isi
    $isKering = (bool) ($firstDetail?->isi_kering ?? true);
    $isBasah = (bool) ($firstDetail?->isi_basah ?? false);
    $isGumpal = (bool) ($firstDetail?->isi_gumpal ?? false);
    $isBerminyak = (bool) ($firstDetail?->isi_berminyak ?? false);

    // 4 Cacat Wadah Zak
    $isKotor = (bool) ($firstDetail?->kemasan_kotor ?? false);
    $isApek = (bool) ($firstDetail?->kemasan_apek ?? false);
    $isJamur = (bool) ($firstDetail?->kemasan_jamur ?? false);
    $isSobek = (bool) ($firstDetail?->kemasan_sobek ?? false);

    $hasCacat = $isBasah || $isGumpal || $isBerminyak || $isKotor || $isApek || $isJamur || $isSobek;

    $sampleGr = (float) ($firstDetail?->jumlah_sample_gr ?: ($qc->jumlah_sample_gr ?: 200));

    $sjQty = (float) ($qc->jumlah_surat_jalan ?? $totalGross);
    $pabrikQty = (float) ($qc->jumlah_di_pabrik ?? $totalGross);
    $selisihQty = $pabrikQty - $sjQty;

    $catatanShow = trim((string) ($firstDetail?->catatan_dtl ?: ($qc->catatan_umum ?: ($qc->catatan_qc ?: ''))));
@endphp

@section('content')
<div class="bp-detail-wrap">

    {{-- TOP APP BAR --}}
    <div class="bp-top-bar">
        <a href="{{ route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => $curKomoditas]) }}" class="bp-back-btn">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Riwayat {{ $commodityShortLabel }}</span>
        </a>

        <div class="bp-top-actions">
            @if (Auth::user()?->isSuperAdmin())
                <a href="{{ route('qc.inbound.index', ['view' => 'desktop']) }}" class="bp-back-btn" title="Ke Tabel Web QC">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>Web ERP</span>
                </a>
            @endif

            @if (Auth::user()?->canEditQcMobile() && !$isLocked)
                <a href="{{ route('qc.inbound.edit', [$qc->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="bp-action-btn-edit">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Uji</span>
                </a>
            @endif
        </div>
    </div>

    {{-- HERO CARD (SOLID WHITE + DEEP INDIGO ACCENT) --}}
    <div class="bp-hero">
        <div class="bp-hero-badges">
            <span class="bp-pill bp-pill-commodity {{ $commodityClass }}">{{ $commodityLabel }}</span>
            <span class="bp-pill bp-pill-doc font-mono">{{ $docCode }}</span>
            @if (!empty($qc->retur))
                <span class="bp-pill" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">Pengganti Retur: {{ $qc->retur->retur_no }}</span>
            @endif
        </div>

        <div class="bp-hero-title-row">
            <div class="bp-hero-title-col">
                <h1 class="bp-hero-ticket-no font-mono">#{{ $qc->qc_no }}</h1>
                <div class="bp-hero-sub-tickets">
                    <span>{{ $firstDetail?->barang?->barang_nm ?: ($qc->nama_jenis ?: $commodityLabel) }}</span>
                    @if (!empty($qc->batch_no))
                        <span>&bull;</span>
                        <span>Batch: <strong class="font-mono">{{ $qc->batch_no }}</strong></span>
                    @endif
                </div>
            </div>

            @if ($qc->status_qc === 'SIAP_GUDANG')
                <span class="bp-hero-status siap">Siap Gudang</span>
            @elseif ($qc->status_qc === 'DITERIMA_PARSIAL' || ($qc->status_qc === 'DITERIMA_GUDANG' && $totalReject > 0))
                <span class="bp-hero-status parsial">Masuk Parsial</span>
            @elseif ($qc->status_qc === 'DITERIMA_GUDANG')
                <span class="bp-hero-status diterima">Masuk Penuh</span>
            @elseif ($qc->status_qc === 'DITOLAK_TOTAL')
                <span class="bp-hero-status tolak">Ditolak</span>
            @else
                <span class="bp-hero-status siap">{{ $qc->status_qc }}</span>
            @endif
        </div>

        <div class="bp-hero-meta-grid">
            <div class="bp-hero-meta-item">
                <svg class="bp-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <div class="bp-hero-meta-content">
                    <span class="bp-hero-meta-label">Supplier</span>
                    <span class="bp-hero-meta-value">{{ $qc->supplier?->supplier_nm ?? '-' }}</span>
                </div>
            </div>

            <div class="bp-hero-meta-item">
                <svg class="bp-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <div class="bp-hero-meta-content">
                    <span class="bp-hero-meta-label">Referensi PO</span>
                    <span class="bp-hero-meta-value font-mono">{{ $qc->po ? $qc->po->po_no : 'Non-PO' }}</span>
                </div>
            </div>

            <div class="bp-hero-meta-item">
                <svg class="bp-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                <div class="bp-hero-meta-content">
                    <span class="bp-hero-meta-label">Plat Truk</span>
                    <span class="bp-hero-meta-value font-mono">{{ $qc->plat_nomor_truk ?: '-' }}</span>
                </div>
            </div>

            <div class="bp-hero-meta-item">
                <svg class="bp-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <div class="bp-hero-meta-content">
                    <span class="bp-hero-meta-label">Sopir</span>
                    <span class="bp-hero-meta-value">{{ $qc->sopir_nama ?: '-' }}</span>
                </div>
            </div>

            <div class="bp-hero-meta-item">
                <svg class="bp-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <div class="bp-hero-meta-content">
                    <span class="bp-hero-meta-label">Waktu Periksa</span>
                    <span class="bp-hero-meta-value font-mono">{{ $qc->tgl_periksa ? $qc->tgl_periksa->format('d/m/Y H:i') : '-' }} WIB</span>
                </div>
            </div>

            <div class="bp-hero-meta-item">
                <svg class="bp-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <div class="bp-hero-meta-content">
                    <span class="bp-hero-meta-label">Petugas QC</span>
                    <span class="bp-hero-meta-value">{{ $qc->petugas_qc_nama ?: '-' }}</span>
                </div>
            </div>
        </div>

        {{-- STATUS INTEGRASI GUDANG (GRN) --}}
        @if ($qc->terima)
            <div class="bp-grn-banner">
                <div class="bp-grn-banner-left">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Terintegrasi Gudang &bull; GRN: <strong class="font-mono">#{{ $qc->terima->terima_no }}</strong> ({{ $qc->gudang?->gudang_nm ?: 'Gudang' }})</span>
                </div>
                <span class="bp-grn-date font-mono">{{ $qc->terima->terima_tgl ? \Carbon\Carbon::parse($qc->terima->terima_tgl)->format('d/m/Y') : '' }}</span>
            </div>
        @endif
    </div>

    {{-- KARTU 1: HASIL PEMERIKSAAN KUANTITAS --}}
    <div class="bp-card">
        <div class="bp-card-header">
            <h2 class="bp-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                <span>Hasil Kuantitas &amp; Penerimaan</span>
            </h2>
            <span class="bp-card-badge-right">Satuan: KG</span>
        </div>

        <div class="bp-rekap-tag-row">
            <div class="bp-rekap-tag-group">
                <div class="bp-rekap-tag-item">
                    <span class="bp-rekap-tag-label">Surat Jalan:</span>
                    <span class="bp-rekap-tag-val font-mono">{{ number_format($sjQty, 2, ',', '.') }} KG</span>
                </div>
                <div class="bp-rekap-tag-item">
                    <span class="bp-rekap-tag-label">Pabrik:</span>
                    <span class="bp-rekap-tag-val font-mono">{{ number_format($pabrikQty, 2, ',', '.') }} KG</span>
                </div>
            </div>

            @if ($selisihQty != 0)
                <span class="bp-diff-pill font-mono {{ $selisihQty < 0 ? 'minus' : 'plus' }}">
                    Selisih: {{ $selisihQty > 0 ? '+' : '' }}{{ number_format($selisihQty, 2, ',', '.') }} KG{{ $selisihQty < 0 ? ' (Susut)' : '' }}
                </span>
            @else
                <span class="bp-diff-pill match">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Kuantitas Sesuai</span>
                </span>
            @endif
        </div>

        <div class="bp-metrics-row">
            <div class="bp-metric-card">
                <div class="bp-metric-title">Gross Kedatangan</div>
                <div class="bp-metric-val font-mono">{{ number_format($totalGross, 2, ',', '.') }}</div>
                <div class="bp-metric-sub">kg di pabrik</div>
            </div>

            <div class="bp-metric-card">
                <div class="bp-metric-title">Reject (Rusak/Afkir)</div>
                <div class="bp-metric-val font-mono is-danger">{{ number_format($totalReject, 2, ',', '.') }}</div>
                <div class="bp-metric-sub">kg ditolak</div>
            </div>

            <div class="bp-metric-card netto-hero">
                <div class="bp-metric-title">Netto Lolos</div>
                <div class="bp-metric-val font-mono">{{ number_format($totalNetto, 2, ',', '.') }}</div>
                <div class="bp-metric-sub">kg lolos QC</div>
            </div>
        </div>
    </div>

    {{-- KARTU 2: PARAMETER MUTU FISIK & KONDISI BAHAN --}}
    <div class="bp-card">
        <div class="bp-card-header">
            <h2 class="bp-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                <span>Pengujian Mutu Fisik Bahan Penolong</span>
            </h2>
            <span class="bp-card-badge-right info">Standar HACCP</span>
        </div>

        {{-- STATUS RAW MATERIAL & KONDISI WADAH KEMASAN --}}
        <div class="bp-sub-detail-box mb-gap">
            <div class="bp-hygiene-grid">
                <div class="bp-hygiene-card {{ $rawMaterialOk ? 'pass' : 'fail' }}">
                    <div class="bp-hygiene-icon-wrap">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div class="bp-hygiene-body">
                        <div class="bp-hygiene-title">2. Isi Raw Material</div>
                        <div class="bp-hygiene-val {{ $rawMaterialOk ? 'pass' : 'fail' }}">
                            @if ($rawMaterialOk)
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>OK (Standar)</span>
                            @else
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>TDK STD</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="bp-hygiene-card {{ $kemasanKondisiOk ? 'pass' : 'fail' }}">
                    <div class="bp-hygiene-icon-wrap">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </div>
                    <div class="bp-hygiene-body">
                        <div class="bp-hygiene-title">Kondisi Kemasan Zak</div>
                        <div class="bp-hygiene-val {{ $kemasanKondisiOk ? 'pass' : 'fail' }}">
                            @if ($kemasanKondisiOk)
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>OK (Standar)</span>
                            @else
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>TIDAK STANDARD</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4 KONDISI FISIK ISI --}}
        <div class="bp-sub-detail-box mb-gap">
            <div class="bp-defect-header">
                <span class="bp-defect-heading">Kondisi Fisik Isi (Raw Material)</span>
                <span class="bp-defect-sample-badge font-mono">Sampel: {{ number_format($sampleGr, 0) }} gr</span>
            </div>

            <div class="bp-defect-grid">
                <div class="bp-defect-item {{ $isKering ? 'clean' : 'detected' }}">
                    <span class="bp-defect-name">Kering</span>
                    <span class="bp-defect-state">
                        @if ($isKering)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Standar OK</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Tidak</span>
                        @endif
                    </span>
                </div>

                <div class="bp-defect-item {{ $isBasah ? 'detected' : 'clean' }}">
                    <span class="bp-defect-name">Basah</span>
                    <span class="bp-defect-state">
                        @if ($isBasah)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Lembap</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Normal</span>
                        @endif
                    </span>
                </div>

                <div class="bp-defect-item {{ $isGumpal ? 'detected' : 'clean' }}">
                    <span class="bp-defect-name">Gumpal</span>
                    <span class="bp-defect-state">
                        @if ($isGumpal)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Menggumpal</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Halus</span>
                        @endif
                    </span>
                </div>

                <div class="bp-defect-item {{ $isBerminyak ? 'detected' : 'clean' }}">
                    <span class="bp-defect-name">Berminyak</span>
                    <span class="bp-defect-state">
                        @if ($isBerminyak)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Lengket</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Normal</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>

        {{-- 4 KONDISI KEMASAN / WADAH ZAK --}}
        <div class="bp-sub-detail-box">
            <div class="bp-defect-header">
                <span class="bp-defect-heading">Kondisi Kemasan / Wadah Zak</span>
                @if ($hasCacat)
                    <span class="bp-defect-summary detected">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Ada Catatan Mutu</span>
                    </span>
                @else
                    <span class="bp-defect-summary clean">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Bersih Tanpa Cacat</span>
                    </span>
                @endif
            </div>

            <div class="bp-defect-grid">
                <div class="bp-defect-item {{ $isKotor ? 'detected' : 'clean' }}">
                    <span class="bp-defect-name">Kotor</span>
                    <span class="bp-defect-state">
                        @if ($isKotor)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Ditemukan</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Bersih</span>
                        @endif
                    </span>
                </div>

                <div class="bp-defect-item {{ $isApek ? 'detected' : 'clean' }}">
                    <span class="bp-defect-name">Apek</span>
                    <span class="bp-defect-state">
                        @if ($isApek)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Berbau</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Segar</span>
                        @endif
                    </span>
                </div>

                <div class="bp-defect-item {{ $isJamur ? 'detected' : 'clean' }}">
                    <span class="bp-defect-name">Jamur</span>
                    <span class="bp-defect-state">
                        @if ($isJamur)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Berjamur</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Aman</span>
                        @endif
                    </span>
                </div>

                <div class="bp-defect-item {{ $isSobek ? 'detected' : 'clean' }}">
                    <span class="bp-defect-name">Sobek</span>
                    <span class="bp-defect-state">
                        @if ($isSobek)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Rusak</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Utuh</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- KARTU 3: PENGIRIMAN, VENDOR & LOGISTIK --}}
    <div class="bp-card">
        <div class="bp-card-header">
            <h2 class="bp-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                <span>Pengiriman, Vendor &amp; Transportasi</span>
            </h2>
            <span class="bp-card-badge-right">Logistik</span>
        </div>

        <div class="bp-sub-detail-box">
            <div class="bp-grid-2">
                <div class="bp-cell">
                    <span class="bp-cell-label">Nama Bahan (Master)</span>
                    <span class="bp-cell-value highlight-accent">
                        {{ $firstDetail?->barang?->barang_nm ?: ($qc->nama_jenis ?: $curKomoditas) }}
                    </span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">Nama Jenis / Komoditas</span>
                    <span class="bp-cell-value">
                        {{ $qc->nama_jenis ?: $curKomoditas }}
                    </span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">Mitra Vendor Supplier</span>
                    <span class="bp-cell-value">{{ $qc->supplier?->supplier_nm ?? '-' }}</span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">Negara Asal</span>
                    <span class="bp-cell-value">{{ $qc->negara_produsen ?: 'Indonesia' }}</span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">Sampel Diperiksa</span>
                    <span class="bp-cell-value font-mono highlight-accent">
                        {{ number_format($sampleGr, 0) }} Gram
                    </span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">Gudang Tujuan</span>
                    <span class="bp-cell-value">{{ $qc->gudang?->gudang_nm ?: '-' }}</span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">Referensi PO</span>
                    <span class="bp-cell-value font-mono">
                        @if ($qc->po)
                            <span class="highlight-accent">{{ $qc->po->po_no }}</span>
                        @else
                            <span class="is-muted">Non-PO (Kiriman Langsung)</span>
                        @endif
                    </span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">No. Surat Jalan / DO</span>
                    <span class="bp-cell-value font-mono">{{ $qc->nomor_do ?: ($qc->surat_jalan_supplier ?: '-') }}</span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">Plat Nomor Truk</span>
                    <span class="bp-cell-value font-mono highlight-accent">{{ $qc->plat_nomor_truk ?: '-' }}</span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">Nama Sopir</span>
                    <span class="bp-cell-value">{{ $qc->sopir_nama ?: '-' }}</span>
                </div>

                <div class="bp-cell">
                    <span class="bp-cell-label">Waktu Kedatangan</span>
                    <span class="bp-cell-value font-mono">{{ $qc->tgl_periksa ? $qc->tgl_periksa->format('d/m/Y H:i') : '-' }} WIB</span>
                </div>

                @if (!empty($qc->batch_no))
                    <div class="bp-cell">
                        <span class="bp-cell-label">Nomor Batch / Lot</span>
                        <span class="bp-cell-value font-mono">{{ $qc->batch_no }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- KARTU 4: AUDIT HALAL & HIGIENE TRANSPORTASI (SJH) --}}
    <div class="bp-card">
        <div class="bp-card-header">
            <h2 class="bp-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <span>Standar Transportasi &amp; Jaminan Halal</span>
            </h2>
            <span class="bp-card-badge-right success">Sistem Jaminan Halal</span>
        </div>

        <div class="bp-halal-list">
            <div class="bp-halal-item">
                <div class="bp-halal-left">
                    <span class="bp-halal-title">1. Kebersihan Armada Truk</span>
                    <span class="bp-halal-sub">Bebas kotoran, najis, cairan kimia atau bau menyengat</span>
                </div>
                <span class="bp-halal-badge {{ $qc->bebas_cemaran_st ? 'pass' : 'fail' }}">
                    @if ($qc->bebas_cemaran_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Bebas Cemaran</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Ada Cemaran</span>
                    @endif
                </span>
            </div>

            <div class="bp-halal-item">
                <div class="bp-halal-left">
                    <span class="bp-halal-title">2. Pemisahan Logistik Barang Haram</span>
                    <span class="bp-halal-sub">Tidak diangkut bersamaan dengan komoditas non-halal</span>
                </div>
                <span class="bp-halal-badge {{ !$qc->angkut_barang_haram_st ? 'pass' : 'fail' }}">
                    @if (!$qc->angkut_barang_haram_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Bebas Barang Haram</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Tercampur Barang Haram</span>
                    @endif
                </span>
            </div>

            <div class="bp-halal-item">
                <div class="bp-halal-left">
                    <span class="bp-halal-title">3. Pendaftaran di LPPOM MUI / BPJPH</span>
                    <span class="bp-halal-sub">Bahan penolong terdaftar dalam daftar halal approved</span>
                </div>
                <span class="bp-halal-badge {{ $qc->terdaftar_lppom_st ? 'pass' : 'fail' }}">
                    @if ($qc->terdaftar_lppom_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Terdaftar</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Belum Terdaftar</span>
                    @endif
                </span>
            </div>

            <div class="bp-halal-item">
                <div class="bp-halal-left">
                    <span class="bp-halal-title">4. Kepemilikan Sertifikat Halal</span>
                    <span class="bp-halal-sub">Memiliki dokumen sertifikat halal produsen resmi</span>
                </div>
                <span class="bp-halal-badge {{ $qc->ada_sertifikat_halal_st ? 'pass' : 'fail' }}">
                    @if ($qc->ada_sertifikat_halal_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Ada Sertifikat</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Tidak Ada</span>
                    @endif
                </span>
            </div>

            <div class="bp-halal-item">
                <div class="bp-halal-left">
                    <span class="bp-halal-title">5. Masa Berlaku Sertifikat Halal</span>
                    <span class="bp-halal-sub">Status sertifikat halal aktif dan tidak kedaluwarsa</span>
                </div>
                <span class="bp-halal-badge {{ $qc->sertifikat_halal_berlaku_st ? 'pass' : 'fail' }}">
                    @if ($qc->sertifikat_halal_berlaku_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Masih Berlaku</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Kadaluarsa</span>
                    @endif
                </span>
            </div>
        </div>

        @if ($qc->komentar_transportasi || $qc->komentar_lppom || $qc->komentar_sertifikat || $qc->komentar_berlaku)
            <div class="bp-note-box">
                @if ($qc->komentar_transportasi) <div><strong>Catatan Transportasi:</strong> {{ $qc->komentar_transportasi }}</div> @endif
                @if ($qc->komentar_lppom) <div><strong>Catatan LPPOM:</strong> {{ $qc->komentar_lppom }}</div> @endif
                @if ($qc->komentar_sertifikat) <div><strong>Catatan Sertifikat:</strong> {{ $qc->komentar_sertifikat }}</div> @endif
                @if ($qc->komentar_berlaku) <div><strong>Catatan Validitas:</strong> {{ $qc->komentar_berlaku }}</div> @endif
            </div>
        @endif
    </div>

    {{-- KARTU 5: KEPUTUSAN & CATATAN QC --}}
    <div class="bp-card">
        <div class="bp-card-header">
            <h2 class="bp-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Keputusan &amp; Otorisasi QC {{ $commodityShortLabel }}</span>
            </h2>
            <span class="bp-card-badge-right success">ACC Valid</span>
        </div>

        <div class="bp-decision-block">
            <div class="bp-cell-label">Status Keputusan Akhir:</div>
            <div class="bp-decision-val {{ $qc->status_qc !== 'DITOLAK_TOTAL' ? 'pass' : 'fail' }}">
                @if ($qc->status_qc !== 'DITOLAK_TOTAL')
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>DITERIMA (<span class="font-mono">{{ number_format($totalNetto, 2, ',', '.') }} kg</span> Lolos Gudang)</span>
                @else
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>DITOLAK TOTAL (TIDAK DIBONGKAR / KUALITAS TIDAK SESUAI)</span>
                @endif
            </div>
        </div>

        @if ($catatanShow)
            <div class="bp-note-box mb-gap">
                <div class="bp-note-title">Catatan Pengujian Bahan Penolong:</div>
                <div>{{ $catatanShow }}</div>
            </div>
        @endif

        <div class="bp-sign-grid">
            <div class="bp-sign-box">
                <div class="bp-sign-role">1. Petugas QC Pemeriksa</div>
                <div class="bp-sign-name">{{ $qc->petugas_qc_nama ?: 'Petugas QC Lapangan' }}</div>
                <div class="bp-sign-badge">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Terverifikasi Lapangan</span>
                </div>
            </div>
            <div class="bp-sign-box">
                <div class="bp-sign-role">2. Supervisor Peninjau</div>
                <div class="bp-sign-name">{{ $qc->qc_supervisor_nama ?: '-' }}</div>
                <div class="bp-sign-badge">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Disetujui (ACC)</span>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- STICKY BOTTOM ACTION BAR --}}
<div class="bp-sticky-bottom">
    <div class="bp-sticky-bottom-inner">
        @if (Auth::user()?->canEditQcMobile() && !$isLocked)
            <a href="{{ route('qc.inbound.edit', [$qc->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="bp-dock-btn bp-dock-btn-primary">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>Edit Uji</span>
            </a>
        @else
            <button type="button" class="bp-dock-btn-locked" disabled>
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <span>Terkunci (GRN)</span>
            </button>
        @endif

        @if (Auth::user()?->canDeleteQcMobile() && !$isLocked)
            <button type="button" onclick="openDeleteQcModal('{{ $qc->qc_id }}', '{{ $qc->qc_no }}')" class="bp-dock-btn bp-dock-btn-danger" aria-label="Hapus Tiket QC">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>Hapus</span>
            </button>
        @endif
    </div>
</div>

{{-- MODAL KONFIRMASI HAPUS --}}
@include('gudang.qc.partials.common.modal-delete')

@endsection

@push('scripts')
    <script src="{{ asset('js/gudang/qc/bahan-penolong/bahan-penolong-detail.js') }}?v={{ filemtime(public_path('js/gudang/qc/bahan-penolong/bahan-penolong-detail.js')) }}"></script>
@endpush

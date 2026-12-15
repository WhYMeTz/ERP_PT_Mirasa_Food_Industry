@extends('layouts.qc-mobile')

@section('title', 'Detail QC Singkong: ' . $qc->qc_no . ' - PT Mirasa')
@section('hide_bottom_nav', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/singkong/singkong-detail.css') }}?v={{ filemtime(public_path('css/gudang/qc/singkong/singkong-detail.css')) }}">
@endpush

@php
    // Identifikasi apakah dibuka dari tiket Pengujian 1 atau Pengujian 2
    $isCurrentP2 = ($qc->tahap_uji ?? 'PENGUJIAN_1') === 'PENGUJIAN_2';

    // Model Pengujian 1 (Kedatangan Induk) dan Pengujian 2 (Lantai Produksi)
    $p1 = $isCurrentP2 ? ($qc->parentQc ?: $qc) : $qc;
    $p2 = $isCurrentP2 ? $qc : ($qc->pengujian2List->first() ?? null);

    // Detail pertama dari masing-masing pengujian
    $p1Detail = $p1->details->first();
    $p2Detail = $p2?->details?->first();

    // Data Metrik Pengujian 1
    $u1Gross = (float) ($p1Detail?->qty_timbang_gross ?: $p1->jumlah_di_pabrik ?: 0);
    $u1Refraksi = (float) ($p1Detail?->qty_refraksi ?: 0);
    $u1RefraksiPersen = (float) ($p1Detail?->refraksi_persen ?: 0);
    $u1Reject = (float) ($p1Detail?->qty_reject ?: 0);
    $u1Netto = (float) ($p1Detail?->qty_netto_lolos ?: 0);
    $u1Grade = $p1Detail?->grade_cd ?? 'A';
    $u1KadarAir = $p1Detail?->kadar_air_persen;
    $u1RawMat = $p1Detail?->status_raw_material ?? 'OK';
    $u1DiamKurang = (float) ($p1Detail?->diameter_kurang_4cm_persen ?? 0);
    $u1DiamLebih = (float) ($p1Detail?->diameter_lebih_4cm_persen ?? 0);
    $u1DiamKurangPass = $u1DiamKurang <= 5;
    $u1DiamLebihPass = $u1DiamLebih >= 95;

    // Data Metrik Pengujian 2 (jika sudah ada)
    $hasP2 = !empty($p2);
    $u2Gross = (float) ($p2Detail?->qty_timbang_gross ?: ($p2?->jumlah_di_pabrik ?: 0));
    $u2Refraksi = (float) ($p2Detail?->qty_refraksi ?: 0);
    $u2RefraksiPersen = (float) ($p2Detail?->refraksi_persen ?: 0);
    $u2Reject = (float) ($p2Detail?->qty_reject ?: 0);
    $u2Netto = (float) ($p2Detail?->qty_netto_lolos ?: 0);
    $u2Grade = $p2Detail?->grade_cd ?? ($hasP2 ? 'A' : null);
    $u2KadarAir = $p2Detail?->kadar_air_persen;

    // Akumulasi Total 1 Truk (Uji 1 + Uji 2)
    $sjQty = (float) ($p1->jumlah_surat_jalan ?: ($u1Gross ?: 0));
    $totalGrossTruk = $u1Gross + ($hasP2 ? $u2Gross : 0);
    $totalRefraksiTruk = $u1Refraksi + ($hasP2 ? $u2Refraksi : 0);
    $totalRejectTruk = $u1Reject + ($hasP2 ? $u2Reject : 0);
    $totalNettoTruk = $u1Netto + ($hasP2 ? $u2Netto : 0);
    $avgRefraksiPersen = $totalGrossTruk > 0 ? ($totalRefraksiTruk / $totalGrossTruk) * 100 : $u1RefraksiPersen;
    $sisaBakTruk = max(0, $sjQty - $totalGrossTruk);

    // Penentuan Grade Gabungan Truk
    if ($u1Grade === 'REJECT' || ($hasP2 && $u2Grade === 'REJECT')) {
        $gradeGabungan = 'REJECT';
    } elseif ($u1Grade === 'B' || ($hasP2 && $u2Grade === 'B')) {
        $gradeGabungan = 'B';
    } else {
        $gradeGabungan = 'A';
    }

    $isLocked = (!empty($p1->terima) || !empty($p2?->terima)) && !Auth::user()?->isSuperAdmin();
@endphp

@section('content')
<div class="sk-detail-wrap">

    {{-- TOP APP BAR --}}
    <div class="sk-top-bar">
        <a href="{{ route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => 'SINGKONG']) }}" class="sk-back-btn">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Riwayat Singkong</span>
        </a>

        <div class="sk-top-actions">
            @if (Auth::user()?->isSuperAdmin())
                <a href="{{ route('qc.inbound.index', ['view' => 'desktop']) }}" class="sk-back-btn" title="Ke Tabel Web QC">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>Web ERP</span>
                </a>
            @endif

            @if (Auth::user()?->canEditQcMobile() && !$isLocked)
                <a href="{{ route('qc.inbound.edit', [$qc->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="sk-action-btn-edit">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Uji</span>
                </a>
            @endif
        </div>
    </div>

    {{-- HERO CARD (OBSIDIAN SLATE SOLID) --}}
    <div class="sk-hero">
        <div class="sk-hero-badges">
            <span class="sk-pill sk-pill-commodity">SINGKONG</span>

            @if ($hasP2)
                <span class="sk-pill sk-pill-tahap2">UJI I &amp; II LENGKAP</span>
            @elseif ($isCurrentP2)
                <span class="sk-pill sk-pill-tahap2">UJI II</span>
            @else
                <span class="sk-pill sk-pill-tahap1">UJI I</span>
            @endif

            @if (!empty($p1->retur))
                <span class="sk-pill" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">Pengganti Retur: {{ $p1->retur->retur_no }}</span>
            @endif

            @if ($gradeGabungan === 'B')
                <span class="sk-pill sk-pill-grade-b">GRADE B</span>
            @elseif ($gradeGabungan === 'REJECT')
                <span class="sk-pill sk-pill-grade-reject">REJECT</span>
            @else
                <span class="sk-pill sk-pill-grade-a">GRADE A</span>
            @endif
        </div>

        <div class="sk-hero-title-row">
            <div class="sk-hero-title-col">
                <h1 class="sk-hero-ticket-no font-mono">#{{ $qc->qc_no }}</h1>
                <div class="sk-hero-sub-tickets">
                    <span>{{ $p1->plat_nomor_truk ?: 'Truk Singkong' }}</span>
                    @if ($hasP2)
                        <span>&bull;</span>
                        <span>Uji 1: <strong class="font-mono">#{{ $p1->qc_no }}</strong></span>
                        <span>&bull;</span>
                        <span>Uji 2: <strong class="font-mono">#{{ $p2->qc_no }}</strong></span>
                    @endif
                </div>
            </div>

            @if ($p1->status_qc === 'SIAP_GUDANG' || ($hasP2 && $p2->status_qc === 'SIAP_GUDANG'))
                <span class="sk-hero-status siap">Siap Gudang</span>
            @elseif ($p1->status_qc === 'DITERIMA_PARSIAL' || $totalRejectTruk > 0)
                <span class="sk-hero-status parsial">Masuk Parsial</span>
            @elseif ($p1->status_qc === 'DITERIMA_GUDANG')
                <span class="sk-hero-status diterima">Masuk Penuh</span>
            @elseif ($p1->status_qc === 'DITOLAK_TOTAL' || ($hasP2 && $p2->status_qc === 'DITOLAK_TOTAL'))
                <span class="sk-hero-status tolak">Ditolak</span>
            @else
                <span class="sk-hero-status siap">{{ $p1->status_qc }}</span>
            @endif
        </div>

        <div class="sk-hero-meta-grid">
            <div class="sk-hero-meta-item">
                <svg class="sk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <div class="sk-hero-meta-content">
                    <span class="sk-hero-meta-label">Supplier</span>
                    <span class="sk-hero-meta-value">{{ $p1->supplier?->supplier_nm ?? '-' }}</span>
                </div>
            </div>

            <div class="sk-hero-meta-item">
                <svg class="sk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <div class="sk-hero-meta-content">
                    <span class="sk-hero-meta-label">Referensi PO</span>
                    <span class="sk-hero-meta-value font-mono">{{ $p1->po ? $p1->po->po_no : 'Non-PO' }}</span>
                </div>
            </div>

            <div class="sk-hero-meta-item">
                <svg class="sk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                <div class="sk-hero-meta-content">
                    <span class="sk-hero-meta-label">Plat Truk</span>
                    <span class="sk-hero-meta-value font-mono">{{ $p1->plat_nomor_truk ?: '-' }}</span>
                </div>
            </div>

            <div class="sk-hero-meta-item">
                <svg class="sk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <div class="sk-hero-meta-content">
                    <span class="sk-hero-meta-label">Sopir</span>
                    <span class="sk-hero-meta-value">{{ $p1->sopir_nama ?: '-' }}</span>
                </div>
            </div>

            <div class="sk-hero-meta-item">
                <svg class="sk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <div class="sk-hero-meta-content">
                    <span class="sk-hero-meta-label">Waktu Periksa</span>
                    <span class="sk-hero-meta-value font-mono">{{ $p1->tgl_periksa ? $p1->tgl_periksa->format('d/m/Y H:i') : '-' }} WIB</span>
                </div>
            </div>

            <div class="sk-hero-meta-item">
                <svg class="sk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <div class="sk-hero-meta-content">
                    <span class="sk-hero-meta-label">Petugas QC</span>
                    <span class="sk-hero-meta-value">{{ $p1->petugas_qc_nama ?: '-' }}</span>
                </div>
            </div>
        </div>

        {{-- STATUS INTEGRASI GUDANG (GRN) --}}
        @if ($p1->terima || ($hasP2 && $p2->terima))
            @php $grn = $p1->terima ?: $p2->terima; @endphp
            <div class="sk-grn-banner">
                <div class="sk-grn-banner-left">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Terintegrasi Gudang &bull; GRN: <strong class="font-mono">#{{ $grn->terima_no }}</strong> ({{ $p1->gudang?->gudang_nm ?: 'Gudang' }})</span>
                </div>
                <span class="sk-grn-date font-mono">{{ $grn->terima_tgl ? \Carbon\Carbon::parse($grn->terima_tgl)->format('d/m/Y') : '' }}</span>
            </div>
        @endif
    </div>

    {{-- KARTU 1: REKAPITULASI AKUMULASI 1 TRUK (UJI 1 + UJI 2) --}}
    <div class="sk-card">
        <div class="sk-card-header">
            <h2 class="sk-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                <span>Ringkasan Timbangan Truk</span>
            </h2>
            <span class="sk-card-badge-right {{ $hasP2 ? 'success' : '' }}">
                {{ $hasP2 ? 'Uji I + II Selesai' : 'Uji I Selesai' }}
            </span>
        </div>

        <div class="sk-rekap-tag-row">
            <div class="sk-rekap-tag-item">
                <span class="sk-rekap-tag-label">Surat Jalan:</span>
                <span class="sk-rekap-tag-val font-mono">{{ number_format($sjQty, 0, ',', '.') }} kg</span>
            </div>
            <div class="sk-rekap-tag-item">
                <span class="sk-rekap-tag-label">Gudang Tujuan:</span>
                <span class="sk-rekap-tag-val">{{ $p1->gudang?->gudang_nm ?: '-' }}</span>
            </div>
        </div>

        <div class="sk-metrics-row">
            <div class="sk-metric-card">
                <div class="sk-metric-title">Total Gross</div>
                <div class="sk-metric-val font-mono">{{ number_format($totalGrossTruk, 0, ',', '.') }}</div>
                <div class="sk-metric-sub font-mono">
                    @if ($hasP2)
                        U1: {{ number_format($u1Gross, 0, ',', '.') }} + U2: {{ number_format($u2Gross, 0, ',', '.') }}
                    @else
                        kg timbang gerbang
                    @endif
                </div>
            </div>

            <div class="sk-metric-card">
                <div class="sk-metric-title">Refraksi</div>
                <div class="sk-metric-val font-mono is-warning">{{ number_format($totalRefraksiTruk, 0, ',', '.') }}</div>
                <div class="sk-metric-sub font-mono">{{ number_format($avgRefraksiPersen, 1) }}% potongan</div>
            </div>

            <div class="sk-metric-card">
                <div class="sk-metric-title">Reject</div>
                <div class="sk-metric-val font-mono is-danger">{{ number_format($totalRejectTruk, 0, ',', '.') }}</div>
                <div class="sk-metric-sub">kg afkir / tolak</div>
            </div>

            <div class="sk-metric-card netto-hero">
                <div class="sk-metric-title">Netto Lolos</div>
                <div class="sk-metric-val font-mono">{{ number_format($totalNettoTruk, 0, ',', '.') }}</div>
                <div class="sk-metric-sub">kg masuk pabrik</div>
            </div>
        </div>

        @if ($hasP2)
            <div class="sk-truck-progress-banner done">
                <div class="sk-truck-progress-text">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Seluruh muatan bak truk tuntas ditimbang &amp; diuji (<span class="font-mono">{{ number_format($totalGrossTruk, 0, ',', '.') }} kg</span>).</span>
                </div>
            </div>
        @else
            <div class="sk-truck-progress-banner pending">
                <div class="sk-truck-progress-text">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Sisa muatan bak truk belum Uji II: <strong class="font-mono">{{ number_format($sisaBakTruk, 0, ',', '.') }} kg</strong></span>
                </div>
                @if (Auth::user()?->canCreateQc())
                    <a href="{{ route('qc.inbound.create', ['parent_qc_id' => $p1->qc_id, 'tahap' => 2, 'view' => 'mobile']) }}" class="sk-truck-progress-link">
                        + Catat Uji 2
                    </a>
                @endif
            </div>
        @endif
    </div>

    {{-- =========================================================================
         BAGIAN 1: RINCIAN PENGUJIAN 1 (KEDATANGAN & GERBANG TIMBANG)
         ========================================================================= --}}
    <div id="sectionUji1">
        <div class="sk-card">
            <div class="sk-card-header">
                <h2 class="sk-card-title">
                    <span class="sk-stage-num-badge">1</span>
                    <span>Pengujian I &bull; Kedatangan</span>
                </h2>
                <div class="sk-header-pills">
                    <span class="sk-pill sk-pill-tahap1 font-mono">#{{ $p1->qc_no }}</span>
                    @if ($u1Grade === 'B')
                        <span class="sk-pill sk-pill-grade-b">GRADE B</span>
                    @elseif ($u1Grade === 'REJECT')
                        <span class="sk-pill sk-pill-grade-reject">REJECT</span>
                    @else
                        <span class="sk-pill sk-pill-grade-a">GRADE A</span>
                    @endif
                    @if (Auth::user()?->canEditQcMobile() && !$isLocked)
                        <a href="{{ route('qc.inbound.edit', [$p1->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="sk-btn-inline-edit" title="Koreksi data Pengujian 1">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Edit</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- METRIK TIMBANGAN UJI 1 --}}
            <div class="sk-metrics-row">
                <div class="sk-metric-card">
                    <div class="sk-metric-title">Gross Uji I</div>
                    <div class="sk-metric-val font-mono">{{ number_format($u1Gross, 0, ',', '.') }}</div>
                    <div class="sk-metric-sub">kg timbang</div>
                </div>

                <div class="sk-metric-card">
                    <div class="sk-metric-title">Refraksi</div>
                    <div class="sk-metric-val font-mono is-warning">{{ number_format($u1Refraksi, 0, ',', '.') }}</div>
                    <div class="sk-metric-sub font-mono">{{ number_format($u1RefraksiPersen, 1) }}% potongan</div>
                </div>

                <div class="sk-metric-card">
                    <div class="sk-metric-title">Reject</div>
                    <div class="sk-metric-val font-mono is-danger">{{ number_format($u1Reject, 0, ',', '.') }}</div>
                    <div class="sk-metric-sub">kg afkir</div>
                </div>

                <div class="sk-metric-card netto-hero">
                    <div class="sk-metric-title">Netto Uji I</div>
                    <div class="sk-metric-val font-mono">{{ number_format($u1Netto, 0, ',', '.') }}</div>
                    <div class="sk-metric-sub">kg lolos</div>
                </div>
            </div>

            {{-- PARAMETER FISIK & SORTIR UJI 1 --}}
            <div class="sk-sub-detail-box">
                <div class="sk-sub-detail-header">
                    <span class="sk-sub-detail-title">Parameter Fisik &amp; Sortir</span>
                    <span class="sk-kadar-air-badge">
                        Kadar Air: <strong class="font-mono" style="color: #0f172a;">{{ $u1KadarAir !== null ? number_format((float)$u1KadarAir, 1) . '%' : '-' }}</strong> (Std &le;14%)
                    </span>
                </div>

                <div class="sk-status-banner {{ $u1RawMat === 'OK' ? 'pass' : 'fail' }}">
                    <div>
                        <div class="sk-status-banner-label">Status Raw Material</div>
                        <div class="sk-status-banner-val">
                            @if ($u1RawMat === 'OK')
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>OK (Standar Pabrik)</span>
                            @else
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Tidak Standar</span>
                            @endif
                        </div>
                    </div>
                    <span class="sk-status-banner-pill">{{ $u1RawMat === 'OK' ? 'Lolos' : 'Perhatian' }}</span>
                </div>

                {{-- DIAMETER --}}
                <div class="sk-diameter-grid">
                    <div class="sk-diameter-card">
                        <div class="sk-diameter-header">
                            <span>Diameter &lt; 4 cm (Max 5%)</span>
                            <span class="sk-diameter-status font-mono {{ $u1DiamKurangPass ? 'pass' : 'fail' }}">
                                {{ number_format($u1DiamKurang, 1) }}% {{ $u1DiamKurangPass ? 'Lolos' : 'Melebihi Batas' }}
                            </span>
                        </div>
                        <div class="sk-progress-bar-wrap">
                            <div class="sk-progress-bar-fill {{ $u1DiamKurangPass ? 'pass' : 'fail' }}" style="width: {{ min(100, $u1DiamKurang * 10) }}%;"></div>
                        </div>
                    </div>

                    <div class="sk-diameter-card">
                        <div class="sk-diameter-header">
                            <span>Diameter &ge; 4 cm (Min 95%)</span>
                            <span class="sk-diameter-status font-mono {{ $u1DiamLebihPass ? 'pass' : 'fail' }}">
                                {{ number_format($u1DiamLebih, 1) }}% {{ $u1DiamLebihPass ? 'Lolos' : 'Melebihi Batas' }}
                            </span>
                        </div>
                        <div class="sk-progress-bar-wrap">
                            <div class="sk-progress-bar-fill {{ $u1DiamLebihPass ? 'pass' : 'fail' }}" style="width: {{ min(100, $u1DiamLebih) }}%;"></div>
                        </div>
                    </div>
                </div>

                {{-- CHECKLIST KARAKTERISTIK FISIK UMBI (2 KOLOM GRID) --}}
                <div>
                    <div class="sk-cell-label">Karakteristik Fisik Singkong:</div>
                    <div class="sk-kondisi-grid">
                        @if ($p1Detail?->kondisi_segar || (!$p1Detail?->kondisi_busuk && !$p1Detail?->kondisi_layu && !$p1Detail?->kondisi_berjamur && !$p1Detail?->kondisi_basah && !$p1Detail?->kondisi_lembek && !$p1Detail?->kondisi_terkelupas))
                            <span class="sk-chip sk-chip-success">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Segar (Normal)</span>
                            </span>
                        @endif
                        @if ($p1Detail?->kondisi_busuk)
                            <span class="sk-chip sk-chip-danger">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Busuk</span>
                            </span>
                        @endif
                        @if ($p1Detail?->kondisi_layu)
                            <span class="sk-chip sk-chip-danger">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Layu</span>
                            </span>
                        @endif
                        @if ($p1Detail?->kondisi_berjamur)
                            <span class="sk-chip sk-chip-danger">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Berjamur</span>
                            </span>
                        @endif
                        @if ($p1Detail?->kondisi_basah)
                            <span class="sk-chip sk-chip-warning">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>Basah</span>
                            </span>
                        @endif
                        @if ($p1Detail?->kondisi_lembek)
                            <span class="sk-chip sk-chip-danger">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Lembek</span>
                            </span>
                        @endif
                        @if ($p1Detail?->kondisi_terkelupas)
                            <span class="sk-chip sk-chip-warning">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>Terkelupas</span>
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- HASIL LAB UJI GORENG (FRYER UJI 1) --}}
            <div class="sk-sub-detail-box">
                <div class="sk-sub-detail-header">
                    <span class="sk-sub-detail-title">Uji Penggorengan (Fryer Kedatangan)</span>
                    @if ($p1->status_uji_goreng === 'MENUNGGU_LAB')
                        <span class="sk-card-badge-right warning">Menunggu Lab</span>
                    @else
                        <span class="sk-card-badge-right success">Selesai Fryer</span>
                    @endif
                </div>

                @if ($p1->status_uji_goreng === 'MENUNGGU_LAB')
                    <div class="sk-fryer-empty-box">
                        <div class="sk-fryer-empty-text">
                            Uji rasa &amp; goreng fryer lab belum diisi
                        </div>
                        <button type="button" onclick="openModalUjiFryer('{{ $p1->qc_id }}', '{{ $p1->qc_no }}', '{{ $p1Detail?->qcdtl_id }}')" class="sk-btn-fryer-cta">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                            <span>Lanjutkan Uji Fryer</span>
                        </button>
                    </div>
                @else
                    @if ($p1Detail?->fryer_rasa === 'PAHIT')
                        <div class="sk-fryer-alert-pahit">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div><strong>PERINGATAN: RASA PAHIT!</strong> Batch terdeteksi pahit (mengandung racun sianida).</div>
                        </div>
                    @endif

                    <div class="sk-grid-3">
                        <div class="sk-cell sk-cell-box">
                            <span class="sk-cell-label">Rasa</span>
                            <span class="sk-cell-value {{ $p1Detail?->fryer_rasa === 'PAHIT' ? 'highlight-red' : 'highlight-green' }}">
                                {{ $p1Detail?->fryer_rasa === 'PAHIT' ? 'PAHIT' : 'TIDAK PAHIT (GURIH)' }}
                            </span>
                        </div>
                        <div class="sk-cell sk-cell-box">
                            <span class="sk-cell-label">Tekstur</span>
                            <span class="sk-cell-value {{ in_array($p1Detail?->fryer_tekstur, ['ALOT', 'LEMBEK']) ? 'highlight-red' : 'highlight-green' }}">
                                {{ $p1Detail?->fryer_tekstur ?: 'RENYAH' }}
                            </span>
                        </div>
                        <div class="sk-cell sk-cell-box">
                            <span class="sk-cell-label">Penampakan</span>
                            <span class="sk-cell-value {{ $p1Detail?->fryer_penampakan === 'OILSOAKED' ? 'highlight-red' : 'highlight-green' }}">
                                {{ $p1Detail?->fryer_penampakan === 'OILSOAKED' ? 'OILSOAKED' : 'NORMAL' }}
                            </span>
                        </div>
                    </div>

                    <div style="margin-top: 0.65rem;">
                        <span class="sk-cell-label">Defect Frying Kedatangan:</span>
                        <div class="sk-defect-grid">
                            <div class="sk-defect-item"><span class="sk-defect-label">Breakage</span><span class="sk-defect-val font-mono">{{ number_format((float)($p1Detail?->defect_breakage_persen ?? 0), 1) }}%</span></div>
                            <div class="sk-defect-item"><span class="sk-defect-label">Cluster</span><span class="sk-defect-val font-mono">{{ number_format((float)($p1Detail?->defect_cluster_persen ?? 0), 1) }}%</span></div>
                            <div class="sk-defect-item"><span class="sk-defect-label">Foldover</span><span class="sk-defect-val font-mono">{{ number_format((float)($p1Detail?->defect_foldover_persen ?? 0), 1) }}%</span></div>
                            <div class="sk-defect-item"><span class="sk-defect-label">Oilsoaked</span><span class="sk-defect-val font-mono">{{ number_format((float)($p1Detail?->defect_oilsoaked_persen ?? 0), 1) }}%</span></div>
                            <div class="sk-defect-item"><span class="sk-defect-label">Gambos</span><span class="sk-defect-val font-mono">{{ number_format((float)($p1Detail?->defect_gambos_persen ?? 0), 1) }}%</span></div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- INSPECTOR META UJI 1 --}}
            <div class="sk-inspector-meta">
                <span>Petugas: <strong>{{ $p1->petugas_qc_nama ?: '-' }}</strong> &bull; <span class="font-mono">{{ $p1->tgl_periksa ? $p1->tgl_periksa->format('d/m/Y H:i') : '-' }}</span> WIB</span>
                @if (Auth::user()?->canEditQcMobile() && !$isLocked)
                    <a href="{{ route('qc.inbound.edit', [$p1->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="sk-inspector-edit-link">
                        Edit Uji I
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- =========================================================================
         BAGIAN 2: RINCIAN PENGUJIAN 2 (LANTAI PRODUKSI / PEMBONGKARAN)
         ========================================================================= --}}
    <div id="sectionUji2">
        <div class="sk-card">
            <div class="sk-card-header">
                <h2 class="sk-card-title">
                    <span class="sk-stage-num-badge">2</span>
                    <span>Pengujian II &bull; Lantai Produksi</span>
                </h2>
                @if ($hasP2)
                    <div class="sk-header-pills">
                        <span class="sk-pill sk-pill-tahap2 font-mono">#{{ $p2->qc_no }}</span>
                        @if ($u2Grade === 'B')
                            <span class="sk-pill sk-pill-grade-b">GRADE B</span>
                        @elseif ($u2Grade === 'REJECT')
                            <span class="sk-pill sk-pill-grade-reject">REJECT</span>
                        @else
                            <span class="sk-pill sk-pill-grade-a">GRADE A</span>
                        @endif
                        @if (Auth::user()?->canEditQcMobile() && !$isLocked)
                            <a href="{{ route('qc.inbound.edit', [$p2->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="sk-btn-inline-edit" title="Koreksi data Pengujian 2">
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Edit</span>
                            </a>
                        @endif
                    </div>
                @else
                    <span class="sk-card-badge-right">Belum Diuji</span>
                @endif
            </div>

            @if ($hasP2)
                {{-- METRIK TIMBANGAN UJI 2 --}}
                <div class="sk-metrics-row">
                    <div class="sk-metric-card">
                        <div class="sk-metric-title">Gross Uji II</div>
                        <div class="sk-metric-val font-mono">{{ number_format($u2Gross, 0, ',', '.') }}</div>
                        <div class="sk-metric-sub">kg timbang wafel</div>
                    </div>

                    <div class="sk-metric-card">
                        <div class="sk-metric-title">Refraksi</div>
                        <div class="sk-metric-val font-mono is-warning">{{ number_format($u2Refraksi, 0, ',', '.') }}</div>
                        <div class="sk-metric-sub font-mono">{{ number_format($u2RefraksiPersen, 1) }}% potongan</div>
                    </div>

                    <div class="sk-metric-card">
                        <div class="sk-metric-title">Reject</div>
                        <div class="sk-metric-val font-mono is-danger">{{ number_format($u2Reject, 0, ',', '.') }}</div>
                        <div class="sk-metric-sub">kg afkir</div>
                    </div>

                    <div class="sk-metric-card netto-hero">
                        <div class="sk-metric-title">Netto Uji II</div>
                        <div class="sk-metric-val font-mono">{{ number_format($u2Netto, 0, ',', '.') }}</div>
                        <div class="sk-metric-sub">kg lolos produksi</div>
                    </div>
                </div>

                {{-- HASIL UJI GORENG WAJAN PRODUKSI (FRYER UJI 2) --}}
                <div class="sk-sub-detail-box">
                    <div class="sk-sub-detail-header">
                        <span class="sk-sub-detail-title">Hasil Uji Goreng Wajan Produksi</span>
                        <span class="sk-card-badge-right success">Terverifikasi</span>
                    </div>

                    @if ($p2Detail?->fryer_rasa === 'PAHIT')
                        <div class="sk-fryer-alert-pahit">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <div><strong>PERINGATAN UJI 2: RASA PAHIT!</strong> Hentikan penggorengan wafel pada batch ini.</div>
                        </div>
                    @endif

                    <div class="sk-grid-3">
                        <div class="sk-cell sk-cell-box">
                            <span class="sk-cell-label">Rasa Produksi</span>
                            <span class="sk-cell-value {{ $p2Detail?->fryer_rasa === 'PAHIT' ? 'highlight-red' : 'highlight-green' }}">
                                {{ $p2Detail?->fryer_rasa === 'PAHIT' ? 'PAHIT' : 'TIDAK PAHIT (GURIH)' }}
                            </span>
                        </div>
                        <div class="sk-cell sk-cell-box">
                            <span class="sk-cell-label">Tekstur</span>
                            <span class="sk-cell-value {{ in_array($p2Detail?->fryer_tekstur, ['ALOT', 'LEMBEK']) ? 'highlight-red' : 'highlight-green' }}">
                                {{ $p2Detail?->fryer_tekstur ?: 'RENYAH' }}
                            </span>
                        </div>
                        <div class="sk-cell sk-cell-box">
                            <span class="sk-cell-label">Penampakan</span>
                            <span class="sk-cell-value {{ $p2Detail?->fryer_penampakan === 'OILSOAKED' ? 'highlight-red' : 'highlight-green' }}">
                                {{ $p2Detail?->fryer_penampakan === 'OILSOAKED' ? 'OILSOAKED' : 'NORMAL' }}
                            </span>
                        </div>
                    </div>

                    <div style="margin-top: 0.65rem;">
                        <span class="sk-cell-label">Defect Frying Wajan Produksi:</span>
                        <div class="sk-defect-grid">
                            <div class="sk-defect-item"><span class="sk-defect-label">Breakage</span><span class="sk-defect-val font-mono">{{ number_format((float)($p2Detail?->defect_breakage_persen ?? 0), 1) }}%</span></div>
                            <div class="sk-defect-item"><span class="sk-defect-label">Cluster</span><span class="sk-defect-val font-mono">{{ number_format((float)($p2Detail?->defect_cluster_persen ?? 0), 1) }}%</span></div>
                            <div class="sk-defect-item"><span class="sk-defect-label">Foldover</span><span class="sk-defect-val font-mono">{{ number_format((float)($p2Detail?->defect_foldover_persen ?? 0), 1) }}%</span></div>
                            <div class="sk-defect-item"><span class="sk-defect-label">Oilsoaked</span><span class="sk-defect-val font-mono">{{ number_format((float)($p2Detail?->defect_oilsoaked_persen ?? 0), 1) }}%</span></div>
                            <div class="sk-defect-item"><span class="sk-defect-label">Gambos</span><span class="sk-defect-val font-mono">{{ number_format((float)($p2Detail?->defect_gambos_persen ?? 0), 1) }}%</span></div>
                        </div>
                    </div>
                </div>

                {{-- INSPECTOR META UJI 2 --}}
                <div class="sk-inspector-meta">
                    <span>Petugas Produksi: <strong>{{ $p2->petugas_qc_nama ?: '-' }}</strong> &bull; <span class="font-mono">{{ $p2->tgl_periksa ? $p2->tgl_periksa->format('d/m/Y H:i') : '-' }}</span> WIB</span>
                    @if (Auth::user()?->canEditQcMobile() && !$isLocked)
                        <a href="{{ route('qc.inbound.edit', [$p2->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="sk-inspector-edit-link">
                            Edit Uji II
                        </a>
                    @endif
                </div>

            @else
                {{-- BELUM ADA PENGUJIAN 2 --}}
                <div class="sk-p2-empty-state">
                    <div class="sk-p2-empty-kicker">PENGUJIAN II</div>
                    <div class="sk-p2-empty-title">Pengujian II (Lantai Produksi) Belum Dicatat</div>
                    <div class="sk-p2-empty-desc">
                        Sisa muatan bak truk yang belum dibongkar pada lini wafel: <strong class="font-mono">{{ number_format($sisaBakTruk, 0, ',', '.') }} kg</strong>. Lakukan uji kedua saat pembongkaran produksi keripik wafel berlangsung.
                    </div>

                    @if (Auth::user()?->canCreateQc())
                        <a href="{{ route('qc.inbound.create', ['parent_qc_id' => $p1->qc_id, 'tahap' => 2, 'view' => 'mobile']) }}" class="sk-p2-empty-btn">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                            <span>Catat Pengujian II Sekarang</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- =========================================================================
         KARTU 3: TRANSPORTASI, ASAL PANEN & JAMINAN HALAL
         ========================================================================= --}}
    <div class="sk-card">
        <div class="sk-card-header">
            <h2 class="sk-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                <span>Transportasi, Asal Panen &amp; Halal</span>
            </h2>
            <span class="sk-card-badge-right">HACCP Inbound</span>
        </div>

        <div class="sk-sub-detail-box" style="margin-top: 0;">
            <div class="sk-grid-2">
                <div class="sk-cell">
                    <span class="sk-cell-label">Nama Komoditas</span>
                    <span class="sk-cell-value">
                        {{ $p1Detail?->barang?->barang_nm ?: ($p1->nama_jenis ?: 'Singkong Segar') }}
                    </span>
                </div>

                <div class="sk-cell">
                    <span class="sk-cell-label">Mitra Supplier</span>
                    <span class="sk-cell-value">{{ $p1->supplier?->supplier_nm ?? '-' }}</span>
                </div>

                <div class="sk-cell">
                    <span class="sk-cell-label">Lokasi Asal Panen</span>
                    <span class="sk-cell-value">{{ $p1->lokasi_panen ?: ($p1Detail?->lokasi_panen ?: '-') }}</span>
                </div>

                <div class="sk-cell">
                    <span class="sk-cell-label">Umur Singkong</span>
                    <span class="sk-cell-value font-mono">
                        {{ $p1->umur_singkong_bln ? $p1->umur_singkong_bln . ' Bulan' : ($p1Detail?->umur_singkong_bulan ? $p1Detail->umur_singkong_bulan . ' Bulan' : '-') }}
                    </span>
                </div>

                <div class="sk-cell">
                    <span class="sk-cell-label">Tanggal Panen</span>
                    <span class="sk-cell-value font-mono">
                        {{ $p1->tgl_panen ? \Carbon\Carbon::parse($p1->tgl_panen)->format('d/m/Y') : '-' }}
                    </span>
                </div>

                <div class="sk-cell">
                    <span class="sk-cell-label">Sampel Uji Diambil</span>
                    <span class="sk-cell-value font-mono highlight-amber">
                        {{ $p1->jumlah_sample_kg ? number_format((float)$p1->jumlah_sample_kg, 1) . ' kg' : '25.0 kg' }}
                    </span>
                </div>

                <div class="sk-cell">
                    <span class="sk-cell-label">No. Surat Jalan / DO</span>
                    <span class="sk-cell-value font-mono">{{ $p1->nomor_do ?: ($p1->surat_jalan_supplier ?: '-') }}</span>
                </div>

                <div class="sk-cell">
                    <span class="sk-cell-label">Referensi PO</span>
                    <span class="sk-cell-value font-mono">
                        @if ($p1->po)
                            {{ $p1->po->po_no }}
                        @else
                            <span style="color: #64748b;">Non-PO (Pembelian Langsung)</span>
                        @endif
                    </span>
                </div>

                <div class="sk-cell">
                    <span class="sk-cell-label">Plat Nomor Truk</span>
                    <span class="sk-cell-value font-mono">{{ $p1->plat_nomor_truk ?: '-' }}</span>
                </div>

                <div class="sk-cell">
                    <span class="sk-cell-label">Nama Sopir</span>
                    <span class="sk-cell-value">{{ $p1->sopir_nama ?: '-' }}</span>
                </div>
            </div>

            {{-- VERIFIKASI KEBERSIHAN & AUDIT HALAL ARMADA --}}
            <div class="sk-halal-grid">
                <div class="sk-halal-card {{ $p1->bebas_cemaran_st ? 'pass' : 'fail' }}">
                    <div class="sk-halal-label">Kebersihan Armada</div>
                    <div class="sk-halal-val">
                        @if ($p1->bebas_cemaran_st)
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Bebas Cemaran</span>
                        @else
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Ada Kontaminasi</span>
                        @endif
                    </div>
                </div>

                <div class="sk-halal-card {{ !$p1->angkut_barang_haram_st ? 'pass' : 'fail' }}">
                    <div class="sk-halal-label">Jaminan Halal Armada</div>
                    <div class="sk-halal-val">
                        @if (!$p1->angkut_barang_haram_st)
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Bebas Barang Haram</span>
                        @else
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Ada Barang Haram</span>
                        @endif
                    </div>
                </div>
            </div>

            @if ($p1->komentar_transportasi)
                <div class="sk-note-box">
                    <strong>Catatan Armada:</strong> {{ $p1->komentar_transportasi }}
                </div>
            @endif
        </div>
    </div>

    {{-- =========================================================================
         KARTU 4: KEPUTUSAN & TANDA TANGAN HACCP
         ========================================================================= --}}
    <div class="sk-card">
        <div class="sk-card-header">
            <h2 class="sk-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Keputusan &amp; Catatan QC</span>
            </h2>
            <span class="sk-card-badge-right">ACC Valid</span>
        </div>

        <div style="margin-bottom: 0.75rem;">
            <div class="sk-cell-label">Status Keputusan Akhir Truk:</div>
            <div class="sk-decision-val {{ $p1->status_qc !== 'DITOLAK_TOTAL' ? 'pass' : 'fail' }}">
                @if ($p1->status_qc !== 'DITOLAK_TOTAL')
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>DITERIMA PABRIK (<span class="font-mono">{{ number_format($totalNettoTruk, 0, ',', '.') }} kg</span> Lolos)</span>
                @else
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>DITOLAK TOTAL DI GERBANG</span>
                @endif
            </div>
        </div>

        @if ($p1Detail?->catatan_dtl ?: ($p1->catatan_umum ?: ($hasP2 && $p2Detail?->catatan_dtl ? $p2Detail->catatan_dtl : null)))
            <div class="sk-note-box" style="margin-bottom: 0.75rem;">
                {{ $p1Detail?->catatan_dtl ?: ($p1->catatan_umum ?: ($p2Detail?->catatan_dtl ?? '')) }}
            </div>
        @endif

        <div class="sk-sign-grid">
            <div class="sk-sign-box">
                <div class="sk-sign-role">1. Petugas QC Pemeriksa</div>
                <div class="sk-sign-name">{{ $p1->petugas_qc_nama ?: '-' }}</div>
                <div class="sk-sign-badge">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Terverifikasi Lapangan</span>
                </div>
            </div>
            <div class="sk-sign-box">
                <div class="sk-sign-role">2. QC Supervisor</div>
                <div class="sk-sign-name">{{ $p1->qc_supervisor_nama ?: 'Supervisor QC / Kepala Gudang' }}</div>
                <div class="sk-sign-badge">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Disetujui (ACC)</span>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- STICKY BOTTOM ACTION BAR --}}
<div class="sk-sticky-bottom">
    <div class="sk-sticky-bottom-inner">
        @if (Auth::user()?->canEditQcMobile() && !$isLocked)
            @if ($hasP2)
                <a href="{{ route('qc.inbound.edit', [$p1->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="sk-dock-btn sk-dock-btn-primary" title="Edit Pengujian 1">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Uji 1</span>
                </a>
                <a href="{{ route('qc.inbound.edit', [$p2->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="sk-dock-btn sk-dock-btn-secondary" title="Edit Pengujian 2">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Uji 2</span>
                </a>
            @else
                <a href="{{ route('qc.inbound.edit', [$p1->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="sk-dock-btn sk-dock-btn-primary">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Uji</span>
                </a>
            @endif
        @else
            <button type="button" class="sk-dock-btn-locked" disabled>
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <span>Terkunci (GRN)</span>
            </button>
        @endif

        @if ($p1->status_uji_goreng === 'MENUNGGU_LAB')
            <button type="button" onclick="openModalUjiFryer('{{ $p1->qc_id }}', '{{ $p1->qc_no }}', '{{ $p1Detail?->qcdtl_id }}')" class="sk-dock-btn sk-dock-btn-secondary">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                <span>Uji Fryer</span>
            </button>
        @elseif (!$hasP2 && Auth::user()?->canCreateQc())
            <a href="{{ route('qc.inbound.create', ['parent_qc_id' => $p1->qc_id, 'tahap' => 2, 'view' => 'mobile']) }}" class="sk-dock-btn sk-dock-btn-secondary">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Catat Uji 2</span>
            </a>
        @endif

        @if (Auth::user()?->canDeleteQcMobile() && !$isLocked)
            <button type="button" onclick="openDeleteQcModal('{{ $qc->qc_id }}', '{{ $qc->qc_no }}')" class="sk-dock-btn sk-dock-btn-danger" aria-label="Hapus Tiket QC">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>Hapus</span>
            </button>
        @endif
    </div>
</div>

{{-- MODAL KONFIRMASI HAPUS --}}
@include('gudang.qc.partials.common.modal-delete')

{{-- MODAL UJI GORENG FRYER --}}
@include('gudang.qc.partials.singkong.modal-uji-fryer')

@endsection

@push('scripts')
    <script src="{{ asset('js/gudang/qc/singkong/singkong-detail.js') }}?v={{ filemtime(public_path('js/gudang/qc/singkong/singkong-detail.js')) }}"></script>
@endpush

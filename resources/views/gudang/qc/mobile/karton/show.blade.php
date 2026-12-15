@extends('layouts.qc-mobile')

@section('title', 'Detail QC Karton: ' . $qc->qc_no . ' - PT Mirasa')
@section('hide_bottom_nav', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/karton/karton-detail.css') }}?v={{ filemtime(public_path('css/gudang/qc/karton/karton-detail.css')) }}">
@endpush

@php
    $firstDetail = $qc->details->first();
    $totalGross = (float) $qc->details->sum('qty_timbang_gross');
    $totalReject = (float) $qc->details->sum('qty_reject');
    $totalNetto = (float) $qc->details->sum('qty_netto_lolos');
    $isLocked = !empty($qc->terima) && !Auth::user()?->isSuperAdmin();

    // Deteksi Satuan: PCS / BOX
    $satuanRaw = $firstDetail?->barang?->satuanDasar?->satuan_nm
        ?: ($firstDetail?->barang?->satuanDasar?->satuan_cd
        ?: ($qc->po?->details?->firstWhere('barang_id', $firstDetail?->barang_id)?->barang?->satuanDasar?->satuan_nm
        ?: ($qc->po?->details?->first()?->barang?->satuanDasar?->satuan_nm ?? 'PCS')));

    $satuanDtl = strtoupper(trim($satuanRaw)) === 'BOX' ? 'BOX' : 'PCS';
    $satuanDtlLower = strtolower($satuanDtl);

    // Split Kuantitas Grade A & Grade B
    $showGA = $qc->details->firstWhere('grade_cd', 'A');
    $showGB = $qc->details->firstWhere('grade_cd', 'B');
    $qtyGA = (float) ($showGA?->qty_netto_lolos ?? ($firstDetail?->grade_cd === 'A' ? $totalNetto : 0));
    $qtyGB = (float) ($showGB?->qty_netto_lolos ?? ($firstDetail?->grade_cd === 'B' ? $totalNetto : 0));
    $hasBoth = $showGA && $showGB && $qtyGA > 0 && $qtyGB > 0;

    // Evaluasi Parameter Mutu Karton Box
    $rawMaterialOk = ($firstDetail?->status_raw_material ?? 'OK') === 'OK';
    $kemasanKondisiOk = ($firstDetail?->kemasan_kondisi ?? 'OK') === 'OK';

    $isKotor = (bool) ($firstDetail?->kemasan_kotor ?? false);
    $isApek = (bool) ($firstDetail?->kemasan_apek ?? false);
    $isBasah = (bool) ($firstDetail?->kemasan_basah ?? false);
    $isJamur = (bool) ($firstDetail?->kemasan_jamur ?? false);
    $isSobek = (bool) ($firstDetail?->kemasan_sobek ?? false);
    $isBerminyak = (bool) ($firstDetail?->kemasan_berminyak ?? false);
    $isBerdebu = (bool) ($firstDetail?->kemasan_berdebu ?? false);
    $hasCacat = $isKotor || $isApek || $isBasah || $isJamur || $isSobek || $isBerminyak || $isBerdebu;

    // Dimensi P x L x T & Spesifikasi
    $panjangAnalisa = $firstDetail?->dimensi_panjang_analisa ?: ($firstDetail?->panjang_cm ? $firstDetail->panjang_cm . ' cm' : '-');
    $panjangStandar = $firstDetail?->dimensi_panjang_standar ?: ($firstDetail?->panjang_standar ?: '40 cm');

    $lebarAnalisa = $firstDetail?->dimensi_lebar_analisa ?: ($firstDetail?->lebar_cm ? $firstDetail->lebar_cm . ' cm' : '-');
    $lebarStandar = $firstDetail?->dimensi_lebar_standar ?: ($firstDetail?->lebar_standar ?: '30 cm');

    $tinggiAnalisa = $firstDetail?->dimensi_tinggi_analisa ?: ($firstDetail?->tinggi_cm ? $firstDetail->tinggi_cm . ' cm' : '-');
    $tinggiStandar = $firstDetail?->dimensi_tinggi_standar ?: ($firstDetail?->tinggi_standar ?: '25 cm');

    $spesifikasiAnalisa = $firstDetail?->spesifikasi_analisa ?: ($firstDetail?->spesifikasi_gramatur ?: '-');
    $spesifikasiStandar = $firstDetail?->spesifikasi_standar ?: 'Sesuai Spesifikasi MFI';

    $sjQty = (float) ($qc->jumlah_surat_jalan ?? $totalGross);
    $pabrikQty = (float) ($qc->jumlah_di_pabrik ?? $totalGross);
    $selisihQty = $pabrikQty - $sjQty;

    $catatanShow = trim((string) ($qc->catatan_umum ?: ($qc->catatan_qc ?: '')));
    if (!$catatanShow && $firstDetail?->catatan_dtl) {
        $catatanShow = trim(preg_replace('/\s*\|\s*Grade\s+[AB]\s*(\([^\)]*\))?/i', '', $firstDetail->catatan_dtl));
    }
@endphp

@section('content')
<div class="kt-detail-wrap">

    {{-- TOP APP BAR --}}
    <div class="kt-top-bar">
        <a href="{{ route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => 'KARTON']) }}" class="kt-back-btn">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Riwayat Karton</span>
        </a>

        <div class="kt-top-actions">
            @if (Auth::user()?->isSuperAdmin())
                <a href="{{ route('qc.inbound.index', ['view' => 'desktop']) }}" class="kt-back-btn" title="Ke Tabel Web QC">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>Web ERP</span>
                </a>
            @endif

            @if (Auth::user()?->canEditQcMobile() && !$isLocked)
                <a href="{{ route('qc.inbound.edit', [$qc->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="kt-action-btn-edit">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Uji</span>
                </a>
            @endif
        </div>
    </div>

    {{-- HERO CARD (SOLID WHITE + KRAFT ESPRESSO ACCENT) --}}
    <div class="kt-hero">
        <div class="kt-hero-badges">
            <span class="kt-pill kt-pill-commodity">KARTON</span>
            <span class="kt-pill kt-pill-doc font-mono">QC-RM-031</span>
            @if ($hasBoth)
                <span class="kt-pill kt-pill-grade-a font-mono">Gr. A: {{ number_format($qtyGA, 0, ',', '.') }}</span>
                <span class="kt-pill kt-pill-grade-b font-mono">Gr. B: {{ number_format($qtyGB, 0, ',', '.') }}</span>
            @elseif ($qtyGB > 0)
                <span class="kt-pill kt-pill-grade-b">GRADE B (PUTERAN)</span>
            @elseif ($qc->status_qc !== 'DITOLAK_TOTAL')
                <span class="kt-pill kt-pill-grade-a">GRADE A (BARU)</span>
            @else
                <span class="kt-pill kt-pill-grade-reject">REJECT</span>
            @endif

            @if (!empty($qc->retur))
                <span class="kt-pill" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">Pengganti Retur: {{ $qc->retur->retur_no }}</span>
            @endif
        </div>

        <div class="kt-hero-title-row">
            <div class="kt-hero-title-col">
                <h1 class="kt-hero-ticket-no font-mono">#{{ $qc->qc_no }}</h1>
                <div class="kt-hero-sub-tickets">
                    <span>{{ $firstDetail?->barang?->barang_nm ?: ($qc->nama_jenis ?: 'Karton Box Corrugated') }}</span>
                    @if (!empty($qc->batch_no))
                        <span>&bull;</span>
                        <span>Batch: <strong class="font-mono">{{ $qc->batch_no }}</strong></span>
                    @endif
                </div>
            </div>

            @if ($qc->status_qc === 'SIAP_GUDANG')
                <span class="kt-hero-status siap">Siap Gudang</span>
            @elseif ($qc->status_qc === 'DITERIMA_PARSIAL' || ($qc->status_qc === 'DITERIMA_GUDANG' && $totalReject > 0))
                <span class="kt-hero-status parsial">Masuk Parsial</span>
            @elseif ($qc->status_qc === 'DITERIMA_GUDANG')
                <span class="kt-hero-status diterima">Masuk Penuh</span>
            @elseif ($qc->status_qc === 'DITOLAK_TOTAL')
                <span class="kt-hero-status tolak">Ditolak</span>
            @else
                <span class="kt-hero-status siap">{{ $qc->status_qc }}</span>
            @endif
        </div>

        <div class="kt-hero-meta-grid">
            <div class="kt-hero-meta-item">
                <svg class="kt-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <div class="kt-hero-meta-content">
                    <span class="kt-hero-meta-label">Supplier</span>
                    <span class="kt-hero-meta-value">{{ $qc->supplier?->supplier_nm ?? '-' }}</span>
                </div>
            </div>

            <div class="kt-hero-meta-item">
                <svg class="kt-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <div class="kt-hero-meta-content">
                    <span class="kt-hero-meta-label">Referensi PO</span>
                    <span class="kt-hero-meta-value font-mono">{{ $qc->po ? $qc->po->po_no : 'Non-PO' }}</span>
                </div>
            </div>

            <div class="kt-hero-meta-item">
                <svg class="kt-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                <div class="kt-hero-meta-content">
                    <span class="kt-hero-meta-label">Plat Truk</span>
                    <span class="kt-hero-meta-value font-mono">{{ $qc->plat_nomor_truk ?: '-' }}</span>
                </div>
            </div>

            <div class="kt-hero-meta-item">
                <svg class="kt-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <div class="kt-hero-meta-content">
                    <span class="kt-hero-meta-label">Sopir</span>
                    <span class="kt-hero-meta-value">{{ $qc->sopir_nama ?: '-' }}</span>
                </div>
            </div>

            <div class="kt-hero-meta-item">
                <svg class="kt-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <div class="kt-hero-meta-content">
                    <span class="kt-hero-meta-label">Waktu Periksa</span>
                    <span class="kt-hero-meta-value font-mono">{{ $qc->tgl_periksa ? $qc->tgl_periksa->format('d/m/Y H:i') : '-' }} WIB</span>
                </div>
            </div>

            <div class="kt-hero-meta-item">
                <svg class="kt-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <div class="kt-hero-meta-content">
                    <span class="kt-hero-meta-label">Petugas QC</span>
                    <span class="kt-hero-meta-value">{{ $qc->petugas_qc_nama ?: '-' }}</span>
                </div>
            </div>
        </div>

        {{-- STATUS INTEGRASI GUDANG (GRN) --}}
        @if ($qc->terima)
            <div class="kt-grn-banner">
                <div class="kt-grn-banner-left">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Terintegrasi Gudang &bull; GRN: <strong class="font-mono">#{{ $qc->terima->terima_no }}</strong> ({{ $qc->gudang?->gudang_nm ?: 'Gudang' }})</span>
                </div>
                <span class="kt-grn-date font-mono">{{ $qc->terima->terima_tgl ? \Carbon\Carbon::parse($qc->terima->terima_tgl)->format('d/m/Y') : '' }}</span>
            </div>
        @endif
    </div>

    {{-- KARTU 1: HASIL PEMERIKSAAN KUANTITAS --}}
    <div class="kt-card">
        <div class="kt-card-header">
            <h2 class="kt-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                <span>Hasil Kuantitas &amp; Penerimaan</span>
            </h2>
            <span class="kt-card-badge-right">Satuan: {{ $satuanDtl }}</span>
        </div>

        <div class="kt-rekap-tag-row">
            <div class="kt-rekap-tag-group">
                <div class="kt-rekap-tag-item">
                    <span class="kt-rekap-tag-label">Surat Jalan:</span>
                    <span class="kt-rekap-tag-val font-mono">{{ number_format($sjQty, 0, ',', '.') }} {{ $satuanDtlLower }}</span>
                </div>
                <div class="kt-rekap-tag-item">
                    <span class="kt-rekap-tag-label">Pabrik:</span>
                    <span class="kt-rekap-tag-val font-mono">{{ number_format($pabrikQty, 0, ',', '.') }} {{ $satuanDtlLower }}</span>
                </div>
            </div>

            @if ($selisihQty != 0)
                <span class="kt-diff-pill font-mono {{ $selisihQty < 0 ? 'minus' : 'plus' }}">
                    Selisih: {{ $selisihQty > 0 ? '+' : '' }}{{ number_format($selisihQty, 0, ',', '.') }} {{ $satuanDtlLower }}{{ $selisihQty < 0 ? ' (Susut)' : '' }}
                </span>
            @else
                <span class="kt-diff-pill match">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Kuantitas Sesuai</span>
                </span>
            @endif
        </div>

        <div class="kt-metrics-row">
            <div class="kt-metric-card">
                <div class="kt-metric-title">Gross Kedatangan</div>
                <div class="kt-metric-val font-mono">{{ number_format($totalGross, 0, ',', '.') }}</div>
                <div class="kt-metric-sub">{{ $satuanDtlLower }} di pabrik</div>
            </div>

            <div class="kt-metric-card">
                <div class="kt-metric-title">Reject (Rusak)</div>
                <div class="kt-metric-val font-mono is-danger">{{ number_format($totalReject, 0, ',', '.') }}</div>
                <div class="kt-metric-sub">{{ $satuanDtlLower }} ditolak</div>
            </div>

            <div class="kt-metric-card netto-hero">
                <div class="kt-metric-title">Netto Lolos</div>
                <div class="kt-metric-val font-mono">{{ number_format($totalNetto, 0, ',', '.') }}</div>
                <div class="kt-metric-sub">{{ $satuanDtlLower }} lolos QC</div>
            </div>
        </div>

        {{-- RINCIAN KUANTITAS PER GRADE KARTON --}}
        <div class="kt-sub-detail-box">
            <div class="kt-grade-split-header">
                <span class="kt-grade-split-title">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>Hasil Kuantitas Per Grade Karton</span>
                </span>
                <span class="kt-grade-split-total font-mono">Total Lolos: {{ number_format($totalNetto, 0, ',', '.') }} {{ $satuanDtl }}</span>
            </div>

            <div class="kt-grade-split-grid">
                <div class="kt-grade-card grade-a">
                    <div class="kt-grade-card-top">
                        <span class="kt-grade-name">
                            <span class="kt-grade-dot emerald" aria-hidden="true"></span>
                            <span>Grade A (Dus Baru)</span>
                        </span>
                        <span class="kt-grade-tag">Baru</span>
                    </div>
                    <div class="kt-grade-val font-mono">
                        {{ number_format($qtyGA, 0, ',', '.') }} <span class="kt-grade-unit">{{ $satuanDtl }}</span>
                    </div>
                </div>

                <div class="kt-grade-card grade-b">
                    <div class="kt-grade-card-top">
                        <span class="kt-grade-name">
                            <span class="kt-grade-dot amber" aria-hidden="true"></span>
                            <span>Grade B (Puteran)</span>
                        </span>
                        <span class="kt-grade-tag">Reuse</span>
                    </div>
                    <div class="kt-grade-val font-mono">
                        {{ number_format($qtyGB, 0, ',', '.') }} <span class="kt-grade-unit">{{ $satuanDtl }}</span>
                    </div>
                </div>
            </div>

            <div class="kt-grade-reject-row">
                <span class="kt-grade-reject-label">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Qty Reject / Rusak (Afkir)</span>
                </span>
                <div class="kt-grade-reject-val font-mono">
                    {{ number_format($totalReject, 0, ',', '.') }} <span class="kt-grade-unit">{{ $satuanDtl }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- KARTU 2: PARAMETER MUTU & ANALISA DIMENSI BOX --}}
    <div class="kt-card">
        <div class="kt-card-header">
            <h2 class="kt-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                <span>Uji Dimensi &amp; Analisa Box (P x L x T)</span>
            </h2>
            <span class="kt-card-badge-right info">Presisi Dimensi</span>
        </div>

        <div class="kt-sub-detail-box mb-gap">
            {{-- PARAMETER DIMENSI 4 KOTAK --}}
            <div class="kt-param-grid">
                <div class="kt-param-card">
                    <span class="kt-param-label">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                        <span>Dimensi Panjang (P)</span>
                    </span>
                    <span class="kt-param-value font-mono">{{ $panjangAnalisa }}</span>
                    <span class="kt-param-std font-mono">Standar: {{ $panjangStandar }}</span>
                </div>

                <div class="kt-param-card">
                    <span class="kt-param-label">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                        <span>Dimensi Lebar (L)</span>
                    </span>
                    <span class="kt-param-value font-mono">{{ $lebarAnalisa }}</span>
                    <span class="kt-param-std font-mono">Standar: {{ $lebarStandar }}</span>
                </div>

                <div class="kt-param-card">
                    <span class="kt-param-label">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <span>Dimensi Tinggi (T)</span>
                    </span>
                    <span class="kt-param-value font-mono">{{ $tinggiAnalisa }}</span>
                    <span class="kt-param-std font-mono">Standar: {{ $tinggiStandar }}</span>
                </div>

                <div class="kt-param-card">
                    <span class="kt-param-label">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Spesifikasi Gramatur</span>
                    </span>
                    <span class="kt-param-value is-spec">{{ $spesifikasiAnalisa }}</span>
                    <span class="kt-param-std">Standar: {{ $spesifikasiStandar }}</span>
                </div>
            </div>

            {{-- STATUS RAW MATERIAL & KONDISI WADAH KEMASAN --}}
            <div class="kt-hygiene-grid">
                <div class="kt-hygiene-card {{ $rawMaterialOk ? 'pass' : 'fail' }}">
                    <div class="kt-hygiene-icon-wrap">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div class="kt-hygiene-body">
                        <div class="kt-hygiene-title">2. Isi Raw Material</div>
                        <div class="kt-hygiene-val {{ $rawMaterialOk ? 'pass' : 'fail' }}">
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

                <div class="kt-hygiene-card {{ $kemasanKondisiOk ? 'pass' : 'fail' }}">
                    <div class="kt-hygiene-icon-wrap">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </div>
                    <div class="kt-hygiene-body">
                        <div class="kt-hygiene-title">Wadah Kemasan Box</div>
                        <div class="kt-hygiene-val {{ $kemasanKondisiOk ? 'pass' : 'fail' }}">
                            @if ($kemasanKondisiOk)
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>OK (Standar)</span>
                            @else
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>TDK STANDARD</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- CHECKLIST 7 TITIK CACAT KEMASAN --}}
        <div class="kt-sub-detail-box">
            <div class="kt-defect-header">
                <span class="kt-defect-heading">Verifikasi 7 Titik Cacat Kemasan</span>
                @if ($hasCacat)
                    <span class="kt-defect-summary detected">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Ada Indikasi Cacat</span>
                    </span>
                @else
                    <span class="kt-defect-summary clean">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Bersih Tanpa Cacat</span>
                    </span>
                @endif
            </div>

            <div class="kt-defect-grid">
                <div class="kt-defect-item {{ $isKotor ? 'detected' : 'clean' }}">
                    <span class="kt-defect-name">Kotor</span>
                    <span class="kt-defect-state">
                        @if ($isKotor)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Ditemukan</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Bersih</span>
                        @endif
                    </span>
                </div>

                <div class="kt-defect-item {{ $isApek ? 'detected' : 'clean' }}">
                    <span class="kt-defect-name">Apek</span>
                    <span class="kt-defect-state">
                        @if ($isApek)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Berbau</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Segar</span>
                        @endif
                    </span>
                </div>

                <div class="kt-defect-item {{ $isBasah ? 'detected' : 'clean' }}">
                    <span class="kt-defect-name">Basah</span>
                    <span class="kt-defect-state">
                        @if ($isBasah)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Lembap</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Kering</span>
                        @endif
                    </span>
                </div>

                <div class="kt-defect-item {{ $isJamur ? 'detected' : 'clean' }}">
                    <span class="kt-defect-name">Jamur</span>
                    <span class="kt-defect-state">
                        @if ($isJamur)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Berjamur</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Aman</span>
                        @endif
                    </span>
                </div>

                <div class="kt-defect-item {{ $isSobek ? 'detected' : 'clean' }}">
                    <span class="kt-defect-name">Sobek / Penyok</span>
                    <span class="kt-defect-state">
                        @if ($isSobek)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Rusak</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Utuh</span>
                        @endif
                    </span>
                </div>

                <div class="kt-defect-item {{ $isBerminyak ? 'detected' : 'clean' }}">
                    <span class="kt-defect-name">Berminyak</span>
                    <span class="kt-defect-state">
                        @if ($isBerminyak)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Noda</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Bersih</span>
                        @endif
                    </span>
                </div>

                <div class="kt-defect-item {{ $isBerdebu ? 'detected' : 'clean' }}">
                    <span class="kt-defect-name">Berdebu</span>
                    <span class="kt-defect-state">
                        @if ($isBerdebu)
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Tebal</span>
                        @else
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Bersih</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- KARTU 3: PENGIRIMAN, VENDOR & LOGISTIK --}}
    <div class="kt-card">
        <div class="kt-card-header">
            <h2 class="kt-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                <span>Pengiriman, Vendor &amp; Mobil Box</span>
            </h2>
            <span class="kt-card-badge-right">Logistik</span>
        </div>

        <div class="kt-sub-detail-box">
            <div class="kt-grid-2">
                <div class="kt-cell">
                    <span class="kt-cell-label">Nama Bahan (Master)</span>
                    <span class="kt-cell-value highlight-accent">
                        {{ $firstDetail?->barang?->barang_nm ?: ($qc->nama_jenis ?: 'Karton Box Corrugated') }}
                    </span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">Spesifikasi Jenis Box</span>
                    <span class="kt-cell-value">
                        {{ $qc->nama_jenis ?: '-' }}
                    </span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">Mitra Vendor Supplier</span>
                    <span class="kt-cell-value">{{ $qc->supplier?->supplier_nm ?? '-' }}</span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">Negara Asal</span>
                    <span class="kt-cell-value">{{ $qc->negara_produsen ?: 'Indonesia' }}</span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">Sampel QC Diperiksa</span>
                    <span class="kt-cell-value font-mono highlight-accent">
                        {{ $qc->jumlah_sample_pcs ? number_format((int) $qc->jumlah_sample_pcs, 0) . ' Pcs' : '10 Pcs' }}
                    </span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">Gudang Tujuan</span>
                    <span class="kt-cell-value">{{ $qc->gudang?->gudang_nm ?: '-' }}</span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">Referensi PO</span>
                    <span class="kt-cell-value font-mono">
                        @if ($qc->po)
                            <span class="highlight-accent">{{ $qc->po->po_no }}</span>
                        @else
                            <span class="is-muted">Non-PO (Kiriman Langsung)</span>
                        @endif
                    </span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">No. Surat Jalan / DO</span>
                    <span class="kt-cell-value font-mono">{{ $qc->nomor_do ?: ($qc->surat_jalan_supplier ?: '-') }}</span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">Plat Truk / Box</span>
                    <span class="kt-cell-value font-mono">{{ $qc->plat_nomor_truk ?: '-' }}</span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">Nama Sopir</span>
                    <span class="kt-cell-value">{{ $qc->sopir_nama ?: '-' }}</span>
                </div>

                <div class="kt-cell">
                    <span class="kt-cell-label">Waktu Kedatangan</span>
                    <span class="kt-cell-value font-mono">{{ $qc->tgl_periksa ? $qc->tgl_periksa->format('d/m/Y H:i') : '-' }} WIB</span>
                </div>
            </div>
        </div>
    </div>

    {{-- KARTU 4: AUDIT HALAL & HIGIENE TRANSPORTASI (SJH) --}}
    <div class="kt-card">
        <div class="kt-card-header">
            <h2 class="kt-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <span>Standar Transportasi &amp; Jaminan Halal</span>
            </h2>
            <span class="kt-card-badge-right success">Sistem Jaminan Halal</span>
        </div>

        <div class="kt-halal-list">
            <div class="kt-halal-item">
                <div class="kt-halal-left">
                    <span class="kt-halal-title">1. Kebersihan Armada &amp; Kontainer Box</span>
                    <span class="kt-halal-sub">Bebas kotoran, najis, cairan kimia atau bau menyengat</span>
                </div>
                <span class="kt-halal-badge {{ $qc->bebas_cemaran_st ? 'pass' : 'fail' }}">
                    @if ($qc->bebas_cemaran_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Bebas Cemaran</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Ada Cemaran</span>
                    @endif
                </span>
            </div>

            <div class="kt-halal-item">
                <div class="kt-halal-left">
                    <span class="kt-halal-title">2. Pemisahan Logistik Barang Haram</span>
                    <span class="kt-halal-sub">Tidak diangkut bersamaan dengan komoditas non-halal</span>
                </div>
                <span class="kt-halal-badge {{ !$qc->angkut_barang_haram_st ? 'pass' : 'fail' }}">
                    @if (!$qc->angkut_barang_haram_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Bebas Barang Haram</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Tercampur Barang Haram</span>
                    @endif
                </span>
            </div>

            <div class="kt-halal-item">
                <div class="kt-halal-left">
                    <span class="kt-halal-title">3. Pendaftaran di LPPOM MUI / BPJPH</span>
                    <span class="kt-halal-sub">Terdaftar di daftar bahan approved list kemasan</span>
                </div>
                <span class="kt-halal-badge {{ $qc->terdaftar_lppom_st ? 'pass' : 'fail' }}">
                    @if ($qc->terdaftar_lppom_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Terdaftar</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Belum Terdaftar</span>
                    @endif
                </span>
            </div>

            <div class="kt-halal-item">
                <div class="kt-halal-left">
                    <span class="kt-halal-title">4. Kepemilikan Sertifikat Halal</span>
                    <span class="kt-halal-sub">Memiliki dokumen sertifikat halal produsen resmi</span>
                </div>
                <span class="kt-halal-badge {{ $qc->ada_sertifikat_halal_st ? 'pass' : 'fail' }}">
                    @if ($qc->ada_sertifikat_halal_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Ada Sertifikat</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Tidak Ada</span>
                    @endif
                </span>
            </div>

            <div class="kt-halal-item">
                <div class="kt-halal-left">
                    <span class="kt-halal-title">5. Masa Berlaku Sertifikat Halal</span>
                    <span class="kt-halal-sub">Status sertifikat halal aktif dan tidak kedaluwarsa</span>
                </div>
                <span class="kt-halal-badge {{ $qc->sertifikat_halal_berlaku_st ? 'pass' : 'fail' }}">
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
            <div class="kt-note-box">
                @if ($qc->komentar_transportasi) <div><strong>Catatan Transportasi:</strong> {{ $qc->komentar_transportasi }}</div> @endif
                @if ($qc->komentar_lppom) <div><strong>Catatan LPPOM:</strong> {{ $qc->komentar_lppom }}</div> @endif
                @if ($qc->komentar_sertifikat) <div><strong>Catatan Sertifikat:</strong> {{ $qc->komentar_sertifikat }}</div> @endif
                @if ($qc->komentar_berlaku) <div><strong>Catatan Validitas:</strong> {{ $qc->komentar_berlaku }}</div> @endif
            </div>
        @endif
    </div>

    {{-- KARTU 5: KEPUTUSAN & CATATAN QC --}}
    <div class="kt-card">
        <div class="kt-card-header">
            <h2 class="kt-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Keputusan &amp; Otorisasi QC Karton</span>
            </h2>
            <span class="kt-card-badge-right success">ACC Valid</span>
        </div>

        <div class="kt-decision-block">
            <div class="kt-cell-label">Status Keputusan Akhir:</div>
            <div class="kt-decision-val {{ $qc->status_qc !== 'DITOLAK_TOTAL' ? 'pass' : 'fail' }}">
                @if ($qc->status_qc !== 'DITOLAK_TOTAL')
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>DITERIMA (<span class="font-mono">{{ number_format($totalNetto, 0, ',', '.') }} {{ $satuanDtlLower }}</span> Lolos Gudang)</span>
                @else
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>DITOLAK TOTAL (TIDAK DIBONGKAR / CACAT KRITIS)</span>
                @endif
            </div>
        </div>

        @if ($catatanShow)
            <div class="kt-note-box mb-gap">
                <div class="kt-note-title">Catatan Pengujian Box:</div>
                <div>{{ $catatanShow }}</div>
            </div>
        @endif

        <div class="kt-sign-grid">
            <div class="kt-sign-box">
                <div class="kt-sign-role">1. Petugas QC Pemeriksa</div>
                <div class="kt-sign-name">{{ $qc->petugas_qc_nama ?: 'Petugas QC Lapangan' }}</div>
                <div class="kt-sign-badge">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Terverifikasi Lapangan</span>
                </div>
            </div>
            <div class="kt-sign-box">
                <div class="kt-sign-role">2. Supervisor Peninjau</div>
                <div class="kt-sign-name">{{ $qc->qc_supervisor_nama ?: '-' }}</div>
                <div class="kt-sign-badge">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Disetujui (ACC)</span>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- STICKY BOTTOM ACTION BAR --}}
<div class="kt-sticky-bottom">
    <div class="kt-sticky-bottom-inner">
        @if (Auth::user()?->canEditQcMobile() && !$isLocked)
            <a href="{{ route('qc.inbound.edit', [$qc->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="kt-dock-btn kt-dock-btn-primary">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>Edit Uji</span>
            </a>
        @else
            <button type="button" class="kt-dock-btn-locked" disabled>
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <span>Terkunci (GRN)</span>
            </button>
        @endif

        @if (Auth::user()?->canDeleteQcMobile() && !$isLocked)
            <button type="button" onclick="openDeleteQcModal('{{ $qc->qc_id }}', '{{ $qc->qc_no }}')" class="kt-dock-btn kt-dock-btn-danger" aria-label="Hapus Tiket QC">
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
    <script src="{{ asset('js/gudang/qc/karton/karton-detail.js') }}?v={{ filemtime(public_path('js/gudang/qc/karton/karton-detail.js')) }}"></script>
@endpush

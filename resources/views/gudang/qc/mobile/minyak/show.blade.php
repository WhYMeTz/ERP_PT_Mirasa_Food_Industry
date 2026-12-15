@extends('layouts.qc-mobile')

@section('title', 'Detail QC Minyak: ' . $qc->qc_no . ' - PT Mirasa')
@section('hide_bottom_nav', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/minyak/minyak-detail.css') }}?v={{ filemtime(public_path('css/gudang/qc/minyak/minyak-detail.css')) }}">
@endpush

@php
    $firstDetail = $qc->details->first();
    $totalGross = (float) $qc->details->sum('qty_timbang_gross');
    $totalReject = (float) $qc->details->sum('qty_reject');
    $totalNetto = (float) $qc->details->sum('qty_netto_lolos');
    $isLocked = !empty($qc->terima) && !Auth::user()?->isSuperAdmin();

    // Deteksi Satuan: Liter vs Kg
    $satuanRaw = $firstDetail?->barang?->satuanDasar?->satuan_nm
        ?: ($firstDetail?->barang?->satuanDasar?->satuan_cd
        ?: ($qc->po?->details?->firstWhere('barang_id', $firstDetail?->barang_id)?->barang?->satuanDasar?->satuan_nm
        ?: ($qc->po?->details?->first()?->barang?->satuanDasar?->satuan_nm ?? 'kg')));

    $isLiter = (stripos($satuanRaw, 'liter') !== false || stripos($satuanRaw, 'ltr') !== false || strtoupper(trim($satuanRaw)) === 'L');
    if (!$isLiter) {
        $namaItem = strtoupper(($firstDetail?->barang?->barang_nm ?? '') . ' ' . ($qc->nama_jenis ?? ''));
        if (str_contains($namaItem, 'KELAPA') && !str_contains($namaItem, 'SAWIT')) {
            $isLiter = true;
        }
    }
    $satuanDtl = $isLiter ? 'Liter' : 'kg';
    $satuanDtlLower = strtolower($satuanDtl);

    // Evaluasi Parameter FFA
    $ffaCoa = $firstDetail?->ffa_coa !== null ? (float) $firstDetail->ffa_coa : null;
    $ffaQc = $firstDetail?->ffa_qc !== null ? (float) $firstDetail->ffa_qc : null;
    $ffaPass = $ffaQc !== null ? ($ffaQc <= 0.20) : true;

    // Evaluasi Wadah & Higiene
    $tipeWadah = strtoupper($firstDetail?->tipe_wadah_minyak ?? 'TANGKI');
    $kondisiWadahOk = ($firstDetail?->kondisi_tangki_jerigen ?? 'OK') === 'OK';
    $rawMaterialOk = ($firstDetail?->status_raw_material ?? 'OK') === 'OK';
    $jernihOk = (bool) ($firstDetail?->minyak_jernih_st ?? true);
    $tangkiBersihOk = (bool) ($firstDetail?->tangki_bersih_st ?? true);

    $sjKg = (float) ($qc->jumlah_surat_jalan ?? $totalGross);
    $pabrikKg = (float) ($qc->jumlah_di_pabrik ?? $totalGross);
    $selisihTimbang = $pabrikKg - $sjKg;
@endphp

@section('content')
<div class="mk-detail-wrap">

    {{-- TOP APP BAR --}}
    <div class="mk-top-bar">
        <a href="{{ route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => 'MINYAK']) }}" class="mk-back-btn">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Riwayat Minyak</span>
        </a>

        <div class="mk-top-actions">
            @if (Auth::user()?->isSuperAdmin())
                <a href="{{ route('qc.inbound.index', ['view' => 'desktop']) }}" class="mk-back-btn" title="Ke Tabel Web QC">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>Web ERP</span>
                </a>
            @endif

            @if (Auth::user()?->canEditQcMobile() && !$isLocked)
                <a href="{{ route('qc.inbound.edit', [$qc->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="mk-action-btn-edit">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Uji</span>
                </a>
            @endif
        </div>
    </div>

    {{-- HERO CARD (SOLID WHITE + ROYAL BLUE ACCENT) --}}
    <div class="mk-hero">
        <div class="mk-hero-badges">
            <span class="mk-pill mk-pill-commodity">MINYAK</span>

            <span class="mk-pill mk-pill-wadah">
                {{ $tipeWadah === 'JERIGEN' ? 'WADAH JERIGEN' : 'TRUK TANGKI CURAH' }}
            </span>

            @if ($ffaQc !== null)
                <span class="mk-pill font-mono {{ $ffaPass ? 'mk-pill-ffa-pass' : 'mk-pill-ffa-fail' }}">
                    FFA {{ number_format($ffaQc, 2) }}%
                </span>
            @endif

            @if (!empty($qc->retur))
                <span class="mk-pill" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">Pengganti Retur: {{ $qc->retur->retur_no }}</span>
            @endif
        </div>

        <div class="mk-hero-title-row">
            <div class="mk-hero-title-col">
                <h1 class="mk-hero-ticket-no font-mono">#{{ $qc->qc_no }}</h1>
                <div class="mk-hero-sub-tickets">
                    <span>{{ $firstDetail?->barang?->barang_nm ?: ($qc->nama_jenis ?: 'Minyak Goreng') }}</span>
                    @if (!empty($qc->batch_no))
                        <span>&bull;</span>
                        <span>Batch: <strong class="font-mono">{{ $qc->batch_no }}</strong></span>
                    @endif
                </div>
            </div>

            @if ($qc->status_qc === 'SIAP_GUDANG')
                <span class="mk-hero-status siap">Siap Gudang</span>
            @elseif ($qc->status_qc === 'DITERIMA_PARSIAL' || ($qc->status_qc === 'DITERIMA_GUDANG' && $totalReject > 0))
                <span class="mk-hero-status parsial">Masuk Parsial</span>
            @elseif ($qc->status_qc === 'DITERIMA_GUDANG')
                <span class="mk-hero-status diterima">Masuk Penuh</span>
            @elseif ($qc->status_qc === 'DITOLAK_TOTAL')
                <span class="mk-hero-status tolak">Ditolak</span>
            @else
                <span class="mk-hero-status siap">{{ $qc->status_qc }}</span>
            @endif
        </div>

        <div class="mk-hero-meta-grid">
            <div class="mk-hero-meta-item">
                <svg class="mk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <div class="mk-hero-meta-content">
                    <span class="mk-hero-meta-label">Supplier</span>
                    <span class="mk-hero-meta-value">{{ $qc->supplier?->supplier_nm ?? '-' }}</span>
                </div>
            </div>

            <div class="mk-hero-meta-item">
                <svg class="mk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <div class="mk-hero-meta-content">
                    <span class="mk-hero-meta-label">Referensi PO</span>
                    <span class="mk-hero-meta-value font-mono">{{ $qc->po ? $qc->po->po_no : 'Non-PO' }}</span>
                </div>
            </div>

            <div class="mk-hero-meta-item">
                <svg class="mk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                <div class="mk-hero-meta-content">
                    <span class="mk-hero-meta-label">Plat Truk</span>
                    <span class="mk-hero-meta-value font-mono">{{ $qc->plat_nomor_truk ?: '-' }}</span>
                </div>
            </div>

            <div class="mk-hero-meta-item">
                <svg class="mk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <div class="mk-hero-meta-content">
                    <span class="mk-hero-meta-label">Sopir</span>
                    <span class="mk-hero-meta-value">{{ $qc->sopir_nama ?: '-' }}</span>
                </div>
            </div>

            <div class="mk-hero-meta-item">
                <svg class="mk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <div class="mk-hero-meta-content">
                    <span class="mk-hero-meta-label">Waktu Periksa</span>
                    <span class="mk-hero-meta-value font-mono">{{ $qc->tgl_periksa ? $qc->tgl_periksa->format('d/m/Y H:i') : '-' }} WIB</span>
                </div>
            </div>

            <div class="mk-hero-meta-item">
                <svg class="mk-hero-meta-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <div class="mk-hero-meta-content">
                    <span class="mk-hero-meta-label">Petugas QC</span>
                    <span class="mk-hero-meta-value">{{ $qc->petugas_qc_nama ?: '-' }}</span>
                </div>
            </div>
        </div>

        {{-- STATUS INTEGRASI GUDANG (GRN) --}}
        @if ($qc->terima)
            <div class="mk-grn-banner">
                <div class="mk-grn-banner-left">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Terintegrasi Gudang &bull; GRN: <strong class="font-mono">#{{ $qc->terima->terima_no }}</strong> ({{ $qc->gudang?->gudang_nm ?: 'Gudang' }})</span>
                </div>
                <span class="mk-grn-date font-mono">{{ $qc->terima->terima_tgl ? \Carbon\Carbon::parse($qc->terima->terima_tgl)->format('d/m/Y') : '' }}</span>
            </div>
        @endif
    </div>

    {{-- KARTU 1: HASIL TIMBANGAN & KUANTITAS --}}
    <div class="mk-card">
        <div class="mk-card-header">
            <h2 class="mk-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                <span>Hasil Timbangan &amp; Kuantitas</span>
            </h2>
            <span class="mk-card-badge-right">Satuan: {{ $satuanDtl }}</span>
        </div>

        <div class="mk-rekap-tag-row">
            <div class="mk-rekap-tag-group">
                <div class="mk-rekap-tag-item">
                    <span class="mk-rekap-tag-label">Surat Jalan:</span>
                    <span class="mk-rekap-tag-val font-mono">{{ number_format($sjKg, 0, ',', '.') }} {{ $satuanDtlLower }}</span>
                </div>
                <div class="mk-rekap-tag-item">
                    <span class="mk-rekap-tag-label">Timbang Pabrik:</span>
                    <span class="mk-rekap-tag-val font-mono">{{ number_format($pabrikKg, 0, ',', '.') }} {{ $satuanDtlLower }}</span>
                </div>
            </div>

            @if ($selisihTimbang != 0)
                <span class="mk-diff-pill font-mono {{ $selisihTimbang < 0 ? 'minus' : 'plus' }}">
                    Selisih: {{ $selisihTimbang > 0 ? '+' : '' }}{{ number_format($selisihTimbang, 0, ',', '.') }} {{ $satuanDtlLower }}
                </span>
            @else
                <span class="mk-diff-pill match">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Timbangan Sesuai</span>
                </span>
            @endif
        </div>

        <div class="mk-metrics-row">
            <div class="mk-metric-card">
                <div class="mk-metric-title">Gross (Bruto)</div>
                <div class="mk-metric-val font-mono">{{ number_format($totalGross, 0, ',', '.') }}</div>
                <div class="mk-metric-sub">{{ $satuanDtlLower }} timbang pabrik</div>
            </div>

            <div class="mk-metric-card">
                <div class="mk-metric-title">Reject (Afkir)</div>
                <div class="mk-metric-val font-mono is-danger">{{ number_format($totalReject, 0, ',', '.') }}</div>
                <div class="mk-metric-sub">{{ $satuanDtlLower }} ditolak</div>
            </div>

            <div class="mk-metric-card netto-hero">
                <div class="mk-metric-title">Netto Lolos</div>
                <div class="mk-metric-val font-mono">{{ number_format($totalNetto, 0, ',', '.') }}</div>
                <div class="mk-metric-sub">{{ $satuanDtlLower }} masuk gudang</div>
            </div>
        </div>
    </div>

    {{-- KARTU 2: UJI KIMIA LABORATORIUM (FFA - FREE FATTY ACID) --}}
    <div class="mk-card">
        <div class="mk-card-header">
            <h2 class="mk-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                <span>Uji Laboratorium &bull; Parameter FFA</span>
            </h2>
            <span class="mk-card-badge-right info">Titik Kritis Mutu</span>
        </div>

        <div class="mk-sub-detail-box">
            <div class="mk-sub-detail-header">
                <span class="mk-sub-detail-title">Asam Lemak Bebas (Free Fatty Acid)</span>
                <span class="mk-standard-badge font-mono">Std Maks: &le; 0,200%</span>
            </div>

            <div class="mk-ffa-grid">
                <div class="mk-ffa-card">
                    <div class="mk-ffa-label">FFA di COA Supplier</div>
                    <div class="mk-ffa-value font-mono">
                        {{ $ffaCoa !== null ? str_replace('.', ',', (string) (float) round($ffaCoa, 4)) . '%' : '-' }}
                    </div>
                </div>

                <div class="mk-ffa-card {{ $ffaPass ? 'is-pass' : 'is-fail' }}">
                    <div class="mk-ffa-label accent">FFA Uji QC Mirasa</div>
                    <div class="mk-ffa-value font-mono {{ $ffaPass ? 'pass' : 'fail' }}">
                        {{ $ffaQc !== null ? str_replace('.', ',', (string) (float) round($ffaQc, 4)) . '%' : '-' }}
                    </div>
                </div>
            </div>

            <div class="mk-status-banner {{ $ffaPass ? 'pass' : 'fail' }}">
                <div class="mk-status-banner-left">
                    @if ($ffaPass)
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Lolos Standar Mutu Kimia (FFA &le; 0,20%) &bull; Layak Produksi</span>
                    @else
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Melebihi Batas Standar (FFA &gt; 0,20%) &bull; Waspada Bau Tengik / Mutu Menurun</span>
                    @endif
                </div>
                <span class="mk-status-banner-pill">{{ $ffaPass ? 'Lolos' : 'Perhatian' }}</span>
            </div>
        </div>
    </div>

    {{-- KARTU 3: KONDISI WADAH, KEJERNIHAN & SANITASI TANGKI --}}
    <div class="mk-card">
        <div class="mk-card-header">
            <h2 class="mk-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                <span>Kondisi Wadah &amp; Pemeriksaan Fisik</span>
            </h2>
            <span class="mk-card-badge-right">Sanitasi</span>
        </div>

        <div class="mk-hygiene-grid">
            <div class="mk-hygiene-card {{ $kondisiWadahOk ? 'pass' : 'fail' }}">
                <div class="mk-hygiene-icon-wrap">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <div class="mk-hygiene-body">
                    <div class="mk-hygiene-title">Kondisi Wadah ({{ $tipeWadah }})</div>
                    <div class="mk-hygiene-val {{ $kondisiWadahOk ? 'pass' : 'fail' }}">
                        @if ($kondisiWadahOk)
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>OK (Standar)</span>
                        @else
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Tidak Standar</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mk-hygiene-card {{ $rawMaterialOk ? 'pass' : 'fail' }}">
                <div class="mk-hygiene-icon-wrap">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="mk-hygiene-body">
                    <div class="mk-hygiene-title">Status Raw Material</div>
                    <div class="mk-hygiene-val {{ $rawMaterialOk ? 'pass' : 'fail' }}">
                        @if ($rawMaterialOk)
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>OK (Sesuai)</span>
                        @else
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Menyimpang</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mk-hygiene-card {{ $jernihOk ? 'pass' : 'fail' }}">
                <div class="mk-hygiene-icon-wrap">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707"/></svg>
                </div>
                <div class="mk-hygiene-body">
                    <div class="mk-hygiene-title">Kejernihan Minyak</div>
                    <div class="mk-hygiene-val {{ $jernihOk ? 'pass' : 'fail' }}">
                        @if ($jernihOk)
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Jernih / Bebas Endapan</span>
                        @else
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Keruh / Ada Endapan</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mk-hygiene-card {{ $tangkiBersihOk ? 'pass' : 'fail' }}">
                <div class="mk-hygiene-icon-wrap">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                </div>
                <div class="mk-hygiene-body">
                    <div class="mk-hygiene-title">Bagian Dalam Tangki</div>
                    <div class="mk-hygiene-val {{ $tangkiBersihOk ? 'pass' : 'fail' }}">
                        @if ($tangkiBersihOk)
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Bersih &amp; Saniter</span>
                        @else
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            <span>Kotor / Ada Residu</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- KARTU 4: INFO PENGIRIMAN, VENDOR & ARMADA --}}
    <div class="mk-card">
        <div class="mk-card-header">
            <h2 class="mk-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                <span>Pengiriman, Vendor &amp; Armada</span>
            </h2>
            <span class="mk-card-badge-right">Logistik</span>
        </div>

        <div class="mk-sub-detail-box">
            <div class="mk-grid-2">
                <div class="mk-cell">
                    <span class="mk-cell-label">Nama Bahan (Master)</span>
                    <span class="mk-cell-value">
                        {{ $firstDetail?->barang?->barang_nm ?: ($qc->nama_jenis ?: 'Minyak Goreng') }}
                    </span>
                </div>

                <div class="mk-cell">
                    <span class="mk-cell-label">Spesifikasi Fraksi / Jenis</span>
                    <span class="mk-cell-value">
                        {{ $qc->nama_jenis ?: '-' }}
                    </span>
                </div>

                <div class="mk-cell">
                    <span class="mk-cell-label">Mitra Vendor / Supplier</span>
                    <span class="mk-cell-value">{{ $qc->supplier?->supplier_nm ?? '-' }}</span>
                </div>

                <div class="mk-cell">
                    <span class="mk-cell-label">Negara Asal</span>
                    <span class="mk-cell-value">{{ $qc->negara_produsen ?: 'Indonesia' }}</span>
                </div>

                <div class="mk-cell">
                    <span class="mk-cell-label">Sampel QC Diambil</span>
                    <span class="mk-cell-value font-mono highlight-accent">
                        {{ $qc->jumlah_sample_gr ? number_format((float) $qc->jumlah_sample_gr, 0, ',', '.') . ' gr' : ($qc->jumlah_sample_kg ? number_format((float) $qc->jumlah_sample_kg, 1) . ' kg' : '500 gr') }}
                    </span>
                </div>

                <div class="mk-cell">
                    <span class="mk-cell-label">Gudang Tujuan</span>
                    <span class="mk-cell-value">{{ $qc->gudang?->gudang_nm ?: '-' }}</span>
                </div>

                <div class="mk-cell">
                    <span class="mk-cell-label">Referensi PO</span>
                    <span class="mk-cell-value font-mono">
                        @if ($qc->po)
                            <span class="highlight-accent">{{ $qc->po->po_no }}</span>
                        @else
                            <span style="color: #64748b;">Non-PO (Kiriman Langsung)</span>
                        @endif
                    </span>
                </div>

                <div class="mk-cell">
                    <span class="mk-cell-label">No. Surat Jalan / DO</span>
                    <span class="mk-cell-value font-mono">{{ $qc->nomor_do ?: ($qc->surat_jalan_supplier ?: '-') }}</span>
                </div>

                <div class="mk-cell">
                    <span class="mk-cell-label">Plat Truk / Tangki</span>
                    <span class="mk-cell-value font-mono">{{ $qc->plat_nomor_truk ?: '-' }}</span>
                </div>

                <div class="mk-cell">
                    <span class="mk-cell-label">Nama Sopir</span>
                    <span class="mk-cell-value">{{ $qc->sopir_nama ?: '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- KARTU 5: AUDIT HALAL & HIGIENE TRANSPORTASI (SJH) --}}
    <div class="mk-card">
        <div class="mk-card-header">
            <h2 class="mk-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <span>Audit Halal &amp; Higiene Transportasi</span>
            </h2>
            <span class="mk-card-badge-right success">Sistem Jaminan Halal</span>
        </div>

        <div class="mk-halal-list">
            <div class="mk-halal-item">
                <div class="mk-halal-left">
                    <span class="mk-halal-title">1. Kebersihan Armada &amp; Kontainer</span>
                    <span class="mk-halal-sub">Bebas dari najis, kotoran, atau bau asing</span>
                </div>
                <span class="mk-halal-badge {{ $qc->bebas_cemaran_st ? 'pass' : 'fail' }}">
                    @if ($qc->bebas_cemaran_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Bebas Cemaran</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Ada Cemaran</span>
                    @endif
                </span>
            </div>

            <div class="mk-halal-item">
                <div class="mk-halal-left">
                    <span class="mk-halal-title">2. Pemisahan Logistik Barang Haram</span>
                    <span class="mk-halal-sub">Tidak diangkut bersamaan dengan komoditas haram</span>
                </div>
                <span class="mk-halal-badge {{ !$qc->angkut_barang_haram_st ? 'pass' : 'fail' }}">
                    @if (!$qc->angkut_barang_haram_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Bebas Barang Haram</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Tercampur Barang Haram</span>
                    @endif
                </span>
            </div>

            <div class="mk-halal-item">
                <div class="mk-halal-left">
                    <span class="mk-halal-title">3. Pendaftaran di LPPOM MUI / BPJPH</span>
                    <span class="mk-halal-sub">Terdaftar di daftar bahan approved list</span>
                </div>
                <span class="mk-halal-badge {{ $qc->terdaftar_lppom_st ? 'pass' : 'fail' }}">
                    @if ($qc->terdaftar_lppom_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Terdaftar</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Belum Terdaftar</span>
                    @endif
                </span>
            </div>

            <div class="mk-halal-item">
                <div class="mk-halal-left">
                    <span class="mk-halal-title">4. Kepemilikan Sertifikat Halal</span>
                    <span class="mk-halal-sub">Memiliki dokumen sertifikat halal produsen resmi</span>
                </div>
                <span class="mk-halal-badge {{ $qc->ada_sertifikat_halal_st ? 'pass' : 'fail' }}">
                    @if ($qc->ada_sertifikat_halal_st)
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Ada Sertifikat</span>
                    @else
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Tidak Ada</span>
                    @endif
                </span>
            </div>

            <div class="mk-halal-item">
                <div class="mk-halal-left">
                    <span class="mk-halal-title">5. Masa Berlaku Sertifikat Halal</span>
                    <span class="mk-halal-sub">Sertifikat halal masih aktif dan berlaku</span>
                </div>
                <span class="mk-halal-badge {{ $qc->sertifikat_halal_berlaku_st ? 'pass' : 'fail' }}">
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
            <div class="mk-note-box">
                @if ($qc->komentar_transportasi) <div><strong>Catatan Transportasi:</strong> {{ $qc->komentar_transportasi }}</div> @endif
                @if ($qc->komentar_lppom) <div><strong>Catatan LPPOM:</strong> {{ $qc->komentar_lppom }}</div> @endif
                @if ($qc->komentar_sertifikat) <div><strong>Catatan Sertifikat:</strong> {{ $qc->komentar_sertifikat }}</div> @endif
                @if ($qc->komentar_berlaku) <div><strong>Catatan Validitas:</strong> {{ $qc->komentar_berlaku }}</div> @endif
            </div>
        @endif
    </div>

    {{-- KARTU 6: KEPUTUSAN, CATATAN & TANDA TANGAN --}}
    <div class="mk-card">
        <div class="mk-card-header">
            <h2 class="mk-card-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Keputusan &amp; Catatan QC Minyak</span>
            </h2>
            <span class="mk-card-badge-right success">ACC Valid</span>
        </div>

        <div style="margin-bottom: 0.75rem;">
            <div class="mk-cell-label">Status Keputusan Akhir:</div>
            <div class="mk-decision-val {{ $qc->status_qc !== 'DITOLAK_TOTAL' ? 'pass' : 'fail' }}">
                @if ($qc->status_qc !== 'DITOLAK_TOTAL')
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>DITERIMA (<span class="font-mono">{{ number_format($totalNetto, 0, ',', '.') }} {{ $satuanDtlLower }}</span> Lolos)</span>
                @else
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>DITOLAK TOTAL (TIDAK DIBONGKAR)</span>
                @endif
            </div>
        </div>

        @if ($firstDetail?->catatan_dtl ?: $qc->catatan_umum)
            <div class="mk-note-box" style="margin-bottom: 0.75rem;">
                {{ $firstDetail?->catatan_dtl ?: $qc->catatan_umum }}
            </div>
        @endif

        <div class="mk-sign-grid">
            <div class="mk-sign-box">
                <div class="mk-sign-role">1. Petugas QC Pemeriksa</div>
                <div class="mk-sign-name">{{ $qc->petugas_qc_nama ?: '-' }}</div>
                <div class="mk-sign-badge">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Terverifikasi Lapangan</span>
                </div>
            </div>
            <div class="mk-sign-box">
                <div class="mk-sign-role">2. QC Supervisor</div>
                <div class="mk-sign-name">{{ $qc->qc_supervisor_nama ?: 'Supervisor QC' }}</div>
                <div class="mk-sign-badge">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Disetujui (ACC)</span>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- STICKY BOTTOM ACTION BAR --}}
<div class="mk-sticky-bottom">
    <div class="mk-sticky-bottom-inner">
        @if (Auth::user()?->canEditQcMobile() && !$isLocked)
            <a href="{{ route('qc.inbound.edit', [$qc->qc_id, 'view' => 'mobile', 'ref' => 'detail']) }}" class="mk-dock-btn mk-dock-btn-primary">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>Edit Uji</span>
            </a>
        @else
            <button type="button" class="mk-dock-btn-locked" disabled>
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <span>Terkunci (GRN)</span>
            </button>
        @endif

        @if (Auth::user()?->canDeleteQcMobile() && !$isLocked)
            <button type="button" onclick="openDeleteQcModal('{{ $qc->qc_id }}', '{{ $qc->qc_no }}')" class="mk-dock-btn mk-dock-btn-danger" aria-label="Hapus Tiket QC">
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
    <script src="{{ asset('js/gudang/qc/minyak/minyak-detail.js') }}?v={{ filemtime(public_path('js/gudang/qc/minyak/minyak-detail.js')) }}"></script>
@endpush

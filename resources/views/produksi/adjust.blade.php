@extends('layouts.app')

@section('title', 'Adjustment HPP - ' . $produksi->produksi_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-show.css') }}?v={{ filemtime(public_path('css/produksi/produksi-show.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-adjust.css') }}?v={{ filemtime(public_path('css/produksi/produksi-adjust.css')) }}">
@endpush

@section('content')
@php
    $isIfm = str_contains(strtoupper($produksi->lini_produksi ?? ''), 'IFM') || str_contains(strtoupper($produksi->lini_produksi ?? ''), 'IFL');

    // Fallback kuantitas & satuan fisik dari detail BPPB (100% seragam dengan Lembar HPP Produksi)
    $resolvedSingkongQty = (float) ($produksi->singkong_qty ?? 0);
    $resolvedMinyakQty = (float) (($produksi->minyak_sawit_qty ?? 0) + ($produksi->minyak_kelapa_qty ?? 0));
    $resolvedMinyakUnit = 'Kg';
    $resolvedBumbuQty = (float) ($produksi->bumbu_qty ?? 0);
    $resolvedPlastikHdQty = (float) ($produksi->plastik_hd_qty ?? 0);
    $resolvedPlastikHdUnit = 'Kg';
    $resolvedLakbanBesarQty = (float) ($produksi->lakban_besar_qty ?? 0);
    $resolvedLakbanKecilQty = (float) ($produksi->lakban_kecil_qty ?? 0);
    $resolvedTaliRafiaQty = (float) ($produksi->tali_rafia_qty ?? 0);

    if ($produksi->pemakaianBahan && $produksi->pemakaianBahan->details) {
        $bppbMinyak = 0;
        $bppbBumbu = 0;
        $bppbPlastik = 0;
        $bppbLakbanBesar = 0;
        $bppbLakbanKecil = 0;
        $bppbRafia = 0;

        foreach ($produksi->pemakaianBahan->details as $pDtl) {
            $pNmUp = strtoupper((string) ($pDtl->barang?->barang_nm ?? ''));
            $pQtyVal = (float) ($pDtl->qty_keluar ?? 0);
            $pSatCd = (string) ($pDtl->barang?->satuan?->satuan_cd ?? $pDtl->barang?->satuanDasar?->satuan_cd ?? $pDtl->satuan_cd ?? '');
            $pSatLabel = $pSatCd !== '' ? ucfirst(strtolower($pSatCd)) : '';

            if (str_contains($pNmUp, 'MINYAK')) {
                $bppbMinyak += $pQtyVal;
                if ($pSatLabel !== '') $resolvedMinyakUnit = $pSatLabel;
            } elseif (str_contains($pNmUp, 'PLASTIK')) {
                $bppbPlastik += $pQtyVal;
                if ($pSatLabel !== '') $resolvedPlastikHdUnit = $pSatLabel;
            } elseif (str_contains($pNmUp, 'BUMBU') || str_contains($pNmUp, 'PERENYAH') || str_contains($pNmUp, 'GARAM') || str_contains($pNmUp, 'MSG')) {
                $bppbBumbu += $pQtyVal;
            } elseif (str_contains($pNmUp, 'LAKBAN') && str_contains($pNmUp, 'KECIL')) {
                $bppbLakbanKecil += $pQtyVal;
            } elseif (str_contains($pNmUp, 'LAKBAN')) {
                $bppbLakbanBesar += $pQtyVal;
            } elseif (str_contains($pNmUp, 'RAFIA')) {
                $bppbRafia += $pQtyVal;
            }
        }

        if ($resolvedMinyakQty <= 0 && $bppbMinyak > 0) $resolvedMinyakQty = $bppbMinyak;
        if ($resolvedBumbuQty <= 0 && $bppbBumbu > 0) $resolvedBumbuQty = $bppbBumbu;
        if ($resolvedPlastikHdQty <= 0 && $bppbPlastik > 0) $resolvedPlastikHdQty = $bppbPlastik;
        if ($resolvedLakbanBesarQty <= 0 && $bppbLakbanBesar > 0) $resolvedLakbanBesarQty = $bppbLakbanBesar;
        if ($resolvedLakbanKecilQty <= 0 && $bppbLakbanKecil > 0) $resolvedLakbanKecilQty = $bppbLakbanKecil;
        if ($resolvedTaliRafiaQty <= 0 && $bppbRafia > 0) $resolvedTaliRafiaQty = $bppbRafia;
    }

    $minyakQtyAwal = $resolvedMinyakQty;

    // 100% dinamis dari data aktual dokumen produksi (tanpa harga fallback hardcode)
    $unitPrices = [
        'singkong_qty' => $resolvedSingkongQty > 0 ? round((float) $produksi->singkong_nilai / $resolvedSingkongQty, 2) : 0,
        'minyak_qty' => $minyakQtyAwal > 0 ? round((float) $produksi->minyak_nilai / $minyakQtyAwal, 2) : 0,
        'bumbu_qty' => $resolvedBumbuQty > 0 ? round((float) $produksi->bumbu_nilai / $resolvedBumbuQty, 2) : 0,
        'karton_baru_qty' => (float) $produksi->karton_baru_qty > 0 ? round((float) $produksi->karton_baru_nilai / (float) $produksi->karton_baru_qty, 2) : 0,
        'karton_bekas_qty' => (float) $produksi->karton_bekas_qty > 0 ? round((float) $produksi->karton_bekas_nilai / (float) $produksi->karton_bekas_qty, 2) : 0,
        'plastik_hd_qty' => $resolvedPlastikHdQty > 0 ? round((float) $produksi->plastik_hd_nilai / $resolvedPlastikHdQty, 2) : 0,
        'lakban_besar_qty' => $resolvedLakbanBesarQty > 0 ? round((float) $produksi->lakban_besar_nilai / $resolvedLakbanBesarQty, 2) : 0,
        'lakban_kecil_qty' => $resolvedLakbanKecilQty > 0 ? round((float) $produksi->lakban_kecil_nilai / $resolvedLakbanKecilQty, 2) : 0,
        'tali_rafia_qty' => $resolvedTaliRafiaQty > 0 ? round((float) $produksi->tali_rafia_nilai / $resolvedTaliRafiaQty, 2) : 0,
        'tk_jumlah_org' => (int) $produksi->tk_jumlah_org > 0 ? round((float) $produksi->tk_total_nilai / (int) $produksi->tk_jumlah_org, 2) : 0,
        'cng_mmbtu' => (float) $produksi->cng_mmbtu > 0 ? round((float) $produksi->cng_nilai / (float) $produksi->cng_mmbtu, 2) : 0,
        'sarung_tangan_plastik_qty' => (float) $produksi->sarung_tangan_plastik_qty > 0 ? round((float) $produksi->sarung_tangan_plastik_nilai / (float) $produksi->sarung_tangan_plastik_qty, 2) : 0,
        'sarung_tangan_kain_qty' => (float) $produksi->sarung_tangan_kain_qty > 0 ? round((float) $produksi->sarung_tangan_kain_nilai / (float) $produksi->sarung_tangan_kain_qty, 2) : 0,
    ];

    // Lookup SSOT Master Barang untuk label SKU Kemasan Sirkular (nol hardcode)
    $mstKartonBaru = \App\Models\MasterData\MstBarang::findBySirkularRole('KARTON_BARU');
    $mstKartonBekas = \App\Models\MasterData\MstBarang::findBySirkularRole('KARTON_BEKAS');
    $mstKartonRusak = \App\Models\MasterData\MstBarang::findBySirkularRole('KARTON_RUSAK');

    // Komponen aktual yang terpakai di Lembar HPP dokumen ini
    $hasSingkong = ((float) ($produksi->singkong_qty ?? 0) > 0) || ((float) ($produksi->singkong_nilai ?? 0) > 0);
    $hasMinyak = ($minyakQtyAwal > 0) || ((float) ($produksi->minyak_nilai ?? 0) > 0);
    $hasBumbu = ((float) ($produksi->bumbu_qty ?? 0) > 0) || ((float) ($produksi->bumbu_nilai ?? 0) > 0);
    $hasKartonBaru = ((float) ($produksi->karton_baru_qty ?? 0) > 0) || ((float) ($produksi->karton_baru_nilai ?? 0) > 0);
    $hasKartonBekas = ((float) ($produksi->karton_bekas_qty ?? 0) > 0) || ((float) ($produksi->karton_bekas_nilai ?? 0) > 0);
    $hasPlastikHd = ((float) ($produksi->plastik_hd_qty ?? 0) > 0) || ((float) ($produksi->plastik_hd_nilai ?? 0) > 0);
    $hasLakbanBesar = ((float) ($produksi->lakban_besar_qty ?? 0) > 0) || ((float) ($produksi->lakban_besar_nilai ?? 0) > 0);
    $hasLakbanKecil = ((float) ($produksi->lakban_kecil_qty ?? 0) > 0) || ((float) ($produksi->lakban_kecil_nilai ?? 0) > 0);
    $hasTaliRafia = ((float) ($produksi->tali_rafia_qty ?? 0) > 0) || ((float) ($produksi->tali_rafia_nilai ?? 0) > 0);

    $activeBblCount = ($hasSingkong ? 1 : 0) + ($hasMinyak ? 1 : 0) + ($hasBumbu ? 1 : 0);
    $activeKmsCount = ($hasKartonBaru ? 1 : 0) + ($hasKartonBekas ? 1 : 0) + ($hasPlastikHd ? 1 : 0) + ($hasLakbanBesar ? 1 : 0) + ($hasLakbanKecil ? 1 : 0) + ($hasTaliRafia ? 1 : 0);
    $activeEngCount = 1;
    $activeTotalCount = $activeBblCount + $activeKmsCount + $activeEngCount;
    $hiddenZeroCount = (3 - $activeBblCount) + (6 - $activeKmsCount);

    $totalFohAwal = (float) (
        ($produksi->pemeliharaan_mesin_nilai ?? 0) +
        ($produksi->qc_pengawasan_nilai ?? 0) +
        ($produksi->penyusutan_mesin_nilai ?? 0) +
        ($produksi->sarung_tangan_plastik_nilai ?? 0) +
        ($produksi->sarung_tangan_kain_nilai ?? 0) +
        ($produksi->fotocopy_nilai ?? 0) +
        ($produksi->limbah_padat_nilai ?? 0) +
        ($produksi->limbah_kimia_nilai ?? 0) +
        ($produksi->listrik_air_telp_nilai ?? 0)
    );
@endphp
<div class="adjust-container">
    {{-- 1. BREADCRUMB & TOP HEADER (STANDAR HALAMAN DETAIL ERP) --}}
    <nav class="prd-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('produksi.rekap') }}">Rekap HPP Produksi</a>
        <span class="prd-breadcrumb-sep">/</span>
        <a href="{{ route('produksi.hpp.show', $produksi->produksi_id) }}">{{ $produksi->produksi_no }}</a>
        <span class="prd-breadcrumb-sep">/</span>
        <span class="prd-breadcrumb-current">Adjustment HPP</span>
    </nav>

    <div class="prd-header-bar">
        <div>
            <div class="prd-header-title">
                <a href="{{ route('produksi.rekap') }}"
                   class="prd-back-link"
                   aria-label="Kembali ke Rekap HPP Produksi"
                   title="Kembali ke Rekap HPP Produksi">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>Adjustment HPP</h1>
                <div class="prd-header-pills">
                    <span class="prd-pill prd-pill-neutral" style="font-family: monospace;">{{ $produksi->produksi_no }}</span>
                    <span class="prd-pill prd-pill-neutral">v{{ $produksi->version_no ?? 1 }}</span>
                </div>
            </div>
        </div>
        <div class="adjust-header-actions">
            <button type="button" onclick="resetAllAdjFields()" class="prd-btn-outline" title="Reset seluruh 11 nilai input ke kondisi awal dokumen">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset Nilai ke Awal</span>
            </button>
        </div>
    </div>

    {{-- 1B. SWITCHER RINGKAS SHIFT / LINI (Hanya tampil jika di tanggal & entitas yang sama ada >1 dokumen) --}}
    @if(isset($sameDateProductions) && $sameDateProductions->count() > 1)
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.65rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.65rem 1rem; margin-bottom: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.75rem; font-weight: 700; color: #475569;">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                <span>Shift / Lini Lain ({{ \Carbon\Carbon::parse($produksi->produksi_tgl)->format('d/m/Y') }}):</span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                @foreach($sameDateProductions as $pItem)
                    @php
                        $isActiveAdj = (int) $pItem->produksi_id === (int) $produksi->produksi_id;
                        $rawU = strtoupper($pItem->lini_produksi ?? '');
                        $isIfmItem = str_contains($rawU, 'IFM') || str_contains($rawU, 'IFL') || str_contains($rawU, 'INDOFOOD');
                        $pillLabel = ($isIfmItem ? 'Lini IFM' : 'Lini Manual') . ' • Shift ' . strtoupper($pItem->shift_cd ?: 'A');
                    @endphp
                    @if($isActiveAdj)
                        <span style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.7rem; border-radius: 6px; background: #0f172a; color: #ffffff; font-size: 0.75rem; font-weight: 700; border: 1px solid #0f172a;">
                            <span>{{ $pillLabel }}</span>
                            <span style="font-family: ui-monospace, monospace; font-size: 0.68rem; color: #cbd5e1;">#{{ $pItem->produksi_no }}</span>
                        </span>
                    @else
                        <a href="{{ route('produksi.adjust', $pItem->produksi_id) }}"
                           style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.7rem; border-radius: 6px; background: #f8fafc; color: #334155; font-size: 0.75rem; font-weight: 600; border: 1px solid #cbd5e1; text-decoration: none; transition: all 0.15s;"
                           onmouseover="this.style.background='#f1f5f9'; this.style.borderColor='#94a3b8';"
                           onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#cbd5e1';"
                           title="Beralih ke Adjustment {{ $pItem->produksi_no }}">
                            <span>{{ $pillLabel }}</span>
                            <span style="font-family: ui-monospace, monospace; font-size: 0.68rem; color: #64748b;">#{{ $pItem->produksi_no }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- 2. NOTIFIKASI ERROR / SUKSES --}}
    @if(session('error'))
        <div class="alert alert-danger" style="margin-bottom: 1.25rem;">
            <strong>Gagal:</strong> {{ session('error') }}
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success" style="margin-bottom: 1.25rem;">
            {{ session('success') }}
        </div>
    @endif

    {{-- 3. PARAMETER DOKUMEN PRODUKSI (KARTU PUTIH STANDAR ERP MIRASA) --}}
    <div class="card-enterprise">
        <div class="card-enterprise-header">
            <div class="card-enterprise-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #0f172a;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Parameter Dokumen Produksi</span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                @if ($produksi->shift_cd)
                    <span class="badge-shift-pill {{ $produksi->shift_cd === 'A' ? 'badge-shift-a' : 'badge-shift-b' }}">
                        Shift {{ $produksi->shift_cd }}
                    </span>
                @endif
            </div>
        </div>
        <div style="padding: 1rem 1.25rem;">
            <div class="adjust-param-grid">
                <div class="adjust-param-item">
                    <span class="param-label">Nomor Produksi</span>
                    <span class="param-value font-mono">{{ $produksi->produksi_no }}</span>
                </div>
                <div class="adjust-param-item">
                    <span class="param-label">Tanggal Produksi</span>
                    <span class="param-value">{{ \Carbon\Carbon::parse($produksi->produksi_tgl)->locale('id')->isoFormat('dddd, D MMMM Y') }}</span>
                </div>
                <div class="adjust-param-item">
                    <span class="param-label">Shift Kerja</span>
                    <span class="param-value">
                        @if ($produksi->shift_cd)
                            <span class="badge-shift-pill {{ $produksi->shift_cd === 'A' ? 'badge-shift-a' : 'badge-shift-b' }}" style="font-size: 0.775rem;">
                                Shift {{ $produksi->shift_cd }}
                            </span>
                        @else
                            <span style="color: #64748b;">Shift A</span>
                        @endif
                    </span>
                </div>
                <div class="adjust-param-item">
                    <span class="param-label">Lini Produksi Pabrik</span>
                    <span class="param-value" style="font-weight: 700; color: #0f172a;">{{ $produksi->lini_produksi ?: 'PRODUKSI MANUAL' }}</span>
                </div>
                <div class="adjust-param-item">
                    <span class="param-label">Total Output Barang Jadi (WIP)</span>
                    <span class="param-value" style="font-weight: 800; color: #0f172a;">{{ number_format((float) $produksi->total_wip_qty, 2, ',', '.') }} Kg</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. LEMBAR KERJA KOMPONEN BIAYA (FULL-WIDTH - BEBAS SCROLL KANAN-KIRI) --}}
    <form id="formAdjustHppWorksheet" action="{{ route('produksi.adjust-hpp', $produksi->produksi_id) }}" method="POST" novalidate>
        @csrf

        {{-- KARTU KOREKSI KUANTITAS & HPP SATUAN OUTPUT HASIL PRODUKSI (WIP) --}}
        <div class="adj-output-card">
            <div class="adj-output-header">
                <div class="adj-output-title">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #0f172a;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                    <span>Koreksi Hasil Timbangan &amp; HPP Satuan WIP (Output Produksi)</span>
                </div>
                <div style="font-size: 0.775rem; color: #64748b; font-weight: 600;">
                    Koreksi timbangan fisik maupun alokasi HPP satuan (Rp/kg) per varian WIP
                </div>
            </div>
            @if($produksi->outputs && $produksi->outputs->isNotEmpty())
                @if($produksi->outputs->count() > 1)
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.65rem; padding: 0.65rem 1.25rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                        <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                            <button type="button" onclick="adjApplyBagiRata()" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.7rem; font-size: 0.775rem; font-weight: 600; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; cursor: pointer;">
                                Bagi Rata Sesuai Berat
                            </button>
                            <button type="button" onclick="adjApplyHitungSisa()" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.7rem; font-size: 0.775rem; font-weight: 600; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; cursor: pointer;">
                                Hitung Sisa ke Utama
                            </button>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; font-size: 0.775rem; color: #475569;">
                            <span>Rasio Produk Utama =</span>
                            <input type="number" step="0.1" min="1" id="adjFactorMultiplier" value="2.5" style="width: 62px; padding: 0.3rem 0.45rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem; font-weight: 700; color: #0f172a; text-align: center; background: #ffffff;">
                            <span>&times; KW 2 (Berko / Lengket / Remahan)</span>
                            <button type="button" onclick="adjApplyRasioUtama()" style="padding: 0.35rem 0.8rem; font-size: 0.775rem; font-weight: 700; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; border-radius: 6px; cursor: pointer;">
                                Terapkan
                            </button>
                        </div>
                    </div>
                @endif
                <div style="overflow-x: auto;">
                    <table class="adj-output-table">
                        <thead>
                            <tr>
                                <th style="width: 22%; text-align: left;">Varian Output WIP</th>
                                <th style="width: 11%; text-align: center;">Nomor Batch</th>
                                <th style="width: 11%; text-align: right;">Qty Awal</th>
                                <th style="width: 15%; text-align: right;">Qty Koreksi (Kg)</th>
                                <th style="width: 17%; text-align: right;">HPP Satuan (Rp/kg)</th>
                                <th style="width: 13%; text-align: right;">Total Alokasi (Rp)</th>
                                <th style="width: 7%; text-align: right;">Selisih</th>
                                <th style="width: 4%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($produksi->outputs as $out)
                                @php
                                    $outCdUp = strtoupper($out->barang?->barang_cd ?? $out->kategori_output ?? '');
                                    $outNmUp = strtoupper($out->barang?->barang_nm ?? '');
                                    $isAfkirOut = str_contains($outCdUp, 'AFK') || str_contains($outNmUp, 'AFKIR');
                                    $isKw2Out = $isAfkirOut
                                        || str_contains($outCdUp, 'BRK') || str_contains($outNmUp, 'BERKO')
                                        || str_contains($outCdUp, 'LGT') || str_contains($outNmUp, 'LENGKET')
                                        || str_contains($outCdUp, 'RMH') || str_contains($outNmUp, 'REMAHAN')
                                        || strtoupper((string) ($out->grade_cd ?? '')) === 'KW2';
                                    $hppAwalRow = round((float) ($out->hpp_satuan ?? 0), 2);
                                    $totalAlokasiRow = round((float) $out->qty_kg * $hppAwalRow);
                                @endphp
                                <tr class="adj-output-row" data-out-id="{{ $out->output_id }}" data-is-kw2="{{ $isKw2Out ? '1' : '0' }}" data-is-afkir="{{ $isAfkirOut ? '1' : '0' }}">
                                    <td>
                                        <div style="font-weight: 700; color: #0f172a;">{{ $out->barang?->barang_nm ?? $out->kategori_output }}</div>
                                        <div style="font-size: 0.725rem; color: #64748b; font-family: ui-monospace, monospace;">{{ $out->barang?->barang_cd ?? 'WIP' }} &bull; {{ $out->kategori_output }}</div>
                                    </td>
                                    <td style="text-align: center; font-family: ui-monospace, monospace; font-weight: 700; white-space: nowrap;">
                                        @if(in_array($out->batch_no, ['BELUM TERBIT', 'PENDING']))
                                            <span style="display: inline-block; padding: 0.15rem 0.5rem; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; border-radius: 4px; font-size: 0.725rem; font-weight: 700;">BELUM TERBIT</span>
                                        @else
                                            <span style="color: #334155;">{{ $out->batch_no ?: '-' }}</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-weight: 600; color: #64748b; font-family: ui-monospace, monospace; white-space: nowrap;">
                                        {{ number_format((float) $out->qty_kg, 2, ',', '.') }} Kg
                                    </td>
                                    <td>
                                        <div class="adj-qty-input-wrap" style="margin-left: auto;">
                                            <input type="number" step="0.01" min="0" 
                                                   name="output_items[{{ $out->output_id }}][qty_kg]" 
                                                   id="input_adj_output_{{ $out->output_id }}" 
                                                   data-out-id="{{ $out->output_id }}" 
                                                   value="{{ round((float) $out->qty_kg, 2) }}" 
                                                   class="adj-calc-output-qty adj-calc-qty-input"
                                                   title="Koreksi kuantitas timbangan {{ $out->barang?->barang_nm ?? $out->kategori_output }}">
                                            <span class="adj-qty-suffix">Kg</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="adj-input-wrap" style="margin-left: auto; max-width: 170px;">
                                            <span class="adj-input-prefix">Rp</span>
                                            <input type="number" step="0.01" min="0"
                                                   name="output_items[{{ $out->output_id }}][hpp_satuan]"
                                                   id="input_adj_hpp_{{ $out->output_id }}"
                                                   data-out-id="{{ $out->output_id }}"
                                                   value="{{ $hppAwalRow }}"
                                                   class="adj-calc-output-hpp"
                                                   style="width: 100%; border: none; outline: none; text-align: right; font-weight: 700; color: #0f172a; font-size: 0.85rem; padding: 0.4rem 0.5rem; background: transparent;"
                                                   title="Koreksi HPP Satuan (Rp/kg) {{ $out->barang?->barang_nm ?? $out->kategori_output }}">
                                        </div>
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap;" id="lbl_adj_alokasi_{{ $out->output_id }}">
                                        Rp {{ number_format($totalAlokasiRow, 0, ',', '.') }}
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <span id="badge_delta_output_{{ $out->output_id }}" class="adj-variance-badge adj-variance-zero">0 Kg</span>
                                    </td>
                                    <td style="text-align: center;">
                                        <button type="button" id="btn_reset_output_{{ $out->output_id }}" 
                                                onclick="resetAdjOutputField('{{ $out->output_id }}')" 
                                                class="btn-adj-reset" title="Kembalikan kuantitas & HPP satuan ke nilai awal" style="display: none;">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="padding: 1.25rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <div style="font-weight: 700; color: #0f172a; font-size: 0.875rem;">Total Kuantitas Output WIP (Hasil Olahan)</div>
                            <div style="font-size: 0.775rem; color: #64748b;">Kuantitas timbangan curah bersih yang tersimpan di gudang</div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <span style="font-size: 0.825rem; color: #64748b;">Awal: <strong>{{ number_format((float) $produksi->total_wip_qty, 2, ',', '.') }} Kg</strong></span>
                            <div class="adj-qty-input-wrap">
                                <input type="number" step="0.01" min="0" 
                                       name="total_wip_qty" 
                                       id="input_adj_total_wip_qty" 
                                       value="{{ round((float) $produksi->total_wip_qty, 2) }}" 
                                       class="adj-calc-output-qty adj-calc-qty-input">
                                <span class="adj-qty-suffix">Kg</span>
                            </div>
                            <span id="badge_delta_total_wip_qty" class="adj-variance-badge adj-variance-zero">0 Kg</span>
                        </div>
                    </div>
                </div>
            @endif
            <div class="adj-output-summary-bar">
                <div style="display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap; font-size: 0.825rem;">
                    <div>
                        <span style="color: #64748b;">Total Output Awal:</span>
                        <strong style="color: #0f172a; margin-left: 0.25rem;">{{ number_format((float) $produksi->total_wip_qty, 2, ',', '.') }} Kg</strong>
                    </div>
                    <div>
                        <span style="color: #64748b;">Estimasi Output Baru:</span>
                        <strong id="summaryTotalWipBaruText" style="color: #0f172a; margin-left: 0.25rem;">{{ number_format((float) $produksi->total_wip_qty, 2, ',', '.') }} Kg</strong>
                        <span id="summaryDeltaWipBadge" class="adj-variance-badge adj-variance-zero" style="margin-left: 0.35rem; font-size: 0.7rem;">0 Kg</span>
                    </div>
                    @if($produksi->outputs && $produksi->outputs->isNotEmpty())
                        <div>
                            <span style="color: #64748b;">Total Alokasi HPP:</span>
                            <strong id="summaryTotalAlokasiHppText" style="color: #0f172a; margin-left: 0.25rem;">Rp {{ number_format((float) $produksi->total_biaya_produksi, 0, ',', '.') }}</strong>
                            <span id="summaryAlokasiBalanceBadge" class="adj-variance-badge" style="margin-left: 0.35rem; font-size: 0.7rem; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0;">&check; Balance</span>
                        </div>
                    @endif
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <div class="adj-rendemen-pill">
                        <span style="color: #64748b;">Rendemen Singkong:</span>
                        <span style="color: #0f172a;">{{ number_format((float) $produksi->rendemen_persen, 2, ',', '.') }}%</span>
                        <span style="color: #94a3b8;">&rarr;</span>
                        <strong id="summaryRendemenBaruText" style="color: #059669;">{{ number_format((float) $produksi->rendemen_persen, 2, ',', '.') }}%</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- KARTU TABEL KOMPONEN BIAYA FULL WIDTH --}}
        <div class="adjust-table-card">
            <div class="adjust-table-card-header">
                <div>
                    <h2 class="adjust-card-title">Lembar Kerja Komponen Biaya Produksi ({{ $activeTotalCount }} Komponen Aktif)</h2>
                    <div class="adjust-card-subtitle">Menampilkan komponen biaya aktual pada Lembar HPP dokumen ini untuk koreksi kuantitas maupun nominal rupiah.</div>
                </div>

                {{-- NAVIGASI TAB KATEGORI BIAYA (DINAMIS) --}}
                <div class="adj-nav-tabs">
                    <button type="button" class="adj-nav-btn active" onclick="filterAdjCategory('all', this)">Semua ({{ $activeTotalCount }})</button>
                    @if($activeBblCount > 0)
                        <button type="button" class="adj-nav-btn" onclick="filterAdjCategory('BBL', this)">Bahan Baku ({{ $activeBblCount }})</button>
                    @endif
                    @if($activeKmsCount > 0)
                        <button type="button" class="adj-nav-btn" onclick="filterAdjCategory('KEMASAN', this)">Kemasan ({{ $activeKmsCount }})</button>
                    @endif
                    <button type="button" class="adj-nav-btn" onclick="filterAdjCategory('ENERGI', this)">Tenaga Kerja ({{ $activeEngCount }})</button>
                    @if($hiddenZeroCount > 0)
                        <button type="button" id="btnToggleZeroComp" class="adj-nav-btn" onclick="toggleZeroComponents(this)" style="border: 1px dashed #cbd5e1;">
                            + Komponen Lain ({{ $hiddenZeroCount }})
                        </button>
                    @endif
                </div>
            </div>

            {{-- TABEL INPUT KOMPONEN BIAYA FULL WIDTH TANPA HORIZONTAL SCROLL --}}
            <table class="adj-full-table">
                <thead>
                    <tr>
                        <th style="width: 26%; text-align: left;">Komponen Biaya</th>
                        <th style="width: 22%; text-align: left;">Kuantitas / Satuan</th>
                        <th style="width: 14%; text-align: right;">Nilai Awal (Rp)</th>
                        <th style="width: 19%; text-align: right;">Nilai Koreksi (Rp)</th>
                        <th style="width: 14%; text-align: right;">Selisih Nilai</th>
                        <th style="width: 5%; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- GRUP 1: BAHAN BAKU LANGSUNG (BBL) --}}
                    <tr class="adj-group-row" data-group-header="BBL" @if($activeBblCount === 0) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td colspan="6">
                            <div class="adj-group-header-flex">
                                <div class="adj-group-header-left">
                                    <span class="adj-group-num">1</span>
                                    <span class="adj-group-name">BIAYA BAHAN BAKU LANGSUNG (BBL)</span>
                                </div>
                                <span class="adj-group-badge">{{ $activeBblCount }} Komponen Aktif</span>
                            </div>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="BBL" @if(!$hasSingkong) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td>
                            <div class="adj-item-title">Singkong Mentah Basah</div>
                            <div class="adj-item-code">BBL-01 &bull; Singkong Grade A/B</div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                @if(!empty($produksi->bahan_baku_batch_map['singkong']))
                                    <span class="adj-batch-pill" title="No. Batch Pemakaian Singkong">
                                        Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['singkong']) }}
                                    </span>
                                @endif
                                <button type="button" class="btn-batch-modal-link" onclick="openModalAlokasiBatch('singkong', 'Singkong Mentah Basah', 'BBL-01', 'Kg')" title="Ambil tambahan bahan fisik dari batch gudang lain">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Ambil dari Batch Lain</span>
                                </button>
                            </div>
                            <div id="badgeActiveAdditionalBatch_singkong" style="display: none; margin-top: 0.25rem;">
                                <span class="adj-batch-pill" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span id="textActiveAdditionalBatch_singkong">Tambahan: ...</span>
                                    <button type="button" onclick="cancelAdditionalBatch('singkong')" title="Batalkan pengambilan batch lain" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 0; font-size: 0.85rem; line-height: 1; font-weight: bold;">&times;</button>
                                </span>
                            </div>
                            {{-- Hidden inputs mutasi stok batch gudang --}}
                            <input type="hidden" name="additional_batches[singkong][batch_no]" id="additional_batch_no_singkong" value="">
                            <input type="hidden" name="additional_batches[singkong][qty]" id="additional_batch_qty_singkong" value="0">
                            <input type="hidden" name="additional_batches[singkong][harga]" id="additional_batch_harga_singkong" value="0">
                            {{-- Compatibility backwards --}}
                            <input type="hidden" name="singkong_stok_action" id="singkong_stok_action" value="none">
                            <input type="hidden" name="additional_batch_no" id="additional_batch_no" value="">
                            <input type="hidden" name="additional_batch_qty" id="additional_batch_qty" value="0">
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ number_format((float) $produksi->singkong_qty, 2, ',', '.') }} Kg &bull; @ Rp {{ number_format($unitPrices['singkong_qty'], 0, ',', '.') }}/Kg</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="0.01" min="0" name="singkong_qty" id="input_adj_singkong_qty" data-key="singkong_qty" value="{{ round((float) $produksi->singkong_qty, 2) }}" class="adj-calc-qty-input" title="Koreksi kuantitas timbangan singkong mentah">
                                    <span class="adj-qty-suffix">Kg</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_singkong_qty" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 Kg</span>
                                    <button type="button" id="btn_reset_qty_singkong_qty" onclick="resetAdjQtyField('singkong_qty')" class="btn-adj-reset" title="Kembalikan kuantitas ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->singkong_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="singkong_nilai" id="input_adj_singkong_nilai" data-key="singkong_nilai" value="{{ round((float) $produksi->singkong_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_singkong_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_singkong_nilai" onclick="resetAdjField('singkong_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="BBL" @if(!$hasMinyak) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td>
                            <div class="adj-item-title">Minyak Goreng</div>
                            <div class="adj-item-code">BBL-02 &bull; Sawit &amp; Minyak Kelapa</div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                @if(!empty($produksi->bahan_baku_batch_map['minyak']))
                                    <span class="adj-batch-pill" title="No. Batch Pemakaian Minyak Goreng">
                                        Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['minyak']) }}
                                    </span>
                                @endif
                                <button type="button" class="btn-batch-modal-link" onclick="openModalAlokasiBatch('minyak', 'Minyak Goreng', 'BBL-02', 'Kg')" title="Ambil tambahan bahan fisik dari batch gudang lain">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Ambil dari Batch Lain</span>
                                </button>
                            </div>
                            <div id="badgeActiveAdditionalBatch_minyak" style="display: none; margin-top: 0.25rem;">
                                <span class="adj-batch-pill" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span id="textActiveAdditionalBatch_minyak">Tambahan: ...</span>
                                    <button type="button" onclick="cancelAdditionalBatch('minyak')" title="Batalkan pengambilan batch lain" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 0; font-size: 0.85rem; line-height: 1; font-weight: bold;">&times;</button>
                                </span>
                            </div>
                            <input type="hidden" name="additional_batches[minyak][batch_no]" id="additional_batch_no_minyak" value="">
                            <input type="hidden" name="additional_batches[minyak][qty]" id="additional_batch_qty_minyak" value="0">
                            <input type="hidden" name="additional_batches[minyak][harga]" id="additional_batch_harga_minyak" value="0">
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ number_format($resolvedMinyakQty, 2, ',', '.') }} {{ $resolvedMinyakUnit }} &bull; @ Rp {{ number_format($unitPrices['minyak_qty'], 0, ',', '.') }}/{{ $resolvedMinyakUnit }}</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="0.01" min="0" name="minyak_qty" id="input_adj_minyak_qty" data-key="minyak_qty" value="{{ round($resolvedMinyakQty, 2) }}" class="adj-calc-qty-input" title="Koreksi kuantitas pemakaian minyak goreng">
                                    <span class="adj-qty-suffix">{{ $resolvedMinyakUnit }}</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_minyak_qty" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 {{ $resolvedMinyakUnit }}</span>
                                    <button type="button" id="btn_reset_qty_minyak_qty" onclick="resetAdjQtyField('minyak_qty')" class="btn-adj-reset" title="Kembalikan kuantitas ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->minyak_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="minyak_nilai" id="input_adj_minyak_nilai" data-key="minyak_nilai" value="{{ round((float) $produksi->minyak_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_minyak_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_minyak_nilai" onclick="resetAdjField('minyak_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="BBL" @if(!$hasBumbu) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td>
                            <div class="adj-item-title">Bumbu Masak &amp; Perenyah</div>
                            <div class="adj-item-code">BBL-03 &bull; Racik Bumbu &amp; Garam</div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                @if(!empty($produksi->bahan_baku_batch_map['bumbu']))
                                    <span class="adj-batch-pill" title="No. Batch Pemakaian Bumbu">
                                        Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['bumbu']) }}
                                    </span>
                                @endif
                                <button type="button" class="btn-batch-modal-link" onclick="openModalAlokasiBatch('bumbu', 'Bumbu Masak & Perenyah', 'BBL-03', 'Kg')" title="Ambil tambahan bahan fisik dari batch gudang lain">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Ambil dari Batch Lain</span>
                                </button>
                            </div>
                            <div id="badgeActiveAdditionalBatch_bumbu" style="display: none; margin-top: 0.25rem;">
                                <span class="adj-batch-pill" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span id="textActiveAdditionalBatch_bumbu">Tambahan: ...</span>
                                    <button type="button" onclick="cancelAdditionalBatch('bumbu')" title="Batalkan pengambilan batch lain" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 0; font-size: 0.85rem; line-height: 1; font-weight: bold;">&times;</button>
                                </span>
                            </div>
                            <input type="hidden" name="additional_batches[bumbu][batch_no]" id="additional_batch_no_bumbu" value="">
                            <input type="hidden" name="additional_batches[bumbu][qty]" id="additional_batch_qty_bumbu" value="0">
                            <input type="hidden" name="additional_batches[bumbu][harga]" id="additional_batch_harga_bumbu" value="0">
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ number_format((float) ($produksi->bumbu_qty ?? 0), 2, ',', '.') }} Kg &bull; @ Rp {{ number_format($unitPrices['bumbu_qty'], 0, ',', '.') }}/Kg</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="0.01" min="0" name="bumbu_qty" id="input_adj_bumbu_qty" data-key="bumbu_qty" value="{{ round((float) ($produksi->bumbu_qty ?? 0), 2) }}" class="adj-calc-qty-input" title="Koreksi kuantitas racik bumbu & garam">
                                    <span class="adj-qty-suffix">Kg</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_bumbu_qty" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 Kg</span>
                                    <button type="button" id="btn_reset_qty_bumbu_qty" onclick="resetAdjQtyField('bumbu_qty')" class="btn-adj-reset" title="Kembalikan kuantitas ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->bumbu_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="bumbu_nilai" id="input_adj_bumbu_nilai" data-key="bumbu_nilai" value="{{ round((float) $produksi->bumbu_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_bumbu_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_bumbu_nilai" onclick="resetAdjField('bumbu_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-group-subtotal-row" data-group-subtotal="BBL">
                        <td colspan="2">
                            <span class="adj-subtotal-label">Subtotal Biaya Bahan Baku Langsung (BBL)</span>
                        </td>
                        <td class="adj-subtotal-awal">
                            Rp {{ number_format((float) ($produksi->singkong_nilai + $produksi->minyak_nilai + $produksi->bumbu_nilai), 0, ',', '.') }}
                        </td>
                        <td class="adj-subtotal-new">
                            <span id="subtotal_bbl_text">Rp {{ number_format((float) ($produksi->singkong_nilai + $produksi->minyak_nilai + $produksi->bumbu_nilai), 0, ',', '.') }}</span>
                        </td>
                        <td style="text-align: right;">
                            <span id="subtotal_bbl_delta" class="adj-variance-badge adj-variance-zero">Rp 0</span>
                        </td>
                        <td></td>
                    </tr>

                    {{-- GRUP 2: KEMASAN & PACKING (KMS) --}}
                    <tr class="adj-group-row" data-group-header="KEMASAN" @if($activeKmsCount === 0) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td colspan="6">
                            <div class="adj-group-header-flex">
                                <div class="adj-group-header-left">
                                    <span class="adj-group-num">2</span>
                                    <span class="adj-group-name">BIAYA KEMASAN &amp; PACKING</span>
                                </div>
                                <span class="adj-group-badge">{{ $activeKmsCount }} Komponen Aktif</span>
                            </div>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="KEMASAN" @if(!$hasKartonBaru) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td>
                            <div class="adj-item-title">{{ $mstKartonBaru?->barang_nm ?? 'Karton Box Baru' }}</div>
                            <div class="adj-item-code">{{ $mstKartonBaru?->barang_cd ?? 'KMS-01' }} &bull; {{ $isIfm ? 'Box Luar Baru (Tarif 1/5 Siklus)' : 'Box Cetak Baru' }}</div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                @if(!empty($produksi->bahan_baku_batch_map['karton_baru']))
                                    <span class="adj-batch-pill" title="No. Batch Pemakaian Karton Baru">
                                        Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['karton_baru']) }}
                                    </span>
                                @endif
                                <button type="button" class="btn-batch-modal-link" onclick="openModalAlokasiBatch('karton_baru', '{{ $isIfm ? 'Karton Box Baru IFM' : 'Karton Box Baru' }}', 'KMS-01', 'Pcs')" title="Ambil tambahan bahan fisik dari batch gudang lain">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Ambil dari Batch Lain</span>
                                </button>
                            </div>
                            <div id="badgeActiveAdditionalBatch_karton_baru" style="display: none; margin-top: 0.25rem;">
                                <span class="adj-batch-pill" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span id="textActiveAdditionalBatch_karton_baru">Tambahan: ...</span>
                                    <button type="button" onclick="cancelAdditionalBatch('karton_baru')" title="Batalkan pengambilan batch lain" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 0; font-size: 0.85rem; line-height: 1; font-weight: bold;">&times;</button>
                                </span>
                            </div>
                            <input type="hidden" name="additional_batches[karton_baru][batch_no]" id="additional_batch_no_karton_baru" value="">
                            <input type="hidden" name="additional_batches[karton_baru][qty]" id="additional_batch_qty_karton_baru" value="0">
                            <input type="hidden" name="additional_batches[karton_baru][harga]" id="additional_batch_harga_karton_baru" value="0">
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ number_format((float) ($produksi->karton_baru_qty ?? 0), 0, ',', '.') }} Pcs &bull; @ Rp {{ number_format($unitPrices['karton_baru_qty'], 0, ',', '.') }}/Pcs</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="1" min="0" name="karton_baru_qty" id="input_adj_karton_baru_qty" data-key="karton_baru_qty" value="{{ round((float) ($produksi->karton_baru_qty ?? 0)) }}" class="adj-calc-qty-input" title="Koreksi kuantitas karton baru">
                                    <span class="adj-qty-suffix">Pcs</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_karton_baru_qty" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 Pcs</span>
                                    <button type="button" id="btn_reset_qty_karton_baru_qty" onclick="resetAdjQtyField('karton_baru_qty')" class="btn-adj-reset" title="Kembalikan kuantitas ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->karton_baru_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="karton_baru_nilai" id="input_adj_karton_baru_nilai" data-key="karton_baru_nilai" value="{{ round((float) $produksi->karton_baru_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_karton_baru_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_karton_baru_nilai" onclick="resetAdjField('karton_baru_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="KEMASAN" @if(!$hasKartonBekas) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td>
                            <div class="adj-item-title">{{ $isIfm ? ($mstKartonBekas?->barang_nm ?? 'Karton Bekas IFM') : ($mstKartonRusak?->barang_nm ?? 'Karton Rusak / Afkir') }}</div>
                            <div class="adj-item-code">{{ $isIfm ? ($mstKartonBekas?->barang_cd ?? 'KMS-02') . ' • Beban Lunas saat Baru (Rp 0)' : ($mstKartonRusak?->barang_cd ?? 'KMS-02') . ' • Beban Lunas (Rp 0)' }}</div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                @if(!empty($produksi->bahan_baku_batch_map['karton_bekas']))
                                    <span class="adj-batch-pill" title="No. Batch Pemakaian Karton Bekas">
                                        Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['karton_bekas']) }}
                                    </span>
                                @endif
                                <button type="button" class="btn-batch-modal-link" onclick="openModalAlokasiBatch('karton_bekas', '{{ $isIfm ? 'Karton Puteran IFM' : 'Karton Bekas' }}', 'KMS-02', 'Pcs')" title="Ambil tambahan bahan fisik dari batch gudang lain">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Ambil dari Batch Lain</span>
                                </button>
                            </div>
                            <div id="badgeActiveAdditionalBatch_karton_bekas" style="display: none; margin-top: 0.25rem;">
                                <span class="adj-batch-pill" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span id="textActiveAdditionalBatch_karton_bekas">Tambahan: ...</span>
                                    <button type="button" onclick="cancelAdditionalBatch('karton_bekas')" title="Batalkan pengambilan batch lain" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 0; font-size: 0.85rem; line-height: 1; font-weight: bold;">&times;</button>
                                </span>
                            </div>
                            <input type="hidden" name="additional_batches[karton_bekas][batch_no]" id="additional_batch_no_karton_bekas" value="">
                            <input type="hidden" name="additional_batches[karton_bekas][qty]" id="additional_batch_qty_karton_bekas" value="0">
                            <input type="hidden" name="additional_batches[karton_bekas][harga]" id="additional_batch_harga_karton_bekas" value="0">
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ number_format((float) ($produksi->karton_bekas_qty ?? 0), 0, ',', '.') }} Pcs &bull; @ Rp {{ number_format($unitPrices['karton_bekas_qty'], 0, ',', '.') }}/Pcs</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="1" min="0" name="karton_bekas_qty" id="input_adj_karton_bekas_qty" data-key="karton_bekas_qty" value="{{ round((float) ($produksi->karton_bekas_qty ?? 0)) }}" class="adj-calc-qty-input" title="Koreksi kuantitas karton bekas">
                                    <span class="adj-qty-suffix">Pcs</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_karton_bekas_qty" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 Pcs</span>
                                    <button type="button" id="btn_reset_qty_karton_bekas_qty" onclick="resetAdjQtyField('karton_bekas_qty')" class="btn-adj-reset" title="Kembalikan kuantitas ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->karton_bekas_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="karton_bekas_nilai" id="input_adj_karton_bekas_nilai" data-key="karton_bekas_nilai" value="{{ round((float) $produksi->karton_bekas_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_karton_bekas_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_karton_bekas_nilai" onclick="resetAdjField('karton_bekas_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="KEMASAN" @if(!$hasPlastikHd) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td>
                            <div class="adj-item-title">Plastik HD / Inner Bag</div>
                            <div class="adj-item-code">KMS-03 &bull; Plastik Pelindung Dalam</div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                @if(!empty($produksi->bahan_baku_batch_map['plastik_hd']))
                                    <span class="adj-batch-pill" title="No. Batch Pemakaian Plastik HD">
                                        Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['plastik_hd']) }}
                                    </span>
                                @endif
                                <button type="button" class="btn-batch-modal-link" onclick="openModalAlokasiBatch('plastik_hd', 'Plastik HD / Inner Bag', 'KMS-03', 'Roll')" title="Ambil tambahan bahan fisik dari batch gudang lain">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Ambil dari Batch Lain</span>
                                </button>
                            </div>
                            <div id="badgeActiveAdditionalBatch_plastik_hd" style="display: none; margin-top: 0.25rem;">
                                <span class="adj-batch-pill" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span id="textActiveAdditionalBatch_plastik_hd">Tambahan: ...</span>
                                    <button type="button" onclick="cancelAdditionalBatch('plastik_hd')" title="Batalkan pengambilan batch lain" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 0; font-size: 0.85rem; line-height: 1; font-weight: bold;">&times;</button>
                                </span>
                            </div>
                            <input type="hidden" name="additional_batches[plastik_hd][batch_no]" id="additional_batch_no_plastik_hd" value="">
                            <input type="hidden" name="additional_batches[plastik_hd][qty]" id="additional_batch_qty_plastik_hd" value="0">
                            <input type="hidden" name="additional_batches[plastik_hd][harga]" id="additional_batch_harga_plastik_hd" value="0">
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ number_format($resolvedPlastikHdQty, 2, ',', '.') }} {{ $resolvedPlastikHdUnit }} &bull; @ Rp {{ number_format($unitPrices['plastik_hd_qty'], 0, ',', '.') }}/{{ $resolvedPlastikHdUnit }}</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="0.01" min="0" name="plastik_hd_qty" id="input_adj_plastik_hd_qty" data-key="plastik_hd_qty" value="{{ round($resolvedPlastikHdQty, 2) }}" class="adj-calc-qty-input" title="Koreksi kuantitas plastik HD">
                                    <span class="adj-qty-suffix">{{ $resolvedPlastikHdUnit }}</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_plastik_hd_qty" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 {{ $resolvedPlastikHdUnit }}</span>
                                    <button type="button" id="btn_reset_qty_plastik_hd_qty" onclick="resetAdjQtyField('plastik_hd_qty')" class="btn-adj-reset" title="Kembalikan kuantitas ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->plastik_hd_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="plastik_hd_nilai" id="input_adj_plastik_hd_nilai" data-key="plastik_hd_nilai" value="{{ round((float) $produksi->plastik_hd_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_plastik_hd_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_plastik_hd_nilai" onclick="resetAdjField('plastik_hd_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="KEMASAN" @if(!$hasLakbanBesar) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td>
                            <div class="adj-item-title">Lakban Besar</div>
                            <div class="adj-item-code">KMS-04 &bull; Lakban 2 Inch Box</div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                @if(!empty($produksi->bahan_baku_batch_map['lakban_besar']))
                                    <span class="adj-batch-pill" title="No. Batch Pemakaian Lakban Besar">
                                        Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['lakban_besar']) }}
                                    </span>
                                @endif
                                <button type="button" class="btn-batch-modal-link" onclick="openModalAlokasiBatch('lakban_besar', 'Lakban Besar', 'KMS-04', 'Roll')" title="Ambil tambahan bahan fisik dari batch gudang lain">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Ambil dari Batch Lain</span>
                                </button>
                            </div>
                            <div id="badgeActiveAdditionalBatch_lakban_besar" style="display: none; margin-top: 0.25rem;">
                                <span class="adj-batch-pill" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span id="textActiveAdditionalBatch_lakban_besar">Tambahan: ...</span>
                                    <button type="button" onclick="cancelAdditionalBatch('lakban_besar')" title="Batalkan pengambilan batch lain" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 0; font-size: 0.85rem; line-height: 1; font-weight: bold;">&times;</button>
                                </span>
                            </div>
                            <input type="hidden" name="additional_batches[lakban_besar][batch_no]" id="additional_batch_no_lakban_besar" value="">
                            <input type="hidden" name="additional_batches[lakban_besar][qty]" id="additional_batch_qty_lakban_besar" value="0">
                            <input type="hidden" name="additional_batches[lakban_besar][harga]" id="additional_batch_harga_lakban_besar" value="0">
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ number_format((float) ($produksi->lakban_besar_qty ?? 0), 2, ',', '.') }} Roll &bull; @ Rp {{ number_format($unitPrices['lakban_besar_qty'], 0, ',', '.') }}/Roll</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="0.01" min="0" name="lakban_besar_qty" id="input_adj_lakban_besar_qty" data-key="lakban_besar_qty" value="{{ round((float) ($produksi->lakban_besar_qty ?? 0), 2) }}" class="adj-calc-qty-input" title="Koreksi kuantitas lakban besar">
                                    <span class="adj-qty-suffix">Roll</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_lakban_besar_qty" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 Roll</span>
                                    <button type="button" id="btn_reset_qty_lakban_besar_qty" onclick="resetAdjQtyField('lakban_besar_qty')" class="btn-adj-reset" title="Kembalikan kuantitas ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->lakban_besar_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="lakban_besar_nilai" id="input_adj_lakban_besar_nilai" data-key="lakban_besar_nilai" value="{{ round((float) $produksi->lakban_besar_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_lakban_besar_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_lakban_besar_nilai" onclick="resetAdjField('lakban_besar_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="KEMASAN" @if(!$hasLakbanKecil) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td>
                            <div class="adj-item-title">Lakban Kecil</div>
                            <div class="adj-item-code">KMS-05 &bull; Lakban Seal Plastik</div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                @if(!empty($produksi->bahan_baku_batch_map['lakban_kecil']))
                                    <span class="adj-batch-pill" title="No. Batch Pemakaian Lakban Kecil">
                                        Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['lakban_kecil']) }}
                                    </span>
                                @endif
                                <button type="button" class="btn-batch-modal-link" onclick="openModalAlokasiBatch('lakban_kecil', 'Lakban Kecil', 'KMS-05', 'Roll')" title="Ambil tambahan bahan fisik dari batch gudang lain">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Ambil dari Batch Lain</span>
                                </button>
                            </div>
                            <div id="badgeActiveAdditionalBatch_lakban_kecil" style="display: none; margin-top: 0.25rem;">
                                <span class="adj-batch-pill" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span id="textActiveAdditionalBatch_lakban_kecil">Tambahan: ...</span>
                                    <button type="button" onclick="cancelAdditionalBatch('lakban_kecil')" title="Batalkan pengambilan batch lain" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 0; font-size: 0.85rem; line-height: 1; font-weight: bold;">&times;</button>
                                </span>
                            </div>
                            <input type="hidden" name="additional_batches[lakban_kecil][batch_no]" id="additional_batch_no_lakban_kecil" value="">
                            <input type="hidden" name="additional_batches[lakban_kecil][qty]" id="additional_batch_qty_lakban_kecil" value="0">
                            <input type="hidden" name="additional_batches[lakban_kecil][harga]" id="additional_batch_harga_lakban_kecil" value="0">
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ number_format((float) ($produksi->lakban_kecil_qty ?? 0), 2, ',', '.') }} Roll &bull; @ Rp {{ number_format($unitPrices['lakban_kecil_qty'], 0, ',', '.') }}/Roll</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="0.01" min="0" name="lakban_kecil_qty" id="input_adj_lakban_kecil_qty" data-key="lakban_kecil_qty" value="{{ round((float) ($produksi->lakban_kecil_qty ?? 0), 2) }}" class="adj-calc-qty-input" title="Koreksi kuantitas lakban kecil">
                                    <span class="adj-qty-suffix">Roll</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_lakban_kecil_qty" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 Roll</span>
                                    <button type="button" id="btn_reset_qty_lakban_kecil_qty" onclick="resetAdjQtyField('lakban_kecil_qty')" class="btn-adj-reset" title="Kembalikan kuantitas ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->lakban_kecil_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="lakban_kecil_nilai" id="input_adj_lakban_kecil_nilai" data-key="lakban_kecil_nilai" value="{{ round((float) $produksi->lakban_kecil_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_lakban_kecil_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_lakban_kecil_nilai" onclick="resetAdjField('lakban_kecil_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="KEMASAN" @if(!$hasTaliRafia) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td>
                            <div class="adj-item-title">Tali Rafia / Strapping</div>
                            <div class="adj-item-code">KMS-06 &bull; Pengikat Pallet &amp; Box</div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                @if(!empty($produksi->bahan_baku_batch_map['tali_rafia']))
                                    <span class="adj-batch-pill" title="No. Batch Pemakaian Tali Rafia">
                                        Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['tali_rafia']) }}
                                    </span>
                                @endif
                                <button type="button" class="btn-batch-modal-link" onclick="openModalAlokasiBatch('tali_rafia', 'Tali Rafia / Strapping', 'KMS-06', 'Roll')" title="Ambil tambahan bahan fisik dari batch gudang lain">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Ambil dari Batch Lain</span>
                                </button>
                            </div>
                            <div id="badgeActiveAdditionalBatch_tali_rafia" style="display: none; margin-top: 0.25rem;">
                                <span class="adj-batch-pill" style="background: #f0fdf4; border-color: #86efac; color: #15803d; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span id="textActiveAdditionalBatch_tali_rafia">Tambahan: ...</span>
                                    <button type="button" onclick="cancelAdditionalBatch('tali_rafia')" title="Batalkan pengambilan batch lain" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 0; font-size: 0.85rem; line-height: 1; font-weight: bold;">&times;</button>
                                </span>
                            </div>
                            <input type="hidden" name="additional_batches[tali_rafia][batch_no]" id="additional_batch_no_tali_rafia" value="">
                            <input type="hidden" name="additional_batches[tali_rafia][qty]" id="additional_batch_qty_tali_rafia" value="0">
                            <input type="hidden" name="additional_batches[tali_rafia][harga]" id="additional_batch_harga_tali_rafia" value="0">
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ number_format((float) ($produksi->tali_rafia_qty ?? 0), 2, ',', '.') }} Roll &bull; @ Rp {{ number_format($unitPrices['tali_rafia_qty'], 0, ',', '.') }}/Roll</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="0.01" min="0" name="tali_rafia_qty" id="input_adj_tali_rafia_qty" data-key="tali_rafia_qty" value="{{ round((float) ($produksi->tali_rafia_qty ?? 0), 2) }}" class="adj-calc-qty-input" title="Koreksi kuantitas tali rafia">
                                    <span class="adj-qty-suffix">Roll</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_tali_rafia_qty" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 Roll</span>
                                    <button type="button" id="btn_reset_qty_tali_rafia_qty" onclick="resetAdjQtyField('tali_rafia_qty')" class="btn-adj-reset" title="Kembalikan kuantitas ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->tali_rafia_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="tali_rafia_nilai" id="input_adj_tali_rafia_nilai" data-key="tali_rafia_nilai" value="{{ round((float) $produksi->tali_rafia_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_tali_rafia_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_tali_rafia_nilai" onclick="resetAdjField('tali_rafia_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-group-subtotal-row" data-group-subtotal="KEMASAN" @if($activeKmsCount === 0) data-zero-component="true" data-hidden-initial="true" style="display: none;" @endif>
                        <td colspan="2">
                            <span class="adj-subtotal-label">Subtotal Biaya Kemasan &amp; Packing (KMS)</span>
                        </td>
                        <td class="adj-subtotal-awal">
                            Rp {{ number_format((float) ($produksi->karton_baru_nilai + $produksi->karton_bekas_nilai + $produksi->plastik_hd_nilai + $produksi->lakban_besar_nilai + $produksi->lakban_kecil_nilai + $produksi->tali_rafia_nilai), 0, ',', '.') }}
                        </td>
                        <td class="adj-subtotal-new">
                            <span id="subtotal_kms_text">Rp {{ number_format((float) ($produksi->karton_baru_nilai + $produksi->karton_bekas_nilai + $produksi->plastik_hd_nilai + $produksi->lakban_besar_nilai + $produksi->lakban_kecil_nilai + $produksi->tali_rafia_nilai), 0, ',', '.') }}</span>
                        </td>
                        <td style="text-align: right;">
                            <span id="subtotal_kms_delta" class="adj-variance-badge adj-variance-zero">Rp 0</span>
                        </td>
                        <td></td>
                    </tr>

                    {{-- GRUP 3: TENAGA KERJA LANGSUNG (BTKL) --}}
                    <tr class="adj-group-row" data-group-header="ENERGI">
                        <td colspan="6">
                            <div class="adj-group-header-flex">
                                <div class="adj-group-header-left">
                                    <span class="adj-group-num">3</span>
                                    <span class="adj-group-name">BIAYA TENAGA KERJA LANGSUNG (BTKL)</span>
                                </div>
                                <span class="adj-group-badge">{{ $activeEngCount }} Komponen Aktif</span>
                            </div>
                        </td>
                    </tr>
                    <tr class="adj-item-row" data-group="ENERGI">
                        <td>
                            <div class="adj-item-title">Upah Tenaga Kerja Langsung (BTKL)</div>
                            <div class="adj-item-code">BTK-01 &bull; Upah Operator Lini Produksi</div>
                        </td>
                        <td>
                            <div class="adj-qty-cell">
                                <span class="adj-qty-initial">Awal: {{ $produksi->tk_jumlah_org }} Orang &bull; @ Rp {{ number_format($unitPrices['tk_jumlah_org'], 0, ',', '.') }}/Org</span>
                                <div class="adj-qty-input-wrap">
                                    <input type="number" step="1" min="0" name="tk_jumlah_org" id="input_adj_tk_jumlah_org" data-key="tk_jumlah_org" value="{{ $produksi->tk_jumlah_org }}" class="adj-calc-qty-input" title="Koreksi jumlah tenaga kerja hadir">
                                    <span class="adj-qty-suffix">Org</span>
                                </div>
                                <div class="adj-qty-delta-row">
                                    <span id="badge_delta_qty_tk_jumlah_org" class="adj-variance-badge adj-variance-zero" style="font-size: 0.7rem;">0 Org</span>
                                    <button type="button" id="btn_reset_qty_tk_jumlah_org" onclick="resetAdjQtyField('tk_jumlah_org')" class="btn-adj-reset" title="Kembalikan jumlah orang ke awal" style="display: none;">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->tk_total_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="tk_total_nilai" id="input_adj_tk_total_nilai" data-key="tk_total_nilai" value="{{ round((float) $produksi->tk_total_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_tk_total_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_tk_total_nilai" onclick="resetAdjField('tk_total_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    {{-- Gas Alam (CNG) dikelola terpisah di Monitoring / Adjust CNG Harian (hidden agar nilai tetap terjaga saat submit) --}}
                    <input type="hidden" name="cng_mmbtu" id="input_adj_cng_mmbtu" data-key="cng_mmbtu" value="{{ round((float) $produksi->cng_mmbtu, 4) }}">
                    <input type="hidden" name="cng_nilai" id="input_adj_cng_nilai" data-key="cng_nilai" value="{{ round((float) $produksi->cng_nilai) }}" class="adj-calc-input">
                    {{-- 3. Listrik & Air + Telp (Sementara di-hidden/dialokasikan via Utilitas Bulanan) --}}
                    <tr class="adj-item-row" data-group="ENERGI" data-hidden-initial="true" style="display: none;">
                        <td>
                            <div class="adj-item-title">Listrik PLN, Air &amp; Utilitas</div>
                            <div class="adj-item-code">NRG-02 &bull; Beban Daya &amp; Sanitasi (Dialokasikan via Utilitas Bulanan)</div>
                        </td>
                        <td class="adj-no-qty-cell">
                            <span class="adj-no-qty-pill">
                                <span class="adj-no-qty-dash">&mdash;</span>
                                <span class="adj-no-qty-text">Alokasi Biaya</span>
                            </span>
                        </td>
                        <td class="adj-item-current">Rp {{ number_format(round((float) $produksi->listrik_air_telp_nilai), 0, ',', '.') }}</td>
                        <td>
                            <div class="adj-input-wrap">
                                <span class="adj-input-prefix">Rp</span>
                                <input type="number" step="1" min="0" name="listrik_air_telp_nilai" id="input_adj_listrik_air_telp_nilai" data-key="listrik_air_telp_nilai" value="{{ round((float) $produksi->listrik_air_telp_nilai) }}" class="adj-calc-input">
                            </div>
                        </td>
                        <td><span id="badge_delta_listrik_air_telp_nilai" class="adj-variance-badge adj-variance-zero">Rp 0</span></td>
                        <td style="text-align: center;">
                            <button type="button" id="btn_reset_listrik_air_telp_nilai" onclick="resetAdjField('listrik_air_telp_nilai')" class="btn-adj-reset" title="Kembalikan ke nilai awal" style="display: none;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="adj-group-subtotal-row" data-group-subtotal="ENERGI">
                        <td colspan="2">
                            <span class="adj-subtotal-label">Subtotal Tenaga Kerja Langsung (BTKL)</span>
                        </td>
                        <td class="adj-subtotal-awal">
                            Rp {{ number_format((float) $produksi->tk_total_nilai, 0, ',', '.') }}
                        </td>
                        <td class="adj-subtotal-new">
                            <span id="subtotal_eng_text">Rp {{ number_format((float) $produksi->tk_total_nilai, 0, ',', '.') }}</span>
                        </td>
                        <td style="text-align: right;">
                            <span id="subtotal_eng_delta" class="adj-variance-badge adj-variance-zero">Rp 0</span>
                        </td>
                        <td></td>
                    </tr>

                    {{-- BIAYA OVERHEAD PABRIK (FOH) DISEMBUNYIKAN PENUH: Dialihkan ke Jurnal Keuangan / Accounting --}}
                    <input type="hidden" name="qc_pengawasan_nilai" id="input_nominal_qc_pengawasan_nilai" value="{{ round((float) ($produksi->qc_pengawasan_nilai ?? 0)) }}">
                    <input type="hidden" name="limbah_kimia_nilai" id="input_nominal_limbah_kimia_nilai" value="{{ round((float) ($produksi->limbah_kimia_nilai ?? 0)) }}">
                    <input type="hidden" name="fotocopy_nilai" id="input_nominal_fotocopy_nilai" value="{{ round((float) ($produksi->fotocopy_nilai ?? 0)) }}">
                    <input type="hidden" name="sarung_tangan_plastik_nilai" id="input_nominal_sarung_tangan_plastik_nilai" value="{{ round((float) ($produksi->sarung_tangan_plastik_nilai ?? 0)) }}">
                    <input type="hidden" name="sarung_tangan_kain_nilai" id="input_nominal_sarung_tangan_kain_nilai" value="{{ round((float) ($produksi->sarung_tangan_kain_nilai ?? 0)) }}">
                    <input type="hidden" name="sarung_tangan_plastik_qty" id="input_adj_sarung_tangan_plastik_qty" value="{{ (float) ($produksi->sarung_tangan_plastik_qty ?? 0) }}">
                    <input type="hidden" name="sarung_tangan_kain_qty" id="input_adj_sarung_tangan_kain_qty" value="{{ (float) ($produksi->sarung_tangan_kain_qty ?? 0) }}">
                    <input type="hidden" name="pemeliharaan_mesin_nilai" id="input_nominal_pemeliharaan_mesin_nilai" value="{{ round((float) ($produksi->pemeliharaan_mesin_nilai ?? 0)) }}">
                    <input type="hidden" name="penyusutan_mesin_nilai" id="input_nominal_penyusutan_mesin_nilai" value="{{ round((float) ($produksi->penyusutan_mesin_nilai ?? 0)) }}">
                    <input type="hidden" name="limbah_padat_nilai" id="input_nominal_limbah_padat_nilai" value="{{ round((float) ($produksi->limbah_padat_nilai ?? 0)) }}">
                </tbody>
                <tfoot>
                    <tr class="adj-tfoot-total-row">
                        <td colspan="2">
                            <div class="adj-tfoot-title">TOTAL BIAYA PRODUKSI PABRIK</div>
                            <div class="adj-tfoot-hpp-box">
                                <span>Estimasi HPP Baru:</span>
                                <strong id="simulasiHppBaruText" class="adj-tfoot-hpp-val">Rp {{ number_format((float) $produksi->hpp_per_kg, 2, ',', '.') }}</strong>
                                <span style="color: #64748b; font-size: 0.75rem;">/ Kg</span>
                                <span id="simulasiSelisihHppBadge" class="adj-variance-badge adj-variance-zero" style="margin-left: 0.5rem; font-size: 0.725rem;">Selisih: Rp 0,00 / kg</span>
                            </div>
                            <div style="margin-top: 0.35rem; font-size: 0.75rem; color: #64748b; display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                                <span>Output WIP: <strong id="simulasiWipFooter" style="color: #0f172a;">{{ number_format((float) $produksi->total_wip_qty, 2, ',', '.') }} Kg</strong></span>
                                <span>&bull;</span>
                                <span>Rendemen: <strong id="simulasiRendemenFooter" style="color: #059669;">{{ number_format((float) $produksi->rendemen_persen, 2, ',', '.') }}%</strong></span>
                            </div>
                        </td>
                        <td class="adj-tfoot-current">
                            Rp {{ number_format((float) $produksi->total_biaya_produksi, 0, ',', '.') }}
                        </td>
                        <td class="adj-tfoot-revised">
                            <span id="simulasiTotalBiayaBaruText">Rp {{ number_format((float) $produksi->total_biaya_produksi, 0, ',', '.') }}</span>
                        </td>
                        <td style="text-align: right;">
                            <span id="simulasiNetSelisihBiayaText" class="adj-variance-badge adj-variance-zero">Rp 0</span>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- 5. OTORISASI & BERITA ACARA AKUNTANSI (KARTU BAWAH TABEL) --}}
        <div class="adjust-auth-card">
            <div class="adjust-auth-header">
                <div class="adjust-auth-title">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #0f172a;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Otorisasi &amp; Berita Acara Akuntansi</span>
                </div>
                <span style="font-size: 0.775rem; color: #64748b;">Standar Audit Trail Biaya Manufaktur PT Mirasa Food Industry</span>
            </div>

            <div class="adjust-auth-grid">
                {{-- ALASAN PENYESUAIAN FULL WIDTH --}}
                <div class="form-group" style="width: 100%;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem; flex-wrap: wrap; gap: 0.35rem;">
                        <label for="alasan_txt" class="adjust-form-label" style="margin-bottom: 0;">
                            Alasan Penyesuaian / Dasar Otorisasi <span style="color: #dc2626;">*</span>
                        </label>
                        <div class="adj-quick-templates">
                            <span class="adj-quick-label">Template Cepat:</span>
                            <button type="button" class="btn-quick-chip" onclick="setAdjTemplate('timbangan')">Koreksi Timbangan</button>
                            <button type="button" class="btn-quick-chip" onclick="setAdjTemplate('tambahan')">Tambahan Bahan/Batch</button>
                            <button type="button" class="btn-quick-chip" onclick="setAdjTemplate('faktur')">Faktur/Nota Riil</button>
                            <button type="button" class="btn-quick-chip" onclick="setAdjTemplate('wip')">Koreksi Output WIP</button>
                        </div>
                    </div>
                    <textarea name="alasan_txt" id="alasan_txt" rows="3" required class="adjust-form-textarea" placeholder="Tuliskan alasan penyesuaian biaya secara lengkap dan objektif (wajib minimal 5 karakter untuk audit akuntansi)...">{{ old('alasan_txt') }}</textarea>
                    <div class="adjust-form-hint">Wajib diisi sesuai Standar Operasional Prosedur (SOP) Pengendalian Mutu &amp; Akuntansi Biaya.</div>
                </div>
            </div>

            {{-- SUBMIT FOOTER BAR --}}
            <div class="adjust-submit-bar">
                <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
                    <div style="font-size: 0.825rem; color: #475569; display: flex; align-items: center; gap: 0.5rem;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #0f172a;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Perubahan akan otomatis menyelaraskan kartu stok batch gudang simpan &amp; mencatat Berita Acara resmi.</span>
                    </div>
                    <span id="adjCountBadge" class="adj-status-chip">0 Komponen Diubah</span>
                </div>

                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <button type="submit" id="btnSubmitAdjust" class="btn-submit-adjust">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Simpan &amp; Terapkan Berita Acara HPP</span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- 7. RIWAYAT BERITA ACARA ADJUSTMENT SEBELUMNYA (AUDIT TRAIL) --}}
    <div class="adjust-audit-card">
        <div class="adjust-audit-header">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #0f172a;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <h3 class="adjust-audit-title">Riwayat Berita Acara Penyesuaian Dokumen Ini</h3>
            </div>
            <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">
                {{ $produksi->visibleAdjustmentLogs() ? $produksi->visibleAdjustmentLogs()->count() : 0 }} Catatan
            </span>
        </div>

        <div class="adjust-audit-table-wrap">
            <table class="adjust-audit-table">
                <thead>
                    <tr>
                        <th style="width: 14%;">No. Berita Acara</th>
                        <th style="width: 10%;">Tanggal &amp; Waktu</th>
                        <th style="width: 12%; text-align: right;">Total Biaya Revisi</th>
                        <th style="width: 9%; text-align: right;">Selisih Biaya</th>
                        <th style="width: 12%; text-align: right;">HPP / Kg Revisi</th>
                        <th style="width: 30%;">Alasan &amp; Rincian Perubahan</th>
                        <th style="width: 13%; text-align: center;">Otorisasi</th>
                    </tr>
                </thead>
            <tbody>
                @forelse($produksi->visibleAdjustmentLogs() as $log)
                    <tr>
                        <td>
                            <span class="adjust-ba-badge">{{ $log->adj_no }}</span>
                        </td>
                        <td style="color: #475569; font-weight: 600; white-space: nowrap;">
                            <div>{{ \Carbon\Carbon::parse($log->adj_tgl)->format('d/m/Y') }}</div>
                            <div style="font-size: 0.725rem; color: #94a3b8; font-weight: 500;">{{ \Carbon\Carbon::parse($log->created_dt ?? $log->adj_tgl)->format('H:i') }} WIB</div>
                        </td>
                        <td style="text-align: right;">
                            <div class="audit-old-val">Rp {{ number_format((float) $log->total_biaya_sebelum, 0, ',', '.') }}</div>
                            <div class="audit-new-val">&rarr; Rp {{ number_format((float) $log->total_biaya_sesudah, 0, ',', '.') }}</div>
                        </td>
                        <td style="text-align: right;">
                            @if((float) $log->selisih_biaya > 0)
                                <span class="adj-variance-badge adj-variance-up">+Rp {{ number_format((float) $log->selisih_biaya, 0, ',', '.') }}</span>
                            @elseif((float) $log->selisih_biaya < 0)
                                <span class="adj-variance-badge adj-variance-down">-Rp {{ number_format(abs((float) $log->selisih_biaya), 0, ',', '.') }}</span>
                            @else
                                <span class="adj-variance-badge adj-variance-zero">Rp 0</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <div class="audit-old-val">Rp {{ number_format((float) $log->hpp_sebelum, 2, ',', '.') }}</div>
                            <div class="audit-new-val audit-hpp-val">&rarr; Rp {{ number_format((float) $log->hpp_sesudah, 2, ',', '.') }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #0f172a; font-size: 0.825rem; line-height: 1.4;">
                                {{ preg_replace('/\[Ref:\s*[^\]]+\]\s*/i', '', $log->alasan_txt) }}
                            </div>
                            @if(!empty($log->perubahan_field_json) && is_array($log->perubahan_field_json))
                                <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.4rem;">
                                    @foreach($log->perubahan_field_json as $fKey => $fVal)
                                        @php
                                            $isStock = isset($fVal['type']) && $fVal['type'] === 'STOCK_DEDUCTION';
                                            $isQty = isset($fVal['type']) && $fVal['type'] === 'QUANTITY';
                                            $unit = $fVal['unit'] ?? '';
                                            $oldFormatted = $isQty 
                                                ? number_format((float) ($fVal['old'] ?? 0), 2, ',', '.') . ($unit ? ' ' . $unit : '')
                                                : 'Rp ' . number_format((float) ($fVal['old'] ?? 0), 0, ',', '.');
                                            $newFormatted = $isQty 
                                                ? number_format((float) ($fVal['new'] ?? 0), 2, ',', '.') . ($unit ? ' ' . $unit : '')
                                                : 'Rp ' . number_format((float) ($fVal['new'] ?? 0), 0, ',', '.');
                                        @endphp
                                        @if($isStock)
                                            <span class="audit-diff-chip" style="background: #f0fdf4; border-color: #86efac; color: #166534;">
                                                <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: inline-block; vertical-align: -1px; margin-right: 2px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                                <strong>{{ $fVal['label'] ?? $fKey }}:</strong> {{ $fVal['new'] }}
                                            </span>
                                        @else
                                            <span class="audit-diff-chip {{ $isQty ? 'audit-diff-chip-qty' : '' }}">
                                                <strong>{{ $fVal['label'] ?? $fKey }}:</strong> {{ $oldFormatted }} &rarr; {{ $newFormatted }}
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <span class="audit-user-badge">
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>{{ $log->created_by ?? 'System' }}</span>
                            </span>
                            @if($log->role_cd)
                                <div style="font-size: 0.675rem; color: #64748b; margin-top: 2px;">{{ str_replace('_', ' ', $log->role_cd) }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 2.5rem 1rem; text-align: center; color: #94a3b8;">
                            <div style="font-weight: 700; color: #64748b; font-size: 0.9rem;">Belum Ada Riwayat Penyesuaian</div>
                            <div style="font-size: 0.775rem; margin-top: 0.25rem;">Tidak ada catatan penyesuaian yang sesuai dengan hak akses peran akun Anda.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>

{{-- MODAL DIALOG AMBIL BATCH GUDANG LAIN (UNIVERSAL MULTI-BARANG) --}}
@include('produksi.partials.modal-alokasi-batch-material')

{{-- MODAL KONFIRMASI SIMPAN BERITA ACARA ADJUSTMENT HPP --}}
<div id="modalConfirmAdjustHpp" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.48); backdrop-filter: blur(2px); align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; max-width: 440px; width: 100%; box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.24); overflow: hidden;">
        <div style="padding: 1.1rem 1.25rem 0.9rem; display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; border-bottom: 1px solid #f1f5f9;">
            <div>
                <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #0f172a; letter-spacing: -0.01em;">Konfirmasi Penyesuaian HPP</h3>
                <div style="margin-top: 0.2rem; font-size: 0.775rem; color: #64748b; display: flex; align-items: center; gap: 0.4rem;">
                    <span style="font-family: ui-monospace, monospace; font-weight: 600; color: #334155;">{{ $produksi->produksi_no }}</span>
                    <span>&middot;</span>
                    <span id="confirmAdjChangedCount">0 Parameter Diubah</span>
                </div>
            </div>
            <button type="button" onclick="closeConfirmAdjustModal()" aria-label="Tutup" style="background: transparent; border: none; border-radius: 6px; width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; color: #64748b; cursor: pointer; font-size: 1.15rem; line-height: 1; flex-shrink: 0;">&times;</button>
        </div>

        <div style="padding: 0.25rem 1.25rem 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.65rem 0; border-bottom: 1px solid #f1f5f9; font-size: 0.825rem;">
                <span style="color: #64748b;">Total Biaya Produksi</span>
                <strong id="confirmAdjTotalBiaya" style="color: #0f172a; font-variant-numeric: tabular-nums;">Rp 0</strong>
            </div>
            <div id="confirmAdjTotalAlokasiRow" style="display: flex; justify-content: space-between; align-items: center; padding: 0.65rem 0; border-bottom: 1px solid #f1f5f9; font-size: 0.825rem;">
                <span style="color: #64748b;">Total Alokasi HPP</span>
                <strong id="confirmAdjTotalAlokasi" style="color: #0f172a; font-variant-numeric: tabular-nums;">Rp 0</strong>
            </div>
            <div id="confirmAdjSelisihRow" style="display: none; justify-content: space-between; align-items: center; padding: 0.65rem 0; border-bottom: 1px solid #f1f5f9; font-size: 0.825rem;">
                <span style="color: #64748b; display: inline-flex; align-items: center; gap: 0.4rem;">
                    <span>Selisih Alokasi</span>
                    <span style="font-size: 0.68rem; font-weight: 600; color: #475569; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 0.08rem 0.4rem; border-radius: 4px;">Belum Seimbang</span>
                </span>
                <strong id="confirmAdjSelisihVal" style="color: #0f172a; font-variant-numeric: tabular-nums;">Rp 0</strong>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.65rem 0; font-size: 0.825rem;">
                <span style="color: #64748b;">Estimasi HPP / Kg</span>
                <strong id="confirmAdjHppPerKg" style="color: #0f172a; font-variant-numeric: tabular-nums;">Rp 0 / kg</strong>
            </div>

            <div id="confirmAdjNoteBox" style="margin-top: 0.65rem; padding: 0.65rem 0.8rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.775rem; color: #475569; line-height: 1.45; display: flex; align-items: flex-start; gap: 0.5rem;">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #0f172a; flex-shrink: 0; margin-top: 1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span id="confirmAdjBalanceWarningText">Perubahan akan memperbarui Lembar HPP dan Kartu Stok Batch Gudang secara otomatis.</span>
            </div>
        </div>

        <div style="padding: 0.85rem 1.25rem; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 0.5rem; background: #ffffff;">
            <button type="button" id="btnCancelConfirmAdjust" onclick="closeConfirmAdjustModal()" style="padding: 0.48rem 0.95rem; font-size: 0.8125rem; font-weight: 600; color: #334155; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; cursor: pointer;">
                Batal
            </button>
            <button type="button" id="btnConfirmAdjustSubmit" onclick="proceedConfirmAdjustSubmit()" style="padding: 0.48rem 1.05rem; font-size: 0.8125rem; font-weight: 600; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; border-radius: 6px; cursor: pointer;">
                Simpan &amp; Terapkan
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @php
        $adjOutputItems = $produksi->outputs->map(function($o) {
            return [
                'output_id'  => $o->output_id,
                'qty_kg'     => (float) $o->qty_kg,
                'hpp_satuan' => round((float) ($o->hpp_satuan ?? 0), 2),
                'barang_nm'  => $o->barang?->barang_nm ?? $o->kategori_output,
            ];
        })->values()->all();
    @endphp
    <script>
        window.adjBatchesMap = {!! json_encode($availableBatchesMap ?? []) !!};
        window.adjBahanBakuBatchMap = {!! json_encode($produksi->bahan_baku_batch_map ?? []) !!};
        window.adjProdConfig = {
            totalWipQty: {{ (float) $produksi->total_wip_qty }},
            totalBiayaAwal: {{ (float) $produksi->total_biaya_produksi }},
            hppAwal: {{ (float) $produksi->hpp_per_kg }},
            singkongQtyAwal: {{ (float) ($produksi->singkong_qty ?? 0) }},
            kulitanQtyAwal: {{ (float) ($produksi->kulitan_qty ?? 0) }},
            minyakQtyAwal: {{ $resolvedMinyakQty }},
            bumbuQtyAwal: {{ $resolvedBumbuQty }},
            kartonBaruQtyAwal: {{ (float) ($produksi->karton_baru_qty ?? 0) }},
            kartonBekasQtyAwal: {{ (float) ($produksi->karton_bekas_qty ?? 0) }},
            plastikHdQtyAwal: {{ $resolvedPlastikHdQty }},
            lakbanBesarQtyAwal: {{ $resolvedLakbanBesarQty }},
            lakbanKecilQtyAwal: {{ $resolvedLakbanKecilQty }},
            taliRafiaQtyAwal: {{ $resolvedTaliRafiaQty }},
            cngMmbtuAwal: {{ (float) ($produksi->cng_mmbtu ?? 0) }},
            tkJumlahOrgAwal: {{ (int) ($produksi->tk_jumlah_org ?? 0) }},
            sarungTanganPlastikQtyAwal: {{ (float) ($produksi->sarung_tangan_plastik_qty ?? 0) }},
            sarungTanganKainQtyAwal: {{ (float) ($produksi->sarung_tangan_kain_qty ?? 0) }},
            rendemenAwal: {{ (float) ($produksi->rendemen_persen ?? 0) }},
            outputItems: {!! json_encode($adjOutputItems) !!},
            unitPrices: {!! json_encode($unitPrices) !!},
            
            // 1. Bahan Baku Langsung
            singkong_nilai: {{ round((float) $produksi->singkong_nilai) }},
            minyak_nilai: {{ round((float) $produksi->minyak_nilai) }},
            bumbu_nilai: {{ round((float) $produksi->bumbu_nilai) }},

            // 2. Kemasan & Packing
            karton_baru_nilai: {{ round((float) $produksi->karton_baru_nilai) }},
            karton_bekas_nilai: {{ round((float) $produksi->karton_bekas_nilai) }},
            plastik_hd_nilai: {{ round((float) $produksi->plastik_hd_nilai) }},
            lakban_besar_nilai: {{ round((float) $produksi->lakban_besar_nilai) }},
            lakban_kecil_nilai: {{ round((float) $produksi->lakban_kecil_nilai) }},
            tali_rafia_nilai: {{ round((float) $produksi->tali_rafia_nilai) }},

            // 3. Tenaga Kerja & Energi
            tk_total_nilai: {{ round((float) $produksi->tk_total_nilai) }},
            cng_nilai: {{ round((float) $produksi->cng_nilai) }},
            listrik_air_telp_nilai: {{ round((float) $produksi->listrik_air_telp_nilai) }},

            // 4. Overhead Pabrik (FOH)
            pemeliharaan_mesin_nilai: {{ round((float) $produksi->pemeliharaan_mesin_nilai) }},
            qc_pengawasan_nilai: {{ round((float) $produksi->qc_pengawasan_nilai) }},
            penyusutan_mesin_nilai: {{ round((float) $produksi->penyusutan_mesin_nilai) }},
            sarung_tangan_plastik_nilai: {{ round((float) $produksi->sarung_tangan_plastik_nilai) }},
            sarung_tangan_kain_nilai: {{ round((float) $produksi->sarung_tangan_kain_nilai) }},
            fotocopy_nilai: {{ round((float) $produksi->fotocopy_nilai) }},
            limbah_padat_nilai: {{ round((float) $produksi->limbah_padat_nilai) }},
            limbah_kimia_nilai: {{ round((float) $produksi->limbah_kimia_nilai) }},
        };
    </script>
    <script src="{{ asset('js/produksi/produksi-adjust.js') }}?v={{ filemtime(public_path('js/produksi/produksi-adjust.js')) }}"></script>
    <script>
        window.toggleZeroComponents = function (btn) {
            const showing = btn.dataset.showing === '1';
            const nextState = !showing;
            btn.dataset.showing = nextState ? '1' : '0';
            document.querySelectorAll('tr[data-zero-component="true"]').forEach(tr => {
                if (nextState) {
                    tr.removeAttribute('data-hidden-initial');
                    tr.style.display = '';
                } else {
                    tr.setAttribute('data-hidden-initial', 'true');
                    tr.style.display = 'none';
                }
            });
            btn.textContent = nextState ? 'Sembunyikan Komponen 0' : '+ Komponen Lain ({{ $hiddenZeroCount }})';
        };
    </script>
@endpush

@extends('layouts.executive')

@section('title', 'Detail HPP Terpadu - ' . $produksi->produksi_no)

@section('content')
<link rel="stylesheet" href="{{ asset('css/gudang/po/po-review.css') }}?v={{ filemtime(public_path('css/gudang/po/po-review.css')) }}">
<link rel="stylesheet" href="{{ asset('css/produksi/hpp/hpp-terpadu.css') }}?v={{ filemtime(public_path('css/produksi/hpp/hpp-terpadu.css')) }}">
<style>
    .terpadu-grid-table th { text-align: left !important; }
    .terpadu-grid-table th.text-right, .terpadu-grid-table td.text-right { text-align: right !important; }
    .terpadu-grid-table th.text-center, .terpadu-grid-table td.text-center { text-align: center !important; }
    .terpadu-exec-wrap { max-width: 100%; padding: 0 0 2rem; }
    .terpadu-exec-wrap .mac-doc-title-block h1 { font-size: 1.18rem; }
    .terpadu-exec-wrap .terpadu-executive-ribbon,
    .terpadu-exec-wrap .terpadu-sheet {
        border-radius: 14px;
        border-color: #e4e4e7;
    }
    .terpadu-exec-meta-card {
        background: #ffffff;
        border: 1px solid #e4e4e7;
        border-radius: 14px;
        padding: 0.9rem 1.2rem;
        margin-bottom: 1.15rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
    }
    .terpadu-exec-chip-pending {
        background: #fef3c7;
        border-color: #fde68a;
        color: #92400e;
    }
    @media print {
        .no-print { display: none !important; }
        .terpadu-exec-wrap { padding-bottom: 0 !important; }
    }
</style>

@php
    $tglCarbon = Carbon\Carbon::parse($produksi->produksi_tgl)->locale('id');
    $pabrikCd = strtoupper(trim((string) ($produksi->lokasi_pabrik ?? 'MFI')));
    $isBmb = in_array($pabrikCd, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
    $pabrikLabel = $isBmb ? 'CV Bahtera Mandiri Bersama (BMB)' : 'PT Mirasa Food Industry (MFI)';
    $pabrikParam = $isBmb ? 'BMB' : 'MFI';
    $isShiftB = strtoupper(trim((string) ($produksi->shift_cd ?? 'A'))) === 'B';
    $isIfm = str_contains(strtoupper((string) ($produksi->lini_produksi ?? '')), 'IFM') || str_contains(strtoupper((string) ($produksi->lini_produksi ?? '')), 'IFL');

    $sTipeTerpadu = strtoupper((string) ($singkong_tipe ?? 'KULIT'));
    $isKupasTerpadu = $sTipeTerpadu === 'KUPAS';
    $isCampurTerpadu = $sTipeTerpadu === 'CAMPUR';
    $rKulitTerpadu = (float) ($rendemen_kulit_persen ?? $rendemen_persen ?? 0);
    $rKupasTerpadu = (float) ($rendemen_kupas_persen ?? 0);
    $activeRendemenTerpadu = $isKupasTerpadu ? $rKupasTerpadu : $rKulitTerpadu;
    $rendemenColorTerpadu = $isKupasTerpadu
        ? ($activeRendemenTerpadu >= 44 ? '#059669' : ($activeRendemenTerpadu >= 40 ? '#d97706' : '#dc2626'))
        : ($activeRendemenTerpadu >= 33 ? '#059669' : ($activeRendemenTerpadu >= 30 ? '#d97706' : '#dc2626'));

    $visibleBahanItems = collect($bahan_baku_items ?? [])->filter(fn($b) => (float) ($b['subtotal'] ?? 0) > 0)->values();
@endphp

<div class="terpadu-container terpadu-exec-wrap">
    {{-- HEADER STANDAR PORTAL ATASAN (SELARAS DETAIL PO / SO / RETUR) --}}
    <div class="mac-review-header no-print">
        <div class="mac-header-left">
            <a href="{{ route('gudang.po.approval_center.hpp', ['pabrik' => $pabrikParam, 'tahun' => $tglCarbon->year, 'bulan' => $tglCarbon->month]) }}" class="btn-mac-back">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Laporan HPP Terpadu</span>
            </a>

            <div class="mac-doc-title-block">
                <h1>
                    <span>{{ $produksi->produksi_no }}</span>
                </h1>
            </div>

            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                <span class="mac-status-chip">{{ $pabrikLabel }}</span>
                <span class="mac-status-chip">Shift {{ strtoupper($produksi->shift_cd ?: 'A') }} &bull; {{ $produksi->lini_produksi ?: 'Produksi Manual' }}</span>
                @if(count($packaging_branches ?? []) > 0)
                    <span class="mac-status-chip approved">
                        &#10003; Terkemas ({{ count($packaging_branches) }} Dokumen)
                    </span>
                @else
                    <span class="mac-status-chip terpadu-exec-chip-pending">
                        &#9679; Belum Dikemas
                    </span>
                @endif
            </div>
        </div>

        <div class="mac-header-right">
            <a href="{{ route('gudang.po.approval_center.hpp_export_pdf', $produksi->produksi_id) }}" target="_blank" rel="noopener" class="btn-mac-back" style="background: #18181b; color: #ffffff; border-color: #18181b;">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak PDF HPP Terpadu</span>
            </a>
        </div>
    </div>

    {{-- METADATA RINGKAS & SWITCHER SHIFT / LINI --}}
    <div class="terpadu-exec-meta-card">
        <div class="terpadu-meta-row" style="margin-top: 0;">
            <span class="terpadu-meta-item">
                <strong>Tanggal Produksi:</strong> {{ $tglCarbon->translatedFormat('l, d F Y') }}
            </span>
            <span class="terpadu-meta-divider">&bull;</span>
            <span class="terpadu-meta-item">
                <strong>Gudang Asal:</strong> {{ $produksi->gudang?->gudang_nm ?? ($isBmb ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry') }}
            </span>
            <span class="terpadu-meta-divider">&bull;</span>
            <span class="terpadu-meta-item">
                <strong>Nomor Batch WIP:</strong> <code style="font-size: 0.8rem; font-weight: 700; color: #0f172a;">{{ $produksi->batch_wip_no ?: '-' }}</code>
            </span>
        </div>

        {{-- SWITCHER SHIFT / LINI HARI YANG SAMA --}}
        @if(count($sibling_spks ?? []) > 1)
            <div class="terpadu-switcher-bar no-print">
                <div class="terpadu-switcher-header">
                    <div style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.75rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        <span>Lini &amp; Dokumen Lain Hari Ini ({{ $tglCarbon->format('d/m/Y') }}):</span>
                    </div>
                    <span style="font-size: 0.7rem; color: #64748b; background: #f8fafc; padding: 0.15rem 0.5rem; border-radius: 4px; border: 1px solid #e2e8f0;">
                        Klik kartu untuk beralih shift / lini
                    </span>
                </div>
                <div class="terpadu-switcher-grid">
                    @foreach($sibling_spks as $sib)
                        @php $isSibBmb = ($sib['lokasi_pabrik'] ?? '') === 'BMB'; @endphp
                        @if($sib['is_current'])
                            <div class="terpadu-switch-card active {{ $isSibBmb ? 'card-bmb' : 'card-mfi' }}">
                                <div class="switch-card-top">
                                    <div class="switch-card-title">
                                        <span class="switch-card-badge {{ $isSibBmb ? 'badge-bmb' : 'badge-mfi' }}">{{ $sib['lokasi_pabrik'] }}</span>
                                        <strong>{{ $sib['line_title'] }}</strong>
                                    </div>
                                    <span class="switch-card-active-label">Sedang Dilihat</span>
                                </div>
                                <div class="switch-card-meta">
                                    <span class="switch-card-spk">#{{ $sib['produksi_no'] }}</span>
                                    <span class="meta-sep">&bull;</span>
                                    <span>{{ number_format($sib['total_wip_qty'] ?? 0, 0, ',', '.') }} kg WIP</span>
                                    <span class="meta-sep">&bull;</span>
                                    <span class="switch-card-hpp">Rp {{ number_format($sib['hpp_per_kg'], 0, ',', '.') }}/kg</span>
                                </div>
                            </div>
                        @else
                            <a href="{{ route('gudang.po.approval_center.hpp_show', $sib['produksi_id']) }}" class="terpadu-switch-card {{ $isSibBmb ? 'card-bmb' : 'card-mfi' }}">
                                <div class="switch-card-top">
                                    <div class="switch-card-title">
                                        <span class="switch-card-badge {{ $isSibBmb ? 'badge-bmb' : 'badge-mfi' }}">{{ $sib['lokasi_pabrik'] }}</span>
                                        <strong>{{ $sib['line_title'] }}</strong>
                                    </div>
                                    <span class="switch-card-hint">Beralih &rarr;</span>
                                </div>
                                <div class="switch-card-meta">
                                    <span class="switch-card-spk">#{{ $sib['produksi_no'] }}</span>
                                    <span class="meta-sep">&bull;</span>
                                    <span>{{ number_format($sib['total_wip_qty'] ?? 0, 0, ',', '.') }} kg WIP</span>
                                    <span class="meta-sep">&bull;</span>
                                    <span class="switch-card-hpp">Rp {{ number_format($sib['hpp_per_kg'], 0, ',', '.') }}/kg</span>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- 4 KPI MULTI-LEVEL ROLLUP (TANPA HITUNG GANDA) --}}
    <div class="terpadu-executive-ribbon">
        <div class="terpadu-metric-cell">
            <span class="terpadu-metric-caption">1. Biaya Pengolahan (WIP)</span>
            <span class="terpadu-metric-value">Rp {{ number_format($total_dapur_nilai, 0, ',', '.') }}</span>
            <span class="terpadu-metric-sub">Output: <strong>{{ number_format($total_wip_kg_produced, 2, ',', '.') }} Kg</strong> Curah</span>
        </div>
        <div class="terpadu-metric-cell">
            <span class="terpadu-metric-caption">2. Tambahan Biaya Kemas</span>
            <span class="terpadu-metric-value">Rp {{ number_format($total_biaya_tambahan_kemas ?? 0, 0, ',', '.') }}</span>
            <span class="terpadu-metric-sub">Kemasan &amp; Upah Packing ({{ count($packaging_branches ?? []) }} Dokumen)</span>
        </div>
        <div class="terpadu-metric-cell highlight-pabrik">
            @if(count($packaging_branches ?? []) > 0)
                <span class="terpadu-metric-caption">3. Total HPP Barang Jadi (FG)</span>
                <span class="terpadu-metric-value" style="color: #0f172a;">Rp {{ number_format($total_biaya_kemas_kumulatif, 0, ',', '.') }}</span>
                <span class="terpadu-metric-sub">
                    <strong>{{ number_format($total_hasil_karton_kumulatif, 0, ',', '.') }} Karton</strong> ({{ number_format($total_hasil_pcs_kumulatif, 0, ',', '.') }} Pcs)
                    @if(($total_sisa_wip_nilai ?? 0) > 0)
                        &bull; Sisa WIP: Rp {{ number_format($total_sisa_wip_nilai, 0, ',', '.') }}
                    @endif
                </span>
            @else
                <span class="terpadu-metric-caption">3. Total Biaya Pabrik</span>
                <span class="terpadu-metric-value" style="color: #0f172a;">Rp {{ number_format($grand_total_biaya_pabrik, 0, ',', '.') }}</span>
                <span class="terpadu-metric-sub">100% masih tersimpan di Gudang WIP</span>
            @endif
        </div>
        <div class="terpadu-metric-cell">
            <span class="terpadu-metric-caption">Rasio Rendemen</span>
            <span class="terpadu-metric-value" style="color: {{ $rendemenColorTerpadu }};">
                {{ number_format($activeRendemenTerpadu, 2, ',', '.') }}%
                <small style="font-size: 0.7rem; font-weight: 600; color: #64748b;">({{ $isCampurTerpadu ? 'Setara Kulit' : ($isKupasTerpadu ? 'Kupas' : 'Kulit') }})</small>
            </span>
            <span class="terpadu-metric-sub">
                @if($isCampurTerpadu)
                    Campur &bull; Setara Kupas: {{ number_format($rKupasTerpadu, 2, ',', '.') }}%
                @elseif($isKupasTerpadu)
                    Target: 44&ndash;45% &bull; Setara Kulit: {{ number_format($rKulitTerpadu, 2, ',', '.') }}%
                @else
                    Target Standar: &ge; 33,0%
                @endif
            </span>
        </div>
    </div>

    {{-- TAHAP 1: BIAYA PRODUKSI (WIP) --}}
    <div class="terpadu-sheet">
        <div class="terpadu-sheet-header">
            <div class="terpadu-sheet-title">
                <span class="terpadu-sheet-badge badge-phase-1">Tahap 1</span>
                <span>Biaya Produksi (WIP)</span>
            </div>
            @if($produksi->pemakaianBahan)
                <span style="font-size: 0.75rem; color: #475569; font-weight: 600;">
                    BPPB Gudang: <strong style="font-family: monospace; color: #0f172a;">#{{ $produksi->pemakaianBahan->pakai_no }}</strong>
                </span>
            @endif
        </div>
        <div class="terpadu-sheet-body">
            <table class="terpadu-grid-table">
                <thead>
                    <tr>
                        <th style="width: 34%;">Nama Bahan Baku Mentah</th>
                        <th style="width: 15%;">Kategori</th>
                        <th style="width: 15%;">Batch Gudang</th>
                        <th style="width: 12%;" class="text-right">Qty Keluar</th>
                        <th style="width: 12%;" class="text-right">Harga Satuan</th>
                        <th style="width: 12%;" class="text-right">Subtotal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($visibleBahanItems as $b)
                        <tr>
                            <td>
                                <strong style="color: #0f172a;">{{ $b['barang_nm'] ?? '-' }}</strong>
                                <span style="font-size: 0.7rem; color: #64748b; font-family: monospace; display: block;">{{ $b['barang_cd'] ?? '-' }}</span>
                            </td>
                            <td><span style="font-size: 0.72rem; font-weight: 600; color: #475569;">{{ $b['kategori'] ?? '-' }}</span></td>
                            <td><code style="font-size: 0.72rem; color: #475569;">{{ $b['batch_no'] ?: '-' }}</code></td>
                            <td class="text-right num-val">{{ number_format((float) ($b['qty'] ?? 0), 2, ',', '.') }} {{ $b['satuan'] ?? '' }}</td>
                            <td class="text-right num-val">Rp {{ number_format((float) ($b['harga_satuan'] ?? 0), 2, ',', '.') }}</td>
                            <td class="text-right num-val"><strong>Rp {{ number_format((float) ($b['subtotal'] ?? 0), 0, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 1.25rem; color: #64748b;">Tidak ada rincian bahan baku tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-right" style="color: #475569;">Subtotal Bahan Baku &amp; Penolong:</td>
                        <td class="text-right num-val">Rp {{ number_format($total_bahan_nilai, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-right" style="color: #475569;">(+) Biaya Energi Gas CNG:</td>
                        <td class="text-right num-val">Rp {{ number_format($cng_nilai, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-right" style="color: #475569;">(+) Biaya Tenaga Kerja Langsung (BTKL):</td>
                        <td class="text-right num-val">Rp {{ number_format($upah_dapur_nilai, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="background: #f8fafc; border-top: 1px solid #cbd5e1;">
                        <td colspan="5" class="text-right" style="font-weight: 800; color: #0f172a;">= TOTAL BIAYA PENGOLAHAN (WIP):</td>
                        <td class="text-right num-val" style="font-weight: 800; color: #0f172a;">Rp {{ number_format($total_dapur_nilai, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>

            {{-- Hasil Timbangan Curah Masak (WIP Outputs) --}}
            @if(!empty($outputs_list))
                <div class="terpadu-sub-title">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                    <span>Hasil Timbangan Produk (WIP Output)</span>
                </div>

                <table class="terpadu-grid-table">
                    <thead>
                        <tr>
                            <th style="width: 25%;">Varian Output Curah</th>
                            <th style="width: 15%;">Batch WIP</th>
                            <th style="width: 12%;" class="text-right">Timbangan Qty</th>
                            <th style="width: 10%;" class="text-right">Porsi</th>
                            <th style="width: 13%;" class="text-right">HPP WIP / Kg</th>
                            <th style="width: 13%;" class="text-right">Total Nilai Curah</th>
                            <th style="width: 12%;" class="text-center">Pengemasan</th>
                        </tr>
                    </thead>
                    @php
                        $sumOutputQtyKg = (float) collect($outputs_list)->sum('qty_kg');
                    @endphp
                    <tbody>
                        @foreach($outputs_list as $outItem)
                            <tr>
                                @php $outGrade = strtoupper((string) ($outItem['grade_cd'] ?? 'RILIS')); @endphp
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                        <strong style="color: #0f172a;">{{ $outItem['barang_nm'] }}</strong>
                                        @if ($outGrade === 'KW2')
                                            <span style="display: inline-block; padding: 1px 6px; border-radius: 5px; font-size: 0.66rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">KW 2</span>
                                        @elseif ($outGrade === 'HOLD')
                                            <span style="display: inline-block; padding: 1px 6px; border-radius: 5px; font-size: 0.66rem; font-weight: 700; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">HOLD</span>
                                        @elseif ($outGrade === 'AFKIR')
                                            <span style="display: inline-block; padding: 1px 6px; border-radius: 5px; font-size: 0.66rem; font-weight: 700; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">AFKIR</span>
                                        @endif
                                    </div>
                                    <span style="font-size: 0.7rem; color: #64748b; display: block; text-transform: capitalize;">Kategori: {{ $outItem['kategori_output'] }}</span>
                                </td>
                                <td>
                                    <code style="font-size: 0.75rem; font-weight: 700; color: #0f172a;">{{ $outItem['batch_no'] }}</code>
                                </td>
                                <td class="text-right num-val" style="font-size: 0.875rem;">
                                    {{ number_format($outItem['qty_kg'], 2, ',', '.') }} kg
                                </td>
                                <td class="text-right num-val">
                                    @php
                                        $outPorsi = $sumOutputQtyKg > 0
                                            ? round(((float) ($outItem['qty_kg'] ?? 0) / $sumOutputQtyKg) * 100, 2)
                                            : 0;
                                    @endphp
                                    {{ number_format($outPorsi, 2, ',', '.') }}%
                                </td>
                                <td class="text-right num-val" style="color: #0f172a; font-weight: 700;">
                                    Rp {{ number_format($outItem['hpp_per_kg'], 2, ',', '.') }}
                                </td>
                                <td class="text-right num-val" style="font-weight: 700;">
                                    Rp {{ number_format($outItem['subtotal_nilai'], 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    @if($outItem['is_fully_packed'])
                                        <span class="status-pill success" title="Seluruh timbangan curah sudah diserap kemasan">
                                            <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            <span>Terserap 100%</span>
                                        </span>
                                    @elseif($outItem['consumed_kg'] > 0)
                                        <span class="status-pill info" title="Sebagian curah telah dikemas">
                                            <span>Dikemas {{ number_format($outItem['consumed_kg'], 1, ',', '.') }} kg</span>
                                        </span>
                                    @else
                                        <span class="status-pill warning" title="Curah belum diproses kemas">
                                            <span>Belum Dikemas</span>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    {{-- TAHAP 2: REALISASI PENGEMASAN BARANG JADI (FG) --}}
    <div class="terpadu-sheet">
        <div class="terpadu-sheet-header">
            <div class="terpadu-sheet-title">
                <span class="terpadu-sheet-badge badge-phase-2">Tahap 2</span>
                <span>Realisasi Pengemasan Barang Jadi (Finish Goods / FG)</span>
            </div>
            <span style="font-size: 0.75rem; color: #475569; font-weight: 600;">
                {{ count($packaging_branches ?? []) }} Dokumen Kemas Terhubung
            </span>
        </div>
        <div class="terpadu-sheet-body">
            @if(count($packaging_branches ?? []) > 0)
                <table class="terpadu-grid-table">
                    <thead>
                        <tr>
                            <th style="width: 14%;">No. Kemas &amp; Tgl</th>
                            <th style="width: 18%;">Produk Barang Jadi (FG)</th>
                            <th style="width: 11%;">Batch &amp; Exp</th>
                            <th style="width: 10%;" class="text-right">WIP Diserap</th>
                            <th style="width: 9%;" class="text-right">Bahan Kemas</th>
                            <th style="width: 8%;" class="text-right">Upah Kemas</th>
                            <th style="width: 9%;" class="text-right">Total Kemas</th>
                            <th style="width: 9%;" class="text-right">Hasil Jadi</th>
                            <th style="width: 8%;" class="text-right">HPP / Karton</th>
                            <th style="width: 8%;" class="text-right">HPP / Pcs</th>
                            <th style="width: 6%;" class="text-center no-print">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($packaging_branches as $pb)
                            @php
                                $detailRowId = 'exec-detail-pack-' . $pb['pack_id'];
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('gudang.po.approval_center.hpp_fg_show', $pb['pack_id']) }}" style="font-weight: 700; color: #0284c7; text-decoration: none;" title="Buka Detail HPP Kemas">
                                        {{ $pb['pack_no'] }}
                                    </a>
                                    <span style="display: block; font-size: 0.7rem; color: #64748b;">{{ !empty($pb['pack_tgl']) ? \Carbon\Carbon::parse($pb['pack_tgl'])->format('d/m/Y') : '-' }} (Shift {{ $pb['shift'] ?? 'A' }})</span>
                                </td>
                                <td>
                                    @php
                                        $pbIsKw2 = collect($pb['wip_taken'] ?? [])->contains(fn ($wt) => !empty($wt['is_kw2']))
                                            || str_contains(strtoupper((string) ($pb['barang_jadi_nm'] ?? '')), 'KW 2');
                                    @endphp
                                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                        <strong style="color: #0f172a;">{{ $pb['barang_jadi_nm'] ?? '-' }}</strong>
                                        @if ($pbIsKw2)
                                            <span style="display: inline-block; padding: 1px 6px; border-radius: 5px; font-size: 0.65rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">KW 2</span>
                                        @endif
                                    </div>
                                    <span style="display: block; font-size: 0.7rem; color: #64748b; font-family: monospace;">{{ $pb['barang_jadi_cd'] ?? '-' }}</span>
                                </td>
                                <td>
                                    <code style="font-size: 0.75rem; color: #475569; font-weight: 700;">{{ $pb['batch_no'] ?: '-' }}</code>
                                    @if(!empty($pb['expired_tgl']))
                                        <span style="display: block; font-size: 0.685rem; color: #64748b;">Exp: {{ \Carbon\Carbon::parse($pb['expired_tgl'])->format('d/m/y') }}</span>
                                    @endif
                                </td>
                                <td class="text-right num-val">Rp {{ number_format((float) ($pb['total_biaya_wip'] ?? 0), 0, ',', '.') }}</td>
                                <td class="text-right num-val" style="color: #64748b;">Rp {{ number_format((float) ($pb['total_biaya_kemasan'] ?? 0), 0, ',', '.') }}</td>
                                <td class="text-right num-val" style="color: #64748b;">Rp {{ number_format((float) ($pb['total_biaya_tenaga_kerja'] ?? 0), 0, ',', '.') }}</td>
                                <td class="text-right num-val" style="font-weight: 700; color: #0f172a;">Rp {{ number_format((float) ($pb['total_biaya_produksi'] ?? 0), 0, ',', '.') }}</td>
                                <td class="text-right num-val">
                                    <strong style="color: #0f172a;">{{ number_format((float) ($pb['hasil_karton_qty'] ?? 0), 0, ',', '.') }}</strong> ktn
                                    <span style="display: block; font-size: 0.7rem; color: #64748b;">{{ number_format((float) ($pb['hasil_pcs_qty'] ?? 0), 0, ',', '.') }} pcs</span>
                                </td>
                                <td class="text-right num-val" style="font-weight: 800; color: #0f172a;">Rp {{ number_format((float) ($pb['hpp_per_karton'] ?? 0), 0, ',', '.') }}</td>
                                <td class="text-right num-val" style="font-weight: 800; color: #334155;">Rp {{ number_format((float) ($pb['hpp_per_pcs'] ?? 0), 2, ',', '.') }}</td>
                                <td class="text-center no-print">
                                    <button type="button" class="btn-toggle-drilldown" onclick="toggleExecPackDrilldown('{{ $detailRowId }}', this)">
                                        <span>Rincian</span>
                                        <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                </td>
                            </tr>
                            <tr id="{{ $detailRowId }}" class="packaging-detail-row" style="display: none;">
                                <td colspan="11" style="padding: 0;">
                                    <div class="packaging-detail-container">
                                        <div class="detail-table-card">
                                            <div class="detail-table-card-header">
                                                <span>Curah WIP yang Diserap</span>
                                                <span>Subtotal: Rp {{ number_format((float) ($pb['total_biaya_wip'] ?? 0), 0, ',', '.') }}</span>
                                            </div>
                                            <table class="terpadu-grid-table" style="font-size: 0.775rem;">
                                                <thead>
                                                    <tr>
                                                        <th>Nama Barang Curah</th>
                                                        <th class="text-right">Qty Ambil</th>
                                                        <th class="text-right">Harga WIP/Kg</th>
                                                        <th class="text-right">Subtotal</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($pb['wip_taken'] ?? [] as $wItem)
                                                        <tr>
                                                            <td>
                                                                {{ $wItem['barang_nm'] }}
                                                                @if (!empty($wItem['is_kw2']))
                                                                    <span style="display: inline-block; padding: 1px 5px; border-radius: 4px; font-size: 0.64rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; margin-left: 4px;">KW 2</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-right num-val">{{ number_format((float) ($wItem['qty'] ?? 0), 2, ',', '.') }} {{ $wItem['satuan'] ?? '' }}</td>
                                                            <td class="text-right num-val">Rp {{ number_format((float) ($wItem['harga_satuan'] ?? 0), 2, ',', '.') }}</td>
                                                            <td class="text-right num-val" style="font-weight: 700;">Rp {{ number_format((float) ($wItem['subtotal_nilai'] ?? 0), 0, ',', '.') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr><td colspan="4" class="text-center" style="color: #94a3b8;">Tidak ada data penyerapan WIP.</td></tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="detail-table-card">
                                            <div class="detail-table-card-header">
                                                <span>Bumbu &amp; Bahan Kemas Penolong</span>
                                                <span>Subtotal: Rp {{ number_format((float) ($pb['total_biaya_kemasan'] ?? 0), 0, ',', '.') }}</span>
                                            </div>
                                            <table class="terpadu-grid-table" style="font-size: 0.775rem;">
                                                <thead>
                                                    <tr>
                                                        <th>Material Kemas</th>
                                                        <th class="text-right">Qty Pakai</th>
                                                        <th class="text-right">Harga Satuan</th>
                                                        <th class="text-right">Subtotal</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($pb['kemasan_materials'] ?? [] as $kItem)
                                                        @php
                                                            $kKat = strtoupper((string) ($kItem['kategori_bahan'] ?? ''));
                                                            $kNmUpper = strtoupper((string) ($kItem['barang_nm'] ?? ''));
                                                            $isSeasoningK = in_array($kKat, ['BUMBU', 'SEASONING'], true) || str_contains($kNmUpper, 'SEASONING') || str_contains($kNmUpper, 'BUMBU');
                                                        @endphp
                                                        <tr>
                                                            <td>
                                                                <span>{{ $kItem['barang_nm'] }}</span>
                                                                @if($isSeasoningK)
                                                                    <span style="display: inline-flex; align-items: center; padding: 0.08rem 0.42rem; border-radius: 5px; font-size: 0.65rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; margin-left: 0.35rem; vertical-align: middle;">Seasoning</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-right num-val">{{ number_format((float) ($kItem['qty'] ?? 0), 2, ',', '.') }} {{ $kItem['satuan'] ?? '' }}</td>
                                                            <td class="text-right num-val">Rp {{ number_format((float) ($kItem['harga_satuan'] ?? 0), 0, ',', '.') }}</td>
                                                            <td class="text-right num-val" style="font-weight: 700;">Rp {{ number_format((float) ($kItem['subtotal_nilai'] ?? 0), 0, ',', '.') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr><td colspan="4" class="text-center" style="color: #94a3b8;">Tidak ada data bahan kemas.</td></tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" class="text-right" style="color: #334155;">Total Akumulasi HPP Barang Jadi (FG):</td>
                            <td class="text-right num-val" style="color: #0f172a;">Rp {{ number_format($total_biaya_kemas_kumulatif, 0, ',', '.') }}</td>
                            <td class="text-right num-val" style="color: #0f172a;">{{ number_format($total_hasil_karton_kumulatif, 0, ',', '.') }} ktn</td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                </table>
            @else
                <div style="padding: 1.5rem; text-align: center; color: #64748b; font-size: 0.825rem;">
                    Belum ada dokumen pengemasan barang jadi (FG) yang terhubung ke batch ini.
                </div>
            @endif

            {{-- SISA WIP BELUM DIKEMAS --}}
            @php
                $sisaList = collect($outputs_list ?? [])->filter(fn($o) => ($o['remaining_kg'] ?? 0) > 0.01)->values();
            @endphp
            @if($sisaList->count() > 0)
                @foreach($sisaList as $sisa)
                    @php
                        $estVal = round(($sisa['remaining_kg'] ?? 0) * ($sisa['hpp_per_kg'] ?? 0));
                    @endphp
                    <div class="terpadu-transit-strip" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="terpadu-transit-info">
                            <div class="terpadu-transit-icon" style="background: #f1f5f9; border-color: #cbd5e1; color: #475569;">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6l4 2"/></svg>
                            </div>
                            <div>
                                <strong style="font-size: 0.8125rem; color: #0f172a; display: block;">
                                    Sisa Curah WIP Belum Dikemas: {{ $sisa['barang_nm'] }}
                                </strong>
                                <span style="font-size: 0.735rem; color: #475569;">
                                    Tersisa <strong style="color: #0f172a;">{{ number_format($sisa['remaining_kg'], 2, ',', '.') }} kg</strong>
                                    (Nilai: <strong style="color: #0f172a;">Rp {{ number_format($estVal, 0, ',', '.') }}</strong>) tersimpan di Gudang WIP (Batch: {{ $sisa['batch_no'] ?? ($produksi->batch_wip_no ?: '-') }}).
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- RIWAYAT REVISI / ADJUSTMENT HPP (JIKA ADA) --}}
    @if(isset($adjustmentLogs) && $adjustmentLogs->count() > 0)
        <div class="terpadu-sheet">
            <div class="terpadu-sheet-header">
                <div class="terpadu-sheet-title">
                    <span class="terpadu-sheet-badge badge-phase-1">Audit</span>
                    <span>Riwayat Revisi / Adjustment HPP ({{ $adjustmentLogs->count() }} Revisi)</span>
                </div>
            </div>
            <div class="terpadu-sheet-body">
                <table class="terpadu-grid-table">
                    <thead>
                        <tr>
                            <th style="width: 155px;">No. Berita Acara &amp; Waktu</th>
                            <th style="width: 95px;">Komponen</th>
                            <th class="text-right" style="width: 175px;">Biaya Total Revisi</th>
                            <th class="text-right" style="width: 175px;">HPP / Kg Revisi</th>
                            <th>Alasan Penyesuaian</th>
                            <th style="width: 135px;">Operator</th>
                            <th class="text-center" style="width: 95px;">Rincian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($adjustmentLogs as $logIdx => $log)
                            @php
                                $selisihBiaya = (float) ($log->selisih_biaya ?? ((float)$log->total_biaya_sesudah - (float)($log->total_biaya_sebelum ?? 0)));
                                $selisihHpp = (float) ($log->selisih_hpp ?? ((float)$log->hpp_sesudah - (float)($log->hpp_sebelum ?? 0)));
                                $isBiayaChanged = abs($selisihBiaya) >= 1;
                                $isHppChanged = abs($selisihHpp) >= 0.01;

                                $alasanRaw = $log->alasan_txt ?? '-';
                                $cleanAlasan = trim(preg_replace('/\[Ref:\s*[^\]]+\]\s*/i', '', $alasanRaw)) ?: $alasanRaw;

                                $filteredChanges = [];
                                if (!empty($log->perubahan_field_json) && is_array($log->perubahan_field_json)) {
                                    foreach ($log->perubahan_field_json as $fKey => $fVal) {
                                        $isStock = isset($fVal['type']) && $fVal['type'] === 'STOCK_DEDUCTION';
                                        $isQtyItem = isset($fVal['type']) && $fVal['type'] === 'QUANTITY';
                                        $oldV = (float) ($fVal['old_subtotal'] ?? $fVal['old'] ?? 0);
                                        $newV = (float) ($fVal['new_subtotal'] ?? $fVal['new'] ?? 0);
                                        $minDiff = $isQtyItem ? 0.01 : 1.0;
                                        if ($isStock || abs($newV - $oldV) >= $minDiff) {
                                            $filteredChanges[$fKey] = $fVal;
                                        }
                                    }
                                }
                                $detailRowId = 'exec-wip-adj-detail-' . ($log->adj_id ?? $logIdx);
                            @endphp
                            <tr>
                                <td>
                                    <strong style="font-variant-numeric: tabular-nums; color: #0f172a;">{{ $log->adj_no }}</strong>
                                    <span style="display: block; font-size: 0.7rem; color: #64748b;">
                                        {{ \Carbon\Carbon::parse($log->adj_tgl)->format('d/m/Y') }}@if($log->created_at) &bull; {{ $log->created_at->format('H:i') }} WIB @endif
                                    </span>
                                </td>
                                <td><span class="terpadu-badge">{{ $log->kategori_komponen ?: 'MULTI' }}</span></td>
                                <td class="text-right num-val">
                                    <strong>Rp {{ number_format($log->total_biaya_sesudah, 0, ',', '.') }}</strong>
                                    @if($isBiayaChanged)
                                        <span style="display: block; font-size: 0.7rem; color: #64748b;">
                                            Dari Rp {{ number_format($log->total_biaya_sebelum ?? 0, 0, ',', '.') }}
                                            (<span style="font-weight: 700; color: {{ $selisihBiaya > 0 ? '#b91c1c' : '#047857' }};">{{ $selisihBiaya > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihBiaya), 0, ',', '.') }}</span>)
                                        </span>
                                    @else
                                        <span style="display: block; font-size: 0.7rem; color: #94a3b8;">Tidak berubah</span>
                                    @endif
                                </td>
                                <td class="text-right num-val">
                                    <strong>Rp {{ number_format($log->hpp_sesudah, 2, ',', '.') }}</strong>
                                    @if($isHppChanged)
                                        <span style="display: block; font-size: 0.7rem; color: #64748b;">
                                            Dari Rp {{ number_format($log->hpp_sebelum ?? 0, 2, ',', '.') }}
                                            (<span style="font-weight: 700; color: {{ $selisihHpp > 0 ? '#b91c1c' : '#047857' }};">{{ $selisihHpp > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihHpp), 2, ',', '.') }}</span>)
                                        </span>
                                    @else
                                        <span style="display: block; font-size: 0.7rem; color: #94a3b8;">Tidak berubah</span>
                                    @endif
                                </td>
                                <td style="color: #334155;">{{ $cleanAlasan }}</td>
                                <td style="color: #475569; font-weight: 600;">
                                    <div>{{ $log->created_by ?? 'System' }}</div>
                                    @if($log->role_cd)
                                        <span style="display: block; font-size: 0.68rem; color: #94a3b8; font-weight: 500;">{{ str_replace('_', ' ', $log->role_cd) }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if(!empty($filteredChanges))
                                        <button type="button"
                                                onclick="toggleExecPackDrilldown('{{ $detailRowId }}', this)"
                                                style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.25rem 0.6rem; font-size: 0.72rem; font-weight: 600; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; cursor: pointer; white-space: nowrap;">
                                            <span>{{ count($filteredChanges) }} Item</span>
                                            <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="transition: transform 0.15s;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                    @else
                                        <span style="color: #94a3b8;">-</span>
                                    @endif
                                </td>
                            </tr>
                            @if(!empty($filteredChanges))
                                <tr id="{{ $detailRowId }}" style="display: none; background: #f8fafc;">
                                    <td colspan="7" style="padding: 0.7rem 1rem;">
                                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; overflow: hidden;">
                                            <table style="width: 100%; border-collapse: collapse; font-size: 0.78rem;">
                                                <thead>
                                                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 0.68rem; text-transform: uppercase;">
                                                        <th style="padding: 0.55rem 0.85rem !important; text-align: left !important; font-weight: 700; width: 46%;">Rincian Item yang Disesuaikan ({{ count($filteredChanges) }})</th>
                                                        <th class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; font-weight: 700; width: 18%;">Nilai Sebelum</th>
                                                        <th class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; font-weight: 700; width: 18%;">Nilai Sesudah</th>
                                                        <th class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; font-weight: 700; width: 18%;">Selisih</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($filteredChanges as $fKey => $fVal)
                                                        @php
                                                            $isStock = isset($fVal['type']) && $fVal['type'] === 'STOCK_DEDUCTION';
                                                            $isQty = isset($fVal['type']) && $fVal['type'] === 'QUANTITY';
                                                            $oldVal = (float) ($fVal['old_subtotal'] ?? $fVal['old'] ?? 0);
                                                            $newVal = (float) ($fVal['new_subtotal'] ?? $fVal['new'] ?? 0);
                                                            $delta = $newVal - $oldVal;
                                                        @endphp
                                                        <tr style="border-top: 1px solid #f1f5f9;">
                                                            <td style="padding: 0.55rem 0.85rem !important; color: #0f172a; font-weight: 600;">{{ $fVal['label'] ?? $fKey }}</td>
                                                            @if($isStock)
                                                                <td colspan="3" class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; color: #334155; font-weight: 600;">{{ $fVal['new'] }}</td>
                                                            @else
                                                                <td class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; color: #64748b; font-variant-numeric: tabular-nums;">
                                                                    {{ $isQty ? number_format($oldVal, 2, ',', '.') . ' ' . ($fVal['unit'] ?? '') : 'Rp ' . number_format($oldVal, 0, ',', '.') }}
                                                                </td>
                                                                <td class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; color: #0f172a; font-weight: 700; font-variant-numeric: tabular-nums;">
                                                                    {{ $isQty ? number_format($newVal, 2, ',', '.') . ' ' . ($fVal['unit'] ?? '') : 'Rp ' . number_format($newVal, 0, ',', '.') }}
                                                                </td>
                                                                <td class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; font-weight: 700; font-variant-numeric: tabular-nums; color: {{ $delta > 0 ? '#b91c1c' : '#047857' }};">
                                                                    {{ $delta > 0 ? '+' : '-' }}{{ $isQty ? number_format(abs($delta), 2, ',', '.') . ' ' . ($fVal['unit'] ?? '') : 'Rp ' . number_format(abs($delta), 0, ',', '.') }}
                                                                </td>
                                                            @endif
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
<script>
function toggleExecPackDrilldown(rowId, btn) {
    const row = document.getElementById(rowId);
    if (!row) return;
    const isOpen = row.style.display !== 'none';
    row.style.display = isOpen ? 'none' : 'table-row';
    if (btn) {
        btn.classList.toggle('active', !isOpen);
        const svg = btn.querySelector('svg');
        if (svg) svg.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
    }
}
</script>
@endsection

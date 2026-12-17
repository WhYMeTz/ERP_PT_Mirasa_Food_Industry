@extends('layouts.executive')

@section('title', 'Detail HPP Pengemasan - ' . $header->pack_no)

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
    $tglCarbon = Carbon\Carbon::parse($header->pack_tgl)->locale('id');
    $pabrikParam = $isBmb ? 'BMB' : 'MFI';
    $pabrikLabel = $isBmb ? 'CV Bahtera Mandiri Bersama (BMB)' : 'PT Mirasa Food Industry (MFI)';

    $totBiaya = (float) $header->total_biaya_produksi;
    $biayaWip = (float) $header->total_biaya_wip;
    $biayaKemasan = (float) $header->total_biaya_kemasan;
    $biayaBtkl = (float) $header->total_biaya_tenaga_kerja;

    $wipItems = $header->details->filter(fn($d) => strtoupper($d->kategori_bahan) === 'WIP');
    $kemasanItems = $header->details->filter(fn($d) => strtoupper($d->kategori_bahan) !== 'WIP');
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
                    <span>{{ $header->pack_no }}</span>
                </h1>
            </div>

            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                <span class="mac-status-chip">{{ $pabrikLabel }}</span>
                <span class="mac-status-chip">Shift {{ strtoupper($header->shift ?: 'A') }} &bull; Pengemasan FG</span>
                @php
                    $fgHppIsKw2 = strtoupper((string) ($header->barangJadi?->grade_cd ?? '')) === 'KW2'
                        || str_contains(strtoupper((string) ($header->barangJadi?->barang_nm ?? '')), 'KW 2')
                        || $wipItems->contains(fn ($w) => strtoupper((string) ($w->barang?->grade_cd ?? '')) === 'KW2' || str_starts_with(strtoupper((string) ($w->batch_no ?? '')), 'RWK-'));
                @endphp
                @if($fgHppIsKw2)
                    <span class="mac-status-chip terpadu-exec-chip-pending">Grade KW 2</span>
                @endif
                @if($header->isHppFinal())
                    <span class="mac-status-chip approved">
                        &#10003; HPP Final
                    </span>
                @else
                    <span class="mac-status-chip terpadu-exec-chip-pending">
                        &#9679; Belum Final
                    </span>
                @endif
            </div>
        </div>

        <div class="mac-header-right">
            @if($header->produksi_id)
                <a href="{{ route('gudang.po.approval_center.hpp_show', $header->produksi_id) }}" class="btn-mac-back">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Lihat HPP Terpadu Asal</span>
                </a>
            @endif
            <a href="{{ route('gudang.po.approval_center.hpp_fg_export_pdf', $header->pack_id) }}" target="_blank" rel="noopener" class="btn-mac-back" style="background: #18181b; color: #ffffff; border-color: #18181b;">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak PDF HPP FG</span>
            </a>
        </div>
    </div>

    {{-- METADATA RINGKAS & SWITCHER PRODUK HARI YANG SAMA --}}
    <div class="terpadu-exec-meta-card">
        <div class="terpadu-meta-row" style="margin-top: 0;">
            <span class="terpadu-meta-item"><strong>Tanggal Kemas:</strong> {{ $tglCarbon->translatedFormat('l, d F Y') }}</span>
            <span class="terpadu-meta-divider">&bull;</span>
            <span class="terpadu-meta-item"><strong>Produk Jadi:</strong> {{ $header->barangJadi?->barang_nm ?? '-' }}</span>
            <span class="terpadu-meta-divider">&bull;</span>
            <span class="terpadu-meta-item"><strong>Batch FG:</strong> <code style="font-size: 0.8rem; font-weight: 700; color: #0f172a;">{{ $header->batch_no ?: '-' }}</code></span>
        </div>

        {{-- SWITCHER PRODUK DIKEMAS HARI YANG SAMA --}}
        @if(isset($sameDatePackaging) && $sameDatePackaging->count() > 1)
            <div class="terpadu-switcher-bar no-print">
                <div class="terpadu-switcher-header">
                    <div style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.75rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">
                        <span>Produk Dikemas Hari Ini ({{ $tglCarbon->format('d/m/Y') }}):</span>
                    </div>
                </div>
                <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
                    @foreach($sameDatePackaging as $pItem)
                        @php $isAct = (int) $pItem->pack_id === (int) $header->pack_id; @endphp
                        @if($isAct)
                            <span style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.7rem; border-radius: 6px; background: #0f172a; color: #ffffff; font-size: 0.75rem; font-weight: 700;">
                                <span>{{ $pItem->barangJadi?->barang_nm ?? 'Produk FG' }}</span>
                                <span style="font-family: ui-monospace, monospace; font-size: 0.68rem; color: #cbd5e1;">#{{ $pItem->pack_no }}</span>
                            </span>
                        @else
                            <a href="{{ route('gudang.po.approval_center.hpp_fg_show', $pItem->pack_id) }}" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.7rem; border-radius: 6px; background: #f8fafc; color: #334155; font-size: 0.75rem; font-weight: 600; border: 1px solid #cbd5e1; text-decoration: none;">
                                <span>{{ $pItem->barangJadi?->barang_nm ?? 'Produk FG' }}</span>
                                <span style="font-family: ui-monospace, monospace; font-size: 0.68rem; color: #64748b;">#{{ $pItem->pack_no }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- 4 KPI RINGKASAN --}}
    <div class="terpadu-executive-ribbon">
        <div class="terpadu-metric-cell">
            <span class="terpadu-metric-caption">Total Biaya Pengemasan</span>
            <span class="terpadu-metric-value">Rp {{ number_format($totBiaya, 0, ',', '.') }}</span>
            <span class="terpadu-metric-sub">Akumulasi WIP, Kemasan &amp; Upah Packing</span>
        </div>
        <div class="terpadu-metric-cell">
            <span class="terpadu-metric-caption">Total Output Barang Jadi</span>
            <span class="terpadu-metric-value">{{ number_format($header->hasil_karton_qty, 0, ',', '.') }} Ktn</span>
            <span class="terpadu-metric-sub"><strong>{{ number_format($header->hasil_pcs_qty, 0, ',', '.') }} Pcs</strong> ({{ number_format($header->isi_per_karton_pcs, 0) }} pcs/ktn)</span>
        </div>
        <div class="terpadu-metric-cell">
            <span class="terpadu-metric-caption">HPP per Karton</span>
            <span class="terpadu-metric-value">Rp {{ number_format($header->hpp_per_karton, 0, ',', '.') }}</span>
            <span class="terpadu-metric-sub">Harga pokok per karton siap jual</span>
        </div>
        <div class="terpadu-metric-cell">
            <span class="terpadu-metric-caption">HPP per Pcs</span>
            <span class="terpadu-metric-value">Rp {{ number_format($header->hpp_per_pcs, 0, ',', '.') }}</span>
            <span class="terpadu-metric-sub">Setara harga pokok eceran per bungkus</span>
        </div>
    </div>

    {{-- RINCIAN KOMPONEN BIAYA PENGEMASAN --}}
    <div class="terpadu-sheet">
        <div class="terpadu-sheet-header">
            <div class="terpadu-sheet-title">
                <span class="terpadu-sheet-badge badge-phase-2">Rincian</span>
                <span>Struktur Biaya Pengemasan Barang Jadi (FG)</span>
            </div>
        </div>
        <div class="terpadu-sheet-body">
            <table class="terpadu-grid-table">
                <thead>
                    <tr>
                        <th style="width: 34%;">Komponen Biaya</th>
                        <th style="width: 16%;">Kategori</th>
                        <th style="width: 14%;">Batch</th>
                        <th style="width: 12%;" class="text-right">Qty Terpakai</th>
                        <th style="width: 12%;" class="text-right">Harga Satuan</th>
                        <th style="width: 12%;" class="text-right">Subtotal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($wipItems as $wip)
                        @php
                            $wipIsKw2 = strtoupper((string) ($wip->barang?->grade_cd ?? '')) === 'KW2'
                                || str_starts_with(strtoupper((string) ($wip->batch_no ?? '')), 'RWK-')
                                || str_contains(strtoupper((string) ($wip->barang?->barang_nm ?? '')), 'KW 2');
                        @endphp
                        <tr>
                            <td>
                                <strong style="color: #0f172a;">{{ $wip->barang?->barang_nm ?? 'Keripik Curah WIP' }}</strong>
                                @if($wipIsKw2)
                                    <span style="display: inline-flex; align-items: center; padding: 0.08rem 0.42rem; border-radius: 5px; font-size: 0.65rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; margin-left: 0.35rem; vertical-align: middle;">KW 2</span>
                                @endif
                            </td>
                            <td><span style="display: inline-flex; align-items: center; padding: 0.14rem 0.48rem; border-radius: 5px; font-size: 0.68rem; font-weight: 700; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Curah WIP</span></td>
                            <td><code style="font-size: 0.72rem; color: #475569;">{{ $wip->batch_no ?: '-' }}</code></td>
                            <td class="text-right num-val">{{ number_format($wip->qty_aktual, 2, ',', '.') }} {{ $wip->satuan_cd }}</td>
                            <td class="text-right num-val">Rp {{ number_format($wip->harga_satuan, 0, ',', '.') }}</td>
                            <td class="text-right num-val"><strong>Rp {{ number_format($wip->subtotal_nilai, 0, ',', '.') }}</strong></td>
                        </tr>
                    @endforeach
                    @foreach($kemasanItems as $kem)
                        @php
                            $kemKat = strtoupper((string) ($kem->kategori_bahan ?? ''));
                            $kemNmUpper = strtoupper((string) ($kem->barang?->barang_nm ?? ''));
                            $isSeasoningKem = in_array($kemKat, ['BUMBU', 'SEASONING'], true) || str_contains($kemNmUpper, 'SEASONING') || str_contains($kemNmUpper, 'BUMBU');
                        @endphp
                        <tr>
                            <td>
                                <strong style="color: #0f172a;">{{ $kem->barang?->barang_nm ?? 'Bahan Kemas' }}</strong>
                                @if($isSeasoningKem)
                                    <span style="display: inline-flex; align-items: center; padding: 0.08rem 0.42rem; border-radius: 5px; font-size: 0.65rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; margin-left: 0.35rem; vertical-align: middle;">Seasoning</span>
                                @endif
                            </td>
                            <td>
                                @if($isSeasoningKem)
                                    <span style="display: inline-flex; align-items: center; padding: 0.14rem 0.48rem; border-radius: 5px; font-size: 0.68rem; font-weight: 600; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;">Bumbu</span>
                                @else
                                    <span style="display: inline-flex; align-items: center; padding: 0.14rem 0.48rem; border-radius: 5px; font-size: 0.68rem; font-weight: 600; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;">Bahan Kemas</span>
                                @endif
                            </td>
                            <td><code style="font-size: 0.72rem; color: #475569;">{{ $kem->batch_no ?: '-' }}</code></td>
                            <td class="text-right num-val">{{ number_format($kem->qty_aktual, 2, ',', '.') }} {{ $kem->satuan_cd }}</td>
                            <td class="text-right num-val">Rp {{ number_format($kem->harga_satuan, 0, ',', '.') }}</td>
                            <td class="text-right num-val"><strong>Rp {{ number_format($kem->subtotal_nilai, 0, ',', '.') }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-right" style="color: #475569;">Subtotal Bahan Curah (WIP):</td>
                        <td class="text-right num-val">Rp {{ number_format($biayaWip, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-right" style="color: #475569;">(+) Subtotal Bahan Kemasan &amp; Bumbu:</td>
                        <td class="text-right num-val">Rp {{ number_format($biayaKemasan, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-right" style="color: #475569;">(+) Upah Tenaga Kerja Packing ({{ $header->jumlah_personil ?: 0 }} Org):</td>
                        <td class="text-right num-val">Rp {{ number_format($biayaBtkl, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="background: #f8fafc; border-top: 1px solid #cbd5e1;">
                        <td colspan="5" class="text-right" style="font-weight: 800; color: #0f172a;">= TOTAL HPP BARANG JADI (FG):</td>
                        <td class="text-right num-val" style="font-weight: 800; color: #0f172a;">Rp {{ number_format($totBiaya, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- RIWAYAT REVISI / ADJUSTMENT (JIKA ADA) --}}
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
                            <th style="width: 155px;">No. Berita Acara</th>
                            <th style="width: 95px;">Komponen</th>
                            <th class="text-right" style="width: 175px;">Biaya Total Revisi</th>
                            <th class="text-right" style="width: 175px;">HPP / Karton Revisi</th>
                            <th>Alasan Penyesuaian</th>
                            <th style="width: 135px;">Operator</th>
                            <th class="text-center" style="width: 95px;">Rincian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($adjustmentLogs as $logIdx => $log)
                            @php
                                $selisihBiaya = (float) ($log->selisih_biaya ?? ((float)$log->total_biaya_sesudah - (float)($log->total_biaya_sebelum ?? 0)));
                                $selisihHpp = (float) ($log->selisih_hpp_karton ?? ((float)$log->hpp_karton_sesudah - (float)($log->hpp_karton_sebelum ?? 0)));
                                $isBiayaChanged = abs($selisihBiaya) >= 1;
                                $isHppChanged = abs($selisihHpp) >= 1;

                                $rawChanges = is_array($log->perubahan_field_json) ? $log->perubahan_field_json : [];
                                $filteredChanges = [];
                                foreach ($rawChanges as $fKey => $fVal) {
                                    $oldV = (float) ($fVal['old_subtotal'] ?? $fVal['old'] ?? 0);
                                    $newV = (float) ($fVal['new_subtotal'] ?? $fVal['new'] ?? 0);
                                    if (abs($newV - $oldV) >= 1) {
                                        $filteredChanges[] = [
                                            'label' => $fVal['label'] ?? $fKey,
                                            'old'   => $oldV,
                                            'new'   => $newV,
                                            'diff'  => $newV - $oldV,
                                        ];
                                    }
                                }
                                $detailRowId = 'exec-fg-adj-detail-' . ($log->adj_id ?? $logIdx);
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
                                        <span style="display: block; font-size: 0.7rem; color: {{ $selisihBiaya > 0 ? '#b91c1c' : '#047857' }}; font-weight: 600;">
                                            {{ $selisihBiaya > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihBiaya), 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span style="display: block; font-size: 0.7rem; color: #94a3b8;">Tidak berubah</span>
                                    @endif
                                </td>
                                <td class="text-right num-val">
                                    <strong>Rp {{ number_format($log->hpp_karton_sesudah, 0, ',', '.') }}</strong>
                                    @if($isHppChanged)
                                        <span style="display: block; font-size: 0.7rem; color: {{ $selisihHpp > 0 ? '#b91c1c' : '#047857' }}; font-weight: 600;">
                                            {{ $selisihHpp > 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihHpp), 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span style="display: block; font-size: 0.7rem; color: #94a3b8;">Tidak berubah</span>
                                    @endif
                                </td>
                                <td style="color: #334155;">{{ $log->alasan_txt }}</td>
                                <td style="color: #475569; font-weight: 600;">
                                    <div>{{ $log->created_by ?? 'System' }}</div>
                                    @if($log->role_cd)
                                        <span style="display: block; font-size: 0.68rem; color: #94a3b8; font-weight: 500;">{{ str_replace('_', ' ', $log->role_cd) }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if(count($filteredChanges) > 0)
                                        <button type="button"
                                                onclick="const r = document.getElementById('{{ $detailRowId }}'); const open = r.style.display !== 'none'; r.style.display = open ? 'none' : 'table-row'; this.querySelector('svg').style.transform = open ? 'rotate(0deg)' : 'rotate(180deg)';"
                                                style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.25rem 0.6rem; font-size: 0.72rem; font-weight: 600; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; cursor: pointer; white-space: nowrap;">
                                            <span>{{ count($filteredChanges) }} Item</span>
                                            <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="transition: transform 0.15s;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                    @else
                                        <span style="color: #94a3b8;">-</span>
                                    @endif
                                </td>
                            </tr>
                            @if(count($filteredChanges) > 0)
                                <tr id="{{ $detailRowId }}" style="display: none; background: #f8fafc;">
                                    <td colspan="7" style="padding: 0.7rem 1rem;">
                                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; overflow: hidden;">
                                            <table style="width: 100%; border-collapse: collapse; font-size: 0.78rem;">
                                                <thead>
                                                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 0.68rem; text-transform: uppercase;">
                                                        <th style="padding: 0.55rem 0.85rem !important; text-align: left !important; font-weight: 700; width: 46%;">Komponen / Item ({{ count($filteredChanges) }})</th>
                                                        <th class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; font-weight: 700; width: 18%;">Nilai Sebelum</th>
                                                        <th class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; font-weight: 700; width: 18%;">Nilai Sesudah</th>
                                                        <th class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; font-weight: 700; width: 18%;">Selisih</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($filteredChanges as $chg)
                                                        <tr style="border-top: 1px solid #f1f5f9;">
                                                            <td style="padding: 0.55rem 0.85rem !important; font-weight: 600; color: #0f172a;">{{ $chg['label'] }}</td>
                                                            <td class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; color: #64748b; font-variant-numeric: tabular-nums;">Rp {{ number_format($chg['old'], 0, ',', '.') }}</td>
                                                            <td class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">Rp {{ number_format($chg['new'], 0, ',', '.') }}</td>
                                                            <td class="text-right" style="padding: 0.55rem 0.85rem !important; text-align: right !important; font-weight: 700; font-variant-numeric: tabular-nums; color: {{ $chg['diff'] > 0 ? '#b91c1c' : '#047857' }};">
                                                                {{ $chg['diff'] > 0 ? '+' : '-' }}Rp {{ number_format(abs($chg['diff']), 0, ',', '.') }}
                                                            </td>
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
@endsection

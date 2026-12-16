@extends('layouts.executive')

@section('title', 'Detail Pengemasan FG ' . $hdr->pack_no . ' - Portal Pimpinan')

@section('content')
@php
    $fmtNum = fn ($v, $dec = 2) => rtrim(rtrim(number_format((float) $v, $dec, ',', '.'), '0'), ',') ?: '0';
    $pabrikCd = strtoupper((string) ($hdr->gudang_cd ?? 'MFI'));
    $tglFmt = $hdr->pack_tgl ? \Carbon\Carbon::parse($hdr->pack_tgl)->translatedFormat('l, d F Y') : '-';
    $expFmt = $hdr->expired_tgl ? \Carbon\Carbon::parse($hdr->expired_tgl)->format('d/m/Y') : '-';
    $verifAtFmt = $hdr->verif_at ? \Carbon\Carbon::parse($hdr->verif_at)->format('d/m/Y H:i') : null;
@endphp

<style>
    .hpd-back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.78rem;
        font-weight: 600;
        color: #0284c7;
        text-decoration: none;
        margin-bottom: 0.35rem;
    }
    .hpd-back-link:hover { text-decoration: underline; }
    .hpd-hero {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.85rem 1.1rem;
        margin-bottom: 1rem;
    }
    .hpd-hero-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .hpd-doc-no {
        font-size: 1.15rem;
        font-weight: 700;
        color: #111827;
        letter-spacing: -0.01em;
    }
    .hpd-meta-pills {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        flex-wrap: wrap;
        margin-top: 0.35rem;
    }
    .hpd-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.12rem 0.48rem;
        border-radius: 4px;
        background: #f3f4f6;
        border: 1px solid #e5e7eb;
        color: #4b5563;
        font-size: 0.72rem;
        font-weight: 600;
    }
    .hpd-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.28rem 0.7rem;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .hpd-status-pill.verified { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .hpd-status-pill.revisi { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .hpd-status-pill.waiting { background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; }

    .hpd-kpi-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.9rem;
        margin-bottom: 1.15rem;
    }
    @media (max-width: 1100px) { .hpd-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .hpd-kpi-row { grid-template-columns: 1fr; } }

    .hpd-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.2rem;
    }
    @media (max-width: 960px) { .hpd-info-grid { grid-template-columns: 1fr; } }

    .hpd-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 1.15rem;
    }
    .hpd-card-head {
        padding: 0.85rem 1.15rem;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .hpd-card-title {
        font-size: 0.86rem;
        font-weight: 700;
        color: #0f172a;
    }
    .hpd-kv-list { padding: 0.4rem 1.15rem 0.6rem 1.15rem; }
    .hpd-kv-row {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.52rem 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.81rem;
    }
    .hpd-kv-row:last-child { border-bottom: none; }
    .hpd-kv-k { color: #64748b; font-weight: 500; }
    .hpd-kv-v { color: #0f172a; font-weight: 600; text-align: right; }

    .hpd-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.82rem;
    }
    .hpd-table thead th {
        background: #f8fafc;
        color: #64748b;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.72rem 0.9rem;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .hpd-table tbody td {
        padding: 0.82rem 0.9rem;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .hpd-table tbody tr:hover td { background: #f8fafc; }
    .hpd-selisih-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.16rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        font-family: inherit;
        line-height: 1.3;
    }
    .hpd-selisih-pill.zero { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .hpd-selisih-pill.neg { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .hpd-selisih-pill.pos { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .hpd-selisih-pill.is-clickable {
        cursor: pointer;
        transition: transform 0.12s ease, box-shadow 0.12s ease, background 0.12s ease;
    }
    .hpd-selisih-pill.neg.is-clickable:hover {
        background: #fee2e2;
        border-color: #fca5a5;
        box-shadow: 0 2px 6px rgba(185, 28, 28, 0.14);
        transform: translateY(-1px);
    }
    .hpd-selisih-pill.pos.is-clickable:hover {
        background: #dbeafe;
        border-color: #93c5fd;
        box-shadow: 0 2px 6px rgba(29, 78, 216, 0.14);
        transform: translateY(-1px);
    }
    .hpd-badge {
        display: inline-flex; align-items: center; padding: 0.18rem 0.52rem;
        border-radius: 6px; font-size: 0.7rem; font-weight: 700; white-space: nowrap;
    }
    .hpd-badge.verified { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .hpd-badge.waiting { background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; }
    .hpd-badge.revisi { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

    /* Modal Penjelasan Selisih */
    .hpd-modal-overlay {
        display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.48);
        z-index: 9999; align-items: center; justify-content: center; padding: 1.25rem;
    }
    .hpd-modal-overlay.is-open { display: flex; }
    .hpd-modal-dialog {
        background: #ffffff; border: 1px solid #d1d5db; border-radius: 12px;
        width: 100%; max-width: 520px; box-shadow: 0 20px 40px rgba(15, 23, 42, 0.18); overflow: hidden;
    }
    .hpd-modal-head {
        padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0;
        display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem;
    }
    .hpd-modal-title { font-size: 0.96rem; font-weight: 700; color: #0f172a; line-height: 1.25; }
    .hpd-modal-sub { font-size: 0.76rem; color: #64748b; margin-top: 0.18rem; }
    .hpd-modal-close {
        width: 28px; height: 28px; border-radius: 7px; border: 1px solid #e2e8f0;
        background: #ffffff; color: #64748b; font-size: 1.1rem; line-height: 1;
        display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;
    }
    .hpd-modal-close:hover { background: #f1f5f9; color: #0f172a; }
    .hpd-modal-body { padding: 1.1rem 1.25rem; display: flex; flex-direction: column; gap: 0.9rem; }
    .hpd-modal-metrics { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.65rem; }
    .hpd-modal-metric { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px; padding: 0.7rem 0.8rem; }
    .hpd-modal-metric.is-neg { background: #fef2f2; border-color: #fecaca; }
    .hpd-modal-metric.is-pos { background: #eff6ff; border-color: #bfdbfe; }
    .hpd-modal-m-lbl { font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; }
    .hpd-modal-m-val { font-size: 0.98rem; font-weight: 800; color: #0f172a; margin-top: 0.2rem; font-variant-numeric: tabular-nums; }
    .hpd-modal-metric.is-neg .hpd-modal-m-val { color: #b91c1c; }
    .hpd-modal-metric.is-pos .hpd-modal-m-val { color: #1d4ed8; }
    .hpd-modal-m-sub { font-size: 0.7rem; color: #64748b; margin-top: 0.1rem; }
    .hpd-modal-box { border: 1px solid #e2e8f0; border-radius: 9px; padding: 0.85rem 0.95rem; background: #ffffff; }
    .hpd-modal-box-head { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.45rem; }
    .hpd-modal-box-lbl { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #475569; }
    .hpd-modal-box-text { font-size: 0.82rem; color: #0f172a; line-height: 1.5; white-space: pre-line; }
    .hpd-modal-box-meta { font-size: 0.72rem; color: #64748b; margin-top: 0.45rem; }
    .hpd-modal-foot {
        padding: 0.85rem 1.25rem; border-top: 1px solid #e2e8f0; background: #f8fafc;
        display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;
    }
    .hpd-modal-link {
        font-size: 0.78rem; font-weight: 600; color: #0f172a; text-decoration: none;
        display: inline-flex; align-items: center; gap: 0.35rem;
    }
    .hpd-modal-link:hover { text-decoration: underline; }
    .hpd-modal-btn-close {
        padding: 0.42rem 0.95rem; border-radius: 7px; border: 1px solid #0f172a;
        background: #0f172a; color: #ffffff; font-size: 0.78rem; font-weight: 700; cursor: pointer;
    }
    .hpd-modal-btn-close:hover { background: #1e293b; }
</style>

<div class="macos-dashboard-container">

    {{-- DARK OBSIDIAN HERO --}}
    @php
        $backQuery = array_merge(
            ['pabrik' => $pabrikCd, 'tab' => 'fg'],
            array_filter(request()->only(['pabrik', 'tab', 'preset', 'date_from', 'date_to']), fn ($v) => $v !== null && $v !== '')
        );
    @endphp
    <div class="hpd-hero">
        <a href="{{ route('gudang.po.approval_center.hasil_produksi', $backQuery) }}" class="hpd-back-link">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            <span>Kembali ke Hasil Produksi</span>
        </a>
        <div class="hpd-hero-row">
            <div>
                <div class="hpd-doc-no">{{ $hdr->pack_no }}</div>
                <div class="hpd-meta-pills">
                    <span class="hpd-pill">{{ $hdr->gudang_nm ?? $pabrikCd }}</span>
                    <span class="hpd-pill">Pengemasan FG</span>
                    @php
                        $fgIsKw2 = strtoupper((string) ($hdr->barang_grade_cd ?? '')) === 'KW2'
                            || str_contains(strtoupper((string) ($hdr->barang_nm ?? '')), 'KW 2')
                            || str_contains(strtoupper((string) ($hdr->barang_nm ?? '')), 'KW2')
                            || $materials->contains(fn ($m) => strtoupper((string) ($m->barang_grade_cd ?? '')) === 'KW2' || str_starts_with(strtoupper((string) ($m->batch_no ?? '')), 'RWK-'));
                    @endphp
                    @if ($fgIsKw2)
                        <span class="hpd-pill" style="background: #fffbeb; color: #b45309; border-color: #fde68a;">Grade KW 2</span>
                    @endif
                    <span class="hpd-pill">Shift {{ $hdr->shift ?: '-' }}</span>
                    <span class="hpd-pill">{{ $tglFmt }}</span>
                </div>
            </div>
            <div>
                @if ($verifStatus === 'TERVERIFIKASI')
                    <span class="hpd-status-pill verified">&#10003; Terverifikasi Gudang FG</span>
                @elseif ($verifStatus === 'REVISI')
                    <span class="hpd-status-pill revisi">&#9888; Perlu Cek Ulang</span>
                @else
                    <span class="hpd-status-pill waiting">&#9679; Menunggu Verifikasi Gudang</span>
                @endif
            </div>
        </div>
    </div>

    {{-- 4 KARTU KPI --}}
    <div class="hpd-kpi-row">
        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Setor Packing</span>
                <span class="kpi-chip neutral">FG</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                {{ $fmtNum($setorKtn) }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Ktn</span>
            </div>
            <div class="kpi-sub-text">
                <span>Setara {{ $fmtNum($setorPcs, 0) }} Pcs ({{ (int) ($hdr->isi_per_karton_pcs ?? 0) }} Pcs/Ktn)</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Diterima Gudang FG</span>
                <span class="kpi-chip {{ $verifStatus === 'TERVERIFIKASI' ? 'green' : 'neutral' }}">{{ $verifStatus === 'TERVERIFIKASI' ? 'Terverifikasi' : 'Menunggu' }}</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                {{ $terimaKtn !== null ? $fmtNum($terimaKtn) : '-' }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">{{ $terimaKtn !== null ? 'Ktn' : '' }}</span>
            </div>
            <div class="kpi-sub-text">
                <span>{{ $terimaKtn !== null ? 'Hasil hitung fisik penerimaan gudang' : 'Belum diverifikasi petugas gudang' }}</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Selisih Serah Terima</span>
                <span class="kpi-chip {{ abs($selisihKtn) > 0.0001 ? 'red' : 'green' }}">{{ abs($selisihKtn) > 0.0001 ? 'Ada Selisih' : 'Sesuai' }}</span>
            </div>
            <div class="kpi-value-big" style="color: {{ abs($selisihKtn) > 0.0001 ? '#b91c1c' : '#047857' }};">
                {{ $terimaKtn !== null ? (($selisihKtn > 0 ? '+' : '') . $fmtNum($selisihKtn)) : '0' }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Ktn</span>
            </div>
            <div class="kpi-sub-text">
                <span>Selisih fisik terima gudang vs setor packing</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Batch &amp; Kadaluarsa</span>
                <span class="kpi-chip neutral">QC</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a; font-size: 1.25rem;">
                {{ $hdr->batch_no ?: '-' }}
            </div>
            <div class="kpi-sub-text">
                <span>Exp Date: {{ $expFmt }}</span>
            </div>
        </div>
    </div>

    {{-- 2 PANEL METADATA --}}
    <div class="hpd-info-grid">
        <div class="hpd-card" style="margin-bottom: 0;">
            <div class="hpd-card-head">
                <span class="hpd-card-title">Parameter Operasional Pengemasan</span>
            </div>
            <div class="hpd-kv-list">
                @php
                    $seasoningItems = $materials->filter(function ($m) {
                        $kat = strtoupper((string) ($m->kategori_bahan ?? ''));
                        $nm = strtoupper((string) ($m->barang_nm ?? ''));
                        return in_array($kat, ['BUMBU', 'SEASONING'], true) || str_contains($nm, 'SEASONING') || str_contains($nm, 'BUMBU');
                    })->values();
                @endphp
                <div class="hpd-kv-row"><span class="hpd-kv-k">Produk Jadi (FG)</span><span class="hpd-kv-v">{{ $hdr->barang_nm ?? '-' }} ({{ $hdr->barang_cd ?? '-' }})</span></div>
                <div class="hpd-kv-row">
                    <span class="hpd-kv-k">Proses Seasoning</span>
                    <span class="hpd-kv-v">
                        @if ($seasoningItems->isNotEmpty())
                            @foreach ($seasoningItems as $sIt)
                                <span style="display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.14rem 0.5rem; border-radius: 6px; font-size: 0.72rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; margin-left: 0.25rem;">
                                    {{ $sIt->barang_nm }} ({{ $fmtNum($sIt->qty_aktual) }} {{ $sIt->satuan_cd ?: 'Kg' }})
                                </span>
                            @endforeach
                        @else
                            <span style="color: #64748b; font-weight: 500;">Tanpa Seasoning</span>
                        @endif
                    </span>
                </div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Tanggal Pengemasan</span><span class="hpd-kv-v">{{ $tglFmt }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Shift &amp; Leader Kemas</span><span class="hpd-kv-v">Shift {{ $hdr->shift ?: '-' }} &bull; {{ $hdr->operator_nama ?: '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Tiket Produksi Asal (SPK)</span><span class="hpd-kv-v">{{ $hdr->spk_no ?: '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Dokumen BPPB Bahan</span><span class="hpd-kv-v">{{ $hdr->pakai_no ?: '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Operator Pencatat</span><span class="hpd-kv-v">{{ $creatorName }}</span></div>
            </div>
        </div>

        <div class="hpd-card" style="margin-bottom: 0;">
            <div class="hpd-card-head">
                <span class="hpd-card-title">Verifikasi Penerimaan Gudang FG</span>
            </div>
            <div class="hpd-kv-list">
                <div class="hpd-kv-row"><span class="hpd-kv-k">Gudang Asal WIP</span><span class="hpd-kv-v">{{ $hdr->gudang_asal_nm ?? '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Gudang Tujuan FG</span><span class="hpd-kv-v">{{ $hdr->gudang_nm ?? '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Status Verifikasi</span><span class="hpd-kv-v">{{ $verifStatus }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Petugas Pemeriksa</span><span class="hpd-kv-v">{{ $verifAtFmt ? ($verifByName . ' (' . $verifAtFmt . ')') : 'Belum diperiksa' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Catatan Gudang</span><span class="hpd-kv-v">{{ $hdr->verif_catatan ?: '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Catatan Operasional</span><span class="hpd-kv-v">{{ $hdr->catatan_txt ?: '-' }}</span></div>
            </div>
        </div>
    </div>

    {{-- TABEL 1: RINGKASAN SERAH TERIMA FG --}}
    <div class="hpd-card">
        <div class="hpd-card-head">
            <span class="hpd-card-title">1. Hasil Pengemasan Produk Jadi &amp; Serah Terima Gudang FG</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="hpd-table">
                <thead>
                    <tr>
                        <th style="text-align: left;">Produk Jadi (FG)</th>
                        <th style="text-align: left;">No. Batch FG</th>
                        <th style="text-align: left;">Exp Date</th>
                        <th style="text-align: right;">Setor Packing</th>
                        <th style="text-align: right;">Diterima Gudang</th>
                        <th style="text-align: center;">Selisih</th>
                        <th style="text-align: right;">Total Pcs</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div style="font-weight: 700; color: #0f172a;">{{ $hdr->barang_nm ?? '-' }}</div>
                            <div style="font-size: 0.72rem; color: #64748b;">{{ $hdr->barang_cd ?? '-' }}</div>
                        </td>
                        <td style="font-weight: 600; color: #0f172a;">{{ $hdr->batch_no ?: '-' }}</td>
                        <td style="color: #475569;">{{ $expFmt }}</td>
                        <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">{{ $fmtNum($setorKtn) }} Ktn</td>
                        <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">{{ $terimaKtn !== null ? $fmtNum($terimaKtn) . ' Ktn' : '-' }}</td>
                        <td style="text-align: center;">
                            @if ($terimaKtn === null)
                                <span style="color: #94a3b8;">-</span>
                            @elseif (abs($selisihKtn) <= 0.0001)
                                <span class="hpd-selisih-pill zero">0 Ktn</span>
                            @elseif ($selisihKtn < 0)
                                <button type="button" class="hpd-selisih-pill neg is-clickable" onclick="openFgSelisihModal()" title="Klik untuk melihat penjelasan selisih">
                                    <span>{{ $fmtNum($selisihKtn) }} Ktn</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 16v-4M12 8h.01"/></svg>
                                </button>
                            @else
                                <button type="button" class="hpd-selisih-pill pos is-clickable" onclick="openFgSelisihModal()" title="Klik untuk melihat penjelasan selisih">
                                    <span>+{{ $fmtNum($selisihKtn) }} Ktn</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 16v-4M12 8h.01"/></svg>
                                </button>
                            @endif
                        </td>
                        <td style="text-align: right; font-weight: 600; color: #334155; font-variant-numeric: tabular-nums;">{{ $fmtNum($setorPcs, 0) }} Pcs</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- TABEL 2: RINCIAN KONSUMSI BAHAN WIP, BUMBU & MATERIAL KEMASAN --}}
    @if ($materials->isNotEmpty())
        <div class="hpd-card">
            <div class="hpd-card-head">
                <span class="hpd-card-title">2. Rincian Konsumsi Bahan WIP, Bumbu &amp; Material Kemasan</span>
                <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">{{ $materials->count() }} Item Terpakai</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="hpd-table">
                    <thead>
                        <tr>
                            <th style="text-align: center; width: 44px;">No</th>
                            <th style="text-align: left;">Kode &amp; Nama Bahan</th>
                            <th style="text-align: left;">Kategori</th>
                            <th style="text-align: left;">No. Batch</th>
                            <th style="text-align: right;">Qty Terpakai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($materials as $mIdx => $mat)
                            @php
                                $matKat = strtoupper((string) ($mat->kategori_bahan ?? ''));
                                $matNmUpper = strtoupper((string) ($mat->barang_nm ?? ''));
                                $isSeasoningMat = in_array($matKat, ['BUMBU', 'SEASONING'], true) || str_contains($matNmUpper, 'SEASONING') || str_contains($matNmUpper, 'BUMBU');
                                $isMatKw2 = strtoupper((string) ($mat->barang_grade_cd ?? '')) === 'KW2'
                                    || str_starts_with(strtoupper((string) ($mat->batch_no ?? '')), 'RWK-')
                                    || str_contains($matNmUpper, 'KW 2')
                                    || str_contains($matNmUpper, 'KW2');
                            @endphp
                            <tr>
                                <td style="text-align: center; color: #94a3b8; font-weight: 600;">{{ $mIdx + 1 }}</td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <span style="font-weight: 600; color: #0f172a;">{{ $mat->barang_nm ?? '-' }}</span>
                                        @if ($isMatKw2)
                                            <span style="display: inline-flex; align-items: center; padding: 0.1rem 0.45rem; border-radius: 5px; font-size: 0.66rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">KW 2</span>
                                        @endif
                                        @if ($isSeasoningMat)
                                            <span style="display: inline-flex; align-items: center; padding: 0.1rem 0.45rem; border-radius: 5px; font-size: 0.66rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">Seasoning</span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b;">{{ $mat->barang_cd ?? '-' }}</div>
                                </td>
                                <td>
                                    @if ($isSeasoningMat)
                                        <span style="display: inline-flex; align-items: center; padding: 0.16rem 0.52rem; border-radius: 6px; font-size: 0.7rem; font-weight: 600; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;">Bumbu</span>
                                    @elseif ($matKat === 'WIP')
                                        <span style="display: inline-flex; align-items: center; padding: 0.16rem 0.52rem; border-radius: 6px; font-size: 0.7rem; font-weight: 700; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Curah WIP</span>
                                    @else
                                        <span style="display: inline-flex; align-items: center; padding: 0.16rem 0.52rem; border-radius: 6px; font-size: 0.7rem; font-weight: 600; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;">{{ $mat->kategori_bahan ?: 'Bahan Kemas' }}</span>
                                    @endif
                                </td>
                                <td style="color: #334155; font-weight: 500;">{{ $mat->batch_no ?: '-' }}</td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    {{ $fmtNum($mat->qty_aktual) }} {{ $mat->satuan_cd ?: '' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>

{{-- MODAL PENJELASAN SELISIH SERAH TERIMA FG --}}
@php
    $fgSelisihPct = $setorKtn > 0 ? round(($selisihKtn / $setorKtn) * 100, 2) : 0;
@endphp
<div id="hpdFgSelisihModal" class="hpd-modal-overlay" onclick="if (event.target === this) closeFgSelisihModal()">
    <div class="hpd-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="hpdFgSelisihTitle">
        <div class="hpd-modal-head">
            <div>
                <div id="hpdFgSelisihTitle" class="hpd-modal-title">Penjelasan Selisih Serah Terima FG</div>
                <div class="hpd-modal-sub">{{ $hdr->barang_nm ?? '-' }} ({{ $hdr->barang_cd ?? '-' }}) &bull; Batch: {{ $hdr->batch_no ?: '-' }}</div>
            </div>
            <button type="button" class="hpd-modal-close" onclick="closeFgSelisihModal()" aria-label="Tutup">&times;</button>
        </div>
        <div class="hpd-modal-body">
            <div class="hpd-modal-metrics">
                <div class="hpd-modal-metric">
                    <div class="hpd-modal-m-lbl">Setor Packing</div>
                    <div class="hpd-modal-m-val">{{ $fmtNum($setorKtn) }} Ktn</div>
                    <div class="hpd-modal-m-sub">Hasil pengemasan</div>
                </div>
                <div class="hpd-modal-metric">
                    <div class="hpd-modal-m-lbl">Diterima Gudang</div>
                    <div class="hpd-modal-m-val">{{ $terimaKtn !== null ? ($fmtNum($terimaKtn) . ' Ktn') : '-' }}</div>
                    <div class="hpd-modal-m-sub">Verifikasi gudang FG</div>
                </div>
                <div class="hpd-modal-metric {{ $selisihKtn < 0 ? 'is-neg' : 'is-pos' }}">
                    <div class="hpd-modal-m-lbl">Selisih</div>
                    <div class="hpd-modal-m-val">{{ ($selisihKtn > 0 ? '+' : '') . $fmtNum($selisihKtn) }} Ktn</div>
                    <div class="hpd-modal-m-sub">{{ ($selisihKtn > 0 ? '+' : '') . $fmtNum($fgSelisihPct) }}% ({{ $selisihKtn < 0 ? 'Kurang dari setor' : 'Lebih dari setor' }})</div>
                </div>
            </div>

            <div class="hpd-modal-box">
                <div class="hpd-modal-box-head">
                    <span class="hpd-modal-box-lbl">Catatan / Alasan Gudang</span>
                    <span class="hpd-badge {{ $verifStatus === 'TERVERIFIKASI' ? 'verified' : ($verifStatus === 'REVISI' ? 'revisi' : 'waiting') }}">
                        {{ $verifStatus === 'TERVERIFIKASI' ? 'Terverifikasi' : ($verifStatus === 'REVISI' ? 'Perlu Cek Ulang' : 'Menunggu Gudang') }}
                    </span>
                </div>
                <div class="hpd-modal-box-text" style="color: {{ !empty($hdr->verif_catatan) ? '#0f172a' : '#64748b' }};">
                    {{ !empty($hdr->verif_catatan) ? $hdr->verif_catatan : 'Tidak ada catatan tertulis dari petugas gudang saat verifikasi.' }}
                </div>
                <div class="hpd-modal-box-meta">
                    {{ $verifAtFmt ? ('Diperiksa oleh: ' . $verifByName . ' • ' . $verifAtFmt) : 'Belum ada timestamp pemeriksaan gudang.' }}
                </div>
            </div>

            <div class="hpd-modal-box">
                <div class="hpd-modal-box-head">
                    <span class="hpd-modal-box-lbl">Status Tinjauan Pimpinan</span>
                    <span class="hpd-badge {{ $atasanReviewed ? 'verified' : 'waiting' }}">
                        {{ $atasanReviewed ? 'Sudah Ditinjau' : 'Belum Ditinjau' }}
                    </span>
                </div>
                <div class="hpd-modal-box-text" style="color: {{ ($atasanReviewed && !empty($atasanCatatan)) ? '#0f172a' : '#64748b' }};">
                    @if ($atasanReviewed)
                        {{ !empty($atasanCatatan) ? $atasanCatatan : 'Selisih telah ditandai ditinjau oleh pimpinan tanpa catatan tambahan.' }}
                    @else
                        Selisih ini belum ditandai ditinjau pada menu Selisih Serah Terima.
                    @endif
                </div>
                @if ($atasanReviewed && $atasanAtFmt)
                    <div class="hpd-modal-box-meta">Ditinjau oleh: {{ $atasanByName }} &bull; {{ $atasanAtFmt }}</div>
                @endif
            </div>
        </div>
        <div class="hpd-modal-foot">
            <a href="{{ route('gudang.po.approval_center.selisih_produksi_page') }}" class="hpd-modal-link">
                <span>Buka Menu Selisih Serah Terima</span>
                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
            <button type="button" class="hpd-modal-btn-close" onclick="closeFgSelisihModal()">Tutup</button>
        </div>
    </div>
</div>

<script>
function openFgSelisihModal() {
    document.getElementById('hpdFgSelisihModal').classList.add('is-open');
}
function closeFgSelisihModal() {
    document.getElementById('hpdFgSelisihModal').classList.remove('is-open');
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeFgSelisihModal();
});
</script>
@endsection

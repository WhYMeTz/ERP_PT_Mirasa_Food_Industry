@extends('layouts.executive')

@section('title', 'Detail Produksi WIP ' . $hdr->produksi_no . ' - Portal Pimpinan')

@section('content')
@php
    $fmtNum = fn ($v, $dec = 2) => rtrim(rtrim(number_format((float) $v, $dec, ',', '.'), '0'), ',') ?: '0';
    $pabrikCd = strtoupper((string) ($hdr->lokasi_pabrik ?: ($hdr->gudang_cd ?? 'MFI')));
    if ($pabrikCd === 'BARAT' || $pabrikCd === 'MFI-CBG') $pabrikCd = 'MFI';
    if ($pabrikCd === 'TIMUR') $pabrikCd = 'BMB';
    $tglFmt = $hdr->produksi_tgl ? \Carbon\Carbon::parse($hdr->produksi_tgl)->translatedFormat('l, d F Y') : '-';
    $expFmt = $hdr->exp_date ? \Carbon\Carbon::parse($hdr->exp_date)->format('d/m/Y') : '-';
    $liniLabel = trim(str_ireplace('PRODUKSI', '', (string) ($hdr->lini_produksi ?? ''))) ?: 'Umum';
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
    .hpd-kv-list {
        padding: 0.4rem 1.15rem 0.6rem 1.15rem;
    }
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
        vertical-align: top;
    }
    .hpd-table tbody tr:hover td { background: #f8fafc; }
    .hpd-table tfoot td {
        padding: 0.82rem 0.9rem;
        background: #f8fafc;
        border-top: 1.5px solid #cbd5e1;
        font-weight: 800;
        color: #0f172a;
    }
    .hpd-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.16rem 0.5rem;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .hpd-badge.verified { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .hpd-badge.waiting { background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; }
    .hpd-badge.revisi { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .hpd-selisih-pill {
        display: inline-flex;
        padding: 0.15rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.74rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }
    .hpd-selisih-pill.zero { background: #f1f5f9; color: #475569; }
    .hpd-selisih-pill.neg { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .hpd-selisih-pill.pos { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
</style>

<div class="macos-dashboard-container">

    {{-- DARK OBSIDIAN HERO --}}
    @php
        $backQuery = array_merge(
            ['pabrik' => $pabrikCd, 'tab' => 'wip'],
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
                <div class="hpd-doc-no">{{ $hdr->produksi_no }}</div>
                <div class="hpd-meta-pills">
                    <span class="hpd-pill">{{ $hdr->gudang_nm ?? $pabrikCd }}</span>
                    <span class="hpd-pill">Lini {{ $liniLabel }}</span>
                    <span class="hpd-pill">Shift {{ $hdr->shift_cd ?: '-' }}</span>
                    <span class="hpd-pill">{{ $tglFmt }}</span>
                </div>
            </div>
            <div>
                @if ($overallVerif === 'TERVERIFIKASI')
                    <span class="hpd-status-pill verified">&#10003; Terverifikasi Gudang</span>
                @elseif ($overallVerif === 'REVISI')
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
                <span class="kpi-label">Input Bahan Baku</span>
                <span class="kpi-chip neutral">Input</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                {{ $fmtNum($inputKg) }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Kg</span>
            </div>
            <div class="kpi-sub-text">
                <span>{{ $kulitanKg > 0 ? 'Setara kulitan: ' . $fmtNum($kulitanKg) . ' Kg' : 'Total bahan baku masuk' }}</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Setor Produksi (WIP)</span>
                <span class="kpi-chip neutral">{{ $mappedOutputs->count() }} Varian</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                {{ $fmtNum($totalSetor) }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Kg</span>
            </div>
            <div class="kpi-sub-text">
                <span>Termasuk berko: {{ $fmtNum($berkoKg) }} Kg ({{ $totalSetor > 0 ? $fmtNum(($berkoKg / $totalSetor) * 100, 1) : '0' }}%)</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Diterima Gudang</span>
                @if ($hasAnyTerima)
                    <span class="kpi-chip {{ abs($totalSelisih) > 0.0001 ? 'red' : 'green' }}">
                        {{ abs($totalSelisih) > 0.0001 ? (($totalSelisih > 0 ? '+' : '') . $fmtNum($totalSelisih) . ' Kg') : 'Sesuai' }}
                    </span>
                @else
                    <span class="kpi-chip neutral">Belum Verif</span>
                @endif
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                {{ $hasAnyTerima ? $fmtNum($totalTerimaGudang) : '-' }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">{{ $hasAnyTerima ? 'Kg' : '' }}</span>
            </div>
            <div class="kpi-sub-text">
                <span>{{ $hasAnyTerima ? 'Hasil timbangan fisik terima gudang' : 'Menunggu penerimaan fisik gudang' }}</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Rendemen Produksi</span>
                <span class="kpi-chip {{ $rendemenKupas >= 42 ? 'green' : 'neutral' }}">{{ $rendemenKupas >= 42 ? 'Optimal' : 'Pantau' }}</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                {{ $fmtNum($rendemenKupas) }}<span style="font-size: 1rem; font-weight: 600; color: #71717a;">%</span>
            </div>
            <div class="kpi-sub-text">
                <span>{{ $rendemenKulit !== null ? 'Setara rendemen kulit: ' . $fmtNum($rendemenKulit) . '%' : 'Rasio output terhadap bahan masuk' }}</span>
            </div>
        </div>
    </div>

    {{-- 2 PANEL METADATA --}}
    <div class="hpd-info-grid">
        <div class="hpd-card">
            <div class="hpd-card-head">
                <span class="hpd-card-title">Parameter Operasional Produksi</span>
            </div>
            <div class="hpd-kv-list">
                <div class="hpd-kv-row"><span class="hpd-kv-k">Tanggal Produksi</span><span class="hpd-kv-v">{{ $tglFmt }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Lokasi Pabrik</span><span class="hpd-kv-v">{{ $hdr->gudang_nm ?? $pabrikCd }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Lini &amp; Shift</span><span class="hpd-kv-v">{{ $hdr->lini_produksi ?: '-' }} &bull; Shift {{ $hdr->shift_cd ?: '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Varietas Bahan</span><span class="hpd-kv-v">{{ $hdr->varietas_singkong ?: '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Dokumen BPPB Bahan</span><span class="hpd-kv-v">{{ $hdr->pakai_no ?: 'Tanpa BPPB' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Operator Pencatat</span><span class="hpd-kv-v">{{ $creatorName }}</span></div>
            </div>
        </div>

        <div class="hpd-card">
            <div class="hpd-card-head">
                <span class="hpd-card-title">Identitas Batch &amp; Serah Terima Gudang</span>
            </div>
            <div class="hpd-kv-list">
                <div class="hpd-kv-row"><span class="hpd-kv-k">No. Batch Persediaan</span><span class="hpd-kv-v">{{ $hdr->batch_wip_no ?: 'BELUM TERBIT' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Estimasi Kadaluarsa</span><span class="hpd-kv-v">{{ $expFmt }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Gudang Tujuan</span><span class="hpd-kv-v">{{ $hdr->gudang_nm ?? '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Total Setor vs Terima</span><span class="hpd-kv-v">{{ $fmtNum($totalSetor) }} Kg &rarr; {{ $hasAnyTerima ? $fmtNum($totalTerimaGudang) . ' Kg' : 'Menunggu' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Selisih Bersih</span><span class="hpd-kv-v" style="color: {{ abs($totalSelisih) > 0.0001 ? '#b91c1c' : '#047857' }};">{{ $hasAnyTerima ? (($totalSelisih > 0 ? '+' : '') . $fmtNum($totalSelisih) . ' Kg') : '-' }}</span></div>
                <div class="hpd-kv-row"><span class="hpd-kv-k">Catatan Produksi</span><span class="hpd-kv-v">{{ $hdr->catatan_txt ?: '-' }}</span></div>
            </div>
        </div>
    </div>

    {{-- TABEL 1: RINCIAN HASIL PRODUKSI VS PENERIMAAN GUDANG --}}
    <div class="hpd-card" style="margin-bottom: 1.15rem;">
        <div class="hpd-card-head">
            <span class="hpd-card-title">1. Rincian Output Produksi WIP &amp; Verifikasi Penerimaan Gudang</span>
            <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">{{ $mappedOutputs->count() }} Varian Output</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="hpd-table">
                <thead>
                    <tr>
                        <th style="text-align: center; width: 44px;">No</th>
                        <th style="text-align: left;">Varian Barang WIP</th>
                        <th style="text-align: left;">Batch Varian</th>
                        <th style="text-align: right;">Setor Produksi</th>
                        <th style="text-align: right;">Diterima Gudang</th>
                        <th style="text-align: center;">Selisih</th>
                        <th style="text-align: right;">Porsi</th>
                        <th style="text-align: left;">Verifikasi &amp; Catatan Gudang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mappedOutputs as $idx => $item)
                        <tr>
                            <td style="text-align: center; color: #94a3b8; font-weight: 600;">{{ $idx + 1 }}</td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a;">{{ $item['barang_nm'] }}</div>
                                <div style="font-size: 0.72rem; color: #64748b;">{{ $item['barang_cd'] }} &bull; {{ $item['kategori'] }}</div>
                            </td>
                            <td style="white-space: nowrap; color: #334155; font-weight: 600;">{{ $item['batch_no'] }}</td>
                            <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                <div style="font-weight: 700; color: #0f172a;">{{ $fmtNum($item['qty_setor']) }} Kg</div>
                                @if ($item['is_non_kg'])
                                    <div style="font-size: 0.7rem; color: #64748b;">{{ $fmtNum($item['qty_hasil']) }} {{ $item['satuan'] }}</div>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                @if ($item['qty_terima'] !== null)
                                    <div style="font-weight: 700; color: #0f172a;">{{ $fmtNum($item['qty_terima']) }} Kg</div>
                                    @if ($item['is_non_kg'])
                                        <div style="font-size: 0.7rem; color: #64748b;">{{ $fmtNum($item['qty_terima_raw']) }} {{ $item['satuan'] }}</div>
                                    @endif
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                @if ($item['selisih'] === null)
                                    <span style="color: #94a3b8;">-</span>
                                @elseif (abs($item['selisih']) <= 0.0001)
                                    <span class="hpd-selisih-pill zero">0 Kg</span>
                                @elseif ($item['selisih'] < 0)
                                    <span class="hpd-selisih-pill neg">{{ $fmtNum($item['selisih']) }} Kg</span>
                                @else
                                    <span class="hpd-selisih-pill pos">+{{ $fmtNum($item['selisih']) }} Kg</span>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap; color: #475569; font-variant-numeric: tabular-nums;">
                                {{ $fmtNum($item['porsi'], 1) }}%
                            </td>
                            <td>
                                @if ($item['verif_status'] === 'TERVERIFIKASI')
                                    <span class="hpd-badge verified">Terverifikasi</span>
                                @elseif ($item['verif_status'] === 'REVISI')
                                    <span class="hpd-badge revisi">Perlu Cek Ulang</span>
                                @else
                                    <span class="hpd-badge waiting">Menunggu Gudang</span>
                                @endif
                                @if ($item['verif_at'])
                                    <div style="font-size: 0.71rem; color: #64748b; margin-top: 0.25rem;">
                                        Oleh: <strong>{{ $item['verif_by'] }}</strong> &bull; {{ $item['verif_at'] }}
                                    </div>
                                @endif
                                @if ($item['verif_catatan'])
                                    <div style="font-size: 0.73rem; color: #334155; margin-top: 0.2rem;">
                                        {{ $item['verif_catatan'] }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 1.75rem; color: #64748b;">
                                Belum ada rincian varian output untuk dokumen ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($mappedOutputs->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="3" style="text-align: right;">TOTAL KESELURUHAN</td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $fmtNum($totalSetor) }} Kg</td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $hasAnyTerima ? $fmtNum($totalTerimaGudang) . ' Kg' : '-' }}</td>
                            <td style="text-align: center; font-variant-numeric: tabular-nums; color: {{ abs($totalSelisih) > 0.0001 ? '#b91c1c' : '#047857' }};">
                                {{ $hasAnyTerima ? (($totalSelisih > 0 ? '+' : '') . $fmtNum($totalSelisih) . ' Kg') : '-' }}
                            </td>
                            <td style="text-align: right;">100%</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- TABEL 2: RINCIAN PEMAKAIAN BAHAN BAKU & PENOLONG (BPPB) --}}
    <div class="hpd-card">
        <div class="hpd-card-head">
            <span class="hpd-card-title">2. Rincian Pemakaian Bahan Baku &amp; Penolong (BPPB)</span>
            <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">
                {{ $hdr->pakai_no ? ($hdr->pakai_no . ' • ' . $materials->count() . ' Item') : 'Tanpa BPPB' }}
            </span>
        </div>
        <div style="overflow-x: auto;">
            <table class="hpd-table">
                <thead>
                    <tr>
                        <th style="text-align: center; width: 44px;">No</th>
                        <th style="text-align: left;">Kode &amp; Nama Bahan</th>
                        <th style="text-align: left;">No. Batch Bahan</th>
                        <th style="text-align: right;">Qty Terpakai</th>
                        <th style="text-align: left;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($materials as $mIdx => $mat)
                        <tr>
                            <td style="text-align: center; color: #94a3b8; font-weight: 600;">{{ $mIdx + 1 }}</td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a;">{{ $mat->barang_nm ?? '-' }}</div>
                                <div style="font-size: 0.72rem; color: #64748b;">{{ $mat->barang_cd ?? '-' }}</div>
                            </td>
                            <td style="white-space: nowrap; color: #334155; font-weight: 600;">{{ $mat->batch_no ?: '-' }}</td>
                            <td style="text-align: right; white-space: nowrap; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                {{ $fmtNum($mat->qty_keluar) }} {{ $mat->satuan_cd ?: '' }}
                            </td>
                            <td style="color: #475569;">{{ $mat->keterangan_txt ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 1.5rem; color: #64748b;">
                                Tidak ada rincian pemakaian bahan (BPPB) yang terhubung ke dokumen ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

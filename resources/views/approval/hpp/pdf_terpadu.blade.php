@php
    $tglCarbon = \Carbon\Carbon::parse($produksi->produksi_tgl)->locale('id');
    $pabrikCd = strtoupper(trim((string) ($produksi->lokasi_pabrik ?? 'MFI')));
    $isBmb = in_array($pabrikCd, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'], true);
    $pabrikLabel = $isBmb ? 'CV. Bahtera Mandiri Bersama (BMB)' : 'PT. Mirasa Food Industry (MFI)';

    $sTipe = strtoupper((string) ($singkong_tipe ?? 'KULIT'));
    $isKupas = $sTipe === 'KUPAS';
    $isCampur = $sTipe === 'CAMPUR';
    $rKulit = (float) ($rendemen_kulit_persen ?? $rendemen_persen ?? 0);
    $rKupas = (float) ($rendemen_kupas_persen ?? 0);
    $activeRendemen = $isKupas ? $rKupas : $rKulit;

    $allBahanItems = collect($bahan_baku_items ?? [])
        ->filter(fn ($b) => (float) ($b['qty'] ?? 0) > 0 || (float) ($b['subtotal'] ?? 0) > 0)
        ->values();

    $sumOutputQtyKg = (float) collect($outputs_list ?? [])->sum('qty_kg');
    $sisaList = collect($outputs_list ?? [])->filter(fn ($o) => ($o['remaining_kg'] ?? 0) > 0.01)->values();

    $isFinal = ($produksi->hpp_finalized_at !== null)
        || ($produksi->jurnal_id !== null)
        || (float) $produksi->cng_nilai > 0
        || (float) $produksi->tk_total_nilai > 0
        || str_contains((string) ($produksi->catatan_txt ?? ''), '[HPP FINAL')
        || str_contains((string) ($produksi->catatan_txt ?? ''), 'HPP Finance');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar HPP Terpadu - {{ $produksi->produksi_no }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 11mm 13mm 14mm 13mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 8.2pt;
            color: #1e293b;
            line-height: 1.32;
            margin: 0;
            padding: 0;
        }

        /* Kop Resmi Standar Sistem PT Mirasa Food Industry */
        .kop-table {
            width: 100%;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 7px;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .kop-logo { width: 64px; vertical-align: middle; text-align: center; }
        .kop-slogan {
            font-size: 5.5pt;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 0.3px;
            margin-top: 2px;
            white-space: nowrap;
        }
        .kop-text { padding-left: 10px; vertical-align: middle; text-align: left; }
        .kop-company { font-size: 12.5pt; font-weight: bold; color: #0f172a; letter-spacing: 0.4px; }
        .kop-sub { font-size: 7.2pt; color: #475569; margin-top: 2px; }
        .kop-title-box { text-align: right; vertical-align: middle; }
        .doc-title { font-size: 11.5pt; font-weight: bold; color: #0f172a; text-transform: uppercase; letter-spacing: 0.4px; }
        .doc-number { font-size: 9pt; font-family: monospace; font-weight: bold; color: #0284c7; margin-top: 2px; }
        .doc-sub-meta { font-size: 7pt; color: #64748b; margin-top: 2px; }

        /* Meta Informasi Dokumen */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            font-size: 8pt;
        }
        .meta-table td {
            padding: 4px 7px;
            vertical-align: top;
            border-bottom: 1px solid #e2e8f0;
        }
        .meta-label { font-weight: bold; color: #475569; width: 17%; }
        .meta-val { color: #0f172a; width: 33%; }

        /* Summary 4 Box KPI */
        .metrics-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .metric-box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px 8px;
            width: 25%;
            vertical-align: top;
        }
        .metric-box.highlight {
            background: #f1f5f9;
            border-color: #0f172a;
        }
        .metric-title {
            font-size: 6.8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #475569;
        }
        .metric-value {
            font-size: 10.2pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .metric-sub {
            font-size: 6.8pt;
            color: #64748b;
            margin-top: 2px;
        }

        /* Section Title */
        .section-title {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            margin: 12px 0 5px 0;
            border-left: 3.5px solid #0f172a;
            padding: 2px 0 2px 7px;
            text-transform: uppercase;
            background: #f8fafc;
        }
        .sub-section-title {
            font-size: 8pt;
            font-weight: bold;
            color: #334155;
            margin: 8px 0 4px 0;
            text-transform: uppercase;
        }

        /* Data Tables Standar Sistem */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 9px;
        }
        table.data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 5px 6px;
            font-size: 7.4pt;
            border: 1px solid #334155;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }
        table.data-table td {
            padding: 4.5px 6px;
            border: 1px solid #cbd5e1;
            font-size: 7.6pt;
            vertical-align: middle;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        table.data-table tfoot td {
            background-color: #f1f5f9 !important;
            border-top: 1.2px solid #94a3b8;
            font-size: 7.8pt;
        }

        .pkg-card {
            border: 1px solid #94a3b8;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .pkg-card-head {
            background: #e2e8f0;
            padding: 5px 8px;
            border-bottom: 1px solid #94a3b8;
            font-size: 8pt;
            font-weight: bold;
            color: #0f172a;
        }
        .pkg-card-body {
            padding: 6px 8px;
        }

        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-bold { font-weight: bold; }

        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 6.5pt;
            font-weight: bold;
            border: 1px solid #cbd5e1;
            background: #f1f5f9;
            color: #334155;
        }
        .badge-kw2 { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .badge-hold { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        .badge-afkir { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
        .badge-ok { background: #ecfdf5; color: #065f46; border-color: #a7f3d0; }

        .notice-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 7.6pt;
            margin-bottom: 8px;
        }

        .ttd-table {
            width: 100%;
            margin-top: 18px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .ttd-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 0 8px;
        }
        .ttd-box {
            border: 1px dashed #94a3b8;
            border-radius: 4px;
            padding: 7px 6px;
            background: #ffffff;
        }
        .ttd-role { font-size: 7.2pt; color: #64748b; }
        .ttd-title { font-size: 8pt; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .ttd-space { height: 42px; }
        .ttd-line { font-size: 7.5pt; color: #334155; border-top: 1px solid #cbd5e1; padding-top: 3px; margin: 0 12px; }

        .footer-meta {
            margin-top: 10px;
            font-size: 6.8pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
            text-align: right;
        }
    </style>
</head>
<body>

    {{-- KOP RESMI SISTEM --}}
    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" style="width: 50px; height: auto;" alt="Logo MFI">
                @endif
                <div class="kop-slogan">ENAK - GURIH - LEZAT</div>
            </td>
            <td class="kop-text">
                <div class="kop-company">{{ strtoupper($pabrikLabel) }}</div>
                <div class="kop-sub">Industri Pengolahan Makanan Ringan &amp; Keripik Tradisional Modern</div>
                <div class="kop-sub">Dukuh Krajan RT 02/RW 01, Gatak, Delanggu, Klaten, Jawa Tengah</div>
            </td>
            <td class="kop-title-box">
                <div class="doc-title">LEMBAR HPP TERPADU</div>
                <div class="doc-number">{{ $produksi->produksi_no }}</div>
                <div class="doc-sub-meta">Status HPP: {{ $isFinal ? 'FINAL' : 'MENUNGGU FINALISASI' }}</div>
            </td>
        </tr>
    </table>

    {{-- METADATA SPK --}}
    <table class="meta-table">
        <tr>
            <td class="meta-label">Tanggal Produksi</td>
            <td class="meta-val">{{ $tglCarbon->translatedFormat('l, d F Y') }}</td>
            <td class="meta-label">No. Batch WIP</td>
            <td class="meta-val"><strong>{{ $produksi->batch_wip_no ?: '-' }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Lini &amp; Shift</td>
            <td class="meta-val">{{ $produksi->lini_produksi ?: 'PRODUKSI MANUAL' }} &bull; Shift {{ strtoupper($produksi->shift_cd ?: 'A') }}</td>
            <td class="meta-label">Dokumen BPPB</td>
            <td class="meta-val">{{ $produksi->pemakaianBahan?->pakai_no ?: 'Tanpa BPPB' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Gudang Asal</td>
            <td class="meta-val">{{ $produksi->gudang?->gudang_nm ?? $pabrikLabel }}</td>
            <td class="meta-label">Status Pengemasan</td>
            <td class="meta-val">{{ count($packaging_branches ?? []) > 0 ? ('Terkemas (' . count($packaging_branches) . ' Dokumen FG)') : 'Belum Dikemas' }}</td>
        </tr>
        @if(!empty(trim((string) $produksi->catatan_txt)))
            <tr>
                <td class="meta-label">Catatan Produksi</td>
                <td colspan="3" class="meta-val">{{ $produksi->catatan_txt }}</td>
            </tr>
        @endif
    </table>

    {{-- RINGKASAN 4 METRIK UTAMA --}}
    <table class="metrics-table">
        <tr>
            <td class="metric-box">
                <div class="metric-title">1. Biaya Pengolahan (WIP)</div>
                <div class="metric-value">Rp {{ number_format($total_dapur_nilai, 0, ',', '.') }}</div>
                <div class="metric-sub">Output: {{ number_format($total_wip_kg_produced, 2, ',', '.') }} Kg Curah</div>
            </td>
            <td class="metric-box">
                <div class="metric-title">2. Tambahan Biaya Kemas</div>
                <div class="metric-value">Rp {{ number_format($total_biaya_tambahan_kemas ?? 0, 0, ',', '.') }}</div>
                <div class="metric-sub">Kemasan &amp; Upah ({{ count($packaging_branches ?? []) }} Dok)</div>
            </td>
            <td class="metric-box highlight">
                @if(count($packaging_branches ?? []) > 0)
                    <div class="metric-title">3. Total HPP Barang Jadi (FG)</div>
                    <div class="metric-value">Rp {{ number_format($total_biaya_kemas_kumulatif, 0, ',', '.') }}</div>
                    <div class="metric-sub">{{ number_format($total_hasil_karton_kumulatif, 0, ',', '.') }} Ktn ({{ number_format($total_hasil_pcs_kumulatif, 0, ',', '.') }} Pcs)</div>
                @else
                    <div class="metric-title">3. Total Biaya Pabrik</div>
                    <div class="metric-value">Rp {{ number_format($grand_total_biaya_pabrik, 0, ',', '.') }}</div>
                    <div class="metric-sub">100% tersimpan di Gudang WIP</div>
                @endif
            </td>
            <td class="metric-box">
                <div class="metric-title">4. Rasio Rendemen</div>
                <div class="metric-value">{{ number_format($activeRendemen, 2, ',', '.') }}% ({{ $isCampur ? 'Setara Kulit' : ($isKupas ? 'Kupas' : 'Kulit') }})</div>
                <div class="metric-sub">
                    @if($isKupas)
                        Setara Kulit: {{ number_format($rKulit, 2, ',', '.') }}%
                    @elseif($isCampur)
                        Setara Kupas: {{ number_format($rKupas, 2, ',', '.') }}%
                    @else
                        Standar Kulit: &ge; 33,0%
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- TAHAP 1: RINCIAN BAHAN BAKU, GAS CNG & TENAGA KERJA --}}
    <div class="section-title">Tahap 1 &mdash; Biaya Pengolahan Produksi (WIP)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 31%;">Nama Bahan Baku &amp; Penolong</th>
                <th style="width: 14%;">Kategori</th>
                <th style="width: 14%;">Batch Gudang</th>
                <th style="width: 12%;" class="text-right">Qty Keluar</th>
                <th style="width: 12%;" class="text-right">Harga Satuan</th>
                <th style="width: 13%;" class="text-right">Subtotal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($allBahanItems as $bIdx => $bItem)
                <tr>
                    <td class="text-center">{{ $bIdx + 1 }}</td>
                    <td>
                        <strong>{{ $bItem['barang_nm'] }}</strong>
                        <div style="font-size: 6.6pt; color: #64748b;">{{ $bItem['barang_cd'] }}</div>
                    </td>
                    <td>{{ $bItem['kategori'] }}</td>
                    <td style="font-family: monospace;">{{ $bItem['batch_no'] }}</td>
                    <td class="text-right">{{ number_format((float) $bItem['qty'], 2, ',', '.') }} {{ $bItem['satuan'] }}</td>
                    <td class="text-right">Rp {{ number_format((float) $bItem['harga_satuan'], 2, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format((float) $bItem['subtotal'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="color: #64748b; padding: 8px;">Tidak ada data pemakaian bahan baku pada dokumen ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="text-right">Subtotal Bahan Baku &amp; Penolong:</td>
                <td class="text-right font-bold">Rp {{ number_format($total_bahan_nilai, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="6" class="text-right">(+) Biaya Energi Gas CNG:</td>
                <td class="text-right font-bold">Rp {{ number_format($cng_nilai, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="6" class="text-right">(+) Biaya Tenaga Kerja Langsung (BTKL):</td>
                <td class="text-right font-bold">Rp {{ number_format($upah_dapur_nilai, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="6" class="text-right font-bold" style="color: #0f172a;">= TOTAL BIAYA PENGOLAHAN (WIP):</td>
                <td class="text-right font-bold" style="color: #0f172a;">Rp {{ number_format($total_dapur_nilai, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- HASIL TIMBANGAN PRODUK (WIP OUTPUT) --}}
    <div class="sub-section-title">Hasil Timbangan Curah Masak (WIP Output)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 26%;">Varian Output Curah</th>
                <th style="width: 9%;" class="text-center">Grade</th>
                <th style="width: 14%;">Batch WIP</th>
                <th style="width: 11%;" class="text-right">Qty (Kg)</th>
                <th style="width: 8%;" class="text-right">Porsi</th>
                <th style="width: 11%;" class="text-right">HPP WIP/Kg</th>
                <th style="width: 12%;" class="text-right">Total Nilai</th>
                <th style="width: 15%;" class="text-center">Status Kemas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($outputs_list ?? [] as $oIdx => $outItem)
                @php
                    $g = strtoupper((string) ($outItem['grade_cd'] ?? 'RILIS'));
                    $outPorsi = $sumOutputQtyKg > 0 ? round(((float) ($outItem['qty_kg'] ?? 0) / $sumOutputQtyKg) * 100, 2) : 0;
                    $badgeCls = $g === 'KW2' ? 'badge-kw2' : ($g === 'HOLD' ? 'badge-hold' : ($g === 'AFKIR' ? 'badge-afkir' : 'badge-ok'));
                @endphp
                <tr>
                    <td class="text-center">{{ $oIdx + 1 }}</td>
                    <td>
                        <strong>{{ $outItem['barang_nm'] }}</strong>
                        <div style="font-size: 6.5pt; color: #64748b;">Kategori: {{ $outItem['kategori_output'] }}</div>
                    </td>
                    <td class="text-center"><span class="badge {{ $badgeCls }}">{{ $g === 'KW2' ? 'KW 2' : $g }}</span></td>
                    <td style="font-family: monospace;">{{ $outItem['batch_no'] }}</td>
                    <td class="text-right font-bold">{{ number_format((float) $outItem['qty_kg'], 2, ',', '.') }} Kg</td>
                    <td class="text-right">{{ number_format($outPorsi, 2, ',', '.') }}%</td>
                    <td class="text-right">Rp {{ number_format((float) $outItem['hpp_per_kg'], 2, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format((float) $outItem['subtotal_nilai'], 0, ',', '.') }}</td>
                    <td class="text-center">
                        @if(!empty($outItem['is_fully_packed']))
                            Terserap 100%
                        @elseif(($outItem['consumed_kg'] ?? 0) > 0)
                            Dikemas {{ number_format((float) $outItem['consumed_kg'], 1, ',', '.') }} kg
                        @else
                            Belum Dikemas
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="color: #64748b; padding: 8px;">Belum ada rincian timbangan output WIP.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- TAHAP 2: RINCIAN LENGKAP PENGEMASAN BARANG JADI (FG) --}}
    <div class="section-title">Tahap 2 &mdash; Rincian Lengkap Pengemasan Barang Jadi (FG)</div>
    @forelse($packaging_branches ?? [] as $pIdx => $pb)
        @php
            $pbIsKw2 = collect($pb['wip_taken'] ?? [])->contains(fn ($wt) => !empty($wt['is_kw2']))
                || str_contains(strtoupper((string) ($pb['barang_jadi_nm'] ?? '')), 'KW 2');
        @endphp
        <div class="pkg-card">
            <div class="pkg-card-head">
                #{{ $pIdx + 1 }} &bull; {{ $pb['pack_no'] }} &mdash; {{ $pb['barang_jadi_nm'] ?? '-' }} ({{ $pb['barang_jadi_cd'] ?? '-' }})
                @if($pbIsKw2)
                    <span class="badge badge-kw2" style="margin-left: 4px;">KW 2</span>
                @endif
                <span style="float: right; font-weight: normal; color: #334155;">
                    {{ !empty($pb['pack_tgl']) ? \Carbon\Carbon::parse($pb['pack_tgl'])->format('d/m/Y') : '-' }} &bull; Shift {{ $pb['shift'] ?? 'A' }} &bull; Operator: {{ $pb['operator_nama'] ?? '-' }}
                </span>
            </div>
            <div class="pkg-card-body">
                <table class="meta-table" style="margin-bottom: 6px; background: #ffffff;">
                    <tr>
                        <td class="meta-label">Batch FG / Exp</td>
                        <td class="meta-val"><strong>{{ $pb['batch_no'] ?: '-' }}</strong> ({{ !empty($pb['expired_tgl']) ? \Carbon\Carbon::parse($pb['expired_tgl'])->format('d/m/Y') : '-' }})</td>
                        <td class="meta-label">Output Pengemasan</td>
                        <td class="meta-val"><strong>{{ number_format((float) ($pb['hasil_karton_qty'] ?? 0), 0, ',', '.') }} Karton</strong> ({{ number_format((float) ($pb['hasil_pcs_qty'] ?? 0), 0, ',', '.') }} Pcs)</td>
                    </tr>
                    <tr>
                        <td class="meta-label">HPP per Karton</td>
                        <td class="meta-val font-bold">Rp {{ number_format((float) ($pb['hpp_per_karton'] ?? 0), 0, ',', '.') }}</td>
                        <td class="meta-label">HPP per Pcs</td>
                        <td class="meta-val font-bold">Rp {{ number_format((float) ($pb['hpp_per_pcs'] ?? 0), 2, ',', '.') }}</td>
                    </tr>
                </table>

                <table class="data-table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th style="width: 36%;">Komponen Biaya (WIP, Bumbu &amp; Kemasan)</th>
                            <th style="width: 15%;">Kategori</th>
                            <th style="width: 14%;">No. Batch</th>
                            <th style="width: 11%;" class="text-right">Qty</th>
                            <th style="width: 11%;" class="text-right">Harga Satuan</th>
                            <th style="width: 13%;" class="text-right">Subtotal (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pb['wip_taken'] ?? [] as $wItem)
                            <tr>
                                <td>
                                    <strong>{{ $wItem['barang_nm'] }}</strong>
                                    @if(!empty($wItem['is_kw2']))
                                        <span class="badge badge-kw2" style="margin-left: 3px;">KW 2</span>
                                    @endif
                                </td>
                                <td>Curah WIP</td>
                                <td style="font-family: monospace;">{{ $wItem['batch_no'] ?? '-' }}</td>
                                <td class="text-right">{{ number_format((float) ($wItem['qty'] ?? 0), 2, ',', '.') }} {{ $wItem['satuan'] ?? '' }}</td>
                                <td class="text-right">Rp {{ number_format((float) ($wItem['harga_satuan'] ?? 0), 2, ',', '.') }}</td>
                                <td class="text-right font-bold">Rp {{ number_format((float) ($wItem['subtotal_nilai'] ?? 0), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        @foreach($pb['kemasan_materials'] ?? [] as $kItem)
                            <tr>
                                <td>{{ $kItem['barang_nm'] }}</td>
                                <td>{{ $kItem['kategori_bahan'] ?? 'KEMASAN' }}</td>
                                <td style="font-family: monospace;">{{ $kItem['batch_no'] ?? '-' }}</td>
                                <td class="text-right">{{ number_format((float) ($kItem['qty'] ?? 0), 2, ',', '.') }} {{ $kItem['satuan'] ?? '' }}</td>
                                <td class="text-right">Rp {{ number_format((float) ($kItem['harga_satuan'] ?? 0), 0, ',', '.') }}</td>
                                <td class="text-right font-bold">Rp {{ number_format((float) ($kItem['subtotal_nilai'] ?? 0), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-right">Subtotal WIP (Rp {{ number_format((float) ($pb['total_biaya_wip'] ?? 0), 0, ',', '.') }}) + Kemasan/Bumbu (Rp {{ number_format((float) ($pb['total_biaya_kemasan'] ?? 0), 0, ',', '.') }}) + Upah Packing {{ (int) ($pb['jumlah_personil'] ?? 0) }} Org (Rp {{ number_format((float) ($pb['total_biaya_tenaga_kerja'] ?? 0), 0, ',', '.') }}):</td>
                            <td class="text-right font-bold" style="color: #0f172a;">Rp {{ number_format((float) ($pb['total_biaya_produksi'] ?? 0), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @empty
        <div class="notice-box">Belum ada dokumen pengemasan barang jadi (FG) yang terhubung ke batch produksi ini.</div>
    @endforelse

    @if(count($packaging_branches ?? []) > 0)
        <table class="data-table">
            <tfoot>
                <tr>
                    <td class="text-right font-bold" style="width: 72%;">TOTAL AKUMULASI HPP BARANG JADI (FG) ({{ number_format($total_hasil_karton_kumulatif, 0, ',', '.') }} Karton / {{ number_format($total_hasil_pcs_kumulatif, 0, ',', '.') }} Pcs):</td>
                    <td class="text-right font-bold" style="width: 28%; color: #0f172a;">Rp {{ number_format($total_biaya_kemas_kumulatif, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    @if($sisaList->count() > 0)
        <div class="sub-section-title">Sisa Curah WIP Belum Dikemas</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 40%;">Varian Curah WIP</th>
                    <th style="width: 20%;">Batch</th>
                    <th style="width: 20%;" class="text-right">Sisa Tersimpan</th>
                    <th style="width: 20%;" class="text-right">Estimasi Nilai</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sisaList as $sisa)
                    @php $estVal = round(($sisa['remaining_kg'] ?? 0) * ($sisa['hpp_per_kg'] ?? 0)); @endphp
                    <tr>
                        <td><strong>{{ $sisa['barang_nm'] }}</strong></td>
                        <td style="font-family: monospace;">{{ $sisa['batch_no'] ?? ($produksi->batch_wip_no ?: '-') }}</td>
                        <td class="text-right font-bold">{{ number_format((float) $sisa['remaining_kg'], 2, ',', '.') }} Kg</td>
                        <td class="text-right font-bold">Rp {{ number_format($estVal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- RIWAYAT REVISI / ADJUSTMENT HPP --}}
    @if(isset($adjustmentLogs) && $adjustmentLogs->count() > 0)
        <div class="section-title">Riwayat Revisi / Adjustment HPP ({{ $adjustmentLogs->count() }} Revisi)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 18%;">No. Berita Acara</th>
                    <th style="width: 11%;">Komponen</th>
                    <th style="width: 18%;" class="text-right">Biaya Total Revisi</th>
                    <th style="width: 16%;" class="text-right">HPP / Kg Revisi</th>
                    <th style="width: 23%;">Alasan &amp; Rincian Perubahan</th>
                    <th style="width: 14%;">Operator</th>
                </tr>
            </thead>
            <tbody>
                @foreach($adjustmentLogs as $log)
                    @php
                        $selisihBiaya = (float) ($log->selisih_biaya ?? ((float)$log->total_biaya_sesudah - (float)($log->total_biaya_sebelum ?? 0)));
                        $selisihHpp = (float) ($log->selisih_hpp ?? ((float)$log->hpp_sesudah - (float)($log->hpp_sebelum ?? 0)));
                        $cleanAlasan = trim(preg_replace('/\[Ref:\s*[^\]]+\]\s*/i', '', (string) ($log->alasan_txt ?? '-'))) ?: ($log->alasan_txt ?? '-');
                        $changes = is_array($log->perubahan_field_json) ? $log->perubahan_field_json : [];
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $log->adj_no }}</strong>
                            <div style="font-size: 6.6pt; color: #64748b;">{{ \Carbon\Carbon::parse($log->adj_tgl)->format('d/m/Y') }}</div>
                        </td>
                        <td>{{ $log->kategori_komponen ?: 'MULTI' }}</td>
                        <td class="text-right">
                            <strong>Rp {{ number_format((float) $log->total_biaya_sesudah, 0, ',', '.') }}</strong>
                            <div style="font-size: 6.5pt; color: #64748b;">Selisih: {{ $selisihBiaya >= 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihBiaya), 0, ',', '.') }}</div>
                        </td>
                        <td class="text-right">
                            <strong>Rp {{ number_format((float) ($log->hpp_sesudah ?? 0), 2, ',', '.') }}</strong>
                            <div style="font-size: 6.5pt; color: #64748b;">Selisih: {{ $selisihHpp >= 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihHpp), 2, ',', '.') }}</div>
                        </td>
                        <td>
                            <div>{{ $cleanAlasan }}</div>
                            @foreach($changes as $fKey => $fVal)
                                @php
                                    $oldV = (float) ($fVal['old_subtotal'] ?? $fVal['old'] ?? 0);
                                    $newV = (float) ($fVal['new_subtotal'] ?? $fVal['new'] ?? 0);
                                @endphp
                                @if(isset($fVal['type']) && $fVal['type'] === 'STOCK_DEDUCTION')
                                    <div style="font-size: 6.6pt; color: #475569;">&bull; {{ $fVal['label'] ?? $fKey }}: {{ $fVal['new'] ?? '-' }}</div>
                                @elseif(abs($newV - $oldV) >= 0.01)
                                    <div style="font-size: 6.6pt; color: #475569;">&bull; {{ $fVal['label'] ?? $fKey }}: {{ number_format($oldV, 0, ',', '.') }} &rarr; {{ number_format($newV, 0, ',', '.') }}</div>
                                @endif
                            @endforeach
                        </td>
                        <td>{{ $log->created_by ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- TANDA TANGAN RESMI --}}
    <table class="ttd-table">
        <tr>
            <td>
                <div class="ttd-box">
                    <div class="ttd-role">Disiapkan Oleh,</div>
                    <div class="ttd-title">Admin Produksi</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line">( .................................... )</div>
                </div>
            </td>
            <td>
                <div class="ttd-box">
                    <div class="ttd-role">Diverifikasi Oleh,</div>
                    <div class="ttd-title">Finance &amp; Akuntansi HPP</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line">( .................................... )</div>
                </div>
            </td>
            <td>
                <div class="ttd-box">
                    <div class="ttd-role">Mengetahui,</div>
                    <div class="ttd-title">Pimpinan / Manajemen</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line">( .................................... )</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-meta">
        Dicetak resmi dari ERP PT Mirasa Food Industry &bull; Oleh: {{ $printedBy }} &bull; Tanggal Cetak: {{ $printedAt }} WIB
    </div>
</body>
</html>

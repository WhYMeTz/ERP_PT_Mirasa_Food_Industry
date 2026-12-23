<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Rekapitulasi HPP &amp; Rendemen Produksi - {{ strtoupper($monthName) }} {{ $year }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 10mm 10mm 12mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 7.5pt;
            color: #0f172a;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }

        .kop-table {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .kop-text {
            vertical-align: middle;
            text-align: left;
        }
        .kop-company {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.4px;
        }
        .kop-sub {
            font-size: 7pt;
            color: #475569;
            margin-top: 1px;
        }
        .kop-title-box {
            text-align: right;
            vertical-align: middle;
            white-space: nowrap;
        }
        .doc-title {
            font-size: 11.5pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .doc-meta {
            font-size: 7pt;
            color: #475569;
            margin-top: 2px;
        }

        /* Summary KPI Bar */
        .kpi-table {
            width: 100%;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .kpi-box {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            background: #f8fafc;
            border-radius: 4px;
            text-align: left;
        }
        .kpi-label {
            font-size: 6pt;
            color: #475569;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .kpi-val {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .kpi-sub {
            font-size: 6pt;
            color: #64748b;
            margin-top: 1px;
        }

        /* Data Table */
        .grid-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
        }
        .grid-table thead {
            display: table-header-group;
        }
        .grid-table tr {
            page-break-inside: avoid;
        }
        .grid-table th {
            background-color: #0f172a;
            color: #ffffff;
            border: 0.5px solid #0f172a;
            padding: 5px 4px;
            text-align: center;
            font-weight: bold;
            font-size: 6.5pt;
            text-transform: uppercase;
        }
        .grid-table td {
            border: 0.5px solid #cbd5e1;
            padding: 4.5px 5px;
            vertical-align: middle;
        }
        .sub-info {
            font-size: 6pt;
            color: #64748b;
            display: block;
            margin-top: 1px;
        }
        .text-center { text-align: center !important; }
        .text-left { text-align: left !important; }
        .text-right { text-align: right !important; }
        .font-bold { font-weight: bold; }
        .row-total td {
            background-color: #f1f5f9;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
            font-weight: bold;
            color: #0f172a;
            padding: 6px 5px;
        }

        /* Footer signatures */
        .sign-table {
            width: 100%;
            margin-top: 18px;
            border-collapse: collapse;
            font-size: 7pt;
            page-break-inside: avoid;
        }
        .sign-box {
            width: 25%;
            text-align: center;
            vertical-align: top;
            padding: 4px;
            color: #334155;
        }
    </style>
</head>
<body>

    {{-- KOP SURAT --}}
    <table class="kop-table">
        <tr>
            <td class="kop-text">
                <div class="kop-company">PT. MIRASA FOOD INDUSTRY</div>
                <div class="kop-sub">Sistem Informasi Manufaktur &amp; Akuntansi Biaya Produksi</div>
            </td>
            <td class="kop-title-box">
                <div class="doc-title">BUKU REKAPITULASI HPP &amp; RENDEMEN PRODUKSI</div>
                <div class="doc-meta">Periode: {{ strtoupper($monthName) }} {{ $year }} &bull; Dicetak: {{ date('d/m/Y H:i') }} &bull; Oleh: {{ Auth::user()->username ?? (Auth::user()->name ?? 'Admin') }}</div>
            </td>
        </tr>
    </table>

    @php
        $tot = $report['totals'];
        $activeDays = collect($report['days'] ?? [])->filter(fn($d) => !empty($d['has_data']))->values();
        $totalOtherBahan = (float) ($tot['minyak_nilai'] ?? 0)
            + (float) ($tot['bumbu_nilai'] ?? 0)
            + (float) ($tot['karton_baru_nilai'] ?? 0)
            + (float) ($tot['karton_bekas_nilai'] ?? 0)
            + (float) ($tot['plastik_hd_nilai'] ?? 0)
            + (float) ($tot['lakban_besar_nilai'] ?? 0)
            + (float) ($tot['lakban_kecil_nilai'] ?? 0)
            + (float) ($tot['tali_rafia_nilai'] ?? 0)
            + (float) ($tot['fotocopy_nilai'] ?? 0)
            + (float) ($tot['sarung_tangan_plastik_nilai'] ?? 0)
            + (float) ($tot['sarung_tangan_kain_nilai'] ?? 0)
            + (float) ($tot['qc_pengawasan_nilai'] ?? 0)
            + (float) ($tot['listrik_air_telp_nilai'] ?? 0)
            + (float) ($tot['pemeliharaan_mesin_nilai'] ?? 0)
            + (float) ($tot['penyusutan_mesin_nilai'] ?? 0)
            + (float) ($tot['limbah_padat_nilai'] ?? 0)
            + (float) ($tot['limbah_kimia_nilai'] ?? 0);
    @endphp

    {{-- 4 KARTU KPI --}}
    <table class="kpi-table">
        <tr>
            <td style="width: 25%; padding-right: 5px;">
                <div class="kpi-box">
                    <div class="kpi-label">Total Biaya Produksi</div>
                    <div class="kpi-val">Rp {{ number_format($tot['total_biaya_produksi'], 0, ',', '.') }}</div>
                    <div class="kpi-sub">{{ $activeDays->count() }} Hari Produksi Aktif</div>
                </div>
            </td>
            <td style="width: 25%; padding-right: 5px; padding-left: 5px;">
                <div class="kpi-box">
                    <div class="kpi-label">Total Output WIP Jadi</div>
                    <div class="kpi-val">{{ number_format($tot['total_wip_qty'], 2, ',', '.') }} kg</div>
                    <div class="kpi-sub">
                        @if(!empty($tot['total_berko_qty']) && $tot['total_berko_qty'] > 0)
                            Berko: {{ number_format($tot['total_berko_qty'], 1, ',', '.') }} kg ({{ number_format($tot['berko_persen'] ?? 0, 1) }}%)
                        @else
                            Hasil Pengolahan Dapur
                        @endif
                    </div>
                </div>
            </td>
            <td style="width: 25%; padding-right: 5px; padding-left: 5px;">
                <div class="kpi-box">
                    <div class="kpi-label">Rendemen Rata-Rata</div>
                    <div class="kpi-val">{{ number_format($tot['rendemen_persen'], 2, ',', '.') }}%</div>
                    <div class="kpi-sub">Rasio WIP terhadap Bahan Baku</div>
                </div>
            </td>
            <td style="width: 25%; padding-left: 5px;">
                <div class="kpi-box">
                    <div class="kpi-label">HPP Rata-Rata / Kg</div>
                    <div class="kpi-val">Rp {{ number_format($tot['hpp_per_kg'], 0, ',', '.') }}</div>
                    <div class="kpi-sub">Biaya Riil Tertimbang per Kg</div>
                </div>
            </td>
        </tr>
    </table>

    {{-- TABEL REKAPITULASI HPP PRODUKSI --}}
    <table class="grid-table">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 11%;">Hari &amp; Tanggal</th>
                <th style="width: 16%;">Dokumen SPK &amp; Lini</th>
                <th style="width: 11%;">Singkong (Bahan Baku)</th>
                <th style="width: 11%;">Minyak, Penolong &amp; FOH</th>
                <th style="width: 10%;">Gas CNG</th>
                <th style="width: 10%;">Tenaga Kerja (BTKL)</th>
                <th style="width: 10%;">Total Biaya (Rp)</th>
                <th style="width: 7%;">Output WIP</th>
                <th style="width: 5%;">Rendemen</th>
                <th style="width: 6%;">HPP / Kg</th>
            </tr>
        </thead>
        <tbody>
            @forelse($activeDays as $idx => $d)
                @php
                    $rowBg = ($idx % 2 === 1) ? '#f8fafc' : '#ffffff';
                    $otherCost = (float) ($d['minyak_nilai'] ?? 0)
                        + (float) ($d['bumbu_nilai'] ?? 0)
                        + (float) ($d['karton_baru_nilai'] ?? 0)
                        + (float) ($d['karton_bekas_nilai'] ?? 0)
                        + (float) ($d['plastik_hd_nilai'] ?? 0)
                        + (float) ($d['lakban_besar_nilai'] ?? 0)
                        + (float) ($d['lakban_kecil_nilai'] ?? 0)
                        + (float) ($d['tali_rafia_nilai'] ?? 0)
                        + (float) ($d['fotocopy_nilai'] ?? 0)
                        + (float) ($d['sarung_tangan_plastik_nilai'] ?? 0)
                        + (float) ($d['sarung_tangan_kain_nilai'] ?? 0)
                        + (float) ($d['qc_pengawasan_nilai'] ?? 0)
                        + (float) ($d['listrik_air_telp_nilai'] ?? 0)
                        + (float) ($d['pemeliharaan_mesin_nilai'] ?? 0)
                        + (float) ($d['penyusutan_mesin_nilai'] ?? 0)
                        + (float) ($d['limbah_padat_nilai'] ?? 0)
                        + (float) ($d['limbah_kimia_nilai'] ?? 0);
                    $tkOrg = (int) ($d['tk_jumlah_org'] ?? $d['tk_langsung_org'] ?? 0);
                    $spkCount = (int) ($d['count_dokumen'] ?? 1);
                    $pabrikCd = $d['pabrik_cd'] ?? 'MFI';
                    $liniTxt = $d['lini_display'] ?? ($d['primary_lini_produksi'] ?? 'Lini Produksi');
                @endphp
                <tr style="background-color: {{ $rowBg }};">
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-left">
                        <span class="font-bold">{{ $d['hari_nm'] ?? \Carbon\Carbon::parse($d['date'])->locale('id')->isoFormat('dddd') }}</span>
                        <span class="sub-info">{{ \Carbon\Carbon::parse($d['date'])->format('d/m/Y') }}</span>
                    </td>
                    <td class="text-left">
                        <span class="font-bold">{{ $d['primary_produksi_no'] ?? '-' }}</span>
                        @if($spkCount > 1)
                            <span style="font-size: 6pt; font-weight: bold;">({{ $spkCount }} SPK)</span>
                        @endif
                        <span class="sub-info">{{ $pabrikCd }} &bull; {{ $liniTxt }}</span>
                    </td>
                    <td class="text-right">
                        <span class="font-bold">Rp {{ number_format($d['singkong_nilai'] ?? 0, 0, ',', '.') }}</span>
                        <span class="sub-info">{{ number_format($d['singkong_qty'] ?? 0, 0, ',', '.') }} kg</span>
                    </td>
                    <td class="text-right">
                        <span class="font-bold">Rp {{ number_format($otherCost, 0, ',', '.') }}</span>
                        <span class="sub-info">
                            Minyak: {{ number_format(((float) ($d['minyak_sawit_qty'] ?? 0)) + ((float) ($d['minyak_kelapa_qty'] ?? 0)), 1, ',', '.') }} L
                        </span>
                    </td>
                    <td class="text-right">
                        <span class="font-bold">Rp {{ number_format($d['cng_nilai'] ?? 0, 0, ',', '.') }}</span>
                        <span class="sub-info">{{ number_format($d['cng_mmbtu'] ?? 0, 2, ',', '.') }} MMBTU</span>
                    </td>
                    <td class="text-right">
                        <span class="font-bold">Rp {{ number_format($d['tk_total_nilai'] ?? 0, 0, ',', '.') }}</span>
                        <span class="sub-info">{{ $tkOrg }} Orang</span>
                    </td>
                    <td class="text-right font-bold">
                        Rp {{ number_format($d['total_biaya_produksi'] ?? 0, 0, ',', '.') }}
                    </td>
                    <td class="text-right font-bold">
                        {{ number_format($d['total_wip_qty'] ?? 0, 2, ',', '.') }} kg
                    </td>
                    <td class="text-center font-bold">
                        {{ number_format($d['rendemen_persen'] ?? 0, 2, ',', '.') }}%
                    </td>
                    <td class="text-right font-bold">
                        Rp {{ number_format($d['hpp_per_kg'] ?? 0, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center" style="padding: 16px; color: #64748b;">Tidak ada catatan produksi pada periode ini.</td>
                </tr>
            @endforelse

            <tr class="row-total">
                <td colspan="3" class="text-center">TOTAL AKUMULASI BULAN {{ strtoupper($monthName) }} {{ $year }}</td>
                <td class="text-right">
                    Rp {{ number_format($tot['singkong_nilai'] ?? 0, 0, ',', '.') }}
                    <span class="sub-info">{{ number_format($tot['singkong_qty'] ?? 0, 0, ',', '.') }} kg</span>
                </td>
                <td class="text-right">
                    Rp {{ number_format($totalOtherBahan, 0, ',', '.') }}
                    <span class="sub-info">Minyak: {{ number_format(((float) ($tot['minyak_sawit_qty'] ?? 0)) + ((float) ($tot['minyak_kelapa_qty'] ?? 0)), 1, ',', '.') }} L</span>
                </td>
                <td class="text-right">
                    Rp {{ number_format($tot['cng_nilai'] ?? 0, 0, ',', '.') }}
                    <span class="sub-info">{{ number_format($tot['cng_mmbtu'] ?? 0, 2, ',', '.') }} MMBTU</span>
                </td>
                <td class="text-right">
                    Rp {{ number_format($tot['tk_total_nilai'] ?? 0, 0, ',', '.') }}
                    <span class="sub-info">{{ $tot['tk_jumlah_org'] ?? $tot['tk_langsung_org'] ?? 0 }} Orang</span>
                </td>
                <td class="text-right">Rp {{ number_format($tot['total_biaya_produksi'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($tot['total_wip_qty'] ?? 0, 2, ',', '.') }} kg</td>
                <td class="text-center">{{ number_format($tot['rendemen_persen'] ?? 0, 2, ',', '.') }}%</td>
                <td class="text-right">Rp {{ number_format($tot['hpp_per_kg'] ?? 0, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    {{-- TANDA TANGAN AUDIT --}}
    <table class="sign-table">
        <tr>
            <td class="sign-box">
                Dibuat Oleh,<br><br><br><br>
                <strong>( ______________________ )</strong><br>
                Admin Produksi
            </td>
            <td class="sign-box">
                Diperiksa Oleh,<br><br><br><br>
                <strong>( ______________________ )</strong><br>
                Supervisor Produksi
            </td>
            <td class="sign-box">
                Diverifikasi Oleh,<br><br><br><br>
                <strong>( ______________________ )</strong><br>
                Cost Accounting / Finance
            </td>
            <td class="sign-box">
                Disetujui Oleh,<br><br><br><br>
                <strong>( ______________________ )</strong><br>
                Factory Manager
            </td>
        </tr>
    </table>

</body>
</html>

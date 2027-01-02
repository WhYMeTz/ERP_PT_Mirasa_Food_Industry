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
            border-collapse: collapse;
            border: 1px solid #000000;
            margin-bottom: 10px;
            background: #ffffff;
        }
        .kop-logo {
            width: 82px;
            vertical-align: middle;
            text-align: center;
            padding: 6px 8px;
            border-right: 1px solid #000000;
        }
        .kop-slogan {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 5pt;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 0.3px;
            text-align: center;
            white-space: nowrap;
            margin-top: 3px;
        }
        .kop-text {
            vertical-align: middle;
            text-align: left;
            padding: 6px 12px;
            border-right: 1px solid #000000;
        }
        .kop-company {
            font-size: 13pt;
            font-weight: bold;
            color: #000000;
            letter-spacing: 0.4px;
        }
        .kop-sub {
            font-size: 7pt;
            color: #334155;
            margin-top: 1px;
            line-height: 1.3;
        }
        .kop-doc-control {
            width: 245px;
            padding: 0;
            vertical-align: stretch;
        }
        .doc-control-box {
            width: 100%;
            height: 100%;
            border-collapse: collapse;
            font-size: 6.8pt;
            background: #ffffff;
        }
        .doc-control-box td {
            padding: 3px 6px;
            line-height: 1.25;
        }
        .doc-title-block { text-align: center; margin-bottom: 8px; }
        .doc-title {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .doc-period {
            font-size: 8pt;
            color: #475569;
            margin-top: 2px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 7pt;
        }
        .meta-table td {
            border: 0.5px solid #cbd5e1;
            padding: 3.5px 7px;
        }
        .meta-table .ml {
            width: 11%;
            background-color: #f1f5f9;
            font-weight: bold;
            color: #334155;
        }
        .meta-table .mv { width: 22%; color: #0f172a; }
        .page-footer {
            position: fixed;
            bottom: -8mm;
            left: 0;
            right: 0;
            border-top: 0.5px solid #cbd5e1;
            padding-top: 3px;
            font-size: 6.5pt;
            color: #64748b;
        }
        .page-num:after { content: "Halaman " counter(page); }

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
        .nowrap { white-space: nowrap !important; }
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
        @if(!empty($isHtmlPreview))
        html, body {
            background: #f8fafc;
            margin: 0;
            padding: 18px 16px 28px 16px;
        }
        .preview-sheet {
            width: 297mm;
            max-width: 100%;
            min-height: 210mm;
            margin: 0 auto;
            padding: 10mm 12mm 10mm 12mm;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
        }
        .page-footer {
            position: static;
            margin-top: auto;
            padding-top: 6px;
        }
        .page-num:after { content: "Halaman 1"; }
        @media print {
            html, body { background: #ffffff; padding: 0; }
            .preview-sheet { width: auto; max-width: 100%; min-height: auto; padding: 0; border: none; box-shadow: none; display: block; }
            .page-footer { position: fixed; bottom: -8mm; margin-top: 0; }
            .page-num:after { content: "Halaman " counter(page); }
        }
        @endif
    </style>
</head>
<body>
@if(!empty($isHtmlPreview))<div class="preview-sheet">@endif

    {{-- KOP SURAT RESMI --}}
    <table class="kop-table">
        <tr>
            @if(file_exists(public_path('images/logo.png')))
                <td class="kop-logo">
                    <img src="{{ !empty($isHtmlPreview) ? asset('images/logo.png') : public_path('images/logo.png') }}" style="max-height: 44px; width: auto; display: block; margin: 0 auto;" alt="Logo PT Mirasa">
                    <div class="kop-slogan">ENAK &bull; GURIH &bull; LEZAT</div>
                </td>
            @endif
            <td class="kop-text">
                <div class="kop-company">PT. MIRASA FOOD INDUSTRY</div>
                <div class="kop-sub"><strong>Pabrik Pengolahan Aneka Keripik Singkong &amp; Makanan Ringan</strong></div>
                <div class="kop-sub">Jl. Menur No. 2, Ambartawang, Mungkid, Magelang, Jawa Tengah 56512</div>
                <div class="kop-sub">Telp: (0293) 3288554, 3288556 &bull; Email: mirasa_food@yahoo.co.id</div>
            </td>
            <td class="kop-doc-control">
                <table class="doc-control-box">
                    <tr>
                        <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; width: 95px; font-weight: bold; background: #f8fafc;">&nbsp;</td>
                        <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; width: 10px; text-align: center; font-weight: bold; background: #f8fafc; padding: 3px 0;">:</td>
                        <td style="border-bottom: 1px solid #000000;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; width: 95px; font-weight: bold; background: #f8fafc;">&nbsp;</td>
                        <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; width: 10px; text-align: center; font-weight: bold; background: #f8fafc; padding: 3px 0;">:</td>
                        <td style="border-bottom: 1px solid #000000;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; width: 95px; font-weight: bold; background: #f8fafc;">&nbsp;</td>
                        <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; width: 10px; text-align: center; font-weight: bold; background: #f8fafc; padding: 3px 0;">:</td>
                        <td style="border-bottom: 1px solid #000000;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="border-right: 1px solid #000000; width: 95px; font-weight: bold; background: #f8fafc;">&nbsp;</td>
                        <td style="border-right: 1px solid #000000; width: 10px; text-align: center; font-weight: bold; background: #f8fafc; padding: 3px 0;">:</td>
                        <td>&nbsp;</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="doc-title-block">
        <div class="doc-title">Buku Rekapitulasi HPP &amp; Rendemen Produksi</div>
        <div class="doc-period">Periode {{ $monthName }} {{ $year }}</div>
    </div>

    <table class="meta-table">
        <tr>
            <td class="ml">Pabrik</td>
            <td class="mv">{{ $pabrikLabel ?? 'Semua Pabrik' }}</td>
            <td class="ml">Lini / Shift</td>
            <td class="mv">{{ $liniLabel ?? 'Semua Lini' }}{{ !empty($shiftLabel) ? ' • Shift ' . $shiftLabel : ' • Semua Shift' }}</td>
            <td class="ml">Dicetak</td>
            <td class="mv">{{ date('d/m/Y H:i') }} WIB &bull; {{ Auth::user()->name ?? (Auth::user()->username ?? 'Admin') }}</td>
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

    {{-- TABEL REKAPITULASI HPP PRODUKSI --}}
    <table class="grid-table">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 8%;">Tanggal</th>
                <th style="width: 13%;">No. Produksi &amp; Lini</th>
                <th style="width: 10.5%;">Singkong</th>
                <th style="width: 11%;">Minyak &amp; FOH</th>
                <th style="width: 9.5%;">Gas CNG</th>
                <th style="width: 9.5%;">Tenaga Kerja</th>
                <th style="width: 11.5%;">Total Biaya</th>
                <th style="width: 9%;">Output WIP</th>
                <th style="width: 6.5%;">Rendemen</th>
                <th style="width: 8.5%;">HPP / Kg</th>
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
                    <td class="text-right nowrap">
                        <span class="font-bold">Rp {{ number_format($d['singkong_nilai'] ?? 0, 0, ',', '.') }}</span>
                        <span class="sub-info">{{ number_format($d['singkong_qty'] ?? 0, 0, ',', '.') }} kg</span>
                    </td>
                    <td class="text-right nowrap">
                        <span class="font-bold">Rp {{ number_format($otherCost, 0, ',', '.') }}</span>
                        <span class="sub-info">
                            Minyak: {{ number_format(((float) ($d['minyak_sawit_qty'] ?? 0)) + ((float) ($d['minyak_kelapa_qty'] ?? 0)), 1, ',', '.') }} L
                        </span>
                    </td>
                    <td class="text-right nowrap">
                        <span class="font-bold">Rp {{ number_format($d['cng_nilai'] ?? 0, 0, ',', '.') }}</span>
                        <span class="sub-info">{{ number_format($d['cng_mmbtu'] ?? 0, 2, ',', '.') }} MMBTU</span>
                    </td>
                    <td class="text-right nowrap">
                        <span class="font-bold">Rp {{ number_format($d['tk_total_nilai'] ?? 0, 0, ',', '.') }}</span>
                        <span class="sub-info">{{ $tkOrg }} Orang</span>
                    </td>
                    <td class="text-right font-bold nowrap">
                        Rp {{ number_format($d['total_biaya_produksi'] ?? 0, 0, ',', '.') }}
                    </td>
                    <td class="text-right font-bold nowrap">
                        {{ number_format($d['total_wip_qty'] ?? 0, 2, ',', '.') }} kg
                    </td>
                    <td class="text-center font-bold nowrap">
                        @php
                            $rowSingkongQty = (float) ($d['singkong_qty'] ?? 0);
                            $rowWipQty = (float) ($d['total_wip_qty'] ?? 0);
                            $rowRendemen = $rowSingkongQty > 0 ? (($rowWipQty / $rowSingkongQty) * 100) : (float) ($d['rendemen_persen'] ?? 0);
                            $rowTipe = strtoupper((string) ($d['singkong_tipe'] ?? ''));
                            $rowTipeLabel = $rowTipe === 'KUPAS' ? 'Kupas' : ($rowTipe === 'CAMPUR' ? 'Campur' : 'Kulit');
                        @endphp
                        {{ number_format($rowRendemen, 2, ',', '.') }}%
                        <span class="sub-info" style="font-weight: normal;">{{ $rowTipeLabel }}</span>
                    </td>
                    <td class="text-right font-bold nowrap">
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
                <td class="text-right nowrap">
                    Rp {{ number_format($tot['singkong_nilai'] ?? 0, 0, ',', '.') }}
                    <span class="sub-info">{{ number_format($tot['singkong_qty'] ?? 0, 0, ',', '.') }} kg</span>
                </td>
                <td class="text-right nowrap">
                    Rp {{ number_format($totalOtherBahan, 0, ',', '.') }}
                    <span class="sub-info">Minyak: {{ number_format(((float) ($tot['minyak_sawit_qty'] ?? 0)) + ((float) ($tot['minyak_kelapa_qty'] ?? 0)), 1, ',', '.') }} L</span>
                </td>
                <td class="text-right nowrap">
                    Rp {{ number_format($tot['cng_nilai'] ?? 0, 0, ',', '.') }}
                    <span class="sub-info">{{ number_format($tot['cng_mmbtu'] ?? 0, 2, ',', '.') }} MMBTU</span>
                </td>
                <td class="text-right nowrap">
                    Rp {{ number_format($tot['tk_total_nilai'] ?? 0, 0, ',', '.') }}
                    <span class="sub-info">{{ $tot['tk_jumlah_org'] ?? $tot['tk_langsung_org'] ?? 0 }} Orang</span>
                </td>
                <td class="text-right nowrap">Rp {{ number_format($tot['total_biaya_produksi'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($tot['total_wip_qty'] ?? 0, 2, ',', '.') }} kg</td>
                <td class="text-center nowrap">
                    @php
                        $hasKulitTot = (float) ($tot['kulit_singkong_qty'] ?? 0) > 0.0001;
                        $hasKupasTot = (float) ($tot['kupas_singkong_qty'] ?? 0) > 0.0001;
                    @endphp
                    @if($hasKulitTot && $hasKupasTot)
                        Kulit: {{ number_format((float) ($tot['rendemen_kulit_persen'] ?? 0), 2, ',', '.') }}%
                        <span class="sub-info" style="font-weight: bold; color: #0f172a;">Kupas: {{ number_format((float) ($tot['rendemen_kupas_persen'] ?? 0), 2, ',', '.') }}%</span>
                    @elseif($hasKupasTot)
                        {{ number_format((float) ($tot['rendemen_kupas_persen'] ?? $tot['rendemen_persen'] ?? 0), 2, ',', '.') }}%
                        <span class="sub-info" style="font-weight: normal;">Kupas</span>
                    @elseif($hasKulitTot)
                        {{ number_format((float) ($tot['rendemen_kulit_persen'] ?? $tot['rendemen_persen'] ?? 0), 2, ',', '.') }}%
                        <span class="sub-info" style="font-weight: normal;">Kulit</span>
                    @else
                        {{ number_format((float) ($tot['rendemen_persen'] ?? 0), 2, ',', '.') }}%
                    @endif
                </td>
                <td class="text-right nowrap">Rp {{ number_format($tot['hpp_per_kg'] ?? 0, 0, ',', '.') }}</td>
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

    <div style="margin-top: 8px; font-size: 6.5pt; color: #64748b; line-height: 1.4;">
        Catatan: HPP / Kg = Total Biaya Produksi &divide; Total Output WIP. Rendemen = Output WIP &divide; Bahan Baku Singkong. Nilai bersumber dari dokumen produksi yang tercatat pada periode berjalan.
    </div>

    {{-- FOOTER HALAMAN --}}
    <div class="page-footer">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="text-align: left;">Dokumen Resmi PT Mirasa Food Industry - Buku Rekapitulasi HPP &amp; Rendemen Produksi</td>
                <td style="text-align: right;" class="page-num"></td>
            </tr>
        </table>
    </div>

@if(!empty($isHtmlPreview))</div>@endif
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Serah Terima Karton Balikan - {{ $kemasan->sirkular_no }} - PT Mirasa Food Industry</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 12mm 14mm 15mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 8pt;
            color: #0f172a;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        /* 1. KOP SURAT RESMI PT MIRASA FOOD INDUSTRY */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .kop-logo {
            width: 72px;
            vertical-align: middle;
            text-align: center;
            padding-right: 12px;
        }
        .kop-slogan {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 5pt;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 0.3px;
            text-align: center;
            white-space: nowrap;
        }
        .kop-text {
            vertical-align: middle;
            text-align: left;
            padding: 0;
        }
        .kop-company {
            font-size: 13pt;
            font-weight: bold;
            color: #000000;
            letter-spacing: 0.5px;
            line-height: 1.25;
            margin-bottom: 2px;
        }
        .kop-sub-industry {
            font-size: 7.5pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.25;
            margin-bottom: 1px;
        }
        .kop-address {
            font-size: 7pt;
            color: #334155;
            line-height: 1.25;
            margin-bottom: 1px;
        }
        .kop-contact {
            font-size: 6.8pt;
            color: #475569;
            line-height: 1.25;
        }
        .kop-doc-control {
            width: 205px;
            text-align: right;
            vertical-align: middle;
        }
        .doc-control-box {
            width: 100%;
            border: 1.5px solid #000000;
            border-collapse: collapse;
            font-size: 6.8pt;
            background: #ffffff;
        }
        .doc-control-box td {
            border: 1px solid #000000;
            padding: 2.5px 5px;
            color: #000000;
            font-size: 6.8pt;
            white-space: nowrap;
        }
        .dcb-label {
            width: 66px;
            font-weight: bold;
            background: #f8fafc;
            text-align: left;
        }
        .dcb-sep {
            width: 8px;
            text-align: center;
            font-weight: bold;
            background: #f8fafc;
            padding: 2.5px 0 !important;
        }
        .dcb-val {
            text-align: left;
            padding: 2.5px 6px !important;
        }

        /* 2. GARIS PEMISAH TUNGGAL & JUDUL DOKUMEN */
        .kop-divider-single {
            border-top: 2px solid #0f172a;
            margin: 6px 0 10px 0;
        }
        .doc-header-banner {
            text-align: center;
            margin-bottom: 10px;
        }
        .doc-main-title {
            font-size: 11pt;
            font-weight: bold;
            color: #000000;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            text-decoration: underline;
        }
        .doc-sub-no {
            font-family: monospace;
            font-size: 8.5pt;
            font-weight: bold;
            color: #334155;
            margin-top: 3px;
        }

        /* 3. META-TABLE 4-KOLOM STANDAR */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            font-size: 7.8pt;
        }
        .meta-table td {
            padding: 4px 7px;
            vertical-align: middle;
            border: 1px solid #cbd5e1;
        }
        .meta-label {
            font-weight: bold;
            color: #334155;
            width: 19%;
            background: #f8fafc;
            font-size: 7.5pt;
        }
        .meta-val {
            color: #0f172a;
            width: 31%;
            background: #ffffff;
            font-size: 7.5pt;
        }

        /* 4. TABEL RINCIAN DATA RAPI & PROPORSIONAL */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 4px;
            margin-bottom: 12px;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
        }
        table.data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 5px;
            font-size: 7pt;
            border: 1px solid #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }
        table.data-table td {
            padding: 6px 5px;
            border: 1px solid #cbd5e1;
            font-size: 7.5pt;
            vertical-align: middle;
            color: #0f172a;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.data-table tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        table.data-table tfoot td {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #0f172a;
            padding: 6px 5px;
            border: 1px solid #cbd5e1;
            font-size: 7.5pt;
        }

        .batch-line {
            margin-top: 3px;
        }
        .batch-chip {
            display: inline-block;
            font-family: monospace;
            font-size: 6.6pt;
            font-weight: bold;
            padding: 1.5px 5px;
            border-radius: 3px;
            margin-top: 2px;
            white-space: nowrap;
        }
        .batch-layak {
            background: #f1f5f9;
            color: #0f172a;
            border: 1px solid #cbd5e1;
        }
        .batch-reject {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* 5. KOLOM TANDA TANGAN (KOTAK DASHED STANDAR HASIL OLAHAN MASAK) */
        .ttd-table {
            width: 100%;
            margin-top: 22px;
            margin-bottom: 18px;
            border-collapse: collapse;
            page-break-inside: avoid;
            table-layout: fixed;
        }
        .ttd-table td {
            text-align: center;
            vertical-align: top;
            padding: 0 5px;
            border: none;
        }
        .ttd-box {
            border: 1px dashed #94a3b8;
            border-radius: 6px;
            padding: 8px 10px;
            background: #ffffff;
        }
        .ttd-role {
            font-size: 7.3pt;
            color: #475569;
        }
        .ttd-name-title {
            font-size: 8.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .ttd-space {
            height: 46px;
        }
        .ttd-line {
            border-bottom: 1px solid #475569;
            width: 85%;
            margin: 0 auto;
        }
        .ttd-date {
            font-size: 7.2pt;
            color: #334155;
            margin-top: 4px;
        }

        /* 6. FOOTER INFO STANDAR */
        .footer-note {
            position: fixed;
            bottom: -6mm;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 6.8pt;
            color: #64748b;
        }
        .footer-note table {
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>
<body>

    {{-- KOP RESMI PT MIRASA FOOD INDUSTRY (KOTAK KONTROL DOKUMEN KOSONG) --}}
    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                @if (!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" alt="Logo Cap Payung" style="width: 48px; height: auto; display: block; margin: 0 auto 3px auto;">
                @else
                    <div style="font-size: 12pt; font-weight: bold; color: #000000;">MIRASA</div>
                @endif
                <div class="kop-slogan">ENAK &bull; GURIH &bull; LEZAT</div>
            </td>
            <td class="kop-text">
                <div class="kop-company">PT. MIRASA FOOD INDUSTRY</div>
                <div class="kop-sub-industry">Pabrik Pengolahan Aneka Keripik Singkong &amp; Makanan Ringan</div>
                <div class="kop-address">Jl. Menur No. 2, Ambartawang, Mungkid, Magelang, Jawa Tengah 56512</div>
                <div class="kop-contact">Telp: (0293) 3288554, 3288556 &bull; Email: mirasa_food@yahoo.co.id</div>
            </td>
            <td class="kop-doc-control">
                <table class="doc-control-box">
                    <tr>
                        <td class="dcb-label">&nbsp;</td>
                        <td class="dcb-sep">:</td>
                        <td class="dcb-val">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="dcb-label">&nbsp;</td>
                        <td class="dcb-sep">:</td>
                        <td class="dcb-val">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="dcb-label">&nbsp;</td>
                        <td class="dcb-sep">:</td>
                        <td class="dcb-val">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="dcb-label">&nbsp;</td>
                        <td class="dcb-sep">:</td>
                        <td class="dcb-val">&nbsp;</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- GARIS PEMISAH TUNGGAL --}}
    <div class="kop-divider-single"></div>

    <div class="doc-header-banner">
        <div class="doc-main-title">LEMBAR SERAH TERIMA KARTON BALIKAN</div>
        <div class="doc-sub-no">No. Dokumen: {{ $kemasan->sirkular_no }}</div>
    </div>

    {{-- INFORMASI DOKUMEN PARAMETER (STANDAR META-TABLE 4-KOLOM) --}}
    @php
        $totalLayakAll = (float) ($kemasan->total_mulus_qty ?? 0) + (float) ($kemasan->total_bmg_qty ?? 0);
        $totalRusakAll = (float) ($kemasan->total_rusak_qty ?? 0) + (float) ($kemasan->total_afkir_siklus_qty ?? 0);
    @endphp
    <table class="meta-table">
        <tr>
            <td class="meta-label">Tanggal Terima</td>
            <td class="meta-val">
                <strong>{{ \Carbon\Carbon::parse($kemasan->sirkular_tgl)->translatedFormat('d F Y') }}</strong>
            </td>
            <td class="meta-label">Gudang &amp; Status</td>
            <td class="meta-val">
                <strong>{{ $kemasan->gudang?->gudang_nm ?? '-' }}</strong>
                &bull;
                <strong style="color: {{ $kemasan->status_cd === 'VOID' ? '#b91c1c' : '#0f172a' }};">
                    {{ $kemasan->status_cd === 'VOID' ? 'DIBATALKAN (VOID)' : 'SELESAI' }}
                </strong>
            </td>
        </tr>
        <tr>
            <td class="meta-label">Customer / Pengirim</td>
            <td class="meta-val">
                <strong>{{ $kemasan->customer?->customer_nm ?? '-' }}</strong>
                @if ($kemasan->customer?->customer_cd)
                    <span style="font-family: monospace; font-size: 7pt; color: #475569;">({{ $kemasan->customer->customer_cd }})</span>
                @endif
            </td>
            <td class="meta-label">Ref. Surat Jalan DO</td>
            <td class="meta-val">
                @php
                    $pdfDos = $kemasan->pengeluarans && $kemasan->pengeluarans->isNotEmpty()
                        ? $kemasan->pengeluarans
                        : ($kemasan->pengeluaran ? collect([$kemasan->pengeluaran]) : collect());
                @endphp
                @if ($pdfDos->isNotEmpty())
                    <strong style="font-family: monospace;">{{ $pdfDos->pluck('pengeluaran_no')->implode(', ') }}</strong>
                @else
                    <span style="color: #64748b;">Akumulatif / Tanpa DO</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="meta-label">Bukti Tanda Terima</td>
            <td class="meta-val" style="font-family: monospace; font-weight: bold;">
                {{ $kemasan->surat_jalan_customer_no ?: '-' }}
            </td>
            <td class="meta-label">Supir / Driver</td>
            <td class="meta-val">
                <strong>{{ $kemasan->supir_nm ?: '-' }}</strong>
            </td>
        </tr>
        <tr>
            <td class="meta-label">No. Polisi Armada</td>
            <td class="meta-val" style="font-family: monospace; font-weight: bold;">
                {{ $kemasan->nopol_kendaraan ?: '-' }}
            </td>
            <td class="meta-label">Ekspedisi / Armada</td>
            <td class="meta-val">
                {{ $kemasan->ekspedisi_nm ?: '-' }}
            </td>
        </tr>
        @if (!empty($kemasan->catatan_txt))
        <tr>
            <td class="meta-label">Catatan Lapangan</td>
            <td class="meta-val" colspan="3">{{ $kemasan->catatan_txt }}</td>
        </tr>
        @endif
    </table>

    {{-- TABEL RINCIAN FISIK BALIKAN & ALOKASI BATCH STOK (PROPORSIONAL & RAPI) --}}
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%; text-align: center;">No</th>
                <th style="width: 31%;">Nama Kemasan / Dus &amp; Batch</th>
                <th style="width: 7.5%; text-align: right; white-space: nowrap;">Kirim</th>
                <th style="width: 7.5%; text-align: right; white-space: nowrap;">Layak</th>
                <th style="width: 7.5%; text-align: right; white-space: nowrap;">Rusak</th>
                <th style="width: 7.5%; text-align: right; white-space: nowrap;">Terima</th>
                <th style="width: 7.5%; text-align: right; white-space: nowrap;">Selisih</th>
                <th style="width: 27.5%;">Keterangan Fisik</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($kemasan->details as $idx => $dtl)
                @php
                    $layakRow = (float) $dtl->mulus_qty + (float) $dtl->bmg_qty;
                    $rusakRow = (float) $dtl->rusak_qty + (float) $dtl->afkir_siklus_qty;
                @endphp
                <tr>
                    <td style="text-align: center; color: #64748b; font-weight: bold;">{{ $idx + 1 }}</td>
                    <td>
                        <div style="font-weight: bold; color: #0f172a; font-size: 7.6pt;">
                            {{ $dtl->barangMulus?->barang_nm ?? ($dtl->barangAsal?->barang_nm ?? '-') }}
                        </div>
                        @if ($dtl->batch_no_mulus)
                            <div class="batch-line">
                                <span class="batch-chip batch-layak">Layak: {{ $dtl->batch_no_mulus }}</span>
                            </div>
                        @endif
                        @if ($dtl->batch_no_rusak)
                            <div class="batch-line">
                                <span class="batch-chip batch-reject">Reject: {{ $dtl->batch_no_rusak }}</span>
                            </div>
                        @endif
                    </td>
                    <td style="text-align: right; font-family: monospace; font-weight: bold; white-space: nowrap;">
                        {{ number_format($dtl->kirim_qty, 0, ',', '.') }}
                    </td>
                    <td style="text-align: right; font-family: monospace; font-weight: bold; white-space: nowrap;">
                        {{ number_format($layakRow, 0, ',', '.') }}
                    </td>
                    <td style="text-align: right; font-family: monospace; font-weight: bold; white-space: nowrap; color: {{ $rusakRow > 0 ? '#b91c1c' : '#64748b' }};">
                        {{ number_format($rusakRow, 0, ',', '.') }}
                    </td>
                    <td style="text-align: right; font-family: monospace; font-weight: bold; white-space: nowrap;">
                        {{ number_format($dtl->kembali_qty, 0, ',', '.') }}
                    </td>
                    <td style="text-align: right; font-family: monospace; font-weight: bold; white-space: nowrap; color: {{ $dtl->selisih_qty > 0 ? '#b91c1c' : '#64748b' }};">
                        {{ number_format($dtl->selisih_qty, 0, ',', '.') }}
                    </td>
                    <td style="color: #334155; font-size: 7.3pt; line-height: 1.35;">
                        {{ $dtl->catatan_txt ?: 'Kondisi fisik bersih dan layak pakai ulang.' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 12px; color: #64748b;">
                        Tidak ada rincian kemasan tercatat pada dokumen ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" style="text-align: right; text-transform: uppercase;">TOTAL AKUMULASI (BOX):</td>
                <td style="text-align: right; font-family: monospace; white-space: nowrap;">{{ number_format($kemasan->total_kirim_qty, 0, ',', '.') }}</td>
                <td style="text-align: right; font-family: monospace; white-space: nowrap;">{{ number_format($totalLayakAll, 0, ',', '.') }}</td>
                <td style="text-align: right; font-family: monospace; white-space: nowrap; color: {{ $totalRusakAll > 0 ? '#b91c1c' : '#0f172a' }};">{{ number_format($totalRusakAll, 0, ',', '.') }}</td>
                <td style="text-align: right; font-family: monospace; white-space: nowrap;">{{ number_format($kemasan->total_kembali_qty, 0, ',', '.') }}</td>
                <td style="text-align: right; font-family: monospace; white-space: nowrap; color: {{ $kemasan->total_selisih_qty > 0 ? '#b91c1c' : '#0f172a' }};">{{ number_format($kemasan->total_selisih_qty, 0, ',', '.') }}</td>
                <td style="font-weight: normal; font-size: 7pt; color: #475569;">Tercatat di Kartu Stok Gudang</td>
            </tr>
        </tfoot>
    </table>

    {{-- KOLOM TANDA TANGAN 3 PIHAK (STANDAR KOTAK DASHED HASIL OLAHAN MASAK) --}}
    <table class="ttd-table">
        <tr>
            <td style="width: 33.33%;">
                <div class="ttd-box">
                    <div class="ttd-role">Diserahkan oleh:</div>
                    <div class="ttd-name-title">Supir / Ekspedisi</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-date">
                        {{ $kemasan->supir_nm ?: '( ........................................ )' }}
                    </div>
                </div>
            </td>
            <td style="width: 33.33%;">
                <div class="ttd-box">
                    <div class="ttd-role">Diterima &amp; Disortir oleh:</div>
                    <div class="ttd-name-title">Petugas Gudang / Checker</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-date">
                        {{ $kemasan->created_by ?: '( ........................................ )' }}
                    </div>
                </div>
            </td>
            <td style="width: 33.33%;">
                <div class="ttd-box">
                    <div class="ttd-role">Mengetahui &amp; Menyetujui:</div>
                    <div class="ttd-name-title">Kepala Gudang / Logistik</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-date">( ........................................ )</div>
                </div>
            </td>
        </tr>
    </table>

    {{-- FOOTER INFO STANDAR --}}
    <div class="footer-note">
        <table>
            <tr>
                <td style="text-align: left;">Dicetak pada: {{ $printedAt }} WIB | Oleh: {{ $printedBy }}</td>
                <td style="text-align: right;">Dokumen Resmi PT Mirasa Food Industry - Lembar Serah Terima Karton Balikan</td>
            </tr>
        </table>
    </div>

</body>
</html>

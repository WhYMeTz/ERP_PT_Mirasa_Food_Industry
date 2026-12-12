<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Picking List - {{ $pengeluaran->pengeluaran_no }} - PT Mirasa Food Industry</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 12mm 14mm 14mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        /* KOP RESMI HACCP / ISO PT MIRASA FOOD INDUSTRY (SAMA DENGAN HASIL PRODUKSI) */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        .kop-divider-double {
            border-top: 2.5px solid #000000;
            height: 0;
            margin: 5px 0 8px 0;
        }
        .doc-header-banner {
            text-align: center;
            margin-bottom: 8px;
        }
        .doc-main-title {
            font-size: 11pt;
            font-weight: bold;
            color: #000000;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            text-decoration: underline;
        }

        /* META BOX STANDAR (GRID BORDER SAMA DENGAN BUKTI HASIL PRODUKSI) */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8pt;
        }
        .meta-table td {
            padding: 4.5px 8px;
            vertical-align: middle;
            border: 1px solid #cbd5e1;
        }
        .meta-label {
            font-weight: bold;
            color: #334155;
            background: #f8fafc;
            width: 18%;
        }
        .meta-val {
            color: #0f172a;
            background: #ffffff;
            width: 32%;
        }
        .mono {
            font-family: 'Courier', monospace;
            font-weight: bold;
        }

        /* TABEL DATA STANDAR (SAMA DENGAN BUKTI HASIL PRODUKSI) */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 10px;
        }
        table.data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 5px 5px;
            font-size: 7pt;
            border: 1px solid #334155;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            white-space: nowrap;
        }
        table.data-table td {
            padding: 5px 5px;
            border: 1px solid #cbd5e1;
            font-size: 7.5pt;
            vertical-align: middle;
        }
        table.data-table tfoot td {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 5.5px 5px;
            font-weight: bold;
            font-size: 7.8pt;
            color: #0f172a;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .check-box {
            display: inline-block;
            width: 13px;
            height: 13px;
            border: 1.5px solid #0f172a;
            background: #ffffff;
        }

        /* CATATAN OPERASIONAL */
        .sop-note {
            border: 1px dashed #94a3b8;
            border-radius: 5px;
            background-color: #f8fafc;
            padding: 7px 10px;
            font-size: 7.8pt;
            color: #334155;
            margin-bottom: 16px;
            line-height: 1.45;
        }

        /* BLOK TANDA TANGAN STANDAR (3 KOTAK DASHED) */
        .ttd-table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .ttd-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 0 7px;
        }
        .ttd-table td:first-child { padding-left: 0; }
        .ttd-table td:last-child { padding-right: 0; }
        .ttd-box {
            border: 1px dashed #94a3b8;
            border-radius: 6px;
            padding: 8px 6px;
            background: #ffffff;
        }
        .ttd-role {
            font-size: 7pt;
            color: #64748b;
        }
        .ttd-name-title {
            font-size: 8.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .ttd-space {
            height: 44px;
        }
        .ttd-line {
            border-bottom: 1px solid #64748b;
            width: 82%;
            margin: 0 auto;
        }
        .ttd-signer {
            font-size: 7.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }
        .ttd-date {
            font-size: 6.8pt;
            color: #64748b;
            margin-top: 2px;
        }

        .footer-note {
            margin-top: 14px;
            font-size: 7pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }
    </style>
</head>
<body>

    {{-- KOP RESMI HACCP / ISO PT MIRASA FOOD INDUSTRY --}}
    <table class="kop-table">
        <tr>
            @if(!empty($logoBase64))
                <td style="width: 68px; vertical-align: middle; text-align: center; padding-right: 10px;">
                    <img src="{{ $logoBase64 }}" alt="Logo Cap Payung" style="width: 46px; height: auto; display: block; margin: 0 auto 3px auto;">
                    <div style="font-size: 5pt; font-weight: bold; color: #dc2626; letter-spacing: 0.3px; white-space: nowrap;">ENAK &bull; GURIH &bull; LEZAT</div>
                </td>
            @endif
            <td style="vertical-align: middle; text-align: left; padding: 0;">
                <div style="font-size: 13pt; font-weight: bold; color: #000000; letter-spacing: 0.4px; line-height: 1.2; margin-bottom: 2px;">PT. MIRASA FOOD INDUSTRY</div>
                <div style="font-size: 7.5pt; font-weight: bold; color: #0f172a; line-height: 1.25; margin-bottom: 1px;">Pabrik Pengolahan Aneka Keripik Singkong &amp; Makanan Ringan</div>
                <div style="font-size: 7pt; color: #334155; line-height: 1.25; margin-bottom: 1px;">Jl. Menur No. 2, Ambartawang, Mungkid, Magelang, Jawa Tengah 56512</div>
                <div style="font-size: 6.8pt; color: #475569; line-height: 1.25;">Telp: (0293) 3288554, 3288556 &bull; Email: mirasa_food@yahoo.co.id</div>
            </td>
            <td style="width: 215px; text-align: right; vertical-align: middle;">
                <table style="width: 100%; border: 1.5px solid #000000; border-collapse: collapse; font-size: 6.8pt; background: #ffffff;">
                    <tr>
                        <td style="border: 1px solid #000000; padding: 2.5px 5px; width: 68px; font-weight: bold; color: #000000; background: #f8fafc; white-space: nowrap;">No. Surat Jalan</td>
                        <td style="border: 1px solid #000000; padding: 2.5px 0; width: 8px; text-align: center; font-weight: bold; background: #f8fafc;">:</td>
                        <td style="border: 1px solid #000000; padding: 2.5px 6px; color: #000000; font-family: 'Courier', monospace; font-weight: bold; white-space: nowrap;">{{ $pengeluaran->pengeluaran_no }}</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #000000; padding: 2.5px 5px; font-weight: bold; color: #000000; background: #f8fafc; white-space: nowrap;">Tgl. Muat</td>
                        <td style="border: 1px solid #000000; padding: 2.5px 0; text-align: center; font-weight: bold; background: #f8fafc;">:</td>
                        <td style="border: 1px solid #000000; padding: 2.5px 6px; color: #000000; white-space: nowrap;">{{ \Carbon\Carbon::parse($pengeluaran->pengeluaran_tgl)->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #000000; padding: 2.5px 5px; font-weight: bold; color: #000000; background: #f8fafc; white-space: nowrap;">No. PO Internal</td>
                        <td style="border: 1px solid #000000; padding: 2.5px 0; text-align: center; font-weight: bold; background: #f8fafc;">:</td>
                        <td style="border: 1px solid #000000; padding: 2.5px 6px; color: #000000; font-family: 'Courier', monospace; font-weight: bold; white-space: nowrap;">{{ $order?->so_no ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #000000; padding: 2.5px 5px; font-weight: bold; color: #000000; background: #f8fafc; white-space: nowrap;">Gudang Asal</td>
                        <td style="border: 1px solid #000000; padding: 2.5px 0; text-align: center; font-weight: bold; background: #f8fafc;">:</td>
                        <td style="border: 1px solid #000000; padding: 2.5px 6px; color: #000000; white-space: nowrap;">{{ $pengeluaran->gudang?->gudang_nm ?? 'Gudang FG' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="kop-divider-double"></div>

    <div class="doc-header-banner">
        <div class="doc-main-title">PICKING LIST / DAFTAR MUAT BARANG</div>
    </div>

    {{-- INFORMASI PELANGGAN & ARMADA (TANPA DUPLIKASI KOP) --}}
    <table class="meta-table">
        <tr>
            <td class="meta-label">Pelanggan</td>
            <td class="meta-val"><strong>{{ $pengeluaran->customer?->customer_nm ?? '-' }}</strong></td>
            <td class="meta-label">Ekspedisi / Armada</td>
            <td class="meta-val">{{ $pengeluaran->ekspedisi_nm ?: 'Truk Box MFI' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Wilayah / Tujuan</td>
            <td class="meta-val">{{ $pengeluaran->customer?->wilayah ?: ($pengeluaran->customer?->alamat_txt ?: '-') }}</td>
            <td class="meta-label">Supir / Pengemudi</td>
            <td class="meta-val">{{ $pengeluaran->supir_nm ?: 'Belum Dicatat' }}</td>
        </tr>
        <tr>
            <td class="meta-label">No. PO Customer</td>
            <td class="meta-val mono">{{ $order?->customer_po_no ?: '-' }}</td>
            <td class="meta-label">No. Polisi Armada</td>
            <td class="meta-val mono">{{ $pengeluaran->nopol_kendaraan ?: '-' }}</td>
        </tr>
    </table>

    {{-- TABEL INSTRUKSI AMBIL PER BATCH --}}
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 24px;" class="text-center">No</th>
                <th style="width: 66px;">Kode</th>
                <th>Nama Produk</th>
                <th style="width: 58px;" class="text-right">Total</th>
                <th style="width: 72px;" class="text-center">No. Batch</th>
                <th style="width: 62px;" class="text-center">Kadaluarsa</th>
                <th style="width: 56px;" class="text-right">Qty Ambil</th>
                <th style="width: 32px;" class="text-center">Cek</th>
                <th style="width: 118px;">Catatan / Batch Aktual</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalQty = 0;
                $groupedDetails = $pengeluaran->details->groupBy('barang_id');
            @endphp
            @foreach($groupedDetails as $barangId => $batchRows)
                @php
                    $rowCount = $batchRows->count();
                    $firstRow = $batchRows->first();
                    $groupTotalQty = (float) $batchRows->sum('kirim_qty');
                    $satuanGroup = $firstRow->barang?->satuanDasar?->satuan_nm ?? 'Karton';
                    $unitShort = strtolower($satuanGroup) === 'karton' ? 'ctn' : strtolower($satuanGroup);
                @endphp
                @foreach($batchRows as $bIdx => $dtl)
                    @php
                        $qty = (float) $dtl->kirim_qty;
                        $totalQty += $qty;
                        $expKey = $dtl->barang_id . '::' . ($dtl->batch_no ?? '');
                        $expFmt = $batchExpMap[$expKey] ?? '-';
                    @endphp
                    <tr>
                        @if($bIdx === 0)
                            <td rowspan="{{ $rowCount }}" class="text-center" style="color: #475569;">{{ $loop->parent->iteration }}</td>
                            <td rowspan="{{ $rowCount }}" class="mono" style="font-size: 7.2pt; color: #0f172a;">{{ $firstRow->barang?->barang_cd ?? '-' }}</td>
                            <td rowspan="{{ $rowCount }}" style="font-weight: bold; color: #0f172a;">{{ $firstRow->barang?->barang_nm ?? '-' }}</td>
                            <td rowspan="{{ $rowCount }}" class="text-right" style="font-weight: bold; color: #0f172a; white-space: nowrap;">
                                {{ number_format($groupTotalQty, fmod($groupTotalQty, 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $unitShort }}
                            </td>
                        @endif
                        <td class="text-center mono" style="font-size: 7.5pt; color: #0f172a; white-space: nowrap;">
                            {{ $dtl->batch_no ?: '-' }}
                        </td>
                        <td class="text-center" style="color: #334155; white-space: nowrap;">
                            {{ $expFmt }}
                        </td>
                        <td class="text-right" style="font-weight: bold; color: #0f172a; white-space: nowrap;">
                            {{ number_format($qty, fmod($qty, 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $unitShort }}
                        </td>
                        <td class="text-center">
                            <span class="check-box">&nbsp;</span>
                        </td>
                        <td style="font-size: 7.2pt; color: #475569;">
                            {{ $dtl->catatan_txt ?: '' }}
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="text-right" style="letter-spacing: 0.2px;">TOTAL MUATAN:</td>
                <td class="text-right" style="white-space: nowrap;">
                    {{ number_format($totalQty, fmod($totalQty, 1) === 0.0 ? 0 : 2, ',', '.') }} Karton
                </td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    {{-- CATATAN OPERASIONAL --}}
    <div class="sop-note">
        <strong>Instruksi Checker &amp; Tim Muat:</strong>
        Cocokkan <strong>No. Batch</strong> dan jumlah karton saat proses muat barang ke dalam truk, lalu beri tanda centang pada kolom <strong>Cek</strong>.
        Jika fisik yang naik terpaksa berasal dari batch berbeda, tulis No. Batch aktual dan jumlahnya pada kolom <strong>Batch Aktual / Catatan</strong> lalu kembalikan lembar ini ke Admin Gudang untuk disesuaikan melalui fitur <strong>Tukar Batch</strong>.
    </div>

    {{-- BLOK TANDA TANGAN PENGESAHAN GUDANG --}}
    <table class="ttd-table">
        <tr>
            <td style="width: 64%;"></td>
            <td style="width: 36%; padding: 0;">
                <div class="ttd-box">
                    <div class="ttd-role">Verifikasi keabsahan &amp; kesesuaian muat</div>
                    <div class="ttd-name-title">Petugas Gudang</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line"></div>
                    <div class="ttd-signer">( .................................... )</div>
                    <div class="ttd-date">Tgl: .... / .... / 20....</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="footer-note" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="text-align: left;">Dokumen Internal Gudang Barang Jadi (FG) &bull; PT Mirasa Food Industry</td>
            <td style="text-align: right;">Dicetak pada: {{ $printedAt }} WIB | Oleh: {{ $printedBy }}</td>
        </tr>
    </table>

</body>
</html>

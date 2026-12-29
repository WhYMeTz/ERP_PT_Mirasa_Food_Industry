<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    @php
        $faktur = $faktur ?? null;
        $order = $order ?? $faktur;
        $rawItems = isset($faktur) && $faktur->details && $faktur->details->isNotEmpty()
            ? $faktur->details
            : ($order->details ?? collect());
        $mergedItems = [];
        foreach ($rawItems as $rawDtl) {
            $gKey = ($rawDtl->barang_id ?? ($rawDtl->barang_nm ?? '')) . '::' . (string) ((float) ($rawDtl->harga_satuan ?? 0));
            $q = (float) ($rawDtl->qty ?? ($rawDtl->pesan_qty ?? 0));
            $h = (float) ($rawDtl->harga_satuan ?? 0);
            $sub = (float) ($rawDtl->subtotal ?? ($rawDtl->subtotal_netto ?? ($q * $h)));
            if (isset($mergedItems[$gKey])) {
                $mergedItems[$gKey]->qty = (float) $mergedItems[$gKey]->qty + $q;
                $mergedItems[$gKey]->pesan_qty = (float) $mergedItems[$gKey]->pesan_qty + $q;
                $mergedItems[$gKey]->subtotal = (float) $mergedItems[$gKey]->subtotal + $sub;
                $mergedItems[$gKey]->subtotal_netto = (float) $mergedItems[$gKey]->subtotal_netto + $sub;
            } else {
                $clone = clone $rawDtl;
                $clone->qty = $q;
                $clone->pesan_qty = $q;
                $clone->subtotal = $sub;
                $clone->subtotal_netto = $sub;
                $mergedItems[$gKey] = $clone;
            }
        }
        $items = collect(array_values($mergedItems));

        $fakturNo = preg_replace('/-\d+$/', '', $faktur?->faktur_no ?? ($order->faktur_no ?: '-'));
        $poNo = $order->customer_po_no ?: ($order->so_no ?: '-');

        $fakturTgl = $faktur?->faktur_tgl
            ? \Carbon\Carbon::parse($faktur->faktur_tgl)
            : ($order->so_tgl ? \Carbon\Carbon::parse($order->so_tgl) : now());
        $tanggalFormat = $fakturTgl->format('j-M-Y');

        $cust = $faktur?->customer ?? ($order->customer ?? null);
        $customerNm = $cust?->customer_nm ?: '-';
        $salesman = trim(str_ireplace('(SALES)', '', $customerNm)) ?: $customerNm;
        $rute = strtoupper(trim($cust?->wilayah ?: ($cust?->kota ?: '-')));

        $sjObj = $faktur?->pengeluaran ?? ($order->pengeluaran?->where('status_cd', '!=', 'BATAL')->first() ?? null);
        $sopir = strtoupper(trim(($order->supir_nm ?? null) ?: ($sjObj?->supir_nm ?? '-')));

        // Rekapitulasi
        $subtotal = 0;
        foreach ($items as $it) {
            $q = (float) ($it->kirim_qty ?? ($it->pesan_qty ?? ($it->qty ?? 0)));
            $h = (float) ($it->harga_satuan ?? ($it->harga ?? 0));
            $sub = (float) ($it->subtotal_netto ?? ($it->subtotal_nominal ?? ($it->subtotal_tagihan ?? ($q * $h))));
            $subtotal += $sub;
        }
        $diskonTotal = $faktur
            ? ((float) ($faktur->total_diskon ?? 0) + (float) ($faktur->total_potongan ?? 0))
            : ((float) ($order->diskon_total ?? 0) + (float) ($order->potongan_nominal ?? 0));
        $potonganPersen = $subtotal > 0 && $diskonTotal > 0 ? round(($diskonTotal / $subtotal) * 100, 2) : 0;
        $grandTotal = (float) ($faktur?->total_tagihan ?? ($order->total_tagihan ?? max(0, $subtotal - $diskonTotal)));
    @endphp
    <title>FAKTUR PENJUALAN SALES - {{ $fakturNo }}</title>
    <style>
        @page {
            size: 9.5in 5.5in;
            margin: 3mm 7mm 2mm 7mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            color: #000000;
            line-height: 1.2;
            margin: 0;
            padding: 0;
        }

        /* 1. KOP SURAT */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
            table-layout: fixed;
            margin-bottom: 5px;
        }
        .kop-logo-td {
            width: 7%;
            text-align: center;
            vertical-align: middle;
            padding: 2px 1px;
            border-right: 1px solid #000;
        }
        .kop-info-td {
            width: 59%;
            border-right: 1px solid #000;
            padding: 3px 6px;
            vertical-align: middle;
        }
        .kop-company {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 11.5pt;
            font-weight: bold;
            font-style: italic;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }
        .kop-addr {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 7.2pt;
            font-weight: bold;
            letter-spacing: 0.15px;
            line-height: 1.3;
        }
        .kop-meta-td {
            width: 34%;
            padding: 2px 5px;
            vertical-align: middle;
        }
        .kop-meta-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-meta-inner td {
            font-size: 7pt;
            padding: 0.5px 1px;
            vertical-align: top;
        }

        /* 2. HEADER INFO (NOMOR FAKTUR/PO & RUTE/SALESMAN/SOPIR) */
        .header-info-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 6px;
        }
        .doc-box-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 0;
        }
        .doc-box-table td {
            border: 1px solid #000;
            padding: 2.5px 6px;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 9.5pt;
            font-weight: bold;
        }
        .date-line {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 9.5pt;
            margin-bottom: 3px;
            padding-left: 2px;
        }
        .sales-box-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .sales-box-table td {
            border: 1px solid #000;
            padding: 1.5px 5px;
            font-size: 9pt;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
        }

        /* 3. TABEL ITEM */
        .item-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid #000;
        }
        .item-table thead th {
            border: 1px solid #000;
            background-color: #e0ffff;
            text-align: center;
            vertical-align: middle;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-weight: bold;
            font-size: 8.5pt;
            padding: 2px 3px;
        }
        .item-table tbody tr.item-row td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-top: none;
            border-bottom: none;
            padding: 0.5px 5px;
            font-size: 8pt;
            height: 12px;
            vertical-align: middle;
        }
        .item-table tbody tr.last-item-row td {
            border-bottom: 1px solid #000;
        }

        /* 4. FOOTER PEMBAYARAN, POTONGAN, TOTAL & TANDA TANGAN */
        .footer-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .pay-box-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pay-title-td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            text-align: center;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8pt;
            padding: 1px 4px;
        }
        .pay-lines-td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8pt;
            padding: 1.5px 4px 2px 4px;
            line-height: 1.3;
        }
        .paid-box-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        .paid-box-td {
            border: 1.5px solid #000;
            padding: 2px 5px 3px 5px;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            line-height: 1.4;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .summary-table td {
            padding: 1.5px 4px;
            font-size: 8pt;
            vertical-align: middle;
        }
        .potongan-box-td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 1.5px 6px !important;
            text-align: right;
        }
        .total-box-td {
            border: 1.5px solid #000;
            font-weight: bold;
            padding: 2px 6px !important;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 1px;
        }
        .sig-table td {
            text-align: center;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.5pt;
            vertical-align: top;
        }
    </style>
</head>
<body>

{{-- 1. KOP SURAT --}}
<table class="kop-table">
    <tr>
        <td class="kop-logo-td" style="width: 7%;">
            @if(!empty($logoBase64))
                <img src="{{ $logoBase64 }}" style="max-height: 40px; width: auto;" alt="Logo PT Mirasa">
            @elseif(file_exists(public_path('images/logo.png')))
                <img src="{{ public_path('images/logo.png') }}" style="max-height: 40px; width: auto;" alt="Logo PT Mirasa">
            @endif
        </td>
        <td class="kop-info-td" style="width: 59%;">
            <div class="kop-company">PT. MIRASA FOOD INDUSTRY</div>
            <div class="kop-addr">
                Jl.Munggur No.2 Kalangan Ambartawang Mungkid Magelang<br>
                Telp. 0293-3280554, 3280556 Fax. 0293-782614
            </div>
        </td>
        <td class="kop-meta-td" style="width: 34%;">
            <table class="kop-meta-inner">
                <tr>
                    <td style="width: 38%;">No. Doc</td>
                    <td style="width: 62%;">: MFI/QMS/F.8.2.03</td>
                </tr>
                <tr>
                    <td>No. Rev</td>
                    <td>: 0</td>
                </tr>
                <tr>
                    <td>Tgl. Terbit</td>
                    <td>: 01-07-2022</td>
                </tr>
                <tr>
                    <td>Halaman</td>
                    <td>: 1</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- 2. NOMOR FAKTUR / PO & INFO SALESMAN --}}
<table class="header-info-table">
    <colgroup>
        <col style="width: 7%;">
        <col style="width: 49.67%;">
        <col style="width: 9.33%;">
        <col style="width: 34%;">
    </colgroup>
    <tr>
        <td style="width: 7%; padding: 0;">&nbsp;</td>
        <td style="width: 49.67%; vertical-align: top; padding: 0;">
            <div class="date-line">&nbsp;</div>
            <table class="doc-box-table">
                <colgroup>
                    <col style="width: 39%;">
                    <col style="width: 23.4%;">
                    <col style="width: 37.6%;">
                </colgroup>
                <tr>
                    <td style="width: 39%; border-right: none; padding-right: 0;">NOMOR FAKTUR</td>
                    <td style="width: 23.4%; border-left: none; padding-left: 0; text-align: left;">:</td>
                    <td style="width: 37.6%; text-align: center;">{{ $fakturNo }}</td>
                </tr>
                <tr>
                    <td style="width: 39%; border-right: none; padding-right: 0;">NOMOR PO</td>
                    <td style="width: 23.4%; border-left: none; padding-left: 0; text-align: left;">:</td>
                    <td style="width: 37.6%; text-align: center;">{{ $poNo }}</td>
                </tr>
            </table>
        </td>
        <td style="width: 9.33%; padding: 0;">&nbsp;</td>
        <td style="width: 34%; vertical-align: top; padding: 0;">
            <div class="date-line">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 38.24%; padding: 0; text-align: left;">Magelang,</td>
                        <td style="width: 61.76%; padding: 0; text-align: center; font-weight: bold;">{{ $tanggalFormat }}</td>
                    </tr>
                </table>
            </div>
            <table class="sales-box-table">
                <colgroup>
                    <col style="width: 38.24%;">
                    <col style="width: 61.76%;">
                </colgroup>
                <tr>
                    <td style="width: 38.24%;">RUTE</td>
                    <td style="width: 61.76%; text-align: center;">{{ $rute }}</td>
                </tr>
                <tr>
                    <td style="width: 38.24%;">SALESMAN</td>
                    <td style="width: 61.76%; text-align: center;">{{ $salesman }}</td>
                </tr>
                <tr>
                    <td style="width: 38.24%;">SOPIR</td>
                    <td style="width: 61.76%; text-align: center;">{{ $sopir }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- 3. TABEL RINCIAN BARANG --}}
<table class="item-table">
    <colgroup>
        <col style="width: 7%;">
        <col style="width: 31%;">
        <col style="width: 9.33%;">
        <col style="width: 9.33%;">
        <col style="width: 9.34%;">
        <col style="width: 13%;">
        <col style="width: 21%;">
    </colgroup>
    <thead>
        <tr>
            <th rowspan="2" style="width: 7%;">No.</th>
            <th rowspan="2" style="width: 31%;">NAMA BARANG</th>
            <th colspan="3" style="width: 28%;">BANYAKNYA</th>
            <th rowspan="2" style="width: 13%;">HARGA</th>
            <th rowspan="2" style="width: 21%;">JUMLAH ( Rp )</th>
        </tr>
        <tr>
            <th colspan="2" style="width: 18.66%;">JUMLAH</th>
            <th style="width: 9.34%;">BKS</th>
        </tr>
    </thead>
    <tbody>
        @php
            $minRows = 10;
            $itemList = $items->values();
            $totalRows = max($minRows, $itemList->count());
        @endphp
        @for($i = 0; $i < $totalRows; $i++)
            @php
                $dtl = $itemList->get($i);
                $isLast = ($i === $totalRows - 1);
                $kartonFormatted = '';
                $bksFormatted = '';
                $hargaFormatted = '';
                $lineTotalFormatted = '';
                $barangNm = '';

                if ($dtl) {
                    $qty = (float) ($dtl->kirim_qty ?? ($dtl->pesan_qty ?? ($dtl->qty ?? 0)));
                    $harga = (float) ($dtl->harga_satuan ?? ($dtl->harga ?? 0));
                    $lineTotal = (float) ($dtl->subtotal_netto ?? ($dtl->subtotal_nominal ?? ($dtl->subtotal_tagihan ?? ($qty * $harga))));

                    $satuan = strtoupper(trim($dtl->satuan ?? ($dtl->satuan_cd ?? 'CTN')));
                    $konversi = (float) ($dtl->barang?->konversi_qty ?? 0);
                    $multiplier = ($konversi > 1) ? $konversi : 10;

                    if (in_array($satuan, ['BUNGKUS', 'PCS', 'PCK', 'BKS'])) {
                        $bks = $qty;
                        $karton = $multiplier > 0 ? ($qty / $multiplier) : $qty;
                    } else {
                        $karton = $qty;
                        $bks = $qty * $multiplier;
                    }

                    $barangNm = $dtl->barang?->barang_nm ?? ($dtl->barang_nm ?? '-');
                    $kartonFormatted = $karton > 0 ? number_format($karton, 0, ',', '.') : '';
                    $bksFormatted = $bks > 0 ? number_format($bks, 0, ',', '.') : '';
                    $hargaFormatted = number_format($harga, 0, ',', '.');
                    $lineTotalFormatted = number_format($lineTotal, 0, ',', '.');
                }
            @endphp
            <tr class="item-row {{ $isLast ? 'last-item-row' : '' }}">
                <td style="width: 7%; text-align: center;">{{ $i + 1 }}</td>
                <td style="width: 31%; font-family: 'Times New Roman', Times, serif;">{{ $barangNm }}</td>
                <td style="width: 9.33%; text-align: center; font-weight: bold;">{{ $kartonFormatted }}</td>
                <td style="width: 9.33%; text-align: center;">&nbsp;</td>
                <td style="width: 9.34%; text-align: center; font-weight: bold;">{{ $bksFormatted }}</td>
                <td style="width: 13%; text-align: center; font-weight: bold;">{{ $hargaFormatted }}</td>
                <td style="width: 21%; text-align: right; font-weight: bold;">{{ $lineTotalFormatted }}</td>
            </tr>
        @endfor
    </tbody>
</table>

{{-- 4. FOOTER PEMBAYARAN, POTONGAN, TOTAL & TANDA TANGAN --}}
<table class="footer-grid">
    <colgroup>
        <col style="width: 38%;">
        <col style="width: 62%;">
    </colgroup>
    <tr>
        <td style="width: 38%; vertical-align: top; padding: 0;">
            <table class="pay-box-table">
                <tr>
                    <td class="pay-title-td">Sistem Pembayaran</td>
                </tr>
                <tr>
                    <td class="pay-lines-td">
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td style="padding: 0 4px 1px 0; font-family: 'Bookman Old Style', 'DejaVu Serif', Georgia, serif; font-size: 8pt;">Cash</td>
                                <td style="padding: 0 0 1px 0; font-family: 'Bookman Old Style', 'DejaVu Serif', Georgia, serif; font-size: 8pt;">:</td>
                            </tr>
                            <tr>
                                <td style="padding: 0 4px 0 0; font-family: 'Bookman Old Style', 'DejaVu Serif', Georgia, serif; font-size: 8pt;">BG</td>
                                <td style="padding: 0; font-family: 'Bookman Old Style', 'DejaVu Serif', Georgia, serif; font-size: 8pt;">:</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            <table class="paid-box-table">
                <tr>
                    <td class="paid-box-td">
                        Jmh. Dibayar &nbsp;:<br>
                        <span style="display: inline-block; padding-left: 56px; padding-top: 3px; font-family: 'Bookman Old Style', 'DejaVu Serif', Georgia, serif;">Rp.</span>
                    </td>
                </tr>
            </table>
        </td>
        <td style="width: 62%; vertical-align: top; padding: 0;">
            <table class="summary-table">
                <colgroup>
                    <col style="width: 15.05%;">
                    <col style="width: 30.11%;">
                    <col style="width: 20.97%;">
                    <col style="width: 33.87%;">
                </colgroup>
                <tr>
                    <td style="width: 15.05%;">&nbsp;</td>
                    <td style="width: 30.11%; padding-left: 2px; font-weight: bold; font-family: 'Bookman Old Style', 'DejaVu Serif', Georgia, serif;">Potongan retur</td>
                    <td style="width: 20.97%; text-align: right; padding-right: 5px; font-weight: bold;">
                        {{ $potonganPersen > 0 ? ($potonganPersen == floor($potonganPersen) ? number_format($potonganPersen, 0) : $potonganPersen) . '%' : '' }}
                    </td>
                    <td style="width: 33.87%;" class="potongan-box-td">
                        {{ $diskonTotal > 0 ? number_format($diskonTotal, 0, ',', '.') : '-' }}
                    </td>
                </tr>
                <tr>
                    <td style="width: 15.05%;">&nbsp;</td>
                    <td style="width: 30.11%; padding-left: 2px; font-weight: bold; font-family: 'Bookman Old Style', 'DejaVu Serif', Georgia, serif;">TOTAL</td>
                    <td style="width: 20.97%;">&nbsp;</td>
                    <td style="width: 33.87%;" class="total-box-td">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="padding: 0; text-align: left; font-weight: bold; font-family: 'Bookman Old Style', 'DejaVu Serif', Georgia, serif;">Rp</td>
                                <td style="padding: 0; text-align: right; font-weight: bold;">{{ number_format($grandTotal, 0, ',', '.') }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <table class="sig-table">
                <colgroup>
                    <col style="width: 15.05%;">
                    <col style="width: 30.11%;">
                    <col style="width: 20.97%;">
                    <col style="width: 33.87%;">
                </colgroup>
                <tr>
                    <td style="width: 15.05%;">&nbsp;</td>
                    <td style="width: 30.11%;">
                        Diterima,<br><br><br>
                        ( &nbsp;.................&nbsp; )
                    </td>
                    <td style="width: 20.97%;">&nbsp;</td>
                    <td style="width: 33.87%;">
                        Hormat kami,<br><br><br>
                        ( &nbsp;.................&nbsp; )
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

</body>
</html>

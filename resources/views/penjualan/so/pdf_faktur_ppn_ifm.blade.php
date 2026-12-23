<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    @php
        \Carbon\Carbon::setLocale('id');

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

        $fakturNo = $faktur?->faktur_no ?? ($order->faktur_no ?: '-');
        $poNo = $order->customer_po_no ?: ($order->so_no ?: '-');

        $sjObj = $faktur?->pengeluaran ?? ($order->pengeluaran?->where('status_cd', '!=', 'BATAL')->first() ?? null);
        $tglSj = $sjObj?->pengeluaran_tgl
            ? \Carbon\Carbon::parse($sjObj->pengeluaran_tgl)
            : ($faktur?->faktur_tgl
                ? \Carbon\Carbon::parse($faktur->faktur_tgl)
                : ($order->so_tgl ? \Carbon\Carbon::parse($order->so_tgl) : now()));
        $tglSjFormat = $tglSj->translatedFormat('d F Y');

        $fakturTgl = $faktur?->faktur_tgl
            ? \Carbon\Carbon::parse($faktur->faktur_tgl)
            : ($order->so_tgl ? \Carbon\Carbon::parse($order->so_tgl) : now());
        $tglFakturFormat = $fakturTgl->translatedFormat('d F Y');

        $cust = $faktur?->customer ?? ($order->customer ?? null);
        $customerNm = strtoupper($cust?->customer_nm ?: 'PT. INDOFOOD FORTUNA MAKMUR');
        $customerAlamatRaw = $cust?->alamat_txt ?: '';
        $customerAlamat = str_replace(['\\r\\n', '\\n', '\\r'], "\n", $customerAlamatRaw);
        $customerTelp = trim($cust?->kontak_no ?: '');
        $customerFax = trim($cust?->fax_no ?: '');
        $customerWilayah = strtoupper($cust?->wilayah ?: '');
        $kodePelanggan = $cust?->kode_pelanggan ?: ($cust?->customer_cd ?: '-');
        $syaratBayar = $order->top_txt ?: ($cust?->top_txt ?: '7 hari');

        // Rekapitulasi Komersial & Pajak
        $subtotalJual = 0;
        foreach ($items as $it) {
            $q = (float) ($it->qty ?? ($it->kirim_qty ?? ($it->pesan_qty ?? 0)));
            $h = (float) ($it->harga_satuan ?? 0);
            $sub = (float) ($it->subtotal_netto ?? ($it->subtotal_nominal ?? ($it->total_harga ?? ($q * $h))));
            $subtotalJual += $sub;
        }
        $subtotalJual = (float) ($faktur?->subtotal_bruto ?? ($order->subtotal_bruto ?? $subtotalJual));
        if ($subtotalJual <= 0 && isset($faktur?->dpp_nominal)) {
            $subtotalJual = (float) $faktur->dpp_nominal;
        }

        $potongan = $faktur
            ? ((float) ($faktur->total_potongan ?? 0) + (float) ($faktur->total_diskon ?? 0))
            : ((float) ($order->potongan_nominal ?? 0) + (float) ($order->diskon_total ?? 0));
        $dpp = (float) ($faktur?->dpp_nominal ?? ($order->dpp_nominal ?? max(0, $subtotalJual - $potongan)));
        $ppn = (float) ($faktur?->ppn_nominal ?? ($order->ppn_nominal ?? round($dpp * 0.11)));
        $grandTotal = (float) ($faktur?->total_tagihan ?? ($order->total_tagihan ?? ($dpp + $ppn)));

        $ppnTipe = $faktur?->ppn_tipe ?? ($order->ppn_tipe ?? 'PPN_11');
        $ppnPctLabel = ($ppnTipe === 'PPN_12' || $ppnTipe === '12%') ? '12%' : '11%';
    @endphp
    <title>FAKTUR PENJUALAN IFM - {{ $fakturNo }}</title>
    <style>
        @page {
            size: 18.41cm 26.67cm;
            margin: 19.1mm 6.4mm 19.1mm 6.4mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            color: #000000;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        /* 1. KOP SURAT */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
            table-layout: fixed;
        }
        .kop-logo-td {
            width: 15%;
            text-align: center;
            vertical-align: middle;
            padding: 2px;
        }
        .kop-info-td {
            width: 54%;
            border-right: 1px solid #000;
            padding: 5px 8px 5px 2px;
            vertical-align: middle;
        }
        .kop-company {
            font-size: 10pt;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .kop-line {
            font-size: 8.5pt;
            line-height: 1.35;
        }
        .kop-meta-td {
            width: 31%;
            padding: 2px 3px;
            vertical-align: top;
        }
        .kop-meta-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-meta-inner td {
            font-size: 8.5pt;
            padding: 1px 2px;
            vertical-align: top;
        }

        /* 2. JUDUL */
        .doc-title {
            text-align: center;
            font-size: 14pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 22px 0 22px 0;
            letter-spacing: 0.4px;
        }

        /* 3. DATA CUSTOMER */
        .cust-block {
            margin-bottom: 14px;
            font-size: 9.5pt;
            line-height: 1.4;
        }
        .cust-name {
            font-weight: bold;
            font-size: 10pt;
            margin-bottom: 1px;
        }

        /* 4. TABEL METADATA 5 KOLOM */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 14px;
        }
        .meta-table th,
        .meta-table td {
            border: 1px solid #000;
            text-align: center;
            vertical-align: middle;
            padding: 4px 5px;
            font-size: 9.5pt;
        }
        .meta-table tbody td {
            vertical-align: top;
            padding-top: 3px;
        }
        .meta-table th {
            font-weight: normal;
        }
        .meta-sub-row td {
            height: 18px;
            padding: 2px 5px;
        }

        /* 5. TABEL ITEM UTAMA */
        .item-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid #000;
        }
        .item-table thead th {
            border: 1px solid #000;
            text-align: center;
            vertical-align: middle;
            font-weight: normal;
            font-size: 9.5pt;
            padding: 5px 4px;
        }
        .item-table tbody tr.item-row td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-top: none;
            border-bottom: none;
            padding: 5px 6px;
            vertical-align: top;
            font-size: 9.5pt;
        }
        .item-table tbody tr.filler-row td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-top: none;
            border-bottom: none;
            height: 18px;
        }
        .item-table tfoot td {
            border: 1px solid #000;
            padding: 4px 7px;
            font-size: 9.5pt;
            vertical-align: middle;
        }
        .calc-label-td {
            text-align: left;
            padding-left: 8px !important;
            border-left: none !important;
        }
        .calc-val-td {
            text-align: right;
            white-space: nowrap;
        }
        .grand-row td.calc-val-td {
            font-weight: bold;
        }

        /* 6. FOOTER REKENING & TANDA TANGAN */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            table-layout: fixed;
        }
        .bank-box {
            border: 1.5px solid #000;
            padding: 7px 10px;
            text-align: center;
            font-size: 9pt;
            line-height: 1.45;
            width: 92%;
        }
        .sig-cell {
            text-align: right;
            vertical-align: top;
            font-size: 9.5pt;
        }
        .sig-date-wrap {
            text-align: right;
            margin-bottom: 58px;
        }
        .sig-name-wrap {
            text-align: center;
            width: 170px;
            margin-left: auto;
            margin-right: 35px;
        }
    </style>
</head>
<body>

{{-- 1. KOP SURAT --}}
<table class="kop-table">
    <tr>
        <td class="kop-logo-td">
            @if(!empty($logoBase64))
                <img src="{{ $logoBase64 }}" style="max-height: 70px; width: auto;" alt="Logo PT Mirasa">
            @elseif(file_exists(public_path('images/logo.png')))
                <img src="{{ public_path('images/logo.png') }}" style="max-height: 70px; width: auto;" alt="Logo PT Mirasa">
            @endif
        </td>
        <td class="kop-info-td">
            <div class="kop-company">PT. MIRASA FOOD INDUSTRY</div>
            <div class="kop-line">Jl. Munggur No. 2 Kalangan Wetan, Ambartawang, Mungkid</div>
            <div class="kop-line">Magelang, Jawa Tengah &nbsp;56551</div>
            <div class="kop-line">Telp. 0293-3280554, 3280556, Fax. 0293-782614</div>
            <div class="kop-line">mirasafood@yahoo.co.id</div>
        </td>
        <td class="kop-meta-td">
            <table class="kop-meta-inner">
                <tr>
                    <td style="width: 36%;">No.Dok</td>
                    <td style="width: 64%;">:MFI/QMS/F 8.2.03</td>
                </tr>
                <tr>
                    <td>Revisi</td>
                    <td>:0</td>
                </tr>
                <tr>
                    <td>Tgl Terbit</td>
                    <td>:1/7/2022</td>
                </tr>
                <tr>
                    <td>Halaman</td>
                    <td>:1</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- 2. JUDUL DOKUMEN --}}
<div class="doc-title">FAKTUR PENJUALAN</div>

{{-- 3. IDENTITAS PELANGGAN --}}
<div class="cust-block">
    <div class="cust-name">{{ $customerNm }}</div>
    @if(!empty($customerAlamat))
        <div>{!! nl2br(e($customerAlamat)) !!}</div>
    @endif
    @php
        $telpLine = '';
        if (!empty($customerTelp)) {
            $telpLine = preg_match('/^telp/i', $customerTelp) ? $customerTelp : 'Telp. ' . $customerTelp;
        }
        if (!empty($customerFax) && !str_contains(strtolower($telpLine), 'fax')) {
            $telpLine = trim($telpLine . ' Fax. ' . $customerFax);
        }
    @endphp
    @if(!empty($telpLine))
        <div>{{ $telpLine }}</div>
    @endif
    @if(!empty($customerWilayah) && !str_contains(strtoupper($customerAlamat), $customerWilayah))
        <div>{{ $customerWilayah }}</div>
    @endif
</div>

{{-- 4. METADATA SURAT JALAN / FAKTUR / PO / PELANGGAN / TOP --}}
<table class="meta-table">
    <colgroup>
        <col style="width: 21%;">
        <col style="width: 22%;">
        <col style="width: 21%;">
        <col style="width: 18%;">
        <col style="width: 18%;">
    </colgroup>
    <thead>
        <tr>
            <th>Tanggal Surat Jalan</th>
            <th>No. Faktur</th>
            <th>No. PO</th>
            <th>Kode Pelanggan</th>
            <th>Syarat Pembayaran</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td rowspan="2">{{ $tglSjFormat }}</td>
            <td rowspan="2">{{ $fakturNo }}</td>
            <td>{{ $poNo }}</td>
            <td rowspan="2">{{ $kodePelanggan }}</td>
            <td rowspan="2">{{ $syaratBayar }}</td>
        </tr>
        <tr class="meta-sub-row">
            <td>&nbsp;</td>
        </tr>
    </tbody>
</table>

{{-- 5. TABEL RINCIAN BARANG & KALKULASI --}}
<table class="item-table">
    <colgroup>
        <col style="width: 6%;">
        <col style="width: 34%;">
        <col style="width: 10%;">
        <col style="width: 11%;">
        <col style="width: 18%;">
        <col style="width: 21%;">
    </colgroup>
    <thead>
        <tr>
            <th style="width: 6%;">No.</th>
            <th style="width: 34%;">Nama Barang</th>
            <th style="width: 10%;">QTY</th>
            <th style="width: 11%;">SATUAN</th>
            <th style="width: 18%;">Harga Satuan<br>Rp.</th>
            <th style="width: 21%;">Harga Jual<br>Rp.</th>
        </tr>
    </thead>
    <tbody>
        @php $rowCount = 0; @endphp
        @foreach($items as $idx => $dtl)
            @php
                $rowCount++;
                $rawQty = (float) ($dtl->qty ?? ($dtl->kirim_qty ?? ($dtl->pesan_qty ?? 0)));
                $rawHarga = (float) ($dtl->harga_satuan ?? 0);
                $lineTotal = (float) ($dtl->subtotal_netto ?? ($dtl->subtotal_nominal ?? ($dtl->total_harga ?? ($rawQty * $rawHarga))));

                // Faktur IFM selalu menampilkan satuan KG dan harga per KG
                $rawSatuan = strtoupper(trim($dtl->satuan ?? ($dtl->barang?->satuanBesar?->satuan_cd ?? ($dtl->barang?->satuanDasar?->satuan_cd ?? 'KARTON'))));
                $isAlreadyKg = in_array($rawSatuan, ['KG', 'KILO', 'KILOGRAM', 'KGS']);

                if ($isAlreadyKg) {
                    $kgQty = $rawQty;
                    $hargaPerKg = $kgQty > 0 ? ($lineTotal / $kgQty) : $rawHarga;
                } else {
                    $multiplierKg = ($dtl->barang && (float) $dtl->barang->konversi_qty > 1)
                        ? (float) $dtl->barang->konversi_qty
                        : 6.0;
                    $kgQty = $rawQty * $multiplierKg;
                    $hargaPerKg = $kgQty > 0
                        ? ($lineTotal / $kgQty)
                        : ($multiplierKg > 0 ? ($rawHarga / $multiplierKg) : $rawHarga);
                }

                $satuanNm = 'KG';
                $qtyFormatted = floor($kgQty) == $kgQty
                    ? number_format($kgQty, 0, ',', '')
                    : number_format($kgQty, 2, ',', '.');
                $hargaFormatted = floor($hargaPerKg) == $hargaPerKg
                    ? number_format($hargaPerKg, 0, ',', '.')
                    : number_format($hargaPerKg, 2, ',', '.');
            @endphp
            <tr class="item-row">
                <td style="text-align: center;">{{ $idx + 1 }}</td>
                <td>{{ $dtl->barang?->barang_nm ?? ($dtl->barang_nm ?? '-') }}</td>
                <td style="text-align: center;">{{ $qtyFormatted }}</td>
                <td style="text-align: center;">{{ $satuanNm }}</td>
                <td style="text-align: center;">{{ $hargaFormatted }}</td>
                <td style="text-align: right;">{{ number_format($lineTotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach

        @php
            $fillerRows = max(1, 9 - $rowCount);
        @endphp
        @for($i = 0; $i < $fillerRows; $i++)
            <tr class="filler-row">
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
            </tr>
        @endfor
    </tbody>
    <tfoot>
        <tr>
            <td style="border-right: none;">&nbsp;</td>
            <td colspan="4" class="calc-label-td">Jumlah Harga Jual / Penggantian</td>
            <td class="calc-val-td">{{ number_format($subtotalJual, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="border-right: none;">&nbsp;</td>
            <td colspan="4" class="calc-label-td">Dikurangi Potongan Harga</td>
            <td class="calc-val-td">{{ $potongan > 0 ? number_format($potongan, 0, ',', '.') : '-' }}</td>
        </tr>
        <tr>
            <td style="border-right: none;">&nbsp;</td>
            <td colspan="4" class="calc-label-td">Dasar Pengenaan Pajak</td>
            <td class="calc-val-td">{{ number_format($dpp, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="border-right: none;">&nbsp;</td>
            <td colspan="4" class="calc-label-td">PPN = {{ $ppnPctLabel }} &nbsp;x &nbsp;Dasar Pengenaan Pajak</td>
            <td class="calc-val-td">{{ number_format($ppn, 0, ',', '.') }}</td>
        </tr>
        <tr class="grand-row">
            <td style="border-right: none;">&nbsp;</td>
            <td colspan="4" class="calc-label-td">Jumlah yang harus dibayar</td>
            <td class="calc-val-td">{{ number_format($grandTotal, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>

{{-- 6. FOOTER REKENING & TANDA TANGAN --}}
<table class="footer-table">
    <colgroup>
        <col style="width: 54%;">
        <col style="width: 46%;">
    </colgroup>
    <tr>
        <td style="vertical-align: bottom; padding-top: 10px;">
            <div class="bank-box">
                Mohon pelunasan faktur ini dibayar<br>
                ke Rekening an. PT. MIRASA FOOD INDUSTRY<br>
                AC. &nbsp;104.9173.332<br>
                BCA / MUNTILAN
            </div>
        </td>
        <td class="sig-cell">
            <table style="border-collapse: collapse; margin-left: auto;">
                <tr>
                    <td style="padding: 0; vertical-align: baseline; text-align: left;">Magelang,</td>
                    <td style="padding: 0 0 0 22px; vertical-align: baseline; text-align: right;">{{ $tglFakturFormat }}</td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 58px 0 0 0; text-align: left;">
                        <u>Endang Eryani</u>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

</body>
</html>

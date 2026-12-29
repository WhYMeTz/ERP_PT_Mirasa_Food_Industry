<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>FAKTUR PENJUALAN - {{ $order->faktur_no ?: ($order->so_no ?? 'DOKUMEN') }}</title>
    <style>
        @page {
            size: 9.5in 5.5in;
            margin: 2.5mm 8mm 2.5mm 8mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #000000;
            line-height: 1.15;
            margin: 0;
            padding: 0;
        }

        table.master-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        /* 1. KOP SURAT */
        .kop-logo-td {
            border: 1px solid #000;
            text-align: center;
            vertical-align: middle;
            padding: 2px;
        }
        .kop-info-td {
            border: 1px solid #000;
            padding: 2px 6px;
            vertical-align: middle;
        }
        .kop-company {
            font-size: 11.5pt;
            font-weight: bold;
            font-style: italic;
            letter-spacing: 0.5px;
        }
        .kop-sub {
            font-size: 9pt;
            margin-top: 1px;
            font-weight: 500;
        }
        .kop-doc-lbl-top {
            border-top: 1px solid #000;
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            padding: 1px 0 1px 6px;
            font-size: 8pt;
            vertical-align: middle;
        }
        .kop-doc-val-top {
            border-top: 1px solid #000;
            border-right: 1px solid #000;
            padding: 1px 4px 1px 4px;
            font-size: 8pt;
            vertical-align: middle;
        }
        .kop-doc-lbl {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            padding: 1px 0 1px 6px;
            font-size: 8pt;
            vertical-align: middle;
        }
        .kop-doc-val {
            border-right: 1px solid #000;
            padding: 1px 4px 1px 4px;
            font-size: 8pt;
            vertical-align: middle;
        }
        .kop-doc-lbl-bot {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 1px 0 1px 6px;
            font-size: 8pt;
            vertical-align: middle;
        }
        .kop-doc-val-bot {
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 1px 4px 1px 4px;
            font-size: 8pt;
            vertical-align: middle;
        }

        /* 2. TITLE & DATE */
        .title-text {
            font-size: 16pt;
            font-weight: 900;
            text-align: center;
            letter-spacing: 0.5px;
            line-height: 1.1;
            text-decoration: underline;
        }
        .date-magelang {
            font-size: 11pt;
            font-weight: normal;
            vertical-align: middle;
            padding-left: 2px;
        }
        .date-val {
            font-size: 11pt;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        /* 3. NO FAKTUR & PO */
        .faktur-po-label {
            font-weight: bold;
            font-size: 10.5pt;
            white-space: nowrap;
            vertical-align: middle;
            padding-left: 4px;
        }
        .faktur-box-top {
            border-top: 1px solid #000;
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            font-size: 11pt;
            padding: 3px 4px;
        }
        .faktur-box-bot {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            font-size: 11pt;
            padding: 3px 4px;
        }

        /* 4. CUSTOMER BOX */
        .cust-box-top {
            border-top: 1px solid #000;
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            font-weight: bold;
            font-size: 10pt;
            padding: 2px 6px 1px 6px;
        }
        .cust-box-name {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            font-weight: bold;
            color: #0000ff;
            font-size: 11pt;
            padding: 1px 6px;
            text-transform: uppercase;
        }
        .cust-box-addr {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            font-weight: normal;
            font-size: 9.5pt;
            line-height: 1.25;
            padding: 2px 4px;
            text-align: center;
            text-transform: uppercase;
        }
        .sopir-lbl {
            border: 1px solid #000;
            font-weight: bold;
            font-size: 9.5pt;
            padding: 2px 6px;
            text-transform: uppercase;
            text-align: center;
        }
        .sopir-val {
            border: 1px solid #000;
            font-weight: bold;
            font-size: 9.5pt;
            padding: 2px 6px;
            text-align: center;
            text-transform: uppercase;
        }

        /* 5. TABLE HEADER (BIRU CYAN SESUAI FAKTUR LAIN) */
        .th-cyan {
            background-color: #d9f2f7;
            border: 1px solid #000;
            font-weight: bold;
            text-align: center;
            font-size: 8.5pt;
            padding: 3px 2px;
            white-space: nowrap;
        }
        .td-cell {
            border: 1px solid #000;
            font-size: 10pt;
            padding: 2.5px 3px;
        }

        /* 6. CALCULATION */
        .calc-title {
            border: 1px solid #000;
            font-weight: bold;
            font-size: 9.5pt;
            padding: 2px 4px;
            white-space: nowrap;
        }
        .calc-amount {
            border: 1px solid #000;
            font-weight: bold;
            font-size: 10pt;
            padding: 2px 4px;
        }

        /* 7. NB BOX */
        .nb-label-td {
            border: 1px solid #000;
            font-weight: bold;
            font-size: 9pt;
            text-align: center;
            vertical-align: middle;
            padding: 3px;
        }
        .nb-text-td {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            border-right: 1px solid #000;
            font-size: 9pt;
            line-height: 1.35;
            padding: 3px 4px;
            vertical-align: middle;
            text-align: center;
        }
    </style>
</head>
<body>
@php
    \Carbon\Carbon::setLocale('id');

    $faktur = $faktur ?? null;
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
    $tanggalFormat = $fakturTgl->format('d-M-Y');

    $cust = $faktur?->customer ?? ($order->customer ?? null);
    $customerNm = $cust?->customer_nm ?: 'PT. SUMBER ALFARIA TRIJAYA';
    $customerAlamat = $cust?->alamat_txt ?: ($cust?->wilayah ?: '-');
    $customerAlamatFormatted = $customerAlamat;
    if (!str_contains($customerAlamatFormatted, "\n")) {
        $customerAlamatFormatted = preg_replace('/\s+(KAB\.|KOTA\b)/i', "\n$1", $customerAlamatFormatted);
        if (preg_match('/^([^,]+,\s*)(.*)$/s', $customerAlamatFormatted, $m)) {
            $customerAlamatFormatted = trim($m[1]) . "\n" . trim($m[2]);
        }
    }
    $sopir = ($order->supir_nm ?? null) ?: (($order->pengeluaran ?? null)?->first()?->supir_nm ?? (($faktur->pengeluaran ?? null)?->supir_nm ?? ''));

    // Rekapitulasi Komersial & Pajak
    $diskon = $faktur
        ? ((float) ($faktur->total_diskon ?? 0) + (float) ($faktur->total_potongan ?? 0))
        : ((float) ($order->diskon_total ?? 0) + (float) ($order->potongan_nominal ?? 0));
    $dpp = (float) ($faktur?->dpp_nominal ?? ($order->dpp_nominal ?? 0));
    $ppn = (float) ($faktur?->ppn_nominal ?? ($order->ppn_nominal ?? 0));
    $grandTotal = (float) ($faktur?->total_tagihan ?? ($order->total_tagihan ?? ($dpp + $ppn - $diskon)));

    // Diskon persen jika ada
    $diskonPersen = '';
    if ($dpp + $diskon > 0 && $diskon > 0) {
        $calcPct = round(($diskon / ($dpp + $diskon)) * 100);
        if ($calcPct > 0) {
            $diskonPersen = ' ' . $calcPct;
        }
    }

    $ppnTipe = $faktur?->ppn_tipe ?? ($order->ppn_tipe ?? 'PPN_11');
    $ppnLabel = ($ppnTipe === 'PPN_12' || $ppnTipe === '12%') ? 'PPN 12 %' : 'PPN 11 %';

    $totalKarton = 0;
    $totalBungkus = 0;
    $mainMultiplier = 10;
@endphp

<table class="master-grid">
    <!-- MASTER 6-COLUMN GRID MATCHING GAMBAR 1 EXCEL 1:1 -->
    <colgroup>
        <col style="width: 9.4%;">   <!-- Col 1: Logo / No. / NB label (9.4%) -->
        <col style="width: 20.0%;">  <!-- Col 2: No Faktur Label / Nama Barang / NB text pt 1 (20.0%) -->
        <col style="width: 18.5%;">  <!-- Col 3: No Faktur Box / Karton / NB text pt 2 (18.5%) -->
        <col style="width: 14.0%;">  <!-- Col 4: Bungkus / Spacer (14.0%) -->
        <col style="width: 16.5%;">  <!-- Col 5: No Dok / Magelang / SOPIR / Harga / Calc Titles (16.5%) -->
        <col style="width: 21.6%;">  <!-- Col 6: Doc Values / Date / Driver / Jumlah Rp / Calc Amounts (21.6%) -->
    </colgroup>

    {{-- KUNCI ZERO HEIGHT UNTUK MENGUNCI PROPORSI KOLOM DOMPDF PERSIS GAMBAR 1 --}}
    <tr style="height: 0; line-height: 0;">
        <th style="width: 9.4%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 20.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 18.5%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 14.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 16.5%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 21.6%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
    </tr>

    <!-- KOP SURAT BARIS 1 (No. Dok.) -->
    <tr>
        <td rowspan="4" class="kop-logo-td">
            @if(!empty($logoBase64))
                <img src="{{ $logoBase64 }}" style="max-height: 38px; width: auto;" alt="Logo PT Mirasa">
            @else
                <img src="{{ public_path('images/logo.png') }}" style="max-height: 38px; width: auto;" alt="Logo PT Mirasa">
            @endif
        </td>
        <td colspan="3" rowspan="4" class="kop-info-td">
            <div class="kop-company">PT. MIRASA FOOD INDUSTRY</div>
            <div class="kop-sub">JL. Munggur No. 2, Ambartawang, Mungkid, Magelang.</div>
            <div class="kop-sub">Telp. 0293-3280554, 3280556 Fax. 0293-782614</div>
        </td>
        <td class="kop-doc-lbl-top">No. Dok.</td>
        <td class="kop-doc-val-top">: MFI/QMS/F 8.2.0.3</td>
    </tr>
    <!-- KOP SURAT BARIS 2 (Revisi) -->
    <tr>
        <td class="kop-doc-lbl">Revisi</td>
        <td class="kop-doc-val">: 0</td>
    </tr>
    <!-- KOP SURAT BARIS 3 (Tgl. Terbit) -->
    <tr>
        <td class="kop-doc-lbl">Tgl. Terbit</td>
        <td class="kop-doc-val">: 1/7/2022</td>
    </tr>
    <!-- KOP SURAT BARIS 4 (Halaman) -->
    <tr>
        <td class="kop-doc-lbl-bot">Halaman</td>
        <td class="kop-doc-val-bot">: 1</td>
    </tr>

    <!-- ROW PEMBATAS TRANSPARAN -->
    <tr style="height: 2px; line-height: 0; font-size: 0;">
        <td colspan="6" style="border: none; height: 2px; padding: 0; line-height: 0; font-size: 0;"></td>
    </tr>

    <!-- JUDUL, TANGGAL & METADATA (KIRI & KANAN TERPISAH AGAR POSISI MASING-MASING PRESISI) -->
    <tr>
        <td style="border: none;">&nbsp;</td>
        <td colspan="2" style="border: none; vertical-align: middle; padding: 0;">
            <div class="title-text" style="margin-bottom: 15px;"><strong>FAKTUR PENJUALAN</strong></div>
            <table style="width: 100%; border-collapse: collapse; margin: 0; padding: 0;">
                <tr>
                    <td class="faktur-po-label" style="width: 52%; height: 21px;">NOMOR FAKTUR</td>
                    <td class="faktur-box-top" style="width: 48%; height: 21px;">{{ $fakturNo }}</td>
                </tr>
                <tr>
                    <td class="faktur-po-label" style="width: 52%; height: 21px;">NOMOR PO</td>
                    <td class="faktur-box-bot" style="width: 48%; height: 21px;">{{ $poNo }}</td>
                </tr>
            </table>
        </td>
        <td style="border: none;">&nbsp;</td>
        <td colspan="2" style="border: none; vertical-align: top; padding: 0;">
            <table style="width: 100%; border-collapse: collapse; margin: 0; padding: 0;">
                <tr>
                    <td style="border: none; width: 43.3%; padding: 4px 2px 5px 2px;" class="date-magelang">Magelang,</td>
                    <td style="border: none; width: 56.7%; padding: 4px 0 5px 0;" class="date-val">{{ $tanggalFormat }}</td>
                </tr>
                <tr>
                    <td colspan="2" class="cust-box-top">Kepada Yth.</td>
                </tr>
                <tr>
                    <td colspan="2" class="cust-box-name">{{ $customerNm }}</td>
                </tr>
                <tr>
                    <td colspan="2" class="cust-box-addr">{!! nl2br(e($customerAlamatFormatted)) !!}</td>
                </tr>
                <tr>
                    <td class="sopir-lbl" style="width: 43.3%;">SOPIR</td>
                    <td class="sopir-val" style="width: 56.7%;">{{ $sopir ?: '-' }}</td>
                </tr>
            </table>
        </td>
    </tr>

    <!-- ROW PEMBATAS TRANSPARAN -->
    <tr style="height: 14px; line-height: 0; font-size: 0;">
        <td colspan="6" style="border: none; height: 14px; padding: 0; line-height: 0; font-size: 0;"></td>
    </tr>

    <!-- TABLE HEADER -->
    <thead>
        <tr>
            <th rowspan="2" class="th-cyan">No.</th>
            <th rowspan="2" class="th-cyan">NAMA BARANG</th>
            <th colspan="2" class="th-cyan">BANYAKNYA</th>
            <th rowspan="2" class="th-cyan">HARGA</th>
            <th rowspan="2" class="th-cyan">JUMLAH<br>( Rp )</th>
        </tr>
        <tr>
            <th class="th-cyan">KARTON</th>
            <th class="th-cyan" style="font-size: 8pt; padding: 3px 1px;">BUNGKUS ({{ $mainMultiplier }})</th>
        </tr>
    </thead>
    <tbody>
    @php $rowCount = 0; @endphp
    @foreach($items as $idx => $dtl)
        @php
            $rowCount++;
            $qty = (float) ($dtl->kirim_qty ?? ($dtl->pesan_qty ?? ($dtl->qty ?? 0)));
            $harga = (float) ($dtl->harga_satuan ?? ($dtl->harga ?? 0));
            $lineTotal = (float) ($dtl->subtotal_netto ?? ($dtl->subtotal_tagihan ?? ($qty * $harga)));

            $satuan = strtoupper(trim($dtl->satuan ?? ($dtl->satuan_cd ?? 'CTN')));
            $konversi = (float) ($dtl->barang?->konversi_qty ?? 0);
            $multiplier = ($konversi > 1) ? $konversi : 10;
            $mainMultiplier = $multiplier;

            if (in_array($satuan, ['BUNGKUS', 'PCS', 'PCK', 'BKS'])) {
                $bungkus = $qty;
                $karton = $multiplier > 0 ? ($qty / $multiplier) : $qty;
            } else {
                $karton = $qty;
                $bungkus = $qty * $multiplier;
            }

            $totalKarton += $karton;
            $totalBungkus += $bungkus;
        @endphp
        <tr>
            <td class="td-cell" style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
            <td class="td-cell" style="font-weight: bold; padding-left: 5px;">{{ $dtl->barang?->barang_nm ?? ($dtl->barang_nm ?? '-') }}</td>
            <td class="td-cell" style="text-align: center; font-weight: bold;">{{ $karton > 0 ? number_format($karton, 0, ',', '.') : '' }}</td>
            <td class="td-cell" style="text-align: center; font-weight: bold;">{{ $bungkus > 0 ? number_format($bungkus, 0, ',', '.') : '' }}</td>
            <td class="td-cell" style="text-align: center; font-weight: bold;">{{ number_format($harga, 0, ',', '.') }}</td>
            <td class="td-cell" style="padding: 2.5px 4px;">
                <table style="width: 100%; border-collapse: collapse; margin: 0; padding: 0;">
                    <tr>
                        <td style="width: 20px; border: none; font-weight: bold; text-align: left; padding: 0;">Rp</td>
                        <td style="border: none; text-align: right; font-weight: bold; padding: 0; padding-right: 3px;">{{ number_format($lineTotal, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    @endforeach

    {{-- Baris Kosong Tambahan Minimal 1 Sesuai Fisik Asli --}}
    @for($i = $rowCount; $i < 2; $i++)
        <tr>
            <td class="td-cell">&nbsp;</td>
            <td class="td-cell">&nbsp;</td>
            <td class="td-cell">&nbsp;</td>
            <td class="td-cell">&nbsp;</td>
            <td class="td-cell">&nbsp;</td>
            <td class="td-cell">&nbsp;</td>
        </tr>
    @endfor

    <!-- BARIS TOTAL BUNGKUS SESUAI FISIK GAMBAR -->
    <tr>
        <td class="td-cell">&nbsp;</td>
        <td class="td-cell">&nbsp;</td>
        <td class="td-cell">&nbsp;</td>
        <td class="td-cell" style="text-align: center; font-weight: bold;">{{ number_format($totalBungkus, 0, ',', '.') }}</td>
        <td class="td-cell">&nbsp;</td>
        <td class="td-cell">&nbsp;</td>
    </tr>

    <!-- FOOTER SECTION: KIRI NB & PENERIMA, KANAN KALKULASI & BAG. KEUANGAN -->
    <!-- ROW 1 KALKULASI: Ruang kosong di kiri, DISCOUNT di kanan -->
    <tr>
        <td colspan="4" style="border: none; height: 18px;">&nbsp;</td>
        <td class="calc-title">DISCOUNT{{ $diskonPersen }}</td>
        <td class="calc-amount">
            <table style="width: 100%; border-collapse: collapse; margin: 0; padding: 0;">
                <tr>
                    <td style="width: 20px; border: none; font-weight: bold; text-align: left; padding: 0;">Rp</td>
                    <td style="border: none; text-align: right; font-weight: bold; padding: 0; padding-right: 3px;">{{ $diskon > 0 ? number_format($diskon, 0, ',', '.') : '-' }}</td>
                </tr>
            </table>
        </td>
    </tr>

    <!-- ROW 2 KALKULASI: NB (rowspan 3 agar sejajar bawah JUMLAH BAYAR) di kiri, DPP di kanan -->
    <tr>
        <td class="nb-label-td" rowspan="3"><u>NB:</u></td>
        <td colspan="2" class="nb-text-td" rowspan="3">
            Untuk pembayaran via <u><em>Transfer / BG</em></u> mohon ke rekening<br>
            an. <strong>PT Mirasa Food Industry</strong> <u>AC. 1049173332 BCA</u>
        </td>
        <td style="border: none;">&nbsp;</td>
        <td class="calc-title">DPP</td>
        <td class="calc-amount">
            <table style="width: 100%; border-collapse: collapse; margin: 0; padding: 0;">
                <tr>
                    <td style="width: 20px; border: none; font-weight: bold; text-align: left; padding: 0;">Rp</td>
                    <td style="border: none; text-align: right; font-weight: bold; padding: 0; padding-right: 3px;">{{ number_format($dpp, 0, ',', '.') }}</td>
                </tr>
            </table>
        </td>
    </tr>

    <!-- ROW 3 KALKULASI: PPN di kanan -->
    <tr>
        <td style="border: none;">&nbsp;</td>
        <td class="calc-title">{{ $ppnLabel }}</td>
        <td class="calc-amount">
            <table style="width: 100%; border-collapse: collapse; margin: 0; padding: 0;">
                <tr>
                    <td style="width: 20px; border: none; font-weight: bold; text-align: left; padding: 0;">Rp</td>
                    <td style="border: none; text-align: right; font-weight: bold; padding: 0; padding-right: 3px;">{{ number_format($ppn, 2, ',', '.') }}</td>
                </tr>
            </table>
        </td>
    </tr>

    <!-- ROW 4 KALKULASI: JUMLAH BAYAR di kanan -->
    <tr>
        <td style="border: none;">&nbsp;</td>
        <td class="calc-title" style="font-weight: normal; letter-spacing: 0.2px;">JUMLAH BAYAR</td>
        <td class="calc-amount">
            <table style="width: 100%; border-collapse: collapse; margin: 0; padding: 0;">
                <tr>
                    <td style="width: 20px; border: none; font-weight: bold; text-align: left; padding: 0;">Rp</td>
                    <td style="border: none; text-align: right; font-weight: bold; padding: 0; padding-right: 3px;">{{ number_format($grandTotal, 2, ',', '.') }}</td>
                </tr>
            </table>
        </td>
    </tr>

    <!-- ROW 5 TANDA TANGAN (Penerima & Bag. Keuangan sejajar) -->
    <tr>
        <td colspan="3" style="border: none; text-align: center; vertical-align: top; padding-top: 4px;">
            <div style="font-size: 9pt; font-weight: bold;">Penerima</div>
            <div style="padding-top: 40px; font-size: 9pt; padding-bottom: 2px;">( .................... )</div>
        </td>
        <td style="border: none;">&nbsp;</td>
        <td colspan="2" style="border: none; text-align: center; vertical-align: top; padding-top: 4px;">
            <div style="font-size: 9pt;">Bag. Keuangan</div>
            <div style="padding-top: 40px; font-size: 9pt; padding-bottom: 2px;">( .................... )</div>
        </td>
    </tr>
    </tbody>
</table>

</body>
</html>

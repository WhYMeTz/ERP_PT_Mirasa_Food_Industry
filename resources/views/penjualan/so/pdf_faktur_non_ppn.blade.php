@php
    $targetCust = ($faktur ?? null)?->customer ?? (($order ?? null)?->customer ?? null);
    $custKlasifikasi = strtoupper(trim((string) ($targetCust?->klasifikasi ?? '')));
    $isSalesMarket = ($isSales ?? false) || $custKlasifikasi === 'SALES';
@endphp
@if($isSalesMarket)
    @include('penjualan.so.pdf_faktur_ppn_sales')
@else
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    @php
        $faktur = $faktur ?? null;
        $order = $order ?? $faktur;

        // Gabungkan baris barang yang sama & harga sama (beda batch gudang tampil 1 baris)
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
        $isWalkInDirectSale = strtoupper(trim((string) ($cust?->customer_cd ?? ''))) === 'CUST-UMUM'
            && !empty(trim((string) ($order->supir_nm ?? '')));
        $customerNm = strtoupper($isWalkInDirectSale ? trim((string) $order->supir_nm) : ($cust?->customer_nm ?: 'PELANGGAN UMUM'));
        $kotaWilayah = strtoupper($cust?->wilayah ?: ($cust?->kota ?: ($cust?->alamat_txt ? explode("\n", $cust->alamat_txt)[0] : '-')));
        $sjObj = $faktur?->pengeluaran ?? ($order->pengeluaran?->where('status_cd', '!=', 'BATAL')->first() ?? null);
        $sopir = $isWalkInDirectSale ? '' : strtoupper(trim(($order->supir_nm ?? null) ?: ($sjObj?->supir_nm ?? '')));

        // Rekapitulasi Non-PPN (tanpa baris DPP & PPN)
        $subtotal = 0;
        foreach ($items as $it) {
            $q = (float) ($it->qty ?? ($it->kirim_qty ?? ($it->pesan_qty ?? 0)));
            $h = (float) ($it->harga_satuan ?? 0);
            $subtotal += (float) ($it->subtotal_netto ?? ($it->subtotal_nominal ?? ($it->subtotal_tagihan ?? ($q * $h))));
        }
        $diskon = $faktur
            ? ((float) ($faktur->total_diskon ?? 0) + (float) ($faktur->total_potongan ?? 0))
            : ((float) ($order->diskon_total ?? 0) + (float) ($order->potongan_nominal ?? 0));
        $grandTotal = (float) ($faktur?->total_tagihan ?? ($order->total_tagihan ?? max(0, $subtotal - $diskon)));

        // Pengaturan mode otomatis (prioritas kenyamanan baca):
        // - <= 4 item: layout lega persis Excel
        // - 5..7 item: jarak vertikal sedikit dirapikan (font tetap lega & jelas) agar muat 1 halaman
        // - > 7 item: pecah otomatis 7 item/halaman dengan kop & header berulang
        $itemsPerPage = 7;
        $isCompact = $items->count() > 4;
        $pages = $items->isEmpty() ? collect([collect()]) : $items->chunk($itemsPerPage)->values();
        $totalPages = $pages->count();

        $totalIkat = 0;
        $totalPack = 0;
        $totalKarton = 0;
        $totalBall = 0;
        $globalRowIdx = 0;
    @endphp
    <title>FAKTUR PENJUALAN NON-PPN - {{ $fakturNo }}</title>
    <style>
        @page {
            size: 9.5in 5.5in;
            margin: {{ $isCompact ? '2mm 6.5mm 2mm 6.5mm' : '3mm 7mm 3mm 7mm' }};
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: {{ $isCompact ? '8pt' : '8.5pt' }};
            color: #000000;
            line-height: {{ $isCompact ? '1.18' : '1.25' }};
            margin: 0;
            padding: 0;
        }
        .page-break {
            page-break-after: always;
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
            padding: {{ $isCompact ? '1px' : '2px' }};
        }
        .kop-info-td {
            border: 1px solid #000;
            padding: {{ $isCompact ? '2px 5px' : '3px 6px' }};
            vertical-align: middle;
        }
        .kop-company {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: {{ $isCompact ? '10.5pt' : '11.5pt' }};
            font-weight: bold;
            font-style: italic;
            letter-spacing: 0.3px;
            margin-bottom: 1px;
        }
        .kop-sub {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: {{ $isCompact ? '6.9pt' : '7.4pt' }};
            font-weight: bold;
            line-height: {{ $isCompact ? '1.2' : '1.3' }};
        }
        .kop-meta-td {
            border: 1px solid #000;
            padding: {{ $isCompact ? '1px 0' : '2px 0' }};
            vertical-align: middle;
            font-size: {{ $isCompact ? '6.8pt' : '7.2pt' }};
        }

        /* 2. TANGGAL (TANPA TEKS JUDUL DI KIRI SESUAI EXCEL PM.B) */
        .date-magelang {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: {{ $isCompact ? '9pt' : '10pt' }};
            vertical-align: bottom;
            padding: {{ $isCompact ? '1px 0 0 2px' : '2px 0 0 2px' }};
            white-space: nowrap;
        }
        .date-val {
            font-size: {{ $isCompact ? '9pt' : '10pt' }};
            font-weight: bold;
            text-align: right;
            vertical-align: bottom;
            padding: {{ $isCompact ? '1px 4px 0 0' : '2px 4px 0 0' }};
            white-space: nowrap;
        }

        /* 3. NOMOR FAKTUR / PO & KEPADA YTH */
        .faktur-po-label {
            font-family: Arial, Helvetica, sans-serif;
            font-weight: bold;
            font-size: {{ $isCompact ? '8pt' : '8.8pt' }};
            white-space: nowrap;
            vertical-align: middle;
            padding: {{ $isCompact ? '1px 4px' : '2px 4px' }};
        }
        .faktur-po-box {
            border: 1.5px solid #000;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            font-size: {{ $isCompact ? '8pt' : '8.8pt' }};
            padding: {{ $isCompact ? '1px 4px' : '2px 4px' }};
        }
        .cust-box-top {
            border-top: 1.5px solid #000;
            border-left: 1.5px solid #000;
            border-right: 1.5px solid #000;
            font-weight: bold;
            font-size: {{ $isCompact ? '7.8pt' : '8.8pt' }};
            padding: {{ $isCompact ? '1px 5px 0 5px' : '2px 5px 1px 5px' }};
        }
        .cust-box-name {
            border-left: 1.5px solid #000;
            border-right: 1.5px solid #000;
            font-weight: bold;
            color: #0000cc;
            font-size: {{ $isCompact ? '8.2pt' : '9.2pt' }};
            padding: {{ $isCompact ? '0 5px' : '1px 5px' }};
            text-transform: uppercase;
        }
        .cust-box-city {
            border-left: 1.5px solid #000;
            border-right: 1.5px solid #000;
            font-size: {{ $isCompact ? '7.8pt' : '8.8pt' }};
            padding: {{ $isCompact ? '0 5px 1px 5px' : '1px 5px 2px 5px' }};
            text-transform: uppercase;
        }
        .sopir-box-lbl {
            border: 1.5px solid #000;
            font-weight: bold;
            font-size: {{ $isCompact ? '7.8pt' : '8.8pt' }};
            padding: {{ $isCompact ? '1px 5px' : '2px 5px' }};
            text-transform: uppercase;
        }
        .sopir-box-val {
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
            border-right: 1.5px solid #000;
            font-weight: bold;
            font-size: {{ $isCompact ? '7.8pt' : '8.8pt' }};
            text-align: center;
            padding: {{ $isCompact ? '1px 5px' : '2px 5px' }};
            text-transform: uppercase;
        }

        /* 4. TABEL BARANG */
        .tbl-header-cell {
            background-color: #e0ffff;
            border: 1px solid #000;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            font-size: {{ $isCompact ? '8pt' : '8.5pt' }};
            padding: {{ $isCompact ? '2px 2px' : '2.5px 3px' }};
        }
        .tbl-data-cell {
            border: 1px solid #000;
            padding: {{ $isCompact ? '1.5px 4px' : '2px 5px' }};
            font-size: {{ $isCompact ? '8pt' : '8.5pt' }};
            vertical-align: middle;
            height: {{ $isCompact ? '15px' : '18px' }};
        }
        .tbl-data-center {
            text-align: center;
        }
        .tbl-data-right {
            text-align: right;
        }
        .tbl-qty-total {
            border: 1px solid #000;
            font-weight: bold;
            text-align: center;
            font-size: {{ $isCompact ? '8.2pt' : '8.8pt' }};
            padding: {{ $isCompact ? '1.5px 3px' : '2px 4px' }};
            height: {{ $isCompact ? '15px' : '18px' }};
        }

        /* 5. SISTEM PEMBAYARAN & SUMMARY */
        .pay-header {
            border: 1px solid #000;
            font-weight: bold;
            text-align: center;
            font-size: {{ $isCompact ? '7.8pt' : '8.5pt' }};
            padding: {{ $isCompact ? '1px 4px' : '2px 4px' }};
        }
        .pay-label {
            border: 1px solid #000;
            font-weight: bold;
            font-size: {{ $isCompact ? '7.8pt' : '8.5pt' }};
            padding: {{ $isCompact ? '1px 4px' : '2px 4px' }};
        }
        .pay-blank {
            border: 1px solid #000;
            padding: {{ $isCompact ? '1px 4px' : '2px 4px' }};
        }
        .sum-label {
            border: 1px solid #000;
            font-weight: bold;
            font-size: {{ $isCompact ? '7.8pt' : '8.8pt' }};
            padding: {{ $isCompact ? '1px 4px' : '2px 5px' }};
        }
        .sum-val {
            border: 1px solid #000;
            font-weight: bold;
            font-size: {{ $isCompact ? '7.8pt' : '8.8pt' }};
            padding: {{ $isCompact ? '1px 4px' : '2px 5px' }};
            text-align: right;
        }

        /* 6. NB & TANDA TANGAN */
        .nb-box {
            border: 1px solid #000;
            padding: {{ $isCompact ? '3px 6px' : '5px 8px' }};
        }
        .nb-title {
            font-weight: bold;
            text-decoration: underline;
            font-size: {{ $isCompact ? '7.4pt' : '8.2pt' }};
            white-space: nowrap;
            vertical-align: middle;
            padding-right: 10px;
        }
        .nb-text {
            font-weight: bold;
            font-style: italic;
            font-size: {{ $isCompact ? '7.4pt' : '8.2pt' }};
            line-height: {{ $isCompact ? '1.25' : '1.4' }};
            vertical-align: middle;
        }
        .sig-title {
            font-size: {{ $isCompact ? '8pt' : '8.8pt' }};
            text-align: center;
            vertical-align: bottom;
            padding-bottom: 1px;
        }
        .sig-line {
            font-size: {{ $isCompact ? '8pt' : '8.8pt' }};
            text-align: center;
            vertical-align: bottom;
            padding-bottom: 2px;
        }
    </style>
</head>
<body>

@foreach($pages as $pageIdx => $pageItems)
    @php
        $pageNo = $pageIdx + 1;
        $isLastPage = ($pageNo === $totalPages);
        $pageValues = $pageItems->values();
        $minRowsOnPage = ($totalPages === 1) ? 3 : $pageValues->count();
        $rowsToRender = max($minRowsOnPage, $pageValues->count());
    @endphp
<div class="{{ !$isLastPage ? 'page-break' : '' }}">
<table class="master-grid">
    <colgroup>
        <col style="width: 7.0%;">
        <col style="width: 25.5%;">
        <col style="width: 10.0%;">
        <col style="width: 8.0%;">
        <col style="width: 10.0%;">
        <col style="width: 9.5%;">
        <col style="width: 14.0%;">
        <col style="width: 16.0%;">
    </colgroup>

    <tr style="height: 0; line-height: 0;">
        <th style="width: 7.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 25.5%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 10.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 8.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 10.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 9.5%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 14.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
        <th style="width: 16.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
    </tr>

    {{-- 1. KOP SURAT --}}
    <tr>
        <td class="kop-logo-td">
            @if(!empty($logoBase64))
                <img src="{{ $logoBase64 }}" style="max-height: {{ $isCompact ? '36px' : '44px' }}; width: auto;" alt="Logo PT Mirasa">
            @elseif(file_exists(public_path('images/logo.png')))
                <img src="{{ public_path('images/logo.png') }}" style="max-height: {{ $isCompact ? '36px' : '44px' }}; width: auto;" alt="Logo PT Mirasa">
            @endif
        </td>
        <td colspan="5" class="kop-info-td">
            <div class="kop-company">PT. MIRASA FOOD INDUSTRY</div>
            <div class="kop-sub">JL. Munggur No. 2, Ambartawang, Mungkid, Magelang.</div>
            <div class="kop-sub">Telp. 0293-3280554, 3280556 Fax. 0293-782614</div>
        </td>
        <td colspan="2" class="kop-meta-td">
            <table style="width: 100%; border-collapse: collapse; font-size: {{ $isCompact ? '6.8pt' : '7.2pt' }};">
                <tr>
                    <td style="width: 46.7%; padding: 0.5px 0 0.5px 6px;">No. Doc</td>
                    <td style="padding: 0.5px 4px 0.5px 0;">: MFI/QMS/F.8.2.0.3</td>
                </tr>
                <tr>
                    <td style="padding: 0.5px 0 0.5px 6px;">No. Rev</td>
                    <td style="padding: 0.5px 4px 0.5px 0;">: 0</td>
                </tr>
                <tr>
                    <td style="padding: 0.5px 0 0.5px 6px;">Tgl. Terbit</td>
                    <td style="padding: 0.5px 4px 0.5px 0;">: 01-07-2022</td>
                </tr>
                <tr>
                    <td style="padding: 0.5px 0 0.5px 6px;">Halaman</td>
                    <td style="padding: 0.5px 4px 0.5px 0;">: {{ $totalPages > 1 ? "{$pageNo} / {$totalPages}" : '1' }}</td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- 2. BARIS TANGGAL (KOLOM KIRI KOSONG, TANPA JUDUL FAKTUR PENJUALAN) --}}
    <tr>
        <td colspan="6" style="border: none; height: {{ $isCompact ? '13px' : '22px' }};">&nbsp;</td>
        <td class="date-magelang">Magelang,</td>
        <td class="date-val">{{ $tanggalFormat }}</td>
    </tr>

    <tr style="height: {{ $isCompact ? '3px' : '8px' }}; line-height: {{ $isCompact ? '3px' : '8px' }};"><td colspan="8" style="border: none; font-size: 1pt; padding: 0;">&nbsp;</td></tr>

    {{-- 3. METADATA: NOMOR FAKTUR / PO (KIRI) & KEPADA YTH / SOPIR (KANAN) --}}
    <tr>
        <td colspan="6" rowspan="4" style="border: none; vertical-align: middle; padding: 0;">
            <table style="width: 100%; border-collapse: collapse; table-layout: fixed;">
                <colgroup>
                    <col style="width: 10.0%;">
                    <col style="width: 36.43%;">
                    <col style="width: 40.0%;">
                    <col style="width: 13.57%;">
                </colgroup>
                <tr style="height: 0; line-height: 0;">
                    <th style="width: 10.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
                    <th style="width: 36.43%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
                    <th style="width: 40.0%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
                    <th style="width: 13.57%; height: 0; padding: 0; border: none; font-size: 0; line-height: 0;"></th>
                </tr>
                <tr>
                    <td style="border: none;">&nbsp;</td>
                    <td class="faktur-po-label">NOMOR FAKTUR</td>
                    <td class="faktur-po-box">{{ $fakturNo }}</td>
                    <td style="border: none;">&nbsp;</td>
                </tr>
                <tr>
                    <td style="border: none;">&nbsp;</td>
                    <td class="faktur-po-label">NOMOR PO</td>
                    <td class="faktur-po-box">{{ $poNo }}</td>
                    <td style="border: none;">&nbsp;</td>
                </tr>
            </table>
        </td>
        <td colspan="2" class="cust-box-top">Kepada Yth.</td>
    </tr>
    <tr>
        <td colspan="2" class="cust-box-name">{{ $customerNm }}</td>
    </tr>
    <tr>
        <td colspan="2" class="cust-box-city">{{ $kotaWilayah }}</td>
    </tr>
    <tr>
        <td class="sopir-box-lbl">SOPIR</td>
        <td class="sopir-box-val">{{ $sopir }}</td>
    </tr>

    <tr style="height: {{ $isCompact ? '5px' : '16px' }}; line-height: {{ $isCompact ? '5px' : '16px' }};"><td colspan="8" style="border: none; font-size: 1pt; padding: 0;">&nbsp;</td></tr>

    {{-- 4. HEADER TABEL BARANG --}}
    <tr>
        <th rowspan="2" class="tbl-header-cell">No.</th>
        <th rowspan="2" class="tbl-header-cell">NAMA BARANG</th>
        <th colspan="4" class="tbl-header-cell">BANYAKNYA</th>
        <th rowspan="2" class="tbl-header-cell">HARGA</th>
        <th rowspan="2" class="tbl-header-cell">JUMLAH<br>( Rp )</th>
    </tr>
    <tr>
        <th class="tbl-header-cell">IKAT</th>
        <th class="tbl-header-cell">PACK</th>
        <th class="tbl-header-cell">KARTON</th>
        <th class="tbl-header-cell">BALL</th>
    </tr>

    {{-- 5. BARIS ITEM BARANG --}}
    @for($i = 0; $i < $rowsToRender; $i++)
        @php
            $dtl = $pageValues->get($i);
            $hasItem = $dtl !== null;
            $ikat = 0;
            $pack = 0;
            $karton = 0;
            $ball = 0;
            $harga = 0;
            $subTotal = 0;
            $barangNm = '';
            $displayNo = '';

            if ($hasItem) {
                $globalRowIdx++;
                $displayNo = $globalRowIdx;
                $qty = (float) ($dtl->qty ?? ($dtl->kirim_qty ?? ($dtl->pesan_qty ?? 0)));
                $harga = (float) ($dtl->harga_satuan ?? 0);
                $subTotal = (float) ($dtl->subtotal_netto ?? ($dtl->subtotal_nominal ?? ($dtl->subtotal_tagihan ?? ($qty * $harga))));
                $satuan = strtoupper(trim($dtl->satuan ?? ($dtl->satuan_cd ?? 'KARTON')));
                $barangNm = strtoupper($dtl->barang?->barang_nm ?? ($dtl->barang_nm ?? '-'));

                if ($satuan === 'IKAT') {
                    $ikat = $qty;
                } elseif (in_array($satuan, ['PACK', 'PCK', 'BUNGKUS', 'BKS', 'PCS'], true)) {
                    $pack = $qty;
                } elseif (in_array($satuan, ['BALL', 'BAL'], true)) {
                    $ball = $qty;
                } else {
                    $karton = $qty;
                }

                $totalIkat += $ikat;
                $totalPack += $pack;
                $totalKarton += $karton;
                $totalBall += $ball;
            }
        @endphp
        <tr>
            <td class="tbl-data-cell tbl-data-center" style="font-weight: bold;">{{ $displayNo }}</td>
            <td class="tbl-data-cell" style="font-weight: bold;">{{ $barangNm }}</td>
            <td class="tbl-data-cell tbl-data-center" style="font-weight: bold;">{{ $ikat > 0 ? number_format($ikat, 0, ',', '.') : '' }}</td>
            <td class="tbl-data-cell tbl-data-center" style="font-weight: bold;">{{ $pack > 0 ? number_format($pack, 0, ',', '.') : '' }}</td>
            <td class="tbl-data-cell tbl-data-center" style="font-weight: bold;">{{ $karton > 0 ? number_format($karton, 0, ',', '.') : '' }}</td>
            <td class="tbl-data-cell tbl-data-center" style="font-weight: bold;">{{ $ball > 0 ? number_format($ball, 0, ',', '.') : '' }}</td>
            <td class="tbl-data-cell tbl-data-right" style="font-weight: bold;">{{ $hasItem ? number_format($harga, 0, ',', '.') : '' }}</td>
            <td class="tbl-data-cell" style="padding: {{ $isCompact ? '1px 4px' : '2px 5px' }};">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="border: none; padding: 0; font-weight: bold; font-size: {{ $isCompact ? '8pt' : '8.5pt' }}; text-align: left; width: 22%;">Rp</td>
                        <td style="border: none; padding: 0; font-weight: bold; font-size: {{ $isCompact ? '8pt' : '8.5pt' }}; text-align: right; width: 78%;">{{ $hasItem && $subTotal > 0 ? number_format($subTotal, 0, ',', '.') : '-' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    @endfor

    @if(!$isLastPage)
        <tr>
            <td colspan="8" style="border: none; text-align: right; font-style: italic; font-size: 7.5pt; color: #334155; padding: 6px 2px 0 0;">
                Bersambung ke halaman {{ $pageNo + 1 }} / {{ $totalPages }}...
            </td>
        </tr>
    @else
        {{-- 6. BARIS TOTAL KUANTITAS (TANPA TEKS "TOTAL" SESUAI EXCEL PM.B) --}}
        <tr>
            <td class="tbl-qty-total">&nbsp;</td>
            <td class="tbl-qty-total">&nbsp;</td>
            <td class="tbl-qty-total">{{ $totalIkat > 0 ? number_format($totalIkat, 0, ',', '.') : '' }}</td>
            <td class="tbl-qty-total">{{ $totalPack > 0 ? number_format($totalPack, 0, ',', '.') : '' }}</td>
            <td class="tbl-qty-total">{{ $totalKarton > 0 ? number_format($totalKarton, 0, ',', '.') : '' }}</td>
            <td class="tbl-qty-total">{{ $totalBall > 0 ? number_format($totalBall, 0, ',', '.') : '' }}</td>
            <td class="tbl-qty-total">&nbsp;</td>
            <td class="tbl-qty-total">&nbsp;</td>
        </tr>

        {{-- 7. BARIS PEMBATAS KOSONG DI KIRI + KOTAK KOSONG DI KANAN (SEBELUM DISCOUNT/BONUS) --}}
        <tr>
            <td colspan="6" style="border: none; height: {{ $isCompact ? '9px' : '18px' }};">&nbsp;</td>
            <td colspan="2" style="border: 1px solid #000; height: {{ $isCompact ? '9px' : '18px' }};">&nbsp;</td>
        </tr>

        {{-- 8. SISTEM PEMBAYARAN & DISCOUNT/BONUS + JUMLAH DIBAYAR --}}
        <tr>
            <td colspan="3" class="pay-header">Sistem pembayaran</td>
            <td colspan="3" style="border: none;">&nbsp;</td>
            <td class="sum-label">Discount/ bonus</td>
            <td class="sum-val">{{ $diskon > 0 ? number_format($diskon, 0, ',', '.') : '0' }}</td>
        </tr>
        <tr>
            <td class="pay-label">Tunai</td>
            <td colspan="2" class="pay-blank">&nbsp;</td>
            <td colspan="3" style="border: none;">&nbsp;</td>
            <td class="sum-label">Jumlah dibayar</td>
            <td class="sum-val" style="padding: {{ $isCompact ? '1.5px 4px' : '2px 5px' }};">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="border: none; padding: 0; font-weight: bold; font-size: {{ $isCompact ? '8pt' : '8.8pt' }}; text-align: left; width: 22%;">Rp</td>
                        <td style="border: none; padding: 0; font-weight: bold; font-size: {{ $isCompact ? '8pt' : '8.8pt' }}; text-align: right; width: 78%;">{{ number_format($grandTotal, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="pay-label">Cek/ BG</td>
            <td colspan="2" class="pay-blank">&nbsp;</td>
            <td colspan="3" style="border: none;">&nbsp;</td>
            <td colspan="2" class="sig-title">Bag. Keuangan</td>
        </tr>

        {{-- 9. KOTAK NB (REKENING BCA) & TANDA TANGAN BAG. KEUANGAN --}}
        <tr style="height: {{ $isCompact ? '5px' : '12px' }}; line-height: {{ $isCompact ? '5px' : '12px' }};"><td colspan="8" style="border: none; font-size: 1pt; padding: 0;">&nbsp;</td></tr>
        <tr>
            <td colspan="4" style="border: none; vertical-align: middle; padding: 0;">
                <table style="width: 97%; border-collapse: collapse;">
                    <tr>
                        <td class="nb-box">
                            <table style="width: 100%; border-collapse: collapse;">
                                <tr>
                                    <td class="nb-title" style="width: 12%;">NB:</td>
                                    <td class="nb-text" style="width: 88%;">
                                        Untuk pembayaran via <span style="text-decoration: underline;">Transfer / BG</span> mohon ke rekening<br>
                                        an. Habieb Soleh Yoenanto 1040645124 BCA
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
            <td colspan="2" style="border: none;">&nbsp;</td>
            <td colspan="2" class="sig-line">( &nbsp;........................&nbsp; )</td>
        </tr>
    @endif
</table>
</div>
@endforeach

</body>
</html>
@endif

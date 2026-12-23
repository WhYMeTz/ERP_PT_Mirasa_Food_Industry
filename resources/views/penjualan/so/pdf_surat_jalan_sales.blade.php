<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    @php
        $order = $order ?? null;
        $pengeluaran = $pengeluaran ?? null;
        $cust = $customer ?? ($order?->customer ?? null);

        $rawItems = ($pengeluaran && $pengeluaran->details && $pengeluaran->details->isNotEmpty())
            ? $pengeluaran->details
            : ($order?->details ?? collect());

        $mergedItems = [];
        foreach ($rawItems as $rawDtl) {
            $gKey = (string) ($rawDtl->barang_id ?? ($rawDtl->barang_nm ?? spl_object_id($rawDtl)));
            $q = (float) ($rawDtl->kirim_qty ?? ($rawDtl->qty ?? ($rawDtl->pesan_qty ?? 0)));
            if (isset($mergedItems[$gKey])) {
                $mergedItems[$gKey]->kirim_qty = (float) ($mergedItems[$gKey]->kirim_qty ?? 0) + $q;
            } else {
                $clone = clone $rawDtl;
                $clone->kirim_qty = $q;
                $mergedItems[$gKey] = $clone;
            }
        }
        $items = collect(array_values($mergedItems));

        $fakturNo = preg_replace('/-\d+$/', '', (string) ($order?->faktur_no ?: '-'));
        $poNo = trim((string) ($order?->customer_po_no ?: ($order?->so_no ?: '-')));
        if ($poNo === '') {
            $poNo = '-';
        }

        $dateObj = $pengeluaran?->pengeluaran_tgl
            ? \Carbon\Carbon::parse($pengeluaran->pengeluaran_tgl)
            : ($order?->tgl_kirim_aktual
                ? \Carbon\Carbon::parse($order->tgl_kirim_aktual)
                : ($order?->tgl_kirim_estimasi
                    ? \Carbon\Carbon::parse($order->tgl_kirim_estimasi)
                    : ($order?->so_tgl ? \Carbon\Carbon::parse($order->so_tgl) : now())));
        $tanggalFormat = $dateObj->format('j-M-Y');

        $customerNm = trim((string) ($cust?->customer_nm ?: '-'));
        $salesman = strtoupper(trim(preg_replace('/\s*\([^)]*\)\s*$/', '', $customerNm)) ?: $customerNm);
        $rute = strtoupper(trim((string) ($cust?->wilayah ?: ($cust?->kota ?: '-'))));
        $sopir = strtoupper(trim((string) (($pengeluaran?->supir_nm ?? null) ?: ($order?->supir_nm ?? ''))));
        $nopol = strtoupper(trim((string) (($pengeluaran?->nopol_kendaraan ?? null) ?: ($order?->nopol_kendaraan ?? ''))));

        $totalJumlah = 0;
        $totalBks = 0;
        $minRows = 6;
        $totalRows = max($minRows, $items->count());
    @endphp
    <title>SURAT JALAN SALES - {{ $fakturNo }}</title>
    <style>
        @page {
            size: 9.5in 5.5in;
            margin: 3mm 7mm 2.5mm 7mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.5pt;
            color: #000000;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }

        /* 1. KOP & KANAN ATAS (grid terkunci ke 8% | 31% | 12% | 13% | 36%) */
        .top-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 4px;
        }
        .kop-logo-box {
            border: 1px solid #dc2626;
            text-align: center;
            vertical-align: middle;
            padding: 2px;
        }
        .kop-company {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 11.5pt;
            font-weight: bold;
            font-style: italic;
            letter-spacing: 0.2px;
            margin-bottom: 2px;
        }
        .kop-addr {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 7.2pt;
            font-weight: bold;
            line-height: 1.35;
        }
        .date-line {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 9.5pt;
            margin-bottom: 2px;
        }
        .sales-box-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .sales-box-table td {
            border: 1px solid #000;
            padding: 2px 5px;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.8pt;
        }

        /* 2. JUDUL SURAT JALAN */
        .title-sj {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 13.5pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.8px;
            text-align: center;
            margin: 0;
        }

        /* 3. KOTAK NO FAKTUR & NOMOR PO (tepi kiri = 39%, tepi kanan = 64%) */
        .doc-ref-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 2px;
            margin-bottom: 4px;
        }
        .doc-ref-box td {
            border: 1px solid #000;
            padding: 2px 5px;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.5pt;
            font-weight: bold;
        }

        /* 4. BARIS PENGANTAR */
        .intro-line {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.6pt;
            margin-bottom: 2px;
        }

        /* 5. TABEL BARANG (grid utama: 8% | 31% | 12% | 13% | 36%) */
        .item-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid #000;
        }
        .item-table thead th {
            border: 1px solid #000;
            background-color: #ffffff;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-weight: bold;
            font-size: 8.5pt;
            text-align: center;
            vertical-align: middle;
            padding: 2px 3px;
        }
        .item-table tbody tr.item-row td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-top: none;
            border-bottom: none;
            padding: 1px 6px;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.2pt;
            height: 14px;
            vertical-align: middle;
        }
        .item-table tbody tr.last-item-row td {
            border-bottom: 1.5px solid #000;
        }
        .total-row td {
            border: 2px solid #000;
            padding: 2px 6px;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.8pt;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        /* 6. TANDA TANGAN */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 8px;
        }
        .sig-table td {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.8pt;
            text-align: center;
            vertical-align: top;
        }
    </style>
</head>
<body>

{{-- 1. KOP SURAT & INFO SALESMAN --}}
<table class="top-table">
    <colgroup>
        <col style="width: 8%;">
        <col style="width: 56%;">
        <col style="width: 36%;">
    </colgroup>
    <tr>
        <td style="width: 8%; vertical-align: top; padding: 0;">
            <div class="kop-logo-box">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" style="max-height: 44px; width: auto;" alt="Logo PT Mirasa">
                @elseif(file_exists(public_path('images/logo.png')))
                    <img src="{{ public_path('images/logo.png') }}" style="max-height: 44px; width: auto;" alt="Logo PT Mirasa">
                @endif
            </div>
        </td>
        <td style="width: 56%; vertical-align: top; padding: 2px 6px 0 8px;">
            <div class="kop-company">PT. MIRASA FOOD INDUSTRY</div>
            <div class="kop-addr">
                Jl.Munggur No.2 Kalangan Ambartawang Mungkid Magelang<br>
                Telp. 0293-3280554, 3280556 Fax. 0293-782614
            </div>
        </td>
        <td style="width: 36%; vertical-align: top; padding: 0;">
            <div class="date-line">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 36%; padding: 0; text-align: left;">Magelang,</td>
                        <td style="width: 64%; padding: 0; text-align: center; font-weight: bold;">{{ $tanggalFormat }}</td>
                    </tr>
                </table>
            </div>
            <table class="sales-box-table">
                <colgroup>
                    <col style="width: 36%;">
                    <col style="width: 64%;">
                </colgroup>
                <tr>
                    <td style="width: 36%;">RUTE</td>
                    <td style="width: 64%; text-align: center;">{{ $rute }}</td>
                </tr>
                <tr>
                    <td style="width: 36%;">SALESMAN</td>
                    <td style="width: 64%; text-align: center;">{{ $salesman }}</td>
                </tr>
                <tr>
                    <td style="width: 36%;">SOPIR</td>
                    <td style="width: 64%; text-align: center;">{{ $sopir ?: '-' }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- 2. JUDUL SURAT JALAN --}}
<table style="width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: -16px; margin-bottom: 6px;">
    <colgroup>
        <col style="width: 8%;">
        <col style="width: 48%;">
        <col style="width: 44%;">
    </colgroup>
    <tr>
        <td style="padding: 0;">&nbsp;</td>
        <td style="text-align: center; padding: 0;">
            <div class="title-sj">SURAT JALAN</div>
        </td>
        <td style="padding: 0;">&nbsp;</td>
    </tr>
</table>

{{-- 3. KOTAK NO FAKTUR & NOMOR PO (sejajar lurus: kiri=39% [NAMA BARANG|KETERANGAN], kanan=64% [BKS|blank]) --}}
<table class="doc-ref-grid">
    <colgroup>
        <col style="width: 39%;">
        <col style="width: 25%;">
        <col style="width: 36%;">
    </colgroup>
    <tr>
        <td style="width: 39%; padding: 0;">&nbsp;</td>
        <td style="width: 25%; padding: 0;">
            <table class="doc-ref-box" style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 45%; border-right: none; padding-right: 0; white-space: nowrap;">NO FAKTUR</td>
                    <td style="width: 7%; border-left: none; border-right: none; padding: 2px 1px; text-align: center;">:</td>
                    <td style="width: 48%; border-left: none; padding-left: 2px; white-space: nowrap;">{{ $fakturNo }}</td>
                </tr>
            </table>
            <table class="doc-ref-box" style="width: 100%; border-collapse: collapse; margin-top: 2px;">
                <tr>
                    <td style="width: 45%; border-right: none; padding-right: 0; white-space: nowrap;">NOMOR PO</td>
                    <td style="width: 7%; border-left: none; border-right: none; padding: 2px 1px; text-align: center;">:</td>
                    <td style="width: 48%; border-left: none; padding-left: 2px; white-space: nowrap;">{{ $poNo }}</td>
                </tr>
            </table>
        </td>
        <td style="width: 36%; padding: 0;">&nbsp;</td>
    </tr>
</table>

{{-- 4. BARIS PENGANTAR ("Kami kirim barang sbb:" mulai sejajar garis JUMLAH|BKS = 51%) --}}
<table class="intro-line">
    <colgroup>
        <col style="width: 51%;">
        <col style="width: 49%;">
    </colgroup>
    <tr>
        <td style="width: 51%; text-align: left; padding: 0;">
            Dengan Kendaraan Box Nomor Polisi{{ $nopol ? ' : ' . $nopol : '' }}
        </td>
        <td style="width: 49%; text-align: left; padding: 0;">
            Kami kirim barang sbb:
        </td>
    </tr>
</table>

{{-- 5. TABEL RINCIAN BARANG (grid: 8% | 31% | 12% | 13% | 36%) --}}
<table class="item-table">
    <colgroup>
        <col style="width: 8%;">
        <col style="width: 31%;">
        <col style="width: 12%;">
        <col style="width: 13%;">
        <col style="width: 36%;">
    </colgroup>
    <thead>
        <tr>
            <th rowspan="2" style="width: 8%;">No.</th>
            <th rowspan="2" style="width: 31%;">NAMA BARANG</th>
            <th colspan="3" style="width: 61%; border-bottom: none;">KETERANGAN</th>
        </tr>
        <tr>
            <th style="width: 12%; border-top: 1px solid #000;">JUMLAH</th>
            <th style="width: 13%; border-top: 1px solid #000;">BKS</th>
            <th style="width: 36%; border-top: none;">&nbsp;</th>
        </tr>
    </thead>
    <tbody>
        @for($i = 0; $i < $totalRows; $i++)
            @php
                $dtl = $items->get($i);
                $hasItem = $dtl !== null;
                $isLast = ($i === $totalRows - 1);
                $barangNm = '';
                $jumlahFmt = '';
                $bksFmt = '';

                if ($hasItem) {
                    $qty = (float) ($dtl->kirim_qty ?? ($dtl->qty ?? ($dtl->pesan_qty ?? 0)));
                    $satuan = strtoupper(trim((string) ($dtl->satuan ?? ($dtl->satuan_cd ?? 'CTN'))));
                    $konversi = (float) ($dtl->barang?->konversi_qty ?? 0);
                    $multiplier = ($konversi > 1) ? $konversi : 10;

                    if (in_array($satuan, ['BUNGKUS', 'PCS', 'PCK', 'PACK', 'BKS'], true)) {
                        $bks = $qty;
                        $karton = $multiplier > 0 ? ($qty / $multiplier) : $qty;
                    } else {
                        $karton = $qty;
                        $bks = $qty * $multiplier;
                    }

                    $totalJumlah += $karton;
                    $totalBks += $bks;

                    $barangNm = $dtl->barang?->barang_nm ?? ($dtl->barang_nm ?? '-');
                    $jumlahFmt = $karton > 0 ? number_format($karton, 0, ',', '.') : '';
                    $bksFmt = $bks > 0 ? number_format($bks, 0, ',', '.') : '';
                }
            @endphp
            <tr class="item-row {{ $isLast ? 'last-item-row' : '' }}">
                <td style="width: 8%; text-align: center;">{{ $i + 1 }}</td>
                <td style="width: 31%;">{{ $barangNm }}</td>
                <td style="width: 12%; text-align: center; font-weight: bold;">{{ $jumlahFmt }}</td>
                <td style="width: 13%; text-align: center; font-weight: bold;">{{ $bksFmt }}</td>
                <td style="width: 36%;">&nbsp;</td>
            </tr>
        @endfor
        <tr class="total-row">
            <td style="width: 8%; border-right: 2px solid #000;">&nbsp;</td>
            <td colspan="2" style="width: 43%; border-left: 2px solid #000;">TOTAL</td>
            <td style="width: 13%;">{{ $totalBks > 0 ? number_format($totalBks, 0, ',', '.') : '' }}</td>
            <td style="width: 36%;">&nbsp;</td>
        </tr>
    </tbody>
</table>

{{-- 6. TANDA TANGAN (Sales/Sopir sejajar tengah NAMA BARANG, Bag. Gudang di kanan) --}}
<table class="sig-table">
    <colgroup>
        <col style="width: 8%;">
        <col style="width: 31%;">
        <col style="width: 35%;">
        <col style="width: 26%;">
    </colgroup>
    <tr>
        <td style="width: 8%;">&nbsp;</td>
        <td style="width: 31%; font-weight: bold;">
            Sales/Sopir<br><br><br>
            ( &nbsp;...............&nbsp; )
        </td>
        <td style="width: 35%;">&nbsp;</td>
        <td style="width: 26%; font-weight: bold;">
            Bag. Gudang<br><br><br>
            ( &nbsp;...............&nbsp; )
        </td>
    </tr>
</table>

</body>
</html>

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

        $minRows = 10;
        $totalRows = max($minRows, $items->count());
    @endphp
    <title>SURAT JALAN SALES PPN - {{ $salesman }}</title>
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
            line-height: 1.2;
            margin: 0;
            padding: 0;
        }

        /* 1. KOP SURAT (grid terkunci: 8% | 55.5% | 36.5%) */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid #000;
            margin-bottom: 6px;
        }
        .kop-logo-td {
            border-right: 1px solid #000;
            text-align: center;
            vertical-align: middle;
            padding: 2px;
        }
        .kop-info-td {
            border-right: 1px solid #000;
            vertical-align: middle;
            padding: 3px 6px;
        }
        .kop-company {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 11.5pt;
            font-weight: bold;
            font-style: italic;
            letter-spacing: 0.2px;
            margin-bottom: 1.5px;
        }
        .kop-addr {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 7.2pt;
            font-weight: bold;
            line-height: 1.3;
        }
        .kop-meta-td {
            vertical-align: middle;
            padding: 2px 5px;
        }
        .kop-meta-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-meta-inner td {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7pt;
            padding: 0.5px 1px;
            vertical-align: top;
        }

        /* 2. HEADER (SURAT JALAN KIRI | MAGELANG + RUTE/SALESMAN/SOPIR KANAN) */
        .header-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 4px;
        }
        .title-sj {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 14.5pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.8px;
            text-align: center;
            margin: 0;
        }
        .date-line {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 9.5pt;
            margin-bottom: 3px;
        }
        .sales-box-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .sales-box-table td {
            border: 1px solid #000;
            padding: 1.8px 5px;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.6pt;
        }

        /* 3. BARIS PENGANTAR */
        .intro-line {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.5pt;
            margin-bottom: 2px;
        }

        /* 4. TABEL BARANG (6 kolom terkunci: 8% | 24.5% | 11% | 10% | 10% | 36.5%) */
        .item-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid #000;
        }
        .item-table thead th {
            border: 1px solid #000;
            background-color: #e0ffff;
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
            padding: 0.5px 5px;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8pt;
            height: 12.5px;
            vertical-align: middle;
        }
        .item-table tbody tr.last-item-row td {
            border-bottom: 1.5px solid #000;
        }

        /* 5. TANDA TANGAN (3 kolom: Sales/Sopir | Salesman | Bag. Gudang) */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 12px;
        }
        .sig-table td {
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif;
            font-size: 8.8pt;
            font-weight: bold;
            text-align: center;
            vertical-align: top;
        }
    </style>
</head>
<body>

{{-- 1. KOP SURAT --}}
<table class="kop-table">
    <colgroup>
        <col style="width: 8%;">
        <col style="width: 55.5%;">
        <col style="width: 36.5%;">
    </colgroup>
    <tr>
        <td class="kop-logo-td" style="width: 8%;">
            @if(!empty($logoBase64))
                <img src="{{ $logoBase64 }}" style="max-height: 40px; width: auto;" alt="Logo PT Mirasa">
            @elseif(file_exists(public_path('images/logo.png')))
                <img src="{{ public_path('images/logo.png') }}" style="max-height: 40px; width: auto;" alt="Logo PT Mirasa">
            @endif
        </td>
        <td class="kop-info-td" style="width: 55.5%;">
            <div class="kop-company">PT. MIRASA FOOD INDUSTRY</div>
            <div class="kop-addr">
                Jl.Munggur No.2 Kalangan Ambartawang Mungkid Magelang<br>
                Telp. 0293-3280554, 3280556 Fax. 0293-782614
            </div>
        </td>
        <td class="kop-meta-td" style="width: 36.5%;">
            <table class="kop-meta-inner">
                <tr>
                    <td style="width: 40%;">No. Doc</td>
                    <td style="width: 60%;">: MFI/QMS/F.8.2.0.2</td>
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

{{-- 2. JUDUL SURAT JALAN & INFO RUTE / SALESMAN / SOPIR --}}
<table class="header-grid">
    <colgroup>
        <col style="width: 43.5%;">
        <col style="width: 20%;">
        <col style="width: 36.5%;">
    </colgroup>
    <tr>
        <td style="width: 43.5%; vertical-align: middle; text-align: center; padding: 8px 0 0 0;">
            <div class="title-sj">SURAT JALAN</div>
        </td>
        <td style="width: 20%;">&nbsp;</td>
        <td style="width: 36.5%; vertical-align: top; padding: 0;">
            <div class="date-line">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 40%; padding: 0; text-align: left;">Magelang,</td>
                        <td style="width: 60%; padding: 0; text-align: center; font-weight: bold;">{{ $tanggalFormat }}</td>
                    </tr>
                </table>
            </div>
            <table class="sales-box-table">
                <colgroup>
                    <col style="width: 40%;">
                    <col style="width: 60%;">
                </colgroup>
                <tr>
                    <td style="width: 40%;">RUTE</td>
                    <td style="width: 60%; text-align: center;">{{ $rute }}</td>
                </tr>
                <tr>
                    <td style="width: 40%;">SALESMAN</td>
                    <td style="width: 60%; text-align: center;">{{ $salesman }}</td>
                </tr>
                <tr>
                    <td style="width: 40%;">SOPIR</td>
                    <td style="width: 60%; text-align: center;">{{ $sopir ?: '-' }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- 3. BARIS PENGANTAR ("kami kirim barang sbb.:" sejajar garis JUMLAH | BKS = 53.5%) --}}
<table class="intro-line">
    <colgroup>
        <col style="width: 53.5%;">
        <col style="width: 46.5%;">
    </colgroup>
    <tr>
        <td style="width: 53.5%; text-align: left; padding: 0;">
            Dengan Kendaraan Mobil Box Nomor Polisi{{ $nopol ? ' : ' . $nopol : '' }}
        </td>
        <td style="width: 46.5%; text-align: left; padding: 0;">
            kami kirim barang sbb.:
        </td>
    </tr>
</table>

{{-- 4. TABEL BARANG (6 kolom: 8% | 24.5% | 11% | 10% | 10% | 36.5%) --}}
<table class="item-table">
    <colgroup>
        <col style="width: 8%;">
        <col style="width: 24.5%;">
        <col style="width: 11%;">
        <col style="width: 10%;">
        <col style="width: 10%;">
        <col style="width: 36.5%;">
    </colgroup>
    <thead>
        <tr>
            <th rowspan="2" style="width: 8%;">No.</th>
            <th rowspan="2" style="width: 24.5%;">NAMA BARANG</th>
            <th colspan="3" style="width: 31%;">BANYAK</th>
            <th rowspan="2" style="width: 36.5%;">KETERANGAN</th>
        </tr>
        <tr>
            <th colspan="2" style="width: 21%;">JUMLAH</th>
            <th style="width: 10%;">BKS</th>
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
                $ketTxt = '';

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

                    $barangNm = $dtl->barang?->barang_nm ?? ($dtl->barang_nm ?? '-');
                    $jumlahFmt = $karton > 0 ? number_format($karton, 0, ',', '.') : '';
                    $bksFmt = $bks > 0 ? number_format($bks, 0, ',', '.') : '';
                    $ketTxt = trim((string) ($dtl->catatan_txt ?? ''));
                }
            @endphp
            <tr class="item-row {{ $isLast ? 'last-item-row' : '' }}">
                <td style="width: 8%; text-align: center;">{{ $i + 1 }}</td>
                <td style="width: 24.5%;">{{ $barangNm }}</td>
                <td style="width: 11%; text-align: center; font-weight: bold;">{{ $jumlahFmt }}</td>
                <td style="width: 10%; text-align: center;">&nbsp;</td>
                <td style="width: 10%; text-align: center; font-weight: bold;">{{ $bksFmt }}</td>
                <td style="width: 36.5%;">{{ $ketTxt }}</td>
            </tr>
        @endfor
    </tbody>
</table>

{{-- 5. TANDA TANGAN (3 kolom: Sales/Sopir | Salesman digeser sedikit ke kanan | Bag. Gudang) --}}
<table class="sig-table">
    <colgroup>
        <col style="width: 8%;">
        <col style="width: 24.5%;">
        <col style="width: 5.5%;">
        <col style="width: 21%;">
        <col style="width: 16%;">
        <col style="width: 25%;">
    </colgroup>
    <tr>
        <td style="width: 8%;">&nbsp;</td>
        <td style="width: 24.5%;">
            Sales/Sopir<br><br><br>
            ( &nbsp;.............&nbsp; )
        </td>
        <td style="width: 5.5%;">&nbsp;</td>
        <td style="width: 21%;">
            Salesman<br><br><br>
            ( &nbsp;.............&nbsp; )
        </td>
        <td style="width: 16%;">&nbsp;</td>
        <td style="width: 25%;">
            Bag. Gudang<br><br><br>
            ( &nbsp;.............&nbsp; )
        </td>
    </tr>
</table>

</body>
</html>

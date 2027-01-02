<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Stock (MFI/QMS/F 8.1.0.6) - PT Mirasa Food Industry</title>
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
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        /* Kop Formulir Resmi QMS */
        .qms-header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            table-layout: fixed;
        }
        .qms-header td {
            border: 1px solid #0f172a;
            vertical-align: middle;
            padding: 4px 6px;
        }
        .qms-logo-cell {
            width: 18%;
            text-align: center;
        }
        .qms-logo-img {
            height: 36px;
            width: auto;
            display: block;
            margin: 0 auto 2px auto;
        }
        .qms-slogan {
            font-size: 6pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #0f172a;
        }
        .qms-title-cell {
            width: 54%;
            text-align: center;
            padding: 0 !important;
        }
        .qms-title-table {
            width: 100%;
            border-collapse: collapse;
        }
        .qms-title-table td {
            border: none;
            border-bottom: 1px solid #0f172a;
            text-align: center;
            padding: 3px 6px;
        }
        .qms-title-table tr:last-child td {
            border-bottom: none;
        }
        .qms-company {
            font-size: 10pt;
            font-weight: bold;
            letter-spacing: 0.4px;
        }
        .qms-form-label {
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .qms-doc-name {
            font-size: 10.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .qms-meta-cell {
            width: 28%;
            padding: 0 !important;
        }
        .qms-meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
        }
        .qms-meta-table td {
            border: none;
            border-bottom: 1px solid #0f172a;
            padding: 2px 6px;
        }
        .qms-meta-table tr:last-child td {
            border-bottom: none;
        }
        .qms-meta-label {
            width: 36%;
            font-weight: bold;
        }
        .qms-meta-sep {
            width: 6%;
            text-align: center;
        }

        /* Blok Info Barang (3 Kolom) */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 7.5pt;
            table-layout: fixed;
        }
        .info-table td {
            vertical-align: top;
            padding: 1px 2px;
        }
        .info-left {
            width: 38%;
        }
        .info-center {
            width: 28%;
            text-align: center;
            vertical-align: middle !important;
        }
        .info-right {
            width: 34%;
            text-align: right;
        }
        .info-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .info-inner td {
            padding: 1.5px 2px;
        }
        .info-lbl {
            width: 90px;
            font-weight: bold;
        }
        .info-sep {
            width: 10px;
            text-align: center;
        }
        .stock-card-title {
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-decoration: underline;
        }

        /* Tabel Mutasi 2-Tingkat */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
            table-layout: fixed;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .data-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            border: 1px solid #0f172a;
            padding: 4px 4px;
            text-align: center;
            font-weight: bold;
        }
        .data-table td {
            border: 1px solid #334155;
            padding: 3.5px 4px;
            vertical-align: middle;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .total-row td {
            background-color: #e2e8f0;
            font-weight: bold;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
            padding: 4.5px 4px;
        }
        .footer-print {
            margin-top: 6px;
            font-size: 6.5pt;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $logoSrc = $logoBase64 ?? null;
        if (empty($logoSrc)) {
            $logoFile = public_path('images/logo.png');
            if (file_exists($logoFile)) {
                $logoSrc = 'data:image/png;base64,' . base64_encode(file_get_contents($logoFile));
            }
        }

        if (!empty($startDate) && !empty($endDate)) {
            $sCarbon = \Carbon\Carbon::parse($startDate);
            $eCarbon = \Carbon\Carbon::parse($endDate);
            if ($sCarbon->format('Y-m') === $eCarbon->format('Y-m')) {
                \Carbon\Carbon::setLocale('id');
                $periodeLabel = $sCarbon->translatedFormat('F Y');
            } else {
                $periodeLabel = $sCarbon->format('d/m/Y') . ' - ' . $eCarbon->format('d/m/Y');
            }
        } elseif (!empty($startDate)) {
            $periodeLabel = 'Mulai ' . \Carbon\Carbon::parse($startDate)->format('d/m/Y');
        } elseif (!empty($endDate)) {
            $periodeLabel = 's/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');
        } else {
            $periodeLabel = 'Semua Periode';
        }

        $fmtQty = function ($val): string {
            $v = (float) $val;
            if (abs($v) < 0.0001) {
                return '-';
            }
            return fmod($v, 1) == 0.0
                ? number_format($v, 0, ',', '.')
                : rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
        };

        $fmtNum = function ($val): string {
            $v = (float) $val;
            if (abs($v) < 0.01) {
                return '-';
            }
            return number_format($v, 0, ',', '.');
        };
    @endphp

    {{-- KOP SURAT RESMI MFI/QMS/F 8.1.0.6 --}}
    <table class="qms-header">
        <tr>
            <td class="qms-logo-cell">
                @if(!empty($logoSrc))
                    <img src="{{ $logoSrc }}" alt="Logo" class="qms-logo-img">
                @else
                    <div style="font-size: 11pt; font-weight: bold;">MIRASA</div>
                @endif
                <div class="qms-slogan">ENAK-GURIH-LEZAT</div>
            </td>
            <td class="qms-title-cell">
                <table class="qms-title-table">
                    <tr><td class="qms-company">PT. MIRASA FOOD INDUSTRY</td></tr>
                    <tr><td class="qms-form-label">FORMULIR</td></tr>
                    <tr><td class="qms-doc-name">KARTU STOCK</td></tr>
                </table>
            </td>
            <td class="qms-meta-cell">
                <table class="qms-meta-table">
                    <tr>
                        <td class="qms-meta-label">No. Dok.</td>
                        <td class="qms-meta-sep">:</td>
                        <td>MFI/QMS/F 8.1.0.6</td>
                    </tr>
                    <tr>
                        <td class="qms-meta-label">Revisi</td>
                        <td class="qms-meta-sep">:</td>
                        <td>0</td>
                    </tr>
                    <tr>
                        <td class="qms-meta-label">Tanggal</td>
                        <td class="qms-meta-sep">:</td>
                        <td>01-07-2022</td>
                    </tr>
                    <tr>
                        <td class="qms-meta-label">Halaman</td>
                        <td class="qms-meta-sep">:</td>
                        <td>1 dari 1</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- BLOK INFO BARANG (3 KOLOM) --}}
    <table class="info-table">
        <tr>
            <td class="info-left">
                <table class="info-inner">
                    <tr>
                        <td class="info-lbl">Jenis Barang</td>
                        <td class="info-sep">:</td>
                        <td>{{ $selectedBarang?->jenisBarang?->jenis_barang_nm ?? '-' }}{{ $selectedBarang?->barang_nm ? ' - ' . $selectedBarang->barang_nm : '' }}</td>
                    </tr>
                    <tr>
                        <td class="info-lbl">Kode Barang</td>
                        <td class="info-sep">:</td>
                        <td>{{ $selectedBarang?->barang_cd ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="info-lbl">Lokasi Barang</td>
                        <td class="info-sep">:</td>
                        <td>{{ $gudangNm ?? 'Semua Gudang' }}</td>
                    </tr>
                    <tr>
                        <td class="info-lbl">Satuan</td>
                        <td class="info-sep">:</td>
                        <td>{{ $selectedBarang?->satuanDasar?->satuan_cd ?? '-' }}</td>
                    </tr>
                </table>
            </td>
            <td class="info-center">
                <div class="stock-card-title">STOCK CARD</div>
            </td>
            <td class="info-right">
                <div style="font-weight: bold;">Average Method</div>
                <div style="font-weight: bold;">PT MIRASA FOOD INDUSTRY</div>
                <div style="margin-top: 2px;"><strong>Bulan :</strong> {{ $periodeLabel }}</div>
            </td>
        </tr>
    </table>

    {{-- TABEL MUTASI 2-TINGKAT HEADER --}}
    @php
        $showHarga = $canViewHarga ?? false;
        $showNilai = $canViewNilai ?? false;
        $groupColspan = 1 + ($showHarga ? 1 : 0) + ($showNilai ? 1 : 0);
        $emptyColspan = 2 + (3 * $groupColspan);
    @endphp
    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 58px;">Tanggal</th>
                <th rowspan="2" style="width: 190px;">Keterangan</th>
                <th colspan="{{ $groupColspan }}">Masuk</th>
                <th colspan="{{ $groupColspan }}">Keluar</th>
                <th colspan="{{ $groupColspan }}">Saldo</th>
            </tr>
            <tr>
                <th style="width: 52px;">QTY</th>
                @if($showHarga)<th style="width: 62px;">Harga</th>@endif
                @if($showNilai)<th style="width: 74px;">Total</th>@endif
                <th style="width: 52px;">QTY</th>
                @if($showHarga)<th style="width: 62px;">Harga</th>@endif
                @if($showNilai)<th style="width: 74px;">Total</th>@endif
                <th style="width: 52px;">QTY</th>
                @if($showHarga)<th style="width: 62px;">Harga</th>@endif
                @if($showNilai)<th style="width: 76px;">Total</th>@endif
            </tr>
        </thead>
        <tbody>
            @php
                $totalMasukQty = 0.0;
                $totalMasukNilai = 0.0;
                $totalKeluarQty = 0.0;
                $totalKeluarNilai = 0.0;
                $lastSaldoQty = 0.0;
                $lastSaldoTotal = 0.0;
            @endphp
            @forelse($ledgers as $row)
                @php
                    $mQty = (float) ($row->masuk_qty ?? 0);
                    $mHarga = (float) ($row->masuk_harga ?? 0);
                    $mTotal = (float) ($row->masuk_total ?? 0);

                    $kQty = (float) ($row->keluar_qty ?? 0);
                    $kHarga = (float) ($row->keluar_harga ?? 0);
                    $kTotal = (float) ($row->keluar_total ?? 0);

                    $sQty = (float) ($row->saldo_qty ?? ($row->saldoakhir_qty ?? 0));
                    $sHarga = (float) ($row->saldo_harga ?? 0);
                    $sTotal = (float) ($row->saldo_total ?? 0);

                    $totalMasukQty += $mQty;
                    $totalMasukNilai += $mTotal;
                    $totalKeluarQty += $kQty;
                    $totalKeluarNilai += $kTotal;
                    $lastSaldoQty = $sQty;
                    $lastSaldoTotal = $sTotal;

                    $ketText = trim((string) ($row->keterangan_txt ?? ''));
                    if ($ketText === '') {
                        $ketText = (string) ($row->dokumen_no ?? '-');
                    }
                    if (!empty($row->batch_no) && !str_contains($ketText, (string) $row->batch_no)) {
                        $ketText .= ' [' . $row->batch_no . ']';
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $row->transaksi_tgl ? \Carbon\Carbon::parse($row->transaksi_tgl)->format('d/m/y') : '-' }}</td>
                    <td class="text-left">{{ $ketText }}</td>
                    <td class="text-right">{{ $fmtQty($mQty) }}</td>
                    @if($showHarga)<td class="text-right">{{ $mQty > 0 ? $fmtNum($mHarga) : '-' }}</td>@endif
                    @if($showNilai)<td class="text-right">{{ $mQty > 0 ? $fmtNum($mTotal) : '-' }}</td>@endif
                    <td class="text-right">{{ $fmtQty($kQty) }}</td>
                    @if($showHarga)<td class="text-right">{{ $kQty > 0 ? $fmtNum($kHarga) : '-' }}</td>@endif
                    @if($showNilai)<td class="text-right">{{ $kQty > 0 ? $fmtNum($kTotal) : '-' }}</td>@endif
                    <td class="text-right" style="font-weight: bold;">{{ $fmtQty($sQty) }}</td>
                    @if($showHarga)<td class="text-right">{{ $fmtNum($sHarga) }}</td>@endif
                    @if($showNilai)<td class="text-right" style="font-weight: bold;">{{ $fmtNum($sTotal) }}</td>@endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $emptyColspan }}" class="text-center" style="padding: 14px; color: #64748b;">Tidak ada riwayat mutasi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="2" class="text-center">TOTAL</td>
                <td class="text-right">{{ $totalMasukQty > 0 ? $fmtQty($totalMasukQty) : '0' }}</td>
                @if($showHarga)<td></td>@endif
                @if($showNilai)<td class="text-right">{{ $totalMasukNilai > 0 ? $fmtNum($totalMasukNilai) : '0' }}</td>@endif
                <td class="text-right">{{ $totalKeluarQty > 0 ? $fmtQty($totalKeluarQty) : '0' }}</td>
                @if($showHarga)<td></td>@endif
                @if($showNilai)<td class="text-right">{{ $totalKeluarNilai > 0 ? $fmtNum($totalKeluarNilai) : '0' }}</td>@endif
                <td class="text-right">{{ $lastSaldoQty > 0 ? $fmtQty($lastSaldoQty) : '0' }}</td>
                @if($showHarga)<td></td>@endif
                @if($showNilai)<td class="text-right">{{ $lastSaldoTotal > 0 ? $fmtNum($lastSaldoTotal) : '0' }}</td>@endif
            </tr>
        </tfoot>
    </table>

    <div class="footer-print">
        Dicetak: {{ $printedAt ?? '-' }} oleh {{ $printedBy ?? '-' }}
    </div>
</body>
</html>

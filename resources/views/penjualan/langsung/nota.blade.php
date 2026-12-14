<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Kontan - {{ $order->so_no }}</title>
    <style>
        @page {
            size: a6 landscape;
            margin: 0;
        }

        html, body {
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7.4pt;
            line-height: 1.28;
            color: #0f172a;
        }

        .page-wrap {
            padding: 6mm 7.5mm;
        }

        table {
            border-collapse: collapse;
        }

        /* 1. KOP PERUSAHAAN */
        .kop-table {
            width: 100%;
            border-bottom: 1.8px solid #0f172a;
            padding-bottom: 4px;
            margin-bottom: 5px;
        }

        .kop-table td {
            vertical-align: middle;
        }

        .kop-logo {
            width: 28px;
            height: 28px;
        }

        .kop-name {
            font-size: 9.5pt;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: 0.2px;
        }

        .kop-addr {
            font-size: 6.5pt;
            color: #334155;
        }

        .doc-title {
            font-size: 9.5pt;
            font-weight: 700;
            letter-spacing: 0.8px;
            color: #0f172a;
            text-align: right;
        }

        .doc-no {
            font-size: 7.5pt;
            font-weight: 700;
            color: #334155;
            text-align: right;
            margin-top: 1px;
        }

        /* 2. META INFO */
        .meta-table {
            width: 100%;
            margin-bottom: 5px;
            font-size: 7.2pt;
        }

        .meta-table td {
            padding: 1px 0;
            vertical-align: top;
        }

        /* 3. TABEL FULL GRID NOTA KONTAN */
        .nota-grid {
            width: 100%;
            border: 1px solid #0f172a;
            font-size: 7.3pt;
            margin-bottom: 6px;
        }

        .nota-grid th {
            background-color: #f1f5f9;
            border: 1px solid #0f172a;
            padding: 3.5px 4px;
            font-size: 6.8pt;
            font-weight: 700;
            text-transform: uppercase;
            color: #0f172a;
            text-align: center;
        }

        .nota-grid tbody td {
            border-left: 1px solid #0f172a;
            border-right: 1px solid #0f172a;
            border-bottom: 0.6px solid #cbd5e1;
            padding: 3px 5px;
            height: 18px;
            vertical-align: middle;
        }

        .nota-grid tbody tr.last-data-row td {
            border-bottom: 1px solid #0f172a;
        }

        .nota-grid tfoot td {
            border: 1px solid #0f172a;
            padding: 3.5px 5px;
            vertical-align: middle;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }

        /* 4. FOOTER & TANDA TANGAN */
        .footer-table {
            width: 100%;
            font-size: 6.8pt;
        }

        .footer-table td {
            vertical-align: bottom;
        }

        .lunas-badge {
            display: inline-block;
            border: 1.2px solid #0f172a;
            padding: 1.5px 6px;
            font-size: 6.6pt;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }

        .perhatian-txt {
            font-size: 6.2pt;
            color: #475569;
            line-height: 1.3;
        }

        .sign-cell {
            text-align: center;
            width: 24%;
        }

        .sign-gap {
            height: 22px;
        }

        .sign-name {
            font-weight: 700;
            color: #0f172a;
        }
    </style>
</head>
<body>

@php
    $isSales = str_contains(strtoupper($order->customer_po_no ?? ''), 'SALES')
        || str_contains(strtoupper($order->catatan_txt ?? ''), 'SALES KELILING');
    $pembeliDisplay = $order->supir_nm ?: ($order->customer->customer_nm ?? 'Pelanggan Umum');
    $totalPotonganNota = (float) ($order->diskon_total ?? 0) + (float) ($order->potongan_nominal ?? 0);
    $metodeBayar = strtoupper((string) ($order->top_txt ?: 'TUNAI'));
    $minRows = 6;
    $itemCount = $order->details->count();
    $emptyRows = max(0, $minRows - $itemCount);

    $logoPath = public_path('images/logo.png');
    $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
@endphp

{{-- 1. KOP PERUSAHAAN --}}
<div class="page-wrap">
<table class="kop-table">
    <tr>
        @if ($logoBase64)
            <td style="width: 34px; padding-right: 6px; padding-bottom: 4px;">
                <img src="{{ $logoBase64 }}" alt="Logo" class="kop-logo">
            </td>
        @endif
        <td style="padding-bottom: 4px;">
            <div class="kop-name">PT. MIRASA FOOD INDUSTRY</div>
            <div class="kop-addr">Jl. Munggur No. 2 Ambartawang, Mungkid, Magelang</div>
            <div class="kop-addr">Telp. 0293-3280554, 3280556</div>
        </td>
        <td style="width: 135px; padding-bottom: 4px;">
            <div class="doc-title">NOTA KONTAN</div>
            <div class="doc-no">No. {{ $order->so_no }}</div>
        </td>
    </tr>
</table>

{{-- 2. META INFO --}}
<table class="meta-table">
    <tr>
        <td style="width: 60%;">
            <span style="color: #64748b;">{{ $isSales ? 'Sales' : 'Kepada' }}:</span>
            <strong>{{ $pembeliDisplay }}</strong>@if($isSales && $order->nopol_kendaraan) ({{ $order->nopol_kendaraan }})@endif
        </td>
        <td class="text-right" style="width: 40%;">
            <span style="color: #64748b;">Magelang,</span>
            <strong>{{ \Carbon\Carbon::parse($order->so_tgl)->locale('id')->translatedFormat('d M Y') }}</strong>
        </td>
    </tr>
</table>

{{-- 3. TABEL FULL GRID --}}
<table class="nota-grid">
    <thead>
        <tr>
            <th style="width: 22px;">No</th>
            <th style="width: 64px;">Banyaknya</th>
            <th style="text-align: left;">Nama Barang</th>
            <th style="width: 64px;">Harga (Rp)</th>
            <th style="width: 74px;">Jumlah (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($order->details as $idx => $item)
            @php
                $satuanTxt = $item->satuan ?: ($item->barang?->satuanDasar?->satuan_nm ?? 'Karton');
                $isLastRow = ($emptyRows === 0 && $loop->last);
            @endphp
            <tr class="{{ $isLastRow ? 'last-data-row' : '' }}">
                <td class="text-center">{{ $idx + 1 }}</td>
                <td class="text-center">{{ number_format((float) ($item->pesan_qty ?? 0), 0, ',', '.') }} {{ $satuanTxt }}</td>
                <td>
                    <strong>{{ $item->barang->barang_nm ?? "Barang #{$item->barang_id}" }}</strong>
                    @if ((float) ($item->diskon_persen ?? 0) > 0)
                        <span style="font-size: 6.3pt; color: #475569;">(Disc {{ number_format($item->diskon_persen, 1) }}%)</span>
                    @endif
                </td>
                <td class="text-right">{{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</td>
                <td class="text-right" style="font-weight: 700;">{{ number_format((float) $item->subtotal_netto, 0, ',', '.') }}</td>
            </tr>
        @endforeach

        @for ($i = 0; $i < $emptyRows; $i++)
            <tr class="{{ $i === $emptyRows - 1 ? 'last-data-row' : '' }}">
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
            </tr>
        @endfor
    </tbody>
    <tfoot>
        @if ($totalPotonganNota > 0)
            <tr>
                <td colspan="4" class="text-right" style="color: #475569;">Diskon / Potongan</td>
                <td class="text-right" style="font-weight: 700;">- {{ number_format($totalPotonganNota, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if ((float) ($order->ppn_nominal ?? 0) > 0)
            <tr>
                <td colspan="4" class="text-right" style="color: #475569;">PPN ({{ $order->ppn_persen }}%)</td>
                <td class="text-right" style="font-weight: 700;">{{ number_format((float) $order->ppn_nominal, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr style="background-color: #f8fafc;">
            <td colspan="4" class="text-right" style="font-weight: 700; font-size: 7.5pt;">TOTAL Rp.</td>
            <td class="text-right" style="font-weight: 700; font-size: 8.2pt;">{{ number_format((float) $order->total_tagihan, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>

{{-- 4. FOOTER & TANDA TANGAN --}}
<table class="footer-table">
    <tr>
        <td style="width: 52%; padding-right: 8px;">
            <div class="lunas-badge">LUNAS &bull; {{ $metodeBayar }}</div>
            <div class="perhatian-txt">
                <strong>Perhatian:</strong> Barang yang sudah dibeli tidak dapat ditukar atau dikembalikan.
            </div>
        </td>
        <td class="sign-cell">
            <div>Tanda Terima,</div>
            <div class="sign-gap"></div>
            <div class="sign-name">( ...................... )</div>
        </td>
        <td class="sign-cell">
            <div>Hormat Kami,</div>
            <div class="sign-gap"></div>
            <div class="sign-name">{{ $order->created_by ?? 'Admin Penjualan' }}</div>
        </td>
    </tr>
</table>
</div>

</body>
</html>

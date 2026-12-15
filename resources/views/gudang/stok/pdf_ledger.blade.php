<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Stok Mutasi Barang - PT Mirasa Food Industry</title>
    <style>
        @page { size: a4 landscape; margin: 10mm 10mm 12mm 10mm; }
        * { box-sizing: border-box; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 7.5pt; color: #0f172a; line-height: 1.3; margin: 0; padding: 0; }
        .kop-table { width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 8px; }
        .kop-logo { width: 48px; vertical-align: middle; }
        .kop-text { padding-left: 10px; vertical-align: middle; }
        .kop-company { font-size: 13pt; font-weight: bold; color: #0f172a; }
        .kop-sub { font-size: 7pt; color: #64748b; }
        .kop-title-box { text-align: right; vertical-align: middle; }
        .doc-title { font-size: 10.5pt; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .doc-sub { font-size: 7.5pt; color: #64748b; }
        .meta-table { width: 100%; margin-bottom: 8px; border-collapse: collapse; background: #f8fafc; border: 1px solid #cbd5e1; font-size: 7.5pt; }
        .meta-table td { padding: 4px 8px; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 7.5pt; }
        .data-table th { background: #0f172a; color: #ffffff; padding: 5px 6px; text-align: left; border: 1px solid #0f172a; font-weight: bold; }
        .data-table td { padding: 4px 6px; border: 1px solid #cbd5e1; vertical-align: middle; }
        .data-table tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 6.5pt; font-weight: bold; }
        .badge-in { background: #dcfce7; color: #166534; }
        .badge-out { background: #fef2f2; color: #991b1b; }
        .total-row td { background: #e2e8f0 !important; font-weight: bold; border-top: 2px solid #94a3b8; }
    </style>
</head>
<body>
    <table class="kop-table">
        <tr>
            @if(!empty($logoBase64))
                <td class="kop-logo"><img src="{{ $logoBase64 }}" style="width: 44px;"></td>
            @endif
            <td class="kop-text">
                <div class="kop-company">PT MIRASA FOOD INDUSTRY</div>
                <div class="kop-sub">Kartu Stok Mutasi Gudang (Stock Ledger)</div>
            </td>
            <td class="kop-title-box">
                <div class="doc-title">Laporan Kartu Stok Komoditas</div>
                <div class="doc-sub">Dicetak: {{ $printedAt }} oleh {{ $printedBy }}</div>
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td><strong>Komoditas:</strong> {{ $selectedBarang ? $selectedBarang->barang_nm . ' (' . $selectedBarang->barang_cd . ')' : '-' }}</td>
            <td><strong>Gudang:</strong> {{ $gudangNm }}</td>
            <td><strong>Periode:</strong> {{ ($startDate || $endDate) ? (($startDate ?: 'Awal') . ' s/d ' . ($endDate ?: 'Sekarang')) : 'Semua Periode' }}</td>
            <td><strong>Saldo Saat Ini:</strong> {{ number_format((float) $totalStok, 2, ',', '.') }} {{ $selectedBarang?->satuanDasar?->satuan_cd ?? '' }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th class="text-center">Tanggal</th>
                <th>No. Dokumen</th>
                <th class="text-center">Tipe</th>
                <th>No. Batch</th>
                <th class="text-center">Grade</th>
                <th>Gudang</th>
                <th class="text-right">Masuk (+)</th>
                <th class="text-right">Keluar (-)</th>
                <th class="text-right">Saldo</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalIn = 0;
                $totalOut = 0;
            @endphp
            @forelse($ledgers as $idx => $row)
                @php
                    $isIn = $row->tipe_transaksi_cd === 'IN';
                    $qty = (float) ($row->qty ?? 0);
                    $masuk = $isIn ? $qty : 0;
                    $keluar = !$isIn ? $qty : 0;
                    $totalIn += $masuk;
                    $totalOut += $keluar;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ \Carbon\Carbon::parse($row->transaksi_tgl)->format('d/m/Y') }}</td>
                    <td>{{ $row->dokumen_no }}</td>
                    <td class="text-center">
                        <span class="badge {{ $isIn ? 'badge-in' : 'badge-out' }}">{{ $row->tipe_transaksi_cd }}</span>
                    </td>
                    <td style="font-family: monospace;">{{ $row->batch_no ?? '-' }}</td>
                    <td class="text-center">{{ $row->grade_cd ?? 'NON-GRADE' }}</td>
                    <td>{{ $row->gudang?->gudang_nm ?? '-' }}</td>
                    <td class="text-right">{{ $masuk > 0 ? number_format($masuk, 2, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $keluar > 0 ? number_format($keluar, 2, ',', '.') : '-' }}</td>
                    <td class="text-right" style="font-weight: bold;">{{ number_format((float) ($row->saldoakhir_qty ?? $row->saldo_akhir ?? 0), 2, ',', '.') }}</td>
                    <td>{{ $row->keterangan_txt ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center" style="padding: 12px; color: #64748b;">Tidak ada riwayat mutasi pada periode ini.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="7" class="text-right">TOTAL MUTASI</td>
                <td class="text-right">{{ number_format($totalIn, 2, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totalOut, 2, ',', '.') }}</td>
                <td class="text-right">{{ number_format((float) $totalStok, 2, ',', '.') }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
</body>
</html>

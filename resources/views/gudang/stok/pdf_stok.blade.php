<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lacak Stok Bahan Baku &amp; Penolong - PT Mirasa Food Industry</title>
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
        .badge-released { background: #dcfce7; color: #166534; }
        .badge-quarantine { background: #fef2f2; color: #991b1b; }
        .badge-hold { background: #fef3c7; color: #92400e; }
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
                <div class="kop-sub">Sistem Informasi Gudang &amp; Pengendalian Persediaan</div>
            </td>
            <td class="kop-title-box">
                <div class="doc-title">Laporan Lacak Stok Per Batch (FIFO/FEFO)</div>
                <div class="doc-sub">Dicetak: {{ $printedAt }} oleh {{ $printedBy }}</div>
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td><strong>Gudang:</strong> {{ $gudangNm }}</td>
            <td><strong>Status Stok:</strong> {{ $filters['status'] ? strtoupper($filters['status']) : 'SEMUA' }}</td>
            <td><strong>Filter FEFO:</strong> {{ $filters['fefo'] ? strtoupper($filters['fefo']) : 'SEMUA' }}</td>
            <td><strong>Kata Kunci:</strong> {{ $filters['search'] ?: '-' }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th>Kode</th>
                <th>Nama Komoditas</th>
                <th>Gudang</th>
                <th>No. Batch</th>
                <th class="text-center">Grade</th>
                <th class="text-center">Expired</th>
                <th class="text-center">Status Batch</th>
                <th class="text-right">Sisa Qty</th>
                <th class="text-center">Satuan</th>
                <th class="text-right">Nilai (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalQty = 0;
                $totalNilai = 0;
            @endphp
            @forelse($batches as $idx => $b)
                @php
                    $sisa = (float) ($b->sisa_qty ?? 0);
                    $nilai = $sisa * (float) ($b->harga_satuan ?? 0);
                    $totalQty += $sisa;
                    $totalNilai += $nilai;
                    $stBatch = strtoupper($b->status_batch ?? 'RELEASED');
                    $badgeClass = $stBatch === 'QUARANTINE' ? 'badge-quarantine' : ($stBatch === 'HOLD' ? 'badge-hold' : 'badge-released');
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $b->barang?->barang_cd ?? '-' }}</td>
                    <td>{{ $b->barang?->barang_nm ?? '-' }}</td>
                    <td>{{ $b->gudang?->gudang_nm ?? '-' }}</td>
                    <td style="font-family: monospace;">{{ $b->batch_no ?? '-' }}</td>
                    <td class="text-center">{{ $b->grade_cd ?? 'NON-GRADE' }}</td>
                    <td class="text-center">{{ $b->expired_tgl ? \Carbon\Carbon::parse($b->expired_tgl)->format('d/m/Y') : '-' }}</td>
                    <td class="text-center"><span class="badge {{ $badgeClass }}">{{ $stBatch }}</span></td>
                    <td class="text-right">{{ number_format($sisa, 2, ',', '.') }}</td>
                    <td class="text-center">{{ $b->barang?->satuanDasar?->satuan_cd ?? 'KG' }}</td>
                    <td class="text-right">{{ number_format($nilai, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center" style="padding: 12px; color: #64748b;">Tidak ada data stok batch yang sesuai dengan filter.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="8" class="text-right">TOTAL KESELURUHAN ({{ count($batches) }} Batch)</td>
                <td class="text-right">{{ number_format($totalQty, 2, ',', '.') }}</td>
                <td></td>
                <td class="text-right">Rp {{ number_format($totalNilai, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>

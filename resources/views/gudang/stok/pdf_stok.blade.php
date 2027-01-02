<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lacak Stok Bahan Baku &amp; Penolong - PT Mirasa Food Industry</title>
    <style>
        @page { size: a4 landscape; margin: 10mm 10mm 12mm 10mm; }
        * { box-sizing: border-box; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 7.5pt; color: #0f172a; line-height: 1.3; margin: 0; padding: 0; }
        .qms-header { width: 100%; border-collapse: collapse; margin-bottom: 8px; table-layout: fixed; }
        .qms-header td { border: 1px solid #0f172a; vertical-align: middle; padding: 4px 6px; }
        .qms-logo-cell { width: 18%; text-align: center; }
        .qms-logo-img { height: 36px; width: auto; display: block; margin: 0 auto 2px auto; }
        .qms-slogan { font-size: 6pt; font-weight: bold; letter-spacing: 0.4px; color: #0f172a; }
        .qms-title-cell { width: 54%; text-align: center; padding: 0 !important; }
        .qms-title-table { width: 100%; border-collapse: collapse; }
        .qms-title-table td { border: none; border-bottom: 1px solid #0f172a; text-align: center; padding: 3px 6px; }
        .qms-title-table tr:last-child td { border-bottom: none; }
        .qms-company { font-size: 10pt; font-weight: bold; letter-spacing: 0.4px; }
        .qms-form-label { font-size: 8.5pt; font-weight: bold; letter-spacing: 0.5px; }
        .qms-doc-name { font-size: 10.5pt; font-weight: bold; letter-spacing: 0.5px; }
        .qms-meta-cell { width: 28%; padding: 0 !important; }
        .qms-meta-table { width: 100%; border-collapse: collapse; font-size: 7pt; }
        .qms-meta-table td { border: none; border-bottom: 1px solid #0f172a; padding: 2px 6px; }
        .qms-meta-table tr:last-child td { border-bottom: none; }
        .qms-meta-label { width: 36%; font-weight: bold; }
        .qms-meta-sep { width: 6%; text-align: center; }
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
    @php
        $logoSrc = $logoBase64 ?? null;
        if (empty($logoSrc)) {
            $logoFile = public_path('images/logo.png');
            if (file_exists($logoFile)) {
                $logoSrc = 'data:image/png;base64,' . base64_encode(file_get_contents($logoFile));
            }
        }
    @endphp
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
                    <tr><td class="qms-doc-name">LACAK STOK PER BATCH</td></tr>
                </table>
            </td>
            <td class="qms-meta-cell">
                <table class="qms-meta-table">
                    <tr>
                        <td class="qms-meta-label">No. Dok.</td>
                        <td class="qms-meta-sep">:</td>
                        <td>MFI/QMS/F -</td>
                    </tr>
                    <tr>
                        <td class="qms-meta-label">Revisi</td>
                        <td class="qms-meta-sep">:</td>
                        <td>0</td>
                    </tr>
                    <tr>
                        <td class="qms-meta-label">Tanggal</td>
                        <td class="qms-meta-sep">:</td>
                        <td>{{ \Carbon\Carbon::now()->format('d-m-Y') }}</td>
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

    <table class="meta-table">
        <tr>
            <td><strong>Gudang:</strong> {{ $gudangNm }}</td>
            <td><strong>Status Stok:</strong> {{ $filters['status'] ? strtoupper($filters['status']) : 'SEMUA' }}</td>
            <td><strong>Filter FEFO:</strong> {{ $filters['fefo'] ? strtoupper($filters['fefo']) : 'SEMUA' }}</td>
            <td><strong>Kata Kunci:</strong> {{ $filters['search'] ?: '-' }}</td>
            <td style="text-align: right;"><strong>Dicetak:</strong> {{ $printedAt }} ({{ $printedBy }})</td>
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
                @if($canViewNilai ?? false)
                    <th class="text-right">Nilai (Rp)</th>
                @endif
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
                    @if($canViewNilai ?? false)
                        <td class="text-right">{{ number_format($nilai, 0, ',', '.') }}</td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ ($canViewNilai ?? false) ? 11 : 10 }}" class="text-center" style="padding: 12px; color: #64748b;">Tidak ada data stok batch yang sesuai dengan filter.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="8" class="text-right">TOTAL KESELURUHAN ({{ count($batches) }} Batch)</td>
                <td class="text-right">{{ number_format($totalQty, 2, ',', '.') }}</td>
                <td></td>
                @if($canViewNilai ?? false)
                    <td class="text-right">Rp {{ number_format($totalNilai, 0, ',', '.') }}</td>
                @endif
            </tr>
        </tbody>
    </table>
</body>
</html>

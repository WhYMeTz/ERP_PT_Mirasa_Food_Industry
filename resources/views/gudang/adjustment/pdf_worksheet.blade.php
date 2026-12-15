<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Worksheet Stock Opname - {{ $header->adj_no }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #0f172a;
            margin: 18px;
        }
        .header-box {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .company-name {
            font-size: 14px;
            font-weight: bold;
            margin: 0;
        }
        .doc-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 4px 0 0 0;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .meta-label {
            width: 120px;
            font-weight: bold;
            color: #475569;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .items-table th, .items-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 7px;
            text-align: left;
        }
        .items-table th {
            background-color: #f8fafc;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .count-box {
            height: 18px;
        }
        .sign-table {
            width: 100%;
            margin-top: 24px;
            border-collapse: collapse;
        }
        .sign-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 6px;
        }
        .sign-line {
            margin-top: 48px;
            border-top: 1px solid #0f172a;
            display: inline-block;
            width: 140px;
            padding-top: 4px;
        }
        .note-box {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            padding: 8px;
            font-size: 9px;
            margin-bottom: 12px;
        }
    </style>
</head>
<body>
    <div class="header-box">
        <p class="company-name">PT MIRASA FOOD INDUSTRY</p>
        <p class="doc-title">WORKSHEET HITUNG FISIK (BLIND COUNT) - STOCK OPNAME</p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">No. Dokumen</td>
            <td>: <strong>{{ $header->adj_no }}</strong></td>
            <td class="meta-label">Status</td>
            <td>: {{ $header->status_cd }}</td>
        </tr>
        <tr>
            <td class="meta-label">Tanggal Opname</td>
            <td>: {{ $header->adj_tgl ? $header->adj_tgl->format('d/m/Y') : '-' }}</td>
            <td class="meta-label">Kategori</td>
            <td>: {{ str_replace('_', ' ', $header->kategori_adj ?? 'OPNAME_RUTIN') }}</td>
        </tr>
        <tr>
            <td class="meta-label">Gudang</td>
            <td>: {{ $header->gudang->gudang_nm ?? '-' }} ({{ $header->gudang->gudang_cd ?? '-' }})</td>
            <td class="meta-label">Dibuat Oleh</td>
            <td>: {{ $header->created_by ?? '-' }}</td>
        </tr>
    </table>

    @if(!empty($header->catatan_txt))
        <div class="note-box">
            <strong>Catatan:</strong> {{ $header->catatan_txt }}
        </div>
    @endif

    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th style="width: 90px;">Kode Barang</th>
                <th>Nama Komoditas</th>
                <th style="width: 95px;">Batch No</th>
                <th class="text-center" style="width: 55px;">Grade</th>
                <th class="text-center" style="width: 55px;">Satuan</th>
                <th class="text-center" style="width: 95px;">Hitung Fisik</th>
                <th style="width: 115px;">Catatan Lapangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($header->details as $idx => $dtl)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $dtl->barang?->barang_cd ?? '-' }}</td>
                    <td>{{ $dtl->barang?->barang_nm ?? '-' }}</td>
                    <td>{{ $dtl->batch_no ?: '-' }}</td>
                    <td class="text-center">{{ $dtl->grade_cd ?: '-' }}</td>
                    <td class="text-center">{{ $dtl->barang?->satuanDasar?->satuan_nm ?? '-' }}</td>
                    <td class="count-box"></td>
                    <td>{{ $dtl->alasan_txt ?: '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                Petugas Hitung Fisik
                <br><span class="sign-line">( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</span>
            </td>
            <td>
                Kepala Gudang
                <br><span class="sign-line">( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</span>
            </td>
            <td>
                Disetujui Oleh (Audit / Finance)
                <br><span class="sign-line">( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</span>
            </td>
        </tr>
    </table>
</body>
</html>

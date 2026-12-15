<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan Transfer - {{ $transfer->transfer_no }}</title>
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
        .company-sub {
            font-size: 9px;
            color: #475569;
            margin: 2px 0 0 0;
        }
        .doc-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 6px 0 0 0;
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
            width: 115px;
            font-weight: bold;
            color: #475569;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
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
        .note-box {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            padding: 8px;
            font-size: 9px;
            margin-bottom: 12px;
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
    </style>
</head>
<body>
    <div class="header-box">
        <p class="company-name">PT. MIRASA FOOD INDUSTRY</p>
        <p class="company-sub">Jl. Munggur No. 2 Ambartawang, Magelang</p>
        <p class="doc-title">SURAT JALAN TRANSFER ANTAR-GUDANG</p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">No. Transfer</td>
            <td>: <strong>{{ $transfer->transfer_no }}</strong></td>
            <td class="meta-label">No. Surat Jalan</td>
            <td>: {{ $transfer->no_surat_jalan ?: '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Tanggal Kirim</td>
            <td>: {{ $transfer->transfer_tgl ? \Carbon\Carbon::parse($transfer->transfer_tgl)->format('d/m/Y') : '-' }}</td>
            <td class="meta-label">Sopir / Kurir</td>
            <td>: {{ $transfer->sopir_nama ?: '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Gudang Asal</td>
            <td>: {{ $transfer->gudangAsal?->gudang_nm }} ({{ $transfer->gudangAsal?->gudang_cd }})</td>
            <td class="meta-label">Nopol Kendaraan</td>
            <td>: {{ $transfer->nopol_kendaraan ?: '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Gudang Tujuan</td>
            <td>: {{ $transfer->gudangTujuan?->gudang_nm }} ({{ $transfer->gudangTujuan?->gudang_cd }})</td>
            <td class="meta-label">Status</td>
            <td>: {{ $transfer->status_st }}</td>
        </tr>
        <tr>
            <td class="meta-label">No. Segel</td>
            <td>: {{ $transfer->no_segel ?: '-' }}</td>
            <td class="meta-label"></td>
            <td></td>
        </tr>
    </table>

    @if(!empty($transfer->catatan_txt))
        <div class="note-box">
            <strong>Catatan Pengiriman:</strong> {{ $transfer->catatan_txt }}
        </div>
    @endif

    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th style="width: 90px;">Kode Barang</th>
                <th>Nama Barang</th>
                <th style="width: 90px;">Batch No</th>
                <th class="text-center" style="width: 50px;">Grade</th>
                <th class="text-center" style="width: 68px;">Tgl Kadaluarsa</th>
                <th class="text-right" style="width: 75px;">Qty Kirim</th>
                <th class="text-center" style="width: 50px;">Satuan</th>
                <th style="width: 100px;">Catatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transfer->details as $idx => $dtl)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $dtl->barang?->barang_cd ?? '-' }}</td>
                    <td>{{ $dtl->barang?->barang_nm ?? '-' }}</td>
                    <td>{{ $dtl->batch_no }}</td>
                    <td class="text-center">{{ $dtl->grade_cd }}</td>
                    <td class="text-center">{{ $dtl->expired_tgl ? \Carbon\Carbon::parse($dtl->expired_tgl)->format('d/m/Y') : '-' }}</td>
                    <td class="text-right">{{ number_format((float) $dtl->qty_transfer, 2, ',', '.') }}</td>
                    <td class="text-center">{{ $dtl->barang?->satuanDasar?->satuan_nm ?? 'Unit' }}</td>
                    <td>{{ $dtl->catatan_txt ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="6" class="text-right">Total Kuantitas</th>
                <th class="text-right">{{ number_format((float) $transfer->total_qty, 2, ',', '.') }}</th>
                <th colspan="2"></th>
            </tr>
        </tfoot>
    </table>

    @if($transfer->received_by)
        <div class="note-box">
            <strong>Diterima Oleh:</strong> {{ $transfer->received_by }}
            pada {{ $transfer->received_at ? $transfer->received_at->format('d/m/Y H:i') : '-' }}
            @if($transfer->receive_notes)
                | Catatan: {{ $transfer->receive_notes }}
            @endif
        </div>
    @endif

    <table class="sign-table">
        <tr>
            <td>
                Pengirim (Gudang Asal)
                <br><span class="sign-line">{{ $transfer->created_by ?? 'Petugas Gudang' }}</span>
            </td>
            <td>
                Pembawa / Sopir
                <br><span class="sign-line">{{ $transfer->sopir_nama ?: '................................' }}</span>
            </td>
            <td>
                Penerima (Gudang Tujuan)
                <br><span class="sign-line">{{ $transfer->received_by ?: '................................' }}</span>
            </td>
        </tr>
    </table>
</body>
</html>

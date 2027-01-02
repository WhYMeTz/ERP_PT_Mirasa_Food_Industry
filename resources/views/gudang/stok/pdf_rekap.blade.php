<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Stok Komoditas &amp; Nilai Persediaan - PT Mirasa Food Industry</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 8mm 10mm 12mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 7.5pt;
            color: #1e293b;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }

        .qms-header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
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

        .filter-table {
            width: 100%;
            margin-bottom: 6px;
            border-collapse: collapse;
            font-size: 7.5pt;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            table-layout: fixed;
        }
        .filter-table td {
            padding: 4px 8px;
            vertical-align: middle;
        }

        .kpi-mini-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            table-layout: fixed;
        }
        .kpi-mini-card {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 5px 8px;
            text-align: center;
        }
        .kpi-mini-label {
            font-size: 6.5pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
        }
        .kpi-mini-value {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 4px;
            margin-bottom: 8px;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
        }
        table.data-table th {
            background-color: #0f766e;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 5px 4px;
            font-size: 7pt;
            border: 1px solid #0d5f58;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        table.data-table td {
            padding: 3.5px 4px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
            font-size: 7pt;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .badge-status {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 3px;
            font-size: 6.5pt;
            font-weight: 700;
            text-align: center;
        }
        .badge-aman {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .badge-rendah {
            background: #fffbeb;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .badge-habis {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .sign-table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
            page-break-inside: avoid;
            table-layout: fixed;
        }
        .sign-table td {
            text-align: center;
            vertical-align: top;
            width: 33.33%;
            font-size: 7.5pt;
            padding: 0 10px;
        }
        .sign-space {
            height: 38px;
        }
        .sign-line {
            border-bottom: 1px solid #334155;
            width: 75%;
            margin: 0 auto 3px auto;
        }

        .footer-note {
            margin-top: 8px;
            font-size: 6.5pt;
            color: #94a3b8;
            text-align: center;
            border-top: 1px dotted #cbd5e1;
            padding-top: 3px;
        }
    </style>
</head>
<body>

    {{-- KOP SURAT RESMI --}}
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
                    <tr><td class="qms-doc-name">REKAPITULASI STOK HARIAN</td></tr>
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

    {{-- FILTER INFO --}}
    <table class="filter-table">
        <tr>
            <td style="width: 68%;">
                <strong>Gudang:</strong> {{ $gudangNm ?? 'Semua Gudang' }} &bull;
                <strong>Status Filter:</strong> {{ !empty($filters['status']) ? strtoupper($filters['status']) : 'SEMUA STATUS' }} &bull;
                <strong>Pencarian:</strong> {{ !empty($filters['search']) ? '"' . $filters['search'] . '"' : 'Semua Komoditas' }} &bull;
                <strong>Total Item:</strong> {{ count($items) }} komoditas
            </td>
            <td style="width: 32%; text-align: right; color: #475569;">
                <strong>Dicetak:</strong> {{ $printedAt }} WIB &bull; {{ $printedBy }}
            </td>
        </tr>
    </table>

    {{-- KPI MINI SUMMARY --}}
    <table class="kpi-mini-table">
        <tr>
            <td class="kpi-mini-card" style="border-left: 3px solid #0f766e;">
                <div class="kpi-mini-label">Total Komoditas</div>
                <div class="kpi-mini-value">{{ number_format($totals['total_item'] ?? count($items), 0, ',', '.') }} SKU</div>
            </td>
            <td class="kpi-mini-card" style="border-left: 3px solid #0284c7;">
                <div class="kpi-mini-label">Total Saldo Fisik</div>
                <div class="kpi-mini-value">{{ number_format($totals['total_stok_akhir'] ?? 0, 2, ',', '.') }}</div>
            </td>
            @if($canViewNilai ?? false)
            <td class="kpi-mini-card" style="border-left: 3px solid #16a34a;">
                <div class="kpi-mini-label">Total Nilai Stok</div>
                <div class="kpi-mini-value" style="color: #16a34a;">Rp {{ number_format($totals['total_nilai'] ?? 0, 0, ',', '.') }}</div>
            </td>
            @endif
            <td class="kpi-mini-card" style="border-left: 3px solid #dc2626;">
                <div class="kpi-mini-label">Alert Rendah / Habis</div>
                <div class="kpi-mini-value" style="color: #dc2626;">
                    {{ ($totals['total_rendah'] ?? 0) + ($totals['total_habis'] ?? 0) }} SKU
                </div>
            </td>
        </tr>
    </table>

    {{-- TABEL DATA REKAP STOK --}}
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px; text-align: center;">No</th>
                <th style="width: 75px;">Gudang</th>
                <th style="width: 75px;">Jenis</th>
                <th style="width: 70px;">Kode</th>
                <th style="width: 140px;">Nama Komoditas</th>
                <th style="width: 45px; text-align: center;">Satuan</th>
                <th style="width: 55px; text-align: right;">Batas Min</th>
                <th style="width: 65px; text-align: right;">Total IN</th>
                <th style="width: 65px; text-align: right;">Total OUT</th>
                <th style="width: 65px; text-align: right;">Stok Akhir</th>
                @if($canViewNilai ?? false)
                    <th style="width: 90px; text-align: right;">Nilai Persediaan</th>
                @endif
                <th style="width: 50px; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $idx => $item)
                @php
                    $statusClass = 'badge-aman';
                    if ($item->status === 'HABIS') {
                        $statusClass = 'badge-habis';
                    } elseif ($item->status === 'RENDAH') {
                        $statusClass = 'badge-rendah';
                    }
                @endphp
                <tr>
                    <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                    <td>{{ $item->gudang_nm ?? 'Default Gudang' }}</td>
                    <td><span style="color: #0369a1; font-weight: 600;">{{ $item->jenis_barang_nm ?? '-' }}</span></td>
                    <td style="font-family: monospace; font-weight: bold; color: #0f172a;">{{ $item->barang_cd }}</td>
                    <td style="font-weight: 600; color: #0f172a;">{{ $item->barang_nm }}</td>
                    <td style="text-align: center;">{{ $item->satuan_nama ?? 'SAT' }}</td>
                    <td style="text-align: right; color: #64748b;">{{ number_format((float) ($item->batas_minimum_qty ?? 0), 2, ',', '.') }}</td>
                    <td style="text-align: right; color: #16a34a; font-weight: 600;">+{{ number_format((float) ($item->total_masuk ?? 0), 2, ',', '.') }}</td>
                    <td style="text-align: right; color: #dc2626; font-weight: 600;">-{{ number_format((float) ($item->total_keluar ?? 0), 2, ',', '.') }}</td>
                    <td style="text-align: right; font-weight: bold; color: #0f172a;">{{ number_format((float) ($item->stok_akhir ?? 0), 2, ',', '.') }}</td>
                    @if($canViewNilai ?? false)
                        <td style="text-align: right; font-weight: 600; color: #0f766e;">Rp {{ number_format((float) ($item->nilai_persediaan ?? 0), 0, ',', '.') }}</td>
                    @endif
                    <td style="text-align: center;">
                        <span class="badge-status {{ $statusClass }}">{{ $item->status }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ ($canViewNilai ?? false) ? 12 : 11 }}" style="text-align: center; padding: 18px; color: #94a3b8;">
                        Tidak ada data stok komoditas yang sesuai kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(count($items) > 0)
            <tfoot>
                <tr style="background: #f1f5f9; font-weight: bold; border-top: 2px solid #0f766e;">
                    <td colspan="7" style="text-align: right; padding: 5px; text-transform: uppercase; font-size: 7.5pt; color: #0f172a;">
                        TOTAL KESELURUHAN:
                    </td>
                    <td style="text-align: right; color: #16a34a; font-size: 7.5pt;">
                        +{{ number_format($totals['total_in'] ?? 0, 2, ',', '.') }}
                    </td>
                    <td style="text-align: right; color: #dc2626; font-size: 7.5pt;">
                        -{{ number_format($totals['total_out'] ?? 0, 2, ',', '.') }}
                    </td>
                    <td style="text-align: right; color: #0f172a; font-size: 7.5pt;">
                        {{ number_format($totals['total_stok_akhir'] ?? 0, 2, ',', '.') }}
                    </td>
                    @if($canViewNilai ?? false)
                        <td style="text-align: right; color: #0f766e; font-size: 7.5pt;">
                            Rp {{ number_format($totals['total_nilai'] ?? 0, 0, ',', '.') }}
                        </td>
                    @endif
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>

    {{-- TANDA TANGAN DOKUMEN --}}
    <table class="sign-table">
        <tr>
            <td>
                <div>Dibuat Oleh:</div>
                <div style="font-weight: 600; color: #64748b; margin-top: 1px;">Staff Logistik &amp; Gudang</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div style="font-weight: bold; color: #0f172a;">{{ $printedBy }}</div>
                <div style="font-size: 6.5pt; color: #64748b;">Operator Sistem</div>
            </td>
            <td>
                <div>Diperiksa Oleh:</div>
                <div style="font-weight: 600; color: #64748b; margin-top: 1px;">Kepala Bagian Gudang</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div style="font-weight: bold; color: #0f172a;">( ............................................ )</div>
                <div style="font-size: 6.5pt; color: #64748b;">Supervisor Gudang</div>
            </td>
            <td>
                <div>Disetujui Oleh:</div>
                <div style="font-weight: 600; color: #64748b; margin-top: 1px;">Manajer Keuangan &amp; Akuntansi</div>
                <div class="sign-space"></div>
                <div class="sign-line"></div>
                <div style="font-weight: bold; color: #0f172a;">( ............................................ )</div>
                <div style="font-size: 6.5pt; color: #64748b;">Nilai Persediaan Terverifikasi</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dihasilkan secara otomatis oleh Sistem ERP PT Mirasa Food Industry &bull; Rekapitulasi Stok Komoditas &amp; Nilai Persediaan &bull; Lembar Asli Gudang
    </div>

</body>
</html>

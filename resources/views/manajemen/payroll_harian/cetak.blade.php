{{-- resources/views/manajemen/payroll_harian/cetak.blade.php --}}
@php
    $namaPeriode = \Carbon\Carbon::createFromFormat('!Y-m', $periode)->locale('id')->translatedFormat('F Y');
    $rp = fn ($v) => number_format((float) $v, 0, ',', '.');

    // urutan kolom sama dengan Excel
    $kolom = fn (array $h) => [
        $h['kel']['LANGSUNG IFM'], $h['kel']['LANGSUNG MANUAL'], $h['kel']['LANGSUNG PACKING'], $h['kel']['LANGSUNG RENGGINANG'],
        $h['langsung'], $h['tidak'], $h['total'],
    ];
    $judul = ['Langsung - IFM', 'Langsung - Manual', 'Langsung - Packing', 'Langsung - Rengginang',
              'Total Kelompok Langsung', 'Tidak Langsung (Overhead)', 'Total Keseluruhan'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Payroll Harian - {{ $namaPeriode }}</title>
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        body { font-family: 'Century Gothic', CenturyGothic, Arial, sans-serif; color:#000; margin:0; font-size:8.5pt; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #000; padding:2px 4px; }
        .kop { margin-bottom:12px; }
        .kop td { text-align:center; }
        .kop img { max-height:70px; max-width:100%; }
        .kop .pt { font-size:13pt; font-weight:bold; }
        .kop .nama { font-size:15pt; font-weight:bold; }
        .kop .info { text-align:left; font-size:8.5pt; }
        h2 { font-size:11pt; margin:0 0 3px; }
        .data th { text-align:center; }
        .data td { text-align:right; white-space:nowrap; }
        .data td.tgl { text-align:center; }
        .data tr { page-break-inside:avoid; }
        .data tr.total td { font-weight:bold; }
        .ttd { width:220px; margin:18px 0 0 auto; text-align:center; font-size:10pt; page-break-inside:avoid; }
        .ttd .garis { margin-top:65px; }
        @media screen { body { padding:20px; } }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td rowspan="5" style="width:14%"><img src="{{ asset('images/logo.png') }}" alt="Logo"></td>
            <td colspan="2" class="pt">PT. MIRASA FOOD INDUSTRY</td>
        </tr>
        <tr>
            <td rowspan="4" class="nama">REKAPITULASI PAYROLL HARIAN</td>
            <td class="info" style="width:30%">No. Dokumen : MFI/HACCP-04/FRM-03/024/VIII/2021</td>
        </tr>
        <tr><td class="info">Revisi : 0</td></tr>
        <tr><td class="info">Tgl Terbit : 19-08-2021</td></tr>
        <tr><td class="info">Halaman :</td></tr>
    </table>

    <h2>BULAN : {{ mb_strtoupper($namaPeriode) }}</h2>
    <h2>PAYROLL HARIAN</h2>

    <table class="data">
        <thead>
            <tr>
                <th rowspan="2">Tanggal</th>
                @foreach ($judul as $j)
                    <th colspan="2">{{ $j }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach ($judul as $j)
                    <th>Orang</th><th>Biaya (Rp)</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse (array_reverse($hari) as $h)
                <tr>
                    <td class="tgl">{{ \Carbon\Carbon::parse($h['tanggal'])->format('d-m-Y') }}</td>
                    @foreach ($kolom($h) as $s)
                        <td>{{ $rp($s['orang']) }}</td><td>{{ $rp($s['biaya']) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="15" class="tgl">Belum ada data pada periode ini.</td></tr>
            @endforelse
            @if (count($hari) > 0)
                <tr class="total">
                    <td class="tgl">TOTAL</td>
                    @foreach ($kolom($total) as $s)
                        <td>{{ $rp($s['orang']) }}</td><td>{{ $rp($s['biaya']) }}</td>
                    @endforeach
                </tr>
            @endif
        </tbody>
    </table>

    <div class="ttd">
        <div>Bagian Keuangan,</div>
        <div class="garis">( ........................................ )</div>
    </div>

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>

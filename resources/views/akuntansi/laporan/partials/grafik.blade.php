{{-- Diagram batang & diagram panah, HTML/CSS murni (tanpa library, ikut tercetak) --}}
<style>
    .grafik-kotak { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.1rem 1.25rem; break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .grafik-judul { font-size: 0.9rem; font-weight: 800; color: #0f172a; margin: 0 0 0.85rem; }
    .grafik-dua { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin: 1.25rem 0; }
    .alur { display: flex; align-items: stretch; gap: 0.5rem; flex-wrap: wrap; }
    .alur-item { flex: 1 1 150px; border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 0.7rem; text-align: center; }
    .alur-item small { display: block; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; }
    .alur-item strong { font-size: 0.95rem; color: #0f172a; }
    .alur-panah { align-self: center; font-size: 1.4rem; color: #94a3b8; }
    .grafik-svg { width: 100%; height: auto; display: block; }
    @media screen and (max-width: 900px) { .grafik-dua { grid-template-columns: 1fr; } }
</style>

@php
    $rupiah = fn ($n) => ($n < 0 ? '- ' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');

    $kasMasuk  = $arusKas['total_operasi_masuk'] + $arusKas['total_pendanaan_masuk'];
    $kasKeluar = $arusKas['total_operasi_keluar'] + $arusKas['total_investasi_keluar'];
    $naik      = $arusKas['kenaikan_bersih_kas'];
    $persen    = $arusKas['saldo_awal_total'] > 0 ? round($naik / $arusKas['saldo_awal_total'] * 100, 1) : null;

    // Tren 6 bulan terakhir, berakhir di bulan periode yang dipilih
    $layanan  = app(\App\Services\Akuntansi\LaporanKeuanganService::class);
    $akhir    = \Carbon\Carbon::parse($dateInfo['end_date']);
    $trenKas  = [];
    $trenPendapatan = [];
    $palet    = ['#d6009a', '#dc0000', '#4cc70a', '#008bb5', '#f59000', '#6d28d9'];

    for ($i = 5; $i >= 0; $i--) {
        $bulan   = $akhir->copy()->startOfMonth()->subMonths($i);
        $mulai   = $bulan->toDateString();
        $selesai = $i === 0 ? $akhir->toDateString() : $bulan->copy()->endOfMonth()->toDateString();
        $label   = $bulan->translatedFormat('M y');
        $warna   = $palet[5 - $i];

        $trenKas[]        = [$label, (float) $layanan->getArusKas($mulai, $selesai)['saldo_akhir_total'], $warna];
        $trenPendapatan[] = [$label, (float) $layanan->getLabaRugi($mulai, $selesai)['total_pendapatan_ops'], $warna];
    }

    // [judul, data, pakai garis panah]
    $daftarGrafik = [
        ['Saldo Kas 6 Bulan Terakhir', $trenKas, true],
        ['Pendapatan 6 Bulan Terakhir', $trenPendapatan, true],
        ['Laba Rugi Periode Ini', [
            ['Pendapatan', $summary['total_pendapatan'], '#008bb5'],
            ['HPP', $summary['total_hpp'], '#f59000'],
            ['Beban', $summary['total_beban'], '#dc0000'],
            ['Laba Bersih', $summary['laba_bersih'], '#4cc70a'],
        ], false],
        ['Posisi Keuangan', [
            ['Total Aset', $neraca['total_aktiva'], '#008bb5'],
            ['Kewajiban', $neraca['total_kewajiban'], '#dc0000'],
            ['Ekuitas', $neraca['total_ekuitas'], '#4cc70a'],
        ], false],
    ];

    $singkat = function ($n) {
        $a = abs($n);
        [$bagi, $satuan] = $a >= 1e9 ? [1e9, ' M'] : ($a >= 1e6 ? [1e6, ' jt'] : ($a >= 1e3 ? [1e3, ' rb'] : [1, '']));
        return ($n < 0 ? '-' : '') . str_replace(',0', '', number_format($a / $bagi, 1, ',', '.')) . $satuan;
    };
@endphp

{{-- Diagram panah: pergerakan kas --}}
<div class="grafik-kotak" style="margin-top: 1.25rem;">
    <h3 class="grafik-judul">Alur Kas Periode Ini</h3>
    <div class="alur">
        <div class="alur-item"><small>Saldo Awal</small><strong>{{ $rupiah($arusKas['saldo_awal_total']) }}</strong></div>
        <span class="alur-panah">&rarr;</span>
        <div class="alur-item" style="border-color: #86efac; background: #f0fdf4;"><small>&#9650; Kas Masuk</small><strong>{{ $rupiah($kasMasuk) }}</strong></div>
        <span class="alur-panah">&rarr;</span>
        <div class="alur-item" style="border-color: #fca5a5; background: #fef2f2;"><small>&#9660; Kas Keluar</small><strong>{{ $rupiah($kasKeluar) }}</strong></div>
        <span class="alur-panah">&rarr;</span>
        <div class="alur-item" style="border-color: #0f172a;"><small>Saldo Akhir</small><strong>{{ $rupiah($arusKas['saldo_akhir_total']) }}</strong></div>
    </div>
    <p style="margin: 0.7rem 0 0; font-size: 0.8rem; font-weight: 700; color: {{ $naik >= 0 ? '#15803d' : '#b91c1c' }};">
        {!! $naik > 0 ? '&#9650; Kas naik' : ($naik < 0 ? '&#9660; Kas turun' : '&#9644; Kas tetap') !!}
        {{ $rupiah(abs($naik)) }}@if($persen !== null) ({{ number_format(abs($persen), 1, ',', '.') }}%)@endif
    </p>
</div>

{{-- Diagram batang tegak, grafik tren diberi garis panah --}}
<div class="grafik-dua">
    @foreach($daftarGrafik as $g => [$judulGrafik, $data, $pakaiGaris])
        @php
            $nilai2 = array_column($data, 1);
            $atas   = max(0, max($nilai2));
            $bawah  = min(0, min($nilai2));
            $atas   = $atas == $bawah ? 1000000 : $atas;
            $rentang = $atas - $bawah;
            $posY   = fn ($v) => round(55 + ($atas - $v) / $rentang * 185, 1);
            $lebar  = 530 / count($data);
            $titik  = [];
            foreach ($data as $n => $d) {
                $titik[] = round(60 + $lebar * $n + $lebar / 2, 1) . ',' . ($posY($d[1]) - 34);
            }
        @endphp
        <div class="grafik-kotak">
            <h3 class="grafik-judul">{{ $judulGrafik }}</h3>
            <svg class="grafik-svg" viewBox="0 0 600 270" role="img" aria-label="{{ $judulGrafik }}">
                <defs>
                    <marker id="panah{{ $g }}" viewBox="0 0 10 10" refX="7" refY="5" markerWidth="6" markerHeight="6" orient="auto">
                        <path d="M0,0 L10,5 L0,10 z" fill="#0f172a" />
                    </marker>
                </defs>
                @for($k = 0; $k <= 4; $k++)
                    @php $v = $bawah + $rentang * $k / 4; @endphp
                    <line x1="60" x2="590" y1="{{ $posY($v) }}" y2="{{ $posY($v) }}" stroke="#e2e8f0" />
                    <text x="52" y="{{ $posY($v) + 4 }}" text-anchor="end" font-size="11" fill="#64748b">{{ $singkat($v) }}</text>
                @endfor
                @foreach($data as $n => [$label, $isi, $warna])
                    @php $x = 60 + $lebar * $n + $lebar * 0.22; $t = abs($posY($isi) - $posY(0)); @endphp
                    <rect x="{{ $x }}" y="{{ min($posY($isi), $posY(0)) }}" width="{{ $lebar * 0.28 }}" height="{{ $t }}" fill="{{ $warna }}" />
                    <rect x="{{ $x + $lebar * 0.28 }}" y="{{ min($posY($isi), $posY(0)) }}" width="{{ $lebar * 0.28 }}" height="{{ $t }}" fill="{{ $warna }}" style="filter: brightness(0.75);" />
                    <text x="{{ 60 + $lebar * $n + $lebar / 2 }}" y="{{ $posY(max(0, $isi)) - 6 }}" text-anchor="middle" font-size="11" font-weight="700" fill="#0f172a">{{ $singkat($isi) }}</text>
                    <text x="{{ 60 + $lebar * $n + $lebar / 2 }}" y="262" text-anchor="middle" font-size="11" fill="#334155">{{ $label }}</text>
                @endforeach
                @if($pakaiGaris)
                    <polyline points="{{ implode(' ', $titik) }}" fill="none" stroke="#0f172a" stroke-width="2.5" marker-end="url(#panah{{ $g }})" />
                    @foreach($titik as $n => $t)
                        @if($n < count($titik) - 1)
                            <circle cx="{{ explode(',', $t)[0] }}" cy="{{ explode(',', $t)[1] }}" r="4" fill="{{ $data[$n][2] }}" />
                        @endif
                    @endforeach
                @endif
            </svg>
        </div>
    @endforeach
</div>

<?php
// Hanya membaca data. Jalankan: php artisan tinker cek_neraca.php
use App\Models\Akuntansi\DatJurnalDtl;
use App\Models\Akuntansi\MstCoa;
use App\Models\Keuangan\MstKasBank;
use App\Services\Akuntansi\LaporanKeuanganService;

$rp = fn ($n) => number_format((float) $n, 0, ',', '.');
$aktif = MstCoa::where('deleted_st', false)->where('active_st', true)->get();

echo "\n1. SALDO AWAL COA (debet harus sama dengan kredit)\n";
foreach ($aktif->where('saldo_awal', '!=', 0) as $c) {
    echo "   {$c->kode_akun} {$c->nama_akun} | {$c->saldo_normal} | {$rp($c->saldo_awal)}\n";
}
$d = $aktif->where('saldo_normal', 'DEBET')->sum('saldo_awal');
$k = $aktif->where('saldo_normal', 'KREDIT')->sum('saldo_awal');
echo "   Debet {$rp($d)} | Kredit {$rp($k)} | Selisih {$rp($d - $k)}\n";

$dasar = fn () => DatJurnalDtl::join('dat_jurnal_hdr', 'dat_jurnal_dtl.jurnal_id', '=', 'dat_jurnal_hdr.jurnal_id')
    ->where('dat_jurnal_dtl.deleted_st', false)
    ->where('dat_jurnal_hdr.deleted_st', false);

echo "\n2. JURNAL TIDAK SEIMBANG\n";
$dasar()->selectRaw('dat_jurnal_dtl.jurnal_id, SUM(debet) as d, SUM(kredit) as k')
    ->groupBy('dat_jurnal_dtl.jurnal_id')
    ->havingRaw('ABS(SUM(debet) - SUM(kredit)) > 0.5')
    ->get()
    ->each(function ($j) use ($rp) { echo "   jurnal_id {$j->jurnal_id}: D {$rp($j->d)} | K {$rp($j->k)}\n"; });

echo "\n3. JURNAL KE AKUN NONAKTIF / TERHAPUS (tidak ikut dihitung)\n";
$dasar()->whereNotIn('dat_jurnal_dtl.coa_id', $aktif->pluck('coa_id'))
    ->selectRaw('dat_jurnal_dtl.coa_id, SUM(debet) as d, SUM(kredit) as k')
    ->groupBy('dat_jurnal_dtl.coa_id')
    ->get()
    ->each(function ($j) use ($rp) { echo "   coa_id {$j->coa_id}: D {$rp($j->d)} | K {$rp($j->k)}\n"; });

echo "\n4. KAS & BANK: modul kas vs buku besar\n";
$svc = app(LaporanKeuanganService::class);
$hari = now()->endOfMonth()->toDateString();
$gl = collect($svc->getNeraca($hari)['aktiva_lancar'])->keyBy('kode_akun');
$rek = collect($svc->getArusKas(now()->startOfMonth()->toDateString(), $hari)['rekening_breakdown']);
foreach ($rek->groupBy(fn ($r) => $r['kas_bank']->getCoaKodeAkun()) as $kode => $rows) {
    $kas = $rows->sum('saldo_akhir');
    $buku = $gl[$kode]['nominal'] ?? 0;
    $nama = $rows->map(fn ($r) => $r['kas_bank']->nama_akun)->implode(', ');
    echo "   {$kode} {$nama}: kas {$rp($kas)} | buku besar {$rp($buku)} | beda {$rp($kas - $buku)}\n";
}
echo "\n";

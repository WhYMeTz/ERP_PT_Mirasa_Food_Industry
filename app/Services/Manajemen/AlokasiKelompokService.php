<?php
// app/Services/Manajemen/AlokasiKelompokService.php
namespace App\Services\Manajemen;

use App\Models\Manajemen\TrxAlokasiKelompok;
use Illuminate\Support\Collection;

class AlokasiKelompokService
{
    /** Kolom yang dibagi sebanding jam kerja di tiap kelompok. */
    private const KOLOM = ['k', 'pokok', 'tunj', 'honor1', 'honor2', 'l1', 'l2', 'total'];

    /**
     * Pecah baris biaya menurut alokasi per tanggal dan karyawan. Hanya untuk laporan:
     * jumlah semua pecahan selalu sama persis dengan baris aslinya.
     */
    public function pecah(Collection $rows, string $dari, string $sampai): Collection
    {
        $alokasi = TrxAlokasiKelompok::whereBetween('tanggal', [$dari, $sampai])->get()
            ->groupBy(fn ($a) => substr((string) $a->tanggal, 0, 10) . '|' . $a->id_absen);

        return $rows->flatMap(function (array $r) use ($alokasi) {
            $seg = $alokasi->get($r['tanggal'] . '|' . $r['id_absen']);
            if (! $seg || $r['flag']) {   // yang belum dihitung tidak perlu dipecah
                return [$r];
            }

            $menit = $seg->groupBy('kelompok')->map(fn ($s) => $s->sum(fn ($x) => $x->menit()));
            $semua = $menit->sum();
            if ($semua <= 0) {
                return [$r];
            }

            $sisa  = $r;
            $hasil = [];
            $n     = 0;
            foreach ($menit as $kelompok => $m) {
                $baris = $r;
                $akhir = ++$n === $menit->count();
                foreach (self::KOLOM as $kol) {
                    // pecahan terakhir mengambil sisa supaya tidak ada selisih pembulatan
                    $baris[$kol]  = $akhir ? $sisa[$kol] : round($r[$kol] * $m / $semua, 4);
                    $sisa[$kol]  -= $baris[$kol];
                }
                $baris['kelompok_asli'] = $kelompok;
                $baris['kelompok']      = $kelompok;
                $baris['jam'] = $seg->where('kelompok', $kelompok)
                    ->sortBy('jam_mulai')
                    ->map(fn ($s) => substr($s->jam_mulai, 0, 5) . '-' . substr($s->jam_selesai, 0, 5))
                    ->implode(', ');
                $hasil[] = $baris;
            }

            return $hasil;
        })->values();
    }
}

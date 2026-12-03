<?php

namespace App\Services\Manajemen;

use App\Models\Manajemen\MstKodeShift;
use App\Models\Manajemen\TrxAbsensiHarian;
use App\Models\Manajemen\TrxJadwalKaryawan;
use App\Models\MasterData\MstKaryawan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class JadwalService
{
    public function simpan(array $rows): array
    {
        $now  = now();
        $data = array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $rows);

        DB::transaction(function () use ($data) {
            foreach (array_chunk($data, 500) as $chunk) {
                TrxJadwalKaryawan::upsert(
                    $chunk,
                    ['tanggal', 'id_absen'],
                    ['nama', 'kelompok_kerja', 'kode_shift', 'istirahat_jam', 'updated_at']
                );
            }
        });

        return [
            'baris'  => count($rows),
            'dari'   => collect($rows)->min('tanggal'),
            'sampai' => collect($rows)->max('tanggal'),
        ];
    }

    /**
     * Susun baris jadwal untuk input manual: setiap karyawan x setiap tanggal di rentang yang harinya dipilih.
     *
     * @param list<array{id:string, nama:?string, kelompok:?string}> $karyawan  id = ID absen 9 digit
     * @param list<int> $hari  nomor hari ISO: 1 = Senin ... 7 = Minggu
     * @param string|null $kelompok  kosong = pakai kelompok masing-masing karyawan
     * @param float|null $istirahat  null = pakai bawaan shift
     */
    public function susunBaris(array $karyawan, string $dari, string $sampai, array $hari, string $kodeShift, ?string $kelompok, ?float $istirahat): array
    {
        $rows = [];
        $tgl  = new \DateTimeImmutable($dari);
        $akhir = new \DateTimeImmutable($sampai);

        for (; $tgl <= $akhir; $tgl = $tgl->modify('+1 day')) {
            if (! in_array((int) $tgl->format('N'), $hari, true)) {
                continue;
            }
            foreach ($karyawan as $k) {
                $rows[] = [
                    'tanggal'        => $tgl->format('Y-m-d'),
                    'id_absen'       => str_pad((string) $k['id'], 9, '0', STR_PAD_LEFT),
                    'nama'           => ($k['nama'] ?? '') !== '' ? $k['nama'] : null,
                    'kelompok_kerja' => ($kelompok !== null && $kelompok !== '') ? $kelompok : (($k['kelompok'] ?? '') !== '' ? $k['kelompok'] : null),
                    'kode_shift'     => $kodeShift,
                    'istirahat_jam'  => $istirahat,
                ];
            }
        }

        return $rows;
    }

    // ------------------------------------------------------------------------------------------
    //  Jadwal otomatis dari data Finger Print
    // ------------------------------------------------------------------------------------------

    private const NAMA_HARI = ['senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, 'sabtu' => 6, 'minggu' => 7, 'ahad' => 7];

    /**
     * Susun jadwal dari jam masuk (yang sudah dibulatkan) di data Finger Print.
     * Hanya menyusun baris; penyimpanan lewat simpan().
     *
     * Aturan pemilihan kode shift:
     *  - Driver                  -> kode berjenis Driver (1x finger = 1 hari hadir)
     *  - Hari Minggu (non-security) -> kode berjenis Minggu
     *  - Security                -> hanya kode berjenis Security (mis. J / K)
     *  - Lainnya                 -> kode Normal yang berlaku di hari itu (kolom "Hari" di Kode Shift),
     *                               dipilih yang jam masuknya paling dekat; jam pulang dipakai sebagai pembeda
     *                               kalau ada dua kode dengan jam masuk berdekatan.
     *
     * @return array{rows: list<array>, stat: array<string,int>}
     */
    public function dariFingerprint(string $dari, string $sampai, bool $timpa = false): array
    {
        $shifts   = MstKodeShift::where('aktif', true)->get();
        $normal   = $shifts->where('jenis', 'normal')->values();
        $security = $shifts->where('jenis', 'security')->values();
        $minggu   = $shifts->firstWhere('jenis', 'minggu');
        $driver   = $shifts->firstWhere('jenis', 'driver');

        $pad = fn ($v) => str_pad(trim((string) $v), 9, '0', STR_PAD_LEFT);

        $karyawan = MstKaryawan::whereNotNull('id_absensi')->get()->keyBy(fn ($k) => $pad($k->id_absensi));

        // mulai sehari sebelumnya: untuk mengenali scan pagi yang sebenarnya pulang shift malam kemarin
        $harian  = TrxAbsensiHarian::whereBetween('tanggal', [Carbon::parse($dari)->subDay()->toDateString(), $sampai])
            ->orderBy('tanggal')->get();
        $kemarin = $harian->keyBy(fn ($h) => $h->tanggal->toDateString() . '|' . $pad($h->id_absen));

        $ada = $timpa ? collect() : TrxJadwalKaryawan::whereBetween('tanggal', [$dari, $sampai])
            ->get(['tanggal', 'id_absen'])
            ->mapWithKeys(fn ($r) => [$r->tanggal->toDateString() . '|' . $r->id_absen => true]);

        $rows = [];
        $tanpaMaster = [];
        $stat = ['sudah_ada' => 0, 'tanpa_masuk' => 0, 'pulang_malam' => 0, 'tanpa_shift' => 0, 'selisih_jauh' => 0];

        foreach ($harian as $h) {
            $tglC = $h->tanggal;   // atribut tanggal: dibaca sekali (tiap pembacaan membuat objek Carbon baru)
            $tgl  = $tglC->toDateString();
            if ($tgl < $dari || $tgl > $sampai) {
                continue;
            }

            $id  = $pad($h->id_absen);
            $key = $tgl . '|' . $id;
            $k   = $karyawan[$id] ?? null;

            if (! $k) {
                $tanpaMaster[$id] = true;
                continue;
            }
            $jmC = $h->jam_masuk;
            $jpC = $h->jam_pulang;
            if (! $jmC) {
                $stat['tanpa_masuk']++;
                continue;
            }
            if (isset($ada[$key])) {
                $stat['sudah_ada']++;
                continue;
            }

            $dept   = $k->departemen_cd;
            $dow    = (int) $tglC->format('N');
            $masuk  = $jmC->hour * 60 + $jmC->minute;
            $pulang = $jpC ? $jpC->hour * 60 + $jpC->minute : null;

            // Security shift malam: scan pagi hari berikutnya adalah jam pulang, bukan jam masuk baru
            if ($dept === 'SECURITY' && $masuk < 12 * 60) {
                $prev = $kemarin[$tglC->copy()->subDay()->toDateString() . '|' . $id] ?? null;
                if ($prev && $prev->jam_masuk && ! $prev->jam_pulang && $prev->jam_masuk->hour >= 17) {
                    if ($pulang !== null && $pulang >= 17 * 60) {
                        $masuk = $pulang;   // pagi = pulang kemarin, scan terakhir = masuk shift malam hari ini
                        $pulang = null;
                    } else {
                        $stat['pulang_malam']++;
                        continue;
                    }
                }
            }

            $pilih = null;
            $selisihMasuk = 0;

            if ($dept === 'DRIVER' && $driver) {
                $pilih = $driver;
            } elseif ($dow === 7 && $dept !== 'SECURITY' && $minggu) {
                $pilih = $minggu;
            } else {
                $pool  = ($dept === 'SECURITY' && $security->isNotEmpty()) ? $security : $normal;
                $cocok = $pool->filter(fn ($s) => self::hariCocok($s->hari, $dow));
                $pool  = $cocok->isNotEmpty() ? $cocok : $pool;

                $terbaik = PHP_INT_MAX;
                foreach ($pool as $s) {
                    if (! $s->jam_masuk) {
                        continue;
                    }
                    $dm   = self::selisihMenit($masuk, self::menitHari($s->jam_masuk));
                    $skor = $dm * 3;   // jam masuk paling menentukan
                    if ($pulang !== null && $s->jam_pulang) {
                        $skor += self::selisihMenit($pulang, self::menitHari($s->jam_pulang));
                    }
                    if ($skor < $terbaik) {
                        $terbaik = $skor;
                        $pilih = $s;
                        $selisihMasuk = $dm;
                    }
                }
                if ($pilih && $selisihMasuk > 60) {
                    $stat['selisih_jauh']++;
                }
            }

            if (! $pilih) {
                $stat['tanpa_shift']++;
                continue;
            }

            $rows[$key] = [
                'tanggal'        => $tgl,
                'id_absen'       => $id,
                'nama'           => $k->karyawan_nm,
                'kelompok_kerja' => filled($k->kelompok) ? $k->kelompok : null,
                'kode_shift'     => $pilih->kode,
                'istirahat_jam'  => null,   // bawaan shift
            ];
        }

        $stat['tanpa_master'] = count($tanpaMaster);

        return ['rows' => array_values($rows), 'stat' => $stat];
    }

    /** "07:00:00" -> 420 */
    private static function menitHari(string $jam): int
    {
        return (int) substr($jam, 0, 2) * 60 + (int) substr($jam, 3, 2);
    }

    /** Selisih dua jam (dalam menit) yang melewati tengah malam dihitung pendek: 23:30 dan 00:30 = 60. */
    private static function selisihMenit(int $a, int $b): int
    {
        $d = abs($a - $b);

        return min($d, 1440 - $d);
    }

    /** Apakah teks kolom Hari di Kode Shift ("Senin-Jumat", "Sabtu", "Semua hari", ...) mencakup hari ISO ini. */
    private static function hariCocok(?string $teks, int $dow): bool
    {
        static $memo = [];
        $kunci = $teks . '|' . $dow;

        return $memo[$kunci] ??= self::hitungHariCocok($teks, $dow);
    }

    private static function hitungHariCocok(?string $teks, int $dow): bool
    {
        $t = mb_strtolower(trim((string) $teks));
        if ($t === '' || str_contains($t, 'semua')) {
            return true;
        }

        preg_match_all('/senin|selasa|rabu|kamis|jum[\'’]?at|sabtu|minggu|ahad/u', $t, $m);
        $n = [];
        foreach ($m[0] as $nama) {
            $n[] = self::NAMA_HARI[str_replace(["'", '’'], '', $nama)] ?? null;
        }
        $n = array_values(array_filter($n));

        if (! $n) {
            return true;   // tidak dikenali: anggap berlaku semua hari
        }
        if (count($n) === 2 && str_contains($t, '-')) {   // rentang, mis. Senin-Jumat
            [$a, $b] = $n;

            return $a <= $b ? ($dow >= $a && $dow <= $b) : ($dow >= $a || $dow <= $b);
        }

        return in_array($dow, $n, true);
    }
}

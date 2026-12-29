<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\MstPeriodeAkuntansi;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Schema;

class PeriodeAkuntansiService
{
    /**
     * Normalisasi input tanggal (YYYY-MM-DD) atau periode (YYYY-MM) menjadi format YYYY-MM.
     */
    public function normalizePeriode(string $tanggalOrPeriode): string
    {
        $raw = trim($tanggalOrPeriode);
        if (preg_match('/^\d{4}-\d{2}$/', $raw)) {
            return $raw;
        }

        if (preg_match('/^(\d{4}-\d{2})-\d{2}/', $raw, $matches)) {
            return $matches[1];
        }

        return Carbon::parse($raw)->format('Y-m');
    }

    /**
     * Cek apakah periode akuntansi sudah dikunci (Lock Period / Tutup Buku).
     */
    public function isLocked(string $tanggalOrPeriode): bool
    {
        if (!Schema::hasTable('mst_periode_akuntansi')) {
            return false;
        }

        $periode = $this->normalizePeriode($tanggalOrPeriode);

        return MstPeriodeAkuntansi::where('periode', $periode)
            ->where('is_locked', true)
            ->exists();
    }

    /**
     * Pastikan periode akuntansi masih terbuka; lempar Exception jika sudah dikunci.
     */
    public function assertPeriodOpen(string $tanggalOrPeriode, string $context = 'transaksi'): void
    {
        if ($this->isLocked($tanggalOrPeriode)) {
            $periode = $this->normalizePeriode($tanggalOrPeriode);
            throw new Exception("Periode akuntansi {$periode} sudah ditutup/dikunci (Lock Period). Tidak dapat melakukan {$context}.");
        }
    }
}

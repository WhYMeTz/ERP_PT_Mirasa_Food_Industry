<?php

namespace App\Services\MasterData;

use App\Models\MasterData\MstKaryawan;
use App\Services\Common\CodeGeneratorService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KaryawanService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Mengambil data mentah query builder untuk Export & PDF
     */
    public function getAllFilteredQuery($search = null, $departemen = null, $kelompok = null, $shift = null): Builder
    {
        $query = MstKaryawan::with('user.gudang')->active();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                // ILIKE: PostgreSQL tidak peka huruf besar/kecil
                $q->where('nik', 'ILIKE', "%{$search}%")
                  ->orWhere('id_absensi', 'ILIKE', "%{$search}%")
                  ->orWhere('karyawan_nm', 'ILIKE', "%{$search}%");
            });
        }

        if (!empty($departemen)) {
            $query->where('departemen_cd', $departemen);
        }

        if (!empty($kelompok)) {
            $query->where('kelompok', $kelompok);
        }

        if (!empty($shift)) {
            $query->where('shift', $shift);
        }

        return $query;
    }

    /**
     * Mengambil data berhalaman untuk Tabel Utama
     */
    public function getAllPaginated(int $perPage = 15, ?string $search = null, ?string $departemen = null, ?string $kelompok = null, ?string $shift = null): LengthAwarePaginator
    {
        $query = MstKaryawan::with('user.gudang')->active();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                // ILIKE: PostgreSQL tidak peka huruf besar/kecil
                $q->where('nik', 'ILIKE', "%{$search}%")
                  ->orWhere('id_absensi', 'ILIKE', "%{$search}%")
                  ->orWhere('karyawan_nm', 'ILIKE', "%{$search}%")
                  ->orWhere('jabatan_nm', 'ILIKE', "%{$search}%")
                  ->orWhere('email', 'ILIKE', "%{$search}%");
            });
        }

        if (!empty($departemen)) {
            $query->where('departemen_cd', $departemen);
        }

        if (!empty($kelompok)) {
            $query->where('kelompok', $kelompok);
        }

        if (!empty($shift)) {
            $query->where('shift', $shift);
        }

        return $query->orderBy('karyawan_id', 'desc')->paginate($perPage);
    }

    /**
     * Mengambil semua karyawan aktif untuk dropdown form
     */
    public function getAllActive(): Collection
    {
        return MstKaryawan::active()->orderBy('karyawan_nm', 'asc')->get();
    }

    /**
     * Mengambil satu karyawan berdasarkan ID
     */
    public function getById(int $id): MstKaryawan
    {
        return MstKaryawan::with('user.gudang')->where('karyawan_id', $id)->firstOrFail();
    }

    public function store(array $data): MstKaryawan
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['nik'])) {
                $data['nik'] = $this->codeGenerator->generate('mst_karyawan', 'nik', 'KRY-');
            }
            return MstKaryawan::create($data);
        });
    }

    public function update(int $karyawan_id, array $data): MstKaryawan
    {
        return DB::transaction(function () use ($karyawan_id, $data) {
            $karyawan = MstKaryawan::findOrFail($karyawan_id);
            $karyawan->update($data);
            return $karyawan->fresh();
        });
    }

    /**
     * Ubah satu kolom yang sama untuk banyak karyawan sekaligus (semua-atau-tidak-sama-sekali).
     * Diproses per model agar jejak audit (updated_by) tetap terisi.
     *
     * @param  array<int,int|string> $ids
     * @return int jumlah karyawan yang diubah
     */
    public function bulkUpdate(array $ids, string $field, string $value): int
    {
        return DB::transaction(function () use ($ids, $field, $value) {
            $jumlah = 0;

            MstKaryawan::active()
                ->whereIn('karyawan_id', $ids)
                ->get()
                ->each(function (MstKaryawan $karyawan) use ($field, $value, &$jumlah) {
                    $karyawan->update([$field => $value]);
                    $jumlah++;
                });

            return $jumlah;
        });
    }

    public function delete(int $karyawan_id): bool
    {
        return DB::transaction(function () use ($karyawan_id) {
            $karyawan = MstKaryawan::findOrFail($karyawan_id);
            $userId = Auth::id() ?? 'SYSTEM';

            return $karyawan->update([
                'deleted_st' => true,
                'active_st'  => false,
                'deleted_at' => now(),
                'deleted_by' => (string) $userId,
            ]);
        });
    }
}

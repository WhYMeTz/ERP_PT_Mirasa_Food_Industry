<?php

namespace App\Services\MasterData;

use App\Models\MasterData\MstGudang;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GudangService
{
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        ?\App\Models\User $user = null,
        ?string $tipe = null
    ): LengthAwarePaginator {
        $query = MstGudang::active();

        // Filter berdasarkan gudang yang diizinkan untuk user
        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                // User tidak punya akses ke gudang apapun, return empty
                return collect()->paginate($perPage);
            }
            $query->whereIn('gudang_id', $allowedGudangIds);
        }

        if (!empty($tipe)) {
            if (strcasecmp($tipe, 'Pusat') === 0) {
                $query->where(function ($q) {
                    $q->where('tipe_gudang_cd', 'ILIKE', 'Pusat')
                      ->orWhereNull('tipe_gudang_cd')
                      ->orWhere('tipe_gudang_cd', '');
                });
            } else {
                $query->where('tipe_gudang_cd', 'ILIKE', $tipe);
            }
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('gudang_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('gudang_nm', 'ILIKE', "%{$search}%")
                  ->orWhere('tipe_gudang_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('alamat_txt', 'ILIKE', "%{$search}%");
            });
        }

        return $query->orderBy('gudang_id', 'asc')->paginate($perPage);
    }

    /**
     * Mengambil seluruh data perusahaan/entitas sesuai filter & hak akses untuk Export Excel.
     */
    public function getAllForExport(
        ?string $search = null,
        ?\App\Models\User $user = null,
        ?string $tipe = null
    ): \Illuminate\Database\Eloquent\Collection {
        $query = MstGudang::active();

        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                return new \Illuminate\Database\Eloquent\Collection();
            }
            $query->whereIn('gudang_id', $allowedGudangIds);
        }

        if (!empty($tipe)) {
            if (strcasecmp($tipe, 'Pusat') === 0) {
                $query->where(function ($q) {
                    $q->where('tipe_gudang_cd', 'ILIKE', 'Pusat')
                      ->orWhereNull('tipe_gudang_cd')
                      ->orWhere('tipe_gudang_cd', '');
                });
            } else {
                $query->where('tipe_gudang_cd', 'ILIKE', $tipe);
            }
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('gudang_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('gudang_nm', 'ILIKE', "%{$search}%")
                  ->orWhere('tipe_gudang_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('alamat_txt', 'ILIKE', "%{$search}%");
            });
        }

        return $query->orderBy('gudang_id', 'asc')->get();
    }

    /**
     * Menghitung ringkasan KPI riil dari master perusahaan/entitas sesuai hak akses user.
     */
    public function getKpiStats(?\App\Models\User $user = null): array
    {
        $query = MstGudang::active()->select(['tipe_gudang_cd']);

        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                return ['total' => 0, 'pusat' => 0, 'cabang' => 0, 'anak' => 0];
            }
            $query->whereIn('gudang_id', $allowedGudangIds);
        }

        $all = $query->get();

        $total = $all->count();
        $pusat = $all->filter(function ($row) {
            $t = trim((string) $row->tipe_gudang_cd);
            return $t === '' || strcasecmp($t, 'Pusat') === 0;
        })->count();
        $cabang = $all->filter(fn ($row) => strcasecmp(trim((string) $row->tipe_gudang_cd), 'Cabang') === 0)->count();
        $anak = $all->filter(fn ($row) => strcasecmp(trim((string) $row->tipe_gudang_cd), 'Anak Perusahaan') === 0)->count();

        return compact('total', 'pusat', 'cabang', 'anak');
    }

    public function getById(int $id, ?\App\Models\User $user = null): MstGudang
    {
        // Check apakah user punya akses ke gudang ini
        if ($user && !$user->isSuperAdmin()) {
            if (!$user->canAccessGudang($id)) {
                abort(403, 'Anda tidak memiliki hak akses ke gudang ini.');
            }
        }

        return MstGudang::where('gudang_id', $id)->firstOrFail();
    }

    public function store(array $data): MstGudang
    {
        return DB::transaction(function () use ($data) {
            return MstGudang::create($data);
        });
    }

    public function update(int $id, array $data, ?\App\Models\User $user = null): MstGudang
    {
        // Check apakah user punya akses ke gudang ini
        if ($user && !$user->isSuperAdmin()) {
            if (!$user->canAccessGudang($id)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengedit gudang ini.');
            }
        }

        return DB::transaction(function () use ($id, $data) {
            $gudang = MstGudang::findOrFail($id);
            $gudang->update($data);
            return $gudang->fresh();
        });
    }

    public function delete(int $id, ?\App\Models\User $user = null): bool
    {
        // Check apakah user punya akses ke gudang ini
        if ($user && !$user->isSuperAdmin()) {
            if (!$user->canAccessGudang($id)) {
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus gudang ini.');
            }
        }

        return DB::transaction(function () use ($id) {
            $gudang = MstGudang::findOrFail($id);
            $userId = Auth::id() ?? 'SYSTEM';

            return $gudang->update([
                'deleted_st' => true,
                'active_st'  => false,
                'deleted_at' => now(),
                'deleted_by' => (string) $userId,
            ]);
        });
    }
}

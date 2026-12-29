<?php

namespace App\Services\MasterData;

use App\Models\Akuntansi\MstCoa;
use App\Models\Keuangan\MstKategoriPenerimaan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KategoriPenerimaanService
{
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        string $status = 'SEMUA'
    ): LengthAwarePaginator {
        $query = MstKategoriPenerimaan::with('coaDefault')
            ->where('deleted_st', false);

        if (!empty($search)) {
            $search = trim($search);
            $query->where(function ($q) use ($search) {
                $q->where('kode_kategori', 'ILIKE', "%{$search}%")
                    ->orWhere('nama_kategori', 'ILIKE', "%{$search}%")
                    ->orWhere('keterangan', 'ILIKE', "%{$search}%");
            });
        }

        if ($status === 'AKTIF') {
            $query->where('active_st', true);
        } elseif ($status === 'NONAKTIF') {
            $query->where('active_st', false);
        }

        return $query->orderBy('nama_kategori', 'asc')
            ->paginate($perPage);
    }

    public function getSummaryCounts(): array
    {
        $base = MstKategoriPenerimaan::where('deleted_st', false);

        return [
            'total'      => (clone $base)->count(),
            'aktif'      => (clone $base)->where('active_st', true)->count(),
            'nonaktif'   => (clone $base)->where('active_st', false)->count(),
            'coa_mapped' => (clone $base)->whereNotNull('coa_id_default')->count(),
        ];
    }

    /**
     * Daftar akun COA kredit (pendapatan, modal, pasiva/titipan) untuk pemetaan default BKM.
     */
    public function getCoaPenerimaanList(): Collection
    {
        return MstCoa::where('deleted_st', false)
            ->where('active_st', true)
            ->where(function ($q) {
                $q->whereIn('kategori_akun', ['PENDAPATAN', 'MODAL', 'EKUITAS', 'PASIVA'])
                    ->orWhere('kode_akun', 'LIKE', '2%')
                    ->orWhere('kode_akun', 'LIKE', '3%')
                    ->orWhere('kode_akun', 'LIKE', '4%')
                    ->orWhere('kode_akun', 'LIKE', '6114%')
                    ->orWhere('kode_akun', 'LIKE', '7%')
                    ->orWhere('kode_akun', 'LIKE', '8%');
            })
            ->orderBy('kode_akun', 'asc')
            ->get(['coa_id', 'kode_akun', 'nama_akun', 'kategori_akun']);
    }

    public function getById(int $id): MstKategoriPenerimaan
    {
        return MstKategoriPenerimaan::with('coaDefault')
            ->where('deleted_st', false)
            ->findOrFail($id);
    }

    public function store(array $data): MstKategoriPenerimaan
    {
        return DB::transaction(function () use ($data) {
            $userId = Auth::id() ?? 1;

            $kodeKategori = !empty($data['kode_kategori'])
                ? strtoupper(trim($data['kode_kategori']))
                : strtoupper(Str::slug($data['nama_kategori'], '_'));

            $kategori = new MstKategoriPenerimaan();
            $kategori->kode_kategori = $kodeKategori;
            $kategori->nama_kategori = trim($data['nama_kategori']);
            $kategori->coa_id_default = !empty($data['coa_id_default']) ? (int) $data['coa_id_default'] : null;
            $kategori->keterangan = !empty($data['keterangan']) ? trim($data['keterangan']) : null;
            $kategori->active_st = isset($data['active_st']) ? (bool) $data['active_st'] : true;
            $kategori->deleted_st = false;
            $kategori->version_no = 1;
            $kategori->created_by = (string) $userId;
            $kategori->updated_by = (string) $userId;
            $kategori->save();

            return $kategori->load('coaDefault');
        });
    }

    public function update(int $id, array $data): MstKategoriPenerimaan
    {
        return DB::transaction(function () use ($id, $data) {
            $userId = Auth::id() ?? 1;
            $kategori = $this->getById($id);

            $kodeKategori = !empty($data['kode_kategori'])
                ? strtoupper(trim($data['kode_kategori']))
                : $kategori->kode_kategori;

            $kategori->kode_kategori = $kodeKategori;
            $kategori->nama_kategori = trim($data['nama_kategori']);
            $kategori->coa_id_default = !empty($data['coa_id_default']) ? (int) $data['coa_id_default'] : null;
            $kategori->keterangan = !empty($data['keterangan']) ? trim($data['keterangan']) : null;

            if (array_key_exists('active_st', $data)) {
                $kategori->active_st = (bool) $data['active_st'];
            }

            $kategori->version_no = ($kategori->version_no ?? 1) + 1;
            $kategori->updated_by = (string) $userId;
            $kategori->save();

            return $kategori->load('coaDefault');
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $userId = Auth::id() ?? 1;
            $kategori = $this->getById($id);

            $kategori->deleted_st = true;
            $kategori->active_st = false;
            $kategori->deleted_by = (string) $userId;
            $kategori->deleted_at = now();
            $kategori->version_no = ($kategori->version_no ?? 1) + 1;
            $kategori->save();

            return true;
        });
    }

    public function toggleStatus(int $id): MstKategoriPenerimaan
    {
        return DB::transaction(function () use ($id) {
            $userId = Auth::id() ?? 1;
            $kategori = $this->getById($id);

            $kategori->active_st = !$kategori->active_st;
            $kategori->updated_by = (string) $userId;
            $kategori->version_no = ($kategori->version_no ?? 1) + 1;
            $kategori->save();

            return $kategori;
        });
    }
}

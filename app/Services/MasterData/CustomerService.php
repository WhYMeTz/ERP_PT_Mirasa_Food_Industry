<?php

namespace App\Services\MasterData;

use App\Models\MasterData\MstCustomer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function getAllPaginated(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return $this->filteredQuery($search)->orderBy('customer_id', 'asc')->paginate($perPage);
    }

    public function filteredQuery(?string $search = null): Builder
    {
        $query = MstCustomer::active();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_cd', 'LIKE', "%{$search}%")
                  ->orWhere('customer_nm', 'LIKE', "%{$search}%")
                  ->orWhere('alamat_txt', 'LIKE', "%{$search}%")
                  ->orWhere('wilayah', 'LIKE', "%{$search}%")
                  ->orWhere('klasifikasi', 'LIKE', "%{$search}%")
                  ->orWhere('kode_pelanggan', 'LIKE', "%{$search}%")
                  ->orWhere('kontak_no', 'LIKE', "%{$search}%");
            });
        }

        return $query;
    }

    public function getById(int $id): MstCustomer
    {
        return MstCustomer::where('customer_id', $id)->firstOrFail();
    }

    public function store(array $data): MstCustomer
    {
        return DB::transaction(function () use ($data) {
            return MstCustomer::create($data);
        });
    }

    public function update(int $id, array $data): MstCustomer
    {
        return DB::transaction(function () use ($id, $data) {
            $customer = MstCustomer::findOrFail($id);
            $customer->update($data);
            return $customer->fresh();
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $customer = MstCustomer::findOrFail($id);
            $userId = Auth::id() ?? 'SYSTEM';

            return $customer->update([
                'deleted_st' => true,
                'active_st'  => false,
                'deleted_at' => now(),
                'deleted_by' => (string) $userId,
            ]);
        });
    }
}

<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Mengambil daftar pengguna terpaginasi
     */
    public function getAllPaginated(int $perPage = 15, ?string $search = null, ?string $role = null): LengthAwarePaginator
    {
        $query = User::with(['karyawan', 'gudang', 'assignedGudangs', 'assignedLinis'])
            ->where('deleted_st', false);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                  ->orWhere('email', 'ILIKE', "%{$search}%")
                  ->orWhere('role_cd', 'ILIKE', "%{$search}%")
                  ->orWhereHas('karyawan', function ($kq) use ($search) {
                      $kq->where('karyawan_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('nik', 'ILIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($role)) {
            $query->where('role_cd', $role);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage);
    }

    /**
     * Mengambil data pengguna berdasarkan ID
     */
    public function getById(int $id): User
    {
        return User::with(['karyawan', 'gudang', 'assignedGudangs', 'assignedLinis'])->where('id', $id)->firstOrFail();
    }

    /**
     * Menyimpan akun pengguna baru beserta penugasan multi-gudang
     */
    public function store(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $gudangIds = $data['gudang_ids'] ?? null;
            $liniIds = $data['lini_ids'] ?? null;
            unset($data['gudang_ids'], $data['lini_ids']);

            if (request()->hasFile('signature_file') && request()->file('signature_file')->isValid()) {
                $file = request()->file('signature_file');
                $filename = 'sig_user_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('images/signatures'), $filename);
                $data['signature_path'] = $filename;
            } elseif (array_key_exists('signature_path', $data) && empty($data['signature_path'])) {
                $data['signature_path'] = null;
            }
            unset($data['signature_file']);

            $rawPassword = $data['password'];
            $data['password_plain'] = \Illuminate\Support\Facades\Crypt::encryptString($rawPassword);
            $data['password'] = Hash::make($rawPassword);
            $data['active_st'] = true;
            $data['deleted_st'] = false;

            $user = User::create($data);

            if ($gudangIds !== null) {
                $this->syncUserGudangs($user, ['gudang_ids' => $gudangIds]);
            } elseif (!empty($user->gudang_id)) {
                $this->syncUserGudangs($user, ['gudang_id' => $user->gudang_id]);
            }

            if ($liniIds !== null) {
                $this->syncUserLinis($user, $liniIds);
            }

            return $user->fresh(['karyawan', 'gudang', 'assignedGudangs', 'assignedLinis']);
        });
    }

    /**
     * Hitung jumlah akun Super Administrator aktif di sistem
     */
    public function countActiveSuperAdmins(): int
    {
        return User::where('role_cd', 'SUPERADMIN')
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->count();
    }

    /**
     * Memperbarui akun pengguna dan sinkronisasi hak gudang
     */
    public function update(int $id, array $data): User
    {
        return DB::transaction(function () use ($id, $data) {
            $user = User::findOrFail($id);

            $newRoleCd = isset($data['role_cd']) ? strtoupper(trim((string) $data['role_cd'])) : $user->role_cd;
            if ($user->role_cd === 'SUPERADMIN' && $newRoleCd !== 'SUPERADMIN' && $this->countActiveSuperAdmins() <= 1) {
                throw new \InvalidArgumentException('Peran Super Administrator terakhir tidak dapat diubah karena sistem wajib memiliki minimal satu Super Administrator aktif.');
            }

            $gudangIds = $data['gudang_ids'] ?? null;
            $liniIds = array_key_exists('lini_ids', $data) ? ($data['lini_ids'] ?? []) : null;
            unset($data['gudang_ids'], $data['lini_ids']);

            if (request()->hasFile('signature_file') && request()->file('signature_file')->isValid()) {
                $file = request()->file('signature_file');
                $filename = 'sig_user_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('images/signatures'), $filename);
                $data['signature_path'] = $filename;
            } elseif (array_key_exists('signature_path', $data)) {
                if (empty($data['signature_path']) || $data['signature_path'] === '__DELETE__') {
                    $data['signature_path'] = null;
                }
            }
            unset($data['signature_file']);

            // Update password hanya jika diisi
            if (!empty($data['password'])) {
                $rawPassword = $data['password'];
                $data['password_plain'] = \Illuminate\Support\Facades\Crypt::encryptString($rawPassword);
                $data['password'] = Hash::make($rawPassword);
            } else {
                unset($data['password']);
                unset($data['password_plain']);
            }

            $user->update($data);

            if ($gudangIds !== null) {
                $this->syncUserGudangs($user, ['gudang_ids' => $gudangIds]);
            } elseif (array_key_exists('gudang_id', $data)) {
                $this->syncUserGudangs($user, ['gudang_id' => $data['gudang_id']]);
            }

            if ($liniIds !== null) {
                $this->syncUserLinis($user, $liniIds);
            }

            return $user->fresh(['karyawan', 'gudang', 'assignedGudangs', 'assignedLinis']);
        });
    }

    /**
     * Sinkronisasi relasi multi-gudang (sys_user_gudang)
     */
    protected function syncUserGudangs(User $user, array $data): void
    {
        if (isset($data['gudang_ids'])) {
            $gudangIds = array_values(array_filter(array_map('intval', (array) $data['gudang_ids'])));
            $syncData = [];
            $first = true;
            foreach ($gudangIds as $gid) {
                $syncData[$gid] = [
                    'is_primary' => $first,
                    'active_st'  => true,
                    'deleted_st' => false,
                ];
                $first = false;
            }
            $user->assignedGudangs()->sync($syncData);

            // Perbarui users.gudang_id untuk kompatibilitas legacy
            if (!empty($gudangIds)) {
                if (!in_array($user->gudang_id, $gudangIds)) {
                    $user->gudang_id = $gudangIds[0];
                    $user->save();
                }
            } else {
                $user->gudang_id = null;
                $user->save();
            }
        } elseif (isset($data['gudang_id'])) {
            $gudangId = !empty($data['gudang_id']) ? (int) $data['gudang_id'] : null;
            if ($gudangId) {
                $user->assignedGudangs()->sync([
                    $gudangId => [
                        'is_primary' => true,
                        'active_st'  => true,
                        'deleted_st' => false,
                    ]
                ]);
            } else {
                $user->assignedGudangs()->detach();
            }
        }
    }

    /**
     * Sinkronisasi relasi penugasan lini produksi (sys_user_lini)
     */
    protected function syncUserLinis(User $user, array $liniIds): void
    {
        $cleanIds = array_values(array_filter(array_map('intval', $liniIds)));
        if (empty($cleanIds)) {
            $user->assignedLinis()->detach();
            return;
        }

        $syncData = [];
        foreach ($cleanIds as $lid) {
            $syncData[$lid] = [
                'active_st'  => true,
                'deleted_st' => false,
            ];
        }
        $user->assignedLinis()->sync($syncData);
    }

    /**
     * Toggle status aktif/nonaktif akun pengguna dengan proteksi akun sendiri & Super Administrator terakhir
     */
    public function toggleStatus(int $id): User
    {
        return DB::transaction(function () use ($id) {
            $user = User::where('deleted_st', false)->findOrFail($id);
            $nextStatus = !$user->active_st;

            if (!$nextStatus) {
                if (auth()->id() !== null && (int) auth()->id() === (int) $user->id) {
                    throw new \InvalidArgumentException('Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif login.');
                }

                if ($user->role_cd === 'SUPERADMIN' && $this->countActiveSuperAdmins() <= 1) {
                    throw new \InvalidArgumentException('Super Administrator terakhir tidak dapat dinonaktifkan agar akses sistem tidak terkunci.');
                }
            }

            $user->update([
                'active_st' => $nextStatus,
            ]);

            return $user->fresh();
        });
    }

    /**
     * Menghapus akun pengguna (Soft Delete) dengan proteksi akun aktif & Super Administrator terakhir
     */
    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $user = User::findOrFail($id);

            if (auth()->id() !== null && (int) auth()->id() === (int) $user->id) {
                throw new \InvalidArgumentException('Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif login.');
            }

            if ($user->role_cd === 'SUPERADMIN' && $this->countActiveSuperAdmins() <= 1) {
                throw new \InvalidArgumentException('Super Administrator terakhir tidak dapat dinonaktifkan agar akses sistem tidak terkunci.');
            }

            return $user->update([
                'deleted_st' => true,
                'active_st'  => false,
            ]);
        });
    }

    /**
     * Mengambil daftar pilihan role secara dinamis dari tabel sys_roles
     */
    public function getAvailableRoles(): array
    {
        return app(RoleService::class)->getRolesForSelect();
    }
}

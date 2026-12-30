<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreUserRequest;
use App\Http\Requests\Auth\UpdateUserRequest;
use App\Models\MasterData\MstGudang;
use App\Services\Auth\UserService;
use App\Services\MasterData\KaryawanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService,
        protected KaryawanService $karyawanService
    ) {}

    public function index(Request $request, \App\Services\Auth\PermissionService $permissionService, \App\Services\Auth\RoleService $roleService): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $search = $request->input('search');
        $role = $request->input('role');

        $userList = $this->userService->getAllPaginated($perPage, $search, $role);
        $karyawanList = $this->karyawanService->getAllActive();
        $gudangList = MstGudang::active()->orderBy('gudang_nm')->get();
        $liniList = \App\Models\MasterData\MstLiniProduksi::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('lini_id')
            ->get();
        $roleList = $this->userService->getAvailableRoles();
        $allRoles = $roleService->getAllRoles();
        $matrix = $permissionService->getPermissionMatrix();
        $modules = \App\Services\Auth\PermissionService::MODULES;

        $activeUsersQuery = \App\Models\User::where('deleted_st', false);
        $totalActiveUsers = (clone $activeUsersQuery)->where('active_st', true)->count();
        $assignedUsersCount = (clone $activeUsersQuery)
            ->where('active_st', true)
            ->where(function ($q) {
                $q->where('role_cd', 'SUPERADMIN')
                  ->orWhereNotNull('gudang_id')
                  ->orWhereHas('assignedGudangs');
            })
            ->count();
        $userStats = [
            'total_akun'       => $totalActiveUsers,
            'total_peran'      => $allRoles->count(),
            'sudah_ditugaskan' => $assignedUsersCount,
            'belum_ditugaskan' => max(0, $totalActiveUsers - $assignedUsersCount),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data pengguna sistem berhasil diambil.',
                'data'    => $userList,
            ]);
        }

        $activeSuperAdminCount = $this->userService->countActiveSuperAdmins();

        return view('master_data.user.index', compact(
            'userList', 'karyawanList', 'gudangList', 'liniList', 'roleList', 'allRoles', 'search', 'role',
            'matrix', 'modules', 'userStats', 'activeSuperAdminCount'
        ));
    }

    public function store(StoreUserRequest $request): RedirectResponse|JsonResponse
    {
        $user = $this->userService->store($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => "Akun pengguna {$user->name} berhasil dibuat.",
                'data'    => $user,
            ], 201);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun pengguna {$user->name} berhasil dibuat dengan role {$user->role_cd}.");
    }

    public function update(UpdateUserRequest $request, $id = null): RedirectResponse|JsonResponse
    {
        $userId = (int) ($request->route('pengguna_sistem') ?? $id ?? $request->input('id'));

        try {
            $user = $this->userService->update($userId, $request->validated());
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->route('admin.users.index')
                ->with('error', $e->getMessage());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => "Data akun {$user->name} berhasil diperbarui.",
                'data'    => $user,
            ]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Data akun pengguna {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $user = $this->userService->toggleStatus($id);
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->route('admin.users.index')
                ->with('error', $e->getMessage());
        }

        $statusLabel = $user->active_st ? 'diaktifkan' : 'dinonaktifkan';
        $totalActiveUsers = \App\Models\User::where('deleted_st', false)->where('active_st', true)->count();

        if ($request->wantsJson()) {
            return response()->json([
                'status'             => 'success',
                'message'            => "Akun {$user->name} berhasil {$statusLabel}.",
                'active_st'          => (bool) $user->active_st,
                'total_active_users' => $totalActiveUsers,
            ]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun {$user->name} berhasil {$statusLabel}.");
    }

    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $this->userService->delete($id);
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->route('admin.users.index')
                ->with('error', $e->getMessage());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Akun pengguna berhasil dinonaktifkan.',
            ]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil dinonaktifkan.');
    }

    /**
     * Tampilkan detail lengkap akun pengguna untuk modal popup
     * Kata sandi akun HANYA didekripsi jika pengakses adalah Superadmin
     */
    public function show(Request $request, $id = null, ?\App\Services\Auth\PermissionService $permissionService = null): JsonResponse
    {
        $userId = (int) ($request->route('pengguna_sistem') ?? $id ?? $request->input('id'));
        $user = $this->userService->getById($userId);
        $permissionService = $permissionService ?? app(\App\Services\Auth\PermissionService::class);
        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;

        $passwordPlain = null;
        if ($isSuperAdmin) {
            if (!empty($user->password_plain)) {
                try {
                    $passwordPlain = \Illuminate\Support\Facades\Crypt::decryptString($user->password_plain);
                } catch (\Throwable $e) {
                    $passwordPlain = 'password123';
                }
            } else {
                $passwordPlain = 'password123';
            }
        }

        // Ambil izin role & kelompokkan secara dinamis berdasarkan PermissionService::MODULE_GROUPS
        $rawPermissions = $permissionService->getPermissionsForRole($user->role_cd);
        $allowedLookup = array_flip($rawPermissions);
        $validPermissions = [];
        $permissionGroups = [];

        foreach (\App\Services\Auth\PermissionService::MODULE_GROUPS as $group) {
            $groupFeatures = [];
            $groupPermCount = 0;

            foreach ($group['modules'] ?? [] as $subMod) {
                $activeActions = [];
                foreach ($subMod['actions'] ?? [] as $actType => $actInfo) {
                    $key = $actInfo['key'] ?? '';
                    if ($key !== '' && isset($allowedLookup[$key])) {
                        $validPermissions[] = $key;
                        $groupPermCount++;
                        $shortLabel = match ($actType) {
                            'view'   => 'Lihat',
                            'create' => 'Tambah',
                            'edit'   => 'Edit',
                            'delete' => 'Hapus',
                            default  => (string) ($actInfo['label'] ?? $key),
                        };
                        $activeActions[] = $shortLabel;
                    }
                }

                if (!empty($activeActions)) {
                    $groupFeatures[] = [
                        'label'   => (string) ($subMod['label'] ?? ''),
                        'actions' => $activeActions,
                    ];
                }
            }

            if (!empty($groupFeatures)) {
                $permissionGroups[] = [
                    'title'    => (string) ($group['group_title'] ?? ''),
                    'count'    => $groupPermCount,
                    'features' => $groupFeatures,
                ];
            }
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Detail akun berhasil dimuat.',
            'data'    => [
                'id'                => $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'role_cd'           => $user->role_cd,
                'role_desc'         => app(\App\Services\Auth\RoleService::class)->getRolesForSelect()[$user->role_cd] ?? $user->role_cd,
                'active_st'         => (bool) $user->active_st,
                'karyawan'          => $user->karyawan ? [
                    'id'         => $user->karyawan->karyawan_id,
                    'nik'        => $user->karyawan->nik,
                    'nama'       => $user->karyawan->karyawan_nm,
                    'departemen' => $user->karyawan->departemen_cd,
                ] : null,
                'gudangs'           => $user->assignedGudangs->map(fn($g) => [
                    'id'   => $g->gudang_id,
                    'kode' => $g->gudang_cd,
                    'nama' => $g->display_name ?? $g->gudang_nm,
                ]),
                'default_gudang'    => $user->gudang ? ($user->gudang->display_name ?? $user->gudang->gudang_nm) : null,
                'created_at'        => $user->created_at?->format('d M Y H:i') ?? '-',
                'updated_at'        => $user->updated_at?->format('d M Y H:i') ?? '-',
                'signature_path'    => $user->signature_path,
                'signature_url'     => $user->signature_url,
                'can_view_password' => $isSuperAdmin,
                'password'          => $passwordPlain,
                'permissions'       => array_values(array_unique($validPermissions)),
                'permission_groups' => $permissionGroups,
            ],
        ]);
    }

    /**
     * Tampilkan antarmuka pengaturan matriks hak akses per role
     */
    public function permissions(Request $request, \App\Services\Auth\PermissionService $permissionService, \App\Services\Auth\RoleService $roleService): View
    {
        $matrix = $permissionService->getPermissionMatrix();
        $modules = \App\Services\Auth\PermissionService::MODULES;
        $allRoles = $roleService->getAllRoles();

        $requestedRole = strtoupper(trim((string) $request->query('role', '')));
        $roleKeys = array_keys($matrix);
        $selectedRoleCd = ($requestedRole !== '' && isset($matrix[$requestedRole]))
            ? $requestedRole
            : ($roleKeys[0] ?? null);

        return view('master_data.user.permissions', compact('matrix', 'modules', 'allRoles', 'selectedRoleCd'));
    }

    /**
     * Simpan perubahan hak akses per role yang diatur Superadmin
     */
    public function updatePermissions(Request $request, \App\Services\Auth\PermissionService $permissionService): RedirectResponse
    {
        $validRoles = array_keys($permissionService->getPermissionMatrix());
        $validKeys = \App\Services\Auth\PermissionService::getAllPermissionKeys();
        $singleRole = strtoupper(trim((string) $request->input('single_role', '')));
        $redirectTo = $request->input('redirect_to');
        $updatedBy = auth()->user()?->name ?? 'SUPERADMIN';

        if ($singleRole !== '') {
            $request->merge(['single_role' => $singleRole]);

            $validated = $request->validate([
                'single_role'   => ['required', 'string', Rule::in($validRoles)],
                'permissions'   => ['nullable', 'array'],
                'permissions.*' => ['string', Rule::in($validKeys)],
                'redirect_to'   => ['nullable', 'string', 'in:permissions,index'],
            ], [
                'single_role.required' => 'Peran yang akan diubah wajib dipilih.',
                'single_role.in'       => 'Peran tidak valid atau hak akses Super Administrator tidak dapat diubah.',
                'permissions.array'    => 'Format daftar izin tidak valid.',
                'permissions.*.in'     => 'Terdapat kunci izin yang tidak terdaftar pada sistem.',
            ]);

            $allowedForRole = array_values(array_unique($validated['permissions'] ?? []));
            $permissionService->updateRolePermissions($validated['single_role'], $allowedForRole, $updatedBy);

            if ($redirectTo === 'permissions') {
                return redirect()
                    ->route('admin.users.permissions', ['role' => $validated['single_role']])
                    ->with('success', "Hak akses untuk peran '{$validated['single_role']}' berhasil diperbarui (" . count($allowedForRole) . ' izin aktif).');
            }

            return redirect()
                ->route('admin.users.index')
                ->with('success', "Hak akses untuk peran '{$validated['single_role']}' berhasil diperbarui (" . count($allowedForRole) . ' izin aktif).');
        }

        $validated = $request->validate([
            'permissions'     => ['nullable', 'array'],
            'permissions.*'   => ['nullable', 'array'],
            'permissions.*.*' => ['string', Rule::in($validKeys)],
        ], [
            'permissions.array'      => 'Format matriks hak akses tidak valid.',
            'permissions.*.*.in'     => 'Terdapat kunci izin yang tidak terdaftar pada sistem.',
        ]);

        $permissionsData = $validated['permissions'] ?? [];

        foreach ($validRoles as $roleCd) {
            $allowedForRole = array_values(array_unique($permissionsData[$roleCd] ?? []));
            $permissionService->updateRolePermissions($roleCd, $allowedForRole, $updatedBy);
        }

        return redirect()
            ->route('admin.users.permissions')
            ->with('success', 'Pengaturan hak akses peran berhasil diperbarui dan langsung aktif!');
    }
}

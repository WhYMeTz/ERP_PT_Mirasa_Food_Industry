<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreSatuanRequest;
use App\Http\Requests\MasterData\UpdateSatuanRequest;
use App\Services\MasterData\SatuanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SatuanController extends Controller
{
    /**
     * Injeksi dependensi SatuanService via Constructor.
     */
    public function __construct(
        protected SatuanService $satuanService
    ) {}

    /**
     * Menampilkan daftar master satuan.
     */
    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $search = $request->input('search');

        $satuans = $this->satuanService->getAllPaginated($perPage, $search);

        // Resolve numeric user IDs pada created_by/updated_by menjadi nama user
        $actorIds = collect($satuans->items())
            ->flatMap(fn ($s) => [$s->updated_by, $s->created_by])
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values();
        $actorNameMap = $actorIds->isNotEmpty()
            ? \App\Models\User::whereIn('id', $actorIds)->pluck('name', 'id')->toArray()
            : [];

        $totalSatuan = \App\Models\MasterData\MstSatuan::where('deleted_st', false)
            ->where('active_st', true)
            ->count();
        $dipakaiBarang = \App\Models\MasterData\MstBarang::where('deleted_st', false)
            ->where('active_st', true)
            ->whereNotNull('satuan_dasar_id')
            ->distinct('satuan_dasar_id')
            ->count('satuan_dasar_id');
        $totalBarangAktif = \App\Models\MasterData\MstBarang::where('deleted_st', false)
            ->where('active_st', true)
            ->count();

        $satuanStats = [
            'total'          => $totalSatuan,
            'dipakai_barang' => $dipakaiBarang,
            'belum_dipakai'  => max(0, $totalSatuan - $dipakaiBarang),
            'total_barang'   => $totalBarangAktif,
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data master satuan berhasil diambil.',
                'data'    => $satuans,
            ]);
        }

        return view('master_data.satuan.index', compact('satuans', 'search', 'satuanStats', 'actorNameMap'));
    }

    /**
     * Menampilkan form input satuan baru.
     */
    public function create(): View
    {
        return view('master_data.satuan.create');
    }

    /**
     * Menyimpan data satuan baru via StoreSatuanRequest.
     */
    public function store(StoreSatuanRequest $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canCreateMasterSatuan(), 403, 'Anda tidak memiliki hak akses untuk menambah data satuan.');

        $satuan = $this->satuanService->store($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data satuan baru berhasil disimpan.',
                'data'    => $satuan,
            ], 201);
        }

        return redirect()
            ->route('master.satuan.index')
            ->with('success', 'Data satuan baru berhasil disimpan.');
    }

    /**
     * Menampilkan form edit data satuan.
     */
    public function edit(int $id): View
    {
        abort_unless(auth()->user()->canEditMasterSatuan(), 403, 'Anda tidak memiliki hak akses untuk mengedit data satuan.');

        $satuan = $this->satuanService->getById($id);

        return view('master_data.satuan.edit', compact('satuan'));
    }

    /**
     * Memperbarui data satuan via UpdateSatuanRequest.
     */
    public function update(UpdateSatuanRequest $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canEditMasterSatuan(), 403, 'Anda tidak memiliki hak akses untuk mengedit data satuan.');

        $satuan = $this->satuanService->update($id, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data satuan berhasil diperbarui.',
                'data'    => $satuan,
            ]);
        }

        return redirect()
            ->route('master.satuan.index')
            ->with('success', 'Data satuan berhasil diperbarui.');
    }

    /**
     * Mengubah status aktif / nonaktif master satuan via AJAX atau form.
     */
    public function toggleStatus(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canEditMasterSatuan(), 403, 'Anda tidak memiliki hak akses untuk mengubah status satuan.');

        $satuan = $this->satuanService->toggleStatus($id);
        $statusText = $satuan->active_st ? 'diaktifkan kembali' : 'dinonaktifkan';
        $activeCount = \App\Models\MasterData\MstSatuan::where('deleted_st', false)
            ->where('active_st', true)
            ->count();

        if ($request->wantsJson()) {
            return response()->json([
                'status'       => 'success',
                'message'      => "Satuan '{$satuan->satuan_cd} - {$satuan->satuan_nm}' berhasil {$statusText}.",
                'active_st'    => (bool) $satuan->active_st,
                'active_count' => $activeCount,
            ]);
        }

        return redirect()
            ->route('master.satuan.index')
            ->with('success', "Satuan '{$satuan->satuan_cd}' berhasil {$statusText}.");
    }

    /**
     * Menghapus (Soft Delete) data satuan.
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canDeleteMasterSatuan(), 403, 'Anda tidak memiliki hak akses untuk menonaktifkan data satuan.');

        $this->satuanService->delete($id);

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data satuan berhasil dinonaktifkan.',
                'data'    => null,
            ]);
        }

        return redirect()
            ->route('master.satuan.index')
            ->with('success', 'Data satuan berhasil dinonaktifkan.');
    }
}

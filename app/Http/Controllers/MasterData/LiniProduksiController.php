<?php

namespace App\Http\Controllers\MasterData;

use App\Exports\Produksi\LiniProduksiExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreLiniProduksiRequest;
use App\Http\Requests\MasterData\UpdateLiniProduksiRequest;
use App\Services\MasterData\LiniProduksiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LiniProduksiController extends Controller
{
    /**
     * Injeksi dependensi LiniProduksiService via Constructor.
     */
    public function __construct(
        protected LiniProduksiService $liniService
    ) {}

    /**
     * Menampilkan daftar master lini produksi / tujuan.
     */
    public function index(Request $request): View|JsonResponse
    {
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, [10, 15, 25, 50, 100], true) ? $requestedPerPage : 15;
        $search = $request->input('search');
        $kategori = $request->input('kategori');
        $status = $request->input('status');

        $liniList = $this->liniService->getAllPaginated($perPage, $search, $kategori, $status);
        $kpiStats = $this->liniService->getKpiStats();

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data master lini produksi berhasil diambil.',
                'data'    => $liniList,
                'kpi'     => $kpiStats,
            ]);
        }

        return view('master_data.lini_produksi.index', compact('liniList', 'search', 'kategori', 'status', 'perPage', 'kpiStats'));
    }

    /**
     * Export data master lini produksi ke format Excel (.xlsx) sesuai filter aktif.
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $items = $this->liniService->getAllForExport(
            $request->input('search'),
            $request->input('kategori'),
            $request->input('status')
        );

        $rows = [];
        foreach ($items as $idx => $item) {
            $katUpper = strtoupper((string) $item->kategori_lini);
            $katLabel = str_contains($katUpper, 'WIP')
                ? 'Work In Progress (WIP)'
                : ((str_contains($katUpper, 'FG') || str_contains($katUpper, 'FINISH'))
                    ? 'Finish Good (FG)'
                    : ($item->kategori_lini ?: '-'));

            $rows[] = [
                $idx + 1,
                $item->lini_cd,
                $item->lini_nm,
                $katLabel,
                $item->tipe_batch === 'IFM' ? 'Shift & Karton (IFM)' : 'Standar Tanggal',
                $item->keterangan ?: '-',
                $item->active_st ? 'Aktif' : 'Nonaktif',
            ];
        }

        $filename = 'Master_Lini_Produksi_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new LiniProduksiExport($rows), $filename);
    }

    /**
     * Menampilkan form input lini produksi baru.
     */
    public function create(): View
    {
        abort_unless(auth()->user()->canCreateMasterLiniProduksi(), 403, 'Anda tidak memiliki hak akses untuk menambah data lini produksi.');

        return view('master_data.lini_produksi.create');
    }

    /**
     * Menyimpan data lini produksi baru.
     */
    public function store(StoreLiniProduksiRequest $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canCreateMasterLiniProduksi(), 403, 'Anda tidak memiliki hak akses untuk menambah data lini produksi.');

        $lini = $this->liniService->store($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data lini produksi baru berhasil disimpan.',
                'data'    => $lini,
            ], 201);
        }

        return redirect()
            ->route('master.lini_produksi.index')
            ->with('success', 'Data lini produksi baru berhasil disimpan.');
    }

    /**
     * Menampilkan form edit data lini produksi.
     */
    public function edit(int $id): View
    {
        abort_unless(auth()->user()->canEditMasterLiniProduksi(), 403, 'Anda tidak memiliki hak akses untuk mengedit data lini produksi.');

        $lini = $this->liniService->getById($id);

        return view('master_data.lini_produksi.edit', compact('lini'));
    }

    /**
     * Memperbarui data lini produksi.
     */
    public function update(UpdateLiniProduksiRequest $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canEditMasterLiniProduksi(), 403, 'Anda tidak memiliki hak akses untuk mengedit data lini produksi.');

        $lini = $this->liniService->update($id, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data lini produksi berhasil diperbarui.',
                'data'    => $lini,
            ]);
        }

        return redirect()
            ->route('master.lini_produksi.index')
            ->with('success', 'Data lini produksi berhasil diperbarui.');
    }

    /**
     * Menghapus (Soft Delete) data lini produksi.
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canDeleteMasterLiniProduksi(), 403, 'Anda tidak memiliki hak akses untuk menonaktifkan data lini produksi.');

        $this->liniService->delete($id);

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data lini produksi berhasil dinonaktifkan.',
                'data'    => null,
            ]);
        }

        return redirect()
            ->route('master.lini_produksi.index')
            ->with('success', 'Data lini produksi berhasil dinonaktifkan.');
    }

    /**
     * Mengubah status aktif / nonaktif (toggle) lini produksi via AJAX / Form.
     */
    public function toggleStatus(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canEditMasterLiniProduksi(), 403, 'Anda tidak memiliki hak akses untuk mengubah status lini produksi.');

        $lini = $this->liniService->toggleStatus($id);
        $statusText = $lini->active_st ? 'diaktifkan' : 'dinonaktifkan';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'   => true,
                'message'   => "Lini produksi '{$lini->lini_nm}' berhasil {$statusText}.",
                'active_st' => (bool) $lini->active_st,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', "Status lini produksi '{$lini->lini_nm}' berhasil {$statusText}.");
    }
}

<?php

namespace App\Http\Controllers\MasterData;

use App\Exports\MasterData\PerusahaanExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreGudangRequest;
use App\Http\Requests\MasterData\UpdateGudangRequest;
use App\Services\Common\CodeGeneratorService;
use App\Services\MasterData\GudangService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GudangController extends Controller
{
    public function __construct(
        protected GudangService $gudangService,
        protected CodeGeneratorService $codeGeneratorService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        abort_unless($request->user()->canAccessPerusahaan(), 403, 'Anda tidak memiliki hak akses untuk melihat master perusahaan.');

        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, [10, 15, 25, 50, 100], true) ? $requestedPerPage : 15;
        $search = $request->input('search');
        $tipe = $request->input('tipe');

        // Pass user untuk filter berdasarkan assigned gudang
        $gudangs = $this->gudangService->getAllPaginated($perPage, $search, $request->user(), $tipe);
        $kpiStats = $this->gudangService->getKpiStats($request->user());
        $nextGudangCode = $this->codeGeneratorService->generateGudangCode();
        $existingEntities = $this->gudangService->getExistingEntities($request->user());

        if ($request->wantsJson()) {
            return response()->json([
                'status'            => 'success',
                'message'           => 'Data master perusahaan berhasil diambil.',
                'data'              => $gudangs,
                'kpi'               => $kpiStats,
                'next_code'         => $nextGudangCode,
                'existing_entities' => $existingEntities,
            ]);
        }

        return view('master_data.perusahaan.index', compact(
            'gudangs',
            'search',
            'tipe',
            'perPage',
            'kpiStats',
            'nextGudangCode',
            'existingEntities'
        ));
    }

    /**
     * Export data master perusahaan & entitas bisnis ke format Excel (.xlsx).
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()->canAccessPerusahaan(), 403, 'Anda tidak memiliki hak akses untuk mengekspor master perusahaan.');

        $items = $this->gudangService->getAllForExport(
            $request->input('search'),
            $request->user(),
            $request->input('tipe')
        );

        $rows = [];
        foreach ($items as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item->gudang_cd,
                $item->gudang_nm,
                $item->tipe_gudang_cd ?: 'Pusat',
                $item->alamat_txt ?: '-',
                $item->telepon ?: '-',
            ];
        }

        $filename = 'Master_Perusahaan_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new PerusahaanExport($rows), $filename);
    }

    public function store(StoreGudangRequest $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canCreateMasterPerusahaan(), 403, 'Anda tidak memiliki hak akses untuk menambah entitas perusahaan.');

        $gudang = $this->gudangService->store($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data entitas perusahaan berhasil disimpan.',
                'data'    => $gudang,
            ], 201);
        }

        return redirect()
            ->route('master.perusahaan.index')
            ->with('success', 'Data entitas perusahaan berhasil disimpan.');
    }

    public function update(UpdateGudangRequest $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canEditMasterPerusahaan(), 403, 'Anda tidak memiliki hak akses untuk mengedit entitas perusahaan.');

        // Pass user untuk authorization check
        $gudang = $this->gudangService->update($id, $request->validated(), $request->user());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data entitas perusahaan berhasil diperbarui.',
                'data'    => $gudang,
            ]);
        }

        return redirect()
            ->route('master.perusahaan.index')
            ->with('success', 'Data entitas perusahaan berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canDeleteMasterPerusahaan(), 403, 'Anda tidak memiliki hak akses untuk menonaktifkan entitas perusahaan.');

        // Pass user untuk authorization check
        $this->gudangService->delete($id, $request->user());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Entitas perusahaan berhasil dinonaktifkan.',
                'data'    => null,
            ]);
        }

        return redirect()
            ->route('master.perusahaan.index')
            ->with('success', 'Entitas perusahaan berhasil dinonaktifkan.');
    }
}

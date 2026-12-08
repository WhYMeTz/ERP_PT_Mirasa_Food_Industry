<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreJenisSupplierRequest;
use App\Models\MasterData\MstJenisSupplier;
use App\Models\MasterData\MstSupplier;
use App\Http\Requests\MasterData\StoreSupplierRequest;
use App\Http\Requests\MasterData\UpdateSupplierRequest;
use App\Services\Common\CodeGeneratorService;
use App\Services\MasterData\JenisSupplierService;
use App\Services\MasterData\SupplierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function __construct(
        protected SupplierService $supplierService,
        protected JenisSupplierService $jenisSupplierService,
        protected CodeGeneratorService $codeGeneratorService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $search = $request->input('search');

        $suppliers = $this->supplierService->getAllPaginated($perPage, $search, $request->only(['jenis', 'kota', 'top']));
        $kotaList = MstSupplier::active()->whereNotNull('kota_nm')->distinct()->orderBy('kota_nm')->pluck('kota_nm');
        $topList = MstSupplier::active()->whereNotNull('top_hari')->distinct()->orderBy('top_hari')->pluck('top_hari');
        $jenisSupplierList = $this->jenisSupplierService->getAllActive();
        $nextSupplierCode = $this->codeGeneratorService->generateSupplierCode();

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data master supplier berhasil diambil.',
                'data'    => $suppliers,
                'next_code' => $nextSupplierCode,
            ]);
        }

        return view('master_data.supplier.index', compact('suppliers', 'search', 'jenisSupplierList', 'nextSupplierCode', 'kotaList', 'topList'));
    }

    public function store(StoreSupplierRequest $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canCreateMasterSupplier(), 403, 'Anda tidak memiliki hak akses untuk menambah master supplier.');

        $supplier = $this->supplierService->store($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data supplier berhasil disimpan.',
                'data'    => $supplier,
            ], 201);
        }

        return redirect()
            ->route('master.supplier.index')
            ->with('success', 'Data supplier berhasil disimpan.');
    }

    public function storeJenis(StoreJenisSupplierRequest $request): JsonResponse
    {
        abort_unless($request->user()->canCreateMasterSupplier() || $request->user()->canEditMasterSupplier(), 403, 'Anda tidak memiliki hak akses untuk menambah jenis supplier.');

        $jenis = MstJenisSupplier::create($request->validated() + ['active_st' => true, 'deleted_st' => false]);

        return response()->json(['status' => 'success', 'data' => $jenis], 201);
    }

    public function update(UpdateSupplierRequest $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canEditMasterSupplier(), 403, 'Anda tidak memiliki hak akses untuk mengedit master supplier.');

        $supplier = $this->supplierService->update($id, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data supplier berhasil diperbarui.',
                'data'    => $supplier,
            ]);
        }

        return redirect()
            ->route('master.supplier.index')
            ->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canDeleteMasterSupplier(), 403, 'Anda tidak memiliki hak akses untuk menonaktifkan master supplier.');

        $this->supplierService->delete($id);

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data supplier berhasil dinonaktifkan.',
                'data'    => null,
            ]);
        }

        return redirect()
            ->route('master.supplier.index')
            ->with('success', 'Data supplier berhasil dinonaktifkan.');
    }
}

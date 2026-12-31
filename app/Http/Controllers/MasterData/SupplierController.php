<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreJenisSupplierRequest;
use App\Http\Requests\MasterData\StoreSupplierRequest;
use App\Http\Requests\MasterData\UpdateSupplierRequest;
use App\Models\Gudang\DatPoHdr;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\MasterData\MstJenisSupplier;
use App\Models\MasterData\MstSupplier;
use App\Models\User;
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
        $allowedPerPage = [10, 15, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 15;
        }

        $search = $request->input('search');
        $filters = $request->only(['jenis', 'kota', 'top', 'status']);
        if (!isset($filters['status']) || $filters['status'] === '') {
            $filters['status'] = 'aktif';
        }

        $suppliers = $this->supplierService->getAllPaginated($perPage, $search, $filters);
        $metrics = $this->supplierService->getMetrics();

        $kotaList = MstSupplier::where('deleted_st', false)
            ->whereNotNull('kota_nm')
            ->where('kota_nm', '!=', '')
            ->distinct()
            ->orderBy('kota_nm')
            ->pluck('kota_nm');

        $topList = MstSupplier::where('deleted_st', false)
            ->whereNotNull('top_hari')
            ->distinct()
            ->orderBy('top_hari')
            ->pluck('top_hari');

        $jenisSupplierList = $this->jenisSupplierService->getAllActive();
        $nextSupplierCode = $this->codeGeneratorService->generateSupplierCode();

        if ($request->boolean('ajax_refresh')) {
            return response()->json([
                'status'     => 'success',
                'table_html' => view('master_data.supplier.partials.table-content', compact(
                    'suppliers',
                    'perPage',
                    'search',
                    'filters'
                ))->render(),
                'total'      => $suppliers->total(),
                'metrics'    => $metrics,
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data master supplier berhasil diambil.',
                'data'    => $suppliers,
                'metrics' => $metrics,
            ]);
        }

        return view('master_data.supplier.index', compact(
            'suppliers',
            'search',
            'filters',
            'perPage',
            'jenisSupplierList',
            'kotaList',
            'topList',
            'metrics',
            'nextSupplierCode'
        ));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->canCreateMasterSupplier(), 403, 'Anda tidak memiliki hak akses untuk menambah master supplier.');

        $isEdit = false;
        $supplier = new MstSupplier([
            'top_hari'  => 14,
            'active_st' => true,
        ]);
        $jenisSupplierList = $this->jenisSupplierService->getAllActive();
        $nextSupplierCode = $this->codeGeneratorService->generateSupplierCode();

        return view('master_data.supplier.form', compact(
            'isEdit',
            'supplier',
            'jenisSupplierList',
            'nextSupplierCode'
        ));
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

        if ($request->boolean('_from_modal')) {
            return redirect()
                ->route('master.supplier.index')
                ->with('success', "Supplier {$supplier->supplier_cd} ({$supplier->supplier_nm}) berhasil ditambahkan.");
        }

        return redirect()
            ->route('master.supplier.show', $supplier->supplier_id)
            ->with('success', 'Data supplier berhasil disimpan.');
    }

    public function show(Request $request, int $id): View|JsonResponse
    {
        $supplier = $this->supplierService->getById($id)->load(['jenisSupplier', 'auditLogs']);
        $batchSupplierCode = $this->codeGeneratorService->extractBatchSupplierCode(
            $supplier->supplier_id,
            $supplier->supplier_cd,
            $supplier->supplier_nm
        );
        $batchCodePreview = $batchSupplierCode;

        $recentPos = DatPoHdr::where('supplier_id', $id)
            ->where('deleted_st', false)
            ->orderByDesc('po_tgl')
            ->orderByDesc('po_id')
            ->limit(10)
            ->get();

        $poSummary = DatPoHdr::where('supplier_id', $id)
            ->where('deleted_st', false)
            ->selectRaw('COUNT(*) as total_po, COALESCE(SUM(COALESCE(NULLIF(total_tagihan, 0), total_nominal)), 0) as total_nilai')
            ->first();

        $recentHutangs = DatHutangHdr::where('supplier_id', $id)
            ->where('deleted_st', false)
            ->orderByDesc('tgl_tagihan')
            ->orderByDesc('hutang_id')
            ->limit(10)
            ->get();

        $hutangSummary = DatHutangHdr::where('supplier_id', $id)
            ->where('deleted_st', false)
            ->selectRaw('COUNT(*) as total_faktur, COALESCE(SUM(total_tagihan), 0) as total_tagihan, COALESCE(SUM(sisa_hutang), 0) as total_sisa')
            ->first();

        $userIds = collect([$supplier->created_by, $supplier->updated_by])
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values();

        $userMap = $userIds->isNotEmpty()
            ? User::whereIn('id', $userIds)->pluck('name', 'id')->toArray()
            : [];

        $resolveUserName = static function ($val) use ($userMap): string {
            if (empty($val)) {
                return 'SYSTEM';
            }
            if (is_numeric($val) && isset($userMap[(int) $val])) {
                return $userMap[(int) $val];
            }
            return (string) $val;
        };

        $auditMeta = [
            'created_by_nm'  => $resolveUserName($supplier->created_by),
            'created_at_fmt' => $supplier->created_at?->format('d M Y H:i') ?? '-',
            'updated_by_nm'  => $resolveUserName($supplier->updated_by),
            'updated_at_fmt' => $supplier->updated_at?->format('d M Y H:i') ?? '-',
        ];

        $stats = [
            'total_po'       => (int) ($poSummary->total_po ?? 0),
            'total_nilai_po' => (float) ($poSummary->total_nilai ?? 0),
            'total_faktur'   => (int) ($hutangSummary->total_faktur ?? 0),
            'total_tagihan'  => (float) ($hutangSummary->total_tagihan ?? 0),
            'sisa_hutang'    => (float) ($hutangSummary->total_sisa ?? 0),
        ];

        $recentPosFormatted = $recentPos->map(function ($po) {
            $tgl = $po->po_tgl ? \Illuminate\Support\Carbon::parse($po->po_tgl)->format('d M Y') : '-';
            $nominal = (float) ($po->total_tagihan > 0 ? $po->total_tagihan : ($po->total_nominal ?? 0));
            return [
                'po_id'         => $po->po_id,
                'po_no'         => $po->po_no ?? ('PO-' . $po->po_id),
                'po_tgl_fmt'    => $tgl,
                'status_cd'     => $po->status_cd ?? '-',
                'total_nominal' => $nominal,
                'show_url'      => route('gudang.po.show', $po->po_id),
            ];
        })->values();

        $auditLogs = $supplier->auditLogs->map(function ($log) {
            return [
                'audit_id'       => $log->audit_id,
                'aksi'           => $log->aksi,
                'keterangan'     => $log->keterangan,
                'perubahan_json' => $log->perubahan_json,
                'user_nm'        => $log->user_nm,
                'created_at_fmt' => $log->created_at?->format('d M Y H:i') ?? '-',
            ];
        })->values();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data'   => array_merge($supplier->toArray(), [
                    'jenis_supplier_nm'  => $supplier->jenisSupplier?->jenis_supplier_nm ?? '-',
                    'batch_code_preview' => $batchCodePreview,
                    'created_by_nm'      => $auditMeta['created_by_nm'],
                    'created_at_fmt'     => $auditMeta['created_at_fmt'],
                    'updated_by_nm'      => $auditMeta['updated_by_nm'],
                    'updated_at_fmt'     => $auditMeta['updated_at_fmt'],
                ]),
                'stats'      => $stats,
                'recent_pos' => $recentPosFormatted,
                'audit_logs' => $auditLogs,
            ]);
        }

        return view('master_data.supplier.show', compact(
            'supplier',
            'batchSupplierCode',
            'batchCodePreview',
            'stats',
            'auditMeta',
            'recentPos',
            'recentPosFormatted',
            'poSummary',
            'recentHutangs',
            'hutangSummary',
            'auditLogs'
        ));
    }

    public function edit(Request $request, int $id): View|JsonResponse
    {
        abort_unless($request->user()->canEditMasterSupplier(), 403, 'Anda tidak memiliki hak akses untuk mengedit master supplier.');

        $isEdit = true;
        $supplier = $this->supplierService->getById($id)->load('jenisSupplier');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data'   => $supplier,
            ]);
        }

        $jenisSupplierList = $this->jenisSupplierService->getAllActive();
        $nextSupplierCode = $supplier->supplier_cd;

        return view('master_data.supplier.form', compact(
            'isEdit',
            'supplier',
            'jenisSupplierList',
            'nextSupplierCode'
        ));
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

        $result = $this->supplierService->update($id, $request->validated());

        if (!$result['updated']) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'updated' => false,
                    'message' => 'Tidak ada perubahan data yang perlu disimpan.',
                    'data'    => $result['supplier'],
                ]);
            }

            if ($request->boolean('_from_modal')) {
                return redirect()
                    ->route('master.supplier.index')
                    ->with('success', 'Tidak ada perubahan data yang perlu disimpan.');
            }

            return redirect()
                ->route('master.supplier.show', $id)
                ->with('success', 'Tidak ada perubahan data yang perlu disimpan.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'         => 'success',
                'updated'        => true,
                'changed_fields' => $result['changed_fields'],
                'message'        => 'Data supplier berhasil diperbarui.',
                'data'           => $result['supplier'],
            ]);
        }

        if ($request->boolean('_from_modal')) {
            return redirect()
                ->route('master.supplier.index')
                ->with('success', 'Data supplier berhasil diperbarui.');
        }

        return redirect()
            ->route('master.supplier.show', $id)
            ->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canEditMasterSupplier(), 403, 'Anda tidak memiliki hak akses untuk mengubah status master supplier.');

        $supplier = $this->supplierService->toggleStatus($id);
        $statusText = $supplier->active_st ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Supplier {$supplier->supplier_cd} ({$supplier->supplier_nm}) berhasil {$statusText}.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'   => true,
                'active_st' => (bool) $supplier->active_st,
                'message'   => $message,
            ]);
        }

        return back()->with('success', $message);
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

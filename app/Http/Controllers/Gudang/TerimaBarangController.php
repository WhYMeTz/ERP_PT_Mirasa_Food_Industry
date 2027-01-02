<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gudang\StoreTerimaBarangRequest;
use App\Models\Gudang\DatTerimaHdr;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstSupplier;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\PoService;
use App\Services\Gudang\TerimaBarangService;
use App\Services\SidebarBadgeService;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\Gudang\TerimaBarangExport;
use App\Exports\Gudang\TerimaBarangTemplate;
use App\Imports\Gudang\TerimaBarangImport;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TerimaBarangController extends Controller
{
    public function __construct(
        protected TerimaBarangService $terimaService,
        protected PoService $poService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 20);
        $search = $request->input('search');

        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $gudangList = $user ? $user->getAllowedGudangList() : collect();

        $pendingReceiveQueue = SidebarBadgeService::getPendingReceiveQueue(
            ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds
        );
        $pendingReceiveCount = $pendingReceiveQueue->count();

        $hasFilter = $request->filled('search')
            || $request->filled('gudang_id')
            || $request->filled('supplier_id')
            || $request->filled('sumber')
            || $request->filled('tgl_dari')
            || $request->filled('tgl_sampai')
            || $request->boolean('has_reject')
            || $request->filled('page');

        if ($request->filled('view')) {
            $requestedView = (string) $request->input('view');
            $viewType = in_array($requestedView, ['antrean', 'header', 'item'], true) ? $requestedView : 'header';
        } else {
            $viewType = ($pendingReceiveCount > 0 && !$hasFilter) ? 'antrean' : 'header';
        }

        $requestedGudangId = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        if ($requestedGudangId !== null) {
            if ($user && !$user->canAccessGudang($requestedGudangId)) {
                $effectiveGudang = $allowedGudangIds;
                $gudangId = null;
            } else {
                $effectiveGudang = $requestedGudangId;
                $gudangId = $requestedGudangId;
            }
        } else {
            $effectiveGudang = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;
            $gudangId = null;
        }

        $hasReject = $request->boolean('has_reject');
        $tglDari = $request->input('tgl_dari');
        $tglSampai = $request->input('tgl_sampai');
        $supplierId = $request->input('supplier_id') ? (int) $request->input('supplier_id') : null;
        $sumber = $request->input('sumber');

        if ($viewType === 'antrean') {
            $dataList = null;
            $stockSig = '';
            $listSig = '';
            $totalForView = $pendingReceiveCount;
        } else {
            if ($viewType === 'header') {
                $dataList = $this->terimaService->getAllPaginated($perPage, $search, $effectiveGudang, $hasReject, $tglDari, $tglSampai, $supplierId, $sumber);
            } else {
                $dataList = $this->terimaService->getBarangMasukListPaginated($perPage, $search, $effectiveGudang, $hasReject, $tglDari, $tglSampai, $supplierId, $sumber);
            }

            $stockSig = $this->terimaService->attachStockUsageSummary($dataList, $viewType);
            $idField = $viewType === 'item' ? 'terimadtl_id' : 'terima_id';
            $statusList = $viewType === 'item'
                ? $dataList->map(fn ($r) => $r->header?->status_cd ?? '')->implode(',')
                : $dataList->pluck('status_cd')->implode(',');

            $listSig = $dataList->total() . '|'
                . $dataList->currentPage() . '|'
                . $dataList->pluck($idField)->implode(',') . '|'
                . $statusList . '|'
                . $dataList->max('updated_dt') . '|'
                . $stockSig;
            $totalForView = $dataList->total();
        }

        // Hitung 4 Metrik Operasional Harian
        $today = now()->toDateString();
        $rawCountsQuery = DatTerimaHdr::where('deleted_st', false);
        if (is_array($effectiveGudang)) {
            $rawCountsQuery->whereIn('gudang_id', $effectiveGudang);
        } elseif ($effectiveGudang !== null) {
            $rawCountsQuery->where('gudang_id', $effectiveGudang);
        }

        $rawCounts = $rawCountsQuery->selectRaw("
            COUNT(*) as total_grn,
            COUNT(CASE WHEN terima_tgl = ? THEN 1 END) as today_grn,
            COUNT(CASE WHEN po_id IS NOT NULL THEN 1 END) as po_grn,
            COUNT(CASE WHEN po_id IS NULL THEN 1 END) as direct_grn
        ", [$today])->first();

        $kpiCounts = [
            'total'  => (int) ($rawCounts->total_grn ?? 0),
            'today'  => (int) ($rawCounts->today_grn ?? 0),
            'po'     => (int) ($rawCounts->po_grn ?? 0),
            'direct' => (int) ($rawCounts->direct_grn ?? 0),
        ];

        $queueSig = md5(json_encode($pendingReceiveQueue->values()->all()));
        $sig = md5(
            json_encode($kpiCounts) . '|'
            . $pendingReceiveCount . '|'
            . $queueSig . '|'
            . $viewType . '|'
            . $listSig
        );

        if ($request->boolean('ajax_refresh')) {
            if (!$request->boolean('force_render') && $request->filled('sig') && $request->input('sig') === $sig) {
                return response()->json([
                    'changed' => false,
                    'sig'     => $sig,
                ]);
            }

            $html = $viewType === 'antrean'
                ? view('gudang.terima.partials.queue-content', compact('pendingReceiveQueue', 'pendingReceiveCount'))->render()
                : view('gudang.terima.partials.table-content', compact('dataList', 'viewType', 'perPage'))->render();

            return response()->json([
                'changed'         => true,
                'view'            => $viewType,
                'sig'             => $sig,
                'html'            => $html,
                'kpi_counts'      => $kpiCounts,
                'grn_pending_po'  => $pendingReceiveCount,
                'total'           => $totalForView,
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data penerimaan barang berhasil diambil.',
                'data'    => $viewType === 'antrean' ? $pendingReceiveQueue : $dataList,
                'kpis'    => $kpiCounts,
            ]);
        }

        $initialSig = $sig;
        $filters = [
            'tgl_dari'    => $tglDari,
            'tgl_sampai'  => $tglSampai,
            'supplier_id' => $supplierId,
            'sumber'      => $sumber,
        ];
        $suppliers = MstSupplier::active()->orderBy('supplier_nm')->get();

        return view('gudang.terima.index', compact(
            'dataList',
            'pendingReceiveQueue',
            'pendingReceiveCount',
            'gudangList',
            'suppliers',
            'filters',
            'search',
            'gudangId',
            'viewType',
            'kpiCounts',
            'hasReject',
            'perPage',
            'initialSig'
        ));
    }

    /**
     * Master data bersama untuk form Create & Edit Penerimaan Barang (GRN).
     */
    private function getTerimaFormMasterData(?int $includePoId = null): array
    {
        $supplierList = MstSupplier::active()->with('jenisSupplier')->orderBy('supplier_nm')->get();
        $user = auth()->user();
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $allowedGudangIds = ($user && $user->isSuperAdmin()) ? null : ($user ? $user->getAllowedGudangIds() : []);
        $barangList = MstBarang::active()->bahanBaku()->with(['satuanDasar', 'jenisBarang'])->orderBy('barang_nm')->get();
        $openPoList = $this->poService->getOpenPoList(null, $allowedGudangIds);

        if ($includePoId && !$openPoList->contains('po_id', $includePoId)) {
            $currentPo = \App\Models\Gudang\DatPoHdr::with(['supplier', 'details.barang.satuanDasar'])->find($includePoId);
            if ($currentPo) {
                $openPoList->push($currentPo);
            }
        }

        return compact('supplierList', 'gudangList', 'barangList', 'openPoList');
    }

    private function guardGudangAccess(?int $gudangId, bool $forceJson = false): ?JsonResponse
    {
        $user = auth()->user();
        if ($user && !$user->isSuperAdmin()) {
            if (!$gudangId || !$user->canAccessGudang((int) $gudangId)) {
                if ($forceJson || request()->wantsJson() || request()->expectsJson()) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Anda tidak memiliki akses ke gudang/entitas pada dokumen penerimaan barang ini.',
                    ], 403);
                }
                abort(403, 'Anda tidak memiliki akses ke gudang/entitas pada dokumen penerimaan barang ini.');
            }
        }
        return null;
    }

    public function create(Request $request): View
    {
        $selectedPoId = $request->query('po_id');
        $selectedQcId = $request->query('qc_id');
        $selectedPo = null;

        if ($selectedPoId) {
            $selectedPo = $this->poService->getById((int) $selectedPoId);
            $this->guardGudangAccess((int) $selectedPo->gudang_id);
        } elseif ($selectedQcId) {
            $qcHdr = \App\Models\Gudang\DatQcInboundHdr::find((int) $selectedQcId);
            if ($qcHdr) {
                $this->guardGudangAccess((int) $qcHdr->gudang_id);
                if ($qcHdr->po_id) {
                    $selectedPo = $this->poService->getById((int) $qcHdr->po_id);
                    $this->guardGudangAccess((int) $selectedPo->gudang_id);
                }
            }
        }

        $masterData = $this->getTerimaFormMasterData($selectedPo?->po_id);
        $nextTerimaNo = $this->codeGenerator->generateTerimaNo();
        $isEdit = false;
        $terima = null;
        $stockUsage = null;

        return view('gudang.terima.form', array_merge($masterData, compact(
            'selectedPo',
            'nextTerimaNo',
            'isEdit',
            'terima',
            'stockUsage'
        )));
    }

    public function store(StoreTerimaBarangRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        if ($denied = $this->guardGudangAccess((int) ($validated['gudang_id'] ?? 0), $request->wantsJson())) {
            return $denied;
        }

        try {
            $terima = $this->terimaService->store($validated);

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Penerimaan barang {$terima->terima_no} berhasil diproses dan stok telah ditambahkan.",
                    'data'    => $terima,
                ], 201);
            }

            if ($request->input('redirect_to') === 'po_index') {
                return redirect()
                    ->route('gudang.po.index')
                    ->with('success', "Penerimaan barang {$terima->terima_no} berhasil dicatat. Status dan progres PO telah diperbarui.");
            }

            if ($request->input('redirect_to') === 'po' && $terima->po_id) {
                return redirect()
                    ->route('gudang.po.show', $terima->po_id)
                    ->with('success', "Penerimaan barang {$terima->terima_no} berhasil dicatat. Status dan progres PO telah diperbarui.");
            }

            return redirect()
                ->route('gudang.terima.show', $terima->terima_id)
                ->with('success', "Penerimaan barang {$terima->terima_no} berhasil diproses. Stok gudang dan kartu stok telah diperbarui.");
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(Request $request, int|string $id): View|JsonResponse
    {
        if (!is_numeric($id)) {
            abort(404, 'Data penerimaan barang tidak ditemukan.');
        }

        $terima = $this->terimaService->getById((int)$id);
        if ($denied = $this->guardGudangAccess((int) $terima->gudang_id, $request->wantsJson())) {
            return $denied;
        }
        $stockUsage = $this->terimaService->checkStockUsage($terima);
        $replacementBillingInfo = app(\App\Services\Keuangan\HutangService::class)->getReplacementGrnBillingInfo($terima);

        if ($request->wantsJson()) {
            return response()->json([
                'status'                   => 'success',
                'message'                  => 'Detail penerimaan barang berhasil diambil.',
                'data'                     => $terima,
                'stock_usage'              => $stockUsage,
                'replacement_billing_info' => $replacementBillingInfo,
            ]);
        }

        return view('gudang.terima.show', compact('terima', 'stockUsage', 'replacementBillingInfo'));
    }

    /**
     * Tampilan form edit penerimaan barang.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $terima = $this->terimaService->getById($id);
        $this->guardGudangAccess((int) $terima->gudang_id);

        // Smart Guard: Cek apakah sebagian/seluruh bahan baku sudah terpakai
        $stockUsage = $this->terimaService->checkStockUsage($terima);
        if (!$stockUsage['can_be_edited']) {
            $reasonText = !empty($stockUsage['reasons']) ? implode(' ', $stockUsage['reasons']) : 'Sebagian/seluruh bahan baku telah digunakan di lini produksi.';
            return redirect()
                ->route('gudang.terima.show', $terima->terima_id)
                ->with('error', "Dokumen penerimaan {$terima->terima_no} terkunci dan tidak dapat diubah: {$reasonText} Gunakan modul Penyesuaian Stok (Stock Adjustment) untuk mengoreksi selisih fisik riil.");
        }

        $masterData = $this->getTerimaFormMasterData($terima->po_id);
        $isEdit = true;
        $selectedPo = $terima->po;
        $nextTerimaNo = $terima->terima_no;

        return view('gudang.terima.form', array_merge($masterData, compact(
            'terima',
            'stockUsage',
            'selectedPo',
            'nextTerimaNo',
            'isEdit'
        )));
    }

    /**
     * Memproses update data penerimaan barang dan penyesuaian saldo stok fisik.
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $existingTerima = DatTerimaHdr::findOrFail($id);
        if ($denied = $this->guardGudangAccess((int) $existingTerima->gudang_id, $request->wantsJson())) {
            return $denied;
        }

        // Smart Guard: Cek pemakaian stok sebelum validasi form
        $stockUsage = $this->terimaService->checkStockUsage($id);
        if (!$stockUsage['can_be_edited']) {
            $reasonText = !empty($stockUsage['reasons']) ? implode(' ', $stockUsage['reasons']) : 'Sebagian/seluruh bahan baku telah digunakan di lini produksi.';
            return back()->withInput()->withErrors([
                'error' => "Gagal menyimpan perubahan: Dokumen penerimaan terkunci. {$reasonText} Gunakan modul Penyesuaian Stok."
            ]);
        }

        $validated = $request->validate([
            'terima_no'        => 'required|string|max:50|unique:dat_terima_hdr,terima_no,' . $id . ',terima_id',
            'terima_tgl'       => 'required|date',
            'po_id'            => 'nullable|integer|exists:dat_po_hdr,po_id',
            'retur_id'         => 'nullable|integer|exists:dat_retur_hdr,retur_id',
            'supplier_id'      => 'required|integer|exists:mst_supplier,supplier_id',
            'gudang_id'        => 'required|integer|exists:mst_gudang,gudang_id',
            'suratjalan_no'    => 'nullable|string|max:100',
            'tgl_jatuh_tempo'  => 'nullable|date',
            'tgl_batas_retur'  => ['nullable', 'date'],
            'catatan_txt'      => 'nullable|string',
            'alasan_edit'      => 'nullable|string|max:500',
            'potongan_nominal' => 'nullable|numeric|min:0',
            'ppn_tipe'         => 'nullable|string',

            'items'                 => 'required|array|min:1',
            'items.*.terimadtl_id'  => 'nullable|integer|exists:dat_terima_dtl,terimadtl_id',
            'items.*.barang_id'     => 'required|integer|exists:mst_barang,barang_id',
            'items.*.podtl_id'      => 'nullable|integer|exists:dat_po_dtl,podtl_id',
            'items.*.returdtl_id'   => 'nullable|integer|exists:dat_retur_dtl,returdtl_id',
            'items.*.batch_no'      => 'nullable|string|max:100',
            'items.*.expired_tgl'   => 'nullable|date',
            'items.*.grade_cd'      => 'nullable|string|max:20',
            'items.*.terima_qty'    => 'required|numeric|min:0',
            'items.*.reject_qty'    => 'nullable|numeric|min:0',
            'items.*.harga_nominal'    => 'nullable|numeric|min:0',
            'items.*.diskon_persen'    => 'nullable|numeric|min:0|max:100',
            'items.*.potongan_nominal' => 'nullable|numeric|min:0',
            'items.*.ppn_tipe'         => 'nullable|string',
            'items.*.catatan_txt'      => 'nullable|string',
        ]);

        if ($deniedTarget = $this->guardGudangAccess((int) ($validated['gudang_id'] ?? 0), $request->wantsJson())) {
            return $deniedTarget;
        }

        try {
            $terima = $this->terimaService->update($id, $validated);

            if (isset($terima->was_recently_changed) && $terima->was_recently_changed === false) {
                $noChangeMsg = "Seluruh data dokumen Penerimaan Barang sama dengan data awal. Tidak ada proses perubahan yang perlu disimpan ke sistem.";
                if ($request->wantsJson()) {
                    return response()->json([
                        'status'      => 'info',
                        'message'     => $noChangeMsg,
                        'was_changed' => false,
                        'data'        => $terima,
                    ]);
                }

                return redirect()
                    ->route('gudang.terima.edit', $terima->terima_id)
                    ->with('no_change_info', $noChangeMsg);
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Penerimaan barang {$terima->terima_no} berhasil diperbarui dan stok telah disesuaikan.",
                    'data'    => $terima,
                ]);
            }

            return redirect()
                ->route('gudang.terima.show', $terima->terima_id)
                ->with('success', "Penerimaan barang {$terima->terima_no} berhasil diperbarui dan stok telah disesuaikan.");
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }


    /**
     * Export Bukti Penerimaan Barang (GRN) ke format PDF resmi.
     */
    public function exportPdf(int $id): Response
    {
        $terima = $this->terimaService->getById($id);
        $this->guardGudangAccess((int) $terima->gudang_id);

        $logoPath = public_path('images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('gudang.terima.pdf_bukti_terima', [
            'terima'     => $terima,
            'logoBase64' => $logoBase64,
            'printedAt'  => now()->translatedFormat('d F Y H:i'),
            'printedBy'  => auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->nama_lengkap ?? 'Staff Gudang'),
        ]);

        $pdf->setPaper('a4', 'landscape');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $fileName = 'GRN-' . preg_replace('/[^A-Za-z0-9\-]/', '', $terima->terima_no) . '.pdf';
        return $pdf->stream($fileName);
    }

    /**
     * Export Rekapitulasi / Laporan Barang Masuk ke format PDF (A4 Landscape).
     */
    public function exportRekapPdf(Request $request): Response
    {
        $search = $request->input('search');
        $gudangId = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];

        if ($gudangId !== null) {
            $effectiveGudang = ($user && !$user->canAccessGudang($gudangId)) ? $allowedGudangIds : $gudangId;
        } else {
            $effectiveGudang = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;
        }

        $query = \App\Models\Gudang\DatTerimaDtl::with([
            'header.supplier', 
            'header.gudang', 
            'header.po', 
            'barang.jenisBarang', 
            'barang.satuanDasar'
        ])->whereHas('header', function ($q) use ($effectiveGudang) {
            $q->where('deleted_st', false);
            if (is_array($effectiveGudang)) {
                $q->whereIn('gudang_id', $effectiveGudang);
            } elseif ($effectiveGudang !== null) {
                $q->where('gudang_id', $effectiveGudang);
            }
        });

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'ILIKE', "%{$search}%")
                  ->orWhereHas('barang', function ($bq) use ($search) {
                      $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                  })
                  ->orWhereHas('header', function ($hq) use ($search) {
                      $hq->where('terima_no', 'ILIKE', "%{$search}%")
                         ->orWhere('suratjalan_no', 'ILIKE', "%{$search}%")
                         ->orWhereHas('supplier', function ($sq) use ($search) {
                             $sq->where('supplier_nm', 'ILIKE', "%{$search}%");
                         });
                  });
            });
        }

        $items = $query->orderBy('terimadtl_id', 'desc')->get();

        $gudangNm = null;
        if ($gudangId) {
            $gudangNm = MstGudang::find($gudangId)?->gudang_nm;
        }

        $logoPath = public_path('images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('gudang.terima.pdf_rekap', [
            'items'      => $items,
            'gudangNm'   => $gudangNm,
            'search'     => $search,
            'logoBase64' => $logoBase64,
            'printedAt'  => now()->translatedFormat('d F Y H:i'),
            'printedBy'  => auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->nama_lengkap ?? 'Staff Gudang'),
        ]);

        $pdf->setPaper('a4', 'landscape');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $fileName = 'Rekap_Barang_Masuk_' . date('Ymd_His') . '.pdf';
        return $pdf->stream($fileName);
    }

    /**
     * Export Rekapitulasi / Laporan Barang Masuk ke format Excel (.xlsx).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $search = $request->input('search');
        $gudangId = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];

        if ($gudangId !== null) {
            $effectiveGudang = ($user && !$user->canAccessGudang($gudangId)) ? $allowedGudangIds : $gudangId;
        } else {
            $effectiveGudang = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;
        }

        $query = \App\Models\Gudang\DatTerimaDtl::with([
            'header.supplier', 
            'header.gudang', 
            'header.po', 
            'barang.jenisBarang', 
            'barang.satuanDasar'
        ])->whereHas('header', function ($q) use ($effectiveGudang) {
            $q->where('deleted_st', false);
            if (is_array($effectiveGudang)) {
                $q->whereIn('gudang_id', $effectiveGudang);
            } elseif ($effectiveGudang !== null) {
                $q->where('gudang_id', $effectiveGudang);
            }
        });

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'ILIKE', "%{$search}%")
                  ->orWhereHas('barang', function ($bq) use ($search) {
                      $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                  })
                  ->orWhereHas('header', function ($hq) use ($search) {
                      $hq->where('terima_no', 'ILIKE', "%{$search}%")
                         ->orWhere('suratjalan_no', 'ILIKE', "%{$search}%")
                         ->orWhereHas('supplier', function ($sq) use ($search) {
                             $sq->where('supplier_nm', 'ILIKE', "%{$search}%");
                         });
                  });
            });
        }

        $items = $query->orderBy('terimadtl_id', 'desc')->get();

        $gudangNm = null;
        if ($gudangId) {
            $gudangNm = MstGudang::find($gudangId)?->gudang_nm;
        }

        $printedBy = auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->nama_lengkap ?? 'Staff Gudang');
        $printedAt = now()->translatedFormat('d F Y H:i');

        $export = new TerimaBarangExport($items, $gudangNm, $search, $printedBy, $printedAt);
        return $export->download('Rekap_Barang_Masuk_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Download template Excel kosong untuk Import Barang Masuk.
     */
    public function downloadTemplate(): StreamedResponse
    {
        return (new TerimaBarangTemplate())->download();
    }

    /**
     * Proses upload file Excel dan import data Barang Masuk.
     */
    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'import_file' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'max:5120', // maks 5 MB
            ],
        ], [
            'import_file.required' => 'File Excel wajib dipilih.',
            'import_file.mimes'    => 'Format file harus .xlsx atau .xls.',
            'import_file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $importer = app(TerimaBarangImport::class);
            $importer->import($request->file('import_file'));

            $msg = "Import selesai: {$importer->successCount} GRN berhasil, {$importer->errorCount} GRN gagal.";

            if ($importer->errorCount > 0) {
                $errors = collect($importer->results)
                    ->where('status', 'error')
                    ->pluck('message')
                    ->implode(' | ');
                return redirect()->route('gudang.terima.index')
                    ->with('warning', $msg . ' Kesalahan: ' . $errors);
            }

            return redirect()->route('gudang.terima.index')
                ->with('success', $msg);

        } catch (\Exception $e) {
            return redirect()->route('gudang.terima.index')
                ->with('error', 'Import gagal: ' . $e->getMessage());
        }
    }

    /**
     * Membatalkan / menghapus dokumen penerimaan barang.
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasPermission('terima_create'))) {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan penerimaan barang.');
        }

        $terima = DatTerimaHdr::findOrFail($id);
        if ($denied = $this->guardGudangAccess((int) $terima->gudang_id, $request->wantsJson())) {
            return $denied;
        }

        try {
            $terimaNo = $terima->terima_no;

            $this->terimaService->delete($id);

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Penerimaan barang {$terimaNo} berhasil dibatalkan dan stok telah disesuaikan kembali.",
                ]);
            }

            return redirect()
                ->route('gudang.terima.index')
                ->with('success', "Penerimaan barang {$terimaNo} berhasil dibatalkan dan saldo stok telah disesuaikan kembali.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * AJAX: Cek duplikat nomor batch pada dat_stok_batch dan dat_terima_dtl aktif.
     */
    public function checkBatchDuplicate(Request $request): JsonResponse
    {
        $gudangId = (int) $request->query('gudang_id', 0);
        if ($denied = $this->guardGudangAccess($gudangId, true)) {
            return $denied;
        }
        $barangId = (int) $request->query('barang_id', 0);
        $batchNo = trim((string) $request->query('batch_no', ''));
        $gradeCd = trim((string) $request->query('grade_cd', 'BAIK')) ?: 'BAIK';
        $excludeTerimaId = $request->filled('exclude_terima_id') ? (int) $request->query('exclude_terima_id') : null;

        $result = $this->terimaService->checkBatchDuplicate(
            $gudangId,
            $barangId,
            $batchNo,
            $gradeCd,
            $excludeTerimaId
        );

        return response()->json($result);
    }
}

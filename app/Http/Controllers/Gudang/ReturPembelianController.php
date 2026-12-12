<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gudang\StoreReturRequest;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatReturHdr;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstSupplier;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\PoService;
use App\Services\Gudang\ReturPembelianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturPembelianController extends Controller
{
    public function __construct(
        protected ReturPembelianService $returService,
        protected PoService $poService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 20);
        $search = $request->input('search');
        $supplierId = $request->input('supplier_id') ? (int) $request->input('supplier_id') : null;
        $barangId = $request->input('barang_id') ? (int) $request->input('barang_id') : null;
        $tindakan = $request->input('tindakan');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $viewType = $request->input('view', 'item'); // 'item' (Excel Grid) atau 'header' (Per Dokumen)
        $kategori = $request->input('kategori'); // BAHAN_BAKU, BAHAN_PENOLONG, KEMASAN

        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $gudangList = $user ? $user->getAllowedGudangList() : collect();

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

        if ($viewType === 'header') {
            $dataList = $this->returService->getAllPaginated(
                $perPage,
                $search,
                $supplierId,
                $effectiveGudang,
                $tindakan,
                $startDate,
                $endDate,
                $barangId,
                $kategori
            );
        } else {
            $dataList = $this->returService->getItemListPaginated(
                $perPage,
                $search,
                $supplierId,
                $effectiveGudang,
                $tindakan,
                $startDate,
                $endDate,
                $barangId,
                $kategori
            );
        }

        // Hitung Ringkasan Kategori
        $ringkasan = $this->returService->getRingkasan($effectiveGudang, $supplierId, $startDate, $endDate);

        // Hitung KPI
        $today = now()->toDateString();
        $kpiQuery = DatReturHdr::where('deleted_st', false);
        if (is_array($effectiveGudang)) {
            $kpiQuery->whereIn('gudang_id', $effectiveGudang);
        } elseif ($effectiveGudang !== null) {
            $kpiQuery->where('gudang_id', $effectiveGudang);
        }
        if (!empty($supplierId)) {
            $kpiQuery->where('supplier_id', $supplierId);
        }
        if (!empty($startDate)) {
            $kpiQuery->whereDate('retur_tgl', '>=', $startDate);
        }
        if (!empty($endDate)) {
            $kpiQuery->whereDate('retur_tgl', '<=', $endDate);
        }

        $kpiRaw = $kpiQuery->selectRaw("
            COUNT(*) as total_retur,
            COUNT(CASE WHEN retur_tgl = ? THEN 1 END) as today_retur,
            COUNT(CASE WHEN tindakan_cd = 'REPLACE' THEN 1 END) as replace_retur,
            COUNT(CASE WHEN tindakan_cd = 'CREDIT_NOTE' THEN 1 END) as credit_retur,
            COALESCE(SUM(total_nominal), 0) as total_nominal
        ", [$today])->first();

        $kpis = [
            'total'         => (int) ($kpiRaw->total_retur ?? 0),
            'today'         => (int) ($kpiRaw->today_retur ?? 0),
            'replace'       => (int) ($kpiRaw->replace_retur ?? 0),
            'credit_note'   => (int) ($kpiRaw->credit_retur ?? 0),
            'total_nominal' => (float) ($kpiRaw->total_nominal ?? 0),
        ];

        $suppliers = MstSupplier::active()->orderBy('supplier_nm')->get();
        $barangList = MstBarang::active()->bahanBaku()->orderBy('barang_nm')->get();

        if ($request->wantsJson()) {
            return response()->json([
                'status'    => 'success',
                'message'   => 'Data retur pembelian berhasil diambil.',
                'data'      => $dataList,
                'kpis'      => $kpis,
                'ringkasan' => $ringkasan,
            ]);
        }

        return view('gudang.retur.index', compact(
            'dataList',
            'gudangList',
            'suppliers',
            'barangList',
            'search',
            'supplierId',
            'barangId',
            'gudangId',
            'tindakan',
            'startDate',
            'endDate',
            'viewType',
            'kategori',
            'ringkasan',
            'kpis'
        ));
    }

    public function create(Request $request): View
    {
        $selectedPoId = $request->query('po_id');
        $selectedPo = null;

        if ($selectedPoId) {
            $selectedPo = DatPoHdr::with(['supplier', 'details.barang.satuanDasar', 'penerimaan.details'])->find((int) $selectedPoId);
        }

        $defaultSj = '';
        if ($selectedPo && $selectedPo->penerimaan) {
            $sjList = [];
            foreach ($selectedPo->penerimaan as $terima) {
                if (!empty($terima->suratjalan_no)) {
                    $sjList[] = trim($terima->suratjalan_no);
                } elseif (!empty($terima->terima_no)) {
                    $sjList[] = trim($terima->terima_no);
                }
            }
            $defaultSj = implode(', ', array_unique(array_filter($sjList)));
        }

        $user = auth()->user();
        $userGudangId = ($user && !$user->isSuperAdmin()) ? $user->gudang_id : null;
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $supplierList = MstSupplier::active()
            ->with('jenisSupplier')
            ->orderBy('supplier_nm')
            ->get();

        $defaultGudangId = (int) (old('gudang_id', $selectedPo?->gudang_id) ?: ($userGudangId ?: ($gudangList->first()?->gudang_id ?? 0)));
        $supplierSummary = $defaultGudangId ? $this->returService->getSupplierStockSummary($defaultGudangId) : [];

        $suppliersJson = $supplierList->map(function ($sup) use ($supplierSummary) {
            $stat = $supplierSummary[(int) $sup->supplier_id] ?? [
                'total_batch'        => 0,
                'po_batch_count'     => 0,
                'non_po_batch_count' => 0,
                'total_sisa_qty'     => 0,
                'po_sisa_qty'        => 0,
                'non_po_sisa_qty'    => 0,
            ];

            return [
                'id' => (int) $sup->supplier_id,
                'code' => $sup->supplier_cd ?? '',
                'name' => $sup->supplier_nm,
                'category' => $sup->jenisSupplier?->jenis_supplier_cd ?? 'OTHER',
                'categoryName' => $sup->jenisSupplier?->jenis_supplier_nm ?? 'Lainnya',
                'contact' => $sup->kontak_no ?? '-',
                'address' => $sup->alamat_txt ?? '',
                'topHari' => $sup->top_hari ? (int) $sup->top_hari : 0,
                'total_batch' => $stat['total_batch'],
                'po_batch_count' => $stat['po_batch_count'],
                'non_po_batch_count' => $stat['non_po_batch_count'],
                'total_sisa_qty' => $stat['total_sisa_qty'],
                'po_sisa_qty' => $stat['po_sisa_qty'],
                'non_po_sisa_qty' => $stat['non_po_sisa_qty'],
            ];
        })->values()->all();
        $barangList = MstBarang::active()
            ->bahanBaku()
            ->with(['satuanDasar', 'jenisBarang'])
            ->orderBy('barang_nm')
            ->get()
            ->map(function ($b) {
                $cd = strtoupper((string) ($b->jenisBarang?->jenis_barang_cd ?? ''));
                $nm = strtoupper((string) $b->barang_nm);
                if (in_array($cd, ['BB', 'RAW']) || str_contains($nm, 'SINGKONG') || str_contains($nm, 'UBI')) {
                    $b->kategori_kelompok = 'BAHAN_BAKU';
                } elseif ($cd === 'PACK' || str_contains($nm, 'KARTON') || str_contains($nm, 'PLASTIK') || str_contains($nm, 'LAKBAN')) {
                    $b->kategori_kelompok = 'KEMASAN';
                } else {
                    $b->kategori_kelompok = 'BAHAN_PENOLONG';
                }
                return $b;
            });
        
        // PO yang pernah menerima barang (COMPLETED atau PARTIAL)
        $poList = DatPoHdr::with(['supplier', 'details.barang.satuanDasar'])
            ->whereIn('status_cd', ['PARTIAL', 'COMPLETED', 'CLOSED'])
            ->where('deleted_st', false)
            ->orderBy('po_tgl', 'desc')
            ->get();

        $poBillingBadges = $this->returService->resolveBillingBadgesByPoNos(
            $poList->pluck('po_no')->filter()->unique()->values()->all()
        );
        foreach ($poList as $poItem) {
            $poItem->billing_badge = $poBillingBadges[trim((string) $poItem->po_no)] ?? 'Belum Faktur';
        }

        $nextReturNo = $this->codeGenerator->generateReturNo();

        return view('gudang.retur.create', compact(
            'gudangList',
            'userGudangId',
            'supplierList',
            'suppliersJson',
            'barangList',
            'poList',
            'selectedPo',
            'defaultSj',
            'nextReturNo'
        ));
    }

    public function store(StoreReturRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $retur = $this->returService->store($request->validated());

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Retur pembelian {$retur->retur_no} berhasil diproses dan stok telah dikeluarkan.",
                    'data'    => $retur,
                ], 201);
            }

            return redirect()
                ->route('gudang.retur.show', $retur->retur_id)
                ->with('success', "Dokumen retur {$retur->retur_no} berhasil dibuat. Stok fisik telah dikurangi.");
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(int $id): View|JsonResponse
    {
        $retur = $this->returService->getById($id);

        if (request()->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Detail retur pembelian berhasil diambil.',
                'data'    => $retur,
            ]);
        }

        return view('gudang.retur.show', compact('retur'));
    }

    public function void(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $retur = $this->returService->void(
                $id,
                auth()->user(),
                $request->input('alasan')
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Dokumen retur {$retur->retur_no} berhasil dibatalkan dan stok dikembalikan.",
                    'data'    => $retur,
                ]);
            }

            return redirect()
                ->route('gudang.retur.show', $retur->retur_id)
                ->with('success', "Dokumen retur {$retur->retur_no} berhasil dibatalkan. Stok fisik telah dikembalikan ke gudang.");
        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Cetak Berita Acara Penolakan Bahan Baku Singkong (HACCP Form: MFI/HACCP-04/FRM-03/041/VIII/2021)
     */
    public function beritaAcara(int $id): View
    {
        $retur = $this->returService->getById($id);
        return view('gudang.retur.berita_acara', compact('retur'));
    }

    /**
     * Endpoint API untuk mengambil daftar nomor batch stok fisik yang tersedia di gudang terpilih
     */
    public function getBatches(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');
        $barangId = $request->input('barang_id') ? (int) $request->input('barang_id') : null;
        $supplierId = $request->input('supplier_id') ? (int) $request->input('supplier_id') : null;

        if (!$gudangId) {
            return response()->json(['status' => 'error', 'message' => 'Gudang wajib dipilih.'], 422);
        }

        $batches = $this->returService->getAvailableBatches($gudangId, $barangId, $supplierId);

        return response()->json([
            'status' => 'success',
            'data'   => $batches->map(function ($b) {
                return [
                    'stok_id'           => $b->stok_id,
                    'barang_id'         => $b->barang_id,
                    'barang_nm'         => $b->barang?->barang_nm,
                    'barang_cd'         => $b->barang?->barang_cd,
                    'satuan'            => $b->barang?->satuanDasar?->satuan_nm ?? 'Satuan',
                    'batch_no'          => $b->batch_no,
                    'sisa_qty'          => (float) $b->sisa_qty,
                    'harga_satuan'      => (float) $b->harga_satuan,
                    'expired_tgl'       => $b->expired_tgl ? $b->expired_tgl->format('d/m/Y') : null,
                    'supplier_id'       => $b->getAttribute('supplier_id'),
                    'supplier_nm'       => $b->getAttribute('supplier_nm'),
                    'terima_id'         => $b->getAttribute('terima_id'),
                    'terima_no'         => $b->getAttribute('terima_no'),
                    'terima_tgl'        => $b->getAttribute('terima_tgl'),
                    'suratjalan_no'     => $b->getAttribute('suratjalan_no'),
                    'po_id'             => $b->getAttribute('po_id'),
                    'is_non_po'         => (bool) $b->getAttribute('is_non_po'),
                    'harga_beli'        => (float) $b->getAttribute('harga_beli'),
                    'ppn_persen'        => (float) $b->getAttribute('ppn_persen'),
                    'is_supplier_match' => (bool) $b->getAttribute('is_supplier_match'),
                    'has_grn_history'   => (bool) $b->getAttribute('has_grn_history'),
                    'grn_refs'          => $b->getAttribute('grn_refs') ?? [],
                ];
            }),
        ]);
    }

    /**
     * Endpoint API untuk mengambil ringkasan jumlah batch & sisa stok per supplier pada gudang terpilih.
     */
    public function getSupplierSummary(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');
        if (!$gudangId) {
            return response()->json(['status' => 'error', 'message' => 'Gudang wajib dipilih.'], 422);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $this->returService->getSupplierStockSummary($gudangId),
        ]);
    }

    /**
     * Endpoint API untuk mengambil daftar dokumen GRN Non-PO aktif per gudang dan supplier.
     */
    public function getNonPoGrns(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');
        $supplierId = $request->input('supplier_id') ? (int) $request->input('supplier_id') : null;

        if (!$gudangId) {
            return response()->json(['status' => 'error', 'message' => 'Gudang wajib dipilih.'], 422);
        }

        $grns = $this->returService->getNonPoGrns($gudangId, $supplierId);

        return response()->json([
            'status' => 'success',
            'data'   => $grns,
        ]);
    }

    /**
     * Endpoint API untuk mengambil detail item & batch dari dokumen GRN tertentu.
     */
    public function getGrnData(int $id): JsonResponse
    {
        $data = $this->returService->getGrnData($id);

        return response()->json([
            'status' => 'success',
            'data'   => $data,
        ]);
    }

    /**
     * Endpoint API untuk mengambil detail barang & batch yang sudah diterima dari dokumen PO terpilih.
     * Digunakan untuk auto-populate baris formulir retur secara otomatis.
     */
    public function getPoData(int $poId): JsonResponse
    {
        $po = DatPoHdr::with([
            'supplier',
            'details.barang.satuanDasar',
            'penerimaan.details'
        ])->findOrFail($poId);

        $items = [];
        $sjList = [];
        $grns = [];
        if ($po->penerimaan) {
            foreach ($po->penerimaan->where('deleted_st', false) as $terima) {
                if (!empty($terima->suratjalan_no)) {
                    $sjList[] = trim($terima->suratjalan_no);
                } elseif (!empty($terima->terima_no)) {
                    $sjList[] = trim($terima->terima_no);
                }

                $grnBilling = $this->returService->resolveBillingStatus((int) $terima->terima_id, $po->po_no);

                $grns[] = [
                    'terima_id'     => $terima->terima_id,
                    'terima_no'     => $terima->terima_no,
                    'suratjalan_no' => $terima->suratjalan_no,
                    'terima_tgl'    => $terima->terima_tgl ? $terima->terima_tgl->format('d/m/Y') : null,
                    'billing_badge' => $grnBilling['billing_badge'],
                ];
            }
        }
        $sjString = implode(', ', array_unique(array_filter($sjList)));

        foreach ($po->details as $dtl) {
            // Hanya muat item yang kuantitas terimanya sudah lebih dari 0
            if ((float) $dtl->terima_qty > 0) {
                // Kumpulkan batch yang pernah diterima khusus untuk item barang ini
                $receivedBatches = [];
                if ($po->penerimaan) {
                    foreach ($po->penerimaan as $terima) {
                        foreach ($terima->details as $tdtl) {
                            if ($tdtl->podtl_id == $dtl->podtl_id || $tdtl->barang_id == $dtl->barang_id) {
                                $receivedBatches[] = $tdtl->batch_no;
                            }
                        }
                    }
                }

                $items[] = [
                    'podtl_id'      => $dtl->podtl_id,
                    'barang_id'     => $dtl->barang_id,
                    'barang_nm'     => $dtl->barang?->barang_nm,
                    'barang_cd'     => $dtl->barang?->barang_cd,
                    'satuan'        => $dtl->barang?->satuanDasar?->satuan_nm ?? 'Satuan',
                    'terima_qty'    => (float) $dtl->terima_qty,
                    'harga_nominal' => (float) $dtl->harga_nominal,
                    'ppn_persen'    => (float) ($dtl->ppn_persen ?? 0),
                    'batches'       => array_values(array_unique($receivedBatches)),
                ];
            }
        }

        $firstPpnDtl = $po->details->first(fn ($d) => (float) ($d->ppn_persen ?? 0) > 0);
        $poPpnPersen = $firstPpnDtl
            ? (float) $firstPpnDtl->ppn_persen
            : (((float) ($po->dpp_nominal ?? 0) > 0 && (float) ($po->ppn_nominal ?? 0) > 0)
                ? round(((float) $po->ppn_nominal / (float) $po->dpp_nominal) * 100, 2)
                : 0.0);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'po_id'                  => $po->po_id,
                'po_no'                  => $po->po_no,
                'supplier_id'            => $po->supplier_id,
                'supplier_nm'            => $po->supplier?->supplier_nm,
                'gudang_id'              => $po->gudang_id,
                'ppn_persen'             => $poPpnPersen,
                'suratjalan_supplier_no' => $sjString,
                'billing_status'         => $this->returService->resolveBillingStatus(null, $po->po_no),
                'grns'                   => $grns,
                'items'                  => $items,
            ],
        ]);
    }
}


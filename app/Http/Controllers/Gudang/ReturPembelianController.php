<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gudang\StoreReturRequest;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatReturHdr;
use App\Models\Gudang\DatStokLedger;
use App\Models\Keuangan\MstKasBank;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstSupplier;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\PoService;
use App\Services\Gudang\ReturPembelianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReturPembelianController extends Controller
{
    public function __construct(
        protected ReturPembelianService $returService,
        protected PoService $poService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    private function resolveIndexFilters(Request $request): array
    {
        $search = $request->input('search');
        $supplierId = $request->input('supplier_id') ? (int) $request->input('supplier_id') : null;
        $barangId = $request->input('barang_id') ? (int) $request->input('barang_id') : null;
        $tindakan = $request->input('tindakan');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $kategori = $request->input('kategori');
        $status = $request->input('status');
        $claimStatus = $request->input('claim_status');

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

        return compact(
            'search',
            'supplierId',
            'barangId',
            'tindakan',
            'startDate',
            'endDate',
            'kategori',
            'status',
            'claimStatus',
            'gudangList',
            'effectiveGudang',
            'gudangId'
        );
    }

    private function guardGudangAccess(?int $gudangId, bool $forceJson = false, string $message = 'Anda tidak memiliki hak akses ke gudang ini.'): ?JsonResponse
    {
        $user = auth()->user();
        if ($user && !$user->canAccessGudang($gudangId)) {
            if ($forceJson || request()->wantsJson() || request()->expectsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $message,
                ], 403);
            }
            abort(403, $message);
        }

        return null;
    }

    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 20, 25, 50, 100], true)) {
            $perPage = 15;
        }
        $viewType = $request->input('view', 'item'); // 'item' (Excel Grid) atau 'header' (Per Dokumen)

        $filters = $this->resolveIndexFilters($request);
        extract($filters);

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
                $kategori,
                $status,
                $claimStatus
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
                $kategori,
                $status,
                $claimStatus
            );
        }

        // Hitung Ringkasan Kategori
        $ringkasan = $this->returService->getRingkasan($effectiveGudang, $supplierId, $startDate, $endDate);

        // Hitung KPI
        $today = now()->toDateString();
        $kpiQuery = DatReturHdr::where('deleted_st', false)
            ->where('status_cd', '!=', 'CANCELLED');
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

        $refundRetur = (clone $kpiQuery)->where('tindakan_cd', 'REFUND_TUNAI')->count();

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
            'refund_tunai'  => $refundRetur,
            'total_nominal' => (float) ($kpiRaw->total_nominal ?? 0),
        ];

        $suppliers = MstSupplier::active()->orderBy('supplier_nm')->get();
        $barangList = MstBarang::active()->bahanBaku()->orderBy('barang_nm')->get();

        $hasActiveFilter = !empty($search)
            || !empty($supplierId)
            || !empty($barangId)
            || !empty($tindakan)
            || !empty($startDate)
            || !empty($endDate)
            || !empty($kategori)
            || !empty($status)
            || !empty($claimStatus)
            || !empty($gudangId);

        if ($request->boolean('ajax_refresh') || $request->ajax()) {
            return response()->json([
                'html'       => view('gudang.retur.partials.table-content', compact(
                    'dataList',
                    'viewType',
                    'perPage',
                    'hasActiveFilter'
                ))->render(),
                'total'      => $dataList->total(),
                'has_filter' => $hasActiveFilter,
                'view'       => $viewType,
            ]);
        }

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
            'status',
            'claimStatus',
            'perPage',
            'ringkasan',
            'kpis',
            'hasActiveFilter'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->resolveIndexFilters($request);
        $items = $this->returService->getExportItems(
            $filters['search'],
            $filters['supplierId'],
            $filters['effectiveGudang'],
            $filters['tindakan'],
            $filters['startDate'],
            $filters['endDate'],
            $filters['barangId'],
            $filters['kategori'],
            $filters['status'],
            $filters['claimStatus']
        );

        $filename = 'retur-pembelian-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter & angka terbuka rapi di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'No Retur',
                'Tanggal Retur',
                'Status Dokumen',
                'Tindakan Penyelesaian',
                'Status Klaim',
                'Supplier',
                'Gudang',
                'No PO',
                'No Surat Jalan',
                'Kode Barang',
                'Nama Barang',
                'Batch',
                'Grade',
                'Qty Retur',
                'Satuan',
                'Harga Satuan',
                'Subtotal Nilai',
                'Alasan Reject',
                'Catatan',
            ]);

            foreach ($items as $idx => $item) {
                $hdr = $item->header;
                $statusDok = $hdr?->status_cd ?? '-';
                $tindakanLabel = $hdr?->tindakan_label ?? ($hdr?->tindakan_cd ?? '-');

                $claimLabel = '-';
                if ($statusDok === 'CANCELLED') {
                    $claimLabel = 'Dibatalkan';
                } elseif ($hdr?->tindakan_cd === 'CREDIT_NOTE') {
                    $claimLabel = !empty($hdr->hutang_id) ? 'Sudah Potong Hutang' : 'Belum Diklaim';
                } elseif ($hdr?->tindakan_cd === 'REFUND_TUNAI') {
                    $claimLabel = strtoupper((string) ($hdr->refund_status ?? 'PENDING')) === 'SETTLED'
                        ? 'Refund Lunas'
                        : 'Menunggu Refund';
                } elseif ($hdr?->tindakan_cd === 'REPLACE') {
                    $claimLabel = 'Kirim Ulang (Replace)';
                }

                $satuan = $item->satuan_cd
                    ?? $item->barang?->satuanDasar?->satuan_nm
                    ?? $item->barang?->satuan_cd
                    ?? '-';

                fputcsv($handle, [
                    $idx + 1,
                    $hdr?->retur_no ?? '-',
                    $hdr?->retur_tgl ? $hdr->retur_tgl->format('Y-m-d') : '-',
                    $statusDok,
                    $tindakanLabel,
                    $claimLabel,
                    $hdr?->supplier?->supplier_nm ?? '-',
                    $hdr?->gudang?->gudang_nm ?? '-',
                    $hdr?->po?->po_no ?? 'Non-PO',
                    $hdr?->suratjalan_supplier_no ?? '-',
                    $item->barang?->barang_cd ?? '-',
                    $item->barang?->barang_nm ?? '-',
                    $item->batch_no ?? '-',
                    $item->grade_cd ?? '-',
                    number_format((float) $item->retur_qty, 2, '.', ''),
                    $satuan,
                    number_format((float) $item->harga_satuan, 2, '.', ''),
                    number_format((float) $item->subtotal_nominal, 2, '.', ''),
                    $item->alasan_reject ?? '-',
                    $item->catatan_txt ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function create(Request $request): View
    {
        $selectedPoId = $request->query('po_id');
        $selectedPo = null;

        if ($selectedPoId) {
            $selectedPo = DatPoHdr::with(['supplier', 'details.barang.satuanDasar', 'penerimaan.details'])->find((int) $selectedPoId);
            if ($selectedPo) {
                $this->guardGudangAccess((int) $selectedPo->gudang_id, false, 'Anda tidak memiliki hak akses ke gudang pada PO yang dipilih.');
            }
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
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $userGudangId = ($user && !$user->isSuperAdmin() && $gudangList->count() === 1)
            ? (int) $gudangList->first()->gudang_id
            : null;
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
        $allowedGudangIds = ($user && !$user->isSuperAdmin()) ? $user->getAllowedGudangIds() : null;
        $poQuery = DatPoHdr::with(['supplier', 'details.barang.satuanDasar'])
            ->whereIn('status_cd', ['PARTIAL', 'COMPLETED', 'CLOSED'])
            ->where('deleted_st', false);
        if ($allowedGudangIds !== null) {
            if (empty($allowedGudangIds)) {
                $poQuery->whereRaw('1 = 0');
            } else {
                $poQuery->whereIn('gudang_id', $allowedGudangIds);
            }
        }
        $poList = $poQuery->orderBy('po_tgl', 'desc')->get();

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
        $payload = $request->validated();
        if ($denied = $this->guardGudangAccess((int) ($payload['gudang_id'] ?? 0), $request->wantsJson(), 'Anda tidak memiliki hak akses ke gudang yang dipilih.')) {
            return $denied;
        }

        try {
            if ($request->hasFile('lampiran')) {
                $payload['lampiran_file'] = $request->file('lampiran');
            }
            $retur = $this->returService->store($payload);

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

    public function edit(int $id): View|RedirectResponse|JsonResponse
    {
        $retur = $this->returService->getById($id);
        if ($denied = $this->guardGudangAccess((int) $retur->gudang_id, false, 'Anda tidak memiliki hak akses ke gudang dokumen ini.')) {
            return $denied;
        }

        $editCheck = $this->returService->isEditable($retur);
        if (!$editCheck['editable']) {
            return redirect()
                ->route('gudang.retur.show', $retur->retur_id)
                ->with('error', $editCheck['reason'] ?? 'Dokumen retur ini tidak dapat diedit.');
        }

        $retur->loadMissing(['supplier', 'gudang', 'po', 'terima', 'details.barang.satuanDasar']);

        $selectedPoId = $retur->po_id ? (int) $retur->po_id : null;
        $selectedPo = $retur->po;
        $defaultSj = (string) ($retur->suratjalan_supplier_no ?? '');

        $user = auth()->user();
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $userGudangId = ($user && !$user->isSuperAdmin() && $gudangList->count() === 1)
            ? (int) $gudangList->first()->gudang_id
            : null;
        $supplierList = MstSupplier::active()
            ->with('jenisSupplier')
            ->orderBy('supplier_nm')
            ->get();

        $defaultGudangId = (int) (old('gudang_id', $retur->gudang_id) ?: ($userGudangId ?: ($gudangList->first()?->gudang_id ?? 0)));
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
                'id'                 => (int) $sup->supplier_id,
                'code'               => $sup->supplier_cd ?? '',
                'name'               => $sup->supplier_nm,
                'category'           => $sup->jenisSupplier?->jenis_supplier_cd ?? 'OTHER',
                'categoryName'       => $sup->jenisSupplier?->jenis_supplier_nm ?? 'Lainnya',
                'contact'            => $sup->kontak_no ?? '-',
                'address'            => $sup->alamat_txt ?? '',
                'topHari'            => $sup->top_hari ? (int) $sup->top_hari : 0,
                'total_batch'        => $stat['total_batch'],
                'po_batch_count'     => $stat['po_batch_count'],
                'non_po_batch_count' => $stat['non_po_batch_count'],
                'total_sisa_qty'     => $stat['total_sisa_qty'],
                'po_sisa_qty'        => $stat['po_sisa_qty'],
                'non_po_sisa_qty'    => $stat['non_po_sisa_qty'],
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

        $allowedGudangIds = ($user && !$user->isSuperAdmin()) ? $user->getAllowedGudangIds() : null;
        $poQuery = DatPoHdr::with(['supplier', 'details.barang.satuanDasar'])
            ->where(function ($q) use ($selectedPoId) {
                $q->whereIn('status_cd', ['PARTIAL', 'COMPLETED', 'CLOSED']);
                if ($selectedPoId) {
                    $q->orWhere('po_id', $selectedPoId);
                }
            })
            ->where('deleted_st', false);
        if ($allowedGudangIds !== null) {
            if (empty($allowedGudangIds)) {
                $poQuery->whereRaw('1 = 0');
            } else {
                $poQuery->whereIn('gudang_id', $allowedGudangIds);
            }
        }
        $poList = $poQuery->orderBy('po_tgl', 'desc')->get();

        $poBillingBadges = $this->returService->resolveBillingBadgesByPoNos(
            $poList->pluck('po_no')->filter()->unique()->values()->all()
        );
        foreach ($poList as $poItem) {
            $poItem->billing_badge = $poBillingBadges[trim((string) $poItem->po_no)] ?? 'Belum Faktur';
        }

        $nextReturNo = $retur->retur_no;
        $isEdit = true;
        $editReturData = [
            'retur_id'               => (int) $retur->retur_id,
            'retur_no'               => $retur->retur_no,
            'retur_tgl'              => $retur->retur_tgl instanceof \Carbon\CarbonInterface ? $retur->retur_tgl->format('Y-m-d') : (string) $retur->retur_tgl,
            'source_type'            => $retur->po_id ? 'PO' : 'NON_PO',
            'tindakan_cd'            => $retur->tindakan_cd,
            'supplier_id'            => (int) $retur->supplier_id,
            'gudang_id'              => (int) $retur->gudang_id,
            'po_id'                  => $retur->po_id ? (int) $retur->po_id : null,
            'terima_id'              => $retur->terima_id ? (int) $retur->terima_id : null,
            'suratjalan_supplier_no' => $retur->suratjalan_supplier_no ?? '',
            'alasan_txt'             => $retur->alasan_txt ?? '',
            'ppn_persen'             => (float) ($retur->ppn_persen ?? 0),
            'pph_jenis'              => $retur->pph_jenis ?? '',
            'pph_persen'             => (float) ($retur->pph_persen ?? 0),
            'lampiran_path'          => $retur->lampiran_path ? basename($retur->lampiran_path) : null,
            'items'                  => $retur->details
                ->where('deleted_st', false)
                ->values()
                ->map(fn ($d) => [
                    'barang_id'     => (int) $d->barang_id,
                    'podtl_id'      => $d->podtl_id ? (int) $d->podtl_id : null,
                    'batch_no'      => $d->batch_no,
                    'grade_cd'      => $d->grade_cd ?? '',
                    'retur_qty'     => (float) $d->retur_qty,
                    'harga_satuan'  => (float) $d->harga_satuan,
                    'ppn_persen'    => (float) ($d->ppn_persen ?? 0),
                    'pph_persen'    => (float) ($d->pph_persen ?? 0),
                    'alasan_reject' => $d->alasan_reject ?? '',
                    'catatan_txt'   => $d->catatan_txt ?? '',
                ])
                ->all(),
        ];

        return view('gudang.retur.create', compact(
            'gudangList',
            'userGudangId',
            'supplierList',
            'suppliersJson',
            'barangList',
            'poList',
            'selectedPo',
            'defaultSj',
            'nextReturNo',
            'isEdit',
            'retur',
            'editReturData'
        ));
    }

    public function update(StoreReturRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $retur = $this->returService->getById($id);
        if ($denied = $this->guardGudangAccess((int) $retur->gudang_id, $request->wantsJson(), 'Anda tidak memiliki hak akses ke gudang dokumen ini.')) {
            return $denied;
        }

        try {
            $payload = $request->validated();
            if ($deniedTarget = $this->guardGudangAccess((int) $payload['gudang_id'], $request->wantsJson(), 'Anda tidak memiliki hak akses ke gudang tujuan yang dipilih.')) {
                return $deniedTarget;
            }

            $lampiranFile = $request->hasFile('lampiran') ? $request->file('lampiran') : null;
            $updated = $this->returService->update($id, $payload, $lampiranFile);

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Perubahan dokumen retur {$updated->retur_no} berhasil disimpan.",
                    'data'    => $updated,
                ]);
            }

            return redirect()
                ->route('gudang.retur.show', $updated->retur_id)
                ->with('success', "Perubahan dokumen retur {$updated->retur_no} berhasil disimpan.");
        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(int $id): View|JsonResponse
    {
        $retur = $this->returService->getById($id);
        if ($denied = $this->guardGudangAccess((int) $retur->gudang_id, false, 'Anda tidak memiliki hak akses ke gudang dokumen ini.')) {
            return $denied;
        }
        $retur->loadMissing([
            'supplier',
            'gudang',
            'po',
            'terima',
            'hutang',
            'refundKasBank',
            'refundJurnal',
            'details.barang.satuanDasar',
        ]);

        $stokLedgers = DatStokLedger::where('dokumen_no', $retur->retur_no)
            ->where('deleted_st', false)
            ->with(['barang.satuanDasar', 'gudang'])
            ->orderBy('ledger_id')
            ->get();

        $kasBankList = MstKasBank::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('nama_akun')
            ->get();

        if (request()->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Detail retur pembelian berhasil diambil.',
                'data'    => $retur,
                'ledgers' => $stokLedgers,
            ]);
        }

        return view('gudang.retur.show', compact('retur', 'stokLedgers', 'kasBankList'));
    }

    public function void(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $returDoc = $this->returService->getById($id);
        if ($denied = $this->guardGudangAccess((int) $returDoc->gudang_id, false, 'Anda tidak memiliki hak akses ke gudang dokumen ini.')) {
            return $denied;
        }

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

    public function settleRefund(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $returDoc = $this->returService->getById($id);
        if ($denied = $this->guardGudangAccess((int) $returDoc->gudang_id, false, 'Anda tidak memiliki hak akses ke gudang dokumen ini.')) {
            return $denied;
        }

        $validated = $request->validate([
            'refund_tgl'     => ['required', 'date'],
            'kas_bank_id'    => ['required', 'integer', 'exists:mst_kas_bank,kas_bank_id'],
            'refund_nominal' => ['required', 'numeric', 'gt:0'],
            'refund_ref_no'  => ['nullable', 'string', 'max:100'],
            'catatan'        => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $retur = $this->returService->settleRefund($id, $validated, auth()->user());

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Penerimaan refund {$retur->retur_no} berhasil dicatat.",
                    'data'    => $retur,
                ]);
            }

            return redirect()
                ->route('gudang.retur.show', $retur->retur_id)
                ->with('success', "Penerimaan refund untuk dokumen {$retur->retur_no} berhasil dicatat dan dijurnal.");
        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function uploadLampiran(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $returDoc = $this->returService->getById($id);
        if ($denied = $this->guardGudangAccess((int) $returDoc->gudang_id, false, 'Anda tidak memiliki hak akses ke gudang dokumen ini.')) {
            return $denied;
        }

        $request->validate([
            'lampiran' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'lampiran.required' => 'Pilih berkas lampiran terlebih dahulu.',
            'lampiran.mimes'    => 'Lampiran harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'lampiran.max'      => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        try {
            $retur = $this->returService->updateLampiran($id, $request->file('lampiran'), auth()->user());

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Lampiran dokumen {$retur->retur_no} berhasil disimpan.",
                    'data'    => $retur,
                ]);
            }

            return redirect()
                ->route('gudang.retur.show', $retur->retur_id)
                ->with('success', "Lampiran dokumen {$retur->retur_no} berhasil disimpan.");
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

    public function deleteLampiran(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $returDoc = $this->returService->getById($id);
        if ($denied = $this->guardGudangAccess((int) $returDoc->gudang_id, false, 'Anda tidak memiliki hak akses ke gudang dokumen ini.')) {
            return $denied;
        }

        try {
            $retur = $this->returService->deleteLampiran($id, auth()->user());

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Lampiran dokumen {$retur->retur_no} berhasil dihapus.",
                    'data'    => $retur,
                ]);
            }

            return redirect()
                ->route('gudang.retur.show', $retur->retur_id)
                ->with('success', "Lampiran dokumen {$retur->retur_no} berhasil dihapus.");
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
        $this->guardGudangAccess((int) $retur->gudang_id, false, 'Anda tidak memiliki hak akses ke gudang dokumen ini.');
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
        $excludeReturId = $request->input('exclude_retur_id') ? (int) $request->input('exclude_retur_id') : null;

        if (!$gudangId) {
            return response()->json(['status' => 'error', 'message' => 'Gudang wajib dipilih.'], 422);
        }
        if ($denied = $this->guardGudangAccess($gudangId, true)) {
            return $denied;
        }

        $batches = $this->returService->getAvailableBatches($gudangId, $barangId, $supplierId, $excludeReturId);

        return response()->json([
            'status' => 'success',
            'data'   => $batches->map(function ($b) {
                return [
                    'stok_id'           => $b->stok_id,
                    'barang_id'         => $b->barang_id,
                    'barang_nm'         => $b->barang?->barang_nm,
                    'barang_cd'         => $b->barang?->barang_cd,
                    'satuan'            => $b->barang?->satuanDasar?->satuan_nm ?? 'Satuan',
                    'tgl_batas_retur'   => $b->getAttribute('tgl_batas_retur'),
                    'batch_no'          => $b->batch_no,
                    'sisa_qty'          => (float) $b->sisa_qty,
                    'harga_satuan'      => (float) $b->harga_satuan,
                    'expired_tgl'       => $b->expired_tgl ? $b->expired_tgl->format('d/m/Y') : null,
                    'supplier_id'       => $b->getAttribute('supplier_id'),
                    'supplier_nm'       => $b->getAttribute('supplier_nm'),
                    'terima_id'         => $b->getAttribute('terima_id'),
                    'terima_no'         => $b->getAttribute('terima_no'),
                    'terima_tgl'        => $b->getAttribute('terima_tgl'),
                    'terima_tgl_iso'    => $b->getAttribute('terima_tgl_iso'),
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
        if ($denied = $this->guardGudangAccess($gudangId, true)) {
            return $denied;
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
        if ($denied = $this->guardGudangAccess($gudangId, true)) {
            return $denied;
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
    public function getGrnData(int $id, Request $request): JsonResponse
    {
        $excludeReturId = $request->query('exclude_retur_id') ? (int) $request->query('exclude_retur_id') : null;
        $data = $this->returService->getGrnData($id, $excludeReturId);
        if ($denied = $this->guardGudangAccess((int) ($data['gudang_id'] ?? 0), true, 'Anda tidak memiliki hak akses ke gudang dokumen GRN ini.')) {
            return $denied;
        }

        return response()->json([
            'status' => 'success',
            'data'   => $data,
        ]);
    }

    /**
     * Endpoint API untuk mengambil detail barang & batch yang sudah diterima dari dokumen PO terpilih.
     * Digunakan untuk auto-populate baris formulir retur secara otomatis.
     */
    public function getPoData(int $poId, Request $request): JsonResponse
    {
        $excludeReturId = $request->query('exclude_retur_id') ? (int) $request->query('exclude_retur_id') : null;
        $po = DatPoHdr::with([
            'supplier',
            'details.barang.satuanDasar',
            'details.pajak',
            'penerimaan.details'
        ])->findOrFail($poId);

        if ($denied = $this->guardGudangAccess((int) $po->gudang_id, true, 'Anda tidak memiliki hak akses ke gudang dokumen PO ini.')) {
            return $denied;
        }

        $excludedReplaceByPodtl = [];
        if ($excludeReturId) {
            $excludedRetur = DatReturHdr::with('details')
                ->where('retur_id', $excludeReturId)
                ->where('deleted_st', false)
                ->where('status_cd', 'COMPLETED')
                ->first();
            if ($excludedRetur && $excludedRetur->tindakan_cd === 'REPLACE' && (int) $excludedRetur->po_id === $poId) {
                foreach ($excludedRetur->details->where('deleted_st', false) as $ed) {
                    if ($ed->podtl_id) {
                        $excludedReplaceByPodtl[(int) $ed->podtl_id] = ($excludedReplaceByPodtl[(int) $ed->podtl_id] ?? 0.0) + (float) $ed->retur_qty;
                    }
                }
            }
        }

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
                    'terima_id'      => $terima->terima_id,
                    'terima_no'      => $terima->terima_no,
                    'suratjalan_no'  => $terima->suratjalan_no,
                    'terima_tgl'      => $terima->terima_tgl ? $terima->terima_tgl->format('d/m/Y') : null,
                    'terima_tgl_iso'  => $terima->terima_tgl ? $terima->terima_tgl->format('Y-m-d') : null,
                    'tgl_batas_retur' => $terima->tgl_batas_retur ? $terima->tgl_batas_retur->format('Y-m-d') : null,
                    'billing_badge'  => $grnBilling['billing_badge'],
                ];
            }
        }
        $sjString = implode(', ', array_unique(array_filter($sjList)));

        $podtlIds = $po->details
            ->filter(fn ($d) => ((float) $d->terima_qty + (float) ($excludedReplaceByPodtl[(int) $d->podtl_id] ?? 0.0)) > 0)
            ->pluck('podtl_id')
            ->all();
        $nonReplaceByPodtl = $this->returService->getNonReplaceReturnedByPodtlIds($podtlIds, $excludeReturId);

        foreach ($po->details as $dtl) {
            $effectiveTerimaQty = (float) $dtl->terima_qty + (float) ($excludedReplaceByPodtl[(int) $dtl->podtl_id] ?? 0.0);
            // Hanya muat item yang kuantitas terimanya sudah lebih dari 0
            if ($effectiveTerimaQty > 0) {
                // Kumpulkan batch yang pernah diterima khusus untuk item barang ini
                $receivedBatches = [];
                $latestTerimaTglIso = null;
                $latestBatasReturIso = null;
                if ($po->penerimaan) {
                    foreach ($po->penerimaan->where('deleted_st', false) as $terima) {
                        foreach ($terima->details as $tdtl) {
                            if ($tdtl->podtl_id == $dtl->podtl_id || $tdtl->barang_id == $dtl->barang_id) {
                                $receivedBatches[] = $tdtl->batch_no;
                                if ($terima->terima_tgl) {
                                    $tglIso = $terima->terima_tgl instanceof \Carbon\CarbonInterface
                                        ? $terima->terima_tgl->format('Y-m-d')
                                        : date('Y-m-d', strtotime((string) $terima->terima_tgl));
                                    if ($latestTerimaTglIso === null || $tglIso > $latestTerimaTglIso) {
                                        $latestTerimaTglIso = $tglIso;
                                        $latestBatasReturIso = $terima->tgl_batas_retur
                                            ? ($terima->tgl_batas_retur instanceof \Carbon\CarbonInterface
                                                ? $terima->tgl_batas_retur->format('Y-m-d')
                                                : date('Y-m-d', strtotime((string) $terima->tgl_batas_retur)))
                                            : null;
                                    }
                                }
                            }
                        }
                    }
                }

                $itemTax = $this->returService->resolveSourceTaxInfo(
                    $dtl->pajak_id ? (int) $dtl->pajak_id : null,
                    (float) ($dtl->ppn_persen ?? 0)
                );

                $terimaQty = round($effectiveTerimaQty, 4);
                $prevNonReplace = (float) ($nonReplaceByPodtl[(int) $dtl->podtl_id] ?? 0.0);
                $sisaReturQty = round(max(0.0, $terimaQty - $prevNonReplace), 4);

                $items[] = [
                    'podtl_id'         => $dtl->podtl_id,
                    'barang_id'        => $dtl->barang_id,
                    'barang_nm'        => $dtl->barang?->barang_nm,
                    'barang_cd'        => $dtl->barang?->barang_cd,
                    'satuan'           => $dtl->barang?->satuanDasar?->satuan_nm ?? 'Satuan',
                    'terima_tgl'       => $latestTerimaTglIso,
                    'tgl_batas_retur'  => $latestBatasReturIso,
                    'terima_qty'       => $terimaQty,
                    'sisa_retur_qty' => $sisaReturQty,
                    'harga_nominal'  => (float) $dtl->harga_nominal,
                    'ppn_persen'     => $itemTax['ppn_persen'],
                    'pph_persen'     => $itemTax['pph_persen'],
                    'pph_jenis'      => $itemTax['pph_jenis'],
                    'batches'        => array_values(array_unique($receivedBatches)),
                ];
            }
        }

        $firstTaxDtl = $po->details->first(fn ($d) => !empty($d->pajak_id) || (float) ($d->ppn_persen ?? 0) > 0);
        if ($firstTaxDtl) {
            $poTax = $this->returService->resolveSourceTaxInfo(
                $firstTaxDtl->pajak_id ? (int) $firstTaxDtl->pajak_id : null,
                (float) ($firstTaxDtl->ppn_persen ?? 0)
            );
        } elseif ((float) ($po->dpp_nominal ?? 0) > 0 && (float) ($po->ppn_nominal ?? 0) > 0) {
            $fallbackPct = round(((float) $po->ppn_nominal / (float) $po->dpp_nominal) * 100, 2);
            $poTax = $this->returService->resolveSourceTaxInfo(null, $fallbackPct);
        } else {
            $poTax = ['ppn_persen' => 0.0, 'pph_persen' => 0.0, 'pph_jenis' => null];
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'po_id'                  => $po->po_id,
                'po_no'                  => $po->po_no,
                'supplier_id'            => $po->supplier_id,
                'supplier_nm'            => $po->supplier?->supplier_nm,
                'gudang_id'              => $po->gudang_id,
                'ppn_persen'             => $poTax['ppn_persen'],
                'pph_persen'             => $poTax['pph_persen'],
                'pph_jenis'              => $poTax['pph_jenis'],
                'suratjalan_supplier_no' => $sjString,
                'billing_status'         => $this->returService->resolveBillingStatus(null, $po->po_no),
                'grns'                   => $grns,
                'items'                  => $items,
            ],
        ]);
    }

    /**
     * API AJAX untuk mengambil daftar retur REPLACE terbuka (OPEN/PARTIAL) milik supplier tertentu.
     */
    public function getOpenReplaceReturs(Request $request): JsonResponse
    {
        $supplierId = (int) $request->input('supplier_id');
        if ($supplierId <= 0) {
            return response()->json([
                'status' => 'success',
                'returs' => [],
            ]);
        }

        $poId = $request->filled('po_id') ? (int) $request->input('po_id') : null;
        $user = auth()->user();
        $allowedGudangIds = ($user && !$user->isSuperAdmin()) ? $user->getAllowedGudangIds() : null;
        $returs = $this->returService->getOpenReplaceRetursForSupplier($supplierId, $poId, $allowedGudangIds);

        return response()->json([
            'status' => 'success',
            'returs' => $returs,
        ]);
    }
}


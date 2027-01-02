<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstJenisBarang;
use App\Services\Gudang\StokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProduksiStokController extends Controller
{
    public function __construct(
        protected StokService $stokService
    ) {}

    /**
     * Dashboard monitoring stok hasil produksi: Olahan Setengah Jadi (WIP) & Barang Jadi (FG).
     */
    public function index(Request $request): View|JsonResponse
    {
        $viewType = $request->input('view', 'split');
        $defaultPerPage = ($viewType === 'split') ? 100 : 20;
        $perPage = (int) $request->input('per_page', $defaultPerPage);

        $search = $request->input('search');
        $status = $request->input('status');
        $jenisBarangId = $request->input('jenis_barang_id') ? (int) $request->input('jenis_barang_id') : null;

        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $gudangList = $user ? $user->getAllowedGudangList() : collect();

        // Hanya jenis barang WIP dan FG
        $jenisBarangList = MstJenisBarang::active()
            ->whereIn('jenis_barang_cd', ['WIP', 'FG'])
            ->orderBy('jenis_barang_nm')
            ->get();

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

        // Scope produksi: hanya hitung & tampilkan WIP dan FG
        $kpiMetrics = $this->stokService->getStokKpiMetrics($effectiveGudang, 'produksi');

        if ($viewType === 'batch') {
            $stokList = $this->stokService->getMonitoringStok($perPage, $effectiveGudang, $search, $status, $jenisBarangId, 'produksi');
            $summaryList = null;
            $dataForJson = $stokList;
        } else {
            $summaryList = $this->stokService->getStokSummaryByBarang($perPage, $effectiveGudang, $search, $status, $jenisBarangId, 'produksi');
            $stokList = null;
            $dataForJson = $summaryList;
        }

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        if ($request->wantsJson()) {
            if (!$canViewNilai) {
                unset($kpiMetrics['total_nilai']);
            }
            $this->sanitizeStokJsonPaginator($dataForJson, $canViewHarga, $canViewNilai);

            return response()->json([
                'status'      => 'success',
                'view'        => $viewType,
                'kpi_metrics' => $kpiMetrics,
                'data'        => $dataForJson,
                'permissions' => [
                    'can_view_harga' => $canViewHarga,
                    'can_view_nilai' => $canViewNilai,
                ],
            ]);
        }

        return view('produksi.stok.index', compact(
            'summaryList',
            'stokList',
            'gudangList',
            'jenisBarangList',
            'jenisBarangId',
            'search',
            'gudangId',
            'status',
            'viewType',
            'kpiMetrics',
            'canViewHarga',
            'canViewNilai'
        ));
    }

    /**
     * Tampilan audit kartu stok (Stock Ledger) khusus hasil produksi (WIP & FG).
     */
    public function ledger(Request $request): View|JsonResponse
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $perPage = (int) $request->input('per_page', 25);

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

        // Hanya barang hasil produksi (WIP & FG)
        $barangList = MstBarang::active()
            ->whereHas('jenisBarang', fn($q) => $q->whereIn('jenis_barang_cd', ['WIP', 'FG']))
            ->with(['satuanDasar', 'jenisBarang'])
            ->orderBy('barang_nm')
            ->get();

        $requestedBarangId = $request->input('barang_id') ? (int) $request->input('barang_id') : null;
        $selectedBarang = ($requestedBarangId ? $barangList->firstWhere('barang_id', $requestedBarangId) : null)
            ?? $barangList->first();
        $barangId = $selectedBarang?->barang_id;

        $ledgerList = $selectedBarang
            ? $this->stokService->getKartuStok($selectedBarang->barang_id, $effectiveGudang, $startDate, $endDate, $perPage)
            : null;

        $totalStok = $selectedBarang
            ? $this->stokService->getTotalStock($selectedBarang->barang_id, $effectiveGudang)
            : 0;

        $totalReleased = 0.0;
        $totalReturHold = 0.0;
        if ($selectedBarang) {
            $splitQuery = \App\Models\Gudang\DatStokBatch::where('barang_id', $selectedBarang->barang_id)
                ->where('deleted_st', false)
                ->where('sisa_qty', '>', 0);
            if ($effectiveGudang !== null) {
                is_array($effectiveGudang)
                    ? $splitQuery->whereIn('gudang_id', $effectiveGudang)
                    : $splitQuery->where('gudang_id', (int) $effectiveGudang);
            }
            foreach ($splitQuery->get(['sisa_qty', 'grade_cd', 'status_batch']) as $sb) {
                $g = strtoupper(trim((string) ($sb->grade_cd ?? '')));
                $st = strtoupper(trim((string) ($sb->status_batch ?: 'RELEASED')));
                if ($g === 'RETUR' || $st !== 'RELEASED') {
                    $totalReturHold += (float) $sb->sisa_qty;
                } else {
                    $totalReleased += (float) $sb->sisa_qty;
                }
            }
        }

        $hasFilter = !empty($gudangId) || !empty($startDate) || !empty($endDate);
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        if ($request->boolean('ajax_refresh') || $request->ajax()) {
            $html = view('produksi.stok.partials.ledger-table-content', compact(
                'ledgerList',
                'selectedBarang',
                'totalStok',
                'totalReleased',
                'totalReturHold',
                'canViewHarga',
                'canViewNilai'
            ))->render();

            return response()->json([
                'html'       => $html,
                'total'      => $ledgerList ? $ledgerList->total() : 0,
                'has_filter' => $hasFilter,
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'           => 'success',
                'barang'           => $selectedBarang,
                'total_stok'       => $totalStok,
                'total_released'   => $totalReleased,
                'total_retur_hold' => $totalReturHold,
                'data'             => $ledgerList,
            ]);
        }

        return view('produksi.stok.ledger', compact(
            'ledgerList',
            'selectedBarang',
            'barangList',
            'gudangList',
            'barangId',
            'gudangId',
            'startDate',
            'endDate',
            'totalStok',
            'totalReleased',
            'totalReturHold',
            'hasFilter',
            'canViewHarga',
            'canViewNilai'
        ));
    }

    /**
     * Endpoint API JSON untuk melihat isi dan penelusuran (traceability) batch WIP / FG.
     */
    public function batchDetail(Request $request, string $batchNo): JsonResponse
    {
        $barangId = $request->input('barang_id') ? (int) $request->input('barang_id') : null;
        $user = auth()->user();
        $allowedGudangIds = ($user && !$user->isSuperAdmin()) ? $user->getAllowedGudangIds() : null;

        if ($allowedGudangIds !== null) {
            $batchGudangIds = $this->stokService->resolveBatchGudangIds($batchNo, $barangId);

            if (!empty($batchGudangIds) && empty(array_intersect($batchGudangIds, $allowedGudangIds))) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses ke gudang tempat batch ini berada.',
                ], 403);
            }
        }

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();
        $data = $this->stokService->getBatchTraceability($batchNo, $barangId, $allowedGudangIds);
        $data = $this->sanitizeBatchDetailData($data, $canViewHarga, $canViewNilai);
        return response()->json($data);
    }

    protected function getStokVisibility(): array
    {
        $user = auth()->user();
        return [
            (bool) ($user && $user->canViewStokHarga()),
            (bool) ($user && $user->canViewStokNilai()),
        ];
    }

    protected function sanitizeStokJsonPaginator($paginator, bool $canViewHarga, bool $canViewNilai): void
    {
        if (!$paginator || ($canViewHarga && $canViewNilai)) {
            return;
        }

        $collection = method_exists($paginator, 'getCollection') ? $paginator->getCollection() : collect($paginator);
        $collection->transform(function ($row) use ($canViewHarga, $canViewNilai) {
            $arr = is_array($row) ? $row : (method_exists($row, 'toArray') ? $row->toArray() : (array) $row);
            if (!$canViewHarga) {
                unset($arr['harga_satuan']);
            }
            if (!$canViewNilai) {
                unset($arr['total_sisa_nilai'], $arr['sisa_nilai'], $arr['nilai_persediaan'], $arr['nilai_total'], $arr['nilai']);
            }
            if (!empty($arr['stok_batches']) && is_array($arr['stok_batches'])) {
                foreach ($arr['stok_batches'] as &$b) {
                    if (!$canViewHarga) {
                        unset($b['harga_satuan']);
                    }
                    if (!$canViewNilai) {
                        unset($b['sisa_nilai'], $b['nilai']);
                    }
                }
                unset($b);
            }
            return $arr;
        });
    }

    protected function sanitizeBatchDetailData(array $data, bool $canViewHarga, bool $canViewNilai): array
    {
        if (!empty($data['stok']['items']) && is_array($data['stok']['items'])) {
            foreach ($data['stok']['items'] as &$item) {
                if (!$canViewHarga) {
                    unset($item['harga_satuan']);
                }
                if (!$canViewNilai) {
                    unset($item['sisa_nilai']);
                }
            }
            unset($item);
        }

        if (!empty($data['inbound']['terima_list']) && is_array($data['inbound']['terima_list'])) {
            foreach ($data['inbound']['terima_list'] as &$terima) {
                if (!$canViewHarga) {
                    unset($terima['harga_nominal']);
                }
                if (!$canViewNilai) {
                    unset($terima['subtotal']);
                }
            }
            unset($terima);
        }

        if (!empty($data['inbound']['produksi']) && is_array($data['inbound']['produksi'])) {
            if (!$canViewHarga) {
                unset($data['inbound']['produksi']['hpp_satuan']);
            }
        }

        if (!empty($data['outbound']['pemakaian_list']) && is_array($data['outbound']['pemakaian_list'])) {
            foreach ($data['outbound']['pemakaian_list'] as &$pakai) {
                if (!$canViewHarga) {
                    unset($pakai['harga_satuan']);
                }
                if (!$canViewNilai) {
                    unset($pakai['total_harga']);
                }
            }
            unset($pakai);
        }

        $data['permissions'] = [
            'can_view_harga' => $canViewHarga,
            'can_view_nilai' => $canViewNilai,
        ];

        return $data;
    }
}

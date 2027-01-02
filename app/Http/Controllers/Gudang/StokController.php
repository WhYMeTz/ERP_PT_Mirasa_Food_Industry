<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Gudang\DatStokBatch;
use App\Models\Gudang\DatStokLedger;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstJenisBarang;
use App\Services\Gudang\StokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StokController extends Controller
{
    public function __construct(
        protected StokService $stokService
    ) {}

    /**
     * Tampilan dashboard monitoring stok gudang (Ringkasan per-Barang 2-Level & Detail per-Batch).
     */
    public function index(Request $request): View|JsonResponse
    {
        $viewType = $request->input('view', 'split');
        $defaultPerPage = ($viewType === 'split') ? 100 : 20;
        $perPage = (int) $request->input('per_page', $defaultPerPage);

        $search = $request->input('search');
        $status = $request->input('status'); // 'tersedia', 'menipis', 'habis', 'aman', or null for all
        $fefoFilter = $request->input('fefo'); // 'expired', 'h7', 'h30', 'quarantine', 'released', or null
        $jenisBarangId = $request->input('jenis_barang_id') ? (int) $request->input('jenis_barang_id') : null;

        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $jenisBarangList = MstJenisBarang::active()
            ->whereNotIn('jenis_barang_cd', ['WIP', 'FG'])
            ->orderBy('jenis_barang_nm')
            ->get();

        $requestedGudangId = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        // Validasi hak akses gudang:
        if ($requestedGudangId !== null) {
            if ($user && !$user->canAccessGudang($requestedGudangId)) {
                // Jika tidak punya akses ke gudang yang diminta, fallback ke daftar gudang yang diizinkan
                $effectiveGudang = $allowedGudangIds;
                $gudangId = null;
            } else {
                $effectiveGudang = $requestedGudangId;
                $gudangId = $requestedGudangId;
            }
        } else {
            // Pilihan "Semua Gudang":
            // Superadmin dapat melihat keseluruhan gudang.
            // Admin Gudang HANYA melihat gudang-gudang yang di-assign padanya ($allowedGudangIds).
            $effectiveGudang = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;
            $gudangId = null;
        }

        $kpiMetrics = $this->stokService->getStokKpiMetrics($effectiveGudang, 'bahan');

        if ($viewType === 'batch') {
            $stokList = $this->stokService->getMonitoringStok($perPage, $effectiveGudang, $search, $status, $jenisBarangId, 'bahan', $fefoFilter);
            $summaryList = null;
            $dataForJson = $stokList;
        } else {
            $summaryList = $this->stokService->getStokSummaryByBarang($perPage, $effectiveGudang, $search, $status, $jenisBarangId, 'bahan', $fefoFilter);
            $stokList = null;
            $dataForJson = $summaryList;
        }

        if ($request->wantsJson()) {
            [$canViewHarga, $canViewNilai] = $this->getStokVisibility();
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

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        return view('gudang.stok.index', compact(
            'summaryList',
            'stokList',
            'gudangList',
            'jenisBarangList',
            'jenisBarangId',
            'search',
            'gudangId',
            'status',
            'fefoFilter',
            'viewType',
            'kpiMetrics',
            'canViewHarga',
            'canViewNilai'
        ));
    }


    /**
     * Tampilan audit kartu stok (Stock Ledger) per barang dan mutasi IN / OUT (Khusus Bahan Baku & Penolong).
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

        $barangList = MstBarang::active()
            ->whereHas('jenisBarang', fn($q) => $q->whereNotIn('jenis_barang_cd', ['WIP', 'FG']))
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

        $hasActiveFilter = !empty($startDate) || !empty($endDate) || !empty($gudangId);
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        if ($request->boolean('ajax_refresh') || $request->ajax()) {
            $kpiHtml = view('gudang.stok.partials.ledger-kpi-cards', compact(
                'selectedBarang',
                'totalStok',
                'ledgerList',
                'canViewHarga',
                'canViewNilai'
            ))->render();

            $html = view('gudang.stok.partials.ledger-table-content', compact(
                'ledgerList',
                'selectedBarang',
                'gudangId',
                'canViewHarga',
                'canViewNilai'
            ))->render();

            return response()->json([
                'html'       => $html,
                'kpi_html'   => $kpiHtml,
                'total'      => $ledgerList ? $ledgerList->total() : 0,
                'has_filter' => $hasActiveFilter,
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'     => 'success',
                'barang'     => $selectedBarang,
                'total_stok' => $totalStok,
                'data'       => $ledgerList,
            ]);
        }

        return view('gudang.stok.ledger', compact(
            'ledgerList',
            'selectedBarang',
            'barangList',
            'gudangList',
            'barangId',
            'gudangId',
            'startDate',
            'endDate',
            'totalStok',
            'hasActiveFilter',
            'canViewHarga',
            'canViewNilai'
        ));
    }

    /**
     * Halaman Rekapitulasi Stok Komoditas & Valuasi Persediaan (Blueprint 10 - Rekap Stok).
     * Mendukung Snapshot Harian (Daily Balance Sheet seperti Excel PT Mirasa) & Split Tab:
     * - Tab 'hasil_produksi': Stok Gudang Jadi (FG & WIP)
     * - Tab 'bahan': Stok Bahan Baku & Penolong (RAW, BP, PACK, SUPP)
     */
    public function rekap(Request $request): View|JsonResponse
    {
        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $jenisBarangList = MstJenisBarang::active()->orderBy('jenis_barang_nm')->get();

        $requestedGudangId = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        // Validasi hak akses gudang:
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

        $tab = $request->input('tab', 'hasil_produksi');
        if (!in_array($tab, ['hasil_produksi', 'bahan'])) {
            $tab = 'hasil_produksi';
        }
        $tanggal = $request->input('tanggal', date('Y-m-d'));
        
        $dateObj = \Carbon\Carbon::parse($tanggal);
        $prevDate = $dateObj->copy()->subDay()->toDateString();
        $nextDate = $dateObj->copy()->addDay()->toDateString();
        $isToday = $dateObj->isToday();

        $dayNameIndo = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
        ][$dateObj->format('l')] ?? $dateObj->format('l');
        $monthNameIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ][$dateObj->month] ?? $dateObj->format('F');
        $formattedDateIndo = $dayNameIndo . ', ' . $dateObj->format('d') . ' ' . $monthNameIndo . ' ' . $dateObj->format('Y');

        $filters = [
            'tab'             => $tab,
            'tanggal'         => $tanggal,
            'gudang_id'       => $gudangId,
            'search'          => $request->input('search'),
            'status'          => $request->input('status', 'all'), // 'all', 'bergerak', 'aman', 'rendah', 'habis'
            'jenis_cd'        => $request->input('jenis_cd', 'all'), // 'all', 'FG', 'WIP', 'RAW', 'BP', 'PACK', 'SUPP'
            'jenis_barang_id' => $request->input('jenis_barang_id') ? (int) $request->input('jenis_barang_id') : null,
        ];

        $perPage = (int) $request->input('per_page', 50);
        $rekapList = $this->stokService->getRekapStok($filters, $perPage, $effectiveGudang);
        $totals = $this->stokService->getRekapStokTotals($filters, $effectiveGudang);

        $selectedGudang = $gudangId ? MstGudang::find($gudangId) : null;

        $hasActiveFilter = !empty($filters['search'])
            || !empty($filters['gudang_id'])
            || ($filters['jenis_cd'] ?? 'all') !== 'all'
            || ($filters['status'] ?? 'all') !== 'all';

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        if ($request->boolean('ajax_refresh') || $request->ajax()) {
            $kpiHtml = view('gudang.stok.partials.rekap-kpi-cards', compact(
                'totals',
                'tab',
                'tanggal',
                'canViewHarga',
                'canViewNilai'
            ))->render();

            $html = view('gudang.stok.partials.rekap-table-content', compact(
                'rekapList',
                'totals',
                'gudangId',
                'tanggal',
                'canViewHarga',
                'canViewNilai'
            ))->render();

            return response()->json([
                'html'       => $html,
                'kpi_html'   => $kpiHtml,
                'total'      => $rekapList->total(),
                'has_filter' => $hasActiveFilter,
                'meta'       => [
                    'tab'                 => $tab,
                    'tanggal'             => $tanggal,
                    'prev_date'           => $prevDate,
                    'next_date'           => $nextDate,
                    'is_today'            => $isToday,
                    'today_date'          => date('Y-m-d'),
                    'formatted_date_indo' => $formattedDateIndo,
                    'sku_habis'           => (int) ($totals['sku_habis'] ?? 0),
                    'sku_rendah'          => (int) ($totals['sku_rendah'] ?? 0),
                ],
            ]);
        }

        if ($request->wantsJson()) {
            if (!$canViewNilai) {
                unset($totals['grand_nilai_persediaan']);
            }
            $this->sanitizeStokJsonPaginator($rekapList, $canViewHarga, $canViewNilai);

            return response()->json([
                'status'      => 'success',
                'tab'         => $tab,
                'tanggal'     => $tanggal,
                'totals'      => $totals,
                'data'        => $rekapList,
                'permissions' => [
                    'can_view_harga' => $canViewHarga,
                    'can_view_nilai' => $canViewNilai,
                ],
            ]);
        }

        return view('gudang.stok.rekap', compact(
            'rekapList',
            'totals',
            'gudangList',
            'selectedGudang',
            'jenisBarangList',
            'filters',
            'gudangId',
            'tab',
            'tanggal',
            'prevDate',
            'nextDate',
            'isToday',
            'formattedDateIndo',
            'hasActiveFilter',
            'canViewHarga',
            'canViewNilai'
        ));
    }

    /**
     * Export Excel Rekap Stok (Blueprint 10)
     */
    public function exportRekapExcel(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $requestedGudangId = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        if ($requestedGudangId !== null && $user && !$user->canAccessGudang($requestedGudangId)) {
            $effectiveGudang = $allowedGudangIds;
            $gudangId = null;
        } else {
            $effectiveGudang = $requestedGudangId ?: (($user && $user->isSuperAdmin()) ? null : $allowedGudangIds);
            $gudangId = $requestedGudangId;
        }

        $tab = $request->input('tab', 'hasil_produksi');
        $tanggal = $request->input('tanggal', date('Y-m-d'));

        $filters = [
            'tab'             => $tab,
            'tanggal'         => $tanggal,
            'gudang_id'       => $gudangId,
            'search'          => $request->input('search'),
            'status'          => $request->input('status', 'all'),
            'jenis_cd'        => $request->input('jenis_cd', 'all'),
            'jenis_barang_id' => $request->input('jenis_barang_id') ? (int) $request->input('jenis_barang_id') : null,
        ];

        // Ambil semua data (tanpa paginasi untuk export)
        $items = $this->stokService->getRekapStok($filters, 10000, $effectiveGudang)->items();

        $selectedGudang = $gudangId ? MstGudang::find($gudangId) : null;
        $gudangNm = $selectedGudang ? $selectedGudang->gudang_nm : 'Semua Gudang';

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        $exporter = new \App\Exports\Gudang\RekapStokExport(
            $items,
            $gudangNm,
            $filters['status'],
            $filters['search'],
            $user ? $user->name : 'Staff Gudang',
            \Carbon\Carbon::now()->format('d/m/Y H:i'),
            $canViewNilai
        );

        $tabPrefix = $tab === 'hasil_produksi' ? 'Gudang_Jadi' : 'Bahan_Baku';
        $filename = 'Rekap_Stok_' . $tabPrefix . '_' . $tanggal . '_' . date('His') . '.xlsx';
        return $exporter->download($filename);
    }

    /**
     * Export PDF Rekap Stok (Blueprint 10)
     */
    public function exportRekapPdf(Request $request): \Illuminate\Http\Response
    {
        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $requestedGudangId = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        if ($requestedGudangId !== null && $user && !$user->canAccessGudang($requestedGudangId)) {
            $effectiveGudang = $allowedGudangIds;
            $gudangId = null;
        } else {
            $effectiveGudang = $requestedGudangId ?: (($user && $user->isSuperAdmin()) ? null : $allowedGudangIds);
            $gudangId = $requestedGudangId;
        }

        $tab = $request->input('tab', 'hasil_produksi');
        $tanggal = $request->input('tanggal', date('Y-m-d'));

        $filters = [
            'tab'             => $tab,
            'tanggal'         => $tanggal,
            'gudang_id'       => $gudangId,
            'search'          => $request->input('search'),
            'status'          => $request->input('status', 'all'),
            'jenis_cd'        => $request->input('jenis_cd', 'all'),
            'jenis_barang_id' => $request->input('jenis_barang_id') ? (int) $request->input('jenis_barang_id') : null,
        ];

        $items = $this->stokService->getRekapStok($filters, 10000, $effectiveGudang)->items();
        $totals = $this->stokService->getRekapStokTotals($filters, $effectiveGudang);
        $selectedGudang = $gudangId ? MstGudang::find($gudangId) : null;
        $gudangNm = $selectedGudang ? $selectedGudang->gudang_nm : 'Semua Gudang';

        $logoPath = public_path('images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('gudang.stok.pdf_rekap', [
            'items'          => $items,
            'totals'         => $totals,
            'selectedGudang' => $selectedGudang,
            'gudangNm'       => $gudangNm,
            'filters'        => $filters,
            'logoBase64'     => $logoBase64,
            'printedBy'      => $user ? ($user->karyawan?->karyawan_nm ?? ($user->name ?? 'Staff Gudang')) : 'Staff Gudang',
            'printedAt'      => \Carbon\Carbon::now()->format('d/m/Y H:i'),
            'canViewHarga'   => $canViewHarga,
            'canViewNilai'   => $canViewNilai,
        ])->setPaper('a4', 'landscape');

        $tabPrefix = $tab === 'hasil_produksi' ? 'Gudang_Jadi' : 'Bahan_Baku';
        $filename = 'Rekap_Stok_' . $tabPrefix . '_' . $tanggal . '_' . date('His') . '.pdf';
        return $pdf->stream($filename);
    }

    /**
     * Update status batch (RELEASED / QUARANTINE / HOLD) dengan guard hak akses gudang.
     */
    public function updateBatchStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status_batch' => 'required|in:RELEASED,QUARANTINE,HOLD',
            'alasan'       => 'nullable|string|max:255',
        ]);

        $user = auth()->user();
        $batch = DatStokBatch::where('deleted_st', false)->findOrFail($id);

        if ($user && !$user->canAccessGudang((int) $batch->gudang_id)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk mengubah status batch di gudang ini.',
            ], 403);
        }

        try {
            $updated = $this->stokService->updateBatchStatus(
                $id,
                $request->input('status_batch'),
                $request->input('alasan'),
                $user
            );

            return response()->json([
                'status'       => 'success',
                'message'      => "Status batch {$updated->batch_no} berhasil diubah menjadi {$updated->status_batch}.",
                'status_batch' => $updated->status_batch,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Export Excel Lacak Stok Batch (stok.index).
     */
    public function exportExcel(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$effectiveGudang, $gudangId, $gudangNm] = $this->resolveGudangFilter($request);

        $search = $request->input('search');
        $status = $request->input('status');
        $fefoFilter = $request->input('fefo');
        $jenisBarangId = $request->input('jenis_barang_id') ? (int) $request->input('jenis_barang_id') : null;

        $batches = $this->stokService->getMonitoringStok(
            10000,
            $effectiveGudang,
            $search,
            $status,
            $jenisBarangId,
            'bahan',
            $fefoFilter
        )->items();

        $user = auth()->user();
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();
        $exporter = new \App\Exports\Gudang\StokBatchExport(
            $batches,
            $gudangNm,
            $status,
            $fefoFilter,
            $search,
            $user ? $user->name : 'Staff Gudang',
            \Carbon\Carbon::now()->format('d/m/Y H:i'),
            $canViewNilai
        );

        return $exporter->download('Lacak_Stok_Bahan_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Export PDF Lacak Stok Batch (stok.index).
     */
    public function exportPdf(Request $request): \Illuminate\Http\Response
    {
        [$effectiveGudang, $gudangId, $gudangNm] = $this->resolveGudangFilter($request);

        $search = $request->input('search');
        $status = $request->input('status');
        $fefoFilter = $request->input('fefo');
        $jenisBarangId = $request->input('jenis_barang_id') ? (int) $request->input('jenis_barang_id') : null;

        $batches = $this->stokService->getMonitoringStok(
            10000,
            $effectiveGudang,
            $search,
            $status,
            $jenisBarangId,
            'bahan',
            $fefoFilter
        )->items();

        $user = auth()->user();
        $logoPath = public_path('images/logo.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('gudang.stok.pdf_stok', [
            'batches'      => $batches,
            'gudangNm'     => $gudangNm,
            'filters'      => ['search' => $search, 'status' => $status, 'fefo' => $fefoFilter],
            'logoBase64'   => $logoBase64,
            'printedBy'    => $user ? ($user->karyawan?->karyawan_nm ?? ($user->name ?? 'Staff Gudang')) : 'Staff Gudang',
            'printedAt'    => \Carbon\Carbon::now()->format('d/m/Y H:i'),
            'canViewHarga' => $canViewHarga,
            'canViewNilai' => $canViewNilai,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Lacak_Stok_Bahan_' . date('Ymd_His') . '.pdf');
    }

    /**
     * Export Excel Kartu Stok (stok.ledger).
     */
    public function exportLedgerExcel(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$effectiveGudang, $gudangId, $gudangNm] = $this->resolveGudangFilter($request);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $barangId = $request->input('barang_id') ? (int) $request->input('barang_id') : null;

        $selectedBarang = $barangId
            ? MstBarang::with(['satuanDasar', 'jenisBarang'])->find($barangId)
            : MstBarang::active()->whereHas('jenisBarang', fn($q) => $q->whereNotIn('jenis_barang_cd', ['WIP', 'FG']))->with(['satuanDasar', 'jenisBarang'])->orderBy('barang_nm')->first();

        $ledgers = $selectedBarang
            ? $this->stokService->getKartuStokForExport($selectedBarang->barang_id, $effectiveGudang, $startDate, $endDate)
            : collect();

        $totalStok = $selectedBarang
            ? $this->stokService->getTotalStock($selectedBarang->barang_id, $effectiveGudang)
            : 0.0;

        $user = auth()->user();
        $exporter = new \App\Exports\Gudang\StokLedgerExport(
            $ledgers,
            $selectedBarang,
            $gudangNm,
            $startDate,
            $endDate,
            $totalStok,
            $user ? $user->name : 'Staff Gudang',
            \Carbon\Carbon::now()->format('d/m/Y H:i')
        );

        $kode = $selectedBarang?->barang_cd ?? 'ALL';
        return $exporter->download('Kartu_Stok_' . $kode . '_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Export PDF Kartu Stok (stok.ledger).
     */
    public function exportLedgerPdf(Request $request): \Illuminate\Http\Response
    {
        [$effectiveGudang, $gudangId, $gudangNm] = $this->resolveGudangFilter($request);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $barangId = $request->input('barang_id') ? (int) $request->input('barang_id') : null;

        $selectedBarang = $barangId
            ? MstBarang::with(['satuanDasar', 'jenisBarang'])->find($barangId)
            : MstBarang::active()->whereHas('jenisBarang', fn($q) => $q->whereNotIn('jenis_barang_cd', ['WIP', 'FG']))->with(['satuanDasar', 'jenisBarang'])->orderBy('barang_nm')->first();

        $ledgers = $selectedBarang
            ? $this->stokService->getKartuStokForExport($selectedBarang->barang_id, $effectiveGudang, $startDate, $endDate)
            : collect();

        $totalStok = $selectedBarang
            ? $this->stokService->getTotalStock($selectedBarang->barang_id, $effectiveGudang)
            : 0.0;

        $user = auth()->user();
        $logoPath = public_path('images/logo.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('gudang.stok.pdf_ledger', [
            'ledgers'        => $ledgers,
            'selectedBarang' => $selectedBarang,
            'gudangNm'       => $gudangNm,
            'startDate'      => $startDate,
            'endDate'        => $endDate,
            'totalStok'      => $totalStok,
            'logoBase64'     => $logoBase64,
            'printedBy'      => $user ? ($user->karyawan?->karyawan_nm ?? ($user->name ?? 'Staff Gudang')) : 'Staff Gudang',
            'printedAt'      => \Carbon\Carbon::now()->format('d/m/Y H:i'),
            'canViewHarga'   => $canViewHarga,
            'canViewNilai'   => $canViewNilai,
        ])->setPaper('a4', 'landscape');

        $kode = $selectedBarang?->barang_cd ?? 'ALL';
        return $pdf->stream('Kartu_Stok_' . $kode . '_' . date('Ymd_His') . '.pdf');
    }

    /**
     * Helper internal untuk memvalidasi dan menyelesaikan cakupan gudang yang diizinkan.
     */
    protected function resolveGudangFilter(Request $request): array
    {
        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $requestedGudangId = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        if ($requestedGudangId !== null && $user && !$user->canAccessGudang($requestedGudangId)) {
            $effectiveGudang = $allowedGudangIds;
            $gudangId = null;
        } else {
            $effectiveGudang = $requestedGudangId ?: (($user && $user->isSuperAdmin()) ? null : $allowedGudangIds);
            $gudangId = $requestedGudangId;
        }

        $selectedGudang = $gudangId ? MstGudang::find($gudangId) : null;
        $gudangNm = $selectedGudang ? $selectedGudang->gudang_nm : 'Semua Gudang';

        return [$effectiveGudang, $gudangId, $gudangNm];
    }

    /**
     * Endpoint API JSON untuk melihat isi dan penelusuran (traceability) batch.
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

    /**
     * Halaman Rekonsiliasi Persediaan (Batch vs Ledger vs COA Neraca).
     */
    public function rekonsiliasi(Request $request): View
    {
        $user = auth()->user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $requestedGudangId = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        $gudangId = null;
        $effectiveAllowedIds = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;

        if ($requestedGudangId !== null) {
            if (!$user || $user->canAccessGudang($requestedGudangId)) {
                $gudangId = $requestedGudangId;
            }
        }

        $rekonData = $this->stokService->getRekonsiliasiStokCoa($gudangId, $effectiveAllowedIds);
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        return view('gudang.stok.rekonsiliasi', compact('rekonData', 'gudangList', 'gudangId', 'canViewHarga', 'canViewNilai'));
    }

    /**
     * Ambil flag visibilitas harga satuan dan nilai persediaan untuk user aktif.
     */
    protected function getStokVisibility(): array
    {
        $user = auth()->user();
        return [
            (bool) ($user && $user->canViewStokHarga()),
            (bool) ($user && $user->canViewStokNilai()),
        ];
    }

    /**
     * Hapus field harga/nilai pada paginator JSON jika user tidak berhak melihatnya.
     */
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

    /**
     * Hapus field harga/nilai pada payload JSON batchDetail dan sertakan flag permissions.
     */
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

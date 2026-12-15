<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\Penjualan\DatSoHdr;
use App\Services\Penjualan\SoService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalSoController extends Controller
{
    public function __construct(
        protected SoService $soService
    ) {}

    /**
     * Portal Atasan: Daftar & Antrean Verifikasi PO Penjualan (Sales Order).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->canApprovePo(), 403, 'Anda tidak memiliki wewenang untuk mengakses Verifikasi PO Penjualan.');

        $status = strtoupper(trim((string) $request->query('status', 'ALL')));
        $validStatuses = ['ALL', 'PENDING_APPROVAL', 'APPROVED', 'REVISION', 'REJECTED', 'PROCESSING', 'PARTIAL', 'COMPLETED', 'CANCELLED'];
        if (!in_array($status, $validStatuses, true)) {
            $status = 'ALL';
        }

        $preset = strtoupper(trim((string) $request->query('preset', 'ALL')));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        if ($preset === 'TODAY') {
            $dateFrom = $dateTo = now()->toDateString();
        } elseif ($preset === '7D') {
            $dateFrom = now()->subDays(7)->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($preset === '30D') {
            $dateFrom = now()->subDays(30)->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($preset === 'MONTH') {
            $dateFrom = now()->startOfMonth()->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($preset === 'LAST_MONTH') {
            $dateFrom = now()->subMonth()->startOfMonth()->toDateString();
            $dateTo = now()->subMonth()->endOfMonth()->toDateString();
        } elseif ($preset === 'ALL') {
            $dateFrom = '';
            $dateTo = '';
        }

        $search = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        // Base query (periode + search) untuk KPI konsisten — khusus PO Penjualan reguler (tanpa PJL/JBP)
        $baseQuery = DatSoHdr::query()
            ->with(['customer', 'details.barang'])
            ->where('deleted_st', false)
            ->regularSoOnly();

        if ($dateFrom !== '') {
            $baseQuery->whereDate('so_tgl', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $baseQuery->whereDate('so_tgl', '<=', $dateTo);
        }
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('so_no', 'ilike', "%{$search}%")
                    ->orWhere('customer_po_no', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_nm', 'ilike', "%{$search}%")
                            ->orWhere('customer_cd', 'ilike', "%{$search}%");
                    });
            });
        }

        // Hitung KPI dari baseQuery sebelum filter status
        $kpiRows = (clone $baseQuery)->get(['so_id', 'status_cd', 'total_tagihan']);
        $pendingCollection = $kpiRows->where('status_cd', 'PENDING_APPROVAL');
        $approvedCollection = $kpiRows->whereIn('status_cd', ['APPROVED', 'PROCESSING', 'PARTIAL']);
        $revisionCollection = $kpiRows->where('status_cd', 'REVISION');
        $rejectedCollection = $kpiRows->where('status_cd', 'REJECTED');
        $activeOmzetCollection = $kpiRows->whereNotIn('status_cd', ['CANCELLED', 'REJECTED']);

        $kpi = [
            'pending_count'  => $pendingCollection->count(),
            'pending_nilai'  => (float) $pendingCollection->sum('total_tagihan'),
            'approved_count' => $approvedCollection->count(),
            'approved_nilai' => (float) $approvedCollection->sum('total_tagihan'),
            'revision_count' => $revisionCollection->count(),
            'rejected_count' => $rejectedCollection->count(),
            'total_docs'     => $kpiRows->count(),
            'total_omzet'    => (float) $activeOmzetCollection->sum('total_tagihan'),
        ];

        // Terapkan filter status & urutkan PENDING_APPROVAL paling atas
        $listQuery = clone $baseQuery;
        if ($status !== 'ALL') {
            $listQuery->where('status_cd', $status);
        }

        $orders = $listQuery
            ->orderByRaw("CASE status_cd WHEN 'PENDING_APPROVAL' THEN 1 WHEN 'REVISION' THEN 2 WHEN 'APPROVED' THEN 3 WHEN 'PROCESSING' THEN 4 WHEN 'PARTIAL' THEN 5 WHEN 'COMPLETED' THEN 6 WHEN 'REJECTED' THEN 7 ELSE 8 END ASC")
            ->orderByDesc('so_tgl')
            ->orderByDesc('so_id')
            ->paginate($perPage)
            ->withQueryString();

        return view('approval.so.index', compact(
            'orders',
            'kpi',
            'status',
            'preset',
            'dateFrom',
            'dateTo',
            'search',
            'perPage'
        ));
    }

    /**
     * Portal Atasan: Halaman Review & Verifikasi PO Penjualan.
     */
    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        abort_unless($user && $user->canApprovePo(), 403, 'Anda tidak memiliki wewenang untuk meninjau PO Penjualan.');

        $so = $this->soService->getById($id);
        $receivableStatus = $this->soService->checkCustomerTopStatus((int) $so->customer_id);
        $barangIds = $so->details->pluck('barang_id')->filter()->unique()->values()->all();
        $stockMap = $this->soService->getStockAvailabilityMap($barangIds);

        // Acuan HPP terbaru per produk (khusus untuk pertimbangan verifikasi Pimpinan)
        $latestPackagingHpps = \App\Models\Produksi\DatPackagingHdr::whereIn('barang_jadi_id', $barangIds)
            ->where('status_cd', 'POSTED')
            ->where('deleted_st', false)
            ->where('hpp_per_karton', '>', 0)
            ->orderByDesc('pack_tgl')
            ->orderByDesc('pack_id')
            ->get(['barang_jadi_id', 'hpp_per_karton'])
            ->groupBy('barang_jadi_id')
            ->map(fn ($group) => (float) $group->first()->hpp_per_karton);

        $hppMap = [];
        foreach ($so->details as $dtl) {
            $bId = (int) $dtl->barang_id;
            if (!isset($hppMap[$bId])) {
                $hppMap[$bId] = (float) ($latestPackagingHpps[$bId] ?? ($dtl->barang?->harga_beli_standar ?? 0));
            }
        }

        return view('approval.so.show', compact(
            'so',
            'receivableStatus',
            'stockMap',
            'hppMap'
        ));
    }

    /**
     * Portal Atasan: Setujui PO Penjualan.
     */
    public function approve(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canApprovePo(), 403, 'Anda tidak memiliki wewenang untuk menyetujui PO Penjualan.');

        $validated = $request->validate([
            'approval_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $actor = $user->name ?? $user->nama_lengkap ?? 'Pimpinan';
            $so = $this->soService->approveOrder($id, $validated['approval_notes'] ?? null, $actor);

            return redirect()
                ->route('gudang.po.approval_center.so_show', $so->so_id)
                ->with('success', "PO Penjualan {$so->so_no} telah disetujui dan diteruskan ke antrean Pengeluaran Barang Gudang FG.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Portal Atasan: Minta Revisi PO Penjualan.
     */
    public function revision(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canApprovePo(), 403, 'Anda tidak memiliki wewenang untuk meminta revisi PO Penjualan.');

        $validated = $request->validate([
            'approval_notes' => 'required|string|max:1000',
        ], [
            'approval_notes.required' => 'Catatan revisi wajib diisi agar admin penjualan mengetahui bagian yang perlu diperbaiki.',
        ]);

        try {
            $actor = $user->name ?? $user->nama_lengkap ?? 'Pimpinan';
            $so = $this->soService->requestRevision($id, $validated['approval_notes'], $actor);

            return redirect()
                ->route('gudang.po.approval_center.so_show', $so->so_id)
                ->with('success', "PO Penjualan {$so->so_no} dikembalikan ke Admin Penjualan dengan status Perlu Revisi.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Portal Atasan: Tolak PO Penjualan.
     */
    public function reject(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canApprovePo(), 403, 'Anda tidak memiliki wewenang untuk menolak PO Penjualan.');

        $validated = $request->validate([
            'approval_notes' => 'required|string|max:1000',
        ], [
            'approval_notes.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $actor = $user->name ?? $user->nama_lengkap ?? 'Pimpinan';
            $so = $this->soService->rejectOrder($id, $validated['approval_notes'], $actor);

            return redirect()
                ->route('gudang.po.approval_center.so_show', $so->so_id)
                ->with('success', "PO Penjualan {$so->so_no} telah ditolak.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

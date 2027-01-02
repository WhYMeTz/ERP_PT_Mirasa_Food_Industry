<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatStokBatch;
use App\Services\Gudang\PoService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PoApprovalController extends Controller
{
    public function __construct(
        protected PoService $poService
    ) {}

    /**
     * Dashboard & Portal Khusus Eksekutif / Atasan (InvestIQ Style - Merah & Putih)
     * Optimized with single query for better performance
     */
    public function approvalCenter(Request $request): View
    {
        $statusFilter = $request->query('status', 'ALL');
        $activeView   = $request->query('view', 'dashboard');

        // Periode (rentang tanggal PO) - dipakai oleh kartu ringkasan & daftar antrean
        $dateFrom = $request->query('date_from');
        $dateTo   = $request->query('date_to');
        $periodActive = (bool) ($dateFrom || $dateTo);
        $applyPeriod = function ($q) use ($dateFrom, $dateTo) {
            if ($dateFrom) {
                $q->whereDate('po_tgl', '>=', $dateFrom);
            }
            if ($dateTo) {
                $q->whereDate('po_tgl', '<=', $dateTo);
            }
            return $q;
        };

        if ($periodActive) {
            $fmt = fn ($d) => Carbon::parse($d)->translatedFormat('d M Y');
            $periodLabel = $dateFrom && $dateTo
                ? $fmt($dateFrom) . ' - ' . $fmt($dateTo)
                : ($dateFrom ? 'Sejak ' . $fmt($dateFrom) : 'S/d ' . $fmt($dateTo));
        } else {
            $periodLabel = now()->translatedFormat('F Y');
        }

        $user = Auth::user();
        $allowedGudangIds = ($user && !$user->isSuperAdmin()) ? $user->getAllowedGudangIds() : null;
        $applyGudangScope = function ($q) use ($allowedGudangIds) {
            if ($allowedGudangIds !== null) {
                if (empty($allowedGudangIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('gudang_id', $allowedGudangIds);
                }
            }
            return $q;
        };

        // Statistik KPI Utama (Live Data dari Database) - Optimized with single query
        $baseQuery = $applyGudangScope($applyPeriod(DatPoHdr::where('deleted_st', false)));
        
        $stats = $baseQuery->selectRaw("
            COUNT(*) as total_count,
            COUNT(CASE WHEN status_cd = 'PENDING_APPROVAL' THEN 1 END) as pending_count,
            SUM(CASE WHEN status_cd = 'PENDING_APPROVAL' THEN total_tagihan ELSE 0 END) as pending_total_rp,
            COUNT(CASE WHEN status_cd = 'REVISION' THEN 1 END) as revision_count,
            COUNT(CASE WHEN status_cd IN ('ORDERED', 'PARTIAL') THEN 1 END) as ordered_count,
            COUNT(CASE WHEN status_cd IN ('COMPLETED', 'CLOSED') THEN 1 END) as completed_count
        ")->first();

        $totalPoCount = (int) ($stats->total_count ?? 0);
        $pendingCount = (int) ($stats->pending_count ?? 0);
        $pendingTotalRp = (float) ($stats->pending_total_rp ?? 0);
        $revisionCount = (int) ($stats->revision_count ?? 0);
        $orderedCount = (int) ($stats->ordered_count ?? 0);
        $completedCount = (int) ($stats->completed_count ?? 0);

        // Approved this month stats
        $monthQuery = $applyGudangScope(
            DatPoHdr::where('deleted_st', false)
                ->whereIn('status_cd', ['APPROVED', 'COMPLETED', 'PARTIAL', 'ORDERED'])
        );
        if ($periodActive) {
            $applyPeriod($monthQuery);
        } else {
            $monthQuery->whereMonth('po_tgl', now()->month)
                ->whereYear('po_tgl', now()->year);
        }
        $monthStats = $monthQuery
            ->selectRaw('COUNT(*) as count, SUM(total_tagihan) as total_rp')
            ->first();

        $approvedThisMonthCount = (int) ($monthStats->count ?? 0);
        $approvedThisMonthRp = (float) ($monthStats->total_rp ?? 0);

        // Antrean PO dengan eager loading optimized
        $query = $applyGudangScope(DatPoHdr::with([
            'supplier:supplier_id,supplier_nm,supplier_cd,email,alamat_txt',
            'approver:id,name,email',
            'details' => function($q) {
                // Catatan: jangan pakai ->limit() di sini; pada eager load limit berlaku
                // untuk seluruh hasil (bukan per PO) sehingga detail banyak PO ikut hilang.
                $q->select('po_id', 'barang_id', 'pesan_qty', 'harga_nominal', 'subtotal_tagihan')
                  ->with('barang:barang_id,barang_nm,barang_cd,jenis_barang_id');
            }
        ])->where('deleted_st', false));

        if ($statusFilter === 'PENDING_APPROVAL') {
            $query->where('status_cd', 'PENDING_APPROVAL');
        } elseif ($statusFilter === 'REVISION') {
            $query->where('status_cd', 'REVISION');
        } elseif ($statusFilter === 'HISTORY') {
            $query->whereIn('status_cd', ['APPROVED', 'COMPLETED', 'REJECTED', 'PARTIAL']);
        }

        // Filter periode (rentang tanggal PO)
        $applyPeriod($query);

        // Pencarian: Mitra Supplier, No. PO, nama/kode barang (tidak peduli huruf besar/kecil)
        $searchTerm = trim((string) $request->query('q', $request->query('search', '')));
        if ($searchTerm !== '') {
            $like = '%' . mb_strtolower(str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $searchTerm)) . '%';
            $query->where(function ($w) use ($like) {
                $w->whereRaw('LOWER(po_no) LIKE ?', [$like])
                  ->orWhereHas('supplier', fn ($s) => $s->whereRaw('LOWER(supplier_nm) LIKE ?', [$like]))
                  ->orWhereHas('details.barang', fn ($b) => $b
                        ->whereRaw('LOWER(barang_nm) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(barang_cd) LIKE ?', [$like]));
            });
        }

        $poList = $query->orderByRaw("CASE 
                WHEN status_cd = 'PENDING_APPROVAL' THEN 1 
                WHEN status_cd = 'REVISION' THEN 2 
                ELSE 3 
            END")
            ->orderByDesc('po_tgl')
            ->orderByDesc('po_id')
            ->paginate(20); // Increase per page for better UX

        return view('approval.po.dashboard', compact(
            'totalPoCount',
            'pendingCount',
            'pendingTotalRp',
            'revisionCount',
            'orderedCount',
            'completedCount',
            'approvedThisMonthCount',
            'approvedThisMonthRp',
            'poList',
            'statusFilter',
            'activeView',
            'periodActive',
            'periodLabel'
        ));
    }

    /**
     * Halaman Khusus Atasan: Monitoring Real-Time Selisih Produksi vs Gudang
     */
    public function selisihProduksiPage(): View
    {
        $selisihProduksi = $this->getSelisihProduksiData();
        $perusahaans = DB::table('mst_gudang')
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->whereIn('tipe_gudang_cd', ['Pusat', 'Cabang', 'Anak Perusahaan'])
            ->orderBy('gudang_id')
            ->get(['gudang_cd', 'gudang_nm', 'tipe_gudang_cd']);

        return view('approval.po.selisih_produksi', compact('selisihProduksi', 'perusahaans'));
    }

    public function selisihProduksi(): JsonResponse
    {
        return response()->json([
            'status'    => 'success',
            'data'      => $this->getSelisihProduksiData(),
            'synced_at' => now()->format('H:i:s'),
        ]);
    }

    public function tandaiSelisihDitinjau(Request $request, int $outputId): JsonResponse
    {
        $validated = $request->validate([
            'atasan_catatan' => 'nullable|string|max:500',
        ]);

        $reviewer = Auth::user()?->name ?? 'Pimpinan';
        $updated = DB::table('dat_produksi_dtl')
            ->where('output_id', $outputId)
            ->where('deleted_st', false)
            ->update([
                'atasan_reviewed_st' => true,
                'atasan_reviewed_by' => $reviewer,
                'atasan_reviewed_at' => now(),
                'atasan_catatan'     => !empty($validated['atasan_catatan']) ? trim($validated['atasan_catatan']) : null,
            ]);

        if (!$updated) {
            return response()->json(['status' => 'error', 'message' => 'Item tidak ditemukan.'], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Item selisih ditandai sudah ditinjau oleh Pimpinan.',
            'data'    => $this->getSelisihProduksiData(),
        ]);
    }

    public function tandaiSelisihPackagingDitinjau(Request $request, int $packId): JsonResponse
    {
        $validated = $request->validate([
            'atasan_catatan' => 'nullable|string|max:500',
        ]);

        $reviewer = Auth::user()?->name ?? 'Pimpinan';
        $updated = DB::table('dat_packaging_hdr')
            ->where('pack_id', $packId)
            ->where('deleted_st', false)
            ->update([
                'atasan_reviewed_st' => true,
                'atasan_reviewed_by' => $reviewer,
                'atasan_reviewed_at' => now(),
                'atasan_catatan'     => !empty($validated['atasan_catatan']) ? trim($validated['atasan_catatan']) : null,
            ]);

        if (!$updated) {
            return response()->json(['status' => 'error', 'message' => 'Dokumen packaging tidak ditemukan.'], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Selisih pengemasan FG ditandai sudah ditinjau oleh Pimpinan.',
            'data'    => $this->getSelisihProduksiData(),
        ]);
    }

    private function getSelisihProduksiData(): array
    {
        $baseQuery = DB::table('dat_produksi_dtl as d')
            ->join('dat_produksi_hdr as h', 'h.produksi_id', '=', 'd.produksi_id')
            ->leftJoin('mst_barang as b', 'b.barang_id', '=', 'd.barang_id')
            ->leftJoin('mst_gudang as g', 'g.gudang_id', '=', 'h.gudang_id')
            ->where('h.deleted_st', false)
            ->where('d.deleted_st', false)
            ->where(function ($q) {
                $q->whereRaw('ABS(COALESCE(d.selisih_qty, 0)) > 0.0001')
                  ->orWhere('d.verif_status', 'REVISI');
            });

        $summary = (clone $baseQuery)->selectRaw("
            SUM(CASE WHEN COALESCE(d.atasan_reviewed_st, false) = false THEN 1 ELSE 0 END) as total_item,
            SUM(CASE WHEN COALESCE(d.atasan_reviewed_st, false) = false AND d.verif_status = 'REVISI' THEN 1 ELSE 0 END) as total_revisi,
            COALESCE(SUM(CASE WHEN COALESCE(d.atasan_reviewed_st, false) = false AND d.verif_status = 'VERIFIED' THEN COALESCE(d.selisih_qty, 0) ELSE 0 END), 0) as net_selisih_kg,
            SUM(CASE WHEN COALESCE(d.atasan_reviewed_st, false) = true THEN 1 ELSE 0 END) as total_reviewed
        ")->first();

        $rawRows = (clone $baseQuery)
            ->leftJoin('dat_pakai_hdr as pk', 'pk.pakai_id', '=', 'h.pakai_id')
            ->select([
                'd.output_id',
                'h.produksi_id',
                'h.produksi_no',
                'h.produksi_tgl',
                'h.shift_cd',
                'h.lokasi_pabrik',
                'h.lini_produksi',
                'h.batch_wip_no',
                'h.catatan_txt as prod_catatan',
                'h.created_by as prod_created_by',
                'h.created_at as prod_created_at',
                'h.pakai_id',
                'pk.pakai_no',
                'pk.pakai_tgl',
                'pk.status_st as pakai_status',
                'pk.created_by as pakai_created_by',
                'pk.created_at as pakai_created_at',
                'g.gudang_nm',
                'b.barang_nm',
                'b.barang_cd',
                'd.batch_no',
                'd.satuan_cd',
                'd.qty_hasil',
                'd.qty_kg',
                'd.qty_terima_gudang',
                'd.selisih_qty',
                'd.verif_status',
                'd.verif_catatan',
                'd.verif_by',
                'd.verif_at',
                'd.atasan_reviewed_st',
                'd.atasan_reviewed_by',
                'd.atasan_reviewed_at',
                'd.atasan_catatan',
            ])
            ->orderByRaw('COALESCE(d.atasan_reviewed_st, false) ASC')
            ->orderByDesc('h.produksi_tgl')
            ->orderByDesc('d.verif_at')
            ->orderByDesc('d.output_id')
            ->limit(50)
            ->get();

        $userIds = $rawRows->pluck('prod_created_by')
            ->merge($rawRows->pluck('pakai_created_by'))
            ->filter(fn($v) => is_numeric($v))
            ->map(fn($v) => (int) $v)
            ->unique()
            ->values();
        $userMap = $userIds->isNotEmpty()
            ? DB::table('users')->whereIn('id', $userIds)->pluck('name', 'id')->toArray()
            : [];

        $pakaiIds = $rawRows->pluck('pakai_id')->filter()->unique()->values();
        $pakaiItemsMap = [];
        if ($pakaiIds->isNotEmpty()) {
            $pakaiDtls = DB::table('dat_pakai_dtl as pd')
                ->join('mst_barang as pb', 'pb.barang_id', '=', 'pd.barang_id')
                ->leftJoin('mst_satuan as ps', 'ps.satuan_id', '=', 'pb.satuan_dasar_id')
                ->whereIn('pd.pakai_id', $pakaiIds)
                ->where('pd.deleted_st', false)
                ->select('pd.pakai_id', 'pb.barang_nm', 'pd.batch_no', 'pd.qty_keluar', 'ps.satuan_cd')
                ->get();
            foreach ($pakaiDtls as $pd) {
                $q = (float) ($pd->qty_keluar ?? 0);
                $pakaiItemsMap[$pd->pakai_id][] = [
                    'nama'  => $pd->barang_nm,
                    'batch' => $pd->batch_no ?: '-',
                    'qty'   => number_format($q, fmod($q, 1) === 0.0 ? 0 : 2, ',', '.'),
                    'sat'   => strtoupper($pd->satuan_cd ?: 'KG'),
                ];
            }
        }

        $prodIds = $rawRows->pluck('produksi_id')->filter()->unique()->values();
        $docOutputsMap = [];
        if ($prodIds->isNotEmpty()) {
            $allDocDtls = DB::table('dat_produksi_dtl as od')
                ->leftJoin('mst_barang as ob', 'ob.barang_id', '=', 'od.barang_id')
                ->whereIn('od.produksi_id', $prodIds)
                ->where('od.deleted_st', false)
                ->select('od.output_id', 'od.produksi_id', 'ob.barang_nm', 'od.satuan_cd', 'od.qty_hasil', 'od.qty_kg', 'od.qty_terima_gudang', 'od.selisih_qty', 'od.verif_status')
                ->orderBy('od.output_id')
                ->get();
            foreach ($allDocDtls as $od) {
                $qs = (float) ($od->qty_hasil > 0 ? $od->qty_hasil : $od->qty_kg);
                $qt = $od->qty_terima_gudang !== null ? (float) $od->qty_terima_gudang : null;
                $docOutputsMap[$od->produksi_id][] = [
                    'output_id'    => (int) $od->output_id,
                    'barang_nm'    => $od->barang_nm ?? '-',
                    'satuan'       => strtoupper(trim((string) ($od->satuan_cd ?: 'KG'))),
                    'qty_setor'    => $qs,
                    'qty_terima'   => $qt,
                    'selisih'      => (float) ($od->selisih_qty ?? 0),
                    'verif_status' => $od->verif_status ?? 'PENDING',
                ];
            }
        }

        $resolveName = function ($raw) use ($userMap): string {
            if (is_numeric($raw) && isset($userMap[(int) $raw])) {
                return (string) $userMap[(int) $raw];
            }
            return $raw ? (string) $raw : 'Operator';
        };

        $rows = $rawRows->map(function ($r) use ($resolveName, $pakaiItemsMap, $docOutputsMap) {
                $qtySetor = (float) ($r->qty_hasil > 0 ? $r->qty_hasil : $r->qty_kg);
                $qtyTerima = $r->qty_terima_gudang !== null ? (float) $r->qty_terima_gudang : null;
                $selisih = (float) ($r->selisih_qty ?? 0);
                $sat = strtoupper(trim((string) ($r->satuan_cd ?: 'KG')));
                $rawLoc = strtoupper(trim((string) ($r->lokasi_pabrik ?? 'MFI')));
                if (in_array($rawLoc, ['BMB', 'TIMUR', 'CV-BMB', 'BAHTERA'], true)) {
                    $pabrikCd = 'BMB';
                } elseif ($rawLoc === '' || $rawLoc === 'BARAT') {
                    $pabrikCd = 'MFI';
                } else {
                    $pabrikCd = $rawLoc;
                }

                return [
                    'source'           => 'PRODUKSI',
                    'output_id'        => (int) $r->output_id,
                    'produksi_id'      => (int) $r->produksi_id,
                    'produksi_no'      => $r->produksi_no,
                    'produksi_tgl'     => $r->produksi_tgl ? Carbon::parse($r->produksi_tgl)->format('d/m/Y') : '-',
                    'produksi_tgl_iso' => $r->produksi_tgl ? Carbon::parse($r->produksi_tgl)->format('Y-m-d') : '',
                    'shift_cd'         => $r->shift_cd ?: '-',
                    'pabrik_cd'        => $pabrikCd,
                    'lini'             => trim(str_ireplace('PRODUKSI', '', (string) ($r->lini_produksi ?? ''))) ?: '-',
                    'gudang_nm'        => $r->gudang_nm ?? '-',
                    'barang_nm'        => $r->barang_nm ?? '-',
                    'barang_cd'        => $r->barang_cd ?? '',
                    'batch_no'         => $r->batch_no ?: ($r->batch_wip_no ?: 'BELUM TERBIT'),
                    'satuan'           => $sat,
                    'qty_setor'        => $qtySetor,
                    'qty_terima'       => $qtyTerima,
                    'selisih'          => $selisih,
                    'verif_status'     => $r->verif_status ?? 'VERIFIED',
                    'verif_catatan'    => $r->verif_catatan ?? '',
                    'verif_by'         => $r->verif_by ?? '',
                    'verif_at'         => $r->verif_at ? Carbon::parse($r->verif_at)->format('d/m/Y H:i') : '',
                    'prod_by'          => $resolveName($r->prod_created_by),
                    'prod_at'          => $r->prod_created_at ? Carbon::parse($r->prod_created_at)->format('d/m/Y H:i') : '',
                    'prod_catatan'     => $r->prod_catatan ?? '',
                    'pakai_no'         => $r->pakai_no ?? '',
                    'pakai_tgl'        => $r->pakai_tgl ? Carbon::parse($r->pakai_tgl)->format('d/m/Y') : '',
                    'pakai_status'     => $r->pakai_status ?? '',
                    'pakai_by'         => $r->pakai_no ? $resolveName($r->pakai_created_by) : '',
                    'pakai_at'         => $r->pakai_created_at ? Carbon::parse($r->pakai_created_at)->format('d/m/Y H:i') : '',
                    'pakai_items'      => $r->pakai_id ? ($pakaiItemsMap[$r->pakai_id] ?? []) : [],
                    'doc_outputs'      => $docOutputsMap[$r->produksi_id] ?? [],
                    'atasan_reviewed'  => (bool) ($r->atasan_reviewed_st ?? false),
                    'atasan_by'        => $r->atasan_reviewed_by ?? '',
                    'atasan_at'        => $r->atasan_reviewed_at ? Carbon::parse($r->atasan_reviewed_at)->format('d/m/Y H:i') : '',
                    'atasan_catatan'   => $r->atasan_catatan ?? '',
                ];
            })
            ->values()
            ->all();

        $totalItem = (int) ($summary->total_item ?? 0);
        $totalRevisi = (int) ($summary->total_revisi ?? 0);
        $totalReviewed = (int) ($summary->total_reviewed ?? 0);
        $netSelisihKtn = 0.0;

        // Gabungkan selisih dari Lini Packaging (FG) jika kolom verifikasi sudah tersedia
        if (\Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_hdr', 'selisih_karton')) {
            $packBase = DB::table('dat_packaging_hdr as p')
                ->leftJoin('mst_barang as b', 'b.barang_id', '=', 'p.barang_jadi_id')
                ->leftJoin('mst_gudang as g', 'g.gudang_id', '=', 'p.gudang_id')
                ->where('p.deleted_st', false)
                ->where('p.status_cd', '!=', 'VOID')
                ->where(function ($q) {
                    $q->whereRaw('ABS(COALESCE(p.selisih_karton, 0)) > 0.0001')
                      ->orWhere('p.verif_status', 'REVISI');
                });

            $packSummary = (clone $packBase)->selectRaw("
                SUM(CASE WHEN COALESCE(p.atasan_reviewed_st, false) = false THEN 1 ELSE 0 END) as total_item,
                SUM(CASE WHEN COALESCE(p.atasan_reviewed_st, false) = false AND p.verif_status = 'REVISI' THEN 1 ELSE 0 END) as total_revisi,
                COALESCE(SUM(CASE WHEN COALESCE(p.atasan_reviewed_st, false) = false AND p.verif_status = 'VERIFIED' THEN COALESCE(p.selisih_karton, 0) ELSE 0 END), 0) as net_selisih_ktn,
                SUM(CASE WHEN COALESCE(p.atasan_reviewed_st, false) = true THEN 1 ELSE 0 END) as total_reviewed
            ")->first();

            $totalItem += (int) ($packSummary->total_item ?? 0);
            $totalRevisi += (int) ($packSummary->total_revisi ?? 0);
            $totalReviewed += (int) ($packSummary->total_reviewed ?? 0);
            $netSelisihKtn = (float) ($packSummary->net_selisih_ktn ?? 0);

            $rawPacks = (clone $packBase)
                ->leftJoin('dat_pakai_hdr as pk', 'pk.pakai_id', '=', 'p.pakai_id')
                ->select([
                    'p.pack_id',
                    'p.pack_no',
                    'p.pack_tgl',
                    'p.shift',
                    'p.batch_no',
                    'p.catatan_txt as pack_catatan',
                    'p.created_by as pack_created_by',
                    'p.created_at as pack_created_at',
                    'p.pakai_id',
                    'pk.pakai_no',
                    'pk.pakai_tgl',
                    'pk.status_st as pakai_status',
                    'pk.created_by as pakai_created_by',
                    'pk.created_at as pakai_created_at',
                    'g.gudang_cd',
                    'g.gudang_nm',
                    'b.barang_nm',
                    'b.barang_cd',
                    'p.hasil_karton_qty',
                    'p.qty_terima_gudang',
                    'p.selisih_karton',
                    'p.verif_status',
                    'p.verif_catatan',
                    'p.verif_by',
                    'p.verif_at',
                    'p.atasan_reviewed_st',
                    'p.atasan_reviewed_by',
                    'p.atasan_reviewed_at',
                    'p.atasan_catatan',
                ])
                ->orderByRaw('COALESCE(p.atasan_reviewed_st, false) ASC')
                ->orderByDesc('p.pack_tgl')
                ->orderByDesc('p.pack_id')
                ->limit(50)
                ->get();

            $packPakaiIds = $rawPacks->pluck('pakai_id')->filter()->unique()->values();
            $packPakaiItemsMap = [];
            if ($packPakaiIds->isNotEmpty()) {
                $pDtls = DB::table('dat_pakai_dtl as pd')
                    ->leftJoin('mst_barang as pb', 'pb.barang_id', '=', 'pd.barang_id')
                    ->leftJoin('mst_satuan as ps', 'ps.satuan_id', '=', 'pb.satuan_dasar_id')
                    ->whereIn('pd.pakai_id', $packPakaiIds)
                    ->where('pd.deleted_st', false)
                    ->select(['pd.pakai_id', 'pb.barang_nm', 'pd.batch_no', 'pd.qty_keluar', 'ps.satuan_cd'])
                    ->get();
                foreach ($pDtls as $pd) {
                    $qVal = (float) ($pd->qty_keluar ?? 0);
                    $packPakaiItemsMap[$pd->pakai_id][] = [
                        'nama'  => $pd->barang_nm ?? '-',
                        'batch' => $pd->batch_no ?: '-',
                        'qty'   => number_format($qVal, fmod($qVal, 1) === 0.0 ? 0 : 2, ',', '.'),
                        'sat'   => strtoupper($pd->satuan_cd ?? 'PCS'),
                    ];
                }
            }

            foreach ($rawPacks as $p) {
                $gdgCdUpper = strtoupper((string) ($p->gudang_cd ?? ''));
                $gdgNmUpper = strtoupper((string) ($p->gudang_nm ?? ''));
                $pabrikCd = (str_contains($gdgCdUpper, 'BMB') || str_contains($gdgNmUpper, 'BAHTERA')) ? 'BMB' : 'MFI';
                $qtySetor = (float) ($p->hasil_karton_qty ?? 0);
                $qtyTerima = $p->qty_terima_gudang !== null ? (float) $p->qty_terima_gudang : null;
                $selisih = (float) ($p->selisih_karton ?? 0);

                $rows[] = [
                    'source'           => 'PACKAGING',
                    'output_id'        => (int) $p->pack_id,
                    'produksi_id'      => (int) $p->pack_id,
                    'produksi_no'      => $p->pack_no,
                    'produksi_tgl'     => $p->pack_tgl ? Carbon::parse($p->pack_tgl)->format('d/m/Y') : '-',
                    'produksi_tgl_iso' => $p->pack_tgl ? Carbon::parse($p->pack_tgl)->format('Y-m-d') : '',
                    'shift_cd'         => $p->shift ?: '-',
                    'pabrik_cd'        => $pabrikCd,
                    'lini'             => 'Lini Packaging',
                    'gudang_nm'        => $p->gudang_nm ?? 'Gudang FG',
                    'barang_nm'        => $p->barang_nm ?? '-',
                    'barang_cd'        => $p->barang_cd ?? '',
                    'batch_no'         => $p->batch_no ?: '-',
                    'satuan'           => 'KARTON',
                    'qty_setor'        => $qtySetor,
                    'qty_terima'       => $qtyTerima,
                    'selisih'          => $selisih,
                    'verif_status'     => $p->verif_status ?? 'VERIFIED',
                    'verif_catatan'    => $p->verif_catatan ?? '',
                    'verif_by'         => $p->verif_by ?? '',
                    'verif_at'         => $p->verif_at ? Carbon::parse($p->verif_at)->format('d/m/Y H:i') : '',
                    'prod_by'          => $resolveName($p->pack_created_by),
                    'prod_at'          => $p->pack_created_at ? Carbon::parse($p->pack_created_at)->format('d/m/Y H:i') : '',
                    'prod_catatan'     => $p->pack_catatan ?? '',
                    'pakai_no'         => $p->pakai_no ?? '',
                    'pakai_tgl'        => $p->pakai_tgl ? Carbon::parse($p->pakai_tgl)->format('d/m/Y') : '',
                    'pakai_status'     => $p->pakai_status ?? '',
                    'pakai_by'         => $p->pakai_no ? $resolveName($p->pakai_created_by) : '',
                    'pakai_at'         => $p->pakai_created_at ? Carbon::parse($p->pakai_created_at)->format('d/m/Y H:i') : '',
                    'pakai_items'      => $p->pakai_id ? ($packPakaiItemsMap[$p->pakai_id] ?? []) : [],
                    'doc_outputs'      => [],
                    'atasan_reviewed'  => (bool) ($p->atasan_reviewed_st ?? false),
                    'atasan_by'        => $p->atasan_reviewed_by ?? '',
                    'atasan_at'        => $p->atasan_reviewed_at ? Carbon::parse($p->atasan_reviewed_at)->format('d/m/Y H:i') : '',
                    'atasan_catatan'   => $p->atasan_catatan ?? '',
                ];
            }
        }

        return [
            'rows'            => $rows,
            'total_item'      => $totalItem,
            'total_revisi'    => $totalRevisi,
            'total_reviewed'  => $totalReviewed,
            'net_selisih_kg'  => round((float) ($summary->net_selisih_kg ?? 0), 2),
            'net_selisih_ktn' => round($netSelisihKtn, 2),
        ];
    }

    /**
     * Menangani aksi persetujuan / penolakan langsung dari link email atasan
     */
    public function directAction(Request $request, string $token): View
    {
        $action = $request->query('action', 'approve');
        $po = DatPoHdr::where('approval_token', $token)
            ->with(['supplier', 'gudang', 'approver', 'details.barang.satuanDasar'])
            ->firstOrFail();

        // 1. Jika dokumen sudah APPROVED sebelumnya
        if ($po->isApproved()) {
            return view('approval.po.approval_result', [
                'po'        => $po,
                'isSuccess' => true,
                'action'    => 'ALREADY_APPROVED',
                'message'   => "Purchase Order #{$po->po_no} telah disetujui resmi oleh {$po->approved_by} pada " . ($po->approved_at ? \Carbon\Carbon::parse($po->approved_at)->translatedFormat('d F Y H:i') : '') . " WIB. Dokumen sah dan tidak memerlukan tindakan lagi.",
            ]);
        }

        // 2. Jika dokumen sudah REJECTED sebelumnya
        if ($po->isRejected()) {
            return view('approval.po.approval_result', [
                'po'        => $po,
                'isSuccess' => true,
                'action'    => 'ALREADY_REJECTED',
                'message'   => "Purchase Order #{$po->po_no} telah ditolak oleh {$po->rejected_by}. Alasan: {$po->reject_reason}",
            ]);
        }

        if ($action === 'reject') {
            return view('approval.po.reject_form', compact('po', 'token'));
        }

        // Jalankan persetujuan (Approve) atas nama atasan yang ditugaskan
        try {
            $approverName = $po->approver?->name ?: 'Pimpinan / Direksi';
            $po = $this->poService->approvePo($token, $approverName, 'Disetujui langsung melalui tautan email resmi.');
            $isSuccess = true;
            $message = "Purchase Order #{$po->po_no} berhasil disetujui resmi oleh {$approverName}.";
        } catch (Exception $e) {
            $isSuccess = false;
            $message = $e->getMessage();
        }

        return view('approval.po.approval_result', [
            'po'        => $po,
            'isSuccess' => $isSuccess,
            'action'    => 'APPROVED',
            'message'   => $message,
        ]);
    }

    /**
     * Proses penolakan dokumen PO dengan alasan dari form atasan
     */
    public function processReject(Request $request, string $token): View
    {
        $request->validate([
            'reject_reason' => 'required|string|min:3|max:500',
        ], [
            'reject_reason.required' => 'Alasan penolakan PO wajib diisi.',
            'reject_reason.min'      => 'Alasan penolakan minimal 3 karakter.',
        ]);

        try {
            $poModel = DatPoHdr::where('approval_token', $token)->with('approver')->first();
            $rejectorName = $poModel?->approver?->name ?: 'Pimpinan / Direksi';

            $po = $this->poService->rejectPo($token, $rejectorName, $request->input('reject_reason'));
            $isSuccess = true;
            $message = "Purchase Order #{$po->po_no} telah ditolak oleh {$rejectorName}. Notifikasi akan diteruskan ke tim pengadaan.";
        } catch (Exception $e) {
            $po = DatPoHdr::where('approval_token', $token)->first();
            $isSuccess = false;
            $message = $e->getMessage();
        }

        return view('approval.po.approval_result', [
            'po'        => $po,
            'isSuccess' => $isSuccess,
            'action'    => 'REJECTED',
            'message'   => $message,
        ]);
    }

    /**
     * Halaman Publik Verifikasi Keabsahan Dokumen PO (Hasil Scan QR Code)
     */
    public function verifyQr(string $token): View
    {
        $po = DatPoHdr::where('approval_token', $token)
            ->with(['supplier', 'gudang', 'approver', 'details.barang.satuanDasar'])
            ->first();

        return view('gudang.po.public_verify', compact('po', 'token'));
    }

    /**
     * Kirim ulang email permohonan approval ke Atasan (Triggered by Admin)
     */
    public function resendApprovalEmail(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $po = DatPoHdr::findOrFail($id);
            if (!$po->approver_id) {
                throw new Exception("Atasan (Approver) belum ditentukan pada PO ini.");
            }

            $sent = $this->poService->sendApprovalEmail($po);
            if (!$sent) {
                throw new Exception("Gagal mengirim email. Pastikan atasan memiliki alamat email aktif.");
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Email permohonan persetujuan PO {$po->po_no} berhasil dikirim ke {$po->approver?->email}.",
                ]);
            }

            return back()->with('success', "Email permohonan persetujuan PO {$po->po_no} berhasil dikirim ke {$po->approver?->email}.");
        } catch (Exception $e) {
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
     * Kirim dokumen resmi Purchase Order ke Supplier via Email
     */
    public function sendToSupplier(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $poRecord = DatPoHdr::findOrFail($id);
        $user = Auth::user();
        if ($user && !$user->isSuperAdmin() && !$user->canAccessGudang((int) $poRecord->gudang_id)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Anda tidak memiliki akses ke gudang Purchase Order ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki akses ke gudang Purchase Order ini.');
        }

        $request->validate([
            'supplier_email' => 'required|email|max:150',
            'custom_notes'   => 'nullable|string|max:1000',
            'cc_email'       => 'nullable|string|max:255',
        ], [
            'supplier_email.required' => 'Email supplier tujuan wajib diisi.',
            'supplier_email.email'    => 'Format email supplier tidak valid.',
        ]);

        $ccRaw = $request->input('cc_email');
        if (!empty($ccRaw)) {
            $ccItems = array_filter(array_map('trim', explode(',', $ccRaw)), fn ($v) => $v !== '');
            $invalidCc = array_filter($ccItems, fn ($email) => !filter_var($email, FILTER_VALIDATE_EMAIL));
            if (!empty($invalidCc)) {
                $msg = 'Format email CC tidak valid: ' . implode(', ', $invalidCc);
                if ($request->wantsJson()) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => $msg,
                        'errors'  => ['cc_email' => [$msg]],
                    ], 422);
                }
                return back()->withErrors(['cc_email' => $msg])->withInput();
            }
        }

        try {
            $po = $this->poService->sendToSupplier(
                $id,
                $request->input('supplier_email'),
                $request->input('custom_notes'),
                $ccRaw
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Purchase Order {$po->po_no} berhasil dikirimkan ke email supplier ({$po->supplier_email_sent}).",
                    'data'    => $po,
                ]);
            }

            return back()->with('success', "Purchase Order {$po->po_no} berhasil dikirimkan ke email supplier ({$po->supplier_email_sent}).");
        } catch (Exception $e) {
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
     * Halaman Khusus Verifikasi & Persetujuan Dokumen PO bagi Atasan (Manager / CEO)
     */
    public function review(int $id): View
    {
        $po = DatPoHdr::with([
            'supplier.jenisSupplier',
            'gudang',
            'approver',
            'pph',
            'details.barang.satuanDasar',
            'details.barang.jenisBarang',
            'details.pajak',
            'revisiLog'
        ])->findOrFail($id);

        $user = Auth::user();
        if ($user && !$user->isSuperAdmin() && !$user->canAccessGudang((int) $po->gudang_id)) {
            abort(403, 'Anda tidak memiliki akses untuk meninjau Purchase Order pada gudang/entitas ini.');
        }

        // Ambil stok riil gudang saat ini untuk setiap item komoditas
        $gudangId = $po->gudang_id;
        $stokQuery = DatStokBatch::query()->where('deleted_st', false)->where('sisa_qty', '>', 0);
        if ($gudangId) {
            $stokQuery->where('gudang_id', $gudangId);
        }
        $stockPerBarang = $stokQuery->groupBy('barang_id')
            ->selectRaw('barang_id, SUM(sisa_qty) as total_sisa')
            ->pluck('total_sisa', 'barang_id');

        $hasPriceIncrease = false;
        $hasCriticalStock = false;
        $hasOverstock = false;
        $analyzedItems = [];

        foreach ($po->details as $dtl) {
            $currentStock = (float) ($stockPerBarang[$dtl->barang_id] ?? 0);
            $minStock = (float) ($dtl->barang?->batas_minimum_qty ?? 0);
            $stdPrice = (float) ($dtl->barang?->harga_beli_standar ?? 0);
            $proposedPrice = (float) ($dtl->harga_nominal ?? 0);
            $proposedQty = (float) ($dtl->pesan_qty ?? 0);

            $diff = $proposedPrice - $stdPrice;
            $diffPct = $stdPrice > 0 ? round(($diff / $stdPrice) * 100, 1) : 0;

            if ($proposedPrice > $stdPrice && $stdPrice > 0) {
                $hasPriceIncrease = true;
            }

            if ($minStock > 0 && $currentStock < $minStock) {
                $stockStatus = 'CRITICAL';
                $hasCriticalStock = true;
            } elseif ($proposedQty > 0 && $currentStock > ($proposedQty * 3) && $currentStock > 1000) {
                $stockStatus = 'OVERSTOCK';
                $hasOverstock = true;
            } elseif ($minStock > 0 && $currentStock <= ($minStock * 1.25)) {
                $stockStatus = 'LOW';
            } else {
                $stockStatus = 'NORMAL';
            }

            // Rekomendasi kelayakan
            if ($stockStatus === 'CRITICAL') {
                $recommendation = 'CRITICAL';
            } elseif ($stockStatus === 'OVERSTOCK') {
                $recommendation = 'OVERSTOCK_CAUTION';
            } elseif ($diffPct > 5) {
                $recommendation = 'PRICE_CAUTION';
            } else {
                $recommendation = 'RECOMMENDED';
            }

            $analyzedItems[] = [
                'dtl'            => $dtl,
                'nama_barang'    => $dtl->barang?->barang_nm ?? ($dtl->barang_nm ?? 'Komoditas'),
                'satuan'         => $dtl->satuan_nm ?? ($dtl->barang?->satuanDasar?->satuan_nm ?? 'Unit'),
                'pesan_qty'      => $proposedQty,
                'stok_riil'      => $currentStock,
                'batas_min'      => $minStock,
                'harga_pesan'    => $proposedPrice,
                'harga_std'      => $stdPrice,
                'price_diff'     => $diff,
                'price_diff_pct' => $diffPct,
                'stock_status'   => $stockStatus,
                'recommendation' => $recommendation,
            ];
        }

        $user = Auth::user();
        $canApprove = $user ? (method_exists($user, 'canApprovePo') ? $user->canApprovePo() : true) : true;

        return view('approval.po.review', compact('po', 'analyzedItems', 'hasPriceIncrease', 'hasCriticalStock', 'hasOverstock', 'canApprove'));
    }

    /**
     * Minta Tinjauan / Arahan Revisi ke staf pengadaan oleh Atasan
     */
    public function requestRevision(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'revision_notes' => 'required|string|min:3|max:1000',
        ], [
            'revision_notes.required' => 'Catatan arahan tinjauan/revisi wajib diisi agar staf mengetahui penyesuaian yang harus dilakukan.',
            'revision_notes.min'      => 'Catatan arahan minimal 3 karakter.',
        ]);

        try {
            $user = Auth::user();
            abort_unless($user && $user->canApprovePo(), 403, 'Anda tidak memiliki wewenang untuk meninjau Purchase Order.');

            $po = $this->poService->requestRevision($id, $user->name, $request->input('revision_notes'));

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Arahan tinjauan untuk PO {$po->po_no} berhasil dikirimkan ke staf pengadaan.",
                    'data'    => $po,
                ]);
            }

            return redirect()->route('gudang.po.review', $po->po_id)
                ->with('success', "Arahan tinjauan untuk PO {$po->po_no} berhasil dicatat. Status dokumen kini 'BUTUH REVISI'.");
        } catch (Exception $e) {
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
     * Tolak PO langsung dari website oleh Atasan
     */
    public function rejectInternal(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'reject_reason' => 'required|string|min:3|max:1000',
        ], [
            'reject_reason.required' => 'Alasan penolakan pengadaan PO wajib diisi.',
            'reject_reason.min'      => 'Alasan penolakan minimal 3 karakter.',
        ]);

        try {
            $user = Auth::user();
            abort_unless($user && $user->canApprovePo(), 403, 'Anda tidak memiliki wewenang untuk menolak Purchase Order.');

            $po = $this->poService->rejectPo($id, $user->name, $request->input('reject_reason'));

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Purchase Order {$po->po_no} berhasil ditolak secara resmi.",
                    'data'    => $po,
                ]);
            }

            return redirect()->route('gudang.po.review', $po->po_id)
                ->with('success', "Purchase Order {$po->po_no} telah ditolak.");
        } catch (Exception $e) {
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
     * Kirim salinan dokumen PDF resmi ke email Atasan (Manual On-Demand)
     */
    public function sendAtasanCopy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $po = DatPoHdr::with(['approver', 'supplier'])->findOrFail($id);
            $user = Auth::user();
            $targetEmail = $po->approver?->email ?: ($user?->email ?: null);

            if (!$targetEmail) {
                throw new Exception("Alamat email atasan tidak ditemukan pada profil akun.");
            }

            // Gunakan mail dispatch atau kirim arsip PDF
            $sent = $this->poService->sendApprovalEmail($po);
            if (!$sent) {
                throw new Exception("Gagal mengirimkan salinan email ke {$targetEmail}.");
            }

            $msg = "Salinan dokumen PO {$po->po_no} berhasil dikirimkan ke email atasan ({$targetEmail}).";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                ]);
            }

            return back()->with('success', $msg);
        } catch (Exception $e) {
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
     * Setujui PO langsung dari dashboard ERP oleh Atasan yang sedang login
     */
    public function approveInternal(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->canApprovePo(), 403, 'Anda tidak memiliki wewenang untuk menyetujui Purchase Order.');

            $po = $this->poService->approvePo($id, $user->name, $request->input('notes', 'Disetujui melalui web ERP.'));

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Purchase Order {$po->po_no} berhasil disetujui resmi.",
                    'data'    => $po,
                ]);
            }

            return redirect()->route('gudang.po.review', $po->po_id)
                ->with('success', "Purchase Order {$po->po_no} berhasil disetujui resmi.");
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}

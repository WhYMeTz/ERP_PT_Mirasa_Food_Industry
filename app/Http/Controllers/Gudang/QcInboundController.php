<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatQcInboundHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstSupplier;
use App\Services\Gudang\QcInboundService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class QcInboundController extends Controller
{
    public function __construct(
        protected QcInboundService $qcService
    ) {}

    private function guardGudangAccess(?int $gudangId, bool $forceJson = false): ?JsonResponse
    {
        $user = Auth::user();
        if ($user && !$user->isSuperAdmin()) {
            if (!$gudangId || !$user->canAccessGudang((int) $gudangId)) {
                if ($forceJson || request()->wantsJson() || request()->expectsJson()) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Anda tidak memiliki akses ke gudang/entitas pada tiket QC ini.',
                    ], 403);
                }
                abort(403, 'Anda tidak memiliki akses ke gudang/entitas pada tiket QC ini.');
            }
        }
        return null;
    }

    private function applyGudangScope($query, ?array $allowedGudangIds)
    {
        if ($allowedGudangIds !== null) {
            if (empty($allowedGudangIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('gudang_id', $allowedGudangIds);
            }
        }
        return $query;
    }

    /**
     * Menampilkan daftar tiket inspeksi QC bahan masuk
     * Otomatis memisahkan Tampilan Lapangan Mobile vs Web Admin Gudang Desktop
     */
    public function index(Request $request): View|JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $allowedGudangIds = ($user && !$user->isSuperAdmin()) ? $user->getAllowedGudangIds() : null;

        $filters = [
            'search'             => $request->input('search'),
            'kategori_barang'    => $request->input('kategori_barang'),
            'status_qc'          => $request->input('status_qc'),
            'status_uji_goreng'  => $request->input('status_uji_goreng'),
            'tahap_uji'          => $request->input('tahap_uji'),
            'supplier_id'        => $request->input('supplier_id'),
            'tgl_mulai'          => $request->input('tgl_mulai'),
            'tgl_selesai'        => $request->input('tgl_selesai'),
            'allowed_gudang_ids' => $allowedGudangIds,
        ];

        $perPage = (int) $request->input('per_page', 15);
        $inspeksiList = $this->qcService->getAllPaginated($filters, $perPage);
        $suppliers = MstSupplier::where('deleted_st', false)->where('active_st', true)->orderBy('supplier_nm')->get();

        $isMobileReq = $request->input('view') === 'mobile';

        // Jika mode mobile smartphone
        if ($isMobileReq) {
            if (!$user->canAccessQcMobile()) {
                return redirect()->route($user->getDashboardRoute())
                    ->with('error', "Akses Ditolak: Peran akun Anda saat ini belum memiliki izin untuk membuka modul QC Mobile Lapangan.");
            }

            $mobileSig = md5(
                $inspeksiList->total() . '|'
                . $inspeksiList->currentPage() . '|'
                . $inspeksiList->pluck('qc_id')->implode(',') . '|'
                . $inspeksiList->pluck('status_qc')->implode(',') . '|'
                . $inspeksiList->pluck('status_uji_goreng')->implode(',') . '|'
                . $inspeksiList->map(fn ($q) => $q->pengujian2List->first()?->status_qc ?? '')->implode(',') . '|'
                . $inspeksiList->max('updated_at')
            );

            if ($request->boolean('ajax_refresh')) {
                if ($request->input('sig') === $mobileSig) {
                    return response()->json([
                        'changed' => false,
                        'sig'     => $mobileSig,
                    ]);
                }

                return response()->json([
                    'changed' => true,
                    'sig'     => $mobileSig,
                    'html'    => view('gudang.qc.mobile.partials.list-content', compact('inspeksiList', 'perPage'))->render(),
                    'total'   => $inspeksiList->total(),
                ]);
            }

            $initialSig = $mobileSig;

            return view('gudang.qc.mobile.index', compact('inspeksiList', 'suppliers', 'filters', 'perPage', 'initialSig'));
        }

        // Web Admin Desktop
        if (!$user->canAccessQcWeb()) {
            return redirect()->route($user->getDashboardRoute())
                ->with('error', "Akses Ditolak: Peran akun Anda saat ini belum memiliki izin untuk membuka modul QC Web Desktop.");
        }

        // Metrik Statistik Operasional Gudang & QC Inbound (Khusus Web Admin Desktop, difilter hak akses perusahaan)
        $baseMetrics = $this->applyGudangScope(
            \App\Models\Gudang\DatQcInboundHdr::where('deleted_st', false),
            $allowedGudangIds
        )->where(function ($q) {
            $q->whereNull('parent_qc_id')
              ->orWhereDoesntHave('parentQc');
        });

        $countSiap = (clone $baseMetrics)->where('status_qc', 'SIAP_GUDANG')->count();
        $countMenungguUji2 = (clone $baseMetrics)->where('kategori_barang', 'SINGKONG')
            ->where('tahap_uji', 'PENGUJIAN_1')
            ->where('status_qc', 'SIAP_GUDANG')
            ->doesntHave('pengujian2List')->count();
        $countSelesai = (clone $baseMetrics)->where(function ($q) {
            $q->where('status_qc', 'DITERIMA_GUDANG')
              ->orWhereHas('pengujian2List', fn($pq) => $pq->where('status_qc', 'DITERIMA_GUDANG'));
        })->count();
        $countParsial = (clone $baseMetrics)->where(function ($q) {
            $q->whereIn('status_qc', ['DITERIMA_PARSIAL', 'DITOLAK_PARSIAL'])
              ->orWhere(function ($sq) {
                  $sq->where('status_qc', '!=', 'DITOLAK_TOTAL')
                     ->whereHas('details', fn($dq) => $dq->where('qty_reject', '>', 0));
              })
              ->orWhereHas('pengujian2List', function ($pq) {
                  $pq->whereIn('status_qc', ['DITOLAK_TOTAL', 'DITERIMA_PARSIAL', 'DITOLAK_PARSIAL'])
                     ->orWhereHas('details', fn($dq) => $dq->where('qty_reject', '>', 0));
              })
              ->orWhere(function ($sq) {
                  $sq->where('status_qc', 'DITOLAK_TOTAL')
                     ->whereHas('pengujian2List', fn($pq) => $pq->whereIn('status_qc', ['DITERIMA_GUDANG', 'SIAP_GUDANG']));
              });
        })->count();
        $countReject = (clone $baseMetrics)->where('status_qc', 'DITOLAK_TOTAL')
            ->where(function ($sq) {
                $sq->doesntHave('pengujian2List')
                   ->orWhereDoesntHave('pengujian2List', fn($pq) => $pq->whereIn('status_qc', ['DITERIMA_GUDANG', 'SIAP_GUDANG']));
            })->count();

        $qcPendingBadge = $this->applyGudangScope(
            DatQcInboundHdr::where('deleted_st', false),
            $allowedGudangIds
        )
            ->where(fn ($q) => $q->whereIn('status_qc', ['SIAP_GUDANG', 'PASSED'])->orWhere('status_uji_goreng', 'MENUNGGU_LAB'))
            ->count();

        $counts = [
            'total'          => (int) $inspeksiList->total(),
            'siap'           => (int) $countSiap,
            'menunggu_uji_2' => (int) $countMenungguUji2,
            'selesai'        => (int) $countSelesai,
            'parsial'        => (int) $countParsial,
            'reject'         => (int) $countReject,
            'parsial_reject' => (int) ($countParsial + $countReject),
            'qc_pending'     => (int) $qcPendingBadge,
        ];

        $sig = md5(
            json_encode($counts) . '|'
            . $inspeksiList->total() . '|'
            . $inspeksiList->currentPage() . '|'
            . $inspeksiList->pluck('qc_id')->implode(',') . '|'
            . $inspeksiList->pluck('status_qc')->implode(',') . '|'
            . $inspeksiList->pluck('status_uji_goreng')->implode(',') . '|'
            . $inspeksiList->map(fn ($q) => $q->pengujian2List->first()?->status_qc ?? '')->implode(',') . '|'
            . $inspeksiList->max('updated_at')
        );

        $hasFilter = !empty($filters['search'])
            || !empty($filters['kategori_barang'])
            || !empty($filters['status_qc'])
            || !empty($filters['supplier_id'])
            || !empty($filters['status_uji_goreng'])
            || !empty($filters['tahap_uji'])
            || !empty($filters['tgl_mulai'])
            || !empty($filters['tgl_selesai']);

        if ($request->boolean('ajax_refresh')) {
            if ($request->input('sig') === $sig) {
                return response()->json([
                    'changed' => false,
                    'sig'     => $sig,
                ]);
            }

            return response()->json([
                'changed'    => true,
                'sig'        => $sig,
                'html'       => view('gudang.qc.web.partials.table-content', compact('inspeksiList', 'perPage'))->render(),
                'counts'     => $counts,
                'total'      => $inspeksiList->total(),
                'has_filter' => $hasFilter,
            ]);
        }

        $initialSig = $sig;

        return view('gudang.qc.web.index', compact('inspeksiList', 'suppliers', 'filters', 'countSiap', 'countMenungguUji2', 'countSelesai', 'countParsial', 'countReject', 'perPage', 'initialSig', 'hasFilter'));
    }

    /**
     * Halaman Antrean Tiket QC Inbound Khusus Admin Gudang (Dialihkan terpadu ke Riwayat QC Inbound)
     */
    public function gudangAntrean(Request $request): RedirectResponse
    {
        return redirect()->route('qc.inbound.index', array_merge(['status_qc' => 'SIAP_GUDANG'], $request->all()));
    }

    /**
     * Cetak Lembar Checklist Mutu HACCP Resmi (A4) - Dialihkan langsung ke Direct Print pada Indeks QC
     */
    public function gudangHaccpCetak(int $id): RedirectResponse
    {
        return redirect()->route('qc.inbound.index', ['direct_print' => $id]);
    }

    /**
     * Formulir Uji QC Masuk (Mobile-First / Google Form Style)
     */
    public function create(Request $request): View
    {
        $user = Auth::user();
        $suppliers = MstSupplier::with('jenisSupplier')->where('deleted_st', false)->where('active_st', true)->orderBy('supplier_nm')->get();
        // Hanya tampilkan entitas perusahaan/gudang yang diizinkan untuk akun pengguna ini
        $gudangs = $user->getAllowedGudangList();
        
        // Ambil seluruh barang yang dibeli (Bahan Baku, Bahan Penolong, Plastik, Karton, dll; kecuali FG & WIP)
        $barangs = MstBarang::with(['satuanDasar', 'jenisBarang'])
            ->bahanProduksi()
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('barang_nm')
            ->get();

        // PO aktif yang siap diterima (APPROVED atau PARTIAL) yang sesuai dengan akses perusahaan akun
        $allowedGudangIds = ($user && !$user->isSuperAdmin()) ? $user->getAllowedGudangIds() : null;
        $selectedPoId = $request->input('po_id');
        $pos = $this->applyGudangScope(
            DatPoHdr::with(['supplier', 'details.barang', 'details.qcDetails.header', 'details.returDetails.header'])
                ->where('deleted_st', false)
                ->whereIn('status_cd', ['APPROVED', 'PARTIAL']),
            $allowedGudangIds
        )
            ->orderBy('po_tgl', 'desc')
            ->orderBy('po_id', 'desc')
            ->get()
            ->filter(function ($po) use ($selectedPoId) {
                // Pertahankan PO jika dipilih langsung dari parameter request
                if ($selectedPoId && $po->po_id == $selectedPoId) {
                    return true;
                }
                // Abaikan jika PO tidak memiliki detail item
                if ($po->details->isEmpty()) {
                    return false;
                }
                // Hanya tampilkan PO jika MASIH ADA item yang belum selesai diuji QC (sisa_belum_qc_qty > 0)
                return $po->details->some(fn($d) => $d->sisa_belum_qc_qty > 0);
            })
            ->values();

        $selectedPo = $selectedPoId ? $pos->firstWhere('po_id', $selectedPoId) : null;

        // Mendukung Pengujian II Singkong: Ambil data QC asal jika diteruskan via parent_qc_id
        $parentQc = null;
        if ($request->filled('parent_qc_id')) {
            $parentQc = \App\Models\Gudang\DatQcInboundHdr::with([
                'supplier',
                'gudang',
                'po',
                'details.barang',
                'terima.details'
            ])->where('deleted_st', false)->find($request->input('parent_qc_id'));
            if ($parentQc) {
                $this->guardGudangAccess((int) $parentQc->gudang_id);
            }
        }

        // Ambil daftar kedatangan Pengujian 1 yang belum selesai Pengujian 2 (maksimal 3 hari terakhir)
        $testedParentIds = DatQcInboundHdr::where('deleted_st', false)
            ->where('tahap_uji', 'PENGUJIAN_2')
            ->pluck('parent_qc_id')
            ->filter()
            ->unique()
            ->toArray();

        $pendingPengujian1 = $this->applyGudangScope(
            DatQcInboundHdr::with(['supplier', 'po', 'details.barang'])
                ->where('deleted_st', false)
                ->where('kategori_barang', 'SINGKONG')
                ->where('tahap_uji', 'PENGUJIAN_1')
                ->whereIn('status_qc', ['SIAP_GUDANG', 'DITERIMA_GUDANG'])
                ->whereNotIn('qc_id', $testedParentIds)
                ->where('created_at', '>=', now()->subDays(3)),
            $allowedGudangIds
        )
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get()
            ->filter(fn($p1) => !$p1->isPengujian2Done())
            ->values();

        $initialKomoditas = $request->input('kategori_barang');
        if (!$initialKomoditas && $selectedPo) {
            $firstItemNm = strtoupper($selectedPo->details->first()?->barang?->barang_nm ?? '');
            if (str_contains($firstItemNm, 'MINYAK')) {
                $initialKomoditas = 'MINYAK';
            } elseif (str_contains($firstItemNm, 'PLASTIK') || str_contains($firstItemNm, 'KEMASAN') || str_contains($firstItemNm, 'OPP') || str_contains($firstItemNm, 'PP')) {
                $initialKomoditas = 'PLASTIK';
            } elseif (str_contains($firstItemNm, 'KARTON') || str_contains($firstItemNm, 'DUS') || str_contains($firstItemNm, 'BOX')) {
                $initialKomoditas = 'KARTON';
            } elseif (str_contains($firstItemNm, 'MSG') || str_contains($firstItemNm, 'MONOSODIUM')) {
                $initialKomoditas = 'MSG';
            } elseif (str_contains($firstItemNm, 'GARAM') || str_contains($firstItemNm, 'SALT')) {
                $initialKomoditas = 'GARAM';
            } elseif (str_contains($firstItemNm, 'PERENYAH') || str_contains($firstItemNm, 'STPP')) {
                $initialKomoditas = 'PERENYAH';
            } elseif (str_contains($firstItemNm, 'BUMBU') || str_contains($firstItemNm, 'SEASONING') || str_contains($firstItemNm, 'BALADO') || str_contains($firstItemNm, 'BARBEQUE')) {
                $initialKomoditas = 'BUMBU';
            } else {
                $initialKomoditas = 'SINGKONG';
            }
        }
        $initialKomoditas = $initialKomoditas ?: 'SINGKONG';

        $defaultTahap = $request->input('tahap') == 2 || $parentQc ? 'PENGUJIAN_2' : 'PENGUJIAN_1';

        // Hitung stok riil Singkong di gudang untuk Grade A dan Grade B
        $stokSingkongA = (float) $this->applyGudangScope(
            DatStokBatch::where('deleted_st', false)->where('sisa_qty', '>', 0),
            $allowedGudangIds
        )
            ->whereHas('barang', fn($b) => $b->where('barang_cd', 'like', 'BB-SK%'))
            ->where('grade_cd', 'A')
            ->sum('sisa_qty');

        $stokSingkongB = (float) $this->applyGudangScope(
            DatStokBatch::where('deleted_st', false)->where('sisa_qty', '>', 0),
            $allowedGudangIds
        )
            ->whereHas('barang', fn($b) => $b->where('barang_cd', 'like', 'BB-SK%'))
            ->where('grade_cd', 'B')
            ->sum('sisa_qty');

        $stokSingkongTotal = $stokSingkongA + $stokSingkongB;

        // Hitung stok riil Minyak Goreng di gudang (Minyak Sawit, Kelapa & Total)
        $stokMinyakSawit = (float) $this->applyGudangScope(
            DatStokBatch::where('deleted_st', false)->where('sisa_qty', '>', 0),
            $allowedGudangIds
        )
            ->whereHas('barang', fn($b) => $b->where('barang_nm', 'ilike', '%MINYAK SAWIT%')->orWhere('barang_cd', 'MSW00G-BP2'))
            ->sum('sisa_qty');

        $stokMinyakKelapa = (float) $this->applyGudangScope(
            DatStokBatch::where('deleted_st', false)->where('sisa_qty', '>', 0),
            $allowedGudangIds
        )
            ->whereHas('barang', fn($b) => $b->where('barang_nm', 'ilike', '%MINYAK KELAPA%')->orWhere('barang_cd', 'MKP00G-BP1'))
            ->sum('sisa_qty');

        $stokMinyakTotal = (float) $this->applyGudangScope(
            DatStokBatch::where('deleted_st', false)->where('sisa_qty', '>', 0),
            $allowedGudangIds
        )
            ->whereHas('barang', fn($b) => $b->where('barang_nm', 'ilike', '%MINYAK%'))
            ->sum('sisa_qty');

        $stokMinyakBatches = $this->applyGudangScope(
            DatStokBatch::with(['barang.satuanDasar', 'gudang'])
                ->where('deleted_st', false)
                ->where('sisa_qty', '>', 0),
            $allowedGudangIds
        )
            ->whereHas('barang', fn($b) => $b->where('barang_nm', 'ilike', '%MINYAK%'))
            ->orderBy('expired_tgl', 'asc')
            ->get();

        $viewMap = [
            'SINGKONG' => 'gudang.qc.mobile.singkong.create',
            'MINYAK'   => 'gudang.qc.mobile.minyak.create',
            'PLASTIK'  => 'gudang.qc.mobile.plastik.create',
            'KARTON'   => 'gudang.qc.mobile.karton.create',
            'MSG'      => 'gudang.qc.mobile.bahan-penolong.create',
            'GARAM'    => 'gudang.qc.mobile.bahan-penolong.create',
            'PERENYAH' => 'gudang.qc.mobile.bahan-penolong.create',
            'BUMBU'    => 'gudang.qc.mobile.bahan-penolong.create',
        ];

        $targetView = $viewMap[$initialKomoditas] ?? 'gudang.qc.mobile.create';
        if (!view()->exists($targetView)) {
            $targetView = 'gudang.qc.mobile.create';
        }

        $qc = null;

        return view($targetView, compact(
            'qc',
            'suppliers',
            'gudangs',
            'barangs',
            'pos',
            'selectedPo',
            'parentQc',
            'pendingPengujian1',
            'defaultTahap',
            'initialKomoditas',
            'stokSingkongA',
            'stokSingkongB',
            'stokSingkongTotal',
            'stokMinyakSawit',
            'stokMinyakKelapa',
            'stokMinyakTotal',
            'stokMinyakBatches'
        ));
    }

    /**
     * Endpoint ringan AJAX untuk sinkronisasi otomatis daftar PO terbuka pada form Create QC Mobile.
     */
    public function ajaxOpenPoList(Request $request): JsonResponse
    {
        $user = Auth::user();
        $allowedGudangIds = $user->getAllowedGudangIds();
        $komoditas = strtoupper(trim((string) $request->input('komoditas', '')));
        $selectedPoId = $request->input('po_id');

        $pos = DatPoHdr::with(['supplier', 'details.barang.satuanDasar', 'details.barang.jenisBarang', 'details.qcDetails.header', 'details.returDetails.header'])
            ->where('deleted_st', false)
            ->whereIn('status_cd', ['APPROVED', 'PARTIAL'])
            ->when(!$user->isSuperAdmin(), function ($q) use ($allowedGudangIds) {
                $q->whereIn('gudang_id', $allowedGudangIds);
            })
            ->orderBy('po_tgl', 'desc')
            ->orderBy('po_id', 'desc')
            ->get()
            ->filter(function ($po) use ($selectedPoId) {
                if ($selectedPoId && $po->po_id == $selectedPoId) {
                    return true;
                }
                if ($po->details->isEmpty()) {
                    return false;
                }
                return $po->details->some(fn($d) => $d->sisa_belum_qc_qty > 0);
            })
            ->values();

        $isAllKomoditas = $komoditas === '' || $komoditas === 'ALL';

        $formattedPos = $pos->map(function ($po) use ($komoditas, $isAllKomoditas, $selectedPoId) {
            $poCats = $po->details
                ->map(fn($d) => $this->classifyBarangForPoSync($d->barang))
                ->unique()
                ->values()
                ->all();

            if ($isAllKomoditas) {
                $matchedDetails = $po->details;
            } else {
                $matchedDetails = $po->details->filter(function ($d) use ($komoditas) {
                    $cat = $this->classifyBarangForPoSync($d->barang);
                    if ($komoditas === 'BAHAN_PENOLONG') {
                        return in_array($cat, ['MSG', 'GARAM', 'PERENYAH', 'BUMBU', 'BAHAN_PENOLONG'], true);
                    }
                    return $cat === $komoditas;
                });

                $isSelected = $selectedPoId && $po->po_id == $selectedPoId;
                if (!$isSelected) {
                    if ($matchedDetails->isEmpty()) {
                        return null;
                    }
                    if (!$matchedDetails->some(fn($d) => $d->sisa_belum_qc_qty > 0)) {
                        return null;
                    }
                } elseif ($matchedDetails->isEmpty()) {
                    $matchedDetails = $po->details;
                }
            }

            $itemNames = $matchedDetails->map(fn($d) => $d->barang?->barang_nm)->filter()->unique()->implode(', ');
            $totalSisa = (float) $matchedDetails->sum(fn($d) => $d->sisa_belum_qc_qty);
            $supplierNm = $po->supplier?->supplier_nm ?? '';
            $fallbackMap = [
                'SINGKONG' => 'Singkong',
                'MINYAK'   => 'Item Minyak',
                'PLASTIK'  => 'Item Kemasan',
                'KARTON'   => 'Item Box',
            ];
            $fallbackLabel = $fallbackMap[$komoditas] ?? ($isAllKomoditas ? 'Item PO' : $komoditas);
            $displayItems = $itemNames ?: $fallbackLabel;

            $openReplaceReturs = $po->details
                ->flatMap(fn($d) => $d->returDetails)
                ->filter(function ($rd) {
                    $hdr = $rd->header;
                    return $hdr
                        && !$hdr->deleted_st
                        && $hdr->status_cd === 'COMPLETED'
                        && $hdr->tindakan_cd === 'REPLACE'
                        && in_array($hdr->replace_status, ['OPEN', 'PARTIAL'], true)
                        && max(0.0, (float) $rd->retur_qty - (float) ($rd->replace_qty_received ?? 0)) > 0.0001;
                });
            $openReplaceQty = (float) $openReplaceReturs->sum(
                fn($rd) => max(0.0, (float) $rd->retur_qty - (float) ($rd->replace_qty_received ?? 0))
            );
            $openReplaceReturNos = $openReplaceReturs
                ->map(fn($rd) => $rd->header?->retur_no)
                ->filter()
                ->unique()
                ->values()
                ->all();
            $hasOpenReplace = $openReplaceQty > 0.0001;

            $optionLabel = sprintf(
                '%s • %s (%s - Sisa: %s)',
                $po->po_no,
                $supplierNm,
                $displayItems,
                number_format($totalSisa, 0, ',', '.')
            );
            if ($hasOpenReplace) {
                $optionLabel .= sprintf(
                    ' [Pengganti Retur: %s • Sisa: %s]',
                    implode(', ', $openReplaceReturNos),
                    number_format($openReplaceQty, 0, ',', '.')
                );
            }

            $items = $matchedDetails->map(function ($d) {
                $pesanQty = (float) $d->pesan_qty;
                $terimaQty = (float) $d->terima_qty;
                $qcTestedQty = (float) $d->qc_tested_qty;
                $sisaBelumQc = (float) $d->sisa_belum_qc_qty;
                $isSelesaiQc = $sisaBelumQc <= 0 || ($terimaQty >= $pesanQty);
                $qcStatus = $isSelesaiQc ? 'SELESAI' : ($qcTestedQty > 0 ? 'SEBAGIAN' : 'BELUM');

                return [
                    'podtl_id'      => $d->podtl_id,
                    'barang_id'     => $d->barang_id,
                    'barang_nm'     => $d->barang?->barang_nm,
                    'satuan'        => $d->barang?->satuanDasar?->satuan_nm ?? ($d->barang?->satuanDasar?->satuan_cd ?? 'KG'),
                    'satuan_cd'     => strtoupper($d->barang?->satuanDasar?->satuan_cd ?? 'KG'),
                    'pesan_qty'     => $pesanQty,
                    'terima_qty'    => $terimaQty,
                    'sisa_qty'      => max(0, $pesanQty - $terimaQty),
                    'qc_tested_qty' => $qcTestedQty,
                    'sisa_belum_qc' => $sisaBelumQc,
                    'qc_status'     => $qcStatus,
                    'is_selesai_qc' => $isSelesaiQc,
                ];
            })->values()->all();

            $firstItem = $items[0] ?? null;

            return [
                'po_id'                  => $po->po_id,
                'po_no'                  => $po->po_no,
                'supplier_id'            => $po->supplier_id,
                'supplier_nm'            => $supplierNm,
                'gudang_id'              => $po->gudang_id,
                'komoditas'              => $poCats,
                'option_label'           => $optionLabel,
                'barang_id'              => $firstItem['barang_id'] ?? null,
                'barang_nm'              => $itemNames ?: ($firstItem['barang_nm'] ?? null),
                'sisa_qty'               => $totalSisa,
                'has_open_replace'       => $hasOpenReplace,
                'open_replace_qty'       => $openReplaceQty,
                'open_replace_retur_nos' => $openReplaceReturNos,
                'search'                 => strtolower($po->po_no . ' ' . $supplierNm . ' ' . $itemNames . ' ' . implode(' ', $openReplaceReturNos)),
                'items'                  => $items,
            ];
        })->filter()->values()->all();

        $sig = md5(json_encode($formattedPos));
        if ($request->input('sig') === $sig) {
            return response()->json(['changed' => false, 'sig' => $sig]);
        }

        return response()->json([
            'changed' => true,
            'sig'     => $sig,
            'pos'     => $formattedPos,
        ]);
    }

    /**
     * Klasifikasi komoditas barang untuk sinkronisasi dropdown PO QC Mobile.
     */
    private function classifyBarangForPoSync($barang): string
    {
        if (!$barang) {
            return 'LAINNYA';
        }

        $nm = strtoupper($barang->barang_nm ?? '');
        $cd = strtoupper($barang->barang_cd ?? '');
        $jnsCd = strtoupper($barang->jenisBarang?->jenis_barang_cd ?? '');

        if (
            str_contains($nm, 'SINGKONG') || str_starts_with($cd, 'BB-SK') ||
            str_contains($nm, 'UBI') || str_contains($nm, 'OPAK') || str_contains($nm, 'PUYUR') ||
            str_starts_with($cd, 'BB-OP') || str_starts_with($cd, 'BB-PY') || str_starts_with($cd, 'BB-')
        ) {
            return 'SINGKONG';
        }

        if (str_contains($nm, 'MINYAK') || str_starts_with($cd, 'BP-MY') || str_starts_with($cd, 'MSW') || str_starts_with($cd, 'MKP')) {
            return 'MINYAK';
        }

        if (str_contains($nm, 'BUMBU') || str_starts_with($cd, 'BP-BM') || str_starts_with($cd, 'BBL') || str_starts_with($cd, 'BCS') || str_starts_with($cd, 'BCL') || str_starts_with($cd, 'BSS') || str_starts_with($cd, 'BBQ')) {
            return 'BUMBU';
        }

        if (str_contains($nm, 'MSG') || str_contains($nm, 'MONOSODIUM') || str_contains($nm, 'PENYEDAP') || str_starts_with($cd, 'BP-MS') || str_starts_with($cd, 'MSG')) {
            return 'MSG';
        }

        if (str_contains($nm, 'GARAM') || str_contains($nm, 'SEASALT') || str_contains($nm, 'SALT') || str_starts_with($cd, 'BP-GR') || str_starts_with($cd, 'GRM')) {
            return 'GARAM';
        }

        if (str_contains($nm, 'PERENYAH') || str_starts_with($cd, 'BP-PR') || str_starts_with($cd, 'PRH') || str_contains($nm, 'STPP')) {
            return 'PERENYAH';
        }

        if (
            str_contains($nm, 'KARTON') || str_contains($nm, 'BOX') || str_contains($nm, 'DUS') ||
            str_starts_with($cd, 'BP-KT') || str_starts_with($cd, 'BP-BX') || $jnsCd === 'BOX'
        ) {
            return 'KARTON';
        }

        if (
            str_contains($nm, 'PLASTIK') || str_contains($nm, 'KEMASAN') || str_contains($nm, 'OPP') ||
            str_contains($nm, 'ROLL') || str_contains($nm, 'POUCH') || str_contains($nm, 'STANDING') ||
            str_starts_with($cd, 'BP-PL') || str_starts_with($cd, 'BP-KM') ||
            str_starts_with($cd, 'PHD') || str_starts_with($cd, 'PEA') || str_starts_with($cd, 'PEC') ||
            str_starts_with($cd, 'PNG') || str_starts_with($cd, 'RXX') || str_starts_with($cd, 'RMX') ||
            $jnsCd === 'PACK'
        ) {
            return 'PLASTIK';
        }

        if (str_starts_with($cd, 'BP-') || $jnsCd === 'BP') {
            return 'BAHAN_PENOLONG';
        }

        return 'LAINNYA';
    }

    /**
     * Menampilkan formulir input QC Pengujian II (Lanjutan Kedatangan Truk)
     * Dialihkan langsung ke form QC terpadu dengan tahap=2 (tidak ada batch gudang)
     */
    public function createPengujian2(Request $request): RedirectResponse
    {
        return redirect()->route('qc.inbound.create', array_merge($request->query(), ['tahap' => 2]));
    }

    /**
     * Menyimpan hasil uji QC Pengujian II (Lantai Produksi)
     */
    public function storePengujian2(Request $request): RedirectResponse
    {
        $request->validate([
            'gudang_id'          => 'required|exists:mst_gudang,gudang_id',
            'fryer_rasa'         => 'required|in:TIDAK_PAHIT,PAHIT',
            'jumlah_sample_kg'   => 'nullable|numeric|min:0.1',
        ], [
            'gudang_id.required'  => 'Silakan tentukan entitas perusahaan/gudang.',
            'fryer_rasa.required' => 'Hasil uji rasa singkong wajib ditentukan.',
        ]);

        $this->guardGudangAccess((int) $request->input('gudang_id'));
        if ($request->filled('parent_qc_id')) {
            $parentQcCheck = DatQcInboundHdr::where('deleted_st', false)->find((int) $request->input('parent_qc_id'));
            if ($parentQcCheck) {
                $this->guardGudangAccess((int) $parentQcCheck->gudang_id);
            }
        }

        try {
            $user = Auth::user();
            $qc = $this->qcService->storePengujian2($request->all(), $user);

            $redirectParams = ['inbound' => $qc->qc_id];
            if ($request->input('view') === 'mobile' || ($user?->isQc() && !$user?->isSuperAdmin() && !$user?->isGudang() && $request->input('view') !== 'desktop')) {
                $redirectParams['view'] = 'mobile';
            }

            $pesan = ($qc->status_qc === 'DITOLAK_TOTAL')
                ? "⚠️ PENGUJIAN II: Rasa PAHIT terdeteksi! Tiket {$qc->qc_no} berstatus TOLAK TOTAL (Hentikan Batch Produksi) dan telah diteruskan ke Admin Gudang."
                : "✅ PENGUJIAN II: Tiket {$qc->qc_no} berhasil dicatat (Rasa Gurih / Lolos). Produksi batch dapat dilanjutkan.";

            return redirect()->route('qc.inbound.show', $redirectParams)->with('success', $pesan);
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mencatat Pengujian II: ' . $e->getMessage());
        }
    }

    /**
     * Menyimpan hasil uji inspeksi QC
     */
    public function store(Request $request): RedirectResponse
    {
        $this->validateQcPayload($request);
        $this->guardGudangAccess((int) $request->input('gudang_id'));
        if ($request->filled('parent_qc_id')) {
            $parentQcCheck = DatQcInboundHdr::where('deleted_st', false)->find((int) $request->input('parent_qc_id'));
            if ($parentQcCheck) {
                $this->guardGudangAccess((int) $parentQcCheck->gudang_id);
            }
        }

        try {
            $user = Auth::user();
            $qc = $this->qcService->store($request->all(), $user);

            $redirectParams = ['inbound' => $qc->qc_id];
            if ($request->input('view') === 'mobile' || ($user?->isQc() && !$user?->isSuperAdmin() && !$user?->isGudang() && $request->input('view') !== 'desktop')) {
                $redirectParams['view'] = 'mobile';
            }

            return redirect()->route('qc.inbound.show', $redirectParams)
                ->with('success', "Inspeksi QC {$qc->qc_no} berhasil dicatat & diteruskan ke antrean Gudang.");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mencatat inspeksi QC: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan dokumen lembar hasil uji QC
     * Desktop: Dokumen Lembar Cetak HACCP Resmi PT Mirasa
     * Mobile: Kartu Ringkasan Mobile untuk Lapangan
     */
    public function show(Request $request, int $id): View
    {
        $qc = \App\Models\Gudang\DatQcInboundHdr::with([
            'supplier',
            'gudang',
            'po',
            'retur',
            'details.barang.satuanDasar',
            'details.poDetail',
            'terima',
            'parentQc.supplier',
            'parentQc.gudang',
            'parentQc.po',
            'parentQc.retur',
            'parentQc.details.barang.satuanDasar',
            'parentQc.pengujian2List.details.barang.satuanDasar',
            'pengujian2List.details.barang.satuanDasar',
        ])->where('deleted_st', false)->findOrFail($id);

        $this->guardGudangAccess((int) $qc->gudang_id);

        $user = Auth::user();
        $isMobileReq = $request->input('view') === 'mobile' || ($user?->isQc() && !$user?->isSuperAdmin() && !$user?->isGudang() && $request->input('view') !== 'desktop');

        // Jika mode mobile smartphone
        if ($isMobileReq) {
            $katView = strtolower(str_replace('_', '-', $qc->kategori_barang ?? ''));
            $bpList = ['MSG', 'GARAM', 'PERENYAH', 'BUMBU', 'BAHAN_PENOLONG'];
            $katNorm = strtoupper($qc->kategori_barang ?? '');
            if (in_array($katNorm, $bpList) && view()->exists("gudang.qc.mobile.bahan-penolong.show")) {
                $katView = 'bahan-penolong';
            }

            if ($katView && view()->exists("gudang.qc.mobile.{$katView}.show")) {
                return view("gudang.qc.mobile.{$katView}.show", compact('qc'));
            }
            return view('gudang.qc.mobile.show', compact('qc'));
        }

        // Web Admin Desktop: Lembar Dokumen HACCP Format Cetak Resmi
        return view('gudang.qc.web.show', compact('qc'));
    }

    /**
     * Berita Acara Penolakan Bahan Baku (Pengujian 1 Ditolak Total di Gerbang)
     * Ditampilkan untuk dicetak oleh Admin Gudang atau QC melalui Web Desktop
     */
    public function beritaAcara(int $id): View
    {
        $qc = \App\Models\Gudang\DatQcInboundHdr::with([
            'supplier',
            'gudang',
            'po',
            'retur',
            'parentQc.retur',
            'details.barang.satuanDasar',
            'details.barang.jenisBarang',
            'pengujian2List.details.barang',
            'terima',
        ])->where('deleted_st', false)->findOrFail($id);

        $this->guardGudangAccess((int) $qc->gudang_id);

        return view('gudang.qc.web.berita_acara', compact('qc'));
    }

    /**
     * Formulir Koreksi / Edit Tiket QC Inbound
     * Mendukung tampilan mobile edit biasa untuk smartphone QC dan formulir HACCP desktop
     */
    public function edit(Request $request, int $id): View|RedirectResponse
    {
        $qc = \App\Models\Gudang\DatQcInboundHdr::with([
            'supplier',
            'gudang',
            'po',
            'retur',
            'details.barang.satuanDasar',
            'details.poDetail',
            'terima',
            'parentQc.details',
            'parentQc.supplier',
            'parentQc.retur',
            'pengujian2List.details.barang.satuanDasar',
            'pengujian2List.supplier',
        ])->where('deleted_st', false)->findOrFail($id);

        $this->guardGudangAccess((int) $qc->gudang_id);

        $user = Auth::user();
        if ($qc->terima && !$user->isSuperAdmin() && !$user->isGudang()) {
            return redirect()->route('qc.inbound.show', $id)
                ->with('error', "Tiket QC #{$qc->qc_no} sudah diproses ke Penerimaan Barang (GRN #{$qc->terima->terima_no}). Hanya Admin Gudang atau Super Administrator yang berhak mengedit tiket yang sudah ditarik ke gudang.");
        }

        $suppliers = MstSupplier::with('jenisSupplier')->where('deleted_st', false)->where('active_st', true)->orderBy('supplier_nm')->get();
        $gudangs = $user->getAllowedGudangList();
        if ($qc->gudang && !$gudangs->contains('gudang_id', $qc->gudang_id)) {
            $gudangs->push($qc->gudang);
        }
        
        $barangs = MstBarang::with(['satuanDasar', 'jenisBarang'])
            ->bahanProduksi()
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('barang_nm')
            ->get();

        $allowedGudangIds = $user->getAllowedGudangIds();
        $pos = DatPoHdr::with(['supplier', 'details.barang', 'details.qcDetails.header', 'details.returDetails.header'])
            ->where('deleted_st', false)
            ->where(function($q) use ($qc) {
                $q->whereIn('status_cd', ['APPROVED', 'PARTIAL']);
                if ($qc->po_id) {
                    $q->orWhere('po_id', $qc->po_id);
                }
            })
            ->when(!$user->isSuperAdmin(), function($q) use ($allowedGudangIds, $qc) {
                $q->where(function($sub) use ($allowedGudangIds, $qc) {
                    $sub->whereIn('gudang_id', $allowedGudangIds);
                    if ($qc->po_id) {
                        $sub->orWhere('po_id', $qc->po_id);
                    }
                });
            })
            ->orderBy('po_tgl', 'desc')
            ->orderBy('po_id', 'desc')
            ->get()
            ->filter(function ($po) use ($qc) {
                if ($qc->po_id && $po->po_id == $qc->po_id) {
                    return true;
                }
                if ($po->details->isEmpty()) {
                    return false;
                }
                return $po->details->some(fn($d) => $d->sisa_belum_qc_qty > 0);
            })
            ->values();

        $pendingPengujian1 = collect();
        if ($qc->kategori_barang === 'SINGKONG') {
            $testedParentIds = DatQcInboundHdr::where('deleted_st', false)
                ->where('tahap_uji', 'PENGUJIAN_2')
                ->where('qc_id', '!=', $qc->qc_id)
                ->pluck('parent_qc_id')
                ->filter()
                ->unique()
                ->toArray();

            $pendingPengujian1 = DatQcInboundHdr::with(['supplier', 'po', 'details.barang'])
                ->where('deleted_st', false)
                ->where('kategori_barang', 'SINGKONG')
                ->where('tahap_uji', 'PENGUJIAN_1')
                ->where('qc_id', '!=', $qc->qc_id)
                ->whereIn('status_qc', ['SIAP_GUDANG', 'DITERIMA_GUDANG'])
                ->whereNotIn('qc_id', $testedParentIds)
                ->where('created_at', '>=', now()->subDays(7))
                ->when(!$user->isSuperAdmin(), fn($q) => $q->whereIn('gudang_id', $allowedGudangIds))
                ->orderBy('created_at', 'desc')
                ->take(30)
                ->get()
                ->filter(fn($p1) => !$p1->isPengujian2Done())
                ->values();

            if ($qc->parentQc && !$pendingPengujian1->contains('qc_id', $qc->parent_qc_id)) {
                $pendingPengujian1->prepend($qc->parentQc);
            }
        }

        // Hitung stok riil Singkong di gudang untuk Grade A dan Grade B jika komoditas Singkong
        $allowedGudangScope = ($user && !$user->isSuperAdmin()) ? $allowedGudangIds : null;
        $stokSingkongA = (float) $this->applyGudangScope(
            DatStokBatch::where('deleted_st', false)->where('sisa_qty', '>', 0),
            $allowedGudangScope
        )
            ->whereHas('barang', fn($b) => $b->where('barang_cd', 'like', 'BB-SK%'))
            ->where('grade_cd', 'A')
            ->sum('sisa_qty');

        $stokSingkongB = (float) $this->applyGudangScope(
            DatStokBatch::where('deleted_st', false)->where('sisa_qty', '>', 0),
            $allowedGudangScope
        )
            ->whereHas('barang', fn($b) => $b->where('barang_cd', 'like', 'BB-SK%'))
            ->where('grade_cd', 'B')
            ->sum('sisa_qty');

        $stokSingkongTotal = $stokSingkongA + $stokSingkongB;
        $selectedPo = $qc->po;
        $defaultTahap = $qc->tahap_uji ?? 'PENGUJIAN_1';
        $parentQc = $qc->parentQc;
        $initialKomoditas = $qc->kategori_barang ?: 'SINGKONG';

        $isMobileReq = $request->input('view') === 'mobile' || ($user?->isQc() && !$user?->isSuperAdmin() && !$user?->isGudang() && $request->input('view') !== 'desktop');

        if ($isMobileReq && !$user->canEditQcMobile()) {
            return redirect()->route('qc.inbound.show', array_merge(['inbound' => $id], ['view' => 'mobile']))
                ->with('error', "Akses Ditolak: Peran akun Anda belum memiliki izin untuk mengedit hasil sampling di QC Mobile Lapangan.");
        }

        if (!$isMobileReq && !$user->canEditQcWeb()) {
            return redirect()->route('qc.inbound.show', $id)
                ->with('error', "Akses Ditolak: Peran akun Anda belum memiliki izin untuk mengedit dokumen QC di Web Desktop.");
        }

        // Jika mode mobile smartphone
        if ($isMobileReq) {
            $katView = strtolower(str_replace('_', '-', $qc->kategori_barang ?? ''));
            $bpList = ['MSG', 'GARAM', 'PERENYAH', 'BUMBU', 'BAHAN_PENOLONG'];
            $katNorm = strtoupper($qc->kategori_barang ?? '');
            if (in_array($katNorm, $bpList) && view()->exists("gudang.qc.mobile.bahan-penolong.edit")) {
                $katView = 'bahan-penolong';
            }

            if ($katView === 'singkong' && view()->exists("gudang.qc.mobile.singkong.create")) {
                return view("gudang.qc.mobile.singkong.create", compact(
                    'qc', 'suppliers', 'gudangs', 'barangs', 'pos', 'pendingPengujian1',
                    'selectedPo', 'defaultTahap', 'parentQc', 'initialKomoditas',
                    'stokSingkongA', 'stokSingkongB', 'stokSingkongTotal'
                ));
            }

            if ($katView && view()->exists("gudang.qc.mobile.{$katView}.edit")) {
                return view("gudang.qc.mobile.{$katView}.edit", compact(
                    'qc', 'suppliers', 'gudangs', 'barangs', 'pos', 'pendingPengujian1',
                    'selectedPo', 'defaultTahap', 'parentQc', 'initialKomoditas',
                    'stokSingkongA', 'stokSingkongB', 'stokSingkongTotal'
                ));
            }
            return view('gudang.qc.mobile.edit', compact(
                'qc', 'suppliers', 'gudangs', 'barangs', 'pos', 'pendingPengujian1',
                'selectedPo', 'defaultTahap', 'parentQc', 'initialKomoditas',
                'stokSingkongA', 'stokSingkongB', 'stokSingkongTotal'
            ));
        }

        // Web Admin Desktop: Formulir Dokumen HACCP Interaktif (Semua Kolom Bisa Diedit)
        return view('gudang.qc.web.edit', compact(
            'qc', 'suppliers', 'gudangs', 'barangs', 'pos', 'pendingPengujian1',
            'selectedPo', 'defaultTahap', 'parentQc', 'initialKomoditas',
            'stokSingkongA', 'stokSingkongB', 'stokSingkongTotal'
        ));
    }

    /**
     * Memperbarui data tiket inspeksi QC (Koreksi)
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $this->validateQcPayload($request);
        $qc = \App\Models\Gudang\DatQcInboundHdr::where('deleted_st', false)->findOrFail($id);
        $this->guardGudangAccess((int) $qc->gudang_id);
        $this->guardGudangAccess((int) $request->input('gudang_id'));

        try {
            $user = Auth::user();

            $isMobileReq = $request->input('view') === 'mobile' || ($user?->isQc() && !$user?->isSuperAdmin() && !$user?->isGudang());
            if ($isMobileReq && !$user->canEditQcMobile()) {
                return redirect()->back()->with('error', "Akses Ditolak: Peran akun Anda belum memiliki izin untuk memperbarui tiket QC Mobile.");
            }
            if (!$isMobileReq && !$user->canEditQcWeb()) {
                return redirect()->back()->with('error', "Akses Ditolak: Peran akun Anda belum memiliki izin untuk memperbarui dokumen QC Web Desktop.");
            }

            $updatedQc = $this->qcService->update($qc, $request->all(), $user);

            // Jika tidak ada perubahan data aktual sama sekali, jangan ubah data dan beri notifikasi informatif
            if (isset($updatedQc->hasActualChanges) && $updatedQc->hasActualChanges === false) {
                $noChangeMsg = "Tidak ada perubahan data pada tiket QC #{$updatedQc->qc_no}. Data tidak disimpan ulang.";
                if ($request->input('view') === 'mobile' || ($user?->isQc() && !$user?->isSuperAdmin() && !$user?->isGudang())) {
                    if ($request->input('ref') === 'index') {
                        return redirect()->route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => $updatedQc->kategori_barang])
                            ->with('info', $noChangeMsg);
                    }
                    return redirect()->route('qc.inbound.show', ['inbound' => $updatedQc->qc_id, 'view' => 'mobile'])
                        ->with('info', $noChangeMsg);
                }
                if ($request->input('ref') === 'detail') {
                    return redirect()->route('qc.inbound.show', $updatedQc->qc_id)
                        ->with('info', $noChangeMsg);
                }
                return redirect()->route('qc.inbound.index')
                    ->with('info', $noChangeMsg);
            }

            $msg = "Tiket QC {$updatedQc->qc_no} berhasil diperbarui.";
            if (($user->isSuperAdmin() || $user->isGudang()) && $updatedQc->terima) {
                $msg .= " Sinkronisasi otomatis ke Penerimaan Barang (#{$updatedQc->terima->terima_no}) & Batch Stok selesai tanpa unpost.";
            }

            // Jika user klik tombol "Simpan & Langsung Cetak A4"
            if ($request->input('and_print') == '1') {
                return redirect()->route('qc.inbound.index', ['direct_print' => $updatedQc->qc_id])
                    ->with('success', $msg);
            }

            if ($request->input('view') === 'mobile' || ($user?->isQc() && !$user?->isSuperAdmin() && !$user?->isGudang())) {
                if ($request->input('ref') === 'index') {
                    return redirect()->route('qc.inbound.index', ['view' => 'mobile'])
                        ->with('success', $msg);
                }
                return redirect()->route('qc.inbound.show', ['inbound' => $updatedQc->qc_id, 'view' => 'mobile'])
                    ->with('success', $msg);
            }

            // Web Admin Desktop: Jika user memilih "Simpan & Kembali ke Riwayat"
            if ($request->input('action') === 'save_and_close') {
                if ($request->input('ref') === 'detail') {
                    return redirect()->route('qc.inbound.show', $updatedQc->qc_id)
                        ->with('success', $msg);
                }
                return redirect()->route('qc.inbound.index')
                    ->with('success', $msg);
            }

            // Default Web Admin Desktop: Tetap di halaman edit agar user bisa langsung meninjau data yang baru saja diperbarui
            return redirect()->route('qc.inbound.edit', $updatedQc->qc_id)
                ->with('success', "Perubahan data Dokumen QC {$updatedQc->qc_no} berhasil disimpan dan diperbarui.");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui tiket QC: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus tiket QC
     */
    public function destroy(int $id): RedirectResponse
    {
        $qc = \App\Models\Gudang\DatQcInboundHdr::where('deleted_st', false)->findOrFail($id);
        $this->guardGudangAccess((int) $qc->gudang_id);

        try {
            $user = Auth::user();

            $isMobile = request('view') === 'mobile';
            if ($isMobile && !$user->canDeleteQcMobile()) {
                return redirect()->back()->with('error', "Akses Ditolak: Peran akun Anda belum memiliki izin membatalkan tiket di QC Mobile.");
            }
            if (!$isMobile && !$user->canDeleteQcWeb()) {
                return redirect()->back()->with('error', "Akses Ditolak: Peran akun Anda belum memiliki izin membatalkan tiket di QC Web Desktop.");
            }

            $this->qcService->destroy($qc, $user);

            $redirectParams = $isMobile ? ['view' => 'mobile'] : [];

            return redirect()->route('qc.inbound.index', $redirectParams)
                ->with('success', "Tiket QC #{$qc->qc_no} berhasil dibatalkan / dihapus.");
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus tiket QC: ' . $e->getMessage());
        }
    }

    /**
     * Memperbarui hasil uji goreng (Pengujian II) susulan
     */
    public function updateUjiGoreng(Request $request, int $id): RedirectResponse
    {
        $qc = \App\Models\Gudang\DatQcInboundHdr::where('deleted_st', false)->findOrFail($id);
        $this->guardGudangAccess((int) $qc->gudang_id);

        try {
            $user = Auth::user();
            $this->qcService->updateUjiGoreng($id, $request->all(), $user);

            return redirect()->route('qc.inbound.show', $id)
                ->with('success', 'Hasil uji goreng lab (Pengujian II) berhasil disimpan & diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui hasil uji goreng: ' . $e->getMessage());
        }
    }

    /**
     * API AJAX untuk Admin Gudang: Mengambil daftar tiket QC status SIAP_GUDANG
     */
    public function getSiapGudang(): JsonResponse
    {
        $user = Auth::user();
        $allowedGudangIds = ($user && !$user->isSuperAdmin()) ? $user->getAllowedGudangIds() : null;
        $tickets = $this->qcService->getSiapGudangTickets($allowedGudangIds);
        return response()->json([
            'status'  => 'success',
            'tickets' => $tickets,
        ]);
    }

    /**
     * API AJAX untuk Admin Gudang: Mengambil detail item tiket QC untuk ditarik ke form terima
     */
    public function getTicketData(int $id): JsonResponse
    {
        $qc = DatQcInboundHdr::where('deleted_st', false)->find($id);
        if (!$qc) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tiket QC tidak ditemukan.',
            ], 404);
        }
        if ($denied = $this->guardGudangAccess((int) $qc->gudang_id, true)) {
            return $denied;
        }

        try {
            $data = $this->qcService->getTicketData($id);
            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tiket QC tidak ditemukan: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Validasi terpusat untuk store & update QC Inbound (dengan aturan ketat khusus Singkong & Minyak).
     */
    private function validateQcPayload(Request $request): void
    {
        $kategori = strtoupper((string) $request->input('kategori_barang'));
        $isSingkong = $kategori === 'SINGKONG';
        $isMinyak = $kategori === 'MINYAK';
        $isPlastik = $kategori === 'PLASTIK';
        $isKarton = $kategori === 'KARTON';
        $isBahanPenolong = in_array($kategori, ['MSG', 'GARAM', 'PERENYAH', 'BUMBU', 'BAHAN_PENOLONG']);

        $rules = [
            'supplier_id'               => 'required|exists:mst_supplier,supplier_id',
            'gudang_id'                 => 'required|exists:mst_gudang,gudang_id',
            'retur_id'                  => 'nullable|integer|exists:dat_retur_hdr,retur_id',
            'items'                     => 'required|array|min:1',
            'items.*.barang_id'         => 'required|integer|exists:mst_barang,barang_id',
            'items.*.qty_timbang_gross' => ($isSingkong || $isMinyak || $isPlastik || $isKarton || $isBahanPenolong) ? 'required|numeric|gt:0' : 'nullable|numeric|min:0',
            'items.*.kadar_air_persen'  => 'nullable|numeric|min:0|max:100',
            'items.*.refraksi_persen'   => 'nullable|numeric|min:0|max:100',
            'items.*.qty_reject'        => 'nullable|numeric|min:0',
        ];

        $messages = [
            'supplier_id.required'               => 'Silakan pilih mitra supplier pengirim.',
            'gudang_id.required'                 => 'Silakan tentukan gudang bongkar muat.',
            'items.required'                     => 'Minimal harus ada 1 komoditas yang diuji.',
            'items.*.barang_id.required'         => 'Komoditas barang harus dipilih.',
            'items.*.qty_timbang_gross.gt'       => $isMinyak
                ? 'Timbangan gross minyak wajib lebih dari 0.'
                : ($isPlastik
                    ? 'Kuantitas gross plastik wajib lebih dari 0.'
                    : ($isKarton
                        ? 'Kuantitas gross karton wajib lebih dari 0.'
                        : ($isBahanPenolong ? 'Timbangan gross bahan penolong wajib lebih dari 0.' : 'Timbangan kotor (gross) singkong wajib lebih dari 0 KG.'))),
            'items.*.qty_timbang_gross.required' => $isMinyak
                ? 'Timbangan gross minyak wajib diisi.'
                : ($isPlastik
                    ? 'Kuantitas gross plastik wajib diisi.'
                    : ($isKarton
                        ? 'Kuantitas gross karton wajib diisi.'
                        : ($isBahanPenolong ? 'Timbangan gross bahan penolong wajib diisi.' : 'Timbangan kotor (gross) singkong wajib diisi.'))),
        ];

        if ($isSingkong) {
            $rules = array_merge($rules, [
                'tgl_periksa'                        => 'required|date',
                'plat_nomor_truk'                    => 'required|string|min:3',
                'sopir_nama'                         => 'required|string',
                'jumlah_surat_jalan'                 => 'required|numeric|gt:0',
                'jumlah_di_pabrik'                   => 'required|numeric|gt:0',
                'jumlah_sample_kg'                   => 'required|numeric|gt:0|lte:jumlah_di_pabrik',
                'lokasi_panen'                       => 'required|string',
                'umur_singkong_bln'                  => 'nullable|numeric|min:1|max:36',
                'tgl_panen'                          => 'required|date',
                'petugas_qc_nama'                    => 'required|string',
                'items.*.diameter_kurang_4cm_persen' => 'required|numeric|min:0|max:100',
                'items.*.diameter_lebih_4cm_persen'  => 'required|numeric|min:0|max:100',
                'items.*.fryer_rasa'                 => 'required|string',
                'items.*.fryer_tekstur'              => 'required|string',
                'items.*.fryer_penampakan'           => 'required|string',
                'items.*.defect_breakage_persen'     => 'nullable|numeric|min:0|max:100',
                'items.*.defect_cluster_persen'      => 'nullable|numeric|min:0|max:100',
                'items.*.defect_foldover_persen'     => 'nullable|numeric|min:0|max:100',
                'items.*.defect_oilsoaked_persen'    => 'nullable|numeric|min:0|max:100',
                'items.*.defect_gambos_persen'       => 'nullable|numeric|min:0|max:100',
            ]);

            $messages = array_merge($messages, [
                'tgl_periksa.required'                        => 'Tanggal kedatangan truk wajib diisi.',
                'plat_nomor_truk.required'                    => 'Plat nomor truk wajib diisi.',
                'plat_nomor_truk.min'                         => 'Plat nomor truk minimal 3 karakter.',
                'sopir_nama.required'                         => 'Nama sopir pengantar wajib diisi.',
                'jumlah_surat_jalan.required'                 => 'Kuantitas Surat Jalan wajib diisi.',
                'jumlah_surat_jalan.gt'                       => 'Kuantitas Surat Jalan wajib lebih dari 0 KG.',
                'jumlah_di_pabrik.required'                   => 'Kuantitas timbangan di pabrik wajib diisi.',
                'jumlah_di_pabrik.gt'                         => 'Kuantitas timbangan di pabrik wajib lebih dari 0 KG.',
                'jumlah_sample_kg.required'                   => 'Jumlah sampel QC wajib diisi.',
                'jumlah_sample_kg.gt'                         => 'Jumlah sampel QC wajib lebih dari 0 KG.',
                'jumlah_sample_kg.lte'                        => 'Jumlah sampel QC tidak boleh melebihi kuantitas di pabrik.',
                'lokasi_panen.required'                       => 'Daerah / lokasi panen singkong wajib diisi.',
                'umur_singkong_bln.min'                       => 'Umur panen singkong minimal 1 bulan.',
                'umur_singkong_bln.max'                       => 'Umur panen singkong maksimal 36 bulan.',
                'tgl_panen.required'                          => 'Tanggal panen singkong wajib diisi.',
                'petugas_qc_nama.required'                    => 'Nama petugas QC pemeriksa wajib diisi.',
                'items.*.diameter_kurang_4cm_persen.required' => 'Persentase diameter < 4 cm wajib diisi.',
                'items.*.diameter_lebih_4cm_persen.required'  => 'Persentase diameter >= 4 cm wajib diisi.',
                'items.*.fryer_rasa.required'                 => 'Hasil uji rasa penggorengan wajib dipilih.',
                'items.*.fryer_tekstur.required'              => 'Hasil uji tekstur penggorengan wajib dipilih.',
                'items.*.fryer_penampakan.required'           => 'Hasil uji penampakan penggorengan wajib dipilih.',
            ]);
        } elseif ($isMinyak) {
            $rules = array_merge($rules, [
                'tgl_periksa'        => 'required|date',
                'plat_nomor_truk'    => 'required|string|min:3',
                'sopir_nama'         => 'required|string',
                'jumlah_surat_jalan' => 'required|numeric|gt:0',
                'jumlah_di_pabrik'   => 'required|numeric|gt:0',
                'petugas_qc_nama'    => 'required|string',
                'items.*.ffa_coa'    => 'nullable|numeric|min:0|max:100',
                'items.*.ffa_qc'     => 'required|numeric|min:0|max:100',
            ]);

            $messages = array_merge($messages, [
                'tgl_periksa.required'        => 'Tanggal kedatangan armada minyak wajib diisi.',
                'plat_nomor_truk.required'    => 'Plat nomor truk tangki wajib diisi.',
                'plat_nomor_truk.min'         => 'Plat nomor truk tangki minimal 3 karakter.',
                'sopir_nama.required'         => 'Nama sopir pengantar wajib diisi.',
                'jumlah_surat_jalan.required' => 'Kuantitas Surat Jalan wajib diisi.',
                'jumlah_surat_jalan.gt'       => 'Kuantitas Surat Jalan wajib lebih dari 0.',
                'jumlah_di_pabrik.required'   => 'Kuantitas timbangan di pabrik wajib diisi.',
                'jumlah_di_pabrik.gt'         => 'Kuantitas timbangan di pabrik wajib lebih dari 0.',
                'petugas_qc_nama.required'    => 'Nama petugas QC pemeriksa wajib diisi.',
                'items.*.ffa_coa.numeric'     => 'Nilai FFA COA harus berupa angka.',
                'items.*.ffa_coa.min'         => 'Nilai FFA COA minimal 0%.',
                'items.*.ffa_coa.max'         => 'Nilai FFA COA maksimal 100%.',
                'items.*.ffa_qc.required'     => 'Nilai FFA cek QC wajib diisi.',
                'items.*.ffa_qc.numeric'      => 'Nilai FFA cek QC harus berupa angka.',
                'items.*.ffa_qc.min'          => 'Nilai FFA cek QC minimal 0%.',
                'items.*.ffa_qc.max'          => 'Nilai FFA cek QC maksimal 100%.',
                'items.*.qty_reject.min'      => 'Kuantitas reject tidak boleh bernilai negatif.',
            ]);
        } elseif ($isPlastik) {
            $rules = array_merge($rules, [
                'tgl_periksa'        => 'required|date',
                'plat_nomor_truk'    => 'required|string|min:3',
                'sopir_nama'         => 'required|string',
                'jumlah_surat_jalan' => 'required|numeric|gt:0',
                'jumlah_di_pabrik'   => 'required|numeric|gt:0',
                'jumlah_sample_pcs'  => 'nullable|integer|min:1|max:10000',
                'petugas_qc_nama'    => 'required|string',
            ]);

            $messages = array_merge($messages, [
                'tgl_periksa.required'        => 'Tanggal kedatangan armada plastik wajib diisi.',
                'plat_nomor_truk.required'    => 'Plat nomor truk / mobil box wajib diisi.',
                'plat_nomor_truk.min'         => 'Plat nomor truk / mobil box minimal 3 karakter.',
                'sopir_nama.required'         => 'Nama sopir pengantar wajib diisi.',
                'jumlah_surat_jalan.required' => 'Kuantitas Surat Jalan wajib diisi.',
                'jumlah_surat_jalan.gt'       => 'Kuantitas Surat Jalan wajib lebih dari 0.',
                'jumlah_di_pabrik.required'   => 'Kuantitas di pabrik wajib diisi.',
                'jumlah_di_pabrik.gt'         => 'Kuantitas di pabrik wajib lebih dari 0.',
                'jumlah_sample_pcs.integer'   => 'Jumlah sampel QC harus berupa bilangan bulat.',
                'jumlah_sample_pcs.min'       => 'Jumlah sampel QC minimal 1 PCS.',
                'jumlah_sample_pcs.max'       => 'Jumlah sampel QC maksimal 10.000 PCS.',
                'petugas_qc_nama.required'    => 'Nama petugas QC pemeriksa wajib diisi.',
                'items.*.qty_reject.min'      => 'Kuantitas reject tidak boleh bernilai negatif.',
            ]);
        } elseif ($isKarton) {
            $rules = array_merge($rules, [
                'tgl_periksa'        => 'required|date',
                'plat_nomor_truk'    => 'required|string|min:3',
                'sopir_nama'         => 'required|string',
                'jumlah_surat_jalan' => 'required|numeric|gt:0',
                'jumlah_di_pabrik'   => 'required|numeric|gt:0',
                'jumlah_sample_pcs'  => 'nullable|integer|min:1|max:10000',
                'petugas_qc_nama'    => 'required|string',
            ]);

            $messages = array_merge($messages, [
                'tgl_periksa.required'        => 'Tanggal kedatangan armada karton wajib diisi.',
                'plat_nomor_truk.required'    => 'Plat nomor truk / mobil box wajib diisi.',
                'plat_nomor_truk.min'         => 'Plat nomor truk / mobil box minimal 3 karakter.',
                'sopir_nama.required'         => 'Nama sopir pengantar wajib diisi.',
                'jumlah_surat_jalan.required' => 'Kuantitas Surat Jalan wajib diisi.',
                'jumlah_surat_jalan.gt'       => 'Kuantitas Surat Jalan wajib lebih dari 0.',
                'jumlah_di_pabrik.required'   => 'Kuantitas di pabrik wajib diisi.',
                'jumlah_di_pabrik.gt'         => 'Kuantitas di pabrik wajib lebih dari 0.',
                'jumlah_sample_pcs.integer'   => 'Jumlah sampel QC harus berupa bilangan bulat.',
                'jumlah_sample_pcs.min'       => 'Jumlah sampel QC minimal 1 PCS.',
                'jumlah_sample_pcs.max'       => 'Jumlah sampel QC maksimal 10.000 PCS.',
                'petugas_qc_nama.required'    => 'Nama petugas QC pemeriksa wajib diisi.',
                'items.*.qty_reject.min'      => 'Kuantitas reject karton tidak boleh bernilai negatif.',
            ]);
        } elseif ($isBahanPenolong) {
            $rules = array_merge($rules, [
                'tgl_periksa'        => 'required|date',
                'plat_nomor_truk'    => 'required|string|min:3',
                'sopir_nama'         => 'required|string',
                'jumlah_surat_jalan' => 'required|numeric|gt:0',
                'jumlah_di_pabrik'   => 'required|numeric|gt:0',
                'jumlah_sample_gr'   => 'nullable|numeric|gt:0',
                'tgl_produksi'       => 'nullable|date',
                'tgl_expired'        => 'nullable|date',
                'petugas_qc_nama'    => 'required|string',
            ]);

            $messages = array_merge($messages, [
                'tgl_periksa.required'        => 'Tanggal kedatangan armada bahan penolong wajib diisi.',
                'tgl_periksa.date'            => 'Format tanggal kedatangan tidak valid.',
                'plat_nomor_truk.required'    => 'Plat nomor truk / mobil box wajib diisi.',
                'plat_nomor_truk.min'         => 'Plat nomor truk / mobil box minimal 3 karakter.',
                'sopir_nama.required'         => 'Nama sopir pengantar wajib diisi.',
                'jumlah_surat_jalan.required' => 'Kuantitas Surat Jalan wajib diisi.',
                'jumlah_surat_jalan.gt'       => 'Kuantitas Surat Jalan wajib lebih dari 0 KG.',
                'jumlah_di_pabrik.required'   => 'Kuantitas di pabrik wajib diisi.',
                'jumlah_di_pabrik.gt'         => 'Kuantitas di pabrik wajib lebih dari 0 KG.',
                'jumlah_sample_gr.gt'         => 'Jumlah sampel QC harus lebih dari 0 gram.',
                'petugas_qc_nama.required'    => 'Nama petugas QC pemeriksa wajib diisi.',
                'items.*.qty_reject.min'      => 'Kuantitas reject bahan penolong tidak boleh bernilai negatif.',
            ]);
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($isSingkong) {
            $validator->after(function ($validator) use ($request) {
                $tglPeriksa = (string) $request->input('tgl_periksa', '');
                $tglPanen = (string) $request->input('tgl_panen', '');
                if ($tglPeriksa !== '' && $tglPanen !== '') {
                    $tglDatangDate = substr($tglPeriksa, 0, 10);
                    if ($tglPanen > $tglDatangDate) {
                        $validator->errors()->add('tgl_panen', 'Tanggal panen tidak boleh lebih baru dari tanggal kedatangan truk.');
                    }
                }

                $items = $request->input('items', []);
                $hasPahit = false;
                $hasRejectGrade = false;

                $fisikKeys = [
                    'kondisi_segar',
                    'kondisi_busuk',
                    'kondisi_layu',
                    'kondisi_berjamur',
                    'kondisi_basah',
                    'kondisi_lembek',
                    'kondisi_terkelupas',
                ];

                if (is_array($items)) {
                    foreach ($items as $idx => $item) {
                        $gross = (float) ($item['qty_timbang_gross'] ?? 0);
                        $reject = (float) ($item['qty_reject'] ?? 0);
                        $refraksiKg = isset($item['qty_refraksi'])
                            ? (float) $item['qty_refraksi']
                            : ($gross * ((float) ($item['refraksi_persen'] ?? 0)) / 100);

                        if ($gross > 0 && ($refraksiKg + $reject) > $gross) {
                            $validator->errors()->add("items.{$idx}.qty_reject", 'Total potongan refraksi dan afkir tidak boleh melebihi timbangan kotor (gross).');
                        }

                        $hasFisik = false;
                        foreach ($fisikKeys as $key) {
                            if (!empty($item[$key])) {
                                $hasFisik = true;
                                break;
                            }
                        }
                        if (!$hasFisik) {
                            $validator->errors()->add("items.{$idx}.kondisi_segar", 'Minimal 1 karakteristik fisik batang singkong harus dicentang.');
                        }

                        $dKurang = (float) ($item['diameter_kurang_4cm_persen'] ?? 0);
                        $dLebih = (float) ($item['diameter_lebih_4cm_persen'] ?? 0);
                        $dTotal = $dKurang + $dLebih;
                        if ($dTotal < 99.5 || $dTotal > 100.5) {
                            $validator->errors()->add("items.{$idx}.diameter_lebih_4cm_persen", 'Total persentase diameter (< 4 cm dan >= 4 cm) harus berjumlah 100% (toleransi 0.5%).');
                        }

                        $totalDefect = (float) ($item['defect_breakage_persen'] ?? 0)
                            + (float) ($item['defect_cluster_persen'] ?? 0)
                            + (float) ($item['defect_foldover_persen'] ?? 0)
                            + (float) ($item['defect_oilsoaked_persen'] ?? 0)
                            + (float) ($item['defect_gambos_persen'] ?? 0);
                        if ($totalDefect > 100) {
                            $validator->errors()->add("items.{$idx}.defect_breakage_persen", 'Total persentase defect penggorengan tidak boleh melebihi 100%.');
                        }

                        if (($item['fryer_rasa'] ?? '') === 'PAHIT') {
                            $hasPahit = true;
                        }
                        if (($item['grade_cd'] ?? '') === 'REJECT') {
                            $hasRejectGrade = true;
                        }
                    }
                }

                $kesimpulan = strtoupper((string) $request->input('kesimpulan_qc', 'TERIMA'));
                $adaCemaran = (string) $request->input('bebas_cemaran_st', '1') === '0';

                if ($kesimpulan === 'TERIMA' && ($hasPahit || $adaCemaran)) {
                    $validator->errors()->add('kesimpulan_qc', 'Singkong berasa PAHIT atau armada tercemar najis dilarang diterima (wajib TOLAK).');
                }

                if ($kesimpulan === 'TOLAK' || $hasRejectGrade) {
                    $catatan = trim((string) $request->input('catatan_umum', ''));
                    if (mb_strlen($catatan) < 5) {
                        $validator->errors()->add('catatan_umum', 'Keputusan TOLAK / REJECT wajib menyertakan alasan penolakan minimal 5 karakter.');
                    }
                }
            });
        } elseif ($isMinyak) {
            $validator->after(function ($validator) use ($request) {
                $items = $request->input('items', []);
                $hasRejectQty = false;

                if (is_array($items)) {
                    foreach ($items as $idx => $item) {
                        $gross = (float) ($item['qty_timbang_gross'] ?? 0);
                        $reject = (float) ($item['qty_reject'] ?? 0);

                        if ($reject < 0) {
                            $validator->errors()->add("items.{$idx}.qty_reject", 'Kuantitas reject tidak boleh bernilai negatif.');
                        } elseif ($gross > 0 && $reject > $gross) {
                            $validator->errors()->add("items.{$idx}.qty_reject", 'Kuantitas reject tidak boleh melebihi timbangan gross.');
                        }

                        if ($reject > 0) {
                            $hasRejectQty = true;
                        }
                    }
                }

                $kesimpulan = strtoupper((string) ($request->input('kesimpulan_qc') ?: $request->input('minyak_kesimpulan', 'TERIMA')));
                $adaCemaran = (string) $request->input('bebas_cemaran_st', '1') === '0';

                if ($kesimpulan === 'TERIMA' && $adaCemaran) {
                    $validator->errors()->add('kesimpulan_qc', 'Armada yang terindikasi ada cemaran atau najis dilarang diterima (wajib TOLAK).');
                }

                if ($kesimpulan === 'TOLAK' || $hasRejectQty) {
                    $catatan = trim((string) ($request->input('catatan_umum') ?: $request->input('minyak_komentar', '')));
                    if (mb_strlen($catatan) < 5) {
                        $validator->errors()->add('catatan_umum', 'Keputusan TOLAK atau adanya qty reject wajib menyertakan catatan alasan minimal 5 karakter.');
                    }
                }
            });
        } elseif ($isPlastik) {
            $validator->after(function ($validator) use ($request) {
                $items = $request->input('items', []);
                $hasRejectQty = false;

                if (is_array($items)) {
                    foreach ($items as $idx => $item) {
                        $gross = (float) ($item['qty_timbang_gross'] ?? 0);
                        $reject = (float) ($item['qty_reject'] ?? 0);

                        if ($reject < 0) {
                            $validator->errors()->add("items.{$idx}.qty_reject", 'Kuantitas reject plastik tidak boleh bernilai negatif.');
                        } elseif ($gross > 0 && $reject > $gross) {
                            $validator->errors()->add("items.{$idx}.qty_reject", 'Kuantitas reject plastik tidak boleh melebihi kuantitas gross.');
                        }

                        if ($reject > 0) {
                            $hasRejectQty = true;
                        }

                        $ketebalanRaw = trim((string) ($item['ketebalan_analisa'] ?? ''));
                        if ($ketebalanRaw !== '' && preg_match('/-?\d+(?:[.,]\d+)?/', $ketebalanRaw, $m)) {
                            $ketebalanNum = (float) str_replace(',', '.', $m[0]);
                            if ($ketebalanNum < 0 || $ketebalanNum > 10) {
                                $validator->errors()->add("items.{$idx}.ketebalan_analisa", 'Nilai ketebalan mikrometer plastik tidak boleh negatif atau melebihi 10 mm.');
                            }
                        }
                    }
                }

                $kesimpulan = strtoupper((string) ($request->input('kesimpulan_qc') ?: $request->input('plastik_kesimpulan', 'TERIMA')));
                $adaCemaran = (string) $request->input('bebas_cemaran_st', '1') === '0';

                if ($kesimpulan === 'TERIMA' && $adaCemaran) {
                    $validator->errors()->add('kesimpulan_qc', 'Armada yang terindikasi ada cemaran atau najis dilarang diterima (wajib TOLAK).');
                }

                if ($kesimpulan === 'TOLAK' || $hasRejectQty) {
                    $catatan = trim((string) ($request->input('catatan_umum') ?: $request->input('plastik_komentar', '')));
                    if (mb_strlen($catatan) < 5) {
                        $validator->errors()->add('catatan_umum', 'Keputusan TOLAK atau adanya qty reject wajib menyertakan catatan alasan minimal 5 karakter.');
                    }
                }
            });
        } elseif ($isKarton) {
            $validator->after(function ($validator) use ($request) {
                $items = $request->input('items', []);
                $hasRejectQty = false;
                $totalGross = 0.0;
                $totalReject = 0.0;

                if (is_array($items)) {
                    foreach ($items as $idx => $item) {
                        $gross = (float) ($item['qty_timbang_gross'] ?? 0);
                        $reject = (float) ($item['qty_reject'] ?? 0);
                        $totalGross += $gross;
                        $totalReject += $reject;

                        if ($reject < 0) {
                            $validator->errors()->add("items.{$idx}.qty_reject", 'Kuantitas reject karton tidak boleh bernilai negatif.');
                        } elseif ($gross > 0 && $reject > $gross) {
                            $validator->errors()->add("items.{$idx}.qty_reject", 'Kuantitas reject karton tidak boleh melebihi kuantitas gross.');
                        }

                        if ($reject > 0) {
                            $hasRejectQty = true;
                        }

                        foreach ([
                            'dimensi_panjang_analisa' => 'Panjang',
                            'dimensi_lebar_analisa'   => 'Lebar',
                            'dimensi_tinggi_analisa'  => 'Tinggi',
                        ] as $dimKey => $dimLabel) {
                            $dimRaw = trim((string) ($item[$dimKey] ?? ''));
                            if ($dimRaw !== '' && preg_match('/-?\d+(?:[.,]\d+)?/', $dimRaw, $m)) {
                                $dimNum = (float) str_replace(',', '.', $m[0]);
                                if ($dimNum < 0) {
                                    $validator->errors()->add("items.{$idx}.{$dimKey}", "Nilai dimensi {$dimLabel} karton tidak boleh bernilai negatif.");
                                }
                            }
                        }
                    }
                }

                if ($totalGross > 0 && $totalReject > $totalGross) {
                    $validator->errors()->add('items.0.qty_reject', 'Total kuantitas reject karton tidak boleh melebihi total kuantitas gross.');
                }

                $kesimpulan = strtoupper((string) ($request->input('kesimpulan_qc') ?: $request->input('karton_kesimpulan', 'TERIMA')));
                $adaCemaran = (string) $request->input('bebas_cemaran_st', '1') === '0';

                if ($kesimpulan === 'TERIMA' && $adaCemaran) {
                    $validator->errors()->add('kesimpulan_qc', 'Armada yang terindikasi ada cemaran atau najis dilarang diterima (wajib TOLAK).');
                }

                if ($kesimpulan === 'TOLAK' || $hasRejectQty) {
                    $catatan = trim((string) ($request->input('catatan_umum') ?: $request->input('karton_komentar', '')));
                    if (mb_strlen($catatan) < 5) {
                        $validator->errors()->add('catatan_umum', 'Keputusan TOLAK atau adanya qty reject wajib menyertakan catatan alasan minimal 5 karakter.');
                    }
                }
            });
        } elseif ($isBahanPenolong) {
            $validator->after(function ($validator) use ($request) {
                $tglProduksi = trim((string) $request->input('tgl_produksi', ''));
                $tglExpired = trim((string) $request->input('tgl_expired', ''));
                if ($tglProduksi !== '' && $tglExpired !== '' && $tglExpired < $tglProduksi) {
                    $validator->errors()->add('tgl_expired', 'Tanggal kedaluwarsa tidak boleh lebih awal dari tanggal produksi.');
                }

                $items = $request->input('items', []);
                $hasRejectQty = false;

                if (is_array($items)) {
                    foreach ($items as $idx => $item) {
                        $gross = (float) ($item['qty_timbang_gross'] ?? 0);
                        $reject = (float) ($item['qty_reject'] ?? 0);

                        if ($reject < 0) {
                            $validator->errors()->add("items.{$idx}.qty_reject", 'Kuantitas reject bahan penolong tidak boleh bernilai negatif.');
                        } elseif ($gross > 0 && $reject > $gross) {
                            $validator->errors()->add("items.{$idx}.qty_reject", 'Kuantitas reject bahan penolong tidak boleh melebihi kuantitas gross.');
                        }

                        if ($reject > 0) {
                            $hasRejectQty = true;
                        }
                    }
                }

                $kesimpulan = strtoupper((string) ($request->input('kesimpulan_qc') ?: $request->input('bp_kesimpulan', 'TERIMA')));
                $adaCemaran = (string) $request->input('bebas_cemaran_st', '1') === '0';

                if ($kesimpulan === 'TERIMA' && $adaCemaran) {
                    $validator->errors()->add('kesimpulan_qc', 'Armada yang terindikasi ada cemaran atau najis dilarang diterima (wajib TOLAK).');
                }

                if ($kesimpulan === 'TOLAK' || $hasRejectQty) {
                    $catatan = trim((string) ($request->input('catatan_umum') ?: $request->input('bp_komentar', '')));
                    if (mb_strlen($catatan) < 5) {
                        $validator->errors()->add('catatan_umum', 'Keputusan TOLAK atau adanya qty reject wajib menyertakan catatan alasan minimal 5 karakter.');
                    }
                }
            });
        }

        $validator->validate();
    }
}

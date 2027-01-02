<?php

namespace App\Http\Controllers\Gudang;

use App\Exports\Gudang\PemakaianExport;
use App\Exports\Gudang\PemakaianTemplate;
use App\Imports\Gudang\PemakaianImport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gudang\StorePemakaianRequest;
use App\Models\Gudang\DatPakaiDtl;
use App\Models\Gudang\DatPakaiHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstLiniProduksi;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\PemakaianService;
use App\Services\Gudang\StokService;
use App\Services\Produksi\BomService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PemakaianController extends Controller
{
    public function __construct(
        protected PemakaianService $pemakaianService,
        protected StokService $stokService,
        protected CodeGeneratorService $codeGenerator,
        protected BomService $bomService
    ) {}

    /**
     * Tampilan daftar pengeluaran / pemakaian barang.
     * Mendukung tampilan format Sheet "Barang Keluar" per-item ataupun per-dokumen.
     */
    public function index(Request $request): View|JsonResponse
    {
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, [10, 15, 25, 50, 100], true) ? $requestedPerPage : 15;
        $search = $request->input('search');
        $viewType = $request->input('view', 'header'); // Default 'header' (1 baris per dokumen BPPB), atau 'item' (Excel Grid rincian per bahan)
        $tujuan = $request->input('tujuan');
        $rawTipe = strtoupper(trim((string) $request->input('tipe_pemakaian', '')));
        $tipePemakaian = in_array($rawTipe, ['WIP', 'FG'], true) ? $rawTipe : '';
        $kategori = $request->input('kategori');
        $status = $request->input('status');
        $startDate = $request->input('start_date') ?? $request->input('date_from');
        $endDate = $request->input('end_date') ?? $request->input('date_to');

        $isAjaxRefresh = $request->boolean('ajax_refresh');
        if ($request->query->has('ajax_refresh')) {
            $request->query->remove('ajax_refresh');
        }

        $user = Auth::user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $allowedLiniIds = ($user && $user->hasRestrictedLiniAccess()) ? $user->getAllowedLiniIds() : null;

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
            $dataList = $this->pemakaianService->getAllPaginated($perPage, $search, $effectiveGudang, $tujuan, $startDate, $endDate, $status, $kategori, $tipePemakaian, $allowedLiniIds);
        } else {
            $dataList = $this->pemakaianService->getBarangKeluarListPaginated($perPage, $search, $effectiveGudang, $tujuan, $startDate, $endDate, $kategori, $status, $tipePemakaian, $allowedLiniIds);
        }

        $ringkasan = $this->pemakaianService->getRingkasanPengeluaran($effectiveGudang, $tujuan, $startDate, $endDate, $status, $tipePemakaian, $allowedLiniIds);

        $hasActiveFilter = trim((string) ($search ?? '')) !== ''
            || !empty($gudangId)
            || !empty($tujuan)
            || !empty($tipePemakaian)
            || !empty($kategori)
            || !empty($status)
            || !empty($startDate)
            || !empty($endDate);

        // 4 Metrik Operasional Harian
        $today = now()->toDateString();
        $rawCountsQuery = DatPakaiHdr::where('deleted_st', false);
        if (is_array($effectiveGudang)) {
            $rawCountsQuery->whereIn('gudang_id', $effectiveGudang);
        } elseif ($effectiveGudang !== null) {
            $rawCountsQuery->where('gudang_id', $effectiveGudang);
        }
        $this->pemakaianService->applyAllowedLiniFilter($rawCountsQuery, $allowedLiniIds);

        $rawCounts = $rawCountsQuery->selectRaw("
            COUNT(*) as total_dokumen,
            COUNT(CASE WHEN pakai_tgl = ? THEN 1 END) as today_dokumen,
            COUNT(CASE WHEN status_st = 'DRAFT' THEN 1 END) as draft_dokumen,
            COUNT(CASE WHEN status_st = 'POSTED' THEN 1 END) as posted_dokumen
        ", [$today])->first();

        $kpiCounts = [
            'total'        => (int) ($rawCounts->total_dokumen ?? 0),
            'today'        => (int) ($rawCounts->today_dokumen ?? 0),
            'draft'        => (int) ($rawCounts->draft_dokumen ?? 0),
            'posted'       => (int) ($rawCounts->posted_dokumen ?? 0),
            'singkong_qty' => (float) ($ringkasan['singkong_qty'] ?? 0),
            'total_biaya'  => (float) ($ringkasan['grand_total_nilai'] ?? 0),
        ];

        // Ambil daftar tujuan murni dari Master Lini Produksi aktif sesuai penugasan lini user
        $tujuanOptions = MstLiniProduksi::where('deleted_st', false)
            ->where('active_st', true)
            ->when($allowedLiniIds !== null, fn ($q) => $q->whereIn('lini_id', $allowedLiniIds))
            ->orderBy('lini_id', 'asc')
            ->pluck('lini_nm')
            ->values()
            ->toArray();

        if ($isAjaxRefresh) {
            $html = view('gudang.pemakaian.partials.table-content', compact(
                'dataList',
                'viewType',
                'perPage',
                'hasActiveFilter'
            ))->render();

            return response()->json([
                'status'     => 'success',
                'html'       => $html,
                'total'      => $dataList->total(),
                'view_type'  => $viewType,
                'has_filter' => $hasActiveFilter,
                'ringkasan'  => $ringkasan,
                'kpis'       => $kpiCounts,
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'    => 'success',
                'message'   => 'Data barang keluar berhasil diambil.',
                'ringkasan' => $ringkasan,
                'kpis'      => $kpiCounts,
                'data'      => $dataList,
            ]);
        }

        return view('gudang.pemakaian.index', compact(
            'dataList', 'gudangList', 'search', 'gudangId', 'viewType',
            'tujuan', 'tipePemakaian', 'kategori', 'status', 'perPage', 'startDate', 'endDate',
            'ringkasan', 'tujuanOptions', 'kpiCounts', 'hasActiveFilter'
        ));
    }

    private function guardGudangAccess(?int $gudangId, bool $forceJson = false): ?JsonResponse
    {
        $user = Auth::user();
        if ($user && !$user->isSuperAdmin()) {
            if (!$gudangId || !$user->canAccessGudang((int) $gudangId)) {
                if ($forceJson || request()->wantsJson() || request()->expectsJson()) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Anda tidak memiliki akses ke gudang/entitas pada dokumen pemakaian ini.',
                    ], 403);
                }
                abort(403, 'Anda tidak memiliki akses ke gudang/entitas pada dokumen pemakaian ini.');
            }
        }
        return null;
    }

    /**
     * Validasi akses perusahaan & lini produksi secara dinamis pada dokumen pemakaian (SPK).
     */
    private function assertCanAccessPakai(?\App\Models\User $user, DatPakaiHdr $pakai): void
    {
        if (!$user || $user->isSuperAdmin()) {
            return;
        }

        if ($pakai->gudang_id && !$user->canAccessGudang((int) $pakai->gudang_id)) {
            abort(403, 'Anda tidak memiliki akses ke dokumen perusahaan/gudang ini.');
        }

        if (!$user->canAccessLini($pakai->lini_id ? (int) $pakai->lini_id : null, $pakai->tujuan_pemakaian)) {
            abort(403, 'Anda tidak memiliki akses ke dokumen lini produksi ini.');
        }
    }

    /**
     * Ambil master data bersama untuk form Create & Edit pemakaian bahan.
     */
    private function getPemakaianFormMasterData(): array
    {
        $user = Auth::user();
        $user = Auth::user();
        $allowedLiniIds = ($user && $user->hasRestrictedLiniAccess()) ? $user->getAllowedLiniIds() : null;
        $isNonSuperAdmin = $user && !$user->isSuperAdmin();
        $allowedGudangList = $isNonSuperAdmin ? $user->getAllowedGudangList() : collect();
        $allowedGudangIds = $isNonSuperAdmin ? $user->getAllowedGudangIds() : null;
        $allowedEntityCodes = $isNonSuperAdmin
            ? $allowedGudangList->map(fn ($g) => MstGudang::resolveEntityFilterCode($g))->unique()->values()->all()
            : [];
        $barangList = MstBarang::active()
            ->whereDoesntHave('jenisBarang', fn($q) => $q->where('jenis_barang_cd', 'FG'))
            ->with(['satuanDasar', 'jenisBarang'])
            ->orderBy('barang_nm')
            ->get()
            ->map(function ($b) {
                $cd = strtoupper($b->jenisBarang->jenis_barang_cd ?? '');
                $bCd = strtoupper($b->barang_cd ?? '');
                $nm = strtoupper($b->barang_nm ?? '');

                if ($cd === 'WIP' || str_starts_with($bCd, 'WIP')) {
                    $b->kategori_kelompok = 'WIP';
                    $b->kategori_label = 'Keripik Curah (WIP)';
                } elseif ($cd === 'BB' || $cd === 'RAW' || str_contains($nm, 'SINGKONG') || str_contains($nm, 'UBI') || str_contains($nm, 'OPAK') || str_contains($nm, 'PUYUR')) {
                    $b->kategori_kelompok = 'BAHAN_BAKU';
                    $b->kategori_label = 'Bahan Baku';
                } elseif (str_contains($nm, 'KARTON') || str_contains($nm, 'PLASTIK') || str_contains($nm, 'ROLL') || str_contains($nm, 'LAKBAN') || str_contains($nm, 'RAFIA') || str_contains($nm, 'SARUNG TANGAN') || $cd === 'PACK') {
                    $b->kategori_kelompok = 'KEMASAN';
                    $b->kategori_label = 'Kemasan & Packaging';
                } else {
                    $b->kategori_kelompok = 'BAHAN_PENOLONG';
                    $b->kategori_label = 'Bahan Penolong & Bumbu';
                }

                return $b;
            });

        $liniList = MstLiniProduksi::where('deleted_st', false)
            ->where('active_st', true)
            ->when($allowedLiniIds !== null, fn ($q) => $q->whereIn('lini_id', $allowedLiniIds))
            ->orderBy('kategori_lini', 'desc')
            ->orderBy('lini_nm', 'asc')
            ->get();

        $allGudangsQuery = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm');
        $allGudangs = $allGudangsQuery->get();
        if ($isNonSuperAdmin) {
            if (empty($allowedGudangIds)) {
                $allGudangs = collect();
            } else {
                $allGudangs = $allGudangs->filter(function ($g) use ($allowedGudangIds, $allowedEntityCodes) {
                    return in_array((int) $g->gudang_id, $allowedGudangIds, true)
                        || in_array(MstGudang::resolveEntityFilterCode($g), $allowedEntityCodes, true);
                })->values();
            }
        }

        $bomList = $this->bomService->getAllActive();

        $produksiQuery = \App\Models\Produksi\DatProduksiHdr::where('deleted_st', false);
        if ($isNonSuperAdmin) {
            if (empty($allowedGudangIds)) {
                $produksiQuery->whereRaw('1 = 0');
            } else {
                $produksiQuery->where(function ($q) use ($allowedGudangIds, $allowedEntityCodes) {
                    $q->whereIn('gudang_id', $allowedGudangIds);
                    if (!empty($allowedEntityCodes)) {
                        $q->orWhere(function ($sq) use ($allowedEntityCodes) {
                            $sq->whereNull('gudang_id')
                               ->whereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(lokasi_pabrik, '')))"), $allowedEntityCodes);
                        });
                    }
                });
            }
        }
        $produksiList = $produksiQuery
            ->orderBy('produksi_tgl', 'desc')
            ->orderBy('produksi_id', 'desc')
            ->limit(40)
            ->get();

        $fgBarangList = MstBarang::where('deleted_st', false)
            ->where('active_st', true)
            ->whereHas('jenisBarang', fn($q) => $q->where('jenis_barang_cd', 'FG'))
            ->orderBy('barang_nm')
            ->get(['barang_id', 'barang_cd', 'barang_nm']);

        return compact(
            'barangList',
            'liniList',
            'allGudangs',
            'bomList',
            'produksiList',
            'fgBarangList'
        );
    }

    /**
     * Form pencatatan pengeluaran / pemakaian barang ke produksi / packing.
     */
    public function create(Request $request): View
    {
        $user = Auth::user();
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $userGudangId = ($gudangList->count() === 1 && !$user?->isSuperAdmin()) ? $gudangList->first()->gudang_id : null;

        $master = $this->getPemakaianFormMasterData();
        $targetDate = $request->query('date', date('Y-m-d'));
        $autoNo = $this->codeGenerator->generatePakaiNo($targetDate);

        $isEdit = false;
        $pakai = null;
        $existingItems = [];

        return view('gudang.pemakaian.create', array_merge($master, compact(
            'isEdit',
            'pakai',
            'existingItems',
            'gudangList',
            'userGudangId',
            'autoNo'
        )));
    }

    /**
     * Simpan transaksi pengeluaran barang.
     */
    public function store(StorePemakaianRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        if ($denied = $this->guardGudangAccess((int) ($validated['gudang_id'] ?? 0), $request->wantsJson())) {
            return $denied;
        }

        try {
            $user = Auth::user();
            if ($user && !$user->isSuperAdmin() && !$user->canAccessLini(!empty($validated['lini_id']) ? (int) $validated['lini_id'] : null, $validated['tujuan_pemakaian'] ?? null)) {
                abort(403, 'Anda tidak memiliki akses untuk membuat SPK pada lini produksi yang dipilih.');
            }

            $header = $this->pemakaianService->store($validated);

            $msg = "Dokumen pengeluaran {$header->pakai_no} berhasil disimpan. Stok fisik gudang telah langsung dipotong secara real-time.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                    'data'    => $header,
                ], 201);
            }

            return redirect()->route('gudang.pemakaian.show', $header->pakai_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Form edit transaksi pengeluaran barang (Khusus DRAFT).
     */
    public function edit(int $id): View|RedirectResponse
    {
        $pakai = $this->pemakaianService->getById($id);
        $this->guardGudangAccess((int) $pakai->gudang_id);
        $this->assertCanAccessPakai(Auth::user(), $pakai);
        $pakai->loadMissing(['details.barang.satuanDasar', 'gudang', 'lini']);

        if ($pakai->status_st === 'POSTED') {
            return redirect()->route('gudang.pemakaian.show', $id)
                ->with('error', "Dokumen {$pakai->pakai_no} sudah diposting dan stok telah dipotong. Dokumen tidak dapat diubah.");
        }

        $user = Auth::user();
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $userGudangId = $pakai->gudang_id;

        $master = $this->getPemakaianFormMasterData();
        $isEdit = true;
        $autoNo = $pakai->pakai_no;

        $existingItems = $pakai->details->map(function ($dtl) {
            return [
                'pakaidtl_id'  => (int) $dtl->pakaidtl_id,
                'barang_id'    => (int) $dtl->barang_id,
                'batch_no'     => (string) $dtl->batch_no,
                'qty_keluar'   => (float) $dtl->qty_keluar,
                'satuan'       => $dtl->barang?->satuanDasar?->satuan_nm ?? ($dtl->barang?->satuanDasar?->satuan_cd ?? 'Kg'),
                'grade'        => (string) ($dtl->grade_cd ?? ''),
                'grade_cd'     => (string) ($dtl->grade_cd ?? ''),
                'harga_satuan' => (float) ($dtl->harga_satuan ?? 0),
                'stok_id'      => $dtl->stok_id ?? null,
            ];
        })->values()->all();

        return view('gudang.pemakaian.create', array_merge($master, compact(
            'isEdit',
            'pakai',
            'existingItems',
            'gudangList',
            'userGudangId',
            'autoNo'
        )));
    }

    /**
     * Update transaksi pengeluaran barang (Khusus DRAFT).
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $existingPakai = DatPakaiHdr::where('deleted_st', false)->findOrFail($id);
        if ($denied = $this->guardGudangAccess((int) $existingPakai->gudang_id, $request->wantsJson())) {
            return $denied;
        }

        $validated = $request->validate([
            'pakai_no'         => ['nullable', 'string', 'max:100', \Illuminate\Validation\Rule::unique('dat_pakai_hdr', 'pakai_no')->ignore($id, 'pakai_id')],
            'pakai_tgl'        => ['required', 'date'],
            'shift_cd'         => ['nullable', 'string', 'in:A,B,a,b'],
            'gudang_id'        => ['required', 'exists:mst_gudang,gudang_id'],
            'gudang_tujuan_id' => ['required', 'exists:mst_gudang,gudang_id'],
            'lokasi_pabrik'    => ['nullable', 'string', 'max:20'],
            'produksi_id'      => ['nullable', 'exists:dat_produksi_hdr,produksi_id'],
            'target_barang_jadi_id' => [
                \Illuminate\Validation\Rule::requiredIf(fn () => MstLiniProduksi::isPackagingTujuanName((string) $request->input('tujuan_pemakaian', ''))),
                'nullable',
                'exists:mst_barang,barang_id',
            ],
            'tujuan_pemakaian'       => ['required', 'string', 'max:150'],
            'catatan_txt'            => ['nullable', 'string', 'max:1000'],
            'fifo_override_reason'   => ['nullable', 'string', 'max:500'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.barang_id'      => ['required', 'exists:mst_barang,barang_id'],
            'items.*.batch_no'       => ['required', 'string', 'max:100'],
            'items.*.grade_cd'       => ['nullable', 'string', 'max:20'],
            'items.*.stok_id'        => ['nullable', 'integer'],
            'items.*.qty_keluar'     => ['required', 'numeric', 'min:0.0001'],
            'items.*.harga_satuan'   => ['nullable', 'numeric', 'min:0'],
            'items.*.keterangan_txt' => ['nullable', 'string', 'max:255'],
        ]);

        if ($deniedTarget = $this->guardGudangAccess((int) ($validated['gudang_id'] ?? 0), $request->wantsJson())) {
            return $deniedTarget;
        }

        try {
            $user = Auth::user();
            $existingPakai = $this->pemakaianService->getById($id);
            $this->assertCanAccessPakai($user, $existingPakai);
            if ($user && !$user->isSuperAdmin()) {
                if (!$user->canAccessGudang((int) $validated['gudang_id'])) {
                    abort(403, 'Anda tidak memiliki akses ke perusahaan/gudang yang dipilih.');
                }
                if (!$user->canAccessLini(!empty($validated['lini_id']) ? (int) $validated['lini_id'] : null, $validated['tujuan_pemakaian'] ?? null)) {
                    abort(403, 'Anda tidak memiliki akses ke lini produksi yang dipilih.');
                }
            }
            $header = $this->pemakaianService->update($id, $validated, $user);

            if (!empty($header->no_changes)) {
                $msg = "Tidak ada perubahan data pada dokumen {$header->pakai_no}.";

                if ($request->wantsJson()) {
                    return response()->json([
                        'status'     => 'info',
                        'no_changes' => true,
                        'message'    => $msg,
                        'data'       => $header,
                    ]);
                }

                return redirect()->route('gudang.pemakaian.show', $header->pakai_id)
                    ->with('info', $msg);
            }

            $msg = "Dokumen pengeluaran {$header->pakai_no} berhasil diperbarui.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                    'data'    => $header,
                ]);
            }

            return redirect()->route('gudang.pemakaian.show', $header->pakai_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Posting Dokumen Pemakaian Bahan.
     * Memperbarui status dokumen menjadi POSTED.
     */
    public function postPemakaian(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $pakaiCheck = DatPakaiHdr::where('deleted_st', false)->findOrFail($id);
        if ($denied = $this->guardGudangAccess((int) $pakaiCheck->gudang_id, $request->wantsJson())) {
            return $denied;
        }

        try {
            $user = Auth::user();
            $this->assertCanAccessPakai($user, $this->pemakaianService->getById($id));
            $header = $this->pemakaianService->postPemakaian($id, $user);

            $msg = "Dokumen pemakaian {$header->pakai_no} BERHASIL DIPOSTING! Status dokumen telah diperbarui.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                    'data'    => $header,
                ]);
            }

            return redirect()->route('gudang.pemakaian.show', $id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Hapus dokumen pemakaian (hanya yang berstatus DRAFT).
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $pakaiCheck = DatPakaiHdr::where('deleted_st', false)->findOrFail($id);
        if ($denied = $this->guardGudangAccess((int) $pakaiCheck->gudang_id, $request->wantsJson())) {
            return $denied;
        }

        try {
            $user = Auth::user();
            $this->assertCanAccessPakai($user, $this->pemakaianService->getById($id));
            $this->pemakaianService->delete($id, $user);

            $msg = "Dokumen pengeluaran DRAFT berhasil dibatalkan dan stok fisik barang telah dikembalikan ke gudang (reversal).";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                ]);
            }

            return redirect()->route('gudang.pemakaian.index')
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Tampilan detail dokumen pengeluaran barang.
     */
    public function show(int $id, ?Request $request = null): View|JsonResponse
    {
        $pakai = $this->pemakaianService->getById($id);
        if ($denied = $this->guardGudangAccess((int) $pakai->gudang_id, request()->wantsJson() || request()->ajax())) {
            return $denied;
        }
        $this->assertCanAccessPakai(Auth::user(), $pakai);

        if (request()->wantsJson() || request()->ajax()) {
            $pakai->loadMissing([
                'gudang',
                'gudangTujuan',
                'details.barang.satuanDasar',
                'details.barang.jenisBarang',
                'creator',
                'updater',
                'poster',
                'produksi.details.barang',
                'produksiTerkait.details.barang',
                'packaging.barangJadi',
                'targetBarangJadi',
                'revisiLogs.user',
            ]);

            $linkedProduksi = $pakai->produksi ?? $pakai->produksiTerkait;
            $targetFgLabel = $pakai->targetBarangJadi
                ? trim($pakai->targetBarangJadi->barang_nm . ($pakai->targetBarangJadi->barang_cd ? ' (' . $pakai->targetBarangJadi->barang_cd . ')' : ''))
                : null;

            $produksiDocs = collect([$pakai->produksi, $pakai->produksiTerkait])
                ->filter()
                ->unique('produksi_id')
                ->values();

            $produksiOutputs = $produksiDocs->map(function ($prod) {
                $details = ($prod->details ?? collect())->map(function ($dtl) {
                    return [
                        'barang_nm'         => $dtl->barang?->barang_nm ?? '-',
                        'barang_cd'         => $dtl->barang?->barang_cd ?? '-',
                        'kategori_output'   => $dtl->kategori_output ?? '-',
                        'batch_no'          => $dtl->batch_no ?? '-',
                        'grade_cd'          => $dtl->grade_cd ?? '-',
                        'qty_kg'            => (float) ($dtl->qty_kg ?? 0),
                        'qty_hasil'         => (float) ($dtl->qty_hasil ?? 0),
                        'satuan_cd'         => $dtl->satuan_cd ?? 'Kg',
                        'verif_status'      => $dtl->verif_status ?? 'PENDING',
                        'qty_terima_gudang' => $dtl->qty_terima_gudang !== null ? (float) $dtl->qty_terima_gudang : null,
                        'selisih_qty'       => $dtl->selisih_qty !== null ? (float) $dtl->selisih_qty : null,
                    ];
                })->values()->all();

                return [
                    'produksi_id'     => $prod->produksi_id,
                    'produksi_no'     => $prod->produksi_no,
                    'produksi_url'    => route('produksi.show', $prod->produksi_id),
                    'status_cd'       => $prod->status_cd ?? '-',
                    'total_wip_qty'   => (float) ($prod->total_wip_qty ?? 0),
                    'rendemen_persen' => (float) ($prod->rendemen_persen ?? 0),
                    'batch_wip_no'    => $prod->batch_wip_no ?? '-',
                    'details'         => $details,
                ];
            })->values()->all();

            $packagingOutput = null;
            if ($pakai->packaging) {
                $pack = $pakai->packaging;
                $packagingOutput = [
                    'pack_id'           => $pack->pack_id,
                    'pack_no'           => $pack->pack_no,
                    'pack_url'          => route('produksi.packaging.show', $pack->pack_id),
                    'status_cd'         => $pack->status_cd ?? '-',
                    'barang_nm'         => $pack->barangJadi?->barang_nm ?? ($pakai->targetBarangJadi?->barang_nm ?? '-'),
                    'barang_cd'         => $pack->barangJadi?->barang_cd ?? ($pakai->targetBarangJadi?->barang_cd ?? '-'),
                    'target_karton_qty' => (float) ($pack->target_karton_qty ?? 0),
                    'hasil_karton_qty'  => (float) ($pack->hasil_karton_qty ?? 0),
                    'hasil_pack_qty'    => (float) ($pack->hasil_pack_qty ?? 0),
                    'hasil_pcs_qty'     => (float) ($pack->hasil_pcs_qty ?? 0),
                    'satuan_hasil'      => $pack->satuan_hasil ?? 'Karton',
                    'batch_no'          => $pack->batch_no ?? '-',
                    'verif_status'      => $pack->verif_status ?? 'PENDING',
                    'qty_terima_gudang' => $pack->qty_terima_gudang !== null ? (float) $pack->qty_terima_gudang : null,
                    'selisih_karton'    => $pack->selisih_karton !== null ? (float) $pack->selisih_karton : null,
                ];
            }

            $totalOutputCount = collect($produksiOutputs)->sum(fn($p) => max(1, count($p['details']))) + ($packagingOutput ? 1 : 0);

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'pakai_id'             => $pakai->pakai_id,
                    'pakai_no'             => $pakai->pakai_no,
                    'pakai_tgl'            => $pakai->pakai_tgl,
                    'shift_cd'             => $pakai->shift_cd,
                    'gudang_id'            => $pakai->gudang_id,
                    'tujuan_pemakaian'     => $pakai->tujuan_pemakaian,
                    'catatan_txt'          => $pakai->catatan_txt,
                    'catatan_clean'        => $pakai->catatan_clean,
                    'fifo_override_reason' => $pakai->fifo_override_reason,
                    'status_st'            => $pakai->status_st,
                    'is_selesai_produksi'  => $pakai->isSelesaiProduksi(),
                    'status_label'         => $pakai->status_label,
                    'created_dt'           => $pakai->created_dt ?? $pakai->created_at,
                    'created_by'           => $pakai->creator_name,
                    'creator_name'         => $pakai->creator_name,
                    'updated_dt'           => $pakai->updated_dt ?? $pakai->updated_at,
                    'updater_name'         => $pakai->updater_name,
                    'posted_at'            => $pakai->posted_at,
                    'poster_name'          => $pakai->poster_name,
                    'version_no'           => (int) ($pakai->version_no ?? 1),
                    'revisi_count'         => $pakai->revisiLogs->count(),
                    'revisi_logs'          => $pakai->revisiLogs->map(function ($log) {
                        $tgl = $log->revisi_tgl ?? $log->created_at;
                        $userName = $log->verifikator_nama
                            ?: ($log->user?->name ?? $log->pembuat_nama ?? 'Sistem');

                        return [
                            'revisi_id'          => $log->revisi_id,
                            'revisi_no'          => $log->revisi_no ?? '-',
                            'revisi_tgl'         => $tgl ? $tgl->format('d/m/Y H:i') . ' WIB' : '-',
                            'user_nama'          => $userName,
                            'pembuat_nama'       => $log->pembuat_nama ?? '-',
                            'verifikator_nama'   => $log->verifikator_nama ?? $userName,
                            'kategori_kesalahan' => $log->kategori_kesalahan ?? 'REVISI',
                            'catatan_koreksi'    => $log->catatan_koreksi ?? '',
                            'perubahan_json'     => is_array($log->perubahan_json) ? $log->perubahan_json : [],
                        ];
                    })->values(),
                    'produksi_no'          => $linkedProduksi?->produksi_no,
                    'produksi_url'         => $linkedProduksi ? route('produksi.show', $linkedProduksi->produksi_id) : null,
                    'packaging_no'         => $pakai->packaging?->pack_no,
                    'packaging_url'        => $pakai->packaging ? route('produksi.packaging.show', $pakai->packaging->pack_id) : null,
                    'target_fg_label'      => $targetFgLabel,
                    'output_audit'         => [
                        'produksi_outputs'   => $produksiOutputs,
                        'packaging_output'   => $packagingOutput,
                        'total_output_count' => $totalOutputCount,
                    ],
                    'gudang'               => [
                        'gudang_id' => $pakai->gudang?->gudang_id,
                        'gudang_nm' => $pakai->gudang?->gudang_nm ?? '-',
                        'gudang_cd' => $pakai->gudang?->gudang_cd ?? 'GUDANG',
                        'lokasi'    => $pakai->gudang?->lokasi ?? '-',
                    ],
                    'gudang_tujuan'        => $pakai->gudangTujuan ? [
                        'gudang_id' => $pakai->gudangTujuan->gudang_id,
                        'gudang_nm' => $pakai->gudangTujuan->gudang_nm,
                        'gudang_cd' => $pakai->gudangTujuan->gudang_cd,
                    ] : null,
                    'details'              => $pakai->details->map(function ($d) use ($pakai) {
                        return [
                            'pakaidtl_id'    => $d->pakaidtl_id,
                            'barang_id'      => $d->barang_id,
                            'batch_no'       => $d->batch_no,
                            'grade_cd'       => $d->grade_cd,
                            'qty_keluar'     => (float) $d->qty_keluar,
                            'keterangan_txt' => $d->keterangan_txt,
                            'ledger_url'     => route('gudang.stok.ledger', [
                                'barang_id' => $d->barang_id,
                                'gudang_id' => $pakai->gudang_id,
                                'search'    => $d->batch_no,
                            ]),
                            'barang'         => [
                                'barang_id'    => $d->barang?->barang_id,
                                'barang_nm'    => $d->barang?->barang_nm ?? '-',
                                'barang_cd'    => $d->barang?->barang_cd ?? '-',
                                'satuan_dasar' => [
                                    'satuan_nm' => $d->barang?->satuanDasar?->satuan_nm ?? '-',
                                    'satuan_cd' => $d->barang?->satuanDasar?->satuan_cd ?? '-',
                                ],
                                'jenis_barang' => [
                                    'jenis_barang_nm' => $d->barang?->jenisBarang?->jenis_barang_nm ?? ($d->barang?->jenisBarang?->jenis_barang_cd ?? 'Bahan'),
                                    'jenis_barang_cd' => $d->barang?->jenisBarang?->jenis_barang_cd ?? 'BB',
                                ],
                            ],
                        ];
                    })->values(),
                ],
            ]);
        }

        return view('gudang.pemakaian.show', compact('pakai'));
    }

    /**
     * Endpoint AJAX untuk mengambil daftar batch aktif (sisa > 0) diurutkan FIFO (paling lama dibeli).
     * Batch yang sudah habis (sisa_qty = 0) dieliminasi total dari dropdown.
     * Dilengkapi deteksi komitmen dokumen DRAFT lain agar tidak terjadi tabrakan / double-claim batch sebelum diposting.
     */
    public function getBatches(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');
        $barangId = (int) $request->input('barang_id');
        $excludePakaiId = (int) $request->input('exclude_pakai_id', 0);

        $user = Auth::user();
        if ($user && !$user->canAccessGudang($gudangId)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses ke gudang ini.',
                'batches' => [],
            ], 403);
        }

        $barang = \App\Models\MasterData\MstBarang::with('jenisBarang')->find($barangId);

        // Pada mode Edit DRAFT, stok fisik sudah dipotong saat dokumen disimpan sehingga qty_keluar milik dokumen ini
        // perlu ditambahkan kembali ke sisa batch agar user bisa menyesuaikan qty tanpa terblokir oleh dokumen sendiri.
        $ownBatchQtyByKey = [];
        $ownBatchQtyByNo = [];
        $ownBatchNos = [];
        if ($excludePakaiId > 0) {
            $excludeHdr = DatPakaiHdr::with('details')
                ->where('pakai_id', $excludePakaiId)
                ->where('deleted_st', false)
                ->first();

            if ($excludeHdr && (int) $excludeHdr->gudang_id === $gudangId && $excludeHdr->status_st !== 'POSTED') {
                foreach ($excludeHdr->details->where('barang_id', $barangId) as $dtl) {
                    $bNo = trim((string) $dtl->batch_no);
                    if ($bNo === '') {
                        continue;
                    }
                    $rawG = strtoupper(trim((string) ($dtl->grade_cd ?? '')));
                    if ($rawG === '') {
                        $rawG = $barang?->getDefaultGrade() ?? 'NON-GRADE';
                    } elseif (in_array($rawG, ['NON_GRADE', 'NON GRADE'], true)) {
                        $rawG = 'NON-GRADE';
                    }
                    $key = $bNo . '||' . $rawG;
                    $qty = (float) $dtl->qty_keluar;
                    $ownBatchQtyByKey[$key] = ($ownBatchQtyByKey[$key] ?? 0.0) + $qty;
                    $ownBatchQtyByNo[$bNo] = ($ownBatchQtyByNo[$bNo] ?? 0.0) + $qty;
                    $ownBatchNos[$bNo] = $bNo;
                }
            }
        }

        $batches = DatStokBatch::where('gudang_id', $gudangId)
            ->where('barang_id', $barangId)
            ->where(function ($q) use ($ownBatchNos) {
                $q->where('sisa_qty', '>', 0);
                if (!empty($ownBatchNos)) {
                    $q->orWhereIn('batch_no', array_values($ownBatchNos));
                }
            })
            ->where('deleted_st', false)
            ->whereRaw("UPPER(COALESCE(status_batch, 'RELEASED')) = 'RELEASED'")
            ->where(function ($q) {
                $q->whereNull('expired_tgl')
                  ->orWhereDate('expired_tgl', '>=', now()->toDateString());
            })
            ->when($request->filled('grade_cd'), function ($q) use ($request) {
                $q->where('grade_cd', strtoupper(trim($request->input('grade_cd'))));
            })
            ->orderByRaw('expired_tgl ASC NULLS LAST')
            ->orderBy('created_at', 'asc')
            ->orderBy('stok_id', 'asc')
            ->get(['stok_id', 'batch_no', 'grade_cd', 'sisa_qty', 'harga_satuan', 'expired_tgl', 'created_at']);

        $firstAvailableFound = false;
        $formattedBatches = $batches->values()->map(function ($b) use (&$firstAvailableFound, $barang, $ownBatchQtyByKey, $ownBatchQtyByNo) {
            $rawGrade = $b->grade_cd ?: ($barang?->getDefaultGrade() ?? 'NON-GRADE');
            $badge = \App\Models\MasterData\MstBarang::resolveGradeBadge($rawGrade);
            $gradeCd = $badge['code'];
            $bNo = trim((string) $b->batch_no);
            $ownKey = $bNo . '||' . strtoupper(trim((string) $rawGrade));
            $ownQty = (float) ($ownBatchQtyByKey[$ownKey] ?? $ownBatchQtyByNo[$bNo] ?? 0.0);
            $sisaFisik = (float) $b->sisa_qty + $ownQty;
            if ($sisaFisik <= 0.0001) {
                return null;
            }
            // Dokumen pemakaian DRAFT kini langsung memotong stok fisik real-time
            $draftQty = 0.0;
            $draftDocNos = [];
            $sisaBebas = $sisaFisik;
            $isFullyBooked = $sisaBebas <= 0.0001;

            $isFifoTop = false;
            if (!$isFullyBooked && !$firstAvailableFound) {
                $isFifoTop = true;
                $firstAvailableFound = true;
            }

            return [
                'stok_id'        => $b->stok_id,
                'batch_no'       => $b->batch_no,
                'grade_cd'       => $gradeCd,
                'grade_label'    => $badge['label'],
                'grade_tone'     => $badge['tone'],
                'sisa_qty'       => $sisaFisik,
                'draft_qty'      => $draftQty,
                'draft_doc_nos'  => $draftDocNos,
                'sisa_bebas'     => $sisaBebas,
                'is_committed'   => $draftQty > 0,
                'is_fully_booked'=> $isFullyBooked,
                'harga_satuan'   => (float) $b->harga_satuan,
                'expired_tgl'    => $b->expired_tgl ? \Carbon\Carbon::parse($b->expired_tgl)->format('d/m/Y') : null,
                'tgl_terima'     => $b->created_at ? $b->created_at->format('d/m/Y') : '-',
                'is_fifo_top'    => $isFifoTop,
            ];
        })->filter()->values();

        $availableGrades = $formattedBatches
            ->unique('grade_cd')
            ->values()
            ->map(fn($b) => [
                'code'  => $b['grade_cd'],
                'label' => $b['grade_label'],
                'tone'  => $b['grade_tone'],
            ])
            ->all();

        return response()->json([
            'status'           => 'success',
            'batches'          => $formattedBatches,
            'available_grades' => $availableGrades,
        ]);
    }

    /**
     * Endpoint AJAX untuk kalkulasi dan alokasi kebutuhan bahan baku resep produksi (BOM)
     * secara otomatis ke Batch Stok Fisik Gudang berdasarkan prinsip FIFO / FEFO.
     */
    public function alokasiResepFifo(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');
        $bomId = (int) $request->input('bom_id');
        $targetQty = (float) $request->input('target_qty', 100);
        $gradeFilter = $request->input('grade_filter');

        if (!$gudangId || !$bomId || $targetQty <= 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Parameter gudang_id, bom_id, dan target_qty (> 0) wajib diisi.',
            ], 422);
        }

        $user = Auth::user();
        if ($user && !$user->canAccessGudang($gudangId)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses ke gudang ini.',
            ], 403);
        }

        $excludePakaiId = (int) $request->input('exclude_pakai_id', 0);

        try {
            $alokasi = $this->bomService->alokasiBahanResepFifo($gudangId, $bomId, $targetQty, $gradeFilter, $excludePakaiId);

            return response()->json([
                'status'  => 'success',
                'message' => "Kebutuhan resep {$alokasi['bom_nm']} berhasil dihitung & dialokasikan ke batch FIFO.",
                'data'    => $alokasi,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Export Rekapitulasi Barang Keluar (Pemakaian) ke format PDF (A4 Landscape).
     */
    public function exportRekapPdf(Request $request): Response
    {
        $search    = $request->input('search');
        $tujuan    = $request->input('tujuan');
        $kategori  = $request->input('kategori');
        $status    = $request->input('status');
        $startDate = $request->input('start_date') ?? $request->input('date_from');
        $endDate   = $request->input('end_date') ?? $request->input('date_to');
        $gudangId  = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        $user = Auth::user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $allowedLiniIds = ($user && $user->hasRestrictedLiniAccess()) ? $user->getAllowedLiniIds() : null;

        if ($gudangId !== null) {
            $effectiveGudang = ($user && !$user->canAccessGudang($gudangId)) ? $allowedGudangIds : $gudangId;
        } else {
            $effectiveGudang = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;
        }

        $items = $this->pemakaianService->getBarangKeluarExportItems(
            $search,
            $effectiveGudang,
            $tujuan,
            $startDate,
            $endDate,
            $kategori,
            $status,
            $allowedLiniIds
        );

        $gudangNm = $gudangId ? MstGudang::find($gudangId)?->gudang_nm : null;

        $logoPath = public_path('images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('gudang.pemakaian.pdf_rekap', [
            'items'      => $items,
            'gudangNm'   => $gudangNm,
            'search'     => $search,
            'tujuan'     => $tujuan,
            'logoBase64' => $logoBase64,
            'printedAt'  => now()->translatedFormat('d F Y H:i'),
            'printedBy'  => Auth::user()?->karyawan?->karyawan_nm ?? (Auth::user()?->nama_lengkap ?? 'Staff Gudang'),
        ]);

        $pdf->setPaper('a4', 'landscape');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $fileName = 'Rekap_Barang_Keluar_' . date('Ymd_His') . '.pdf';
        return $pdf->stream($fileName);
    }

    /**
     * Export Dokumen Bukti Pengeluaran Barang (BPPB) Tunggal ke format PDF resmi.
     */
    public function exportPdf(int $id): Response
    {
        $pakai = $this->pemakaianService->getById($id);
        $this->guardGudangAccess((int) $pakai->gudang_id);
        $this->assertCanAccessPakai(Auth::user(), $pakai);

        $logoPath = public_path('images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('gudang.pemakaian.pdf_dokumen', [
            'pakai'      => $pakai,
            'logoBase64' => $logoBase64,
            'printedAt'  => now()->translatedFormat('d F Y H:i'),
            'printedBy'  => auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->nama_lengkap ?? 'Petugas Gudang'),
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $fileName = 'BPPB_' . str_replace(['/', '\\', ' '], '_', $pakai->pakai_no) . '.pdf';
        return $pdf->stream($fileName);
    }

    /**
     * Export Rekapitulasi Barang Keluar (Pemakaian) ke format Excel (.xlsx).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $search    = $request->input('search');
        $tujuan    = $request->input('tujuan');
        $kategori  = $request->input('kategori');
        $status    = $request->input('status');
        $startDate = $request->input('start_date') ?? $request->input('date_from');
        $endDate   = $request->input('end_date') ?? $request->input('date_to');
        $gudangId  = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        $user = Auth::user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $allowedLiniIds = ($user && $user->hasRestrictedLiniAccess()) ? $user->getAllowedLiniIds() : null;

        if ($gudangId !== null) {
            $effectiveGudang = ($user && !$user->canAccessGudang($gudangId)) ? $allowedGudangIds : $gudangId;
        } else {
            $effectiveGudang = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;
        }

        $items = $this->pemakaianService->getBarangKeluarExportItems(
            $search,
            $effectiveGudang,
            $tujuan,
            $startDate,
            $endDate,
            $kategori,
            $status,
            $allowedLiniIds
        );

        $gudangNm  = $gudangId ? MstGudang::find($gudangId)?->gudang_nm : null;
        $printedBy = Auth::user()?->karyawan?->karyawan_nm ?? (Auth::user()?->nama_lengkap ?? 'Staff Gudang');
        $printedAt = now()->translatedFormat('d F Y H:i');

        $export = new PemakaianExport($items, $gudangNm, $search, $tujuan, $printedBy, $printedAt);
        return $export->download('Rekap_Barang_Keluar_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Download template Excel kosong untuk Import Pemakaian Bahan.
     */
    public function downloadTemplate(): StreamedResponse
    {
        return (new PemakaianTemplate())->download();
    }

    /**
     * Proses upload file Excel dan import data Pemakaian Bahan.
     */
    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'import_file' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'max:5120',
            ],
        ], [
            'import_file.required' => 'File Excel wajib dipilih.',
            'import_file.mimes'    => 'Format file harus .xlsx atau .xls.',
            'import_file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $importer = app(PemakaianImport::class);
            $importer->import($request->file('import_file'));

            $msg = "Import selesai: {$importer->successCount} dokumen berhasil, {$importer->errorCount} dokumen gagal.";

            if ($importer->errorCount > 0) {
                $errors = collect($importer->results)
                    ->where('status', 'error')
                    ->pluck('message')
                    ->implode(' | ');
                return redirect()->route('gudang.pemakaian.index')
                    ->with('warning', $msg . ' Kesalahan: ' . $errors);
            }

            return redirect()->route('gudang.pemakaian.index')
                ->with('success', $msg);

        } catch (\Exception $e) {
            return redirect()->route('gudang.pemakaian.index')
                ->with('error', 'Import gagal: ' . $e->getMessage());
        }
    }

    /**
     * AJAX Soft-Warning Check: mendeteksi apakah sudah ada dokumen BPPB aktif
     * pada tanggal, shift, pabrik, tujuan, dan (jika Packaging) produk FG yang sama.
     * Tidak memblokir transaksi agar pengeluaran bahan susulan tetap diperbolehkan.
     */
    public function checkDuplicate(Request $request): JsonResponse
    {
        $pakaiTgl = trim((string) $request->input('pakai_tgl', ''));
        if ($pakaiTgl === '') {
            return response()->json(['exists' => false, 'count' => 0, 'matches' => []]);
        }

        $shiftCd = strtoupper(trim((string) $request->input('shift_cd', '')));
        $lokasiPabrik = strtoupper(trim((string) $request->input('lokasi_pabrik', '')));
        $tujuanPemakaian = trim((string) $request->input('tujuan_pemakaian', ''));
        $targetBarangJadiId = (int) $request->input('target_barang_jadi_id', 0);
        $gudangTujuanId = (int) $request->input('gudang_tujuan_id', 0);
        $excludeId = (int) $request->input('exclude_id', 0);

        if ($lokasiPabrik === '' && $gudangTujuanId > 0) {
            $gudangTujuan = MstGudang::find($gudangTujuanId);
            if ($gudangTujuan) {
                $lokasiPabrik = strtoupper(trim((string) ($gudangTujuan->lokasi_pabrik ?? '')));
            }
        }

        $query = DatPakaiHdr::query()
            ->with([
                'creator:id,name',
                'targetBarangJadi:barang_id,barang_nm,barang_cd',
                'details.barang.satuanDasar',
            ])
            ->where('deleted_st', false)
            ->whereDate('pakai_tgl', $pakaiTgl);

        $user = Auth::user();
        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                return response()->json(['exists' => false, 'count' => 0, 'matches' => []]);
            }
            $query->whereIn('gudang_id', $allowedGudangIds);
        }

        if ($shiftCd !== '') {
            $query->whereRaw("UPPER(TRIM(COALESCE(shift_cd, ''))) = ?", [$shiftCd]);
        }

        if ($lokasiPabrik !== '') {
            $query->whereRaw("UPPER(TRIM(COALESCE(lokasi_pabrik, ''))) = ?", [$lokasiPabrik]);
        }

        if ($tujuanPemakaian !== '') {
            $query->whereRaw("UPPER(TRIM(COALESCE(tujuan_pemakaian, ''))) = ?", [strtoupper($tujuanPemakaian)]);
        }

        if ($targetBarangJadiId > 0) {
            $query->where('target_barang_jadi_id', $targetBarangJadiId);
        }

        if ($excludeId > 0) {
            $query->where('pakai_id', '!=', $excludeId);
        }

        $matches = $query->orderByDesc('pakai_id')->limit(5)->get();

        return response()->json([
            'exists'  => $matches->isNotEmpty(),
            'count'   => $matches->count(),
            'matches' => $matches->map(function (DatPakaiHdr $hdr) {
                $targetFgLabel = $hdr->targetBarangJadi?->barang_nm;

                return [
                    'pakai_id'              => $hdr->pakai_id,
                    'pakai_no'              => $hdr->pakai_no,
                    'pakai_tgl'             => $hdr->pakai_tgl ? $hdr->pakai_tgl->format('d/m/Y') : '-',
                    'shift_cd'              => $hdr->shift_cd ?: '-',
                    'lokasi_pabrik'         => $hdr->lokasi_pabrik ?: '-',
                    'tujuan_pemakaian'      => $hdr->tujuan_pemakaian ?: '-',
                    'target_barang_jadi_id' => $hdr->target_barang_jadi_id,
                    'target_barang_nm'      => $targetFgLabel,
                    'target_fg_label'       => $targetFgLabel,
                    'status_label'          => $hdr->status_label,
                    'created_by'            => $hdr->created_by ?: '-',
                    'creator_name'          => $hdr->creator?->name ?? 'Sistem',
                    'created_at'            => $hdr->created_at ? $hdr->created_at->format('H:i') : '-',
                    'show_url'              => route('gudang.pemakaian.show', $hdr->pakai_id),
                    'total_items'           => $hdr->details->count(),
                    'items'                 => $hdr->details->take(4)->map(function ($d) {
                        return [
                            'barang_nm' => $d->barang?->barang_nm ?? '-',
                            'qty'       => (float) $d->qty_keluar,
                            'satuan'    => $d->barang?->satuanDasar?->satuan_cd ?? 'KG',
                        ];
                    })->values(),
                ];
            })->values(),
        ]);
    }
}

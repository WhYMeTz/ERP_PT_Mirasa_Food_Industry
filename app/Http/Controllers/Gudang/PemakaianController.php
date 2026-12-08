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
        $perPage = (int) $request->input('per_page', 20);
        $search = $request->input('search');
        $viewType = $request->input('view', 'header'); // Default 'header' (1 baris per dokumen BPPB), atau 'item' (Excel Grid rincian per bahan)
        $tujuan = $request->input('tujuan');
        $kategori = $request->input('kategori');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $user = Auth::user();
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
            $dataList = $this->pemakaianService->getAllPaginated($perPage, $search, $effectiveGudang, $tujuan, $startDate, $endDate);
        } else {
            $dataList = $this->pemakaianService->getBarangKeluarListPaginated($perPage, $search, $effectiveGudang, $tujuan, $startDate, $endDate, $kategori);
        }

        $ringkasan = $this->pemakaianService->getRingkasanPengeluaran($effectiveGudang, $tujuan, $startDate, $endDate);

        // 4 Metrik Operasional Harian
        $today = now()->toDateString();
        $rawCountsQuery = DatPakaiHdr::where('deleted_st', false);
        if (is_array($effectiveGudang)) {
            $rawCountsQuery->whereIn('gudang_id', $effectiveGudang);
        } elseif ($effectiveGudang !== null) {
            $rawCountsQuery->where('gudang_id', $effectiveGudang);
        }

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

        // Ambil daftar tujuan murni dari Master Lini Produksi aktif + historis transaksi
        $activeLini = MstLiniProduksi::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('lini_id', 'asc')
            ->pluck('lini_nm')
            ->toArray();

        $historicalTujuan = DatPakaiHdr::where('deleted_st', false)
            ->whereNotNull('tujuan_pemakaian')
            ->distinct()
            ->pluck('tujuan_pemakaian')
            ->toArray();

        $tujuanOptions = array_values(array_unique(array_merge($activeLini, $historicalTujuan)));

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
            'tujuan', 'kategori', 'startDate', 'endDate', 'ringkasan', 'tujuanOptions', 'kpiCounts'
        ));
    }

    /**
     * Form pencatatan pengeluaran / pemakaian barang ke produksi / packing.
     */
    public function create(Request $request): View
    {
        $user = Auth::user();
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $userGudangId = ($gudangList->count() === 1 && !$user?->isSuperAdmin()) ? $gudangList->first()->gudang_id : null;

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

        $targetDate = $request->query('date', date('Y-m-d'));
        $autoNo = $this->codeGenerator->generatePakaiNo($targetDate);

        // Ambil daftar master lini produksi aktif (WIP dan FG)
        $liniList = MstLiniProduksi::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('kategori_lini', 'desc')
            ->orderBy('lini_nm', 'asc')
            ->get();

        $allGudangs = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm')
            ->get();

        $bomList = $this->bomService->getAllActive();

        // Ambil daftar dokumen produksi (Berko / Lini) aktif untuk referensi tiket kemasan
        $produksiList = \App\Models\Produksi\DatProduksiHdr::where('deleted_st', false)
            ->orderBy('produksi_tgl', 'desc')
            ->orderBy('produksi_id', 'desc')
            ->limit(40)
            ->get();

        // Ambil daftar Produk Jadi (FG) aktif untuk dropdown opsional Target Produk FG khusus Lini Packaging
        $fgBarangList = MstBarang::where('deleted_st', false)
            ->where('active_st', true)
            ->whereHas('jenisBarang', fn($q) => $q->where('jenis_barang_cd', 'FG'))
            ->orderBy('barang_nm')
            ->get(['barang_id', 'barang_cd', 'barang_nm']);

        return view('gudang.pemakaian.create', compact(
            'gudangList',
            'allGudangs',
            'barangList',
            'fgBarangList',
            'userGudangId',
            'autoNo',
            'liniList',
            'bomList',
            'produksiList'
        ));
    }

    /**
     * Simpan transaksi pengeluaran barang.
     */
    public function store(StorePemakaianRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $header = $this->pemakaianService->store($request->validated());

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

        if ($pakai->status_st === 'POSTED') {
            return redirect()->route('gudang.pemakaian.show', $id)
                ->with('error', "Dokumen {$pakai->pakai_no} sudah diposting dan stok telah dipotong. Dokumen tidak dapat diubah.");
        }

        $user = Auth::user();
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $userGudangId = $pakai->gudang_id;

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
            ->orderBy('kategori_lini', 'desc')
            ->orderBy('lini_nm', 'asc')
            ->get();

        $allGudangs = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm')
            ->get();

        $bomList = $this->bomService->getAllActive();

        $produksiList = \App\Models\Produksi\DatProduksiHdr::where('deleted_st', false)
            ->orderBy('produksi_tgl', 'desc')
            ->orderBy('produksi_id', 'desc')
            ->limit(40)
            ->get();

        $fgBarangList = MstBarang::where('deleted_st', false)
            ->where('active_st', true)
            ->whereHas('jenisBarang', fn($q) => $q->where('jenis_barang_cd', 'FG'))
            ->orderBy('barang_nm')
            ->get(['barang_id', 'barang_cd', 'barang_nm']);

        return view('gudang.pemakaian.edit', compact(
            'pakai',
            'gudangList',
            'allGudangs',
            'barangList',
            'fgBarangList',
            'userGudangId',
            'liniList',
            'bomList',
            'produksiList'
        ));
    }

    /**
     * Update transaksi pengeluaran barang (Khusus DRAFT).
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'pakai_no'         => ['nullable', 'string', 'max:100', \Illuminate\Validation\Rule::unique('dat_pakai_hdr', 'pakai_no')->ignore($id, 'pakai_id')],
            'pakai_tgl'        => 'required|date',
            'shift_cd'         => 'nullable|string|in:A,B,a,b',
            'gudang_id'        => 'required|exists:mst_gudang,gudang_id',
            'gudang_tujuan_id' => 'required|exists:mst_gudang,gudang_id',
            'lokasi_pabrik'         => 'nullable|string|max:20',
            'target_barang_jadi_id' => [
                \Illuminate\Validation\Rule::requiredIf(function () use ($request) {
                    $t = strtoupper((string) $request->input('tujuan_pemakaian', ''));
                    return str_contains($t, 'PACKAGING') || str_contains($t, 'PENGEMASAN') || str_contains($t, 'PACKING');
                }),
                'nullable',
                'exists:mst_barang,barang_id',
            ],
            'tujuan_pemakaian'      => 'required|string|max:100',
            'catatan_txt'      => 'nullable|string',
            'items'            => 'required|array|min:1',
            'items.*.barang_id'=> 'required|exists:mst_barang,barang_id',
            'items.*.batch_no' => 'required|string|max:100',
            'items.*.qty_keluar' => 'required|numeric|min:0.01',
            'items.*.grade_cd' => 'nullable|string|max:20',
            'items.*.harga_satuan' => 'nullable|numeric|min:0',
            'items.*.keterangan_txt' => 'nullable|string|max:255',
        ]);

        try {
            $user = Auth::user();
            $header = $this->pemakaianService->update($id, $validated, $user);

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
        try {
            $user = Auth::user();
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
        try {
            $user = Auth::user();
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

        if (request()->wantsJson() || request()->ajax()) {
            $pakai->load(['gudang', 'gudangTujuan', 'details.barang.satuanDasar', 'details.barang.jenisBarang', 'produksi', 'packaging']);
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'pakai_id'            => $pakai->pakai_id,
                    'pakai_no'            => $pakai->pakai_no,
                    'pakai_tgl'           => $pakai->pakai_tgl,
                    'shift_cd'            => $pakai->shift_cd,
                    'gudang_id'           => $pakai->gudang_id,
                    'tujuan_pemakaian'    => $pakai->tujuan_pemakaian,
                    'catatan_txt'         => $pakai->catatan_txt,
                    'status_st'           => $pakai->status_st,
                    'is_selesai_produksi' => $pakai->isSelesaiProduksi(),
                    'status_label'        => $pakai->status_label,
                    'created_dt'          => $pakai->created_dt,
                    'created_by'          => $pakai->creator_name,
                    'creator_name'        => $pakai->creator_name,
                    'gudang'              => [
                        'gudang_id' => $pakai->gudang?->gudang_id,
                        'gudang_nm' => $pakai->gudang?->gudang_nm ?? '-',
                        'gudang_cd' => $pakai->gudang?->gudang_cd ?? 'GUDANG',
                        'lokasi'    => $pakai->gudang?->lokasi ?? '-',
                    ],
                    'gudang_tujuan'       => $pakai->gudangTujuan ? [
                        'gudang_id' => $pakai->gudangTujuan->gudang_id,
                        'gudang_nm' => $pakai->gudangTujuan->gudang_nm,
                        'gudang_cd' => $pakai->gudangTujuan->gudang_cd,
                    ] : null,
                    'details'             => $pakai->details->map(function ($d) {
                        return [
                            'pakaidtl_id'    => $d->pakaidtl_id,
                            'barang_id'      => $d->barang_id,
                            'batch_no'       => $d->batch_no,
                            'grade_cd'       => $d->grade_cd,
                            'qty_keluar'     => (float) $d->qty_keluar,
                            'keterangan_txt' => $d->keterangan_txt,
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

        $pakai->load(['revisiLogs']);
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

        $draftAllocations = DatPakaiDtl::where('barang_id', $barangId)
            ->whereHas('header', function ($q) use ($gudangId, $excludePakaiId) {
                $q->where('gudang_id', $gudangId)
                  ->where('status_st', 'DRAFT')
                  ->where('deleted_st', false);
                if ($excludePakaiId > 0) {
                    $q->where('pakai_id', '!=', $excludePakaiId);
                }
            })
            ->with('header:pakai_id,pakai_no')
            ->get()
            ->groupBy(function ($d) {
                return trim($d->batch_no) . '_' . strtoupper(trim($d->grade_cd ?: 'A'));
            });

        $batches = DatStokBatch::where('gudang_id', $gudangId)
            ->where('barang_id', $barangId)
            ->where('sisa_qty', '>', 0)
            ->where('deleted_st', false)
            ->when($request->filled('grade_cd'), function ($q) use ($request) {
                $q->where('grade_cd', strtoupper(trim($request->input('grade_cd'))));
            })
            ->orderBy('created_at', 'asc')
            ->orderBy('stok_id', 'asc')
            ->get(['stok_id', 'batch_no', 'grade_cd', 'sisa_qty', 'harga_satuan', 'expired_tgl', 'created_at']);

        $firstAvailableFound = false;
        $formattedBatches = $batches->values()->map(function ($b) use ($draftAllocations, &$firstAvailableFound) {
            $gradeCd = strtoupper(trim($b->grade_cd ?: 'A'));
            $lookupKey = trim($b->batch_no) . '_' . $gradeCd;
            $group = $draftAllocations->get($lookupKey);

            $sisaFisik = (float) $b->sisa_qty;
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
        });

        return response()->json([
            'status'  => 'success',
            'batches' => $formattedBatches,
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
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $gudangId  = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        $user = Auth::user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];

        if ($gudangId !== null) {
            $effectiveGudang = ($user && !$user->canAccessGudang($gudangId)) ? $allowedGudangIds : $gudangId;
        } else {
            $effectiveGudang = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;
        }

        $query = DatPakaiDtl::with(['header.gudang', 'barang.jenisBarang', 'barang.satuanDasar'])
            ->whereHas('header', function ($q) use ($effectiveGudang, $tujuan, $startDate, $endDate) {
                $q->where('deleted_st', false);
                if (is_array($effectiveGudang)) {
                    $q->whereIn('gudang_id', $effectiveGudang);
                } elseif ($effectiveGudang !== null) {
                    $q->where('gudang_id', $effectiveGudang);
                }
                if (!empty($tujuan)) {
                    $q->where('tujuan_pemakaian', $tujuan);
                }
                if (!empty($startDate)) {
                    $q->whereDate('pakai_tgl', '>=', $startDate);
                }
                if (!empty($endDate)) {
                    $q->whereDate('pakai_tgl', '<=', $endDate);
                }
            });

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'ILIKE', "%{$search}%")
                  ->orWhere('keterangan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('barang', fn($bq) => $bq->where('barang_nm', 'ILIKE', "%{$search}%")->orWhere('barang_cd', 'ILIKE', "%{$search}%"));
            });
        }

        $items = $query->orderBy('pakaidtl_id', 'desc')->get();

        if ($items->isNotEmpty()) {
            $gudangIds = $items->pluck('header.gudang_id')->filter()->unique()->toArray();
            $barangIds = $items->pluck('barang_id')->filter()->unique()->toArray();

            $totalStokMap = DatStokBatch::whereIn('gudang_id', $gudangIds)
                ->whereIn('barang_id', $barangIds)
                ->where('deleted_st', false)
                ->selectRaw('gudang_id, barang_id, SUM(sisa_qty) as total_sisa')
                ->groupBy('gudang_id', 'barang_id')
                ->get()
                ->keyBy(fn($r) => $r->gudang_id . '_' . $r->barang_id);

            foreach ($items as $dtl) {
                $gId = $dtl->header?->gudang_id;
                $bId = $dtl->barang_id;
                $dtl->sisa_gudang_qty = (float) ($totalStokMap->get($gId . '_' . $bId)?->total_sisa ?? 0);
            }
        }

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
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $gudangId  = $request->input('gudang_id') ? (int) $request->input('gudang_id') : null;

        $user = Auth::user();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];

        if ($gudangId !== null) {
            $effectiveGudang = ($user && !$user->canAccessGudang($gudangId)) ? $allowedGudangIds : $gudangId;
        } else {
            $effectiveGudang = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;
        }

        $query = DatPakaiDtl::with(['header.gudang', 'barang.jenisBarang', 'barang.satuanDasar'])
            ->whereHas('header', function ($q) use ($effectiveGudang, $tujuan, $startDate, $endDate) {
                $q->where('deleted_st', false);
                if (is_array($effectiveGudang)) {
                    $q->whereIn('gudang_id', $effectiveGudang);
                } elseif ($effectiveGudang !== null) {
                    $q->where('gudang_id', $effectiveGudang);
                }
                if (!empty($tujuan)) {
                    $q->where('tujuan_pemakaian', $tujuan);
                }
                if (!empty($startDate)) {
                    $q->whereDate('pakai_tgl', '>=', $startDate);
                }
                if (!empty($endDate)) {
                    $q->whereDate('pakai_tgl', '<=', $endDate);
                }
            });

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'ILIKE', "%{$search}%")
                  ->orWhere('keterangan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('barang', fn($bq) => $bq->where('barang_nm', 'ILIKE', "%{$search}%")->orWhere('barang_cd', 'ILIKE', "%{$search}%"));
            });
        }

        $items = $query->orderBy('pakaidtl_id', 'desc')->get();

        if ($items->isNotEmpty()) {
            $gudangIds = $items->pluck('header.gudang_id')->filter()->unique()->toArray();
            $barangIds = $items->pluck('barang_id')->filter()->unique()->toArray();

            $totalStokMap = DatStokBatch::whereIn('gudang_id', $gudangIds)
                ->whereIn('barang_id', $barangIds)
                ->where('deleted_st', false)
                ->selectRaw('gudang_id, barang_id, SUM(sisa_qty) as total_sisa')
                ->groupBy('gudang_id', 'barang_id')
                ->get()
                ->keyBy(fn($r) => $r->gudang_id . '_' . $r->barang_id);

            foreach ($items as $dtl) {
                $gId = $dtl->header?->gudang_id;
                $bId = $dtl->barang_id;
                $dtl->sisa_gudang_qty = (float) ($totalStokMap->get($gId . '_' . $bId)?->total_sisa ?? 0);
            }
        }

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
                'targetBarangJadi:barang_id,barang_nm,barang_cd',
                'details.barang.satuanDasar',
            ])
            ->where('deleted_st', false)
            ->whereDate('pakai_tgl', $pakaiTgl);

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
                return [
                    'pakai_id'         => $hdr->pakai_id,
                    'pakai_no'         => $hdr->pakai_no,
                    'pakai_tgl'        => $hdr->pakai_tgl ? $hdr->pakai_tgl->format('d/m/Y') : '-',
                    'shift_cd'         => $hdr->shift_cd ?: '-',
                    'lokasi_pabrik'    => $hdr->lokasi_pabrik ?: '-',
                    'tujuan_pemakaian' => $hdr->tujuan_pemakaian ?: '-',
                    'target_barang_nm' => $hdr->targetBarangJadi?->barang_nm,
                    'status_label'     => $hdr->status_label,
                    'created_by'       => $hdr->created_by ?: '-',
                    'created_at'       => $hdr->created_at ? $hdr->created_at->format('H:i') : '-',
                    'show_url'         => route('gudang.pemakaian.show', $hdr->pakai_id),
                    'total_items'      => $hdr->details->count(),
                    'items'            => $hdr->details->take(4)->map(function ($d) {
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

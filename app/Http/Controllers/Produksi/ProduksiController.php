<?php

namespace App\Http\Controllers\Produksi;

use App\Exports\Produksi\HasilProduksiExport;
use App\Exports\Produksi\HasilProduksiTemplate;
use App\Exports\Produksi\RekapHppExport;
use App\Exports\Produksi\RekapHppTemplate;
use App\Http\Controllers\Controller;
use App\Imports\Produksi\HasilProduksiImport;
use App\Imports\Produksi\RekapHppImport;
use App\Models\Gudang\DatPakaiHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\Produksi\DatKursHarian;
use App\Models\Produksi\DatProduksiAdjustmentLog;
use App\Models\Produksi\DatProduksiHdr;
use App\Models\Akuntansi\MstCoa;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstLiniProduksi;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\StokService;
use App\Services\Akuntansi\PengaturanJurnalService;
use App\Services\Produksi\ProduksiService;
use App\Services\Produksi\TarifProduksiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProduksiController extends Controller
{
    public function __construct(
        protected ProduksiService $produksiService,
        protected CodeGeneratorService $codeGenerator,
        protected StokService $stokService,
        protected TarifProduksiService $tarifService,
        protected PengaturanJurnalService $pengaturanJurnalService
    ) {}

    /**
     * Halaman Hasil Barang Produksi (WIP & Finish Good) & Sisa Stok Fisik Gudang (Point 9.B).
     */
    public function index(Request $request): View|RedirectResponse
    {
        // Backward compatibility: jika user akses tab=rekap, arahkan ke route resmi produksi.rekap
        if ($request->input('tab') === 'rekap') {
            return redirect()->route('produksi.rekap', $request->except('tab'));
        }

        // Master Gudang / Entitas untuk filter dropdown
        $gudangList = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm')
            ->get();

        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $rawPabrikReq = strtoupper(trim((string) $request->input('pabrik', 'ALL')));
        $pabrikFilter = ($rawPabrikReq === '' || $rawPabrikReq === 'ALL')
            ? 'ALL'
            : MstGudang::resolveRequestedEntityFilter($rawPabrikReq, $entitasOptions, true);

        $liniOptions = MstLiniProduksi::getWipFilterOptions($request->user());
        $liniFilter = MstLiniProduksi::resolveRequestedLiniFilter(
            $request->input('lini', 'ALL'),
            $liniOptions,
            !$request->user()?->hasRestrictedLiniAccess() || count($liniOptions) > 1
        );

        $filters = [
            'gudang_id'        => $request->input('gudang_id'),
            'search'           => $request->input('search'),
            'barang_cd'        => $request->input('barang_cd'),
            'barang_nm'        => $request->input('barang_nm'),
            'batch_no'         => $request->input('batch_no'),
            'jenis_cd'         => $request->input('jenis_cd'),
            'grade_cd'         => $request->input('grade_cd'),
            'kategori'         => $request->input('kategori'),
            'tgl_dari'         => $request->input('tgl_dari'),
            'tgl_sampai'       => $request->input('tgl_sampai'),
            'status'           => $request->input('status'),
            'pabrik'           => $pabrikFilter,
            'lini'             => $liniFilter,
            'allowed_lini_ids' => $request->user()?->hasRestrictedLiniAccess() ? $request->user()->getAllowedLiniIds() : null,
        ];
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }
        $produksiList = $this->produksiService->getDokumenProduksiList($filters, $perPage);

        // Hitung total dokumen per entitas dari Master Perusahaan untuk label dropdown
        $countTotalAll = DatProduksiHdr::where('deleted_st', false)->count();
        $entitasDocCounts = [];
        foreach ($entitasOptions as $idx => $entOpt) {
            $eQuery = DatProduksiHdr::where('deleted_st', false);
            MstGudang::applyProduksiEntityScope($eQuery, $entOpt['code']);
            $c = $eQuery->count();
            $entitasDocCounts[$entOpt['code']] = $c;
            $entitasOptions[$idx]['doc_count'] = $c;
        }
        $countTotalMfi = $entitasDocCounts['MFI'] ?? 0;
        $countTotalBmb = $entitasDocCounts['BMB'] ?? 0;

        $countTotalBarat = $countTotalMfi;
        $countTotalTimur = $countTotalBmb;

        // Hitung jumlah dokumen per status verifikasi (sesuai entitas pabrik aktif) untuk badge notifikasi
        $baseStatusQuery = DatProduksiHdr::where('deleted_st', false);
        if ($pabrikFilter !== 'ALL') {
            MstGudang::applyProduksiEntityScope($baseStatusQuery, $pabrikFilter);
        }
        MstLiniProduksi::applyUserLiniScope($baseStatusQuery, $request->user());
        $statusCounts = [
            'ALL'         => (clone $baseStatusQuery)->count(),
            'BELUM_VERIF' => (clone $baseStatusQuery)->whereIn('status_cd', ['PENDING_VERIF', 'PARTIAL_VERIF'])->count(),
            'POSTED'      => (clone $baseStatusQuery)->where('status_cd', 'POSTED')->count(),
        ];

        $creatorIds = collect($produksiList->items())
            ->pluck('created_by')
            ->filter(fn($v) => is_numeric($v))
            ->map(fn($v) => (int) $v)
            ->unique()
            ->values();
        $creatorMap = $creatorIds->isNotEmpty()
            ? \App\Models\User::whereIn('id', $creatorIds)->pluck('name', 'id')->toArray()
            : [];

        return view('produksi.index', compact(
            'gudangList',
            'entitasOptions',
            'liniOptions',
            'liniFilter',
            'filters',
            'produksiList',
            'pabrikFilter',
            'statusCounts',
            'countTotalAll',
            'countTotalMfi',
            'countTotalBmb',
            'countTotalBarat',
            'countTotalTimur',
            'creatorMap',
            'perPage'
        ));
    }

    /**
     * Halaman Khusus Buku Rekapitulasi Harga Pokok Produksi (HPP):
     * - Mode Harian: Analisis per hari dalam 1 bulan kalender (Kalender Produksi & Audit Akuntansi)
     * - Mode Bulanan: Analisis tren per bulan dalam 1 tahun fiskal (Januari s/d Desember)
     */
    public function rekap(Request $request): View
    {
        $mode = $request->input('mode') === 'bulanan' ? 'bulanan' : 'harian';
        $year = (int) $request->input('tahun', date('Y'));
        $month = (int) $request->input('bulan', date('n'));

        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrikFilter = MstGudang::resolveRequestedEntityFilter($request->input('pabrik'), $entitasOptions);

        $liniOptions = MstLiniProduksi::getWipFilterOptions($request->user());
        $liniFilter = MstLiniProduksi::resolveRequestedLiniFilter(
            $request->input('lini', 'ALL'),
            $liniOptions,
            !$request->user()?->hasRestrictedLiniAccess() || count($liniOptions) > 1
        );

        $shiftFilter = strtoupper(trim((string) $request->input('shift', 'ALL')));
        if (!in_array($shiftFilter, ['A', 'B'], true)) {
            $shiftFilter = 'ALL';
        }

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $yearsList = [2024, 2025, 2026, 2027];
        $monthName = $monthsList[$month] ?? 'Januari';

        $report = null;
        $yearlyReport = null;

        $pabrikArg = $pabrikFilter;
        $liniArg = $liniFilter === 'ALL' ? null : $liniFilter;
        $shiftArg = $shiftFilter === 'ALL' ? null : $shiftFilter;
        $allowedLiniIds = $request->user()?->hasRestrictedLiniAccess() ? $request->user()->getAllowedLiniIds() : null;

        if ($mode === 'bulanan') {
            $yearlyReport = $this->produksiService->getYearlyReport($year, $pabrikArg, $liniArg, $shiftArg, $allowedLiniIds);
        } else {
            $report = $this->produksiService->getMonthlyReport($year, $month, $pabrikArg, $liniArg, $shiftArg, $allowedLiniIds);
        }

        $gudangList = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm')
            ->get();

        return view('produksi.rekap', compact(
            'mode',
            'year',
            'month',
            'monthName',
            'monthsList',
            'yearsList',
            'report',
            'yearlyReport',
            'gudangList',
            'entitasOptions',
            'pabrikFilter',
            'liniOptions',
            'liniFilter',
            'shiftFilter'
        ));
    }

    /**
     * Formulir Input Hasil Produksi Harian Cepat & Cerdas.
     */
    public function create(Request $request): RedirectResponse
    {
        return redirect()->route('produksi.mobile');
    }

    /**
     * Endpoint AJAX: Ekstrak data bahan dari Dokumen Pemakaian Bahan Gudang.
     */
    public function getPakaiData(int $pakaiId): JsonResponse
    {
        try {
            $summary = $this->produksiService->extractPakaiSummary($pakaiId);
            return response()->json([
                'status' => 'success',
                'data'   => $summary,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memuat rincian pemakaian bahan: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Endpoint AJAX: Cek nomor urut karton awal yang disarankan berdasarkan tanggal & shift.
     */
    public function getNextKarton(Request $request): JsonResponse
    {
        try {
            $tgl = $request->input('tgl', date('Y-m-d'));
            $shift = $request->input('shift', 'A');
            $data = $this->produksiService->getNextKartonAwal($tgl, $shift);

            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memeriksa nomor karton: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Endpoint AJAX: Tarik data jumlah tenaga kerja hadir dan total upah dari Modul Karyawan berdasarkan tanggal.
     */
    public function getKaryawanDataByDate(Request $request): JsonResponse
    {
        try {
            $tgl = $request->input('tgl', date('Y-m-d'));
            $lini = $request->input('lini');
            $data = $this->produksiService->getLaborDataFromKaryawan($tgl, $lini);

            if ($request->filled('pack_id') && str_contains(strtoupper((string) $lini), 'PACK')) {
                $packHeader = \App\Models\Produksi\DatPackagingHdr::with('gudang')
                    ->find((int) $request->input('pack_id'));
                if ($packHeader) {
                    $alloc = app(\App\Services\Produksi\PackagingService::class)
                        ->calculateDailyPackingLaborAllocation($packHeader, $data);
                    $data['labor_allocation'] = $alloc;
                    if ($alloc['is_synced']) {
                        $data['tk_langsung_nilai'] = $alloc['allocated_wage'];
                        $data['tk_total_nilai'] = $alloc['allocated_wage'];
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memeriksa data karyawan: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Endpoint AJAX: Dapatkan kurs JISDOR otomatis berdasarkan tanggal produksi.
     */
    public function getKursJisdor(Request $request): JsonResponse
    {
        try {
            $isLatest = $request->boolean('latest') || $request->input('mode') === 'latest' || !$request->filled('date');

            if ($isLatest) {
                $detail = $this->tarifService->getLatestJisdorRateDetail(true);
            } else {
                $rawTgl = $request->input('date') ?: $request->input('tgl', date('Y-m-d'));
                $detail = $this->tarifService->getJisdorRateDetail($rawTgl, true);
            }

            return response()->json([
                'status'           => 'success',
                'success'          => true,
                'date'             => $detail['date'],
                'tanggal'          => $detail['date'],
                'tanggal_acuan'    => $detail['date'],
                'raw_date'         => $detail['raw_date'],
                'keterangan_acuan' => $detail['keterangan_acuan'],
                'is_exact'         => $detail['is_exact'],
                'kurs'             => $detail['rate'],
                'rate'             => $detail['rate'],
                'kurs_formatted'   => number_format($detail['rate'], 2, ',', '.'),
                'data'             => [
                    'rate'             => $detail['rate'],
                    'kurs'             => $detail['rate'],
                    'date'             => $detail['date'],
                    'tanggal_acuan'    => $detail['date'],
                    'raw_date'         => $detail['raw_date'],
                    'keterangan_acuan' => $detail['keterangan_acuan'],
                    'is_exact'         => $detail['is_exact'],
                    'kurs_formatted'   => number_format($detail['rate'], 2, ',', '.'),
                ],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'         => 'error',
                'success'        => false,
                'kurs'           => 18252.00,
                'rate'           => 18252.00,
                'kurs_formatted' => '18.252,00',
                'message'        => $e->getMessage(),
            ], 200);
        }
    }

    /**
     * Tampilkan formulir khusus penetapan / kalkulasi HPP Produksi (Tahap 3 - Bagian Keuangan / Costing).
     */
    public function createHpp(Request $request): View
    {
        $selectedProduksiId = $request->input('produksi_id');

        // Dokumen produksi fisik yang siap dikalkulasi HPP:
        // 1. Sudah terverifikasi penuh oleh gudang (status_cd = POSTED)
        // 2. Memiliki kuantitas WIP (total_wip_qty > 0 atau tercatat di outputs)
        // 3. Belum difinalisasi HPP-nya (total_biaya_produksi <= 0 ATAU komponen energi CNG & TK belum dihitung)
        // 4. Atau dokumen yang secara eksplisit dipilih via query parameter ($selectedProduksiId)
        $produksiListQuery = DatProduksiHdr::with(['gudang', 'outputs'])
            ->where('deleted_st', false);
        MstLiniProduksi::applyUserLiniScope($produksiListQuery, $request->user());
        $produksiList = $produksiListQuery
            ->where(function ($q) {
                $q->whereNull('produksi_no')->orWhere('produksi_no', 'not like', 'RWK-%');
            })
            ->where(function ($statusQ) use ($selectedProduksiId) {
                $statusQ->where('status_cd', 'POSTED');
                if ($selectedProduksiId) {
                    $statusQ->orWhere('produksi_id', $selectedProduksiId);
                }
            })
            ->where(function ($wipQ) {
                $wipQ->where('total_wip_qty', '>', 0)
                    ->orWhereHas('outputs', function ($outQ) {
                        $outQ->where('qty_kg', '>', 0)->orWhere('qty_hasil', '>', 0);
                    });
            })
            ->where(function ($q) use ($selectedProduksiId) {
                $q->where(function ($sub) {
                    $sub->whereNull('total_biaya_produksi')
                        ->orWhere('total_biaya_produksi', '<=', 0)
                        ->orWhere(function ($sub2) {
                            $sub2->where(function ($s) {
                                $s->whereNull('cng_nilai')->orWhere('cng_nilai', '<=', 0);
                            })->where(function ($s) {
                                $s->whereNull('tk_total_nilai')->orWhere('tk_total_nilai', '<=', 0);
                            });
                        });
                });
                if ($selectedProduksiId) {
                    $q->orWhere('produksi_id', $selectedProduksiId);
                }
            })
            ->orderBy('produksi_tgl', 'desc')
            ->orderBy('produksi_id', 'desc')
            ->take(60)
            ->get();

        $energiRates = $this->tarifService->getEnergiLaborRates();
        $fohRates = $this->tarifService->getFohRates();
        $defaultCngTarifUsd = (float) ($energiRates['cng_tarif_usd'] ?? 14.50);

        $harianList = [];

        // Ambil dokumen terpilih atau dokumen pertama untuk acuan tanggal produksi
        $selectedProduksi = null;
        if ($selectedProduksiId) {
            $selectedProduksi = DatProduksiHdr::find($selectedProduksiId);
        }
        if (!$selectedProduksi && $produksiList->isNotEmpty()) {
            $selectedProduksi = $produksiList->first();
        }

        $prodCarbon = $selectedProduksi && $selectedProduksi->produksi_tgl
            ? Carbon::parse($selectedProduksi->produksi_tgl)->timezone(config('app.timezone', 'Asia/Jakarta'))
            : Carbon::today(config('app.timezone', 'Asia/Jakarta'));
        $prodDateStr = $prodCarbon->format('Y-m-d');

        // Ambil kurs JISDOR Bank Indonesia resmi dari database lokal (non-blocking, cepat)
        $jisdorDetail = $this->tarifService->getJisdorRateDetail($prodDateStr, false);
        $defaultCngKursJisdor = (float) $jisdorDetail['rate'];
        $latestKursDate = $jisdorDetail['date'];
        $kursKeteranganAcuan = $jisdorDetail['keterangan_acuan'];
        $isKursExactDate = $jisdorDetail['is_exact'];
        $defaultCngTarif = round($defaultCngTarifUsd * $defaultCngKursJisdor, 2);

        // Cari seluruh dokumen produksi pada tanggal yang sama untuk notifikasi shift/lini lain
        $sameDaySpks = [];
        if ($selectedProduksi) {
            $sameDaySpks = DatProduksiHdr::whereDate('produksi_tgl', $selectedProduksi->produksi_tgl)
                ->where('deleted_st', false)
                ->orderBy('shift_cd', 'asc')
                ->orderBy('produksi_id', 'asc')
                ->get()
                ->map(function ($other) use ($selectedProduksiId) {
                    $isFinal = ((float)$other->cng_nilai > 0 || (float)$other->tk_total_nilai > 0 || str_contains($other->catatan_txt ?? '', '[HPP FINAL') || str_contains($other->catatan_txt ?? '', 'HPP Finance'));
                    return [
                        'produksi_id'   => $other->produksi_id,
                        'produksi_no'   => $other->produksi_no,
                        'lokasi_pabrik' => $other->lokasi_pabrik ?? 'BARAT',
                        'shift_cd'      => $other->shift_cd ?? 'A',
                        'lini_produksi' => $other->lini_produksi ?? 'Lini Manual',
                        'total_wip_qty' => (float) ($other->total_wip_qty ?: ($other->outputs ? $other->outputs->sum('qty_kg') : 0)),
                        'hpp_per_kg'    => (float) $other->hpp_per_kg,
                        'is_current'    => ((int)$other->produksi_id === (int)$selectedProduksiId),
                        'is_hpp_final'  => $isFinal,
                    ];
                })->values()->toArray();
        }

        $jurnalCoaKeys = [
            'HPP_WIP_AKUN_WIP'          => '1151',
            'HPP_WIP_AKUN_BAHAN'        => '1150',
            'HPP_WIP_AKUN_PENOLONG'     => '1150',
            'HPP_WIP_AKUN_GAS'          => '2100',
            'HPP_WIP_AKUN_TENAGA_KERJA' => '2102',
        ];
        $jurnalCoaCodes = [];
        foreach ($jurnalCoaKeys as $key => $defaultKode) {
            $jurnalCoaCodes[$key] = $this->pengaturanJurnalService->getCoaKode($key, $defaultKode);
        }
        $coaNamaMap = MstCoa::where('deleted_st', false)
            ->whereIn('kode_akun', array_values($jurnalCoaCodes))
            ->pluck('nama_akun', 'kode_akun');
        $jurnalCoaMap = [];
        foreach ($jurnalCoaCodes as $key => $kode) {
            $jurnalCoaMap[$key] = [
                'kode' => $kode,
                'nama' => $coaNamaMap[$kode] ?? $kode,
            ];
        }

        $jurnalTemplateKet = $this->pengaturanJurnalService->getTemplate(
            'HPP_WIP_TEMPLATE_KET',
            'Biaya Produksi & HPP WIP {entitas} ({tgl}) - {jml_spk} SPK ({total_kg} kg WIP) [{no_spk}]'
        );

        return view('produksi.hpp.create', compact(
            'harianList',
            'produksiList',
            'selectedProduksiId',
            'prodDateStr',
            'sameDaySpks',
            'energiRates',
            'fohRates',
            'defaultCngTarifUsd',
            'defaultCngKursJisdor',
            'defaultCngTarif',
            'latestKursDate',
            'kursKeteranganAcuan',
            'isKursExactDate',
            'jurnalCoaMap',
            'jurnalTemplateKet'
        ));
    }

    /**
     * AJAX Endpoint: Tarik rincian fisik produksi untuk ditarik ke lembar kerja HPP.
     */
    public function getProduksiDataForHpp(int $id): JsonResponse
    {
        try {
            $data = $this->produksiService->getProduksiDataForHpp($id);
            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memuat rincian produksi: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Simpan hasil kalkulasi lembar HPP produksi oleh Bagian Keuangan / Costing.
     */
    public function storeHpp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'produksi_id'                 => 'required|exists:dat_produksi_hdr,produksi_id',
            'singkong_nilai'              => 'nullable|numeric|min:0',
            'minyak_nilai'                => 'nullable|numeric|min:0',
            'bumbu_nilai'                 => 'nullable|numeric|min:0',
            'karton_baru_nilai'           => 'nullable|numeric|min:0',
            'karton_bekas_nilai'          => 'nullable|numeric|min:0',
            'plastik_hd_nilai'            => 'nullable|numeric|min:0',
            'lakban_besar_nilai'          => 'nullable|numeric|min:0',
            'lakban_kecil_nilai'          => 'nullable|numeric|min:0',
            'tali_rafia_nilai'            => 'nullable|numeric|min:0',

            // Utilitas Gas CNG
            'cng_mmbtu'                   => 'required|numeric|min:0',
            'cng_tarif_usd'               => 'nullable|numeric|min:0',
            'cng_kurs_jisdor'             => 'nullable|numeric|min:0',
            'cng_tarif'                   => 'nullable|numeric|min:0',
            'cng_nilai'                   => 'required|numeric|min:0',
            'cng_split'                   => 'nullable|array',
            'cng_split.*'                 => 'nullable|numeric|min:0',

            // Tenaga Kerja (Langsung & Tidak Langsung)
            'tk_langsung_org'             => 'nullable|integer|min:0',
            'tk_langsung_nilai'           => 'nullable|numeric|min:0',
            'tk_tidak_langsung_org'       => 'nullable|integer|min:0',
            'tk_tidak_langsung_nilai'     => 'nullable|numeric|min:0',
            'tk_jumlah_org'               => 'required|integer|min:0',
            'tk_tarif_per_org'            => 'nullable|numeric|min:0',
            'tk_total_nilai'              => 'required|numeric|min:0',

            // Output Alokasi HPP
            'output_hpp'                  => 'nullable|array',
            'output_hpp.*'                => 'nullable|numeric|min:0',

            'catatan_hpp'                 => 'nullable|string',
        ]);

        try {
            $targetProd = DatProduksiHdr::findOrFail((int) $validated['produksi_id']);
            if ($request->user() && !$request->user()->canAccessLini($targetProd->lini_id, $targetProd->lini_produksi)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengkalkulasi HPP lini produksi tersebut.');
            }
            $userId = Auth::user()?->name ?: (Auth::user()?->username ?: 'FINANCE');
            $produksi = $this->produksiService->saveHppCalculation((int) $validated['produksi_id'], $request->all(), $userId);

            $tglFmt = Carbon::parse($produksi->produksi_tgl)->format('d/m/Y');
            $msg = "Kalkulasi HPP SPK {$produksi->produksi_no} ({$tglFmt}) berhasil disimpan dan Jurnal Harian otomatis diperbarui.";

            return redirect()->route('produksi.hpp.show', $produksi->produksi_id)->with('success', $msg);
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan kalkulasi HPP: ' . $e->getMessage());
        }
    }

    /**
     * Simpan data hasil produksi harian & suntik stok fisik WIP jika POSTED.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'produksi_tgl'                => 'required|date',
            'gudang_id'                   => 'required|exists:mst_gudang,gudang_id',
            'lini_produksi'               => 'required|string|max:100',
            'lokasi_pabrik'               => 'nullable|string|max:50',
            'bf_aktif_count'              => 'nullable|integer|min:0|max:100',
            'shift_cd'                    => 'nullable|string|in:A,B,a,b',
            'jam_produksi'                => 'nullable|string|max:10',
            'varietas_singkong'           => 'nullable|string|max:100',
            'qty_karton'                  => 'nullable|integer|min:0',
            'no_karton_awal'              => 'nullable|integer|min:1',
            'no_karton_akhir'             => 'nullable|integer|min:1',
            'batch_wip_no'                => 'nullable|string|max:100',
            'exp_date'                    => 'nullable|date',
            'pakai_id'                    => 'nullable|exists:dat_pakai_hdr,pakai_id',
            'status_cd'                   => 'required|in:DRAFT,POSTED',

            // Bahan
            'singkong_qty'                => 'nullable|numeric|min:0',
            'singkong_nilai'              => 'nullable|numeric|min:0',
            'kulitan_qty'                 => 'nullable|numeric|min:0',
            'kupasan_qty'                 => 'nullable|numeric|min:0',
            'singkong_tipe'               => 'nullable|string|max:20',
            'minyak_sawit_qty'            => 'nullable|numeric|min:0',
            'minyak_kelapa_qty'           => 'nullable|numeric|min:0',
            'minyak_nilai'                => 'nullable|numeric|min:0',
            'bumbu_qty'                   => 'nullable|numeric|min:0',
            'bumbu_nilai'                 => 'nullable|numeric|min:0',
            'karton_baru_qty'             => 'nullable|numeric|min:0',
            'karton_baru_nilai'           => 'nullable|numeric|min:0',
            'karton_bekas_qty'            => 'nullable|numeric|min:0',
            'karton_bekas_nilai'          => 'nullable|numeric|min:0',
            'plastik_hd_qty'              => 'nullable|numeric|min:0',
            'plastik_hd_nilai'            => 'nullable|numeric|min:0',
            'lakban_besar_qty'            => 'nullable|numeric|min:0',
            'lakban_besar_nilai'          => 'nullable|numeric|min:0',
            'lakban_kecil_qty'            => 'nullable|numeric|min:0',
            'lakban_kecil_nilai'          => 'nullable|numeric|min:0',
            'tali_rafia_qty'              => 'nullable|numeric|min:0',
            'tali_rafia_nilai'            => 'nullable|numeric|min:0',

            // Energi
            'cng_mmbtu'                   => 'nullable|numeric|min:0',
            'cng_tarif_usd'               => 'nullable|numeric|min:0',
            'cng_kurs_jisdor'             => 'nullable|numeric|min:0',
            'cng_tarif'                   => 'nullable|numeric|min:0',
            'cng_nilai'                   => 'nullable|numeric|min:0',

            // Tenaga Kerja
            'tk_jumlah_org'               => 'nullable|integer|min:0',
            'tk_langsung_org'             => 'nullable|integer|min:0',
            'tk_tidak_langsung_org'       => 'nullable|integer|min:0',
            'tk_training_org'             => 'nullable|integer|min:0',
            'tk_tarif_per_org'            => 'nullable|numeric|min:0',
            'tk_total_nilai'              => 'nullable|numeric|min:0',

            // Overhead
            'fotocopy_nilai'              => 'nullable|numeric|min:0',
            'sarung_tangan_plastik_qty'   => 'nullable|numeric|min:0',
            'sarung_tangan_plastik_nilai' => 'nullable|numeric|min:0',
            'sarung_tangan_kain_qty'      => 'nullable|numeric|min:0',
            'sarung_tangan_kain_nilai'    => 'nullable|numeric|min:0',
            'qc_pengawasan_nilai'         => 'nullable|numeric|min:0',
            'listrik_air_telp_nilai'      => 'nullable|numeric|min:0',
            'pemeliharaan_mesin_nilai'    => 'nullable|numeric|min:0',
            'penyusutan_mesin_nilai'      => 'nullable|numeric|min:0',
            'limbah_padat_nilai'          => 'nullable|numeric|min:0',
            'limbah_kimia_nilai'          => 'nullable|numeric|min:0',

            // Hasil Output Standar WIP Olahan
            'asin_barco_qty'              => 'nullable|numeric|min:0',
            'asin_sawit_qty'              => 'nullable|numeric|min:0',
            'no_salt_qty'                 => 'nullable|numeric|min:0',
            'balo_gelombang_qty'          => 'nullable|numeric|min:0',
            'berko_qty'                   => 'nullable|numeric|min:0',
            'berko_me_qty'                => 'nullable|numeric|min:0',

            // Hasil Output Dinamis (WIP & Finish Good / FG - Blueprint 9.B)
            'output_items'                 => 'nullable|array',
            'output_items.*.barang_id'     => 'nullable|exists:mst_barang,barang_id',
            'output_items.*.jenis_cd'      => 'nullable|string|in:WIP,FG',
            'output_items.*.grade_cd'      => 'nullable|string|in:RILIS,KW1,KW2,HOLD,AFKIR',
            'output_items.*.qty_hasil'     => 'nullable|numeric|min:0',
            'output_items.*.satuan_cd'     => 'nullable|string|max:50',
            'output_items.*.qty_kg'        => 'nullable|numeric|min:0',
            'output_items.*.batch_no'      => 'nullable|string|max:100',
            'output_items.*.hpp_satuan'    => 'nullable|numeric|min:0',
            'output_items.*.keterangan_txt' => 'nullable|string|max:255',

            'catatan_txt'                 => 'nullable|string',

            // Limbah HACCP & PO Buyer IFL (Otomatis Tersinkronisasi dari Tabel Output & Form)
            'po_ifl_no'                   => 'nullable|string|max:50',
            'po_ifl_realisasi_qty'        => 'nullable|numeric|min:0',
            'po_ifl_terpenuhi_st'         => 'nullable|in:0,1',
            'waste_lengket_qty'           => 'nullable|numeric|min:0',
            'waste_lengket_persen'        => 'nullable|numeric|min:0',
            'berko_ifl_qty'               => 'nullable|numeric|min:0',
            'berko_non_ifl_qty'           => 'nullable|numeric|min:0',
            'waste_total_qty'             => 'nullable|numeric|min:0',
        ]);

        try {
            $produksi = $this->produksiService->store($validated);

            $msg = "Hasil produksi {$produksi->produksi_no} berhasil disimpan.";

            $tglObj = Carbon::parse($produksi->produksi_tgl);
            return redirect()->route('produksi.index', ['tahun' => $tglObj->year, 'bulan' => $tglObj->month])
                ->with('success', $msg);
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan hasil produksi: ' . $e->getMessage());
        }
    }

    /**
     * Memetakan referensi dokumen Retur Penjualan aktif (CONFIRMED) per barang_id + batch_no
     * agar operator dapat mencari batch retur berdasarkan No. Retur atau Customer tanpa menghafal nama produk.
     *
     * @return array<string, array{retur_no: string, customer_nm: string, alasan_txt: ?string, kondisi_cd: ?string, retur_tgl: ?string}>
     */
    protected function getReturBatchReferenceMap(): array
    {
        return \App\Services\SidebarBadgeService::getReturBatchReferenceMap();
    }

    /**
     * Halaman Daftar Dokumen Sortir Ulang / Rework & Antrean Stok Retur Siap Sortir.
     */
    public function reworkIndex(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $gudangId = $request->input('gudang_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $activeTab = $request->input('tab');
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $gudangList = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderByRaw("CASE WHEN gudang_cd = 'MFI' OR tipe_gudang_cd = 'Pusat' THEN 0 ELSE 1 END")
            ->orderBy('gudang_nm')
            ->get();

        $baseQuery = DatProduksiHdr::with(['gudang', 'details.barang.satuanDasar'])
            ->where('deleted_st', false)
            ->where(function ($q) {
                $q->where('lini_produksi', 'LIKE', '%REWORK%')
                  ->orWhere('batch_wip_no', 'LIKE', 'RWK-%');
            });

        $kpiQuery = clone $baseQuery;
        $kpiDocs = $kpiQuery->get();

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('produksi_no', 'ILIKE', "%{$search}%")
                  ->orWhere('batch_wip_no', 'ILIKE', "%{$search}%")
                  ->orWhere('catatan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('details.barang', fn($bq) => $bq->where('barang_nm', 'ILIKE', "%{$search}%"));
            });
        }
        if (!empty($gudangId)) {
            $baseQuery->where('gudang_id', (int) $gudangId);
        }
        if (!empty($dateFrom)) {
            $baseQuery->whereDate('produksi_tgl', '>=', $dateFrom);
        }
        if (!empty($dateTo)) {
            $baseQuery->whereDate('produksi_tgl', '<=', $dateTo);
        }

        $reworkDocs = $baseQuery->orderByDesc('produksi_tgl')
            ->orderByDesc('produksi_id')
            ->paginate($perPage)
            ->withQueryString();

        // Hitung sisa stok terkini dari batch RWK-... agar operator tahu mana yang siap dikemas ulang
        $rwkBatches = $reworkDocs->getCollection()->pluck('batch_wip_no')->filter()->unique()->values()->all();
        $rwkRemainingMap = [];
        if (!empty($rwkBatches)) {
            $rwkRemainingMap = DatStokBatch::whereIn('batch_no', $rwkBatches)
                ->where('deleted_st', false)
                ->where('grade_cd', 'KW2')
                ->where('sisa_qty', '>', 0)
                ->selectRaw('batch_no, SUM(sisa_qty) as total_sisa')
                ->groupBy('batch_no')
                ->pluck('total_sisa', 'batch_no')
                ->toArray();
        }

        $returRefMap = $this->getReturBatchReferenceMap();

        $queueQuery = DatStokBatch::with(['barang.satuanDasar', 'barang.jenisBarang', 'gudang'])
            ->where('deleted_st', false)
            ->where('sisa_qty', '>', 0)
            ->when(!empty($gudangId), fn($q) => $q->where('gudang_id', (int) $gudangId));

        $returQueueAll = $queueQuery->orderByDesc('stok_id')
            ->get()
            ->filter(function ($batch) use ($returRefMap, $search, $dateFrom, $dateTo) {
                $gradeCd = strtoupper(trim((string) ($batch->grade_cd ?? '')));
                $statusBatch = strtoupper(trim((string) ($batch->status_batch ?: 'RELEASED')));
                $refKey = (int) $batch->barang_id . '|' . trim((string) $batch->batch_no);
                $returRef = $returRefMap[$refKey] ?? null;

                $isQueueItem = ($gradeCd === 'RETUR' || $statusBatch !== 'RELEASED' || $returRef !== null);
                if (!$isQueueItem) {
                    return false;
                }

                $itemDate = (!empty($returRef['sort_date']) && $returRef['sort_date'] !== '0000-00-00')
                    ? $returRef['sort_date']
                    : ($batch->created_at ? $batch->created_at->format('Y-m-d') : null);

                if (!empty($dateFrom) && ($itemDate === null || $itemDate < $dateFrom)) {
                    return false;
                }
                if (!empty($dateTo) && ($itemDate === null || $itemDate > $dateTo)) {
                    return false;
                }

                if ($search !== '') {
                    $needle = mb_strtolower($search);
                    $haystack = mb_strtolower(implode(' ', array_filter([
                        $batch->batch_no,
                        $batch->barang?->barang_nm,
                        $batch->barang?->barang_cd,
                        $returRef['retur_no'] ?? null,
                        $returRef['customer_nm'] ?? null,
                        $returRef['alasan_txt'] ?? null,
                    ])));
                    if (!str_contains($haystack, $needle)) {
                        return false;
                    }
                }

                $batch->retur_ref = $returRef;
                return true;
            })
            ->sortByDesc(function ($batch) {
                $sortDate = $batch->retur_ref['sort_date'] ?? ($batch->created_at ? $batch->created_at->format('Y-m-d') : '0000-00-00');
                $returId = str_pad((string) ($batch->retur_ref['retur_id'] ?? 0), 8, '0', STR_PAD_LEFT);
                $stokId = str_pad((string) $batch->stok_id, 8, '0', STR_PAD_LEFT);
                return "{$sortDate}|{$returId}|{$stokId}";
            })
            ->values();

        if (!in_array($activeTab, ['antrean', 'riwayat'], true)) {
            $activeTab = $returQueueAll->isNotEmpty() ? 'antrean' : 'riwayat';
        }

        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $returQueue = (new \Illuminate\Pagination\LengthAwarePaginator(
            $returQueueAll->forPage($currentPage, $perPage)->values(),
            $returQueueAll->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url()]
        ))->withQueryString();

        $kpi = [
            'total_docs'     => $kpiDocs->count(),
            'total_curah_kg' => (float) $kpiDocs->sum('total_wip_qty'),
            'total_afkir_kg' => (float) $kpiDocs->sum('waste_total_qty'),
            'queue_count'    => $returQueueAll->count(),
            'queue_qty'      => (float) $returQueueAll->sum('sisa_qty'),
        ];

        return view('produksi.rework.index', compact(
            'reworkDocs',
            'rwkRemainingMap',
            'returQueue',
            'gudangList',
            'kpi',
            'search',
            'gudangId',
            'dateFrom',
            'dateTo',
            'activeTab',
            'perPage'
        ));
    }

    /**
     * Tampilkan formulir lengkap pengerjaan Sortir Ulang / Rework KW 2.
     */
    public function createRework(Request $request): View
    {
        $gudangList = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderByRaw("CASE WHEN gudang_cd = 'MFI' OR tipe_gudang_cd = 'Pusat' THEN 0 ELSE 1 END")
            ->orderBy('gudang_nm')
            ->get();

        $wipTargets = MstBarang::with(['jenisBarang', 'satuanDasar'])
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->whereHas('jenisBarang', function ($q) {
                $q->where('jenis_barang_cd', 'WIP');
            })
            ->whereNotIn('barang_cd', ['WIP-LGT', 'WIP-AFK', 'WIP-RMH', 'WIP-FCC-HLD'])
            ->orderByRaw("CASE WHEN barang_cd IN ('WIP-ASB', 'WIP-ASW', 'WIP-BRK', 'WIP-FCC') THEN 0 ELSE 1 END")
            ->orderBy('barang_nm')
            ->get();

        $defaultGudangId = $request->input('gudang_id')
            ?: (MstGudang::where('deleted_st', false)
                ->where('active_st', true)
                ->orderByRaw("CASE WHEN gudang_cd = 'MFI' THEN 0 WHEN tipe_gudang_cd = 'Pusat' THEN 1 WHEN gudang_cd = 'GDG-FG' THEN 2 ELSE 3 END")
                ->value('gudang_id') ?? $gudangList->first()?->gudang_id);

        $preselect = [
            'barang_id' => $request->input('barang_id', ''),
            'batch_no'  => $request->input('batch_no', ''),
            'grade_cd'  => $request->input('grade_cd', ''),
        ];

        $nextReworkNo = $this->codeGenerator->generateProduksiNo(date('Y-m-d'));

        return view('produksi.rework.create', compact('gudangList', 'wipTargets', 'defaultGudangId', 'preselect', 'nextReworkNo'));
    }

    /**
     * AJAX Endpoint: Mengambil daftar batch WIP & FG yang memiliki sisa stok untuk disortir ulang / rework.
     */
    public function ajaxBatchesRework(Request $request): JsonResponse
    {
        $gudangId = $request->input('gudang_id');

        $query = DatStokBatch::with(['barang.satuanDasar', 'barang.jenisBarang', 'gudang'])
            ->where('sisa_qty', '>', 0)
            ->where('deleted_st', false)
            ->whereHas('barang', function ($b) {
                $b->whereHas('jenisBarang', fn ($jb) => $jb->whereIn('jenis_barang_cd', ['WIP', 'FG']))
                  ->orWhere('barang_cd', 'LIKE', 'WIP%')
                  ->orWhere('barang_cd', 'LIKE', 'FG%');
            });

        if (!empty($gudangId)) {
            $query->where('gudang_id', $gudangId);
        }

        $excludedWipCodes = ['WIP-LGT', 'WIP-AFK', 'WIP-RMH', 'WIP-FCC-HLD'];

        // 1. Lacak asal bahan WIP aktual dari riwayat Packaging (barang_jadi_id + batch_no -> barang_jadi_id terbaru)
        $packWipByFgBatch = [];
        $packWipByFg = [];
        $recentPacks = \App\Models\Produksi\DatPackagingHdr::with(['details.barang.jenisBarang'])
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->orderByDesc('pack_id')
            ->get();

        foreach ($recentPacks as $pack) {
            $fgId = (int) ($pack->barang_jadi_id ?? 0);
            if ($fgId <= 0) {
                continue;
            }
            $wipDetail = $pack->details
                ->filter(function ($d) use ($excludedWipCodes) {
                    $cd = strtoupper((string) ($d->barang?->barang_cd ?? ''));
                    $jCd = strtoupper((string) ($d->barang?->jenisBarang?->jenis_barang_cd ?? ''));
                    $kat = strtoupper((string) ($d->kategori_bahan ?? ''));
                    if (in_array($cd, $excludedWipCodes, true)) {
                        return false;
                    }
                    return $kat === 'WIP' || $jCd === 'WIP' || str_starts_with($cd, 'WIP');
                })
                ->sortByDesc('qty_aktual')
                ->first();

            if (!$wipDetail || empty($wipDetail->barang_id)) {
                continue;
            }

            $info = [
                'wip_id'  => (int) $wipDetail->barang_id,
                'pack_no' => (string) ($pack->pack_no ?? ''),
            ];
            $batchKey = trim((string) ($pack->batch_no ?? ''));
            if ($batchKey !== '' && !isset($packWipByFgBatch["{$fgId}|{$batchKey}"])) {
                $packWipByFgBatch["{$fgId}|{$batchKey}"] = $info;
            }
            if (!isset($packWipByFg[$fgId])) {
                $packWipByFg[$fgId] = $info;
            }
        }

        // 2. Hitung estimasi berat isi WIP (Kg) per Karton & default item WIP tujuan dari BOM aktif (fallback)
        $bomWeightsByFgId = [];
        $bomWipIdByFgId = [];
        $activeBoms = \App\Models\Produksi\MstBomHdr::with(['details.barangMentah.jenisBarang'])
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->where('batch_ukuran_qty', '>', 0)
            ->get();

        foreach ($activeBoms as $bom) {
            $wipDetails = $bom->details->filter(function ($d) {
                $cd = strtoupper((string) ($d->barangMentah?->barang_cd ?? ''));
                $jCd = strtoupper((string) ($d->barangMentah?->jenisBarang?->jenis_barang_cd ?? ''));
                return $jCd === 'WIP' || str_starts_with($cd, 'WIP');
            });
            $wipKg = (float) $wipDetails->sum('kebutuhan_qty');
            $fgIdKey = (int) $bom->barang_jadi_id;
            $bomWeightsByFgId[$fgIdKey] = $bom->batch_ukuran_qty > 0 ? round($wipKg / (float) $bom->batch_ukuran_qty, 4) : 0;
            $firstWip = $wipDetails->first(function ($d) use ($excludedWipCodes) {
                return !in_array(strtoupper((string) ($d->barangMentah?->barang_cd ?? '')), $excludedWipCodes, true);
            });
            if ($firstWip && !empty($firstWip->barang_mentah_id)) {
                $bomWipIdByFgId[$fgIdKey] = (int) $firstWip->barang_mentah_id;
            }
        }

        $fallbackWipIds = MstBarang::where('deleted_st', false)
            ->whereIn('barang_cd', ['WIP-BRK', 'WIP-ASB', 'WIP-FCC'])
            ->pluck('barang_id', 'barang_cd')
            ->toArray();

        $returRefMap = $this->getReturBatchReferenceMap();

        $batches = $query
            ->orderByDesc('stok_id')
            ->get()
            ->map(function ($stok) use ($bomWeightsByFgId, $bomWipIdByFgId, $packWipByFgBatch, $packWipByFg, $fallbackWipIds, $returRefMap, $excludedWipCodes) {
                $jenisCd = strtoupper((string) ($stok->barang?->jenisBarang?->jenis_barang_cd ?? ''));
                $barangCdUpper = strtoupper((string) ($stok->barang?->barang_cd ?? ''));
                $barangNmUpper = strtoupper((string) ($stok->barang?->barang_nm ?? ''));
                $isFg = ($jenisCd === 'FG' || $stok->barang?->jenis_barang_id == 4 || str_starts_with($barangCdUpper, 'FG-'));
                $gradeCd = strtoupper(trim((string) ($stok->grade_cd ?? '')));
                $statusBatch = strtoupper(trim((string) ($stok->status_batch ?: 'RELEASED')));
                $refKey = (int) $stok->barang_id . '|' . trim((string) $stok->batch_no);
                $returRef = $returRefMap[$refKey] ?? null;
                $isRetur = ($gradeCd === 'RETUR' || $statusBatch !== 'RELEASED' || $returRef !== null);
                $estimasiKgPerUnit = $isFg
                    ? (float) ($bomWeightsByFgId[(int) $stok->barang_id] ?? 0)
                    : 1.0;

                // Prioritas Rekomendasi Item WIP Tujuan:
                // 1. Curah WIP non-hold -> dirinya sendiri
                // 2. Packaging aktual FG + batch_no sama (traceability persis asal kemas)
                // 3. Riwayat Packaging terakhir untuk produk FG yang sama
                // 4. BOM aktif produk FG
                // 5. Fallback kategori nama produk
                $recReason = null;
                if (!$isFg) {
                    if (in_array($barangCdUpper, $excludedWipCodes, true)) {
                        $defaultWipBarangId = (int) ($fallbackWipIds['WIP-FCC'] ?? $fallbackWipIds['WIP-BRK'] ?? 0);
                        $recReason = 'Dialihkan ke curah layak olah';
                    } else {
                        $defaultWipBarangId = (int) $stok->barang_id;
                        $recReason = 'Sesuai curah sumber';
                    }
                } elseif (!empty($packWipByFgBatch[$refKey])) {
                    $hit = $packWipByFgBatch[$refKey];
                    $defaultWipBarangId = (int) $hit['wip_id'];
                    $recReason = "Asal kemas ({$hit['pack_no']})";
                } elseif (!empty($packWipByFg[(int) $stok->barang_id])) {
                    $hit = $packWipByFg[(int) $stok->barang_id];
                    $defaultWipBarangId = (int) $hit['wip_id'];
                    $recReason = "Riwayat kemas ({$hit['pack_no']})";
                } elseif (!empty($bomWipIdByFgId[(int) $stok->barang_id])) {
                    $defaultWipBarangId = (int) $bomWipIdByFgId[(int) $stok->barang_id];
                    $recReason = 'Sesuai standar resep BOM';
                } elseif (str_contains($barangNmUpper, 'EKSPOR') || str_contains($barangNmUpper, 'NAGINDO')) {
                    $defaultWipBarangId = (int) ($fallbackWipIds['WIP-FCC'] ?? $fallbackWipIds['WIP-BRK'] ?? 0);
                    $recReason = 'Default curah Ekspor';
                } elseif (str_contains($barangNmUpper, 'MAKSI')) {
                    $defaultWipBarangId = (int) ($fallbackWipIds['WIP-BRK'] ?? $fallbackWipIds['WIP-ASB'] ?? 0);
                    $recReason = 'Default varian MAKSI';
                } else {
                    $defaultWipBarangId = (int) ($fallbackWipIds['WIP-BRK'] ?? 0);
                    $recReason = 'Default curah olah ulang';
                }

                $sortDate = $returRef['sort_date'] ?? ($stok->created_at ? $stok->created_at->format('Y-m-d') : '0000-00-00');
                $returIdSort = str_pad((string) ($returRef['retur_id'] ?? 0), 8, '0', STR_PAD_LEFT);
                $stokIdSort = str_pad((string) $stok->stok_id, 8, '0', STR_PAD_LEFT);

                return [
                    'stok_id'               => $stok->stok_id,
                    'gudang_id'             => $stok->gudang_id,
                    'gudang_nm'             => $stok->gudang?->gudang_nm ?? '-',
                    'barang_id'             => $stok->barang_id,
                    'barang_cd'             => $stok->barang?->barang_cd ?? '-',
                    'barang_nm'             => $stok->barang?->barang_nm ?? '-',
                    'batch_no'              => $stok->batch_no,
                    'grade_cd'              => $gradeCd !== '' ? $gradeCd : 'NON-GRADE',
                    'status_batch'          => $statusBatch,
                    'is_retur'              => $isRetur,
                    'retur_no'              => $returRef['retur_no'] ?? null,
                    'retur_tgl'             => $returRef['retur_tgl'] ?? null,
                    'customer_nm'           => $returRef['customer_nm'] ?? null,
                    'alasan_txt'            => $returRef['alasan_txt'] ?? null,
                    'kondisi_cd'            => $returRef['kondisi_cd'] ?? null,
                    'expired_tgl'           => $stok->expired_tgl ? $stok->expired_tgl->format('Y-m-d') : null,
                    'expired_tgl_label'     => $stok->expired_tgl ? $stok->expired_tgl->format('d/m/Y') : '-',
                    'sisa_qty'              => (float) $stok->sisa_qty,
                    'harga_satuan'          => (float) $stok->harga_satuan,
                    'satuan_nm'             => $stok->barang?->satuanDasar?->satuan_nm ?? ($isFg ? 'Karton' : 'KG'),
                    'is_fg'                 => $isFg,
                    'estimasi_kg_per_unit'  => $estimasiKgPerUnit,
                    'default_wip_barang_id' => $defaultWipBarangId ?: null,
                    'recommendation_reason' => $recReason,
                    '_sort_key'             => ($isRetur ? '1' : '0') . "|{$sortDate}|{$returIdSort}|{$stokIdSort}",
                ];
            })
            ->filter(fn ($b) => !empty($b['is_retur']))
            ->sortByDesc('_sort_key')
            ->map(function ($b) {
                unset($b['_sort_key']);
                return $b;
            })
            ->values();

        return response()->json([
            'success' => true,
            'data'    => $batches,
        ]);
    }

    /**
     * Simpan Formulir Sortir Ulang / Rework KW 2 (Poin 23 & Poin 24).
     */
    public function storeRework(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'produksi_tgl'     => 'required|date',
            'gudang_id'        => 'required|exists:mst_gudang,gudang_id',
            'barang_id'        => 'required|exists:mst_barang,barang_id',
            'batch_no'         => 'required|string|max:100',
            'source_grade_cd'  => 'nullable|string|max:30',
            'target_barang_id' => 'required|exists:mst_barang,barang_id',
            'expired_tgl'      => 'nullable|date',
            'qty_rework'       => 'required|numeric|min:0.01',
            'qty_kw2'          => 'required|numeric|min:0.01',
            'qty_lengket'      => 'nullable|numeric|min:0',
            'qty_remahan'      => 'nullable|numeric|min:0',
            'dus_dibongkar'    => 'nullable|integer|min:0',
            'dus_puteran'      => 'nullable|integer|min:0',
            'dus_rusak'        => 'nullable|integer|min:0',
            'alasan_qc'        => 'required|string|max:1000',
            'catatan_txt'      => 'nullable|string|max:1000',
        ], [
            'produksi_tgl.required'     => 'Tanggal pengerjaan sortir wajib diisi.',
            'gudang_id.required'        => 'Lokasi gudang asal wajib dipilih.',
            'barang_id.required'        => 'Batch sumber yang akan disortir wajib dipilih.',
            'batch_no.required'         => 'Nomor batch sumber wajib dipilih.',
            'target_barang_id.required' => 'Item curah/WIP tujuan hasil sortir wajib dipilih.',
            'qty_rework.required'       => 'Kuantitas bahan yang disortir wajib diisi lebih dari 0.',
            'qty_rework.min'            => 'Kuantitas bahan yang disortir minimal 0,01.',
            'qty_kw2.required'          => 'Kuantitas hasil layak olah (Kg) wajib diisi lebih dari 0.',
            'qty_kw2.min'               => 'Kuantitas hasil layak olah minimal 0,01 Kg.',
            'alasan_qc.required'        => 'Alasan penyortiran & QC wajib diisi.',
        ]);

        $dusDibongkar = (int) ($validated['dus_dibongkar'] ?? 0);
        $dusPuteran = (int) ($validated['dus_puteran'] ?? 0);
        $dusRusak = (int) ($validated['dus_rusak'] ?? 0);
        if ($dusDibongkar > 0 && ($dusPuteran + $dusRusak) !== $dusDibongkar) {
            return redirect()->back()
                ->withInput()
                ->withErrors([
                    'dus_puteran' => "Total Dus Layak Puteran + Dus Rusak (" . ($dusPuteran + $dusRusak) . " pcs) wajib sama dengan Total Dus Dibongkar ({$dusDibongkar} pcs).",
                ]);
        }

        try {
            $produksi = $this->produksiService->storeRework($validated);

            return redirect()->route('produksi.rework.index', ['tab' => 'riwayat'])
                ->with('success', "Sortir Ulang / Rework ({$produksi->produksi_no}) berhasil dicatat. Stok curah hasil sortir (batch {$produksi->batch_wip_no}) telah ditambahkan ke gudang dan siap dipakai di Pengemasan Barang Jadi.");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', "Gagal memproses Sortir Ulang / Rework: " . $e->getMessage());
        }
    }

    /**
     * Tampilkan detail lembar produksi harian, HPP riil, dan rincian karton.
     */
    public function show(int $id): View
    {
        $produksi = $this->produksiService->getById($id);

        if (Auth::user() && !Auth::user()->isSuperAdmin() && $produksi->gudang_id && !Auth::user()->canAccessGudang((int) $produksi->gudang_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk dokumen perusahaan/gudang ini.');
        }

        if (Auth::user() && !Auth::user()->canAccessLini($produksi->lini_id, $produksi->lini_produksi)) {
            abort(403, 'Anda tidak memiliki hak akses untuk lini produksi dokumen ini.');
        }

        return view('produksi.show', compact('produksi'));
    }

    /**
     * Form Edit / Tambah Item Susulan pada Dokumen Hasil Produksi (Adaptif sesuai status verifikasi gudang).
     */
    public function edit(int $id): View|RedirectResponse
    {
        $produksi = $this->produksiService->getById($id);

        if (Auth::user() && !Auth::user()->isSuperAdmin() && $produksi->gudang_id && !Auth::user()->canAccessGudang((int) $produksi->gudang_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk dokumen perusahaan/gudang ini.');
        }

        if (Auth::user() && !Auth::user()->canAccessLini($produksi->lini_id, $produksi->lini_produksi)) {
            abort(403, 'Anda tidak memiliki hak akses untuk lini produksi dokumen ini.');
        }

        if ($produksi->is_hpp_final) {
            return redirect()->route('produksi.show', $produksi->produksi_id)
                ->with('error', "Dokumen {$produksi->produksi_no} sudah difinalkan HPP-nya oleh Finance sehingga tidak dapat diubah.");
        }

        $existingBarangIds = $produksi->outputs->pluck('barang_id')->filter()->unique()->values()->all();

        $barangHasilList = MstBarang::active()
            ->where(function ($q) use ($existingBarangIds) {
                $q->where(function ($sub) {
                    $sub->whereHas('jenisBarang', fn ($j) => $j->whereIn('jenis_barang_cd', ['WIP', 'FG']))
                        ->where(function ($c) {
                            $c->where('barang_cd', 'LIKE', 'WIP%')
                              ->orWhere('kategori_output_cd', 'EKSPOR')
                              ->orWhere('barang_cd', 'LIKE', 'FG-E%');
                        })
                        ->where('barang_cd', 'NOT LIKE', 'FG-JB%')
                        ->where('barang_cd', 'NOT LIKE', 'FG-MX%')
                        ->where('barang_cd', 'NOT LIKE', 'FG-XX%')
                        ->where('barang_cd', 'NOT LIKE', 'FG-NA%');
                });
                if (!empty($existingBarangIds)) {
                    $q->orWhereIn('barang_id', $existingBarangIds);
                }
            })
            ->with(['satuanDasar', 'satuanBesar'])
            ->orderBy('barang_nm')
            ->get();

        $gradeOptions = [
            'RILIS' => 'Rilis',
            'KW2'   => 'KW 2',
            'HOLD'  => 'Hold QC',
            'AFKIR' => 'Afkir',
        ];

        return view('produksi.edit', compact('produksi', 'barangHasilList', 'gradeOptions'));
    }

    /**
     * Simpan perubahan / penambahan item susulan pada Dokumen Hasil Produksi.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $produksi = $this->produksiService->getById($id);

        if (Auth::user() && !Auth::user()->isSuperAdmin() && $produksi->gudang_id && !Auth::user()->canAccessGudang((int) $produksi->gudang_id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk dokumen perusahaan/gudang ini.');
        }

        if (Auth::user() && !Auth::user()->canAccessLini($produksi->lini_id, $produksi->lini_produksi)) {
            abort(403, 'Anda tidak memiliki hak akses untuk lini produksi dokumen ini.');
        }

        $validated = $request->validate([
            'alasan_revisi'     => 'required|string|min:5|max:300',
            'items'             => 'required|array|min:1',
            'items.*.output_id' => 'nullable|integer',
            'items.*.barang_id' => 'nullable|integer|exists:mst_barang,barang_id',
            'items.*.grade_cd'  => 'nullable|string|in:RILIS,KW1,KW2,HOLD,AFKIR',
            'items.*.qty_kg'    => 'nullable|numeric|min:0.01',
            'items.*._delete'   => 'nullable|boolean',
        ], [
            'alasan_revisi.required' => 'Alasan perubahan / penambahan item wajib diisi untuk jejak audit.',
            'alasan_revisi.min'      => 'Alasan perubahan minimal 5 karakter.',
            'items.required'         => 'Minimal harus ada 1 item output produksi.',
        ]);

        try {
            $actorName = Auth::user()?->karyawan?->karyawan_nm ?? (Auth::user()?->name ?? 'Operator Produksi');
            $updated = $this->produksiService->updateOutputs($id, $validated, $actorName);

            return redirect()
                ->route('produksi.show', $updated->produksi_id)
                ->with('success', "Output produksi {$updated->produksi_no} berhasil diperbarui. Item baru/revisi siap diverifikasi Gudang.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Tampilkan detail lembar HPP Produksi, biaya manufaktur, dan riwayat audit (Khusus Finance / Costing).
     */
    public function showHpp(int $id): View
    {
        $produksi = $this->produksiService->getById($id);
        if (Auth::user() && !Auth::user()->canAccessLini($produksi->lini_id, $produksi->lini_produksi)) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat HPP lini produksi tersebut.');
        }

        // Ambil seluruh dokumen produksi pada tanggal & entitas pabrik yang sama untuk Tab Switcher
        $currentPabrikCd = strtoupper(trim((string) ($produksi->lokasi_pabrik ?? 'MFI')));
        $currentIsBmb = in_array($currentPabrikCd, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);

        $sameDateProductions = DatProduksiHdr::whereDate('produksi_tgl', $produksi->produksi_tgl)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->orderBy('shift_cd', 'asc')
            ->orderBy('produksi_id', 'asc')
            ->get()
            ->filter(function ($item) use ($currentIsBmb) {
                $p = strtoupper(trim((string) ($item->lokasi_pabrik ?? 'MFI')));
                $isBmb = in_array($p, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
                return $isBmb === $currentIsBmb;
            })
            ->values();

        $allChronoAdjLogs = DatProduksiAdjustmentLog::where('produksi_id', $produksi->produksi_id)
            ->where('deleted_st', false)
            ->orderBy('adj_id', 'asc')
            ->get();
        $restoreInitialInfo = $this->produksiService->getInitialStateComparison($produksi, $allChronoAdjLogs);

        return view('produksi.hpp.show', compact('produksi', 'sameDateProductions', 'restoreInitialInfo'));
    }

    /**
     * Tampilkan Lembar Rincian Lengkap HPP Terpadu End-to-End (Hulu ke Hilir).
     * Menghubungkan Pemakaian Bahan Dapur -> Output WIP -> Realisasi Cabang Pengemasan Barang Jadi.
     */
    public function showHppTerpadu(int $id, Request $request): View
    {
        $scope = $request->query('scope') === 'harian' ? 'harian' : 'spk';
        $data = $this->produksiService->getHppTerpaduData($id, $scope);
        $highlightPackId = $request->query('pack_id');

        return view('produksi.hpp.terpadu', array_merge($data, [
            'highlightPackId' => $highlightPackId ? (int) $highlightPackId : null,
        ]));
    }

    /**
     * Beri nomor batch resmi untuk produksi buffer stock saat jadwal keberangkatan truk tiba.
     */
    public function assignBatch(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'output_id'         => ['nullable', 'integer'],
            'batch_type'        => ['nullable', 'string', 'in:tanggal,custom,ifm'],
            'tgl_batch'         => ['nullable', 'date'],
            'custom_batch_no'   => ['nullable', 'string', 'max:100'],
            'exp_date_curah'    => ['nullable', 'date'],
            'tgl_keberangkatan' => ['nullable', 'date'],
            'shift_cd'          => ['nullable', 'string', 'in:A,B'],
            'no_karton_awal'    => ['nullable', 'integer', 'min:1'],
            'qty_karton'        => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $result = $this->produksiService->assignBatch($id, $validated);

            $barangNm = $result['barang_nm'] ?? 'Produk';
            $batchNo = $result['batch_no'] ?? '-';

            return redirect()->route('produksi.show', $id)
                ->with('success', "Nomor batch untuk {$barangNm} berhasil diterbitkan: {$batchNo}.");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menerbitkan nomor batch: ' . $e->getMessage());
        }
    }

    /**
     * Halaman Khusus Penyesuaian / Koreksi HPP Lembar Produksi Harian (Worksheet Akuntansi Biaya Manufaktur).
     */
    public function adjustPage(int $id): View
    {
        $produksi = $this->produksiService->getById($id);

        // Ambil semua batch aktif gudang yang memiliki sisa stok untuk bahan baku & kemasan
        $allBatches = DatStokBatch::with(['barang.satuan', 'gudang'])
            ->where('deleted_st', false)
            ->where('sisa_qty', '>', 0)
            ->orderBy('stok_id', 'desc')
            ->get();

        $availableBatchesMap = [
            'singkong'     => [],
            'minyak'       => [],
            'bumbu'        => [],
            'karton_baru'  => [],
            'karton_bekas' => [],
            'plastik_hd'   => [],
            'lakban_besar' => [],
            'lakban_kecil' => [],
            'tali_rafia'   => [],
        ];

        foreach ($allBatches as $sb) {
            $barang = $sb->barang;
            if (!$barang) continue;
            $nm = strtoupper($barang->barang_nm ?? '');
            $cd = strtoupper($barang->barang_cd ?? '');

            $item = [
                'stok_id'      => (int) $sb->stok_id,
                'batch_no'     => (string) $sb->batch_no,
                'sisa_qty'     => (float) $sb->sisa_qty,
                'harga_satuan' => (float) $sb->harga_satuan,
                'barang_nm'    => (string) ($barang->barang_nm ?? ''),
                'satuan_nm'    => (string) ($barang->satuan?->satuan_nm ?? 'Unit'),
                'gudang_nm'    => (string) ($sb->gudang?->gudang_nm ?? 'Gudang Utama'),
            ];

            if (str_contains($nm, 'SINGKONG') || str_contains($cd, 'SNG')) {
                $availableBatchesMap['singkong'][] = $item;
            } elseif (str_contains($nm, 'MINYAK') || str_contains($cd, 'MSW') || str_contains($cd, 'MKL')) {
                $availableBatchesMap['minyak'][] = $item;
            } elseif (str_contains($nm, 'BUMBU') || str_contains($nm, 'GARAM') || str_contains($nm, 'MSG') || str_contains($cd, 'BMB')) {
                $availableBatchesMap['bumbu'][] = $item;
            } elseif (str_contains($nm, 'KARTON') && str_contains($nm, 'BARU')) {
                $availableBatchesMap['karton_baru'][] = $item;
            } elseif (str_contains($nm, 'KARTON') && str_contains($nm, 'BEKAS')) {
                $availableBatchesMap['karton_bekas'][] = $item;
            } elseif (str_contains($nm, 'PLASTIK') || str_contains($nm, 'HD')) {
                $availableBatchesMap['plastik_hd'][] = $item;
            } elseif (str_contains($nm, 'LAKBAN') && str_contains($nm, 'BESAR')) {
                $availableBatchesMap['lakban_besar'][] = $item;
            } elseif (str_contains($nm, 'LAKBAN') && str_contains($nm, 'KECIL')) {
                $availableBatchesMap['lakban_kecil'][] = $item;
            } elseif (str_contains($nm, 'RAFIA') || str_contains($nm, 'TALI')) {
                $availableBatchesMap['tali_rafia'][] = $item;
            }
        }

        $availableSingkongBatches = $availableBatchesMap['singkong'];

        // Ambil dokumen produksi lain pada tanggal & entitas pabrik yang sama untuk Switcher Shift/Lini
        $currentPabrikCd = strtoupper(trim((string) ($produksi->lokasi_pabrik ?? 'MFI')));
        $currentIsBmb = in_array($currentPabrikCd, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);

        $sameDateProductions = DatProduksiHdr::whereDate('produksi_tgl', $produksi->produksi_tgl)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->orderBy('shift_cd', 'asc')
            ->orderBy('produksi_id', 'asc')
            ->get()
            ->filter(function ($item) use ($currentIsBmb) {
                $p = strtoupper(trim((string) ($item->lokasi_pabrik ?? 'MFI')));
                $isBmb = in_array($p, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
                return $isBmb === $currentIsBmb;
            })
            ->values();

        return view('produksi.adjust', compact('produksi', 'availableBatchesMap', 'availableSingkongBatches', 'sameDateProductions'));
    }

    /**
     * Tampilan cetak label stiker karton fisik (format label sticker box).
     */
    public function cetakStiker(Request $request, int $id): View
    {
        $produksi = $this->produksiService->getById($id);
        $noKarton = $request->input('karton_no'); // Opsional: cetak nomor karton tertentu
        return view('produksi.cetak-stiker', compact('produksi', 'noKarton'));
    }

    /**
     * Hapus lembar produksi harian.
     */
    public function destroy(int $id): RedirectResponse
    {
        try {
            $this->produksiService->delete($id);
            return back()->with('success', 'Catatan produksi harian berhasil dihapus.');
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }

    /**
     * Penyesuaian / Koreksi HPP Harian Dokumen Tertentu dengan Audit Trail Akuntansi.
     */
    public function adjustHpp(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'alasan_txt'                  => 'required|string|min:5',

            // Output WIP Kuantitas & HPP Satuan (Hasil Timbangan Fisik)
            'total_wip_qty'               => 'nullable|numeric|min:0',
            'output_items'                => 'nullable|array',
            'output_items.*.qty_kg'       => 'nullable|numeric|min:0',
            'output_items.*.hpp_satuan'   => 'nullable|numeric|min:0',

            // Bahan Baku Langsung (BBL) - Kuantitas & Nilai
            'singkong_qty'                => 'nullable|numeric|min:0',
            'singkong_nilai'              => 'nullable|numeric|min:0',
            'kulitan_qty'                 => 'nullable|numeric|min:0',
            'kupasan_qty'                 => 'nullable|numeric|min:0',
            'singkong_tipe'               => 'nullable|string|max:20',
            'singkong_stok_action'        => 'nullable|string|in:none,deduct_batch',
            'additional_batch_no'         => 'nullable|string|max:100',
            'additional_batch_qty'        => 'nullable|numeric|min:0',
            'minyak_qty'                  => 'nullable|numeric|min:0',
            'minyak_nilai'                => 'nullable|numeric|min:0',
            'bumbu_qty'                   => 'nullable|numeric|min:0',
            'bumbu_nilai'                 => 'nullable|numeric|min:0',

            // Kemasan & Packing - Kuantitas & Nilai
            'karton_baru_qty'             => 'nullable|numeric|min:0',
            'karton_baru_nilai'           => 'nullable|numeric|min:0',
            'karton_bekas_qty'            => 'nullable|numeric|min:0',
            'karton_bekas_nilai'          => 'nullable|numeric|min:0',
            'plastik_hd_qty'              => 'nullable|numeric|min:0',
            'plastik_hd_nilai'            => 'nullable|numeric|min:0',
            'lakban_besar_qty'            => 'nullable|numeric|min:0',
            'lakban_besar_nilai'          => 'nullable|numeric|min:0',
            'lakban_kecil_qty'            => 'nullable|numeric|min:0',
            'lakban_kecil_nilai'          => 'nullable|numeric|min:0',
            'tali_rafia_qty'              => 'nullable|numeric|min:0',
            'tali_rafia_nilai'            => 'nullable|numeric|min:0',

            // Tenaga Kerja & Utilitas - Kuantitas & Nilai
            'tk_jumlah_org'               => 'nullable|integer|min:0',
            'tk_total_nilai'              => 'nullable|numeric|min:0',
            'cng_mmbtu'                   => 'nullable|numeric|min:0',
            'cng_tarif_usd'               => 'nullable|numeric|min:0',
            'cng_kurs_jisdor'             => 'nullable|numeric|min:0',
            'cng_tarif'                   => 'nullable|numeric|min:0',
            'cng_nilai'                   => 'nullable|numeric|min:0',
            'listrik_air_telp_nilai'      => 'nullable|numeric|min:0',

            // Overhead Pabrik (FOH)
            'pemeliharaan_mesin_nilai'    => 'nullable|numeric|min:0',
            'qc_pengawasan_nilai'         => 'nullable|numeric|min:0',
            'penyusutan_mesin_nilai'      => 'nullable|numeric|min:0',
            'sarung_tangan_plastik_qty'   => 'nullable|numeric|min:0',
            'sarung_tangan_plastik_nilai' => 'nullable|numeric|min:0',
            'sarung_tangan_kain_qty'      => 'nullable|numeric|min:0',
            'sarung_tangan_kain_nilai'    => 'nullable|numeric|min:0',
            'fotocopy_nilai'              => 'nullable|numeric|min:0',
            'limbah_padat_nilai'          => 'nullable|numeric|min:0',
            'limbah_kimia_nilai'          => 'nullable|numeric|min:0',
        ]);

        try {
            $user = Auth::user()?->name ?? (Auth::user()?->username ?? 'SYSTEM');
            $log = $this->produksiService->adjustSingleProductionHpp($id, $request->all(), $user);

            $msg = "Adjustment HPP {$log->adj_no} berhasil disimpan.";

            return redirect()->route('produksi.hpp.show', $id)->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal melakukan adjustment HPP: ' . $e->getMessage());
        }
    }

    /**
     * Export Excel Daftar Hasil Barang Produksi (.xlsx) (Point 9.B.4)
     */
    public function exportHasilProduksi(Request $request): StreamedResponse
    {
        $filters = [
            'gudang_id'  => $request->input('gudang_id'),
            'pabrik'     => $request->input('pabrik'),
            'search'     => $request->input('search'),
            'barang_cd'  => $request->input('barang_cd'),
            'barang_nm'  => $request->input('barang_nm'),
            'batch_no'   => $request->input('batch_no'),
            'jenis_cd'   => $request->input('jenis_cd'),
            'grade_cd'   => $request->input('grade_cd'),
            'kategori'   => $request->input('kategori'),
            'tgl_dari'   => $request->input('tgl_dari'),
            'tgl_sampai' => $request->input('tgl_sampai'),
        ];

        $items = $this->produksiService->getAllHasilProduksi($filters);

        $gudangNm = null;
        if (!empty($filters['gudang_id'])) {
            $gudang = MstGudang::find($filters['gudang_id']);
            $gudangNm = $gudang?->gudang_nm;
        } elseif (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            $entOpts = MstGudang::getEntityFilterOptions($request->user());
            $matchedEnt = collect($entOpts)->firstWhere('code', MstGudang::normalizeFilterCode((string) $filters['pabrik']));
            $gudangNm = $matchedEnt['name'] ?? null;
        }

        $printedBy = Auth::user()->username ?? 'Admin';
        $printedAt = Carbon::now()->format('d/m/Y H:i');

        $exporter = new HasilProduksiExport(
            $items,
            $gudangNm,
            $filters['search'],
            $filters['batch_no'],
            $printedBy,
            $printedAt
        );

        return $exporter->download('Laporan_Hasil_Produksi_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Download Template Resmi Import Excel Hasil Produksi (.xlsx) (Point 9.B.3)
     */
    public function downloadHasilTemplate(): StreamedResponse
    {
        $template = new HasilProduksiTemplate();
        return $template->download();
    }

    /**
     * Proses Upload File Excel Hasil Produksi (.xlsx) (Point 9.B.3)
     */
    public function importHasilProduksi(Request $request): RedirectResponse
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:5120',
        ], [
            'import_file.required' => 'Pilih file Excel yang akan diimpor.',
            'import_file.mimes'    => 'Format file harus berupa .xlsx atau .xls.',
            'import_file.max'      => 'Ukuran file tidak boleh melebihi 5 MB.',
        ]);

        try {
            $importer = new HasilProduksiImport($this->codeGenerator, $this->stokService);
            $importer->import($request->file('import_file'));

            $msg = "Berhasil mengimpor {$importer->successCount} item hasil produksi.";
            if ($importer->errorCount > 0) {
                $msg .= " Catatan: {$importer->errorCount} grup data gagal atau dilewati.";
            }

            return redirect()->route('produksi.index', ['tab' => 'hasil'])
                ->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->route('produksi.index', ['tab' => 'hasil'])
                ->with('error', 'Gagal memproses import Excel: ' . $e->getMessage());
        }
    }

    /**
     * Export Excel Buku Rekap HPP Bulanan (.xlsx) (Point 13.c)
     */
    public function exportRekapExcel(Request $request): StreamedResponse
    {
        $year = (int) $request->input('tahun', date('Y'));
        $month = (int) $request->input('bulan', date('n'));
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrik = MstGudang::resolveRequestedEntityFilter($request->input('pabrik'), $entitasOptions, true);
        $lini = MstLiniProduksi::resolveRequestedLiniFilter($request->input('lini', 'ALL'));
        $shift = strtoupper(trim((string) $request->input('shift', 'ALL')));

        $report = $this->produksiService->getMonthlyReport(
            $year,
            $month,
            $pabrik === 'ALL' ? null : $pabrik,
            $lini === 'ALL' ? null : $lini,
            in_array($shift, ['A', 'B'], true) ? $shift : null
        );

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthName = $monthsList[$month] ?? 'Januari';

        $printedBy = Auth::user()->username ?? 'Admin';
        $printedAt = Carbon::now()->format('d/m/Y H:i');

        $exporter = new RekapHppExport($report, $year, $month, $monthName, $printedBy, $printedAt);
        return $exporter->download("Rekap_HPP_{$monthName}_{$year}.xlsx");
    }

    /**
     * Export PDF Buku Rekap HPP Bulanan (.pdf) (Point 13.d)
     */
    public function exportRekapPdf(Request $request)
    {
        $year = (int) $request->input('tahun', date('Y'));
        $month = (int) $request->input('bulan', date('n'));
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrik = MstGudang::resolveRequestedEntityFilter($request->input('pabrik'), $entitasOptions, true);
        $lini = MstLiniProduksi::resolveRequestedLiniFilter($request->input('lini', 'ALL'));
        $shift = strtoupper(trim((string) $request->input('shift', 'ALL')));

        $report = $this->produksiService->getMonthlyReport(
            $year,
            $month,
            $pabrik === 'ALL' ? null : $pabrik,
            $lini === 'ALL' ? null : $lini,
            in_array($shift, ['A', 'B'], true) ? $shift : null
        );

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthName = $monthsList[$month] ?? 'Januari';

        $pabrikLabel = $pabrik === 'ALL' ? 'Semua Pabrik' : (string) $pabrik;
        $liniLabel = $lini === 'ALL' ? 'Semua Lini' : (string) $lini;
        $shiftLabel = in_array($shift, ['A', 'B'], true) ? $shift : null;

        $viewData = compact('report', 'year', 'month', 'monthName', 'pabrikLabel', 'liniLabel', 'shiftLabel');

        if ($request->boolean('preview_html')) {
            return view('produksi.pdf.rekap-hpp', array_merge($viewData, ['isHtmlPreview' => true]));
        }

        $pdf = Pdf::loadView('produksi.pdf.rekap-hpp', $viewData)
            ->setPaper('a4', 'landscape');

        return $pdf->stream("Rekap_HPP_{$monthName}_{$year}.pdf");
    }

    /**
     * Download Template Excel Buku Rekap HPP Harian (.xlsx)
     */
    public function downloadRekapTemplate(): StreamedResponse
    {
        $template = new RekapHppTemplate();
        return $template->download();
    }

    /**
     * Proses Upload File Excel Buku Rekap HPP Bulanan (.xlsx)
     */
    public function importRekapExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:5120',
            'gudang_id'   => 'nullable|exists:mst_gudang,gudang_id',
        ], [
            'import_file.required' => 'Pilih berkas Excel Rekap HPP yang akan diimpor.',
            'import_file.mimes'    => 'Format berkas harus berupa .xlsx atau .xls.',
            'import_file.max'      => 'Ukuran berkas tidak boleh melebihi 5 MB.',
        ]);

        try {
            $importer = new RekapHppImport($this->codeGenerator);
            $importer->import($request->file('import_file'), (int) $request->input('gudang_id', 1));

            $msg = "Berhasil mengimpor rekap HPP ({$importer->successCount} hari produksi diperbarui).";
            if ($importer->skipCount > 0) {
                $msg .= " Catatan: {$importer->skipCount} baris tanggal kosong/libur dilewati.";
            }

            return redirect()->route('produksi.rekap')
                ->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->route('produksi.rekap')
                ->with('error', 'Gagal memproses import Rekap HPP: ' . $e->getMessage());
        }
    }

    /**
     * Halaman Khusus Penyesuaian / Rekonsiliasi Biaya Utilitas Bulanan (Listrik & Gas).
     */
    public function adjustUtilitasPage(Request $request): View
    {
        $year = (int) $request->input('tahun', date('Y'));
        $month = (int) $request->input('bulan', date('n'));

        $report = $this->produksiService->getMonthlyReport($year, $month);
        $fohRates = $this->tarifService->getFohRates();
        $energiRates = $this->tarifService->getEnergiLaborRates();
        $allTarif = $this->tarifService->getAllTarif();
        $tarifCngDefault = $energiRates['cng_tarif'] ?? round(14.50 * 18138, 2);

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return view('produksi.adjust-utilitas', compact('year', 'month', 'report', 'fohRates', 'energiRates', 'tarifCngDefault', 'allTarif', 'monthsList'));
    }

    /**
     * Penyesuaian Biaya Utilitas Bulanan (Listrik, Air & Gas CNG).
     */
    public function adjustUtilitas(Request $request): RedirectResponse
    {
        $request->validate([
            'tahun'                 => 'required|integer|min:2020|max:2099',
            'bulan'                 => 'required|integer|min:1|max:12',
            'redirect_to'           => 'nullable|string|in:rekap,adjust',
            'adjust_listrik'        => 'nullable',
            'mode_alokasi_listrik'  => 'nullable|in:tarif_per_kg,total_tagihan,bagi_rata,proporsional_wip',
            'listrik_tarif_per_kg'  => 'nullable|numeric|min:0',
            'total_listrik_air'     => 'nullable|numeric|min:0',
            'adjust_cng'            => 'nullable',
            'mode_cng'              => 'nullable|in:update_tarif,total_tagihan',
            'cng_tarif_baru'        => 'nullable|numeric|min:0',
            'total_cng_tagihan'     => 'nullable|numeric|min:0',
        ]);

        try {
            $result = $this->produksiService->adjustMonthlyUtilities(
                (int) $request->input('tahun'),
                (int) $request->input('bulan'),
                $request->all(),
                Auth::user()?->username ?? 'SYSTEM'
            );

            $msg = "Berhasil menyesuaikan biaya utilitas untuk {$result['count']} catatan produksi pada periode tersebut!";
            if (($result['synced_journals'] ?? 0) > 0) {
                $msg .= " ({$result['synced_journals']} jurnal harian HPP WIP ikut disinkronkan).";
            }

            $targetRoute = $request->input('redirect_to') === 'adjust' ? 'produksi.adjust-utilitas' : 'produksi.rekap';
            return redirect()->route($targetRoute, [
                'mode'  => 'harian',
                'tahun' => $request->input('tahun'),
                'bulan' => $request->input('bulan'),
            ])->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Gagal menyesuaikan utilitas: ' . $e->getMessage());
        }
    }

    /**
     * Dashboard Terpadu Monitoring & Rekonsiliasi Penggunaan Gas CNG.
     * Menggabungkan Rangkuman Pemakaian Harian (Read-Only Ringkas),
     * Penyesuaian Gas Harian (Balancing), dan Rekonsiliasi Bulanan Faktur Vendor.
     */
    public function cngMonitoringPage(Request $request): View
    {
        $year = (int) $request->input('tahun', date('Y'));
        $month = (int) $request->input('bulan', date('n'));
        $rawTab = strtolower(trim((string) $request->input('tab', 'rangkuman')));
        $activeTab = in_array($rawTab, ['rangkuman', 'riwayat'], true) ? $rawTab : 'rangkuman';
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $rawPabrikReq = strtoupper(trim((string) $request->input('pabrik', 'ALL')));
        $pabrikFilter = ($rawPabrikReq === '' || $rawPabrikReq === 'ALL')
            ? 'ALL'
            : MstGudang::resolveRequestedEntityFilter($rawPabrikReq, $entitasOptions, true);

        // Ambil data bulanan tanpa external HTTP call (Sangat Cepat & Ringan)
        $report = $this->produksiService->getMonthlyReport($year, $month, $pabrikFilter !== 'ALL' ? $pabrikFilter : null);
        $energiRates = $this->tarifService->getEnergiLaborRates();
        $defaultCngTarifUsd = (float) ($energiRates['cng_tarif_usd'] ?? 14.50);
        $tarifCngDefault = $energiRates['cng_tarif'] ?? round($defaultCngTarifUsd * 18138, 2);
        $fohRates = $this->tarifService->getFohRates();
        $allTarif = $this->tarifService->getAllTarif();

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        // Hitung statistik performa & efisiensi CNG untuk Rangkuman Harian
        $prodDays = collect($report['days'] ?? [])->filter(fn($d) => !empty($d['has_data']));
        $totalMmbtu = (float) (($report['totals']['cng_mmbtu'] ?? 0));
        $totalNm3 = (float) (($report['totals']['cng_nm3'] ?? 0));
        if ($totalNm3 <= 0 && $totalMmbtu > 0) {
            $totalNm3 = round($totalMmbtu * 27.921, 4);
        }
        $totalNilaiRp = (float) (($report['totals']['cng_nilai'] ?? 0));
        $totalWipKg = (float) (($report['totals']['total_wip_qty'] ?? 0));
        $workDaysCount = $prodDays->count();

        $countTotalHari = $report['count_total_hari'] ?? 0;
        $countBaratHari = $report['count_barat_hari'] ?? 0;
        $countTimurHari = $report['count_timur_hari'] ?? 0;

        // Rasio Efisiensi Konsumsi Gas (MMBTU / 1.000 Kg Keripik WIP)
        $ratioMmbtuPerTonWip = $totalWipKg > 0 ? ($totalMmbtu / ($totalWipKg / 1000)) : 0;
        // Rata-rata Pemakaian Gas per Hari Kerja
        $avgMmbtuPerDay = $workDaysCount > 0 ? ($totalMmbtu / $workDaysCount) : 0;
        $avgNm3PerDay = $workDaysCount > 0 ? ($totalNm3 / $workDaysCount) : 0;
        $avgNilaiPerDay = $workDaysCount > 0 ? ($totalNilaiRp / $workDaysCount) : 0;

        $entityDayCounts = $report['entity_day_counts'] ?? [];
        foreach ($entitasOptions as $idx => $entOpt) {
            $entitasOptions[$idx]['day_count'] = (int) ($entityDayCounts[$entOpt['code']] ?? 0);
        }

        // Ambil riwayat penyesuaian gas & utilitas untuk periode dan entitas terpilih
        $gasAdjustmentLogs = DatProduksiAdjustmentLog::with(['produksi.gudang', 'produksi.details', 'user'])
            ->where('deleted_st', false)
            ->whereIn('kategori_komponen', ['ENERGI', 'OVERHEAD', 'MULTI'])
            ->whereHas('produksi', function ($q) use ($year, $month) {
                $q->where('deleted_st', false)
                    ->whereYear('produksi_tgl', $year)
                    ->whereMonth('produksi_tgl', $month);
            })
            ->orderByDesc('adj_tgl')
            ->orderByDesc('adj_id')
            ->get();

        if ($pabrikFilter !== 'ALL') {
            $targetEntity = MstGudang::normalizeFilterCode($pabrikFilter);
            $gasAdjustmentLogs = $gasAdjustmentLogs->filter(function ($log) use ($targetEntity) {
                if (!$log->produksi) {
                    return false;
                }
                return MstGudang::resolveRecordFilterCode($log->produksi->lokasi_pabrik, $log->produksi->gudang) === $targetEntity;
            })->values();
        }

        // Hitung nomor urut kronologis (Penyesuaian ke-N) per dokumen SPK
        $spkChronoCounters = [];
        $spkSequenceMap = [];
        $chronoSorted = $gasAdjustmentLogs->sort(function ($a, $b) {
            $dateA = $a->adj_tgl ? $a->adj_tgl->format('Y-m-d') : '';
            $dateB = $b->adj_tgl ? $b->adj_tgl->format('Y-m-d') : '';
            return [$dateA, (int) $a->adj_id] <=> [$dateB, (int) $b->adj_id];
        });
        foreach ($chronoSorted as $chronoLog) {
            $pid = (int) $chronoLog->produksi_id;
            $spkChronoCounters[$pid] = ($spkChronoCounters[$pid] ?? 0) + 1;
            $spkSequenceMap[(int) $chronoLog->adj_id] = $spkChronoCounters[$pid];
        }

        // Bandingkan kondisi tiap SPK terhadap baseline V0 agar tombol rollback hanya muncul bila masih ada perubahan.
        $allSpkIds = $gasAdjustmentLogs->pluck('produksi_id')->filter()->unique()->values()->all();
        $allLogsBySpk = !empty($allSpkIds)
            ? DatProduksiAdjustmentLog::whereIn('produksi_id', $allSpkIds)
                ->where('deleted_st', false)
                ->orderBy('adj_id', 'asc')
                ->get()
                ->groupBy('produksi_id')
            : collect();

        $spkRestoreInfoMap = [];
        foreach ($gasAdjustmentLogs as $log) {
            $pid = (int) $log->produksi_id;
            if ($pid <= 0 || isset($spkRestoreInfoMap[$pid]) || !$log->produksi) {
                continue;
            }
            $spkRestoreInfoMap[$pid] = $this->produksiService->getInitialStateComparison(
                $log->produksi,
                $allLogsBySpk->get($pid, collect())
            );
        }

        $gasAdjustmentLogs->each(function ($log) use ($spkSequenceMap, $spkChronoCounters, $spkRestoreInfoMap) {
            $pid = (int) $log->produksi_id;
            $seq = $spkSequenceMap[(int) $log->adj_id] ?? 1;
            $total = $spkChronoCounters[$pid] ?? 1;
            $restoreInfo = $spkRestoreInfoMap[$pid] ?? null;

            $log->setAttribute('spk_adj_seq', $seq);
            $log->setAttribute('spk_adj_total', $total);
            $log->setAttribute('is_latest_for_spk', $seq === $total);
            $log->setAttribute('can_restore_initial', ($seq === $total) && (bool) ($restoreInfo['can_restore'] ?? false));
            $log->setAttribute('baseline_total_biaya', (float) ($restoreInfo['baseline_total_biaya'] ?? 0));
            $log->setAttribute('baseline_hpp_per_kg', (float) ($restoreInfo['baseline_hpp_per_kg'] ?? 0));
            $log->setAttribute(
                'entity_cd',
                $log->produksi
                    ? MstGudang::resolveRecordFilterCode($log->produksi->lokasi_pabrik, $log->produksi->gudang)
                    : 'MFI'
            );
        });

        $gasAdjustmentCount = $gasAdjustmentLogs->count();

        return view('produksi.cng.monitoring', compact(
            'year', 'month', 'activeTab', 'entitasOptions', 'pabrikFilter', 'report', 'prodDays', 'monthsList',
            'totalMmbtu', 'totalNm3', 'totalNilaiRp', 'totalWipKg', 'workDaysCount',
            'countTotalHari', 'countBaratHari', 'countTimurHari',
            'ratioMmbtuPerTonWip', 'avgMmbtuPerDay', 'avgNm3PerDay', 'avgNilaiPerDay',
            'defaultCngTarifUsd', 'tarifCngDefault', 'energiRates', 'fohRates', 'allTarif',
            'gasAdjustmentLogs', 'gasAdjustmentCount'
        ));
    }

    /**
     * Halaman Khusus Penyesuaian Pemakaian Gas CNG Harian & Balancing Bulanan.
     */
    public function adjustCngHarianPage(Request $request): View
    {
        $year = (int) $request->input('tahun', date('Y'));
        $month = (int) $request->input('bulan', date('n'));
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $rawPabrikReq = strtoupper(trim((string) $request->input('pabrik', 'ALL')));
        $pabrikFilter = ($rawPabrikReq === '' || $rawPabrikReq === 'ALL')
            ? 'ALL'
            : MstGudang::resolveRequestedEntityFilter($rawPabrikReq, $entitasOptions, true);

        $report = $this->produksiService->getMonthlyReport($year, $month, $pabrikFilter !== 'ALL' ? $pabrikFilter : null);
        $entityDayCounts = $report['entity_day_counts'] ?? [];
        foreach ($entitasOptions as $idx => $entOpt) {
            $entitasOptions[$idx]['day_count'] = (int) ($entityDayCounts[$entOpt['code']] ?? 0);
        }
        $fohRates = $this->tarifService->getFohRates();
        $energiRates = $this->tarifService->getEnergiLaborRates();
        $allTarif = $this->tarifService->getAllTarif();
        $defaultCngTarifUsd = (float) ($energiRates['cng_tarif_usd'] ?? 14.50);
        $tarifCngDefault = $energiRates['cng_tarif'] ?? round(14.50 * 18138, 2);

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return view('produksi.adjust-cng-harian', compact(
            'year', 'month', 'entitasOptions', 'pabrikFilter', 'report', 'fohRates', 'energiRates', 'tarifCngDefault', 'defaultCngTarifUsd', 'allTarif', 'monthsList'
        ));
    }

    /**
     * Simpan Penyesuaian Gas CNG Harian & Balancing ke Seluruh Lembar Produksi Terkait.
     */
    public function adjustCngHarianStore(Request $request): RedirectResponse
    {
        $request->validate([
            'tahun'      => 'required|integer|min:2020|max:2099',
            'bulan'      => 'required|integer|min:1|max:12',
            'days'       => 'required|array',
            'alasan_txt' => 'nullable|string|max:500',
        ]);

        try {
            $year = (int) $request->input('tahun');
            $month = (int) $request->input('bulan');
            $pabrik = $request->input('pabrik', 'ALL');
            $days = $request->input('days', []);
            $alasan = $request->input('alasan_txt', '');
            $userId = Auth::user()?->username ?? (Auth::user()?->name ?? 'SYSTEM');

            $result = $this->produksiService->adjustDailyCng($year, $month, $days, $alasan, $userId);

            $msg = "Berhasil menyesuaikan pemakaian Gas CNG untuk {$result['updated_days']} hari kerja ({$result['updated_records']} dokumen produksi).";
            if ($result['selisih_mmbtu'] != 0) {
                $sign = $result['selisih_mmbtu'] > 0 ? '+' : '';
                $msg .= " Selisih MMBTU: {$sign}" . number_format($result['selisih_mmbtu'], 4, ',', '.') . " MMBTU.";
            }
            if (($result['synced_journals'] ?? 0) > 0) {
                $msg .= " {$result['synced_journals']} jurnal harian HPP WIP ikut disinkronkan.";
            }

            return redirect()->route('produksi.cng-monitoring', [
                'tahun'  => $year,
                'bulan'  => $month,
                'tab'    => 'harian',
                'pabrik' => $pabrik,
            ])->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan penyesuaian gas harian: ' . $e->getMessage());
        }
    }

    /**
     * Kembalikan satu dokumen produksi (SPK) ke data awal (V0) sebelum penyesuaian.
     */
    public function restoreInitial(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_txt' => 'nullable|string|max:500',
            'return_tab' => 'nullable|string|in:audit,riwayat',
        ]);

        $targetProd = DatProduksiHdr::where('produksi_id', $id)
            ->where('deleted_st', false)
            ->firstOrFail();

        if ($request->user() && !$request->user()->canAccessLini($targetProd->lini_id, $targetProd->lini_produksi)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengembalikan data HPP lini produksi tersebut.');
        }

        try {
            $authUser = Auth::user();
            $username = $authUser?->username ?? ($authUser?->name ?? 'SYSTEM');
            $reason = (string) ($validated['alasan_txt'] ?? '');

            $result = $this->produksiService->restoreProductionToInitialState(
                $id,
                $reason,
                $username,
                $authUser
            );

            $msg = "Data SPK {$result['produksi_no']} berhasil dikembalikan ke data awal (Berita Acara: {$result['adj_no']}).";
            if (!empty($result['journal_synced'])) {
                $jurnalLabel = !empty($result['jurnal_no']) ? " ({$result['jurnal_no']})" : '';
                $msg .= " Jurnal Umum HPP WIP{$jurnalLabel} ikut disinkronkan ke nominal awal.";
            }

            $returnTab = $validated['return_tab'] ?? null;
            if ($returnTab === 'audit') {
                return redirect()->route('produksi.hpp.show', $id)
                    ->withFragment('audit')
                    ->with('success', $msg);
            }

            if ($returnTab === 'riwayat') {
                $prevUrl = url()->previous();
                if (str_contains($prevUrl, '/produksi/cng-monitoring')) {
                    $parsed = parse_url($prevUrl);
                    parse_str($parsed['query'] ?? '', $queryParams);
                    $queryParams['tab'] = 'riwayat';
                    $targetUrl = ($parsed['path'] ?? route('produksi.cng-monitoring', [], false))
                        . '?' . http_build_query($queryParams);

                    return redirect($targetUrl)->with('success', $msg);
                }

                return redirect()->route('produksi.cng-monitoring', ['tab' => 'riwayat'])
                    ->with('success', $msg);
            }

            return redirect()->back()->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal mengembalikan data awal: ' . $e->getMessage());
        }
    }

    /**
     * Verifikasi penerimaan fisik gudang per item hasil produksi WIP (Terima / Koreksi Timbangan / Revisi).
     */
    public function verifikasiItem(Request $request, int $id, int $outputId): RedirectResponse|JsonResponse
    {
        abort_unless(Auth::user()?->canVerifyProduksi(), 403, 'Anda tidak memiliki hak akses untuk memverifikasi hasil produksi ke gudang.');

        $validated = $request->validate([
            'aksi'            => 'nullable|in:VERIFIED,PENDING',
            'qty_terima'      => 'nullable|numeric|min:0',
            'grade_cd'        => 'nullable|in:RILIS,KW2,AFKIR',
            'catatan'         => 'nullable|string|max:500',
            'terbitkan_batch' => 'nullable|boolean',
            'batch_tgl'       => 'nullable|date',
            'exp_date'        => 'nullable|date',
        ]);
        $validated['terbitkan_batch'] = $request->boolean('terbitkan_batch', true);

        try {
            $verifierName = $this->resolveVerifierName();

            $produksi = $this->produksiService->verifikasiItem($id, $outputId, $validated, $verifierName);

            $aksi = $validated['aksi'] ?? 'VERIFIED';
            $msg = $aksi === 'PENDING'
                ? 'Status item kembali menunggu verifikasi gudang.'
                : 'Item hasil produksi berhasil diverifikasi dan ditambahkan ke stok gudang.';

            if ($request->wantsJson()) {
                return response()->json(['status' => 'success', 'message' => $msg, 'data' => $produksi]);
            }

            return redirect()->route('produksi.show', $id)->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Koreksi Grade hasil produksi WIP (otomatis pindahkan saldo stok & catat mutasi jika sudah terverifikasi).
     */
    public function koreksiGradeOutput(Request $request, int $id, int $outputId): RedirectResponse
    {
        abort_unless(
            Auth::user()?->canCreateProduksi() || Auth::user()?->canVerifyProduksi(),
            403,
            'Anda tidak memiliki hak akses untuk mengoreksi grade hasil produksi.'
        );

        $validated = $request->validate([
            'grade_cd' => ['required', 'string', 'in:RILIS,KW2,AFKIR'],
            'alasan'   => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $actorName = $this->resolveVerifierName();
            $res = $this->produksiService->koreksiGradeOutput(
                $id,
                $outputId,
                $validated['grade_cd'],
                $validated['alasan'],
                $actorName
            );

            $stokInfo = !empty($res['stock_moved'])
                ? ' Saldo stok gudang & kartu stok otomatis dipindahkan.'
                : '';

            return redirect()->route('produksi.show', $id)->with(
                'success',
                "Grade {$res['barang_nm']} berhasil dikoreksi dari {$res['old_grade']} menjadi {$res['new_grade']}.{$stokInfo}"
            );
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Verifikasi sekaligus semua item output WIP yang masih menunggu verifikasi pada 1 dokumen produksi.
     */
    public function verifikasiSemua(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless(Auth::user()?->canVerifyProduksi(), 403, 'Anda tidak memiliki hak akses untuk memverifikasi hasil produksi ke gudang.');

        $validated = $request->validate([
            'catatan'            => 'nullable|string|max:500',
            'terbitkan_batch'    => 'nullable|boolean',
            'batch_tgl'          => 'nullable|date',
            'exp_date'           => 'nullable|date',
            'items'              => 'nullable|array',
            'items.*.qty_terima' => 'nullable|numeric|min:0',
            'items.*.grade_cd'   => 'nullable|in:RILIS,KW2,AFKIR',
        ]);

        try {
            $verifierName = $this->resolveVerifierName();
            $terbitkanBatch = $request->boolean('terbitkan_batch', true);

            $produksi = $this->produksiService->verifikasiSemua(
                $id,
                $verifierName,
                $validated['catatan'] ?? null,
                $terbitkanBatch,
                $validated['batch_tgl'] ?? null,
                $validated['exp_date'] ?? null,
                $validated['items'] ?? []
            );
            $msg = 'Seluruh item hasil produksi berhasil diverifikasi dan dimasukkan ke stok gudang.';

            if ($request->wantsJson()) {
                return response()->json(['status' => 'success', 'message' => $msg, 'data' => $produksi]);
            }

            return redirect()->route('produksi.show', $id)->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function resolveVerifierName(): string
    {
        $user = Auth::user();
        return $user?->name
            ?: ($user?->nama_lengkap
            ?: ($user?->karyawan?->karyawan_nm
            ?: ($user?->username ?: 'PETUGAS GUDANG')));
    }

    /**
     * Form Input Hasil Produksi WIP Lapangan (Mobile-First untuk Operator HP di Area Masak).
     */
    public function mobileCreate(): View
    {
        $gudangList = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm')
            ->get();

        $liniList = MstLiniProduksi::where('deleted_st', false)
            ->where('active_st', true)
            ->onlyWip()
            ->orderBy('lini_id', 'asc')
            ->get();

        $pakaiQuery = DatPakaiHdr::with(['gudang', 'gudangTujuan', 'lini', 'details.barang.satuanDasar'])
            ->where('deleted_st', false)
            ->whereIn('status_st', ['POSTED', 'DRAFT'])
            ->whereDoesntHave('produksi');
        MstLiniProduksi::applyBppbCategoryScope($pakaiQuery, 'WIP');
        $pakaiList = $pakaiQuery
            ->orderByDesc('pakai_tgl')
            ->limit(30)
            ->get();

        $barangHasilList = MstBarang::active()
            ->whereHas('jenisBarang', fn($j) => $j->whereIn('jenis_barang_cd', ['WIP', 'FG']))
            ->where(function ($q) {
                $q->where('barang_cd', 'LIKE', 'WIP%')
                  ->orWhere('kategori_output_cd', 'EKSPOR')
                  ->orWhere('barang_cd', 'LIKE', 'FG-E%');
            })
            ->where(function ($q) {
                $q->where('barang_cd', 'NOT LIKE', 'FG-JB%')
                  ->where('barang_cd', 'NOT LIKE', 'FG-MX%')
                  ->where('barang_cd', 'NOT LIKE', 'FG-XX%')
                  ->where('barang_cd', 'NOT LIKE', 'FG-NA%');
            })
            ->with(['satuanDasar', 'satuanBesar'])
            ->orderBy('barang_nm')
            ->get();

        return view('produksi.mobile', compact(
            'gudangList',
            'liniList',
            'pakaiList',
            'barangHasilList'
        ));
    }

    /**
     * Halaman Riwayat Setoran Hasil Produksi WIP (Mobile).
     */
    public function mobileRiwayat(Request $request): View
    {
        $tanggal = $request->input('tanggal');
        $search = trim((string) $request->input('search', ''));

        $query = DatProduksiHdr::with(['outputs.barang', 'gudang', 'pemakaianBahan'])
            ->where('deleted_st', false)
            ->orderByDesc('produksi_tgl')
            ->orderByDesc('produksi_id');

        if (!empty($tanggal)) {
            $query->whereDate('produksi_tgl', $tanggal);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('produksi_no', 'ILIKE', "%{$search}%")
                  ->orWhere('lini_produksi', 'ILIKE', "%{$search}%");
            });
        }

        $riwayatList = $query->paginate(5)->withQueryString();

        $creatorIds = $riwayatList->getCollection()
            ->pluck('created_by')
            ->filter(fn($v) => is_numeric($v))
            ->unique()
            ->values();
        $creatorMap = $creatorIds->isNotEmpty()
            ? \App\Models\User::whereIn('id', $creatorIds)->pluck('name', 'id')
            : collect();

        return view('produksi.mobile-riwayat', compact('riwayatList', 'tanggal', 'search', 'creatorMap'));
    }

    /**
     * AJAX Cek Duplikat Input Produksi (Tanggal + Lokasi Pabrik + Lini Produksi yang sama).
     */
    public function mobileCheckDuplicate(Request $request): JsonResponse
    {
        $tgl = $request->query('produksi_tgl');
        $pabrik = strtoupper(trim((string) $request->query('lokasi_pabrik', 'MFI')));
        $lini = trim((string) $request->query('lini_produksi', ''));

        if (empty($tgl) || empty($lini)) {
            return response()->json(['exists' => false, 'matches' => []]);
        }

        $matches = DatProduksiHdr::where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->whereDate('produksi_tgl', $tgl)
            ->where(function ($q) use ($pabrik) {
                if (in_array($pabrik, ['BMB', 'TIMUR'])) {
                    $q->whereIn('lokasi_pabrik', ['BMB', 'TIMUR', 'CV-BMB']);
                } else {
                    $q->whereIn('lokasi_pabrik', ['MFI', 'BARAT'])->orWhereNull('lokasi_pabrik');
                }
            })
            ->whereRaw('LOWER(TRIM(lini_produksi)) = ?', [strtolower($lini)])
            ->orderByDesc('produksi_id')
            ->get(['produksi_id', 'produksi_no', 'shift_cd', 'total_wip_qty', 'status_cd']);

        return response()->json([
            'exists'  => $matches->isNotEmpty(),
            'matches' => $matches->map(fn($m) => [
                'produksi_no'   => $m->produksi_no,
                'shift_cd'      => $m->shift_cd ?: '-',
                'total_wip_qty' => number_format((float) $m->total_wip_qty, 2, ',', '.'),
                'status_cd'     => $m->status_cd,
            ])->values(),
        ]);
    }

    /**
     * Auto-Match SPK Masak / BPPB (DRAFT atau POSTED) berdasarkan Tanggal + Shift + Lokasi Pabrik + Lini Produksi.
     */
    public function mobileMatchSpk(Request $request): \Illuminate\Http\JsonResponse
    {
        $tanggal = $request->input('tanggal');
        $shift = strtoupper(trim((string) $request->input('shift_cd', '')));
        $pabrikRaw = strtoupper(trim((string) $request->input('lokasi_pabrik', 'MFI')));
        $pabrik = in_array($pabrikRaw, ['BMB', 'TIMUR'], true) ? 'BMB' : 'MFI';
        $liniNama = trim((string) $request->input('lini_produksi', ''));

        if (empty($tanggal) || !in_array($shift, ['A', 'B'], true) || empty($liniNama)) {
            return response()->json(['count' => 0, 'matched' => []]);
        }

        $liniModel = MstLiniProduksi::where('deleted_st', false)
            ->where('lini_nm', $liniNama)
            ->first();
        $liniId = $liniModel?->lini_id;
        $shortLini = trim(preg_replace('/^PRODUKSI\s+/i', '', $liniNama));

        $candidates = DatPakaiHdr::with(['gudang', 'gudangTujuan', 'lini', 'details.barang.satuanDasar'])
            ->where('deleted_st', false)
            ->whereIn('status_st', ['DRAFT', 'POSTED'])
            ->whereDoesntHave('produksi')
            ->where(fn ($q) => MstLiniProduksi::applyBppbCategoryScope($q, 'WIP'))
            ->whereDate('pakai_tgl', $tanggal)
            ->where('shift_cd', $shift)
            ->where(function ($q) use ($liniId, $liniNama, $shortLini) {
                if ($liniId) {
                    $q->where('lini_id', $liniId)
                      ->orWhere('tujuan_pemakaian', 'ILIKE', "%{$liniNama}%");
                } else {
                    $q->where('tujuan_pemakaian', 'ILIKE', "%{$liniNama}%");
                }
                if ($shortLini !== '' && strcasecmp($shortLini, $liniNama) !== 0) {
                    $q->orWhere('tujuan_pemakaian', 'ILIKE', "%{$shortLini}%");
                }
            })
            ->where(function ($q) use ($pabrik) {
                if ($pabrik === 'BMB') {
                    $q->whereIn('lokasi_pabrik', ['BMB', 'TIMUR'])
                      ->orWhereHas('gudangTujuan', fn($g) => $g->where('gudang_cd', 'ILIKE', '%BMB%')->orWhere('gudang_nm', 'ILIKE', '%BAHTERA%'))
                      ->orWhere('pakai_no', 'ILIKE', '%BMB%');
                } else {
                    $q->where(function ($sub) {
                        $sub->whereIn('lokasi_pabrik', ['MFI', 'BARAT'])
                            ->orWhereNull('lokasi_pabrik');
                    })
                    ->whereDoesntHave('gudangTujuan', fn($g) => $g->where('gudang_cd', 'ILIKE', '%BMB%')->orWhere('gudang_nm', 'ILIKE', '%BAHTERA%'))
                    ->where('pakai_no', 'NOT ILIKE', '%BMB%');
                }
            })
            ->orderByDesc('pakai_id')
            ->get();

        $matched = $candidates->map(function ($pk) use ($pabrik) {
            return [
                'pakai_id'         => $pk->pakai_id,
                'pakai_no'         => $pk->pakai_no,
                'pakai_tgl'        => $pk->pakai_tgl ? $pk->pakai_tgl->format('d/m/Y') : '-',
                'shift_cd'         => $pk->shift_cd ?: '-',
                'lokasi_pabrik'    => $pk->lokasi_pabrik ?: $pabrik,
                'status_st'        => $pk->status_st,
                'status_label'     => $pk->status_label,
                'gudang_tujuan_id' => $pk->gudang_tujuan_id ?: $pk->gudang_id,
                'gudang_tujuan_nm' => $pk->gudangTujuan?->gudang_nm ?? $pk->gudang?->gudang_nm ?? '-',
                'tujuan_pemakaian' => $pk->tujuan_pemakaian,
                'items'            => ($pk->details ?? collect())->map(function ($d) {
                    $q = (float) ($d->qty_keluar ?? ($d->pakai_qty ?? ($d->qty ?? 0)));
                    $sat = strtoupper($d->satuan_cd ?? ($d->barang?->satuanDasar?->satuan_cd ?? ''));
                    return [
                        'nama' => $d->barang?->barang_nm ?? '-',
                        'qty'  => number_format($q, fmod($q, 1) === 0.0 ? 0 : 2, ',', '.'),
                        'sat'  => $sat,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'count'   => $matched->count(),
            'matched' => $matched,
        ]);
    }

    /**
     * Simpan Input Hasil Produksi WIP dari Halaman Mobile Operator (Status PENDING_VERIF).
     */
    public function mobileStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'produksi_tgl'              => 'required|date',
            'gudang_id'                 => 'required|exists:mst_gudang,gudang_id',
            'lini_produksi'             => 'required|string|max:100',
            'lokasi_pabrik'             => 'required|string|max:50',
            'shift_cd'                  => 'required|string|in:A,B,a,b',
            'pakai_id'                  => 'required|exists:dat_pakai_hdr,pakai_id',
            'catatan'                   => 'nullable|string|max:500',
            'output_items'              => 'required|array|min:1',
            'output_items.*.barang_id'  => 'required|exists:mst_barang,barang_id',
            'output_items.*.qty_kg'     => 'required|numeric|min:0.01',
            'output_items.*.qty_hasil'  => 'nullable|numeric|min:0.01',
            'output_items.*.satuan_cd'  => 'nullable|string|max:30',
            'output_items.*.grade_cd'   => 'nullable|string|in:RILIS,KW1,KW2,HOLD,AFKIR',
        ], [
            'pakai_id.required' => 'SPK Masak / BPPB dari Gudang belum ditemukan untuk Tanggal, Shift, Lokasi Pabrik, dan Lini ini.',
        ]);

        try {
            $pakai = DatPakaiHdr::where('deleted_st', false)
                ->where('pakai_id', (int) $validated['pakai_id'])
                ->first();
            if (!$pakai) {
                throw new Exception('Dokumen SPK Masak / BPPB tidak ditemukan atau sudah dihapus.');
            }
            $alreadyUsed = DatProduksiHdr::where('deleted_st', false)
                ->where('pakai_id', $pakai->pakai_id)
                ->exists();
            if ($alreadyUsed) {
                throw new Exception("SPK Masak / BPPB [{$pakai->pakai_no}] sudah pernah digunakan untuk setoran hasil produksi.");
            }
            $reqTgl = \Carbon\Carbon::parse($validated['produksi_tgl'])->format('Y-m-d');
            $pakaiTgl = $pakai->pakai_tgl ? $pakai->pakai_tgl->format('Y-m-d') : null;
            if ($pakaiTgl && $pakaiTgl !== $reqTgl) {
                throw new Exception("Tanggal produksi ({$reqTgl}) tidak cocok dengan tanggal BPPB [{$pakai->pakai_no}] ({$pakaiTgl}).");
            }
            $reqShift = strtoupper((string) $validated['shift_cd']);
            if (!empty($pakai->shift_cd) && strtoupper((string) $pakai->shift_cd) !== $reqShift) {
                throw new Exception("Shift ({$reqShift}) tidak cocok dengan Shift BPPB [{$pakai->pakai_no}] ({$pakai->shift_cd}).");
            }

            $data = $validated;
            $data['status_cd'] = 'PENDING_VERIF';
            $data['batch_option'] = 'exclude'; // Batch otomatis terbit saat diverifikasi oleh gudang
            foreach ($data['output_items'] as &$item) {
                $item['qty_hasil'] = !empty($item['qty_hasil']) ? $item['qty_hasil'] : $item['qty_kg'];
                $item['satuan_cd'] = $item['satuan_cd'] ?: 'KG';
            }
            unset($item);

            $produksi = $this->produksiService->store($data);

            return redirect()
                ->route('produksi.mobile')
                ->with('success', "Setoran WIP [{$produksi->produksi_no}] berhasil dicatat dan dikirim ke antrean Verifikasi Gudang.");
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan setoran produksi: ' . $e->getMessage());
        }
    }
}


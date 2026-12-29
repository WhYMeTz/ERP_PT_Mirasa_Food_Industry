<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\DatKasKeluarHdr;
use App\Models\Akuntansi\MstCoa;
use App\Models\Keuangan\MstKasBank;
use App\Models\Keuangan\MstKategoriPengeluaran;
use App\Models\MasterData\MstKaryawan;
use App\Services\Keuangan\KasBankService;
use App\Services\Keuangan\KasKeluarService;
use App\Services\Akuntansi\PengaturanJurnalService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KasKeluarController extends Controller
{
    public function __construct(
        protected KasKeluarService $kasKeluarService,
        protected KasBankService $kasBankService
    ) {}

    /**
     * Daftar Riwayat Pengeluaran Kas Operasional Pabrik (BKK Non-Tagihan)
     */
    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $rawStatus = strtoupper(trim((string) $request->input('status_cd', '')));
        $statusCd = in_array($rawStatus, ['DRAFT', 'POSTED', 'VOID'], true) ? $rawStatus : '';

        $filters = [
            'kas_bank_id'  => $request->input('kas_bank_id'),
            'kategori'     => $request->input('kategori'),
            'status_cd'    => $statusCd,
            'metode_bayar' => $request->input('metode_bayar'),
            'search'       => $request->input('search'),
            'tgl_mulai'    => $request->input('tgl_mulai'),
            'tgl_selesai'  => $request->input('tgl_selesai'),
            'per_page'     => $perPage,
        ];

        $hasActiveBkkFilter = trim((string) ($filters['search'] ?? '')) !== ''
            || $statusCd !== ''
            || !empty($filters['kategori'])
            || !empty($filters['kas_bank_id'])
            || !empty($filters['metode_bayar'])
            || !empty($filters['tgl_mulai'])
            || !empty($filters['tgl_selesai']);

        $isAjaxRequest = $request->boolean('ajax_refresh') || $request->ajax() || $request->wantsJson();
        // Strip internal AJAX marker before paginator generates query strings.
        if ($request->query->has('ajax_refresh')) {
            $request->query->remove('ajax_refresh');
        }

        $operasionalList = $this->kasKeluarService->getKasKeluarListPaginated($filters, $perPage);

        $statusAgg = DatKasKeluarHdr::where('deleted_st', false)
            ->selectRaw("
                COUNT(*) AS total_all,
                SUM(CASE WHEN status_cd = 'DRAFT' THEN 1 ELSE 0 END) AS total_draft,
                SUM(CASE WHEN status_cd = 'POSTED' THEN 1 ELSE 0 END) AS total_posted,
                SUM(CASE WHEN status_cd = 'VOID' THEN 1 ELSE 0 END) AS total_void,
                COALESCE(SUM(CASE WHEN status_cd IN ('DRAFT', 'POSTED') THEN total_keluar ELSE 0 END), 0) AS sum_operasional
            ")
            ->first();

        $countOperasional = (int) ($statusAgg->total_all ?? 0);
        $countDraft       = (int) ($statusAgg->total_draft ?? 0);
        $countPosted      = (int) ($statusAgg->total_posted ?? 0);
        $countVoid        = (int) ($statusAgg->total_void ?? 0);
        $totalOperasional = (float) ($statusAgg->sum_operasional ?? 0);

        $statusCounts = [
            'all'    => $countOperasional,
            'draft'  => $countDraft,
            'posted' => $countPosted,
            'void'   => $countVoid,
        ];

        if ($isAjaxRequest) {
            $html = view('keuangan.kas_keluar.partials.table-content', compact(
                'operasionalList',
                'filters',
                'perPage',
                'hasActiveBkkFilter'
            ))->render();

            return response()->json([
                'status'        => 'success',
                'html'          => $html,
                'total'         => $operasionalList->total(),
                'status_counts' => $statusCounts,
                'has_filter'    => $hasActiveBkkFilter,
            ]);
        }

        $kasBanks = $this->kasBankService->getAllKasBank();

        $kategoriMasterList = MstKategoriPengeluaran::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('nama_kategori')
            ->get();

        $kategoriList = [
            'BIAYA_OPERASIONAL'     => 'Biaya Operasional Umum',
            'LISTRIK_AIR'           => 'Listrik & Air',
            'BBM_TRANSPORT'         => 'BBM / Solar / Transport',
            'PEMELIHARAAN_MESIN'    => 'Pemeliharaan & Servis Mesin',
            'PERLENGKAPAN_ATK'      => 'Perlengkapan & ATK',
            'KONSUMSI_RUMAH_TANGGA' => 'Konsumsi & Rumah Tangga',
            'RISET_QC'              => 'Riset & Pengujian QC',
            'PENGIRIMAN_EKSPEDISI'  => 'Pengiriman & Ekspedisi',
            'GAJI_UPAH_HARIAN'      => 'Upah / Gaji Harian',
            'LAINNYA'               => 'Lainnya',
        ];

        return view('keuangan.kas_keluar.index', compact(
            'operasionalList',
            'kasBanks',
            'filters',
            'perPage',
            'hasActiveBkkFilter',
            'countOperasional',
            'countDraft',
            'countPosted',
            'countVoid',
            'totalOperasional',
            'statusCounts',
            'kategoriMasterList',
            'kategoriList'
        ));
    }

    /**
     * Form Input Pengeluaran Kas / Biaya Operasional Baru (BKK Operasional)
     */
    public function create(Request $request): View
    {
        $pengaturanJurnalService = app(PengaturanJurnalService::class);

        $kasBanks = MstKasBank::with('coa')
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('tipe_akun', 'asc')
            ->orderBy('nama_akun', 'asc')
            ->get();

        // Fallback COA Kas/Bank default (BKK_AKUN_KAS_DEFAULT) agar preview jurnal identik dengan KasKeluarService
        $defaultKasCoa = null;
        $fallbackKasCoaId = $pengaturanJurnalService->getCoaId('BKK_AKUN_KAS_DEFAULT');
        if ($fallbackKasCoaId) {
            $defaultKasCoa = MstCoa::where('deleted_st', false)->find($fallbackKasCoaId);
        }
        if (!$defaultKasCoa) {
            $fallbackKasKode = $pengaturanJurnalService->getCoaKode('BKK_AKUN_KAS_DEFAULT', '1104');
            $defaultKasCoa = MstCoa::where('deleted_st', false)->where('kode_akun', $fallbackKasKode)->first()
                ?? MstCoa::where('deleted_st', false)->where('kode_akun', '1100')->first();
        }

        // Fallback COA Beban default (BKK_AKUN_BEBAN_DEFAULT)
        $defaultBebanCoa = null;
        $fallbackBebanCoaId = $pengaturanJurnalService->getCoaId('BKK_AKUN_BEBAN_DEFAULT');
        if ($fallbackBebanCoaId) {
            $defaultBebanCoa = MstCoa::where('deleted_st', false)->find($fallbackBebanCoaId);
        }
        if (!$defaultBebanCoa) {
            $fallbackBebanKode = $pengaturanJurnalService->getCoaKode('BKK_AKUN_BEBAN_DEFAULT', '6108');
            $defaultBebanCoa = MstCoa::where('deleted_st', false)->where('kode_akun', $fallbackBebanKode)->first()
                ?? MstCoa::where('deleted_st', false)->where('kode_akun', '6110')->first();
        }

        $kasBanksPayload = $kasBanks->map(static function (MstKasBank $kb) use ($defaultKasCoa): array {
            $resolvedCoa = null;
            if ($kb->coa && !$kb->coa->deleted_st) {
                $resolvedCoa = $kb->coa;
            } elseif (!empty($kb->coa_id)) {
                $resolvedCoa = MstCoa::where('deleted_st', false)->find((int) $kb->coa_id);
            }

            if (!$resolvedCoa) {
                $kodeKas = trim($kb->getCoaKodeAkun());
                if ($kodeKas !== '') {
                    $resolvedCoa = MstCoa::where('deleted_st', false)->where('kode_akun', $kodeKas)->first();
                }
            }

            if (!$resolvedCoa) {
                $resolvedCoa = $defaultKasCoa;
            }

            return [
                'kas_bank_id'    => $kb->kas_bank_id,
                'nama_akun'      => $kb->nama_akun,
                'tipe_akun'      => $kb->tipe_akun,
                'saldo_berjalan' => (float) $kb->saldo_berjalan,
                'coa_id'         => $resolvedCoa?->coa_id,
                'coa_kode'       => $resolvedCoa?->kode_akun ?? '',
                'coa_nama'       => $resolvedCoa?->nama_akun ?? '',
            ];
        })->values();

        $defaultKasCoaPayload = $defaultKasCoa ? [
            'coa_id'    => $defaultKasCoa->coa_id,
            'kode_akun' => $defaultKasCoa->kode_akun,
            'nama_akun' => $defaultKasCoa->nama_akun,
        ] : null;

        $defaultBebanCoaPayload = $defaultBebanCoa ? [
            'coa_id'    => $defaultBebanCoa->coa_id,
            'kode_akun' => $defaultBebanCoa->kode_akun,
            'nama_akun' => $defaultBebanCoa->nama_akun,
        ] : null;

        $bkkTemplateKet = $pengaturanJurnalService->getTemplate('BKK_TEMPLATE_KET', '{uraian}');

        $coaList = MstCoa::active()
            ->orderBy('kode_akun', 'asc')
            ->get();

        $coaListPayload = $coaList->map(static function (MstCoa $coa): array {
            return [
                'coa_id'        => $coa->coa_id,
                'kode_akun'     => $coa->kode_akun,
                'nama_akun'     => $coa->nama_akun,
                'kategori_akun' => $coa->kategori_akun,
            ];
        })->values();

        $expenseCoas = MstCoa::where('deleted_st', false)
            ->where('active_st', true)
            ->where(function ($q) {
                $q->where('kategori_akun', 'BEBAN')
                  ->orWhere('kode_akun', 'like', '6%')
                  ->orWhere('kode_akun', '5301');
            })
            ->orderBy('kode_akun', 'asc')
            ->get();

        $karyawanList = MstKaryawan::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('karyawan_nm')
            ->get(['karyawan_id', 'karyawan_nm', 'departemen_cd', 'jabatan_nm']);

        $kategoriMasterList = MstKategoriPengeluaran::with('coaDefault')
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('nama_kategori')
            ->get();

        $kategoriList = [
            'LISTRIK_AIR'           => 'Listrik & Air',
            'BBM_TRANSPORT'         => 'BBM / Solar',
            'PEMELIHARAAN_MESIN'    => 'Servis Mesin',
            'PERLENGKAPAN_ATK'      => 'ATK & Kardus',
            'KONSUMSI_RUMAH_TANGGA' => 'Makan / Dapur',
            'RISET_QC'              => 'Riset & Pengujian QC',
            'PENGIRIMAN_EKSPEDISI'  => 'Ekspedisi',
            'BIAYA_OPERASIONAL'     => 'Operasional Lainnya',
        ];

        $defaultKategori = $request->input('kategori', 'BIAYA_OPERASIONAL');
        $suggestedBkkNo  = $this->kasKeluarService->generateBkkNo();

        return view('keuangan.kas_keluar.create', compact(
            'kasBanks',
            'kasBanksPayload',
            'defaultKasCoaPayload',
            'defaultBebanCoaPayload',
            'bkkTemplateKet',
            'coaList',
            'coaListPayload',
            'expenseCoas',
            'karyawanList',
            'kategoriMasterList',
            'kategoriList',
            'defaultKategori',
            'suggestedBkkNo'
        ));
    }

    /**
     * Simpan Transaksi Pengeluaran Kas Operasional (Tahap 1 Kasir)
     */
    public function store(Request $request): RedirectResponse
    {
        // Auto-detect tipe_penerima jika tidak dikirim eksplisit
        if (!$request->filled('tipe_penerima')) {
            $request->merge([
                'tipe_penerima' => $request->filled('pemohon_karyawan_id') ? 'KARYAWAN' : 'PIHAK_KETIGA',
            ]);
        }

        // Auto-fill nama penerima jika kasir memilih reimbursement/kasbon karyawan
        if ($request->input('tipe_penerima') === 'KARYAWAN' && $request->filled('pemohon_karyawan_id') && !$request->filled('penerima_nama')) {
            $karyawan = MstKaryawan::find($request->input('pemohon_karyawan_id'));
            if ($karyawan) {
                $request->merge(['penerima_nama' => $karyawan->karyawan_nm]);
            }
        }

        // Auto-sync kategori_id dan kategori_pengeluaran
        if ($request->filled('kategori_id') && !$request->filled('kategori_pengeluaran')) {
            $kat = MstKategoriPengeluaran::find($request->input('kategori_id'));
            if ($kat) {
                $request->merge(['kategori_pengeluaran' => $kat->kode_kategori]);
            }
        } elseif ($request->filled('kategori_pengeluaran') && !$request->filled('kategori_id')) {
            $kat = MstKategoriPengeluaran::where('kode_kategori', $request->input('kategori_pengeluaran'))->first();
            if ($kat) {
                $request->merge(['kategori_id' => $kat->kategori_id]);
            }
        }

        $request->validate([
            'bkk_no'               => 'nullable|string|max:100',
            'tgl_keluar'           => 'required|date',
            'kas_bank_id'          => 'required|exists:mst_kas_bank,kas_bank_id',
            'coa_id'               => 'nullable|integer|exists:mst_coa,coa_id',
            'pemohon_karyawan_id'  => 'nullable|exists:mst_karyawan,karyawan_id',
            'departemen_pemohon'   => 'nullable|string|max:50',
            'tipe_penerima'        => 'required|in:KARYAWAN,PIHAK_KETIGA',
            'kategori_id'          => 'nullable|exists:mst_kategori_pengeluaran,kategori_id',
            'kategori_pengeluaran' => 'nullable|string|max:50',
            'penerima_nama'        => 'required|string|max:150',
            'metode_bayar'         => 'required|in:CASH,TRANSFER,GIRO,LAINNYA',
            'no_referensi_bank'    => 'nullable|string|max:100',
            'catatan'              => 'nullable|string|max:500',
            'items'                => 'required|array|min:1',
            'items.*.uraian'       => 'required|string|max:255',
            'items.*.nominal'      => 'nullable|numeric|min:0',
            'items.*.harga_satuan' => 'nullable|numeric|min:0',
            'items.*.coa_id'       => 'nullable|exists:mst_coa,coa_id',
            'items.*.qty'          => 'nullable|numeric|min:0.01',
            'items.*.satuan'       => 'nullable|string|max:20',
        ], [
            'penerima_nama.required' => 'Nama penerima / pihak yang dibayar wajib diisi.',
            'kas_bank_id.required'   => 'Pilih akun kas atau rekening bank sumber dana.',
            'coa_id.exists'          => 'Akun COA beban yang dipilih tidak ditemukan di Master Data COA.',
            'items.required'         => 'Minimal harus ada 1 rincian pengeluaran.',
            'items.*.uraian.required'=> 'Uraian pengeluaran wajib diisi.',
            'tipe_penerima.required' => 'Pilih tipe penerima dana (Karyawan / Pihak Ketiga).',
        ]);

        try {
            $user = Auth::user();
            $bkk = $this->kasKeluarService->storeKasKeluar($request->all(), $user);

            return redirect()->route('keuangan.kas_keluar.show', $bkk->bkk_id)
                ->with('success', "Kas Keluar {$bkk->bkk_no} berhasil dicatat. Saldo kas/bank terpotong dan Jurnal Umum GL otomatis diterbitkan (POSTED).");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mencatat pengeluaran kas: ' . $e->getMessage());
        }
    }

    /**
     * Tampilan Detail Voucher Bukti Kas Keluar (BKK) Resmi & Siap Cetak
     */
    public function show(int $id): View
    {
        $bkk = $this->kasKeluarService->getById($id);

        return view('keuangan.kas_keluar.show', compact('bkk'));
    }

    /**
     * Batalkan / Void Transaksi Bukti Kas Keluar
     */
    public function void(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'alasan_void' => 'required|string|min:5|max:255',
        ], [
            'alasan_void.required' => 'Alasan pembatalan (void) wajib diisi.',
            'alasan_void.min'      => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        try {
            $user = Auth::user();
            $bkk = $this->kasKeluarService->voidKasKeluar($id, $request->input('alasan_void'), $user);

            $targetRoute = match ($request->input('redirect_to')) {
                'index'      => route('keuangan.kas_keluar.index'),
                'verifikasi' => route('keuangan.verifikasi_jurnal.index'),
                default      => route('keuangan.kas_keluar.show', $bkk->bkk_id),
            };

            return redirect($targetRoute)
                ->with('success', "Voucher BKK {$bkk->bkk_no} berhasil DIBATALKAN (VOID). Saldo kas telah dikembalikan.");
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal membatalkan transaksi: ' . $e->getMessage());
        }
    }
}

<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\MstCoa;
use App\Models\Keuangan\MstKasBank;
use App\Models\Keuangan\MstKategoriPenerimaan;
use App\Models\MasterData\MstCustomer;
use App\Models\MasterData\MstKaryawan;
use App\Services\Keuangan\KasMasukService;
use App\Services\Akuntansi\PengaturanJurnalService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KasMasukController extends Controller
{
    protected KasMasukService $kasMasukService;

    public function __construct(KasMasukService $kasMasukService)
    {
        $this->kasMasukService = $kasMasukService;
    }

    /**
     * Halaman Indeks Daftar Bukti Kas Masuk (BKM)
     */
    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $statusInput = strtoupper(trim((string) $request->input('status', 'ALL')));
        if (!in_array($statusInput, ['ALL', 'DRAFT', 'POSTED', 'VOID'], true)) {
            $statusInput = 'ALL';
        }

        $filters = [
            'status'        => $statusInput,
            'kas_bank_id'   => $request->input('kas_bank_id'),
            'kategori'      => $request->input('kategori'),
            'metode_terima' => $request->input('metode_terima'),
            'search'        => $request->input('search'),
            'tgl_mulai'     => $request->input('tgl_mulai'),
            'tgl_selesai'   => $request->input('tgl_selesai'),
            'per_page'      => $perPage,
        ];

        $hasActiveBkmFilter = trim((string) ($filters['search'] ?? '')) !== ''
            || $statusInput !== 'ALL'
            || !empty($filters['kategori'])
            || !empty($filters['kas_bank_id'])
            || !empty($filters['metode_terima'])
            || !empty($filters['tgl_mulai'])
            || !empty($filters['tgl_selesai']);

        $isAjaxRequest = $request->boolean('ajax_refresh') || $request->ajax() || $request->wantsJson();
        // Strip internal AJAX marker before pagination builds query strings.
        if ($request->query->has('ajax_refresh')) {
            $request->query->remove('ajax_refresh');
        }

        $bkmList = $this->kasMasukService->getKasMasukListPaginated($filters, $perPage);
        $statusCounts = $this->kasMasukService->getStatusCounts();

        if ($isAjaxRequest) {
            $html = view('keuangan.kas_masuk.partials.table-content', compact(
                'bkmList',
                'filters',
                'perPage',
                'hasActiveBkmFilter'
            ))->render();

            return response()->json([
                'status'        => 'success',
                'html'          => $html,
                'total'         => $bkmList->total(),
                'status_counts' => $statusCounts,
                'has_filter'    => $hasActiveBkmFilter,
            ]);
        }

        $kpi = $this->kasMasukService->getKpiMetrics();
        $kasBanks = MstKasBank::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('nama_akun', 'asc')
            ->get();
        $kategoriPenerimaanList = MstKategoriPenerimaan::active()
            ->orderBy('nama_kategori', 'asc')
            ->get();

        return view('keuangan.kas_masuk.index', compact(
            'bkmList',
            'kpi',
            'statusCounts',
            'kasBanks',
            'kategoriPenerimaanList',
            'filters',
            'perPage',
            'hasActiveBkmFilter'
        ));
    }

    /**
     * Form Input Penerimaan Kas / Bank Baru (BKM)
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

        // Resolve fallback COA Kas/Bank default (BKM_AKUN_KAS_DEFAULT) agar preview jurnal identik dengan KasMasukService
        $defaultKasCoa = null;
        $fallbackKasCoaId = $pengaturanJurnalService->getCoaId('BKM_AKUN_KAS_DEFAULT');
        if ($fallbackKasCoaId) {
            $defaultKasCoa = MstCoa::where('deleted_st', false)->find($fallbackKasCoaId);
        }
        if (!$defaultKasCoa) {
            $fallbackKasKode = $pengaturanJurnalService->getCoaKode('BKM_AKUN_KAS_DEFAULT', '1103');
            $defaultKasCoa = MstCoa::where('deleted_st', false)->where('kode_akun', $fallbackKasKode)->first()
                ?? MstCoa::where('deleted_st', false)->where('kode_akun', '1100')->first();
        }

        // Resolve fallback COA Kredit default (BKM_AKUN_KREDIT_DEFAULT)
        $defaultKreditCoa = null;
        $fallbackKreditCoaId = $pengaturanJurnalService->getCoaId('BKM_AKUN_KREDIT_DEFAULT');
        if ($fallbackKreditCoaId) {
            $defaultKreditCoa = MstCoa::where('deleted_st', false)->find($fallbackKreditCoaId);
        }
        if (!$defaultKreditCoa) {
            $fallbackKreditKode = $pengaturanJurnalService->getCoaKode('BKM_AKUN_KREDIT_DEFAULT', '6114');
            $defaultKreditCoa = MstCoa::where('deleted_st', false)->where('kode_akun', $fallbackKreditKode)->first()
                ?? MstCoa::where('deleted_st', false)->where('kode_akun', '4100')->first();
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

        $defaultKreditCoaPayload = $defaultKreditCoa ? [
            'coa_id'    => $defaultKreditCoa->coa_id,
            'kode_akun' => $defaultKreditCoa->kode_akun,
            'nama_akun' => $defaultKreditCoa->nama_akun,
        ] : null;

        $bkmTemplateKet = $pengaturanJurnalService->getTemplate('BKM_TEMPLATE_KET', '{uraian}');

        $kategoriPenerimaanList = MstKategoriPenerimaan::active()
            ->with('coaDefault')
            ->orderBy('kategori_id', 'asc')
            ->get();

        $coaList = MstCoa::active()
            ->orderBy('kode_akun', 'asc')
            ->get();

        $karyawanList = MstKaryawan::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('karyawan_nm', 'asc')
            ->get(['karyawan_id', 'karyawan_nm', 'departemen_cd', 'jabatan_nm']);

        $customerList = MstCustomer::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('customer_nm', 'asc')
            ->get(['customer_id', 'customer_cd', 'customer_nm', 'klasifikasi']);

        $defaultKategori = $request->input(
            'kategori',
            $kategoriPenerimaanList->first()?->kode_kategori ?? 'PENJUALAN_LIMBAH'
        );
        $suggestedBkmNo = $this->kasMasukService->generateBkmNo();

        return view('keuangan.kas_masuk.create', compact(
            'kasBanks',
            'kasBanksPayload',
            'defaultKasCoaPayload',
            'defaultKreditCoaPayload',
            'bkmTemplateKet',
            'coaList',
            'kategoriPenerimaanList',
            'karyawanList',
            'customerList',
            'defaultKategori',
            'suggestedBkmNo'
        ));
    }

    /**
     * Simpan Transaksi Bukti Kas Masuk (BKM) dengan auto-jurnal langsung (POSTED).
     */
    public function store(Request $request): RedirectResponse
    {
        $rawItems = $request->input('items', []);
        $filteredItems = [];

        foreach ($rawItems as $item) {
            $deskripsi = trim($item['deskripsi'] ?? $item['uraian'] ?? '');
            $qty = (float) ($item['qty'] ?? 1);
            $satuan = trim($item['satuan'] ?? 'kg');
            $harga = (float) ($item['harga_satuan'] ?? 0);
            $subtotal = (float) ($item['subtotal'] ?? $item['nominal'] ?? ($qty * $harga));

            if (!empty($deskripsi) && $subtotal > 0) {
                $filteredItems[] = [
                    'uraian'       => $deskripsi,
                    'qty'          => $qty,
                    'satuan'       => $satuan,
                    'harga_satuan' => $harga,
                    'nominal'      => $subtotal,
                ];
            }
        }

        // Sinkronkan kategori_penerimaan_id dan kode kategori_penerimaan
        $resolvedKategori = null;
        if ($request->filled('kategori_penerimaan_id')) {
            $resolvedKategori = MstKategoriPenerimaan::active()
                ->with('coaDefault')
                ->find($request->input('kategori_penerimaan_id'));
            if ($resolvedKategori && !$request->filled('kategori_penerimaan')) {
                $request->merge(['kategori_penerimaan' => $resolvedKategori->kode_kategori]);
            }
        } elseif ($request->filled('kategori_penerimaan')) {
            $resolvedKategori = MstKategoriPenerimaan::active()
                ->with('coaDefault')
                ->where('kode_kategori', trim((string) $request->input('kategori_penerimaan')))
                ->first();
            if ($resolvedKategori) {
                $request->merge(['kategori_penerimaan_id' => $resolvedKategori->kategori_id]);
            }
        }

        $request->merge(['items' => $filteredItems]);

        $request->validate([
            'kas_bank_id'            => 'required|exists:mst_kas_bank,kas_bank_id',
            'tgl_terima'             => 'required|date',
            'kategori_penerimaan_id' => [
                'required',
                'integer',
                Rule::exists('mst_kategori_penerimaan', 'kategori_id')
                    ->where(fn ($q) => $q->where('deleted_st', false)->where('active_st', true)),
            ],
            'kategori_penerimaan'    => 'nullable|string|max:50',
            'coa_id'                 => 'nullable|integer|exists:mst_coa,coa_id',
            'metode_terima'          => 'required|string|in:CASH,TRANSFER,GIRO_CEK,EDC_QRIS',
            'penyetor_nama'          => 'required|string|max:150',
            'karyawan_id'            => 'nullable|integer|exists:mst_karyawan,karyawan_id',
            'customer_id'            => 'nullable|integer|exists:mst_customer,customer_id',
            'no_referensi_bank'      => 'nullable|string|max:100',
            'catatan'                => 'nullable|string|max:500',
            'items'                  => 'required|array|min:1',
            'items.*.uraian'         => 'required|string|max:255',
            'items.*.nominal'        => 'required|numeric|min:1',
        ], [
            'kas_bank_id.required'            => 'Silakan pilih rekening/kas tujuan penerimaan uang.',
            'tgl_terima.required'             => 'Tanggal penerimaan kas wajib diisi.',
            'kategori_penerimaan_id.required' => 'Pilih kategori penerimaan kas.',
            'kategori_penerimaan_id.exists'   => 'Kategori penerimaan tidak valid atau sudah nonaktif di Master Kategori Penerimaan. Untuk pelunasan piutang customer, gunakan menu Kas Masuk Piutang (AR).',
            'coa_id.exists'                   => 'Akun COA lawan yang dipilih tidak ditemukan di Master Data COA.',
            'metode_terima.required'          => 'Pilih metode pembayaran (Cash / Transfer / dll).',
            'penyetor_nama.required'          => 'Nama penyetor atau pembayar wajib diisi.',
            'karyawan_id.exists'              => 'Data karyawan penyetor yang dipilih tidak ditemukan di Master Karyawan.',
            'customer_id.exists'              => 'Data customer penyetor yang dipilih tidak ditemukan di Master Customer.',
            'items.required'                  => 'Tambahkan minimal 1 baris rincian item penerimaan.',
            'items.min'                       => 'Tambahkan minimal 1 baris rincian item penerimaan dengan nominal > 0.',
            'items.*.uraian.required'         => 'Deskripsi rincian item wajib diisi.',
            'items.*.nominal.min'             => 'Nominal subtotal item minimal Rp 1.',
        ]);

        $kategoriTerpilih = $resolvedKategori ?? MstKategoriPenerimaan::active()
            ->with('coaDefault')
            ->find((int) $request->input('kategori_penerimaan_id'));

        try {
            $payload = [
                'kas_bank_id'            => (int) $request->input('kas_bank_id'),
                'tgl_terima'             => $request->input('tgl_terima'),
                'kategori_penerimaan_id' => (int) $request->input('kategori_penerimaan_id'),
                'kategori_penerimaan'    => $kategoriTerpilih->kode_kategori,
                'coa_id'                 => $request->filled('coa_id') ? (int) $request->input('coa_id') : null,
                'metode_terima'          => $request->input('metode_terima'),
                'penyetor_nama'          => $request->input('penyetor_nama'),
                'karyawan_id'            => $request->filled('karyawan_id') ? (int) $request->input('karyawan_id') : null,
                'customer_id'            => $request->filled('customer_id') ? (int) $request->input('customer_id') : null,
                'no_referensi_bank'      => $request->input('no_referensi_bank') ?: null,
                'catatan'                => $request->input('catatan') ?: null,
                'items'                  => $filteredItems,
            ];

            $bkm = $this->kasMasukService->storeKasMasuk($payload, Auth::user());

            $submitAction = $request->input('submit_action', 'save');
            $successMsg = "Bukti Kas Masuk {$bkm->bkm_no} berhasil dicatat (Rp " . number_format($bkm->total_terima, 0, ',', '.') . "). Saldo kas/bank diperbarui dan Jurnal Umum GL otomatis diterbitkan (POSTED).";

            if ($submitAction === 'save_and_print') {
                return redirect()->route('keuangan.kas_masuk.show', [$bkm->bkm_id, 'print' => 'true'])
                    ->with('success', $successMsg);
            }

            return redirect()->route('keuangan.kas_masuk.show', $bkm->bkm_id)
                ->with('success', $successMsg);
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mencatat Kas Masuk: ' . $e->getMessage());
        }
    }

    /**
     * Verifikasi BKM dan Terbitkan Jurnal Umum GL (Tahap 2: Bagian Akuntansi)
     */
    public function verifikasiJurnal(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'coa_id'            => 'required|exists:mst_coa,coa_id',
            'tgl_jurnal'        => 'nullable|date',
            'keterangan_jurnal' => 'nullable|string|max:500',
        ], [
            'coa_id.required' => 'Silakan pilih Akun Kredit (Pos Pendapatan / Modal) untuk pembukuan Jurnal Umum.',
            'coa_id.exists'   => 'Akun COA yang dipilih tidak valid di sistem.',
            'tgl_jurnal.date' => 'Format tanggal jurnal tidak valid.',
        ]);

        try {
            $coaId = (int) $request->input('coa_id');
            $tglJurnal = $request->input('tgl_jurnal');
            $keteranganJurnal = $request->input('keterangan_jurnal');

            $bkm = $this->kasMasukService->verifikasiDanTerbitkanJurnal(
                $id,
                $coaId,
                $tglJurnal,
                Auth::user(),
                $keteranganJurnal
            );

            $message = "Bukti Kas Masuk {$bkm->bkm_no} berhasil diverifikasi dan Jurnal Umum GL telah diterbitkan (Status POSTED)!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'bkm_no'  => $bkm->bkm_no,
                    'bkm_id'  => $bkm->bkm_id,
                ]);
            }

            return redirect()->back()->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memverifikasi BKM: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memverifikasi BKM: ' . $e->getMessage());
        }
    }

    /**
     * Lembar Voucher Bukti Kas Masuk (BKM) Siap Cetak atau JSON untuk Quick View Modal
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        $bkm = $this->kasMasukService->getById($id);

        if ($request->wantsJson() || $request->ajax()) {
            $user = Auth::user();
            $jurnalUrl = ($bkm->jurnal && ($user?->canAccessJurnal() ?? false))
                ? route('keuangan.jurnal.index', ['search' => $bkm->jurnal->jurnal_no])
                : null;

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'bkm_id'             => $bkm->bkm_id,
                    'bkm_no'             => $bkm->bkm_no,
                    'tgl_terima'         => $bkm->tgl_terima?->toDateString(),
                    'status_cd'          => $bkm->status_cd,
                    'penyetor_nama'      => $bkm->penyetor_nama,
                    'customer_nm'        => $bkm->customer?->customer_nm,
                    'karyawan_nm'        => $bkm->karyawan?->karyawan_nm,
                    'metode_terima'      => $bkm->metode_terima,
                    'no_referensi_bank'  => $bkm->no_referensi_bank,
                    'total_terima'       => (float) $bkm->total_terima,
                    'terbilang'          => ucwords($bkm->terbilang) . ' Rupiah',
                    'catatan'            => $bkm->catatan,
                    'alasan_void'        => $bkm->alasan_void,
                    'void_by'            => $bkm->void_by,
                    'void_dt'            => $bkm->void_dt?->toIso8601String(),
                    'created_by'         => $bkm->created_by,
                    'created_dt'         => $bkm->created_dt?->toIso8601String(),
                    'kategori_label'     => $bkm->kategori_badge['label'] ?? ($bkm->kategori_penerimaan ?: 'Lain-lain'),
                    'kategori_kode'      => $bkm->kategori_penerimaan,
                    'kas_bank'           => $bkm->kasBank ? [
                        'nama_akun'      => $bkm->kasBank->nama_akun,
                        'tipe_akun'      => $bkm->kasBank->tipe_akun,
                        'nomor_rekening' => $bkm->kasBank->nomor_rekening,
                    ] : null,
                    'coa'                => $bkm->coa ? [
                        'kode_akun' => $bkm->coa->kode_akun,
                        'nama_akun' => $bkm->coa->nama_akun,
                    ] : null,
                    'jurnal'             => $bkm->jurnal ? [
                        'jurnal_id' => $bkm->jurnal->jurnal_id,
                        'jurnal_no' => $bkm->jurnal->jurnal_no,
                    ] : null,
                    'details'            => $bkm->details->map(static fn ($dtl): array => [
                        'uraian'       => $dtl->uraian,
                        'qty'          => (float) $dtl->qty,
                        'satuan'       => $dtl->satuan,
                        'harga_satuan' => (float) $dtl->harga_satuan,
                        'nominal'      => (float) $dtl->nominal,
                    ])->values()->all(),
                    'urls'               => [
                        'show'   => route('keuangan.kas_masuk.show', $bkm->bkm_id),
                        'print'  => route('keuangan.kas_masuk.show', [$bkm->bkm_id, 'print' => 'true']),
                        'jurnal' => $jurnalUrl,
                    ],
                    'permissions'        => [
                        'can_void' => $bkm->status_cd !== 'VOID' && ($user?->canVoidKasMasuk() ?? true),
                    ],
                ],
            ]);
        }

        $revenueCoas = MstCoa::where('deleted_st', false)
            ->where('active_st', true)
            ->where(function ($q) {
                $q->whereIn('kategori_akun', ['PENDAPATAN', 'MODAL', 'EKUITAS'])
                  ->orWhere('kode_akun', 'like', '3%')
                  ->orWhere('kode_akun', 'like', '4%')
                  ->orWhere('kode_akun', 'like', '6114%');
            })
            ->orderBy('kode_akun', 'asc')
            ->get();

        return view('keuangan.kas_masuk.show', compact('bkm', 'revenueCoas'));
    }

    /**
     * Batalkan / Void Transaksi BKM (Kurangi kembali saldo kas/bank terkait & batalkan jurnal jika POSTED)
     */
    public function void(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'alasan' => 'required|string|min:5|max:255',
        ], [
            'alasan.required' => 'Alasan pembatalan (void) wajib diisi.',
            'alasan.min'      => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        try {
            $bkm = $this->kasMasukService->voidKasMasuk($id, $request->input('alasan'), Auth::user());

            return redirect()->route('keuangan.kas_masuk.index')
                ->with('success', "Bukti Kas Masuk {$bkm->bkm_no} telah dibatalkan (void). Saldo kas/bank dan Jurnal GL terkait telah dibatalkan secara otomatis.");
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal membatalkan BKM: ' . $e->getMessage());
        }
    }
}

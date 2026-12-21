<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\Keuangan\DatKasKeluarHdr;
use App\Models\Keuangan\DatKasMasukHdr;
use App\Models\Keuangan\MstCoa;
use App\Models\Keuangan\MstKasBank;
use App\Services\Keuangan\HutangService;
use App\Services\Keuangan\KasKeluarService;
use App\Services\Keuangan\KasMasukService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifikasiJurnalController extends Controller
{
    public function __construct(
        protected KasKeluarService $kasKeluarService,
        protected KasMasukService $kasMasukService,
        protected HutangService $hutangService
    ) {}

    /**
     * Tampilkan antrean transaksi Kas Keluar (BKK), Kas Masuk (BKM), dan Faktur Pembelian (GRN) yang berstatus DRAFT dan belum diterbitkan Jurnal Umum.
     */
    public function index(Request $request): View
    {
        $activeTab = in_array($request->input('tab'), ['bkk', 'bkm', 'faktur']) ? $request->input('tab') : 'bkk';
        $allowedPerPages = [10, 15, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, $allowedPerPages, true)) {
            $perPage = 15;
        }

        $filters = [
            'tab'         => $activeTab,
            'search'      => trim((string) $request->input('search')),
            'start_date'  => $request->input('start_date'),
            'end_date'    => $request->input('end_date'),
            'kas_bank_id' => $request->input('kas_bank_id'),
            'kategori'    => $request->input('kategori'),
            'per_page'    => $perPage,
        ];

        // 1. Hitung metrik ringkasan antrean Kas Keluar (BKK)
        $basePendingBkkQuery = DatKasKeluarHdr::where('deleted_st', false)
            ->where('status_cd', 'DRAFT')
            ->whereNull('jurnal_id');

        $summaryMetricsBkk = [
            'total_dokumen'  => (clone $basePendingBkkQuery)->count(),
            'total_nominal'  => (float) (clone $basePendingBkkQuery)->sum('total_keluar'),
            'total_kas_bank' => (clone $basePendingBkkQuery)->distinct('kas_bank_id')->count('kas_bank_id'),
        ];

        // 2. Hitung metrik ringkasan antrean Kas Masuk (BKM)
        $basePendingBkmQuery = DatKasMasukHdr::where('deleted_st', false)
            ->where('status_cd', 'DRAFT')
            ->whereNull('jurnal_id');

        $summaryMetricsBkm = [
            'total_dokumen'  => (clone $basePendingBkmQuery)->count(),
            'total_nominal'  => (float) (clone $basePendingBkmQuery)->sum('total_terima'),
            'total_kas_bank' => (clone $basePendingBkmQuery)->distinct('kas_bank_id')->count('kas_bank_id'),
        ];

        // 2b. Hitung metrik ringkasan antrean Faktur Pembelian (GRN)
        $basePendingFakturQuery = DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'DRAFT')
            ->whereNull('jurnal_id');

        $summaryMetricsFaktur = [
            'total_dokumen'  => (clone $basePendingFakturQuery)->count(),
            'total_nominal'  => (float) (clone $basePendingFakturQuery)->sum('total_tagihan'),
            'total_supplier' => (clone $basePendingFakturQuery)->distinct('supplier_id')->count('supplier_id'),
        ];

        // Metrik aktif untuk view umum
        $summaryMetrics = match ($activeTab) {
            'bkm'    => $summaryMetricsBkm,
            'faktur' => $summaryMetricsFaktur,
            default  => $summaryMetricsBkk,
        };

        // 3. Query data hanya untuk tab yang aktif agar ringan
        $bkkList = new LengthAwarePaginator([], 0, $perPage);
        $bkmList = new LengthAwarePaginator([], 0, $perPage);
        $fakturList = new LengthAwarePaginator([], 0, $perPage);

        if ($activeTab === 'bkk') {
            $queryBkk = DatKasKeluarHdr::with(['kasBank.coa', 'details', 'pemohon', 'kategoriPengeluaran.coaDefault'])
                ->where('deleted_st', false)
                ->where('status_cd', 'DRAFT')
                ->whereNull('jurnal_id');

            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $queryBkk->where(function ($q) use ($search) {
                    $q->where('bkk_no', 'like', "%{$search}%")
                      ->orWhere('penerima_nama', 'like', "%{$search}%")
                      ->orWhere('departemen_pemohon', 'like', "%{$search}%")
                      ->orWhereHas('pemohon', function ($qp) use ($search) {
                          $qp->where('karyawan_nm', 'like', "%{$search}%");
                      })
                      ->orWhereHas('details', function ($qd) use ($search) {
                          $qd->where('uraian', 'like', "%{$search}%");
                      });
                });
            }

            if (!empty($filters['start_date'])) {
                $queryBkk->whereDate('tgl_keluar', '>=', $filters['start_date']);
            }

            if (!empty($filters['end_date'])) {
                $queryBkk->whereDate('tgl_keluar', '<=', $filters['end_date']);
            }

            if (!empty($filters['kas_bank_id'])) {
                $queryBkk->where('kas_bank_id', $filters['kas_bank_id']);
            }

            if (!empty($filters['kategori'])) {
                $queryBkk->where('kategori_pengeluaran', $filters['kategori']);
            }

            $bkkList = $queryBkk->orderBy('tgl_keluar', 'asc')
                ->orderBy('bkk_id', 'asc')
                ->paginate($perPage, ['*'], 'page_bkk')
                ->withQueryString();
        } elseif ($activeTab === 'bkm') {
            $queryBkm = DatKasMasukHdr::with(['kasBank.coa', 'details', 'customer'])
                ->where('deleted_st', false)
                ->where('status_cd', 'DRAFT')
                ->whereNull('jurnal_id');

            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $queryBkm->where(function ($q) use ($search) {
                    $q->where('bkm_no', 'like', "%{$search}%")
                      ->orWhere('penyetor_nama', 'like', "%{$search}%")
                      ->orWhere('penerima_kasir', 'like', "%{$search}%")
                      ->orWhereHas('customer', function ($qc) use ($search) {
                          $qc->where('customer_nm', 'like', "%{$search}%");
                      })
                      ->orWhereHas('details', function ($qd) use ($search) {
                          $qd->where('uraian', 'like', "%{$search}%");
                      });
                });
            }

            if (!empty($filters['start_date'])) {
                $queryBkm->whereDate('tgl_terima', '>=', $filters['start_date']);
            }

            if (!empty($filters['end_date'])) {
                $queryBkm->whereDate('tgl_terima', '<=', $filters['end_date']);
            }

            if (!empty($filters['kas_bank_id'])) {
                $queryBkm->where('kas_bank_id', $filters['kas_bank_id']);
            }

            $bkmList = $queryBkm->orderBy('tgl_terima', 'asc')
                ->orderBy('bkm_id', 'asc')
                ->paginate($perPage, ['*'], 'page_bkm')
                ->withQueryString();
        } else {
            $queryFaktur = DatHutangHdr::with(['supplier', 'gudang', 'details.barang'])
                ->where('deleted_st', false)
                ->where('status_cd', 'DRAFT')
                ->whereNull('jurnal_id');

            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $queryFaktur->where(function ($q) use ($search) {
                    $q->where('hutang_no', 'like', "%{$search}%")
                      ->orWhere('no_faktur_supplier', 'like', "%{$search}%")
                      ->orWhere('po_no', 'like', "%{$search}%")
                      ->orWhere('no_surat_jalan_supplier', 'like', "%{$search}%")
                      ->orWhereHas('supplier', function ($qs) use ($search) {
                          $qs->where('supplier_nm', 'like', "%{$search}%");
                      });
                });
            }

            if (!empty($filters['start_date'])) {
                $queryFaktur->whereDate('tgl_tagihan', '>=', $filters['start_date']);
            }

            if (!empty($filters['end_date'])) {
                $queryFaktur->whereDate('tgl_tagihan', '<=', $filters['end_date']);
            }

            $fakturList = $queryFaktur->orderBy('tgl_tagihan', 'asc')
                ->orderBy('hutang_id', 'asc')
                ->paginate($perPage, ['*'], 'page_faktur')
                ->withQueryString();
        }

        // 5. Daftar Akun COA Beban (untuk Tab BKK: Kategori Beban atau Awalan 5xxx dan 6xxx)
        $expenseCoas = $activeTab === 'bkk'
            ? MstCoa::where('deleted_st', false)
                ->where('active_st', true)
                ->where(function ($q) {
                    $q->where('kategori_akun', 'BEBAN')
                      ->orWhere('kode_akun', 'like', '5%')
                      ->orWhere('kode_akun', 'like', '6%');
                })
                ->orderBy('kode_akun', 'asc')
                ->get()
            : collect();

        // 6. Daftar Akun COA Kredit (untuk Tab BKM: Pendapatan 4xxx, Modal 3xxx, Kewajiban 2xxx, Pendapatan Lain 7xxx/8xxx)
        $creditCoas = $activeTab === 'bkm'
            ? MstCoa::where('deleted_st', false)
                ->where('active_st', true)
                ->where(function ($q) {
                    $q->whereIn('kategori_akun', ['PENDAPATAN', 'MODAL', 'PASIVA'])
                      ->orWhere('kode_akun', 'like', '2%')
                      ->orWhere('kode_akun', 'like', '3%')
                      ->orWhere('kode_akun', 'like', '4%')
                      ->orWhere('kode_akun', 'like', '7%')
                      ->orWhere('kode_akun', 'like', '8%')
                      ->orWhere('kode_akun', 'like', '6114%');
                })
                ->orderBy('kode_akun', 'asc')
                ->get()
            : collect();

        // 7. Daftar Kas & Bank aktif untuk filter
        $kasBanks = $activeTab !== 'faktur'
            ? MstKasBank::where('deleted_st', false)
                ->where('active_st', true)
                ->orderBy('nama_akun', 'asc')
                ->get()
            : collect();

        // 7b. Daftar seluruh COA aktif (untuk penyesuaian COA pada tab Faktur Pembelian)
        $allCoas = $activeTab === 'faktur'
            ? MstCoa::where('deleted_st', false)
                ->where('active_st', true)
                ->orderBy('kode_akun', 'asc')
                ->get()
            : collect();

        $kategoriList = [
            'BIAYA_OPERASIONAL'     => 'Biaya Operasional Umum',
            'LISTRIK_AIR'           => 'Listrik & Air',
            'BBM_TRANSPORT'         => 'BBM / Solar / Transport',
            'PEMELIHARAAN_MESIN'    => 'Pemeliharaan & Servis Mesin',
            'PERLENGKAPAN_ATK'      => 'Perlengkapan & ATK',
            'KONSUMSI_RUMAH_TANGGA' => 'Konsumsi & Rumah Tangga',
            'GAJI_UPAH_HARIAN'      => 'Upah / Gaji Harian',
            'LAINNYA'               => 'Lainnya',
        ];

        return view('keuangan.verifikasi_jurnal.index', compact(
            'activeTab',
            'bkkList',
            'bkmList',
            'fakturList',
            'summaryMetrics',
            'summaryMetricsBkk',
            'summaryMetricsBkm',
            'summaryMetricsFaktur',
            'expenseCoas',
            'creditCoas',
            'allCoas',
            'kasBanks',
            'kategoriList',
            'filters',
            'perPage'
        ));
    }

    /**
     * Verifikasi BKK Operasional dari Kasir dan Terbitkan Jurnal Umum oleh Bagian Akuntansi.
     */
    public function verifikasiBkk(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'coa_id'     => 'required|exists:mst_coa,coa_id',
            'tgl_jurnal' => 'nullable|date',
        ], [
            'coa_id.required' => 'Pilih Pos Akun Beban (COA Debit) terlebih dahulu untuk menerbitkan Jurnal Umum.',
            'coa_id.exists'   => 'Akun COA beban yang dipilih tidak valid di sistem.',
            'tgl_jurnal.date' => 'Format tanggal jurnal tidak valid.',
        ]);

        try {
            $coaId = (int) $request->input('coa_id');
            $tglJurnal = $request->input('tgl_jurnal');

            $bkk = $this->kasKeluarService->verifikasiDanTerbitkanJurnal(
                $id,
                $coaId,
                $tglJurnal,
                Auth::user()
            );

            $message = "Pengeluaran Kas {$bkk->bkk_no} berhasil diverifikasi dan Jurnal Umum telah diterbitkan!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'bkk_no'  => $bkk->bkk_no,
                    'bkk_id'  => $bkk->bkk_id,
                ]);
            }

            return redirect()->back()->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memverifikasi dan menerbitkan jurnal BKK: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memverifikasi dan menerbitkan jurnal BKK: ' . $e->getMessage());
        }
    }

    /**
     * Verifikasi BKM Penerimaan Kas dari Kasir dan Terbitkan Jurnal Umum oleh Bagian Akuntansi.
     */
    public function verifikasiBkm(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'coa_id'            => 'required|exists:mst_coa,coa_id',
            'tgl_jurnal'        => 'nullable|date',
            'keterangan_jurnal' => 'nullable|string|max:500',
        ], [
            'coa_id.required'   => 'Pilih Pos Akun Kredit (COA Kredit) terlebih dahulu untuk menerbitkan Jurnal Umum.',
            'coa_id.exists'     => 'Akun COA kredit yang dipilih tidak valid di sistem.',
            'tgl_jurnal.date'   => 'Format tanggal jurnal tidak valid.',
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

            $message = "Penerimaan Kas {$bkm->bkm_no} berhasil diverifikasi dan Jurnal Umum telah diterbitkan!";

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
                    'message' => 'Gagal memverifikasi dan menerbitkan jurnal BKM: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memverifikasi dan menerbitkan jurnal BKM: ' . $e->getMessage());
        }
    }

    /**
     * Verifikasi Masal Bukti Kas Keluar (BKK) dan Terbitkan Jurnal Umum Sekaligus.
     */
    public function batchProses(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.bkk_id'     => 'required|integer|exists:dat_kas_keluar_hdr,bkk_id',
            'items.*.coa_id'     => 'required|integer|exists:mst_coa,coa_id',
            'items.*.tgl_jurnal' => 'nullable|date',
        ], [
            'items.required'          => 'Pilih minimal satu transaksi Kas Keluar (BKK) untuk diverifikasi.',
            'items.min'               => 'Pilih minimal satu transaksi Kas Keluar (BKK) untuk diverifikasi.',
            'items.*.bkk_id.required' => 'ID Bukti Kas Keluar tidak valid.',
            'items.*.coa_id.required' => 'Pos Akun Beban (COA Debit) wajib ditentukan untuk seluruh BKK yang dipilih.',
            'items.*.coa_id.exists'   => 'Akun COA beban yang dipilih tidak valid di sistem.',
            'items.*.tgl_jurnal.date' => 'Format tanggal jurnal tidak valid.',
        ]);

        $items = $validated['items'];
        $user = Auth::user();
        $processedCount = 0;

        try {
            DB::transaction(function () use ($items, $user, &$processedCount) {
                foreach ($items as $item) {
                    $bkkId = (int) $item['bkk_id'];
                    $coaId = (int) $item['coa_id'];
                    $tglJurnal = !empty($item['tgl_jurnal']) ? $item['tgl_jurnal'] : null;

                    $this->kasKeluarService->verifikasiDanTerbitkanJurnal(
                        $bkkId,
                        $coaId,
                        $tglJurnal,
                        $user
                    );
                    $processedCount++;
                }
            });

            $message = "Berhasil memverifikasi {$processedCount} transaksi Kas Keluar dan menerbitkan Jurnal Umum!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'count'   => $processedCount,
                ]);
            }

            return redirect()->route('keuangan.verifikasi_jurnal.index', ['tab' => 'bkk'])->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses verifikasi masal: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memproses verifikasi masal: ' . $e->getMessage());
        }
    }

    /**
     * Verifikasi Masal Bukti Kas Masuk (BKM) dan Terbitkan Jurnal Umum Sekaligus.
     */
    public function batchProsesBkm(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'items'                     => 'required|array|min:1',
            'items.*.bkm_id'            => 'required|integer|exists:dat_kas_masuk_hdr,bkm_id',
            'items.*.coa_id'            => 'required|integer|exists:mst_coa,coa_id',
            'items.*.tgl_jurnal'        => 'nullable|date',
            'items.*.keterangan_jurnal' => 'nullable|string|max:500',
        ], [
            'items.required'          => 'Pilih minimal satu transaksi Kas Masuk (BKM) untuk diverifikasi.',
            'items.min'               => 'Pilih minimal satu transaksi Kas Masuk (BKM) untuk diverifikasi.',
            'items.*.bkm_id.required' => 'ID Bukti Kas Masuk tidak valid.',
            'items.*.coa_id.required' => 'Pos Akun Kredit (COA Kredit) wajib ditentukan untuk seluruh BKM yang dipilih.',
            'items.*.coa_id.exists'   => 'Akun COA kredit yang dipilih tidak valid di sistem.',
            'items.*.tgl_jurnal.date' => 'Format tanggal jurnal tidak valid.',
        ]);

        $items = $validated['items'];
        $user = Auth::user();
        $processedCount = 0;

        try {
            DB::transaction(function () use ($items, $user, &$processedCount) {
                foreach ($items as $item) {
                    $bkmId = (int) $item['bkm_id'];
                    $coaId = (int) $item['coa_id'];
                    $tglJurnal = !empty($item['tgl_jurnal']) ? $item['tgl_jurnal'] : null;
                    $keteranganJurnal = !empty($item['keterangan_jurnal']) ? $item['keterangan_jurnal'] : null;

                    $this->kasMasukService->verifikasiDanTerbitkanJurnal(
                        $bkmId,
                        $coaId,
                        $tglJurnal,
                        $user,
                        $keteranganJurnal
                    );
                    $processedCount++;
                }
            });

            $message = "Berhasil memverifikasi {$processedCount} transaksi Kas Masuk dan menerbitkan Jurnal Umum!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'count'   => $processedCount,
                ]);
            }

            return redirect()->route('keuangan.verifikasi_jurnal.index', ['tab' => 'bkm'])->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses verifikasi masal BKM: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memproses verifikasi masal BKM: ' . $e->getMessage());
        }
    }

    /**
     * Preview baris jurnal majemuk untuk Faktur Pembelian (DRAFT) sebelum diposting.
     */
    public function previewFaktur(int $id): JsonResponse
    {
        try {
            $hutang = DatHutangHdr::with([
                'supplier',
                'details.barang.jenisBarang',
                'details.barang.satuanDasar',
                'details.terima',
            ])
                ->where('deleted_st', false)
                ->findOrFail($id);

            $entries = $this->hutangService->previewJurnalFaktur($hutang);

            $grnNos = $hutang->details
                ->map(fn($d) => $d->terima?->terima_no)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $items = $hutang->details->map(function ($d) {
                $satuanNm = $d->satuan
                    ?: ($d->barang?->satuanDasar?->satuan_nm ?? $d->barang?->satuanDasar?->satuan_cd ?? '-');

                return [
                    'barang_cd'    => $d->barang?->barang_cd ?? '-',
                    'barang_nm'    => $d->barang?->barang_nm ?? ($d->deskripsi ?: '-'),
                    'terima_no'    => $d->terima?->terima_no ?? '-',
                    'qty'          => (float) $d->qty,
                    'satuan_nm'    => $satuanNm,
                    'harga_satuan' => (float) $d->harga_satuan,
                    'subtotal'     => (float) $d->subtotal,
                    'total_netto'  => (float) $d->total_netto,
                ];
            })->values()->all();

            return response()->json([
                'success' => true,
                'data'    => [
                    'hutang_id'               => $hutang->hutang_id,
                    'hutang_no'               => $hutang->hutang_no,
                    'tipe_hutang'             => $hutang->tipe_hutang,
                    'lokasi_pabrik'           => $hutang->lokasi_pabrik,
                    'periode_bulan'           => $hutang->periode_bulan,
                    'no_faktur_supplier'      => $hutang->no_faktur_supplier,
                    'no_surat_jalan_supplier' => $hutang->no_surat_jalan_supplier,
                    'no_faktur_pajak'         => $hutang->no_faktur_pajak,
                    'po_no'                   => $hutang->po_no,
                    'grn_nos'                 => $grnNos,
                    'supplier_nm'             => $hutang->supplier?->supplier_nm ?? 'Supplier',
                    'tgl_tagihan'             => $hutang->tgl_tagihan ? $hutang->tgl_tagihan->format('Y-m-d') : now()->toDateString(),
                    'tgl_jatuh_tempo'         => $hutang->tgl_jatuh_tempo ? $hutang->tgl_jatuh_tempo->format('Y-m-d') : null,
                    'total_bruto'             => (float) $hutang->total_bruto,
                    'total_diskon'            => (float) $hutang->total_diskon,
                    'total_potongan_item'     => (float) $hutang->total_potongan_item,
                    'total_potongan_retur'    => (float) $hutang->total_potongan_retur,
                    'total_ppn'               => (float) $hutang->total_ppn,
                    'pph_jenis'               => $hutang->pph_jenis,
                    'pph_persen'              => (float) $hutang->pph_persen,
                    'total_pph'               => (float) $hutang->total_pph,
                    'biaya_ongkir'            => (float) $hutang->biaya_ongkir,
                    'uang_muka_nominal'       => (float) $hutang->uang_muka_nominal,
                    'total_tagihan'           => (float) $hutang->total_tagihan,
                    'lampiran_url'            => $hutang->lampiran_path ? asset('storage/' . $hutang->lampiran_path) : null,
                    'lampiran_name'           => $hutang->lampiran_path ? basename($hutang->lampiran_path) : null,
                    'edit_url'                => Auth::user()?->canCreateHutang() ? route('keuangan.hutang.edit', $hutang->hutang_id) : null,
                    'detail_url'              => route('keuangan.hutang.show', $hutang->hutang_id),
                    'items'                   => $items,
                    'entries'                 => $entries,
                ],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat preview jurnal faktur: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Verifikasi Faktur Pembelian (DRAFT -> POSTED) dan Terbitkan Jurnal Umum oleh Bagian Akuntansi.
     */
    public function verifikasiFaktur(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'tgl_jurnal'          => 'nullable|date',
            'lines'               => 'nullable|array',
            'lines.*.coa_id'      => 'nullable|integer|exists:mst_coa,coa_id',
            'lines.*.kode_akun'   => 'nullable|string',
            'lines.*.debet'       => 'nullable|numeric|min:0',
            'lines.*.kredit'      => 'nullable|numeric|min:0',
            'lines.*.keterangan'  => 'nullable|string|max:500',
        ]);

        try {
            $tglJurnal = $request->input('tgl_jurnal');
            $customLines = $request->input('lines', []);

            $hutang = $this->hutangService->verifikasiDanPostingJurnal(
                $id,
                $tglJurnal,
                is_array($customLines) ? $customLines : [],
                Auth::user()
            );

            $labelDoc = $hutang->tipe_hutang === 'GAS_UTILITAS' ? 'Tagihan Gas Utilitas' : 'Faktur Pembelian';
            $message = "{$labelDoc} {$hutang->hutang_no} berhasil diverifikasi (POSTED) dan Jurnal Umum telah diterbitkan!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'   => true,
                    'message'   => $message,
                    'hutang_id' => $hutang->hutang_id,
                    'hutang_no' => $hutang->hutang_no,
                    'jurnal_id' => $hutang->jurnal_id,
                ]);
            }

            return redirect()->route('keuangan.verifikasi_jurnal.index', ['tab' => 'faktur'])->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memverifikasi faktur pembelian: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memverifikasi faktur pembelian: ' . $e->getMessage());
        }
    }

    /**
     * Verifikasi Masal Faktur Pembelian (DRAFT -> POSTED) dan Terbitkan Jurnal Umum Sekaligus.
     */
    public function verifikasiFakturBatch(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'faktur_ids'   => 'required|array|min:1',
            'faktur_ids.*' => 'required|integer|exists:dat_hutang_hdr,hutang_id',
            'tgl_jurnal'   => 'nullable|date',
        ], [
            'faktur_ids.required' => 'Pilih minimal satu Faktur Pembelian untuk diverifikasi.',
            'faktur_ids.min'      => 'Pilih minimal satu Faktur Pembelian untuk diverifikasi.',
        ]);

        $fakturIds = $validated['faktur_ids'];
        $tglJurnal = $validated['tgl_jurnal'] ?? null;
        $user = Auth::user();
        $processedCount = 0;

        try {
            DB::transaction(function () use ($fakturIds, $tglJurnal, $user, &$processedCount) {
                foreach ($fakturIds as $hutangId) {
                    $this->hutangService->verifikasiDanPostingJurnal(
                        (int) $hutangId,
                        $tglJurnal,
                        [],
                        $user
                    );
                    $processedCount++;
                }
            });

            $message = "Berhasil memverifikasi {$processedCount} Faktur Pembelian (POSTED) dan menerbitkan Jurnal Umum!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'count'   => $processedCount,
                ]);
            }

            return redirect()->route('keuangan.verifikasi_jurnal.index', ['tab' => 'faktur'])->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses verifikasi masal Faktur Pembelian: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memproses verifikasi masal Faktur Pembelian: ' . $e->getMessage());
        }
    }
}

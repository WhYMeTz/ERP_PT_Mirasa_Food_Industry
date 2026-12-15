<?php

namespace App\Http\Controllers\Penjualan;

use App\Exports\Penjualan\ReturPenjualanExport;
use App\Http\Controllers\Controller;
use App\Models\MasterData\MstCustomer;
use App\Models\MasterData\MstGudang;
use App\Models\Penjualan\DatSoHdr;
use App\Models\Penjualan\DatSoReturDtl;
use App\Models\Penjualan\DatSoReturHdr;
use App\Services\Penjualan\SoService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SoReturController extends Controller
{
    public function __construct(
        protected SoService $soService
    ) {}

    /**
     * Halaman indeks daftar seluruh dokumen Retur Penjualan (Customer Returns).
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $filters = [
            'customer_id'   => $request->query('customer_id'),
            'gudang_id'     => $request->query('gudang_id'),
            'tindakan_cd'   => $request->query('tindakan_cd'),
            'status_cd'     => $request->query('status_cd'),
            'settle_status' => $request->query('settle_status'),
            'date_from'     => $request->query('date_from'),
            'date_to'       => $request->query('date_to'),
        ];

        $perPage = (int) $request->query('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $returns = $this->soService->getReturnsPaginated($perPage, $search, $filters);
        $kpi = $this->soService->getReturnKpi();

        $customers = MstCustomer::active()->orderBy('customer_nm')->get(['customer_id', 'customer_cd', 'customer_nm']);
        $gudangs = MstGudang::active()->orderBy('gudang_nm')->get(['gudang_id', 'gudang_cd', 'gudang_nm']);
        $kasBanks = \App\Models\Keuangan\MstKasBank::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('tipe_akun')
            ->orderBy('nama_akun')
            ->get(['kas_bank_id', 'kode_akun', 'nama_akun', 'tipe_akun', 'nomor_rekening', 'bank_nama', 'saldo_berjalan']);

        // Cek apakah ada filter spesifik yang aktif
        $hasActiveFilter = !empty($filters['customer_id']) 
            || !empty($filters['tindakan_cd']) 
            || !empty($filters['date_from']) 
            || !empty($filters['date_to'])
            || !empty($filters['gudang_id']);

        // Daftar pesanan (SO) reguler yang telah terkirim (siap dicatat retur)
        $eligibleSos = DatSoHdr::with('customer')
            ->regularSoOnly()
            ->whereIn('status_cd', ['COMPLETED', 'PARTIAL'])
            ->where('deleted_st', false)
            ->orderByDesc('so_tgl')
            ->get(['so_id', 'so_no', 'so_tgl', 'customer_id', 'status_cd', 'total_tagihan']);

        return view('penjualan.retur.index', compact('returns', 'kpi', 'customers', 'gudangs', 'kasBanks', 'search', 'filters', 'eligibleSos', 'hasActiveFilter'));
    }

    /**
     * Halaman form pencatatan retur penjualan lengkap (Dedicated Page, Non-Popup).
     */
    public function create(Request $request): View
    {
        $soId = $request->query('so_id');
        $selectedSo = null;

        if ($soId) {
            $selectedSo = DatSoHdr::with([
                'customer',
                'details.barang.satuanDasar',
                'details.barang.jenisBarang',
                'pengeluaran.gudang',
                'faktur'
            ])
            ->where('deleted_st', false)
            ->whereIn('status_cd', ['COMPLETED', 'PARTIAL'])
            ->find($soId);
        }

        // Daftar seluruh dokumen penjualan (PO / Langsung / Bahan Penolong) yang telah terkirim
        $eligibleSos = DatSoHdr::with('customer')
            ->whereIn('status_cd', ['COMPLETED', 'PARTIAL'])
            ->where('deleted_st', false)
            ->orderByDesc('so_tgl')
            ->orderByDesc('so_id')
            ->get(['so_id', 'so_no', 'so_tgl', 'customer_id', 'status_cd', 'total_tagihan', 'faktur_no', 'surat_jalan_no']);

        // Ringkasan status pembayaran faktur per SO (1 query ringan tanpa N+1)
        $fakturRowsBySo = \App\Models\Penjualan\DatFakturHdr::whereIn('so_id', $eligibleSos->pluck('so_id'))
            ->where('deleted_st', false)
            ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
            ->get(['so_id', 'total_tagihan', 'total_dibayar', 'sisa_piutang', 'status_pembayaran'])
            ->groupBy('so_id');

        $fakturPayStatusBySo = [];
        foreach ($fakturRowsBySo as $fSoId => $rows) {
            $sisa = (float) $rows->sum('sisa_piutang');
            $dibayar = (float) $rows->sum('total_dibayar');
            if ($sisa <= 0.01) {
                $fakturPayStatusBySo[$fSoId] = 'LUNAS';
            } elseif ($dibayar > 0.01) {
                $fakturPayStatusBySo[$fSoId] = 'SEBAGIAN';
            } else {
                $fakturPayStatusBySo[$fSoId] = 'BELUM_LUNAS';
            }
        }

        $gudangs = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_id')
            ->get();

        $defaultGudangId = $gudangs->firstWhere('gudang_cd', 'GDG-FG')?->gudang_id ?? ($gudangs->firstWhere('gudang_cd', 'MFI')?->gudang_id ?? 6);

        // Hitung kuantitas maksimal retur per detail jika ada SO terpilih
        $itemsData = [];
        $selectedSoSisaPiutang = 0.0;
        $selectedSoIsLunas = false;
        $selectedSoTotalDibayar = 0.0;
        $selectedSoCanRefund = true;
        if ($selectedSo) {
            $fakturAgg = \App\Models\Penjualan\DatFakturHdr::where('so_id', $selectedSo->so_id)
                ->where('deleted_st', false)
                ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
                ->get(['sisa_piutang', 'total_dibayar']);
            $selectedSoSisaPiutang = (float) $fakturAgg->sum('sisa_piutang');
            $selectedSoIsLunas = $selectedSoSisaPiutang <= 0.01;

            $alreadyRefunded = (float) DatSoReturHdr::where('so_id', $selectedSo->so_id)
                ->where('deleted_st', false)
                ->where('status_cd', 'CONFIRMED')
                ->where('tindakan_cd', 'REFUND_TUNAI')
                ->sum('total_nilai');
            $selectedSoTotalDibayar = max(0.0, round((float) $fakturAgg->sum('total_dibayar') - $alreadyRefunded, 2));
            $selectedSoCanRefund = $selectedSoTotalDibayar > 0.01;

            $itemsData = $selectedSo->details->map(function ($dtl) use ($selectedSo) {
                $alreadyRetur = (float) DatSoReturDtl::where('sodtl_id', $dtl->sodtl_id)
                    ->whereHas('header', fn($q) => $q->where('status_cd', 'CONFIRMED')->where('deleted_st', false))
                    ->sum('qty_retur');

                $maxReturnable = max(0, (float) $dtl->kirim_qty - $alreadyRetur);
                $effectivePrice = (float) $dtl->pesan_qty > 0 
                    ? ((float) $dtl->subtotal_tagihan / (float) $dtl->pesan_qty) 
                    : (float) $dtl->harga_satuan;

                $shippedBatch = \App\Models\Penjualan\DatPengeluaranDtl::whereHas('header', function ($q) use ($selectedSo) {
                    $q->where('so_id', $selectedSo->so_id)->where('status_cd', '!=', 'BATAL');
                })
                ->where('barang_id', $dtl->barang_id)
                ->whereNotNull('batch_no')
                ->where('batch_no', '!=', '')
                ->value('batch_no');

                return [
                    'sodtl_id'          => $dtl->sodtl_id,
                    'barang_id'         => $dtl->barang_id,
                    'barang_cd'         => $dtl->barang?->barang_cd ?? '-',
                    'barang_nm'         => $dtl->barang?->barang_nm ?? '-',
                    'batch_no'          => $shippedBatch ?? '',
                    'satuan_nm'         => $dtl->satuan ?: ($dtl->barang?->satuanDasar?->satuan_nm ?? 'Karton'),
                    'kirim_qty'         => (float) $dtl->kirim_qty,
                    'already_retur_qty' => $alreadyRetur,
                    'max_returnable'    => $maxReturnable,
                    'effective_price'   => $effectivePrice,
                    'formatted_price'   => 'Rp ' . number_format($effectivePrice, 0, ',', '.'),
                ];
            });
        }

        $nextReturNo = app(\App\Services\Common\CodeGeneratorService::class)->generateSoReturNo(date('Y-m-d'));

        return view('penjualan.retur.create', compact('selectedSo', 'eligibleSos', 'fakturPayStatusBySo', 'gudangs', 'defaultGudangId', 'itemsData', 'selectedSoSisaPiutang', 'selectedSoIsLunas', 'selectedSoTotalDibayar', 'selectedSoCanRefund', 'nextReturNo'));
    }

    /**
     * Menyimpan formulir retur penjualan.
     */
    public function store(Request $request): RedirectResponse
    {
        $soId = (int) $request->input('so_id');
        $validated = $request->validate([
            'so_id'                        => 'required|exists:dat_so_hdr,so_id',
            'retur_tgl'                    => 'required|date',
            'gudang_id'                    => 'required|exists:mst_gudang,gudang_id',
            'tindakan_cd'                  => 'required|in:POTONG_TAGIHAN,TUKAR_GULING,REFUND_TUNAI',
            'alasan_txt'                   => 'required|string|min:3|max:500',
            'items'                        => 'required|array|min:1',
            'items.*.sodtl_id'             => 'required|integer',
            'items.*.qty_retur'            => 'required|numeric|min:0',
            'items.*.batch_no'             => 'nullable|string|max:50',
            'items.*.perlakuan_cd'         => 'required|string|in:MASUK_PERSEDIAAN,DIMUSNAHKAN',
            'items.*.kondisi_cd'           => 'nullable|string|max:50',
            'items.*.catatan_txt'          => 'nullable|string|max:255',
        ], [
            'so_id.required'       => 'Pilih dokumen pesanan (SO) yang akan diretur.',
            'retur_tgl.required'   => 'Tanggal retur wajib diisi.',
            'gudang_id.required'   => 'Pilih gudang tujuan barang masuk.',
            'tindakan_cd.required' => 'Pilih tindakan komersial tagihan.',
            'alasan_txt.required'  => 'Alasan retur / penolakan wajib diisi.',
            'alasan_txt.min'       => 'Alasan retur minimal 3 karakter.',
            'items.required'       => 'Minimal harus ada 1 item barang yang diretur.',
        ]);

        try {
            $retur = $this->soService->recordSalesReturn($soId, $validated, auth()->user());

            $actionMsg = match ($retur->tindakan_cd) {
                'POTONG_TAGIHAN' => "Sisa piutang faktur otomatis dikurangi Rp " . number_format((float) $retur->total_nilai, 0, ',', '.'),
                'TUKAR_GULING'   => "Antrean pengiriman barang pengganti otomatis dibuka di modul Pengeluaran Barang",
                'REFUND_TUNAI'   => "Status Refund Tunai (Rp " . number_format((float) $retur->total_nilai, 0, ',', '.') . ") menunggu pencairan kas/bank",
                default          => "Tindakan komersial tercatat",
            };

            // Jika ada barang yang dimusnahkan, arahkan langsung ke halaman Berita Acara Pemusnahan!
            if ($retur->total_qty_dimusnahkan > 0) {
                return redirect()
                    ->route('penjualan.retur.berita-acara-pemusnahan', $retur->retur_id)
                    ->with('toast_success', "Retur Penjualan {$retur->retur_no} berhasil dicatat! {$actionMsg}. Terdapat {$retur->total_qty_dimusnahkan} unit barang dimusnahkan — silakan cetak Berita Acara Pemusnahan berikut.");
            }

            return redirect()
                ->route('penjualan.retur.index')
                ->with('toast_success', "Retur Penjualan {$retur->retur_no} ({$retur->total_qty} unit) berhasil dicatat! {$actionMsg}.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses retur penjualan: ' . $e->getMessage());
        }
    }

    /**
     * Halaman form Edit Retur Penjualan (Dual-mode menggunakan view create).
     */
    public function edit(int $id): View|RedirectResponse
    {
        $editRetur = DatSoReturHdr::with(['details', 'order.customer', 'order.details.barang.satuanDasar', 'order.pengeluaran', 'order.faktur'])
            ->where('deleted_st', false)
            ->findOrFail($id);

        $editCheck = $this->soService->isSalesReturnEditable($editRetur);
        if (!$editCheck['editable']) {
            return redirect()
                ->route('penjualan.retur.index')
                ->with('error', $editCheck['reason'] ?? "Dokumen retur {$editRetur->retur_no} tidak dapat diedit.");
        }

        $selectedSo = $editRetur->order;
        $eligibleSos = collect([$selectedSo])->filter();

        $gudangs = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_id')
            ->get();
        $defaultGudangId = (int) $editRetur->gudang_id;

        // Sisa piutang & dana terbayar efektif sebelum dokumen retur ini diterapkan
        $fakturAggEdit = \App\Models\Penjualan\DatFakturHdr::where('so_id', $selectedSo->so_id)
            ->where('deleted_st', false)
            ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
            ->get(['sisa_piutang', 'total_dibayar']);
        $currentSisaPiutang = (float) $fakturAggEdit->sum('sisa_piutang');
        $selectedSoSisaPiutang = $editRetur->tindakan_cd === 'POTONG_TAGIHAN'
            ? round($currentSisaPiutang + (float) $editRetur->total_nilai, 2)
            : $currentSisaPiutang;
        $selectedSoIsLunas = $selectedSoSisaPiutang <= 0.01;

        $alreadyRefundedOther = (float) DatSoReturHdr::where('so_id', $selectedSo->so_id)
            ->where('retur_id', '!=', $editRetur->retur_id)
            ->where('deleted_st', false)
            ->where('status_cd', 'CONFIRMED')
            ->where('tindakan_cd', 'REFUND_TUNAI')
            ->sum('total_nilai');
        $selectedSoTotalDibayar = max(0.0, round((float) $fakturAggEdit->sum('total_dibayar') - $alreadyRefundedOther, 2));
        $selectedSoCanRefund = $selectedSoTotalDibayar > 0.01;

        $existingBySodtl = $editRetur->details->keyBy('sodtl_id');

        $itemsData = $selectedSo->details->map(function ($dtl) use ($selectedSo, $editRetur, $existingBySodtl) {
            $alreadyReturOther = (float) DatSoReturDtl::where('sodtl_id', $dtl->sodtl_id)
                ->where('retur_id', '!=', $editRetur->retur_id)
                ->whereHas('header', fn($q) => $q->where('status_cd', 'CONFIRMED')->where('deleted_st', false))
                ->sum('qty_retur');

            $existing = $existingBySodtl->get($dtl->sodtl_id);
            $effectiveKirim = (float) $dtl->kirim_qty;
            if ($editRetur->tindakan_cd === 'TUKAR_GULING' && $existing) {
                $effectiveKirim = min((float) $dtl->pesan_qty, $effectiveKirim + (float) $existing->qty_retur);
            }

            $maxReturnable = max(0, $effectiveKirim - $alreadyReturOther);
            $effectivePrice = (float) $dtl->pesan_qty > 0
                ? ((float) $dtl->subtotal_tagihan / (float) $dtl->pesan_qty)
                : (float) $dtl->harga_satuan;

            $shippedBatch = $existing?->batch_no ?: (\App\Models\Penjualan\DatPengeluaranDtl::whereHas('header', function ($q) use ($selectedSo) {
                $q->where('so_id', $selectedSo->so_id)->where('status_cd', '!=', 'BATAL');
            })
            ->where('barang_id', $dtl->barang_id)
            ->whereNotNull('batch_no')
            ->where('batch_no', '!=', '')
            ->value('batch_no') ?? '');

            return [
                'sodtl_id'          => $dtl->sodtl_id,
                'barang_id'         => $dtl->barang_id,
                'barang_cd'         => $dtl->barang?->barang_cd ?? '-',
                'barang_nm'         => $dtl->barang?->barang_nm ?? '-',
                'batch_no'          => $shippedBatch,
                'satuan_nm'         => $dtl->satuan ?: ($dtl->barang?->satuanDasar?->satuan_nm ?? 'Karton'),
                'kirim_qty'         => $effectiveKirim,
                'already_retur_qty' => $alreadyReturOther,
                'max_returnable'    => $maxReturnable,
                'effective_price'   => $effectivePrice,
                'formatted_price'   => 'Rp ' . number_format($effectivePrice, 0, ',', '.'),
                'init_qty_retur'    => $existing ? (float) $existing->qty_retur : 0,
                'init_perlakuan_cd' => $existing?->perlakuan_cd ?: 'MASUK_PERSEDIAAN',
                'init_kondisi_cd'   => $existing?->kondisi_cd ?: 'RUSAK_KEMASAN',
            ];
        });

        $isEdit = true;

        return view('penjualan.retur.create', compact(
            'isEdit',
            'editRetur',
            'selectedSo',
            'eligibleSos',
            'gudangs',
            'defaultGudangId',
            'itemsData',
            'selectedSoSisaPiutang',
            'selectedSoIsLunas',
            'selectedSoTotalDibayar',
            'selectedSoCanRefund'
        ));
    }

    /**
     * Memperbarui dokumen Retur Penjualan (Full Edit: Rollback & Re-Apply).
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'retur_tgl'            => 'required|date',
            'gudang_id'            => 'required|exists:mst_gudang,gudang_id',
            'tindakan_cd'          => 'required|in:POTONG_TAGIHAN,TUKAR_GULING,REFUND_TUNAI',
            'alasan_txt'           => 'required|string|min:3|max:500',
            'items'                => 'required|array|min:1',
            'items.*.sodtl_id'     => 'required|integer',
            'items.*.qty_retur'    => 'required|numeric|min:0',
            'items.*.batch_no'     => 'nullable|string|max:50',
            'items.*.perlakuan_cd' => 'required|string|in:MASUK_PERSEDIAAN,DIMUSNAHKAN',
            'items.*.kondisi_cd'   => 'nullable|string|max:50',
            'items.*.catatan_txt'  => 'nullable|string|max:255',
        ], [
            'retur_tgl.required'   => 'Tanggal retur wajib diisi.',
            'gudang_id.required'   => 'Pilih gudang tujuan barang masuk.',
            'tindakan_cd.required' => 'Pilih tindakan komersial tagihan.',
            'alasan_txt.required'  => 'Alasan retur / penolakan wajib diisi.',
            'alasan_txt.min'       => 'Alasan retur minimal 3 karakter.',
            'items.required'       => 'Minimal harus ada 1 item barang yang diretur.',
        ]);

        try {
            $result = $this->soService->updateSalesReturn($id, $validated, auth()->user());
            $retur = $result['retur'];

            if (!$result['changed']) {
                return redirect()
                    ->route('penjualan.retur.index')
                    ->with('toast_success', "Tidak ada perubahan pada dokumen Retur {$retur->retur_no}.");
            }

            if ($retur->total_qty_dimusnahkan > 0) {
                return redirect()
                    ->route('penjualan.retur.berita-acara-pemusnahan', $retur->retur_id)
                    ->with('toast_success', "Retur Penjualan {$retur->retur_no} berhasil diperbarui. Terdapat {$retur->total_qty_dimusnahkan} unit barang dimusnahkan.");
            }

            return redirect()
                ->route('penjualan.retur.index')
                ->with('toast_success', "Retur Penjualan {$retur->retur_no} berhasil diperbarui.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal memperbarui retur penjualan: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan Berita Acara Pemusnahan Produk Jadi (Scrap Report) berbasis Web & Siap Cetak (A4).
     */
    public function beritaAcaraPemusnahanWeb(int $id): View
    {
        $retur = DatSoReturHdr::with(['order.customer', 'customer', 'gudang', 'details.barang.satuanDasar'])->findOrFail($id);

        return view('penjualan.retur.berita_acara_pemusnahan', compact('retur'));
    }

    /**
     * Mengambil data rincian barang SO terkirim untuk formulir modal retur (AJAX).
     */
    public function getSoData(int $id): JsonResponse
    {
        $so = DatSoHdr::with(['customer', 'details.barang.satuanDasar', 'pengeluaran', 'faktur'])
            ->where('deleted_st', false)
            ->findOrFail($id);

        if (!in_array($so->status_cd, ['COMPLETED', 'PARTIAL'])) {
            return response()->json([
                'status'  => 'error',
                'message' => "Dokumen SO {$so->so_no} berstatus {$so->status_cd}. Hanya pesanan yang sudah terkirim (COMPLETED / PARTIAL) yang dapat diretur.",
            ], 422);
        }

        $items = $so->details->map(function ($dtl) use ($so) {
            $alreadyRetur = (float) DatSoReturDtl::where('sodtl_id', $dtl->sodtl_id)
                ->whereHas('header', fn($q) => $q->where('status_cd', 'CONFIRMED')->where('deleted_st', false))
                ->sum('qty_retur');

            $maxReturnable = max(0, (float) $dtl->kirim_qty - $alreadyRetur);
            $effectivePrice = (float) $dtl->pesan_qty > 0 
                ? ((float) $dtl->subtotal_tagihan / (float) $dtl->pesan_qty) 
                : (float) $dtl->harga_satuan;

            $shippedBatch = \App\Models\Penjualan\DatPengeluaranDtl::whereHas('header', function ($q) use ($so) {
                $q->where('so_id', $so->so_id)->where('status_cd', '!=', 'BATAL');
            })
            ->where('barang_id', $dtl->barang_id)
            ->whereNotNull('batch_no')
            ->where('batch_no', '!=', '')
            ->value('batch_no');

            return [
                'sodtl_id'          => $dtl->sodtl_id,
                'barang_id'         => $dtl->barang_id,
                'barang_cd'         => $dtl->barang?->barang_cd ?? '-',
                'barang_nm'         => $dtl->barang?->barang_nm ?? '-',
                'batch_no'          => $shippedBatch ?? '',
                'satuan_nm'         => $dtl->barang?->satuanDasar?->satuan_nm ?? 'Unit',
                'kirim_qty'         => (float) $dtl->kirim_qty,
                'already_retur_qty' => $alreadyRetur,
                'max_returnable'    => $maxReturnable,
                'effective_price'   => $effectivePrice,
                'formatted_price'   => 'Rp ' . number_format($effectivePrice, 0, ',', '.'),
            ];
        });

        $fakturAggAjax = \App\Models\Penjualan\DatFakturHdr::where('so_id', $so->so_id)
            ->where('deleted_st', false)
            ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
            ->get(['sisa_piutang', 'total_dibayar']);
        $sisaPiutangSo = (float) $fakturAggAjax->sum('sisa_piutang');
        $alreadyRefundedAjax = (float) DatSoReturHdr::where('so_id', $so->so_id)
            ->where('deleted_st', false)
            ->where('status_cd', 'CONFIRMED')
            ->where('tindakan_cd', 'REFUND_TUNAI')
            ->sum('total_nilai');
        $availableRefundSo = max(0.0, round((float) $fakturAggAjax->sum('total_dibayar') - $alreadyRefundedAjax, 2));

        return response()->json([
            'status' => 'success',
            'data'   => [
                'so_id'             => $so->so_id,
                'so_no'             => $so->so_no,
                'customer_nm'       => $so->customer?->customer_nm ?? '-',
                'so_tgl_formatted'  => $so->so_tgl ? $so->so_tgl->format('d/m/Y') : '-',
                'sj_no'             => $so->surat_jalan_no ?: ($so->pengeluaran?->first()?->pengeluaran_no ?: '-'),
                'faktur_no'         => $so->faktur_no ?: ($so->faktur?->faktur_no ?: '-'),
                'status_cd'         => $so->status_cd ?? '-',
                'sisa_piutang_so'   => $sisaPiutangSo,
                'is_faktur_lunas'   => $sisaPiutangSo <= 0.01,
                'total_dibayar_so'  => $availableRefundSo,
                'can_refund_tunai'  => $availableRefundSo > 0.01,
                'items'             => $items,
            ],
        ]);
    }

    /**
     * Tampilan detail dokumen retur penjualan (diarahkan ke detail SO bersangkutan).
     */
    public function show(int $id): RedirectResponse
    {
        $retur = DatSoReturHdr::with('order')->where('deleted_st', false)->findOrFail($id);
        $soNo = (string) ($retur->order?->so_no ?? '');
        if (str_contains($soNo, '/PJL/')) {
            return redirect()->route('penjualan.direct.show', $retur->so_id);
        }
        if (str_contains($soNo, '/JBP/')) {
            return redirect()->route('penjualan.bahan-penolong.show', $retur->so_id);
        }
        return redirect()->to(route('penjualan.so.show', $retur->so_id) . '#retur-penjualan');
    }

    /**
     * Membatalkan dokumen retur penjualan (Void) dan menyesuaikan stok kembali.
     */
    public function void(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'reason' => 'required|string|max:255',
        ], [
            'reason.required' => 'Alasan pembatalan retur wajib diisi.',
        ]);

        try {
            $retur = $this->soService->voidSalesReturn($id, $request->input('reason'), auth()->user()?->name);

            return back()->with('toast_success', "Dokumen Retur {$retur->retur_no} berhasil dibatalkan (VOID) dan stok fisik telah disesuaikan kembali.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal membatalkan retur: ' . $e->getMessage());
        }
    }

    /**
     * Mencatat pencairan dana Refund Tunai / Transfer Bank (BKK) kepada customer.
     */
    public function settleRefund(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'metode_bayar' => 'required|in:CASH,TRANSFER',
            'kas_bank_id'  => 'required|exists:mst_kas_bank,kas_bank_id',
            'tgl_bayar'    => 'required|date',
            'ref_no'       => 'nullable|string|max:100',
            'catatan'      => 'nullable|string|max:500',
        ], [
            'metode_bayar.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'kas_bank_id.required'  => 'Pilih akun Kas / Rekening Bank sumber dana.',
            'tgl_bayar.required'    => 'Tanggal pencairan refund wajib diisi.',
        ]);

        try {
            $retur = $this->soService->settleSalesReturnRefund($id, $validated, auth()->user());

            return back()->with(
                'toast_success',
                "Refund Tunai untuk {$retur->retur_no} sebesar Rp " . number_format((float) $retur->total_nilai, 0, ',', '.') . " berhasil dicairkan melalui {$retur->refundKasBank?->nama_akun}."
            );
        } catch (Exception $e) {
            return back()->with('error', 'Gagal mencatat pencairan refund: ' . $e->getMessage());
        }
    }

    /**
     * Export Berita Acara Retur Penjualan resmi ke format PDF.
     */
    public function exportPdf(int $id): Response
    {
         $retur = DatSoReturHdr::with(['order', 'customer', 'gudang', 'details.barang'])->where('deleted_st', false)->findOrFail($id);

         $logoPath = public_path('images/logo.png');
         $logoBase64 = null;
         if (file_exists($logoPath)) {
             $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
         }

         $pdf = Pdf::loadView('penjualan.retur.pdf_berita_acara', [
             'retur'      => $retur,
             'logoBase64' => $logoBase64,
             'printedAt'  => now()->translatedFormat('d F Y H:i'),
             'printedBy'  => auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->name ?? 'Administrator'),
         ]);

         $pdf->setPaper('a4', 'portrait');

         $fileName = 'BERITA_ACARA_RETUR_' . preg_replace('/[^A-Za-z0-9\-]/', '', $retur->retur_no) . '.pdf';
         return $pdf->stream($fileName);
     }

    /**
     * Export Berita Acara Pemusnahan Produk Jadi (Scrap Report) ke format PDF.
     */
    public function exportPemusnahanPdf(int $id): Response
    {
        $retur = DatSoReturHdr::with(['order', 'customer', 'gudang', 'details.barang'])->where('deleted_st', false)->findOrFail($id);

        $logoPath = public_path('images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('penjualan.retur.pdf_pemusnahan', [
            'retur'      => $retur,
            'logoBase64' => $logoBase64,
            'printedAt'  => now()->translatedFormat('d F Y H:i'),
            'printedBy'  => auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->nama_lengkap ?? 'Administrator'),
        ]);

        $pdf->setPaper('a4', 'portrait');

        $fileName = 'BAP_PEMUSNAHAN_' . preg_replace('/[^A-Za-z0-9\-]/', '', $retur->retur_no) . '.pdf';
        return $pdf->stream($fileName);
    }

    /**
     * Export Rekapitulasi Retur Penjualan ke format Excel (.xlsx) sesuai filter aktif.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $search = $request->query('search');
        $filters = [
            'customer_id'   => $request->query('customer_id'),
            'gudang_id'     => $request->query('gudang_id'),
            'tindakan_cd'   => $request->query('tindakan_cd'),
            'status_cd'     => $request->query('status_cd'),
            'settle_status' => $request->query('settle_status'),
            'date_from'     => $request->query('date_from'),
            'date_to'       => $request->query('date_to'),
        ];

        $returns = $this->soService->getReturnsForExport($search, $filters);

        $customerNm = null;
        if (!empty($filters['customer_id'])) {
            $customerNm = MstCustomer::find($filters['customer_id'])?->customer_nm;
        }

        $printedBy = auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->nama_lengkap ?? 'Administrator');
        $printedAt = now()->translatedFormat('d F Y H:i');

        $export = new ReturPenjualanExport(
            $returns,
            $search,
            $filters,
            $customerNm,
            $printedBy,
            $printedAt
        );

        $fileName = 'REKAP_RETUR_PENJUALAN_' . date('Ymd_His') . '.xlsx';
        return $export->download($fileName);
    }
}

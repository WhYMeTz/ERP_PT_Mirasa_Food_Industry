<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Penjualan\StorePengeluaranRequest;
use App\Services\Common\CodeGeneratorService;
use App\Services\Penjualan\PengeluaranBarangService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PengeluaranBarangController extends Controller
{
    public function __construct(
        protected PengeluaranBarangService $pengeluaranService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Halaman Utama: Daftar Dokumen Pengeluaran Barang (Surat Jalan Outbound).
     */
    public function index(Request $request): View
    {
        $perPage  = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }
        $search   = $request->input('search');
        $status   = $request->input('status');
        $date     = $request->input('date');

        $suratJalanList = $this->pengeluaranService->getAllPaginated(
            perPage: $perPage,
            search: $search,
            status: $status,
            date: $date
        );

        $metrics = $this->pengeluaranService->getMetrics();
        $readyOrders = $this->pengeluaranService->getReadyToShipOrders();
        
        $tab = $request->input('tab');
        if (!$tab) {
            $tab = ($search || $status || $date) ? 'sj' : 'antrean';
        }

        return view('penjualan.pengeluaran.index', compact(
            'suratJalanList',
            'metrics',
            'readyOrders',
            'search',
            'status',
            'date',
            'tab'
        ));
    }

    /**
     * Halaman Buat Dokumen Pengeluaran Barang / Surat Jalan Baru.
     */
    public function create(Request $request): View
    {
        $readyOrders = $this->pengeluaranService->getReadyToShipOrders();
        $gudangList = $request->user()?->getAllowedGudangList()
            ?? \App\Models\MasterData\MstGudang::active()->orderBy('gudang_id')->get();
        $defaultGudangId = $request->filled('gudang_id')
            ? (int) $request->input('gudang_id')
            : \App\Models\MasterData\MstGudang::resolveDefaultGudangId($request->user(), $gudangList);

        $selectedSoId = $request->input('so_id') ? (int) $request->input('so_id') : null;
        $prefilledData = null;

        if ($selectedSoId) {
            try {
                $prefilledData = $this->pengeluaranService->getSoDetailForShipping($selectedSoId, $defaultGudangId);
            } catch (Exception $e) {
                $selectedSoId = null;
            }
        }

        $defaultSjNo = $prefilledData['suggested_sj_no'] ?? $this->codeGenerator->generateSuratJalanNo(now()->toDateString(), null, $defaultGudangId);

        return view('penjualan.pengeluaran.create', compact(
            'readyOrders',
            'gudangList',
            'defaultGudangId',
            'selectedSoId',
            'prefilledData',
            'defaultSjNo'
        ));
    }

    /**
     * AJAX: Ambil rincian data PO & stok fisik Gudang FG untuk form Surat Jalan.
     */
    public function ajaxSoDetail(Request $request, int $id): JsonResponse
    {
        try {
            $gudangId = $request->filled('gudang_id') ? (int) $request->input('gudang_id') : null;
            $data = $this->pengeluaranService->getSoDetailForShipping($id, $gudangId);

            return response()->json([
                'success' => true,
                'data'    => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat rincian pesanan: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Simpan Pengeluaran Barang, potong stok FEFO di Gudang FG, dan terbitkan Surat Jalan.
     */
    public function store(StorePengeluaranRequest $request): RedirectResponse
    {
        try {
            $userName = auth()->user()?->nama_lengkap ?? 'Administrator';
            $pengeluaran = $this->pengeluaranService->createPengeluaran($request->validated(), $userName);

            return redirect()
                ->route('penjualan.pengeluaran.show', $pengeluaran->pengeluaran_id)
                ->with('toast_success', "Surat Jalan {$pengeluaran->pengeluaran_no} berhasil diterbitkan! Stok fisik gudang telah otomatis dipotong via FEFO.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran barang: ' . $e->getMessage());
        }
    }

    /**
     * Halaman Detail Dokumen Pengeluaran Barang / Lembar Surat Jalan.
     */
    public function show(int $id): View
    {
        $pengeluaran = $this->pengeluaranService->getById($id);
        $barangIds = $pengeluaran->details->pluck('barang_id')->filter()->unique()->values()->all();
        $availableBatchesMap = $this->pengeluaranService->getAvailableFgBatchesMap($barangIds);

        return view('penjualan.pengeluaran.show', compact('pengeluaran', 'availableBatchesMap'));
    }

    /**
     * Koreksi / Tukar Batch Aktual pada Surat Jalan aktif (tanpa membatalkan faktur).
     */
    public function correctBatch(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'pengeluaran_dtl_id' => 'required|integer',
            'new_batch_no'       => 'required|string|max:100',
            'qty_swap'           => 'required|numeric|min:0.0001',
            'reason'             => 'required|string|max:255',
        ], [
            'new_batch_no.required' => 'Pilih batch fisik aktual yang terbawa.',
            'qty_swap.required'     => 'Masukkan kuantitas yang dikoreksi.',
            'reason.required'       => 'Alasan koreksi batch wajib diisi untuk jejak audit traceability.',
        ]);

        try {
            $actor = auth()->user()?->name ?? 'Administrator';
            $pengeluaran = $this->pengeluaranService->correctBatchAllocation(
                pengeluaranId: $id,
                pengeluaranDtlId: (int) $validated['pengeluaran_dtl_id'],
                newBatchNo: $validated['new_batch_no'],
                qtySwap: (float) $validated['qty_swap'],
                reason: $validated['reason'],
                userName: $actor
            );

            return redirect()
                ->route('penjualan.pengeluaran.show', $pengeluaran->pengeluaran_id)
                ->with('toast_success', "Koreksi batch pada Surat Jalan {$pengeluaran->pengeluaran_no} berhasil disimpan. Kartu stok telah disesuaikan otomatis tanpa mengubah Faktur.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menyimpan koreksi batch: ' . $e->getMessage());
        }
    }

    /**
     * Halaman Buat Dokumen Pengeluaran Sampel / Promosi (Non-PO).
     */
    public function createSample(): View
    {
        $defaultSampleNo = $this->codeGenerator->generateBuktiPengeluaranSampelNo(now()->toDateString());
        $availableProducts = $this->pengeluaranService->getAvailableFgProducts();
        $customers = \App\Models\MasterData\MstCustomer::where('active_st', true)->where('deleted_st', false)->orderBy('customer_nm')->get();

        return view('penjualan.pengeluaran.create-sample', [
            'defaultSampleNo'   => $defaultSampleNo,
            'defaultSjNo'       => $defaultSampleNo, // fallback
            'availableProducts' => $availableProducts,
            'customers'         => $customers,
        ]);
    }

    /**
     * Simpan Pengeluaran Sampel, potong stok FEFO di gudang, dan terbitkan Bukti Pengeluaran Sampel.
     */
    public function storeSample(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pengeluaran_no'      => 'nullable|string|max:50',
            'pengeluaran_tgl'     => 'required|date',
            'tipe_pengeluaran_cd' => 'required|string|in:SAMPLE,PROMOSI,INTERNAL,HADIAH',
            'customer_id'         => 'nullable|integer|exists:mst_customer,customer_id',
            'penerima_nm'         => 'required|string|max:150',
            'keperluan_txt'       => 'required|string|max:255',
            'otorisasi_oleh'      => 'nullable|string|max:100',
            'catatan_txt'         => 'nullable|string|max:500',
            'items'               => 'required|array|min:1',
            'items.*.barang_id'   => 'required|integer|exists:mst_barang,barang_id',
            'items.*.batch_no'    => 'nullable|string',
            'items.*.kirim_qty'   => 'required|numeric|min:0.01',
            'items.*.catatan_txt' => 'nullable|string|max:255',
        ], [
            'penerima_nm.required'   => 'Nama penerima / pemohon sampel wajib diisi.',
            'keperluan_txt.required' => 'Keperluan pengeluaran sampel wajib diisi.',
            'items.required'         => 'Minimal satu produk jadi harus dipilih.',
            'items.*.kirim_qty.min'  => 'Jumlah karton sampel minimal 0.01.',
        ]);

        try {
            $userName = auth()->user()?->nama_lengkap ?? 'Administrator';
            $pengeluaran = $this->pengeluaranService->createPengeluaranSample($validated, $userName);

            return redirect()
                ->route('penjualan.pengeluaran.show', $pengeluaran->pengeluaran_id)
                ->with('toast_success', "Bukti Pengeluaran Sampel {$pengeluaran->pengeluaran_no} berhasil dicatat! Stok fisik gudang telah dipotong via FEFO.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran sampel: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Lembar Dokumen Surat Jalan Resmi (PDF).
     * Otomatis memilih template IFM (Cap Payung), Ber-PPN, Non-PPN, atau Sampel.
     */
    public function exportPdf(Request $request, int $id): Response
    {
        $pengeluaran = $this->pengeluaranService->getById($id);
        $order = $pengeluaran->order;

        $logoPath = public_path('images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        // Jika dokumen merupakan Pengeluaran Sampel / Non-PO
        if ($pengeluaran->isSample()) {
            $pdf = Pdf::loadView('penjualan.pengeluaran.pdf_surat_jalan_sample', [
                'pengeluaran' => $pengeluaran,
                'logoBase64'  => $logoBase64,
                'printedAt'   => now()->translatedFormat('d F Y H:i'),
                'printedBy'   => auth()->user()?->name ?: (auth()->user()?->nama_lengkap ?: (auth()->user()?->username ?: 'Administrator')),
            ]);
            $pdf->setPaper('a4', 'portrait');
            $cleanSjNo = preg_replace('/[^A-Za-z0-9\-]/', '', $pengeluaran->pengeluaran_no);
            return $pdf->stream('BUKTI_PENGELUARAN_SAMPEL-' . $cleanSjNo . '.pdf');
        }

        $tipeParam = $request->query('tipe');
        $custNmUpper = strtoupper($pengeluaran->customer?->customer_nm ?? '');
        $custCdUpper = strtoupper($pengeluaran->customer?->customer_cd ?? '');
        $klasifikasi = $pengeluaran->customer?->klasifikasi;

        // 1. Deteksi Khusus IFM (Indofood)
        $isIfm = $tipeParam === 'ifm' || ($tipeParam !== 'ppn' && $tipeParam !== 'non_ppn' && $tipeParam !== 'alfa' && $tipeParam !== 'midi' && $tipeParam !== 'idm' && (
            $klasifikasi === 'IFM' ||
            str_contains($custNmUpper, 'INDOFOOD') ||
            str_contains($custNmUpper, 'IFM') ||
            str_contains($custNmUpper, 'FORTUNA') ||
            str_contains($custCdUpper, 'IFM')
        ));

        // 2. Deteksi Khusus ALFA & MIDI (Alfamart & Alfamidi - Layout Sama Sesuai Standar Mirasa)
        $isAlfaMidi = $tipeParam === 'alfa' || $tipeParam === 'midi' || ($tipeParam !== 'ppn' && $tipeParam !== 'non_ppn' && $tipeParam !== 'ifm' && $tipeParam !== 'idm' && (
            $klasifikasi === 'MIDI_ALFA' ||
            str_contains($custCdUpper, 'ALFA') ||
            str_contains($custCdUpper, 'MIDI') ||
            str_contains($custNmUpper, 'ALFA') ||
            str_contains($custNmUpper, 'SUMBER ALFARIA') ||
            str_contains($custNmUpper, 'MIDI') ||
            str_contains($custNmUpper, 'MIDI UTAMA')
        ));

        // 3. Deteksi Khusus IDM (Indomaret)
        $isIdm = $tipeParam === 'idm' || ($tipeParam !== 'ppn' && $tipeParam !== 'non_ppn' && $tipeParam !== 'ifm' && $tipeParam !== 'alfa' && $tipeParam !== 'midi' && (
            $klasifikasi === 'IDM' ||
            str_contains($custCdUpper, 'IDM') ||
            str_contains($custCdUpper, 'DC-YOGYA') ||
            str_contains($custNmUpper, 'INDOMARET')
        ));

        if ($isIfm) {
            $viewName = 'penjualan.so.pdf_surat_jalan_ifm';
            $prefix = 'SURAT_JALAN_IFM-';
            $isPpn = false;
        } elseif ($isAlfaMidi) {
            $viewName = 'penjualan.so.pdf_surat_jalan_alfa';
            $prefix = (str_contains($custCdUpper, 'MIDI') || str_contains($custNmUpper, 'MIDI')) ? 'SURAT_JALAN_MIDI-' : 'SURAT_JALAN_ALFA-';
            $isPpn = false;
        } elseif ($isIdm) {
            $viewName = 'penjualan.so.pdf_surat_jalan_idm';
            $prefix = 'SURAT_JALAN_IDM-';
            $isPpn = false;
        } else {
            $fakturUpper = strtoupper($order?->faktur_no ?? '');
            $isPpn = $tipeParam === 'ppn' || ($tipeParam !== 'non_ppn' && (
                str_contains($fakturUpper, 'PM.A') ||
                ($order && $order->ppn_nominal > 0) ||
                ($order && $order->ppn_tipe === 'PPN_11')
            ));

            $viewName = $isPpn ? 'penjualan.so.pdf_surat_jalan_ppn' : 'penjualan.so.pdf_surat_jalan_non_ppn';
            $prefix = $isPpn ? 'SURAT_JALAN_PPN-' : 'SURAT_JALAN_NON_PPN-';
        }

        $pdf = Pdf::loadView($viewName, [
            'order'        => $order,
            'pengeluaran'  => $pengeluaran,
            'logoBase64'   => $logoBase64,
            'printedAt'    => now()->translatedFormat('d F Y H:i'),
            'printedBy'    => auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->nama_lengkap ?? 'Administrator'),
            'isPpn'        => $isPpn,
        ]);

        $pdf->setPaper('a4', 'portrait');

        $cleanSjNo = preg_replace('/[^A-Za-z0-9\-]/', '', $pengeluaran->pengeluaran_no);
        $fileName = $prefix . $cleanSjNo . '.pdf';

        return $pdf->stream($fileName);
    }

    /**
     * Cetak Picking List / Daftar Muat Barang (PDF) untuk Checker & Tim Muat Gudang FG.
     */
    public function exportPickingList(int $id)
    {
        $pengeluaran = $this->pengeluaranService->getById($id);
        $order = $pengeluaran->order;

        $logoPath = public_path('images/logo.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        // Ambil tanggal kadaluarsa tiap (barang_id, batch_no) dari DatStokBatch
        $barangIds = $pengeluaran->details->pluck('barang_id')->filter()->unique()->values()->all();
        $batchNos = $pengeluaran->details->pluck('batch_no')->filter()->unique()->values()->all();

        $batchExpMap = [];
        if (!empty($barangIds) && !empty($batchNos)) {
            $stokBatches = \App\Models\Gudang\DatStokBatch::whereIn('barang_id', $barangIds)
                ->whereIn('batch_no', $batchNos)
                ->whereNotNull('expired_tgl')
                ->orderBy('expired_tgl', 'asc')
                ->get(['barang_id', 'batch_no', 'expired_tgl']);

            foreach ($stokBatches as $sb) {
                $key = $sb->barang_id . '::' . $sb->batch_no;
                if (!isset($batchExpMap[$key])) {
                    $batchExpMap[$key] = \Carbon\Carbon::parse($sb->expired_tgl)->format('d/m/Y');
                }
            }
        }

        $pdf = Pdf::loadView('penjualan.pengeluaran.pdf_picking_list', [
            'order'       => $order,
            'pengeluaran' => $pengeluaran,
            'batchExpMap' => $batchExpMap,
            'logoBase64'  => $logoBase64,
            'printedAt'   => now()->locale('id')->translatedFormat('d F Y H:i'),
            'printedBy'   => auth()->user()?->name ?: (auth()->user()?->nama_lengkap ?: (auth()->user()?->username ?: 'Administrator')),
        ]);

        $pdf->setPaper('a4', 'portrait');

        $cleanSjNo = preg_replace('/[^A-Za-z0-9\-]/', '', $pengeluaran->pengeluaran_no);
        return $pdf->stream('PICKING_LIST-' . $cleanSjNo . '.pdf');
    }

    /**
     * Batalkan Pengiriman Surat Jalan & Kembalikan Stok Fisik ke Gudang FG.
     */
    public function void(Request $request, int $id): RedirectResponse
    {
        if (!auth()->user()?->canVoidPengeluaran()) {
            return back()->with('error', 'Akses ditolak: Staf/Admin Gudang tidak memiliki otorisasi untuk membatalkan (void) Surat Jalan. Pembatalan hanya dapat diproses oleh Supervisor Gudang, Sales Admin, Finance, atau Superadmin.');
        }

        $request->validate([
            'reason' => 'required|string|max:255',
        ], [
            'reason.required' => 'Alasan pembatalan pengiriman wajib diisi.',
        ]);

        try {
            $userName = auth()->user()?->nama_lengkap ?? 'Administrator';
            $pengeluaran = $this->pengeluaranService->voidPengeluaran($id, $request->input('reason'), $userName);

            return redirect()
                ->route('penjualan.pengeluaran.show', $pengeluaran->pengeluaran_id)
                ->with('toast_success', "Surat Jalan {$pengeluaran->pengeluaran_no} berhasil dibatalkan dan seluruh stok fisik telah dikembalikan ke Gudang FG.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal membatalkan pengiriman: ' . $e->getMessage());
        }
    }
}

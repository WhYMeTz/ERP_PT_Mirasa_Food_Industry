<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\MasterData\MstGudang;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\TransferGudangService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransferGudangController extends Controller
{
    public function __construct(
        protected TransferGudangService $transferService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Tampilan daftar riwayat dokumen transfer antar-gudang
     */
    public function index(Request $request): View|JsonResponse
    {
        $filters = [
            'search'           => $request->input('search'),
            'gudang_asal_id'   => $request->input('gudang_asal_id'),
            'gudang_tujuan_id' => $request->input('gudang_tujuan_id'),
            'status_st'        => $request->input('status_st'),
            'start_date'       => $request->input('start_date'),
            'end_date'         => $request->input('end_date'),
        ];

        $isAjaxRefresh = $request->boolean('ajax_refresh') || $request->ajax();
        if ($request->query->has('ajax_refresh')) {
            $request->query->remove('ajax_refresh');
        }

        $user = Auth::user();
        if ($user && !$user->isSuperAdmin()) {
            $filters['allowed_gudang_ids'] = $user->getAllowedGudangIds();
        }

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50], true)) {
            $perPage = 15;
        }

        $transfers = $this->transferService->getPaginated($filters, $perPage);
        $kpiCounts = $this->transferService->getKpiCounts($filters);

        $hasActiveFilter = trim((string) ($filters['search'] ?? '')) !== ''
            || !empty($filters['gudang_asal_id'])
            || !empty($filters['gudang_tujuan_id'])
            || !empty($filters['status_st'])
            || !empty($filters['start_date'])
            || !empty($filters['end_date']);

        if ($isAjaxRefresh) {
            $html = view('gudang.transfer.partials.table-content', compact(
                'transfers',
                'perPage',
                'hasActiveFilter'
            ))->render();

            return response()->json([
                'status'     => 'success',
                'html'       => $html,
                'total'      => $transfers->total(),
                'has_filter' => $hasActiveFilter,
            ]);
        }

        $gudangList = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm')
            ->get();

        return view('gudang.transfer.index', compact('transfers', 'filters', 'gudangList', 'kpiCounts', 'perPage', 'hasActiveFilter'));
    }

    /**
     * Export Rekap Transfer Antar-Gudang ke CSV (UTF-8 BOM)
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = [
            'search'           => $request->input('search'),
            'gudang_asal_id'   => $request->input('gudang_asal_id'),
            'gudang_tujuan_id' => $request->input('gudang_tujuan_id'),
            'status_st'        => $request->input('status_st'),
            'start_date'       => $request->input('start_date'),
            'end_date'         => $request->input('end_date'),
        ];

        $user = Auth::user();
        if ($user && !$user->isSuperAdmin()) {
            $filters['allowed_gudang_ids'] = $user->getAllowedGudangIds();
        }

        $items = $this->transferService->getExportItems($filters);
        $filename = 'transfer-antar-gudang-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'No Transfer',
                'Tanggal',
                'Status',
                'Gudang Asal',
                'Entitas Asal',
                'Gudang Tujuan',
                'Entitas Tujuan',
                'No Surat Jalan',
                'No Segel',
                'Sopir',
                'Nopol Kendaraan',
                'Kode Barang',
                'Nama Barang',
                'Batch No',
                'Grade',
                'Tgl Kadaluarsa',
                'Qty Kirim',
                'Qty Terima',
                'Qty Selisih',
                'Satuan',
                'Harga Satuan',
                'Total Nilai',
                'Catatan',
            ]);

            foreach ($items as $idx => $item) {
                $hdr = $item->header;
                $qtyKirim = (float) $item->qty_transfer;
                $qtyTerima = $item->qty_terima !== null ? (float) $item->qty_terima : ($hdr?->isInTransit() ? 0.0 : $qtyKirim);
                $qtySelisih = (float) ($item->qty_selisih ?? 0);

                fputcsv($handle, [
                    $idx + 1,
                    $hdr?->transfer_no ?? '-',
                    $hdr?->transfer_tgl ? $hdr->transfer_tgl->format('Y-m-d') : '-',
                    $hdr?->status_st ?? '-',
                    $hdr?->gudangAsal?->gudang_nm ?? '-',
                    $hdr?->gudangAsal?->entity_cd ?? '-',
                    $hdr?->gudangTujuan?->gudang_nm ?? '-',
                    $hdr?->gudangTujuan?->entity_cd ?? '-',
                    $hdr?->no_surat_jalan ?: '-',
                    $hdr?->no_segel ?: '-',
                    $hdr?->sopir_nama ?: '-',
                    $hdr?->nopol_kendaraan ?: '-',
                    $item->barang?->barang_cd ?? '-',
                    $item->barang?->barang_nm ?? '-',
                    $item->batch_no ?? '-',
                    $item->grade_cd ?? '-',
                    $item->expired_tgl ? $item->expired_tgl->format('Y-m-d') : '-',
                    number_format($qtyKirim, 4, '.', ''),
                    $item->qty_terima !== null ? number_format($qtyTerima, 4, '.', '') : '-',
                    number_format($qtySelisih, 4, '.', ''),
                    $item->barang?->satuanDasar?->satuan_nm ?? 'Unit',
                    number_format((float) $item->harga_satuan, 2, '.', ''),
                    number_format((float) $item->total_harga, 2, '.', ''),
                    $item->catatan_txt ?: ($hdr?->catatan_txt ?: '-'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Formulir pencatatan transfer antar-gudang baru
     */
    public function create(Request $request): View
    {
        $user = Auth::user();
        $allowedGudangs = $user ? $user->getAllowedGudangList() : collect();

        $allGudangs = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm')
            ->get();

        $suggestedNo = $this->codeGenerator->generateTransferNo();

        return view('gudang.transfer.create', compact('allowedGudangs', 'allGudangs', 'suggestedNo'));
    }

    /**
     * Simpan transaksi transfer antar-gudang
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'transfer_no'      => ['nullable', 'string', 'max:50'],
            'transfer_tgl'     => ['required', 'date'],
            'gudang_asal_id'   => ['required', 'integer', 'exists:mst_gudang,gudang_id'],
            'gudang_tujuan_id' => ['required', 'integer', 'different:gudang_asal_id', 'exists:mst_gudang,gudang_id'],
            'no_surat_jalan'   => ['nullable', 'string', 'max:100'],
            'no_segel'         => ['nullable', 'string', 'max:60'],
            'sopir_nama'       => ['nullable', 'string', 'max:100'],
            'nopol_kendaraan'  => ['nullable', 'string', 'max:50'],
            'catatan_txt'      => ['nullable', 'string', 'max:1000'],
            'is_transit'       => ['nullable', 'boolean'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.barang_id'=> ['required', 'integer', 'exists:mst_barang,barang_id'],
            'items.*.batch_no' => ['required', 'string', 'max:100'],
            'items.*.grade_cd' => ['nullable', 'string', 'max:20'],
            'items.*.qty_transfer' => ['required', 'numeric', 'min:0.0001'],
            'items.*.catatan_txt'  => ['nullable', 'string', 'max:255'],
        ], [
            'gudang_asal_id.required'     => 'Gudang asal wajib dipilih.',
            'gudang_tujuan_id.required'   => 'Gudang tujuan wajib dipilih.',
            'gudang_tujuan_id.different'  => 'Gudang tujuan tidak boleh sama dengan gudang asal.',
            'items.required'              => 'Minimal harus ada 1 barang yang dipindahkan.',
            'items.*.qty_transfer.min'    => 'Kuantitas transfer harus lebih besar dari 0.',
        ]);

        try {
            $user = Auth::user();
            if ($user && !$user->canAccessGudang((int) $request->input('gudang_asal_id'))) {
                $msg = 'Anda tidak memiliki hak akses ke gudang asal yang dipilih.';
                if ($request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 403);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }

            $payload = $request->all();
            $payload['is_transit'] = $request->boolean('is_transit');
            $transfer = $this->transferService->storeTransfer($payload, $user);

            $msg = $transfer->isInTransit()
                ? "Transfer Antar-Gudang '{$transfer->transfer_no}' berhasil dikirim (IN_TRANSIT). Stok gudang asal telah berkurang dan menunggu konfirmasi penerimaan di gudang tujuan."
                : "Transfer Antar-Gudang '{$transfer->transfer_no}' berhasil dibukukan. Stok gudang asal berkurang dan stok gudang tujuan telah bertambah.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                    'data'    => $transfer,
                ], 201);
            }

            return redirect()
                ->route('gudang.transfer.show', $transfer->transfer_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal memproses transfer: ' . $e->getMessage());
        }
    }

    /**
     * Tampilkan detail dokumen transfer & surat jalan
     */
    public function show(int $id): View
    {
        $transfer = $this->transferService->getById($id);
        $user = Auth::user();
        if ($user && !$user->canAccessGudang((int) $transfer->gudang_asal_id) && !$user->canAccessGudang((int) $transfer->gudang_tujuan_id)) {
            abort(403, 'Anda tidak memiliki hak akses ke gudang pada dokumen transfer ini.');
        }

        return view('gudang.transfer.show', compact('transfer'));
    }

    /**
     * Batalkan (VOID) dokumen transfer antar-gudang
     */
    public function void(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'alasan_void' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_void.required' => 'Alasan pembatalan (VOID) wajib diisi.',
            'alasan_void.min'      => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        try {
            $user = Auth::user();
            $existingTransfer = $this->transferService->getById($id);
            if ($user && !$user->canAccessGudang((int) $existingTransfer->gudang_asal_id) && !$user->canAccessGudang((int) $existingTransfer->gudang_tujuan_id)) {
                $msg = 'Anda tidak memiliki hak akses untuk membatalkan transfer di gudang ini.';
                if ($request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 403);
                }
                return redirect()->back()->with('error', $msg);
            }

            $transfer = $this->transferService->voidTransfer($id, $request->input('alasan_void'), $user);

            $msg = "Dokumen transfer '{$transfer->transfer_no}' berhasil dibatalkan (VOID). Mutasi stok telah dikembalikan ke kondisi semula.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                ]);
            }

            return redirect()
                ->route('gudang.transfer.show', $transfer->transfer_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->with('error', 'Gagal membatalkan transfer: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Ambil daftar batch yang tersedia di gudang asal
     */
    public function getBatches(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');
        $barangId = $request->input('barang_id') ? (int) $request->input('barang_id') : null;

        if (!$gudangId) {
            return response()->json(['status' => 'error', 'message' => 'Gudang ID wajib diisi.'], 400);
        }

        $user = Auth::user();
        if ($user && !$user->canAccessGudang($gudangId)) {
            return response()->json(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses ke gudang yang dipilih.'], 403);
        }

        $batches = $this->transferService->getAvailableStockBatches($gudangId, $barangId);

        return response()->json([
            'status' => 'success',
            'data'   => $batches,
        ]);
    }

    /**
     * Konfirmasi penerimaan barang transfer di gudang tujuan (IN_TRANSIT -> COMPLETED)
     */
    public function receive(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'receive_notes'      => ['nullable', 'string', 'max:500'],
            'items'              => ['nullable', 'array'],
            'items.*.qty_terima' => ['required_with:items', 'numeric', 'min:0'],
        ]);

        try {
            $user = Auth::user();
            $existingTransfer = $this->transferService->getById($id);

            if ($user && !$user->canAccessGudang((int) $existingTransfer->gudang_tujuan_id)) {
                $msg = 'Anda tidak memiliki hak akses ke gudang tujuan untuk mengonfirmasi penerimaan barang ini.';
                if ($request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 403);
                }
                return redirect()->back()->with('error', $msg);
            }

            $transfer = $this->transferService->receiveTransfer(
                $id,
                $request->input('receive_notes'),
                $user,
                $request->input('items', [])
            );
            $msg = "Penerimaan transfer '{$transfer->transfer_no}' berhasil dikonfirmasi. Stok di gudang tujuan telah bertambah.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                    'data'    => $transfer,
                ]);
            }

            return redirect()
                ->route('gudang.transfer.show', $transfer->transfer_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->with('error', 'Gagal mengonfirmasi penerimaan transfer: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Surat Jalan Transfer Antar-Gudang (PDF)
     */
    public function pdf(int $id)
    {
        $transfer = $this->transferService->getById($id);
        $user = Auth::user();
        if ($user && !$user->canAccessGudang((int) $transfer->gudang_asal_id) && !$user->canAccessGudang((int) $transfer->gudang_tujuan_id)) {
            abort(403, 'Anda tidak memiliki hak akses ke gudang pada dokumen transfer ini.');
        }

        $pdf = Pdf::loadView('gudang.transfer.pdf_surat_jalan', compact('transfer'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Surat-Jalan-{$transfer->transfer_no}.pdf");
    }
}

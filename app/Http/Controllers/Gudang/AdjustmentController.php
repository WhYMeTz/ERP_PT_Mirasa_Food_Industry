<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Gudang\DatAdjustmentHdr;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstJenisBarang;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\AdjustmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdjustmentController extends Controller
{
    public function __construct(
        protected AdjustmentService $adjustmentService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Menampilkan Tabel Penyesuaian Persediaan (Stock Adjustment / Opname)
     * Sesuai Blueprint: Pencarian (Nama Barang, Kode Barang) & Filter (Tanggal, Nama, Kode, Gudang).
     */
    public function index(Request $request): View|JsonResponse
    {
        $viewType = $request->input('view', 'item'); // 'item' (rincian komoditas) atau 'header' (daftar berita acara)
        $isAjaxRefresh = $request->boolean('ajax_refresh') || $request->ajax();
        if ($request->query->has('ajax_refresh')) {
            $request->query->remove('ajax_refresh');
        }

        $filters = [
            'search'       => $request->input('search'),
            'barang_nm'    => $request->input('barang_nm'),
            'barang_cd'    => $request->input('barang_cd'),
            'tgl_mulai'    => $request->input('tgl_mulai'),
            'tgl_selesai'  => $request->input('tgl_selesai'),
            'adj_tgl'      => $request->input('adj_tgl'),
            'gudang_id'    => $request->input('gudang_id'),
            'tipe_selisih' => $request->input('tipe_selisih'),
        ];

        $user = auth()->user();
        $gudangList = $user ? $user->getAllowedGudangList() : MstGudang::active()->get();

        if ($viewType === 'header') {
            $dataList = $this->adjustmentService->getHeadersQuery($filters)->paginate(15)->withQueryString();
        } else {
            $dataList = $this->adjustmentService->getDetailsQuery($filters)->paginate(15)->withQueryString();
        }

        $metrics = $this->adjustmentService->getMetrics($filters);
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        $hasActiveFilter = trim((string) ($filters['search'] ?? '')) !== ''
            || !empty($filters['barang_nm'])
            || !empty($filters['barang_cd'])
            || !empty($filters['tgl_mulai'])
            || !empty($filters['tgl_selesai'])
            || !empty($filters['adj_tgl'])
            || !empty($filters['gudang_id'])
            || !empty($filters['tipe_selisih']);

        if ($isAjaxRefresh) {
            $html = view('gudang.adjustment.partials.table-content', compact('dataList', 'viewType', 'canViewHarga', 'canViewNilai'))->render();

            return response()->json([
                'html'        => $html,
                'total'       => $dataList->total(),
                'has_filter'  => $hasActiveFilter,
                'permissions' => [
                    'can_view_harga' => $canViewHarga,
                    'can_view_nilai' => $canViewNilai,
                ],
            ]);
        }

        return view('gudang.adjustment.index', compact('dataList', 'viewType', 'metrics', 'gudangList', 'filters', 'hasActiveFilter', 'canViewHarga', 'canViewNilai'));
    }

    /**
     * Menampilkan Form Input Penyesuaian Stok Baru.
     */
    public function create(): View
    {
        $user = auth()->user();
        $gudangList = $user ? $user->getAllowedGudangList() : MstGudang::active()->get();

        // Ambil daftar barang aktif untuk dropdown autocomplete/select
        $barangList = MstBarang::with(['satuanDasar', 'jenisBarang'])
            ->active()
            ->orderBy('barang_nm')
            ->get();

        $jenisBarangList = MstJenisBarang::where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('jenis_barang_nm')
            ->get();

        $isEdit = false;
        $adjustment = null;
        $nextAdjNo = $this->codeGenerator->generateAdjustmentNo();
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        return view('gudang.adjustment.create', compact('gudangList', 'barangList', 'jenisBarangList', 'isEdit', 'adjustment', 'nextAdjNo', 'canViewHarga', 'canViewNilai'));
    }

    /**
     * Menampilkan Form Edit Draft Penyesuaian Stok.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $adjustment = DatAdjustmentHdr::with(['details.barang.satuanDasar', 'gudang'])->findOrFail($id);

        $user = auth()->user();
        if ($user && !$user->canAccessGudang((int) $adjustment->gudang_id)) {
            abort(403, 'Anda tidak memiliki hak akses ke gudang dokumen ini.');
        }

        if ($adjustment->status_cd !== 'DRAFT') {
            return redirect()->route('gudang.adjustment.show', $adjustment->adj_id)
                ->with('error', 'Hanya dokumen berstatus DRAFT yang dapat diedit.');
        }

        $gudangList = $user ? $user->getAllowedGudangList() : MstGudang::active()->get();
        $barangList = MstBarang::with(['satuanDasar', 'jenisBarang'])
            ->active()
            ->orderBy('barang_nm')
            ->get();

        $jenisBarangList = MstJenisBarang::where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('jenis_barang_nm')
            ->get();

        $isEdit = true;
        $nextAdjNo = $adjustment->adj_no;
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        return view('gudang.adjustment.create', compact('gudangList', 'barangList', 'jenisBarangList', 'isEdit', 'adjustment', 'nextAdjNo', 'canViewHarga', 'canViewNilai'));
    }

    /**
     * Menyimpan dokumen penyesuaian stok baru dan memperbarui stok batch & ledger.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gudang_id'             => 'required|exists:mst_gudang,gudang_id',
            'adj_tgl'               => 'required|date',
            'kategori_adj'          => 'nullable|string|max:50',
            'catatan_txt'           => 'nullable|string',
            'save_as_draft'         => 'nullable|boolean',
            'items'                 => 'required|array|min:1',
            'items.*.barang_id'     => 'required|exists:mst_barang,barang_id',
            'items.*.batch_no'      => 'nullable|string|max:100',
            'items.*.grade_cd'      => 'nullable|string|max:20',
            'items.*.expired_tgl'   => 'nullable|date',
            'items.*.stok_sistem_qty' => 'required|numeric',
            'items.*.harga_satuan'  => 'required|numeric|min:0',
            'items.*.stok_fisik_qty'  => 'required|numeric|min:0',
            'items.*.alasan_txt'    => 'nullable|string|max:255',
        ]);

        $user = auth()->user();
        if ($user && !$user->canAccessGudang((int) $validated['gudang_id'])) {
            return back()->withInput()->with('error', 'Anda tidak memiliki hak akses ke gudang yang dipilih.');
        }

        $validated['save_as_draft'] = $request->boolean('save_as_draft');

        try {
            $header = $this->adjustmentService->storeAdjustment($validated, auth()->user()?->name);

            $msg = $header->status_cd === 'DRAFT'
                ? "Draft Worksheet Stock Opname berhasil disimpan dengan nomor {$header->adj_no}. Stok dan jurnal belum diposting."
                : "Penyesuaian stok berhasil disimpan dan diposting dengan nomor dokumen {$header->adj_no}.";

            return redirect()->route('gudang.adjustment.show', $header->adj_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan penyesuaian stok: ' . $e->getMessage());
        }
    }

    /**
     * Memperbarui dokumen DRAFT penyesuaian stok, dan opsional memposting langsung.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'gudang_id'             => 'required|exists:mst_gudang,gudang_id',
            'adj_tgl'               => 'required|date',
            'kategori_adj'          => 'nullable|string|max:50',
            'catatan_txt'           => 'nullable|string',
            'save_as_draft'         => 'nullable|boolean',
            'items'                 => 'required|array|min:1',
            'items.*.barang_id'     => 'required|exists:mst_barang,barang_id',
            'items.*.batch_no'      => 'nullable|string|max:100',
            'items.*.grade_cd'      => 'nullable|string|max:20',
            'items.*.expired_tgl'   => 'nullable|date',
            'items.*.stok_sistem_qty' => 'required|numeric',
            'items.*.harga_satuan'  => 'required|numeric|min:0',
            'items.*.stok_fisik_qty'  => 'required|numeric|min:0',
            'items.*.alasan_txt'    => 'nullable|string|max:255',
        ]);

        $adj = DatAdjustmentHdr::findOrFail($id);
        $user = auth()->user();
        if ($user && (!$user->canAccessGudang((int) $adj->gudang_id) || !$user->canAccessGudang((int) $validated['gudang_id']))) {
            return back()->withInput()->with('error', 'Anda tidak memiliki hak akses ke gudang yang dipilih.');
        }

        $validated['save_as_draft'] = $request->boolean('save_as_draft');

        try {
            $header = $this->adjustmentService->updateDraft($id, $validated, $user);

            $msg = $header->status_cd === 'DRAFT'
                ? "Draft Worksheet {$header->adj_no} berhasil diperbarui. Stok dan jurnal belum diposting."
                : "Draft Worksheet {$header->adj_no} berhasil diperbarui dan diposting ke stok serta jurnal akuntansi.";

            return redirect()->route('gudang.adjustment.show', $header->adj_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal memperbarui draft penyesuaian stok: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan Detail Dokumen Penyesuaian Stok.
     */
    public function show(int $id): View
    {
        $header = DatAdjustmentHdr::with(['gudang', 'jurnal', 'details.barang.satuanDasar'])->findOrFail($id);

        $user = auth()->user();
        if ($user && !$user->canAccessGudang((int) $header->gudang_id)) {
            abort(403, 'Anda tidak memiliki hak akses ke gudang dokumen ini.');
        }

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        return view('gudang.adjustment.show', compact('header', 'canViewHarga', 'canViewNilai'));
    }

    /**
     * Ambil flag visibilitas harga satuan dan nilai persediaan untuk user aktif.
     */
    protected function getStokVisibility(): array
    {
        $user = auth()->user();
        return [
            (bool) ($user && $user->canViewStokHarga()),
            (bool) ($user && $user->canViewStokNilai()),
        ];
    }

    /**
     * Membatalkan (Void) Dokumen Penyesuaian Stok.
     */
    public function void(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'alasan_batal' => 'required|string|max:255',
        ]);

        $adj = DatAdjustmentHdr::findOrFail($id);
        $user = auth()->user();
        if ($user && !$user->canAccessGudang((int) $adj->gudang_id)) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk membatalkan dokumen di gudang ini.');
        }

        try {
            $header = $this->adjustmentService->voidAdjustment($id, $request->input('alasan_batal'), auth()->user()?->name);

            return redirect()->route('gudang.adjustment.index')
                ->with('success', "Dokumen {$header->adj_no} berhasil dibatalkan dan mutasi stok telah dikembalikan.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal membatalkan dokumen: ' . $e->getMessage());
        }
    }

    /**
     * Menyetujui dan memposting Worksheet Stock Opname yang berstatus DRAFT.
     */
    public function approve(int $id): RedirectResponse
    {
        $adj = DatAdjustmentHdr::findOrFail($id);
        $user = auth()->user();
        if ($user && !$user->canApproveAdjustment()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menyetujui dokumen penyesuaian stok.');
        }
        if ($user && !$user->canAccessGudang((int) $adj->gudang_id)) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menyetujui dokumen di gudang ini.');
        }

        try {
            $header = $this->adjustmentService->approveAdjustment($id, $user);

            return redirect()->route('gudang.adjustment.show', $header->adj_id)
                ->with('success', "Worksheet {$header->adj_no} berhasil disetujui dan diposting ke stok serta jurnal akuntansi.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menyetujui worksheet: ' . $e->getMessage());
        }
    }

    /**
     * Mencetak Worksheet Hitung Fisik (Blind Count PDF) untuk Stock Opname.
     */
    public function worksheetPdf(int $id)
    {
        $header = DatAdjustmentHdr::with(['gudang', 'details.barang.satuanDasar'])->findOrFail($id);

        $user = auth()->user();
        if ($user && !$user->canAccessGudang((int) $header->gudang_id)) {
            abort(403, 'Anda tidak memiliki hak akses ke gudang dokumen ini.');
        }

        $pdf = Pdf::loadView('gudang.adjustment.pdf_worksheet', compact('header'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Worksheet-Opname-{$header->adj_no}.pdf");
    }

    /**
     * AJAX endpoint untuk mengambil informasi real-time sisa stok sistem dan harga satuan barang di gudang.
     */
    public function ajaxItemInfo(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');
        $barangId = (int) $request->input('barang_id');
        $adjTglInput = $request->input('adj_tgl');
        $adjTgl = is_string($adjTglInput) && trim($adjTglInput) !== '' ? trim($adjTglInput) : null;

        if (!$gudangId || !$barangId) {
            return response()->json(['success' => false, 'message' => 'Parameter tidak lengkap.'], 400);
        }

        $user = auth()->user();
        if ($user && !$user->canAccessGudang($gudangId)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses ke gudang yang dipilih.'], 403);
        }

        try {
            $info = $this->adjustmentService->getStokAndHargaInfo($gudangId, $barangId, $adjTgl);

            return response()->json(['success' => true, 'data' => $info]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * AJAX endpoint untuk mengambil daftar komoditas/barang yang relevan dan memiliki stok di gudang tertentu.
     */
    public function ajaxBarangByGudang(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');

        if (!$gudangId) {
            return response()->json(['success' => false, 'message' => 'Parameter gudang_id wajib diisi.'], 400);
        }

        $user = auth()->user();
        if ($user && !$user->canAccessGudang($gudangId)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses ke gudang yang dipilih.'], 403);
        }

        try {
            $data = $this->adjustmentService->getBarangListByGudang($gudangId);

            return response()->json(['success' => true, 'data' => $data]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * AJAX endpoint untuk memuat seluruh batch stok aktif (> 0) di gudang untuk Opname Massal.
     */
    public function ajaxBulkStok(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');
        $jenisCd = $request->filled('jenis_cd') ? trim((string) $request->input('jenis_cd')) : null;

        if (!$gudangId) {
            return response()->json(['success' => false, 'message' => 'Parameter gudang_id wajib diisi.'], 400);
        }

        $user = auth()->user();
        if ($user && !$user->canAccessGudang($gudangId)) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses ke gudang yang dipilih.'], 403);
        }

        try {
            $items = $this->adjustmentService->getBulkStokForOpname($gudangId, $jenisCd);

            return response()->json([
                'success' => true,
                'data'    => $items,
                'total'   => count($items),
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}

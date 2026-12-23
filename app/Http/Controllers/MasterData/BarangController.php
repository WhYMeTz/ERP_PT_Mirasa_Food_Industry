<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreBarangRequest;
use App\Http\Requests\MasterData\UpdateBarangRequest;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstJenisBarang;
use App\Models\MasterData\MstSatuan;
use App\Services\Common\CodeGeneratorService;
use App\Services\MasterData\BarangExcelService;
use App\Services\MasterData\BarangPdfService;
use App\Services\MasterData\BarangService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BarangController extends Controller
{
    /**
     * Injeksi dependensi BarangService, CodeGeneratorService, BarangExcelService & BarangPdfService via Constructor.
     */
    public function __construct(
        protected BarangService $barangService,
        protected CodeGeneratorService $codeGeneratorService,
        protected BarangExcelService $barangExcelService,
        protected BarangPdfService $barangPdfService
    ) {}

    /**
     * Ekspor seluruh data master barang ke file dokumen PDF resmi.
     */
    public function exportPdf(): Response
    {
        return $this->barangPdfService->exportPdf();
    }

    /**
     * Ekspor seluruh data master barang ke file Excel (.xlsx).
     */
    public function export(): StreamedResponse
    {
        return $this->barangExcelService->export();
    }

    /**
     * Download template format Excel untuk Import.
     */
    public function template(): StreamedResponse
    {
        return $this->barangExcelService->downloadTemplate();
    }

    /**
     * Memproses upload file Excel untuk Import ke Master Barang.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240', // Maks 10MB
        ], [
            'excel_file.required' => 'Silakan pilih file Excel (.xlsx / .xls / .csv) terlebih dahulu.',
            'excel_file.mimes'    => 'Format file harus berupa Excel (.xlsx / .xls) atau CSV.',
            'excel_file.max'      => 'Ukuran file tidak boleh melebihi 10MB.',
        ]);

        try {
            $result = $this->barangExcelService->import($request->file('excel_file'));

            $msg = "✅ Berhasil memproses {$result['total']} barang! (Tambah baru: {$result['inserted']}, Perbarui: {$result['updated']})";
            if (!empty($result['errors'])) {
                $msg .= " Catatan peringatan: " . implode('; ', array_slice($result['errors'], 0, 3));
            }

            return redirect()->route('master.barang.index')->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->route('master.barang.index')->with('error', 'Gagal mengimpor file Excel: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan daftar barang (Paginated).
     */
    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $search = $request->input('search');
        $jenisBarangId = $request->filled('jenis_barang_id') ? (int) $request->input('jenis_barang_id') : null;

        $barangs = $this->barangService->getAllPaginated($perPage, $search, $jenisBarangId);
        $jenisBarangList = MstJenisBarang::active()->orderBy('jenis_barang_nm')->get();
        $satuanList = MstSatuan::active()->orderBy('satuan_nm')->get();
        $nextBarangCode = $this->codeGeneratorService->generateBarangCode();

        $kpiStats = [
            'total'          => MstBarang::active()->count(),
            'harga_standar'  => MstBarang::active()->where('harga_beli_standar', '>', 0)->count(),
            'safety_stock'   => MstBarang::active()->where('batas_minimum_qty', '>', 0)->count(),
            'jenis_count'    => $jenisBarangList->count(),
        ];

        $jenisCounts = MstBarang::active()
            ->selectRaw('jenis_barang_id, COUNT(*) as total')
            ->groupBy('jenis_barang_id')
            ->pluck('total', 'jenis_barang_id')
            ->toArray();

        if ($request->wantsJson()) {
            return response()->json([
                'status'    => 'success',
                'message'   => 'Data master barang berhasil diambil.',
                'data'      => $barangs,
                'next_code' => $nextBarangCode,
                'per_page'  => $perPage,
                'kpi_stats' => $kpiStats,
            ]);
        }

        return view('master_data.barang.index', compact(
            'barangs',
            'perPage',
            'search',
            'jenisBarangId',
            'jenisBarangList',
            'satuanList',
            'nextBarangCode',
            'kpiStats',
            'jenisCounts'
        ));
    }

    /**
     * Menampilkan form penambahan data barang baru.
     */
    public function create(): View
    {
        $jenisBarangList = MstJenisBarang::active()->orderBy('jenis_barang_nm')->get();
        $satuanList = MstSatuan::active()->orderBy('satuan_nm')->get();
        $nextBarangCode = $this->codeGeneratorService->generateBarangCode();
        $kategoriOutputList = MstBarang::KATEGORI_OUTPUT_LIST;

        return view('master_data.barang.create', compact('jenisBarangList', 'satuanList', 'nextBarangCode', 'kategoriOutputList'));
    }

    /**
     * Menyimpan data barang baru menggunakan StoreBarangRequest.
     */
    public function store(StoreBarangRequest $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canCreateMasterBarang(), 403, 'Anda tidak memiliki hak akses untuk menambah master barang.');

        $barang = $this->barangService->store($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data barang baru berhasil disimpan.',
                'data'    => $barang,
            ], 201);
        }

        return redirect()
            ->route('master.barang.index')
            ->with('success', 'Data barang baru berhasil disimpan.');
    }

    /**
     * Menampilkan detail satu data barang.
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        $barang = $this->barangService->getById($id);

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Detail data barang berhasil diambil.',
                'data'    => $barang,
            ]);
        }

        return view('master_data.barang.show', compact('barang'));
    }

    /**
     * Menampilkan form edit data barang.
     */
    public function edit(int $id): View
    {
        abort_unless(auth()->user()->canEditMasterBarang(), 403, 'Anda tidak memiliki hak akses untuk mengedit master barang.');

        $barang = $this->barangService->getById($id);
        $jenisBarangList = MstJenisBarang::active()->orderBy('jenis_barang_nm')->get();
        $satuanList = MstSatuan::active()->orderBy('satuan_nm')->get();
        $kategoriOutputList = MstBarang::KATEGORI_OUTPUT_LIST;

        return view('master_data.barang.edit', compact('barang', 'jenisBarangList', 'satuanList', 'kategoriOutputList'));
    }

    /**
     * Memperbarui data barang menggunakan UpdateBarangRequest.
     */
    public function update(UpdateBarangRequest $request, $id = null): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canEditMasterBarang(), 403, 'Anda tidak memiliki hak akses untuk mengedit master barang.');

        $barangId = (int) ($request->route('master_barang') ?? $id ?? $request->input('barang_id'));
        $barang = $this->barangService->update($barangId, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data barang berhasil diperbarui.',
                'data'    => $barang,
            ]);
        }

        return redirect()
            ->route('master.barang.index')
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    /**
     * Menghapus (Soft Delete) data barang via Service Layer.
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canDeleteMasterBarang(), 403, 'Anda tidak memiliki hak akses untuk menonaktifkan master barang.');

        $this->barangService->delete($id);

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data barang berhasil dinonaktifkan (soft delete).',
                'data'    => null,
            ]);
        }

        return redirect()
            ->route('master.barang.index')
            ->with('success', 'Data barang berhasil dinonaktifkan (soft delete).');
    }
}

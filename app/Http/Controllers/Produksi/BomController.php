<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Produksi\StoreBomRequest;
use App\Http\Requests\Produksi\UpdateBomRequest;
use App\Models\MasterData\MstBarang;
use App\Models\Produksi\MstBomDtl;
use App\Models\Produksi\MstBomHdr;
use App\Services\Common\CodeGeneratorService;
use App\Services\Produksi\BomService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BomController extends Controller
{
    public function __construct(
        protected BomService $bomService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Tampilan daftar master resep (Bill of Materials).
     */
    public function index(Request $request): View
    {
        abort_if(!auth()->user()?->canAccessResep(), 403, 'Anda tidak memiliki hak akses untuk melihat formula resep.');

        $search = $request->input('search');
        $perPage = (int) $request->input('per_page', 15);

        $bomList = $this->bomService->getAllPaginated($perPage, $search);

        $activeBomIds = MstBomHdr::active()->pluck('bom_id');
        $totalResep = $activeBomIds->count();
        $produkTerkover = MstBomHdr::active()
            ->whereNotNull('barang_jadi_id')
            ->distinct('barang_jadi_id')
            ->count('barang_jadi_id');
        $totalKomponen = $activeBomIds->isNotEmpty()
            ? MstBomDtl::whereIn('bom_id', $activeBomIds)->where('deleted_st', false)->count()
            : 0;
        $rataKomponen = $totalResep > 0 ? round($totalKomponen / $totalResep, 1) : 0;

        $bomStats = [
            'total_resep'     => $totalResep,
            'produk_terkover' => $produkTerkover,
            'total_komponen'  => $totalKomponen,
            'rata_komponen'   => $rataKomponen,
        ];

        return view('master_data.resep.index', compact('bomList', 'search', 'bomStats'));
    }

    /**
     * Form tambah formula resep (BOM) baru.
     */
    public function create(): View
    {
        abort_if(!auth()->user()?->canCreateMasterResep(), 403, 'Anda tidak memiliki hak akses untuk membuat formula resep baru.');

        $autoNo = $this->codeGenerator->generate('mst_bom_hdr', 'bom_no', 'BOM-');

        // Barang output/target jadi (FG & WIP)
        $barangJadiList = MstBarang::active()
            ->with(['satuanDasar', 'jenisBarang'])
            ->where(function ($q) {
                $q->whereHas('jenisBarang', function ($jq) {
                    $jq->whereIn('jenis_barang_cd', ['FG', 'WIP', 'JUAL']);
                })->orWhereDoesntHave('jenisBarang');
            })
            ->orderBy('barang_nm')
            ->get();

        if ($barangJadiList->isEmpty()) {
            $barangJadiList = MstBarang::active()->with(['satuanDasar', 'jenisBarang'])->orderBy('barang_nm')->get();
        }

        // Seluruh bahan baku / penolong (Mentah, Bumbu, Kemasan, WIP, dll) - kecualikan FG
        $bahanBakuList = MstBarang::active()
            ->with(['satuanDasar', 'jenisBarang'])
            ->where(function ($q) {
                $q->whereDoesntHave('jenisBarang')
                  ->orWhereHas('jenisBarang', function ($jq) {
                      $jq->where('jenis_barang_cd', '!=', 'FG');
                  });
            })
            ->orderBy('barang_nm')
            ->get();

        $categoryCounts = $this->enrichBahanBakuCategories($bahanBakuList);
        $targetTypeCounts = $this->enrichBarangJadiTypes($barangJadiList);

        return view('master_data.resep.create', compact('autoNo', 'barangJadiList', 'bahanBakuList', 'categoryCounts', 'targetTypeCounts'));
    }

    /**
     * Simpan formula resep baru ke database.
     */
    public function store(StoreBomRequest $request): RedirectResponse
    {
        abort_if(!auth()->user()?->canCreateMasterResep(), 403, 'Anda tidak memiliki hak akses untuk membuat formula resep baru.');

        try {
            $bom = $this->bomService->store($request->validated());

            return redirect()->route('master.resep.index')
                ->with('success', "Formula Resep {$bom->bom_no} ({$bom->bom_nm}) berhasil disimpan.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Tampilan detail satu formula resep BOM.
     */
    public function show(int $id): View|JsonResponse
    {
        abort_if(!auth()->user()?->canAccessResep(), 403, 'Anda tidak memiliki hak akses untuk melihat formula resep.');

        $bom = $this->bomService->getById($id);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'bom_id'           => $bom->bom_id,
                    'bom_no'           => $bom->bom_no,
                    'bom_nm'           => $bom->bom_nm,
                    'batch_ukuran_qty' => (float) $bom->batch_ukuran_qty,
                    'catatan_txt'      => $bom->catatan_txt,
                    'created_at_fmt'   => $bom->created_at ? $bom->created_at->format('d/m/Y H:i') : '-',
                    'updated_at_fmt'   => $bom->updated_at ? $bom->updated_at->format('d/m/Y H:i') : '-',
                    'show_url'         => route('master.resep.show', $bom->bom_id),
                    'edit_url'         => route('master.resep.edit', $bom->bom_id),
                    'barang_jadi'      => [
                        'barang_id'       => $bom->barangJadi?->barang_id,
                        'barang_cd'       => $bom->barangJadi?->barang_cd ?? '-',
                        'barang_nm'       => $bom->barangJadi?->barang_nm ?? 'Produk Tidak Ditemukan',
                        'satuan_nm'       => $bom->barangJadi?->satuanDasar?->satuan_nm ?? 'Unit',
                        'jenis_barang_cd' => $bom->barangJadi?->jenisBarang?->jenis_barang_cd ?? '-',
                        'jenis_barang_nm' => $bom->barangJadi?->jenisBarang?->jenis_barang_nm ?? '-',
                    ],
                    'details' => $bom->details->values()->map(function ($dtl, $idx) {
                        return [
                            'no'               => $idx + 1,
                            'barang_mentah_id' => $dtl->barang_mentah_id,
                            'barang_cd'        => $dtl->barangMentah?->barang_cd ?? '-',
                            'barang_nm'        => $dtl->barangMentah?->barang_nm ?? 'Bahan Tidak Ditemukan',
                            'satuan_nm'        => $dtl->barangMentah?->satuanDasar?->satuan_nm ?? 'Unit',
                            'kebutuhan_qty'    => (float) $dtl->kebutuhan_qty,
                            'catatan_txt'      => $dtl->catatan_txt ?? '-',
                        ];
                    }),
                ],
            ]);
        }

        return view('master_data.resep.show', compact('bom'));
    }

    /**
     * Form edit formula resep BOM.
     */
    public function edit(int $id): View
    {
        abort_if(!auth()->user()?->canEditMasterResep(), 403, 'Anda tidak memiliki hak akses untuk mengedit formula resep.');

        $bom = $this->bomService->getById($id);
        $existingTargetId = $bom->barang_jadi_id;

        $barangJadiList = MstBarang::active()
            ->with(['satuanDasar', 'jenisBarang'])
            ->where(function ($q) use ($existingTargetId) {
                $q->whereHas('jenisBarang', function ($jq) {
                    $jq->whereIn('jenis_barang_cd', ['FG', 'WIP', 'JUAL']);
                })->orWhereDoesntHave('jenisBarang');
                if ($existingTargetId) {
                    $q->orWhere('barang_id', $existingTargetId);
                }
            })
            ->orderBy('barang_nm')
            ->get();

        if ($barangJadiList->isEmpty()) {
            $barangJadiList = MstBarang::active()->with(['satuanDasar', 'jenisBarang'])->orderBy('barang_nm')->get();
        }

        $existingComponentIds = $bom->details->pluck('barang_mentah_id')->filter()->unique()->values()->all();

        $bahanBakuList = MstBarang::active()
            ->with(['satuanDasar', 'jenisBarang'])
            ->where(function ($q) use ($existingComponentIds) {
                $q->whereDoesntHave('jenisBarang')
                  ->orWhereHas('jenisBarang', function ($jq) {
                      $jq->where('jenis_barang_cd', '!=', 'FG');
                  });
                if (!empty($existingComponentIds)) {
                    $q->orWhereIn('barang_id', $existingComponentIds);
                }
            })
            ->orderBy('barang_nm')
            ->get();

        $categoryCounts = $this->enrichBahanBakuCategories($bahanBakuList);
        $targetTypeCounts = $this->enrichBarangJadiTypes($barangJadiList);

        return view('master_data.resep.edit', compact('bom', 'barangJadiList', 'bahanBakuList', 'categoryCounts', 'targetTypeCounts'));
    }

    /**
     * Perbarui formula resep BOM.
     */
    public function update(UpdateBomRequest $request, int $id): RedirectResponse
    {
        abort_if(!auth()->user()?->canEditMasterResep(), 403, 'Anda tidak memiliki hak akses untuk mengedit formula resep.');

        try {
            $bom = $this->bomService->update($id, $request->validated());

            return redirect()->route('master.resep.index')
                ->with('success', "Formula Resep {$bom->bom_no} berhasil diperbarui.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Hapus formula resep (Soft Delete).
     */
    public function destroy(int $id): RedirectResponse
    {
        abort_if(!auth()->user()?->canDeleteMasterResep(), 403, 'Anda tidak memiliki hak akses untuk menghapus formula resep.');

        try {
            $this->bomService->delete($id);

            return redirect()->route('master.resep.index')
                ->with('success', "Formula Resep berhasil dihapus.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Klasifikasikan bahan komposisi BOM ke kategori filter standar.
     */
    protected function classifyMaterialCategory(MstBarang $barang): string
    {
        $catCd = strtoupper(trim((string) ($barang->jenisBarang?->jenis_barang_cd ?? '')));
        $name = (string) ($barang->barang_nm ?? '');

        if ($catCd === 'WIP') {
            return 'WIP';
        }

        if (in_array($catCd, ['RAW', 'BB'], true)) {
            return 'BAHAN_BAKU';
        }

        $isPack = $catCd === 'PACK'
            || ($catCd === 'BP' && preg_match('/(PLASTIK|KARTON|ROLL|LAKBAN|SARUNG|RAFIA|KEMAS|BOX|KARUNG)/i', $name));

        if ($isPack) {
            return 'KEMASAN';
        }

        if (in_array($catCd, ['SUPP', 'BUMBU', 'BP'], true)) {
            return 'BAHAN_PENOLONG';
        }

        return 'LAINNYA';
    }

    /**
     * Tambahkan atribut jenis_barang_cd dan kategori_filter ke koleksi bahan baku
     * serta hitung jumlah item per kategori untuk filter pill.
     */
    protected function enrichBahanBakuCategories($bahanBakuList): array
    {
        $counts = [
            'ALL'            => 0,
            'BAHAN_BAKU'     => 0,
            'BAHAN_PENOLONG' => 0,
            'KEMASAN'        => 0,
            'WIP'            => 0,
        ];

        foreach ($bahanBakuList as $barang) {
            $jenisCd = strtoupper(trim((string) ($barang->jenisBarang?->jenis_barang_cd ?? '')));
            $kategori = $this->classifyMaterialCategory($barang);

            $barang->setAttribute('jenis_barang_cd', $jenisCd);
            $barang->setAttribute('kategori_filter', $kategori);

            $counts['ALL']++;
            if (isset($counts[$kategori])) {
                $counts[$kategori]++;
            }
        }

        return $counts;
    }

    /**
     * Klasifikasikan tipe target produk jadi (FG / WIP / LAINNYA) dan hitung jumlahnya.
     */
    protected function enrichBarangJadiTypes($barangJadiList): array
    {
        $counts = [
            'ALL' => 0,
            'FG'  => 0,
            'WIP' => 0,
        ];

        foreach ($barangJadiList as $barang) {
            $jenisCd = strtoupper(trim((string) ($barang->jenisBarang?->jenis_barang_cd ?? '')));
            $targetType = match ($jenisCd) {
                'FG'    => 'FG',
                'WIP'   => 'WIP',
                default => 'LAINNYA',
            };

            $barang->setAttribute('jenis_barang_cd', $jenisCd);
            $barang->setAttribute('target_type', $targetType);

            $counts['ALL']++;
            if (isset($counts[$targetType])) {
                $counts[$targetType]++;
            }
        }

        return $counts;
    }
}

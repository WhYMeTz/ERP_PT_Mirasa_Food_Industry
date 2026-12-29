<?php

namespace App\Services\Gudang;

use App\Models\Gudang\DatAdjustmentDtl;
use App\Models\Gudang\DatAdjustmentHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\Gudang\DatStokLedger;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Services\Common\CodeGeneratorService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdjustmentService
{
    public function __construct(
        protected StokService $stokService,
        protected CodeGeneratorService $codeGenerator,
        protected ?JurnalService $jurnalService = null,
        protected ?PengaturanJurnalService $pengaturanJurnalService = null
    ) {
        $this->jurnalService = $jurnalService ?? app(JurnalService::class);
        $this->pengaturanJurnalService = $pengaturanJurnalService ?? app(PengaturanJurnalService::class);
    }

    /**
     * Mengambil query daftar rincian adjustment sesuai blueprint.
     */
    public function getDetailsQuery(array $filters = []): Builder
    {
        $query = DatAdjustmentDtl::with(['header.gudang', 'barang.satuanDasar'])
            ->whereHas('header', function (Builder $q) {
                $q->where('deleted_st', false);
            });

        // Filter Pencarian Teks (Search: Nama Barang atau Kode Barang atau No Dokumen)
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->whereHas('barang', function (Builder $bq) use ($search) {
                    $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                       ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                })->orWhereHas('header', function (Builder $hq) use ($search) {
                    $hq->where('adj_no', 'ILIKE', "%{$search}%")
                       ->orWhere('catatan_txt', 'ILIKE', "%{$search}%");
                });
            });
        }

        // Filter Spesifik: Nama Barang
        if (!empty($filters['barang_nm'])) {
            $nm = trim($filters['barang_nm']);
            $query->whereHas('barang', function (Builder $bq) use ($nm) {
                $bq->where('barang_nm', 'ILIKE', "%{$nm}%");
            });
        }

        // Filter Spesifik: Kode Barang
        if (!empty($filters['barang_cd'])) {
            $cd = trim($filters['barang_cd']);
            $query->whereHas('barang', function (Builder $bq) use ($cd) {
                $bq->where('barang_cd', 'ILIKE', "%{$cd}%");
            });
        }

        // Filter Tanggal
        if (!empty($filters['tgl_mulai']) && !empty($filters['tgl_selesai'])) {
            $query->whereHas('header', function (Builder $hq) use ($filters) {
                $hq->whereBetween('adj_tgl', [$filters['tgl_mulai'], $filters['tgl_selesai']]);
            });
        } elseif (!empty($filters['adj_tgl'])) {
            $query->whereHas('header', function (Builder $hq) use ($filters) {
                $hq->whereDate('adj_tgl', $filters['adj_tgl']);
            });
        }

        // Filter Gudang
        if (!empty($filters['gudang_id'])) {
            $query->whereHas('header', function (Builder $hq) use ($filters) {
                $hq->where('gudang_id', $filters['gudang_id']);
            });
        }

        // Filter Tipe Selisih
        if (!empty($filters['tipe_selisih'])) {
            if ($filters['tipe_selisih'] === 'DEFISIT') {
                $query->where('selisih_qty', '<', 0);
            } elseif ($filters['tipe_selisih'] === 'SURPLUS') {
                $query->where('selisih_qty', '>', 0);
            } elseif ($filters['tipe_selisih'] === 'MATCH') {
                $query->where('selisih_qty', '=', 0);
            }
        }

        return $query->orderByDesc('created_at');
    }

    /**
     * Mengambil query daftar dokumen berita acara adjustment (Level Header).
     */
    public function getHeadersQuery(array $filters = []): Builder
    {
        $query = DatAdjustmentHdr::with(['gudang', 'details.barang'])
            ->where('deleted_st', false);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('adj_no', 'ILIKE', "%{$search}%")
                  ->orWhere('catatan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('details.barang', function (Builder $bq) use ($search) {
                      $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($filters['gudang_id'])) {
            $query->where('gudang_id', $filters['gudang_id']);
        }

        if (!empty($filters['tgl_mulai']) && !empty($filters['tgl_selesai'])) {
            $query->whereBetween('adj_tgl', [$filters['tgl_mulai'], $filters['tgl_selesai']]);
        } elseif (!empty($filters['adj_tgl'])) {
            $query->whereDate('adj_tgl', $filters['adj_tgl']);
        }

        if (!empty($filters['tipe_selisih'])) {
            if ($filters['tipe_selisih'] === 'DEFISIT') {
                $query->where('total_selisih_qty', '<', 0);
            } elseif ($filters['tipe_selisih'] === 'SURPLUS') {
                $query->where('total_selisih_qty', '>', 0);
            } elseif ($filters['tipe_selisih'] === 'MATCH') {
                $query->where('total_selisih_qty', '=', 0);
            }
        }

        return $query->orderByDesc('adj_tgl')->orderByDesc('created_at');
    }

    /**
     * Mengambil ringkasan metrik statistik Adjustment.
     */
    public function getMetrics(array $filters = []): array
    {
        $applyHeaderFilters = function (Builder $q) use ($filters) {
            $q->where('deleted_st', false);
            if (!empty($filters['gudang_id'])) {
                $q->where('gudang_id', $filters['gudang_id']);
            }
            if (!empty($filters['tgl_mulai']) && !empty($filters['tgl_selesai'])) {
                $q->whereBetween('adj_tgl', [$filters['tgl_mulai'], $filters['tgl_selesai']]);
            } elseif (!empty($filters['adj_tgl'])) {
                $q->whereDate('adj_tgl', $filters['adj_tgl']);
            }
        };

        $activeNonVoidDetails = DatAdjustmentDtl::whereHas('header', function (Builder $q) use ($applyHeaderFilters) {
            $applyHeaderFilters($q);
            $q->where('status_cd', '!=', 'VOID');
        });

        $postedDetails = DatAdjustmentDtl::whereHas('header', function (Builder $q) use ($applyHeaderFilters) {
            $applyHeaderFilters($q);
            $q->whereIn('status_cd', ['COMPLETED', 'POSTED']);
        });

        $totalDokumen = DatAdjustmentHdr::active()
            ->where('status_cd', '!=', 'VOID')
            ->when(!empty($filters['gudang_id']), fn($q) => $q->where('gudang_id', $filters['gudang_id']))
            ->when(!empty($filters['tgl_mulai']) && !empty($filters['tgl_selesai']), fn($q) => $q->whereBetween('adj_tgl', [$filters['tgl_mulai'], $filters['tgl_selesai']]))
            ->when(!empty($filters['adj_tgl']), fn($q) => $q->whereDate('adj_tgl', $filters['adj_tgl']))
            ->count();

        $draftCount = DatAdjustmentHdr::active()
            ->where('status_cd', 'DRAFT')
            ->when(!empty($filters['gudang_id']), fn($q) => $q->where('gudang_id', $filters['gudang_id']))
            ->when(!empty($filters['tgl_mulai']) && !empty($filters['tgl_selesai']), fn($q) => $q->whereBetween('adj_tgl', [$filters['tgl_mulai'], $filters['tgl_selesai']]))
            ->when(!empty($filters['adj_tgl']), fn($q) => $q->whereDate('adj_tgl', $filters['adj_tgl']))
            ->count();

        $totalItem = (clone $activeNonVoidDetails)->count();

        $totalDefisitNilai = (float) (clone $postedDetails)
            ->where('selisih_qty', '<', 0)
            ->sum('total_selisih_nilai');

        $totalSurplusNilai = (float) (clone $postedDetails)
            ->where('selisih_qty', '>', 0)
            ->sum('total_selisih_nilai');

        $netSelisihNilai = (float) (clone $postedDetails)->sum('total_selisih_nilai');

        return [
            'total_dokumen'        => $totalDokumen,
            'draft_count'          => $draftCount,
            'total_item'           => $totalItem,
            'total_defisit_nilai'  => abs($totalDefisitNilai),
            'total_surplus_nilai'  => $totalSurplusNilai,
            'net_selisih_nilai'    => $netSelisihNilai,
        ];
    }

    /**
     * Mengambil informasi real-time stok sistem & harga untuk suatu barang di gudang tertentu.
     */
    public function getStokAndHargaInfo(int $gudangId, int $barangId, ?string $adjTgl = null): array
    {
        $barang = MstBarang::with('satuanDasar')->findOrFail($barangId);

        // Ambil total stok on-hand aktif di gudang tersebut
        $stokSistem = (float) DatStokBatch::where('gudang_id', $gudangId)
            ->where('barang_id', $barangId)
            ->where('deleted_st', false)
            ->sum('sisa_qty');

        // Ambil harga satuan rata-rata atau batch terakhir atau standar
        $latestBatch = DatStokBatch::where('gudang_id', $gudangId)
            ->where('barang_id', $barangId)
            ->where('harga_satuan', '>', 0)
            ->orderByDesc('created_at')
            ->first();

        $hargaSatuan = $latestBatch ? (float) $latestBatch->harga_satuan : (float) $barang->harga_beli_standar;

        // Ambil daftar batch aktif jika ada
        $batches = DatStokBatch::where('gudang_id', $gudangId)
            ->where('barang_id', $barangId)
            ->where('sisa_qty', '>', 0)
            ->where('deleted_st', false)
            ->orderBy('batch_no')
            ->get(['batch_no', 'grade_cd', 'sisa_qty', 'harga_satuan', 'expired_tgl'])
            ->map(function ($b) use ($barang) {
                return [
                    'batch_no'     => $b->batch_no,
                    'grade_cd'     => $b->grade_cd ?: ($barang->hasGrade() ? 'A' : 'NON-GRADE'),
                    'sisa_qty'     => (float) $b->sisa_qty,
                    'harga_satuan' => (float) $b->harga_satuan,
                    'expired_tgl'  => $b->expired_tgl ? \Carbon\Carbon::parse($b->expired_tgl)->format('Y-m-d') : null,
                ];
            })
            ->values();

        $suggestedBatchNo = $this->codeGenerator->generateBatchNo(
            $barang->barang_cd,
            $adjTgl ?: date('Y-m-d'),
            $barang->barang_nm
        );

        return [
            'barang_id'          => $barang->barang_id,
            'barang_cd'          => $barang->barang_cd,
            'barang_nm'          => $barang->barang_nm,
            'satuan_cd'          => $barang->satuanDasar->satuan_cd ?? 'KG',
            'has_grade'          => $barang->hasGrade(),
            'stok_sistem_qty'    => $stokSistem,
            'harga_satuan'       => $hargaSatuan,
            'total_sistem_nilai' => round($stokSistem * $hargaSatuan, 2),
            'batches'            => $batches,
            'suggested_batch_no' => $suggestedBatchNo,
        ];
    }

    /**
     * Mengambil daftar komoditas/barang yang relevan dan memiliki stok di gudang tertentu.
     * Mengelompokkan komoditas sesuai peruntukan gudang dan menampilkan sisa stok on-hand.
     */
    public function getBarangListByGudang(int $gudangId): array
    {
        $gudang = MstGudang::findOrFail($gudangId);

        // Ambil ID barang yang memiliki catatan stok fisik/batch di gudang ini
        $existingBarangIds = DatStokBatch::where('gudang_id', $gudangId)
            ->where('deleted_st', false)
            ->pluck('barang_id')
            ->unique()
            ->toArray();

        $query = MstBarang::with(['satuanDasar', 'jenisBarang'])
            ->where(function ($q) use ($existingBarangIds) {
                $q->where(function ($aq) {
                    $aq->where('active_st', true)->where('deleted_st', false);
                })->orWhereIn('barang_id', $existingBarangIds);
            });

        if ($gudang->tipe_gudang_cd === 'FG') {
            // Khusus Gudang Barang Jadi: HANYA Finished Goods (FG) atau WIP
            $query->where(function ($q) use ($existingBarangIds) {
                $q->whereHas('jenisBarang', function ($jq) {
                    $jq->whereIn('jenis_barang_cd', ['FG', 'WIP']);
                })->orWhereIn('barang_id', $existingBarangIds);
            });
        } elseif ($gudang->tipe_gudang_cd === 'RAW') {
            // Khusus Gudang Bahan Baku: RAW / BB
            $query->where(function ($q) use ($existingBarangIds) {
                $q->whereHas('jenisBarang', function ($jq) {
                    $jq->whereIn('jenis_barang_cd', ['RAW', 'BB']);
                })->orWhereIn('barang_id', $existingBarangIds);
            });
        } elseif ($gudang->tipe_gudang_cd === 'WIP') {
            // Khusus Gudang WIP / Produksi
            $query->where(function ($q) use ($existingBarangIds) {
                $q->whereHas('jenisBarang', function ($jq) {
                    $jq->whereIn('jenis_barang_cd', ['WIP', 'BP']);
                })->orWhereIn('barang_id', $existingBarangIds);
            });
        } else {
            // Gudang Terpadu Pabrik / Pusat / Cabang: bahan baku, penolong, kemasan, atau barang dengan mutasi
            $query->where(function ($q) use ($existingBarangIds) {
                $q->whereHas('jenisBarang', function ($jq) {
                    $jq->whereIn('jenis_barang_cd', ['RAW', 'BB', 'BP', 'PACK', 'SUPP']);
                })->orWhereIn('barang_id', $existingBarangIds);
            });
        }

        $barangList = $query->orderBy('barang_nm')->get();

        // Hitung stok on-hand aktif per barang di gudang ini
        $stockMap = DatStokBatch::where('gudang_id', $gudangId)
            ->where('deleted_st', false)
            ->select('barang_id', DB::raw('SUM(sisa_qty) as total_sisa'))
            ->groupBy('barang_id')
            ->pluck('total_sisa', 'barang_id')
            ->toArray();

        $rawItems = [];
        $suppItems = [];
        $packItems = [];
        $fgItems = [];

        foreach ($barangList as $b) {
            $stok = (float) ($stockMap[$b->barang_id] ?? 0);
            $satuan = $b->satuanDasar?->satuan_nm ?? $b->satuanDasar?->satuan_cd ?? 'KG';
            $itemData = [
                'barang_id'   => $b->barang_id,
                'barang_cd'   => $b->barang_cd,
                'barang_nm'   => $b->barang_nm,
                'satuan'      => $satuan,
                'stok_sistem' => $stok,
                'stok_label'  => number_format($stok, 2, ',', '.') . ' ' . $satuan,
            ];

            $jenisCd = $b->jenisBarang?->jenis_barang_cd ?? '';
            if (in_array($jenisCd, ['RAW', 'BB'])) {
                $rawItems[] = $itemData;
            } elseif (in_array($jenisCd, ['PACK']) || (in_array($jenisCd, ['BP']) && preg_match('/(PLASTIK|KARTON|ROLL|LAKBAN|SARUNG|RAFIA)/i', $b->barang_nm))) {
                $packItems[] = $itemData;
            } elseif (in_array($jenisCd, ['SUPP', 'BUMBU', 'BP'])) {
                $suppItems[] = $itemData;
            } else {
                $fgItems[] = $itemData;
            }
        }

        $grouped = [];
        if (!empty($rawItems)) $grouped['BAHAN BAKU (RAW MATERIAL)'] = $rawItems;
        if (!empty($suppItems)) $grouped['BUMBU & BAHAN PENOLONG'] = $suppItems;
        if (!empty($packItems)) $grouped['BAHAN KEMASAN & PACKAGING'] = $packItems;
        if (!empty($fgItems)) $grouped['PRODUK JADI / HASIL PRODUKSI'] = $fgItems;

        return [
            'gudang_id'     => $gudang->gudang_id,
            'gudang_nm'     => $gudang->gudang_nm,
            'tipe_gudang'   => $gudang->tipe_gudang_cd,
            'total_barang'  => count($barangList),
            'grouped_items' => $grouped,
        ];
    }

    /**
     * Mengambil seluruh batch stok aktif (> 0) di gudang tertentu untuk kebutuhan Opname Massal.
     */
    public function getBulkStokForOpname(int $gudangId, ?string $jenisCd = null): array
    {
        $query = DatStokBatch::query()
            ->join('mst_barang', 'dat_stok_batch.barang_id', '=', 'mst_barang.barang_id')
            ->leftJoin('mst_jenis_barang', 'mst_barang.jenis_barang_id', '=', 'mst_jenis_barang.jenis_barang_id')
            ->leftJoin('mst_satuan', 'mst_barang.satuan_dasar_id', '=', 'mst_satuan.satuan_id')
            ->where('dat_stok_batch.gudang_id', $gudangId)
            ->where('dat_stok_batch.deleted_st', false)
            ->where('dat_stok_batch.sisa_qty', '>', 0);

        if ($jenisCd !== null && trim($jenisCd) !== '') {
            $query->where('mst_jenis_barang.jenis_barang_cd', trim($jenisCd));
        }

        $rows = $query
            ->orderBy('mst_barang.barang_nm', 'asc')
            ->orderBy('dat_stok_batch.expired_tgl', 'asc')
            ->orderBy('dat_stok_batch.batch_no', 'asc')
            ->get([
                'dat_stok_batch.barang_id',
                'mst_barang.barang_cd',
                'mst_barang.barang_nm',
                'mst_barang.harga_beli_standar',
                'mst_barang.is_graded',
                'mst_jenis_barang.jenis_barang_cd as jenis_cd',
                'mst_jenis_barang.jenis_barang_nm as jenis_nm',
                'mst_satuan.satuan_nm',
                'mst_satuan.satuan_cd',
                'dat_stok_batch.batch_no',
                'dat_stok_batch.grade_cd',
                'dat_stok_batch.expired_tgl',
                'dat_stok_batch.sisa_qty',
                'dat_stok_batch.harga_satuan',
            ]);

        return $rows->map(function ($row) {
            $hasGrade = (bool) ($row->is_graded ?? false) || strtoupper((string) ($row->jenis_cd ?? '')) === 'WIP';
            $defaultGrade = $hasGrade ? 'A' : 'NON-GRADE';
            $hargaSatuan = (float) $row->harga_satuan > 0
                ? (float) $row->harga_satuan
                : (float) ($row->harga_beli_standar ?? 0);

            return [
                'barang_id'    => (int) $row->barang_id,
                'barang_cd'    => $row->barang_cd,
                'barang_nm'    => $row->barang_nm,
                'jenis_cd'     => $row->jenis_cd ?? '',
                'jenis_nm'     => $row->jenis_nm ?? '',
                'has_grade'    => $hasGrade,
                'satuan_nm'    => $row->satuan_nm ?? $row->satuan_cd ?? 'KG',
                'batch_no'     => $row->batch_no ?? '',
                'grade_cd'     => $row->grade_cd ?: $defaultGrade,
                'expired_tgl'  => $row->expired_tgl ? \Carbon\Carbon::parse($row->expired_tgl)->format('Y-m-d') : null,
                'sisa_qty'     => (float) $row->sisa_qty,
                'harga_satuan' => $hargaSatuan,
            ];
        })->values()->toArray();
    }

    /**
     * Membuat dan memposting dokumen Penyesuaian Stok (Adjustment), atau menyimpan sebagai DRAFT Worksheet.
     * Wajib DB::transaction() sesuai AGENTS.md.
     */
    public function storeAdjustment(array $data, ?string $userName = null): DatAdjustmentHdr
    {
        return DB::transaction(function () use ($data, $userName) {
            $gudangId = (int) $data['gudang_id'];
            $adjTgl = $data['adj_tgl'] ?? now()->format('Y-m-d');
            $kategoriAdj = $data['kategori_adj'] ?? 'OPNAME_RUTIN';
            $catatanTxt = $data['catatan_txt'] ?? null;
            $items = $data['items'] ?? [];
            $saveAsDraft = (bool) ($data['save_as_draft'] ?? false);

            if (empty($items)) {
                throw new Exception("Minimal harus ada satu barang yang disesuaikan.");
            }

            $gudang = MstGudang::findOrFail($gudangId);
            $this->validateGudangItems($gudang, $items);

            // Generate Nomor Dokumen Resmi: {seq:3}/ADJ/{ENT}/{mm}/{yy}
            do {
                $adjNo = $this->codeGenerator->generateAdjustmentNo($adjTgl, null, $gudang);
                $exists = DatAdjustmentHdr::where('adj_no', $adjNo)->lockForUpdate()->exists();
            } while ($exists);

            $actorName = $userName ?? auth()->user()?->name ?? 'System';

            // 1. Buat Header Dokumen
            $header = DatAdjustmentHdr::create([
                'adj_no'              => $adjNo,
                'adj_tgl'             => $adjTgl,
                'gudang_id'           => $gudangId,
                'kategori_adj'        => $kategoriAdj,
                'catatan_txt'         => $catatanTxt,
                'total_item'          => count($items),
                'total_selisih_qty'   => 0,
                'total_selisih_nilai' => 0,
                'status_cd'           => $saveAsDraft ? 'DRAFT' : 'COMPLETED',
                'approved_by'         => $saveAsDraft ? null : $actorName,
                'approved_at'         => $saveAsDraft ? null : now(),
                'created_by'          => $actorName,
                'updated_by'          => $actorName,
            ]);

            $this->replaceHeaderDetails($header, $items, $actorName);

            // Jika DRAFT Worksheet, belum memotong/menambah stok maupun menerbitkan jurnal
            if (!$saveAsDraft) {
                $header->load(['details.barang.jenisBarang']);
                $this->executeStockAndJournalPosting($header, $gudang, auth()->user());
            }

            return $header;
        });
    }

    /**
     * Memperbarui dokumen Worksheet Stock Opname yang berstatus DRAFT,
     * dan opsional langsung memposting jika save_as_draft bernilai false.
     */
    public function updateDraft(int $adjId, array $data, $user): DatAdjustmentHdr
    {
        return DB::transaction(function () use ($adjId, $data, $user) {
            $header = DatAdjustmentHdr::with('details')->lockForUpdate()->findOrFail($adjId);

            if ($header->status_cd !== 'DRAFT') {
                throw new Exception("Hanya dokumen berstatus DRAFT yang dapat diperbarui (status saat ini: {$header->status_cd}).");
            }

            $gudangId = (int) $data['gudang_id'];
            $adjTgl = $data['adj_tgl'] ?? ($header->adj_tgl ? $header->adj_tgl->format('Y-m-d') : now()->format('Y-m-d'));
            $kategoriAdj = $data['kategori_adj'] ?? $header->kategori_adj ?? 'OPNAME_RUTIN';
            $catatanTxt = $data['catatan_txt'] ?? null;
            $items = $data['items'] ?? [];
            $saveAsDraft = (bool) ($data['save_as_draft'] ?? true);

            if (empty($items)) {
                throw new Exception("Minimal harus ada satu barang yang disesuaikan.");
            }

            $gudang = MstGudang::findOrFail($gudangId);
            $this->validateGudangItems($gudang, $items);

            $actorName = $user?->name ?? auth()->user()?->name ?? 'System';

            $header->update([
                'adj_tgl'      => $adjTgl,
                'gudang_id'    => $gudangId,
                'kategori_adj' => $kategoriAdj,
                'catatan_txt'  => $catatanTxt,
                'updated_by'   => $actorName,
                'updated_dt'   => now(),
                'version_no'   => ($header->version_no ?? 1) + 1,
            ]);

            $this->replaceHeaderDetails($header, $items, $actorName);

            if (!$saveAsDraft) {
                $header->load(['details.barang.jenisBarang']);
                $this->executeStockAndJournalPosting($header, $gudang, $user);

                $header->update([
                    'status_cd'   => 'COMPLETED',
                    'approved_by' => $actorName,
                    'approved_at' => now(),
                    'updated_by'  => $actorName,
                ]);
            }

            return $header->fresh(['details.barang.satuanDasar', 'gudang']);
        });
    }

    /**
     * Validasi peruntukan gudang terhadap jenis barang yang disesuaikan.
     */
    protected function validateGudangItems(MstGudang $gudang, array $items): void
    {
        if ($gudang->tipe_gudang_cd === 'FG') {
            foreach ($items as $item) {
                $brg = MstBarang::with('jenisBarang')->find($item['barang_id']);
                if ($brg && $brg->jenisBarang && !in_array($brg->jenisBarang->jenis_barang_cd, ['FG', 'WIP'])) {
                    throw new Exception("Barang '{$brg->barang_nm}' adalah {$brg->jenisBarang->jenis_barang_nm}. Gudang Barang Jadi (FG) hanya diperuntukkan bagi produk jadi / hasil produksi.");
                }
            }
        }
    }

    /**
     * Mengganti seluruh baris detail dokumen Adjustment dan menghitung ulang ringkasan header.
     */
    protected function replaceHeaderDetails(DatAdjustmentHdr $header, array $items, string $actorName): void
    {
        DatAdjustmentDtl::where('adj_id', $header->adj_id)->delete();

        $totalItem = 0;
        $totalSelisihQty = 0;
        $totalSelisihNilai = 0;

        foreach ($items as $item) {
            $barangId = (int) $item['barang_id'];
            $batchNo = !empty($item['batch_no']) ? trim((string) $item['batch_no']) : null;
            $stokSistem = (float) ($item['stok_sistem_qty'] ?? 0);
            $hargaSatuan = (float) ($item['harga_satuan'] ?? 0);
            $stokFisik = (float) ($item['stok_fisik_qty'] ?? 0);
            $headerCatatan = !empty($header->catatan_txt) ? trim((string) $header->catatan_txt) : null;
            $alasanTxt = !empty($item['alasan_txt'])
                ? trim((string) $item['alasan_txt'])
                : (!empty($item['catatan_item']) ? trim((string) $item['catatan_item']) : $headerCatatan);
            $expiredTgl = !empty($item['expired_tgl']) ? trim((string) $item['expired_tgl']) : null;

            $barang = MstBarang::with('jenisBarang')->find($barangId);
            if (!empty($item['grade_cd'])) {
                $gradeCd = strtoupper(trim((string) $item['grade_cd']));
                if (in_array($gradeCd, ['NON_GRADE', 'NON GRADE'], true)) {
                    $gradeCd = 'NON-GRADE';
                }
            } else {
                $gradeCd = $barang?->hasGrade() ? 'A' : 'NON-GRADE';
            }

            $totalSistemNilai = round($stokSistem * $hargaSatuan, 2);
            $totalFisikNilai = round($stokFisik * $hargaSatuan, 2);
            $selisihQty = $stokFisik - $stokSistem;
            $totalSelisihNilaiItem = round($selisihQty * $hargaSatuan, 2);

            $totalItem++;
            $totalSelisihQty += $selisihQty;
            $totalSelisihNilai += $totalSelisihNilaiItem;

            DatAdjustmentDtl::create([
                'adj_id'              => $header->adj_id,
                'barang_id'           => $barangId,
                'batch_no'            => $batchNo,
                'grade_cd'            => $gradeCd,
                'expired_tgl'         => $expiredTgl,
                'stok_sistem_qty'     => $stokSistem,
                'harga_satuan'        => $hargaSatuan,
                'total_sistem_nilai'  => $totalSistemNilai,
                'stok_fisik_qty'      => $stokFisik,
                'total_fisik_nilai'   => $totalFisikNilai,
                'selisih_qty'         => $selisihQty,
                'total_selisih_nilai' => $totalSelisihNilaiItem,
                'alasan_txt'          => $alasanTxt,
                'created_by'          => $actorName,
                'updated_by'          => $actorName,
            ]);
        }

        $header->update([
            'total_item'          => $totalItem,
            'total_selisih_qty'   => $totalSelisihQty,
            'total_selisih_nilai' => $totalSelisihNilai,
        ]);
    }

    /**
     * Menyetujui & Memposting Worksheet Stock Opname yang berstatus DRAFT menjadi COMPLETED.
     */
    public function approveAdjustment(int $adjId, $user): DatAdjustmentHdr
    {
        return DB::transaction(function () use ($adjId, $user) {
            $header = DatAdjustmentHdr::with(['details.barang.jenisBarang', 'gudang'])
                ->lockForUpdate()
                ->findOrFail($adjId);

            if ($header->status_cd !== 'DRAFT') {
                throw new Exception("Hanya dokumen berstatus DRAFT yang dapat disetujui dan diposting (status saat ini: {$header->status_cd}).");
            }

            $gudang = $header->gudang ?? MstGudang::findOrFail($header->gudang_id);
            $actorName = $user?->name ?? 'System';

            // Segarkan stok sistem aktual berdasarkan saldo DatStokBatch terkini sebelum posting
            $totalSelisihQty = 0;
            $totalSelisihNilai = 0;

            foreach ($header->details as $dtl) {
                $batchQuery = DatStokBatch::where('gudang_id', $header->gudang_id)
                    ->where('barang_id', $dtl->barang_id)
                    ->where('deleted_st', false);

                if (!empty($dtl->batch_no)) {
                    $batchQuery->where('batch_no', trim($dtl->batch_no));
                }
                if (!empty($dtl->grade_cd)) {
                    $batchQuery->where('grade_cd', strtoupper(trim($dtl->grade_cd)));
                }

                $stokSistemAktual = (float) $batchQuery->sum('sisa_qty');
                $stokFisik = (float) $dtl->stok_fisik_qty;
                $hargaSatuan = (float) $dtl->harga_satuan;

                $totalSistemNilai = round($stokSistemAktual * $hargaSatuan, 2);
                $totalFisikNilai = round($stokFisik * $hargaSatuan, 2);
                $selisihQty = $stokFisik - $stokSistemAktual;
                $totalSelisihNilaiItem = round($selisihQty * $hargaSatuan, 2);

                $dtl->update([
                    'stok_sistem_qty'     => $stokSistemAktual,
                    'total_sistem_nilai'  => $totalSistemNilai,
                    'total_fisik_nilai'   => $totalFisikNilai,
                    'selisih_qty'         => $selisihQty,
                    'total_selisih_nilai' => $totalSelisihNilaiItem,
                    'updated_by'          => $actorName,
                ]);

                $totalSelisihQty += $selisihQty;
                $totalSelisihNilai += $totalSelisihNilaiItem;
            }

            $header->update([
                'total_selisih_qty'   => $totalSelisihQty,
                'total_selisih_nilai' => $totalSelisihNilai,
            ]);

            $header->load(['details.barang.jenisBarang']);
            $this->executeStockAndJournalPosting($header, $gudang, $user);

            $header->update([
                'status_cd'   => 'COMPLETED',
                'approved_by' => $actorName,
                'approved_at' => now(),
                'updated_by'  => $actorName,
            ]);

            return $header;
        });
    }

    /**
     * Mengeksekusi mutasi stok (StokService) dan penerbitan jurnal akuntansi (JurnalService)
     * untuk dokumen Adjustment.
     */
    protected function executeStockAndJournalPosting(DatAdjustmentHdr $header, MstGudang $gudang, $actorUser = null): void
    {
        $adjNo = $header->adj_no;
        $adjTgl = $header->adj_tgl ? $header->adj_tgl->format('Y-m-d') : now()->format('Y-m-d');
        $gudangId = (int) $header->gudang_id;

        $surplusByCoa = [];
        $defisitByCoa = [];

        $akunBaku = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PERSEDIAAN', '1150');
        $akunPenolong = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PENOLONG', '1153');
        $akunWip = $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_WIP', '1151');
        $akunFg = $this->pengaturanJurnalService->getCoaKode('HPP_FG_AKUN_FG', '1152');
        $akunDefisit = $this->pengaturanJurnalService->getCoaKode('ADJUSTMENT_AKUN_SELISIH_DEFISIT', '6110');
        $akunSurplus = $this->pengaturanJurnalService->getCoaKode('ADJUSTMENT_AKUN_SELISIH_SURPLUS', '6114');

        foreach ($header->details as $dtl) {
            $barangId = (int) $dtl->barang_id;
            $batchNo = !empty($dtl->batch_no) ? trim($dtl->batch_no) : null;
            $hargaSatuan = (float) $dtl->harga_satuan;
            $selisihQty = (float) $dtl->selisih_qty;
            $alasanTxt = $dtl->alasan_txt;
            $barang = $dtl->barang ?? MstBarang::with('jenisBarang')->find($barangId);
            $gradeCd = $dtl->grade_cd ?: ($barang?->hasGrade() ? 'A' : 'NON-GRADE');

            if ($selisihQty > 0) {
                if ($batchNo) {
                    $batchTarget = $batchNo;
                } else {
                    $batchTarget = $this->codeGenerator->generateBatchNo(
                        $dtl->barang?->barang_cd ?? $barang?->barang_cd,
                        $adjTgl,
                        $dtl->barang?->barang_nm ?? $barang?->barang_nm
                    );
                    $dtl->batch_no = $batchTarget;
                    $dtl->save();
                }
                $expiredTgl = $dtl->expired_tgl ? \Carbon\Carbon::parse($dtl->expired_tgl)->format('Y-m-d') : null;
                $ket = "Penyesuaian Stok Surplus ({$adjNo})" . ($alasanTxt ? ": {$alasanTxt}" : "");

                $this->stokService->addStock(
                    gudangId: $gudangId,
                    barangId: $barangId,
                    batchNo: $batchTarget,
                    qty: $selisihQty,
                    expiredTgl: $expiredTgl,
                    dokumenNo: $adjNo,
                    keterangan: $ket,
                    hargaSatuan: $hargaSatuan,
                    gradeCd: $gradeCd
                );
            } elseif ($selisihQty < 0) {
                $qtyToDeduct = abs($selisihQty);
                $ket = "Penyesuaian Stok Susut/Defisit ({$adjNo})" . ($alasanTxt ? ": {$alasanTxt}" : "");

                if ($batchNo) {
                    $this->stokService->deductStock(
                        gudangId: $gudangId,
                        barangId: $barangId,
                        batchNo: $batchNo,
                        qty: $qtyToDeduct,
                        dokumenNo: $adjNo,
                        keterangan: $ket,
                        gradeCd: $gradeCd,
                        validateBatchStatus: false
                    );
                } else {
                    $this->stokService->deductStockFifo(
                        gudangId: $gudangId,
                        barangId: $barangId,
                        totalQty: $qtyToDeduct,
                        dokumenNo: $adjNo,
                        keterangan: $ket,
                        gradeCd: !empty($dtl->grade_cd) ? $gradeCd : null
                    );
                }
            }

            $nilaiAbs = round(abs($selisihQty) * $hargaSatuan, 2);
            if ($nilaiAbs > 0) {
                $coaPersediaan = $this->resolveInventoryCoaKode($barang, $akunBaku, $akunPenolong, $akunWip, $akunFg);
                if ($selisihQty > 0) {
                    $surplusByCoa[$coaPersediaan] = ($surplusByCoa[$coaPersediaan] ?? 0) + $nilaiAbs;
                } elseif ($selisihQty < 0) {
                    $defisitByCoa[$coaPersediaan] = ($defisitByCoa[$coaPersediaan] ?? 0) + $nilaiAbs;
                }
            }
        }

        $jurnalEntries = [];
        $totalSurplusNilai = array_sum($surplusByCoa);
        $totalDefisitNilai = array_sum($defisitByCoa);

        if ($totalSurplusNilai > 0) {
            foreach ($surplusByCoa as $kodeCoa => $nominal) {
                if ($nominal > 0) {
                    $jurnalEntries[] = [
                        'kode_akun'  => $kodeCoa,
                        'debet'      => $nominal,
                        'kredit'     => 0,
                        'keterangan' => "Penyesuaian Stok Surplus ({$adjNo}) - {$gudang->gudang_nm}",
                    ];
                }
            }
            $jurnalEntries[] = [
                'kode_akun'  => $akunSurplus,
                'debet'      => 0,
                'kredit'     => round($totalSurplusNilai, 2),
                'keterangan' => "Selisih Surplus Opname Stok ({$adjNo}) - {$gudang->gudang_nm}",
            ];
        }

        if ($totalDefisitNilai > 0) {
            $jurnalEntries[] = [
                'kode_akun'  => $akunDefisit,
                'debet'      => round($totalDefisitNilai, 2),
                'kredit'     => 0,
                'keterangan' => "Beban Selisih Defisit / Susut Stok ({$adjNo}) - {$gudang->gudang_nm}",
            ];
            foreach ($defisitByCoa as $kodeCoa => $nominal) {
                if ($nominal > 0) {
                    $jurnalEntries[] = [
                        'kode_akun'  => $kodeCoa,
                        'debet'      => 0,
                        'kredit'     => $nominal,
                        'keterangan' => "Penyesuaian Stok Susut/Defisit ({$adjNo}) - {$gudang->gudang_nm}",
                    ];
                }
            }
        }

        if (!empty($jurnalEntries)) {
            $jurnal = $this->jurnalService->catatJurnal(
                'ADJUSTMENT_STOK',
                $adjTgl,
                $adjNo,
                $header->adj_id,
                "Penyesuaian Stok ({$adjNo}) - {$gudang->gudang_nm}",
                $jurnalEntries,
                $actorUser ?? auth()->user()
            );

            $header->update(['jurnal_id' => $jurnal->jurnal_id]);
        }
    }

    /**
     * Membatalkan (Void) Dokumen Adjustment & Mengembalikan mutasi stok.
     */
    public function voidAdjustment(int $adjId, ?string $reason = null, ?string $userName = null): DatAdjustmentHdr
    {
        return DB::transaction(function () use ($adjId, $reason, $userName) {
            $header = DatAdjustmentHdr::with('details')->lockForUpdate()->findOrFail($adjId);

            if ($header->status_cd === 'VOID') {
                throw new Exception("Dokumen penyesuaian ini sudah dibatalkan sebelumnya.");
            }

            $user = $userName ?? auth()->user()?->name ?? 'System';

            if ($header->status_cd === 'DRAFT') {
                $header->update([
                    'status_cd'   => 'VOID',
                    'catatan_txt' => trim($header->catatan_txt . " [DIBATALKAN: " . ($reason ?? 'Tanpa alasan') . "]"),
                    'updated_by'  => $user,
                ]);

                return $header;
            }

            // Rollback mutasi stok untuk tiap detail
            foreach ($header->details as $dtl) {
                $selisihQty = (float) $dtl->selisih_qty;
                $barangId = $dtl->barang_id;
                $gudangId = $header->gudang_id;
                $dokVoid = "VOID-" . $header->adj_no;
                $defaultGrade = $dtl->grade_cd ?: (MstBarang::find($barangId)?->hasGrade() ? 'A' : 'NON-GRADE');

                if ($selisihQty > 0) {
                    // Waktu itu surplus (tambah stok), sekarang kurangi kembali
                    $batchTarget = $dtl->batch_no ?: ('ADJ-' . date('ymd', strtotime($header->adj_tgl)) . '-' . $barangId);
                    $this->stokService->deductStock(
                        gudangId: $gudangId,
                        barangId: $barangId,
                        batchNo: $batchTarget,
                        qty: $selisihQty,
                        dokumenNo: $dokVoid,
                        keterangan: "Pembatalan Adjustment Masuk {$header->adj_no}: " . ($reason ?? 'Batal Opname'),
                        gradeCd: $defaultGrade,
                        validateBatchStatus: false
                    );
                } elseif ($selisihQty < 0) {
                    // Waktu itu defisit (kurangi stok), sekarang kembalikan stok
                    $qtyToRestore = abs($selisihQty);
                    $ketRestore = "Pembatalan Adjustment Susut {$header->adj_no}: " . ($reason ?? 'Batal Opname');

                    if (!empty($dtl->batch_no)) {
                        $this->stokService->addStock(
                            gudangId: $gudangId,
                            barangId: $barangId,
                            batchNo: $dtl->batch_no,
                            qty: $qtyToRestore,
                            expiredTgl: null,
                            dokumenNo: $dokVoid,
                            keterangan: $ketRestore,
                            hargaSatuan: (float) $dtl->harga_satuan,
                            gradeCd: $defaultGrade
                        );
                    } else {
                        // Cari batch & grade asli yang terpotong via FIFO di DatStokLedger
                        $ledgerEntries = DatStokLedger::where('dokumen_no', $header->adj_no)
                            ->where('gudang_id', $gudangId)
                            ->where('barang_id', $barangId)
                            ->where('tipe_transaksi_cd', 'OUT')
                            ->where('deleted_st', false)
                            ->orderBy('ledger_id', 'asc')
                            ->get();

                        if ($ledgerEntries->isNotEmpty()) {
                            foreach ($ledgerEntries as $entry) {
                                $this->stokService->addStock(
                                    gudangId: $gudangId,
                                    barangId: $barangId,
                                    batchNo: $entry->batch_no,
                                    qty: (float) $entry->qty,
                                    expiredTgl: null,
                                    dokumenNo: $dokVoid,
                                    keterangan: $ketRestore,
                                    hargaSatuan: (float) $dtl->harga_satuan,
                                    gradeCd: $entry->grade_cd ?? $defaultGrade
                                );
                            }
                        } else {
                            $this->stokService->addStock(
                                gudangId: $gudangId,
                                barangId: $barangId,
                                batchNo: 'ADJ-RESTORE-' . $barangId,
                                qty: $qtyToRestore,
                                expiredTgl: null,
                                dokumenNo: $dokVoid,
                                keterangan: $ketRestore,
                                hargaSatuan: (float) $dtl->harga_satuan,
                                gradeCd: $defaultGrade
                            );
                        }
                    }
                }
            }

            if (!empty($header->jurnal_id)) {
                $this->jurnalService->batalkanJurnal($header->adj_no, auth()->user());
            }

            $header->update([
                'status_cd'   => 'VOID',
                'catatan_txt' => trim($header->catatan_txt . " [DIBATALKAN: " . ($reason ?? 'Tanpa alasan') . "]"),
                'updated_by'  => $user,
            ]);

            return $header;
        });
    }

    /**
     * Menentukan kode akun COA persediaan berdasarkan jenis barang (Bahan Baku, Penolong/Kemasan, WIP, FG).
     */
    protected function resolveInventoryCoaKode(
        ?MstBarang $barang,
        string $akunBaku,
        string $akunPenolong,
        string $akunWip,
        string $akunFg
    ): string {
        if (!$barang) {
            return $akunBaku;
        }

        $jenisCd = strtoupper(trim((string) ($barang->jenisBarang?->jenis_barang_cd ?? '')));
        if ($jenisCd === 'FG') {
            return $akunFg;
        }
        if ($jenisCd === 'WIP') {
            return $akunWip;
        }
        if (in_array($jenisCd, ['BP', 'PACK', 'SUPP'], true)) {
            return $akunPenolong;
        }
        if (in_array($jenisCd, ['RAW', 'BB'], true)) {
            return $akunBaku;
        }

        $namaLower = strtolower((string) $barang->barang_nm);
        if (str_contains($namaLower, 'karton') || str_contains($namaLower, 'plastik') || str_contains($namaLower, 'bumbu') || str_contains($namaLower, 'minyak') || str_contains($namaLower, 'lakban')) {
            return $akunPenolong;
        }

        return $akunBaku;
    }
}

<?php

namespace App\Services\Gudang;

use App\Models\Gudang\DatPakaiDtl;
use App\Models\Gudang\DatPakaiHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstLiniProduksi;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use App\Services\Akuntansi\PeriodeAkuntansiService;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PemakaianService
{
    public function __construct(
        protected StokService $stokService,
        protected CodeGeneratorService $codeGenerator,
        protected PeriodeAkuntansiService $periodeService
    ) {}

    /**
     * Terapkan penyekatan Lini Produksi secara dinamis dari Master Lini Produksi (nol hardcode).
     */
    public function applyAllowedLiniFilter($query, ?array $allowedLiniIds): void
    {
        if ($allowedLiniIds === null) {
            return;
        }

        if (empty($allowedLiniIds)) {
            $query->whereRaw('1 = 0');
            return;
        }

        $allowedNames = MstLiniProduksi::whereIn('lini_id', $allowedLiniIds)
            ->pluck('lini_nm')
            ->filter()
            ->values()
            ->all();

        $query->where(function ($lq) use ($allowedLiniIds, $allowedNames) {
            $lq->whereIn('lini_id', $allowedLiniIds);
            if (!empty($allowedNames)) {
                $lq->orWhereIn('tujuan_pemakaian', $allowedNames);
            }
        });
    }

    /**
     * Mengambil daftar header pemakaian / pengeluaran barang.
     */
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        int|array|null $gudangId = null,
        ?string $tujuan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $status = null,
        ?string $kategori = null,
        ?string $tipePemakaian = null,
        ?array $allowedLiniIds = null
    ): LengthAwarePaginator {
        $query = DatPakaiHdr::with([
            'gudang',
            'gudangTujuan',
            'targetBarangJadi',
            'produksi',
            'produksi.details.barang',
            'produksiTerkait',
            'produksiTerkait.details.barang',
            'packaging',
            'packaging.barangJadi',
            'details.barang.satuanDasar',
            'details.barang.jenisBarang',
        ])->where('deleted_st', false);

        if (is_array($gudangId)) {
            $query->whereIn('gudang_id', $gudangId);
        } elseif ($gudangId !== null) {
            $query->where('gudang_id', $gudangId);
        }

        $this->applyAllowedLiniFilter($query, $allowedLiniIds);

        if (!empty($status)) {
            $query->where('status_st', strtoupper(trim($status)));
        }

        if (!empty($tujuan)) {
            $query->where('tujuan_pemakaian', $tujuan);
        }

        if (!empty($tipePemakaian)) {
            $this->applyTipePemakaianFilter($query, $tipePemakaian);
        }

        if (!empty($startDate)) {
            $query->whereDate('pakai_tgl', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query->whereDate('pakai_tgl', '<=', $endDate);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('pakai_no', 'ILIKE', "%{$search}%")
                  ->orWhere('tujuan_pemakaian', 'ILIKE', "%{$search}%")
                  ->orWhere('catatan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('details', function ($dq) use ($search) {
                      $dq->where('batch_no', 'ILIKE', "%{$search}%")
                        ->orWhereHas('barang', function ($bq) use ($search) {
                            $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                               ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                        });
                  });
            });
        }

        if (!empty($kategori)) {
            $query->whereHas('details.barang', function ($bq) use ($kategori) {
                $this->applyKategoriBarangFilter($bq, $kategori);
            });
        }

        return $query->orderBy('pakai_tgl', 'desc')
            ->orderBy('pakai_id', 'desc')
            ->paginate($perPage);
    }

    /**
     * Terapkan filter tipe pemakaian (WIP vs FG) pada query DatPakaiHdr.
     */
    protected function applyTipePemakaianFilter($query, ?string $tipePemakaian): void
    {
        $tipe = strtoupper(trim((string) $tipePemakaian));
        if (!in_array($tipe, ['WIP', 'FG'], true)) {
            return;
        }

        if ($tipe === 'FG') {
            $query->where(function ($q) {
                $q->whereNotNull('target_barang_jadi_id')
                  ->orWhere(function ($sq) {
                      MstLiniProduksi::applyBppbCategoryScope($sq, 'FG');
                  });
            });
            return;
        }

        $query->whereNull('target_barang_jadi_id');
        MstLiniProduksi::applyBppbCategoryScope($query, 'WIP');
    }

    /**
     * Filter query barang berdasarkan kategori kelompok (BAHAN_BAKU, KEMASAN, BAHAN_PENOLONG).
     */
    protected function applyKategoriBarangFilter($bq, string $kategori): void
    {
        if ($kategori === 'BAHAN_BAKU') {
            $bq->where(function ($sq) {
                $sq->whereHas('jenisBarang', fn($jq) => $jq->whereIn('jenis_barang_cd', ['BB', 'RAW']))
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%SINGKONG%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%UBI%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%OPAK%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%PUYUR%'");
            });
        } elseif ($kategori === 'KEMASAN') {
            $bq->where(function ($sq) {
                $sq->whereHas('jenisBarang', fn($jq) => $jq->where('jenis_barang_cd', 'PACK'))
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%KARTON%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%PLASTIK%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%ROLL%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%LAKBAN%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%RAFIA%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%SARUNG TANGAN%'");
            });
        } elseif ($kategori === 'BAHAN_PENOLONG') {
            $bq->where(function ($sq) {
                $sq->whereRaw("UPPER(barang_nm) LIKE '%BUMBU%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%MINYAK%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%PERENYAH%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%GARAM%'")
                   ->orWhere(function ($sub) {
                       $sub->whereHas('jenisBarang', fn($jq) => $jq->whereIn('jenis_barang_cd', ['BP', 'SUPP']))
                           ->whereRaw("UPPER(barang_nm) NOT LIKE '%KARTON%'")
                           ->whereRaw("UPPER(barang_nm) NOT LIKE '%PLASTIK%'")
                           ->whereRaw("UPPER(barang_nm) NOT LIKE '%LAKBAN%'")
                           ->whereRaw("UPPER(barang_nm) NOT LIKE '%ROLL%'")
                           ->whereRaw("UPPER(barang_nm) NOT LIKE '%RAFIA%'");
                   });
            });
        }
    }

    /**
     * Query builder bersama untuk rincian barang keluar (dipakai oleh web index, PDF rekap, dan Excel).
     */
    public function buildBarangKeluarQuery(
        ?string $search = null,
        int|array|null $gudangId = null,
        ?string $tujuan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $kategori = null,
        ?string $status = null,
        ?string $tipePemakaian = null,
        ?array $allowedLiniIds = null
    ) {
        $query = DatPakaiDtl::with([
            'header.gudang',
            'header.gudangTujuan',
            'header.produksi',
            'header.produksiTerkait',
            'header.packaging',
            'barang.jenisBarang',
            'barang.satuanDasar',
        ])
            ->whereHas('header', function ($q) use ($gudangId, $tujuan, $startDate, $endDate, $status, $tipePemakaian, $allowedLiniIds) {
                $q->where('deleted_st', false);
                if (is_array($gudangId)) {
                    $q->whereIn('gudang_id', $gudangId);
                } elseif ($gudangId !== null) {
                    $q->where('gudang_id', $gudangId);
                }
                $this->applyAllowedLiniFilter($q, $allowedLiniIds);
                if (!empty($status)) {
                    $q->where('status_st', strtoupper(trim($status)));
                }
                if (!empty($tujuan)) {
                    $q->where('tujuan_pemakaian', $tujuan);
                }
                if (!empty($tipePemakaian)) {
                    $this->applyTipePemakaianFilter($q, $tipePemakaian);
                }
                if (!empty($startDate)) {
                    $q->whereDate('pakai_tgl', '>=', $startDate);
                }
                if (!empty($endDate)) {
                    $q->whereDate('pakai_tgl', '<=', $endDate);
                }
            });

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'ILIKE', "%{$search}%")
                  ->orWhere('keterangan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('barang', function ($bq) use ($search) {
                      $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                  })
                  ->orWhereHas('header', function ($hq) use ($search) {
                      $hq->where('tujuan_pemakaian', 'ILIKE', "%{$search}%")
                         ->orWhere('pakai_no', 'ILIKE', "%{$search}%")
                         ->orWhere('catatan_txt', 'ILIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($kategori)) {
            $query->whereHas('barang', function ($bq) use ($kategori) {
                $this->applyKategoriBarangFilter($bq, $kategori);
            });
        }

        return $query;
    }

    /**
     * Melampirkan informasi sisa stok gudang dan sisa stok per batch pada koleksi item rincian.
     */
    protected function attachStokInfoToDetailItems(iterable $items): void
    {
        $gudangIds = [];
        $barangIds = [];

        foreach ($items as $item) {
            $gId = $item->header?->gudang_id;
            $bId = $item->barang_id;
            if ($gId) {
                $gudangIds[$gId] = $gId;
            }
            if ($bId) {
                $barangIds[$bId] = $bId;
            }
        }

        if (empty($gudangIds) || empty($barangIds)) {
            return;
        }

        $totalStokMap = DatStokBatch::whereIn('gudang_id', array_values($gudangIds))
            ->whereIn('barang_id', array_values($barangIds))
            ->where('deleted_st', false)
            ->selectRaw('gudang_id, barang_id, SUM(sisa_qty) as total_sisa')
            ->groupBy('gudang_id', 'barang_id')
            ->get()
            ->keyBy(fn($r) => $r->gudang_id . '_' . $r->barang_id);

        $batchStokMap = DatStokBatch::whereIn('gudang_id', array_values($gudangIds))
            ->whereIn('barang_id', array_values($barangIds))
            ->where('deleted_st', false)
            ->get()
            ->keyBy(fn($r) => $r->gudang_id . '_' . $r->barang_id . '_' . $r->batch_no . '_' . ($r->grade_cd ?? 'A'));

        foreach ($items as $item) {
            $gId = $item->header?->gudang_id;
            $bId = $item->barang_id;
            $bt = $item->batch_no;
            $gr = $item->grade_cd ?? 'A';

            $item->sisa_gudang_qty = (float) ($totalStokMap->get($gId . '_' . $bId)?->total_sisa ?? 0);
            $item->sisa_batch_qty = (float) ($batchStokMap->get($gId . '_' . $bId . '_' . $bt . '_' . $gr)?->sisa_qty ?? 0);
        }
    }

    /**
     * Mengambil daftar per-item barang keluar sesuai Sheet "Barang Keluar" di Excel operasional:
     * Kolom: Tanggal | Kode Batch | Kode Barang | Nama Barang | Jenis | Keterangan | Qty Keluar | Harga Satuan | Total Harga
     */
    public function getBarangKeluarListPaginated(
        int $perPage = 25,
        ?string $search = null,
        int|array|null $gudangId = null,
        ?string $tujuan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $kategori = null,
        ?string $status = null,
        ?string $tipePemakaian = null,
        ?array $allowedLiniIds = null
    ): LengthAwarePaginator {
        $query = $this->buildBarangKeluarQuery($search, $gudangId, $tujuan, $startDate, $endDate, $kategori, $status, $tipePemakaian, $allowedLiniIds);
        $paginated = $query->orderBy('pakaidtl_id', 'desc')->paginate($perPage);

        $items = $paginated->items();
        if (!empty($items)) {
            $this->attachStokInfoToDetailItems($items);
        }

        return $paginated;
    }

    /**
     * Mengambil seluruh item barang keluar untuk keperluan Export PDF Rekap & Excel dengan filter identik tampilan web.
     */
    public function getBarangKeluarExportItems(
        ?string $search = null,
        int|array|null $gudangId = null,
        ?string $tujuan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $kategori = null,
        ?string $status = null,
        ?array $allowedLiniIds = null
    ) {
        $items = $this->buildBarangKeluarQuery($search, $gudangId, $tujuan, $startDate, $endDate, $kategori, $status, null, $allowedLiniIds)
            ->orderBy('pakaidtl_id', 'desc')
            ->get();

        if ($items->isNotEmpty()) {
            $this->attachStokInfoToDetailItems($items);
        }

        return $items;
    }

    /**
     * Mengambil detail satu transaksi pemakaian barang.
     */
    public function getById(int $id): DatPakaiHdr
    {
        $relations = [
            'gudang',
            'gudangTujuan',
            'targetBarangJadi',
            'details.barang.satuanDasar',
            'details.barang.jenisBarang',
            'creator',
            'updater',
            'poster',
            'produksi',
            'produksi.details.barang',
            'produksiTerkait',
            'produksiTerkait.details.barang',
            'packaging',
            'packaging.barangJadi',
            'revisiLogs.user',
        ];

        if (Schema::hasTable('dat_packaging_material_buffer_log')) {
            $relations[] = 'bufferLogs.barang.satuanDasar';
            $relations[] = 'bufferLogs.packaging';
        }

        $hdr = DatPakaiHdr::with($relations)
            ->where('pakai_id', $id)
            ->firstOrFail();

        $gId = $hdr->gudang_id;
        $barangIds = $hdr->details->pluck('barang_id')->unique()->toArray();

        $totalStokMap = DatStokBatch::where('gudang_id', $gId)
            ->whereIn('barang_id', $barangIds)
            ->where('deleted_st', false)
            ->selectRaw('barang_id, SUM(sisa_qty) as total_sisa')
            ->groupBy('barang_id')
            ->pluck('total_sisa', 'barang_id');

        $batchStokMap = DatStokBatch::where('gudang_id', $gId)
            ->whereIn('barang_id', $barangIds)
            ->where('deleted_st', false)
            ->get()
            ->keyBy(fn($r) => $r->barang_id . '_' . $r->batch_no . '_' . ($r->grade_cd ?? 'A'));

        foreach ($hdr->details as $dtl) {
            $dtl->sisa_gudang_qty = (float) ($totalStokMap->get($dtl->barang_id) ?? 0);
            $dtl->sisa_batch_qty = (float) ($batchStokMap->get($dtl->barang_id . '_' . $dtl->batch_no . '_' . ($dtl->grade_cd ?? 'A'))?->sisa_qty ?? 0);
        }

        return $hdr;
    }

    /**
     * Menghitung ringkasan metrik pengeluaran bahan (Singkong, Minyak, Bumbu, Kemasan)
     * untuk sinkronisasi akuntansi biaya produksi / HPP
     */
    public function getRingkasanPengeluaran(
        int|array|null $gudangId = null,
        ?string $tujuan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $status = null,
        ?string $tipePemakaian = null,
        ?array $allowedLiniIds = null
    ): array {
        $query = DatPakaiDtl::with(['barang.satuanDasar', 'barang.jenisBarang'])
            ->whereHas('header', function ($q) use ($gudangId, $tujuan, $startDate, $endDate, $status, $tipePemakaian, $allowedLiniIds) {
                $q->where('deleted_st', false);
                if (is_array($gudangId)) {
                    $q->whereIn('gudang_id', $gudangId);
                } elseif ($gudangId !== null) {
                    $q->where('gudang_id', $gudangId);
                }
                $this->applyAllowedLiniFilter($q, $allowedLiniIds);
                if (!empty($status)) {
                    $q->where('status_st', strtoupper(trim($status)));
                }
                if (!empty($tujuan)) {
                    $q->where('tujuan_pemakaian', $tujuan);
                }
                if (!empty($tipePemakaian)) {
                    $this->applyTipePemakaianFilter($q, $tipePemakaian);
                }
                if (!empty($startDate)) {
                    $q->whereDate('pakai_tgl', '>=', $startDate);
                }
                if (!empty($endDate)) {
                    $q->whereDate('pakai_tgl', '<=', $endDate);
                }
            });

        $items = $query->get();

        $singkongQty = 0;
        $singkongNilai = 0;
        $minyakQty = 0;
        $minyakNilai = 0;
        $bumbuQty = 0;
        $bumbuNilai = 0;
        $kemasanQty = 0;
        $kemasanNilai = 0;
        $lainnyaQty = 0;
        $lainnyaNilai = 0;
        $grandTotalNilai = 0;

        foreach ($items as $item) {
            $nama = strtoupper((string) ($item->barang?->barang_nm ?? ''));
            $kode = strtoupper((string) ($item->barang?->barang_cd ?? ''));
            $qty = (float) $item->qty_keluar;
            $nilai = (float) $item->total_harga;
            $grandTotalNilai += $nilai;

            if (str_contains($nama, 'SINGKONG') || str_contains($nama, 'UBI') || str_starts_with($kode, 'BB-SK')) {
                $singkongQty += $qty;
                $singkongNilai += $nilai;
            } elseif (str_contains($nama, 'MINYAK') || str_contains($nama, 'SAWIT') || str_contains($nama, 'KELAPA') || str_contains($kode, 'MYK')) {
                $minyakQty += $qty;
                $minyakNilai += $nilai;
            } elseif (str_contains($nama, 'BUMBU') || str_contains($nama, 'PERENYAH') || str_contains($nama, 'GARAM') || str_contains($nama, 'SEASONING') || str_starts_with($kode, 'BJB')) {
                $bumbuQty += $qty;
                $bumbuNilai += $nilai;
            } elseif (str_contains($nama, 'KARTON') || str_contains($nama, 'KARDUS') || str_contains($nama, 'PLASTIK') || str_contains($nama, 'LAKBAN') || str_contains($nama, 'TALI') || str_starts_with($kode, 'KEB') || str_starts_with($kode, 'LKB')) {
                $kemasanQty += $qty;
                $kemasanNilai += $nilai;
            } else {
                $lainnyaQty += $qty;
                $lainnyaNilai += $nilai;
            }
        }

        return [
            'singkong_qty'      => $singkongQty,
            'singkong_nilai'    => $singkongNilai,
            'minyak_qty'        => $minyakQty,
            'minyak_nilai'      => $minyakNilai,
            'bumbu_qty'         => $bumbuQty,
            'bumbu_nilai'       => $bumbuNilai,
            'kemasan_qty'       => $kemasanQty,
            'kemasan_nilai'     => $kemasanNilai,
            'lainnya_qty'       => $lainnyaQty,
            'lainnya_nilai'     => $lainnyaNilai,
            'grand_total_nilai' => $grandTotalNilai,
            'total_item_count'  => $items->count(),
        ];
    }

    /**
     * Memproses pengeluaran / pemakaian barang ke proses produksi atau packing via DB Transaction.
     * Menyimpan dokumen sebagai DRAFT (belum memotong stok & belum terbit jurnal agar bisa diverifikasi terlebih dahulu).
     */
    public function store(array $data): DatPakaiHdr
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 item barang yang dikeluarkan.");
            }

            $gudangId = (int) $data['gudang_id'];
            $gudangTujuanId = !empty($data['gudang_tujuan_id']) ? (int) $data['gudang_tujuan_id'] : null;
            $tujuanPemakaian = !empty($data['tujuan_pemakaian']) ? trim($data['tujuan_pemakaian']) : 'PRODUKSI';
            $lokasiPabrik = $this->resolveLokasiPabrik($gudangTujuanId ?: $gudangId, $data['lokasi_pabrik'] ?? null);

            $pakaiTgl = $data['pakai_tgl'] ?? date('Y-m-d');
            $this->periodeService->assertPeriodOpen((string) $pakaiTgl, 'pencatatan pemakaian bahan');
            $rawPakaiNo = !empty($data['pakai_no']) ? trim($data['pakai_no']) : null;
            $pakaiNo = ($rawPakaiNo && $this->codeGenerator->matchesDocumentEntity($rawPakaiNo, 'BPPB', $lokasiPabrik))
                ? $rawPakaiNo
                : $this->codeGenerator->generatePakaiNo($pakaiTgl, null, $lokasiPabrik);

            // Lapisan Keamanan Ekstra Backend: Cek duplikasi nomor dokumen BPPB
            if (DatPakaiHdr::where('pakai_no', $pakaiNo)->exists()) {
                $newPakaiNo = $this->codeGenerator->generatePakaiNo($pakaiTgl, null, $lokasiPabrik);
                if ($newPakaiNo !== $pakaiNo && !DatPakaiHdr::where('pakai_no', $newPakaiNo)->exists()) {
                    $pakaiNo = $newPakaiNo;
                } else {
                    throw new Exception("Nomor dokumen BPPB '{$pakaiNo}' sudah pernah tersimpan sebelumnya. Permintaan dibatalkan untuk mencegah duplikasi data ganda.");
                }
            }

            $rawTargetBarangJadiId = !empty($data['target_barang_jadi_id']) ? (int) $data['target_barang_jadi_id'] : null;
            $isPackTujuan = \App\Models\MasterData\MstLiniProduksi::isPackagingTujuanName($tujuanPemakaian);
            $targetBarangJadiId = $isPackTujuan ? $rawTargetBarangJadiId : null;

            $catatanTxt = trim((string) ($data['catatan_txt'] ?? ''));
            $overrideReason = trim((string) ($data['fifo_override_reason'] ?? ''));
            if ($overrideReason !== '' && !str_contains($catatanTxt, "[OVERRIDE FIFO: {$overrideReason}]")) {
                $catatanTxt = $catatanTxt !== ''
                    ? "{$catatanTxt} [OVERRIDE FIFO: {$overrideReason}]"
                    : "[OVERRIDE FIFO: {$overrideReason}]";
            }

            // 1. Simpan Header Pengeluaran sebagai DRAFT
            $header = DatPakaiHdr::create([
                'pakai_no'              => $pakaiNo,
                'pakai_tgl'             => $data['pakai_tgl'] ?? date('Y-m-d'),
                'shift_cd'              => !empty($data['shift_cd']) ? strtoupper(trim((string) $data['shift_cd'])) : 'A',
                'gudang_id'             => $gudangId,
                'gudang_tujuan_id'      => $gudangTujuanId,
                'lokasi_pabrik'         => $lokasiPabrik,
                'produksi_id'           => !empty($data['produksi_id']) ? (int) $data['produksi_id'] : null,
                'target_barang_jadi_id' => $targetBarangJadiId,
                'tujuan_pemakaian'      => $tujuanPemakaian,
                'catatan_txt'           => $catatanTxt !== '' ? $catatanTxt : null,
                'status_st'             => 'DRAFT',
            ]);

            // 2. Loop detail item pemakaian
            foreach ($items as $item) {
                $barangId = (int) $item['barang_id'];
                $batchNo = trim($item['batch_no'] ?? '');
                $qtyKeluar = (float) $item['qty_keluar'];

                if ($qtyKeluar <= 0) {
                    continue;
                }

                if (empty($batchNo)) {
                    throw new Exception("Nomor batch wajib dipilih untuk setiap item barang yang dikeluarkan.");
                }

                $gradeCd = !empty($item['grade_cd']) ? strtoupper(trim($item['grade_cd'])) : 'A';

                // Cari batch untuk ambil harga satuan jika tidak diisi & validasi grade (dengan lockForUpdate)
                $stokBatchQuery = DatStokBatch::where('gudang_id', $gudangId)
                    ->where('barang_id', $barangId)
                    ->where('batch_no', $batchNo)
                    ->where('deleted_st', false);

                if (!empty($item['stok_id'])) {
                    $stokBatch = (clone $stokBatchQuery)->where('stok_id', $item['stok_id'])->lockForUpdate()->first();
                } else {
                    $stokBatch = (clone $stokBatchQuery)->where('grade_cd', $gradeCd)->lockForUpdate()->first();
                }

                if (!$stokBatch) {
                    $stokBatch = $stokBatchQuery->lockForUpdate()->first();
                }

                if (!$stokBatch) {
                    throw new Exception("Batch '{$batchNo}' tidak ditemukan di gudang yang dipilih.");
                }

                $this->assertBatchUsable($stokBatch, $batchNo);

                // Cek apakah batch ini sedang terikat di dokumen DRAFT lain yang belum diposting/acc
                $sisaStokFisik = (float) ($stokBatch->sisa_qty ?? 0);
                if ($qtyKeluar > $sisaStokFisik) {
                    $barang = MstBarang::find($barangId);
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Kuantitas pengeluaran '{$barangNm}' pada batch '{$batchNo}' (" . number_format($qtyKeluar, 2, ',', '.') . ") melebihi sisa fisik di gudang (" . number_format($sisaStokFisik, 2, ',', '.') . "). Silakan sesuaikan kuantitas atau pecah pemakaian ke batch berikutnya.");
                }

                $gradeCd = $stokBatch->grade_cd ?? $gradeCd;

                $hargaSatuan = !empty($item['harga_satuan']) && (float) $item['harga_satuan'] > 0
                    ? (float) $item['harga_satuan']
                    : (float) $stokBatch->harga_satuan;

                if ($hargaSatuan <= 0) {
                    $barang = MstBarang::find($barangId);
                    $hargaSatuan = (float) ($barang?->harga_beli_standar ?? 0);
                }

                $totalHarga = $qtyKeluar * $hargaSatuan;
                $keteranganDetail = !empty($item['keterangan_txt']) ? trim($item['keterangan_txt']) : $tujuanPemakaian;

                // 1. Simpan baris detail pemakaian
                DatPakaiDtl::create([
                    'pakai_id'       => $header->pakai_id,
                    'barang_id'      => $barangId,
                    'batch_no'       => $batchNo,
                    'grade_cd'       => $gradeCd,
                    'qty_keluar'     => $qtyKeluar,
                    'harga_satuan'   => $hargaSatuan,
                    'total_harga'    => $totalHarga,
                    'keterangan_txt' => $keteranganDetail,
                ]);

                // 2. LANGSUNG POTONG STOK FISIK REAL-TIME DI GUDANG
                $this->stokService->deductStock(
                    $gudangId,
                    $barangId,
                    $batchNo,
                    $qtyKeluar,
                    $header->pakai_no,
                    "Pengeluaran ({$tujuanPemakaian}) - " . ($keteranganDetail ?: $tujuanPemakaian),
                    $gradeCd
                );

                // 3. Jika BPPB Lini Packaging & bukan WIP, catat masuk ke Buffer Bahan Ruang Kemas (Floor Stock)
                if ($isPackTujuan) {
                    $brgBuf = MstBarang::with(['jenisBarang', 'satuanDasar'])->find($barangId);
                    $jCd = strtoupper((string) ($brgBuf?->jenisBarang?->jenis_barang_cd ?? ''));
                    $bCd = strtoupper((string) ($brgBuf?->barang_cd ?? ''));
                    if ($jCd !== 'WIP' && !str_starts_with($bCd, 'WIP')) {
                        \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                            $barangId,
                            'IN_BPPB',
                            $qtyKeluar,
                            (string) ($header->pakai_tgl ? $header->pakai_tgl->format('Y-m-d') : date('Y-m-d')),
                            $header->pakai_id,
                            null,
                            $brgBuf?->satuanDasar?->satuan_cd ?? 'PCS',
                            "Masuk ruang kemas dari BPPB {$header->pakai_no}",
                            null,
                            $gudangTujuanId ?: $gudangId,
                            $batchNo
                        );
                    }
                }
            }

            return $header->fresh(['details.barang']);
        });
    }

    /**
     * Memperbarui dokumen pengeluaran bahan (Hanya jika status masih DRAFT).
     */
    public function update(int $pakaiId, array $data, ?User $user = null): DatPakaiHdr
    {
        return DB::transaction(function () use ($pakaiId, $data, $user) {
            $header = DatPakaiHdr::with('details.barang.satuanDasar')->where('pakai_id', $pakaiId)->firstOrFail();

            if ($header->status_st === 'POSTED') {
                throw new Exception("Dokumen pemakaian '{$header->pakai_no}' sudah diposting dan stok telah dipotong. Dokumen tidak dapat diubah.");
            }

            $oldPakaiTgl = $header->pakai_tgl ? $header->pakai_tgl->format('Y-m-d') : date('Y-m-d');
            $newPakaiTgl = !empty($data['pakai_tgl']) ? Carbon::parse($data['pakai_tgl'])->format('Y-m-d') : $oldPakaiTgl;
            $this->periodeService->assertPeriodOpen($oldPakaiTgl, 'perubahan dokumen pemakaian bahan');
            if ($newPakaiTgl !== $oldPakaiTgl) {
                $this->periodeService->assertPeriodOpen($newPakaiTgl, 'perubahan tanggal dokumen pemakaian bahan');
            }

            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 item bahan yang dikeluarkan.");
            }

            $oldGudangId = (int) $header->gudang_id;
            $oldGudangTujuanId = $header->gudang_tujuan_id ? (int) $header->gudang_tujuan_id : null;
            $wasPackTujuan = $header->isPackagingTujuan();

            $gudangId = (int) ($data['gudang_id'] ?? $header->gudang_id);
            $tujuanPemakaian = !empty($data['tujuan_pemakaian']) ? trim($data['tujuan_pemakaian']) : $header->tujuan_pemakaian;
            $actor = $user?->name ?? auth()->user()?->name ?? 'SYSTEM';
            $catatanVerifikasi = !empty($data['catatan_verifikasi']) ? trim($data['catatan_verifikasi']) : null;

            // 0. Rekam snapshot data asli sebelum diubah untuk jejak audit kesalahan input
            $oldDetailsSnapshot = $header->details->map(function ($d) {
                return [
                    'barang_id'     => (int) $d->barang_id,
                    'barang_nm'     => $d->barang?->barang_nm ?? "Item #{$d->barang_id}",
                    'barang_cd'     => $d->barang?->barang_cd ?? '',
                    'satuan_nm'     => $d->barang?->satuanDasar?->satuan_nm ?? 'Kg',
                    'batch_no'      => (string) $d->batch_no,
                    'grade_cd'      => (string) ($d->grade_cd ?? 'A'),
                    'qty_keluar'    => (float) $d->qty_keluar,
                    'harga_satuan'  => (float) $d->harga_satuan,
                    'total_harga'   => (float) $d->total_harga,
                ];
            })->values()->all();

            // 1. Siapkan data header & deteksi perubahan header
            $gudangTujuanId = array_key_exists('gudang_tujuan_id', $data)
                ? (!empty($data['gudang_tujuan_id']) ? (int) $data['gudang_tujuan_id'] : null)
                : ($header->gudang_tujuan_id ? (int) $header->gudang_tujuan_id : null);
            $lokasiPabrik = $this->resolveLokasiPabrik($gudangTujuanId, $data['lokasi_pabrik'] ?? $header->lokasi_pabrik);

            $rawTargetBarangJadiId = array_key_exists('target_barang_jadi_id', $data)
                ? (!empty($data['target_barang_jadi_id']) ? (int) $data['target_barang_jadi_id'] : null)
                : ($header->target_barang_jadi_id ? (int) $header->target_barang_jadi_id : null);
            $isPackTujuan = \App\Models\MasterData\MstLiniProduksi::isPackagingTujuanName($tujuanPemakaian);
            $targetBarangJadiId = $isPackTujuan ? $rawTargetBarangJadiId : null;

            $rawCatatan = array_key_exists('catatan_txt', $data)
                ? trim((string) ($data['catatan_txt'] ?? ''))
                : trim((string) ($header->catatan_txt ?? ''));
            $overrideReason = trim((string) ($data['fifo_override_reason'] ?? ''));
            if ($overrideReason !== '' && !str_contains($rawCatatan, "[OVERRIDE FIFO: {$overrideReason}]")) {
                $rawCatatan = $rawCatatan !== ''
                    ? "{$rawCatatan} [OVERRIDE FIFO: {$overrideReason}]"
                    : "[OVERRIDE FIFO: {$overrideReason}]";
            }
            $newCatatanTxt = $rawCatatan !== '' ? $rawCatatan : null;
            $oldCatatanTxt = trim((string) ($header->catatan_txt ?? ''));
            $oldCatatanTxt = $oldCatatanTxt !== '' ? $oldCatatanTxt : null;

            $newShiftCd = !empty($data['shift_cd'])
                ? strtoupper(trim((string) $data['shift_cd']))
                : ($header->shift_cd ? strtoupper(trim((string) $header->shift_cd)) : null);
            $oldShiftCd = $header->shift_cd ? strtoupper(trim((string) $header->shift_cd)) : null;

            $newProduksiId = array_key_exists('produksi_id', $data)
                ? (!empty($data['produksi_id']) ? (int) $data['produksi_id'] : null)
                : ($header->produksi_id ? (int) $header->produksi_id : null);
            $oldProduksiId = $header->produksi_id ? (int) $header->produksi_id : null;

            $oldTargetBarangJadiId = $header->target_barang_jadi_id ? (int) $header->target_barang_jadi_id : null;
            $newPakaiNo = !empty($data['pakai_no']) ? trim((string) $data['pakai_no']) : (string) $header->pakai_no;
            $oldPakaiNo = (string) $header->pakai_no;
            $oldTujuanPemakaian = trim((string) $header->tujuan_pemakaian);
            $oldLokasiPabrik = (string) ($header->lokasi_pabrik ?? '');
            $oldCatatanVerifikasi = trim((string) ($header->catatan_verifikasi ?? ''));
            $oldCatatanVerifikasi = $oldCatatanVerifikasi !== '' ? $oldCatatanVerifikasi : null;
            $newCatatanVerifikasi = $catatanVerifikasi ?? $oldCatatanVerifikasi;

            $headerDifferences = [];
            if ($newPakaiNo !== $oldPakaiNo) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Nomor dokumen diubah dari '{$oldPakaiNo}' menjadi '{$newPakaiNo}'.",
                ];
            }
            if ($newPakaiTgl !== $oldPakaiTgl) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Tanggal pemakaian diubah dari '{$oldPakaiTgl}' menjadi '{$newPakaiTgl}'.",
                ];
            }
            if ($newShiftCd !== $oldShiftCd) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Shift diubah dari '" . ($oldShiftCd ?? '-') . "' menjadi '" . ($newShiftCd ?? '-') . "'.",
                ];
            }
            if ($gudangId !== $oldGudangId) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Gudang asal diubah dari ID {$oldGudangId} menjadi ID {$gudangId}.",
                ];
            }
            if ($gudangTujuanId !== $oldGudangTujuanId) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Gudang tujuan diubah dari ID " . ($oldGudangTujuanId ?? '-') . " menjadi ID " . ($gudangTujuanId ?? '-') . ".",
                ];
            }
            if ($lokasiPabrik !== $oldLokasiPabrik) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Lokasi pabrik diubah dari '{$oldLokasiPabrik}' menjadi '{$lokasiPabrik}'.",
                ];
            }
            if ($newProduksiId !== $oldProduksiId) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Referensi produksi diubah dari ID " . ($oldProduksiId ?? '-') . " menjadi ID " . ($newProduksiId ?? '-') . ".",
                ];
            }
            if ($targetBarangJadiId !== $oldTargetBarangJadiId) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Target barang jadi diubah dari ID " . ($oldTargetBarangJadiId ?? '-') . " menjadi ID " . ($targetBarangJadiId ?? '-') . ".",
                ];
            }
            if ($tujuanPemakaian !== $oldTujuanPemakaian) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Tujuan pemakaian diubah dari '{$oldTujuanPemakaian}' menjadi '{$tujuanPemakaian}'.",
                ];
            }
            if ($newCatatanTxt !== $oldCatatanTxt) {
                $headerDifferences[] = [
                    'barang_nm'  => 'Header Dokumen',
                    'tipe'       => 'KOREKSI_HEADER',
                    'keterangan' => "Catatan diubah dari '" . ($oldCatatanTxt ?? '-') . "' menjadi '" . ($newCatatanTxt ?? '-') . "'.",
                ];
            }
            $catatanVerifikasiChanged = $catatanVerifikasi !== null && $catatanVerifikasi !== $oldCatatanVerifikasi;
            $headerChanged = !empty($headerDifferences) || $catatanVerifikasiChanged;

            // 2. Normalisasi payload item baru tanpa mutasi stok terlebih dahulu
            $normalizedNewItems = [];
            foreach ($items as $item) {
                $barangId = (int) $item['barang_id'];
                $batchNo = trim((string) ($item['batch_no'] ?? ''));
                $qtyKeluar = (float) $item['qty_keluar'];

                if ($qtyKeluar <= 0) {
                    continue;
                }
                if (empty($batchNo)) {
                    throw new Exception("Nomor batch wajib dipilih untuk setiap item barang yang dikeluarkan.");
                }

                $barang = MstBarang::with(['jenisBarang', 'satuanDasar'])->find($barangId);

                if (!empty($item['grade_cd'])) {
                    $gradeCd = strtoupper(trim((string) $item['grade_cd']));
                    if (in_array($gradeCd, ['NON_GRADE', 'NON GRADE'], true)) {
                        $gradeCd = 'NON-GRADE';
                    }
                } else {
                    $gradeCd = $barang?->hasGrade() ? 'A' : 'NON-GRADE';
                }

                $stokBatchQuery = DatStokBatch::where('gudang_id', $gudangId)
                    ->where('barang_id', $barangId)
                    ->where('batch_no', $batchNo)
                    ->where('deleted_st', false);

                if (!empty($item['stok_id'])) {
                    $stokBatch = (clone $stokBatchQuery)->where('stok_id', $item['stok_id'])->first();
                } else {
                    $stokBatch = (clone $stokBatchQuery)->where('grade_cd', $gradeCd)->first();
                }

                if (!$stokBatch && empty($item['grade_cd'])) {
                    $stokBatch = $stokBatchQuery->first();
                }

                if (!$stokBatch) {
                    throw new Exception("Batch '{$batchNo}' (Grade {$gradeCd}) tidak ditemukan di gudang yang dipilih.");
                }

                $gradeCd = strtoupper(trim((string) ($stokBatch->grade_cd ?? $gradeCd)));
                if (in_array($gradeCd, ['NON_GRADE', 'NON GRADE'], true)) {
                    $gradeCd = 'NON-GRADE';
                }

                $hargaSatuan = ($stokBatch && (float) $stokBatch->harga_satuan > 0)
                    ? (float) $stokBatch->harga_satuan
                    : (!empty($item['harga_satuan']) && (float) $item['harga_satuan'] > 0
                        ? (float) $item['harga_satuan']
                        : (float) ($barang?->harga_beli_standar ?? 0));

                $totalHarga = $qtyKeluar * $hargaSatuan;
                $keteranganDetail = !empty($item['keterangan_txt']) ? trim((string) $item['keterangan_txt']) : $tujuanPemakaian;

                $normalizedNewItems[] = [
                    'barang_id'      => $barangId,
                    'barang'         => $barang,
                    'barang_nm'      => $barang?->barang_nm ?? "Item #{$barangId}",
                    'barang_cd'      => $barang?->barang_cd ?? '',
                    'satuan_nm'      => $barang?->satuanDasar?->satuan_nm ?? 'Kg',
                    'batch_no'       => $batchNo,
                    'grade_cd'       => $gradeCd,
                    'stok_id'        => !empty($item['stok_id']) ? (int) $item['stok_id'] : (int) $stokBatch->stok_id,
                    'qty_keluar'     => $qtyKeluar,
                    'harga_satuan'   => $hargaSatuan,
                    'total_harga'    => $totalHarga,
                    'keterangan_txt' => $keteranganDetail,
                ];
            }

            if (empty($normalizedNewItems)) {
                throw new Exception("Minimal harus ada 1 item bahan yang dikeluarkan.");
            }

            $makeKey = static fn(int $bId, string $batch, ?string $grade): string =>
                $bId . '|' . strtoupper(trim($batch)) . '|' . strtoupper(trim((string) ($grade ?? 'A')));

            $needFullStockReversal = ($gudangId !== $oldGudangId)
                || ($wasPackTujuan !== $isPackTujuan)
                || ($isPackTujuan && $oldGudangTujuanId !== $gudangTujuanId);

            // 3. Cocokkan baris lama vs baris baru
            $remainingNew = $normalizedNewItems;
            $unchangedDetails = [];
            $unmatchedOld = [];

            if (!$needFullStockReversal) {
                // Tahap A: Pertahankan baris yang benar-benar identik (barang_id, batch_no, grade_cd, qty_keluar, harga_satuan)
                foreach ($header->details as $oldDtl) {
                    $oldKey = $makeKey((int) $oldDtl->barang_id, (string) $oldDtl->batch_no, $oldDtl->grade_cd);
                    $matchedIdx = null;
                    foreach ($remainingNew as $idx => $newItem) {
                        $newKey = $makeKey($newItem['barang_id'], $newItem['batch_no'], $newItem['grade_cd']);
                        if (
                            $newKey === $oldKey
                            && abs($newItem['qty_keluar'] - (float) $oldDtl->qty_keluar) <= 0.0001
                            && abs($newItem['harga_satuan'] - (float) $oldDtl->harga_satuan) <= 0.0001
                        ) {
                            $matchedIdx = $idx;
                            break;
                        }
                    }

                    if ($matchedIdx !== null) {
                        $unchangedDetails[] = $remainingNew[$matchedIdx];
                        unset($remainingNew[$matchedIdx]);
                    } else {
                        $unmatchedOld[] = $oldDtl;
                    }
                }
            } else {
                $unmatchedOld = $header->details->all();
            }

            // Jika tidak ada perubahan pada header maupun seluruh item detail, hentikan tanpa menulis DB / mutasi stok
            if (!$headerChanged && empty($unmatchedOld) && empty($remainingNew)) {
                $result = $header->fresh(['details.barang', 'revisiLogs']);
                $result->setAttribute('no_changes', true);
                return $result;
            }

            // Helper lokal untuk reversal stok & buffer log baris lama
            $reverseOldDetail = function (DatPakaiDtl $oldDtl) use ($oldGudangId, $wasPackTujuan, $oldGudangTujuanId, $header, $actor): void {
                if ((float) $oldDtl->qty_keluar <= 0) {
                    return;
                }

                $this->stokService->addStock(
                    $oldGudangId,
                    $oldDtl->barang_id,
                    $oldDtl->batch_no,
                    (float) $oldDtl->qty_keluar,
                    null,
                    $header->pakai_no,
                    "Koreksi Dokumen Pemakaian (Reversal) - {$header->pakai_no}",
                    (float) $oldDtl->harga_satuan,
                    $oldDtl->grade_cd
                );

                if ($wasPackTujuan) {
                    $brgBufOld = MstBarang::with(['jenisBarang', 'satuanDasar'])->find($oldDtl->barang_id);
                    $jCdOld = strtoupper((string) ($brgBufOld?->jenisBarang?->jenis_barang_cd ?? ''));
                    $bCdOld = strtoupper((string) ($brgBufOld?->barang_cd ?? ''));
                    if ($jCdOld !== 'WIP' && !str_starts_with($bCdOld, 'WIP')) {
                        \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                            (int) $oldDtl->barang_id,
                            'VOID_OUT',
                            (float) $oldDtl->qty_keluar,
                            now()->format('Y-m-d'),
                            $header->pakai_id,
                            null,
                            $brgBufOld?->satuanDasar?->satuan_cd ?? 'PCS',
                            "Koreksi BPPB {$header->pakai_no} (Reversal)",
                            $actor,
                            $oldGudangTujuanId ?: $oldGudangId,
                            $oldDtl->batch_no
                        );
                    }
                }
            };

            // Helper lokal untuk validasi & potong stok baris baru
            $applyNewStock = function (array $newItem, string $dokumenNo) use ($gudangId, $tujuanPemakaian, $isPackTujuan, $gudangTujuanId, $header, $newPakaiTgl, $actor): void {
                $stokBatchQuery = DatStokBatch::where('gudang_id', $gudangId)
                    ->where('barang_id', $newItem['barang_id'])
                    ->where('batch_no', $newItem['batch_no'])
                    ->where('deleted_st', false);

                if (!empty($newItem['stok_id'])) {
                    $stokBatch = (clone $stokBatchQuery)->where('stok_id', $newItem['stok_id'])->lockForUpdate()->first();
                } else {
                    $stokBatch = (clone $stokBatchQuery)->where('grade_cd', $newItem['grade_cd'])->lockForUpdate()->first();
                }

                if (!$stokBatch) {
                    throw new Exception("Batch '{$newItem['batch_no']}' (Grade {$newItem['grade_cd']}) tidak ditemukan di gudang yang dipilih.");
                }

                $this->assertBatchUsable($stokBatch, $newItem['batch_no']);

                $sisaStokFisik = (float) ($stokBatch->sisa_qty ?? 0);
                if ($newItem['qty_keluar'] > $sisaStokFisik) {
                    throw new Exception("Kuantitas pengeluaran '{$newItem['barang_nm']}' pada batch '{$newItem['batch_no']}' (" . number_format($newItem['qty_keluar'], 2, ',', '.') . ") melebihi sisa fisik di gudang (" . number_format($sisaStokFisik, 2, ',', '.') . "). Silakan sesuaikan kuantitas atau pecah pemakaian ke batch berikutnya.");
                }

                $this->stokService->deductStock(
                    $gudangId,
                    $newItem['barang_id'],
                    $newItem['batch_no'],
                    $newItem['qty_keluar'],
                    $dokumenNo,
                    "Pengeluaran ({$tujuanPemakaian}) - " . ($newItem['keterangan_txt'] ?: $tujuanPemakaian),
                    $newItem['grade_cd']
                );

                if ($isPackTujuan) {
                    $barang = $newItem['barang'];
                    $jCdNew = strtoupper((string) ($barang?->jenisBarang?->jenis_barang_cd ?? ''));
                    $bCdNew = strtoupper((string) ($barang?->barang_cd ?? ''));
                    if ($jCdNew !== 'WIP' && !str_starts_with($bCdNew, 'WIP')) {
                        \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                            $newItem['barang_id'],
                            'IN_BPPB',
                            $newItem['qty_keluar'],
                            $newPakaiTgl,
                            $header->pakai_id,
                            null,
                            $barang?->satuanDasar?->satuan_cd ?? 'PCS',
                            "Masuk ruang kemas dari BPPB {$dokumenNo}",
                            $actor,
                            $gudangTujuanId ?: $gudangId,
                            $newItem['batch_no']
                        );
                    }
                }
            };

            // 4. Update Header hanya jika ada perubahan (atau perlu update audit/version)
            $headerUpdateData = [
                'pakai_tgl'             => $newPakaiTgl,
                'shift_cd'              => $newShiftCd,
                'gudang_id'             => $gudangId,
                'gudang_tujuan_id'      => $gudangTujuanId,
                'lokasi_pabrik'         => $lokasiPabrik,
                'produksi_id'           => $newProduksiId,
                'target_barang_jadi_id' => $targetBarangJadiId,
                'tujuan_pemakaian'      => $tujuanPemakaian,
                'catatan_txt'           => $newCatatanTxt,
                'catatan_verifikasi'    => $newCatatanVerifikasi,
                'updated_by'            => $actor,
            ];
            if (!empty($data['pakai_no'])) {
                $headerUpdateData['pakai_no'] = $newPakaiNo;
            }
            if (array_key_exists('version_no', $header->getAttributes())) {
                $headerUpdateData['version_no'] = ((int) ($header->version_no ?? 1)) + 1;
            }
            $header->update($headerUpdateData);

            // 5. Tangani baris yang berubah (same composite key) vs baris yang dihapus/ditambah
            $stillUnmatchedOld = [];
            $modifiedPairs = [];

            foreach ($unmatchedOld as $oldDtl) {
                $oldKey = $makeKey((int) $oldDtl->barang_id, (string) $oldDtl->batch_no, $oldDtl->grade_cd);
                $matchedIdx = null;
                foreach ($remainingNew as $idx => $newItem) {
                    if ($makeKey($newItem['barang_id'], $newItem['batch_no'], $newItem['grade_cd']) === $oldKey) {
                        $matchedIdx = $idx;
                        break;
                    }
                }

                if ($matchedIdx !== null) {
                    $modifiedPairs[] = [$oldDtl, $remainingNew[$matchedIdx]];
                    unset($remainingNew[$matchedIdx]);
                } else {
                    $stillUnmatchedOld[] = $oldDtl;
                }
            }

            // 5a. Update in-place untuk baris dengan composite key sama yang berubah qty/harga/gudang
            foreach ($modifiedPairs as [$oldDtl, $newItem]) {
                $reverseOldDetail($oldDtl);
                $applyNewStock($newItem, $newPakaiNo);
                $oldDtl->update([
                    'qty_keluar'     => $newItem['qty_keluar'],
                    'harga_satuan'   => $newItem['harga_satuan'],
                    'total_harga'    => $newItem['total_harga'],
                    'keterangan_txt' => $newItem['keterangan_txt'],
                    'updated_by'     => $actor,
                ]);
            }

            // 5b. Reversal & hapus baris lama yang benar-benar dihapus / ganti batch/grade
            foreach ($stillUnmatchedOld as $oldDtl) {
                $reverseOldDetail($oldDtl);
                $oldDtl->delete();
            }

            // 5c. Insert & potong stok untuk baris baru yang ditambahkan / ganti batch/grade
            foreach ($remainingNew as $newItem) {
                DatPakaiDtl::create([
                    'pakai_id'       => $header->pakai_id,
                    'barang_id'      => $newItem['barang_id'],
                    'batch_no'       => $newItem['batch_no'],
                    'grade_cd'       => $newItem['grade_cd'],
                    'qty_keluar'     => $newItem['qty_keluar'],
                    'harga_satuan'   => $newItem['harga_satuan'],
                    'total_harga'    => $newItem['total_harga'],
                    'keterangan_txt' => $newItem['keterangan_txt'],
                ]);
                $applyNewStock($newItem, $newPakaiNo);
            }

            // 6. Kumpulkan snapshot baru & deteksi selisih akurat untuk DatPakaiRevisiLog
            $newDetailsSnapshot = array_map(static function (array $item): array {
                return [
                    'barang_id'    => $item['barang_id'],
                    'barang_nm'    => $item['barang_nm'],
                    'barang_cd'    => $item['barang_cd'],
                    'satuan_nm'    => $item['satuan_nm'],
                    'batch_no'     => $item['batch_no'],
                    'grade_cd'     => $item['grade_cd'],
                    'qty_keluar'   => $item['qty_keluar'],
                    'harga_satuan' => $item['harga_satuan'],
                    'total_harga'  => $item['total_harga'],
                ];
            }, $normalizedNewItems);

            $differences = $headerDifferences;
            $kategoriList = !empty($headerDifferences) ? ['KOREKSI_HEADER'] : [];

            $snapshotRemainingNew = $newDetailsSnapshot;
            $snapshotUnmatchedOld = [];

            // Tahap 1: Cocokkan persis berdasarkan composite key (barang_id + batch_no + grade_cd)
            foreach ($oldDetailsSnapshot as $old) {
                $oldKey = $makeKey($old['barang_id'], $old['batch_no'], $old['grade_cd']);
                $matchedIdx = null;
                foreach ($snapshotRemainingNew as $idx => $new) {
                    if ($makeKey($new['barang_id'], $new['batch_no'], $new['grade_cd']) === $oldKey) {
                        $matchedIdx = $idx;
                        break;
                    }
                }

                if ($matchedIdx === null) {
                    $snapshotUnmatchedOld[] = $old;
                    continue;
                }

                $match = $snapshotRemainingNew[$matchedIdx];
                unset($snapshotRemainingNew[$matchedIdx]);

                if (abs($match['qty_keluar'] - $old['qty_keluar']) > 0.0001) {
                    $selisih = $match['qty_keluar'] - $old['qty_keluar'];
                    $tanda = $selisih > 0 ? '+' : '';
                    $differences[] = [
                        'barang_nm'  => $old['barang_nm'],
                        'tipe'       => 'KOREKSI_QTY',
                        'keterangan' => "Kuantitas keluar batch {$old['batch_no']} dikoreksi dari " . number_format($old['qty_keluar'], 2, ',', '.') . " {$old['satuan_nm']} menjadi " . number_format($match['qty_keluar'], 2, ',', '.') . " {$old['satuan_nm']} (Selisih: {$tanda}" . number_format($selisih, 2, ',', '.') . " {$old['satuan_nm']}).",
                    ];
                    $kategoriList[] = 'SALAH_QTY';
                }

                if (abs($match['harga_satuan'] - $old['harga_satuan']) > 0.0001) {
                    $differences[] = [
                        'barang_nm'  => $old['barang_nm'],
                        'tipe'       => 'KOREKSI_HARGA',
                        'keterangan' => "Harga satuan batch {$old['batch_no']} dikoreksi dari Rp " . number_format($old['harga_satuan'], 2, ',', '.') . " menjadi Rp " . number_format($match['harga_satuan'], 2, ',', '.') . ".",
                    ];
                    $kategoriList[] = 'KOREKSI_HARGA';
                }
            }

            // Tahap 2: Pasangkan sisa baris lama & baru yang memiliki barang_id sama (perubahan batch / grade)
            foreach ($snapshotUnmatchedOld as $old) {
                $matchedIdx = null;
                foreach ($snapshotRemainingNew as $idx => $new) {
                    if ((int) $new['barang_id'] === (int) $old['barang_id']) {
                        $matchedIdx = $idx;
                        break;
                    }
                }

                if ($matchedIdx === null) {
                    $differences[] = [
                        'barang_nm'  => $old['barang_nm'],
                        'tipe'       => 'HAPUS_ITEM',
                        'keterangan' => "Barang '{$old['barang_nm']}' (Batch {$old['batch_no']}, {$old['qty_keluar']} {$old['satuan_nm']}) dihapus dari daftar.",
                    ];
                    $kategoriList[] = 'HAPUS_ITEM';
                    continue;
                }

                $match = $snapshotRemainingNew[$matchedIdx];
                unset($snapshotRemainingNew[$matchedIdx]);

                if ($match['batch_no'] !== $old['batch_no']) {
                    $differences[] = [
                        'barang_nm'  => $old['barang_nm'],
                        'tipe'       => 'KOREKSI_BATCH',
                        'keterangan' => "Nomor batch diubah dari '{$old['batch_no']}' menjadi '{$match['batch_no']}'.",
                    ];
                    $kategoriList[] = 'SALAH_BATCH';
                }

                if (abs($match['qty_keluar'] - $old['qty_keluar']) > 0.0001) {
                    $selisih = $match['qty_keluar'] - $old['qty_keluar'];
                    $tanda = $selisih > 0 ? '+' : '';
                    $differences[] = [
                        'barang_nm'  => $old['barang_nm'],
                        'tipe'       => 'KOREKSI_QTY',
                        'keterangan' => "Kuantitas keluar dikoreksi dari " . number_format($old['qty_keluar'], 2, ',', '.') . " {$old['satuan_nm']} menjadi " . number_format($match['qty_keluar'], 2, ',', '.') . " {$old['satuan_nm']} (Selisih: {$tanda}" . number_format($selisih, 2, ',', '.') . " {$old['satuan_nm']}).",
                    ];
                    $kategoriList[] = 'SALAH_QTY';
                }

                if ($match['grade_cd'] !== $old['grade_cd']) {
                    $differences[] = [
                        'barang_nm'  => $old['barang_nm'],
                        'tipe'       => 'KOREKSI_GRADE',
                        'keterangan' => "Grade kualitas diubah dari 'Grade {$old['grade_cd']}' menjadi 'Grade {$match['grade_cd']}'.",
                    ];
                    $kategoriList[] = 'SALAH_GRADE';
                }
            }

            // Sisa baris baru yang benar-benar baru ditambahkan
            foreach ($snapshotRemainingNew as $new) {
                $differences[] = [
                    'barang_nm'  => $new['barang_nm'],
                    'tipe'       => 'TAMBAH_ITEM',
                    'keterangan' => "Barang tambahan baru '{$new['barang_nm']}' (Batch {$new['batch_no']}, " . number_format($new['qty_keluar'], 2, ',', '.') . " {$new['satuan_nm']}) ditambahkan.",
                ];
                $kategoriList[] = 'TAMBAH_ITEM';
            }

            // Jika ada selisih koreksi atau ada catatan verifikasi baru
            if (!empty($differences) || $catatanVerifikasiChanged) {
                $kategoriUnik = array_unique($kategoriList);
                $kategoriFinal = !empty($kategoriUnik) ? implode(' & ', $kategoriUnik) : 'KOREKSI_ADMINISTRASI';

                $revisiCount = \App\Models\Gudang\DatPakaiRevisiLog::where('pakai_id', $header->pakai_id)->count() + 1;

                \App\Models\Gudang\DatPakaiRevisiLog::create([
                    'pakai_id'           => $header->pakai_id,
                    'revisi_no'          => "REV-{$header->pakai_no}-{$revisiCount}",
                    'revisi_tgl'         => now(),
                    'pembuat_nama'       => $header->creator_name,
                    'verifikator_nama'   => $actor,
                    'kategori_kesalahan' => $kategoriFinal,
                    'catatan_koreksi'    => $catatanVerifikasi ?: "Koreksi data fisik pemakaian bahan oleh bagian verifikasi.",
                    'data_sebelum_json'  => $oldDetailsSnapshot,
                    'data_sesudah_json'  => $newDetailsSnapshot,
                    'perubahan_json'     => $differences,
                    'created_by'         => $actor,
                ]);

                $header->update([
                    'is_ada_koreksi' => true,
                ]);
            }

            $result = $header->fresh(['details.barang', 'revisiLogs']);
            $result->setAttribute('no_changes', false);
            return $result;
        });
    }

    /**
     * Verifikasi & Posting Pengeluaran Bahan:
     * 1. Validasi status masih DRAFT
     * 2. Ubah status menjadi POSTED
     * (Catatan: Stok fisik gudang sudah langsung dipotong secara real-time saat pembuatan dokumen DRAFT.
     *  Sesuai alur pabrik, dokumen BPPB murni operasional gudang dan tidak menerbitkan jurnal.
     *  Jurnal biaya bahan baku resmi diterbitkan saat proses finalisasi HPP Produksi / WIP).
     */
    public function postPemakaian(int $pakaiId, ?User $user = null): DatPakaiHdr
    {
        return DB::transaction(function () use ($pakaiId, $user) {
            $header = DatPakaiHdr::with(['details.barang.satuanDasar', 'gudang'])
                ->where('pakai_id', $pakaiId)
                ->where('deleted_st', false)
                ->firstOrFail();

            if ($header->status_st === 'POSTED') {
                throw new Exception("Dokumen pemakaian '{$header->pakai_no}' sudah diposting sebelumnya.");
            }

            $pakaiTgl = $header->pakai_tgl ? $header->pakai_tgl->format('Y-m-d') : date('Y-m-d');
            $this->periodeService->assertPeriodOpen($pakaiTgl, 'posting dokumen pemakaian bahan');

            if ($header->details->isEmpty()) {
                throw new Exception("Dokumen pemakaian '{$header->pakai_no}' tidak memiliki rincian bahan yang dikeluarkan.");
            }

            // Update Status Dokumen menjadi POSTED (Murni dokumen operasional logistik, tanpa jurnal akuntansi)
            $actor = $user?->name ?? auth()->user()?->name ?? 'SYSTEM';
            $header->update([
                'status_st'  => 'POSTED',
                'posted_at'  => now(),
                'posted_by'  => $actor,
                'updated_by' => $actor,
            ]);

            return $header->fresh(['details.barang']);
        });
    }

    /**
     * Hapus dokumen pemakaian (Hanya jika status masih DRAFT)
     */
    public function delete(int $pakaiId, ?User $user = null): bool
    {
        return DB::transaction(function () use ($pakaiId, $user) {
            $header = DatPakaiHdr::with('details')
                ->where('pakai_id', $pakaiId)
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->firstOrFail();

            if ($header->status_st === 'POSTED') {
                throw new Exception("Dokumen pemakaian '{$header->pakai_no}' sudah berstatus POSTED. Dokumen tidak dapat dihapus langsung.");
            }

            $pakaiTgl = $header->pakai_tgl ? $header->pakai_tgl->format('Y-m-d') : date('Y-m-d');
            $this->periodeService->assertPeriodOpen($pakaiTgl, 'pembatalan/penghapusan dokumen pemakaian bahan');

            $actor = $user?->name ?? auth()->user()?->name ?? 'SYSTEM';
            $this->reverseHeaderStock($header, "Pembatalan Dokumen Pemakaian (Reversal) - {$header->pakai_no}", "Pembatalan BPPB {$header->pakai_no}", $actor);

            $header->update([
                'deleted_st' => true,
                'deleted_by' => $actor,
                'deleted_at' => now(),
                'updated_by' => $actor,
            ]);

            return true;
        });
    }

    /**
     * Tolak dokumen pemakaian pada tahap verifikasi keuangan (Hanya jika status masih DRAFT).
     * Mengembalikan stok fisik dan buffer bahan ruang kemas secara penuh.
     */
    public function reject(int $pakaiId, ?User $user = null, ?string $alasan = null): DatPakaiHdr
    {
        return DB::transaction(function () use ($pakaiId, $user, $alasan) {
            $header = DatPakaiHdr::with('details')
                ->where('pakai_id', $pakaiId)
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->firstOrFail();

            if ($header->status_st === 'POSTED') {
                throw new Exception("Dokumen pemakaian '{$header->pakai_no}' yang sudah diposting tidak dapat ditolak.");
            }

            $pakaiTgl = $header->pakai_tgl ? $header->pakai_tgl->format('Y-m-d') : date('Y-m-d');
            $this->periodeService->assertPeriodOpen($pakaiTgl, 'penolakan dokumen pemakaian bahan');

            $actor = $user?->name ?? auth()->user()?->name ?? 'SYSTEM';
            $reason = trim((string) ($alasan ?? 'Ditolak saat verifikasi keuangan'));
            if ($reason === '') {
                $reason = 'Ditolak saat verifikasi keuangan';
            }

            $this->reverseHeaderStock(
                $header,
                "Penolakan Dokumen Pemakaian (Reversal) - {$header->pakai_no}",
                "Penolakan BPPB {$header->pakai_no}",
                $actor
            );

            $catatanBaru = "[DITOLAK - " . now()->format('d/m/Y H:i') . " oleh {$actor}]: {$reason}"
                . (!empty($header->catatan_txt) ? " | Catatan lama: {$header->catatan_txt}" : '');

            $header->update([
                'catatan_verifikasi' => $reason,
                'catatan_txt'        => $catatanBaru,
                'deleted_st'         => true,
                'deleted_by'         => $actor,
                'deleted_at'         => now(),
                'updated_by'         => $actor,
            ]);

            return $header->fresh();
        });
    }

    /**
     * Validasi bahwa batch berstatus RELEASED dan belum melewati tanggal kadaluarsa.
     */
    protected function assertBatchUsable(DatStokBatch $stokBatch, string $batchNo): void
    {
        $statusBatch = strtoupper(trim((string) ($stokBatch->status_batch ?? 'RELEASED')));
        if ($statusBatch !== 'RELEASED') {
            throw new Exception("Batch '{$batchNo}' berstatus {$statusBatch} dan tidak dapat digunakan untuk pemakaian bahan.");
        }

        if ($stokBatch->expired_tgl && Carbon::parse($stokBatch->expired_tgl)->lt(Carbon::today())) {
            $expFmt = Carbon::parse($stokBatch->expired_tgl)->format('d/m/Y');
            throw new Exception("Batch '{$batchNo}' sudah kadaluarsa (Expired: {$expFmt}) dan tidak dapat digunakan.");
        }
    }

    /**
     * Mengembalikan stok fisik gudang dan buffer ruang kemas untuk seluruh detail dokumen BPPB.
     */
    protected function reverseHeaderStock(DatPakaiHdr $header, string $ledgerDesc, string $bufferDesc, string $actor): void
    {
        $wasPackTujuan = $header->isPackagingTujuan();
        foreach ($header->details as $dtl) {
            if ((float) $dtl->qty_keluar > 0) {
                $this->stokService->addStock(
                    $header->gudang_id,
                    $dtl->barang_id,
                    $dtl->batch_no,
                    (float) $dtl->qty_keluar,
                    null,
                    $header->pakai_no,
                    $ledgerDesc,
                    (float) $dtl->harga_satuan,
                    $dtl->grade_cd
                );

                if ($wasPackTujuan) {
                    $brgBuf = MstBarang::with(['jenisBarang', 'satuanDasar'])->find($dtl->barang_id);
                    $jCd = strtoupper((string) ($brgBuf?->jenisBarang?->jenis_barang_cd ?? ''));
                    $bCd = strtoupper((string) ($brgBuf?->barang_cd ?? ''));
                    if ($jCd !== 'WIP' && !str_starts_with($bCd, 'WIP')) {
                        \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                            (int) $dtl->barang_id,
                            'VOID_OUT',
                            (float) $dtl->qty_keluar,
                            now()->format('Y-m-d'),
                            $header->pakai_id,
                            null,
                            $brgBuf?->satuanDasar?->satuan_cd ?? 'PCS',
                            $bufferDesc,
                            $actor,
                            $header->gudang_tujuan_id ?: $header->gudang_id,
                            $dtl->batch_no
                        );
                    }
                }
            }
        }
    }

    /**
     * Tentukan kode lokasi_pabrik (MFI / BMB) secara konsisten dari gudang_tujuan_id.
     */
    protected function resolveLokasiPabrik(?int $gudangTujuanId, ?string $fallbackLokasi = null): string
    {
        if (!empty($fallbackLokasi)) {
            return $this->codeGenerator->resolveDocumentEntityCode($fallbackLokasi);
        }

        if (!empty($gudangTujuanId)) {
            $gdgTujuan = MstGudang::find($gudangTujuanId);
            if ($gdgTujuan) {
                return $this->codeGenerator->resolveDocumentEntityCode($gdgTujuan);
            }
        }

        return 'MFI';
    }

    /**
     * Tentukan apakah tujuan pemakaian BPPB termasuk kategori Pengemasan / FG.
     */
    protected function resolveIsPackagingTujuan(string $tujuanPemakaian, ?int $targetBarangJadiId): bool
    {
        return DatPakaiHdr::isPackagingTujuanValue($tujuanPemakaian, $targetBarangJadiId);
    }
}

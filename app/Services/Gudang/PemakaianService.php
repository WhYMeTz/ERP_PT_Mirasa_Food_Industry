<?php

namespace App\Services\Gudang;

use App\Models\Gudang\DatPakaiDtl;
use App\Models\Gudang\DatPakaiHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PemakaianService
{
    public function __construct(
        protected StokService $stokService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Mengambil daftar header pemakaian / pengeluaran barang.
     */
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        int|array|null $gudangId = null,
        ?string $tujuan = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): LengthAwarePaginator {
        $query = DatPakaiHdr::with(['gudang', 'gudangTujuan', 'targetBarangJadi', 'details.barang.satuanDasar', 'details.barang.jenisBarang'])
            ->where('deleted_st', false);

        if (is_array($gudangId)) {
            $query->whereIn('gudang_id', $gudangId);
        } elseif ($gudangId !== null) {
            $query->where('gudang_id', $gudangId);
        }

        if (!empty($tujuan)) {
            $query->where('tujuan_pemakaian', $tujuan);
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

        return $query->orderBy('pakai_tgl', 'desc')
            ->orderBy('pakai_id', 'desc')
            ->paginate($perPage);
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
        ?string $kategori = null
    ): LengthAwarePaginator {
        $query = DatPakaiDtl::with(['header.gudang', 'header.gudangTujuan', 'barang.jenisBarang', 'barang.satuanDasar'])
            ->whereHas('header', function ($q) use ($gudangId, $tujuan, $startDate, $endDate) {
                $q->where('deleted_st', false);
                if (is_array($gudangId)) {
                    $q->whereIn('gudang_id', $gudangId);
                } elseif ($gudangId !== null) {
                    $q->where('gudang_id', $gudangId);
                }
                if (!empty($tujuan)) {
                    $q->where('tujuan_pemakaian', $tujuan);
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
                         ->orWhere('pakai_no', 'ILIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($kategori)) {
            $query->whereHas('barang', function ($bq) use ($kategori) {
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
            });
        }

        $paginated = $query->orderBy('pakaidtl_id', 'desc')->paginate($perPage);

        // Kumpulkan ID gudang dan barang untuk kalkulasi sisa stok
        $items = $paginated->items();
        if (!empty($items)) {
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

            // 1. Ambil total sisa stok barang di gudang terkait
            $totalStokMap = DatStokBatch::whereIn('gudang_id', array_values($gudangIds))
                ->whereIn('barang_id', array_values($barangIds))
                ->where('deleted_st', false)
                ->selectRaw('gudang_id, barang_id, SUM(sisa_qty) as total_sisa')
                ->groupBy('gudang_id', 'barang_id')
                ->get()
                ->keyBy(fn($r) => $r->gudang_id . '_' . $r->barang_id);

            // 2. Ambil sisa stok per batch spesifik & grade
            $batchStokMap = DatStokBatch::whereIn('gudang_id', array_values($gudangIds))
                ->whereIn('barang_id', array_values($barangIds))
                ->where('deleted_st', false)
                ->get()
                ->keyBy(fn($r) => $r->gudang_id . '_' . $r->barang_id . '_' . $r->batch_no . '_' . ($r->grade_cd ?? 'A'));

            // Assign ke setiap item
            foreach ($items as $item) {
                $gId = $item->header?->gudang_id;
                $bId = $item->barang_id;
                $bt = $item->batch_no;
                $gr = $item->grade_cd ?? 'A';

                $item->sisa_gudang_qty = (float) ($totalStokMap->get($gId . '_' . $bId)?->total_sisa ?? 0);
                $item->sisa_batch_qty = (float) ($batchStokMap->get($gId . '_' . $bId . '_' . $bt . '_' . $gr)?->sisa_qty ?? 0);
            }
        }

        return $paginated;
    }

    /**
     * Mengambil detail satu transaksi pemakaian barang.
     */
    public function getById(int $id): DatPakaiHdr
    {
        $hdr = DatPakaiHdr::with(['gudang', 'gudangTujuan', 'targetBarangJadi', 'details.barang.satuanDasar', 'details.barang.jenisBarang'])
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
        ?string $endDate = null
    ): array {
        $query = DatPakaiDtl::with(['barang.satuanDasar', 'barang.jenisBarang'])
            ->whereHas('header', function ($q) use ($gudangId, $tujuan, $startDate, $endDate) {
                $q->where('deleted_st', false);
                if (is_array($gudangId)) {
                    $q->whereIn('gudang_id', $gudangId);
                } elseif ($gudangId !== null) {
                    $q->where('gudang_id', $gudangId);
                }
                if (!empty($tujuan)) {
                    $q->where('tujuan_pemakaian', $tujuan);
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
            $lokasiPabrik = $this->resolveLokasiPabrik($gudangTujuanId, $data['lokasi_pabrik'] ?? null);

            $pakaiTgl = $data['pakai_tgl'] ?? date('Y-m-d');
            $pakaiNo = !empty($data['pakai_no']) ? trim($data['pakai_no']) : $this->codeGenerator->generatePakaiNo($pakaiTgl, null, $lokasiPabrik);

            // Lapisan Keamanan Ekstra Backend: Cek duplikasi nomor dokumen BPPB
            if (DatPakaiHdr::where('pakai_no', $pakaiNo)->exists()) {
                $newPakaiNo = $this->codeGenerator->generatePakaiNo($pakaiTgl, null, $lokasiPabrik);
                if ($newPakaiNo !== $pakaiNo && !DatPakaiHdr::where('pakai_no', $newPakaiNo)->exists()) {
                    $pakaiNo = $newPakaiNo;
                } else {
                    throw new Exception("Nomor dokumen BPPB '{$pakaiNo}' sudah pernah tersimpan sebelumnya. Permintaan dibatalkan untuk mencegah duplikasi data ganda.");
                }
            }

            $tujuanUpper = strtoupper($tujuanPemakaian);
            $isPackTujuan = str_contains($tujuanUpper, 'PACKAGING') || str_contains($tujuanUpper, 'PENGEMASAN') || str_contains($tujuanUpper, 'PACKING');
            $targetBarangJadiId = ($isPackTujuan && !empty($data['target_barang_jadi_id'])) ? (int) $data['target_barang_jadi_id'] : null;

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
                'catatan_txt'      => $data['catatan_txt'] ?? null,
                'status_st'        => 'DRAFT',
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

                // Cari batch untuk ambil harga satuan jika tidak diisi & validasi grade
                $stokBatchQuery = DatStokBatch::where('gudang_id', $gudangId)
                    ->where('barang_id', $barangId)
                    ->where('batch_no', $batchNo);

                if (!empty($item['stok_id'])) {
                    $stokBatch = (clone $stokBatchQuery)->where('stok_id', $item['stok_id'])->first();
                } else {
                    $stokBatch = (clone $stokBatchQuery)->where('grade_cd', $gradeCd)->first();
                }

                if (!$stokBatch) {
                    $stokBatch = $stokBatchQuery->first();
                }

                if (!$stokBatch) {
                    throw new Exception("Batch '{$batchNo}' tidak ditemukan di gudang yang dipilih.");
                }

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
                            "Masuk ruang kemas dari BPPB {$header->pakai_no}"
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

            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 item bahan yang dikeluarkan.");
            }

            $oldGudangId = (int) $header->gudang_id;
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

            // 1. Update Header
            $gudangTujuanId = array_key_exists('gudang_tujuan_id', $data)
                ? (!empty($data['gudang_tujuan_id']) ? (int) $data['gudang_tujuan_id'] : null)
                : $header->gudang_tujuan_id;
            $lokasiPabrik = $this->resolveLokasiPabrik($gudangTujuanId, $data['lokasi_pabrik'] ?? $header->lokasi_pabrik);

            $tujuanUpper = strtoupper($tujuanPemakaian);
            $isPackTujuan = str_contains($tujuanUpper, 'PACKAGING') || str_contains($tujuanUpper, 'PENGEMASAN') || str_contains($tujuanUpper, 'PACKING');
            $targetBarangJadiId = $isPackTujuan
                ? (array_key_exists('target_barang_jadi_id', $data)
                    ? (!empty($data['target_barang_jadi_id']) ? (int) $data['target_barang_jadi_id'] : null)
                    : $header->target_barang_jadi_id)
                : null;

            $headerUpdateData = [
                'pakai_tgl'             => $data['pakai_tgl'] ?? $header->pakai_tgl,
                'shift_cd'              => !empty($data['shift_cd']) ? strtoupper(trim((string) $data['shift_cd'])) : $header->shift_cd,
                'gudang_id'             => $gudangId,
                'gudang_tujuan_id'      => $gudangTujuanId,
                'lokasi_pabrik'         => $lokasiPabrik,
                'produksi_id'           => !empty($data['produksi_id']) ? (int) $data['produksi_id'] : null,
                'target_barang_jadi_id' => $targetBarangJadiId,
                'tujuan_pemakaian'      => $tujuanPemakaian,
                'catatan_txt'        => $data['catatan_txt'] ?? $header->catatan_txt,
                'catatan_verifikasi' => $catatanVerifikasi ?? $header->catatan_verifikasi,
                'updated_by'         => $actor,
            ];
            if (!empty($data['pakai_no'])) {
                $headerUpdateData['pakai_no'] = trim($data['pakai_no']);
            }
            $header->update($headerUpdateData);

            // 2. Kembalikan stok lama (Reversal) sebelum detail lama diganti
            foreach ($header->details as $oldDtl) {
                if ((float) $oldDtl->qty_keluar > 0) {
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
                                $actor
                            );
                        }
                    }
                }
            }

            DatPakaiDtl::where('pakai_id', $header->pakai_id)->delete();

            // 3. Simpan detail item yang baru & kumpulkan snapshot baru
            $newDetailsSnapshot = [];
            foreach ($items as $item) {
                $barangId = (int) $item['barang_id'];
                $batchNo = trim($item['batch_no'] ?? '');
                $qtyKeluar = (float) $item['qty_keluar'];

                if ($qtyKeluar <= 0) continue;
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

                // Ambil harga satuan dari batch atau master barang dengan filter grade_cd yang akurat
                $stokBatchQuery = DatStokBatch::where('gudang_id', $gudangId)
                    ->where('barang_id', $barangId)
                    ->where('batch_no', $batchNo)
                    ->where('deleted_st', false);

                if (!empty($item['stok_id'])) {
                    $stokBatch = (clone $stokBatchQuery)->where('stok_id', $item['stok_id'])->lockForUpdate()->first();
                } else {
                    $stokBatch = (clone $stokBatchQuery)->where('grade_cd', $gradeCd)->lockForUpdate()->first();
                }

                if (!$stokBatch && empty($item['grade_cd'])) {
                    $stokBatch = $stokBatchQuery->lockForUpdate()->first();
                }

                if (!$stokBatch) {
                    throw new Exception("Batch '{$batchNo}' (Grade {$gradeCd}) tidak ditemukan di gudang yang dipilih.");
                }

                $gradeCd = $stokBatch->grade_cd ?? $gradeCd;

                $sisaStokFisik = (float) ($stokBatch->sisa_qty ?? 0);
                if ($qtyKeluar > $sisaStokFisik) {
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Kuantitas pengeluaran '{$barangNm}' pada batch '{$batchNo}' (" . number_format($qtyKeluar, 2, ',', '.') . ") melebihi sisa fisik di gudang (" . number_format($sisaStokFisik, 2, ',', '.') . "). Silakan sesuaikan kuantitas atau pecah pemakaian ke batch berikutnya.");
                }

                $hargaSatuan = ($stokBatch && (float) $stokBatch->harga_satuan > 0)
                    ? (float) $stokBatch->harga_satuan
                    : (!empty($item['harga_satuan']) && (float) $item['harga_satuan'] > 0
                        ? (float) $item['harga_satuan']
                        : (float) ($barang?->harga_beli_standar ?? 0));

                $totalHarga = $qtyKeluar * $hargaSatuan;
                $keteranganDetail = !empty($item['keterangan_txt']) ? trim($item['keterangan_txt']) : $tujuanPemakaian;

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

                // Potong stok batch fisik yang baru secara real-time
                $this->stokService->deductStock(
                    $gudangId,
                    $barangId,
                    $batchNo,
                    $qtyKeluar,
                    $header->pakai_no,
                    "Pengeluaran ({$tujuanPemakaian}) - " . ($keteranganDetail ?: $tujuanPemakaian),
                    $gradeCd
                );

                // Sinkronisasi Buffer Bahan Ruang Kemas jika tujuan adalah PACKAGING
                if ($isPackTujuan) {
                    $jCdNew = strtoupper((string) ($barang?->jenisBarang?->jenis_barang_cd ?? ''));
                    $bCdNew = strtoupper((string) ($barang?->barang_cd ?? ''));
                    if ($jCdNew !== 'WIP' && !str_starts_with($bCdNew, 'WIP')) {
                        \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                            $barangId,
                            'IN_BPPB',
                            $qtyKeluar,
                            (string) ($header->pakai_tgl ? $header->pakai_tgl->format('Y-m-d') : date('Y-m-d')),
                            $header->pakai_id,
                            null,
                            $barang?->satuanDasar?->satuan_cd ?? 'PCS',
                            "Masuk ruang kemas dari BPPB {$header->pakai_no}",
                            $actor
                        );
                    }
                }

                $newDetailsSnapshot[] = [
                    'barang_id'     => $barangId,
                    'barang_nm'     => $barang?->barang_nm ?? "Item #{$barangId}",
                    'barang_cd'     => $barang?->barang_cd ?? '',
                    'satuan_nm'     => $barang?->satuanDasar?->satuan_nm ?? 'Kg',
                    'batch_no'      => $batchNo,
                    'grade_cd'      => $gradeCd,
                    'qty_keluar'    => $qtyKeluar,
                    'harga_satuan'  => $hargaSatuan,
                    'total_harga'   => $totalHarga,
                ];
            }

            // 4. Deteksi Selisih & Buat Jejak Audit Kesalahan Input jika Ada Perbedaan
            $differences = [];
            $kategoriList = [];

            // Bandingkan item lama vs baru
            foreach ($oldDetailsSnapshot as $old) {
                // Cari item baru yang cocok
                $match = collect($newDetailsSnapshot)->firstWhere('barang_id', $old['barang_id']);
                if (!$match) {
                    $differences[] = [
                        'barang_nm'  => $old['barang_nm'],
                        'tipe'       => 'HAPUS_ITEM',
                        'keterangan' => "Barang '{$old['barang_nm']}' (Batch {$old['batch_no']}, {$old['qty_keluar']} {$old['satuan_nm']}) dihapus dari daftar.",
                    ];
                    $kategoriList[] = 'HAPUS_ITEM';
                    continue;
                }

                // Cek perubahan nomor batch
                if ($match['batch_no'] !== $old['batch_no']) {
                    $differences[] = [
                        'barang_nm'  => $old['barang_nm'],
                        'tipe'       => 'KOREKSI_BATCH',
                        'keterangan' => "Nomor batch diubah dari '{$old['batch_no']}' menjadi '{$match['batch_no']}'.",
                    ];
                    $kategoriList[] = 'SALAH_BATCH';
                }

                // Cek perubahan kuantitas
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

                // Cek perubahan grade
                if ($match['grade_cd'] !== $old['grade_cd']) {
                    $differences[] = [
                        'barang_nm'  => $old['barang_nm'],
                        'tipe'       => 'KOREKSI_GRADE',
                        'keterangan' => "Grade kualitas diubah dari 'Grade {$old['grade_cd']}' menjadi 'Grade {$match['grade_cd']}'.",
                    ];
                    $kategoriList[] = 'SALAH_GRADE';
                }
            }

            // Cek barang yang baru ditambahkan
            foreach ($newDetailsSnapshot as $new) {
                $wasThere = collect($oldDetailsSnapshot)->contains('barang_id', $new['barang_id']);
                if (!$wasThere) {
                    $differences[] = [
                        'barang_nm'  => $new['barang_nm'],
                        'tipe'       => 'TAMBAH_ITEM',
                        'keterangan' => "Barang tambahan baru '{$new['barang_nm']}' (Batch {$new['batch_no']}, " . number_format($new['qty_keluar'], 2, ',', '.') . " {$new['satuan_nm']}) ditambahkan.",
                    ];
                    $kategoriList[] = 'TAMBAH_ITEM';
                }
            }

            // Jika ada selisih koreksi atau ada catatan verifikasi tertulis
            if (!empty($differences) || !empty($catatanVerifikasi)) {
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

            return $header->fresh(['details.barang', 'revisiLogs']);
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
            $header = DatPakaiHdr::with('details')->where('pakai_id', $pakaiId)->firstOrFail();

            if ($header->status_st === 'POSTED') {
                throw new Exception("Dokumen pemakaian '{$header->pakai_no}' sudah berstatus POSTED. Dokumen tidak dapat dihapus langsung.");
            }

            // Kembalikan stok fisik untuk seluruh item yang dibatalkan (Stock Reversal)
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
                        "Pembatalan Dokumen Pemakaian (Reversal) - {$header->pakai_no}",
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
                                "Pembatalan BPPB {$header->pakai_no}"
                            );
                        }
                    }
                }
            }

            $actor = $user?->name ?? auth()->user()?->name ?? 'SYSTEM';
            $header->update([
                'deleted_st' => true,
                'deleted_by' => $actor,
                'deleted_at' => now(),
            ]);

            return true;
        });
    }

    /**
     * Tentukan kode lokasi_pabrik (MFI / BMB) secara konsisten dari gudang_tujuan_id.
     */
    protected function resolveLokasiPabrik(?int $gudangTujuanId, ?string $fallbackLokasi = null): string
    {
        if (!empty($gudangTujuanId)) {
            $gdgTujuan = MstGudang::find($gudangTujuanId);
            if ($gdgTujuan) {
                $cd = strtoupper((string) ($gdgTujuan->gudang_cd ?? ''));
                $nm = strtoupper((string) ($gdgTujuan->gudang_nm ?? ''));
                if (str_contains($cd, 'BMB') || str_contains($nm, 'BAHTERA') || str_contains($cd, 'TIMUR') || str_contains($nm, 'TIMUR')) {
                    return 'BMB';
                }
                return 'MFI';
            }
        }

        $norm = strtoupper(trim((string) $fallbackLokasi));
        if (in_array($norm, ['BMB', 'TIMUR', 'CV-BMB', 'BAHTERA'], true)) {
            return 'BMB';
        }

        return 'MFI';
    }
}

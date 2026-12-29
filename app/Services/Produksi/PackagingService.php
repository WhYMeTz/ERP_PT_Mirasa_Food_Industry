<?php

namespace App\Services\Produksi;

use App\Models\Gudang\DatStokBatch;
use App\Models\Gudang\DatStokLedger;
use App\Models\Akuntansi\DatJurnalHdr;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\Produksi\DatPackagingAdjustmentLog;
use App\Models\Produksi\DatPackagingBufferLog;
use App\Models\Produksi\DatPackagingDtl;
use App\Models\Produksi\DatPackagingHdr;
use App\Models\Produksi\DatProduksiDtl;
use App\Models\Produksi\DatProduksiHdr;
use App\Models\Produksi\MstBomHdr;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\StokService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;
use App\Services\Produksi\TarifKemasanService;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PackagingService
{
    public function __construct(
        protected StokService $stokService,
        protected CodeGeneratorService $codeGenerator,
        protected TarifKemasanService $tarifKemasanService,
        protected JurnalService $jurnalService,
        protected PengaturanJurnalService $pengaturanJurnalService
    ) {}

    /**
     * Resolusi kode entitas dari gudang_id atau kode pabrik (null jika ALL / kosong).
     */
    protected function resolveEntityCodeArg(int|string|null $gudangOrEntity): ?string
    {
        if ($gudangOrEntity === null || $gudangOrEntity === '') {
            return null;
        }
        $raw = strtoupper(trim((string) $gudangOrEntity));
        if ($raw === '' || $raw === 'ALL') {
            return null;
        }
        if (is_int($gudangOrEntity) || ctype_digit(trim((string) $gudangOrEntity))) {
            $gObj = MstGudang::find((int) $gudangOrEntity);
            return $gObj ? MstGudang::resolveEntityFilterCode($gObj) : 'MFI';
        }
        return MstGudang::normalizeFilterCode($raw);
    }

    /**
     * Terapkan filter SQL gudang_id berdasarkan kode entitas pada tabel buffer floor stock.
     */
    protected function applyBufferEntityScope($query, string $table, ?string $entityCode)
    {
        if ($entityCode === null || $entityCode === '' || strtoupper($entityCode) === 'ALL') {
            return $query;
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn($table, 'gudang_id')) {
            return $query;
        }
        $code = MstGudang::normalizeFilterCode($entityCode);
        $gudangIds = MstGudang::getEntityGudangIds($code);

        return $query->where(function ($q) use ($gudangIds, $code) {
            if (!empty($gudangIds)) {
                $q->whereIn('gudang_id', $gudangIds);
            } else {
                $q->whereRaw('1 = 0');
            }
            if ($code === 'MFI') {
                $q->orWhereNull('gudang_id');
            }
        });
    }

    /**
     * Mengambil daftar dokumen pengemasan (Level Header) terpaginasi.
     */
    public function getAllPaginated(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = DatPackagingHdr::with(['barangJadi.satuanDasar', 'gudang', 'details.barang', 'produksi.gudang', 'jurnal'])
            ->where('deleted_st', false);

        if (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            MstGudang::applyPackagingEntityScope($query, (string) $filters['pabrik']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('pack_no', 'ILIKE', "%{$search}%")
                  ->orWhere('batch_no', 'ILIKE', "%{$search}%")
                  ->orWhere('catatan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('barangJadi', function (Builder $bq) use ($search) {
                      $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                  })
                  ->orWhereHas('details.barang', function (Builder $dq) use ($search) {
                      $dq->where('barang_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                  })
                  ->orWhereHas('produksi', function (Builder $pq) use ($search) {
                      $pq->where('produksi_no', 'ILIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($filters['pack_tgl'])) {
            $query->whereDate('pack_tgl', $filters['pack_tgl']);
        }
        if (!empty($filters['tgl_dari'])) {
            $query->whereDate('pack_tgl', '>=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $query->whereDate('pack_tgl', '<=', $filters['tgl_sampai']);
        }

        if (!empty($filters['barang_jadi_id'])) {
            $query->where('barang_jadi_id', $filters['barang_jadi_id']);
        }

        if (!empty($filters['status_cd'])) {
            $query->where('status_cd', $filters['status_cd']);
        }

        return $query->orderByDesc('pack_tgl')->orderByDesc('pack_id')->paginate($perPage);
    }

    /**
     * Mengambil ringkasan metrik statistik Packaging & HPP.
     */
    public function getMetrics(array $filters = []): array
    {
        $base = DatPackagingHdr::where('deleted_st', false);

        if (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            MstGudang::applyPackagingEntityScope($base, (string) $filters['pabrik']);
        }

        if (!empty($filters['pack_tgl'])) {
            $base->whereDate('pack_tgl', $filters['pack_tgl']);
        }
        if (!empty($filters['tgl_dari'])) {
            $base->whereDate('pack_tgl', '>=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $base->whereDate('pack_tgl', '<=', $filters['tgl_sampai']);
        }
        if (!empty($filters['barang_jadi_id'])) {
            $base->where('barang_jadi_id', $filters['barang_jadi_id']);
        }

        $totalDokumen = (clone $base)->count();
        $pendingVerif = (clone $base)->where('status_cd', 'PENDING_VERIF')->count();
        $totalKarton = (float) (clone $base)->where('status_cd', 'POSTED')
            ->selectRaw('COALESCE(SUM(COALESCE(qty_terima_gudang, hasil_karton_qty)), 0) as total_ktn')
            ->value('total_ktn');
        $totalPcs = (float) (clone $base)->where('status_cd', 'POSTED')->sum('hasil_pcs_qty');

        $postedIds = (clone $base)->where('status_cd', 'POSTED')->pluck('pack_id');
        $totalWipKg = (float) DatPackagingDtl::whereIn('pack_id', $postedIds)
            ->where('deleted_st', false)
            ->where('kategori_bahan', 'WIP')
            ->sum('qty_aktual');

        $totalBiaya = (float) (clone $base)->where('status_cd', 'POSTED')->sum('total_biaya_produksi');
        $rataHppKarton = $totalKarton > 0 ? round($totalBiaya / $totalKarton, 2) : 0;

        return [
            'total_dokumen'        => $totalDokumen,
            'pending_verif'        => $pendingVerif,
            'total_karton'         => $totalKarton,
            'total_wip_kg'         => $totalWipKg,
            'total_pcs'            => $totalPcs,
            'total_biaya_produksi' => $totalBiaya,
            'rata_hpp_karton'      => $rataHppKarton,
        ];
    }

    /**
     * Menghitung jumlah dokumen per status untuk pill tabs di halaman Riwayat Pengemasan.
     */
    public function getStatusCounts(array $filters = []): array
    {
        $base = DatPackagingHdr::where('deleted_st', false);

        if (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            MstGudang::applyPackagingEntityScope($base, (string) $filters['pabrik']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $base->where(function (Builder $q) use ($search) {
                $q->where('pack_no', 'ILIKE', "%{$search}%")
                  ->orWhere('batch_no', 'ILIKE', "%{$search}%")
                  ->orWhere('catatan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('barangJadi', fn(Builder $bq) => $bq->where('barang_nm', 'ILIKE', "%{$search}%")->orWhere('barang_cd', 'ILIKE', "%{$search}%"))
                  ->orWhereHas('details.barang', fn(Builder $dq) => $dq->where('barang_nm', 'ILIKE', "%{$search}%")->orWhere('barang_cd', 'ILIKE', "%{$search}%"))
                  ->orWhereHas('produksi', fn(Builder $pq) => $pq->where('produksi_no', 'ILIKE', "%{$search}%"));
            });
        }
        if (!empty($filters['pack_tgl'])) {
            $base->whereDate('pack_tgl', $filters['pack_tgl']);
        }
        if (!empty($filters['tgl_dari'])) {
            $base->whereDate('pack_tgl', '>=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $base->whereDate('pack_tgl', '<=', $filters['tgl_sampai']);
        }

        return [
            'ALL'           => (clone $base)->count(),
            'PENDING_VERIF' => (clone $base)->where('status_cd', 'PENDING_VERIF')->count(),
            'POSTED'        => (clone $base)->where('status_cd', 'POSTED')->count(),
            'VOID'          => (clone $base)->where('status_cd', 'VOID')->count(),
        ];
    }

    /**
     * Pratinjau Cerdas Resep Kemasan (BOM Smart Preview) & Auto-Kalkulasi HPP.
     * Secara otomatis menarik saldo stok fisik gudang & HPP riil keripik curah (FIFO).
     */
    public function getBomPreview(int $barangJadiId, float $targetKartonQty, int $produksiId = 0, ?int $gudangId = null): array
    {
        $barangJadi = MstBarang::with('satuanDasar')->findOrFail($barangJadiId);

        $linkedProduksi = null;
        if ($produksiId > 0) {
            $linkedProduksi = DatProduksiHdr::where('deleted_st', false)->find($produksiId);
        }

        $scopeGudangId = $gudangId && $gudangId > 0 ? $gudangId : ($linkedProduksi?->gudang_id ? (int) $linkedProduksi->gudang_id : null);
        $scopeEntity = $this->resolveEntityCodeArg($scopeGudangId);
        $scopeGudangIds = $scopeEntity ? MstGudang::getEntityGudangIds($scopeEntity) : [];

        // Cari Formula Resep (BOM) terkait produk jadi ini
        $bom = MstBomHdr::with(['details.barangMentah.satuanDasar', 'details.barangMentah.jenisBarang'])
            ->where('barang_jadi_id', $barangJadiId)
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->first();

        if (!$bom || (float) $bom->batch_ukuran_qty <= 0) {
            return [
                'has_bom'              => false,
                'message'              => "Formula resep standar (BOM) belum ditetapkan untuk produk '{$barangJadi->barang_nm}'. Anda dapat memasukkan komponen bahan secara manual.",
                'barang_jadi'          => [
                    'barang_id' => $barangJadi->barang_id,
                    'barang_nm' => $barangJadi->barang_nm,
                    'barang_cd' => $barangJadi->barang_cd,
                ],
                'target_karton'        => $targetKartonQty,
                'items'                => [],
                'estimasi_biaya'       => 0,
                'estimasi_hpp'         => 0,
            ];
        }

        $rasio = $targetKartonQty / (float) $bom->batch_ukuran_qty;
        $items = [];
        $totalWip = 0;
        $totalKemasan = 0;
        $totalBumbu = 0;
        $totalLain = 0;

        foreach ($bom->details as $dtl) {
            $b = $dtl->barangMentah;
            if (!$b) continue;

            $qtyStandar = round((float) $dtl->kebutuhan_qty * $rasio, 4);
            $jenisCd = strtoupper($b->jenisBarang?->jenis_barang_cd ?? '');

            // Klasifikasi kategori bahan
            if ($jenisCd === 'WIP' || str_contains(strtoupper($b->barang_nm), 'CURAH') || str_contains(strtoupper($b->barang_nm), 'BERKO')) {
                $kategori = 'WIP';
            } elseif ($jenisCd === 'PACK' || preg_match('/(PLASTIK|KARTON|DUS|BOX|ROLL|LAKBAN|RAFIA|POUCH)/i', $b->barang_nm)) {
                $kategori = 'KEMASAN';
            } elseif (in_array($jenisCd, ['BP', 'BUMBU', 'SUPP'])) {
                $kategori = 'BUMBU';
            } else {
                $kategori = 'LAIN';
            }

            $stokTotal = (float) DatStokBatch::where('barang_id', $b->barang_id)
                ->where('deleted_st', false)
                ->when(!empty($scopeGudangIds), fn ($q) => $q->whereIn('gudang_id', $scopeGudangIds))
                ->sum('sisa_qty');

            // Ambil batch stok aktif gudang secara FIFO (sisa_qty > 0)
            $activeBatch = DatStokBatch::where('barang_id', $b->barang_id)
                ->where('deleted_st', false)
                ->when(!empty($scopeGudangIds), fn ($q) => $q->whereIn('gudang_id', $scopeGudangIds))
                ->where('sisa_qty', '>', 0)
                ->orderBy('created_at', 'asc')
                ->first();

            $hargaSatuan = 0;
            $batchNo = $activeBatch?->batch_no ?? null;

            if ($kategori === 'WIP' && $linkedProduksi) {
                // Prioritas Tertinggi untuk WIP: Sinkronisasi langsung dengan HPP Satuan varian barang di SPK Produksi Terkait
                $variantHpp = 0;
                if ($linkedProduksi->details) {
                    $matchedOutput = $linkedProduksi->details->first(function ($o) use ($b) {
                        return (int) $o->barang_id === (int) $b->barang_id;
                    });
                    if ($matchedOutput && (float) $matchedOutput->hpp_satuan > 0) {
                        $variantHpp = (float) $matchedOutput->hpp_satuan;
                    }
                }
                if ($variantHpp <= 0 && (float) $linkedProduksi->hpp_per_kg > 0) {
                    $variantHpp = (float) $linkedProduksi->hpp_per_kg;
                }
                if ($variantHpp <= 0 && $activeBatch && (float) $activeBatch->harga_satuan > 0) {
                    $variantHpp = (float) $activeBatch->harga_satuan;
                }

                $hargaSatuan = $variantHpp;
                $batchNo = $linkedProduksi->batch_wip_no 
                    ?: ($linkedProduksi->produksi_tgl ? $linkedProduksi->produksi_tgl->format('d m Y') : $batchNo);
            } elseif ($kategori === 'KEMASAN' || $kategori === 'BUMBU') {
                $nm = strtoupper($b->barang_nm ?? '');
                $satuan = strtoupper($b->satuanDasar?->satuan_cd ?? '');

                // Prioritas 1: Jika ditarik dari batch aktual stok gudang (BPPB)
                if ($activeBatch && (float) $activeBatch->harga_satuan > 0) {
                    $hargaSatuan = (float) $activeBatch->harga_satuan;
                // Prioritas 2: Single Source of Truth dari Master Katalog Barang (mst_barang)
                } elseif ((float) $b->harga_beli_standar > 0) {
                    $hargaSatuan = (float) $b->harga_beli_standar;
                } else {
                    $hargaSatuan = 0.0;
                }

                // POIN 28: Rule Amortisasi HPP Karton Khusus IFM (Dibagi 5) & Karton Bekas/Manual (Rp 0)
                if ($b->isKartonBekas() || $b->isKartonRusak() || str_contains($nm, 'MANUAL')) {
                    // Karton puteran / bekas / reject beban Rp 0 (karena beban lunas saat karton baru)
                    $hargaSatuan = 0.0;
                }
            } elseif ($activeBatch && (float) $activeBatch->harga_satuan > 0) {
                $hargaSatuan = (float) $activeBatch->harga_satuan;
            } else {
                // Fallback: cek HPP produksi terakhir (untuk WIP) atau master harga beli standar
                if ($kategori === 'WIP') {
                    $lastProd = DatProduksiDtl::where('barang_id', $b->barang_id)
                        ->whereHas('produksi', function ($q) use ($scopeEntity) {
                            $q->whereIn('status_cd', ['POSTED', 'PARTIAL_VERIF'])->where('deleted_st', false);
                            if ($scopeEntity) {
                                MstGudang::applyProduksiEntityScope($q, $scopeEntity);
                            }
                        })
                        ->latest('output_id')
                        ->first();
                    $hargaSatuan = $lastProd && (float) $lastProd->hpp_satuan > 0 
                        ? (float) $lastProd->hpp_satuan 
                        : (float) $b->harga_beli_standar;
                    if (!$batchNo) {
                        $batchNo = $lastProd?->batch_no ?? null;
                    }
                } else {
                    $hargaSatuan = (float) $b->harga_beli_standar;
                }
            }

            $subtotal = round($qtyStandar * $hargaSatuan, 2);

            if ($kategori === 'WIP') {
                $totalWip += $subtotal;
            } elseif ($kategori === 'KEMASAN') {
                $totalKemasan += $subtotal;
            } elseif ($kategori === 'BUMBU') {
                $totalBumbu += $subtotal;
            } else {
                $totalLain += $subtotal;
            }

            $items[] = [
                'barang_id'        => $b->barang_id,
                'barang_cd'        => $b->barang_cd,
                'barang_nm'        => $b->barang_nm,
                'satuan_cd'        => $b->satuanDasar?->satuan_cd ?? 'PCS',
                'kategori_bahan'   => $kategori,
                'is_wip'           => ($kategori === 'WIP'),
                'qty_standar'      => $qtyStandar,
                'qty_aktual'       => $qtyStandar,
                'harga_satuan'     => $hargaSatuan,
                'subtotal_nilai'   => $subtotal,
                'stok_tersedia'    => $stokTotal,
                'batch_no'         => $batchNo,
                'cukup_stok'       => $stokTotal >= $qtyStandar,
            ];
        }

        $totalEstimasiBiaya = $totalWip + $totalKemasan + $totalBumbu + $totalLain;
        $estimasiHppKarton = $targetKartonQty > 0 ? round($totalEstimasiBiaya / $targetKartonQty, 2) : 0;

        return [
            'has_bom'              => true,
            'bom_id'               => $bom->bom_id,
            'bom_no'               => $bom->bom_no,
            'bom_nm'               => $bom->bom_nm,
            'batch_ukuran_qty'     => (float) $bom->batch_ukuran_qty,
            'barang_jadi'          => [
                'barang_id' => $barangJadi->barang_id,
                'barang_nm' => $barangJadi->barang_nm,
                'barang_cd' => $barangJadi->barang_cd,
            ],
            'target_karton'        => $targetKartonQty,
            'items'                => $items,
            'total_biaya_wip'      => $totalWip,
            'total_biaya_kemasan'  => $totalKemasan,
            'total_biaya_bumbu'    => $totalBumbu,
            'total_biaya_lain'     => $totalLain,
            'total_estimasi_biaya' => $totalEstimasiBiaya,
            'estimasi_hpp_karton'  => $estimasiHppKarton,
        ];
    }

    /**
     * Dapatkan saldo buffer sisa eceran (Pack) yang tersedia di ruang kemas untuk suatu produk jadi.
     */
    public function getAvailablePackBuffer(int $barangJadiId, int|string|null $gudangOrEntity = null): array
    {
        $entityCode = $this->resolveEntityCodeArg($gudangOrEntity);
        $hasGudangCol = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_buffer_log', 'gudang_id');

        if ($entityCode !== null && $hasGudangCol) {
            $logQ = DatPackagingBufferLog::where('barang_jadi_id', $barangJadiId)
                ->where('deleted_st', false);
            $this->applyBufferEntityScope($logQ, 'dat_packaging_buffer_log', $entityCode);
            $lastLog = $logQ->orderBy('buffer_id', 'desc')->first();

            $saldo = $lastLog ? (float) $lastLog->saldo_akhir_pack : 0.0;

            if (!$lastLog) {
                $inQ = DatPackagingHdr::where('barang_jadi_id', $barangJadiId)
                    ->where('status_cd', 'POSTED')
                    ->where('deleted_st', false);
                MstGudang::applyPackagingEntityScope($inQ, $entityCode);
                $totalIn = (float) $inQ->sum('hasil_pack_qty');

                $outQ = DatPackagingHdr::where('barang_jadi_id', $barangJadiId)
                    ->where('status_cd', 'POSTED')
                    ->where('deleted_st', false);
                MstGudang::applyPackagingEntityScope($outQ, $entityCode);
                $totalOut = (float) $outQ->sum('tarik_pack_lalu_qty');

                $saldo = max(0.0, $totalIn - $totalOut);
            }

            $lastPkgQ = DatPackagingHdr::where('barang_jadi_id', $barangJadiId)
                ->where('status_cd', 'POSTED')
                ->where('deleted_st', false)
                ->where('hasil_pack_qty', '>', 0);
            MstGudang::applyPackagingEntityScope($lastPkgQ, $entityCode);
            $lastPkg = $lastPkgQ->orderBy('pack_id', 'desc')->first();

            return [
                'barang_jadi_id' => $barangJadiId,
                'entity_cd'      => $entityCode,
                'saldo_pack'     => round($saldo, 2),
                'last_pack_no'   => $lastPkg?->pack_no,
                'last_pack_tgl'  => $lastPkg?->pack_tgl ? (is_string($lastPkg->pack_tgl) ? date('d/m/Y', strtotime($lastPkg->pack_tgl)) : $lastPkg->pack_tgl->format('d/m/Y')) : null,
                'last_shift'     => $lastPkg?->shift ?? 'A',
                'last_sisa_qty'  => (float) ($lastPkg?->hasil_pack_qty ?? 0),
            ];
        }

        if ($hasGudangCol) {
            $rows = DatPackagingBufferLog::with('gudang')
                ->where('barang_jadi_id', $barangJadiId)
                ->where('deleted_st', false)
                ->orderBy('buffer_id', 'desc')
                ->get(['buffer_id', 'gudang_id', 'saldo_akhir_pack']);

            $seen = [];
            $saldo = 0.0;
            foreach ($rows as $row) {
                $ent = $row->gudang ? MstGudang::resolveEntityFilterCode($row->gudang) : 'MFI';
                if (!isset($seen[$ent])) {
                    $seen[$ent] = true;
                    $saldo += (float) $row->saldo_akhir_pack;
                }
            }
            $lastLog = $rows->first();
        } else {
            $lastLog = DatPackagingBufferLog::where('barang_jadi_id', $barangJadiId)
                ->where('deleted_st', false)
                ->orderBy('buffer_id', 'desc')
                ->first();
            $saldo = $lastLog ? (float) $lastLog->saldo_akhir_pack : 0.0;
        }

        if (!$lastLog) {
            $totalIn = (float) DatPackagingHdr::where('barang_jadi_id', $barangJadiId)
                ->where('status_cd', 'POSTED')
                ->where('deleted_st', false)
                ->sum('hasil_pack_qty');
            $totalOut = (float) DatPackagingHdr::where('barang_jadi_id', $barangJadiId)
                ->where('status_cd', 'POSTED')
                ->where('deleted_st', false)
                ->sum('tarik_pack_lalu_qty');
            $saldo = max(0, $totalIn - $totalOut);
        }

        $lastPkg = DatPackagingHdr::where('barang_jadi_id', $barangJadiId)
            ->where('status_cd', 'POSTED')
            ->where('deleted_st', false)
            ->where('hasil_pack_qty', '>', 0)
            ->orderBy('pack_id', 'desc')
            ->first();

        return [
            'barang_jadi_id' => $barangJadiId,
            'entity_cd'      => $entityCode,
            'saldo_pack'     => round($saldo, 2),
            'last_pack_no'   => $lastPkg?->pack_no,
            'last_pack_tgl'  => $lastPkg?->pack_tgl ? (is_string($lastPkg->pack_tgl) ? date('d/m/Y', strtotime($lastPkg->pack_tgl)) : $lastPkg->pack_tgl->format('d/m/Y')) : null,
            'last_shift'     => $lastPkg?->shift ?? 'A',
            'last_sisa_qty'  => (float) ($lastPkg?->hasil_pack_qty ?? 0),
        ];
    }

    /**
     * Menyimpan dan memposting transaksi Pengemasan Barang Jadi (Packaging & HPP).
     * Wajib DB::transaction() sesuai standar AGENTS.md.
     */
    public function storePackaging(array $data, ?string $userName = null): DatPackagingHdr
    {
        return DB::transaction(function () use ($data, $userName) {
            $packTgl = $data['pack_tgl'] ?? now()->format('Y-m-d');
            $barangJadiId = (int) $data['barang_jadi_id'];
            $bomId = !empty($data['bom_id']) ? (int) $data['bom_id'] : null;
            $gudangId = (int) ($data['gudang_id'] ?? 0);

            // Validasi Gudang Barang Jadi (FG) — fallback ke entitas SPK produksi jika kosong
            $initialProdId = !empty($data['produksi_id']) ? (int) $data['produksi_id'] : null;
            if ($gudangId <= 0 && $initialProdId) {
                $initProd = DatProduksiHdr::with('gudang')->find($initialProdId);
                if ($initProd) {
                    $prodEntity = MstGudang::resolveRecordFilterCode($initProd->lokasi_pabrik, $initProd->gudang);
                    $gudangId = (int) (MstGudang::resolveEntityPrimaryGudangId($prodEntity) ?? 0);
                }
            }
            if ($gudangId <= 0) {
                $fgGudang = MstGudang::where('tipe_gudang_cd', 'FG')->active()->first()
                    ?: MstGudang::active()->orderBy('gudang_id')->first();
                $gudangId = (int) ($fgGudang?->gudang_id ?? 0);
            }

            $targetKarton = (float) ($data['target_karton_qty'] ?? 0);
            $hasilKarton = (float) ($data['hasil_karton_qty'] ?? $targetKarton);
            $isiPerKarton = (float) ($data['isi_per_karton_pcs'] ?? 0);
            if ($isiPerKarton <= 0) {
                $brgJadi = MstBarang::find($barangJadiId);
                $isiPerKarton = ($brgJadi && (float) $brgJadi->konversi_qty > 1)
                    ? (float) $brgJadi->konversi_qty
                    : 0.0;
            }

            $tarikPackLalu = max(0, (float) ($data['tarik_pack_lalu_qty'] ?? 0));
            $hasilPack = max(0, (float) ($data['hasil_pack_qty'] ?? 0));

            // Validasi: Tarik sisa pack tidak boleh melebihi saldo buffer yang tersedia di lokasi ini
            if ($tarikPackLalu > 0) {
                $bufferStatus = $this->getAvailablePackBuffer($barangJadiId, $gudangId);
                if ($tarikPackLalu > $bufferStatus['saldo_pack']) {
                    throw new Exception("Jumlah sisa pack yang ditarik ({$tarikPackLalu} Pack) melebihi saldo buffer yang tersedia di ruang kemas ({$bufferStatus['saldo_pack']} Pack).");
                }
            }

            // Total bungkus/pcs aktual yang diproduksi dari konsumsi bahan shift ini:
            // (Hasil kardus x Isi) + Sisa pack baru - Sisa pack lama yang digabung
            $hasilPcs = $isiPerKarton > 0
                ? (($hasilKarton * $isiPerKarton) + $hasilPack - $tarikPackLalu)
                : 0.0;
            if ($hasilPcs <= 0) {
                $hasilPcs = ($hasilKarton * $isiPerKarton);
            }

            // Generate Nomor Dokumen Standar: {seq:3}/PCK/{ENT}/{month}/{year}
            $rawPackNo = !empty($data['pack_no']) ? trim($data['pack_no']) : null;
            $packNo = ($rawPackNo && $this->codeGenerator->matchesDocumentEntity($rawPackNo, 'PCK', $gudangId) && !DatPackagingHdr::where('pack_no', $rawPackNo)->exists())
                ? $rawPackNo
                : $this->codeGenerator->generatePackagingNo($packTgl, null, $gudangId);

            // Generate Nomor Batch FG standar PT Mirasa (Format tanggal kemas: 'd m Y', contoh: 12 12 2026)
            $produksiRef = !empty($data['produksi_id'])
                ? \App\Models\Produksi\DatProduksiHdr::find((int) $data['produksi_id'])
                : null;
            $baseProdDate = $produksiRef?->produksi_tgl
                ? Carbon::parse($produksiRef->produksi_tgl)
                : Carbon::parse($packTgl);

            $batchNo = !empty($data['batch_no'])
                ? trim($data['batch_no'])
                : Carbon::parse($packTgl)->format('d m Y');

            // Default kadaluarsa dihitung dari tanggal produksi WIP asal (+6 bulan), fallback ke tanggal kemas jika tanpa SPK
            $expiredTgl = !empty($data['expired_tgl'])
                ? Carbon::parse($data['expired_tgl'])->toDateString()
                : ($produksiRef?->exp_date
                    ? Carbon::parse($produksiRef->exp_date)->toDateString()
                    : $baseProdDate->copy()->addMonths(6)->toDateString());
            $upahTk = (float) ($data['total_biaya_tenaga_kerja'] ?? 0);
            $jmlPersonil = (int) ($data['jumlah_personil'] ?? 0);

            // Jika upah atau personil belum terisi, otomatis tarik dari presensi riil Langsung Packing di Modul Karyawan
            if ($upahTk <= 0 || $jmlPersonil <= 0) {
                try {
                    $laborData = app(\App\Services\Produksi\ProduksiService::class)->getLaborDataFromKaryawan($packTgl, 'Langsung Packing');
                    if (!empty($laborData['is_synced'])) {
                        if ($upahTk <= 0 && (float)($laborData['tk_total_nilai'] ?? 0) > 0) {
                            $upahTk = (float) $laborData['tk_total_nilai'];
                        }
                        if ($jmlPersonil <= 0 && (int)($laborData['tk_jumlah_org'] ?? 0) > 0) {
                            $jmlPersonil = (int) $laborData['tk_jumlah_org'];
                        }
                    }
                } catch (\Throwable $e) {
                    // Graceful fallback
                }
            }
            if ($jmlPersonil <= 0) {
                $jmlPersonil = 5;
            }

            $biayaLain = (float) ($data['total_biaya_lain'] ?? 0);

            $rawItems = $data['items'] ?? [];
            if (empty($rawItems)) {
                throw new Exception("Minimal harus ada satu komponen bahan/WIP yang dikonsumsi untuk proses pengemasan.");
            }

            $totalWip = 0;
            $totalKemasan = 0;
            $totalBumbu = 0;
            $processedDetails = [];

            // 1. Hitung Detail Bahan & Validasi Stok
            foreach ($rawItems as $item) {
                $barangId = (int) $item['barang_id'];
                $kategori = strtoupper(trim($item['kategori_bahan'] ?? 'KEMASAN'));
                $qtyAktual = (float) ($item['qty_aktual'] ?? 0);
                $qtyRusak = max(0.0, (float) ($item['qty_rusak'] ?? 0));
                $qtyStandar = (float) ($item['qty_standar'] ?? max(0.0, $qtyAktual - $qtyRusak));
                $hargaSatuan = (float) ($item['harga_satuan'] ?? 0);

                // POIN 28: Penegakan Aturan Finansial HPP Karton Khusus IFM (Dibagi 5) & Karton Bekas/Manual (Rp 0)
                $barangObj = MstBarang::find($barangId);
                $bNm = strtoupper($barangObj?->barang_nm ?? '');

                if ($barangObj && ($barangObj->isKartonBekas() || $barangObj->isKartonRusak() || str_contains($bNm, 'MANUAL'))) {
                    $hargaSatuan = 0.0; // Karton bekas/puteran tidak masuk hitungan HPP (Rp 0)
                }

                $subtotal = round($qtyAktual * $hargaSatuan, 2);
                $batchAsal = !empty($item['batch_no']) ? trim($item['batch_no']) : null;
                $satuanCd = $item['satuan_cd'] ?? 'PCS';

                if ($qtyAktual <= 0) {
                    continue; // Skip jika 0
                }

                if ($kategori === 'WIP') {
                    $totalWip += $subtotal;
                } elseif ($kategori === 'KEMASAN') {
                    $totalKemasan += $subtotal;
                } elseif ($kategori === 'BUMBU') {
                    $totalBumbu += $subtotal;
                } else {
                    $biayaLain += $subtotal;
                }

                $processedDetails[] = [
                    'kategori_bahan' => $kategori,
                    'barang_id'      => $barangId,
                    'batch_no'       => $batchAsal,
                    'qty_standar'    => $qtyStandar,
                    'qty_aktual'     => $qtyAktual,
                    'qty_rusak'      => $qtyRusak,
                    'satuan_cd'      => $satuanCd,
                    'harga_satuan'   => $hargaSatuan,
                    'subtotal_nilai' => $subtotal,
                    'catatan_txt'    => $item['catatan_txt'] ?? null,
                ];
            }

            $totalBiayaProduksi = $totalWip + $totalKemasan + $totalBumbu + $upahTk + $biayaLain;
            $hppPerKarton = $hasilKarton > 0 ? round($totalBiayaProduksi / $hasilKarton, 4) : 0;
            $hppPerPcs = $hasilPcs > 0 ? round($totalBiayaProduksi / $hasilPcs, 4) : 0;

            $prodId = !empty($data['produksi_id']) ? (int) $data['produksi_id'] : null;
            if (!$prodId) {
                foreach ($processedDetails as $pd) {
                    if ($pd['kategori_bahan'] === 'WIP') {
                        $linkedDtl = DatProduksiDtl::where('barang_id', $pd['barang_id'])
                            ->when(!empty($pd['batch_no']), fn($q) => $q->where('batch_no', $pd['batch_no']))
                            ->latest('output_id')
                            ->first();
                        if ($linkedDtl && $linkedDtl->produksi_id) {
                            $prodId = $linkedDtl->produksi_id;
                            break;
                        }
                    }
                }
            }

            $pakaiId = !empty($data['pakai_id']) ? (int) $data['pakai_id'] : null;

            // Perhitungan Timbangan Lakban Atas & Bawah (Presisi Gramatur & Rupiah)
            $lakbanAtasGr = (float) ($data['lakban_atas_gr'] ?? 0);
            $lakbanBawahGr = (float) ($data['lakban_bawah_gr'] ?? 0);
            $lakbanJumlahGr = (float) ($data['lakban_jumlah_gr'] ?? 0);
            $lakbanNilai = (float) ($data['lakban_nilai'] ?? 0);

            $lakbanDetailSub = 0;
            $lakbanDetailQty = 0;
            foreach ($processedDetails as $pd) {
                $brg = MstBarang::find($pd['barang_id']);
                $bNm = strtoupper($brg?->barang_nm ?? '');
                if (str_contains($bNm, 'LAKBAN') || $pd['kategori_bahan'] === 'LAKBAN') {
                    $lakbanDetailSub += (float) $pd['subtotal_nilai'];
                    $lakbanDetailQty += (float) $pd['qty_aktual'];
                }
            }

            if ($lakbanNilai <= 0) {
                $lakbanNilai = $lakbanDetailSub;
            }
            if ($lakbanJumlahGr <= 0) {
                if ($lakbanAtasGr > 0 || $lakbanBawahGr > 0) {
                    $lakbanJumlahGr = $lakbanAtasGr + $lakbanBawahGr;
                } else {
                    $lakbanJumlahGr = ($lakbanDetailQty > 50 ? $lakbanDetailQty : $lakbanDetailQty * 100);
                    $lakbanAtasGr = round($lakbanJumlahGr / 2, 1);
                    $lakbanBawahGr = round($lakbanJumlahGr / 2, 1);
                }
            }

            // 2. Buat Header Dokumen Pengemasan
            $header = DatPackagingHdr::create([
                'pack_no'                  => $packNo,
                'pack_tgl'                 => $packTgl,
                'shift'                    => $data['shift'] ?? 'A',
                'operator_nama'            => $data['operator_nama'] ?? null,
                'karyawan_id'              => !empty($data['karyawan_id']) ? (int) $data['karyawan_id'] : null,
                'jumlah_personil'          => $jmlPersonil,
                'jumlah_mesin'             => (int) ($data['jumlah_mesin'] ?? 2),
                'gudang_id'                => $gudangId,
                'gudang_asal_id'           => !empty($data['gudang_asal_id']) ? (int) $data['gudang_asal_id'] : null,
                'barang_jadi_id'           => $barangJadiId,
                'bom_id'                   => $bomId,
                'produksi_id'              => $prodId,
                'pakai_id'                 => $pakaiId,
                'target_karton_qty'        => $targetKarton,
                'hasil_karton_qty'         => $hasilKarton,
                'hasil_pack_qty'           => $hasilPack,
                'tarik_pack_lalu_qty'      => $tarikPackLalu,
                'satuan_hasil'             => $data['satuan_hasil'] ?? 'KARTON',
                'isi_per_karton_pcs'       => $isiPerKarton,
                'gramatur_gr'              => (float) ($data['gramatur_gr'] ?? 0),
                'hasil_pcs_qty'            => $hasilPcs,
                'batch_no'                 => $batchNo,
                'expired_tgl'              => $expiredTgl,
                'total_biaya_wip'          => $totalWip,
                'total_biaya_kemasan'      => $totalKemasan + $totalBumbu,
                'lakban_atas_gr'           => $lakbanAtasGr,
                'lakban_bawah_gr'          => $lakbanBawahGr,
                'lakban_jumlah_gr'         => $lakbanJumlahGr,
                'lakban_nilai'             => $lakbanNilai,
                'total_biaya_tenaga_kerja' => $upahTk,
                'total_biaya_lain'         => $biayaLain,
                'total_biaya_produksi'     => $totalBiayaProduksi,
                'hpp_per_karton'           => $hppPerKarton,
                'hpp_per_pcs'              => $hppPerPcs,
                'is_hpp_final'             => false,
                'hpp_finalized_at'         => null,
                'hpp_finalized_by'         => null,
                'catatan_txt'              => $data['catatan_txt'] ?? null,
                'status_cd'                => 'PENDING_VERIF',
                'verif_status'             => 'PENDING',
                'selisih_karton'           => 0,
                'created_by'               => $userName ?? auth()->user()?->name ?? 'System',
                'updated_by'               => $userName ?? auth()->user()?->name ?? 'System',
            ]);

            // 2b. Catat Mutasi Buffer Sisa Eceran Pack (Ruang Kemas per Entitas/Lokasi)
            $bufferStatus = $this->getAvailablePackBuffer($barangJadiId, $gudangId);
            $runningSaldo = $bufferStatus['saldo_pack'];
            $hasPackBufGudang = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_buffer_log', 'gudang_id');

            // (A) Jika ada penarikan sisa pack lalu untuk digabung ke kemas ini (OUT dari Buffer)
            if ($tarikPackLalu > 0) {
                $runningSaldo = max(0, $runningSaldo - $tarikPackLalu);
                $originParts = [];
                if (!empty($bufferStatus['last_pack_no'])) {
                    $originParts[] = $bufferStatus['last_pack_no'];
                }
                if (!empty($bufferStatus['last_pack_tgl'])) {
                    $originParts[] = $bufferStatus['last_pack_tgl'];
                }
                if (!empty($bufferStatus['last_shift'])) {
                    $originParts[] = 'Shift ' . $bufferStatus['last_shift'];
                }
                $originSuffix = !empty($originParts) ? (' | Asal: ' . implode(', ', $originParts)) : '';

                $bufOutPayload = [
                    'barang_jadi_id'   => $barangJadiId,
                    'pack_id'          => $header->pack_id,
                    'transaksi_tgl'    => $packTgl,
                    'tipe_transaksi'   => 'OUT',
                    'qty_pack'         => $tarikPackLalu,
                    'saldo_akhir_pack' => $runningSaldo,
                    'keterangan_txt'   => "Digabungkan ke Pengemasan {$packNo} (Hasil Utama: {$hasilKarton} Karton){$originSuffix}",
                    'created_by'       => $userName ?? auth()->user()?->name ?? 'System',
                    'updated_by'       => $userName ?? auth()->user()?->name ?? 'System',
                ];
                if ($hasPackBufGudang) {
                    $bufOutPayload['gudang_id'] = $gudangId;
                }
                DatPackagingBufferLog::create($bufOutPayload);
            }

            // (B) Jika ada sisa pack baru di akhir pengemasan shift ini (IN ke Buffer)
            if ($hasilPack > 0) {
                $runningSaldo = $runningSaldo + $hasilPack;
                $bufInPayload = [
                    'barang_jadi_id'   => $barangJadiId,
                    'pack_id'          => $header->pack_id,
                    'transaksi_tgl'    => $packTgl,
                    'tipe_transaksi'   => 'IN',
                    'qty_pack'         => $hasilPack,
                    'saldo_akhir_pack' => $runningSaldo,
                    'keterangan_txt'   => "Sisa Eceran Pengemasan {$packNo} (Shift " . ($data['shift'] ?? 'A') . ")",
                    'created_by'       => $userName ?? auth()->user()?->name ?? 'System',
                    'updated_by'       => $userName ?? auth()->user()?->name ?? 'System',
                ];
                if ($hasPackBufGudang) {
                    $bufInPayload['gudang_id'] = $gudangId;
                }
                DatPackagingBufferLog::create($bufInPayload);
            }

            // 3. Simpan Detail Konsumsi & Eksekusi Pemotongan Stok Bahan Fisik (Outbound)
            // Jika sudah tertaut ke BPPB Lini Packaging dari Gudang (pakai_id), bahan yang sudah dikeluarkan
            // lewat BPPB maupun Floor Stock (Plastik Roll, Lakban, Bumbu) tidak dipotong ganda di sini.
            $linkedPakaiBarangIds = [];
            if (!empty($pakaiId)) {
                $linkedPakaiBarangIds = \App\Models\Gudang\DatPakaiDtl::where('pakai_id', $pakaiId)
                    ->where('deleted_st', false)
                    ->pluck('barang_id')
                    ->map(fn($v) => (int) $v)
                    ->unique()
                    ->all();
            }

            $packEntityCode = $this->resolveEntityCodeArg($gudangId) ?? 'MFI';
            $packEntityGudangIds = MstGudang::getEntityGudangIds($packEntityCode);
            $gudangAsalIdReq = !empty($data['gudang_asal_id']) ? (int) $data['gudang_asal_id'] : $gudangId;
            $asalEntityCode = $this->resolveEntityCodeArg($gudangAsalIdReq) ?? $packEntityCode;
            $asalEntityGudangIds = MstGudang::getEntityGudangIds($asalEntityCode);
            $linkedProdGudangId = $prodId ? DatProduksiHdr::where('produksi_id', $prodId)->value('gudang_id') : null;
            $wipEntityGudangIds = $linkedProdGudangId
                ? MstGudang::getEntityGudangIds($this->resolveEntityCodeArg((int) $linkedProdGudangId) ?? $packEntityCode)
                : $packEntityGudangIds;

            foreach ($processedDetails as &$dtlData) {
                // Tentukan gudang sumber bahan yang dipotong (terisolasi per entitas/perusahaan)
                $isWipItem = strtoupper((string) ($dtlData['kategori_bahan'] ?? '')) === 'WIP';
                $targetEntityGudangIds = $isWipItem ? $wipEntityGudangIds : $asalEntityGudangIds;
                $preferredGudangId = $isWipItem ? ((int) ($linkedProdGudangId ?: $gudangId)) : $gudangAsalIdReq;

                // Cari batch stok fisik di gudang entitas terkait
                $stokBatch = DatStokBatch::where('barang_id', $dtlData['barang_id'])
                    ->where('deleted_st', false)
                    ->when(!empty($targetEntityGudangIds), fn ($q) => $q->whereIn('gudang_id', $targetEntityGudangIds))
                    ->when(!empty($dtlData['batch_no']), fn($q) => $q->where('batch_no', $dtlData['batch_no']))
                    ->where('sisa_qty', '>', 0)
                    ->orderByRaw('CASE WHEN gudang_id = ? THEN 0 ELSE 1 END', [$preferredGudangId])
                    ->orderBy('created_at', 'asc')
                    ->first();

                // Fallback jika tidak ditemukan batch_no persis tapi ada batch stok lain di entitas yang sama (FIFO)
                if (!$stokBatch) {
                    $stokBatch = DatStokBatch::where('barang_id', $dtlData['barang_id'])
                        ->where('deleted_st', false)
                        ->when(!empty($targetEntityGudangIds), fn ($q) => $q->whereIn('gudang_id', $targetEntityGudangIds))
                        ->where('sisa_qty', '>', 0)
                        ->orderByRaw('CASE WHEN gudang_id = ? THEN 0 ELSE 1 END', [$preferredGudangId])
                        ->orderBy('created_at', 'asc')
                        ->first();
                }

                $gudangSumberId = $stokBatch ? $stokBatch->gudang_id : $preferredGudangId;
                $batchTarget = !empty($dtlData['batch_no']) 
                    ? $dtlData['batch_no'] 
                    : ($stokBatch ? $stokBatch->batch_no : 'BATCH-DEF');
                
                $dtlData['batch_no'] = $batchTarget;

                DatPackagingDtl::create([
                    'pack_id'        => $header->pack_id,
                    'kategori_bahan' => $dtlData['kategori_bahan'],
                    'barang_id'      => $dtlData['barang_id'],
                    'batch_no'       => $dtlData['batch_no'],
                    'qty_standar'    => $dtlData['qty_standar'],
                    'qty_aktual'     => $dtlData['qty_aktual'],
                    'qty_rusak'      => $dtlData['qty_rusak'] ?? 0,
                    'satuan_cd'      => $dtlData['satuan_cd'],
                    'harga_satuan'   => $dtlData['harga_satuan'],
                    'subtotal_nilai' => $dtlData['subtotal_nilai'],
                    'catatan_txt'    => $dtlData['catatan_txt'],
                    'created_by'     => $userName ?? auth()->user()?->name ?? 'System',
                    'updated_by'     => $userName ?? auth()->user()?->name ?? 'System',
                ]);

                // Potong stok bahan terpakai (lewati jika sudah ditanggung BPPB Gudang / Floor Stock)
                $isNonWip = strtoupper((string) ($dtlData['kategori_bahan'] ?? '')) !== 'WIP';
                $skipStockDeduct = !empty($pakaiId) && (
                    in_array((int) $dtlData['barang_id'], $linkedPakaiBarangIds, true)
                    || $isNonWip
                );

                if ($skipStockDeduct) {
                    if ($isNonWip && (float) $dtlData['qty_aktual'] > 0) {
                        // Pastikan BPPB lama (yang dibuat sebelum tabel buffer ada) tercatat IN_BPPB per batch dulu agar sisa tidak 0
                        if (!empty($pakaiId) && \Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')) {
                            $hasInLog = \App\Models\Produksi\DatPackagingMaterialBufferLog::where('pakai_id', $pakaiId)
                                ->where('barang_id', (int) $dtlData['barang_id'])
                                ->where('tipe_transaksi', 'IN_BPPB')
                                ->exists();
                            if (!$hasInLog) {
                                $bppbRows = \App\Models\Gudang\DatPakaiDtl::where('pakai_id', $pakaiId)
                                    ->where('barang_id', (int) $dtlData['barang_id'])
                                    ->where('deleted_st', false)
                                    ->orderBy('pakaidtl_id', 'asc')
                                    ->get(['batch_no', 'qty_keluar']);
                                foreach ($bppbRows as $bRow) {
                                    $bQty = (float) ($bRow->qty_keluar ?? 0);
                                    if ($bQty > 0) {
                                        \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                                            (int) $dtlData['barang_id'],
                                            'IN_BPPB',
                                            $bQty,
                                            (string) $packTgl,
                                            $pakaiId,
                                            null,
                                            $dtlData['satuan_cd'] ?? null,
                                            "Sinkronisasi awal masuk ruang kemas dari BPPB #{$pakaiId}",
                                            $userName,
                                            $gudangId,
                                            $bRow->batch_no
                                        );
                                    }
                                }
                            }
                        }

                        \App\Models\Produksi\DatPackagingMaterialBufferLog::recordOutFifo(
                            (int) $dtlData['barang_id'],
                            (float) $dtlData['qty_aktual'],
                            (string) $packTgl,
                            $pakaiId,
                            $header->pack_id,
                            $dtlData['satuan_cd'] ?? null,
                            "Pemakaian {$packNo} ({$header->barangJadi?->barang_nm})",
                            $userName,
                            $gudangId,
                            $dtlData['batch_no'] ?? null
                        );
                    }
                    continue;
                }

                $ket = "Konsumsi Pengemasan ({$packNo}): {$dtlData['qty_aktual']} {$dtlData['satuan_cd']} untuk {$hasilKarton} Karton {$header->barangJadi?->barang_nm}";
                
                try {
                    // Jika batch target mencukupi secara penuh, potong langsung
                    if ($stokBatch && (float)$stokBatch->sisa_qty >= (float)$dtlData['qty_aktual']) {
                        $this->stokService->deductStock(
                            gudangId: $gudangSumberId,
                            barangId: $dtlData['barang_id'],
                            batchNo: $batchTarget,
                            qty: $dtlData['qty_aktual'],
                            dokumenNo: $packNo,
                            keterangan: $ket
                        );
                    } else {
                        // Jika stok batch kurang atau butuh pemotongan multi-batch FIFO (tetap dalam entitas yang sama):
                        $sisaDibutuhkan = (float) $dtlData['qty_aktual'];
                        $availableBatches = DatStokBatch::where('barang_id', $dtlData['barang_id'])
                            ->where('deleted_st', false)
                            ->when(!empty($targetEntityGudangIds), fn ($q) => $q->whereIn('gudang_id', $targetEntityGudangIds))
                            ->where('sisa_qty', '>', 0)
                            ->orderByRaw('CASE WHEN gudang_id = ? THEN 0 ELSE 1 END', [$preferredGudangId])
                            ->orderBy('created_at', 'asc')
                            ->get();

                        foreach ($availableBatches as $b) {
                            if ($sisaDibutuhkan <= 0) break;
                            $qtyPotong = min($sisaDibutuhkan, (float)$b->sisa_qty);
                            if ($qtyPotong > 0) {
                                $this->stokService->deductStock(
                                    gudangId: $b->gudang_id,
                                    barangId: $dtlData['barang_id'],
                                    batchNo: $b->batch_no,
                                    qty: $qtyPotong,
                                    dokumenNo: $packNo,
                                    keterangan: $ket
                                );
                                $sisaDibutuhkan -= $qtyPotong;
                            }
                        }

                        // Jika saldo stok sistem masih kurang dari konsumsi riil lapangan, kurangi batch yang ada di entitas yang sama
                        if ($sisaDibutuhkan > 0) {
                            $targetMinus = $stokBatch ?: DatStokBatch::where('barang_id', $dtlData['barang_id'])
                                ->when(!empty($targetEntityGudangIds), fn ($q) => $q->whereIn('gudang_id', $targetEntityGudangIds))
                                ->latest('stok_id')
                                ->first();
                            if ($targetMinus) {
                                $targetMinus->sisa_qty = max(0, (float)$targetMinus->sisa_qty - $sisaDibutuhkan);
                                $targetMinus->save();

                                $totalSaldoAkhir = (float) DatStokBatch::where('gudang_id', $targetMinus->gudang_id)
                                    ->where('barang_id', $dtlData['barang_id'])
                                    ->sum('sisa_qty');

                                DatStokLedger::create([
                                    'gudang_id'         => $targetMinus->gudang_id,
                                    'barang_id'         => $dtlData['barang_id'],
                                    'batch_no'          => $targetMinus->batch_no,
                                    'grade_cd'          => $targetMinus->grade_cd ?? 'A',
                                    'transaksi_tgl'     => now(),
                                    'dokumen_no'        => $packNo,
                                    'tipe_transaksi_cd' => 'OUT',
                                    'qty'               => $sisaDibutuhkan,
                                    'saldoakhir_qty'    => $totalSaldoAkhir,
                                    'keterangan_txt'    => $ket . " (Konsumsi melebihi saldo batch)",
                                ]);
                            }
                        }
                    }
                } catch (Exception $e) {
                    Log::warning("Gagal eksekusi potong stok bahan [{$dtlData['barang_id']}]: " . $e->getMessage());
                }
            }

            // 4. Fallback Auto-Issuance BPPB hanya jika belum ditautkan ke BPPB resmi dari Gudang
            if (empty($pakaiId)) {
                try {
                    $gudangAsalId = !empty($data['gudang_asal_id']) ? (int) $data['gudang_asal_id'] : $gudangId;
                    $gudangObj = MstGudang::find($gudangAsalId);
                    $pakaiNo = $this->codeGenerator->generatePakaiNo($packTgl, null, $gudangObj ?? $gudangAsalId);
                    $targetBarang = MstBarang::find($barangJadiId);
                    $targetBarangNm = $targetBarang?->barang_nm ?? 'BARANG JADI';

                    $pakaiHdr = \App\Models\Gudang\DatPakaiHdr::create([
                        'pakai_no'         => $pakaiNo,
                        'pakai_tgl'        => $packTgl,
                        'shift_cd'         => strtoupper((string) ($data['shift'] ?? 'A')),
                        'gudang_id'        => $gudangAsalId,
                        'produksi_id'      => $prodId,
                        'tujuan_pemakaian' => 'PENGEMASAN ' . strtoupper($targetBarangNm),
                        'catatan_txt'      => "Otomatis terbentuk dari Pengemasan No. {$packNo} ({$hasilKarton} Karton)",
                        'created_by'       => $userName ?? auth()->user()?->name ?? 'System',
                        'updated_by'       => $userName ?? auth()->user()?->name ?? 'System',
                    ]);

                    foreach ($processedDetails as $dtlData) {
                        \App\Models\Gudang\DatPakaiDtl::create([
                            'pakai_id'       => $pakaiHdr->pakai_id,
                            'barang_id'      => $dtlData['barang_id'],
                            'batch_no'       => $dtlData['batch_no'] ?: 'BATCH-DEF',
                            'grade_cd'       => 'A',
                            'qty_keluar'     => $dtlData['qty_aktual'],
                            'harga_satuan'   => $dtlData['harga_satuan'],
                            'total_harga'    => $dtlData['subtotal_nilai'],
                            'keterangan_txt' => "Konsumsi Pengemasan {$packNo}: {$hasilKarton} Karton {$targetBarangNm}",
                            'created_by'     => $userName ?? auth()->user()?->name ?? 'System',
                            'updated_by'     => $userName ?? auth()->user()?->name ?? 'System',
                        ]);
                    }

                    $header->update(['pakai_id' => $pakaiHdr->pakai_id]);
                } catch (Exception $e) {
                    // Log atau lanjutkan jika tabel gudang memiliki kendala non-fatal
                }
            }

            // 5. Stok Barang Jadi (FG) TIDAK langsung masuk di sini.
            // Stok FG baru masuk ke Gudang FG setelah diverifikasi fisik oleh Admin Gudang (verifikasiPackaging).
            return $header;
        });
    }

    /**
     * Verifikasi penerimaan fisik Barang Jadi (FG) oleh Gudang FG.
     * Mendukung aksi VERIFIED (dengan koreksi qty terima & pencatatan selisih), REVISI (cek ulang), dan PENDING (batal cek ulang).
     */
    public function verifikasiPackaging(int $packId, array $payload, string $verifierName): DatPackagingHdr
    {
        return DB::transaction(function () use ($packId, $payload, $verifierName) {
            $header = DatPackagingHdr::with(['barangJadi', 'gudang'])
                ->where('pack_id', $packId)
                ->where('deleted_st', false)
                ->firstOrFail();

            if ($header->status_cd === 'VOID') {
                throw new Exception("Dokumen pengemasan {$header->pack_no} sudah dibatalkan (VOID).");
            }

            if (strtoupper((string) ($header->verif_status ?? '')) === 'VERIFIED' && $header->status_cd === 'POSTED') {
                throw new Exception("Dokumen pengemasan {$header->pack_no} sudah diverifikasi oleh gudang sebelumnya.");
            }

            $aksi = strtoupper((string) ($payload['aksi'] ?? 'VERIFIED'));
            $catatan = isset($payload['catatan']) ? trim((string) $payload['catatan']) : null;

            if ($aksi === 'PENDING') {
                $header->verif_status = 'PENDING';
                $header->status_cd = 'PENDING_VERIF';
                $header->verif_by = null;
                $header->verif_at = null;
                $header->verif_catatan = null;
                $header->updated_by = $verifierName;
                $header->save();
            } else {
                $qtySetor = (float) $header->hasil_karton_qty;
                $qtyTerima = array_key_exists('qty_terima', $payload) && $payload['qty_terima'] !== '' && $payload['qty_terima'] !== null
                    ? (float) $payload['qty_terima']
                    : $qtySetor;

                if ($qtyTerima < 0) {
                    throw new Exception('Qty terima gudang tidak boleh bernilai negatif.');
                }

                $selisih = round($qtyTerima - $qtySetor, 4);

                // Validasi & tetapkan Gudang Simpan Tujuan (wajib gudang aktif dari Master Gudang)
                $requestedGudangId = !empty($payload['gudang_id']) ? (int) $payload['gudang_id'] : (int) $header->gudang_id;
                $targetGudang = \App\Models\MasterData\MstGudang::where('gudang_id', $requestedGudangId)
                    ->where('active_st', true)
                    ->where('deleted_st', false)
                    ->first();

                if (!$targetGudang) {
                    throw new Exception('Pilih gudang penyimpanan tujuan yang aktif terlebih dahulu sebelum memverifikasi penerimaan.');
                }

                // Nomor Batch FG mengikuti tanggal kemas; Tanggal Kadaluarsa dihitung dari tanggal produksi WIP asal
                $header->loadMissing('produksi');
                $packDateBase = $header->pack_tgl ? Carbon::parse($header->pack_tgl) : now();
                $prodDateBase = $header->produksi?->produksi_tgl
                    ? Carbon::parse($header->produksi->produksi_tgl)
                    : $packDateBase;
                $inputBatchNo = isset($payload['batch_no']) ? trim((string) $payload['batch_no']) : '';
                $finalBatchNo = $inputBatchNo !== ''
                    ? $inputBatchNo
                    : (!empty($header->batch_no) ? trim((string) $header->batch_no) : $packDateBase->format('d m Y'));

                $inputExpTgl = isset($payload['expired_tgl']) ? trim((string) $payload['expired_tgl']) : '';
                $finalExpiredTgl = $inputExpTgl !== ''
                    ? Carbon::parse($inputExpTgl)->toDateString()
                    : ($header->expired_tgl
                        ? Carbon::parse($header->expired_tgl)->toDateString()
                        : ($header->produksi?->exp_date
                            ? Carbon::parse($header->produksi->exp_date)->toDateString()
                            : $prodDateBase->copy()->addMonths(6)->toDateString()));

                $header->gudang_id = (int) $targetGudang->gudang_id;
                $header->batch_no = $finalBatchNo;
                $header->expired_tgl = $finalExpiredTgl;
                $header->verif_status = 'VERIFIED';
                $header->status_cd = 'POSTED';
                $header->qty_terima_gudang = $qtyTerima;
                $header->selisih_karton = $selisih;
                $header->verif_by = $verifierName;
                $header->verif_at = now();
                $header->verif_catatan = $catatan;
                $header->updated_by = $verifierName;
                $header->save();

                if ($qtyTerima > 0) {
                    $ketIn = "Verifikasi Gudang ({$targetGudang->gudang_nm}) - {$header->pack_no} - HPP Rp " . number_format((float) $header->hpp_per_karton, 0, ',', '.') . "/Karton";
                    $this->stokService->addStock(
                        gudangId: (int) $targetGudang->gudang_id,
                        barangId: (int) $header->barang_jadi_id,
                        batchNo: (string) $header->batch_no,
                        qty: $qtyTerima,
                        expiredTgl: $finalExpiredTgl,
                        dokumenNo: (string) $header->pack_no,
                        keterangan: $ketIn,
                        hargaSatuan: (float) $header->hpp_per_karton
                    );
                }

                // Sinkronkan status BPPB Lini Packaging terkait agar otomatis berubah menjadi POSTED (Selesai Packaging)
                if (!empty($header->pakai_id)) {
                    $pakaiHdr = \App\Models\Gudang\DatPakaiHdr::where('pakai_id', $header->pakai_id)
                        ->where('deleted_st', false)
                        ->first();

                    if ($pakaiHdr && strtoupper((string) ($pakaiHdr->status_st ?? 'DRAFT')) === 'DRAFT') {
                        $pakaiHdr->status_st = 'POSTED';
                        $pakaiHdr->posted_at = now();
                        $pakaiHdr->posted_by = $verifierName;
                        $pakaiHdr->updated_by = $verifierName;
                        $pakaiHdr->save();
                    }
                }
            }

            return $header->fresh(['barangJadi.satuanDasar', 'gudang', 'pemakaian']);
        });
    }

    /**
     * Memfinalkan dan Menghitung Nilai Riil HPP Pengemasan (Packaging Final Costing).
     * Guard Mutlak: Menolak kalkulasi jika Dokumen Produksi Asal belum memiliki HPP (belum difinalkan).
     */
    public function finalizeHppPackaging(int $packId, ?string $userName = null): DatPackagingHdr
    {
        return DB::transaction(function () use ($packId, $userName) {
            $header = DatPackagingHdr::with(['details.barang.satuanDasar', 'barangJadi', 'produksi'])->findOrFail($packId);

            if ($header->status_cd === 'VOID') {
                throw new Exception("Dokumen {$header->pack_no} dalam status dibatalkan (VOID) dan tidak dapat difinalkan.");
            }

            // Validasi Prerequisite Guard: Pastikan HPP Produksi Asal sudah dihitung jika bertaut tiket produksi
            if ($header->produksi_id) {
                $prod = $header->produksi;
                if (!$prod || (float) ($prod->hpp_per_kg ?? 0) <= 0) {
                    $prodNo = $prod ? $prod->produksi_no : ('PRD-ID-' . $header->produksi_id);
                    throw new Exception("HPP Produksi Asal [{$prodNo}] belum dihitung/difinalkan. Harap selesaikan kalkulasi HPP Produksi terlebih dahulu sebelum menghitung HPP Packing.");
                }

                // Tarik Nilai HPP WIP Riil dari SPK Produksi (Spesifik per varian barang WIP)
                $newTotalWip = 0;

                foreach ($header->details as $dtl) {
                    if (strtoupper($dtl->kategori_bahan) === 'WIP') {
                        $variantHpp = 0;
                        if ($prod->details) {
                            $matchedOutput = $prod->details->first(function ($o) use ($dtl) {
                                return (int) $o->barang_id === (int) $dtl->barang_id 
                                    && (!$dtl->batch_no || $o->batch_no === $dtl->batch_no);
                            }) ?? $prod->details->first(function ($o) use ($dtl) {
                                return (int) $o->barang_id === (int) $dtl->barang_id;
                            });

                            if ($matchedOutput && (float) $matchedOutput->hpp_satuan > 0) {
                                $variantHpp = (float) $matchedOutput->hpp_satuan;
                            }
                        }

                        if ($variantHpp <= 0 && (float) $dtl->harga_satuan > 0) {
                            $variantHpp = (float) $dtl->harga_satuan;
                        }

                        if ($variantHpp <= 0 && (float) $prod->hpp_per_kg > 0) {
                            $variantHpp = (float) $prod->hpp_per_kg;
                        }

                        if ($variantHpp <= 0) {
                            throw new Exception("HPP Olahan Dapur (WIP) pada SPK {$prod->produksi_no} belum difinalisasi. Harap hitung HPP Produksi terlebih dahulu sebelum memfinalkan HPP Pengemasan.");
                        }

                        $dtl->harga_satuan = $variantHpp;
                        $dtl->subtotal_nilai = round((float) $dtl->qty_aktual * $variantHpp, 2);
                        $dtl->updated_by = $userName ?? auth()->user()?->name ?? 'System';
                        $dtl->save();
                        $newTotalWip += (float) $dtl->subtotal_nilai;
                    }
                }
                $header->total_biaya_wip = $newTotalWip;
            }

            // Hitung Ulang Total Biaya & HPP Akhir Barang Jadi (FG)
            $totalBiaya = round(
                (float) $header->total_biaya_wip +
                (float) $header->total_biaya_kemasan +
                (float) $header->total_biaya_tenaga_kerja +
                (float) $header->total_biaya_lain,
                2
            );

            $hasilKarton = (float) $header->hasil_karton_qty;
            $hasilPcs = (float) $header->hasil_pcs_qty;

            $hppKarton = $hasilKarton > 0 ? round($totalBiaya / $hasilKarton, 4) : 0;
            $hppPcs = $hasilPcs > 0 ? round($totalBiaya / $hasilPcs, 4) : 0;

            $header->total_biaya_produksi = $totalBiaya;
            $header->hpp_per_karton = $hppKarton;
            $header->hpp_per_pcs = $hppPcs;
            $header->is_hpp_final = true;
            $header->hpp_finalized_at = now();
            $header->hpp_finalized_by = $userName ?? auth()->user()?->name ?? 'System';
            $header->updated_by = $userName ?? auth()->user()?->name ?? 'System';
            $header->save();

            // Selaraskan Nilai Modal Persediaan Barang Jadi (FG) di Gudang (terisolasi per gudang/entitas)
            if (!empty($header->batch_no) && $header->barang_jadi_id > 0) {
                DatStokBatch::where('barang_id', $header->barang_jadi_id)
                    ->where('batch_no', $header->batch_no)
                    ->when($header->gudang_id, fn ($q) => $q->where('gudang_id', $header->gudang_id))
                    ->where('deleted_st', false)
                    ->update([
                        'harga_satuan' => $hppKarton,
                        'updated_by'   => $userName ?? auth()->user()?->name ?? 'System',
                    ]);
            }

            // Terbitkan Jurnal Umum Otomatis untuk Biaya Pengemasan & HPP Barang Jadi (FG)
            $this->syncJournalHppFg($header, $userName);

            return $header;
        });
    }

    /**
     * Membatalkan (Void) Dokumen Pengemasan & Mengembalikan Mutasi Stok.
     */
    public function voidPackaging(int $packId, string $reason, ?string $userName = null): DatPackagingHdr
    {
        return DB::transaction(function () use ($packId, $reason, $userName) {
            $header = DatPackagingHdr::with(['details.barang', 'barangJadi'])->findOrFail($packId);

            if ($header->status_cd === 'VOID') {
                throw new Exception("Dokumen {$header->pack_no} sudah dalam status dibatalkan (VOID).");
            }

            if ($header->isHppFinal()) {
                throw new Exception("Dokumen {$header->pack_no} tidak dapat dibatalkan (VOID) karena Harga Pokok Produksi (HPP) telah difinalisasi oleh Finance.");
            }

            // Batalkan Jurnal Umum jika dokumen HPP FG sudah pernah diterbitkan
            if ($header->jurnal_id) {
                $this->jurnalService->batalkanJurnal($header->pack_no, Auth::user());
                $header->jurnal_id = null;
            }

            // 1. Tarik kembali stok Barang Jadi (FG) hanya jika sudah pernah diverifikasi masuk stok gudang
            if ($header->isVerified()) {
                $qtyFgVoid = $header->qty_terima_gudang !== null
                    ? (float) $header->qty_terima_gudang
                    : (float) $header->hasil_karton_qty;
                if ($qtyFgVoid > 0) {
                    $ketVoidFg = "Pembatalan Pengemasan ({$header->pack_no}): {$reason}";
                    try {
                        $this->stokService->deductStock(
                            gudangId: $header->gudang_id,
                            barangId: $header->barang_jadi_id,
                            batchNo: $header->batch_no,
                            qty: $qtyFgVoid,
                            dokumenNo: $header->pack_no,
                            keterangan: $ketVoidFg
                        );
                    } catch (Exception $e) {
                        throw new Exception("Gagal membatalkan dokumen: Stok barang jadi telah terpakai atau tidak mencukupi untuk ditarik kembali ({$e->getMessage()}).");
                    }
                }
            }

            // 2. Kembalikan stok bahan & WIP yang sebelumnya dipotong langsung (lewati jika ditanggung BPPB resmi Gudang)
            $pakaiHdr = $header->pakai_id ? \App\Models\Gudang\DatPakaiHdr::find($header->pakai_id) : null;
            $isAutoCreatedPakai = $pakaiHdr && str_starts_with((string) ($pakaiHdr->catatan_txt ?? ''), 'Otomatis terbentuk dari Pengemasan');
            $linkedPakaiBarangIds = (!$isAutoCreatedPakai && $pakaiHdr)
                ? \App\Models\Gudang\DatPakaiDtl::where('pakai_id', $pakaiHdr->pakai_id)->where('deleted_st', false)->pluck('barang_id')->map(fn($v) => (int) $v)->unique()->all()
                : [];

            foreach ($header->details as $dtl) {
                $isNonWip = strtoupper((string) ($dtl->kategori_bahan ?? '')) !== 'WIP';
                $wasSkipped = (!$isAutoCreatedPakai && $pakaiHdr) && (
                    in_array((int) $dtl->barang_id, $linkedPakaiBarangIds, true)
                    || $isNonWip
                );
                if ($wasSkipped) {
                    if ($isNonWip && (float) $dtl->qty_aktual > 0) {
                        $outLogs = \Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')
                            ? \App\Models\Produksi\DatPackagingMaterialBufferLog::where('pack_id', $header->pack_id)
                                ->where('barang_id', (int) $dtl->barang_id)
                                ->where('tipe_transaksi', 'OUT_PACK')
                                ->orderBy('buffer_log_id', 'asc')
                                ->get()
                            : collect();

                        if ($outLogs->isNotEmpty()) {
                            foreach ($outLogs as $oLog) {
                                \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                                    (int) $dtl->barang_id,
                                    'VOID_IN',
                                    (float) $oLog->qty,
                                    now()->format('Y-m-d'),
                                    $oLog->pakai_id ?: $header->pakai_id,
                                    $header->pack_id,
                                    $oLog->satuan_cd ?: ($dtl->satuan_cd ?? null),
                                    "Pembatalan Pengemasan {$header->pack_no}",
                                    $userName,
                                    $oLog->gudang_id ?: $header->gudang_id,
                                    $oLog->batch_no ?: ($dtl->batch_no ?? null)
                                );
                            }
                        } else {
                            \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                                (int) $dtl->barang_id,
                                'VOID_IN',
                                (float) $dtl->qty_aktual,
                                now()->format('Y-m-d'),
                                $header->pakai_id,
                                $header->pack_id,
                                $dtl->satuan_cd ?? null,
                                "Pembatalan Pengemasan {$header->pack_no}",
                                $userName,
                                $header->gudang_id,
                                $dtl->batch_no ?? null
                            );
                        }
                    }
                    continue;
                }
                $ketVoidBahan = "Pengembalian Konsumsi Bahan Batal Packaging ({$header->pack_no})";
                $restoreGudangId = $isNonWip ? ($header->gudang_asal_id ?: $header->gudang_id) : $header->gudang_id;
                $this->stokService->addStock(
                    gudangId: $restoreGudangId,
                    barangId: $dtl->barang_id,
                    batchNo: $dtl->batch_no ?: 'RESTORE',
                    qty: (float) $dtl->qty_aktual,
                    expiredTgl: null,
                    dokumenNo: $header->pack_no,
                    keterangan: $ketVoidBahan,
                    hargaSatuan: (float) $dtl->harga_satuan
                );
            }

            // 3. Batalkan Dokumen Pemakaian Gudang HANYA jika otomatis terbentuk oleh pengemasan ini
            // (Jangan hapus BPPB Lini Packaging resmi dari Gudang yang dipakai bersama oleh banyak produk!)
            if ($isAutoCreatedPakai && $pakaiHdr) {
                $pakaiHdr->update([
                    'deleted_st'  => true,
                    'catatan_txt' => trim($pakaiHdr->catatan_txt . "\n[DIBATALKAN PENGEMASAN]: " . $reason),
                    'updated_by'  => $userName ?? auth()->user()?->name ?? 'System',
                ]);
                $pakaiHdr->details()->update([
                    'deleted_st' => true,
                    'updated_by' => $userName ?? auth()->user()?->name ?? 'System',
                ]);
            }

            // 4. Balikkan mutasi buffer sisa pack jika dokumen kemas ini memiliki catatan sisa / tarikan pack (per lokasi)
            if ((float) $header->hasil_pack_qty > 0 || (float) $header->tarik_pack_lalu_qty > 0) {
                $bufferStatus = $this->getAvailablePackBuffer($header->barang_jadi_id, $header->gudang_id);
                $runningSaldo = $bufferStatus['saldo_pack'];
                $hasPackBufGudang = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_buffer_log', 'gudang_id');

                // Jika sebelumnya menambah sisa pack, sekarang ditarik kembali (VOID_OUT)
                if ((float) $header->hasil_pack_qty > 0) {
                    $runningSaldo = max(0, $runningSaldo - (float) $header->hasil_pack_qty);
                    $voidOutPayload = [
                        'barang_jadi_id'   => $header->barang_jadi_id,
                        'pack_id'          => $header->pack_id,
                        'transaksi_tgl'    => now()->format('Y-m-d'),
                        'tipe_transaksi'   => 'VOID_OUT',
                        'qty_pack'         => (float) $header->hasil_pack_qty,
                        'saldo_akhir_pack' => $runningSaldo,
                        'keterangan_txt'   => "Pembatalan Pengemasan {$header->pack_no}: Tarik kembali sisa pack",
                        'created_by'       => $userName ?? auth()->user()?->name ?? 'System',
                        'updated_by'       => $userName ?? auth()->user()?->name ?? 'System',
                    ];
                    if ($hasPackBufGudang) {
                        $voidOutPayload['gudang_id'] = $header->gudang_id;
                    }
                    DatPackagingBufferLog::create($voidOutPayload);
                }

                // Jika sebelumnya menarik sisa pack lalu, sekarang dikembalikan ke buffer (VOID_IN)
                if ((float) $header->tarik_pack_lalu_qty > 0) {
                    $runningSaldo = $runningSaldo + (float) $header->tarik_pack_lalu_qty;
                    $voidInPayload = [
                        'barang_jadi_id'   => $header->barang_jadi_id,
                        'pack_id'          => $header->pack_id,
                        'transaksi_tgl'    => now()->format('Y-m-d'),
                        'tipe_transaksi'   => 'VOID_IN',
                        'qty_pack'         => (float) $header->tarik_pack_lalu_qty,
                        'saldo_akhir_pack' => $runningSaldo,
                        'keterangan_txt'   => "Pembatalan Pengemasan {$header->pack_no}: Kembalikan saldo sisa pack yang ditarik",
                        'created_by'       => $userName ?? auth()->user()?->name ?? 'System',
                        'updated_by'       => $userName ?? auth()->user()?->name ?? 'System',
                    ];
                    if ($hasPackBufGudang) {
                        $voidInPayload['gudang_id'] = $header->gudang_id;
                    }
                    DatPackagingBufferLog::create($voidInPayload);
                }
            }

            // 5. Update Status Header
            $header->update([
                'status_cd'   => 'VOID',
                'catatan_txt' => trim($header->catatan_txt . "\n[DIBATALKAN]: " . $reason),
                'updated_by'  => $userName ?? auth()->user()?->name ?? 'System',
            ]);

            return $header;
        });
    }

    /**
     * Mengambil laporan bulanan konsolidasi HPP Pengemasan (Packaging) per Hari (1 s/d 31).
     */
    public function getMonthlyReport(int $year, int $month, ?int $barangJadiId = null, ?string $pabrikFilter = null, ?string $shiftFilter = null): array
    {
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();
        $daysInMonth = $startDate->daysInMonth;

        $query = DatPackagingHdr::with([
            'barangJadi.satuanDasar',
            'gudang',
            'details.barang.satuanDasar',
            'produksi'
        ])
            ->whereBetween('pack_tgl', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('deleted_st', false)
            ->where('status_cd', 'POSTED');

        if ($barangJadiId) {
            $query->where('barang_jadi_id', $barangJadiId);
        }

        $records = $query->orderBy('pack_tgl', 'asc')->orderBy('pack_id', 'asc')->get();

        $pabrikNorm = strtoupper(trim((string) ($pabrikFilter ?? '')));
        if ($pabrikNorm !== '' && $pabrikNorm !== 'ALL') {
            $targetEntity = MstGudang::normalizeFilterCode($pabrikNorm);
            $records = $records->filter(function ($r) use ($targetEntity) {
                return MstGudang::resolvePackagingEntityCode($r) === $targetEntity;
            });
        }

        $shiftNorm = strtoupper(trim((string) ($shiftFilter ?? '')));
        if (in_array($shiftNorm, ['A', 'B'], true)) {
            $records = $records->filter(function ($r) use ($shiftNorm) {
                $sc = strtoupper(trim((string) ($r->shift ?? '')));
                return $sc === $shiftNorm || str_contains($sc, $shiftNorm);
            });
        }

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthName = $monthNames[$month] ?? 'Januari';

        // Parameter Standar Acuan Harga diambil dinamis dari Master Standar Harga Kemasan & Packaging
        $daftarHarga = $this->tarifKemasanService->getDaftarHargaPackaging();

        $days = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateObj = Carbon::createFromDate($year, $month, $day);
            $dateStr = $dateObj->toDateString();
            $dayRecords = $records->filter(fn($r) => Carbon::parse($r->pack_tgl)->day === $day);

            $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $hariNm = $hariIndo[$dateObj->dayOfWeek] ?? $dateObj->format('l');

            if ($dayRecords->isNotEmpty()) {
                $totalWipNilai = (float) $dayRecords->sum('total_biaya_wip');
                $totalKemasNilai = (float) $dayRecords->sum('total_biaya_kemasan');
                $totalTkNilai = (float) $dayRecords->sum('total_biaya_tenaga_kerja');
                $totalLainNilai = (float) $dayRecords->sum('total_biaya_lain');
                $totalBiaya = (float) $dayRecords->sum('total_biaya_produksi');
                $hasilKarton = (float) $dayRecords->sum('hasil_karton_qty');
                $hasilPcs = (float) $dayRecords->sum('hasil_pcs_qty');
                $targetKarton = (float) $dayRecords->sum('target_karton_qty');

                $hppKarton = $hasilKarton > 0 ? ($totalBiaya / $hasilKarton) : 0;
                $hppPcs = $hasilPcs > 0 ? ($totalBiaya / $hasilPcs) : 0;

                // Ekstrak rincian konsumsi bahan dan output Ping-Ping & Maksi
                $allDetails = collect();
                $wipKgTotal = 0;
                $kartonPcsTotal = 0;
                $plastikPcsTotal = 0;
                $lakbanRollTotal = 0;

                $berkoKg = 0;
                $wipKg = 0;
                $bahanKeripikNilai = 0;

                $kartonKkQty = 0;
                $kartonMkQty = 0;
                $kartonNilai = 0;

                $baladoKg = 0;
                $baladoNilai = 0;

                $rollKkKg = 0;
                $rollMkKg = 0;
                $rollNilai = 0;

                $lakbanJumlahGr = 0;
                $lakbanNilai = 0;
                $lakbanInLainNilai = 0;

                $kertasExpQty = 0;
                $kertasExpNilai = 0;

                $kerusakanPlastikQty = 0;
                $kerusakanPlastikNilai = 0;

                $kerusakanKartonQty = 0;
                $kerusakanKartonNilai = 0;

                $hasilPingPing = 0;
                $hasilMaksi = 0;

                foreach ($dayRecords as $rec) {
                    $targetNm = strtoupper($rec->barangJadi?->barang_nm ?? '');
                    $isMaksi = str_contains($targetNm, 'MAKSI') || str_contains($targetNm, 'MX') || str_contains($targetNm, 'MK');

                    if ($isMaksi) {
                        $hasilMaksi += (float) $rec->hasil_pcs_qty;
                    } else {
                        $hasilPingPing += (float) $rec->hasil_pcs_qty;
                    }

                    foreach ($rec->details as $dtl) {
                        $allDetails->push($dtl);
                        $bNm = strtoupper($dtl->barang?->barang_nm ?? '');
                        $kat = strtoupper($dtl->kategori_bahan ?? '');
                        $sub = (float) $dtl->subtotal_nilai;
                        $qty = (float) $dtl->qty_aktual;
                        $qtyRusakDtl = (float) ($dtl->qty_rusak ?? 0);
                        $hargaDtl = (float) ($dtl->harga_satuan ?? 0);

                        if ($qtyRusakDtl > 0) {
                            $nilaiRusakDtl = round($qtyRusakDtl * $hargaDtl, 2);
                            if ($kat === 'KARTON' || str_contains($bNm, 'KARTON') || str_contains($bNm, 'BOX') || str_contains($bNm, 'DUS')) {
                                $kerusakanKartonQty += $qtyRusakDtl;
                                $kerusakanKartonNilai += $nilaiRusakDtl;
                            } else {
                                $kerusakanPlastikQty += $qtyRusakDtl;
                                $kerusakanPlastikNilai += $nilaiRusakDtl;
                            }
                        }

                        if ($kat === 'WIP' || str_contains($bNm, 'KS') || str_contains($bNm, 'BERKO') || str_contains($bNm, 'KERIPIK')) {
                            $wipKgTotal += $qty;
                            if (str_contains($bNm, 'BERKO')) {
                                $berkoKg += $qty;
                            } else {
                                $wipKg += $qty;
                            }
                            $bahanKeripikNilai += $sub;
                        } elseif ($kat === 'KARTON' || str_contains($bNm, 'KARTON') || str_contains($bNm, 'BOX') || str_contains($bNm, 'DUS')) {
                            $kartonPcsTotal += $qty;
                            if (str_contains($bNm, 'MAKSI') || str_contains($bNm, 'MX') || str_contains($bNm, 'MK')) {
                                $kartonMkQty += $qty;
                            } else {
                                $kartonKkQty += $qty;
                            }
                            $kartonNilai += $sub;
                        } elseif ($kat === 'BUMBU' || str_contains($bNm, 'BUMBU') || str_contains($bNm, 'BALADO')) {
                            $baladoKg += $qty;
                            $baladoNilai += $sub;
                        } elseif (str_contains($bNm, 'ROLL') || $kat === 'PLASTIK') {
                            $plastikPcsTotal += $qty;
                            if (str_contains($bNm, 'MAKSI') || str_contains($bNm, 'MX') || str_contains($bNm, 'MK')) {
                                $rollMkKg += $qty;
                            } else {
                                $rollKkKg += $qty;
                            }
                            $rollNilai += $sub;
                        } elseif (str_contains($bNm, 'LAKBAN') || $kat === 'LAKBAN') {
                            $lakbanRollTotal += $qty;
                            $lakbanJumlahGr += ($qty > 50 ? $qty : $qty * 100);
                            $lakbanNilai += $sub;
                            if ($kat === 'LAKBAN') {
                                $lakbanInLainNilai += $sub;
                            }
                        } elseif (str_contains($bNm, 'EXP') || str_contains($bNm, 'KERTAS')) {
                            $kertasExpQty += $qty;
                            $kertasExpNilai += $sub;
                        } elseif (str_contains($bNm, 'RUSAK') || str_contains($bNm, 'REJECT') || str_contains($bNm, 'AFKIR')) {
                            if (str_contains($bNm, 'KARTON')) {
                                $kerusakanKartonQty += $qty;
                                $kerusakanKartonNilai += $sub;
                            } else {
                                $kerusakanPlastikQty += $qty;
                                $kerusakanPlastikNilai += $sub;
                            }
                        } else {
                            $kartonNilai += $sub;
                        }
                    }
                }

                // Jangan mengarang estimasi balado hardcoded: hanya gunakan data aktual dari rincian dokumen.

                // Perhitungan lakban atas & bawah (Prioritaskan input timbangan riil Atas & Bawah;
                // jangan menimpa nilai aktual dari detail bahan dengan kolom header lama jika detail sudah bernilai)
                $hdrAtas = (float) $dayRecords->sum('lakban_atas_gr');
                $hdrBawah = (float) $dayRecords->sum('lakban_bawah_gr');
                $hdrNilai = (float) $dayRecords->sum('lakban_nilai');

                if ($hdrAtas > 0 || $hdrBawah > 0) {
                    $lakbanAtasGr = $hdrAtas;
                    $lakbanBawahGr = $hdrBawah;
                    $lakbanJumlahGr = $hdrAtas + $hdrBawah;
                    if ($lakbanNilai <= 0 && $hdrNilai > 0) {
                        $lakbanNilai = $hdrNilai;
                    }
                } else {
                    $lakbanAtasGr = round($lakbanJumlahGr / 2, 1);
                    $lakbanBawahGr = round($lakbanJumlahGr / 2, 1);
                }

                // Overhead murni (tidak menggandakan biaya lakban yang sudah dihitung pada kompartemen kemasan)
                $biayaLainMurni = max(0, round($totalLainNilai - $lakbanInLainNilai, 2));

                $hasilJumlah = $hasilPingPing + $hasilMaksi;
                if ($hasilJumlah == 0 && $hasilPcs > 0) {
                    $hasilPingPing = $hasilPcs;
                    $hasilJumlah = $hasilPcs;
                }

                // Gramasi bersih hasil kemasan (Kg) berdasarkan gramatur aktual dokumen
                $gramasiTotalKg = 0;
                foreach ($dayRecords as $rec) {
                    $grPcs = (float) $rec->gramatur_gr > 0 ? (float) $rec->gramatur_gr : 16.0;
                    $gramasiTotalKg += ((float) $rec->hasil_pcs_qty * ($grPcs / 1000));
                }
                $gramasiTotalKg = round($gramasiTotalKg, 2);
                if ($gramasiTotalKg == 0 && $wipKgTotal > 0) {
                    $gramasiTotalKg = $wipKgTotal;
                }

                $hppPerUnit = $hasilJumlah > 0 ? ($totalBiaya / $hasilJumlah) : 0;

                $productNames = $dayRecords->map(fn($r) => $r->barangJadi?->barang_nm)->unique()->filter()->values()->toArray();
                $batchList = $dayRecords->pluck('batch_no')->unique()->filter()->values()->toArray();
                $packNoList = $dayRecords->pluck('pack_no')->unique()->filter()->values()->toArray();
                $liniList = $dayRecords->pluck('lini_produksi')->map(fn($x) => trim((string) $x))->filter()->unique()->values()->toArray();
                $firstRec = $dayRecords->first();
                $pabrikCd = MstGudang::resolvePackagingEntityCode($firstRec);
                $pabrikNm = trim((string) ($firstRec->gudang?->gudang_nm ?? '')) ?: $pabrikCd;

                $isAllFinal = $dayRecords->every(fn($r) => (bool) $r->is_hpp_final);
                $hasPending = $dayRecords->contains(fn($r) => !(bool) $r->is_hpp_final);
                $hasFinal = $dayRecords->contains(fn($r) => (bool) $r->is_hpp_final);
                $isPartial = $hasPending && $hasFinal;
                $pendingRecords = $dayRecords->filter(fn($r) => !(bool) $r->is_hpp_final)->values();
                $finalizedRecords = $dayRecords->filter(fn($r) => (bool) $r->is_hpp_final)->values();
                $canCalculateAll = $pendingRecords->isNotEmpty() ? $pendingRecords->every(fn($r) => $r->canCalculateHpp()) : true;

                $days[] = [
                    'day'                     => $day,
                    'date'                    => $dateStr,
                    'hari_nm'                 => $hariNm,
                    'has_data'                => true,
                    'is_hpp_final'            => $isAllFinal,
                    'is_partial'              => $isPartial,
                    'has_pending'             => $hasPending,
                    'can_calculate_hpp'       => $canCalculateAll,
                    'pending_count'           => $pendingRecords->count(),
                    'finalized_count'         => $finalizedRecords->count(),
                    'pending_records'         => $pendingRecords,
                    'finalized_records'       => $finalizedRecords,
                    'count_dokumen'           => $dayRecords->count(),
                    'pack_records'            => $dayRecords,
                    'primary_pack_id'         => $firstRec->pack_id,
                    'primary_pack_no'         => $firstRec->pack_no,
                    'primary_produksi_id'     => $firstRec->produksi_id,
                    'primary_produksi_no'     => $firstRec->produksi?->produksi_no,
                    'pabrik_cd'               => $pabrikCd,
                    'pabrik_nm'               => $pabrikNm,
                    'lini_list'               => $liniList,
                    'lini_display'            => !empty($liniList) ? implode(' & ', $liniList) : 'Lini Pengemasan',
                    'pack_no_list'            => $packNoList,
                    'product_names'           => $productNames,
                    'primary_product_nm'      => !empty($productNames) ? implode(', ', $productNames) : '-',
                    'batch_list'              => $batchList,
                    'primary_batch_no'        => !empty($batchList) ? implode(', ', $batchList) : '-',
                    'target_karton'           => $targetKarton,
                    'hasil_karton'            => $hasilKarton,
                    'hasil_pcs'               => $hasilPcs,
                    'total_biaya_wip'         => $totalWipNilai,
                    'total_biaya_kemasan'     => $totalKemasNilai,
                    'total_biaya_tenaga_kerja'=> $totalTkNilai,
                    'total_biaya_lain'        => $totalLainNilai,
                    'biaya_overhead_murni'    => $biayaLainMurni,
                    'total_biaya_produksi'    => $totalBiaya,
                    'hpp_per_karton'          => $hppKarton,
                    'hpp_per_pcs'             => $hppPcs,
                    'wip_kg_total'            => $wipKgTotal,
                    'karton_pcs_total'        => $kartonPcsTotal,
                    'plastik_pcs_total'       => $plastikPcsTotal,
                    'lakban_roll_total'       => $lakbanRollTotal,

                    // 28 Atribut Kolom Spesifik Ping-Ping & Maksi
                    'berko_kg'                => $berkoKg,
                    'wip_kg'                  => $wipKg,
                    'bahan_keripik_nilai'     => $bahanKeripikNilai ?: $totalWipNilai,
                    'karton_kk_qty'           => $kartonKkQty,
                    'karton_mk_qty'           => $kartonMkQty,
                    'karton_xx_qty'           => $kartonKkQty,
                    'karton_mx_qty'           => $kartonMkQty,
                    'karton_nilai'            => $kartonNilai,
                    'balado_kg'               => $baladoKg,
                    'balado_nilai'            => $baladoNilai,
                    'roll_kk_kg'              => $rollKkKg,
                    'roll_mk_kg'              => $rollMkKg,
                    'roll_xx_kg'              => $rollKkKg,
                    'roll_mx_kg'              => $rollMkKg,
                    'roll_nilai'              => $rollNilai,
                    'lakban_atas_gr'          => $lakbanAtasGr,
                    'lakban_bawah_gr'         => $lakbanBawahGr,
                    'lakban_jumlah_gr'        => $lakbanJumlahGr,
                    'lakban_nilai'            => $lakbanNilai,
                    'kertas_exp_qty'          => $kertasExpQty,
                    'kertas_exp_nilai'        => $kertasExpNilai,
                    'kerusakan_plastik_qty'   => $kerusakanPlastikQty,
                    'kerusakan_plastik_nilai' => $kerusakanPlastikNilai,
                    'kerusakan_karton_qty'    => $kerusakanKartonQty,
                    'kerusakan_karton_nilai'  => $kerusakanKartonNilai,
                    'hasil_ping_ping'         => $hasilPingPing,
                    'hasil_maksi'             => $hasilMaksi,
                    'hasil_jumlah'            => $hasilJumlah,
                    'gramasi_kg'              => $gramasiTotalKg,
                    'hpp_per_unit'            => $hppPerUnit ?: $hppPcs,

                    'details'                 => $allDetails,
                ];
            } else {
                $days[] = [
                    'day'                     => $day,
                    'date'                    => $dateStr,
                    'hari_nm'                 => $hariNm,
                    'has_data'                => false,
                    'count_dokumen'           => 0,
                    'pack_records'            => collect(),
                    'primary_pack_id'         => null,
                    'primary_pack_no'         => null,
                    'primary_produksi_id'     => null,
                    'primary_produksi_no'     => null,
                    'pack_no_list'            => [],
                    'product_names'           => [],
                    'primary_product_nm'      => '-',
                    'batch_list'              => [],
                    'primary_batch_no'        => '-',
                    'target_karton'           => 0,
                    'hasil_karton'            => 0,
                    'hasil_pcs'               => 0,
                    'total_biaya_wip'         => 0,
                    'total_biaya_kemasan'     => 0,
                    'total_biaya_tenaga_kerja'=> 0,
                    'total_biaya_lain'        => 0,
                    'total_biaya_produksi'    => 0,
                    'hpp_per_karton'          => 0,
                    'hpp_per_pcs'             => 0,
                    'wip_kg_total'            => 0,
                    'karton_pcs_total'        => 0,
                    'plastik_pcs_total'       => 0,
                    'lakban_roll_total'       => 0,

                    // 28 Atribut Kolom Spesifik Ping-Ping & Maksi (Kosong)
                    'berko_kg'                => 0,
                    'wip_kg'                  => 0,
                    'bahan_keripik_nilai'     => 0,
                    'karton_kk_qty'           => 0,
                    'karton_mk_qty'           => 0,
                    'karton_xx_qty'           => 0,
                    'karton_mx_qty'           => 0,
                    'karton_nilai'            => 0,
                    'balado_kg'               => 0,
                    'balado_nilai'            => 0,
                    'roll_kk_kg'              => 0,
                    'roll_mk_kg'              => 0,
                    'roll_xx_kg'              => 0,
                    'roll_mx_kg'              => 0,
                    'roll_nilai'              => 0,
                    'lakban_atas_gr'          => 0,
                    'lakban_bawah_gr'         => 0,
                    'lakban_jumlah_gr'        => 0,
                    'lakban_nilai'            => 0,
                    'kertas_exp_qty'          => 0,
                    'kertas_exp_nilai'        => 0,
                    'kerusakan_plastik_qty'   => 0,
                    'kerusakan_plastik_nilai' => 0,
                    'kerusakan_karton_qty'    => 0,
                    'kerusakan_karton_nilai'  => 0,
                    'hasil_ping_ping'         => 0,
                    'hasil_maksi'             => 0,
                    'hasil_jumlah'            => 0,
                    'gramasi_kg'              => 0,
                    'hpp_per_unit'            => 0,

                    'details'                 => collect(),
                ];
            }
        }

        // Totals & Averages - Hanya mengakumulasi hari yang TELAH difinalisasi HPP (Identik dengan HPP Produksi)
        $activeDays = collect($days)->where('has_data', true);
        $finalizedDays = $activeDays->where('is_hpp_final', true);
        $finalizedDaysCount = $finalizedDays->count();
        $pendingDaysCount = $activeDays->where('is_hpp_final', false)->count();

        if ($finalizedDaysCount > 0) {
            $totalWip = (float) $finalizedDays->sum('total_biaya_wip');
            $totalKemasan = (float) $finalizedDays->sum('total_biaya_kemasan');
            $totalTk = (float) $finalizedDays->sum('total_biaya_tenaga_kerja');
            $totalLain = (float) $finalizedDays->sum('total_biaya_lain');
            $totalBiaya = (float) $finalizedDays->sum('total_biaya_produksi');
            $totalKarton = (float) $finalizedDays->sum('hasil_karton');
            $totalPcs = (float) $finalizedDays->sum('hasil_pcs');
            $totalWipKg = (float) $finalizedDays->sum('wip_kg_total');

            $rataHppKarton = $totalKarton > 0 ? round($totalBiaya / $totalKarton, 2) : 0;
            $rataHppPcs = $totalPcs > 0 ? round($totalBiaya / $totalPcs, 2) : 0;
            $biayaKemasPerKarton = $totalKarton > 0 ? round($totalKemasan / $totalKarton, 2) : 0;

            // Akumulasi Matriks Ping-Ping & Maksi
            $totBerkoKg = (float) $finalizedDays->sum('berko_kg');
            $totWipKg = (float) $finalizedDays->sum('wip_kg');
            $totBahanKeripikNilai = (float) $finalizedDays->sum('bahan_keripik_nilai');
            $totKartonKk = (float) $finalizedDays->sum('karton_kk_qty');
            $totKartonMk = (float) $finalizedDays->sum('karton_mk_qty');
            $totKartonNilai = (float) $finalizedDays->sum('karton_nilai');
            $totBaladoKg = (float) $finalizedDays->sum('balado_kg');
            $totBaladoNilai = (float) $finalizedDays->sum('balado_nilai');
            $totRollKkKg = (float) $finalizedDays->sum('roll_kk_kg');
            $totRollMkKg = (float) $finalizedDays->sum('roll_mk_kg');
            $totRollNilai = (float) $finalizedDays->sum('roll_nilai');
            $totLakbanAtas = (float) $finalizedDays->sum('lakban_atas_gr');
            $totLakbanBawah = (float) $finalizedDays->sum('lakban_bawah_gr');
            $totLakbanJumlah = (float) $finalizedDays->sum('lakban_jumlah_gr');
            $totLakbanNilai = (float) $finalizedDays->sum('lakban_nilai');
            $totKertasExpQty = (float) $finalizedDays->sum('kertas_exp_qty');
            $totKertasExpNilai = (float) $finalizedDays->sum('kertas_exp_nilai');
            $totKerusakanPlastikQty = (float) $finalizedDays->sum('kerusakan_plastik_qty');
            $totKerusakanPlastikNilai = (float) $finalizedDays->sum('kerusakan_plastik_nilai');
            $totKerusakanKartonQty = (float) $finalizedDays->sum('kerusakan_karton_qty');
            $totKerusakanKartonNilai = (float) $finalizedDays->sum('kerusakan_karton_nilai');
            $totHasilPingPing = (float) $finalizedDays->sum('hasil_ping_ping');
            $totHasilMaksi = (float) $finalizedDays->sum('hasil_maksi');
            $totHasilJumlah = (float) $finalizedDays->sum('hasil_jumlah');
            $totGramasiKg = (float) $finalizedDays->sum('gramasi_kg');

            $activeCount = $finalizedDaysCount;
            $avgBerkoKg = $activeCount > 0 ? round($totBerkoKg / $activeCount, 2) : 0;
            $avgBahanNilai = $activeCount > 0 ? round($totBahanKeripikNilai / $activeCount, 0) : 0;
            $avgKartonNilai = $activeCount > 0 ? round($totKartonNilai / $activeCount, 0) : 0;
            $avgTotalBiaya = $activeCount > 0 ? round($totalBiaya / $activeCount, 0) : 0;
            $avgHasilJumlah = $activeCount > 0 ? round($totHasilJumlah / $activeCount, 0) : 0;
            $avgGramasiKg = $activeCount > 0 ? round($totGramasiKg / $activeCount, 2) : 0;
            $rataHppUnit = $totHasilJumlah > 0 ? round($totalBiaya / $totHasilJumlah, 2) : 0;
        } else {
            $totalWip = 0;
            $totalKemasan = 0;
            $totalTk = 0;
            $totalLain = 0;
            $totalBiaya = 0;
            $totalKarton = 0;
            $totalPcs = 0;
            $totalWipKg = 0;
            $rataHppKarton = 0;
            $rataHppPcs = 0;
            $biayaKemasPerKarton = 0;
            $totBerkoKg = 0;
            $totWipKg = 0;
            $totBahanKeripikNilai = 0;
            $totKartonKk = 0;
            $totKartonMk = 0;
            $totKartonNilai = 0;
            $totBaladoKg = 0;
            $totBaladoNilai = 0;
            $totRollKkKg = 0;
            $totRollMkKg = 0;
            $totRollNilai = 0;
            $totLakbanAtas = 0;
            $totLakbanBawah = 0;
            $totLakbanJumlah = 0;
            $totLakbanNilai = 0;
            $totKertasExpQty = 0;
            $totKertasExpNilai = 0;
            $totKerusakanPlastikQty = 0;
            $totKerusakanPlastikNilai = 0;
            $totKerusakanKartonQty = 0;
            $totKerusakanKartonNilai = 0;
            $totHasilPingPing = 0;
            $totHasilMaksi = 0;
            $totHasilJumlah = 0;
            $totGramasiKg = 0;
            $avgBerkoKg = 0;
            $avgBahanNilai = 0;
            $avgKartonNilai = 0;
            $avgTotalBiaya = 0;
            $avgHasilJumlah = 0;
            $avgGramasiKg = 0;
            $rataHppUnit = 0;
        }

        // Parameter Standar Acuan Harga (Daftar Harga Atas Excel) diambil dinamis dari Master Standar Harga Kemasan
        $daftarHarga = $this->tarifKemasanService->getDaftarHargaPackaging();

        return [
            'year'                   => $year,
            'month'                  => $month,
            'month_name'             => $monthName,
            'count'                  => $activeDays->count(),
            'finalized_count'        => $finalizedDaysCount,
            'pending_count'          => $pendingDaysCount,
            'total_dokumen'          => $records->count(),
            'records'                => $records,
            'days'                   => $days,
            'daftar_harga'           => $daftarHarga,
            'totals'                 => [
                'total_biaya_wip'          => $totalWip,
                'total_biaya_kemasan'      => $totalKemasan,
                'total_biaya_tenaga_kerja' => $totalTk,
                'total_biaya_lain'         => $totalLain,
                'total_biaya_produksi'     => $totalBiaya,
                'total_karton'             => $totalKarton,
                'total_pcs'                => $totalPcs,
                'total_wip_kg'             => $totalWipKg,
                'rata_hpp_karton'          => $rataHppKarton,
                'rata_hpp_pcs'             => $rataHppPcs,
                'biaya_kemas_per_karton'   => $biayaKemasPerKarton,

                // Akumulasi Matriks Ping-Ping & Maksi
                'tot_berko_kg'             => $totBerkoKg,
                'tot_wip_kg'               => $totWipKg,
                'tot_bahan_keripik_nilai'  => $totBahanKeripikNilai,
                'tot_karton_kk'            => $totKartonKk,
                'tot_karton_mk'            => $totKartonMk,
                'tot_karton_xx'            => $totKartonKk,
                'tot_karton_mx'            => $totKartonMk,
                'tot_karton_nilai'         => $totKartonNilai,
                'tot_balado_kg'            => $totBaladoKg,
                'tot_balado_nilai'         => $totBaladoNilai,
                'tot_roll_kk_kg'           => $totRollKkKg,
                'tot_roll_mk_kg'           => $totRollMkKg,
                'tot_roll_xx_kg'           => $totRollKkKg,
                'tot_roll_mx_kg'           => $totRollMkKg,
                'tot_roll_nilai'           => $totRollNilai,
                'tot_lakban_atas'          => $totLakbanAtas,
                'tot_lakban_bawah'         => $totLakbanBawah,
                'tot_lakban_jumlah'        => $totLakbanJumlah,
                'tot_lakban_nilai'         => $totLakbanNilai,
                'tot_kertas_exp_qty'       => $totKertasExpQty,
                'tot_kertas_exp_nilai'     => $totKertasExpNilai,
                'tot_kerusakan_plastik_qty'=> $totKerusakanPlastikQty,
                'tot_kerusakan_plastik_nilai'=> $totKerusakanPlastikNilai,
                'tot_kerusakan_karton_qty' => $totKerusakanKartonQty,
                'tot_kerusakan_karton_nilai'=> $totKerusakanKartonNilai,
                'tot_hasil_ping_ping'      => $totHasilPingPing,
                'tot_hasil_maksi'          => $totHasilMaksi,
                'tot_hasil_jumlah'         => $totHasilJumlah,
                'tot_gramasi_kg'           => $totGramasiKg,
                'rata_hpp_unit'            => $rataHppUnit,
            ],
            'averages'               => [
                'avg_berko_kg'             => $avgBerkoKg,
                'avg_bahan_nilai'          => $avgBahanNilai,
                'avg_karton_nilai'         => $avgKartonNilai,
                'avg_total_biaya'          => $avgTotalBiaya,
                'avg_hasil_jumlah'         => $avgHasilJumlah,
                'avg_gramasi_kg'           => $avgGramasiKg,
                'avg_hpp_unit'             => $rataHppUnit,
            ],
        ];
    }

    /**
     * Mengambil laporan tahunan konsolidasi HPP Pengemasan (Packaging) per Bulan (Januari s/d Desember).
     */
    public function getYearlyReport(int $year, ?int $barangJadiId = null, ?string $pabrikFilter = null, ?string $shiftFilter = null): array
    {
        $query = DatPackagingHdr::with(['barangJadi', 'gudang', 'produksi'])
            ->whereYear('pack_tgl', $year)
            ->where('deleted_st', false)
            ->where('status_cd', 'POSTED');

        if ($barangJadiId) {
            $query->where('barang_jadi_id', $barangJadiId);
        }

        $allRecords = $query->orderBy('pack_tgl', 'asc')->get();

        $pabrikNorm = strtoupper(trim((string) ($pabrikFilter ?? '')));
        if ($pabrikNorm !== '' && $pabrikNorm !== 'ALL') {
            $targetEntity = MstGudang::normalizeFilterCode($pabrikNorm);
            $allRecords = $allRecords->filter(function ($r) use ($targetEntity) {
                return MstGudang::resolvePackagingEntityCode($r) === $targetEntity;
            });
        }

        $shiftNorm = strtoupper(trim((string) ($shiftFilter ?? '')));
        if (in_array($shiftNorm, ['A', 'B'], true)) {
            $allRecords = $allRecords->filter(function ($r) use ($shiftNorm) {
                $sc = strtoupper(trim((string) ($r->shift ?? '')));
                return $sc === $shiftNorm || str_contains($sc, $shiftNorm);
            });
        }

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthRecords = $allRecords->filter(fn($r) => Carbon::parse($r->pack_tgl)->month === $m);
            $count = $monthRecords->count();
            $totalWip = (float) $monthRecords->sum('total_biaya_wip');
            $totalKemasan = (float) $monthRecords->sum('total_biaya_kemasan');
            $totalTk = (float) $monthRecords->sum('total_biaya_tenaga_kerja');
            $totalLain = (float) $monthRecords->sum('total_biaya_lain');
            $totalBiaya = (float) $monthRecords->sum('total_biaya_produksi');
            $totalKarton = (float) $monthRecords->sum('hasil_karton_qty');
            $totalPcs = (float) $monthRecords->sum('hasil_pcs_qty');

            $hppKarton = $totalKarton > 0 ? round($totalBiaya / $totalKarton, 2) : 0;
            $hppPcs = $totalPcs > 0 ? round($totalBiaya / $totalPcs, 2) : 0;

            $months[$m] = [
                'month_num'               => $m,
                'month_name'              => $monthNames[$m],
                'has_data'                => $count > 0,
                'count_dokumen'           => $count,
                'total_biaya_wip'         => $totalWip,
                'total_biaya_kemasan'     => $totalKemasan,
                'total_biaya_tenaga_kerja'=> $totalTk,
                'total_biaya_lain'        => $totalLain,
                'total_biaya_produksi'    => $totalBiaya,
                'total_karton'            => $totalKarton,
                'total_pcs'               => $totalPcs,
                'hpp_per_karton'          => $hppKarton,
                'hpp_per_pcs'             => $hppPcs,
            ];
        }

        $annualBiaya = (float) $allRecords->sum('total_biaya_produksi');
        $annualKarton = (float) $allRecords->sum('hasil_karton_qty');
        $annualPcs = (float) $allRecords->sum('hasil_pcs_qty');
        $annualWip = (float) $allRecords->sum('total_biaya_wip');
        $annualKemasan = (float) $allRecords->sum('total_biaya_kemasan');
        $annualTk = (float) $allRecords->sum('total_biaya_tenaga_kerja');
        $annualLain = (float) $allRecords->sum('total_biaya_lain');

        return [
            'year'       => $year,
            'months'     => $months,
            'totals'     => [
                'annual_biaya'          => $annualBiaya,
                'annual_karton'         => $annualKarton,
                'annual_pcs'            => $annualPcs,
                'annual_wip'            => $annualWip,
                'annual_kemasan'        => $annualKemasan,
                'annual_tk'             => $annualTk,
                'annual_lain'           => $annualLain,
                'annual_hpp_karton'     => $annualKarton > 0 ? round($annualBiaya / $annualKarton, 2) : 0,
                'annual_hpp_pcs'        => $annualPcs > 0 ? round($annualBiaya / $annualPcs, 2) : 0,
                'annual_count'          => $allRecords->count(),
            ],
        ];
    }

    /**
     * Penyesuaian / Koreksi HPP Pengemasan Dokumen Tertentu dengan Audit Trail Akuntansi.
     * Mengkoreksi rincian detail bahan, upah TK kemas, biaya lain, rekalkulasi HPP/karton & HPP/pcs,
     * serta menyelaraskan nilai persediaan FG pada batch stok gudang terkait.
     */
    public function adjustPackagingHpp(int $packId, array $data, string $userId): DatPackagingAdjustmentLog
    {
        return DB::transaction(function () use ($packId, $data, $userId) {
            $header = DatPackagingHdr::with(['details.barang.satuanDasar', 'barangJadi', 'gudang'])->findOrFail($packId);

            if ($header->status_cd === 'VOID') {
                throw new Exception("Dokumen pengemasan yang berstatus VOID tidak dapat dilakukan adjustment HPP.");
            }

            $alasan = trim($data['alasan_txt'] ?? '');
            if (strlen($alasan) < 5) {
                throw new Exception("Alasan adjustment / dasar dokumen wajib diisi minimal 5 karakter untuk keperluan audit trail akuntansi.");
            }

            $oldTotalBiaya = (float) $header->total_biaya_produksi;
            $oldHppKarton = (float) $header->hpp_per_karton;
            $oldHppPcs = (float) $header->hpp_per_pcs;
            $oldTotalWip = (float) $header->total_biaya_wip;
            $oldTotalKemasan = (float) $header->total_biaya_kemasan;
            $oldUpahTk = (float) $header->total_biaya_tenaga_kerja;
            $oldBiayaLain = (float) $header->total_biaya_lain;

            $changedFields = [];
            $kategoriList = [];

            // 1. Proses Koreksi Rincian Detail Bahan (WIP & Kemasan)
            $inputItems = $data['items'] ?? [];
            $newTotalWip = 0;
            $newTotalKemasan = 0;

            foreach ($header->details as $dtl) {
                $dtlId = $dtl->packdtl_id;
                $kategori = strtoupper(trim($dtl->kategori_bahan ?? 'KEMASAN'));
                $barangNm = $dtl->barang?->barang_nm ?? ('Bahan #' . $dtl->barang_id);
                $oldSubtotal = round((float) $dtl->subtotal_nilai, 2);
                $qtyAktual = (float) $dtl->qty_aktual;

                if (isset($inputItems[$dtlId])) {
                    $itemInput = $inputItems[$dtlId];
                    if (isset($itemInput['subtotal_nilai'])) {
                        $newSubtotal = round((float) $itemInput['subtotal_nilai'], 2);
                        $newHarga = $qtyAktual > 0 ? round($newSubtotal / $qtyAktual, 4) : (float) $dtl->harga_satuan;
                    } elseif (isset($itemInput['harga_satuan'])) {
                        $newHarga = round((float) $itemInput['harga_satuan'], 4);
                        $newSubtotal = round($newHarga * $qtyAktual, 2);
                    } else {
                        $newSubtotal = $oldSubtotal;
                        $newHarga = (float) $dtl->harga_satuan;
                    }

                    if (abs($newSubtotal - $oldSubtotal) > 0.01) {
                        $changedFields["item_{$dtlId}"] = [
                            'label'        => $barangNm,
                            'kategori'     => $kategori,
                            'old_subtotal' => $oldSubtotal,
                            'new_subtotal' => $newSubtotal,
                            'old_harga'    => (float) $dtl->harga_satuan,
                            'new_harga'    => $newHarga,
                            'qty'          => $qtyAktual,
                            'satuan'       => $dtl->satuan_cd,
                        ];
                        $kategoriList[] = $kategori;

                        $dtl->subtotal_nilai = $newSubtotal;
                        $dtl->harga_satuan = $newHarga;
                        $dtl->version_no = ((int) $dtl->version_no) + 1;
                        $dtl->updated_by = $userId;
                        $dtl->save();
                    }
                } else {
                    $newSubtotal = $oldSubtotal;
                }

                if ($kategori === 'WIP') {
                    $newTotalWip += $newSubtotal;
                } else {
                    $newTotalKemasan += $newSubtotal;
                }
            }

            // 2. Koreksi Upah Tenaga Kerja Kemas (BTKL)
            $newUpahTk = isset($data['total_biaya_tenaga_kerja']) 
                ? round((float) $data['total_biaya_tenaga_kerja'], 2) 
                : $oldUpahTk;

            if (abs($newUpahTk - $oldUpahTk) > 0.01) {
                $changedFields['total_biaya_tenaga_kerja'] = [
                    'label'        => 'Upah Tenaga Kerja Kemas (BTKL)',
                    'kategori'     => 'LABOR',
                    'old_subtotal' => $oldUpahTk,
                    'new_subtotal' => $newUpahTk,
                ];
                $kategoriList[] = 'LABOR';
            }

            // 3. Koreksi Biaya Lain / Overhead
            $newBiayaLain = isset($data['total_biaya_lain']) 
                ? round((float) $data['total_biaya_lain'], 2) 
                : $oldBiayaLain;

            if (abs($newBiayaLain - $oldBiayaLain) > 0.01) {
                $changedFields['total_biaya_lain'] = [
                    'label'        => 'Biaya Lain-Lain & Overhead Pengemasan',
                    'kategori'     => 'OVERHEAD',
                    'old_subtotal' => $oldBiayaLain,
                    'new_subtotal' => $newBiayaLain,
                ];
                $kategoriList[] = 'OVERHEAD';
            }

            // 4. Koreksi Nilai Lakban Terpisah jika disediakan
            if (isset($data['lakban_nilai'])) {
                $newLakban = round((float) $data['lakban_nilai'], 2);
                $oldLakban = round((float) $header->lakban_nilai, 2);
                if (abs($newLakban - $oldLakban) > 0.01) {
                    $header->lakban_nilai = $newLakban;
                }
            }

            if (empty($changedFields)) {
                throw new Exception("Tidak ada perubahan nilai nominal biaya yang terdeteksi.");
            }

            // Rekalkulasi Total Biaya & HPP
            $newTotalBiaya = round($newTotalWip + $newTotalKemasan + $newUpahTk + $newBiayaLain, 2);
            $selisihBiaya = round($newTotalBiaya - $oldTotalBiaya, 2);

            $hasilKarton = (float) $header->hasil_karton_qty;
            $hasilPcs = (float) $header->hasil_pcs_qty;

            $newHppKarton = $hasilKarton > 0 ? round($newTotalBiaya / $hasilKarton, 4) : 0;
            $newHppPcs = $hasilPcs > 0 ? round($newTotalBiaya / $hasilPcs, 4) : 0;

            $selisihHppKarton = round($newHppKarton - $oldHppKarton, 4);
            $selisihHppPcs = round($newHppPcs - $oldHppPcs, 4);

            // Simpan perubahan ke DatPackagingHdr
            $header->total_biaya_wip = $newTotalWip;
            $header->total_biaya_kemasan = $newTotalKemasan;
            $header->total_biaya_tenaga_kerja = $newUpahTk;
            $header->total_biaya_lain = $newBiayaLain;
            $header->total_biaya_produksi = $newTotalBiaya;
            $header->hpp_per_karton = $newHppKarton;
            $header->hpp_per_pcs = $newHppPcs;
            $header->is_hpp_final = true;
            $header->hpp_finalized_at = now();
            $header->hpp_finalized_by = $userId;
            $header->version_no = ((int) $header->version_no) + 1;
            $header->updated_by = $userId;
            $header->save();

            // Referensi Memo
            $noRef = !empty($data['no_referensi_txt']) ? trim($data['no_referensi_txt']) : null;
            $fullAlasan = $noRef ? "[Ref: {$noRef}] " . $alasan : $alasan;

            // Generate Nomor Berita Acara Penyesuaian: {seq:3}/BA-PCK/{ENT}/{mm}/{yy}
            $adjNo = $this->codeGenerator->generateBeritaAcaraPackagingNo(null, null, $header->gudang ?? $header->gudang_id);

            $kategoriUnique = array_values(array_unique($kategoriList));
            $kategoriStr = count($kategoriUnique) === 1 ? $kategoriUnique[0] : (count($kategoriUnique) > 1 ? 'MULTI' : 'LAINNYA');

            $authUser = auth()->user();
            $logUserId = $authUser?->id;
            $logRoleCd = $authUser?->role_cd ?? 'SUPERADMIN';

            // Simpan ke Log Audit Trail Akuntansi
            $log = DatPackagingAdjustmentLog::create([
                'adj_no'               => $adjNo,
                'pack_id'              => $header->pack_id,
                'user_id'              => $logUserId,
                'adj_tgl'              => now()->format('Y-m-d'),
                'kategori_komponen'    => $kategoriStr,
                'role_cd'              => $logRoleCd,
                'total_biaya_sebelum'  => $oldTotalBiaya,
                'total_biaya_sesudah'  => $newTotalBiaya,
                'selisih_biaya'        => $selisihBiaya,
                'hpp_karton_sebelum'   => $oldHppKarton,
                'hpp_karton_sesudah'   => $newHppKarton,
                'selisih_hpp_karton'   => $selisihHppKarton,
                'hpp_pcs_sebelum'      => $oldHppPcs,
                'hpp_pcs_sesudah'      => $newHppPcs,
                'selisih_hpp_pcs'      => $selisihHppPcs,
                'alasan_txt'           => $fullAlasan,
                'no_referensi_txt'     => $noRef,
                'perubahan_field_json' => $changedFields,
                'created_by'           => $userId,
                'updated_by'           => $userId,
            ]);

            // Sinkronisasi Persediaan Barang Jadi (FG) di Gudang (terisolasi per gudang/entitas)
            if (!empty($header->batch_no) && $header->barang_jadi_id > 0) {
                DatStokBatch::where('barang_id', $header->barang_jadi_id)
                    ->where('batch_no', $header->batch_no)
                    ->when($header->gudang_id, fn ($q) => $q->where('gudang_id', $header->gudang_id))
                    ->where('deleted_st', false)
                    ->update([
                        'harga_satuan' => $newHppKarton,
                        'updated_by'   => $userId,
                    ]);
            }

            // Sinkronkan Jurnal Umum jika dokumen HPP FG sudah pernah diterbitkan
            if ($header->jurnal_id) {
                $this->syncJournalHppFg($header, $userId);
            }

            return $log;
        });
    }

    /**
     * Mengambil daftar dokumen pengemasan fisik yang siap dikalkulasi HPP oleh Bagian Keuangan / Costing.
     */
    public function getPackagingListForHpp(?int $selectedPackId = null)
    {
        return DatPackagingHdr::with(['barangJadi.satuanDasar', 'gudang', 'produksi'])
            ->where('deleted_st', false)
            ->where(function ($statusQ) use ($selectedPackId) {
                $statusQ->where('status_cd', 'POSTED');
                if ($selectedPackId) {
                    $statusQ->orWhere('pack_id', $selectedPackId);
                }
            })
            ->where(function ($q) use ($selectedPackId) {
                $q->where('is_hpp_final', false)
                  ->orWhereNull('hpp_per_karton')
                  ->orWhere('hpp_per_karton', '<=', 0);
                if ($selectedPackId) {
                    $q->orWhere('pack_id', $selectedPackId);
                }
            })
            ->orderBy('pack_tgl', 'desc')
            ->orderBy('pack_id', 'desc')
            ->get();
    }

    /**
     * Mengambil daftar sesi harian (Tanggal + Entitas Pabrik) pengemasan yang siap dihitung HPP-nya.
     */
    public function getDailySessionsForHpp(?int $selectedPackId = null)
    {
        $docs = $this->getPackagingListForHpp($selectedPackId);

        return $docs->groupBy(function ($doc) {
            $tgl = Carbon::parse($doc->pack_tgl)->format('Y-m-d');
            $ent = MstGudang::resolvePackagingEntityCode($doc);
            return "{$tgl}|{$ent}";
        })->map(function ($group, $sessionKey) {
            $first = $group->first();
            $tgl = Carbon::parse($first->pack_tgl)->format('Y-m-d');
            $ent = MstGudang::resolvePackagingEntityCode($first);
            $entLabel = $ent === 'BMB'
                ? 'CV Berkah Mandiri Bersama (BMB)'
                : 'PT Mirasa Food Industry (MFI)';

            $products = $group->map(fn ($d) => $d->barangJadi?->barang_nm)
                ->filter()
                ->unique()
                ->values()
                ->all();

            return [
                'session_key'   => $sessionKey,
                'pack_tgl'      => $tgl,
                'tgl_label'     => Carbon::parse($tgl)->locale('id')->isoFormat('dddd, D MMMM Y'),
                'entity_cd'     => $ent,
                'entity_label'  => $entLabel,
                'docs_count'    => $group->count(),
                'total_karton'  => (float) $group->sum('hasil_karton_qty'),
                'total_pcs'     => (float) $group->sum('hasil_pcs_qty'),
                'product_names' => implode(', ', $products),
                'pack_ids'      => $group->pluck('pack_id')->values()->all(),
            ];
        })->sortByDesc('pack_tgl')->values();
    }

    /**
     * Cek dokumen pengemasan & pemakaian bahan di tanggal & entitas yang sama yang belum selesai.
     * - pending_operator & pending_packaging: hard block sebelum finalisasi HPP harian.
     * - pending_bppb: peringatan + konfirmasi jika BPPB kemas hari itu belum ada hasil kemasnya.
     */
    public function getPendingDocumentsGuard(string $packTgl, string $entityCd): array
    {
        $entityCd = strtoupper(trim($entityCd ?: 'MFI'));
        $tglStr = Carbon::parse($packTgl)->toDateString();

        // 1. Laporan Operator Kemas berstatus SUBMITTED (belum diproses admin/office)
        $pendingOp = \App\Models\Produksi\DatLaporanKemasOperator::with(['barangJadi', 'produksi.gudang'])
            ->where('deleted_st', false)
            ->where('status_cd', 'SUBMITTED')
            ->whereDate('tgl_kemas', $tglStr)
            ->get()
            ->filter(function ($op) use ($entityCd) {
                $gudang = $op->produksi?->gudang;
                if (!$gudang) {
                    return true;
                }
                return strtoupper((string) ($gudang->entity_cd ?? 'MFI')) === $entityCd;
            })
            ->map(fn ($op) => [
                'laporan_no'       => $op->laporan_no,
                'barang_jadi_nm'   => $op->barangJadi?->barang_nm ?? 'Produk Jadi',
                'hasil_karton_qty' => (float) ($op->hasil_karton_qty ?? 0),
                'operator_nama'    => $op->operator_nama ?? '-',
            ])
            ->values()
            ->all();

        // 2. Dokumen Pengemasan Barang Jadi yang masih DRAFT / PENDING_VERIF (belum POSTED)
        $pendingPck = DatPackagingHdr::with(['barangJadi', 'gudang'])
            ->where('deleted_st', false)
            ->whereDate('pack_tgl', $tglStr)
            ->whereNotIn('status_cd', ['POSTED', 'VOID'])
            ->get()
            ->filter(fn ($doc) => MstGudang::resolvePackagingEntityCode($doc) === $entityCd)
            ->map(fn ($doc) => [
                'pack_id'        => $doc->pack_id,
                'pack_no'        => $doc->pack_no,
                'status_cd'      => $doc->status_cd,
                'barang_jadi_nm' => $doc->barangJadi?->barang_nm ?? 'Produk Jadi',
            ])
            ->values()
            ->all();

        // 3. Pemakaian Bahan (BPPB) tujuan pengemasan di tanggal sama yang belum ada dokumen kemas POSTED
        $pendingBppb = \App\Models\Gudang\DatPakaiHdr::with(['lini', 'gudang', 'packaging'])
            ->where('deleted_st', false)
            ->where('status_st', '!=', 'VOID')
            ->whereDate('pakai_tgl', $tglStr)
            ->get()
            ->filter(function ($pakai) use ($entityCd) {
                if (!$pakai->isPackagingTujuan()) {
                    return false;
                }
                if ($pakai->gudang && strtoupper((string) ($pakai->gudang->entity_cd ?? 'MFI')) !== $entityCd) {
                    return false;
                }
                $pck = $pakai->packaging;
                return !$pck || $pck->deleted_st || $pck->status_cd !== 'POSTED';
            })
            ->map(fn ($pakai) => [
                'pakai_id'         => $pakai->pakai_id,
                'pakai_no'         => $pakai->pakai_no,
                'tujuan_pemakaian' => $pakai->tujuan_pemakaian ?? 'Pengemasan',
            ])
            ->values()
            ->all();

        return [
            'has_hard_block'    => count($pendingOp) > 0 || count($pendingPck) > 0,
            'has_bppb_warning'  => count($pendingBppb) > 0,
            'pending_operator'  => $pendingOp,
            'pending_packaging' => $pendingPck,
            'pending_bppb'      => $pendingBppb,
        ];
    }

    /**
     * Memuat seluruh dokumen Pengemasan POSTED pada tanggal & entitas tertentu beserta
     * alokasi 100% upah harian Langsung Packing yang terbagi proporsional (tanpa dobel).
     */
    /**
     * Batch hitung total berat keripik curah WIP (Kg) per dokumen pengemasan (1 query, tanpa N+1).
     *
     * @param array<int> $packIds
     * @return array<int, float>
     */
    protected function getWipKgMapForPackIds(array $packIds): array
    {
        $ids = collect($packIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        if (empty($ids)) {
            return [];
        }

        return DB::table('dat_packaging_dtl')
            ->whereIn('pack_id', $ids)
            ->where('deleted_st', false)
            ->whereRaw("UPPER(COALESCE(kategori_bahan, '')) = 'WIP'")
            ->select('pack_id', DB::raw('SUM(COALESCE(qty_aktual, 0)) as wip_kg'))
            ->groupBy('pack_id')
            ->pluck('wip_kg', 'pack_id')
            ->map(fn ($v) => round((float) $v, 4))
            ->all();
    }

    public function getDailyPackagingDataForHpp(string $packTgl, string $entityCd): array
    {
        $entityCd = strtoupper(trim($entityCd ?: 'MFI'));
        $tglStr = Carbon::parse($packTgl)->toDateString();

        $headers = DatPackagingHdr::with(['barangJadi.satuanDasar', 'gudang', 'produksi'])
            ->where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->whereDate('pack_tgl', $tglStr)
            ->orderBy('pack_id')
            ->get()
            ->filter(function ($doc) use ($entityCd) {
                return MstGudang::resolvePackagingEntityCode($doc) === $entityCd
                    && (!(bool) $doc->is_hpp_final || (float) ($doc->hpp_per_karton ?? 0) <= 0);
            })
            ->values();

        if ($headers->isEmpty()) {
            throw new Exception("Tidak ada dokumen pengemasan POSTED yang belum difinalkan pada tanggal {$tglStr} ({$entityCd}).");
        }

        // Tarik 100% upah harian Langsung Packing dari Modul Karyawan sekali untuk tanggal ini
        $laborData = app(\App\Services\Produksi\ProduksiService::class)
            ->getLaborDataFromKaryawan($tglStr, 'Langsung Packing');

        $dailyPersonil = (int) ($laborData['tk_langsung_org'] ?? $laborData['tk_jumlah_org'] ?? 0);
        $dailyTotalWage = round((float) ($laborData['tk_langsung_nilai'] ?? $laborData['tk_total_nilai'] ?? 0), 2);
        $isLaborSynced = !empty($laborData['is_synced']) && $dailyTotalWage > 0;

        $wipKgMap = $this->getWipKgMapForPackIds($headers->pluck('pack_id')->all());
        $totalWipKgAll = round((float) $headers->sum(fn ($d) => max(0.0, (float) ($wipKgMap[$d->pack_id] ?? 0))), 4);
        $totalPcsAll = (float) $headers->sum(fn ($d) => max(0.0, (float) $d->hasil_pcs_qty));
        $totalKartonAll = (float) $headers->sum(fn ($d) => max(0.0, (float) $d->hasil_karton_qty));

        if ($totalWipKgAll > 0) {
            $weightBasis = 'WIP_KG';
            $totalWeight = $totalWipKgAll;
        } elseif ($totalKartonAll > 0) {
            $weightBasis = 'KARTON';
            $totalWeight = $totalKartonAll;
        } else {
            $weightBasis = 'MERATA';
            $totalWeight = (float) max(1, $headers->count());
        }

        $docsData = [];
        $allocatedSum = 0.0;
        $lastIdx = $headers->count() - 1;

        foreach ($headers as $idx => $hdr) {
            $docDetail = $this->getPackagingDataForHpp((int) $hdr->pack_id);
            $docWipKg = round(max(0.0, (float) ($wipKgMap[$hdr->pack_id] ?? 0)), 4);
            $myWeight = $weightBasis === 'WIP_KG'
                ? $docWipKg
                : ($weightBasis === 'KARTON' ? max(0.0, (float) $hdr->hasil_karton_qty) : 1.0);

            $ratio = $totalWeight > 0 ? ($myWeight / $totalWeight) : (1.0 / max(1, $headers->count()));
            $sharePct = round($ratio * 100, 2);

            if ($idx === $lastIdx) {
                $allocWage = max(0.0, round($dailyTotalWage - $allocatedSum, 2));
            } else {
                $allocWage = round($dailyTotalWage * $ratio, 2);
                $allocatedSum += $allocWage;
            }

            $totalBiayaDoc = round((float) $docDetail['total_biaya_wip'] + (float) $docDetail['total_biaya_kemasan'] + $allocWage + (float) ($docDetail['total_biaya_lain'] ?? 0), 2);
            $ktn = (float) $docDetail['hasil_karton_qty'];
            $pcs = (float) $docDetail['hasil_pcs_qty'];

            $docDetail['wip_kg'] = $docWipKg;
            $docDetail['share_pct'] = $sharePct;
            $docDetail['weight_value'] = $myWeight;
            $docDetail['total_biaya_tenaga_kerja'] = $allocWage;
            $docDetail['total_biaya_produksi'] = $totalBiayaDoc;
            $docDetail['hpp_per_karton'] = $ktn > 0 ? round($totalBiayaDoc / $ktn, 4) : 0;
            $docDetail['hpp_per_pcs'] = $pcs > 0 ? round($totalBiayaDoc / $pcs, 4) : 0;

            $docsData[] = $docDetail;
        }

        $entLabel = $entityCd === 'BMB'
            ? 'CV Berkah Mandiri Bersama (BMB)'
            : 'PT Mirasa Food Industry (MFI)';

        return [
            'session' => [
                'session_key'      => "{$tglStr}|{$entityCd}",
                'pack_tgl'         => $tglStr,
                'tgl_formatted'    => Carbon::parse($tglStr)->locale('id')->isoFormat('dddd, D MMMM Y'),
                'entity_cd'        => $entityCd,
                'entity_label'     => $entLabel,
                'docs_count'       => count($docsData),
                'total_karton'     => $totalKartonAll,
                'total_pcs'        => $totalPcsAll,
                'total_wip_kg'     => $totalWipKgAll,
                'weight_basis'     => $weightBasis,
                'total_weight'     => $totalWeight,
                'daily_personil'   => $dailyPersonil,
                'daily_total_wage' => $dailyTotalWage,
                'is_labor_synced'  => $isLaborSynced,
                'labor_source'     => $isLaborSynced ? 'Modul Presensi Karyawan' : 'Belum Ada Presensi Packing',
            ],
            'pending_guard' => $this->getPendingDocumentsGuard($tglStr, $entityCd),
            'docs'          => $docsData,
        ];
    }

    /**
     * Finalisasi serentak seluruh dokumen HPP Pengemasan pada 1 tanggal & entitas.
     */
    public function storeDailyPackagingHppCalculation(string $packTgl, string $entityCd, array $data, ?string $userName = null): array
    {
        $entityCd = strtoupper(trim($entityCd ?: 'MFI'));
        $tglStr = Carbon::parse($packTgl)->toDateString();

        return DB::transaction(function () use ($tglStr, $entityCd, $data, $userName) {
            $guard = $this->getPendingDocumentsGuard($tglStr, $entityCd);
            if ($guard['has_hard_block']) {
                $opNos = collect($guard['pending_operator'])->pluck('laporan_no')->implode(', ');
                $pckNos = collect($guard['pending_packaging'])->pluck('pack_no')->implode(', ');
                $parts = [];
                if ($opNos !== '') $parts[] = "Laporan Operator belum diproses ({$opNos})";
                if ($pckNos !== '') $parts[] = "Dokumen Pengemasan belum diverifikasi ({$pckNos})";
                throw new Exception("Finalisasi harian ditahan: masih terdapat " . implode(' dan ', $parts) . " pada tanggal {$tglStr}.");
            }

            if ($guard['has_bppb_warning'] && empty($data['confirm_pending_bppb'])) {
                $bppbNos = collect($guard['pending_bppb'])->pluck('pakai_no')->implode(', ');
                throw new Exception("Masih terdapat Pemakaian Bahan Kemas ({$bppbNos}) pada tanggal {$tglStr} yang belum memiliki hasil kemas. Centang konfirmasi jika bahan tersebut memang dikemas di hari lain.");
            }

            $submittedDocs = $data['docs'] ?? [];
            if (empty($submittedDocs) || !is_array($submittedDocs)) {
                throw new Exception("Tidak ada dokumen pengemasan yang dikirim untuk difinalisasi.");
            }

            $dailyPersonil = max(0, (int) ($data['jumlah_personil_harian'] ?? 0));
            $dailyWage = max(0.0, round((float) ($data['total_biaya_tenaga_kerja_harian'] ?? 0), 2));

            $packIds = collect($submittedDocs)->pluck('pack_id')->map(fn ($id) => (int) $id)->filter()->values()->all();
            $headers = DatPackagingHdr::whereIn('pack_id', $packIds)
                ->where('deleted_st', false)
                ->where('status_cd', 'POSTED')
                ->get()
                ->keyBy('pack_id');

            if ($headers->isEmpty()) {
                throw new Exception("Dokumen pengemasan target tidak ditemukan atau belum berstatus POSTED.");
            }

            $wipKgMap = $this->getWipKgMapForPackIds($headers->keys()->all());
            $totalWipKg = round((float) $headers->sum(fn ($h) => max(0.0, (float) ($wipKgMap[$h->pack_id] ?? 0))), 4);
            $totalKtn = (float) $headers->sum(fn ($h) => max(0.0, (float) $h->hasil_karton_qty));
            $basis = $totalWipKg > 0 ? 'WIP_KG' : ($totalKtn > 0 ? 'KARTON' : 'MERATA');
            $totalW = $basis === 'WIP_KG' ? $totalWipKg : ($basis === 'KARTON' ? $totalKtn : (float) $headers->count());

            $results = [];
            $allocSum = 0.0;
            $docCount = count($submittedDocs);
            $idx = 0;

            foreach ($submittedDocs as $docInput) {
                $pid = (int) ($docInput['pack_id'] ?? 0);
                $hdr = $headers->get($pid);
                if (!$hdr) {
                    continue;
                }

                $w = $basis === 'WIP_KG'
                    ? max(0.0, (float) ($wipKgMap[$pid] ?? 0))
                    : ($basis === 'KARTON' ? max(0.0, (float) $hdr->hasil_karton_qty) : 1.0);
                $ratio = $totalW > 0 ? ($w / $totalW) : (1.0 / max(1, $headers->count()));

                if ($idx === $docCount - 1) {
                    $docWage = max(0.0, round($dailyWage - $allocSum, 2));
                } else {
                    $docWage = round($dailyWage * $ratio, 2);
                    $allocSum += $docWage;
                }
                $idx++;

                $payload = [
                    'wip_items'                => $docInput['wip_items'] ?? [],
                    'kemasan_items'            => $docInput['kemasan_items'] ?? [],
                    'total_biaya_wip'          => $docInput['total_biaya_wip'] ?? 0,
                    'total_biaya_kemasan'      => $docInput['total_biaya_kemasan'] ?? 0,
                    'jumlah_personil'          => $dailyPersonil,
                    'total_biaya_tenaga_kerja' => $docWage,
                    'total_biaya_lain'         => $docInput['total_biaya_lain'] ?? 0,
                    'catatan_txt'              => $data['catatan_txt'] ?? null,
                    'auto_rebalance_btkl'      => false,
                ];

                $results[] = $this->storePackagingHppCalculation($pid, $payload, $userName);
            }

            return $results;
        });
    }

    /**
     * Mengambil data lengkap dokumen catatan hasil pengemasan untuk ditarik ke Lembar Kalkulasi HPP.
     */
    public function getPackagingDataForHpp(int $id): array
    {
        $header = DatPackagingHdr::with([
            'barangJadi.satuanDasar',
            'gudang',
            'details.barang.satuanDasar',
            'details.barang.jenisBarang',
            'produksi.details.barang'
        ])
            ->where('deleted_st', false)
            ->findOrFail($id);

        // 1. Ekstraksi Informasi Curah WIP & Nilai HPP Produksi (Spesifik per varian barang WIP)
        $wipItems = [];
        $totalWipNilai = 0;
        $prod = $header->produksi;

        foreach ($header->details as $dtl) {
            if ($dtl->deleted_st) continue;
            if (strtoupper($dtl->kategori_bahan) === 'WIP') {
                $variantHpp = 0;

                // Prioritas 1: Ambil HPP Satuan spesifik dari varian barang di SPK Produksi (Output WIP)
                if ($prod && $prod->details) {
                    $matchedOutput = $prod->details->first(function ($o) use ($dtl) {
                        return (int) $o->barang_id === (int) $dtl->barang_id 
                            && (!$dtl->batch_no || $o->batch_no === $dtl->batch_no);
                    }) ?? $prod->details->first(function ($o) use ($dtl) {
                        return (int) $o->barang_id === (int) $dtl->barang_id;
                    });

                    if ($matchedOutput && (float) $matchedOutput->hpp_satuan > 0) {
                        $variantHpp = (float) $matchedOutput->hpp_satuan;
                    }
                }

                // Prioritas 2: Nilai harga_satuan yang sudah tersimpan di rincian fisik (hanya jika tidak tertaut ke SPK yang belum final)
                if ($variantHpp <= 0 && (!$prod || (bool) $prod->is_hpp_final) && (float) $dtl->harga_satuan > 0) {
                    $variantHpp = (float) $dtl->harga_satuan;
                }

                // Prioritas 3: Rata-rata global SPK Produksi
                if ($variantHpp <= 0 && $prod && (float) $prod->hpp_per_kg > 0) {
                    $variantHpp = (float) $prod->hpp_per_kg;
                }

                // Prioritas 4: Tidak ada fallback dummy — biarkan 0 jika HPP Olahan Dapur belum difinalisasi

                $hargaSatuan = $variantHpp;
                $subtotal = round((float) $dtl->qty_aktual * $hargaSatuan, 2);
                $wipItems[] = [
                    'packdtl_id'   => $dtl->packdtl_id,
                    'barang_id'    => $dtl->barang_id,
                    'barang_cd'    => $dtl->barang?->barang_cd ?? 'WIP',
                    'barang_nm'    => $dtl->barang?->barang_nm ?? 'Keripik Curah WIP',
                    'batch_no'     => $dtl->batch_no ?: ($header->batch_no ?? '-'),
                    'qty_aktual'   => (float) $dtl->qty_aktual,
                    'satuan_cd'    => $dtl->satuan_cd ?? 'KG',
                    'harga_satuan' => $hargaSatuan,
                    'subtotal'     => $subtotal,
                ];
                $totalWipNilai += $subtotal;
            }
        }

        // 2. Ekstraksi Bahan Kemasan (BOM Kemas) — Prioritas harga dari Pembelian Aktual, baru fallback Master Barang
        $kemasanItems = [];
        $totalKemasanNilai = 0;
        foreach ($header->details as $dtl) {
            if ($dtl->deleted_st) continue;
            if (strtoupper($dtl->kategori_bahan) !== 'WIP') {
                $hargaSatuan = (float) $dtl->harga_satuan;
                $priceSource = $hargaSatuan > 0 ? 'Pembelian / Stok Batch' : 'Belum Ada Harga';

                if ($hargaSatuan <= 0 && $dtl->barang_id) {
                    // Prioritas 1: Harga batch stok gudang (utamakan batch_no spesifik jika ada)
                    $batchQuery = \App\Models\Gudang\DatStokBatch::where('barang_id', $dtl->barang_id)
                        ->where('deleted_st', false)
                        ->where('harga_satuan', '>', 0);
                    if (!empty($dtl->batch_no)) {
                        $batchPrice = (clone $batchQuery)->where('batch_no', $dtl->batch_no)->orderByDesc('stok_id')->value('harga_satuan')
                            ?? $batchQuery->orderByDesc('stok_id')->value('harga_satuan');
                    } else {
                        $batchPrice = $batchQuery->orderByDesc('stok_id')->value('harga_satuan');
                    }

                    if ((float) $batchPrice > 0) {
                        $hargaSatuan = (float) $batchPrice;
                        $priceSource = 'Pembelian / Stok Batch';
                    } else {
                        // Prioritas 2: Harga netto dari Penerimaan Pembelian terakhir (DatTerimaDtl)
                        $terimaPrice = \App\Models\Gudang\DatTerimaDtl::where('barang_id', $dtl->barang_id)
                            ->where('harga_netto', '>', 0)
                            ->whereHas('header', fn ($q) => $q->where('deleted_st', false))
                            ->orderByDesc('terimadtl_id')
                            ->value('harga_netto');

                        if ((float) $terimaPrice > 0) {
                            $hargaSatuan = (float) $terimaPrice;
                            $priceSource = 'Pembelian Terakhir';
                        } elseif ((float) ($dtl->barang?->harga_beli_standar ?? 0) > 0) {
                            // Prioritas 3: Fallback harga beli standar di Master Barang
                            $hargaSatuan = (float) $dtl->barang->harga_beli_standar;
                            $priceSource = 'Master Barang';
                        }
                    }
                }

                $subtotal = (float) ($dtl->subtotal_nilai > 0 ? $dtl->subtotal_nilai : round((float) $dtl->qty_aktual * $hargaSatuan, 2));
                $kemasanItems[] = [
                    'packdtl_id'     => $dtl->packdtl_id,
                    'barang_id'      => $dtl->barang_id,
                    'barang_cd'      => $dtl->barang?->barang_cd ?? '-',
                    'barang_nm'      => $dtl->barang?->barang_nm ?? 'Bahan Kemasan',
                    'batch_no'       => $dtl->batch_no ?: '-',
                    'kategori_bahan' => $dtl->kategori_bahan,
                    'qty_aktual'     => (float) $dtl->qty_aktual,
                    'satuan_cd'      => $dtl->satuan_cd ?? ($dtl->barang?->satuanDasar?->satuan_cd ?? 'PCS'),
                    'harga_satuan'   => $hargaSatuan,
                    'price_source'   => $priceSource,
                    'is_price_locked' => $hargaSatuan > 0,
                    'subtotal'       => $subtotal,
                ];
                $totalKemasanNilai += $subtotal;
            }
        }

        // 3. Tarik Biaya Tenaga Kerja Langsung (BTKL Kemas) dari Modul Absensi / Karyawan
        //    dengan alokasi proporsional & proteksi sisa kuota harian agar tidak dobel
        $packTglStr = Carbon::parse($header->pack_tgl)->toDateString();
        $laborData = app(\App\Services\Produksi\ProduksiService::class)->getLaborDataFromKaryawan($packTglStr, 'Langsung Packing');
        $laborAlloc = $this->calculateDailyPackingLaborAllocation($header, $laborData);

        if ($header->is_hpp_final) {
            $jmlPersonil = (int) ($header->jumlah_personil > 0 ? $header->jumlah_personil : $laborAlloc['daily_personil']);
            $totalUpahTk = (float) $header->total_biaya_tenaga_kerja;
        } else {
            $jmlPersonil = (int) ($laborAlloc['daily_personil'] > 0 ? $laborAlloc['daily_personil'] : ($header->jumlah_personil ?: 0));
            $totalUpahTk = $laborAlloc['is_synced'] && $laborAlloc['daily_total_wage'] > 0
                ? (float) $laborAlloc['allocated_wage']
                : (float) ($header->total_biaya_tenaga_kerja > 0 ? $header->total_biaya_tenaga_kerja : 0);
        }

        // 4. Kalkulasi Rekapitulasi Biaya & HPP
        $biayaLain = (float) ($header->total_biaya_lain ?? 0);
        $totalBiaya = round($totalWipNilai + $totalKemasanNilai + $totalUpahTk + $biayaLain, 2);

        $hasilKarton = (float) $header->hasil_karton_qty;
        $hasilPcs = (float) $header->hasil_pcs_qty;

        $hppKarton = $hasilKarton > 0 ? round($totalBiaya / $hasilKarton, 4) : 0;
        $hppPcs = $hasilPcs > 0 ? round($totalBiaya / $hasilPcs, 4) : 0;

        return [
            'pack_id'                   => $header->pack_id,
            'pack_no'                   => $header->pack_no,
            'pack_tgl'                  => $packTglStr,
            'pack_tgl_formatted'        => Carbon::parse($header->pack_tgl)->locale('id')->isoFormat('dddd, D MMMM Y'),
            'shift'                     => $header->shift ?? 'A',
            'operator_nama'             => $header->operator_nama ?? '-',
            'karyawan_id'               => $header->karyawan_id,
            'gudang_id'                 => $header->gudang_id,
            'gudang_nm'                 => $header->gudang?->gudang_nm ?? 'Gudang Hasil Produksi (FG)',
            'entity_cd'                 => MstGudang::resolvePackagingEntityCode($header),
            'barang_jadi_id'            => $header->barang_jadi_id,
            'barang_jadi_cd'            => $header->barangJadi?->barang_cd ?? '-',
            'barang_jadi_nm'            => $header->barangJadi?->barang_nm ?? '-',
            'batch_no'                  => $header->batch_no ?: '-',
            'expired_tgl'               => $header->expired_tgl ? Carbon::parse($header->expired_tgl)->format('Y-m-d') : null,
            'expired_tgl_formatted'     => $header->expired_tgl ? Carbon::parse($header->expired_tgl)->format('d/m/Y') : '-',
            'target_karton_qty'         => (float) $header->target_karton_qty,
            'hasil_karton_qty'          => $hasilKarton,
            'satuan_hasil'              => strtoupper(trim((string) ($header->satuan_hasil ?: 'KARTON'))),
            'wip_kg'                    => round((float) collect($wipItems)->sum('qty_aktual'), 4),
            'hasil_pcs_qty'             => $hasilPcs,
            'isi_per_karton_pcs'        => (float) ($header->isi_per_karton_pcs ?? 0),
            'gramatur_gr'               => (float) $header->gramatur_gr,
            
            // Info SPK Produksi asal
            'produksi_id'               => $header->produksi_id,
            'produksi_no'               => $header->produksi?->produksi_no ?? '-',
            'produksi_tgl'              => $header->produksi?->produksi_tgl ? Carbon::parse($header->produksi->produksi_tgl)->format('d/m/Y') : '-',
            'hpp_per_kg_wip'            => count($wipItems) > 0 ? (float) $wipItems[0]['harga_satuan'] : (float) ($header->produksi?->hpp_per_kg ?? 0),
            'is_wip_hpp_ready'          => (!$header->produksi || (bool) $header->produksi->is_hpp_final)
                && (count($wipItems) > 0 ? ((float) $wipItems[0]['harga_satuan'] > 0) : ((float) ($header->produksi?->hpp_per_kg ?? 0) > 0)),

            // Rincian WIP & Kemasan
            'wip_items'                 => $wipItems,
            'kemasan_items'             => $kemasanItems,

            // BTKL
            'jumlah_personil'           => $jmlPersonil,
            'total_biaya_tenaga_kerja'  => $totalUpahTk,
            'labor_source'              => (!empty($laborData['tk_langsung_org']) || !empty($laborData['jumlah_karyawan'])) ? 'Modul Presensi Karyawan' : 'Input Standar Shift',
            'labor_karyawan_list'       => $laborData['karyawan_list'] ?? [],
            'labor_sync'                => $laborData,
            'labor_allocation'          => $laborAlloc,

            // Biaya Lain & Ringkasan
            'total_biaya_wip'           => $totalWipNilai,
            'total_biaya_kemasan'       => $totalKemasanNilai,
            'total_biaya_lain'          => $biayaLain,
            'total_biaya_produksi'      => $totalBiaya,
            'hpp_per_karton'            => $hppKarton,
            'hpp_per_pcs'               => $hppPcs,
            'is_hpp_final'              => (bool) $header->is_hpp_final,
        ];
    }

    /**
     * Menghitung alokasi proporsional & sisa kuota harian BTKL Kemas (Langsung Packing)
     * agar multi-dokumen di tanggal & entitas yang sama tidak menghitung dobel upah harian.
     */
    public function calculateDailyPackingLaborAllocation(DatPackagingHdr $header, ?array $laborData = null): array
    {
        $packTglStr = Carbon::parse($header->pack_tgl)->toDateString();
        $entityCd = MstGudang::resolvePackagingEntityCode($header);

        if ($laborData === null) {
            $laborData = app(\App\Services\Produksi\ProduksiService::class)
                ->getLaborDataFromKaryawan($packTglStr, 'Langsung Packing');
        }

        $dailyPersonil = (int) ($laborData['tk_langsung_org'] ?? $laborData['tk_jumlah_org'] ?? 0);
        $dailyTotalWage = round((float) ($laborData['tk_langsung_nilai'] ?? $laborData['tk_total_nilai'] ?? 0), 2);
        $isSynced = !empty($laborData['is_synced']) && $dailyTotalWage > 0;

        $sameDayDocs = DatPackagingHdr::with('gudang')
            ->whereDate('pack_tgl', $packTglStr)
            ->where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->get()
            ->filter(fn ($doc) => MstGudang::resolvePackagingEntityCode($doc) === $entityCd)
            ->values();

        $otherFinalized = $sameDayDocs->filter(
            fn ($doc) => (bool) $doc->is_hpp_final && (int) $doc->pack_id !== (int) $header->pack_id
        );
        $usedFinalizedWage = round((float) $otherFinalized->sum('total_biaya_tenaga_kerja'), 2);
        $remainingQuota = max(0.0, round($dailyTotalWage - $usedFinalizedWage, 2));

        $unfinalizedPool = $sameDayDocs->filter(
            fn ($doc) => !(bool) $doc->is_hpp_final || (int) $doc->pack_id === (int) $header->pack_id
        )->values();

        if ($unfinalizedPool->isEmpty()) {
            $unfinalizedPool = collect([$header]);
        }

        $wipKgMap = $this->getWipKgMapForPackIds($sameDayDocs->pluck('pack_id')->all());
        $myWipKg = max(0.0, (float) ($wipKgMap[$header->pack_id] ?? 0));
        $totalWipKgPool = round((float) $unfinalizedPool->sum(fn ($doc) => max(0.0, (float) ($wipKgMap[$doc->pack_id] ?? 0))), 4);
        $totalKartonPool = (float) $unfinalizedPool->sum(fn ($doc) => max(0.0, (float) $doc->hasil_karton_qty));

        if ($totalWipKgPool > 0) {
            $weightBasis = 'WIP_KG';
            $totalWeight = $totalWipKgPool;
            $myWeight = $myWipKg;
        } elseif ($totalKartonPool > 0) {
            $weightBasis = 'KARTON';
            $totalWeight = $totalKartonPool;
            $myWeight = max(0.0, (float) $header->hasil_karton_qty);
        } else {
            $weightBasis = 'MERATA';
            $totalWeight = (float) max(1, $unfinalizedPool->count());
            $myWeight = 1.0;
        }

        $shareRatio = $totalWeight > 0 ? ($myWeight / $totalWeight) : 1.0;
        $sharePct = round($shareRatio * 100, 2);
        $allocatedWage = $isSynced ? round($remainingQuota * $shareRatio, 2) : 0.0;

        // Hitung porsi adil jika seluruh dokumen POSTED di tanggal ini dibagi ulang bersama (Auto-Rebalance)
        $allWipKgPool = round((float) $sameDayDocs->sum(fn ($doc) => max(0.0, (float) ($wipKgMap[$doc->pack_id] ?? 0))), 4);
        $allKartonPool = (float) $sameDayDocs->sum(fn ($doc) => max(0.0, (float) $doc->hasil_karton_qty));
        if ($allWipKgPool > 0) {
            $allTotalWeight = $allWipKgPool;
            $allMyWeight = $myWipKg;
        } elseif ($allKartonPool > 0) {
            $allTotalWeight = $allKartonPool;
            $allMyWeight = max(0.0, (float) $header->hasil_karton_qty);
        } else {
            $allTotalWeight = (float) max(1, $sameDayDocs->count());
            $allMyWeight = 1.0;
        }
        $fullDayRatio = $allTotalWeight > 0 ? ($allMyWeight / $allTotalWeight) : 1.0;
        $fullDaySharePct = round($fullDayRatio * 100, 2);
        $fullDayAllocatedWage = $isSynced ? round($dailyTotalWage * $fullDayRatio, 2) : 0.0;
        $canRebalance = $isSynced
            && !(bool) $header->is_hpp_final
            && $otherFinalized->isNotEmpty()
            && $usedFinalizedWage > 0
            && $fullDayAllocatedWage > $allocatedWage;

        return [
            'pack_tgl'                 => $packTglStr,
            'entity_cd'                => $entityCd,
            'is_synced'                => $isSynced,
            'daily_personil'           => $dailyPersonil,
            'daily_total_wage'         => $dailyTotalWage,
            'used_finalized_wage'      => $usedFinalizedWage,
            'remaining_quota'          => $remainingQuota,
            'total_docs_same_day'      => $sameDayDocs->count(),
            'finalized_docs_count'     => $otherFinalized->count(),
            'unfinalized_docs_count'   => $unfinalizedPool->count(),
            'weight_basis'             => $weightBasis,
            'my_weight'                => round($myWeight, 2),
            'total_unfinalized_weight' => round($totalWeight, 2),
            'share_pct'                => $sharePct,
            'allocated_wage'           => $allocatedWage,
            'full_day_share_pct'       => $fullDaySharePct,
            'full_day_allocated_wage'  => $fullDayAllocatedWage,
            'can_rebalance'            => $canRebalance,
            'is_hpp_final'             => (bool) $header->is_hpp_final,
        ];
    }

    /**
     * Menyimpan dan memfinalkan hasil kalkulasi HPP Pengemasan oleh Costing / Keuangan.
     */
    public function storePackagingHppCalculation(int $packId, array $data, ?string $userName = null, bool $syncJournal = true): DatPackagingHdr
    {
        return DB::transaction(function () use ($packId, $data, $userName, $syncJournal) {
            $header = DatPackagingHdr::with(['details', 'barangJadi', 'produksi'])->findOrFail($packId);

            if ($header->status_cd === 'VOID') {
                throw new Exception("Dokumen {$header->pack_no} telah dibatalkan (VOID) dan tidak dapat dikalkulasi HPP.");
            }

            // Proteksi: pastikan HPP Olahan Dapur (WIP) sudah difinalisasi jika menggunakan bahan WIP
            $hasWipDtl = $header->details->contains(fn ($d) => !$d->deleted_st && strtoupper((string) $d->kategori_bahan) === 'WIP');
            if ($hasWipDtl) {
                if ($header->produksi && !(bool) $header->produksi->is_hpp_final) {
                    $spkNo = $header->produksi->produksi_no ?? '-';
                    throw new Exception("HPP Olahan Dapur (WIP) pada SPK {$spkNo} belum difinalisasi. Harap hitung & finalkan HPP Produksi terlebih dahulu sebelum memfinalkan HPP Pengemasan.");
                }
                $inputWipItems = $data['wip_items'] ?? [];
                $allWipPositive = true;
                foreach ($header->details as $dtl) {
                    if ($dtl->deleted_st || strtoupper((string) $dtl->kategori_bahan) !== 'WIP') {
                        continue;
                    }
                    $hVal = isset($inputWipItems[$dtl->packdtl_id]['harga_satuan'])
                        ? (float) $inputWipItems[$dtl->packdtl_id]['harga_satuan']
                        : (float) $dtl->harga_satuan;
                    if ($hVal <= 0) {
                        $allWipPositive = false;
                        break;
                    }
                }
                if (!$allWipPositive) {
                    $spkNo = $header->produksi?->produksi_no ?? '-';
                    throw new Exception("HPP Olahan Dapur (WIP) pada SPK {$spkNo} belum difinalisasi (harga curah WIP masih Rp 0). Harap hitung HPP Produksi terlebih dahulu sebelum memfinalkan HPP Pengemasan.");
                }
            }

            $user = $userName ?? auth()->user()?->name ?? 'System';

            // 1. Update harga dan subtotal komponen WIP jika dikoreksi
            $totalWip = 0;
            if (!empty($data['wip_items']) && is_array($data['wip_items'])) {
                foreach ($data['wip_items'] as $dtlId => $row) {
                    $targetId = (int) ($row['packdtl_id'] ?? $dtlId);
                    $dtl = $header->details->where('packdtl_id', $targetId)->first();
                    if ($dtl) {
                        $harga = (float) ($row['harga_satuan'] ?? $dtl->harga_satuan);
                        $qty = (float) $dtl->qty_aktual;
                        $subtotal = round($qty * $harga, 2);
                        $dtl->harga_satuan = $harga;
                        $dtl->subtotal_nilai = $subtotal;
                        $dtl->updated_by = $user;
                        $dtl->save();
                        $totalWip += $subtotal;
                    }
                }
            }
            if ($totalWip <= 0) {
                $totalWip = (float) ($data['total_biaya_wip'] ?? $header->total_biaya_wip);
            }

            // 2. Update komponen Kemasan jika dikoreksi
            $totalKemasan = 0;
            if (isset($data['kemasan_items']) && is_array($data['kemasan_items'])) {
                foreach ($data['kemasan_items'] as $dtlId => $row) {
                    $dtl = $header->details->where('packdtl_id', $dtlId)->first();
                    if ($dtl) {
                        $harga = (float) ($row['harga_satuan'] ?? $dtl->harga_satuan);
                        $qty = (float) $dtl->qty_aktual;
                        $subtotal = round($qty * $harga, 2);
                        $dtl->harga_satuan = $harga;
                        $dtl->subtotal_nilai = $subtotal;
                        $dtl->updated_by = $user;
                        $dtl->save();
                        $totalKemasan += $subtotal;
                    }
                }
            } else {
                $totalKemasan = (float) ($data['total_biaya_kemasan'] ?? $header->total_biaya_kemasan);
            }

            // 3. Update BTKL Kemas (serta Auto-Rebalance kuota harian jika diminta)
            $jmlPersonil = isset($data['jumlah_personil']) ? (int) $data['jumlah_personil'] : (int) $header->jumlah_personil;
            $totalUpahTk = isset($data['total_biaya_tenaga_kerja']) ? round((float) $data['total_biaya_tenaga_kerja'], 2) : (float) $header->total_biaya_tenaga_kerja;
            $totalLain = isset($data['total_biaya_lain']) ? round((float) $data['total_biaya_lain'], 2) : (float) $header->total_biaya_lain;

            if (!empty($data['auto_rebalance_btkl'])) {
                $alloc = $this->calculateDailyPackingLaborAllocation($header);
                if (!empty($alloc['is_synced']) && (float) $alloc['daily_total_wage'] > 0) {
                    $packTglStr = $alloc['pack_tgl'];
                    $entityCd = $alloc['entity_cd'];
                    $dailyTotalWage = (float) $alloc['daily_total_wage'];

                    $balanceDocs = DatPackagingHdr::with('gudang')
                        ->whereDate('pack_tgl', $packTglStr)
                        ->where('deleted_st', false)
                        ->where('status_cd', 'POSTED')
                        ->get()
                        ->filter(fn ($doc) => MstGudang::resolvePackagingEntityCode($doc) === $entityCd
                            && ((bool) $doc->is_hpp_final || (int) $doc->pack_id === (int) $header->pack_id))
                        ->values();

                    if ($balanceDocs->count() > 1) {
                        $allPcs = (float) $balanceDocs->sum(fn ($doc) => max(0.0, (float) $doc->hasil_pcs_qty));
                        $allKtn = (float) $balanceDocs->sum(fn ($doc) => max(0.0, (float) $doc->hasil_karton_qty));
                        $useBasis = $allPcs > 0 ? 'PCS' : ($allKtn > 0 ? 'KARTON' : 'MERATA');
                        $totalW = $useBasis === 'PCS' ? $allPcs : ($useBasis === 'KARTON' ? $allKtn : (float) $balanceDocs->count());

                        $sumOtherAdjusted = 0.0;
                        foreach ($balanceDocs as $bDoc) {
                            if ((int) $bDoc->pack_id === (int) $header->pack_id) {
                                continue;
                            }
                            $docW = $useBasis === 'PCS'
                                ? max(0.0, (float) $bDoc->hasil_pcs_qty)
                                : ($useBasis === 'KARTON' ? max(0.0, (float) $bDoc->hasil_karton_qty) : 1.0);
                            $newOtherWage = $totalW > 0 ? round($dailyTotalWage * ($docW / $totalW), 2) : 0.0;
                            $sumOtherAdjusted += $newOtherWage;

                            if (abs($newOtherWage - (float) $bDoc->total_biaya_tenaga_kerja) >= 1.0) {
                                $this->adjustPackagingHpp((int) $bDoc->pack_id, [
                                    'total_biaya_tenaga_kerja' => $newOtherWage,
                                    'alasan_txt'               => "Penyesuaian pembagian upah harian otomatis akibat finalisasi {$header->pack_no}.",
                                    'no_referensi_txt'         => $header->pack_no,
                                ], $user);
                            }
                        }
                        $totalUpahTk = max(0.0, round($dailyTotalWage - $sumOtherAdjusted, 2));
                    }
                }
            }

            // 4. Kalkulasi Total Biaya & HPP
            $totalBiaya = round($totalWip + $totalKemasan + $totalUpahTk + $totalLain, 2);
            $hasilKarton = (float) $header->hasil_karton_qty;
            $hasilPcs = (float) $header->hasil_pcs_qty;

            $hppKarton = $hasilKarton > 0 ? round($totalBiaya / $hasilKarton, 4) : 0;
            $hppPcs = $hasilPcs > 0 ? round($totalBiaya / $hasilPcs, 4) : 0;

            // 5. Simpan ke Header
            $header->total_biaya_wip = $totalWip;
            $header->total_biaya_kemasan = $totalKemasan;
            $header->jumlah_personil = $jmlPersonil;
            $header->total_biaya_tenaga_kerja = $totalUpahTk;
            $header->total_biaya_lain = $totalLain;
            $header->total_biaya_produksi = $totalBiaya;
            $header->hpp_per_karton = $hppKarton;
            $header->hpp_per_pcs = $hppPcs;
            $header->is_hpp_final = true;
            $header->hpp_finalized_at = now();
            $header->hpp_finalized_by = $user;
            if (isset($data['catatan_txt'])) {
                $header->catatan_txt = $data['catatan_txt'];
            }
            $header->updated_by = $user;
            $header->version_no = ($header->version_no ?? 1) + 1;
            $header->save();

            // 6. Sinkronisasi Kartu Stok Batch Gudang FG (terisolasi per gudang/entitas)
            if (!empty($header->batch_no) && $header->barang_jadi_id > 0) {
                DatStokBatch::where('barang_id', $header->barang_jadi_id)
                    ->where('batch_no', $header->batch_no)
                    ->when($header->gudang_id, fn ($q) => $q->where('gudang_id', $header->gudang_id))
                    ->where('deleted_st', false)
                    ->update([
                        'harga_satuan' => $hppKarton,
                        'updated_by'   => $user,
                    ]);
            }

            // 7. Terbitkan Jurnal Umum Otomatis untuk Biaya Pengemasan & HPP FG
            if ($syncJournal) {
                $this->syncJournalHppFg($header, $user);
            }

            return $header;
        });
    }

    /**
     * Terbitkan atau sinkronkan 1 Jurnal Umum Otomatis (HPP_FG) khusus untuk 1 dokumen pengemasan.
     */
    public function syncJournalHppFg(DatPackagingHdr $header, ?string $userId = null): ?DatJurnalHdr
    {
        $userObj = Auth::user();
        $tglStr = $header->pack_tgl ? Carbon::parse($header->pack_tgl)->toDateString() : date('Y-m-d');
        $entityCd = MstGudang::resolvePackagingEntityCode($header);

        $oldJurnalId = $header->jurnal_id;
        if (!empty($oldJurnalId)) {
            $oldJurnal = DatJurnalHdr::where('jurnal_id', $oldJurnalId)
                ->where('deleted_st', false)
                ->first();

            if ($oldJurnal && !empty($oldJurnal->ref_no)) {
                $usedByOtherDoc = DatPackagingHdr::where('jurnal_id', $oldJurnalId)
                    ->where('pack_id', '!=', $header->pack_id)
                    ->where('deleted_st', false)
                    ->exists();

                if (!$usedByOtherDoc) {
                    $this->jurnalService->batalkanJurnal((string) $oldJurnal->ref_no, $userObj);
                }
            }
        }

        if (!empty($header->pack_no)) {
            $this->jurnalService->batalkanJurnal((string) $header->pack_no, $userObj);
        }

        $biayaWip = round((float) $header->total_biaya_wip, 2);
        $biayaKemasan = round((float) $header->total_biaya_kemasan, 2);
        $biayaTk = round((float) $header->total_biaya_tenaga_kerja, 2);
        $biayaLain = round((float) $header->total_biaya_lain, 2);
        $grandTotal = round($biayaWip + $biayaKemasan + $biayaTk + $biayaLain, 2);

        if ($grandTotal <= 0) {
            if ($header->jurnal_id !== null) {
                $header->update(['jurnal_id' => null]);
            }
            return null;
        }

        $header->loadMissing(['barangJadi']);
        $barangJadiNm = $header->barangJadi?->barang_nm ?? 'Barang Jadi (FG)';
        $tglFormat = Carbon::parse($tglStr)->format('d/m/Y');
        $hasilKartonStr = number_format((float) $header->hasil_karton_qty, 0, ',', '.');
        $hasilPcsStr = number_format((float) $header->hasil_pcs_qty, 0, ',', '.');
        $packNo = (string) ($header->pack_no ?: ('PCK-' . $header->pack_id));

        $keteranganJurnal = $this->pengaturanJurnalService->renderTemplate(
            'HPP_FG_TEMPLATE_KET',
            'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} ({hasil_karton} karton / {hasil_pcs} pcs)',
            [
                'tgl'          => $tglFormat,
                'barang_jadi'  => $barangJadiNm,
                'hasil_karton' => $hasilKartonStr,
                'hasil_pcs'    => $hasilPcsStr,
                'batch_no'     => (string) ($header->batch_no ?: '-'),
                'no_pack'      => $packNo,
                'no_spk'       => $packNo,
                'entitas'      => $entityCd,
                'jml_dok'      => '1',
            ]
        );

        $akunFg = $this->pengaturanJurnalService->getCoaKode('HPP_FG_AKUN_FG', '1151');
        $akunWip = $this->pengaturanJurnalService->getCoaKode('HPP_FG_AKUN_WIP', '1151');
        $akunKemasan = $this->pengaturanJurnalService->getCoaKode('HPP_FG_AKUN_KEMASAN', '1150');
        $akunTk = $this->pengaturanJurnalService->getCoaKode('HPP_FG_AKUN_TENAGA_KERJA', '2102');
        $akunOverhead = $this->pengaturanJurnalService->getCoaKode('HPP_FG_AKUN_OVERHEAD', '2100');

        $entriesMap = [
            'HPP_FG_AKUN_FG' => [
                'kode_akun'  => $akunFg,
                'debet'      => $grandTotal,
                'kredit'     => 0,
                'keterangan' => $keteranganJurnal,
            ],
            'HPP_FG_AKUN_WIP' => ($biayaWip > 0) ? [
                'kode_akun'  => $akunWip,
                'debet'      => 0,
                'kredit'     => $biayaWip,
                'keterangan' => $keteranganJurnal,
            ] : null,
            'HPP_FG_AKUN_KEMASAN' => ($biayaKemasan > 0) ? [
                'kode_akun'  => $akunKemasan,
                'debet'      => 0,
                'kredit'     => $biayaKemasan,
                'keterangan' => $keteranganJurnal,
            ] : null,
            'HPP_FG_AKUN_TENAGA_KERJA' => ($biayaTk > 0) ? [
                'kode_akun'  => $akunTk,
                'debet'      => 0,
                'kredit'     => $biayaTk,
                'keterangan' => $keteranganJurnal,
            ] : null,
            'HPP_FG_AKUN_OVERHEAD' => ($biayaLain > 0) ? [
                'kode_akun'  => $akunOverhead,
                'debet'      => 0,
                'kredit'     => $biayaLain,
                'keterangan' => $keteranganJurnal,
            ] : null,
        ];

        $entries = $this->pengaturanJurnalService->orderEntries('HPP_FG', $entriesMap);
        $refNo = substr($packNo, 0, 50);

        $jurnal = $this->jurnalService->catatJurnal(
            'HPP_FG',
            $tglStr,
            $refNo,
            $header->pack_id,
            $keteranganJurnal,
            $entries,
            $userObj
        );

        $header->update([
            'jurnal_id' => $jurnal->jurnal_id,
        ]);

        return $jurnal;
    }

    /**
     * Hitung jumlah item aktif (saldo > 0) pada Floor Stock Ruang Kemas (Bahan Kemas/Bumbu + Sisa Pack).
     */
    public function getFloorStockBadgeCount(?string $pabrikFilter = null): int
    {
        $entityCode = $this->resolveEntityCodeArg($pabrikFilter);
        $count = 0;

        if (\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')) {
            $hasMatGdg = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id');
            $hasMatBatch = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no');
            $matCols = ['barang_id', 'saldo_akhir'];
            if ($hasMatGdg) {
                $matCols[] = 'gudang_id';
            }
            if ($hasMatBatch) {
                $matCols[] = 'batch_no';
            }
            $matQ = \App\Models\Produksi\DatPackagingMaterialBufferLog::query()
                ->select($matCols)
                ->when($hasMatGdg, fn ($q) => $q->with('gudang:gudang_id,gudang_cd,gudang_nm,entity_cd,active_st,deleted_st'))
                ->orderByDesc('buffer_log_id');
            $this->applyBufferEntityScope($matQ, 'dat_packaging_material_buffer_log', $entityCode);

            $matCount = $matQ->get()
                ->unique(function ($r) use ($hasMatGdg, $hasMatBatch) {
                    $ent = ($hasMatGdg && $r->gudang) ? MstGudang::resolveEntityFilterCode($r->gudang) : 'MFI';
                    $bKey = $hasMatBatch ? (\App\Models\Produksi\DatPackagingMaterialBufferLog::normalizeBatchNo($r->batch_no) ?? '__NO_BATCH__') : '__ALL__';
                    return $ent . ':' . $r->barang_id . ':' . $bKey;
                })
                ->filter(fn ($r) => (float) $r->saldo_akhir > 0.0001)
                ->count();
            $count += $matCount;
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_buffer_log')) {
            $hasPackGdg = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_buffer_log', 'gudang_id');
            $packQ = DatPackagingBufferLog::where('deleted_st', false)
                ->select($hasPackGdg ? ['barang_jadi_id', 'gudang_id', 'saldo_akhir_pack'] : ['barang_jadi_id', 'saldo_akhir_pack'])
                ->when($hasPackGdg, fn ($q) => $q->with('gudang:gudang_id,gudang_cd,gudang_nm,entity_cd,active_st,deleted_st'))
                ->orderByDesc('buffer_id');
            $this->applyBufferEntityScope($packQ, 'dat_packaging_buffer_log', $entityCode);

            $packCount = $packQ->get()
                ->unique(function ($r) use ($hasPackGdg) {
                    $ent = ($hasPackGdg && $r->gudang) ? MstGudang::resolveEntityFilterCode($r->gudang) : 'MFI';
                    return $ent . ':' . $r->barang_jadi_id;
                })
                ->filter(fn ($r) => (float) $r->saldo_akhir_pack > 0.0001)
                ->count();
            $count += $packCount;
        }

        return $count;
    }

    /**
     * Ringkasan lengkap Floor Stock Ruang Kemas (Sisa Bahan Kemas/Bumbu dari BPPB + Sisa Eceran Pack FG).
     */
    public function getFloorStockSummary(
        ?string $search = null,
        ?string $saldoStatus = null,
        ?string $pabrikFilter = null,
        ?string $tglDari = null,
        ?string $tglSampai = null
    ): array {
        $searchTrim = mb_strtolower(trim((string) $search));
        $saldoFilter = strtoupper(trim((string) $saldoStatus));
        $entityCode = $this->resolveEntityCodeArg($pabrikFilter);
        $dariClean = trim((string) ($tglDari ?? ''));
        $sampaiClean = trim((string) ($tglSampai ?? ''));

        $materials = collect();
        $totalMaterialLogs = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')) {
            $hasMatGdg = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id');
            $hasMatBatch = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no');
            $matQ = \App\Models\Produksi\DatPackagingMaterialBufferLog::with([
                'barang.satuanDasar',
                'barang.jenisBarang',
                'gudang',
                'pakai',
                'packaging',
            ])->orderByDesc('buffer_log_id');
            $this->applyBufferEntityScope($matQ, 'dat_packaging_material_buffer_log', $entityCode);
            $allMatLogs = $matQ->get();

            $totalMaterialLogs = $allMatLogs->count();
            $groupedMat = $allMatLogs->groupBy(function ($log) use ($hasMatGdg, $hasMatBatch) {
                $ent = ($hasMatGdg && $log->gudang) ? MstGudang::resolveEntityFilterCode($log->gudang) : 'MFI';
                $bKey = $hasMatBatch ? (\App\Models\Produksi\DatPackagingMaterialBufferLog::normalizeBatchNo($log->batch_no) ?? '__NO_BATCH__') : '__ALL__';
                return $ent . ':' . $log->barang_id . ':' . $bKey;
            });

            // Batch-load detail pemakaian (BPPB) & expired batch untuk info Exp & retur (tanpa N+1)
            $allPakaiIdsForMat = $allMatLogs->pluck('pakai_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
            $pakaiDtlsByBarang = !empty($allPakaiIdsForMat)
                ? \App\Models\Gudang\DatPakaiDtl::with('header')
                    ->whereIn('pakai_id', $allPakaiIdsForMat)
                    ->where('deleted_st', false)
                    ->whereNotNull('batch_no')
                    ->where('batch_no', '!=', '')
                    ->orderByDesc('pakaidtl_id')
                    ->get()
                    ->groupBy('barang_id')
                : collect();

            $allBatchNosForMat = collect($pakaiDtlsByBarang->flatten()->pluck('batch_no'))
                ->merge($hasMatBatch ? $allMatLogs->pluck('batch_no') : collect())
                ->filter()
                ->map(fn ($b) => trim((string) $b))
                ->unique()
                ->values()
                ->all();
            $allBarangIdsForMat = $allMatLogs->pluck('barang_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
            $stokBatchExpMap = (!empty($allBarangIdsForMat) && !empty($allBatchNosForMat))
                ? \App\Models\Gudang\DatStokBatch::whereIn('barang_id', $allBarangIdsForMat)
                    ->whereIn('batch_no', $allBatchNosForMat)
                    ->where('deleted_st', false)
                    ->get(['barang_id', 'batch_no', 'expired_tgl'])
                    ->keyBy(fn ($sb) => $sb->barang_id . '|' . $sb->batch_no)
                : collect();

            $materials = $groupedMat->map(function ($logs) use ($hasMatGdg, $hasMatBatch, $pakaiDtlsByBarang, $stokBatchExpMap) {
                $latest = $logs->first();
                $brg = $latest->barang;
                $satuan = strtoupper((string) ($latest->satuan_cd ?: ($brg?->satuanDasar?->satuan_cd ?? 'PCS')));
                $saldo = round((float) ($latest->saldo_akhir ?? 0), 4);
                $katNm = $brg?->jenisBarang?->jenis_barang_nm ?? ($brg?->jenisBarang?->jenis_barang_cd ?? 'Bahan Kemas / Penolong');
                $entCd = ($hasMatGdg && $latest->gudang) ? MstGudang::resolveEntityFilterCode($latest->gudang) : 'MFI';
                $rowBatchNo = $hasMatBatch ? \App\Models\Produksi\DatPackagingMaterialBufferLog::normalizeBatchNo($latest->batch_no) : null;

                $latestMeta = $this->formatMaterialBufferRow($latest, $satuan);
                $latestInLog = $logs->first(fn ($l) => strtoupper((string) $l->tipe_transaksi) === 'IN_BPPB') ?? $logs->last();
                $originDateRaw = $latestInLog?->transaksi_tgl ?: $latestInLog?->created_at;
                $originCarbon = $originDateRaw ? \Carbon\Carbon::parse($originDateRaw) : null;
                $umurHari = ($saldo > 0.0001 && $originCarbon)
                    ? (int) $originCarbon->copy()->startOfDay()->diffInDays(now()->startOfDay())
                    : null;
                $originRefNo = $latestInLog?->pakai?->pakai_no ?: '-';
                $originRefUrl = $latestInLog?->pakai
                    ? route('gudang.pemakaian.show', $latestInLog->pakai->pakai_id)
                    : null;
                $originPakaiId = $latestInLog?->pakai_id ? (int) $latestInLog->pakai_id : null;

                $sbRow = $rowBatchNo ? $stokBatchExpMap->get(((int) $latest->barang_id) . '|' . $rowBatchNo) : null;
                $rowExpFmt = ($sbRow && $sbRow->expired_tgl) ? \Carbon\Carbon::parse($sbRow->expired_tgl)->format('d/m/Y') : null;

                // Opsi batch spesifik baris ini (1-to-1 untuk retur presisi)
                $batchOptions = [];
                if ($rowBatchNo !== null) {
                    $batchOptions[] = [
                        'batch_no'    => $rowBatchNo,
                        'pakai_id'    => $originPakaiId,
                        'pakai_no'    => $originRefNo,
                        'pakai_tgl'   => $originCarbon ? $originCarbon->format('d/m/Y') : '-',
                        'expired_tgl' => $rowExpFmt,
                    ];
                } else {
                    $logPakaiIdSet = $logs->pluck('pakai_id')->filter()->map(fn ($id) => (int) $id)->unique()->flip();
                    $seenBatches = [];
                    foreach ($pakaiDtlsByBarang->get((int) $latest->barang_id, collect()) as $pdtl) {
                        if (!$logPakaiIdSet->has((int) $pdtl->pakai_id)) {
                            continue;
                        }
                        $bNo = trim((string) $pdtl->batch_no);
                        if ($bNo === '' || isset($seenBatches[$bNo])) {
                            continue;
                        }
                        $seenBatches[$bNo] = true;
                        $sb = $stokBatchExpMap->get(((int) $latest->barang_id) . '|' . $bNo);
                        $expFmt = ($sb && $sb->expired_tgl) ? \Carbon\Carbon::parse($sb->expired_tgl)->format('d/m/Y') : null;
                        $batchOptions[] = [
                            'batch_no'    => $bNo,
                            'pakai_id'    => (int) $pdtl->pakai_id,
                            'pakai_no'    => (string) ($pdtl->header?->pakai_no ?? '-'),
                            'pakai_tgl'   => $pdtl->header?->pakai_tgl ? \Carbon\Carbon::parse($pdtl->header->pakai_tgl)->format('d/m/Y') : '-',
                            'expired_tgl' => $expFmt,
                        ];
                    }
                }

                return [
                    'barang_id'       => (int) $latest->barang_id,
                    'entity_cd'       => $entCd,
                    'batch_no'        => $rowBatchNo,
                    'expired_tgl'     => $rowExpFmt,
                    'origin_pakai_id' => $originPakaiId,
                    'gudang_nm'       => (string) ($latest->gudang?->gudang_nm ?? $entCd),
                    'barang_cd'       => (string) ($brg?->barang_cd ?? '-'),
                    'barang_nm'       => (string) ($brg?->barang_nm ?? 'Bahan Kemas'),
                    'kategori_nm'     => (string) $katNm,
                    'satuan'          => $satuan,
                    'saldo'           => $saldo,
                    'origin_tgl'      => $originCarbon ? $originCarbon->format('d/m/Y') : '-',
                    'origin_date_iso' => $originCarbon ? $originCarbon->format('Y-m-d') : null,
                    'origin_ref_no'   => $originRefNo,
                    'origin_ref_url'  => $originRefUrl,
                    'umur_hari'       => $umurHari,
                    'last_tgl'        => $latestMeta['tgl'],
                    'last_date_iso'   => $latest->transaksi_tgl ? \Carbon\Carbon::parse($latest->transaksi_tgl)->format('Y-m-d') : null,
                    'last_tipe'       => $latestMeta['tipe_label'],
                    'last_ref_no'     => $latestMeta['ref_no'],
                    'last_ref_url'    => $latestMeta['ref_url'],
                    'last_keterangan' => $latestMeta['keterangan'],
                    'history_count'   => $logs->count(),
                    'batch_options'   => $batchOptions,
                ];
            })->values();
        }

        $activeMaterialCountAll = $materials->filter(fn ($m) => $m['saldo'] > 0.0001)->count();
        $totalMaterialItemsAll = $materials->count();

        if ($searchTrim !== '') {
            $materials = $materials->filter(function ($m) use ($searchTrim) {
                $hay = mb_strtolower($m['barang_cd'] . ' ' . $m['barang_nm'] . ' ' . $m['kategori_nm'] . ' ' . ($m['batch_no'] ?? '') . ' ' . ($m['origin_ref_no'] ?? '') . ' ' . $m['last_ref_no']);
                return str_contains($hay, $searchTrim);
            })->values();
        }
        if ($saldoFilter === 'ADA') {
            $materials = $materials->filter(fn ($m) => $m['saldo'] > 0.0001)->values();
        } elseif ($saldoFilter === 'HABIS') {
            $materials = $materials->filter(fn ($m) => $m['saldo'] <= 0.0001)->values();
        }
        if ($dariClean !== '' || $sampaiClean !== '') {
            $materials = $materials->filter(function ($m) use ($dariClean, $sampaiClean) {
                $dates = array_filter([$m['origin_date_iso'] ?? null, $m['last_date_iso'] ?? null]);
                if (empty($dates)) {
                    return false;
                }
                foreach ($dates as $d) {
                    $okDari = $dariClean === '' || $d >= $dariClean;
                    $okSampai = $sampaiClean === '' || $d <= $sampaiClean;
                    if ($okDari && $okSampai) {
                        return true;
                    }
                }
                return false;
            })->values();
        }

        $materials = $materials->sort(function ($a, $b) {
            $aHas = $a['saldo'] > 0.0001 ? 1 : 0;
            $bHas = $b['saldo'] > 0.0001 ? 1 : 0;
            if ($aHas !== $bHas) return $bHas <=> $aHas;
            $cmpNm = strcmp($a['barang_nm'], $b['barang_nm']);
            if ($cmpNm !== 0) return $cmpNm;
            return strcmp((string) ($a['batch_no'] ?? ''), (string) ($b['batch_no'] ?? ''));
        })->values();

        $packBuffers = collect();
        $totalPackLogs = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_buffer_log')) {
            $hasPackGdg = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_buffer_log', 'gudang_id');
            $packQ = DatPackagingBufferLog::with(['barangJadi', 'gudang', 'packaging'])
                ->where('deleted_st', false)
                ->orderByDesc('buffer_id');
            $this->applyBufferEntityScope($packQ, 'dat_packaging_buffer_log', $entityCode);
            $allPackLogs = $packQ->get();

            $totalPackLogs = $allPackLogs->count();
            $groupedPack = $allPackLogs->groupBy(function ($log) use ($hasPackGdg) {
                $ent = ($hasPackGdg && $log->gudang) ? MstGudang::resolveEntityFilterCode($log->gudang) : 'MFI';
                return $ent . ':' . $log->barang_jadi_id;
            });

            $packBuffers = $groupedPack->map(function ($logs) use ($hasPackGdg) {
                $latest = $logs->first();
                $fg = $latest->barangJadi;
                $saldo = round((float) ($latest->saldo_akhir_pack ?? 0), 4);
                $isiKtn = (int) ($latest->packaging?->isi_per_karton_pcs ?? ($fg?->konversi_qty ?? 0));
                $entCd = ($hasPackGdg && $latest->gudang) ? MstGudang::resolveEntityFilterCode($latest->gudang) : 'MFI';

                $latestMeta = $this->formatPackBufferRow($latest);
                $latestPackIn = $logs->first(fn ($l) => strtoupper((string) $l->tipe_transaksi) === 'IN') ?? $logs->last();
                $packOriginRaw = $latestPackIn?->transaksi_tgl ?: $latestPackIn?->created_at;
                $packOriginCarbon = $packOriginRaw ? \Carbon\Carbon::parse($packOriginRaw) : null;
                $packUmurHari = ($saldo > 0.0001 && $packOriginCarbon)
                    ? (int) $packOriginCarbon->copy()->startOfDay()->diffInDays(now()->startOfDay())
                    : null;

                return [
                    'barang_jadi_id'  => (int) $latest->barang_jadi_id,
                    'entity_cd'       => $entCd,
                    'gudang_nm'       => (string) ($latest->gudang?->gudang_nm ?? $entCd),
                    'barang_cd'       => (string) ($fg?->barang_cd ?? '-'),
                    'barang_nm'       => (string) ($fg?->barang_nm ?? 'Produk Jadi FG'),
                    'isi_per_karton'  => $isiKtn,
                    'saldo_pack'      => $saldo,
                    'origin_tgl'      => $packOriginCarbon ? $packOriginCarbon->format('d/m/Y') : '-',
                    'origin_date_iso' => $packOriginCarbon ? $packOriginCarbon->format('Y-m-d') : null,
                    'umur_hari'       => $packUmurHari,
                    'last_tgl'        => $latestMeta['tgl'],
                    'last_date_iso'   => $latest->transaksi_tgl ? \Carbon\Carbon::parse($latest->transaksi_tgl)->format('Y-m-d') : null,
                    'last_shift'      => (string) ($latest->packaging?->shift ?? '-'),
                    'last_ref_no'     => $latestMeta['ref_no'],
                    'last_ref_url'    => $latestMeta['ref_url'],
                    'last_keterangan' => $latestMeta['keterangan'],
                    'history_count'   => $logs->count(),
                ];
            })->values();
        }

        $activePackItemsAll = $packBuffers->filter(fn ($p) => $p['saldo_pack'] > 0.0001)->count();
        $totalPackSaldoAll = round((float) $packBuffers->sum('saldo_pack'), 2);

        if ($searchTrim !== '') {
            $packBuffers = $packBuffers->filter(function ($p) use ($searchTrim) {
                $hay = mb_strtolower($p['barang_cd'] . ' ' . $p['barang_nm'] . ' ' . $p['last_ref_no']);
                return str_contains($hay, $searchTrim);
            })->values();
        }
        if ($saldoFilter === 'ADA') {
            $packBuffers = $packBuffers->filter(fn ($p) => $p['saldo_pack'] > 0.0001)->values();
        } elseif ($saldoFilter === 'HABIS') {
            $packBuffers = $packBuffers->filter(fn ($p) => $p['saldo_pack'] <= 0.0001)->values();
        }
        if ($dariClean !== '' || $sampaiClean !== '') {
            $packBuffers = $packBuffers->filter(function ($p) use ($dariClean, $sampaiClean) {
                $dates = array_filter([$p['origin_date_iso'] ?? null, $p['last_date_iso'] ?? null]);
                if (empty($dates)) {
                    return false;
                }
                foreach ($dates as $d) {
                    $okDari = $dariClean === '' || $d >= $dariClean;
                    $okSampai = $sampaiClean === '' || $d <= $sampaiClean;
                    if ($okDari && $okSampai) {
                        return true;
                    }
                }
                return false;
            })->values();
        }

        $packBuffers = $packBuffers->sort(function ($a, $b) {
            $aHas = $a['saldo_pack'] > 0.0001 ? 1 : 0;
            $bHas = $b['saldo_pack'] > 0.0001 ? 1 : 0;
            if ($aHas !== $bHas) return $bHas <=> $aHas;
            return strcmp($a['barang_nm'], $b['barang_nm']);
        })->values();

        return [
            'materials'   => $materials,
            'packBuffers' => $packBuffers,
            'metrics'     => [
                'active_material_items' => $activeMaterialCountAll,
                'total_material_items'  => $totalMaterialItemsAll,
                'active_pack_items'     => $activePackItemsAll,
                'total_pack_saldo'      => $totalPackSaldoAll,
                'total_logs'            => $totalMaterialLogs + $totalPackLogs,
            ],
        ];
    }

    /**
     * Format satu baris log buffer bahan kemas / bumbu untuk ringkasan & kartu floor stock.
     */
    private function formatMaterialBufferRow(\App\Models\Produksi\DatPackagingMaterialBufferLog $row, string $fallbackSatuan = 'PCS'): array
    {
        $tp = strtoupper((string) $row->tipe_transaksi);
        $isIn = in_array($tp, ['IN_BPPB', 'VOID_IN'], true);
        $tipeLabel = match ($tp) {
            'IN_BPPB'   => 'Masuk BPPB',
            'OUT_PACK'  => 'Dipakai Packing',
            'OUT_RETUR' => 'Retur ke Gudang',
            'OUT_AFKIR' => 'Afkir / Dihapuskan',
            'VOID_IN'   => 'Batal Packing (Kembali)',
            'VOID_OUT'  => 'Batal BPPB',
            default     => $tp,
        };

        $refNo = '-';
        $refUrl = null;
        if ($row->packaging) {
            $refNo = $row->packaging->pack_no;
            $refUrl = route('produksi.packaging.show', $row->packaging->pack_id);
        } elseif ($row->pakai) {
            $refNo = $row->pakai->pakai_no;
            $refUrl = route('gudang.pemakaian.show', $row->pakai->pakai_id);
        }

        $entCd = $row->relationLoaded('gudang') && $row->gudang
            ? MstGudang::resolveEntityFilterCode($row->gudang)
            : ($row->packaging ? MstGudang::resolvePackagingEntityCode($row->packaging) : 'MFI');

        return [
            'tgl'         => $row->transaksi_tgl ? $row->transaksi_tgl->format('d/m/Y') : '-',
            'created_at'  => $row->created_at ? $row->created_at->format('H:i') : '-',
            'entity_cd'   => $entCd,
            'batch_no'    => \App\Models\Produksi\DatPackagingMaterialBufferLog::normalizeBatchNo($row->batch_no ?? null),
            'tipe_cd'     => $tp,
            'tipe_label'  => $tipeLabel,
            'is_in'       => $isIn,
            'qty'         => (float) $row->qty,
            'saldo_akhir' => (float) $row->saldo_akhir,
            'satuan'      => strtoupper((string) ($row->satuan_cd ?: $fallbackSatuan)),
            'ref_no'      => $refNo,
            'ref_url'     => $refUrl,
            'keterangan'  => (string) ($row->keterangan_txt ?? ''),
            'actor'       => (string) ($row->created_by ?? '-'),
        ];
    }

    /**
     * Format satu baris log sisa eceran pack FG untuk ringkasan & kartu floor stock.
     */
    private function formatPackBufferRow(DatPackagingBufferLog $row): array
    {
        $tp = strtoupper((string) $row->tipe_transaksi);
        $isIn = in_array($tp, ['IN', 'VOID_IN'], true);
        $tipeLabel = match ($tp) {
            'IN'       => 'Sisa Pack Masuk',
            'OUT'      => 'Digabung ke Packing',
            'VOID_IN'  => 'Batal Packing (Kembali)',
            'VOID_OUT' => 'Batal Sisa Pack',
            default    => $tp,
        };

        $refNo = $row->packaging?->pack_no ?? '-';
        $refUrl = $row->packaging ? route('produksi.packaging.show', $row->packaging->pack_id) : null;
        $entCd = $row->relationLoaded('gudang') && $row->gudang
            ? MstGudang::resolveEntityFilterCode($row->gudang)
            : ($row->packaging ? MstGudang::resolvePackagingEntityCode($row->packaging) : 'MFI');

        return [
            'tgl'         => $row->transaksi_tgl ? $row->transaksi_tgl->format('d/m/Y') : '-',
            'created_at'  => $row->created_at ? $row->created_at->format('H:i') : '-',
            'entity_cd'   => $entCd,
            'tipe_cd'     => $tp,
            'tipe_label'  => $tipeLabel,
            'is_in'       => $isIn,
            'qty'         => (float) $row->qty_pack,
            'saldo_akhir' => (float) $row->saldo_akhir_pack,
            'satuan'      => 'PACK',
            'ref_no'      => $refNo,
            'ref_url'     => $refUrl,
            'keterangan'  => (string) ($row->keterangan_txt ?? ''),
            'actor'       => (string) ($row->created_by ?? '-'),
        ];
    }

    /**
     * Data Kartu Floor Stock Ruang Kemas (paginasi server-side + filter tanggal/tipe/pencarian)
     * untuk Bahan Kemas/Bumbu maupun Sisa Eceran Pack FG.
     */
    public function getFloorStockLedger(array $filters, int $perPage = 25): array
    {
        $jenis = strtolower(trim((string) ($filters['jenis'] ?? 'material')));
        if (!in_array($jenis, ['material', 'pack'], true)) {
            $jenis = 'material';
        }
        $barangId = (int) ($filters['barang_id'] ?? 0);
        $pabrikFilter = strtoupper(trim((string) ($filters['pabrik'] ?? 'ALL')));
        $entityCode = $this->resolveEntityCodeArg($pabrikFilter);
        $tglDari = trim((string) ($filters['tgl_dari'] ?? ''));
        $tglSampai = trim((string) ($filters['tgl_sampai'] ?? ''));
        $arah = strtoupper(trim((string) ($filters['arah'] ?? ''))); // '', 'IN', 'OUT'
        $search = trim((string) ($filters['search'] ?? ''));
        $sortDir = strtolower(trim((string) ($filters['sort_dir'] ?? 'desc'))) === 'asc' ? 'asc' : 'desc';

        $hasMatTable = \Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log');
        $hasPackTable = \Illuminate\Support\Facades\Schema::hasTable('dat_packaging_buffer_log');

        // Daftar pilihan dropdown di halaman Kartu Floor Stock (digabung agar bisa pindah item cepat)
        $materialOptions = collect();
        if ($hasMatTable) {
            $matIdQ = \App\Models\Produksi\DatPackagingMaterialBufferLog::query()
                ->select('barang_id')
                ->distinct();
            $this->applyBufferEntityScope($matIdQ, 'dat_packaging_material_buffer_log', $entityCode);
            $matIds = $matIdQ->pluck('barang_id');
            if ($matIds->isNotEmpty()) {
                $materialOptions = MstBarang::with(['satuanDasar', 'jenisBarang'])
                    ->whereIn('barang_id', $matIds)
                    ->orderBy('barang_nm')
                    ->get();
            }
        }

        $packOptions = collect();
        if ($hasPackTable) {
            $packIdQ = DatPackagingBufferLog::where('deleted_st', false)
                ->select('barang_jadi_id')
                ->distinct();
            $this->applyBufferEntityScope($packIdQ, 'dat_packaging_buffer_log', $entityCode);
            $packIds = $packIdQ->pluck('barang_jadi_id');
            if ($packIds->isNotEmpty()) {
                $packOptions = MstBarang::with(['satuanDasar', 'jenisBarang'])
                    ->whereIn('barang_id', $packIds)
                    ->orderBy('barang_nm')
                    ->get();
            }
        }

        // Tentukan default jenis & item bila belum dipilih
        if ($jenis === 'material' && $materialOptions->isEmpty() && $packOptions->isNotEmpty()) {
            $jenis = 'pack';
        }
        if ($barangId <= 0) {
            $firstOpt = $jenis === 'pack' ? $packOptions->first() : $materialOptions->first();
            $barangId = (int) ($firstOpt?->barang_id ?? 0);
        }

        $selectedBarang = $barangId > 0 ? MstBarang::with(['satuanDasar', 'jenisBarang'])->find($barangId) : null;
        $selectedMeta = null;
        $ledgerPaginator = null;
        $summary = [
            'total_masuk'     => 0.0,
            'total_keluar'    => 0.0,
            'total_transaksi' => 0,
            'saldo_saat_ini'  => 0.0,
        ];

        if ($selectedBarang && $jenis === 'material' && $hasMatTable) {
            $satuan = strtoupper((string) ($selectedBarang->satuanDasar?->satuan_cd ?? 'PCS'));
            $latestQ = \App\Models\Produksi\DatPackagingMaterialBufferLog::where('barang_id', $barangId)
                ->orderByDesc('buffer_log_id');
            $this->applyBufferEntityScope($latestQ, 'dat_packaging_material_buffer_log', $entityCode);
            $latestLog = $latestQ->first();
            if ($latestLog && $latestLog->satuan_cd) {
                $satuan = strtoupper((string) $latestLog->satuan_cd);
            }

            $selectedMeta = [
                'barang_id'   => (int) $selectedBarang->barang_id,
                'barang_cd'   => (string) $selectedBarang->barang_cd,
                'barang_nm'   => (string) $selectedBarang->barang_nm,
                'kategori_nm' => (string) ($selectedBarang->jenisBarang?->jenis_barang_nm ?? 'Bahan Kemas / Penolong'),
                'satuan'      => $satuan,
            ];
            $batchFilter = \App\Models\Produksi\DatPackagingMaterialBufferLog::normalizeBatchNo($filters['batch_no'] ?? null);
            $summary['saldo_saat_ini'] = \App\Models\Produksi\DatPackagingMaterialBufferLog::currentSaldo($barangId, $entityCode, $batchFilter);

            $baseQ = \App\Models\Produksi\DatPackagingMaterialBufferLog::with(['gudang', 'pakai', 'packaging'])
                ->where('barang_id', $barangId);
            $this->applyBufferEntityScope($baseQ, 'dat_packaging_material_buffer_log', $entityCode);

            if ($batchFilter !== null && \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no')) {
                $baseQ->where('batch_no', $batchFilter);
            }
            if ($tglDari !== '') {
                $baseQ->whereDate('transaksi_tgl', '>=', $tglDari);
            }
            if ($tglSampai !== '') {
                $baseQ->whereDate('transaksi_tgl', '<=', $tglSampai);
            }
            if ($arah === 'IN') {
                $baseQ->whereIn('tipe_transaksi', ['IN_BPPB', 'VOID_IN']);
            } elseif ($arah === 'OUT') {
                $baseQ->whereIn('tipe_transaksi', ['OUT_PACK', 'OUT_RETUR', 'OUT_AFKIR', 'VOID_OUT']);
            } elseif ($arah === 'OUT_RETUR') {
                $baseQ->where('tipe_transaksi', 'OUT_RETUR');
            } elseif ($arah === 'OUT_AFKIR') {
                $baseQ->where('tipe_transaksi', 'OUT_AFKIR');
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $baseQ->where(function ($q) use ($like) {
                    $q->where('keterangan_txt', 'like', $like)
                        ->orWhere('created_by', 'like', $like)
                        ->orWhere('batch_no', 'like', $like)
                        ->orWhereHas('packaging', fn ($sub) => $sub->where('pack_no', 'like', $like))
                        ->orWhereHas('pakai', fn ($sub) => $sub->where('pakai_no', 'like', $like));
                });
            }

            $sumMasuk = (clone $baseQ)->whereIn('tipe_transaksi', ['IN_BPPB', 'VOID_IN'])->sum('qty');
            $sumKeluar = (clone $baseQ)->whereIn('tipe_transaksi', ['OUT_PACK', 'OUT_RETUR', 'OUT_AFKIR', 'VOID_OUT'])->sum('qty');
            $summary['total_masuk'] = round((float) $sumMasuk, 4);
            $summary['total_keluar'] = round((float) $sumKeluar, 4);

            $ledgerPaginator = $baseQ->orderBy('buffer_log_id', $sortDir)
                ->paginate($perPage)
                ->through(fn ($row) => $this->formatMaterialBufferRow($row, $satuan));
            $summary['total_transaksi'] = $ledgerPaginator->total();
        } elseif ($selectedBarang && $jenis === 'pack' && $hasPackTable) {
            $latestQ = DatPackagingBufferLog::with('packaging')
                ->where('deleted_st', false)
                ->where('barang_jadi_id', $barangId)
                ->orderByDesc('buffer_id');
            $this->applyBufferEntityScope($latestQ, 'dat_packaging_buffer_log', $entityCode);
            $latestLog = $latestQ->first();

            $isiKtn = (int) ($latestLog?->packaging?->isi_per_karton_pcs ?? ($selectedBarang->konversi_qty ?? 0));
            $selectedMeta = [
                'barang_id'      => (int) $selectedBarang->barang_id,
                'barang_cd'      => (string) $selectedBarang->barang_cd,
                'barang_nm'      => (string) $selectedBarang->barang_nm,
                'kategori_nm'    => ($isiKtn > 0 ? "Produk Jadi ({$isiKtn} Pcs/Karton)" : 'Produk Jadi (FG)'),
                'satuan'         => 'PACK',
                'isi_per_karton' => $isiKtn,
            ];
            $packBufInfo = $this->getAvailablePackBuffer($barangId, $entityCode);
            $summary['saldo_saat_ini'] = round((float) ($packBufInfo['saldo_pack'] ?? 0), 4);

            $baseQ = DatPackagingBufferLog::with(['gudang', 'packaging'])
                ->where('deleted_st', false)
                ->where('barang_jadi_id', $barangId);
            $this->applyBufferEntityScope($baseQ, 'dat_packaging_buffer_log', $entityCode);

            if ($tglDari !== '') {
                $baseQ->whereDate('transaksi_tgl', '>=', $tglDari);
            }
            if ($tglSampai !== '') {
                $baseQ->whereDate('transaksi_tgl', '<=', $tglSampai);
            }
            if ($arah === 'IN') {
                $baseQ->whereIn('tipe_transaksi', ['IN', 'VOID_IN']);
            } elseif ($arah === 'OUT') {
                $baseQ->whereIn('tipe_transaksi', ['OUT', 'VOID_OUT']);
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $baseQ->where(function ($q) use ($like) {
                    $q->where('keterangan_txt', 'like', $like)
                        ->orWhere('created_by', 'like', $like)
                        ->orWhereHas('packaging', fn ($sub) => $sub->where('pack_no', 'like', $like));
                });
            }

            $sumMasuk = (clone $baseQ)->whereIn('tipe_transaksi', ['IN', 'VOID_IN'])->sum('qty_pack');
            $sumKeluar = (clone $baseQ)->whereIn('tipe_transaksi', ['OUT', 'VOID_OUT'])->sum('qty_pack');
            $summary['total_masuk'] = round((float) $sumMasuk, 4);
            $summary['total_keluar'] = round((float) $sumKeluar, 4);

            $ledgerPaginator = $baseQ->orderBy('buffer_id', $sortDir)
                ->paginate($perPage)
                ->through(fn ($row) => $this->formatPackBufferRow($row));
            $summary['total_transaksi'] = $ledgerPaginator->total();
        }

        return [
            'jenis'           => $jenis,
            'barangId'        => $barangId,
            'materialOptions' => $materialOptions,
            'packOptions'     => $packOptions,
            'selectedItem'    => $selectedMeta,
            'summary'         => $summary,
            'ledgerList'      => $ledgerPaginator,
            'filters'         => [
                'jenis'      => $jenis,
                'barang_id'  => $barangId,
                'pabrik'     => $entityCode ?? 'ALL',
                'tgl_dari'   => $tglDari,
                'tgl_sampai' => $tglSampai,
                'arah'       => $arah,
                'search'     => $search,
                'sort_dir'   => $sortDir,
            ],
        ];
    }

    /**
     * Tindak lanjut sisa bahan di ruang kemas:
     * - RETUR_GUDANG: kurangi saldo ruang kemas (OUT_RETUR) + kembalikan ke stok gudang (addStock + kartu stok).
     * - AFKIR: kurangi saldo ruang kemas (OUT_AFKIR) dengan catatan audit tanpa menambah stok gudang.
     */
    public function disposeMaterialBuffer(
        int $barangId,
        string $entityCode,
        string $aksi,
        float $qty,
        string $alasan,
        string $actorName,
        ?string $selectedBatchNo = null,
        ?int $selectedPakaiId = null
    ): array {
        return DB::transaction(function () use ($barangId, $entityCode, $aksi, $qty, $alasan, $actorName, $selectedBatchNo, $selectedPakaiId) {
            $ent = MstGudang::normalizeFilterCode($entityCode ?: 'MFI');
            $requestedBatch = \App\Models\Produksi\DatPackagingMaterialBufferLog::normalizeBatchNo($selectedBatchNo);
            $currentSaldo = \App\Models\Produksi\DatPackagingMaterialBufferLog::currentSaldo($barangId, $ent, $requestedBatch);

            if ($currentSaldo <= 0.0001) {
                throw new Exception('Saldo sisa bahan di ruang kemas untuk batch ini sudah habis (0).');
            }

            if ($qty <= 0 || $qty > $currentSaldo + 0.0001) {
                $maxFmt = rtrim(rtrim(number_format($currentSaldo, 2, ',', '.'), '0'), ',') ?: '0';
                throw new Exception("Qty tindak lanjut tidak valid. Maksimal sisa yang tersedia adalah {$maxFmt}.");
            }

            $qtyClean = min(round($qty, 4), $currentSaldo);
            $alasanClean = trim($alasan);
            if ($alasanClean === '') {
                throw new Exception('Alasan tindak lanjut wajib diisi.');
            }

            $barang = MstBarang::with('satuanDasar')->findOrFail($barangId);
            $gudangIds = MstGudang::getEntityGudangIds($ent);
            $hasBatchCol = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no');
            $baseLogQuery = fn () => \App\Models\Produksi\DatPackagingMaterialBufferLog::with('pakai')
                ->where('barang_id', $barangId)
                ->when($hasBatchCol && $requestedBatch !== null, fn ($q) => $q->where('batch_no', $requestedBatch))
                ->when(!empty($gudangIds), function ($q) use ($gudangIds, $ent) {
                    $q->where(function ($sub) use ($gudangIds, $ent) {
                        $sub->whereIn('gudang_id', $gudangIds);
                        if ($ent === 'MFI') {
                            $sub->orWhereNull('gudang_id');
                        }
                    });
                });

            $lastLog = $baseLogQuery()->orderByDesc('buffer_log_id')->first();
            // Selalu prioritaskan log IN_BPPB / log terakhir yang memiliki pakai_id agar tidak fallback kosong
            $lastBppbLog = $baseLogQuery()
                ->whereNotNull('pakai_id')
                ->orderByRaw("CASE WHEN tipe_transaksi = 'IN_BPPB' THEN 0 ELSE 1 END")
                ->orderByDesc('buffer_log_id')
                ->first();

            $gudangId = (int) ($lastLog?->gudang_id ?: ($lastBppbLog?->gudang_id ?: MstGudang::resolveEntityPrimaryGudangId($ent)));
            $satuan = strtoupper((string) ($lastLog?->satuan_cd ?: ($barang->satuanDasar?->satuan_cd ?? 'PCS')));
            $pakaiId = $selectedPakaiId ?: ($lastBppbLog?->pakai_id ? (int) $lastBppbLog->pakai_id : null);
            $today = now()->toDateString();
            $resolvedBatchNo = $requestedBatch;

            if ($aksi === 'RETUR_GUDANG') {
                // Cari detail pemakaian (BPPB) yang cocok dengan batch pilihan operator, atau BPPB terakhir
                $matchedPakaiDtl = null;
                if ($requestedBatch !== null) {
                    $matchedPakaiDtl = \App\Models\Gudang\DatPakaiDtl::with('header')
                        ->where('barang_id', $barangId)
                        ->where('batch_no', $requestedBatch)
                        ->where('deleted_st', false)
                        ->when($selectedPakaiId, fn ($q) => $q->where('pakai_id', $selectedPakaiId))
                        ->orderByDesc('pakaidtl_id')
                        ->first();
                }

                if (!$matchedPakaiDtl && $pakaiId) {
                    $matchedPakaiDtl = \App\Models\Gudang\DatPakaiDtl::with('header')
                        ->where('pakai_id', $pakaiId)
                        ->where('barang_id', $barangId)
                        ->where('deleted_st', false)
                        ->orderByDesc('pakaidtl_id')
                        ->first();
                }

                if ($matchedPakaiDtl?->pakai_id) {
                    $pakaiId = (int) $matchedPakaiDtl->pakai_id;
                }

                $targetBatchLookup = $requestedBatch ?? ($matchedPakaiDtl?->batch_no ?: null);
                $matchedStokBatch = $targetBatchLookup
                    ? \App\Models\Gudang\DatStokBatch::where('barang_id', $barangId)
                        ->where('gudang_id', $gudangId)
                        ->where('batch_no', $targetBatchLookup)
                        ->where('deleted_st', false)
                        ->orderByDesc('stok_id')
                        ->first()
                    : null;

                $fallbackBatch = $matchedStokBatch ?: \App\Models\Gudang\DatStokBatch::where('barang_id', $barangId)
                    ->where('gudang_id', $gudangId)
                    ->where('deleted_st', false)
                    ->orderByDesc('stok_id')
                    ->first();

                $batchNo = $targetBatchLookup ?: ($fallbackBatch?->batch_no ?: ('RET-KMS-' . now()->format('dmy')));
                $resolvedBatchNo = $batchNo;
                $gradeCd = $matchedPakaiDtl?->grade_cd ?: ($fallbackBatch?->grade_cd ?: ($barang->hasGrade() ? 'RILIS' : 'NON-GRADE'));
                $expiredDate = $fallbackBatch?->expired_tgl ? Carbon::parse($fallbackBatch->expired_tgl)->toDateString() : null;
                $hppSatuan = (float) ($fallbackBatch?->hpp_satuan ?: ($barang->harga_beli_standar ?? 0));
                $refNo = $matchedPakaiDtl?->header?->pakai_no ?: ($lastBppbLog?->pakai?->pakai_no ?: ('RET-KMS/' . now()->format('Ymd')));

                $newSaldo = \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                    $barangId,
                    'OUT_RETUR',
                    $qtyClean,
                    $today,
                    $pakaiId,
                    null,
                    $satuan,
                    "Retur Sisa ke Gudang [Batch: {$batchNo}]: {$alasanClean}",
                    $actorName,
                    $gudangId,
                    $requestedBatch ?? $batchNo
                );

                $this->stokService->addStock(
                    $gudangId,
                    $barangId,
                    $batchNo,
                    $qtyClean,
                    $expiredDate,
                    $refNo,
                    "Retur Sisa Bahan Ruang Kemas ({$ent}) [Batch: {$batchNo}]: {$alasanClean}",
                    $hppSatuan,
                    $gradeCd
                );
            } else {
                $batchLabel = $requestedBatch ? " [Batch: {$requestedBatch}]" : '';
                $newSaldo = \App\Models\Produksi\DatPackagingMaterialBufferLog::record(
                    $barangId,
                    'OUT_AFKIR',
                    $qtyClean,
                    $today,
                    $pakaiId,
                    null,
                    $satuan,
                    "Afkir / Hapus Sisa Ruang Kemas{$batchLabel}: {$alasanClean}",
                    $actorName,
                    $gudangId,
                    $requestedBatch
                );
            }

            $fmt = fn (float $v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') ?: '0';

            return [
                'barang_nm'       => $barang->barang_nm,
                'satuan'          => $satuan,
                'qty'             => $qtyClean,
                'qty_fmt'         => $fmt($qtyClean),
                'saldo_akhir'     => $newSaldo,
                'saldo_akhir_fmt' => $fmt($newSaldo),
                'batch_no'        => $resolvedBatchNo,
            ];
        });
    }
}

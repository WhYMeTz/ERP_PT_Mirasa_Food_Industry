<?php

namespace App\Services\Gudang;

use App\Models\Gudang\DatPoDtl;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatReturDtl;
use App\Models\Gudang\DatReturHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\Gudang\DatStokLedger;
use App\Models\Gudang\DatTerimaDtl;
use App\Models\Gudang\DatTerimaHdr;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstSupplier;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReturPembelianService
{
    public function __construct(
        protected StokService $stokService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Mengambil daftar histori dokumen retur pembelian (Header View) dengan pagination dan filter.
     */
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        ?int $supplierId = null,
        int|array|null $gudangId = null,
        ?string $tindakan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $barangId = null,
        ?string $kategori = null
    ): LengthAwarePaginator {
        $query = DatReturHdr::with(['supplier', 'gudang', 'po', 'details.barang.satuanDasar', 'details.barang.jenisBarang'])
            ->where('deleted_st', false);

        if (is_array($gudangId)) {
            $query->whereIn('gudang_id', $gudangId);
        } elseif ($gudangId !== null) {
            $query->where('gudang_id', $gudangId);
        }

        if (!empty($supplierId)) {
            $query->where('supplier_id', $supplierId);
        }

        if (!empty($tindakan)) {
            $query->where('tindakan_cd', $tindakan);
        }

        if (!empty($startDate)) {
            $query->whereDate('retur_tgl', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query->whereDate('retur_tgl', '<=', $endDate);
        }

        if (!empty($barangId)) {
            $query->whereHas('details', fn($dq) => $dq->where('barang_id', $barangId));
        }

        if (!empty($kategori)) {
            $query->whereHas('details.barang', function ($bq) use ($kategori) {
                if ($kategori === 'BAHAN_BAKU') {
                    $bq->where(function ($sq) {
                        $sq->whereHas('jenisBarang', fn($jq) => $jq->whereIn('jenis_barang_cd', ['BB', 'RAW']))
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%SINGKONG%'")
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%UBI%'");
                    });
                } elseif ($kategori === 'KEMASAN') {
                    $bq->where(function ($sq) {
                        $sq->whereHas('jenisBarang', fn($jq) => $jq->where('jenis_barang_cd', 'PACK'))
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%KARTON%'")
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%PLASTIK%'")
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%LAKBAN%'");
                    });
                } elseif ($kategori === 'BAHAN_PENOLONG') {
                    $bq->where(function ($sq) {
                        $sq->whereRaw("UPPER(barang_nm) LIKE '%BUMBU%'")
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%MINYAK%'")
                           ->orWhere(function ($sub) {
                               $sub->whereHas('jenisBarang', fn($jq) => $jq->whereIn('jenis_barang_cd', ['BP', 'SUPP']));
                           });
                    });
                }
            });
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('retur_no', 'ILIKE', "%{$search}%")
                  ->orWhere('suratjalan_supplier_no', 'ILIKE', "%{$search}%")
                  ->orWhere('alasan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('supplier_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('supplier_cd', 'ILIKE', "%{$search}%");
                  })
                  ->orWhereHas('details.barang', function ($bq) use ($search) {
                      $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                  })
                  ->orWhereHas('details', function ($dq) use ($search) {
                      $dq->where('batch_no', 'ILIKE', "%{$search}%")
                         ->orWhere('alasan_reject', 'ILIKE', "%{$search}%");
                  });
            });
        }

        return $query->orderBy('retur_tgl', 'desc')
            ->orderBy('retur_id', 'desc')
            ->paginate($perPage);
    }

    /**
     * Mengambil daftar rincian per-item retur (Item View / Excel Grid) sesuai standar operasional.
     * Kolom: Tanggal | No Retur | Supplier | Kode Batch | Kode Barang | Nama Barang | Kategori | Alasan Cacat | Qty Retur | Satuan | Harga | Total Nilai
     */
    public function getItemListPaginated(
        int $perPage = 25,
        ?string $search = null,
        ?int $supplierId = null,
        int|array|null $gudangId = null,
        ?string $tindakan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $barangId = null,
        ?string $kategori = null
    ): LengthAwarePaginator {
        $query = DatReturDtl::with([
            'header.supplier',
            'header.gudang',
            'header.po',
            'barang.satuanDasar',
            'barang.jenisBarang'
        ])->whereHas('header', function ($hq) use ($gudangId, $supplierId, $tindakan, $startDate, $endDate) {
            $hq->where('deleted_st', false);
            if (is_array($gudangId)) {
                $hq->whereIn('gudang_id', $gudangId);
            } elseif ($gudangId !== null) {
                $hq->where('gudang_id', $gudangId);
            }
            if (!empty($supplierId)) {
                $hq->where('supplier_id', $supplierId);
            }
            if (!empty($tindakan)) {
                $hq->where('tindakan_cd', $tindakan);
            }
            if (!empty($startDate)) {
                $hq->whereDate('retur_tgl', '>=', $startDate);
            }
            if (!empty($endDate)) {
                $hq->whereDate('retur_tgl', '<=', $endDate);
            }
        });

        if (!empty($barangId)) {
            $query->where('barang_id', $barangId);
        }

        if (!empty($kategori)) {
            $query->whereHas('barang', function ($bq) use ($kategori) {
                if ($kategori === 'BAHAN_BAKU') {
                    $bq->where(function ($sq) {
                        $sq->whereHas('jenisBarang', fn($jq) => $jq->whereIn('jenis_barang_cd', ['BB', 'RAW']))
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%SINGKONG%'")
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%UBI%'");
                    });
                } elseif ($kategori === 'KEMASAN') {
                    $bq->where(function ($sq) {
                        $sq->whereHas('jenisBarang', fn($jq) => $jq->where('jenis_barang_cd', 'PACK'))
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%KARTON%'")
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%PLASTIK%'")
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%LAKBAN%'");
                    });
                } elseif ($kategori === 'BAHAN_PENOLONG') {
                    $bq->where(function ($sq) {
                        $sq->whereRaw("UPPER(barang_nm) LIKE '%BUMBU%'")
                           ->orWhereRaw("UPPER(barang_nm) LIKE '%MINYAK%'")
                           ->orWhere(function ($sub) {
                               $sub->whereHas('jenisBarang', fn($jq) => $jq->whereIn('jenis_barang_cd', ['BP', 'SUPP']));
                           });
                    });
                }
            });
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'ILIKE', "%{$search}%")
                  ->orWhere('alasan_reject', 'ILIKE', "%{$search}%")
                  ->orWhere('catatan_txt', 'ILIKE', "%{$search}%")
                  ->orWhereHas('barang', function ($bq) use ($search) {
                      $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                  })
                  ->orWhereHas('header', function ($hq) use ($search) {
                      $hq->where('retur_no', 'ILIKE', "%{$search}%")
                         ->orWhere('suratjalan_supplier_no', 'ILIKE', "%{$search}%")
                         ->orWhereHas('supplier', function ($sq) use ($search) {
                             $sq->where('supplier_nm', 'ILIKE', "%{$search}%")
                                ->orWhere('supplier_cd', 'ILIKE', "%{$search}%");
                         });
                  });
            });
        }

        return $query->orderBy('returdtl_id', 'desc')->paginate($perPage);
    }

    /**
     * Menghitung metrik ringkasan kuantitas & nominal per kategori bahan yang diretur.
     */
    public function getRingkasan(
        int|array|null $gudangId = null,
        ?int $supplierId = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $query = DatReturDtl::with('barang')
            ->whereHas('header', function ($hq) use ($gudangId, $supplierId, $startDate, $endDate) {
                $hq->where('deleted_st', false);
                if (is_array($gudangId)) {
                    $hq->whereIn('gudang_id', $gudangId);
                } elseif ($gudangId !== null) {
                    $hq->where('gudang_id', $gudangId);
                }
                if (!empty($supplierId)) {
                    $hq->where('supplier_id', $supplierId);
                }
                if (!empty($startDate)) {
                    $hq->whereDate('retur_tgl', '>=', $startDate);
                }
                if (!empty($endDate)) {
                    $hq->whereDate('retur_tgl', '<=', $endDate);
                }
            });

        $items = $query->get();

        $singkongQty = 0;
        $bumbuMinyakQty = 0;
        $kemasanQty = 0;
        $grandTotalNilai = 0;

        foreach ($items as $dtl) {
            $qty = (float) $dtl->retur_qty;
            $subtotal = (float) $dtl->subtotal_nominal;
            $nama = strtoupper((string) ($dtl->barang?->barang_nm ?? ''));

            $grandTotalNilai += $subtotal;

            if (str_contains($nama, 'SINGKONG') || str_contains($nama, 'UBI')) {
                $singkongQty += $qty;
            } elseif (str_contains($nama, 'KARTON') || str_contains($nama, 'PLASTIK') || str_contains($nama, 'DUS') || str_contains($nama, 'LAKBAN')) {
                $kemasanQty += $qty;
            } else {
                $bumbuMinyakQty += $qty;
            }
        }

        return [
            'total_item_count' => $items->count(),
            'singkong_qty'     => $singkongQty,
            'bumbu_minyak_qty' => $bumbuMinyakQty,
            'kemasan_qty'      => $kemasanQty,
            'grand_total_nilai'=> $grandTotalNilai,
        ];
    }

    /**
     * Mengambil detail satu dokumen retur pembelian.
     */
    public function getById(int $id): DatReturHdr
    {
        return DatReturHdr::with([
            'supplier',
            'gudang',
            'po.details.barang',
            'penerimaan',
            'details.barang.satuanDasar',
            'details.poDetail'
        ])->where('retur_id', $id)->firstOrFail();
    }

    /**
     * Menyimpan transaksi retur pembelian:
     * 1. Validasi ketersediaan batch & sisa stok fisik.
     * 2. Kurangi stok fisik gudang via StokService::deductStock().
     * 3. Jika PO & tindakan REPLACE: kurangi terima_qty di PO Detail & buka kembali status PO ke PARTIAL.
     * 4. Simpan Header & Detail Retur.
     */
    public function store(array $data): DatReturHdr
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 item barang yang diretur.");
            }

            $gudangId = (int) $data['gudang_id'];
            $supplierId = (int) $data['supplier_id'];
            $poId = !empty($data['po_id']) ? (int) $data['po_id'] : null;
            $terimaId = !empty($data['terima_id']) ? (int) $data['terima_id'] : null;
            $tindakanCd = $data['tindakan_cd'] ?? $data['metode_penyelesaian'] ?? 'REPLACE'; // REPLACE, CREDIT_NOTE, REFUND_TUNAI

            $supplier = MstSupplier::findOrFail($supplierId);

            // Generate nomor retur secara atomik di dalam transaksi
            $candidateNo = !empty($data['retur_no']) ? trim((string) $data['retur_no']) : null;
            if ($candidateNo && !DatReturHdr::where('retur_no', $candidateNo)->lockForUpdate()->exists()) {
                $returNo = $candidateNo;
            } else {
                $returNo = $this->codeGenerator->generateReturNo();
                while (DatReturHdr::where('retur_no', $returNo)->lockForUpdate()->exists()) {
                    $returNo = $this->codeGenerator->generateReturNo();
                }
            }

            $poHdr = $poId ? DatPoHdr::with('details')->find($poId) : null;

            // Cek status faktur hutang sebelum mengizinkan CREDIT_NOTE
            if ($tindakanCd === 'CREDIT_NOTE' && ($terimaId || $poHdr)) {
                $relatedTerimaIds = [];
                if ($terimaId) {
                    $relatedTerimaIds[] = $terimaId;
                } elseif ($poHdr) {
                    $relatedTerimaIds = DatTerimaHdr::where('po_id', $poHdr->po_id)
                        ->where('deleted_st', false)
                        ->pluck('terima_id')
                        ->all();
                }

                $existingHutang = DatHutangHdr::where('deleted_st', false)
                    ->where('status_cd', '!=', 'CANCELLED')
                    ->where(function ($q) {
                        $q->where('status_cd', 'POSTED')
                          ->orWhere('status_pembayaran', 'LUNAS');
                    })
                    ->where(function ($q) use ($relatedTerimaIds, $poHdr) {
                        $hasCondition = false;
                        if (!empty($relatedTerimaIds)) {
                            $q->whereHas('details', function ($dq) use ($relatedTerimaIds) {
                                $dq->whereIn('terima_id', $relatedTerimaIds)
                                   ->where('deleted_st', false);
                            });
                            $hasCondition = true;
                        }
                        if ($poHdr && !empty($poHdr->po_no)) {
                            if ($hasCondition) {
                                $q->orWhere('po_no', $poHdr->po_no);
                            } else {
                                $q->where('po_no', $poHdr->po_no);
                            }
                        }
                    })
                    ->first();

                if ($existingHutang) {
                    throw new Exception("Dokumen penerimaan/PO ini sudah memiliki faktur hutang berstatus POSTED/LUNAS ({$existingHutang->hutang_no}). Metode CREDIT_NOTE tidak dapat digunakan; silakan gunakan REPLACE (tukar barang) atau REFUND_TUNAI.");
                }
            }

            $poDefaultPpnPersen = 0.0;
            if ($poHdr) {
                $firstPpnDtl = $poHdr->details->first(fn ($d) => (float) ($d->ppn_persen ?? 0) > 0);
                if ($firstPpnDtl) {
                    $poDefaultPpnPersen = (float) $firstPpnDtl->ppn_persen;
                } elseif ((float) ($poHdr->dpp_nominal ?? 0) > 0 && (float) ($poHdr->ppn_nominal ?? 0) > 0) {
                    $poDefaultPpnPersen = round(((float) $poHdr->ppn_nominal / (float) $poHdr->dpp_nominal) * 100, 2);
                }
            }

            // Hitung total nominal & simpan rincian yang valid
            $totalDpp = 0.0;
            $totalPpn = 0.0;
            $totalNominal = 0.0;
            $validatedItems = [];
            $qtyPerPodtl = [];
            $qtyPerGrnBarang = [];

            foreach ($items as $item) {
                $barangId = (int) $item['barang_id'];
                $podtlId = !empty($item['podtl_id']) ? (int) $item['podtl_id'] : null;
                $batchNo = trim((string) ($item['batch_no'] ?? ''));
                $gradeCdInput = !empty($item['grade_cd']) ? strtoupper(trim((string) $item['grade_cd'])) : null;
                $returQty = (float) ($item['retur_qty'] ?? 0);
                $hargaSatuan = (float) ($item['harga_satuan'] ?? 0);
                $alasanReject = trim((string) ($item['alasan_reject'] ?? 'Cacat Mutu'));

                if ($returQty <= 0) {
                    continue;
                }

                if (empty($batchNo)) {
                    throw new Exception("Nomor batch wajib ditentukan untuk setiap item barang yang diretur.");
                }

                // Validasi qty diterima & barang_id terhadap PO Detail
                $poDtl = null;
                if ($podtlId) {
                    $poDtl = DatPoDtl::where('podtl_id', $podtlId)->lockForUpdate()->first();
                    if (!$poDtl) {
                        throw new Exception("Detail PO #{$podtlId} tidak ditemukan.");
                    }
                    if ($poId && (int) $poDtl->po_id !== $poId) {
                        throw new Exception("Detail PO #{$podtlId} tidak sesuai dengan PO yang dipilih.");
                    }
                    if ((int) $poDtl->barang_id !== $barangId) {
                        throw new Exception("Barang pada item retur tidak sesuai dengan barang pada Detail PO #{$podtlId}.");
                    }

                    $qtyPerPodtl[$podtlId] = ($qtyPerPodtl[$podtlId] ?? 0.0) + $returQty;
                    if ($qtyPerPodtl[$podtlId] > (float) $poDtl->terima_qty + 0.0001) {
                        throw new Exception("Qty retur melebihi qty diterima pada PO (Diterima: {$poDtl->terima_qty}, Diminta retur: {$qtyPerPodtl[$podtlId]}).");
                    }
                }

                // Validasi qty terhadap GRN (jika terima_id diberikan)
                if ($terimaId) {
                    $batchExistsInGrn = DatTerimaDtl::where('terima_id', $terimaId)
                        ->where('barang_id', $barangId)
                        ->where('batch_no', $batchNo)
                        ->where('deleted_st', false)
                        ->exists();
                    if (!$batchExistsInGrn) {
                        throw new Exception("Kombinasi barang dan nomor batch '{$batchNo}' tidak tercatat pada dokumen GRN yang dipilih.");
                    }

                    $grnQuery = DatTerimaDtl::where('terima_id', $terimaId)
                        ->where('barang_id', $barangId)
                        ->where('deleted_st', false);
                    if ($podtlId && $grnQuery->clone()->where('podtl_id', $podtlId)->exists()) {
                        $grnQuery->where('podtl_id', $podtlId);
                    }
                    $grnReceivedQty = (float) $grnQuery->sum('terima_qty');

                    $prevReturQty = (float) DatReturDtl::where('barang_id', $barangId)
                        ->where('deleted_st', false)
                        ->whereHas('header', function ($hq) use ($terimaId) {
                            $hq->where('terima_id', $terimaId)
                               ->where('deleted_st', false)
                               ->where('status_cd', '!=', 'CANCELLED');
                        })
                        ->sum('retur_qty');

                    $qtyPerGrnBarang[$barangId] = ($qtyPerGrnBarang[$barangId] ?? 0.0) + $returQty;
                    $sisaGrnBisaRetur = max(0, $grnReceivedQty - $prevReturQty);
                    if ($qtyPerGrnBarang[$barangId] > $sisaGrnBisaRetur + 0.0001) {
                        throw new Exception("Qty retur melebihi sisa qty penerimaan GRN yang dapat diretur (Sisa GRN: {$sisaGrnBisaRetur}, Diminta retur: {$qtyPerGrnBarang[$barangId]}).");
                    }
                }

                // Cek ketersediaan stok batch aktif (deleted_st = false) di gudang tersebut
                $stokQuery = DatStokBatch::where('gudang_id', $gudangId)
                    ->where('barang_id', $barangId)
                    ->where('batch_no', $batchNo)
                    ->where('deleted_st', false);

                if ($gradeCdInput) {
                    $stokQuery->where('grade_cd', $gradeCdInput);
                }

                $stokBatch = $stokQuery->orderByDesc('sisa_qty')->lockForUpdate()->first();

                $sisaStok = $stokBatch ? (float) $stokBatch->sisa_qty : 0;
                if ($sisaStok < $returQty) {
                    $barang = MstBarang::find($barangId);
                    $namaBarang = $barang ? $barang->barang_nm : "Barang ID #{$barangId}";
                    throw new Exception("Stok batch '{$batchNo}' ({$namaBarang}) tidak mencukupi untuk diretur. Stok tersedia: {$sisaStok}, diminta retur: {$returQty}.");
                }

                // Jika harga satuan tidak diisi, ambil harga dari stok batch atau master barang
                if ($hargaSatuan <= 0 && $stokBatch && (float) $stokBatch->harga_satuan > 0) {
                    $hargaSatuan = (float) $stokBatch->harga_satuan;
                }
                if ($hargaSatuan <= 0) {
                    $barang = MstBarang::find($barangId);
                    $hargaSatuan = (float) ($barang?->harga_beli_standar ?? 0);
                }

                // Hitung PPN item
                if (isset($item['ppn_persen']) && $item['ppn_persen'] !== null && $item['ppn_persen'] !== '') {
                    $itemPpnPersen = (float) $item['ppn_persen'];
                } elseif (isset($data['ppn_persen']) && $data['ppn_persen'] !== null && $data['ppn_persen'] !== '') {
                    $itemPpnPersen = (float) $data['ppn_persen'];
                } elseif ($poDtl && (float) ($poDtl->ppn_persen ?? 0) > 0) {
                    $itemPpnPersen = (float) $poDtl->ppn_persen;
                } else {
                    $itemPpnPersen = $poDefaultPpnPersen;
                }
                $itemPpnPersen = max(0.0, min(100.0, $itemPpnPersen));

                $dppItem = round($returQty * $hargaSatuan, 4);
                $ppnItem = $itemPpnPersen > 0 ? round($dppItem * ($itemPpnPersen / 100), 4) : 0.0;
                $subtotal = round($dppItem + $ppnItem, 4);

                $totalDpp += $dppItem;
                $totalPpn += $ppnItem;
                $totalNominal += $subtotal;

                $validatedItems[] = [
                    'barang_id'        => $barangId,
                    'podtl_id'         => $podtlId,
                    'batch_no'         => $batchNo,
                    'grade_cd'         => $stokBatch->grade_cd,
                    'retur_qty'        => $returQty,
                    'harga_satuan'     => $hargaSatuan,
                    'dpp_nominal'      => $dppItem,
                    'ppn_persen'       => $itemPpnPersen,
                    'ppn_nominal'      => $ppnItem,
                    'subtotal_nominal' => $subtotal,
                    'alasan_reject'    => $alasanReject,
                    'catatan_txt'      => $item['catatan_txt'] ?? null,
                ];
            }

            if (empty($validatedItems)) {
                throw new Exception("Tidak ada item dengan kuantitas retur valid (> 0).");
            }

            $headerPpnPersen = $totalDpp > 0 && $totalPpn > 0
                ? round(($totalPpn / $totalDpp) * 100, 2)
                : max(0.0, min(100.0, (float) ($data['ppn_persen'] ?? $poDefaultPpnPersen)));

            // 1. Simpan Header Retur
            $header = DatReturHdr::create([
                'retur_no'               => $returNo,
                'retur_tgl'              => $data['retur_tgl'] ?? date('Y-m-d'),
                'supplier_id'            => $supplierId,
                'gudang_id'              => $gudangId,
                'po_id'                  => $poId,
                'terima_id'              => $terimaId,
                'tindakan_cd'            => $tindakanCd,
                'suratjalan_supplier_no' => $data['suratjalan_supplier_no'] ?? null,
                'dpp_nominal'            => round($totalDpp, 4),
                'ppn_persen'             => $headerPpnPersen,
                'ppn_nominal'            => round($totalPpn, 4),
                'total_nominal'          => round($totalDpp + $totalPpn, 4),
                'status_cd'              => 'COMPLETED',
                'alasan_txt'             => $data['alasan_txt'] ?? null,
            ]);

            // 2. Loop detail & eksekusi pemotongan stok fisik
            $hasGradeColumn = Schema::hasColumn('dat_retur_dtl', 'grade_cd');
            foreach ($validatedItems as $valItem) {
                $gradeCd = $valItem['grade_cd'] ?? null;
                $dtlPayload = $valItem;
                if (!$hasGradeColumn) {
                    unset($dtlPayload['grade_cd']);
                }

                DatReturDtl::create(array_merge($dtlPayload, [
                    'retur_id' => $header->retur_id,
                ]));

                // Potong stok batch fisik dengan grade_cd yang tepat
                $ket = "Retur Barang {$header->retur_no} ke {$supplier->supplier_nm} (Batch: {$valItem['batch_no']}, Alasan: {$valItem['alasan_reject']})";
                $this->stokService->deductStock(
                    $gudangId,
                    $valItem['barang_id'],
                    $valItem['batch_no'],
                    $valItem['retur_qty'],
                    $header->retur_no,
                    $ket,
                    $gradeCd
                );

                // 3. Efek terhadap PO (jika barang berasal dari PO)
                if ($poId && !empty($valItem['podtl_id'])) {
                    $poDtl = DatPoDtl::where('podtl_id', $valItem['podtl_id'])->lockForUpdate()->first();
                    if ($poDtl && $tindakanCd === 'REPLACE') {
                        $poDtl->terima_qty = max(0, (float) $poDtl->terima_qty - $valItem['retur_qty']);
                        $poDtl->save();
                    }
                }
            }

            // Jika ada PO dan tindakan REPLACE, evaluasi ulang status PO:
            // Jika 100% diretur (tidak ada yang diterima) -> APPROVED, jika sebagian -> PARTIAL
            if ($poId && $tindakanCd === 'REPLACE') {
                $poHdr = DatPoHdr::with('details')->where('po_id', $poId)->lockForUpdate()->first();
                if ($poHdr) {
                    $semuaTuntas = true;
                    $adaYangDiterima = false;

                    foreach ($poHdr->details as $pdtl) {
                        if ((float) $pdtl->terima_qty < (float) $pdtl->pesan_qty) {
                            $semuaTuntas = false;
                        }
                        if ((float) $pdtl->terima_qty > 0) {
                            $adaYangDiterima = true;
                        }
                    }

                    if (!$adaYangDiterima) {
                        $poHdr->status_cd = 'APPROVED';
                        $poHdr->catatan_txt = trim(($poHdr->catatan_txt ? $poHdr->catatan_txt . "\n" : "") .
                            "[RETUR - " . date('d/m/Y') . "] Seluruh barang diretur ke supplier via Dokumen {$header->retur_no}. Menunggu pengiriman barang pengganti.");
                        $poHdr->save();
                    } elseif (!$semuaTuntas) {
                        $poHdr->status_cd = 'PARTIAL';
                        $poHdr->catatan_txt = trim(($poHdr->catatan_txt ? $poHdr->catatan_txt . "\n" : "") .
                            "[RETUR - " . date('d/m/Y') . "] Sebagian barang diretur ke supplier via Dokumen {$header->retur_no}. Menunggu pengiriman barang pengganti.");
                        $poHdr->save();
                    }
                }
            }

            return $header->fresh(['details.barang', 'supplier', 'gudang', 'po']);
        });
    }

    /**
     * Membatalkan (Void) dokumen retur pembelian:
     * 1. Validasi status === COMPLETED dan hutang_id === null.
     * 2. Kembalikan stok ke gudang per item detail via StokService::addStock().
     * 3. Jika REPLACE dan terikat PO, kembalikan terima_qty & hitung ulang status PO.
     * 4. Ubah status_cd retur menjadi CANCELLED.
     */
    public function void(int $returId, ?User $user = null, ?string $alasan = null): DatReturHdr
    {
        return DB::transaction(function () use ($returId, $user, $alasan) {
            $retur = DatReturHdr::with(['details', 'supplier'])
                ->where('retur_id', $returId)
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->firstOrFail();

            if ($retur->status_cd !== 'COMPLETED') {
                throw new Exception("Dokumen retur {$retur->retur_no} berstatus {$retur->status_cd} dan tidak dapat dibatalkan.");
            }

            if ($retur->hutang_id !== null) {
                throw new Exception("Dokumen retur {$retur->retur_no} sudah ditautkan ke faktur hutang dan tidak dapat dibatalkan.");
            }

            $alasanClean = $alasan ? trim($alasan) : null;
            $ketVoid = "Pembatalan Retur {$retur->retur_no}" . ($alasanClean ? " ({$alasanClean})" : "");

            foreach ($retur->details->where('deleted_st', false) as $dtl) {
                $ledgerOut = DatStokLedger::where('dokumen_no', $retur->retur_no)
                    ->where('gudang_id', $retur->gudang_id)
                    ->where('barang_id', $dtl->barang_id)
                    ->where('batch_no', $dtl->batch_no)
                    ->where('tipe_transaksi_cd', 'OUT')
                    ->when(!empty($dtl->grade_cd), fn ($q) => $q->where('grade_cd', $dtl->grade_cd))
                    ->orderByDesc('ledger_id')
                    ->first();

                $targetGrade = $dtl->grade_cd ?? $ledgerOut?->grade_cd;
                $stokBatch = DatStokBatch::where('gudang_id', $retur->gudang_id)
                    ->where('barang_id', $dtl->barang_id)
                    ->where('batch_no', $dtl->batch_no)
                    ->where('deleted_st', false)
                    ->when($targetGrade, fn ($q, $g) => $q->where('grade_cd', $g))
                    ->first();

                $gradeCd = $dtl->grade_cd ?? $ledgerOut?->grade_cd ?? $stokBatch?->grade_cd;
                $expiredTgl = $stokBatch?->expired_tgl ? $stokBatch->expired_tgl->format('Y-m-d') : null;

                $this->stokService->addStock(
                    (int) $retur->gudang_id,
                    (int) $dtl->barang_id,
                    (string) $dtl->batch_no,
                    (float) $dtl->retur_qty,
                    $expiredTgl,
                    $retur->retur_no . '-VOID',
                    $ketVoid,
                    (float) $dtl->harga_satuan,
                    $gradeCd
                );

                if ($retur->tindakan_cd === 'REPLACE' && $retur->po_id && $dtl->podtl_id) {
                    $poDtl = DatPoDtl::where('podtl_id', $dtl->podtl_id)->lockForUpdate()->first();
                    if ($poDtl) {
                        $poDtl->terima_qty = (float) $poDtl->terima_qty + (float) $dtl->retur_qty;
                        $poDtl->save();
                    }
                }
            }

            if ($retur->tindakan_cd === 'REPLACE' && $retur->po_id) {
                $poHdr = DatPoHdr::with('details')->where('po_id', $retur->po_id)->lockForUpdate()->first();
                if ($poHdr) {
                    $semuaTuntas = true;
                    $adaYangDiterima = false;

                    foreach ($poHdr->details as $pdtl) {
                        if ((float) $pdtl->terima_qty < (float) $pdtl->pesan_qty) {
                            $semuaTuntas = false;
                        }
                        if ((float) $pdtl->terima_qty > 0) {
                            $adaYangDiterima = true;
                        }
                    }

                    if ($semuaTuntas && $adaYangDiterima) {
                        $poHdr->status_cd = 'COMPLETED';
                    } elseif ($adaYangDiterima) {
                        $poHdr->status_cd = 'PARTIAL';
                    } else {
                        $poHdr->status_cd = 'APPROVED';
                    }

                    $poHdr->catatan_txt = trim(($poHdr->catatan_txt ? $poHdr->catatan_txt . "\n" : "") .
                        "[VOID RETUR - " . date('d/m/Y') . "] Retur {$retur->retur_no} dibatalkan." . ($alasanClean ? " Alasan: {$alasanClean}" : ""));
                    $poHdr->save();
                }
            }

            $retur->status_cd = 'CANCELLED';
            $retur->updated_by = $user?->name ?? 'SYSTEM';
            if ($alasanClean) {
                $retur->alasan_txt = trim(($retur->alasan_txt ? $retur->alasan_txt . "\n" : "") .
                    "[VOID - " . date('d/m/Y H:i') . "] {$alasanClean}");
            }
            $retur->save();

            return $retur->fresh(['details.barang', 'supplier', 'gudang', 'po']);
        });
    }

    /**
     * Mengambil daftar batch barang yang tersedia (sisa_qty > 0) di suatu gudang.
     * Menyematkan metadata histori penerimaan (GRN & Supplier) untuk mode Non-PO per Supplier.
     */
    public function getAvailableBatches(int $gudangId, ?int $barangId = null, ?int $supplierId = null): Collection
    {
        $query = DatStokBatch::with(['barang.satuanDasar'])
            ->where('gudang_id', $gudangId)
            ->where('deleted_st', false)
            ->where('sisa_qty', '>', 0);

        if ($barangId) {
            $query->where('barang_id', $barangId);
        }

        $batches = $query->orderBy('barang_id')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($batches->isEmpty()) {
            return $batches;
        }

        $barangIds = $batches->pluck('barang_id')->unique()->values()->all();
        $batchNos = $batches->pluck('batch_no')->filter()->unique()->values()->all();

        $grnLookup = [];
        $grnRefsLookup = [];
        if (!empty($barangIds) && !empty($batchNos)) {
            $grnRows = DatTerimaDtl::query()
                ->join('dat_terima_hdr', 'dat_terima_dtl.terima_id', '=', 'dat_terima_hdr.terima_id')
                ->leftJoin('mst_supplier', 'dat_terima_hdr.supplier_id', '=', 'mst_supplier.supplier_id')
                ->where('dat_terima_dtl.deleted_st', false)
                ->where('dat_terima_hdr.deleted_st', false)
                ->where('dat_terima_hdr.status_cd', '!=', 'CANCELLED')
                ->where('dat_terima_hdr.gudang_id', $gudangId)
                ->whereIn('dat_terima_dtl.barang_id', $barangIds)
                ->whereIn('dat_terima_dtl.batch_no', $batchNos)
                ->orderByDesc('dat_terima_hdr.terima_tgl')
                ->orderByDesc('dat_terima_dtl.terimadtl_id')
                ->select([
                    'dat_terima_dtl.barang_id',
                    'dat_terima_dtl.batch_no',
                    'dat_terima_dtl.terima_id',
                    'dat_terima_dtl.harga_netto',
                    'dat_terima_dtl.harga_nominal',
                    'dat_terima_dtl.ppn_persen',
                    'dat_terima_hdr.supplier_id',
                    'dat_terima_hdr.terima_no',
                    'dat_terima_hdr.terima_tgl',
                    'dat_terima_hdr.suratjalan_no',
                    'dat_terima_hdr.po_id',
                    'mst_supplier.supplier_nm',
                ])
                ->get();

            foreach ($grnRows as $row) {
                $key = $row->barang_id . '|' . $row->batch_no;
                if (!isset($grnLookup[$key])) {
                    $grnLookup[$key] = $row;
                }

                $rowTerimaTgl = null;
                if (!empty($row->terima_tgl)) {
                    $rowTerimaTgl = $row->terima_tgl instanceof \Carbon\CarbonInterface
                        ? $row->terima_tgl->format('d/m/Y')
                        : date('d/m/Y', strtotime((string) $row->terima_tgl));
                }
                $rowPoId = ($row->po_id !== null && (int) $row->po_id > 0) ? (int) $row->po_id : null;

                $grnRefsLookup[$key][] = [
                    'terima_id'     => (int) $row->terima_id,
                    'terima_no'     => $row->terima_no,
                    'terima_tgl'    => $rowTerimaTgl,
                    'suratjalan_no' => $row->suratjalan_no,
                    'po_id'         => $rowPoId,
                    'supplier_id'   => $row->supplier_id ? (int) $row->supplier_id : null,
                    'supplier_nm'   => $row->supplier_nm,
                    'is_non_po'     => $rowPoId === null,
                ];
            }
        }

        foreach ($batches as $batch) {
            $key = $batch->barang_id . '|' . $batch->batch_no;
            $grn = $grnLookup[$key] ?? null;
            $grnRefs = $grnRefsLookup[$key] ?? [];

            $hargaBeli = (float) $batch->harga_satuan;
            if ($grn) {
                if ((float) ($grn->harga_netto ?? 0) > 0) {
                    $hargaBeli = (float) $grn->harga_netto;
                } elseif ((float) ($grn->harga_nominal ?? 0) > 0) {
                    $hargaBeli = (float) $grn->harga_nominal;
                }
            }

            $terimaTgl = null;
            if ($grn && !empty($grn->terima_tgl)) {
                $terimaTgl = $grn->terima_tgl instanceof \Carbon\CarbonInterface
                    ? $grn->terima_tgl->format('d/m/Y')
                    : date('d/m/Y', strtotime((string) $grn->terima_tgl));
            }

            $grnSupplierId = $grn && $grn->supplier_id ? (int) $grn->supplier_id : null;
            $poId = ($grn && $grn->po_id !== null && (int) $grn->po_id > 0) ? (int) $grn->po_id : null;

            $batch->setAttribute('grade_cd', !empty($batch->grade_cd) ? strtoupper(trim((string) $batch->grade_cd)) : null);
            $batch->setAttribute('supplier_id', $grnSupplierId);
            $batch->setAttribute('supplier_nm', $grn->supplier_nm ?? null);
            $batch->setAttribute('terima_id', $grn ? (int) $grn->terima_id : null);
            $batch->setAttribute('terima_no', $grn->terima_no ?? null);
            $batch->setAttribute('terima_tgl', $terimaTgl);
            $batch->setAttribute('suratjalan_no', $grn->suratjalan_no ?? null);
            $batch->setAttribute('po_id', $poId);
            $batch->setAttribute('is_non_po', (bool) ($grn && $poId === null));
            $batch->setAttribute('harga_beli', $hargaBeli);
            $batch->setAttribute('ppn_persen', $grn ? (float) ($grn->ppn_persen ?? 0) : 0.0);
            $batch->setAttribute('is_supplier_match', $supplierId !== null && $grnSupplierId !== null && $grnSupplierId === (int) $supplierId);
            $batch->setAttribute('has_grn_history', $grn !== null);
            $batch->setAttribute('grn_refs', $grnRefs);
        }

        return $batches;
    }

    /**
     * Ringkasan jumlah batch aktif dan total sisa stok per supplier di suatu gudang.
     * Menggunakan PostgreSQL DISTINCT ON (barang_id, batch_no) agar bebas double-count.
     */
    public function getSupplierStockSummary(int $gudangId): array
    {
        $latestGrnSub = DB::table('dat_terima_dtl as d')
            ->join('dat_terima_hdr as h', 'd.terima_id', '=', 'h.terima_id')
            ->where('d.deleted_st', false)
            ->where('h.deleted_st', false)
            ->where('h.status_cd', '!=', 'CANCELLED')
            ->where('h.gudang_id', $gudangId)
            ->whereNotNull('h.supplier_id')
            ->selectRaw('DISTINCT ON (d.barang_id, d.batch_no) d.barang_id, d.batch_no, h.supplier_id, h.po_id')
            ->orderBy('d.barang_id')
            ->orderBy('d.batch_no')
            ->orderByDesc('h.terima_tgl')
            ->orderByDesc('d.terimadtl_id');

        $rows = DB::table('dat_stok_batch as sb')
            ->joinSub($latestGrnSub, 'grn', function ($join) {
                $join->on('sb.barang_id', '=', 'grn.barang_id')
                    ->on('sb.batch_no', '=', 'grn.batch_no');
            })
            ->where('sb.gudang_id', $gudangId)
            ->where('sb.deleted_st', false)
            ->where('sb.sisa_qty', '>', 0)
            ->groupBy('grn.supplier_id')
            ->selectRaw('
                grn.supplier_id,
                COUNT(*) as total_batch,
                COUNT(CASE WHEN grn.po_id IS NOT NULL AND grn.po_id > 0 THEN 1 END) as po_batch_count,
                COUNT(CASE WHEN grn.po_id IS NULL OR grn.po_id <= 0 THEN 1 END) as non_po_batch_count,
                COALESCE(SUM(sb.sisa_qty), 0) as total_sisa_qty,
                COALESCE(SUM(CASE WHEN grn.po_id IS NOT NULL AND grn.po_id > 0 THEN sb.sisa_qty ELSE 0 END), 0) as po_sisa_qty,
                COALESCE(SUM(CASE WHEN grn.po_id IS NULL OR grn.po_id <= 0 THEN sb.sisa_qty ELSE 0 END), 0) as non_po_sisa_qty
            ')
            ->get();

        $summary = [];
        foreach ($rows as $row) {
            $summary[(int) $row->supplier_id] = [
                'total_batch'        => (int) $row->total_batch,
                'po_batch_count'     => (int) $row->po_batch_count,
                'non_po_batch_count' => (int) $row->non_po_batch_count,
                'total_sisa_qty'     => round((float) $row->total_sisa_qty, 4),
                'po_sisa_qty'        => round((float) $row->po_sisa_qty, 4),
                'non_po_sisa_qty'    => round((float) $row->non_po_sisa_qty, 4),
            ];
        }

        return $summary;
    }

    /**
     * Mengambil daftar dokumen penerimaan (GRN) Non-PO aktif per gudang dan supplier
     * yang masih memiliki minimal 1 item dengan sisa_grn_qty > 0 dan stok_sisa_qty > 0.
     */
    public function getNonPoGrns(int $gudangId, ?int $supplierId = null): array
    {
        $query = DatTerimaHdr::with(['supplier', 'details'])
            ->whereNull('po_id')
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'CANCELLED')
            ->where('gudang_id', $gudangId);

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        $grns = $query->orderByDesc('terima_tgl')
            ->orderByDesc('terima_id')
            ->limit(100)
            ->get();

        if ($grns->isEmpty()) {
            return [];
        }

        $terimaIds = $grns->pluck('terima_id')->all();

        $returnedRows = DB::table('dat_retur_dtl as rd')
            ->join('dat_retur_hdr as rh', 'rd.retur_id', '=', 'rh.retur_id')
            ->where('rd.deleted_st', false)
            ->where('rh.deleted_st', false)
            ->where('rh.status_cd', '!=', 'CANCELLED')
            ->whereIn('rh.terima_id', $terimaIds)
            ->groupBy('rh.terima_id', 'rd.barang_id')
            ->selectRaw('rh.terima_id, rd.barang_id, COALESCE(SUM(rd.retur_qty), 0) as total_retur')
            ->get();

        $returnedLookup = [];
        foreach ($returnedRows as $r) {
            $returnedLookup[$r->terima_id . '|' . $r->barang_id] = (float) $r->total_retur;
        }

        $activeBatches = DatStokBatch::where('gudang_id', $gudangId)
            ->where('deleted_st', false)
            ->where('sisa_qty', '>', 0)
            ->get()
            ->keyBy(fn ($b) => $b->barang_id . '|' . $b->batch_no);

        return $grns->filter(function ($grn) use ($returnedLookup, $activeBatches) {
            $activeDetails = $grn->details->where('deleted_st', false);
            if ($activeDetails->isEmpty()) {
                return false;
            }

            $receivedByBarang = $activeDetails
                ->groupBy('barang_id')
                ->map(fn ($rows) => (float) $rows->sum('terima_qty'));

            foreach ($activeDetails as $dtl) {
                if ((float) $dtl->terima_qty <= 0) {
                    continue;
                }

                $totalGrnBarang = (float) ($receivedByBarang[$dtl->barang_id] ?? 0);
                $prevRetur = (float) ($returnedLookup[$grn->terima_id . '|' . $dtl->barang_id] ?? 0);
                $sisaGrnBarang = max(0.0, $totalGrnBarang - $prevRetur);

                $stokBatch = $activeBatches->get($dtl->barang_id . '|' . $dtl->batch_no);
                $stokSisa = $stokBatch ? (float) $stokBatch->sisa_qty : 0.0;

                if ($sisaGrnBarang > 0 && $stokSisa > 0) {
                    return true;
                }
            }

            return false;
        })
        ->map(function ($grn) {
            $billing = $this->resolveBillingStatus((int) $grn->terima_id, null);

            return [
                'terima_id'     => (int) $grn->terima_id,
                'terima_no'     => $grn->terima_no,
                'terima_tgl'    => $grn->terima_tgl ? $grn->terima_tgl->format('d/m/Y') : null,
                'suratjalan_no' => $grn->suratjalan_no,
                'supplier_id'   => $grn->supplier_id ? (int) $grn->supplier_id : null,
                'supplier_nm'   => $grn->supplier?->supplier_nm,
                'billing_badge' => $billing['billing_badge'],
            ];
        })
        ->values()
        ->all();
    }

    /**
     * Mengecek status faktur hutang (billing_status) berdasarkan terima_id atau po_no
     * untuk menentukan apakah opsi Potong Tagihan (CREDIT_NOTE) masih diperbolehkan.
     */
    public function resolveBillingStatus(?int $terimaId = null, ?string $poNo = null): array
    {
        if (!$terimaId && empty($poNo)) {
            return $this->buildBillingStatusPayload(null);
        }

        $hutang = DatHutangHdr::query()
            ->where('deleted_st', false)
            ->whereNotIn('status_cd', ['DIBATALKAN', 'CANCELLED'])
            ->where(function ($q) use ($terimaId, $poNo) {
                $hasCondition = false;
                if ($terimaId) {
                    $q->whereHas('details', function ($dq) use ($terimaId) {
                        $dq->where('terima_id', $terimaId)
                           ->where('deleted_st', false);
                    });
                    $hasCondition = true;
                }
                if (!empty($poNo)) {
                    if ($hasCondition) {
                        $q->orWhere('po_no', $poNo);
                    } else {
                        $q->where('po_no', $poNo);
                    }
                }
            })
            ->orderByRaw("CASE WHEN status_cd = 'POSTED' THEN 0 ELSE 1 END")
            ->orderByDesc('hutang_id')
            ->first();

        return $this->buildBillingStatusPayload($hutang);
    }

    /**
     * Batch resolver untuk billing_badge per po_no agar dropdown PO bebas query N+1.
     */
    public function resolveBillingBadgesByPoNos(array $poNos): array
    {
        $cleanPoNos = array_values(array_unique(array_filter(array_map('trim', $poNos))));
        if (empty($cleanPoNos)) {
            return [];
        }

        $hutangRows = DatHutangHdr::query()
            ->where('deleted_st', false)
            ->whereNotIn('status_cd', ['DIBATALKAN', 'CANCELLED'])
            ->whereIn('po_no', $cleanPoNos)
            ->orderByRaw("CASE WHEN status_cd = 'POSTED' THEN 0 ELSE 1 END")
            ->orderByDesc('hutang_id')
            ->get();

        $badges = [];
        foreach ($cleanPoNos as $poNo) {
            $badges[$poNo] = 'Belum Faktur';
        }

        foreach ($hutangRows->groupBy('po_no') as $poNo => $rows) {
            $payload = $this->buildBillingStatusPayload($rows->first());
            $badges[$poNo] = $payload['billing_badge'];
        }

        return $badges;
    }

    private function buildBillingStatusPayload(?DatHutangHdr $hutang): array
    {
        if (!$hutang) {
            return [
                'status'              => 'UNBILLED',
                'hutang_id'           => null,
                'hutang_no'           => null,
                'status_cd'           => null,
                'status_pembayaran'   => null,
                'total_dibayar'       => 0.0,
                'credit_note_allowed' => true,
                'billing_badge'       => 'Belum Faktur',
                'label'               => 'Status Tagihan: Belum Masuk Faktur — Bisa Kirim Ulang, Potong Tagihan, atau Refund Tunai.',
            ];
        }

        $statusCd = strtoupper(trim((string) ($hutang->status_cd ?? '')));
        $statusPembayaran = strtoupper(trim((string) ($hutang->status_pembayaran ?? '')));
        $totalDibayar = (float) ($hutang->total_dibayar ?? 0);
        $hutangNo = (string) ($hutang->hutang_no ?? '-');

        if ($statusPembayaran === 'LUNAS') {
            $status = 'LUNAS';
        } elseif ($statusPembayaran === 'SEBAGIAN' || $totalDibayar > 0) {
            $status = 'SEBAGIAN';
        } elseif ($statusCd === 'POSTED') {
            $status = 'POSTED';
        } else {
            $status = 'DRAFT';
        }

        $creditNoteAllowed = !($statusCd === 'POSTED' || $statusPembayaran === 'LUNAS' || $totalDibayar > 0);

        $billingBadge = match ($status) {
            'LUNAS'    => 'Faktur Lunas',
            'SEBAGIAN' => 'Dibayar Sebagian',
            'POSTED'   => 'Faktur POSTED',
            default    => 'Draft Faktur',
        };

        $statusDetail = match ($status) {
            'LUNAS'    => 'POSTED / Lunas',
            'SEBAGIAN' => 'Dibayar Sebagian',
            'POSTED'   => 'POSTED',
            default    => 'Draft',
        };

        $label = $status === 'DRAFT'
            ? "Status Tagihan: Draft Faktur ({$hutangNo}) — Belum diverifikasi, Potong Tagihan masih tersedia."
            : "Status Tagihan: Faktur {$hutangNo} ({$statusDetail}) — Potong Tagihan dinonaktifkan, gunakan Kirim Ulang atau Refund Tunai.";

        return [
            'status'              => $status,
            'hutang_id'           => (int) $hutang->hutang_id,
            'hutang_no'           => $hutangNo,
            'status_cd'           => $statusCd !== '' ? $statusCd : null,
            'status_pembayaran'   => $statusPembayaran !== '' ? $statusPembayaran : null,
            'total_dibayar'       => $totalDibayar,
            'credit_note_allowed' => $creditNoteAllowed,
            'billing_badge'       => $billingBadge,
            'label'               => $label,
        ];
    }

    /**
     * Mengambil detail item & batch dari dokumen GRN tertentu beserta sisa qty yang belum diretur.
     */
    public function getGrnData(int $terimaId): array
    {
        $grn = DatTerimaHdr::with(['supplier', 'po', 'details.barang.satuanDasar'])
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'CANCELLED')
            ->findOrFail($terimaId);

        $returnedByBarang = DatReturDtl::query()
            ->where('deleted_st', false)
            ->whereHas('header', function ($hq) use ($terimaId) {
                $hq->where('terima_id', $terimaId)
                    ->where('deleted_st', false)
                    ->where('status_cd', '!=', 'CANCELLED');
            })
            ->selectRaw('barang_id, SUM(retur_qty) as total_retur')
            ->groupBy('barang_id')
            ->pluck('total_retur', 'barang_id');

        $receivedByBarang = $grn->details
            ->where('deleted_st', false)
            ->groupBy('barang_id')
            ->map(fn ($rows) => (float) $rows->sum('terima_qty'));

        $activeBatchRows = DatStokBatch::where('gudang_id', $grn->gudang_id)
            ->where('deleted_st', false)
            ->where('sisa_qty', '>', 0)
            ->get();

        $activeBatches = $activeBatchRows->keyBy(
            fn ($b) => $b->barang_id . '|' . $b->batch_no . '|' . strtoupper(trim((string) ($b->grade_cd ?? '')))
        );

        $activeBatchesFallback = $activeBatchRows
            ->groupBy(fn ($b) => $b->barang_id . '|' . $b->batch_no)
            ->map(fn ($rows) => [
                'sisa_qty' => (float) $rows->sum('sisa_qty'),
                'expired_tgl' => $rows->firstWhere('expired_tgl', '!=', null)?->expired_tgl,
            ]);

        $groupedDetails = $grn->details
            ->where('deleted_st', false)
            ->filter(fn ($dtl) => (float) $dtl->terima_qty > 0)
            ->groupBy(fn ($dtl) => $dtl->barang_id . '|' . $dtl->batch_no . '|' . strtoupper(trim((string) ($dtl->grade_cd ?? ''))));

        $items = [];
        foreach ($groupedDetails as $group) {
            $firstDtl = $group->first();
            $terimaQty = (float) $group->sum('terima_qty');
            if ($terimaQty <= 0) {
                continue;
            }

            $totalGrnBarang = (float) ($receivedByBarang[$firstDtl->barang_id] ?? $terimaQty);
            $prevRetur = (float) ($returnedByBarang[$firstDtl->barang_id] ?? 0);
            $sisaGrnBarang = max(0.0, $totalGrnBarang - $prevRetur);

            if ($sisaGrnBarang <= 0) {
                continue;
            }

            $gradeCd = strtoupper(trim((string) ($firstDtl->grade_cd ?? '')));
            $batchKey = $firstDtl->barang_id . '|' . $firstDtl->batch_no . '|' . $gradeCd;
            $fallbackKey = $firstDtl->barang_id . '|' . $firstDtl->batch_no;

            $stokBatch = $activeBatches->get($batchKey);
            $fallbackBatch = $activeBatchesFallback->get($fallbackKey);

            $stokSisa = $stokBatch
                ? (float) $stokBatch->sisa_qty
                : ($fallbackBatch ? (float) $fallbackBatch['sisa_qty'] : 0.0);
            $expiredTgl = $stokBatch && $stokBatch->expired_tgl
                ? $stokBatch->expired_tgl->format('d/m/Y')
                : (($fallbackBatch['expired_tgl'] ?? null) ? $fallbackBatch['expired_tgl']->format('d/m/Y') : null);

            $totalHarga = $group->sum(function ($dtl) {
                $qty = (float) $dtl->terima_qty;
                $hargaDtl = (float) ($dtl->harga_netto ?? 0) > 0
                    ? (float) $dtl->harga_netto
                    : (float) ($dtl->harga_nominal ?? 0);
                return $qty * $hargaDtl;
            });
            $harga = round($totalHarga / $terimaQty, 4);

            $totalPpnWeighted = $group->sum(function ($dtl) use ($grn) {
                $qty = (float) $dtl->terima_qty;
                $ppnDtl = (float) ($dtl->ppn_persen ?? $grn->ppn_persen ?? 0);
                return $qty * $ppnDtl;
            });
            $ppnPersen = round($totalPpnWeighted / $terimaQty, 4);

            $items[] = [
                'terimadtl_id'  => (int) $firstDtl->terimadtl_id,
                'podtl_id'      => $firstDtl->podtl_id ? (int) $firstDtl->podtl_id : null,
                'barang_id'     => (int) $firstDtl->barang_id,
                'barang_nm'     => $firstDtl->barang?->barang_nm,
                'barang_cd'     => $firstDtl->barang?->barang_cd,
                'satuan'        => $firstDtl->barang?->satuanDasar?->satuan_nm ?? 'Satuan',
                'batch_no'      => $firstDtl->batch_no,
                'grade_cd'      => $gradeCd !== '' ? $gradeCd : null,
                'expired_tgl'   => $expiredTgl,
                'terima_qty'    => round($terimaQty, 4),
                'sisa_grn_qty'  => round($sisaGrnBarang, 4),
                'stok_sisa_qty' => round($stokSisa, 4),
                'max_retur_qty' => round(min($terimaQty, $sisaGrnBarang, $stokSisa), 4),
                'harga_nominal' => $harga,
                'ppn_persen'    => $ppnPersen,
            ];
        }

        return [
            'terima_id'              => (int) $grn->terima_id,
            'terima_no'              => $grn->terima_no,
            'terima_tgl'             => $grn->terima_tgl ? $grn->terima_tgl->format('d/m/Y') : null,
            'suratjalan_no'          => $grn->suratjalan_no,
            'suratjalan_supplier_no' => $grn->suratjalan_no ?: $grn->terima_no,
            'supplier_id'            => $grn->supplier_id ? (int) $grn->supplier_id : null,
            'supplier_nm'            => $grn->supplier?->supplier_nm,
            'gudang_id'              => (int) $grn->gudang_id,
            'ppn_persen'             => (float) ($grn->ppn_persen ?? 0),
            'billing_status'         => $this->resolveBillingStatus($grn->terima_id, $grn->po?->po_no),
            'items'                  => $items,
        ];
    }
}

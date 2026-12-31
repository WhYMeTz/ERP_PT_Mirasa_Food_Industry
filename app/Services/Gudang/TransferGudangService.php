<?php

namespace App\Services\Gudang;

use App\Models\Gudang\DatStokBatch;
use App\Models\Gudang\DatTransferDtl;
use App\Models\Gudang\DatTransferHdr;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TransferGudangService
{
    protected JurnalService $jurnalService;
    protected PengaturanJurnalService $pengaturanJurnalService;

    public function __construct(
        protected StokService $stokService,
        protected CodeGeneratorService $codeGenerator,
        ?JurnalService $jurnalService = null,
        ?PengaturanJurnalService $pengaturanJurnalService = null
    ) {
        $this->jurnalService = $jurnalService ?? app(JurnalService::class);
        $this->pengaturanJurnalService = $pengaturanJurnalService ?? app(PengaturanJurnalService::class);
    }

    /**
     * Terapkan filter pencarian & hak akses gudang ke query header transfer
     */
    protected function applyHeaderFilters(Builder $query, array $filters = [], string $alias = ''): Builder
    {
        if (isset($filters['allowed_gudang_ids']) && is_array($filters['allowed_gudang_ids'])) {
            $allowedIds = $filters['allowed_gudang_ids'];
            $query->where(function ($q) use ($allowedIds, $alias) {
                $q->whereIn($alias . 'gudang_asal_id', $allowedIds)
                  ->orWhereIn($alias . 'gudang_tujuan_id', $allowedIds);
            });
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search, $alias) {
                $q->where($alias . 'transfer_no', 'ILIKE', "%{$search}%")
                  ->orWhere($alias . 'no_surat_jalan', 'ILIKE', "%{$search}%")
                  ->orWhere($alias . 'no_segel', 'ILIKE', "%{$search}%")
                  ->orWhere($alias . 'sopir_nama', 'ILIKE', "%{$search}%")
                  ->orWhere($alias . 'nopol_kendaraan', 'ILIKE', "%{$search}%")
                  ->orWhere($alias . 'catatan_txt', 'ILIKE', "%{$search}%");
            });
        }

        if (!empty($filters['gudang_asal_id'])) {
            $query->where($alias . 'gudang_asal_id', $filters['gudang_asal_id']);
        }

        if (!empty($filters['gudang_tujuan_id'])) {
            $query->where($alias . 'gudang_tujuan_id', $filters['gudang_tujuan_id']);
        }

        if (!empty($filters['status_st'])) {
            if ($filters['status_st'] === 'SELESAI') {
                $query->whereIn($alias . 'status_st', ['COMPLETED', 'POSTED']);
            } else {
                $query->where($alias . 'status_st', $filters['status_st']);
            }
        }

        if (!empty($filters['tipe_transfer'])) {
            $query->where($alias . 'tipe_transfer', $filters['tipe_transfer']);
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate($alias . 'transfer_tgl', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate($alias . 'transfer_tgl', '<=', $filters['end_date']);
        }

        return $query;
    }

    /**
     * Ambil daftar dokumen transfer dengan filter & paginasi
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = DatTransferHdr::with(['gudangAsal', 'gudangTujuan', 'details.barang.satuanDasar', 'parentPinjaman'])
            ->where('deleted_st', false);

        $this->applyHeaderFilters($query, $filters);

        return $query->orderBy('transfer_tgl', 'desc')
            ->orderBy('transfer_id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Ambil seluruh baris item transfer untuk keperluan Export CSV sesuai filter aktif
     */
    public function getExportItems(array $filters = []): Collection
    {
        $query = DatTransferDtl::with(['header.gudangAsal', 'header.gudangTujuan', 'barang.satuanDasar'])
            ->join('dat_transfer_hdr as hdr', 'hdr.transfer_id', '=', 'dat_transfer_dtl.transfer_id')
            ->select('dat_transfer_dtl.*')
            ->where('dat_transfer_dtl.deleted_st', false)
            ->where('hdr.deleted_st', false);

        $this->applyHeaderFilters($query, $filters, 'hdr.');

        return $query->orderBy('hdr.transfer_tgl', 'desc')
            ->orderBy('hdr.transfer_id', 'desc')
            ->orderBy('dat_transfer_dtl.transfer_dtl_id', 'asc')
            ->get();
    }

    /**
     * Hitung ringkasan KPI status dokumen transfer (menghormati allowed_gudang_ids & filter non-status)
     */
    public function getKpiCounts(array $filters = []): array
    {
        $query = DatTransferHdr::query()->where('deleted_st', false);

        if (isset($filters['allowed_gudang_ids']) && is_array($filters['allowed_gudang_ids'])) {
            $allowedIds = $filters['allowed_gudang_ids'];
            $query->where(function ($q) use ($allowedIds) {
                $q->whereIn('gudang_asal_id', $allowedIds)
                  ->orWhereIn('gudang_tujuan_id', $allowedIds);
            });
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('transfer_no', 'ILIKE', "%{$search}%")
                  ->orWhere('no_surat_jalan', 'ILIKE', "%{$search}%")
                  ->orWhere('sopir_nama', 'ILIKE', "%{$search}%")
                  ->orWhere('nopol_kendaraan', 'ILIKE', "%{$search}%")
                  ->orWhere('catatan_txt', 'ILIKE', "%{$search}%");
            });
        }

        if (!empty($filters['gudang_asal_id'])) {
            $query->where('gudang_asal_id', $filters['gudang_asal_id']);
        }

        if (!empty($filters['gudang_tujuan_id'])) {
            $query->where('gudang_tujuan_id', $filters['gudang_tujuan_id']);
        }

        if (!empty($filters['tipe_transfer'])) {
            $query->where('tipe_transfer', $filters['tipe_transfer']);
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('transfer_tgl', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('transfer_tgl', '<=', $filters['end_date']);
        }

        $rows = $query->selectRaw('status_st, COUNT(*) as agg_total')
            ->groupBy('status_st')
            ->pluck('agg_total', 'status_st');

        $inTransit = (int) ($rows['IN_TRANSIT'] ?? 0);
        $completed = (int) ($rows['COMPLETED'] ?? 0) + (int) ($rows['POSTED'] ?? 0);
        $void = (int) ($rows['VOID'] ?? 0);
        $total = $inTransit + $completed + $void;

        return [
            'total'      => $total,
            'in_transit' => $inTransit,
            'completed'  => $completed,
            'void'       => $void,
        ];
    }

    /**
     * Dapatkan detail transfer berdasarkan ID
     */
    public function getById(int $id): DatTransferHdr
    {
        return DatTransferHdr::with([
            'gudangAsal', 
            'gudangTujuan', 
            'details.barang.satuanDasar',
            'jurnal',
            'parentPinjaman',
            'pengembalianList.gudangAsal',
            'pengembalianList.gudangTujuan',
            'pengembalianList.details.barang.satuanDasar',
            'createdBy',
            'receivedBy',
            'voidBy',
        ])
        ->where('deleted_st', false)
        ->findOrFail($id);
    }

    /**
     * Deteksi status pembayaran hutang supplier untuk suatu barang & batch.
     * Rantai: dat_terima_dtl -> dat_terima_hdr -> dat_hutang_dtl -> dat_hutang_hdr.
     */
    public function resolveBatchPaymentStatus(int $barangId, string $batchNo): array
    {
        $batchNo = trim($batchNo);
        if ($barangId <= 0 || $batchNo === '') {
            return [
                'is_paid'           => false,
                'status_pembayaran' => null,
                'hutang_no'         => null,
            ];
        }

        $rows = DB::table('dat_terima_dtl as td')
            ->join('dat_terima_hdr as th', 'th.terima_id', '=', 'td.terima_id')
            ->join('dat_hutang_dtl as hd', function ($join) {
                $join->on(function ($q) {
                    $q->whereColumn('hd.terima_dtl_id', 'td.terimadtl_id')
                        ->orWhere(function ($q2) {
                            $q2->whereNull('hd.terima_dtl_id')
                                ->whereColumn('hd.terima_id', 'th.terima_id')
                                ->whereColumn('hd.barang_id', 'td.barang_id');
                        });
                });
            })
            ->join('dat_hutang_hdr as hh', 'hh.hutang_id', '=', 'hd.hutang_id')
            ->where('td.barang_id', $barangId)
            ->where('td.batch_no', $batchNo)
            ->where('td.deleted_st', false)
            ->where('th.deleted_st', false)
            ->whereRaw("COALESCE(th.status_cd, '') != 'VOID'")
            ->where('hd.deleted_st', false)
            ->where('hh.deleted_st', false)
            ->whereRaw("COALESCE(hh.status_pembayaran, '') != 'DIBATALKAN'")
            ->select([
                'hh.hutang_no',
                'hh.status_pembayaran',
                'hh.total_dibayar',
            ])
            ->get();

        if ($rows->isEmpty()) {
            return [
                'is_paid'           => false,
                'status_pembayaran' => null,
                'hutang_no'         => null,
            ];
        }

        foreach ($rows as $row) {
            $status = strtoupper(trim((string) ($row->status_pembayaran ?? '')));
            $totalDibayar = (float) ($row->total_dibayar ?? 0);
            if (in_array($status, ['LUNAS', 'SEBAGIAN'], true) || $totalDibayar > 0) {
                return [
                    'is_paid'           => true,
                    'status_pembayaran' => $status !== '' ? $status : 'SEBAGIAN',
                    'hutang_no'         => $row->hutang_no,
                ];
            }
        }

        $first = $rows->first();
        return [
            'is_paid'           => false,
            'status_pembayaran' => $first->status_pembayaran ?? null,
            'hutang_no'         => $first->hutang_no ?? null,
        ];
    }

    /**
     * Ambil daftar batch barang yang tersedia (sisa_qty > 0) di gudang asal
     */
    public function getAvailableStockBatches(int $gudangId, ?int $barangId = null)
    {
        $query = DatStokBatch::with(['barang.satuanDasar', 'barang.jenisBarang'])
            ->where('gudang_id', $gudangId)
            ->where('sisa_qty', '>', 0)
            ->where('deleted_st', false)
            ->whereRaw("COALESCE(status_batch, 'RELEASED') = 'RELEASED'");

        if ($barangId) {
            $query->where('barang_id', $barangId);
        }

        $batches = $query->orderBy('barang_id', 'asc')
            ->orderBy('created_at', 'asc') // FIFO
            ->get();

        $paymentCache = [];
        foreach ($batches as $batch) {
            $cacheKey = $batch->barang_id . '|' . (string) $batch->batch_no;
            if (!isset($paymentCache[$cacheKey])) {
                $paymentCache[$cacheKey] = $this->resolveBatchPaymentStatus((int) $batch->barang_id, (string) $batch->batch_no);
            }
            $payInfo = $paymentCache[$cacheKey];
            $batch->setAttribute('is_paid', $payInfo['is_paid']);
            $batch->setAttribute('payment_status', $payInfo['status_pembayaran']);
            $batch->setAttribute('hutang_no', $payInfo['hutang_no']);
        }

        return $batches;
    }

    /**
     * Simpan transaksi Transfer Antar-Gudang
     * Mengurangi stok di Gudang Asal dan Menambah stok di Gudang Tujuan secara real-time.
     */
    public function storeTransfer(array $data, User $user): DatTransferHdr
    {
        return DB::transaction(function () use ($data, $user) {
            $gudangAsalId = (int) $data['gudang_asal_id'];
            $gudangTujuanId = (int) $data['gudang_tujuan_id'];

            if ($gudangAsalId === $gudangTujuanId) {
                throw new Exception("Gudang asal dan gudang tujuan tidak boleh sama.");
            }

            $gudangAsal = MstGudang::findOrFail($gudangAsalId);
            $gudangTujuan = MstGudang::findOrFail($gudangTujuanId);

            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 barang yang ditransfer.");
            }

            $transferTgl = !empty($data['transfer_tgl']) ? $data['transfer_tgl'] : date('Y-m-d');
            $isTransit = (bool) ($data['is_transit'] ?? false);

            $entityAsal = $this->resolveEntityCode($gudangAsal);
            $entityTujuan = $this->resolveEntityCode($gudangTujuan);
            $isCrossEntity = ($entityAsal !== '' && $entityTujuan !== '' && $entityAsal !== $entityTujuan);
            if ($isCrossEntity) {
                $isTransit = true;
            }
            $tipeTransfer = $isCrossEntity ? 'PINJAMAN' : 'INTERNAL';
            $loanStatusSt = ($isCrossEntity && !$isTransit) ? 'DIPINJAMKAN' : 'NONE';

            $candidateNo = !empty($data['transfer_no']) ? trim((string) $data['transfer_no']) : '';
            $isValidPattern = $candidateNo !== ''
                && preg_match('/^\d{3,}\/TRF\/[A-Z0-9\-]+\/\d{2}\/\d{2}$/i', $candidateNo) === 1
                && $this->codeGenerator->matchesDocumentEntity($candidateNo, 'TRF', $gudangAsal);

            if ($isValidPattern && !DatTransferHdr::where('transfer_no', $candidateNo)->lockForUpdate()->exists()) {
                $transferNo = $candidateNo;
            } else {
                do {
                    $transferNo = $this->codeGenerator->generateTransferNo($transferTgl, null, $gudangAsal);
                    $exists = DatTransferHdr::where('transfer_no', $transferNo)->lockForUpdate()->exists();
                } while ($exists);
            }

            // 1. Buat Header Transfer
            $header = DatTransferHdr::create([
                'transfer_no'      => $transferNo,
                'transfer_tgl'     => $transferTgl,
                'gudang_asal_id'   => $gudangAsalId,
                'gudang_tujuan_id' => $gudangTujuanId,
                'no_surat_jalan'   => !empty($data['no_surat_jalan']) ? trim($data['no_surat_jalan']) : null,
                'no_segel'         => !empty($data['no_segel']) ? trim($data['no_segel']) : null,
                'sopir_nama'       => !empty($data['sopir_nama']) ? trim($data['sopir_nama']) : null,
                'nopol_kendaraan'  => !empty($data['nopol_kendaraan']) ? trim($data['nopol_kendaraan']) : null,
                'catatan_txt'      => !empty($data['catatan_txt']) ? trim($data['catatan_txt']) : null,
                'status_st'                => $isTransit ? 'IN_TRANSIT' : 'POSTED',
                'tipe_transfer'            => $tipeTransfer,
                'loan_status_st'           => $loanStatusSt,
                'total_qty'                => 0,
                'total_nilai'              => 0,
                'total_nilai_pinjaman'     => 0,
                'total_nilai_dikembalikan' => 0,
                'created_by'       => $user->name ?? 'SYSTEM',
                'updated_by'       => $user->name ?? 'SYSTEM',
            ]);

            $totalQty = 0;
            $totalNilai = 0;
            $processedKeys = [];

            // 2. Loop detail item transfer
            foreach ($items as $item) {
                $barangId = (int) $item['barang_id'];
                $batchNo = trim($item['batch_no'] ?? '');
                $qtyTransfer = (float) ($item['qty_transfer'] ?? 0);

                if ($qtyTransfer <= 0) {
                    continue;
                }

                if (empty($batchNo)) {
                    throw new Exception("Nomor batch wajib dipilih untuk setiap barang yang dipindahkan.");
                }

                $barang = null;
                $gradeCdInput = !empty($item['grade_cd']) ? strtoupper(trim((string) $item['grade_cd'])) : null;
                if ($gradeCdInput !== null && in_array($gradeCdInput, ['NON_GRADE', 'NON GRADE'], true)) {
                    $gradeCdInput = 'NON-GRADE';
                }

                $stokAsalQuery = DatStokBatch::where('gudang_id', $gudangAsalId)
                    ->where('barang_id', $barangId)
                    ->where('batch_no', $batchNo)
                    ->where('deleted_st', false);

                if ($gradeCdInput !== null) {
                    $gradeCd = $gradeCdInput;
                    $stokAsal = (clone $stokAsalQuery)->where('grade_cd', $gradeCd)->lockForUpdate()->first();
                } else {
                    $barang = MstBarang::find($barangId);
                    $defaultGrade = $barang?->hasGrade() ? 'A' : 'NON-GRADE';
                    $stokAsal = (clone $stokAsalQuery)->where('grade_cd', $defaultGrade)->lockForUpdate()->first();
                    if (!$stokAsal) {
                        $stokAsal = (clone $stokAsalQuery)->orderByDesc('sisa_qty')->lockForUpdate()->first();
                    }
                    $gradeCd = $stokAsal?->grade_cd ?? $defaultGrade;
                }

                $compositeKey = "{$barangId}|{$batchNo}|{$gradeCd}";
                if (isset($processedKeys[$compositeKey])) {
                    $barang = $barang ?? MstBarang::find($barangId);
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Duplikasi item transfer terdeteksi untuk barang '{$barangNm}', batch '{$batchNo}', grade '{$gradeCd}'. Gabungkan kuantitasnya dalam satu baris.");
                }
                $processedKeys[$compositeKey] = true;

                if (!$stokAsal) {
                    $barang = $barang ?? MstBarang::find($barangId);
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Batch '{$batchNo}' untuk barang '{$barangNm}' tidak ditemukan di gudang asal ({$gudangAsal->gudang_nm}).");
                }

                $statusBatch = strtoupper((string) ($stokAsal->status_batch ?? 'RELEASED'));
                if ($statusBatch !== 'RELEASED') {
                    $barang = $barang ?? MstBarang::find($barangId);
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Batch '{$batchNo}' untuk barang '{$barangNm}' berstatus '{$statusBatch}' dan tidak dapat ditransfer (hanya batch berstatus RELEASED yang diizinkan).");
                }

                $sisaQtyAsal = (float) $stokAsal->sisa_qty;
                if ($qtyTransfer > $sisaQtyAsal) {
                    $barang = MstBarang::find($barangId);
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Stok batch '{$batchNo}' ({$barangNm}) di {$gudangAsal->gudang_nm} tidak mencukupi (Tersedia: {$sisaQtyAsal}, Diminta: {$qtyTransfer}).");
                }

                if ($isCrossEntity) {
                    $paymentInfo = $this->resolveBatchPaymentStatus($barangId, $batchNo);
                    if ($paymentInfo['is_paid'] === true) {
                        $barang = $barang ?? MstBarang::find($barangId);
                        $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                        $hutangRef = !empty($paymentInfo['hutang_no']) ? " (Hutang: {$paymentInfo['hutang_no']})" : '';
                        throw new Exception("Transfer lintas entitas ({$entityAsal} -> {$entityTujuan}) ditolak: Barang '{$barangNm}' batch '{$batchNo}' sudah berstatus {$paymentInfo['status_pembayaran']}{$hutangRef} dan tidak dapat dipinjamkan.");
                    }
                }

                $hargaSatuan = (float) $stokAsal->harga_satuan;
                $expiredTgl = $stokAsal->expired_tgl;
                $totalHarga = $qtyTransfer * $hargaSatuan;

                // A. Potong stok di Gudang Asal
                $ketOut = "Transfer Keluar ({$transferNo}) ke {$gudangTujuan->gudang_nm}";
                $this->stokService->deductStock(
                    gudangId: $gudangAsalId,
                    barangId: $barangId,
                    batchNo: $batchNo,
                    qty: $qtyTransfer,
                    dokumenNo: $transferNo,
                    keterangan: $ketOut,
                    gradeCd: $gradeCd
                );

                // B. Tambah stok di Gudang Tujuan (hanya jika langsung diterima / bukan In-Transit)
                if (!$isTransit) {
                    $ketIn = "Transfer Masuk ({$transferNo}) dari {$gudangAsal->gudang_nm}";
                    $this->stokService->addStock(
                        gudangId: $gudangTujuanId,
                        barangId: $barangId,
                        batchNo: $batchNo,
                        qty: $qtyTransfer,
                        hargaSatuan: $hargaSatuan,
                        dokumenNo: $transferNo,
                        expiredTgl: $expiredTgl ? $expiredTgl->format('Y-m-d') : null,
                        keterangan: $ketIn,
                        gradeCd: $gradeCd
                    );
                }

                // C. Catat baris detail transfer
                DatTransferDtl::create([
                    'transfer_id'  => $header->transfer_id,
                    'barang_id'    => $barangId,
                    'batch_no'     => $batchNo,
                    'grade_cd'     => $gradeCd,
                    'expired_tgl'  => $expiredTgl,
                    'qty_transfer' => $qtyTransfer,
                    'qty_terima'   => $isTransit ? null : $qtyTransfer,
                    'qty_selisih'  => 0,
                    'harga_satuan' => $hargaSatuan,
                    'total_harga'  => $totalHarga,
                    'catatan_txt'  => !empty($item['catatan_txt']) ? trim($item['catatan_txt']) : null,
                    'created_by'   => $user->name ?? 'SYSTEM',
                    'updated_by'   => $user->name ?? 'SYSTEM',
                ]);

                $totalQty += $qtyTransfer;
                $totalNilai += $totalHarga;
            }

            if ($totalQty <= 0) {
                throw new Exception("Total barang yang ditransfer harus lebih besar dari 0.");
            }

            // Update total di Header
            $header->update([
                'total_qty'            => $totalQty,
                'total_nilai'          => $totalNilai,
                'total_nilai_pinjaman' => ($isCrossEntity && !$isTransit) ? $totalNilai : 0,
            ]);

            if (!$isTransit) {
                $header->load(['details.barang.jenisBarang', 'gudangAsal', 'gudangTujuan']);
                $this->createTransferJournalIfNeeded($header, $user);
            }

            return $header;
        });
    }

    /**
     * Konfirmasi Penerimaan Barang Transfer (Tahap 2: IN_TRANSIT -> COMPLETED)
     * Menambahkan stok ke gudang tujuan sesuai qty_terima dan mencatat susut/selisih bila ada.
     */
    public function receiveTransfer(int $transferId, ?string $notes, User $user, array $itemsInput = []): DatTransferHdr
    {
        return DB::transaction(function () use ($transferId, $notes, $user, $itemsInput) {
            $header = DatTransferHdr::with(['details.barang.jenisBarang', 'gudangAsal', 'gudangTujuan'])
                ->lockForUpdate()
                ->findOrFail($transferId);

            if ($header->status_st !== 'IN_TRANSIT') {
                throw new Exception("Hanya dokumen transfer berstatus IN_TRANSIT yang dapat dikonfirmasi penerimaannya (status saat ini: {$header->status_st}).");
            }

            $gudangAsalNm = $header->gudangAsal?->gudang_nm ?? 'Gudang Asal';
            $totalNilaiTerima = 0.0;
            foreach ($header->details as $dtl) {
                $qtyKirim = (float) $dtl->qty_transfer;
                if ($qtyKirim <= 0) {
                    continue;
                }

                $dtlKey = $dtl->transfer_dtl_id;
                if (isset($itemsInput[$dtlKey]['qty_terima']) && $itemsInput[$dtlKey]['qty_terima'] !== '') {
                    $qtyTerima = round((float) $itemsInput[$dtlKey]['qty_terima'], 4);
                    if ($qtyTerima < 0) {
                        throw new Exception("Kuantitas terima tidak boleh bernilai negatif.");
                    }
                    if ($qtyTerima > $qtyKirim + 0.0001) {
                        $barangNm = $dtl->barang?->barang_nm ?? "Barang #{$dtl->barang_id}";
                        throw new Exception("Kuantitas terima untuk '{$barangNm}' ({$qtyTerima}) tidak boleh melebihi kuantitas kirim ({$qtyKirim}).");
                    }
                    $qtyTerima = min($qtyKirim, $qtyTerima);
                } else {
                    $qtyTerima = $qtyKirim;
                }

                $qtySelisih = max(0, round($qtyKirim - $qtyTerima, 4));
                $dtl->update([
                    'qty_terima'  => $qtyTerima,
                    'qty_selisih' => $qtySelisih,
                    'updated_by'  => $user->name ?? 'SYSTEM',
                ]);

                $totalNilaiTerima += round($qtyTerima * (float) $dtl->harga_satuan, 4);

                if ($qtyTerima > 0) {
                    $ketIn = $header->tipe_transfer === 'PENGEMBALIAN'
                        ? "Terima Pengembalian Pinjaman ({$header->transfer_no}) dari {$gudangAsalNm}"
                        : "Transfer Masuk Diterima ({$header->transfer_no}) dari {$gudangAsalNm}";
                    $this->stokService->addStock(
                        gudangId: (int) $header->gudang_tujuan_id,
                        barangId: (int) $dtl->barang_id,
                        batchNo: $dtl->batch_no,
                        qty: $qtyTerima,
                        hargaSatuan: (float) $dtl->harga_satuan,
                        dokumenNo: $header->transfer_no,
                        expiredTgl: $dtl->expired_tgl ? $dtl->expired_tgl->format('Y-m-d') : null,
                        keterangan: $ketIn,
                        gradeCd: $dtl->grade_cd
                    );
                }
            }

            if ($header->tipe_transfer === 'PENGEMBALIAN' && !empty($header->ref_transfer_id)) {
                $header->update([
                    'status_st'     => 'COMPLETED',
                    'received_by'   => $user->name ?? 'SYSTEM',
                    'received_at'   => now(),
                    'receive_notes' => $notes ? trim($notes) : null,
                    'updated_by'    => $user->name ?? 'SYSTEM',
                ]);

                $pinjaman = DatTransferHdr::with(['details'])
                    ->where('deleted_st', false)
                    ->lockForUpdate()
                    ->findOrFail($header->ref_transfer_id);

                $nilaiKredit1121 = 0.0;

                if ($header->return_mode === 'SAME_ITEM') {
                    $nilaiPinjamanEkuivalen = 0.0;
                    foreach ($header->details as $retDtl) {
                        $qtyToAllocate = (float) ($retDtl->qty_terima ?? 0);
                        if ($qtyToAllocate <= 0) {
                            continue;
                        }

                        $matchingDtls = $pinjaman->details
                            ->where('barang_id', (int) $retDtl->barang_id)
                            ->sortBy('transfer_dtl_id');

                        foreach ($matchingDtls as $pDtl) {
                            if ($qtyToAllocate <= 0) {
                                break;
                            }
                            $qtyPinjam = $pDtl->qty_terima !== null ? (float) $pDtl->qty_terima : (float) $pDtl->qty_transfer;
                            $sisaRow = max(0, round($qtyPinjam - (float) ($pDtl->qty_dikembalikan ?? 0), 4));
                            if ($sisaRow <= 0) {
                                continue;
                            }
                            $alloc = min($sisaRow, $qtyToAllocate);
                            $pDtl->update([
                                'qty_dikembalikan' => round((float) ($pDtl->qty_dikembalikan ?? 0) + $alloc, 4),
                                'updated_by'       => $user->name ?? 'SYSTEM',
                            ]);
                            $nilaiPinjamanEkuivalen += round($alloc * (float) $pDtl->harga_satuan, 4);
                            $qtyToAllocate = max(0, round($qtyToAllocate - $alloc, 4));
                        }
                    }

                    $nilaiKredit1121 = round($nilaiPinjamanEkuivalen, 4);
                    $newTotalDikembalikan = round((float) $pinjaman->total_nilai_dikembalikan + $nilaiKredit1121, 4);
                    $pinjaman->refresh();
                    $allReturned = $pinjaman->details->every(function ($pDtl) {
                        $qtyPinjam = $pDtl->qty_terima !== null ? (float) $pDtl->qty_terima : (float) $pDtl->qty_transfer;
                        return round($qtyPinjam - (float) ($pDtl->qty_dikembalikan ?? 0), 4) <= 0.0001;
                    });
                    $hasAnyReturnedQty = $pinjaman->details->contains(fn ($d) => (float) ($d->qty_dikembalikan ?? 0) > 0.0001);

                    if ($allReturned) {
                        $newLoanStatus = 'DIKEMBALIKAN_LUNAS';
                    } elseif ($hasAnyReturnedQty || $newTotalDikembalikan > 0.0001) {
                        $newLoanStatus = 'DIKEMBALIKAN_SEBAGIAN';
                    } else {
                        $newLoanStatus = 'DIPINJAMKAN';
                    }
                } else {
                    $sisaNilaiPinjaman = max(0, round((float) $pinjaman->total_nilai_pinjaman - (float) $pinjaman->total_nilai_dikembalikan, 4));
                    $nilaiKredit1121 = min(round($totalNilaiTerima, 4), $sisaNilaiPinjaman);
                    $newTotalDikembalikan = round((float) $pinjaman->total_nilai_dikembalikan + $nilaiKredit1121, 4);
                    $sisaSetelah = max(0, round((float) $pinjaman->total_nilai_pinjaman - $newTotalDikembalikan, 4));

                    if ($newTotalDikembalikan <= 0.0001) {
                        $newLoanStatus = 'DIPINJAMKAN';
                    } elseif ($sisaSetelah <= 1.0) {
                        $newLoanStatus = 'DIKEMBALIKAN_LUNAS';
                    } else {
                        $newLoanStatus = 'DIKEMBALIKAN_SEBAGIAN';
                    }
                }

                $pinjaman->update([
                    'total_nilai_dikembalikan' => $newTotalDikembalikan,
                    'loan_status_st'           => $newLoanStatus,
                    'updated_by'               => $user->name ?? 'SYSTEM',
                ]);

                $header->load(['details.barang.jenisBarang', 'gudangAsal', 'gudangTujuan']);
                $this->createLoanReturnJournal($header, $pinjaman, $nilaiKredit1121, $user);

                return $header;
            }

            $entityAsal = $this->resolveEntityCode($header->gudangAsal);
            $entityTujuan = $this->resolveEntityCode($header->gudangTujuan);
            $isCrossEntity = ($entityAsal !== '' && $entityTujuan !== '' && $entityAsal !== $entityTujuan);

            $header->update([
                'status_st'            => 'COMPLETED',
                'tipe_transfer'        => $isCrossEntity ? 'PINJAMAN' : 'INTERNAL',
                'loan_status_st'       => $isCrossEntity ? 'DIPINJAMKAN' : 'NONE',
                'total_nilai_pinjaman' => $isCrossEntity ? round($totalNilaiTerima, 4) : 0,
                'received_by'          => $user->name ?? 'SYSTEM',
                'received_at'          => now(),
                'receive_notes'        => $notes ? trim($notes) : null,
                'updated_by'           => $user->name ?? 'SYSTEM',
            ]);

            $header->load(['details.barang.jenisBarang', 'gudangAsal', 'gudangTujuan']);
            $this->createTransferJournalIfNeeded($header, $user);

            return $header;
        });
    }

    /**
     * Batalkan / Void Transaksi Transfer Antar-Gudang
     * Membalikkan mutasi stok: jika IN_TRANSIT hanya mengembalikan ke gudang asal,
     * jika POSTED/COMPLETED mengurangi dari gudang tujuan dan mengembalikan ke gudang asal.
     */
    public function voidTransfer(int $transferId, string $alasan, User $user): DatTransferHdr
    {
        return DB::transaction(function () use ($transferId, $alasan, $user) {
            $header = DatTransferHdr::with(['details.barang', 'gudangAsal', 'gudangTujuan'])
                ->lockForUpdate()
                ->findOrFail($transferId);

            if ($header->status_st === 'VOID') {
                throw new Exception("Dokumen transfer '{$header->transfer_no}' sudah berstatus VOID sebelumnya.");
            }

            if ($header->tipe_transfer === 'PINJAMAN') {
                $hasActiveReturns = DatTransferHdr::where('ref_transfer_id', $header->transfer_id)
                    ->where('deleted_st', false)
                    ->where('status_st', '!=', 'VOID')
                    ->exists();
                if ($hasActiveReturns || (float) $header->total_nilai_dikembalikan > 0) {
                    throw new Exception("Dokumen pinjaman '{$header->transfer_no}' sudah memiliki pengembalian aktif. Batalkan (VOID) dokumen pengembalian terkait terlebih dahulu.");
                }
            }

            $gudangAsal = $header->gudangAsal;
            $gudangTujuan = $header->gudangTujuan;
            $wasInTransit = ($header->status_st === 'IN_TRANSIT');

            // 1. Jika sudah diterima/posted, validasi stok di gudang tujuan masih cukup untuk dibalikkan
            if (!$wasInTransit) {
                foreach ($header->details as $dtl) {
                    $dibutuhkan = $dtl->qty_terima !== null ? (float) $dtl->qty_terima : (float) $dtl->qty_transfer;
                    if ($dibutuhkan <= 0) {
                        continue;
                    }

                    $stokTujuan = DatStokBatch::where('gudang_id', $header->gudang_tujuan_id)
                        ->where('barang_id', $dtl->barang_id)
                        ->where('batch_no', $dtl->batch_no)
                        ->where('grade_cd', $dtl->grade_cd)
                        ->where('deleted_st', false)
                        ->lockForUpdate()
                        ->first();

                    $tersedia = $stokTujuan ? (float) $stokTujuan->sisa_qty : 0;

                    if ($tersedia < $dibutuhkan) {
                        $barangNm = $dtl->barang?->barang_nm ?? "Barang #{$dtl->barang_id}";
                        throw new Exception("Tidak dapat membatalkan transfer. Barang '{$barangNm}' batch '{$dtl->batch_no}' di gudang tujuan ({$gudangTujuan->gudang_nm}) sudah terpakai/berkurang (Tersedia: {$tersedia}, Dibutuhkan: {$dibutuhkan}).");
                    }
                }
            }

            // 2. Balikkan mutasi stok
            foreach ($header->details as $dtl) {
                $qtyKirim = (float) $dtl->qty_transfer;
                $qtyTujuan = $dtl->qty_terima !== null ? (float) $dtl->qty_terima : $qtyKirim;
                $harga = (float) $dtl->harga_satuan;

                // Kurangi dari Gudang Tujuan (hanya jika bukan IN_TRANSIT dan qtyTujuan > 0)
                if (!$wasInTransit && $qtyTujuan > 0) {
                    $ketOut = "VOID Transfer ({$header->transfer_no}) - Batal kirim ke {$gudangTujuan->gudang_nm}";
                    $this->stokService->deductStock(
                        gudangId: $header->gudang_tujuan_id,
                        barangId: $dtl->barang_id,
                        batchNo: $dtl->batch_no,
                        qty: $qtyTujuan,
                        dokumenNo: $header->transfer_no,
                        keterangan: $ketOut,
                        gradeCd: $dtl->grade_cd
                    );
                }

                // Tambahkan kembali ke Gudang Asal sejumlah qty kirim
                if ($qtyKirim > 0) {
                    $ketIn = "VOID Transfer ({$header->transfer_no}) - Pemulihan stok di {$gudangAsal->gudang_nm}";
                    $this->stokService->addStock(
                        gudangId: $header->gudang_asal_id,
                        barangId: $dtl->barang_id,
                        batchNo: $dtl->batch_no,
                        qty: $qtyKirim,
                        hargaSatuan: $harga,
                        dokumenNo: $header->transfer_no,
                        expiredTgl: $dtl->expired_tgl ? $dtl->expired_tgl->format('Y-m-d') : null,
                        keterangan: $ketIn,
                        gradeCd: $dtl->grade_cd
                    );
                }
            }

            // 3. Batalkan jurnal terkait bila ada
            if (!empty($header->jurnal_id)) {
                $this->jurnalService->batalkanJurnal($header->transfer_no, $user);
            }

            // 4. Update status header menjadi VOID
            $catatanVoid = trim($header->catatan_txt . "\n[VOID oleh " . ($user->name ?? 'User') . " pada " . now()->format('d/m/Y H:i') . "]: " . $alasan);
            $header->update([
                'status_st'   => 'VOID',
                'jurnal_id'   => null,
                'catatan_txt' => $catatanVoid,
                'updated_by'  => $user->name ?? 'SYSTEM',
            ]);

            // 5. Jika yang di-VOID adalah dokumen PENGEMBALIAN yang sudah COMPLETED/POSTED, rollback status & nilai pada dokumen pinjaman induk
            if ($header->tipe_transfer === 'PENGEMBALIAN' && !$wasInTransit && !empty($header->ref_transfer_id)) {
                $pinjaman = DatTransferHdr::with(['details'])
                    ->where('deleted_st', false)
                    ->lockForUpdate()
                    ->find($header->ref_transfer_id);

                if ($pinjaman) {
                    $rollbackNilai = 0.0;

                    if ($header->return_mode === 'SAME_ITEM') {
                        foreach ($header->details as $retDtl) {
                            $qtyToRollback = $retDtl->qty_terima !== null ? (float) $retDtl->qty_terima : (float) $retDtl->qty_transfer;
                            if ($qtyToRollback <= 0) {
                                continue;
                            }

                            $matchingPinjamanDtls = $pinjaman->details
                                ->where('barang_id', (int) $retDtl->barang_id)
                                ->sortByDesc('transfer_dtl_id');

                            foreach ($matchingPinjamanDtls as $pDtl) {
                                if ($qtyToRollback <= 0) {
                                    break;
                                }
                                $currentReturned = (float) ($pDtl->qty_dikembalikan ?? 0);
                                if ($currentReturned <= 0) {
                                    continue;
                                }
                                $deduct = min($currentReturned, $qtyToRollback);
                                $newReturned = max(0, round($currentReturned - $deduct, 4));
                                $pDtl->update([
                                    'qty_dikembalikan' => $newReturned,
                                    'updated_by'       => $user->name ?? 'SYSTEM',
                                ]);
                                $rollbackNilai += round($deduct * (float) $pDtl->harga_satuan, 4);
                                $qtyToRollback = max(0, round($qtyToRollback - $deduct, 4));
                            }
                        }
                    } else {
                        $totalNilaiTerima = $header->details->sum(function ($d) {
                            $qty = $d->qty_terima !== null ? (float) $d->qty_terima : (float) $d->qty_transfer;
                            return round($qty * (float) $d->harga_satuan, 4);
                        });
                        $rollbackNilai = min((float) $pinjaman->total_nilai_dikembalikan, round($totalNilaiTerima, 4));
                    }

                    $newTotalDikembalikan = max(0, round((float) $pinjaman->total_nilai_dikembalikan - $rollbackNilai, 4));
                    $pinjaman->refresh();
                    $hasAnyReturnedQty = $pinjaman->details->contains(fn ($d) => (float) ($d->qty_dikembalikan ?? 0) > 0.0001);
                    $newLoanStatus = ($newTotalDikembalikan > 0.0001 || $hasAnyReturnedQty)
                        ? 'DIKEMBALIKAN_SEBAGIAN'
                        : 'DIPINJAMKAN';

                    $pinjaman->update([
                        'total_nilai_dikembalikan' => $newTotalDikembalikan,
                        'loan_status_st'           => $newLoanStatus,
                        'updated_by'               => $user->name ?? 'SYSTEM',
                    ]);
                }
            }

            return $header;
        });
    }

    /**
     * Hitung kuantitas dan nilai pengembalian yang sedang berstatus IN_TRANSIT
     * untuk dokumen pinjaman tertentu agar tidak terjadi double-return.
     *
     * @return array{qty_by_barang: array<int, float>, total_nilai: float, has_diff_item: bool}
     */
    protected function getInTransitReturnSummary(DatTransferHdr $pinjaman, bool $lock = false): array
    {
        $query = DatTransferHdr::with('details')
            ->where('ref_transfer_id', $pinjaman->transfer_id)
            ->where('tipe_transfer', 'PENGEMBALIAN')
            ->where('status_st', 'IN_TRANSIT')
            ->where('deleted_st', false);

        if ($lock) {
            $query->lockForUpdate();
        }

        $inTransitReturns = $query->get();

        $qtyByBarang = [];
        $diffItemNilai = 0.0;
        $hasDiffItem = false;

        foreach ($inTransitReturns as $ret) {
            if ($ret->return_mode === 'DIFF_ITEM') {
                $hasDiffItem = true;
                $diffItemNilai += (float) $ret->total_nilai;
                continue;
            }

            foreach ($ret->details as $retDtl) {
                $bId = (int) $retDtl->barang_id;
                $qtyByBarang[$bId] = round(($qtyByBarang[$bId] ?? 0) + (float) $retDtl->qty_transfer, 4);
            }
        }

        $remainingByBarang = $qtyByBarang;
        $sameItemNilai = 0.0;

        foreach ($pinjaman->details->sortBy('transfer_dtl_id') as $pDtl) {
            $bId = (int) $pDtl->barang_id;
            $rem = $remainingByBarang[$bId] ?? 0.0;
            if ($rem <= 0) {
                continue;
            }
            $qtyPinjam = $pDtl->qty_terima !== null ? (float) $pDtl->qty_terima : (float) $pDtl->qty_transfer;
            $sisaRow = max(0, round($qtyPinjam - (float) ($pDtl->qty_dikembalikan ?? 0), 4));
            if ($sisaRow <= 0) {
                continue;
            }
            $alloc = min($sisaRow, $rem);
            $sameItemNilai += round($alloc * (float) $pDtl->harga_satuan, 4);
            $remainingByBarang[$bId] = max(0, round($rem - $alloc, 4));
        }

        return [
            'qty_by_barang' => $qtyByBarang,
            'total_nilai'   => round($sameItemNilai + $diffItemNilai, 4),
            'has_diff_item' => $hasDiffItem,
        ];
    }

    /**
     * Ambil data formulir pengembalian pinjaman lintas entitas
     */
    public function getReturnFormData(int $pinjamanId): array
    {
        $pinjaman = DatTransferHdr::with([
            'gudangAsal',
            'gudangTujuan',
            'details.barang.satuanDasar',
        ])
            ->where('deleted_st', false)
            ->findOrFail($pinjamanId);

        if ($pinjaman->tipe_transfer !== 'PINJAMAN') {
            throw new Exception("Dokumen '{$pinjaman->transfer_no}' bukan dokumen pinjaman lintas entitas.");
        }

        if (!in_array($pinjaman->loan_status_st, ['DIPINJAMKAN', 'DIKEMBALIKAN_SEBAGIAN'], true)) {
            throw new Exception("Pinjaman '{$pinjaman->transfer_no}' tidak dapat dikembalikan (status pinjaman: {$pinjaman->loan_status_st}).");
        }

        $inTransitSummary = $this->getInTransitReturnSummary($pinjaman, false);
        $remainingInTransitByBarang = $inTransitSummary['qty_by_barang'];

        $items = [];
        foreach ($pinjaman->details->sortBy('transfer_dtl_id') as $dtl) {
            $bId = (int) $dtl->barang_id;
            $qtyPinjam = $dtl->qty_terima !== null ? (float) $dtl->qty_terima : (float) $dtl->qty_transfer;
            $qtyDikembalikan = (float) ($dtl->qty_dikembalikan ?? 0);
            $sisaSebelumTransit = max(0, round($qtyPinjam - $qtyDikembalikan, 4));
            $remTransit = $remainingInTransitByBarang[$bId] ?? 0.0;
            $qtyInTransit = min($sisaSebelumTransit, $remTransit);
            $remainingInTransitByBarang[$bId] = max(0, round($remTransit - $qtyInTransit, 4));
            $sisaQty = max(0, round($sisaSebelumTransit - $qtyInTransit, 4));

            $items[] = [
                'transfer_dtl_id'  => $dtl->transfer_dtl_id,
                'barang_id'        => $dtl->barang_id,
                'barang_cd'        => $dtl->barang?->barang_cd ?? '-',
                'barang_nm'        => $dtl->barang?->barang_nm ?? '-',
                'satuan_nm'        => $dtl->barang?->satuanDasar?->satuan_nm ?? 'Unit',
                'batch_no'         => $dtl->batch_no,
                'grade_cd'         => $dtl->grade_cd,
                'qty_pinjam'       => $qtyPinjam,
                'qty_dikembalikan' => $qtyDikembalikan,
                'qty_in_transit'   => $qtyInTransit,
                'sisa_qty'         => $sisaQty,
                'harga_satuan'     => (float) $dtl->harga_satuan,
                'sisa_nilai'       => round($sisaQty * (float) $dtl->harga_satuan, 4),
            ];
        }

        $sisaNilaiPinjaman = max(0, round(
            (float) $pinjaman->total_nilai_pinjaman
            - (float) $pinjaman->total_nilai_dikembalikan
            - $inTransitSummary['total_nilai'],
            4
        ));
        $availableBatches = $this->getAvailableStockBatches((int) $pinjaman->gudang_tujuan_id);

        return [
            'pinjaman' => [
                'transfer_id'              => $pinjaman->transfer_id,
                'transfer_no'              => $pinjaman->transfer_no,
                'transfer_tgl'             => $pinjaman->transfer_tgl?->format('Y-m-d'),
                'loan_status_st'           => $pinjaman->loan_status_st,
                'gudang_asal_id'           => $pinjaman->gudang_asal_id,
                'gudang_asal_nm'           => $pinjaman->gudangAsal?->gudang_nm ?? '-',
                'entity_asal'              => $this->resolveEntityCode($pinjaman->gudangAsal),
                'gudang_tujuan_id'         => $pinjaman->gudang_tujuan_id,
                'gudang_tujuan_nm'         => $pinjaman->gudangTujuan?->gudang_nm ?? '-',
                'entity_tujuan'            => $this->resolveEntityCode($pinjaman->gudangTujuan),
                'total_nilai_pinjaman'     => (float) $pinjaman->total_nilai_pinjaman,
                'total_nilai_dikembalikan' => (float) $pinjaman->total_nilai_dikembalikan,
                'nilai_in_transit'         => $inTransitSummary['total_nilai'],
                'sisa_nilai_pinjaman'      => $sisaNilaiPinjaman,
            ],
            'items'             => $items,
            'available_batches' => $availableBatches,
        ];
    }

    /**
     * Proses pengiriman pengembalian barang pinjaman lintas entitas (Tahap 1: IN_TRANSIT)
     */
    public function storeLoanReturn(int $pinjamanId, array $data, User $user): DatTransferHdr
    {
        return DB::transaction(function () use ($pinjamanId, $data, $user) {
            $pinjaman = DatTransferHdr::with(['details.barang.jenisBarang', 'gudangAsal', 'gudangTujuan'])
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->findOrFail($pinjamanId);

            if ($pinjaman->tipe_transfer !== 'PINJAMAN') {
                throw new Exception("Dokumen '{$pinjaman->transfer_no}' bukan dokumen pinjaman lintas entitas.");
            }

            if (!in_array($pinjaman->loan_status_st, ['DIPINJAMKAN', 'DIKEMBALIKAN_SEBAGIAN'], true)) {
                throw new Exception("Pinjaman '{$pinjaman->transfer_no}' tidak berstatus dapat dikembalikan (status saat ini: {$pinjaman->loan_status_st}).");
            }

            if (!$user->isSuperAdmin() && !$user->canAccessGudang((int) $pinjaman->gudang_tujuan_id)) {
                throw new Exception("Anda tidak memiliki hak akses ke gudang peminjam ({$pinjaman->gudangTujuan?->gudang_nm}) untuk melakukan pengembalian.");
            }

            $returnMode = strtoupper(trim((string) ($data['return_mode'] ?? 'SAME_ITEM')));
            if (!in_array($returnMode, ['SAME_ITEM', 'DIFF_ITEM'], true)) {
                throw new Exception("Mode pengembalian '{$returnMode}' tidak valid. Gunakan SAME_ITEM atau DIFF_ITEM.");
            }

            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 barang yang dikembalikan.");
            }

            $inTransitSummary = $this->getInTransitReturnSummary($pinjaman, true);
            $inTransitQtyByBarang = $inTransitSummary['qty_by_barang'];

            $gudangPeminjam = $pinjaman->gudangTujuan;
            $gudangPemilik = $pinjaman->gudangAsal;
            $gudangPeminjamId = (int) $pinjaman->gudang_tujuan_id;
            $gudangPemilikId = (int) $pinjaman->gudang_asal_id;

            $returnTgl = !empty($data['transfer_tgl']) ? $data['transfer_tgl'] : date('Y-m-d');
            do {
                $returnNo = $this->codeGenerator->generateTransferNo($returnTgl, null, $gudangPeminjam);
                $exists = DatTransferHdr::where('transfer_no', $returnNo)->lockForUpdate()->exists();
            } while ($exists);

            $returnHeader = DatTransferHdr::create([
                'transfer_no'              => $returnNo,
                'transfer_tgl'             => $returnTgl,
                'gudang_asal_id'           => $gudangPeminjamId,
                'gudang_tujuan_id'         => $gudangPemilikId,
                'no_surat_jalan'           => !empty($data['no_surat_jalan']) ? trim((string) $data['no_surat_jalan']) : null,
                'no_segel'                 => !empty($data['no_segel']) ? trim((string) $data['no_segel']) : null,
                'sopir_nama'               => !empty($data['sopir_nama']) ? trim((string) $data['sopir_nama']) : null,
                'nopol_kendaraan'          => !empty($data['nopol_kendaraan']) ? trim((string) $data['nopol_kendaraan']) : null,
                'catatan_txt'              => !empty($data['catatan_txt']) ? trim((string) $data['catatan_txt']) : "Pengembalian pinjaman {$pinjaman->transfer_no} ({$returnMode})",
                'status_st'                => 'IN_TRANSIT',
                'tipe_transfer'            => 'PENGEMBALIAN',
                'loan_status_st'           => 'NONE',
                'ref_transfer_id'          => $pinjaman->transfer_id,
                'return_mode'              => $returnMode,
                'total_qty'                => 0,
                'total_nilai'              => 0,
                'total_nilai_pinjaman'     => 0,
                'total_nilai_dikembalikan' => 0,
                'created_by'               => $user->name ?? 'SYSTEM',
                'updated_by'               => $user->name ?? 'SYSTEM',
            ]);

            $totalQty = 0.0;
            $totalNilai = 0.0;
            $processedKeys = [];

            foreach ($items as $item) {
                $barangId = (int) ($item['barang_id'] ?? 0);
                $batchNo = trim((string) ($item['batch_no'] ?? ''));
                $qtyReturn = round((float) ($item['qty_return'] ?? ($item['qty_transfer'] ?? 0)), 4);

                if ($qtyReturn <= 0) {
                    continue;
                }

                if ($barangId <= 0 || $batchNo === '') {
                    throw new Exception("Barang dan nomor batch wajib dipilih untuk setiap item pengembalian.");
                }

                $gradeCdInput = !empty($item['grade_cd']) ? strtoupper(trim((string) $item['grade_cd'])) : null;
                if ($gradeCdInput !== null && in_array($gradeCdInput, ['NON_GRADE', 'NON GRADE'], true)) {
                    $gradeCdInput = 'NON-GRADE';
                }

                $stokQuery = DatStokBatch::where('gudang_id', $gudangPeminjamId)
                    ->where('barang_id', $barangId)
                    ->where('batch_no', $batchNo)
                    ->where('deleted_st', false);

                if ($gradeCdInput !== null) {
                    $gradeCd = $gradeCdInput;
                    $stokPeminjam = (clone $stokQuery)->where('grade_cd', $gradeCd)->lockForUpdate()->first();
                } else {
                    $barang = MstBarang::find($barangId);
                    $defaultGrade = $barang?->hasGrade() ? 'A' : 'NON-GRADE';
                    $stokPeminjam = (clone $stokQuery)->where('grade_cd', $defaultGrade)->lockForUpdate()->first();
                    if (!$stokPeminjam) {
                        $stokPeminjam = (clone $stokQuery)->orderByDesc('sisa_qty')->lockForUpdate()->first();
                    }
                    $gradeCd = $stokPeminjam?->grade_cd ?? $defaultGrade;
                }

                $compositeKey = "{$barangId}|{$batchNo}|{$gradeCd}";
                if (isset($processedKeys[$compositeKey])) {
                    $barang = MstBarang::find($barangId);
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Duplikasi item pengembalian untuk '{$barangNm}', batch '{$batchNo}', grade '{$gradeCd}'.");
                }
                $processedKeys[$compositeKey] = true;

                if (!$stokPeminjam) {
                    $barang = MstBarang::find($barangId);
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Batch '{$batchNo}' untuk '{$barangNm}' tidak ditemukan di gudang peminjam ({$gudangPeminjam->gudang_nm}).");
                }

                $statusBatch = strtoupper((string) ($stokPeminjam->status_batch ?? 'RELEASED'));
                if ($statusBatch !== 'RELEASED') {
                    $barang = MstBarang::find($barangId);
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Batch '{$batchNo}' untuk '{$barangNm}' berstatus '{$statusBatch}' dan tidak dapat dikembalikan.");
                }

                $sisaQtyPeminjam = (float) $stokPeminjam->sisa_qty;
                if ($qtyReturn > $sisaQtyPeminjam + 0.0001) {
                    $barang = MstBarang::find($barangId);
                    $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                    throw new Exception("Stok batch '{$batchNo}' ({$barangNm}) di {$gudangPeminjam->gudang_nm} tidak mencukupi (Tersedia: {$sisaQtyPeminjam}, Dikembalikan: {$qtyReturn}).");
                }

                if ($returnMode === 'SAME_ITEM') {
                    $matchingDtls = $pinjaman->details->where('barang_id', $barangId)->sortBy('transfer_dtl_id');
                    if ($matchingDtls->isEmpty()) {
                        $barang = MstBarang::find($barangId);
                        $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                        throw new Exception("Barang '{$barangNm}' tidak termasuk dalam daftar barang pinjaman '{$pinjaman->transfer_no}' pada mode SAME_ITEM.");
                    }

                    $sisaSebelumTransit = $matchingDtls->sum(function ($pDtl) {
                        $qtyPinjam = $pDtl->qty_terima !== null ? (float) $pDtl->qty_terima : (float) $pDtl->qty_transfer;
                        return max(0, round($qtyPinjam - (float) ($pDtl->qty_dikembalikan ?? 0), 4));
                    });
                    $totalSisaBarang = max(0, round($sisaSebelumTransit - ($inTransitQtyByBarang[$barangId] ?? 0.0), 4));

                    if ($qtyReturn > $totalSisaBarang + 0.0001) {
                        $barang = MstBarang::find($barangId);
                        $barangNm = $barang ? $barang->barang_nm : "Barang #{$barangId}";
                        throw new Exception("Kuantitas pengembalian untuk '{$barangNm}' ({$qtyReturn}) melebihi sisa pinjaman yang tersedia ({$totalSisaBarang}).");
                    }

                    $inTransitQtyByBarang[$barangId] = round(($inTransitQtyByBarang[$barangId] ?? 0.0) + $qtyReturn, 4);
                }

                $hargaSatuan = (float) $stokPeminjam->harga_satuan;
                $expiredTgl = $stokPeminjam->expired_tgl;
                $totalHarga = round($qtyReturn * $hargaSatuan, 4);

                $ketOut = "Pengembalian Pinjaman ({$returnNo}) ke {$gudangPemilik->gudang_nm}";
                $this->stokService->deductStock(
                    gudangId: $gudangPeminjamId,
                    barangId: $barangId,
                    batchNo: $batchNo,
                    qty: $qtyReturn,
                    dokumenNo: $returnNo,
                    keterangan: $ketOut,
                    gradeCd: $gradeCd
                );

                DatTransferDtl::create([
                    'transfer_id'  => $returnHeader->transfer_id,
                    'barang_id'    => $barangId,
                    'batch_no'     => $batchNo,
                    'grade_cd'     => $gradeCd,
                    'expired_tgl'  => $expiredTgl,
                    'qty_transfer' => $qtyReturn,
                    'qty_terima'   => null,
                    'qty_selisih'  => 0,
                    'harga_satuan' => $hargaSatuan,
                    'total_harga'  => $totalHarga,
                    'catatan_txt'  => !empty($item['catatan_txt']) ? trim((string) $item['catatan_txt']) : null,
                    'created_by'   => $user->name ?? 'SYSTEM',
                    'updated_by'   => $user->name ?? 'SYSTEM',
                ]);

                $totalQty += $qtyReturn;
                $totalNilai += $totalHarga;
            }

            if ($totalQty <= 0) {
                throw new Exception("Total kuantitas barang yang dikembalikan harus lebih besar dari 0.");
            }

            if ($returnMode === 'DIFF_ITEM') {
                $sisaNilaiPinjaman = max(0, round(
                    (float) $pinjaman->total_nilai_pinjaman
                    - (float) $pinjaman->total_nilai_dikembalikan
                    - $inTransitSummary['total_nilai'],
                    4
                ));
                if ($totalNilai > $sisaNilaiPinjaman + 1.0) {
                    throw new Exception("Total nilai pengembalian (Rp " . number_format($totalNilai, 0, ',', '.') . ") melebihi sisa nilai pinjaman yang tersedia (Rp " . number_format($sisaNilaiPinjaman, 0, ',', '.') . ").");
                }
            }

            $returnHeader->update([
                'total_qty'   => $totalQty,
                'total_nilai' => $totalNilai,
            ]);

            return $returnHeader;
        });
    }

    /**
     * Terbitkan jurnal pembalik pengembalian pinjaman lintas entitas:
     * Dr Persediaan / Cr 1121 (plus akun selisih 6110 jika ada perbedaan valuasi harga).
     */
    protected function createLoanReturnJournal(
        DatTransferHdr $returnHeader,
        DatTransferHdr $pinjaman,
        float $nilaiKreditAntarEntitas,
        User $user
    ): void {
        if (!empty($returnHeader->jurnal_id)) {
            return;
        }

        $akunBaku = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PERSEDIAAN', '1150');
        $akunPenolong = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PENOLONG', '1153');
        $akunWip = $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_WIP', '1151');
        $akunFg = $this->pengaturanJurnalService->getCoaKode('HPP_FG_AKUN_FG', '1152');
        $akunAntarEntitas = $this->pengaturanJurnalService->getCoaKode('TRANSFER_AKUN_ANTAR_ENTITAS', '1121');
        $akunDefisit = $this->pengaturanJurnalService->getCoaKode('ADJUSTMENT_AKUN_SELISIH_DEFISIT', '6110');

        $debetByCoa = [];
        foreach ($returnHeader->details as $dtl) {
            $qtyAktif = $dtl->qty_terima !== null ? (float) $dtl->qty_terima : (float) $dtl->qty_transfer;
            $nilai = round($qtyAktif * (float) $dtl->harga_satuan, 2);
            if ($nilai <= 0) {
                continue;
            }
            $coaPersediaan = $this->resolveInventoryCoaKode($dtl->barang, $akunBaku, $akunPenolong, $akunWip, $akunFg);
            $debetByCoa[$coaPersediaan] = round(($debetByCoa[$coaPersediaan] ?? 0) + $nilai, 2);
        }

        $totalDebetPersediaan = round(array_sum($debetByCoa), 2);
        $kredit1121 = round($nilaiKreditAntarEntitas, 2);
        if ($totalDebetPersediaan <= 0 && $kredit1121 <= 0) {
            return;
        }

        $entries = [];
        foreach ($debetByCoa as $kodeCoa => $nominal) {
            if ($nominal > 0) {
                $entries[] = [
                    'kode_akun'  => $kodeCoa,
                    'debet'      => $nominal,
                    'kredit'     => 0,
                    'keterangan' => "Penerimaan Persediaan Pengembalian Pinjaman ({$returnHeader->transfer_no})",
                ];
            }
        }

        if ($kredit1121 > 0) {
            $entries[] = [
                'kode_akun'  => $akunAntarEntitas,
                'debet'      => 0,
                'kredit'     => $kredit1121,
                'keterangan' => "Penyelesaian Pinjaman Antar Entitas ({$pinjaman->transfer_no})",
            ];
        }

        $selisih = round($totalDebetPersediaan - $kredit1121, 2);
        if ($selisih > 0) {
            $entries[] = [
                'kode_akun'  => $akunDefisit,
                'debet'      => 0,
                'kredit'     => $selisih,
                'keterangan' => "Selisih Valuasi Pengembalian Pinjaman ({$returnHeader->transfer_no})",
            ];
        } elseif ($selisih < 0) {
            $entries[] = [
                'kode_akun'  => $akunDefisit,
                'debet'      => abs($selisih),
                'kredit'     => 0,
                'keterangan' => "Selisih Valuasi Pengembalian Pinjaman ({$returnHeader->transfer_no})",
            ];
        }

        $entityAsal = $this->resolveEntityCode($returnHeader->gudangAsal);
        $entityTujuan = $this->resolveEntityCode($returnHeader->gudangTujuan);
        $tglJurnal = $returnHeader->transfer_tgl ? Carbon::parse($returnHeader->transfer_tgl)->format('Y-m-d') : now()->format('Y-m-d');
        $ketHeader = "Pengembalian Pinjaman Lintas Entitas {$entityAsal} ke {$entityTujuan} ({$returnHeader->transfer_no} <- {$pinjaman->transfer_no})";

        $jurnal = $this->jurnalService->catatJurnal(
            'TRANSFER_GUDANG',
            $tglJurnal,
            $returnHeader->transfer_no,
            $returnHeader->transfer_id,
            $ketHeader,
            $entries,
            $user
        );

        $returnHeader->update(['jurnal_id' => $jurnal->jurnal_id]);
    }

    /**
     * Terbitkan jurnal otomatis jika transfer lintas entitas (MFI <-> BMB) atau terdapat selisih/susut terima.
     */
    protected function createTransferJournalIfNeeded(DatTransferHdr $header, User $user): void
    {
        if (!empty($header->jurnal_id)) {
            return;
        }

        $entityAsal = $this->resolveEntityCode($header->gudangAsal);
        $entityTujuan = $this->resolveEntityCode($header->gudangTujuan);
        $isCrossEntity = ($entityAsal !== '' && $entityTujuan !== '' && $entityAsal !== $entityTujuan);

        $akunBaku = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PERSEDIAAN', '1150');
        $akunPenolong = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PENOLONG', '1153');
        $akunWip = $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_WIP', '1151');
        $akunFg = $this->pengaturanJurnalService->getCoaKode('HPP_FG_AKUN_FG', '1152');
        $akunAntarEntitas = $this->pengaturanJurnalService->getCoaKode('TRANSFER_AKUN_ANTAR_ENTITAS', '1121');
        $akunDefisit = $this->pengaturanJurnalService->getCoaKode('ADJUSTMENT_AKUN_SELISIH_DEFISIT', '6110');

        $kreditByCoa = [];
        $totalNilaiTerima = 0.0;
        $totalNilaiSelisih = 0.0;

        foreach ($header->details as $dtl) {
            $hargaSatuan = (float) $dtl->harga_satuan;
            $qtyKirim = (float) $dtl->qty_transfer;
            $qtyTerima = $dtl->qty_terima !== null ? (float) $dtl->qty_terima : $qtyKirim;
            $qtySelisih = max(0.0, $qtyKirim - $qtyTerima);

            $nilaiKirim = round($qtyKirim * $hargaSatuan, 2);
            $nilaiTerima = round($qtyTerima * $hargaSatuan, 2);
            $nilaiSelisih = round(max(0.0, $nilaiKirim - $nilaiTerima), 2);

            if ($nilaiKirim <= 0) {
                continue;
            }

            $coaPersediaan = $this->resolveInventoryCoaKode($dtl->barang, $akunBaku, $akunPenolong, $akunWip, $akunFg);

            if ($isCrossEntity) {
                $kreditByCoa[$coaPersediaan] = round(($kreditByCoa[$coaPersediaan] ?? 0) + $nilaiKirim, 2);
                $totalNilaiTerima = round($totalNilaiTerima + $nilaiTerima, 2);
                $totalNilaiSelisih = round($totalNilaiSelisih + $nilaiSelisih, 2);
            } elseif ($qtySelisih > 0 && $nilaiSelisih > 0) {
                $kreditByCoa[$coaPersediaan] = round(($kreditByCoa[$coaPersediaan] ?? 0) + $nilaiSelisih, 2);
                $totalNilaiSelisih = round($totalNilaiSelisih + $nilaiSelisih, 2);
            }
        }

        $totalKredit = round(array_sum($kreditByCoa), 2);
        if ($totalKredit <= 0) {
            return;
        }

        $entries = [];
        if ($isCrossEntity && $totalNilaiTerima > 0) {
            $entries[] = [
                'kode_akun'  => $akunAntarEntitas,
                'debet'      => $totalNilaiTerima,
                'kredit'     => 0,
                'keterangan' => "Mutasi Antar Entitas ({$entityAsal} -> {$entityTujuan}) - {$header->transfer_no}",
            ];
        }

        if ($totalNilaiSelisih > 0) {
            $entries[] = [
                'kode_akun'  => $akunDefisit,
                'debet'      => $totalNilaiSelisih,
                'kredit'     => 0,
                'keterangan' => "Beban Selisih/Susut Transfer ({$header->transfer_no})",
            ];
        }

        foreach ($kreditByCoa as $kodeCoa => $nominal) {
            if ($nominal > 0) {
                $entries[] = [
                    'kode_akun'  => $kodeCoa,
                    'debet'      => 0,
                    'kredit'     => $nominal,
                    'keterangan' => $isCrossEntity
                        ? "Pengeluaran Persediaan Transfer Lintas Entitas ({$header->transfer_no})"
                        : "Penyesuaian Persediaan Susut Transfer ({$header->transfer_no})",
                ];
            }
        }

        $tglJurnal = $header->transfer_tgl ? Carbon::parse($header->transfer_tgl)->format('Y-m-d') : now()->format('Y-m-d');
        $ketHeader = $isCrossEntity
            ? "Transfer Lintas Entitas {$entityAsal} ke {$entityTujuan} ({$header->transfer_no})"
            : "Selisih Susut Transfer ({$header->transfer_no})";

        $jurnal = $this->jurnalService->catatJurnal(
            'TRANSFER_GUDANG',
            $tglJurnal,
            $header->transfer_no,
            $header->transfer_id,
            $ketHeader,
            $entries,
            $user
        );

        $header->update(['jurnal_id' => $jurnal->jurnal_id]);
    }

    /**
     * Resolusi kode entitas gudang (MFI / BMB)
     */
    protected function resolveEntityCode(?MstGudang $gudang): string
    {
        if (!$gudang) {
            return '';
        }

        if (!empty($gudang->entity_cd)) {
            return strtoupper(trim((string) $gudang->entity_cd));
        }

        $combined = trim(($gudang->gudang_cd ?? '') . ' ' . ($gudang->gudang_nm ?? ''));
        if (stripos($combined, 'BMB') !== false || stripos($combined, 'Bahtera') !== false) {
            return 'BMB';
        }
        if (stripos($combined, 'MFI') !== false || stripos($combined, 'Mirasa') !== false) {
            return 'MFI';
        }

        return '';
    }

    /**
     * Menentukan kode akun COA persediaan berdasarkan jenis barang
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
        if (
            str_contains($namaLower, 'karton')
            || str_contains($namaLower, 'plastik')
            || str_contains($namaLower, 'bumbu')
            || str_contains($namaLower, 'minyak')
            || str_contains($namaLower, 'lakban')
        ) {
            return $akunPenolong;
        }

        return $akunBaku;
    }
}

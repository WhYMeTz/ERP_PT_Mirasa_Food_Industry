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
        $query = DatTransferHdr::with(['gudangAsal', 'gudangTujuan', 'details.barang.satuanDasar'])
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
        ])
        ->where('deleted_st', false)
        ->findOrFail($id);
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

        return $query->orderBy('barang_id', 'asc')
            ->orderBy('created_at', 'asc') // FIFO
            ->get();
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
                'status_st'        => $isTransit ? 'IN_TRANSIT' : 'POSTED',
                'total_qty'        => 0,
                'total_nilai'      => 0,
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
                'total_qty'   => $totalQty,
                'total_nilai' => $totalNilai,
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

                if ($qtyTerima > 0) {
                    $ketIn = "Transfer Masuk Diterima ({$header->transfer_no}) dari {$gudangAsalNm}";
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

            $header->update([
                'status_st'     => 'COMPLETED',
                'received_by'   => $user->name ?? 'SYSTEM',
                'received_at'   => now(),
                'receive_notes' => $notes ? trim($notes) : null,
                'updated_by'    => $user->name ?? 'SYSTEM',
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

            return $header;
        });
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

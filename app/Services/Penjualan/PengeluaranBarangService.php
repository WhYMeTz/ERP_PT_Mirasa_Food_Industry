<?php

namespace App\Services\Penjualan;

use App\Models\MasterData\MstGudang;
use App\Models\Penjualan\DatPengeluaranDtl;
use App\Models\Penjualan\DatPengeluaranHdr;
use App\Models\Penjualan\DatSoDtl;
use App\Models\Penjualan\DatSoHdr;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\StokService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PengeluaranBarangService
{
    public function __construct(
        protected StokService $stokService,
        protected CodeGeneratorService $codeGenerator,
        protected FakturPenjualanService $fakturService
    ) {}

    /**
     * Mengambil daftar data Pengeluaran Barang / Surat Jalan dengan pagination dan filter.
     */
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null,
        ?string $date = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): LengthAwarePaginator {
        $query = DatPengeluaranHdr::with(['order', 'customer', 'gudang', 'details.barang', 'faktur'])
            ->where('deleted_st', false)
            ->where(function ($q) {
                $q->whereNull('so_id')
                    ->orWhereHas('order', fn($oq) => $oq->regularSoOnly());
            })
            ->orderBy('pengeluaran_tgl', 'desc')
            ->orderBy('pengeluaran_id', 'desc');

        if (!empty($search)) {
            $searchTrim = trim($search);
            $query->where(function ($q) use ($searchTrim) {
                $q->where('pengeluaran_no', 'ilike', "%{$searchTrim}%")
                  ->orWhere('supir_nm', 'ilike', "%{$searchTrim}%")
                  ->orWhere('nopol_kendaraan', 'ilike', "%{$searchTrim}%")
                  ->orWhere('ekspedisi_nm', 'ilike', "%{$searchTrim}%")
                  ->orWhereHas('order', function ($sub) use ($searchTrim) {
                      $sub->where('so_no', 'ilike', "%{$searchTrim}%")
                          ->orWhere('customer_po_no', 'ilike', "%{$searchTrim}%");
                  })
                  ->orWhereHas('customer', function ($sub) use ($searchTrim) {
                      $sub->where('customer_nm', 'ilike', "%{$searchTrim}%")
                          ->orWhere('customer_cd', 'ilike', "%{$searchTrim}%");
                  });
            });
        }

        if (!empty($status)) {
            $statusUpper = strtoupper(trim($status));
            if ($statusUpper === 'DIKELUARKAN') {
                $query->where('status_cd', '!=', 'BATAL');
            } else {
                $query->where('status_cd', $statusUpper);
            }
        }

        if (!empty($date)) {
            $query->whereDate('pengeluaran_tgl', $date);
        } else {
            if (!empty($dateFrom)) {
                $query->whereDate('pengeluaran_tgl', '>=', $dateFrom);
            }
            if (!empty($dateTo)) {
                $query->whereDate('pengeluaran_tgl', '<=', $dateTo);
            }
        }

        return $query->paginate($perPage);
    }

    /**
     * Hitung metrik operasional Surat Jalan harian.
     */
    public function getMetrics(): array
    {
        $today = now()->toDateString();
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();
        $base = DatPengeluaranHdr::where('deleted_st', false)
            ->where(function ($q) {
                $q->whereNull('so_id')
                    ->orWhereHas('order', fn($oq) => $oq->regularSoOnly());
            });

        // 1. Antrean pesanan (termasuk kirim pengganti retur Replace) menunggu pengeluaran fisik
        $readyOrdersCount = DatSoHdr::where('deleted_st', false)
            ->whereIn('status_cd', ['APPROVED', 'PROCESSING', 'PARTIAL'])
            ->whereHas('details', function ($q) {
                $q->whereRaw('COALESCE(pesan_qty, 0) > COALESCE(kirim_qty, 0)');
            })
            ->count();

        // 2. Dokumen pengiriman diberangkatkan hari ini (non-batal)
        $kirimHariIni = (clone $base)->where('pengeluaran_tgl', $today)
            ->where('status_cd', '!=', 'BATAL')
            ->count();

        // 3. Fisik karton keluar hari ini
        $qtyHariIni = (float) (clone $base)->where('pengeluaran_tgl', $today)
            ->where('status_cd', '!=', 'BATAL')
            ->sum('total_qty');

        // 4. Akumulasi pengeluaran bulan ini (Karton & Dokumen)
        $qtyBulanIni = (float) (clone $base)->whereBetween('pengeluaran_tgl', [$startOfMonth, $endOfMonth])
            ->where('status_cd', '!=', 'BATAL')
            ->sum('total_qty');
        $sjBulanIni = (clone $base)->whereBetween('pengeluaran_tgl', [$startOfMonth, $endOfMonth])
            ->where('status_cd', '!=', 'BATAL')
            ->count();

        $totalDokumen = (clone $base)->count();

        return [
            'ready_orders_count' => $readyOrdersCount,
            'kirim_hari_ini'     => $kirimHariIni,
            'qty_hari_ini'       => $qtyHariIni,
            'qty_bulan_ini'      => $qtyBulanIni,
            'sj_bulan_ini'       => $sjBulanIni,
            'bulan_nama'         => now()->translatedFormat('F Y'),
            'total_dokumen'      => $totalDokumen,
        ];
    }

    /**
     * Mengambil daftar PO Penjualan yang siap untuk dikeluarkan barangnya dari Gudang FG,
     * lengkap dengan kalkulasi kesiapan stok fisik (Ready, Sebagian, atau Menunggu Produksi).
     */
    public function getReadyToShipOrders(): Collection
    {
        $orders = DatSoHdr::with(['customer', 'details.barang'])
            ->where('deleted_st', false)
            ->whereIn('status_cd', ['APPROVED', 'PROCESSING', 'PARTIAL'])
            ->whereHas('details', function ($q) {
                $q->whereRaw('COALESCE(pesan_qty, 0) > COALESCE(kirim_qty, 0)');
            })
            ->orderBy('so_tgl', 'desc')
            ->orderBy('so_id', 'desc')
            ->get();

        if ($orders->isEmpty()) {
            return $orders;
        }

        $fgGudangIds = $this->getActiveWarehouseIds();

        $allBarangIds = $orders->flatMap(fn($o) => $o->details->pluck('barang_id'))->unique()->filter()->values();
        $stockMap = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
            ->whereIn('barang_id', $allBarangIds)
            ->where('sisa_qty', '>', 0)
            ->groupBy('barang_id')
            ->selectRaw('barang_id, SUM(sisa_qty) as total_stok')
            ->pluck('total_stok', 'barang_id')
            ->map(fn($v) => (float)$v)
            ->toArray();

        foreach ($orders as $order) {
            $hasDeficit = false;
            $hasAnyReady = false;
            $totalPesan = 0;
            $totalSisa = 0;
            $totalAlokasiReady = 0;
            $totalKurang = 0;
            $totalStokFisik = 0;
            $itemStatusList = [];

            foreach ($order->details as $dtl) {
                $pesan = (float)$dtl->pesan_qty;
                $kirim = (float)$dtl->kirim_qty;
                $sisa = max(0, $pesan - $kirim);
                $stok = (float)($stockMap[$dtl->barang_id] ?? 0);

                $totalPesan += $pesan;
                $totalSisa += $sisa;
                $totalAlokasiReady += min($sisa, $stok);
                $totalKurang += max(0, $sisa - $stok);
                $totalStokFisik += $stok;

                $itemDeficit = ($sisa > $stok);
                if ($itemDeficit) {
                    $hasDeficit = true;
                }
                if ($stok > 0) {
                    $hasAnyReady = true;
                }

                $itemStatusList[] = [
                    'barang_id' => $dtl->barang_id,
                    'barang_nm' => $dtl->barang?->barang_nm ?? '-',
                    'sisa'      => $sisa,
                    'stok'      => $stok,
                    'kurang'    => max(0, $sisa - $stok),
                    'is_ready'  => !$itemDeficit,
                ];
            }

            if (!$hasDeficit && $totalSisa > 0) {
                $order->stock_status = 'READY'; // Semua item stoknya siap
                $order->stock_status_label = 'Siap Kirim Penuh';
                $order->is_ready_to_ship = true;
            } elseif ($hasAnyReady) {
                $order->stock_status = 'PARTIAL'; // Sebagian barang siap
                $order->stock_status_label = 'Sebagian Siap';
                $order->is_ready_to_ship = true;
            } else {
                $order->stock_status = 'EMPTY'; // Belum ada stok fisik (menunggu produksi)
                $order->stock_status_label = 'Belum Siap (Stok: 0)';
                $order->is_ready_to_ship = false;
            }

            $order->total_ready_stok = $totalAlokasiReady;
            $order->total_kurang_stok = $totalKurang;
            $order->total_stok_fisik = $totalStokFisik;
            $order->total_sisa_pesan = $totalSisa;
            $order->stock_item_summary = $itemStatusList;
        }

        return $orders;
    }

    /**
     * Mengambil rincian PO untuk form Surat Jalan (termasuk cek stok riil di Gudang FG).
     */
    public function getSoDetailForShipping(int $soId, ?int $gudangId = null): array
    {
        $order = DatSoHdr::with(['customer', 'details.barang.satuanDasar'])
            ->where('deleted_st', false)
            ->findOrFail($soId);

        $fgGudangIds = $gudangId ? [$gudangId] : $this->getActiveWarehouseIds();

        $gudangFgId = $gudangId ?: ($fgGudangIds[0] ?? 1);

        $items = [];
        foreach ($order->details as $dtl) {
            $pesanQty = (float) $dtl->pesan_qty;
            $kirimQty = (float) $dtl->kirim_qty;
            $sisaQty = max(0, $pesanQty - $kirimQty);

            // Cek stok fisik aktual di Gudang FG & Pusat
            $rawBatches = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
                ->where('barang_id', $dtl->barang_id)
                ->where('sisa_qty', '>', 0)
                ->orderByRaw('expired_tgl ASC NULLS LAST')
                ->orderBy('stok_id', 'asc')
                ->get();

            $stokTersedia = (float) $rawBatches->sum('sisa_qty');

            $batchList = [];
            $firstBatch = true;
            foreach ($rawBatches as $rb) {
                $packTgl = \App\Models\Produksi\DatPackagingHdr::where('batch_no', $rb->batch_no)
                    ->where('barang_jadi_id', $dtl->barang_id)
                    ->value('pack_tgl');

                $batchList[] = [
                    'batch_id'    => $rb->stok_id,
                    'batch_no'    => $rb->batch_no,
                    'sisa_qty'    => (float) $rb->sisa_qty,
                    'expired_tgl' => $rb->expired_tgl ? \Carbon\Carbon::parse($rb->expired_tgl)->format('Y-m-d') : null,
                    'expired_fmt' => $rb->expired_tgl ? \Carbon\Carbon::parse($rb->expired_tgl)->format('d/m/Y') : '-',
                    'pack_tgl'    => $packTgl ? \Carbon\Carbon::parse($packTgl)->format('d/m/Y') : '-',
                    'gudang_id'   => $rb->gudang_id,
                    'is_fifo_top' => $firstBatch,
                ];
                $firstBatch = false;
            }

            $items[] = [
                'sodtl_id'      => $dtl->sodtl_id,
                'barang_id'     => $dtl->barang_id,
                'barang_cd'     => $dtl->barang?->barang_cd ?? '-',
                'barang_nm'     => $dtl->barang?->barang_nm ?? "Barang #{$dtl->barang_id}",
                'satuan_nm'     => $dtl->barang?->satuanDasar?->satuan_nm ?? 'Karton',
                'pesan_qty'     => $pesanQty,
                'kirim_qty_old' => $kirimQty,
                'sisa_qty'      => $sisaQty,
                'stok_fg'       => $stokTersedia,
                'is_sufficient' => $stokTersedia >= $sisaQty,
                'batches'       => $batchList,
            ];
        }

        // Tentukan nomor Surat Jalan yang valid (hindari duplikasi jika ini pengiriman parsial ke-2 atau seterusnya)
        $isExistingSjUsed = !empty($order->surat_jalan_no)
            && DatPengeluaranHdr::where('pengeluaran_no', $order->surat_jalan_no)->exists();

        $suggestedSjNo = (!empty($order->surat_jalan_no) && !$isExistingSjUsed)
            ? $order->surat_jalan_no
            : $this->codeGenerator->generateSuratJalanNo(now()->toDateString(), null, $gudangFgId);

        return [
            'order'           => $order,
            'customer'        => $order->customer,
            'items'           => $items,
            'gudang_fg_id'    => $gudangFgId,
            'suggested_sj_no' => $suggestedSjNo,
        ];
    }

    /**
     * Membuat dokumen Pengeluaran Barang (Surat Jalan Outbound) & memotong stok FEFO di Gudang FG.
     */
    public function createPengeluaran(array $data, ?string $userName = null): DatPengeluaranHdr
    {
        return DB::transaction(function () use ($data, $userName) {
            $order = DatSoHdr::with(['details.barang', 'customer'])->lockForUpdate()->findOrFail($data['so_id']);

            if (!in_array($order->status_cd, ['APPROVED', 'PROCESSING', 'PARTIAL'])) {
                throw new Exception("Dokumen PO {$order->so_no} tidak dapat dikirim karena statusnya {$order->status_cd}.");
            }

            $gudangFgId = !empty($data['gudang_id'])
                ? (int) $data['gudang_id']
                : ($this->getActiveWarehouseIds()[0] ?? 1);
            $fgGudangIds = !empty($data['gudang_id'])
                ? [(int) $data['gudang_id']]
                : $this->getActiveWarehouseIds();
            $tglKirim = $data['pengeluaran_tgl'] ?? now()->toDateString();
            
            // Validasi nomor Surat Jalan: jika input atau nomor SO sudah terpakai di DB (pengiriman parsial), buat nomor baru yang unik
            $submittedSjNo = !empty($data['pengeluaran_no']) ? trim($data['pengeluaran_no']) : null;
            $isSubmittedUsed = $submittedSjNo && DatPengeluaranHdr::where('pengeluaran_no', $submittedSjNo)->exists();
            $isOrderSjUsed = !empty($order->surat_jalan_no) && DatPengeluaranHdr::where('pengeluaran_no', $order->surat_jalan_no)->exists();

            if ($submittedSjNo && !$isSubmittedUsed && $this->codeGenerator->matchesDocumentEntity($submittedSjNo, 'SJ', $gudangFgId)) {
                $suratJalanNo = $submittedSjNo;
            } elseif (!empty($order->surat_jalan_no) && !$isOrderSjUsed && $this->codeGenerator->matchesDocumentEntity($order->surat_jalan_no, 'SJ', $gudangFgId)) {
                $suratJalanNo = $order->surat_jalan_no;
            } else {
                $suratJalanNo = $this->codeGenerator->generateSuratJalanNo($tglKirim, null, $gudangFgId);
            }

            // Buat header pengeluaran
            $header = DatPengeluaranHdr::create([
                'pengeluaran_no'  => $suratJalanNo,
                'pengeluaran_tgl' => $tglKirim,
                'so_id'           => $order->so_id,
                'customer_id'     => $order->customer_id,
                'gudang_id'       => $gudangFgId,
                'supir_nm'        => !empty($data['supir_nm']) ? $data['supir_nm'] : $order->supir_nm,
                'nopol_kendaraan' => !empty($data['nopol_kendaraan']) ? $data['nopol_kendaraan'] : $order->nopol_kendaraan,
                'ekspedisi_nm'    => $data['ekspedisi_nm'] ?? 'Truk Box MFI',
                'total_qty'       => 0,
                'status_cd'       => 'TERKIRIM',
                'catatan_txt'     => $data['catatan_txt'] ?? null,
                'created_by'      => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                'active_st'       => true,
                'deleted_st'      => false,
                'version_no'      => 1,
            ]);

            $totalKirimQtyHeader = 0;
            $primaryDeductedGudangId = null;
            $itemsInput = $data['items'] ?? [];

            foreach ($itemsInput as $itemRow) {
                $sodtlId = (int) $itemRow['sodtl_id'];
                $qtyKirim = (float) ($itemRow['kirim_qty'] ?? 0);

                if ($qtyKirim <= 0) {
                    continue; // Lewati item jika qty kirim 0
                }

                $soDtl = DatSoDtl::with('barang')->where('sodtl_id', $sodtlId)->where('so_id', $order->so_id)->firstOrFail();
                $sisaBolehKirim = (float) $soDtl->pesan_qty - (float) $soDtl->kirim_qty;

                if ($qtyKirim > $sisaBolehKirim) {
                    $barangNm = $soDtl->barang?->barang_nm ?? "Item #{$soDtl->barang_id}";
                    throw new Exception("Kuantitas kirim untuk '{$barangNm}' ({$qtyKirim}) melebihi sisa pesanan ({$sisaBolehKirim}).");
                }

                $barangNm = $soDtl->barang?->barang_nm ?? "Barang ID {$soDtl->barang_id}";
                $ketStok = "Pengeluaran Surat Jalan {$suratJalanNo} (PO: {$order->so_no}) ke " . ($order->customer?->customer_nm ?? 'Customer');

                $selectedBatchNo = !empty($itemRow['batch_no']) && $itemRow['batch_no'] !== 'AUTO_FIFO' ? trim($itemRow['batch_no']) : null;
                $itemNoteRaw = trim((string) ($itemRow['catatan_txt'] ?? ''));

                try {
                    if ($selectedBatchNo) {
                        // Cek apakah batch yang dipilih menyimpang dari urutan FEFO tertua
                        $oldestFefoBatch = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
                            ->where('barang_id', $soDtl->barang_id)
                            ->where('sisa_qty', '>', 0)
                            ->orderByRaw('expired_tgl ASC NULLS LAST')
                            ->orderBy('stok_id', 'asc')
                            ->first();

                        $isFefoDeviation = $oldestFefoBatch && $oldestFefoBatch->batch_no !== $selectedBatchNo;
                        if ($isFefoDeviation && $itemNoteRaw === '') {
                            throw new Exception("Alasan deviasi FEFO wajib diisi untuk '{$barangNm}' karena memilih Batch {$selectedBatchNo} (batch prioritas FEFO: {$oldestFefoBatch->batch_no}).");
                        }
                        if ($isFefoDeviation) {
                            $itemNoteRaw = "[DEVIASI FEFO] {$itemNoteRaw}";
                            $ketStok .= " [Deviasi FEFO: {$itemRow['catatan_txt']}]";
                        }

                        // User memilih batch tertentu secara manual (urutkan sisa_qty terbanyak agar aman lintas gudang FG)
                        $targetBatch = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
                            ->where('barang_id', $soDtl->barang_id)
                            ->where('batch_no', $selectedBatchNo)
                            ->where('sisa_qty', '>', 0)
                            ->orderByDesc('sisa_qty')
                            ->first();

                        $actualGudangId = $targetBatch ? (int) $targetBatch->gudang_id : (int) $gudangFgId;
                        if ($primaryDeductedGudangId === null) {
                            $primaryDeductedGudangId = $actualGudangId;
                        }

                        $this->stokService->deductStock(
                            gudangId: $actualGudangId,
                            barangId: $soDtl->barang_id,
                            batchNo: $selectedBatchNo,
                            qty: $qtyKirim,
                            dokumenNo: $suratJalanNo,
                            keterangan: $ketStok
                        );

                        $deductions = [
                            [
                                'batch_no'     => $selectedBatchNo,
                                'qty_deducted' => $qtyKirim,
                                'catatan_txt'  => $itemNoteRaw ?: null,
                            ]
                        ];
                    } else {
                        // Eksekusi pemotongan stok FEFO otomatis lintas seluruh gudang FG yang memiliki batch aktif
                        $availableBatches = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
                            ->where('barang_id', $soDtl->barang_id)
                            ->where('sisa_qty', '>', 0)
                            ->orderByRaw('expired_tgl ASC NULLS LAST')
                            ->orderBy('stok_id', 'asc')
                            ->get();

                        $totalAvailAllFg = (float) $availableBatches->sum('sisa_qty');
                        if ($totalAvailAllFg < $qtyKirim) {
                            throw new Exception("Total stok Gudang FG tidak mencukupi. Tersedia: {$totalAvailAllFg}, Dibutuhkan: {$qtyKirim}");
                        }

                        $remainingToTake = (float) $qtyKirim;
                        $deductions = [];
                        foreach ($availableBatches as $batch) {
                            if ($remainingToTake <= 0) {
                                break;
                            }
                            $takeQty = min($remainingToTake, (float) $batch->sisa_qty);
                            if ($primaryDeductedGudangId === null) {
                                $primaryDeductedGudangId = (int) $batch->gudang_id;
                            }
                            $this->stokService->deductStock(
                                gudangId: (int) $batch->gudang_id,
                                barangId: (int) $soDtl->barang_id,
                                batchNo: $batch->batch_no,
                                qty: $takeQty,
                                dokumenNo: $suratJalanNo,
                                keterangan: $ketStok,
                                gradeCd: $batch->grade_cd
                            );
                            $deductions[] = [
                                'batch_no'     => $batch->batch_no,
                                'qty_deducted' => $takeQty,
                            ];
                            $remainingToTake = round($remainingToTake - $takeQty, 4);
                        }
                    }
                } catch (Exception $e) {
                    throw new Exception("Gagal memotong stok Gudang FG untuk '{$barangNm}': {$e->getMessage()}");
                }

                // Catat rincian alokasi batch
                foreach ($deductions as $deduct) {
                    DatPengeluaranDtl::create([
                        'pengeluaran_id' => $header->pengeluaran_id,
                        'sodtl_id'       => $soDtl->sodtl_id,
                        'barang_id'      => $soDtl->barang_id,
                        'batch_no'       => $deduct['batch_no'] ?? null,
                        'kirim_qty'      => $deduct['qty_deducted'],
                        'catatan_txt'    => $deduct['catatan_txt'] ?? ($itemNoteRaw ?: null),
                    ]);
                }

                // Update akumulasi kirim_qty pada baris detail SO
                $soDtl->update([
                    'kirim_qty' => (float) $soDtl->kirim_qty + $qtyKirim,
                ]);

                $totalKirimQtyHeader += $qtyKirim;
            }

            if ($totalKirimQtyHeader <= 0) {
                throw new Exception("Kuantitas barang yang dikirim tidak boleh kosong (minimal 1 item memiliki qty > 0).");
            }

            // Update total qty & gudang asal aktual tempat stok fisik diambil
            $header->update([
                'total_qty' => $totalKirimQtyHeader,
                'gudang_id' => $primaryDeductedGudangId ?: $gudangFgId,
            ]);

            // Cek apakah seluruh item di SO sudah terkirim penuh
            $order->load('details');
            $allCompleted = true;
            $totalAkumulasiTerkirim = 0;

            foreach ($order->details as $dtl) {
                $totalAkumulasiTerkirim += (float) $dtl->kirim_qty;
                if ((float) $dtl->kirim_qty < (float) $dtl->pesan_qty) {
                    $allCompleted = false;
                }
            }

            $order->update([
                'status_cd'          => $allCompleted ? 'COMPLETED' : 'PARTIAL',
                'surat_jalan_no'     => $suratJalanNo,
                'tgl_kirim_aktual'   => $tglKirim,
                'supir_nm'           => $data['supir_nm'] ?? $order->supir_nm,
                'nopol_kendaraan'    => $data['nopol_kendaraan'] ?? $order->nopol_kendaraan,
                'total_terkirim_qty' => $totalAkumulasiTerkirim,
                'updated_by'         => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                'version_no'         => $order->version_no + 1,
            ]);

            // Cek apakah pengiriman ini memenuhi antrean pengganti Retur Penjualan (TUKAR_GULING)
            $openReplaceReturs = \App\Models\Penjualan\DatSoReturHdr::where('so_id', $order->so_id)
                ->where('deleted_st', false)
                ->where('status_cd', 'CONFIRMED')
                ->where('tindakan_cd', 'TUKAR_GULING')
                ->whereIn('replace_status', ['OPEN', 'PARTIAL'])
                ->orderBy('retur_id')
                ->lockForUpdate()
                ->get();

            $isPureReplacementShipment = false;
            if ($openReplaceReturs->isNotEmpty()) {
                $remainingShipQty = (float) $totalKirimQtyHeader;
                $allocatedToReplace = 0.0;
                $replacedReturNos = [];

                foreach ($openReplaceReturs as $retHdr) {
                    if ($remainingShipQty <= 0.0001) {
                        break;
                    }
                    $needQty = max(0, (float) $retHdr->total_qty - (float) ($retHdr->replace_qty_sent ?? 0));
                    if ($needQty <= 0.0001) {
                        continue;
                    }
                    $alloc = min($needQty, $remainingShipQty);
                    $newSent = round((float) ($retHdr->replace_qty_sent ?? 0) + $alloc, 4);
                    $isDone = $newSent + 0.0001 >= (float) $retHdr->total_qty;

                    $retHdr->update([
                        'replace_qty_sent'       => $newSent,
                        'replace_status'         => $isDone ? 'SETTLED' : 'PARTIAL',
                        'replace_settled_at'     => $isDone ? now() : null,
                        'replace_pengeluaran_id' => $header->pengeluaran_id,
                        'updated_by'             => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                    ]);

                    $allocatedToReplace += $alloc;
                    $remainingShipQty = round($remainingShipQty - $alloc, 4);
                    $replacedReturNos[] = $retHdr->retur_no;
                }

                if ($allocatedToReplace > 0 && $remainingShipQty <= 0.0001) {
                    $isPureReplacementShipment = true;
                    $header->update([
                        'catatan_txt' => trim(($header->catatan_txt ? $header->catatan_txt . "\n" : '') . '[PENGIRIMAN PENGGANTI TUKAR GULING ' . implode(', ', $replacedReturNos) . ' — Tanpa Tagihan Faktur Ulang]'),
                    ]);
                }
            }

            // Terbitkan Faktur Penjualan komersial secara otomatis KECUALI jika ini murni pengiriman pengganti Tukar Guling
            $header->load(['customer', 'order.details', 'details.orderDetail', 'details.barang.satuanDasar']);
            if (!$isPureReplacementShipment) {
                $this->fakturService->autoCreateFromPengeluaran($header, $userName);
                Log::info("Surat Jalan {$suratJalanNo} (ID: {$header->pengeluaran_id}) dan Faktur Penjualan otomatis berhasil diterbitkan untuk SO {$order->so_no} oleh " . ($userName ?? 'System'));
            } else {
                Log::info("Surat Jalan Pengganti Tukar Guling {$suratJalanNo} (ID: {$header->pengeluaran_id}) diterbitkan tanpa faktur ulang untuk SO {$order->so_no} oleh " . ($userName ?? 'System'));
            }

            return $header;
        });
    }

    /**
     * Mengambil daftar produk jadi (FG) yang memiliki sisa stok > 0 di Gudang FG
     * beserta rincian batch fisiknya untuk form pengeluaran sampel / non-PO.
     */
    public function getAvailableFgProducts(): array
    {
        $fgGudangIds = $this->getActiveWarehouseIds();

        $batches = \App\Models\Gudang\DatStokBatch::with('barang.satuanDasar')
            ->whereHas('barang', function ($q) {
                $q->whereIn('jenis_barang_id', [4, 2])
                  ->orWhere('barang_cd', 'LIKE', 'FG%')
                  ->orWhere('barang_cd', 'LIKE', 'WIP%');
            })
            ->whereIn('gudang_id', $fgGudangIds)
            ->where('sisa_qty', '>', 0)
            ->orderByRaw('expired_tgl ASC NULLS LAST')
            ->orderBy('stok_id', 'asc')
            ->get();

        $products = [];
        foreach ($batches as $b) {
            $brgId = $b->barang_id;
            if (!isset($products[$brgId])) {
                $products[$brgId] = [
                    'barang_id'  => $brgId,
                    'barang_cd'  => $b->barang?->barang_cd ?? '-',
                    'barang_nm'  => $b->barang?->barang_nm ?? "Barang #{$brgId}",
                    'satuan_nm'  => $b->barang?->satuanDasar?->satuan_nm ?? 'Karton',
                    'total_stok' => 0,
                    'batches'    => [],
                ];
            }

            $products[$brgId]['total_stok'] += (float) $b->sisa_qty;
            $products[$brgId]['batches'][] = [
                'batch_id'    => $b->stok_id,
                'batch_no'    => $b->batch_no,
                'sisa_qty'    => (float) $b->sisa_qty,
                'expired_fmt' => $b->expired_tgl ? \Carbon\Carbon::parse($b->expired_tgl)->format('d/m/Y') : '-',
            ];
        }

        return array_values($products);
    }

    /**
     * Membuat dokumen Pengeluaran Sampel / Promosi (Non-PO) & memotong stok FEFO di Gudang FG.
     */
    public function createPengeluaranSample(array $data, ?string $userName = null): DatPengeluaranHdr
    {
        return DB::transaction(function () use ($data, $userName) {
            $gudangFgId = !empty($data['gudang_id'])
                ? (int) $data['gudang_id']
                : ($this->getActiveWarehouseIds()[0] ?? 1);
            $fgGudangIds = !empty($data['gudang_id'])
                ? [(int) $data['gudang_id']]
                : $this->getActiveWarehouseIds();
            $tglKirim = $data['pengeluaran_tgl'] ?? now()->toDateString();

            $rawSampleNo = !empty($data['pengeluaran_no']) ? trim((string) $data['pengeluaran_no']) : null;
            $suratJalanNo = ($rawSampleNo && $this->codeGenerator->matchesDocumentEntity($rawSampleNo, 'SMPL', $gudangFgId))
                ? $rawSampleNo
                : $this->codeGenerator->generateBuktiPengeluaranSampelNo($tglKirim, null, $gudangFgId);

            $penerimaNm = trim($data['penerima_nm'] ?? '');
            if (empty($penerimaNm)) {
                throw new Exception("Nama penerima sampel / mitra tujuan wajib diisi.");
            }

            // Buat header pengeluaran sampel (Non-Komersial / Internal)
            $header = DatPengeluaranHdr::create([
                'pengeluaran_no'      => $suratJalanNo,
                'pengeluaran_tgl'     => $tglKirim,
                'tipe_pengeluaran_cd' => $data['tipe_pengeluaran_cd'] ?? 'SAMPLE',
                'so_id'               => null,
                'customer_id'         => !empty($data['customer_id']) ? (int) $data['customer_id'] : null,
                'penerima_nm'         => $penerimaNm,
                'keperluan_txt'       => $data['keperluan_txt'] ?? 'Sample Promosi',
                'otorisasi_oleh'      => $data['otorisasi_oleh'] ?? null,
                'gudang_id'           => $gudangFgId,
                'supir_nm'            => null,
                'nopol_kendaraan'     => null,
                'ekspedisi_nm'        => null,
                'total_qty'           => 0,
                'status_cd'           => 'TERKIRIM',
                'catatan_txt'         => $data['catatan_txt'] ?? null,
                'created_by'          => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                'active_st'           => true,
                'deleted_st'          => false,
                'version_no'          => 1,
            ]);

            $totalKirimQtyHeader = 0;
            $primaryDeductedGudangId = null;
            $itemsInput = $data['items'] ?? [];

            foreach ($itemsInput as $itemRow) {
                $barangId = (int) ($itemRow['barang_id'] ?? 0);
                $qtyKirim = (float) ($itemRow['kirim_qty'] ?? 0);

                if ($barangId <= 0 || $qtyKirim <= 0) {
                    continue;
                }

                $barang = \App\Models\MasterData\MstBarang::findOrFail($barangId);
                $barangNm = $barang->barang_nm ?? "Barang #{$barangId}";
                $ketStok = "Pengeluaran Sampel {$suratJalanNo} kepada {$penerimaNm} ({$header->keperluan_txt})";

                $selectedBatchNo = !empty($itemRow['batch_no']) && $itemRow['batch_no'] !== 'AUTO_FIFO' ? trim($itemRow['batch_no']) : null;

                try {
                    if ($selectedBatchNo) {
                        $targetBatch = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
                            ->where('barang_id', $barangId)
                            ->where('batch_no', $selectedBatchNo)
                            ->where('sisa_qty', '>', 0)
                            ->first();

                        if (!$targetBatch || (float) $targetBatch->sisa_qty < $qtyKirim) {
                            $sisaTersedia = $targetBatch ? (float) $targetBatch->sisa_qty : 0;
                            throw new Exception("Stok batch '{$selectedBatchNo}' untuk {$barangNm} tidak mencukupi (Tersedia: {$sisaTersedia}, Diminta: {$qtyKirim}).");
                        }

                        $actualGudangId = $targetBatch->gudang_id;

                        $this->stokService->deductStock(
                            gudangId: $actualGudangId,
                            barangId: $barangId,
                            batchNo: $selectedBatchNo,
                            qty: $qtyKirim,
                            dokumenNo: $suratJalanNo,
                            keterangan: $ketStok
                        );

                        $deductions = [
                            [
                                'batch_no'     => $selectedBatchNo,
                                'qty_deducted' => $qtyKirim,
                            ]
                        ];
                    } else {
                        // Eksekusi pemotongan stok FEFO otomatis
                        $targetBatch = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
                            ->where('barang_id', $barangId)
                            ->where('sisa_qty', '>', 0)
                            ->orderByRaw('expired_tgl ASC NULLS LAST')
                            ->orderBy('stok_id', 'asc')
                            ->first();

                        if (!$targetBatch) {
                            throw new Exception("Stok fisik {$barangNm} tidak tersedia di Gudang FG.");
                        }

                        $actualGudangId = $targetBatch->gudang_id;

                        $deductions = $this->stokService->deductStockFifo(
                            gudangId: $actualGudangId,
                            barangId: $barangId,
                            totalQty: $qtyKirim,
                            dokumenNo: $suratJalanNo,
                            keterangan: $ketStok
                        );
                    }
                } catch (Exception $e) {
                    throw new Exception("Gagal memotong stok Gudang FG untuk '{$barangNm}': {$e->getMessage()}");
                }

                // Catat detail pengeluaran sampel
                foreach ($deductions as $deduct) {
                    DatPengeluaranDtl::create([
                        'pengeluaran_id' => $header->pengeluaran_id,
                        'sodtl_id'       => null,
                        'barang_id'      => $barangId,
                        'batch_no'       => $deduct['batch_no'] ?? null,
                        'kirim_qty'      => $deduct['qty_deducted'],
                        'catatan_txt'    => $deduct['catatan_txt'] ?? ($itemNoteRaw ?: null),
                    ]);
                }

                $totalKirimQtyHeader += $qtyKirim;
            }

            if ($totalKirimQtyHeader <= 0) {
                throw new Exception("Rincian barang sampel tidak boleh kosong (minimal 1 barang dengan kuantitas > 0).");
            }

            $header->update(['total_qty' => $totalKirimQtyHeader]);

            Log::info("Surat Jalan Sampel {$suratJalanNo} (ID: {$header->pengeluaran_id}) berhasil diterbitkan oleh " . ($userName ?? 'System'));

            return $header;
        });
    }

    /**
     * Membatalkan dokumen Pengeluaran Barang (Void Surat Jalan) & mengembalikan stok ke Gudang FG.
     */
    public function voidPengeluaran(int $pengeluaranId, string $reason, ?string $userName = null): DatPengeluaranHdr
    {
        return DB::transaction(function () use ($pengeluaranId, $reason, $userName) {
            $header = DatPengeluaranHdr::with(['details', 'order.details', 'faktur'])->lockForUpdate()->findOrFail($pengeluaranId);

            if ($header->status_cd === 'BATAL') {
                throw new Exception("Surat Jalan {$header->pengeluaran_no} sudah dalam status Dibatalkan (BATAL).");
            }

            // Validasi Keuangan: Cek Faktur Penjualan aktif (baik yang terhubung langsung ke SJ ini maupun faktur gabungan SO)
            $activeFaktur = ($header->faktur && $header->faktur->status_pembayaran !== 'BATAL' && !$header->faktur->deleted_st)
                ? $header->faktur
                : ($header->so_id
                    ? \App\Models\Penjualan\DatFakturHdr::with('details')
                        ->where('so_id', $header->so_id)
                        ->where('deleted_st', false)
                        ->where('status_pembayaran', '!=', 'BATAL')
                        ->lockForUpdate()
                        ->first()
                    : null);

            if ($activeFaktur) {
                // Jika sudah ada pembayaran yang tercatat, cegah pembatalan untuk menjaga integritas kas
                if ((float) $activeFaktur->total_dibayar > 0) {
                    throw new Exception("Surat Jalan {$header->pengeluaran_no} tidak dapat dibatalkan karena Faktur Penjualan ({$activeFaktur->faktur_no}) sudah memiliki pembayaran piutang sebesar Rp " . number_format($activeFaktur->total_dibayar, 0, ',', '.') . ". Harap batalkan/reversikan data pembayaran terlebih dahulu.");
                }

                $otherActiveSj = $header->so_id
                    ? DatPengeluaranHdr::where('so_id', $header->so_id)
                        ->where('pengeluaran_id', '!=', $header->pengeluaran_id)
                        ->where('status_cd', '!=', 'BATAL')
                        ->where('deleted_st', false)
                        ->orderBy('pengeluaran_id')
                        ->first()
                    : null;

                $actorName = $userName ?? auth()->user()?->name ?? 'System';

                if ($otherActiveSj) {
                    // Multi-trip faktur gabungan: hapus hanya detail milik SJ ini & hitung ulang total faktur
                    $voidedDtlIds = $header->details->pluck('pengeluaran_dtl_id')->filter()->all();
                    if (!empty($voidedDtlIds)) {
                        \App\Models\Penjualan\DatFakturDtl::where('faktur_id', $activeFaktur->faktur_id)
                            ->whereIn('pengeluaran_dtl_id', $voidedDtlIds)
                            ->delete();
                    }

                    $remainingDtls = \App\Models\Penjualan\DatFakturDtl::where('faktur_id', $activeFaktur->faktur_id)->get();
                    $newBruto = 0;
                    $newDiskon = 0;
                    $newDpp = 0;
                    $newPpn = 0;
                    $newTotal = 0;
                    foreach ($remainingDtls as $rd) {
                        $newBruto += (float) $rd->qty * (float) $rd->harga_satuan;
                        $newDiskon += (float) $rd->diskon_nominal;
                        $newDpp += (float) $rd->subtotal_netto;
                        $newPpn += (float) $rd->ppn_nominal;
                        $newTotal += (float) $rd->total_nominal;
                    }
                    $newTotal = max(0, $newTotal - (float) ($activeFaktur->total_potongan ?? 0));

                    $updatePayload = [
                        'subtotal_bruto' => $newBruto,
                        'total_diskon'   => $newDiskon,
                        'dpp_nominal'    => $newDpp,
                        'ppn_nominal'    => $newPpn,
                        'total_tagihan'  => $newTotal,
                        'sisa_piutang'   => max(0, $newTotal - (float) $activeFaktur->total_dibayar),
                        'catatan_txt'    => trim(($activeFaktur->catatan_txt ? $activeFaktur->catatan_txt . "\n" : '') . "[REVISI OTOMATIS - VOID SJ {$header->pengeluaran_no}]: {$reason}"),
                        'updated_by'     => $actorName,
                        'version_no'     => ($activeFaktur->version_no ?? 1) + 1,
                    ];

                    if ((int) $activeFaktur->pengeluaran_id === (int) $header->pengeluaran_id) {
                        $updatePayload['pengeluaran_id'] = $otherActiveSj->pengeluaran_id;
                    }

                    $activeFaktur->update($updatePayload);
                    Log::info("Faktur Penjualan gabungan {$activeFaktur->faktur_no} disesuaikan otomatis setelah void parsial SJ {$header->pengeluaran_no}");
                } else {
                    // Hanya ada 1 SJ aktif: batalkan faktur otomatis bersamaan dengan Surat Jalan & nol-kan sisa piutang
                    $activeFaktur->update([
                        'status_pembayaran' => 'BATAL',
                        'sisa_piutang'      => 0,
                        'catatan_txt'       => trim(($activeFaktur->catatan_txt ? $activeFaktur->catatan_txt . "\n" : '') . "[DIBATALKAN OTOMATIS BERSAMAAN SURAT JALAN]: " . $reason),
                        'updated_by'        => $actorName,
                        'version_no'        => ($activeFaktur->version_no ?? 1) + 1,
                    ]);

                    Log::info("Faktur Penjualan {$activeFaktur->faktur_no} otomatis dibatalkan bersamaan dengan pembatalan Surat Jalan {$header->pengeluaran_no}");
                }
            }

            $gudangFgId = $header->gudang_id;
            $order = $header->order;

            // 1. Kembalikan stok fisik ke Gudang FG untuk setiap baris detail
            foreach ($header->details as $dtl) {
                $qtyToRestore = (float) $dtl->kirim_qty;
                if ($qtyToRestore > 0) {
                    $this->stokService->addStock(
                        gudangId: $gudangFgId,
                        barangId: $dtl->barang_id,
                        batchNo: $dtl->batch_no ?: 'RESTORE-SJ',
                        qty: $qtyToRestore,
                        expiredTgl: null,
                        dokumenNo: $header->pengeluaran_no,
                        keterangan: "Pembatalan Surat Jalan ({$header->pengeluaran_no}): {$reason}",
                        hargaSatuan: 0
                    );

                    // Reversikan akumulasi kirim_qty pada baris detail SO
                    $soDtl = DatSoDtl::find($dtl->sodtl_id);
                    if ($soDtl) {
                        $newKirim = max(0, (float) $soDtl->kirim_qty - $qtyToRestore);
                        $soDtl->update(['kirim_qty' => $newKirim]);
                    }
                }
            }

            // 2. Perbarui status Surat Jalan menjadi BATAL
            $headerNote = $header->catatan_txt
                ? $header->catatan_txt . "\n[DIBATALKAN]: " . $reason
                : "[DIBATALKAN]: " . $reason;

            $header->update([
                'status_cd'   => 'BATAL',
                'catatan_txt' => $headerNote,
                'updated_by'  => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                'version_no'  => $header->version_no + 1,
            ]);

            // 3. Evaluasi kembali status Dokumen SO
            if ($order) {
                $order->load('details');
                $totalKirimSisa = 0;
                foreach ($order->details as $d) {
                    $totalKirimSisa += (float) $d->kirim_qty;
                }

                $newSoStatus = 'APPROVED';
                if ($totalKirimSisa > 0) {
                    $newSoStatus = 'PARTIAL';
                }

                $order->update([
                    'status_cd'          => $newSoStatus,
                    'total_terkirim_qty' => $totalKirimSisa,
                    'updated_by'         => $userName ?? auth()->user()?->name ?? 'System',
                    'version_no'         => $order->version_no + 1,
                ]);
            }

            return $header;
        });
    }

    /**
     * Dapatkan dokumen Pengeluaran Barang berdasarkan ID.
     */
    public function getById(int $pengeluaranId): DatPengeluaranHdr
    {
        return DatPengeluaranHdr::with([
            'order.details.barang.satuanDasar',
            'customer',
            'gudang',
            'details.barang.satuanDasar',
            'details.orderDetail',
            'faktur'
        ])->where('deleted_st', false)->findOrFail($pengeluaranId);
    }

    /**
     * Ambil daftar batch FG yang masih memiliki sisa stok untuk kebutuhan Koreksi Batch Surat Jalan.
     *
     * @param array<int> $barangIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getAvailableFgBatchesMap(array $barangIds): array
    {
        if (empty($barangIds)) {
            return [];
        }

        $fgGudangIds = $this->getActiveWarehouseIds();

        $rows = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
            ->whereIn('barang_id', $barangIds)
            ->where('sisa_qty', '>', 0)
            ->orderByRaw('expired_tgl ASC NULLS LAST')
            ->orderBy('stok_id', 'asc')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $bId = (int) $row->barang_id;
            $map[$bId][] = [
                'batch_no'    => $row->batch_no,
                'sisa_qty'    => (float) $row->sisa_qty,
                'expired_fmt' => $row->expired_tgl ? \Carbon\Carbon::parse($row->expired_tgl)->format('d/m/Y') : '-',
                'gudang_id'   => (int) $row->gudang_id,
            ];
        }

        return $map;
    }

    /**
     * Koreksi / Tukar Batch Aktual pada Surat Jalan aktif (tanpa void SJ & tanpa mengubah Faktur/Piutang).
     * Digunakan bila di lapangan terdapat batch tersisip/tertukar pada pengiriman.
     */
    public function correctBatchAllocation(
        int $pengeluaranId,
        int $pengeluaranDtlId,
        string $newBatchNo,
        float $qtySwap,
        string $reason,
        ?string $userName = null
    ): DatPengeluaranHdr {
        return DB::transaction(function () use ($pengeluaranId, $pengeluaranDtlId, $newBatchNo, $qtySwap, $reason, $userName) {
            $header = DatPengeluaranHdr::with(['details.barang'])->where('deleted_st', false)->lockForUpdate()->findOrFail($pengeluaranId);

            if ($header->status_cd === 'BATAL') {
                throw new Exception("Surat Jalan {$header->pengeluaran_no} sudah dibatalkan sehingga batch tidak dapat dikoreksi.");
            }

            $dtl = $header->details->firstWhere('pengeluaran_dtl_id', $pengeluaranDtlId);
            if (!$dtl) {
                throw new Exception("Baris rincian barang tidak ditemukan pada Surat Jalan {$header->pengeluaran_no}.");
            }

            $oldBatchNo = trim((string) ($dtl->batch_no ?? ''));
            $newBatchNo = trim($newBatchNo);
            $reason = trim($reason);

            if ($newBatchNo === '') {
                throw new Exception("Batch fisik aktual tujuan wajib dipilih.");
            }
            if ($newBatchNo === $oldBatchNo) {
                throw new Exception("Batch tujuan ({$newBatchNo}) sama dengan batch yang sudah tercatat.");
            }
            if ($qtySwap <= 0 || $qtySwap > (float) $dtl->kirim_qty) {
                throw new Exception("Kuantitas koreksi ({$qtySwap}) harus antara 1 hingga {$dtl->kirim_qty}.");
            }
            if ($reason === '') {
                throw new Exception("Alasan koreksi batch wajib diisi untuk jejak audit traceability.");
            }

            $fgGudangIds = $this->getActiveWarehouseIds();
            if (empty($fgGudangIds)) {
                $fgGudangIds = [$header->gudang_id ?: 1];
            }

            // 1. Pastikan batch tujuan memiliki stok FG yang cukup
            $targetNewBatch = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
                ->where('barang_id', $dtl->barang_id)
                ->where('batch_no', $newBatchNo)
                ->where('sisa_qty', '>=', $qtySwap)
                ->orderByDesc('sisa_qty')
                ->first();

            if (!$targetNewBatch) {
                throw new Exception("Stok pada Batch {$newBatchNo} tidak mencukupi untuk koreksi sebanyak {$qtySwap} karton.");
            }

            $barangNm = $dtl->barang?->barang_nm ?? "Barang #{$dtl->barang_id}";
            $actor = $userName ?? auth()->user()?->name ?? 'System';

            // 2. Potong stok pada batch fisik aktual yang benar-benar terbawa
            $this->stokService->deductStock(
                gudangId: (int) $targetNewBatch->gudang_id,
                barangId: (int) $dtl->barang_id,
                batchNo: $newBatchNo,
                qty: $qtySwap,
                dokumenNo: $header->pengeluaran_no,
                keterangan: "[KOREKSI BATCH SJ {$header->pengeluaran_no}] Tukar ke batch fisik aktual {$newBatchNo} (dari {$oldBatchNo}): {$reason}",
                gradeCd: $targetNewBatch->grade_cd
            );

            // 3. Kembalikan stok ke batch lama yang ternyata tidak ikut terbawa
            $existingOldBatch = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
                ->where('barang_id', $dtl->barang_id)
                ->where('batch_no', $oldBatchNo)
                ->first();

            $restoreGudangId = $existingOldBatch ? (int) $existingOldBatch->gudang_id : (int) ($header->gudang_id ?: $targetNewBatch->gudang_id);
            $this->stokService->addStock(
                gudangId: $restoreGudangId,
                barangId: (int) $dtl->barang_id,
                batchNo: $oldBatchNo ?: 'NON-BATCH',
                qty: $qtySwap,
                expiredTgl: $existingOldBatch?->expired_tgl?->toDateString(),
                dokumenNo: $header->pengeluaran_no,
                keterangan: "[KOREKSI BATCH SJ {$header->pengeluaran_no}] Kembalikan saldo ke batch {$oldBatchNo} (tertukar dengan {$newBatchNo}): {$reason}",
                hargaSatuan: 0
            );

            // 4. Perbarui rincian Surat Jalan (full swap vs partial swap/split row)
            $isFullSwap = abs($qtySwap - (float) $dtl->kirim_qty) < 0.0001;
            if ($isFullSwap) {
                $newNote = trim(($dtl->catatan_txt ? $dtl->catatan_txt . ' | ' : '') . "[Koreksi Batch: {$oldBatchNo} -> {$newBatchNo} | {$reason}]");
                $dtl->update([
                    'batch_no'    => $newBatchNo,
                    'catatan_txt' => mb_substr($newNote, 0, 255),
                ]);
            } else {
                $remainingOldQty = round((float) $dtl->kirim_qty - $qtySwap, 4);
                $dtl->update(['kirim_qty' => $remainingOldQty]);

                DatPengeluaranDtl::create([
                    'pengeluaran_id' => $header->pengeluaran_id,
                    'sodtl_id'       => $dtl->sodtl_id,
                    'barang_id'      => $dtl->barang_id,
                    'batch_no'       => $newBatchNo,
                    'kirim_qty'      => $qtySwap,
                    'catatan_txt'    => mb_substr("[Koreksi Batch dari {$oldBatchNo}: {$reason}]", 0, 255),
                ]);
            }

            // 5. Catat log audit pada header Surat Jalan (Faktur & Piutang tetap utuh)
            $auditLine = "[KOREKSI BATCH " . now()->format('d/m/Y H:i') . " oleh {$actor}]: {$barangNm} ({$qtySwap} ctn) {$oldBatchNo} -> {$newBatchNo} | Alasan: {$reason}";
            $header->update([
                'catatan_txt' => trim(($header->catatan_txt ? $header->catatan_txt . "\n" : '') . $auditLine),
                'updated_by'  => $actor,
                'version_no'  => ($header->version_no ?? 1) + 1,
            ]);

            Log::info("Koreksi Batch SJ {$header->pengeluaran_no}: {$barangNm} ({$qtySwap}) {$oldBatchNo} -> {$newBatchNo} oleh {$actor}");

            return $header->fresh(['details.barang']);
        });
    }

    /**
     * Ambil seluruh ID gudang yang aktif di Master Gudang (tidak pernah menyertakan gudang yang sudah dihapus/nonaktif).
     */
    private function getActiveWarehouseIds(): array
    {
        $ids = MstGudang::where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('gudang_id', 'asc')
            ->pluck('gudang_id')
            ->map(fn($id) => (int) $id)
            ->toArray();

        return !empty($ids) ? $ids : [1];
    }
}

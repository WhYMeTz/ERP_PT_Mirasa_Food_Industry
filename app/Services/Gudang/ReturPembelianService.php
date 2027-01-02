<?php

namespace App\Services\Gudang;

use App\Models\Gudang\DatPoDtl;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatReturAuditLog;
use App\Models\Gudang\DatReturDtl;
use App\Models\Gudang\DatReturHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\Gudang\DatStokLedger;
use App\Models\Gudang\DatTerimaDtl;
use App\Models\Gudang\DatTerimaHdr;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\Keuangan\DatKasMutasi;
use App\Models\Keuangan\MstKasBank;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstPajak;
use App\Models\MasterData\MstSupplier;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;
use App\Services\Akuntansi\PeriodeAkuntansiService;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReturPembelianService
{
    public function __construct(
        protected StokService $stokService,
        protected CodeGeneratorService $codeGenerator,
        protected JurnalService $jurnalService,
        protected PengaturanJurnalService $pengaturanJurnalService,
        protected PeriodeAkuntansiService $periodeAkuntansiService
    ) {}

    /**
     * Validasi kronologi tanggal terima dan jatuh tempo retur (dat_terima_hdr.tgl_batas_retur).
     */
    private function validateItemReturnPolicy(
        MstBarang $barang,
        string $batchNo,
        string $returTgl,
        array $returnDates
    ): void {
        $returDate = Carbon::parse($returTgl)->startOfDay();

        if (!empty($returnDates['terima_tgl'])) {
            $terimaDate = Carbon::parse($returnDates['terima_tgl'])->startOfDay();
            if ($returDate->lt($terimaDate)) {
                throw new Exception("Tanggal retur ({$returDate->format('d/m/Y')}) untuk barang {$barang->barang_nm} (Batch {$batchNo}) tidak boleh lebih awal dari tanggal terima ({$terimaDate->format('d/m/Y')}).");
            }
        }

        if (!empty($returnDates['tgl_batas_retur'])) {
            $batasDate = Carbon::parse($returnDates['tgl_batas_retur'])->startOfDay();
            if ($returDate->gt($batasDate)) {
                throw new Exception("Barang {$barang->barang_nm} (Batch {$batchNo}) sudah melewati jatuh tempo retur s/d {$batasDate->format('d/m/Y')}.");
            }
        }
    }

    /**
     * Ambil tanggal terima & tanggal batas retur (YYYY-MM-DD) dari GRN header atau GRN terbaru milik batch terkait.
     *
     * @return array{terima_tgl: ?string, tgl_batas_retur: ?string}
     */
    private function resolveItemReturnDates(?DatTerimaHdr $terimaHdr, int $gudangId, int $barangId, ?string $batchNo): array
    {
        $formatIso = static function ($val): ?string {
            if (empty($val)) {
                return null;
            }
            return $val instanceof \Carbon\CarbonInterface
                ? $val->format('Y-m-d')
                : Carbon::parse((string) $val)->format('Y-m-d');
        };

        if ($terimaHdr) {
            return [
                'terima_tgl'      => $formatIso($terimaHdr->terima_tgl),
                'tgl_batas_retur' => $formatIso($terimaHdr->tgl_batas_retur),
            ];
        }

        $latestGrnRow = DatTerimaDtl::query()
            ->join('dat_terima_hdr', 'dat_terima_dtl.terima_id', '=', 'dat_terima_hdr.terima_id')
            ->where('dat_terima_dtl.deleted_st', false)
            ->where('dat_terima_hdr.deleted_st', false)
            ->where('dat_terima_hdr.status_cd', '!=', 'CANCELLED')
            ->where('dat_terima_hdr.gudang_id', $gudangId)
            ->where('dat_terima_dtl.barang_id', $barangId)
            ->when(!empty($batchNo), fn ($q) => $q->where('dat_terima_dtl.batch_no', $batchNo))
            ->orderByDesc('dat_terima_hdr.terima_tgl')
            ->orderByDesc('dat_terima_dtl.terimadtl_id')
            ->select([
                'dat_terima_hdr.terima_tgl',
                'dat_terima_hdr.tgl_batas_retur',
            ])
            ->first();

        return [
            'terima_tgl'      => $latestGrnRow ? $formatIso($latestGrnRow->terima_tgl) : null,
            'tgl_batas_retur' => $latestGrnRow ? $formatIso($latestGrnRow->tgl_batas_retur) : null,
        ];
    }

    private function applyStatusAndClaimFilters($query, ?string $status, ?string $claimStatus): void
    {
        if (!empty($status) && in_array($status, ['COMPLETED', 'CANCELLED'], true)) {
            $query->where('status_cd', $status);
        }

        if (!empty($claimStatus)) {
            $normalizedClaim = strtoupper(trim($claimStatus));
            if (in_array($normalizedClaim, ['OPEN', 'PENDING'], true)) {
                $query->where('status_cd', '!=', 'CANCELLED')
                    ->where(function ($cq) {
                        $cq->where(function ($q) {
                            $q->where('tindakan_cd', 'CREDIT_NOTE')->whereNull('hutang_id');
                        })->orWhere(function ($q) {
                            $q->where('tindakan_cd', 'REFUND_TUNAI')
                              ->whereRaw("UPPER(COALESCE(refund_status, 'PENDING')) != 'SETTLED'");
                        });
                    });
            } elseif (in_array($normalizedClaim, ['CLAIMED', 'SETTLED'], true)) {
                $query->where('status_cd', '!=', 'CANCELLED')
                    ->where(function ($cq) {
                        $cq->where(function ($q) {
                            $q->where('tindakan_cd', 'CREDIT_NOTE')->whereNotNull('hutang_id');
                        })->orWhere(function ($q) {
                            $q->where('tindakan_cd', 'REFUND_TUNAI')
                              ->whereRaw("UPPER(COALESCE(refund_status, '')) = 'SETTLED'");
                        })->orWhere('tindakan_cd', 'REPLACE');
                    });
            }
        }
    }

    private function applyKategoriFilter($barangQuery, string $kategori): void
    {
        if ($kategori === 'BAHAN_BAKU') {
            $barangQuery->where(function ($sq) {
                $sq->whereHas('jenisBarang', fn($jq) => $jq->whereIn('jenis_barang_cd', ['BB', 'RAW']))
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%SINGKONG%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%UBI%'");
            });
        } elseif ($kategori === 'KEMASAN') {
            $barangQuery->where(function ($sq) {
                $sq->whereHas('jenisBarang', fn($jq) => $jq->where('jenis_barang_cd', 'PACK'))
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%KARTON%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%PLASTIK%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%LAKBAN%'");
            });
        } elseif ($kategori === 'BAHAN_PENOLONG') {
            $barangQuery->where(function ($sq) {
                $sq->whereRaw("UPPER(barang_nm) LIKE '%BUMBU%'")
                   ->orWhereRaw("UPPER(barang_nm) LIKE '%MINYAK%'")
                   ->orWhere(function ($sub) {
                       $sub->whereHas('jenisBarang', fn($jq) => $jq->whereIn('jenis_barang_cd', ['BP', 'SUPP']));
                   });
            });
        }
    }

    private function buildHeaderQuery(
        ?string $search = null,
        ?int $supplierId = null,
        int|array|null $gudangId = null,
        ?string $tindakan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $barangId = null,
        ?string $kategori = null,
        ?string $status = null,
        ?string $claimStatus = null
    ) {
        $query = DatReturHdr::with(['supplier', 'gudang', 'po', 'hutang', 'details.barang.satuanDasar', 'details.barang.jenisBarang'])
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

        $this->applyStatusAndClaimFilters($query, $status, $claimStatus);

        if (!empty($barangId)) {
            $query->whereHas('details', fn($dq) => $dq->where('barang_id', $barangId));
        }

        if (!empty($kategori)) {
            $query->whereHas('details.barang', fn($bq) => $this->applyKategoriFilter($bq, $kategori));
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
            ->orderBy('retur_id', 'desc');
    }

    private function buildItemQuery(
        ?string $search = null,
        ?int $supplierId = null,
        int|array|null $gudangId = null,
        ?string $tindakan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $barangId = null,
        ?string $kategori = null,
        ?string $status = null,
        ?string $claimStatus = null
    ) {
        $query = DatReturDtl::with([
            'header.supplier',
            'header.gudang',
            'header.po',
            'header.hutang',
            'barang.satuanDasar',
            'barang.jenisBarang'
        ])->whereHas('header', function ($hq) use ($gudangId, $supplierId, $tindakan, $startDate, $endDate, $status, $claimStatus) {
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
            $this->applyStatusAndClaimFilters($hq, $status, $claimStatus);
        });

        if (!empty($barangId)) {
            $query->where('barang_id', $barangId);
        }

        if (!empty($kategori)) {
            $query->whereHas('barang', fn($bq) => $this->applyKategoriFilter($bq, $kategori));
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

        return $query->orderBy('returdtl_id', 'desc');
    }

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
        ?string $kategori = null,
        ?string $status = null,
        ?string $claimStatus = null
    ): LengthAwarePaginator {
        return $this->buildHeaderQuery(
            $search,
            $supplierId,
            $gudangId,
            $tindakan,
            $startDate,
            $endDate,
            $barangId,
            $kategori,
            $status,
            $claimStatus
        )->paginate($perPage);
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
        ?string $kategori = null,
        ?string $status = null,
        ?string $claimStatus = null
    ): LengthAwarePaginator {
        return $this->buildItemQuery(
            $search,
            $supplierId,
            $gudangId,
            $tindakan,
            $startDate,
            $endDate,
            $barangId,
            $kategori,
            $status,
            $claimStatus
        )->paginate($perPage);
    }

    /**
     * Mengambil seluruh rincian item retur sesuai filter aktif untuk export CSV/Excel.
     */
    public function getExportItems(
        ?string $search = null,
        ?int $supplierId = null,
        int|array|null $gudangId = null,
        ?string $tindakan = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $barangId = null,
        ?string $kategori = null,
        ?string $status = null,
        ?string $claimStatus = null
    ): Collection {
        return $this->buildItemQuery(
            $search,
            $supplierId,
            $gudangId,
            $tindakan,
            $startDate,
            $endDate,
            $barangId,
            $kategori,
            $status,
            $claimStatus
        )->get();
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
                $hq->where('deleted_st', false)
                    ->where('status_cd', '!=', 'CANCELLED');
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
        $retur = DatReturHdr::with([
            'supplier',
            'gudang',
            'po.details.barang',
            'penerimaan.qcInbound',
            'details.barang.satuanDasar',
            'details.poDetail'
        ])->where('retur_id', $id)->firstOrFail();

        if (Schema::hasTable('dat_retur_audit_log')) {
            $retur->load('auditLogs');
        }

        return $retur;
    }

    /**
     * Catat log audit terstruktur pada dat_retur_audit_log.
     */
    public function recordAuditLog(
        int $returId,
        string $aksi,
        ?User $user = null,
        ?array $changes = null,
        ?string $catatan = null
    ): void {
        if (!Schema::hasTable('dat_retur_audit_log')) {
            return;
        }

        $actor = $user ?? auth()->user();

        DatReturAuditLog::create([
            'retur_id'     => $returId,
            'aksi'         => $aksi,
            'user_id'      => $actor?->id,
            'user_name'    => $actor?->name ?? 'SYSTEM',
            'changes_json' => $changes,
            'catatan'      => $catatan,
            'created_at'   => now(),
        ]);
    }

    /**
     * Simpan file lampiran retur ke disk public (retur-lampiran) dan hapus file lama jika diganti.
     */
    protected function storeLampiranFile(?UploadedFile $file, ?string $oldPath = null): ?string
    {
        if (!$file) {
            return $oldPath;
        }

        $newPath = $file->store('retur-lampiran', 'public');
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return $newPath;
    }

    /**
     * Unggah / perbarui lampiran dokumen retur pada halaman detail.
     */
    public function updateLampiran(int $returId, UploadedFile $file, ?User $user = null): DatReturHdr
    {
        return DB::transaction(function () use ($returId, $file, $user) {
            if (!Schema::hasColumn('dat_retur_hdr', 'lampiran_path')) {
                throw new Exception('Kolom lampiran_path belum tersedia. Jalankan migrasi database terlebih dahulu.');
            }

            $retur = DatReturHdr::where('retur_id', $returId)
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->firstOrFail();

            $oldPath = $retur->lampiran_path;
            $newPath = $this->storeLampiranFile($file, $oldPath);

            $retur->lampiran_path = $newPath;
            $retur->updated_by = $user?->name ?? auth()->user()?->name ?? 'SYSTEM';
            $retur->save();

            $this->recordAuditLog(
                $retur->retur_id,
                'LAMPIRAN_UPDATED',
                $user,
                [
                    'lampiran_path' => [
                        'before' => $oldPath ? basename($oldPath) : null,
                        'after'  => $newPath ? basename($newPath) : null,
                    ],
                ],
                $oldPath
                    ? 'Lampiran dokumen retur diperbarui.'
                    : 'Lampiran dokumen retur diunggah.'
            );

            return $this->getById($retur->retur_id);
        });
    }

    /**
     * Hapus lampiran dokumen retur pada halaman detail.
     */
    public function deleteLampiran(int $returId, ?User $user = null): DatReturHdr
    {
        return DB::transaction(function () use ($returId, $user) {
            if (!Schema::hasColumn('dat_retur_hdr', 'lampiran_path')) {
                throw new Exception('Kolom lampiran_path belum tersedia.');
            }

            $retur = DatReturHdr::where('retur_id', $returId)
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->firstOrFail();

            $oldPath = $retur->lampiran_path;
            if (!$oldPath) {
                throw new Exception('Dokumen retur ini tidak memiliki lampiran untuk dihapus.');
            }

            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $retur->lampiran_path = null;
            $retur->updated_by = $user?->name ?? auth()->user()?->name ?? 'SYSTEM';
            $retur->save();

            $this->recordAuditLog(
                $retur->retur_id,
                'LAMPIRAN_UPDATED',
                $user,
                [
                    'lampiran_path' => [
                        'before' => basename($oldPath),
                        'after'  => null,
                    ],
                ],
                'Lampiran dokumen retur dihapus.'
            );

            return $this->getById($retur->retur_id);
        });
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
            $returTgl = !empty($data['retur_tgl']) ? (string) $data['retur_tgl'] : date('Y-m-d');
            $this->periodeAkuntansiService->assertPeriodOpen($returTgl, 'penyimpanan retur pembelian');
            $candidateNo = !empty($data['retur_no']) ? trim((string) $data['retur_no']) : null;
            $isValidCandidateFormat = $candidateNo
                && preg_match('/^\d{3,}\/RET\/[A-Z0-9\-]+\/\d{2}\/\d{2}$/i', $candidateNo)
                && $this->codeGenerator->matchesDocumentEntity($candidateNo, 'RET', $gudangId);

            if ($isValidCandidateFormat && !DatReturHdr::where('retur_no', $candidateNo)->lockForUpdate()->exists()) {
                $returNo = $candidateNo;
            } else {
                $returNo = $this->codeGenerator->generateReturNo($returTgl, null, $gudangId);
                while (DatReturHdr::where('retur_no', $returNo)->lockForUpdate()->exists()) {
                    $returNo = $this->codeGenerator->generateReturNo($returTgl, null, $gudangId);
                }
            }

            $poHdr = null;
            if ($poId) {
                $poHdr = DatPoHdr::with('details.pajak')
                    ->where('deleted_st', false)
                    ->findOrFail($poId);
                if ($supplierId !== (int) $poHdr->supplier_id) {
                    throw new Exception("Supplier pada retur tidak sesuai dengan supplier pada PO {$poHdr->po_no}.");
                }
                if ($gudangId !== (int) $poHdr->gudang_id) {
                    throw new Exception("Gudang pada retur tidak sesuai dengan gudang pada PO {$poHdr->po_no}.");
                }
            }

            $terimaHdr = null;
            if ($terimaId) {
                $terimaHdr = DatTerimaHdr::with(['details.poDetail.pajak', 'po.details.pajak'])
                    ->where('deleted_st', false)
                    ->where('status_cd', '!=', 'CANCELLED')
                    ->findOrFail($terimaId);
                if ($poId && (int) $terimaHdr->po_id !== $poId) {
                    throw new Exception("Dokumen GRN {$terimaHdr->terima_no} tidak terkait dengan PO yang dipilih.");
                }
                if ($supplierId !== (int) $terimaHdr->supplier_id) {
                    throw new Exception("Supplier pada retur tidak sesuai dengan supplier pada GRN {$terimaHdr->terima_no}.");
                }
                if ($gudangId !== (int) $terimaHdr->gudang_id) {
                    throw new Exception("Gudang pada retur tidak sesuai dengan gudang pada GRN {$terimaHdr->terima_no}.");
                }
                if (!empty($terimaHdr->terima_tgl)) {
                    $grnTerimaDate = $terimaHdr->terima_tgl instanceof \Carbon\CarbonInterface
                        ? $terimaHdr->terima_tgl->copy()->startOfDay()
                        : Carbon::parse((string) $terimaHdr->terima_tgl)->startOfDay();
                    $returDateObj = Carbon::parse($returTgl)->startOfDay();
                    if ($returDateObj->lt($grnTerimaDate)) {
                        throw new Exception("Tanggal retur ({$returDateObj->format('d/m/Y')}) tidak boleh lebih awal dari tanggal penerimaan GRN {$terimaHdr->terima_no} ({$grnTerimaDate->format('d/m/Y')}).");
                    }
                }
            }

            $suratJalanNo = $data['suratjalan_supplier_no'] ?? null;
            if ($terimaHdr && !empty($terimaHdr->suratjalan_no)) {
                $suratJalanNo = $terimaHdr->suratjalan_no;
            }

            // Cek status faktur hutang sebelum mengizinkan CREDIT_NOTE
            if ($tindakanCd === 'CREDIT_NOTE' && ($terimaId || $poHdr)) {
                $billing = $this->resolveBillingStatus($terimaId, $poHdr?->po_no);
                if (!$billing['credit_note_allowed']) {
                    $hutangNo = $billing['hutang_no'] ?? '-';
                    $statusLabel = $billing['billing_badge'] ?? ($billing['status'] ?? 'POSTED/LUNAS');
                    throw new Exception("Dokumen penerimaan/PO ini sudah memiliki faktur hutang berstatus {$statusLabel} ({$hutangNo}). Metode CREDIT_NOTE tidak dapat digunakan; silakan gunakan REPLACE (tukar barang) atau REFUND_TUNAI.");
                }
            }

            $poDefaultPpnPersen = 0.0;
            $poDefaultPphPersen = 0.0;
            $poDefaultPphJenis = null;
            if ($poHdr) {
                $firstTaxDtl = $poHdr->details->first(fn ($d) => !empty($d->pajak_id) || (float) ($d->ppn_persen ?? 0) > 0);
                if ($firstTaxDtl) {
                    $poTax = $this->resolveSourceTaxInfo(
                        $firstTaxDtl->pajak_id ? (int) $firstTaxDtl->pajak_id : null,
                        (float) ($firstTaxDtl->ppn_persen ?? 0)
                    );
                    $poDefaultPpnPersen = $poTax['ppn_persen'];
                    $poDefaultPphPersen = $poTax['pph_persen'];
                    $poDefaultPphJenis = $poTax['pph_jenis'];
                } elseif ((float) ($poHdr->dpp_nominal ?? 0) > 0 && (float) ($poHdr->ppn_nominal ?? 0) > 0) {
                    $hdrPct = round(((float) $poHdr->ppn_nominal / (float) $poHdr->dpp_nominal) * 100, 2);
                    $poTax = $this->resolveSourceTaxInfo(null, $hdrPct);
                    $poDefaultPpnPersen = $poTax['ppn_persen'];
                    $poDefaultPphPersen = $poTax['pph_persen'];
                    $poDefaultPphJenis = $poTax['pph_jenis'];
                }
            } elseif ($terimaHdr) {
                $firstGrnDtl = $terimaHdr->details->first(fn ($d) => !empty($d->poDetail?->pajak_id) || (float) ($d->ppn_persen ?? 0) > 0);
                $pajakIdSrc = $firstGrnDtl?->poDetail?->pajak_id ? (int) $firstGrnDtl->poDetail->pajak_id : null;
                $rawPctSrc = $firstGrnDtl ? (float) ($firstGrnDtl->ppn_persen ?? $terimaHdr->ppn_persen ?? 0) : (float) ($terimaHdr->ppn_persen ?? 0);
                $grnTax = $this->resolveSourceTaxInfo($pajakIdSrc, $rawPctSrc);
                $poDefaultPpnPersen = $grnTax['ppn_persen'];
                $poDefaultPphPersen = $grnTax['pph_persen'];
                $poDefaultPphJenis = $grnTax['pph_jenis'];
            }

            // Resolve input pajak header dari request (jika dikirim)
            $reqPphJenis = !empty($data['pph_jenis']) ? trim((string) $data['pph_jenis']) : null;
            $reqPphPersen = isset($data['pph_persen']) && $data['pph_persen'] !== null && $data['pph_persen'] !== ''
                ? max(0.0, min(100.0, (float) $data['pph_persen']))
                : null;
            $reqPpnPersen = isset($data['ppn_persen']) && $data['ppn_persen'] !== null && $data['ppn_persen'] !== ''
                ? max(0.0, min(100.0, (float) $data['ppn_persen']))
                : null;

            // Jika sumber PO/GRN teridentifikasi PPh, pastikan tidak tertukar ke PPN
            if ($poDefaultPphPersen > 0 && ($reqPphPersen === null || $reqPphPersen <= 0) && $reqPpnPersen !== null && abs($reqPpnPersen - $poDefaultPphPersen) < 0.01) {
                $reqPphPersen = $poDefaultPphPersen;
                $reqPphJenis = $reqPphJenis ?? $poDefaultPphJenis;
                $reqPpnPersen = 0.0;
            }

            $resolvedHeaderPphJenis = $reqPphJenis ?? $poDefaultPphJenis;

            // Hitung total nominal & simpan rincian yang valid
            $totalDpp = 0.0;
            $totalPpn = 0.0;
            $totalPph = 0.0;
            $totalNominal = 0.0;
            $validatedItems = [];
            $qtyPerPodtl = [];
            $prevNonReplacePerPodtl = [];
            $qtyPerGrnBarang = [];

            foreach ($items as $item) {
                $barangId = (int) $item['barang_id'];
                $podtlId = !empty($item['podtl_id']) ? (int) $item['podtl_id'] : null;
                $batchNo = trim((string) ($item['batch_no'] ?? ''));
                $gradeCdInput = !empty($item['grade_cd']) ? strtoupper(trim((string) $item['grade_cd'])) : null;
                $returQty = (float) ($item['retur_qty'] ?? 0);
                $hargaSatuan = (float) ($item['harga_satuan'] ?? 0);
                $alasanItem = trim((string) ($item['alasan_reject'] ?? ''));
                $alasanHeader = Str::limit(trim((string) ($data['alasan_txt'] ?? '')), 255, '');
                $alasanReject = $alasanItem !== '' ? $alasanItem : ($alasanHeader !== '' ? $alasanHeader : 'Retur Pembelian');

                if ($returQty <= 0) {
                    continue;
                }

                if (empty($batchNo)) {
                    throw new Exception("Nomor batch wajib ditentukan untuk setiap item barang yang diretur.");
                }

                $barang = MstBarang::find($barangId);
                if (!$barang) {
                    throw new Exception("Barang ID #{$barangId} tidak ditemukan.");
                }
                $returnDates = $this->resolveItemReturnDates($terimaHdr, $gudangId, $barangId, $batchNo);
                $this->validateItemReturnPolicy($barang, $batchNo, $returTgl, $returnDates);

                if ($poId && !$podtlId) {
                    throw new Exception("Setiap item retur pada mode PO wajib memiliki referensi Detail PO (podtl_id) yang valid.");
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

                    if (in_array($tindakanCd, ['CREDIT_NOTE', 'REFUND_TUNAI'], true)) {
                        if (!isset($prevNonReplacePerPodtl[$podtlId])) {
                            $prevNonReplacePerPodtl[$podtlId] = (float) DatReturDtl::where('podtl_id', $podtlId)
                                ->where('deleted_st', false)
                                ->whereHas('header', function ($hq) {
                                    $hq->where('deleted_st', false)
                                       ->where('status_cd', '!=', 'CANCELLED')
                                       ->whereIn('tindakan_cd', ['CREDIT_NOTE', 'REFUND_TUNAI']);
                                })
                                ->sum('retur_qty');
                        }
                        $totalNonReplaceRetur = $qtyPerPodtl[$podtlId] + $prevNonReplacePerPodtl[$podtlId];
                        if ($totalNonReplaceRetur > (float) $poDtl->terima_qty + 0.0001) {
                            $sisaKuotaPo = max(0.0, (float) $poDtl->terima_qty - $prevNonReplacePerPodtl[$podtlId]);
                            throw new Exception("Qty retur ({$qtyPerPodtl[$podtlId]}) ditambah akumulasi retur Credit Note/Refund sebelumnya ({$prevNonReplacePerPodtl[$podtlId]}) melebihi qty diterima pada PO ({$poDtl->terima_qty}). Sisa kuota retur PO: {$sisaKuotaPo}.");
                        }
                    }
                }

                // Validasi qty terhadap GRN (jika terima_id diberikan)
                $terimaDtl = null;
                if ($terimaId) {
                    $terimaDtlQuery = DatTerimaDtl::with('poDetail.pajak')
                        ->where('terima_id', $terimaId)
                        ->where('barang_id', $barangId)
                        ->where('batch_no', $batchNo)
                        ->where('deleted_st', false);
                    if ($gradeCdInput !== null && Schema::hasColumn('dat_terima_dtl', 'grade_cd')) {
                        $terimaDtl = (clone $terimaDtlQuery)->where('grade_cd', $gradeCdInput)->first()
                            ?? $terimaDtlQuery->first();
                    } else {
                        $terimaDtl = $terimaDtlQuery->first();
                    }
                    if (!$terimaDtl) {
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

                // Kunci harga satuan dari sumber (Prioritas 1: GRN, Prioritas 2: PO, Prioritas 3: Non-PO bebas)
                $sourceHarga = null;
                if ($terimaDtl) {
                    $hargaGrn = (float) ($terimaDtl->harga_netto ?? 0) > 0
                        ? (float) $terimaDtl->harga_netto
                        : (float) ($terimaDtl->harga_nominal ?? 0);
                    if ($hargaGrn > 0) {
                        $sourceHarga = $hargaGrn;
                    }
                }
                if ($sourceHarga === null && $poDtl) {
                    $hargaPo = (float) ($poDtl->harga_netto ?? 0) > 0
                        ? (float) $poDtl->harga_netto
                        : (float) ($poDtl->harga_nominal ?? 0);
                    if ($hargaPo > 0) {
                        $sourceHarga = $hargaPo;
                    }
                }
                if ($sourceHarga !== null) {
                    $hargaSatuan = $sourceHarga;
                } else {
                    if ($hargaSatuan <= 0 && $stokBatch && (float) $stokBatch->harga_satuan > 0) {
                        $hargaSatuan = (float) $stokBatch->harga_satuan;
                    }
                    if ($hargaSatuan <= 0) {
                        $barang = MstBarang::find($barangId);
                        $hargaSatuan = (float) ($barang?->harga_beli_standar ?? 0);
                    }
                }

                // Hitung PPN (+) & PPh (-) item (kunci dari sumber jika PO/GRN)
                $dtlTax = null;
                if ($poDtl) {
                    $dtlTax = $this->resolveSourceTaxInfo(
                        $poDtl->pajak_id ? (int) $poDtl->pajak_id : null,
                        (float) ($poDtl->ppn_persen ?? 0)
                    );
                }
                $grnTax = null;
                if ($terimaDtl) {
                    $grnPajakId = $terimaDtl->poDetail?->pajak_id ? (int) $terimaDtl->poDetail->pajak_id : null;
                    $grnRawPct = (float) ($terimaDtl->ppn_persen ?? $terimaHdr?->ppn_persen ?? 0);
                    $grnTax = $this->resolveSourceTaxInfo($grnPajakId, $grnRawPct);
                }
                $sourceTax = $dtlTax ?? $grnTax;

                if ($sourceTax !== null) {
                    $itemPpnPersen = (float) $sourceTax['ppn_persen'];
                    $itemPphPersen = (float) $sourceTax['pph_persen'];
                    if (empty($resolvedHeaderPphJenis) && $itemPphPersen > 0) {
                        $resolvedHeaderPphJenis = $sourceTax['pph_jenis'];
                    }
                } else {
                    if (isset($item['ppn_persen']) && $item['ppn_persen'] !== null && $item['ppn_persen'] !== '') {
                        $itemPpnPersen = (float) $item['ppn_persen'];
                    } elseif ($reqPpnPersen !== null) {
                        $itemPpnPersen = $reqPpnPersen;
                    } else {
                        $itemPpnPersen = $poDefaultPpnPersen;
                    }

                    if (isset($item['pph_persen']) && $item['pph_persen'] !== null && $item['pph_persen'] !== '') {
                        $itemPphPersen = (float) $item['pph_persen'];
                    } elseif ($reqPphPersen !== null) {
                        $itemPphPersen = $reqPphPersen;
                    } else {
                        $itemPphPersen = $poDefaultPphPersen;
                    }
                    if (empty($resolvedHeaderPphJenis) && $itemPphPersen > 0 && !empty($item['pph_jenis'])) {
                        $resolvedHeaderPphJenis = trim((string) $item['pph_jenis']);
                    }
                }

                // Guard: bila detail PO bertipe PPh namun form lama mengirim ppn_persen sama dengan tarif PPh
                if ($dtlTax && $dtlTax['pph_persen'] > 0 && $itemPphPersen <= 0 && abs($itemPpnPersen - $dtlTax['pph_persen']) < 0.01) {
                    $itemPphPersen = $dtlTax['pph_persen'];
                    $itemPpnPersen = 0.0;
                }

                $itemPpnPersen = max(0.0, min(100.0, (float) $itemPpnPersen));
                $itemPphPersen = max(0.0, min(100.0, (float) $itemPphPersen));

                $dppItem = round($returQty * $hargaSatuan, 2);
                $ppnItem = $itemPpnPersen > 0 ? round($dppItem * ($itemPpnPersen / 100), 2) : 0.0;
                $pphItem = $itemPphPersen > 0 ? round($dppItem * ($itemPphPersen / 100), 2) : 0.0;
                $subtotal = max(0.0, round($dppItem + $ppnItem - $pphItem, 2));

                $totalDpp += $dppItem;
                $totalPpn += $ppnItem;
                $totalPph += $pphItem;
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
                    'pph_persen'       => $itemPphPersen,
                    'pph_nominal'      => $pphItem,
                    'subtotal_nominal' => $subtotal,
                    'alasan_reject'    => $alasanReject,
                    'catatan_txt'      => $item['catatan_txt'] ?? null,
                ];
            }

            if (empty($validatedItems)) {
                throw new Exception("Tidak ada item dengan kuantitas retur valid (> 0).");
            }

            $hasLockedSourceTax = ($poHdr !== null || $terimaHdr !== null);
            $headerPpnPersen = $totalDpp > 0 && $totalPpn > 0
                ? round(($totalPpn / $totalDpp) * 100, 2)
                : max(0.0, min(100.0, (float) ($hasLockedSourceTax ? $poDefaultPpnPersen : ($reqPpnPersen ?? $poDefaultPpnPersen))));

            $headerPphPersen = $totalDpp > 0 && $totalPph > 0
                ? round(($totalPph / $totalDpp) * 100, 2)
                : max(0.0, min(100.0, (float) ($hasLockedSourceTax ? $poDefaultPphPersen : ($reqPphPersen ?? $poDefaultPphPersen))));

            $headerTotalNominal = max(0.0, round($totalDpp + $totalPpn - $totalPph, 2));

            $lampiranPath = null;
            if (!empty($data['lampiran_file']) && $data['lampiran_file'] instanceof UploadedFile) {
                $lampiranPath = $this->storeLampiranFile($data['lampiran_file']);
            }

            // 1. Simpan Header Retur
            $hdrPayload = [
                'retur_no'               => $returNo,
                'retur_tgl'              => $data['retur_tgl'] ?? date('Y-m-d'),
                'supplier_id'            => $supplierId,
                'gudang_id'              => $gudangId,
                'po_id'                  => $poId,
                'terima_id'              => $terimaId,
                'tindakan_cd'            => $tindakanCd,
                'suratjalan_supplier_no' => $suratJalanNo,
                'dpp_nominal'            => round($totalDpp, 2),
                'ppn_persen'             => $headerPpnPersen,
                'ppn_nominal'            => round($totalPpn, 2),
                'total_nominal'          => $headerTotalNominal,
                'status_cd'              => 'COMPLETED',
                'alasan_txt'             => $data['alasan_txt'] ?? null,
            ];

            if ($tindakanCd === 'REFUND_TUNAI' && Schema::hasColumn('dat_retur_hdr', 'refund_status')) {
                $hdrPayload['refund_status'] = 'PENDING';
            }
            if ($tindakanCd === 'REPLACE' && Schema::hasColumn('dat_retur_hdr', 'replace_status')) {
                $hdrPayload['replace_status'] = 'OPEN';
            }
            if ($lampiranPath !== null && Schema::hasColumn('dat_retur_hdr', 'lampiran_path')) {
                $hdrPayload['lampiran_path'] = $lampiranPath;
            }
            if (Schema::hasColumn('dat_retur_hdr', 'pph_jenis')) {
                $hdrPayload['pph_jenis'] = $headerPphPersen > 0 ? $resolvedHeaderPphJenis : null;
            }
            if (Schema::hasColumn('dat_retur_hdr', 'pph_persen')) {
                $hdrPayload['pph_persen'] = $headerPphPersen;
            }
            if (Schema::hasColumn('dat_retur_hdr', 'pph_nominal')) {
                $hdrPayload['pph_nominal'] = round($totalPph, 2);
            }

            $header = DatReturHdr::create($hdrPayload);

            // 2. Loop detail & eksekusi pemotongan stok fisik
            $hasGradeColumn = Schema::hasColumn('dat_retur_dtl', 'grade_cd');
            $hasDtlPphPersen = Schema::hasColumn('dat_retur_dtl', 'pph_persen');
            $hasDtlPphNominal = Schema::hasColumn('dat_retur_dtl', 'pph_nominal');
            $hasReplaceQtyCol = Schema::hasColumn('dat_retur_dtl', 'replace_qty_received');
            foreach ($validatedItems as $valItem) {
                $gradeCd = $valItem['grade_cd'] ?? null;
                $dtlPayload = $valItem;
                if (!$hasGradeColumn) {
                    unset($dtlPayload['grade_cd']);
                }
                if (!$hasDtlPphPersen) {
                    unset($dtlPayload['pph_persen']);
                }
                if (!$hasDtlPphNominal) {
                    unset($dtlPayload['pph_nominal']);
                }
                if ($hasReplaceQtyCol) {
                    $dtlPayload['replace_qty_received'] = 0;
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
                    $gradeCd,
                    false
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

            $this->recordAuditLog(
                $header->retur_id,
                'CREATED',
                auth()->user(),
                [
                    'tindakan_cd'   => $tindakanCd,
                    'total_nominal' => $headerTotalNominal,
                    'item_count'    => count($validatedItems),
                    'lampiran_path' => $lampiranPath ? basename($lampiranPath) : null,
                ],
                "Dokumen retur {$header->retur_no} dibuat dengan tindakan {$tindakanCd}."
            );

            return $header->fresh(['details.barang', 'supplier', 'gudang', 'po']);
        });
    }

    /**
     * Mengecek apakah dokumen retur pembelian memenuhi syarat untuk diedit.
     *
     * @return array{editable: bool, reason: ?string}
     */
    public function isEditable(DatReturHdr $retur): array
    {
        if ($retur->status_cd !== 'COMPLETED') {
            return [
                'editable' => false,
                'reason'   => "Dokumen retur {$retur->retur_no} berstatus {$retur->status_cd} dan tidak dapat diedit.",
            ];
        }

        if ($retur->hutang_id !== null) {
            return [
                'editable' => false,
                'reason'   => "Dokumen retur {$retur->retur_no} sudah ditautkan ke Faktur Hutang dan tidak dapat diedit.",
            ];
        }

        if ($retur->tindakan_cd === 'REFUND_TUNAI' && strtoupper((string) ($retur->refund_status ?? '')) === 'SETTLED') {
            return [
                'editable' => false,
                'reason'   => "Dokumen retur {$retur->retur_no} sudah menerima pelunasan refund tunai (SETTLED) dan tidak dapat diedit.",
            ];
        }

        if ($retur->tindakan_cd === 'REPLACE') {
            if (
                Schema::hasColumn('dat_retur_hdr', 'replace_status')
                && in_array(strtoupper((string) ($retur->replace_status ?? '')), ['PARTIAL', 'COMPLETED'], true)
            ) {
                return [
                    'editable' => false,
                    'reason'   => "Dokumen retur {$retur->retur_no} tidak dapat diedit karena barang pengganti sudah diterima.",
                ];
            }

            $retur->loadMissing('details');
            $hasReceivedReplace = $retur->details
                ->where('deleted_st', false)
                ->contains(fn ($d) => (float) ($d->replace_qty_received ?? 0) > 0.0001);

            if ($hasReceivedReplace) {
                return [
                    'editable' => false,
                    'reason'   => "Dokumen retur {$retur->retur_no} tidak dapat diedit karena barang pengganti sudah diterima.",
                ];
            }
        }

        return [
            'editable' => true,
            'reason'   => null,
        ];
    }

    /**
     * Mengecek apakah terdapat perubahan aktual pada header, tindakan, item, atau lampiran retur.
     */
    protected function hasReturChanges(DatReturHdr $retur, array $data, ?UploadedFile $lampiranFile = null): bool
    {
        if ($lampiranFile instanceof UploadedFile) {
            return true;
        }

        $oldTgl = $retur->retur_tgl instanceof \Carbon\CarbonInterface
            ? $retur->retur_tgl->format('Y-m-d')
            : date('Y-m-d', strtotime((string) $retur->retur_tgl));
        $newTgl = !empty($data['retur_tgl']) ? date('Y-m-d', strtotime((string) $data['retur_tgl'])) : $oldTgl;

        if ($oldTgl !== $newTgl) {
            return true;
        }
        if ((int) $retur->supplier_id !== (int) ($data['supplier_id'] ?? 0)) {
            return true;
        }
        if ((int) $retur->gudang_id !== (int) ($data['gudang_id'] ?? 0)) {
            return true;
        }

        $oldPoId = $retur->po_id ? (int) $retur->po_id : null;
        $newPoId = !empty($data['po_id']) ? (int) $data['po_id'] : null;
        if ($oldPoId !== $newPoId) {
            return true;
        }

        $oldTerimaId = $retur->terima_id ? (int) $retur->terima_id : null;
        $newTerimaId = !empty($data['terima_id']) ? (int) $data['terima_id'] : null;
        if ($oldTerimaId !== $newTerimaId) {
            return true;
        }

        $newTindakan = $data['tindakan_cd'] ?? $data['metode_penyelesaian'] ?? 'REPLACE';
        if ((string) $retur->tindakan_cd !== (string) $newTindakan) {
            return true;
        }

        if (trim((string) ($retur->suratjalan_supplier_no ?? '')) !== trim((string) ($data['suratjalan_supplier_no'] ?? ''))) {
            return true;
        }
        if (trim((string) ($retur->alasan_txt ?? '')) !== trim((string) ($data['alasan_txt'] ?? ''))) {
            return true;
        }

        $oldItems = $retur->details
            ->where('deleted_st', false)
            ->map(fn ($d) => [
                'barang_id'    => (int) $d->barang_id,
                'podtl_id'     => $d->podtl_id ? (int) $d->podtl_id : null,
                'batch_no'     => trim((string) $d->batch_no),
                'grade_cd'     => strtoupper(trim((string) ($d->grade_cd ?? ''))),
                'retur_qty'    => round((float) $d->retur_qty, 4),
                'harga_satuan' => round((float) $d->harga_satuan, 4),
            ])
            ->sortBy(fn ($i) => $i['barang_id'] . '|' . ($i['podtl_id'] ?? '') . '|' . $i['batch_no'] . '|' . $i['grade_cd'])
            ->values()
            ->all();

        $newItems = collect($data['items'] ?? [])
            ->filter(fn ($i) => (float) ($i['retur_qty'] ?? 0) > 0)
            ->map(fn ($i) => [
                'barang_id'    => (int) ($i['barang_id'] ?? 0),
                'podtl_id'     => !empty($i['podtl_id']) ? (int) $i['podtl_id'] : null,
                'batch_no'     => trim((string) ($i['batch_no'] ?? '')),
                'grade_cd'     => strtoupper(trim((string) ($i['grade_cd'] ?? ''))),
                'retur_qty'    => round((float) ($i['retur_qty'] ?? 0), 4),
                'harga_satuan' => round((float) ($i['harga_satuan'] ?? 0), 4),
            ])
            ->sortBy(fn ($i) => $i['barang_id'] . '|' . ($i['podtl_id'] ?? '') . '|' . $i['batch_no'] . '|' . $i['grade_cd'])
            ->values()
            ->all();

        if ($oldItems !== $newItems) {
            return true;
        }

        return false;
    }

    /**
     * Memperbarui dokumen retur pembelian (Full Edit: rollback mutasi lama lalu re-apply mutasi baru).
     */
    public function update(int $returId, array $data, ?UploadedFile $lampiranFile = null): DatReturHdr
    {
        return DB::transaction(function () use ($returId, $data, $lampiranFile) {
            $retur = DatReturHdr::with(['details', 'supplier'])
                ->where('retur_id', $returId)
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->firstOrFail();

            $editCheck = $this->isEditable($retur);
            if (!$editCheck['editable']) {
                throw new Exception($editCheck['reason'] ?? "Dokumen retur {$retur->retur_no} tidak dapat diedit.");
            }

            if (!$this->hasReturChanges($retur, $data, $lampiranFile)) {
                return $retur->fresh(['details.barang', 'supplier', 'gudang', 'po']);
            }

            $oldReturTgl = $retur->retur_tgl instanceof \Carbon\CarbonInterface
                ? $retur->retur_tgl->format('Y-m-d')
                : (string) $retur->retur_tgl;
            $newReturTgl = !empty($data['retur_tgl']) ? (string) $data['retur_tgl'] : $oldReturTgl;
            $this->periodeAkuntansiService->assertPeriodOpen($oldReturTgl, 'perubahan retur pembelian (periode tanggal lama)');
            if ($newReturTgl !== $oldReturTgl) {
                $this->periodeAkuntansiService->assertPeriodOpen($newReturTgl, 'perubahan retur pembelian (periode tanggal baru)');
            }

            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 item barang yang diretur.");
            }

            $oldDetails = $retur->details->where('deleted_st', false)->values();
            $beforeSnapshot = [
                'retur_tgl'              => $retur->retur_tgl instanceof \Carbon\CarbonInterface ? $retur->retur_tgl->format('Y-m-d') : (string) $retur->retur_tgl,
                'supplier_id'            => (int) $retur->supplier_id,
                'gudang_id'              => (int) $retur->gudang_id,
                'po_id'                  => $retur->po_id ? (int) $retur->po_id : null,
                'terima_id'              => $retur->terima_id ? (int) $retur->terima_id : null,
                'tindakan_cd'            => $retur->tindakan_cd,
                'suratjalan_supplier_no' => $retur->suratjalan_supplier_no,
                'alasan_txt'             => $retur->alasan_txt,
                'total_nominal'          => (float) $retur->total_nominal,
                'items'                  => $oldDetails->map(fn ($d) => [
                    'barang_id'    => (int) $d->barang_id,
                    'podtl_id'     => $d->podtl_id ? (int) $d->podtl_id : null,
                    'batch_no'     => $d->batch_no,
                    'grade_cd'     => $d->grade_cd,
                    'retur_qty'    => (float) $d->retur_qty,
                    'harga_satuan' => (float) $d->harga_satuan,
                ])->all(),
            ];

            // 1. Rollback mutasi stok & PO dari dokumen lama
            $ketRollback = "Rollback Edit Retur {$retur->retur_no}";
            foreach ($oldDetails as $oldDtl) {
                $ledgerOut = DatStokLedger::where('dokumen_no', $retur->retur_no)
                    ->where('gudang_id', $retur->gudang_id)
                    ->where('barang_id', $oldDtl->barang_id)
                    ->where('batch_no', $oldDtl->batch_no)
                    ->where('tipe_transaksi_cd', 'OUT')
                    ->when(!empty($oldDtl->grade_cd), fn ($q) => $q->where('grade_cd', $oldDtl->grade_cd))
                    ->orderByDesc('ledger_id')
                    ->first();

                $targetGrade = $oldDtl->grade_cd ?? $ledgerOut?->grade_cd;
                $stokBatchOld = DatStokBatch::where('gudang_id', $retur->gudang_id)
                    ->where('barang_id', $oldDtl->barang_id)
                    ->where('batch_no', $oldDtl->batch_no)
                    ->where('deleted_st', false)
                    ->when($targetGrade, fn ($q, $g) => $q->where('grade_cd', $g))
                    ->first();

                $gradeCdOld = $oldDtl->grade_cd ?? $ledgerOut?->grade_cd ?? $stokBatchOld?->grade_cd;
                $expiredTglOld = $stokBatchOld?->expired_tgl ? $stokBatchOld->expired_tgl->format('Y-m-d') : null;

                $this->stokService->addStock(
                    (int) $retur->gudang_id,
                    (int) $oldDtl->barang_id,
                    (string) $oldDtl->batch_no,
                    (float) $oldDtl->retur_qty,
                    $expiredTglOld,
                    $retur->retur_no . '-EDIT',
                    $ketRollback,
                    (float) $oldDtl->harga_satuan,
                    $gradeCdOld
                );

                if ($retur->tindakan_cd === 'REPLACE' && $retur->po_id && $oldDtl->podtl_id) {
                    $oldPoDtl = DatPoDtl::where('podtl_id', $oldDtl->podtl_id)->lockForUpdate()->first();
                    if ($oldPoDtl) {
                        if ((float) $oldPoDtl->terima_qty + (float) $oldDtl->retur_qty > (float) $oldPoDtl->pesan_qty + 0.0001) {
                            throw new Exception("Retur {$retur->retur_no} tidak dapat diedit karena barang pengganti sudah diterima pada GRN baru.");
                        }
                        $oldPoDtl->terima_qty = (float) $oldPoDtl->terima_qty + (float) $oldDtl->retur_qty;
                        $oldPoDtl->save();
                    }
                }
            }

            if ($retur->tindakan_cd === 'REPLACE' && $retur->po_id) {
                $oldPoHdr = DatPoHdr::with('details')->where('po_id', $retur->po_id)->lockForUpdate()->first();
                if ($oldPoHdr) {
                    $semuaTuntas = true;
                    $adaYangDiterima = false;
                    foreach ($oldPoHdr->details as $pdtl) {
                        if ((float) $pdtl->terima_qty < (float) $pdtl->pesan_qty) {
                            $semuaTuntas = false;
                        }
                        if ((float) $pdtl->terima_qty > 0) {
                            $adaYangDiterima = true;
                        }
                    }

                    if ($semuaTuntas && $adaYangDiterima) {
                        $oldPoHdr->status_cd = 'COMPLETED';
                    } elseif ($adaYangDiterima) {
                        $oldPoHdr->status_cd = 'PARTIAL';
                    } else {
                        $oldPoHdr->status_cd = 'APPROVED';
                    }
                    $oldPoHdr->save();
                }
            }

            DatReturDtl::where('retur_id', $retur->retur_id)->delete();

            // 2. Validasi & Re-apply dokumen baru
            $gudangId = (int) $data['gudang_id'];
            $supplierId = (int) $data['supplier_id'];
            $poId = !empty($data['po_id']) ? (int) $data['po_id'] : null;
            $terimaId = !empty($data['terima_id']) ? (int) $data['terima_id'] : null;
            $tindakanCd = $data['tindakan_cd'] ?? $data['metode_penyelesaian'] ?? 'REPLACE';

            $supplier = MstSupplier::findOrFail($supplierId);

            $poHdr = null;
            if ($poId) {
                $poHdr = DatPoHdr::with('details.pajak')
                    ->where('deleted_st', false)
                    ->findOrFail($poId);
                if ($supplierId !== (int) $poHdr->supplier_id) {
                    throw new Exception("Supplier pada retur tidak sesuai dengan supplier pada PO {$poHdr->po_no}.");
                }
                if ($gudangId !== (int) $poHdr->gudang_id) {
                    throw new Exception("Gudang pada retur tidak sesuai dengan gudang pada PO {$poHdr->po_no}.");
                }
            }

            $terimaHdr = null;
            if ($terimaId) {
                $terimaHdr = DatTerimaHdr::with(['details.poDetail.pajak', 'po.details.pajak'])
                    ->where('deleted_st', false)
                    ->where('status_cd', '!=', 'CANCELLED')
                    ->findOrFail($terimaId);
                if ($poId && (int) $terimaHdr->po_id !== $poId) {
                    throw new Exception("Dokumen GRN {$terimaHdr->terima_no} tidak terkait dengan PO yang dipilih.");
                }
                if ($supplierId !== (int) $terimaHdr->supplier_id) {
                    throw new Exception("Supplier pada retur tidak sesuai dengan supplier pada GRN {$terimaHdr->terima_no}.");
                }
                if ($gudangId !== (int) $terimaHdr->gudang_id) {
                    throw new Exception("Gudang pada retur tidak sesuai dengan gudang pada GRN {$terimaHdr->terima_no}.");
                }
                if (!empty($terimaHdr->terima_tgl)) {
                    $grnTerimaDate = $terimaHdr->terima_tgl instanceof \Carbon\CarbonInterface
                        ? $terimaHdr->terima_tgl->copy()->startOfDay()
                        : Carbon::parse((string) $terimaHdr->terima_tgl)->startOfDay();
                    $returDateObj = Carbon::parse($newReturTgl)->startOfDay();
                    if ($returDateObj->lt($grnTerimaDate)) {
                        throw new Exception("Tanggal retur ({$returDateObj->format('d/m/Y')}) tidak boleh lebih awal dari tanggal penerimaan GRN {$terimaHdr->terima_no} ({$grnTerimaDate->format('d/m/Y')}).");
                    }
                }
            }

            $suratJalanNo = $data['suratjalan_supplier_no'] ?? null;
            if ($terimaHdr && !empty($terimaHdr->suratjalan_no)) {
                $suratJalanNo = $terimaHdr->suratjalan_no;
            }

            if ($tindakanCd === 'CREDIT_NOTE' && ($terimaId || $poHdr)) {
                $billing = $this->resolveBillingStatus($terimaId, $poHdr?->po_no);
                if (!$billing['credit_note_allowed']) {
                    $hutangNo = $billing['hutang_no'] ?? '-';
                    $statusLabel = $billing['billing_badge'] ?? ($billing['status'] ?? 'POSTED/LUNAS');
                    throw new Exception("Dokumen penerimaan/PO ini sudah memiliki faktur hutang berstatus {$statusLabel} ({$hutangNo}). Metode CREDIT_NOTE tidak dapat digunakan; silakan gunakan REPLACE (tukar barang) atau REFUND_TUNAI.");
                }
            }

            $poDefaultPpnPersen = 0.0;
            $poDefaultPphPersen = 0.0;
            $poDefaultPphJenis = null;
            if ($poHdr) {
                $firstTaxDtl = $poHdr->details->first(fn ($d) => !empty($d->pajak_id) || (float) ($d->ppn_persen ?? 0) > 0);
                if ($firstTaxDtl) {
                    $poTax = $this->resolveSourceTaxInfo(
                        $firstTaxDtl->pajak_id ? (int) $firstTaxDtl->pajak_id : null,
                        (float) ($firstTaxDtl->ppn_persen ?? 0)
                    );
                    $poDefaultPpnPersen = $poTax['ppn_persen'];
                    $poDefaultPphPersen = $poTax['pph_persen'];
                    $poDefaultPphJenis = $poTax['pph_jenis'];
                } elseif ((float) ($poHdr->dpp_nominal ?? 0) > 0 && (float) ($poHdr->ppn_nominal ?? 0) > 0) {
                    $hdrPct = round(((float) $poHdr->ppn_nominal / (float) $poHdr->dpp_nominal) * 100, 2);
                    $poTax = $this->resolveSourceTaxInfo(null, $hdrPct);
                    $poDefaultPpnPersen = $poTax['ppn_persen'];
                    $poDefaultPphPersen = $poTax['pph_persen'];
                    $poDefaultPphJenis = $poTax['pph_jenis'];
                }
            } elseif ($terimaHdr) {
                $firstGrnDtl = $terimaHdr->details->first(fn ($d) => !empty($d->poDetail?->pajak_id) || (float) ($d->ppn_persen ?? 0) > 0);
                $pajakIdSrc = $firstGrnDtl?->poDetail?->pajak_id ? (int) $firstGrnDtl->poDetail->pajak_id : null;
                $rawPctSrc = $firstGrnDtl ? (float) ($firstGrnDtl->ppn_persen ?? $terimaHdr->ppn_persen ?? 0) : (float) ($terimaHdr->ppn_persen ?? 0);
                $grnTax = $this->resolveSourceTaxInfo($pajakIdSrc, $rawPctSrc);
                $poDefaultPpnPersen = $grnTax['ppn_persen'];
                $poDefaultPphPersen = $grnTax['pph_persen'];
                $poDefaultPphJenis = $grnTax['pph_jenis'];
            }

            $reqPphJenis = !empty($data['pph_jenis']) ? trim((string) $data['pph_jenis']) : null;
            $reqPphPersen = isset($data['pph_persen']) && $data['pph_persen'] !== null && $data['pph_persen'] !== ''
                ? max(0.0, min(100.0, (float) $data['pph_persen']))
                : null;
            $reqPpnPersen = isset($data['ppn_persen']) && $data['ppn_persen'] !== null && $data['ppn_persen'] !== ''
                ? max(0.0, min(100.0, (float) $data['ppn_persen']))
                : null;

            if ($poDefaultPphPersen > 0 && ($reqPphPersen === null || $reqPphPersen <= 0) && $reqPpnPersen !== null && abs($reqPpnPersen - $poDefaultPphPersen) < 0.01) {
                $reqPphPersen = $poDefaultPphPersen;
                $reqPphJenis = $reqPphJenis ?? $poDefaultPphJenis;
                $reqPpnPersen = 0.0;
            }

            $resolvedHeaderPphJenis = $reqPphJenis ?? $poDefaultPphJenis;

            $totalDpp = 0.0;
            $totalPpn = 0.0;
            $totalPph = 0.0;
            $totalNominal = 0.0;
            $validatedItems = [];
            $qtyPerPodtl = [];
            $prevNonReplacePerPodtl = [];
            $qtyPerGrnBarang = [];

            foreach ($items as $item) {
                $barangId = (int) $item['barang_id'];
                $podtlId = !empty($item['podtl_id']) ? (int) $item['podtl_id'] : null;
                $batchNo = trim((string) ($item['batch_no'] ?? ''));
                $gradeCdInput = !empty($item['grade_cd']) ? strtoupper(trim((string) $item['grade_cd'])) : null;
                $returQty = (float) ($item['retur_qty'] ?? 0);
                $hargaSatuan = (float) ($item['harga_satuan'] ?? 0);
                $alasanItem = trim((string) ($item['alasan_reject'] ?? ''));
                $alasanHeader = Str::limit(trim((string) ($data['alasan_txt'] ?? '')), 255, '');
                $alasanReject = $alasanItem !== '' ? $alasanItem : ($alasanHeader !== '' ? $alasanHeader : 'Retur Pembelian');

                if ($returQty <= 0) {
                    continue;
                }

                if (empty($batchNo)) {
                    throw new Exception("Nomor batch wajib ditentukan untuk setiap item barang yang diretur.");
                }

                $barang = MstBarang::find($barangId);
                if (!$barang) {
                    throw new Exception("Barang ID #{$barangId} tidak ditemukan.");
                }
                $returnDates = $this->resolveItemReturnDates($terimaHdr, $gudangId, $barangId, $batchNo);
                $this->validateItemReturnPolicy($barang, $batchNo, $newReturTgl, $returnDates);

                if ($poId && !$podtlId) {
                    throw new Exception("Setiap item retur pada mode PO wajib memiliki referensi Detail PO (podtl_id) yang valid.");
                }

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

                    if (in_array($tindakanCd, ['CREDIT_NOTE', 'REFUND_TUNAI'], true)) {
                        if (!isset($prevNonReplacePerPodtl[$podtlId])) {
                            $prevNonReplacePerPodtl[$podtlId] = (float) DatReturDtl::where('podtl_id', $podtlId)
                                ->where('deleted_st', false)
                                ->whereHas('header', function ($hq) {
                                    $hq->where('deleted_st', false)
                                       ->where('status_cd', '!=', 'CANCELLED')
                                       ->whereIn('tindakan_cd', ['CREDIT_NOTE', 'REFUND_TUNAI']);
                                })
                                ->sum('retur_qty');
                        }
                        $totalNonReplaceRetur = $qtyPerPodtl[$podtlId] + $prevNonReplacePerPodtl[$podtlId];
                        if ($totalNonReplaceRetur > (float) $poDtl->terima_qty + 0.0001) {
                            $sisaKuotaPo = max(0.0, (float) $poDtl->terima_qty - $prevNonReplacePerPodtl[$podtlId]);
                            throw new Exception("Qty retur ({$qtyPerPodtl[$podtlId]}) ditambah akumulasi retur Credit Note/Refund sebelumnya ({$prevNonReplacePerPodtl[$podtlId]}) melebihi qty diterima pada PO ({$poDtl->terima_qty}). Sisa kuota retur PO: {$sisaKuotaPo}.");
                        }
                    }
                }

                $terimaDtl = null;
                if ($terimaId) {
                    $terimaDtlQuery = DatTerimaDtl::with('poDetail.pajak')
                        ->where('terima_id', $terimaId)
                        ->where('barang_id', $barangId)
                        ->where('batch_no', $batchNo)
                        ->where('deleted_st', false);
                    if ($gradeCdInput !== null && Schema::hasColumn('dat_terima_dtl', 'grade_cd')) {
                        $terimaDtl = (clone $terimaDtlQuery)->where('grade_cd', $gradeCdInput)->first()
                            ?? $terimaDtlQuery->first();
                    } else {
                        $terimaDtl = $terimaDtlQuery->first();
                    }
                    if (!$terimaDtl) {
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

                $sourceHarga = null;
                if ($terimaDtl) {
                    $hargaGrn = (float) ($terimaDtl->harga_netto ?? 0) > 0
                        ? (float) $terimaDtl->harga_netto
                        : (float) ($terimaDtl->harga_nominal ?? 0);
                    if ($hargaGrn > 0) {
                        $sourceHarga = $hargaGrn;
                    }
                }
                if ($sourceHarga === null && $poDtl) {
                    $hargaPo = (float) ($poDtl->harga_netto ?? 0) > 0
                        ? (float) $poDtl->harga_netto
                        : (float) ($poDtl->harga_nominal ?? 0);
                    if ($hargaPo > 0) {
                        $sourceHarga = $hargaPo;
                    }
                }
                if ($sourceHarga !== null) {
                    $hargaSatuan = $sourceHarga;
                } else {
                    if ($hargaSatuan <= 0 && $stokBatch && (float) $stokBatch->harga_satuan > 0) {
                        $hargaSatuan = (float) $stokBatch->harga_satuan;
                    }
                    if ($hargaSatuan <= 0) {
                        $barang = MstBarang::find($barangId);
                        $hargaSatuan = (float) ($barang?->harga_beli_standar ?? 0);
                    }
                }

                $dtlTax = null;
                if ($poDtl) {
                    $dtlTax = $this->resolveSourceTaxInfo(
                        $poDtl->pajak_id ? (int) $poDtl->pajak_id : null,
                        (float) ($poDtl->ppn_persen ?? 0)
                    );
                }
                $grnTax = null;
                if ($terimaDtl) {
                    $grnPajakId = $terimaDtl->poDetail?->pajak_id ? (int) $terimaDtl->poDetail->pajak_id : null;
                    $grnRawPct = (float) ($terimaDtl->ppn_persen ?? $terimaHdr?->ppn_persen ?? 0);
                    $grnTax = $this->resolveSourceTaxInfo($grnPajakId, $grnRawPct);
                }
                $sourceTax = $dtlTax ?? $grnTax;

                if ($sourceTax !== null) {
                    $itemPpnPersen = (float) $sourceTax['ppn_persen'];
                    $itemPphPersen = (float) $sourceTax['pph_persen'];
                    if (empty($resolvedHeaderPphJenis) && $itemPphPersen > 0) {
                        $resolvedHeaderPphJenis = $sourceTax['pph_jenis'];
                    }
                } else {
                    if (isset($item['ppn_persen']) && $item['ppn_persen'] !== null && $item['ppn_persen'] !== '') {
                        $itemPpnPersen = (float) $item['ppn_persen'];
                    } elseif ($reqPpnPersen !== null) {
                        $itemPpnPersen = $reqPpnPersen;
                    } else {
                        $itemPpnPersen = $poDefaultPpnPersen;
                    }

                    if (isset($item['pph_persen']) && $item['pph_persen'] !== null && $item['pph_persen'] !== '') {
                        $itemPphPersen = (float) $item['pph_persen'];
                    } elseif ($reqPphPersen !== null) {
                        $itemPphPersen = $reqPphPersen;
                    } else {
                        $itemPphPersen = $poDefaultPphPersen;
                    }
                    if (empty($resolvedHeaderPphJenis) && $itemPphPersen > 0 && !empty($item['pph_jenis'])) {
                        $resolvedHeaderPphJenis = trim((string) $item['pph_jenis']);
                    }
                }

                if ($dtlTax && $dtlTax['pph_persen'] > 0 && $itemPphPersen <= 0 && abs($itemPpnPersen - $dtlTax['pph_persen']) < 0.01) {
                    $itemPphPersen = $dtlTax['pph_persen'];
                    $itemPpnPersen = 0.0;
                }

                $itemPpnPersen = max(0.0, min(100.0, (float) $itemPpnPersen));
                $itemPphPersen = max(0.0, min(100.0, (float) $itemPphPersen));

                $dppItem = round($returQty * $hargaSatuan, 2);
                $ppnItem = $itemPpnPersen > 0 ? round($dppItem * ($itemPpnPersen / 100), 2) : 0.0;
                $pphItem = $itemPphPersen > 0 ? round($dppItem * ($itemPphPersen / 100), 2) : 0.0;
                $subtotal = max(0.0, round($dppItem + $ppnItem - $pphItem, 2));

                $totalDpp += $dppItem;
                $totalPpn += $ppnItem;
                $totalPph += $pphItem;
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
                    'pph_persen'       => $itemPphPersen,
                    'pph_nominal'      => $pphItem,
                    'subtotal_nominal' => $subtotal,
                    'alasan_reject'    => $alasanReject,
                    'catatan_txt'      => $item['catatan_txt'] ?? null,
                ];
            }

            if (empty($validatedItems)) {
                throw new Exception("Tidak ada item dengan kuantitas retur valid (> 0).");
            }

            $hasLockedSourceTax = ($poHdr !== null || $terimaHdr !== null);
            $headerPpnPersen = $totalDpp > 0 && $totalPpn > 0
                ? round(($totalPpn / $totalDpp) * 100, 2)
                : max(0.0, min(100.0, (float) ($hasLockedSourceTax ? $poDefaultPpnPersen : ($reqPpnPersen ?? $poDefaultPpnPersen))));

            $headerPphPersen = $totalDpp > 0 && $totalPph > 0
                ? round(($totalPph / $totalDpp) * 100, 2)
                : max(0.0, min(100.0, (float) ($hasLockedSourceTax ? $poDefaultPphPersen : ($reqPphPersen ?? $poDefaultPphPersen))));

            $headerTotalNominal = max(0.0, round($totalDpp + $totalPpn - $totalPph, 2));

            $lampiranPath = $retur->lampiran_path ?? null;
            if ($lampiranFile instanceof UploadedFile) {
                $lampiranPath = $this->storeLampiranFile($lampiranFile, $lampiranPath);
            }

            $retur->retur_tgl = $data['retur_tgl'] ?? $retur->retur_tgl;
            $retur->supplier_id = $supplierId;
            $retur->gudang_id = $gudangId;
            $retur->po_id = $poId;
            $retur->terima_id = $terimaId;
            $retur->tindakan_cd = $tindakanCd;
            $retur->suratjalan_supplier_no = $suratJalanNo;
            $retur->alasan_txt = $data['alasan_txt'] ?? null;
            $retur->dpp_nominal = round($totalDpp, 2);
            $retur->ppn_persen = $headerPpnPersen;
            $retur->ppn_nominal = round($totalPpn, 2);
            $retur->total_nominal = $headerTotalNominal;

            if (Schema::hasColumn('dat_retur_hdr', 'refund_status')) {
                $retur->refund_status = $tindakanCd === 'REFUND_TUNAI' ? 'PENDING' : null;
            }
            if (Schema::hasColumn('dat_retur_hdr', 'replace_status')) {
                $retur->replace_status = $tindakanCd === 'REPLACE' ? 'OPEN' : null;
            }
            if (Schema::hasColumn('dat_retur_hdr', 'lampiran_path')) {
                $retur->lampiran_path = $lampiranPath;
            }
            if (Schema::hasColumn('dat_retur_hdr', 'pph_jenis')) {
                $retur->pph_jenis = $headerPphPersen > 0 ? $resolvedHeaderPphJenis : null;
            }
            if (Schema::hasColumn('dat_retur_hdr', 'pph_persen')) {
                $retur->pph_persen = $headerPphPersen;
            }
            if (Schema::hasColumn('dat_retur_hdr', 'pph_nominal')) {
                $retur->pph_nominal = round($totalPph, 2);
            }
            if (Schema::hasColumn('dat_retur_hdr', 'updated_dt')) {
                $retur->updated_dt = now();
            }
            if (Schema::hasColumn('dat_retur_hdr', 'version_no')) {
                $retur->version_no = ((int) ($retur->version_no ?? 1)) + 1;
            }
            $retur->updated_by = auth()->user()?->name ?? 'SYSTEM';
            $retur->save();

            $hasGradeColumn = Schema::hasColumn('dat_retur_dtl', 'grade_cd');
            $hasDtlPphPersen = Schema::hasColumn('dat_retur_dtl', 'pph_persen');
            $hasDtlPphNominal = Schema::hasColumn('dat_retur_dtl', 'pph_nominal');
            $hasReplaceQtyCol = Schema::hasColumn('dat_retur_dtl', 'replace_qty_received');
            foreach ($validatedItems as $valItem) {
                $gradeCd = $valItem['grade_cd'] ?? null;
                $dtlPayload = $valItem;
                if (!$hasGradeColumn) {
                    unset($dtlPayload['grade_cd']);
                }
                if (!$hasDtlPphPersen) {
                    unset($dtlPayload['pph_persen']);
                }
                if (!$hasDtlPphNominal) {
                    unset($dtlPayload['pph_nominal']);
                }
                if ($hasReplaceQtyCol) {
                    $dtlPayload['replace_qty_received'] = 0;
                }

                DatReturDtl::create(array_merge($dtlPayload, [
                    'retur_id' => $retur->retur_id,
                ]));

                $ket = "Edit Retur Barang {$retur->retur_no} ke {$supplier->supplier_nm} (Batch: {$valItem['batch_no']}, Alasan: {$valItem['alasan_reject']})";
                $this->stokService->deductStock(
                    $gudangId,
                    $valItem['barang_id'],
                    $valItem['batch_no'],
                    $valItem['retur_qty'],
                    $retur->retur_no,
                    $ket,
                    $gradeCd,
                    false
                );

                if ($poId && !empty($valItem['podtl_id'])) {
                    $poDtl = DatPoDtl::where('podtl_id', $valItem['podtl_id'])->lockForUpdate()->first();
                    if ($poDtl && $tindakanCd === 'REPLACE') {
                        $poDtl->terima_qty = max(0, (float) $poDtl->terima_qty - $valItem['retur_qty']);
                        $poDtl->save();
                    }
                }
            }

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
                        $poHdr->save();
                    } elseif (!$semuaTuntas) {
                        $poHdr->status_cd = 'PARTIAL';
                        $poHdr->save();
                    }
                }
            }

            $afterSnapshot = [
                'retur_tgl'              => $retur->retur_tgl instanceof \Carbon\CarbonInterface ? $retur->retur_tgl->format('Y-m-d') : (string) $retur->retur_tgl,
                'supplier_id'            => (int) $retur->supplier_id,
                'gudang_id'              => (int) $retur->gudang_id,
                'po_id'                  => $retur->po_id ? (int) $retur->po_id : null,
                'terima_id'              => $retur->terima_id ? (int) $retur->terima_id : null,
                'tindakan_cd'            => $retur->tindakan_cd,
                'suratjalan_supplier_no' => $retur->suratjalan_supplier_no,
                'alasan_txt'             => $retur->alasan_txt,
                'total_nominal'          => (float) $retur->total_nominal,
                'items'                  => collect($validatedItems)->map(fn ($i) => [
                    'barang_id'    => (int) $i['barang_id'],
                    'podtl_id'     => $i['podtl_id'],
                    'batch_no'     => $i['batch_no'],
                    'grade_cd'     => $i['grade_cd'],
                    'retur_qty'    => (float) $i['retur_qty'],
                    'harga_satuan' => (float) $i['harga_satuan'],
                ])->all(),
            ];

            $this->recordAuditLog(
                $retur->retur_id,
                'EDITED',
                auth()->user(),
                [
                    'before' => $beforeSnapshot,
                    'after'  => $afterSnapshot,
                ],
                "Dokumen retur {$retur->retur_no} diperbarui melalui fitur Edit Retur."
            );

            return $retur->fresh(['details.barang', 'supplier', 'gudang', 'po']);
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

            $returTglVoid = $retur->retur_tgl instanceof \Carbon\CarbonInterface
                ? $retur->retur_tgl->format('Y-m-d')
                : (string) $retur->retur_tgl;
            $this->periodeAkuntansiService->assertPeriodOpen($returTglVoid, 'pembatalan (void) retur pembelian');

            if ($retur->hutang_id !== null) {
                throw new Exception("Dokumen retur {$retur->retur_no} sudah ditautkan ke faktur hutang dan tidak dapat dibatalkan.");
            }

            if ($retur->tindakan_cd === 'REFUND_TUNAI' && strtoupper((string) ($retur->refund_status ?? '')) === 'SETTLED') {
                throw new Exception("Dokumen retur {$retur->retur_no} sudah menerima pelunasan refund tunai (SETTLED) dan tidak dapat dibatalkan.");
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

                if ($retur->tindakan_cd === 'REPLACE') {
                    if (Schema::hasColumn('dat_retur_dtl', 'replace_qty_received') && (float) ($dtl->replace_qty_received ?? 0) > 0.0001) {
                        throw new Exception("Retur {$retur->retur_no} tidak dapat dibatalkan karena barang pengganti sudah diterima pada GRN baru (batalkan GRN pengganti terlebih dahulu).");
                    }
                    if ($retur->po_id && $dtl->podtl_id) {
                        $poDtl = DatPoDtl::where('podtl_id', $dtl->podtl_id)->lockForUpdate()->first();
                        if ($poDtl) {
                            if ((float) $poDtl->terima_qty + (float) $dtl->retur_qty > (float) $poDtl->pesan_qty + 0.0001) {
                                throw new Exception("Retur {$retur->retur_no} tidak dapat dibatalkan karena barang pengganti sudah diterima pada GRN baru (batalkan GRN pengganti terlebih dahulu).");
                            }
                            $poDtl->terima_qty = (float) $poDtl->terima_qty + (float) $dtl->retur_qty;
                            $poDtl->save();
                        }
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
            if (Schema::hasColumn('dat_retur_hdr', 'replace_status')) {
                $retur->replace_status = null;
            }
            $retur->updated_by = $user?->name ?? 'SYSTEM';
            if ($alasanClean) {
                $retur->alasan_txt = trim(($retur->alasan_txt ? $retur->alasan_txt . "\n" : "") .
                    "[VOID - " . date('d/m/Y H:i') . "] {$alasanClean}");
            }
            $retur->save();

            $this->recordAuditLog(
                $retur->retur_id,
                'VOIDED',
                $user,
                [
                    'status_cd' => ['before' => 'COMPLETED', 'after' => 'CANCELLED'],
                ],
                $alasanClean ?: "Dokumen retur {$retur->retur_no} dibatalkan (VOID)."
            );

            return $retur->fresh(['details.barang', 'supplier', 'gudang', 'po']);
        });
    }

    /**
     * Mengambil daftar batch barang yang tersedia (sisa_qty > 0) di suatu gudang.
     * Menyematkan metadata histori penerimaan (GRN & Supplier) untuk mode Non-PO per Supplier.
     */
    public function getAvailableBatches(int $gudangId, ?int $barangId = null, ?int $supplierId = null, ?int $excludeReturId = null): Collection
    {
        $excludedQtyByBatch = [];
        $excludedBatchPairs = [];
        if ($excludeReturId) {
            $excludedRetur = DatReturHdr::with('details')
                ->where('retur_id', $excludeReturId)
                ->where('deleted_st', false)
                ->where('status_cd', 'COMPLETED')
                ->first();
            if ($excludedRetur && (int) $excludedRetur->gudang_id === $gudangId) {
                foreach ($excludedRetur->details->where('deleted_st', false) as $d) {
                    $g = strtoupper(trim((string) ($d->grade_cd ?? '')));
                    $k = $d->barang_id . '|' . $d->batch_no . '|' . $g;
                    $excludedQtyByBatch[$k] = ($excludedQtyByBatch[$k] ?? 0.0) + (float) $d->retur_qty;
                    $excludedBatchPairs[$d->barang_id . '|' . $d->batch_no] = [
                        'barang_id' => (int) $d->barang_id,
                        'batch_no'  => (string) $d->batch_no,
                    ];
                }
            }
        }

        $query = DatStokBatch::with(['barang.satuanDasar'])
            ->where('gudang_id', $gudangId)
            ->where('deleted_st', false)
            ->where(function ($q) use ($excludedBatchPairs) {
                $q->where('sisa_qty', '>', 0);
                if (!empty($excludedBatchPairs)) {
                    $q->orWhere(function ($sq) use ($excludedBatchPairs) {
                        foreach ($excludedBatchPairs as $pair) {
                            $sq->orWhere(function ($pq) use ($pair) {
                                $pq->where('barang_id', $pair['barang_id'])
                                   ->where('batch_no', $pair['batch_no']);
                            });
                        }
                    });
                }
            });

        if ($barangId) {
            $query->where('barang_id', $barangId);
        }

        $batches = $query->orderBy('barang_id')
            ->orderBy('created_at', 'desc')
            ->get();

        if (!empty($excludedQtyByBatch)) {
            $batches->each(function ($b) use ($excludedQtyByBatch) {
                $g = strtoupper(trim((string) ($b->grade_cd ?? '')));
                $k = $b->barang_id . '|' . $b->batch_no . '|' . $g;
                if (isset($excludedQtyByBatch[$k])) {
                    $b->sisa_qty = round((float) $b->sisa_qty + $excludedQtyByBatch[$k], 4);
                }
            });
            $batches = $batches->filter(fn ($b) => (float) $b->sisa_qty > 0)->values();
        }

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
                    'dat_terima_hdr.tgl_batas_retur',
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
                $rowTerimaTglIso = null;
                if (!empty($row->terima_tgl)) {
                    $rowTerimaTgl = $row->terima_tgl instanceof \Carbon\CarbonInterface
                        ? $row->terima_tgl->format('d/m/Y')
                        : date('d/m/Y', strtotime((string) $row->terima_tgl));
                    $rowTerimaTglIso = $row->terima_tgl instanceof \Carbon\CarbonInterface
                        ? $row->terima_tgl->format('Y-m-d')
                        : date('Y-m-d', strtotime((string) $row->terima_tgl));
                }
                $rowBatasReturIso = null;
                if (!empty($row->tgl_batas_retur)) {
                    $rowBatasReturIso = $row->tgl_batas_retur instanceof \Carbon\CarbonInterface
                        ? $row->tgl_batas_retur->format('Y-m-d')
                        : date('Y-m-d', strtotime((string) $row->tgl_batas_retur));
                }
                $rowPoId = ($row->po_id !== null && (int) $row->po_id > 0) ? (int) $row->po_id : null;

                $grnRefsLookup[$key][] = [
                    'terima_id'       => (int) $row->terima_id,
                    'terima_no'       => $row->terima_no,
                    'terima_tgl'      => $rowTerimaTgl,
                    'terima_tgl_iso'  => $rowTerimaTglIso,
                    'tgl_batas_retur' => $rowBatasReturIso,
                    'suratjalan_no'   => $row->suratjalan_no,
                    'po_id'          => $rowPoId,
                    'supplier_id'    => $row->supplier_id ? (int) $row->supplier_id : null,
                    'supplier_nm'    => $row->supplier_nm,
                    'is_non_po'      => $rowPoId === null,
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
            $terimaTglIso = null;
            if ($grn && !empty($grn->terima_tgl)) {
                $terimaTgl = $grn->terima_tgl instanceof \Carbon\CarbonInterface
                    ? $grn->terima_tgl->format('d/m/Y')
                    : date('d/m/Y', strtotime((string) $grn->terima_tgl));
                $terimaTglIso = $grn->terima_tgl instanceof \Carbon\CarbonInterface
                    ? $grn->terima_tgl->format('Y-m-d')
                    : date('Y-m-d', strtotime((string) $grn->terima_tgl));
            }

            $batasReturIso = null;
            if ($grn && !empty($grn->tgl_batas_retur)) {
                $batasReturIso = $grn->tgl_batas_retur instanceof \Carbon\CarbonInterface
                    ? $grn->tgl_batas_retur->format('Y-m-d')
                    : date('Y-m-d', strtotime((string) $grn->tgl_batas_retur));
            }

            $grnSupplierId = $grn && $grn->supplier_id ? (int) $grn->supplier_id : null;
            $poId = ($grn && $grn->po_id !== null && (int) $grn->po_id > 0) ? (int) $grn->po_id : null;

            $batch->setAttribute('grade_cd', !empty($batch->grade_cd) ? strtoupper(trim((string) $batch->grade_cd)) : null);
            $batch->setAttribute('tgl_batas_retur', $batasReturIso);
            $batch->setAttribute('supplier_id', $grnSupplierId);
            $batch->setAttribute('supplier_nm', $grn->supplier_nm ?? null);
            $batch->setAttribute('terima_id', $grn ? (int) $grn->terima_id : null);
            $batch->setAttribute('terima_no', $grn->terima_no ?? null);
            $batch->setAttribute('terima_tgl', $terimaTgl);
            $batch->setAttribute('terima_tgl_iso', $terimaTglIso);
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
                'terima_id'      => (int) $grn->terima_id,
                'terima_no'      => $grn->terima_no,
                'terima_tgl'      => $grn->terima_tgl ? $grn->terima_tgl->format('d/m/Y') : null,
                'terima_tgl_iso'  => $grn->terima_tgl ? $grn->terima_tgl->format('Y-m-d') : null,
                'tgl_batas_retur' => $grn->tgl_batas_retur ? $grn->tgl_batas_retur->format('Y-m-d') : null,
                'suratjalan_no'  => $grn->suratjalan_no,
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
                if ($terimaId) {
                    $q->whereHas('details', function ($dq) use ($terimaId) {
                        $dq->where('terima_id', $terimaId)
                           ->where('deleted_st', false);
                    });
                    if (!empty($poNo)) {
                        $q->orWhere(function ($pq) use ($poNo) {
                            $pq->where('po_no', $poNo)
                               ->whereDoesntHave('details', function ($dq) {
                                   $dq->where('deleted_st', false)
                                      ->whereNotNull('terima_id');
                               });
                        });
                    }
                } elseif (!empty($poNo)) {
                    $q->where('po_no', $poNo);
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

        $creditNoteAllowed = !($statusCd === 'POSTED' || $statusPembayaran === 'LUNAS' || $statusPembayaran === 'SEBAGIAN' || $totalDibayar > 0);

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
     * Mengklasifikasikan pajak sumber (PO/GRN) menjadi PPN (+) atau PPh (-).
     */
    public function resolveSourceTaxInfo(?int $pajakId = null, float $fallbackPct = 0.0, ?string $pphJenis = null): array
    {
        if ($pajakId) {
            $pajak = MstPajak::where('pajak_id', $pajakId)
                ->where('deleted_st', false)
                ->first();

            if ($pajak) {
                $isPotong = strtoupper((string) ($pajak->sifat_pajak ?? '')) === 'POTONG'
                    || str_starts_with(strtoupper((string) ($pajak->kategori_pajak ?? '')), 'PPH');

                if ($isPotong) {
                    return [
                        'ppn_persen' => 0.0,
                        'pph_persen' => (float) $pajak->tarif_persen,
                        'pph_jenis'  => $pajak->pajak_cd,
                        'pph_label'  => $pajak->pajak_cd,
                    ];
                }

                return [
                    'ppn_persen' => (float) $pajak->tarif_persen,
                    'pph_persen' => 0.0,
                    'pph_jenis'  => null,
                    'pph_label'  => null,
                ];
            }
        }

        if (!empty($pphJenis)) {
            $matched = MstPajak::where('pajak_cd', $pphJenis)
                ->where('deleted_st', false)
                ->where('active_st', true)
                ->first();

            if ($matched) {
                return [
                    'ppn_persen' => 0.0,
                    'pph_persen' => $fallbackPct > 0 ? $fallbackPct : (float) $matched->tarif_persen,
                    'pph_jenis'  => $matched->pajak_cd,
                    'pph_label'  => $matched->pajak_cd,
                ];
            }

            return [
                'ppn_persen' => 0.0,
                'pph_persen' => $fallbackPct,
                'pph_jenis'  => $pphJenis,
                'pph_label'  => $pphJenis,
            ];
        }

        if ($fallbackPct > 0) {
            if ($fallbackPct <= 5.0) {
                $matchedPph = MstPajak::where('deleted_st', false)
                    ->where('active_st', true)
                    ->where(function ($q) {
                        $q->where('sifat_pajak', 'POTONG')
                          ->orWhere('kategori_pajak', 'ILIKE', 'PPH%');
                    })
                    ->whereRaw('ABS(tarif_persen - ?) < 0.001', [$fallbackPct])
                    ->orderByDesc('is_pembelian')
                    ->orderBy('pajak_id')
                    ->first();

                if ($matchedPph) {
                    return [
                        'ppn_persen' => 0.0,
                        'pph_persen' => (float) $matchedPph->tarif_persen,
                        'pph_jenis'  => $matchedPph->pajak_cd,
                        'pph_label'  => $matchedPph->pajak_cd,
                    ];
                }

                $matchedPpn = MstPajak::where('deleted_st', false)
                    ->where('active_st', true)
                    ->where('sifat_pajak', 'TAMBAH')
                    ->whereRaw('ABS(tarif_persen - ?) < 0.001', [$fallbackPct])
                    ->first();

                if ($matchedPpn) {
                    return [
                        'ppn_persen' => (float) $matchedPpn->tarif_persen,
                        'pph_persen' => 0.0,
                        'pph_jenis'  => null,
                        'pph_label'  => null,
                    ];
                }

                return [
                    'ppn_persen' => 0.0,
                    'pph_persen' => $fallbackPct,
                    'pph_jenis'  => 'PPH',
                    'pph_label'  => 'PPh',
                ];
            }

            return [
                'ppn_persen' => $fallbackPct,
                'pph_persen' => 0.0,
                'pph_jenis'  => null,
                'pph_label'  => null,
            ];
        }

        return [
            'ppn_persen' => 0.0,
            'pph_persen' => 0.0,
            'pph_jenis'  => null,
            'pph_label'  => null,
        ];
    }

    /**
     * Mengambil detail item & batch dari dokumen GRN tertentu beserta sisa qty yang belum diretur.
     */
    public function getGrnData(int $terimaId, ?int $excludeReturId = null): array
    {
        $grn = DatTerimaHdr::with(['supplier', 'po.details.pajak', 'details.barang.satuanDasar', 'details.poDetail.pajak'])
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'CANCELLED')
            ->findOrFail($terimaId);

        $returnedByBarang = DatReturDtl::query()
            ->where('deleted_st', false)
            ->whereHas('header', function ($hq) use ($terimaId, $excludeReturId) {
                $hq->where('terima_id', $terimaId)
                    ->where('deleted_st', false)
                    ->where('status_cd', '!=', 'CANCELLED')
                    ->when($excludeReturId, fn ($q) => $q->where('retur_id', '!=', $excludeReturId));
            })
            ->selectRaw('barang_id, SUM(retur_qty) as total_retur')
            ->groupBy('barang_id')
            ->pluck('total_retur', 'barang_id');

        $excludedQtyByBatch = [];
        $excludedQtyByFallback = [];
        if ($excludeReturId) {
            $excludedRetur = DatReturHdr::with('details')
                ->where('retur_id', $excludeReturId)
                ->where('deleted_st', false)
                ->where('status_cd', 'COMPLETED')
                ->first();
            if ($excludedRetur && (int) $excludedRetur->gudang_id === (int) $grn->gudang_id) {
                foreach ($excludedRetur->details->where('deleted_st', false) as $d) {
                    $g = strtoupper(trim((string) ($d->grade_cd ?? '')));
                    $k = $d->barang_id . '|' . $d->batch_no . '|' . $g;
                    $fk = $d->barang_id . '|' . $d->batch_no;
                    $excludedQtyByBatch[$k] = ($excludedQtyByBatch[$k] ?? 0.0) + (float) $d->retur_qty;
                    $excludedQtyByFallback[$fk] = ($excludedQtyByFallback[$fk] ?? 0.0) + (float) $d->retur_qty;
                }
            }
        }

        $receivedByBarang = $grn->details
            ->where('deleted_st', false)
            ->groupBy('barang_id')
            ->map(fn ($rows) => (float) $rows->sum('terima_qty'));

        $activeBatchRows = DatStokBatch::where('gudang_id', $grn->gudang_id)
            ->where('deleted_st', false)
            ->when(!$excludeReturId, fn ($q) => $q->where('sisa_qty', '>', 0))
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
            if ($excludeReturId) {
                $stokSisa += (float) ($excludedQtyByBatch[$batchKey] ?? $excludedQtyByFallback[$fallbackKey] ?? 0.0);
            }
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
            $rawTaxPct = round($totalPpnWeighted / $terimaQty, 4);
            $poDetailPajakId = $firstDtl->poDetail?->pajak_id
                ? (int) $firstDtl->poDetail->pajak_id
                : null;
            if (!$poDetailPajakId && $grn->po && $grn->po->details) {
                $matchedPoDtl = $grn->po->details->firstWhere('barang_id', $firstDtl->barang_id);
                if ($matchedPoDtl && $matchedPoDtl->pajak_id) {
                    $poDetailPajakId = (int) $matchedPoDtl->pajak_id;
                }
            }
            $taxInfo = $this->resolveSourceTaxInfo($poDetailPajakId, $rawTaxPct);

            $items[] = [
                'terimadtl_id'     => (int) $firstDtl->terimadtl_id,
                'podtl_id'         => $firstDtl->podtl_id ? (int) $firstDtl->podtl_id : null,
                'barang_id'        => (int) $firstDtl->barang_id,
                'barang_nm'        => $firstDtl->barang?->barang_nm,
                'barang_cd'        => $firstDtl->barang?->barang_cd,
                'satuan'           => $firstDtl->barang?->satuanDasar?->satuan_nm ?? 'Satuan',
                'terima_tgl'       => $grn->terima_tgl ? $grn->terima_tgl->format('Y-m-d') : null,
                'tgl_batas_retur'  => $grn->tgl_batas_retur ? $grn->tgl_batas_retur->format('Y-m-d') : null,
                'batch_no'         => $firstDtl->batch_no,
                'grade_cd'      => $gradeCd !== '' ? $gradeCd : null,
                'expired_tgl'   => $expiredTgl,
                'terima_qty'    => round($terimaQty, 4),
                'sisa_grn_qty'  => round($sisaGrnBarang, 4),
                'stok_sisa_qty' => round($stokSisa, 4),
                'max_retur_qty' => round(min($terimaQty, $sisaGrnBarang, $stokSisa), 4),
                'harga_nominal' => $harga,
                'ppn_persen'    => $taxInfo['ppn_persen'],
                'pph_persen'    => $taxInfo['pph_persen'],
                'pph_jenis'     => $taxInfo['pph_jenis'],
            ];
        }

        $firstItemTax = collect($items)->first(fn ($it) => ($it['ppn_persen'] ?? 0) > 0 || ($it['pph_persen'] ?? 0) > 0);
        if ($firstItemTax) {
            $hdrTax = [
                'ppn_persen' => (float) ($firstItemTax['ppn_persen'] ?? 0),
                'pph_persen' => (float) ($firstItemTax['pph_persen'] ?? 0),
                'pph_jenis'  => $firstItemTax['pph_jenis'] ?? null,
            ];
        } else {
            $poFirstTaxDtl = $grn->po?->details?->first(fn ($d) => !empty($d->pajak_id) || (float) ($d->ppn_persen ?? 0) > 0);
            $hdrTax = $this->resolveSourceTaxInfo(
                $poFirstTaxDtl?->pajak_id ? (int) $poFirstTaxDtl->pajak_id : null,
                (float) ($grn->ppn_persen ?? 0)
            );
        }

        return [
            'terima_id'              => (int) $grn->terima_id,
            'terima_no'              => $grn->terima_no,
            'terima_tgl'             => $grn->terima_tgl ? $grn->terima_tgl->format('d/m/Y') : null,
            'terima_tgl_iso'         => $grn->terima_tgl ? $grn->terima_tgl->format('Y-m-d') : null,
            'tgl_batas_retur'        => $grn->tgl_batas_retur ? $grn->tgl_batas_retur->format('Y-m-d') : null,
            'suratjalan_no'          => $grn->suratjalan_no,
            'suratjalan_supplier_no' => $grn->suratjalan_no ?: $grn->terima_no,
            'supplier_id'            => $grn->supplier_id ? (int) $grn->supplier_id : null,
            'supplier_nm'            => $grn->supplier?->supplier_nm,
            'gudang_id'              => (int) $grn->gudang_id,
            'ppn_persen'             => $hdrTax['ppn_persen'],
            'pph_persen'             => $hdrTax['pph_persen'],
            'pph_jenis'              => $hdrTax['pph_jenis'],
            'billing_status'         => $this->resolveBillingStatus($grn->terima_id, $grn->po?->po_no),
            'items'                  => $items,
        ];
    }

    /**
     * Mengambil total qty retur aktif metode non-REPLACE (CREDIT_NOTE / REFUND_TUNAI) per podtl_id.
     *
     * @param  array<int|string>  $podtlIds
     * @return array<int, float>
     */
    public function getNonReplaceReturnedByPodtlIds(array $podtlIds, ?int $excludeReturId = null): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $podtlIds), fn (int $id) => $id > 0)));
        if (empty($cleanIds)) {
            return [];
        }

        return DatReturDtl::query()
            ->whereIn('podtl_id', $cleanIds)
            ->where('deleted_st', false)
            ->whereHas('header', function ($hq) use ($excludeReturId) {
                $hq->where('deleted_st', false)
                    ->where('status_cd', '!=', 'CANCELLED')
                    ->whereIn('tindakan_cd', ['CREDIT_NOTE', 'REFUND_TUNAI'])
                    ->when($excludeReturId, fn ($q) => $q->where('retur_id', '!=', $excludeReturId));
            })
            ->selectRaw('podtl_id, SUM(retur_qty) as total_retur')
            ->groupBy('podtl_id')
            ->pluck('total_retur', 'podtl_id')
            ->map(fn ($qty) => round((float) $qty, 4))
            ->all();
    }

    /**
     * Mencatat pelunasan refund tunai/transfer dari supplier atas dokumen retur REFUND_TUNAI.
     */
    public function settleRefund(int $returId, array $payload, User $user): DatReturHdr
    {
        return DB::transaction(function () use ($returId, $payload, $user) {
            $retur = DatReturHdr::with(['details.barang.jenisBarang', 'supplier'])
                ->where('retur_id', $returId)
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->firstOrFail();

            if ($retur->status_cd !== 'COMPLETED') {
                throw new Exception("Dokumen retur {$retur->retur_no} berstatus {$retur->status_cd} dan tidak dapat dicatat refund-nya.");
            }
            if ($retur->tindakan_cd !== 'REFUND_TUNAI') {
                throw new Exception("Dokumen retur {$retur->retur_no} bukan metode REFUND_TUNAI.");
            }
            if (strtoupper((string) ($retur->refund_status ?? '')) === 'SETTLED') {
                throw new Exception("Pelunasan refund untuk dokumen {$retur->retur_no} sudah tercatat (SETTLED).");
            }

            $kasBank = MstKasBank::where('kas_bank_id', (int) $payload['kas_bank_id'])
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->firstOrFail();

            $refundNominal = round((float) $payload['refund_nominal'], 2);
            if ($refundNominal <= 0) {
                throw new Exception("Nominal penerimaan refund harus lebih dari 0.");
            }

            $refundTgl = (string) $payload['refund_tgl'];
            $refundRefNo = !empty($payload['refund_ref_no']) ? trim((string) $payload['refund_ref_no']) : null;
            $catatan = !empty($payload['catatan']) ? trim((string) $payload['catatan']) : null;
            $actorName = $user->name ?? 'SYSTEM';
            $suppName = $retur->supplier?->supplier_nm ?? 'Supplier';

            $saldoSebelum = (float) $kasBank->saldo_berjalan;
            $saldoSesudah = $saldoSebelum + $refundNominal;

            $kasBank->update([
                'saldo_berjalan' => $saldoSesudah,
                'updated_by'     => $actorName,
            ]);

            $namaAkunKas = $kasBank->nama_akun ?? 'Kas/Bank';
            $keteranganMutasi = "Penerimaan Refund Retur {$retur->retur_no} dari {$suppName} via {$namaAkunKas}"
                . ($refundRefNo ? " (Ref: {$refundRefNo})" : '')
                . ($catatan ? " - {$catatan}" : '');

            DatKasMutasi::create([
                'kas_bank_id'     => $kasBank->kas_bank_id,
                'tgl_mutasi'      => $refundTgl,
                'tipe_mutasi'     => 'MASUK',
                'nominal'         => $refundNominal,
                'saldo_sebelum'   => $saldoSebelum,
                'saldo_sesudah'   => $saldoSesudah,
                'jenis_transaksi' => 'REFUND_RETUR_PEMBELIAN',
                'ref_no'          => $retur->retur_no,
                'ref_id'          => $retur->retur_id,
                'keterangan'      => $keteranganMutasi,
                'created_by'      => $actorName,
                'updated_by'      => $actorName,
            ]);

            $akunPersediaanBaku = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PERSEDIAAN', '1150');
            $akunPersediaanPenolong = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PENOLONG', '1150');
            $akunPpnMasukan = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPN_MASUKAN', '1130');
            $akunPph22 = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPH_22', '2107');
            $akunPph23 = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPH_23', '2105');

            $returDppBaku = 0.0;
            $returDppPenolong = 0.0;
            foreach ($retur->details->where('deleted_st', false) as $rdtl) {
                $dppDtl = (float) ($rdtl->dpp_nominal ?? 0) > 0
                    ? (float) $rdtl->dpp_nominal
                    : ((float) $rdtl->retur_qty * (float) $rdtl->harga_satuan);

                $barangObj = $rdtl->barang;
                $isPenolong = false;
                if ($barangObj && $barangObj->jenisBarang) {
                    $jenisCd = strtoupper($barangObj->jenisBarang->jenis_barang_cd ?? '');
                    $isPenolong = in_array($jenisCd, ['BP', 'PACK', 'SUPP'], true);
                } else {
                    $descLower = strtolower((string) ($barangObj?->barang_nm ?? ''));
                    $isPenolong = str_contains($descLower, 'karton')
                        || str_contains($descLower, 'plastik')
                        || str_contains($descLower, 'bumbu')
                        || str_contains($descLower, 'minyak')
                        || str_contains($descLower, 'dus')
                        || str_contains($descLower, 'lakban');
                }

                if ($isPenolong) {
                    $returDppPenolong += $dppDtl;
                } else {
                    $returDppBaku += $dppDtl;
                }
            }

            $returPpn = (float) ($retur->ppn_nominal ?? 0);
            $returPph = (float) ($retur->pph_nominal ?? 0);
            $rawNet = $returDppBaku + $returDppPenolong + $returPpn - $returPph;

            $kasBankCoaKode = $kasBank->getCoaKodeAkun();
            $jurnalEntries = [
                [
                    'kode_akun'  => $kasBankCoaKode,
                    'debet'      => $refundNominal,
                    'kredit'     => 0,
                    'keterangan' => $keteranganMutasi,
                ],
            ];

            if ($rawNet > 0) {
                $scale = $refundNominal / $rawNet;
                $debetPph = $returPph > 0 ? round($returPph * $scale, 2) : 0.0;
                $totalTargetKredit = round($refundNominal + $debetPph, 2);

                $kreditPpn = $returPpn > 0 ? round($returPpn * $scale, 2) : 0.0;
                $kreditPenolong = $returDppPenolong > 0 ? round($returDppPenolong * $scale, 2) : 0.0;
                $kreditBaku = round($totalTargetKredit - $kreditPpn - $kreditPenolong, 2);

                if ($kreditBaku < 0) {
                    $kreditPenolong = max(0.0, round($totalTargetKredit - $kreditPpn, 2));
                    $kreditBaku = 0.0;
                }

                if ($debetPph > 0) {
                    $pphJenisUpper = strtoupper(trim((string) ($retur->pph_jenis ?? '')));
                    $akunPphRetur = str_contains($pphJenisUpper, '23') ? $akunPph23 : $akunPph22;
                    $jurnalEntries[] = [
                        'kode_akun'  => $akunPphRetur,
                        'debet'      => $debetPph,
                        'kredit'     => 0,
                        'keterangan' => "Pembalikan Hutang PPh Refund Retur {$retur->retur_no} - {$suppName}",
                    ];
                }

                if ($kreditBaku > 0) {
                    $jurnalEntries[] = [
                        'kode_akun'  => $akunPersediaanBaku,
                        'debet'      => 0,
                        'kredit'     => $kreditBaku,
                        'keterangan' => "Refund Retur Pembelian (Bahan Baku) {$retur->retur_no} - {$suppName}",
                    ];
                }
                if ($kreditPenolong > 0) {
                    $jurnalEntries[] = [
                        'kode_akun'  => $akunPersediaanPenolong,
                        'debet'      => 0,
                        'kredit'     => $kreditPenolong,
                        'keterangan' => "Refund Retur Pembelian (Bahan Penolong/Kemasan) {$retur->retur_no} - {$suppName}",
                    ];
                }
                if ($kreditPpn > 0) {
                    $jurnalEntries[] = [
                        'kode_akun'  => $akunPpnMasukan,
                        'debet'      => 0,
                        'kredit'     => $kreditPpn,
                        'keterangan' => "Pembalikan PPN Masukan Refund Retur {$retur->retur_no} - {$suppName}",
                    ];
                }
            } else {
                $jurnalEntries[] = [
                    'kode_akun'  => $akunPersediaanBaku,
                    'debet'      => 0,
                    'kredit'     => $refundNominal,
                    'keterangan' => $keteranganMutasi,
                ];
            }

            $jurnal = $this->jurnalService->catatJurnal(
                'REFUND_RETUR',
                $refundTgl,
                $retur->retur_no,
                $retur->retur_id,
                $keteranganMutasi,
                $jurnalEntries,
                $user
            );

            $retur->update([
                'refund_status'      => 'SETTLED',
                'refund_tgl'         => $refundTgl,
                'refund_nominal'     => $refundNominal,
                'refund_kas_bank_id' => $kasBank->kas_bank_id,
                'refund_ref_no'      => $refundRefNo,
                'refund_jurnal_id'   => $jurnal->jurnal_id,
                'refund_settled_by'  => $actorName,
                'refund_settled_at'  => now(),
                'updated_by'         => $actorName,
            ]);

            $this->recordAuditLog(
                $retur->retur_id,
                'REFUND_SETTLED',
                $user,
                [
                    'refund_status'  => 'SETTLED',
                    'refund_nominal' => $refundNominal,
                    'kas_bank'       => $namaAkunKas,
                    'refund_ref_no'  => $refundRefNo,
                ],
                "Pelunasan refund sebesar Rp " . number_format($refundNominal, 0, ',', '.') . " dicatat via {$namaAkunKas}."
            );

            return $retur->fresh(['supplier', 'gudang', 'po', 'terima', 'hutang', 'refundKasBank', 'refundJurnal', 'details.barang.satuanDasar']);
        });
    }

    /**
     * Mengambil daftar retur REPLACE terbuka (OPEN / PARTIAL) untuk supplier tertentu (dan opsional PO tertentu).
     */
    public function getOpenReplaceRetursForSupplier(int $supplierId, ?int $poId = null, ?array $allowedGudangIds = null): array
    {
        if (
            !Schema::hasColumn('dat_retur_hdr', 'replace_status')
            || !Schema::hasColumn('dat_retur_dtl', 'replace_qty_received')
        ) {
            return [];
        }

        if ($allowedGudangIds !== null && empty($allowedGudangIds)) {
            return [];
        }

        $query = DatReturHdr::with([
            'po:po_id,po_no',
            'gudang:gudang_id,gudang_nm',
            'details' => function ($q) {
                $q->where('deleted_st', false)
                    ->with('barang.satuanDasar');
            },
        ])
            ->where('deleted_st', false)
            ->where('supplier_id', $supplierId)
            ->where('status_cd', 'COMPLETED')
            ->where('tindakan_cd', 'REPLACE')
            ->whereIn('replace_status', ['OPEN', 'PARTIAL']);

        if ($allowedGudangIds !== null) {
            $query->whereIn('gudang_id', $allowedGudangIds);
        }

        if ($poId !== null && $poId > 0) {
            $query->where('po_id', $poId);
        }

        $returs = $query->orderByDesc('retur_tgl')
            ->orderByDesc('retur_id')
            ->get();

        $result = [];
        foreach ($returs as $retur) {
            $items = [];
            $totalSisaQty = 0.0;

            foreach ($retur->details as $dtl) {
                $returQty = (float) $dtl->retur_qty;
                $receivedQty = (float) ($dtl->replace_qty_received ?? 0);
                $sisaQty = max(0.0, round($returQty - $receivedQty, 4));
                if ($sisaQty <= 0.0001) {
                    continue;
                }

                $totalSisaQty = round($totalSisaQty + $sisaQty, 4);
                $items[] = [
                    'returdtl_id'          => (int) $dtl->returdtl_id,
                    'podtl_id'             => $dtl->podtl_id ? (int) $dtl->podtl_id : null,
                    'barang_id'            => (int) $dtl->barang_id,
                    'barang_cd'            => $dtl->barang?->barang_cd ?? '',
                    'barang_nm'            => $dtl->barang?->barang_nm ?? ('Barang #' . $dtl->barang_id),
                    'satuan'               => $dtl->barang?->satuanDasar?->satuan_nm ?? 'Unit',
                    'batch_no'             => $dtl->batch_no,
                    'grade_cd'             => $dtl->grade_cd,
                    'retur_qty'            => $returQty,
                    'replace_qty_received' => $receivedQty,
                    'sisa_replace_qty'     => $sisaQty,
                    'harga_satuan'         => (float) ($dtl->harga_satuan ?? 0),
                ];
            }

            if (empty($items)) {
                continue;
            }

            $result[] = [
                'retur_id'       => (int) $retur->retur_id,
                'retur_no'       => $retur->retur_no,
                'retur_tgl'      => $retur->retur_tgl ? $retur->retur_tgl->format('Y-m-d') : null,
                'retur_tgl_fmt'  => $retur->retur_tgl ? $retur->retur_tgl->format('d/m/Y') : '-',
                'po_id'          => $retur->po_id ? (int) $retur->po_id : null,
                'po_no'          => $retur->po?->po_no,
                'gudang_id'      => (int) $retur->gudang_id,
                'gudang_nm'      => $retur->gudang?->gudang_nm ?? '-',
                'replace_status' => $retur->replace_status,
                'alasan_txt'     => $retur->alasan_txt,
                'total_sisa_qty' => $totalSisaQty,
                'items'          => $items,
            ];
        }

        return $result;
    }

    /**
     * Alokasikan penerimaan barang pengganti (PO maupun Non-PO) secara eksplisit via returdtl_id.
     */
    public function syncReplaceFromReturDtl(int $returDtlId, float $qtyReceived, string $terimaNo, ?User $user = null): void
    {
        if ($qtyReceived <= 0) {
            return;
        }
        if (
            !Schema::hasColumn('dat_retur_hdr', 'replace_status')
            || !Schema::hasColumn('dat_retur_dtl', 'replace_qty_received')
        ) {
            return;
        }

        $rdtl = DatReturDtl::with('header')
            ->where('returdtl_id', $returDtlId)
            ->where('deleted_st', false)
            ->lockForUpdate()
            ->first();

        if (
            !$rdtl
            || !$rdtl->header
            || $rdtl->header->deleted_st
            || $rdtl->header->status_cd !== 'COMPLETED'
            || $rdtl->header->tindakan_cd !== 'REPLACE'
        ) {
            return;
        }

        $needed = max(0.0, (float) $rdtl->retur_qty - (float) ($rdtl->replace_qty_received ?? 0));
        if ($needed <= 0.0001) {
            return;
        }

        $alloc = min($qtyReceived, $needed);
        $rdtl->replace_qty_received = round((float) ($rdtl->replace_qty_received ?? 0) + $alloc, 4);
        $rdtl->save();

        $this->recalculateReplaceStatus((int) $rdtl->retur_id, "Penerimaan pengganti {$alloc} unit via GRN {$terimaNo}.", $user);
    }

    /**
     * Rollback alokasi penerimaan barang pengganti (PO maupun Non-PO) secara eksplisit via returdtl_id.
     */
    public function rollbackReplaceFromReturDtl(int $returDtlId, float $qtyRolledBack, string $terimaNo, ?User $user = null): void
    {
        if ($qtyRolledBack <= 0) {
            return;
        }
        if (
            !Schema::hasColumn('dat_retur_hdr', 'replace_status')
            || !Schema::hasColumn('dat_retur_dtl', 'replace_qty_received')
        ) {
            return;
        }

        $rdtl = DatReturDtl::with('header')
            ->where('returdtl_id', $returDtlId)
            ->where('deleted_st', false)
            ->lockForUpdate()
            ->first();

        if (
            !$rdtl
            || !$rdtl->header
            || $rdtl->header->deleted_st
            || $rdtl->header->status_cd !== 'COMPLETED'
            || $rdtl->header->tindakan_cd !== 'REPLACE'
        ) {
            return;
        }

        $received = (float) ($rdtl->replace_qty_received ?? 0);
        $deduct = min($qtyRolledBack, $received);
        if ($deduct <= 0.0001) {
            return;
        }

        $rdtl->replace_qty_received = max(0.0, round($received - $deduct, 4));
        $rdtl->save();

        $this->recalculateReplaceStatus((int) $rdtl->retur_id, "Rollback penerimaan pengganti {$deduct} unit dari GRN {$terimaNo}.", $user);
    }

    /**
     * Alokasikan penerimaan barang PO (GRN) ke retur REPLACE aktif yang menunggu barang pengganti.
     */
    public function syncReplaceFromPoReceipt(int $podtlId, float $qtyReceived, string $grnNo, ?User $user = null): void
    {
        if ($qtyReceived <= 0) {
            return;
        }
        if (
            !Schema::hasColumn('dat_retur_hdr', 'replace_status')
            || !Schema::hasColumn('dat_retur_dtl', 'replace_qty_received')
        ) {
            return;
        }

        $details = DatReturDtl::where('podtl_id', $podtlId)
            ->where('deleted_st', false)
            ->whereHas('header', function ($hq) {
                $hq->where('deleted_st', false)
                    ->where('status_cd', 'COMPLETED')
                    ->where('tindakan_cd', 'REPLACE')
                    ->whereIn('replace_status', ['OPEN', 'PARTIAL']);
            })
            ->orderBy('retur_id')
            ->orderBy('returdtl_id')
            ->lockForUpdate()
            ->get();

        if ($details->isEmpty()) {
            return;
        }

        $remaining = $qtyReceived;
        $touchedReturIds = [];

        foreach ($details as $rdtl) {
            if ($remaining <= 0.0001) {
                break;
            }
            $needed = max(0.0, (float) $rdtl->retur_qty - (float) ($rdtl->replace_qty_received ?? 0));
            if ($needed <= 0.0001) {
                continue;
            }

            $alloc = min($remaining, $needed);
            $rdtl->replace_qty_received = round((float) ($rdtl->replace_qty_received ?? 0) + $alloc, 4);
            $rdtl->save();

            $remaining = max(0.0, $remaining - $alloc);
            $touchedReturIds[$rdtl->retur_id] = ($touchedReturIds[$rdtl->retur_id] ?? 0) + $alloc;
        }

        foreach ($touchedReturIds as $returId => $allocQty) {
            $this->recalculateReplaceStatus((int) $returId, "Penerimaan pengganti {$allocQty} unit via GRN {$grnNo}.", $user);
        }
    }

    /**
     * Rollback alokasi penerimaan barang pengganti saat GRN di-void/dihapus atau diedit.
     */
    public function rollbackReplaceFromPoReceipt(int $podtlId, float $qtyRemoved, string $grnNo, ?User $user = null): void
    {
        if ($qtyRemoved <= 0) {
            return;
        }
        if (
            !Schema::hasColumn('dat_retur_hdr', 'replace_status')
            || !Schema::hasColumn('dat_retur_dtl', 'replace_qty_received')
        ) {
            return;
        }

        $details = DatReturDtl::where('podtl_id', $podtlId)
            ->where('deleted_st', false)
            ->where('replace_qty_received', '>', 0)
            ->whereHas('header', function ($hq) {
                $hq->where('deleted_st', false)
                    ->where('status_cd', 'COMPLETED')
                    ->where('tindakan_cd', 'REPLACE');
            })
            ->orderByDesc('retur_id')
            ->orderByDesc('returdtl_id')
            ->lockForUpdate()
            ->get();

        if ($details->isEmpty()) {
            return;
        }

        $remaining = $qtyRemoved;
        $touchedReturIds = [];

        foreach ($details as $rdtl) {
            if ($remaining <= 0.0001) {
                break;
            }
            $received = (float) ($rdtl->replace_qty_received ?? 0);
            if ($received <= 0.0001) {
                continue;
            }

            $deduct = min($remaining, $received);
            $rdtl->replace_qty_received = max(0.0, round($received - $deduct, 4));
            $rdtl->save();

            $remaining = max(0.0, $remaining - $deduct);
            $touchedReturIds[$rdtl->retur_id] = ($touchedReturIds[$rdtl->retur_id] ?? 0) + $deduct;
        }

        foreach ($touchedReturIds as $returId => $deductQty) {
            $this->recalculateReplaceStatus((int) $returId, "Rollback penerimaan pengganti {$deductQty} unit dari GRN {$grnNo}.", $user);
        }
    }

    /**
     * Hitung ulang replace_status pada header retur berdasarkan seluruh item detailnya.
     */
    protected function recalculateReplaceStatus(int $returId, string $catatan, ?User $user = null): void
    {
        $retur = DatReturHdr::with(['details' => fn ($q) => $q->where('deleted_st', false)])
            ->where('retur_id', $returId)
            ->lockForUpdate()
            ->first();

        if (!$retur || $retur->tindakan_cd !== 'REPLACE') {
            return;
        }

        $allCompleted = true;
        $anyReceived = false;

        foreach ($retur->details as $dtl) {
            $req = (float) $dtl->retur_qty;
            $rec = (float) ($dtl->replace_qty_received ?? 0);
            if ($rec > 0.0001) {
                $anyReceived = true;
            }
            if ($rec + 0.0001 < $req) {
                $allCompleted = false;
            }
        }

        $newStatus = $allCompleted && $anyReceived ? 'COMPLETED' : ($anyReceived ? 'PARTIAL' : 'OPEN');
        $oldStatus = $retur->replace_status;

        $retur->replace_status = $newStatus;
        $retur->updated_by = $user?->name ?? auth()->user()?->name ?? 'SYSTEM';
        $retur->save();

        $this->recordAuditLog(
            $retur->retur_id,
            'REPLACE_UPDATED',
            $user,
            [
                'replace_status' => [
                    'before' => $oldStatus,
                    'after'  => $newStatus,
                ],
            ],
            $catatan
        );
    }
}

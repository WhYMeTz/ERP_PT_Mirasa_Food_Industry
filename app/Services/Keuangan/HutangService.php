<?php

namespace App\Services\Keuangan;

use App\Models\Gudang\DatReturHdr;
use App\Models\Gudang\DatTerimaHdr;
use App\Models\Keuangan\DatHutangAuditLog;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\Keuangan\DatHutangDtl;
use App\Models\Akuntansi\DatJurnalHdr;
use App\Models\Akuntansi\MstCoa;
use App\Models\Akuntansi\MstPengaturanJurnal;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstSupplier;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstPajak;
use App\Models\Produksi\DatProduksiHdr;
use App\Models\MasterData\MstTarifProduksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Exception;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;
use App\Services\Akuntansi\PeriodeAkuntansiService;

class HutangService
{
    protected JurnalService $jurnalService;
    protected PengaturanJurnalService $pengaturanJurnalService;
    protected PeriodeAkuntansiService $periodeService;

    public function __construct(
        JurnalService $jurnalService,
        PengaturanJurnalService $pengaturanJurnalService,
        ?PeriodeAkuntansiService $periodeService = null
    ) {
        $this->jurnalService = $jurnalService;
        $this->pengaturanJurnalService = $pengaturanJurnalService;
        $this->periodeService = $periodeService ?? app(PeriodeAkuntansiService::class);
    }

    /**
     * Validasi keunikan Nomor Faktur Supplier per Supplier (abaikan faktur DIBATALKAN & deleted).
     */
    public function assertUniqueSupplierInvoice(?int $supplierId, ?string $noFakturSupplier, ?int $excludeHutangId = null): void
    {
        $trimmed = trim((string) $noFakturSupplier);
        if (!$supplierId || $trimmed === '') {
            return;
        }

        $existing = DatHutangHdr::where('deleted_st', false)
            ->whereRaw("COALESCE(status_cd, '') != ?", ['DIBATALKAN'])
            ->where('supplier_id', $supplierId)
            ->whereRaw('UPPER(TRIM(no_faktur_supplier)) = ?', [strtoupper($trimmed)])
            ->when($excludeHutangId, fn ($q) => $q->where('hutang_id', '!=', $excludeHutangId))
            ->first(['hutang_id', 'hutang_no']);

        if ($existing) {
            throw new Exception("Nomor faktur supplier {$trimmed} untuk supplier ini sudah pernah dicatat pada {$existing->hutang_no}.");
        }
    }

    /**
     * Ambil daftar kode entitas & kode gudang (uppercase) yang diizinkan untuk user.
     * Mengembalikan null jika user adalah SuperAdmin (tanpa batasan).
     */
    public function getAllowedEntityCodesForUser(?User $user): ?array
    {
        if (!$user || $user->isSuperAdmin()) {
            return null;
        }

        $gudangs = $user->getAllowedGudangList();
        if ($gudangs->isEmpty()) {
            return [];
        }

        $codes = [];
        foreach ($gudangs as $g) {
            $codes = array_merge($codes, $this->resolveEntityCodesForGudang($g));
        }

        return array_values(array_unique(array_filter($codes)));
    }

    /**
     * Ambil daftar kode entitas & kode gudang (uppercase) untuk satu gudang.
     *
     * @return array<int, string>
     */
    protected function resolveEntityCodesForGudang(MstGudang $gudang): array
    {
        $codes = [];
        $ent = MstGudang::resolveEntityFilterCode($gudang);
        if ($ent !== '') {
            $codes[] = $ent;
            if ($ent === 'MFI') {
                $codes = array_merge($codes, ['MFI', 'MFI-PST', 'MFI-CBG', 'BARAT']);
            } elseif ($ent === 'BMB') {
                $codes = array_merge($codes, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
            }
        }
        $gcd = strtoupper(trim((string) ($gudang->gudang_cd ?? '')));
        if ($gcd !== '') {
            $codes[] = $gcd;
        }
        $rawEnt = strtoupper(trim((string) ($gudang->entity_cd ?? '')));
        if ($rawEnt !== '') {
            $codes[] = $rawEnt;
        }

        return array_values(array_unique(array_filter($codes)));
    }

    /**
     * Terapkan isolasi gudang/entitas pada query DatHutangHdr untuk user non-SuperAdmin.
     */
    public function applyGudangScope(Builder $query, ?User $user = null): Builder
    {
        if (!$user || $user->isSuperAdmin()) {
            return $query;
        }

        $allowedGudangIds = $user->getAllowedGudangIds();
        if (empty($allowedGudangIds)) {
            return $query->whereRaw('1 = 0');
        }

        $allowedEntityCodes = $this->getAllowedEntityCodesForUser($user) ?? [];
        $hasMfiAccess = in_array('MFI', $allowedEntityCodes, true);

        return $query->where(function (Builder $q) use ($allowedGudangIds, $allowedEntityCodes, $hasMfiAccess) {
            $q->whereIn('dat_hutang_hdr.gudang_id', $allowedGudangIds)
              ->orWhere(function (Builder $legacy) use ($allowedGudangIds, $allowedEntityCodes, $hasMfiAccess) {
                  $legacy->whereNull('dat_hutang_hdr.gudang_id')
                      ->where(function (Builder $sub) use ($allowedGudangIds, $allowedEntityCodes, $hasMfiAccess) {
                          $sub->whereHas('details.terima', function ($tq) use ($allowedGudangIds) {
                              $tq->whereIn('gudang_id', $allowedGudangIds);
                          });

                          if (!empty($allowedEntityCodes)) {
                              $sub->orWhereIn(
                                  DB::raw("UPPER(TRIM(COALESCE(dat_hutang_hdr.lokasi_pabrik, '')))"),
                                  $allowedEntityCodes
                              );
                          }

                          if ($hasMfiAccess) {
                              $sub->orWhere(function ($mfiLegacy) {
                                  $mfiLegacy->where('dat_hutang_hdr.tipe_hutang', 'GAS_UTILITAS')
                                      ->where(function ($lp) {
                                          $lp->whereNull('dat_hutang_hdr.lokasi_pabrik')
                                             ->orWhereRaw("TRIM(COALESCE(dat_hutang_hdr.lokasi_pabrik, '')) = ''");
                                      });
                              });
                          }
                      });
              });
        });
    }

    /**
     * Cek apakah user berhak mengakses suatu dokumen DatHutangHdr.
     */
    public function canUserAccessHutang(DatHutangHdr $hutang, ?User $user): bool
    {
        if (!$user || $user->isSuperAdmin()) {
            return true;
        }

        $allowedGudangIds = $user->getAllowedGudangIds();
        if (empty($allowedGudangIds)) {
            return false;
        }

        if (!empty($hutang->gudang_id)) {
            return in_array((int) $hutang->gudang_id, $allowedGudangIds, true);
        }

        $hutang->loadMissing(['details.terima']);
        $terimaGudangIds = $hutang->details
            ->map(fn ($d) => $d->terima?->gudang_id ? (int) $d->terima->gudang_id : null)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (!empty($terimaGudangIds)) {
            foreach ($terimaGudangIds as $gid) {
                if (!in_array($gid, $allowedGudangIds, true)) {
                    return false;
                }
            }
            return true;
        }

        $allowedEntityCodes = $this->getAllowedEntityCodesForUser($user) ?? [];
        $lok = strtoupper(trim((string) ($hutang->lokasi_pabrik ?? '')));
        if ($lok !== '') {
            $norm = $this->normalizeLokasiPabrik($lok) ?? $lok;
            return in_array($lok, $allowedEntityCodes, true) || in_array($norm, $allowedEntityCodes, true);
        }

        if ($hutang->tipe_hutang === 'GAS_UTILITAS' && in_array('MFI', $allowedEntityCodes, true)) {
            return true;
        }

        return false;
    }

    /**
     * Resolusi gudang_id yang sesuai untuk Tagihan Gas berdasarkan lokasi_pabrik dan hak akses user.
     */
    public function resolveGasGudangId(string $lokasiPabrik, ?User $user = null): ?int
    {
        $raw = strtoupper(trim($lokasiPabrik));
        $norm = $this->normalizeLokasiPabrik($raw) ?? MstGudang::normalizeFilterCode($raw);

        $list = ($user && !$user->isSuperAdmin())
            ? $user->getAllowedGudangList()
            : MstGudang::active()->orderBy('gudang_id')->get();

        if ($list->isEmpty()) {
            return null;
        }

        $exact = $list->first(fn (MstGudang $g) => strtoupper(trim((string) $g->gudang_cd)) === $raw);
        if ($exact) {
            return (int) $exact->gudang_id;
        }

        $byEntity = $list->first(fn (MstGudang $g) => MstGudang::resolveEntityFilterCode($g) === $norm);
        if ($byEntity) {
            return (int) $byEntity->gudang_id;
        }

        return null;
    }

    /**
     * Bangun query daftar tagihan hutang sesuai filter aktif.
     */
    protected function buildListQuery(array $filters = [], ?User $user = null): Builder
    {
        $query = DatHutangHdr::with(['supplier.jenisSupplier', 'gudang', 'details.barang', 'jurnal'])
            ->where('deleted_st', false);

        $this->applyGudangScope($query, $user);

        if (!empty($filters['gudang_id'])) {
            $gudangId = (int) $filters['gudang_id'];
            if ($user && !$user->isSuperAdmin() && !$user->canAccessGudang($gudangId)) {
                $query->whereRaw('1 = 0');
            } else {
                $selectedGudang = MstGudang::find($gudangId);
                $entityCodes = $selectedGudang ? $this->resolveEntityCodesForGudang($selectedGudang) : [];
                $hasMfi = in_array('MFI', $entityCodes, true);

                $query->where(function (Builder $q) use ($gudangId, $entityCodes, $hasMfi) {
                    $q->where('dat_hutang_hdr.gudang_id', $gudangId)
                      ->orWhere(function (Builder $legacy) use ($gudangId, $entityCodes, $hasMfi) {
                          $legacy->whereNull('dat_hutang_hdr.gudang_id')
                              ->where(function (Builder $sub) use ($gudangId, $entityCodes, $hasMfi) {
                                  $sub->whereHas('details.terima', function ($tq) use ($gudangId) {
                                      $tq->where('gudang_id', $gudangId);
                                  });

                                  if (!empty($entityCodes)) {
                                      $sub->orWhereIn(
                                          DB::raw("UPPER(TRIM(COALESCE(dat_hutang_hdr.lokasi_pabrik, '')))"),
                                          $entityCodes
                                      );
                                  }

                                  if ($hasMfi) {
                                      $sub->orWhere(function ($mfiLegacy) {
                                          $mfiLegacy->where('dat_hutang_hdr.tipe_hutang', 'GAS_UTILITAS')
                                              ->where(function ($lp) {
                                                  $lp->whereNull('dat_hutang_hdr.lokasi_pabrik')
                                                     ->orWhereRaw("TRIM(COALESCE(dat_hutang_hdr.lokasi_pabrik, '')) = ''");
                                              });
                                      });
                                  }
                              });
                      });
                });
            }
        }

        $statusPembayaran = $filters['status_pembayaran'] ?? $filters['status'] ?? null;
        if (!empty($statusPembayaran)) {
            if ($statusPembayaran === 'JATUH_TEMPO') {
                $query->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
                      ->where('tgl_jatuh_tempo', '<', now()->startOfDay());
            } else {
                $query->where('status_pembayaran', $statusPembayaran);
            }
        }

        if (!empty($filters['status_cd'])) {
            $query->where('status_cd', $filters['status_cd']);
        }

        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (!empty($filters['tipe_hutang'])) {
            $query->where('tipe_hutang', $filters['tipe_hutang']);
        }

        if (!empty($filters['status_pajak'])) {
            if ($filters['status_pajak'] === 'ADA') {
                $query->whereNotNull('no_faktur_pajak')
                      ->where('no_faktur_pajak', '!=', '');
            } elseif ($filters['status_pajak'] === 'BELUM') {
                $query->where(function ($q) {
                    $q->whereNull('no_faktur_pajak')
                      ->orWhere('no_faktur_pajak', '');
                });
            }
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('hutang_no', 'ilike', "%{$search}%")
                  ->orWhere('po_no', 'ilike', "%{$search}%")
                  ->orWhere('no_faktur_supplier', 'ilike', "%{$search}%")
                  ->orWhere('no_surat_jalan_supplier', 'ilike', "%{$search}%")
                  ->orWhere('no_faktur_pajak', 'ilike', "%{$search}%")
                  ->orWhereHas('supplier', fn($sq) => $sq->where('supplier_nm', 'ilike', "%{$search}%"));
            });
        }

        $tglDari = $filters['tgl_dari'] ?? $filters['start_date'] ?? null;
        $tglSampai = $filters['tgl_sampai'] ?? $filters['end_date'] ?? null;

        if (!empty($tglDari)) {
            $query->whereDate('tgl_tagihan', '>=', $tglDari);
        }
        if (!empty($tglSampai)) {
            $query->whereDate('tgl_tagihan', '<=', $tglSampai);
        }

        if (!empty($filters['tgl_mulai'])) {
            $query->where('tgl_tagihan', '>=', $filters['tgl_mulai']);
        }
        if (!empty($filters['tgl_selesai'])) {
            $query->where('tgl_tagihan', '<=', $filters['tgl_selesai']);
        }

        return $query;
    }

    /**
     * Dapatkan daftar tagihan hutang terpaginasi dengan filter cerdas
     */
    public function getAllPaginated(array $filters = [], int $perPage = 15, ?User $user = null): LengthAwarePaginator
    {
        return $this->buildListQuery($filters, $user)
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->orderBy('hutang_id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Ambil seluruh daftar tagihan hutang untuk kebutuhan Export CSV/Excel.
     */
    public function getAllForExport(array $filters = [], ?User $user = null): Collection
    {
        return $this->buildListQuery($filters, $user)
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->orderBy('hutang_id', 'desc')
            ->get();
    }

    /**
     * Tentukan label bucket umur hutang (AP Aging) untuk satu faktur.
     */
    public function resolveAgingBucket(DatHutangHdr $hutang): string
    {
        if (($hutang->status_cd ?? '') === 'DIBATALKAN') {
            return 'Dibatalkan';
        }
        if (($hutang->status_pembayaran ?? '') === 'LUNAS' || (float) $hutang->sisa_hutang <= 0) {
            return 'Lunas';
        }
        if (!$hutang->tgl_jatuh_tempo) {
            return 'Belum Jatuh Tempo';
        }

        $today = now()->startOfDay();
        $due = Carbon::parse($hutang->tgl_jatuh_tempo)->startOfDay();
        if ($due->gte($today)) {
            return 'Belum Jatuh Tempo';
        }

        $overdueDays = $due->diffInDays($today);
        if ($overdueDays <= 30) {
            return '1-30 Hari';
        }
        if ($overdueDays <= 60) {
            return '31-60 Hari';
        }
        if ($overdueDays <= 90) {
            return '61-90 Hari';
        }

        return '> 90 Hari';
    }

    /**
     * Rekapitulasi Umur Hutang (AP Aging) dari faktur aktif dengan sisa_hutang > 0.
     */
    public function getApAgingSummary(array $filters = [], ?User $user = null): array
    {
        $buckets = [
            'belum_jatuh_tempo' => ['label' => 'Belum Jatuh Tempo', 'count' => 0, 'total' => 0.0],
            'bucket_1_30'       => ['label' => '1-30 Hari', 'count' => 0, 'total' => 0.0],
            'bucket_31_60'      => ['label' => '31-60 Hari', 'count' => 0, 'total' => 0.0],
            'bucket_61_90'      => ['label' => '61-90 Hari', 'count' => 0, 'total' => 0.0],
            'bucket_gt_90'      => ['label' => '> 90 Hari', 'count' => 0, 'total' => 0.0],
        ];

        $query = $this->buildListQuery($filters, $user)
            ->whereRaw("COALESCE(status_cd, '') != ?", ['DIBATALKAN'])
            ->where('sisa_hutang', '>', 0);

        $rows = $query->get(['hutang_id', 'tgl_jatuh_tempo', 'sisa_hutang', 'status_cd', 'status_pembayaran']);
        $today = now()->startOfDay();
        $totalAll = 0.0;
        $countAll = 0;

        foreach ($rows as $row) {
            $sisa = (float) $row->sisa_hutang;
            if ($sisa <= 0) {
                continue;
            }
            $totalAll += $sisa;
            $countAll++;

            if (!$row->tgl_jatuh_tempo) {
                $key = 'belum_jatuh_tempo';
            } else {
                $due = Carbon::parse($row->tgl_jatuh_tempo)->startOfDay();
                if ($due->gte($today)) {
                    $key = 'belum_jatuh_tempo';
                } else {
                    $days = $due->diffInDays($today);
                    if ($days <= 30) {
                        $key = 'bucket_1_30';
                    } elseif ($days <= 60) {
                        $key = 'bucket_31_60';
                    } elseif ($days <= 90) {
                        $key = 'bucket_61_90';
                    } else {
                        $key = 'bucket_gt_90';
                    }
                }
            }

            $buckets[$key]['count']++;
            $buckets[$key]['total'] += $sisa;
        }

        return [
            'buckets'   => $buckets,
            'total_all' => round($totalAll, 2),
            'count_all' => $countAll,
        ];
    }

    /**
     * Hitung saldo Uang Muka / DP Pembelian (akun 1122 / PEMBELIAN_AKUN_UANG_MUKA) yang tersedia untuk supplier.
     */
    public function getAvailableSupplierDpBalance(int $supplierId, ?int $excludeHutangId = null): float
    {
        if ($supplierId <= 0) {
            return 0.0;
        }

        $supplier = MstSupplier::find($supplierId);
        if (!$supplier) {
            return 0.0;
        }

        $akunUangMuka = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_UANG_MUKA', '1122');
        $coaIds = MstCoa::where('deleted_st', false)
            ->where('kode_akun', $akunUangMuka)
            ->pluck('coa_id');

        if ($coaIds->isEmpty()) {
            return 0.0;
        }

        $supplierName = trim((string) $supplier->supplier_nm);
        $supplierCode = trim((string) ($supplier->supplier_cd ?? ''));

        $dpDebetQuery = DB::table('dat_jurnal_dtl as jd')
            ->join('dat_jurnal_hdr as jh', 'jh.jurnal_id', '=', 'jd.jurnal_id')
            ->where('jd.deleted_st', false)
            ->where('jh.deleted_st', false)
            ->whereIn('jd.coa_id', $coaIds)
            ->where('jd.debet', '>', 0)
            ->where(function ($q) use ($supplierName, $supplierCode) {
                if ($supplierName !== '') {
                    $q->where('jd.keterangan', 'ilike', "%{$supplierName}%")
                      ->orWhere('jh.keterangan', 'ilike', "%{$supplierName}%");
                }
                if ($supplierCode !== '') {
                    $q->orWhere('jd.keterangan', 'ilike', "%{$supplierCode}%")
                      ->orWhere('jh.keterangan', 'ilike', "%{$supplierCode}%");
                }
                if ($supplierName !== '') {
                    $q->orWhere(function ($sub) use ($supplierName) {
                        $sub->where('jh.tipe_transaksi', 'KAS_KELUAR')
                            ->whereIn('jh.ref_id', function ($bkk) use ($supplierName) {
                                $bkk->select('bkk_id')
                                    ->from('dat_kas_keluar_hdr')
                                    ->where('deleted_st', false)
                                    ->whereRaw("COALESCE(status_cd, '') != ?", ['VOID'])
                                    ->where('penerima_nama', 'ilike', "%{$supplierName}%");
                            });
                    });
                }
            });

        $totalDpMasuk = (float) $dpDebetQuery->sum('jd.debet');

        $totalDpTerpakai = (float) DatHutangHdr::where('deleted_st', false)
            ->whereRaw("COALESCE(status_cd, '') != ?", ['DIBATALKAN'])
            ->where('supplier_id', $supplierId)
            ->when($excludeHutangId, fn ($q) => $q->where('hutang_id', '!=', $excludeHutangId))
            ->sum('uang_muka_nominal');

        return max(0.0, round($totalDpMasuk - $totalDpTerpakai, 2));
    }

    /**
     * Simpan file lampiran faktur ke disk public (hutang/lampiran) dan hapus file lama jika diganti.
     */
    protected function storeLampiranFile(?UploadedFile $file, ?string $oldPath = null): ?string
    {
        if (!$file) {
            return $oldPath;
        }

        $newPath = $file->store('hutang/lampiran', 'public');

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return $newPath;
    }

    /**
     * Tentukan path lampiran baru saat update draft:
     * - Jika ada file baru: simpan file baru dan hapus file lama.
     * - Jika tidak ada file baru dan flag remove_lampiran aktif: hapus file lama dan kembalikan null.
     * - Selain itu: pertahankan path lama.
     */
    protected function resolveUpdatedLampiranPath(?UploadedFile $file, ?string $oldPath, mixed $removeLampiran = false): ?string
    {
        if ($file) {
            return $this->storeLampiranFile($file, $oldPath);
        }

        $shouldRemove = filter_var($removeLampiran, FILTER_VALIDATE_BOOLEAN);
        if ($shouldRemove && $oldPath) {
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            return null;
        }

        return $shouldRemove ? null : $oldPath;
    }

    /**
     * Ringkasan Metrik Operasional Keuangan (AP Summary)
     */
    public function getSummaryMetrics(?User $user = null): array
    {
        $base = DatHutangHdr::where('deleted_st', false);
        $this->applyGudangScope($base, $user);

        $totalHutangAktif = (clone $base)
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->sum('sisa_hutang');

        $totalJatuhTempo = (clone $base)
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->where('tgl_jatuh_tempo', '<', now()->startOfDay())
            ->sum('sisa_hutang');

        $countJatuhTempo = (clone $base)
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->where('tgl_jatuh_tempo', '<', now()->startOfDay())
            ->count();

        $countBelumLunas = (clone $base)
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->count();

        $countDraft = (clone $base)->where('status_cd', 'DRAFT')->count();
        $countPosted = (clone $base)->where('status_cd', 'POSTED')->count();

        if ($user && !$user->isSuperAdmin()) {
            $allowedHutangIds = (clone $base)->pluck('hutang_id')->all();
            $totalBayarBulanIni = empty($allowedHutangIds)
                ? 0.0
                : (float) DB::table('dat_bayar_hutang_dtl as bdtl')
                    ->join('dat_bayar_hutang_hdr as bhdr', 'bhdr.bayar_id', '=', 'bdtl.bayar_id')
                    ->where('bdtl.deleted_st', false)
                    ->where('bhdr.deleted_st', false)
                    ->where('bhdr.status_cd', 'POSTED')
                    ->whereIn('bdtl.hutang_id', $allowedHutangIds)
                    ->whereBetween('bhdr.tgl_bayar', [now()->startOfMonth(), now()->endOfMonth()])
                    ->sum('bdtl.nominal_bayar');
        } else {
            $totalBayarBulanIni = DB::table('dat_bayar_hutang_hdr')
                ->where('deleted_st', false)
                ->where('status_cd', 'POSTED')
                ->whereBetween('tgl_bayar', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total_bayar');
        }

        return [
            'total_hutang_aktif'     => (float) $totalHutangAktif,
            'total_jatuh_tempo'      => (float) $totalJatuhTempo,
            'count_jatuh_tempo'      => $countJatuhTempo,
            'count_belum_lunas'      => $countBelumLunas,
            'count_draft'            => $countDraft,
            'count_posted'           => $countPosted,
            'total_bayar_bulan_ini'  => (float) $totalBayarBulanIni,
        ];
    }

    /**
     * Generate Nomor Faktur Pembelian / Hutang Baru (Format: 001/FP/{PABRIK}/{MM}/{YY})
     */
    public function generateHutangNo(?string $lokasiPabrik = 'MFI', ?string $tglTagihan = null): string
    {
        $date = $tglTagihan ? \Carbon\Carbon::parse($tglTagihan) : now();
        $mm = $date->format('m');
        $yy = $date->format('y');
        $pabrik = $this->normalizeLokasiPabrik($lokasiPabrik) ?? 'MFI';
        $suffix = "/FP/{$pabrik}/{$mm}/{$yy}";

        // Cek seluruh record termasuk yang deleted_st agar unique constraint hutang_no tidak bentrok
        $existing = DatHutangHdr::where('hutang_no', 'like', '%' . $suffix)
            ->pluck('hutang_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/FP\/' . preg_quote($pabrik, '/') . '\/' . $mm . '\/' . $yy . '$/i';

        foreach ($existing as $hutangNo) {
            if (preg_match($regex, trim((string) $hutangNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $exists = DatHutangHdr::where('hutang_no', $generated)->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Resolve kode pabrik ('MFI' / 'BMB') dari input eksplisit atau master gudang.
     */
    private function resolveLokasiPabrik(?string $explicitLokasi = null, ?int $gudangId = null): string
    {
        if (!empty($explicitLokasi)) {
            $norm = $this->normalizeLokasiPabrik($explicitLokasi);
            if ($norm) {
                return $norm;
            }
        }

        if ($gudangId) {
            $gudang = \App\Models\MasterData\MstGudang::find($gudangId);
            if ($gudang) {
                $haystack = strtoupper(($gudang->gudang_cd ?? '') . ' ' . ($gudang->gudang_nm ?? ''));
                if (str_contains($haystack, 'BMB') || str_contains($haystack, 'BAHTERA') || str_contains($haystack, 'TIMUR')) {
                    return 'BMB';
                }
            }
        }

        return 'MFI';
    }

    /**
     * Scope helper untuk Header Hutang aktif (tidak dihapus dan tidak dibatalkan)
     */
    protected function scopeActiveHutangHeader(Builder $query, ?int $excludeHutangId = null): Builder
    {
        return $query->where('deleted_st', false)
            ->whereRaw("COALESCE(status_cd, '') NOT IN ('DIBATALKAN', 'CANCELLED')")
            ->when($excludeHutangId, fn ($q) => $q->where('hutang_id', '!=', $excludeHutangId));
    }

    /**
     * Ambil daftar terima_id yang sudah masuk ke tagihan hutang aktif
     */
    protected function getBilledTerimaIds(?int $excludeHutangId = null): array
    {
        return DatHutangDtl::where('deleted_st', false)
            ->whereNotNull('terima_id')
            ->whereHas('header', function ($q) use ($excludeHutangId) {
                $this->scopeActiveHutangHeader($q, $excludeHutangId);
            })
            ->pluck('terima_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Periksa apakah sebuah GRN merupakan penerimaan pengganti retur (REPLACE) yang tagihan asalnya sudah difakturkan.
     * Mengembalikan info alasan non-billable jika tidak boleh ditagihkan ulang, atau null jika aman ditagihkan.
     */
    public function getReplacementGrnBillingInfo(
        DatTerimaHdr $terima,
        ?int $excludeHutangId = null,
        ?array $billedTerimaIds = null
    ): ?array {
        $terima->loadMissing(['retur', 'details.returDtl.header', 'po.details']);

        $billedTerimaIds ??= $this->getBilledTerimaIds($excludeHutangId);

        $activeDetails = $terima->details->filter(fn ($d) => !($d->deleted_st ?? false));
        $grnNettoQty = (float) $activeDetails->sum(fn ($d) => max(0, (float) $d->terima_qty - (float) ($d->reject_qty ?? 0)));

        $referencedReturs = collect();
        if (!empty($terima->retur_id) && $terima->retur) {
            $referencedReturs->push($terima->retur);
        }
        foreach ($activeDetails as $dtl) {
            if (!empty($dtl->returdtl_id) && $dtl->returDtl?->header) {
                $referencedReturs->push($dtl->returDtl->header);
            }
        }
        $referencedReturs = $referencedReturs
            ->filter(fn ($r) => $r && !($r->deleted_st ?? false) && strtoupper((string) ($r->status_cd ?? '')) !== 'CANCELLED')
            ->unique('retur_id')
            ->values();

        // Helper lokal untuk menghitung qty yang sudah ditagihkan pada PO tertentu
        $getPoBillingSnapshot = function (int $poId, ?string $poNo = null) use ($excludeHutangId): array {
            $poTerimaIds = DatTerimaHdr::where('deleted_st', false)
                ->where('po_id', $poId)
                ->pluck('terima_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $billedQty = 0.0;
            $hasBilledOnPo = false;

            if (!empty($poTerimaIds)) {
                $billedQty = (float) DatHutangDtl::where('deleted_st', false)
                    ->whereIn('terima_id', $poTerimaIds)
                    ->whereHas('header', function ($q) use ($excludeHutangId) {
                        $this->scopeActiveHutangHeader($q, $excludeHutangId);
                    })
                    ->sum('qty');
                $hasBilledOnPo = $billedQty > 0;
            }

            if (!$hasBilledOnPo && !empty($poNo)) {
                $hasBilledOnPo = DatHutangHdr::query()
                    ->where('po_no', $poNo)
                    ->tap(fn ($q) => $this->scopeActiveHutangHeader($q, $excludeHutangId))
                    ->exists();
            }

            return [
                'has_billed' => $hasBilledOnPo,
                'billed_qty' => $billedQty,
            ];
        };

        // 1. Cek referensi retur langsung (retur_id di header atau returdtl_id di detail)
        foreach ($referencedReturs as $retur) {
            $returNo = $retur->retur_no ?: ('#' . $retur->retur_id);
            $asalTerimaId = !empty($retur->terima_id) ? (int) $retur->terima_id : null;

            if ($asalTerimaId && in_array($asalTerimaId, $billedTerimaIds, true)) {
                return [
                    'is_non_billable' => true,
                    'retur_id'        => (int) $retur->retur_id,
                    'retur_no'        => $returNo,
                    'terima_asal_id'  => $asalTerimaId,
                    'reason'          => "GRN {$terima->terima_no} merupakan penerimaan pengganti retur ({$returNo}) yang tagihan asalnya sudah difakturkan, sehingga tidak dapat ditagihkan ulang.",
                ];
            }

            $poId = !empty($retur->po_id) ? (int) $retur->po_id : (!empty($terima->po_id) ? (int) $terima->po_id : null);
            if ($poId) {
                $po = $terima->po_id === $poId ? $terima->po : \App\Models\Gudang\DatPoHdr::with('details')->find($poId);
                $poNo = $po?->po_no;
                $pesanQty = $po ? (float) $po->details->filter(fn ($d) => !($d->deleted_st ?? false))->sum('pesan_qty') : 0.0;
                $poSnapshot = $getPoBillingSnapshot($poId, $poNo);

                if ($poSnapshot['has_billed'] && $pesanQty > 0 && ($poSnapshot['billed_qty'] + $grnNettoQty) > ($pesanQty + 0.0001)) {
                    return [
                        'is_non_billable' => true,
                        'retur_id'        => (int) $retur->retur_id,
                        'retur_no'        => $returNo,
                        'terima_asal_id'  => $asalTerimaId,
                        'reason'          => "GRN {$terima->terima_no} merupakan penerimaan pengganti retur ({$returNo}) pada PO {$poNo} yang tagihan asalnya sudah difakturkan, sehingga tidak dapat ditagihkan ulang.",
                    ];
                }
            }
        }

        // 2. Cek jalur PO tanpa retur_id/returdtl_id eksplisit: GRN menerima kuota sisa dari retur REPLACE aktif/selesai pada podtl_id
        if ($referencedReturs->isEmpty() && !empty($terima->po_id)) {
            $podtlIds = $activeDetails->pluck('podtl_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
            if (!empty($podtlIds)) {
                $replaceReturs = DatReturHdr::with('details')
                    ->where('deleted_st', false)
                    ->where('tindakan_cd', 'REPLACE')
                    ->where('status_cd', 'COMPLETED')
                    ->whereHas('details', function ($q) use ($podtlIds) {
                        $q->where('deleted_st', false)
                            ->whereIn('podtl_id', $podtlIds);
                    })
                    ->get();

                if ($replaceReturs->isNotEmpty()) {
                    $po = $terima->po;
                    $poNo = $po?->po_no;
                    $pesanQty = $po ? (float) $po->details->filter(fn ($d) => !($d->deleted_st ?? false))->sum('pesan_qty') : 0.0;
                    $poSnapshot = $getPoBillingSnapshot((int) $terima->po_id, $poNo);

                    if ($poSnapshot['has_billed'] && $pesanQty > 0 && ($poSnapshot['billed_qty'] + $grnNettoQty) > ($pesanQty + 0.0001)) {
                        $firstRetur = $replaceReturs->first();
                        $returNo = $firstRetur->retur_no ?: ('#' . $firstRetur->retur_id);

                        return [
                            'is_non_billable' => true,
                            'retur_id'        => (int) $firstRetur->retur_id,
                            'retur_no'        => $returNo,
                            'terima_asal_id'  => !empty($firstRetur->terima_id) ? (int) $firstRetur->terima_id : null,
                            'reason'          => "GRN {$terima->terima_no} merupakan penerimaan pengganti retur ({$returNo}) yang tagihan asalnya sudah difakturkan, sehingga tidak dapat ditagihkan ulang.",
                        ];
                    }
                }
            }
        }

        return null;
    }

    public function isReplacementGrnAlreadyBilled(DatTerimaHdr $terima, ?int $excludeHutangId = null): bool
    {
        return $this->getReplacementGrnBillingInfo($terima, $excludeHutangId) !== null;
    }

    /**
     * Kumpulkan terima_id dari GRN pengganti retur yang sudah tidak boleh ditagihkan lagi
     */
    protected function resolveNonBillableReplacementGrnIds(?int $excludeHutangId = null, ?array $billedTerimaIds = null): array
    {
        $billedTerimaIds ??= $this->getBilledTerimaIds($excludeHutangId);

        $replacePoIds = DatReturHdr::where('deleted_st', false)
            ->where('tindakan_cd', 'REPLACE')
            ->where('status_cd', 'COMPLETED')
            ->whereNotNull('po_id')
            ->pluck('po_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $candidates = DatTerimaHdr::with(['retur', 'details.returDtl.header', 'po.details'])
            ->where('deleted_st', false)
            ->where('status_cd', 'COMPLETED')
            ->when(!empty($billedTerimaIds), fn ($q) => $q->whereNotIn('terima_id', $billedTerimaIds))
            ->where(function ($q) use ($replacePoIds) {
                $q->whereNotNull('retur_id')
                    ->orWhereHas('details', function ($dq) {
                        $dq->where('deleted_st', false)
                            ->whereNotNull('returdtl_id');
                    })
                    ->when(!empty($replacePoIds), fn ($pq) => $pq->orWhereIn('po_id', $replacePoIds));
            })
            ->get();

        $nonBillableIds = [];
        foreach ($candidates as $grn) {
            if ($this->getReplacementGrnBillingInfo($grn, $excludeHutangId, $billedTerimaIds) !== null) {
                $nonBillableIds[] = (int) $grn->terima_id;
            }
        }

        return $nonBillableIds;
    }

    /**
     * Hitung rekap jumlah Penerimaan Barang (GRN) yang belum ditagihkan per supplier
     */
    public function getUnbilledSupplierSummary(?User $user = null): array
    {
        $allowedGudangIds = null;
        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                return [];
            }
        }

        $billedTerimaIds = $this->getBilledTerimaIds();
        $nonBillableIds = $this->resolveNonBillableReplacementGrnIds(null, $billedTerimaIds);
        $excludedIds = array_values(array_unique(array_merge($billedTerimaIds, $nonBillableIds)));

        return DatTerimaHdr::where('deleted_st', false)
            ->where('status_cd', 'COMPLETED')
            ->when($allowedGudangIds !== null, fn ($q) => $q->whereIn('gudang_id', $allowedGudangIds))
            ->when(!empty($excludedIds), fn ($q) => $q->whereNotIn('terima_id', $excludedIds))
            ->selectRaw('supplier_id, COUNT(*) as total_grn')
            ->groupBy('supplier_id')
            ->pluck('total_grn', 'supplier_id')
            ->toArray();
    }

    /**
     * Ambil daftar Penerimaan Barang (GRN) yang belum pernah ditagihkan ke Hutang
     */
    public function getUnbilledGrnList(?int $supplierId = null, ?int $excludeHutangId = null, ?User $user = null): array
    {
        $allowedGudangIds = null;
        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                return [];
            }
        }

        // Ambil terima_id yang sudah ada di dat_hutang_dtl aktif serta GRN pengganti retur yang tagihan asalnya sudah difakturkan
        $billedTerimaIds = $this->getBilledTerimaIds($excludeHutangId);
        $nonBillableIds = $this->resolveNonBillableReplacementGrnIds($excludeHutangId, $billedTerimaIds);
        $excludedIds = array_values(array_unique(array_merge($billedTerimaIds, $nonBillableIds)));

        $query = DatTerimaHdr::with([
            'supplier',
            'po.details.pajak',
            'qcInbound',
            'details.barang.satuanDasar',
            'details.poDetail.po',
            'details.poDetail.pajak'
        ])
            ->where('deleted_st', false)
            ->where('status_cd', 'COMPLETED')
            ->when($allowedGudangIds !== null, fn ($q) => $q->whereIn('gudang_id', $allowedGudangIds))
            ->when(!empty($excludedIds), fn ($q) => $q->whereNotIn('terima_id', $excludedIds));

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        $results = $query->orderBy('terima_tgl', 'desc')
            ->orderBy('terima_id', 'desc')
            ->take(50)
            ->get();

        return $results->map(function ($grn) {
            $grnArr = $grn->toArray();
            
            // Hitung akumulasi potongan level item agar tidak terpotong dua kali di level header
            $totalItemPotongan = 0;
            if (!empty($grnArr['details'])) {
                foreach ($grnArr['details'] as $dtl) {
                    $totalItemPotongan += (float)($dtl['potongan_nominal'] ?? 0);
                }
            }
            $grnArr['potongan_global'] = max(0, (float)($grn->potongan_nominal ?? 0) - $totalItemPotongan);

            $totalNettoKg = 0;

            if (!empty($grnArr['details'])) {
                // Konsolidasi baris GRN yang berasal dari item PO yang sama (misal 2x timbangan/palet)
                // agar di faktur tagihan menjadi 1 baris komoditas utuh dan tidak terkena selisih pembulatan desimal
                $groupedDetails = [];
                foreach ($grnArr['details'] as $dtl) {
                    $key = !empty($dtl['podtl_id']) 
                        ? ('po_' . $dtl['podtl_id']) 
                        : ('brg_' . $dtl['barang_id'] . '_' . ($dtl['harga_nominal'] ?? 0));
                    
                    if (!isset($groupedDetails[$key])) {
                        $groupedDetails[$key] = $dtl;
                        $groupedDetails[$key]['terimadtl_ids'] = [$dtl['terimadtl_id']];
                    } else {
                        $groupedDetails[$key]['terima_qty'] = (float)($groupedDetails[$key]['terima_qty'] ?? 0) + (float)($dtl['terima_qty'] ?? 0);
                        $groupedDetails[$key]['reject_qty'] = (float)($groupedDetails[$key]['reject_qty'] ?? 0) + (float)($dtl['reject_qty'] ?? 0);
                        $groupedDetails[$key]['terimadtl_ids'][] = $dtl['terimadtl_id'];
                    }
                }
                $consolidatedDetails = array_values($groupedDetails);
                $finalDetails = [];

                foreach ($consolidatedDetails as $idx => $dtl) {
                    $terimaQty = (float)($dtl['terima_qty'] ?? 0);
                    $rejectQty = (float)($dtl['reject_qty'] ?? 0);
                    $nettoQty = max(0, $terimaQty - $rejectQty);

                    // PO Details inheritance (harga, diskon, ppn_tipe dari PO wajib mewarisi jika barang dari PO)
                    $poDtl = $dtl['po_detail'] ?? null;
                    if (!$poDtl && $grn->po && $grn->po->details) {
                        $poDtl = $grn->po->details->firstWhere('barang_id', $dtl['barang_id']);
                    }

                    // 1. Harga Satuan (Utamakan kesepakatan komersial PO jika ada)
                    $harga = 0;
                    if (!empty($poDtl['harga_nominal']) && (float)$poDtl['harga_nominal'] > 0) {
                        $harga = (float)$poDtl['harga_nominal'];
                    } elseif (!empty($dtl['harga_nominal']) && (float)$dtl['harga_nominal'] > 0) {
                        $harga = (float)$dtl['harga_nominal'];
                    } elseif (!empty($dtl['barang']['harga_beli_standar'])) {
                        $harga = (float)$dtl['barang']['harga_beli_standar'];
                    }

                    // 2. Diskon Komersial (Utamakan dari PO jika ada, atau dari GRN)
                    $diskonPersen = 0;
                    $diskonNominalUnit = 0;
                    if (isset($poDtl['diskon_persen']) && (float)$poDtl['diskon_persen'] > 0) {
                        $diskonPersen = (float)$poDtl['diskon_persen'];
                    } elseif (isset($dtl['diskon_persen']) && (float)$dtl['diskon_persen'] > 0) {
                        $diskonPersen = (float)$dtl['diskon_persen'];
                    } elseif ($grn->po && (float)$grn->po->subtotal_bruto > 0 && (float)$grn->po->diskon_total > 0) {
                        $diskonPersen = round(((float)$grn->po->diskon_total / (float)$grn->po->subtotal_bruto) * 100, 2);
                    }

                    if (isset($poDtl['diskon_nominal']) && (float)$poDtl['diskon_nominal'] > 0) {
                        $diskonNominalUnit = (float)$poDtl['diskon_nominal'];
                    } elseif (isset($dtl['diskon_nominal']) && (float)$dtl['diskon_nominal'] > 0) {
                        $diskonNominalUnit = (float)$dtl['diskon_nominal'];
                    }

                    // 3. Potongan Mutu / Rafaksi Fisik
                    $potonganItem = (float)($dtl['potongan_nominal'] ?? 0);
                    if ($potonganItem <= 0 && !empty($poDtl['potongan_nominal'])) {
                        $poPesanQty = (float)($poDtl['pesan_qty'] ?? 0);
                        if ($poPesanQty > 0) {
                            $ratio = min(1, $nettoQty / $poPesanQty);
                            $potonganItem = round((float)$poDtl['potongan_nominal'] * $ratio, 2);
                        } else {
                            $potonganItem = (float)$poDtl['potongan_nominal'];
                        }
                    } elseif ($potonganItem <= 0 && $grn->po && (float)$grn->po->potongan_nominal > 0) {
                        $poTotalBruto = (float)($grn->po->subtotal_bruto ?? 0);
                        if ($poTotalBruto > 0) {
                            $itemBruto = $nettoQty * $harga;
                            $potonganItem = round(($itemBruto / $poTotalBruto) * (float)$grn->po->potongan_nominal, 2);
                        }
                    }

                    // 4. Perlakuan Pajak PPN (Utamakan dari PO: normalisasi PPN-11 / PPN_11 / PPN INCLUDE / Master Pajak)
                    $pajakId = $poDtl['pajak_id'] ?? null;
                    if (!$pajakId && $grn->po && $grn->po->details) {
                        $pajakId = $grn->po->details->pluck('pajak_id')->filter()->first();
                    }
                    $pajakObj = $poDtl['pajak'] ?? ($pajakId ? \App\Models\Master\MstPajak::find($pajakId) : null);
                    $taxTarif = (float)($poDtl['ppn_persen'] ?? ($pajakObj['tarif_persen'] ?? 0));
                    $taxSifat = $pajakObj['sifat_pajak'] ?? 'TAMBAH';
                    $taxCode = $pajakObj['pajak_cd'] ?? ($poDtl['ppn_tipe'] ?? null);

                    $rawPpn = !empty($poDtl['ppn_tipe']) ? $poDtl['ppn_tipe'] : ($dtl['ppn_tipe'] ?? 'NON_PPN');
                    $isInclude = false;
                    if (isset($poDtl['is_harga_termasuk_pajak'])) {
                        $isInclude = (bool)$poDtl['is_harga_termasuk_pajak'];
                    } elseif (isset($grn->po?->is_harga_termasuk_pajak)) {
                        $isInclude = (bool)$grn->po->is_harga_termasuk_pajak;
                    }
                    $poPpnNominal = (float)($poDtl['ppn_nominal'] ?? ($grn->po?->ppn_nominal ?? 0));

                    $cleanPpn = strtoupper(trim(str_replace(['-', ' '], '_', (string)$rawPpn)));
                    if ($pajakId) {
                        $ppnTipe = (string)$pajakId;
                    } elseif ($isInclude || $cleanPpn === 'PPN_INCLUDE' || $cleanPpn === 'INCLUDE') {
                        $ppnTipe = 'PPN_INCLUDE';
                    } elseif ($cleanPpn === 'PPN_11' || $cleanPpn === 'PPN11' || str_contains($cleanPpn, '11')) {
                        $ppnTipe = 'PPN_11';
                    } elseif ($taxTarif <= 0) {
                        $ppnTipe = 'NON_PPN';
                    } else {
                        $ppnTipe = $rawPpn ?: 'NON_PPN';
                    }

                    $subtotal = round($nettoQty * $harga, 2);

                    $diskonTotal = 0;
                    if ($diskonPersen > 0) {
                        $diskonTotal = round($subtotal * ($diskonPersen / 100), 2);
                    } elseif ($diskonNominalUnit > 0) {
                        $diskonTotal = round($nettoQty * $diskonNominalUnit, 2);
                        if ($subtotal > 0 && $diskonPersen <= 0) {
                            $diskonPersen = round(($diskonTotal / $subtotal) * 100, 2);
                        }
                    }

                    // Hitung DPP & PPN Nominal akurat (identik PoService)
                    $grossRow = max(0, $subtotal - $diskonTotal - $potonganItem);
                    $dpp = $grossRow;
                    $ppnNominal = 0;
                    if ($isInclude && $taxTarif > 0) {
                        if ($taxSifat === 'POTONG') {
                            $dpp = $grossRow;
                            $ppnNominal = round($dpp * ($taxTarif / 100), 4);
                        } else {
                            $effectiveRate = 1 + ($taxTarif / 100);
                            $dpp = round($grossRow / $effectiveRate, 4);
                            $ppnNominal = round($grossRow - $dpp, 4);
                        }
                    } elseif ($taxTarif > 0) {
                        $ppnNominal = round($dpp * ($taxTarif / 100), 4);
                    }

                    // Catat tonase jika satuan KG
                    $satuanCd = strtolower($dtl['barang']['satuan_dasar']['satuan_cd'] ?? 'kg');
                    if ($satuanCd === 'kg' || $satuanCd === 'kilogram') {
                        $totalNettoKg += $nettoQty;
                    }

                    $poNo = $poDtl['po']['po_no'] ?? ($grn->po?->po_no ?? null);

                    $dtlItem = $dtl;
                    $dtlItem['netto_qty'] = $nettoQty;
                    $dtlItem['harga_nominal'] = $harga;
                    $dtlItem['harga_satuan'] = $harga;
                    $dtlItem['diskon_persen'] = $diskonPersen;
                    $dtlItem['diskon_nominal'] = $diskonTotal;
                    $dtlItem['diskon_total'] = $diskonTotal;
                    $dtlItem['potongan_nominal'] = $potonganItem;
                    $dtlItem['ppn_tipe'] = $ppnTipe;
                    $dtlItem['pajak_id'] = $pajakId;
                    $dtlItem['pajak_cd'] = $taxCode;
                    $dtlItem['ppn_persen'] = $taxTarif;
                    $dtlItem['sifat_pajak'] = $taxSifat;
                    $dtlItem['is_harga_termasuk_pajak'] = $isInclude;
                    $dtlItem['ppn_total'] = $ppnNominal;
                    $dtlItem['po_no'] = $poNo;

                    $finalDetails[] = $dtlItem;
                }
                $grnArr['details'] = $finalDetails;
            }
            $firstPajakId = null;
            $hasAnyPajak = false;
            if (!empty($finalDetails)) {
                foreach ($finalDetails as $fd) {
                    if (!empty($fd['pajak_id'])) {
                        $firstPajakId = $fd['pajak_id'];
                        $hasAnyPajak = true;
                        break;
                    }
                }
            }
            if (!$firstPajakId && $grn->po?->details) {
                $firstPajakId = $grn->po->details->pluck('pajak_id')->filter()->first();
                if ($firstPajakId) {
                    $hasAnyPajak = true;
                }
            }

            $poDiskonPersen = 0;
            if ($grn->po && (float)$grn->po->subtotal_bruto > 0 && (float)$grn->po->diskon_total > 0) {
                $poDiskonPersen = round(((float)$grn->po->diskon_total / (float)$grn->po->subtotal_bruto) * 100, 2);
            } elseif (!empty($finalDetails)) {
                foreach ($finalDetails as $fd) {
                    if (!empty($fd['diskon_persen']) && (float)$fd['diskon_persen'] > 0) {
                        $poDiskonPersen = (float)$fd['diskon_persen'];
                        break;
                    }
                }
            }

            $grnArr['po_no'] = $grn->po?->po_no;
            $grnArr['surat_jalan_auto'] = $grn->suratjalan_no ?: ($grn->qcInbound?->surat_jalan_supplier ?: $grn->qcInbound?->nomor_do);
            $grnArr['has_po'] = !empty($grn->po_id);
            $grnArr['po_pajak_id'] = $firstPajakId ? (int)$firstPajakId : null;
            $grnArr['po_has_tax'] = $hasAnyPajak;
            $grnArr['po_is_harga_termasuk_pajak'] = (bool)($grn->po?->is_harga_termasuk_pajak ?? false);
            $grnArr['po_diskon_persen'] = $poDiskonPersen;
            $grnArr['po_potongan_nominal'] = (float)($grn->po?->potongan_nominal ?? 0);
            $grnArr['po_top_hari'] = $grn->po?->term_of_payment ?? null;
            $grnArr['total_netto_kg'] = $totalNettoKg;
            $grnArr['is_harga_termasuk_pajak'] = (bool)($grn->po?->is_harga_termasuk_pajak ?? false);
            return $grnArr;
        })->toArray();
    }

    /**
     * Dapatkan daftar Dokumen Retur Pembelian (Credit Note) supplier yang belum dipotongkan ke tagihan
     */
    public function getUncreditedReturList(?int $supplierId = null, ?int $excludeHutangId = null, ?User $user = null): array
    {
        if (!$supplierId) {
            return [];
        }

        $allowedGudangIds = null;
        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                return [];
            }
        }

        return \App\Models\Gudang\DatReturHdr::with(['details.barang.satuanDasar'])
            ->where('supplier_id', $supplierId)
            ->where('tindakan_cd', 'CREDIT_NOTE')
            ->where('status_cd', 'COMPLETED')
            ->when($allowedGudangIds !== null, fn ($q) => $q->whereIn('gudang_id', $allowedGudangIds))
            ->where(function ($q) use ($excludeHutangId) {
                $q->whereNull('hutang_id');
                if ($excludeHutangId) {
                    $q->orWhere('hutang_id', $excludeHutangId);
                }
            })
            ->where('deleted_st', false)
            ->orderBy('retur_tgl', 'desc')
            ->orderBy('retur_id', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'retur_id'      => $r->retur_id,
                    'retur_no'      => $r->retur_no,
                    'retur_tgl'     => $r->retur_tgl ? $r->retur_tgl->format('d/m/Y') : null,
                    'total_nominal' => (float)$r->total_nominal,
                    'alasan_txt'    => $r->alasan_txt,
                    'details'       => $r->details->map(function ($d) {
                        return [
                            'barang_nm'        => $d->barang?->barang_nm ?? 'Bahan Baku',
                            'batch_no'         => $d->batch_no,
                            'retur_qty'        => (float)$d->retur_qty,
                            'satuan'           => $d->barang?->satuanDasar?->satuan_nm ?? $d->satuan ?? 'KG',
                            'harga_satuan'     => (float)$d->harga_satuan,
                            'subtotal_nominal' => (float)$d->subtotal_nominal,
                            'alasan_reject'    => $d->alasan_reject,
                        ];
                    })->toArray(),
                ];
            })->toArray();
    }

    /**
     * Buat Tagihan Hutang Pembelian dari satu atau lebih Penerimaan Barang (GRN)
     */
    public function createFromGrn(array $payload, User $user): DatHutangHdr
    {
        return DB::transaction(function () use ($payload, $user) {
            $supplierId = (int) $payload['supplier_id'];
            $tglTagihan = $payload['tgl_tagihan'] ?? now()->toDateString();
            $this->periodeService->assertPeriodOpen($tglTagihan, 'pembuatan faktur pembelian');

            $tglTempo = $payload['tgl_jatuh_tempo'] ?? now()->addDays(14)->toDateString();
            $gudangId = !empty($payload['gudang_id']) ? (int) $payload['gudang_id'] : null;
            $noFakturSupp = !empty($payload['no_faktur_supplier']) ? trim((string) $payload['no_faktur_supplier']) : null;
            $this->assertUniqueSupplierInvoice($supplierId, $noFakturSupp);
            $poNo = $payload['po_no'] ?? null;
            $noSuratJalanSupp = $payload['no_surat_jalan_supplier'] ?? null;
            $noFakturPajak = $payload['no_faktur_pajak'] ?? null;
            $catatan = $payload['catatan'] ?? null;

            $items = $payload['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 item barang yang ditagihkan.");
            }

            $terimaIds = collect($items)
                ->pluck('terima_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if (!empty($terimaIds)) {
                $billedTerimaIds = $this->getBilledTerimaIds();
                $terimaRecords = DatTerimaHdr::with(['retur', 'details.returDtl.header', 'po.details'])
                    ->whereIn('terima_id', $terimaIds)
                    ->get();

                foreach ($terimaRecords as $terimaRecord) {
                    if (!$user->isSuperAdmin() && !$user->canAccessGudang($terimaRecord->gudang_id ? (int) $terimaRecord->gudang_id : null)) {
                        throw new Exception("Anda tidak memiliki hak akses ke gudang penerimaan {$terimaRecord->terima_no}.");
                    }
                    $replacementInfo = $this->getReplacementGrnBillingInfo($terimaRecord, null, $billedTerimaIds);
                    if ($replacementInfo !== null) {
                        throw new Exception($replacementInfo['reason']);
                    }
                }

                if (!$gudangId) {
                    $firstTerimaGudangId = $terimaRecords->pluck('gudang_id')->filter()->first();
                    if ($firstTerimaGudangId) {
                        $gudangId = (int) $firstTerimaGudangId;
                    }
                }
            }

            if (!$gudangId) {
                $gudangId = MstGudang::resolveDefaultGudangId($user);
            }

            if (!$user->isSuperAdmin() && !$user->canAccessGudang($gudangId)) {
                throw new Exception("Anda tidak memiliki hak akses untuk membuat faktur pada gudang yang dipilih.");
            }

            $lokasiPabrik = $this->resolveLokasiPabrik($payload['lokasi_pabrik'] ?? null, $gudangId);
            $hutangNo = $this->generateHutangNo($lokasiPabrik, $tglTagihan);

            $totalBruto = 0;
            $totalDiskon = 0;
            $totalPotonganItem = 0;
            $totalDpp = 0;
            $totalPpn = 0;
            $totalNetto = 0;

            $globalDiskonPersen = (float)($payload['diskon_persen'] ?? 0);
            $globalPotonganNominal = (float)($payload['total_potongan_item'] ?? ($payload['potongan_nominal'] ?? 0));

            // Normalisasi & kalkulasi seluruh baris item tagihan
            $processedItems = [];
            foreach ($items as $item) {
                $qty = (float)($item['qty'] ?? 0);
                $harga = (float)($item['harga_satuan'] ?? 0);
                $subtotal = $qty * $harga;
                $diskonPersen = (float)($item['diskon_persen'] ?? $globalDiskonPersen);
                $diskon = isset($item['diskon_nominal']) && (float)$item['diskon_nominal'] > 0
                    ? (float)$item['diskon_nominal']
                    : ($subtotal * ($diskonPersen / 100));
                $potongan = (float)($item['potongan_nominal'] ?? 0);
                $ppnTipe = $item['ppn_tipe'] ?? 'NON_PPN';
                
                $nilaiBersih = max(0, $subtotal - $diskon - $potongan);
                
                $isHeaderInc = !empty($payload['is_harga_termasuk_pajak']);
                $isRowInc = isset($item['is_harga_termasuk_pajak'])
                    ? filter_var($item['is_harga_termasuk_pajak'], FILTER_VALIDATE_BOOLEAN)
                    : $isHeaderInc;

                $headerPajakId = !empty($payload['pajak_id']) ? $payload['pajak_id'] : null;
                if ($headerPajakId === 'NON_PPN') {
                    $ppnTipe = 'NON_PPN';
                } elseif ($headerPajakId && (empty($ppnTipe) || $ppnTipe === 'NON_PPN')) {
                    $ppnTipe = $headerPajakId;
                }

                $cleanPpn = strtoupper(trim(str_replace(['-', ' '], '_', (string)$ppnTipe)));
                $isInc = ($isRowInc || $cleanPpn === 'PPN_INCLUDE' || $cleanPpn === 'INCLUDE');

                $pajakObj = null;
                if (is_numeric($ppnTipe)) {
                    $pajakObj = MstPajak::find((int)$ppnTipe);
                } elseif (!empty($ppnTipe) && $ppnTipe !== 'NON_PPN' && $ppnTipe !== 'PPN_11') {
                    $pajakObj = MstPajak::where('pajak_cd', $ppnTipe)->first();
                }
                $sifatPajak = $pajakObj ? $pajakObj->sifat_pajak : (str_contains(strtoupper((string)$ppnTipe), 'PPH') ? 'POTONG' : 'TAMBAH');
                $taxTarif = $pajakObj ? (float)$pajakObj->tarif_persen : (str_contains($cleanPpn, '11') ? 11.0 : 0.0);
                $rate = $taxTarif > 0 ? ($taxTarif / 100) : 0.11;

                if (isset($item['ppn_nominal']) && is_numeric($item['ppn_nominal'])) {
                    $ppn = max(0, (float)$item['ppn_nominal']);
                    $dpp = (isset($item['dpp_nominal']) && is_numeric($item['dpp_nominal']))
                        ? max(0, (float)$item['dpp_nominal'])
                        : ($isInc && $sifatPajak !== 'POTONG' ? max(0, $nilaiBersih - $ppn) : $nilaiBersih);
                    if ($isInc && $cleanPpn !== 'NON_PPN') {
                        $netto = $nilaiBersih;
                    } elseif ($sifatPajak === 'POTONG') {
                        $netto = max(0, $dpp - $ppn);
                    } else {
                        $netto = $dpp + $ppn;
                    }
                } elseif ($isInc && $cleanPpn !== 'NON_PPN' && ($taxTarif > 0 || $cleanPpn === 'PPN_11' || $cleanPpn === 'PPN11' || $sifatPajak === 'POTONG')) {
                    if ($sifatPajak === 'POTONG') {
                        $dpp = $nilaiBersih;
                        $ppn = round($dpp * $rate, 4);
                        $netto = $nilaiBersih;
                    } else {
                        $dpp = round($nilaiBersih / (1 + $rate), 4);
                        $ppn = round($nilaiBersih - $dpp, 4);
                        $netto = $nilaiBersih;
                    }
                } elseif ($cleanPpn === 'PPN_11' || $cleanPpn === 'PPN11' || $sifatPajak === 'POTONG' || $taxTarif > 0) {
                    $dpp = $nilaiBersih;
                    $ppn = round($dpp * $rate, 4);
                    $netto = ($sifatPajak === 'POTONG') ? max(0, $dpp - $ppn) : ($dpp + $ppn);
                } else {
                    $ppnTipe = 'NON_PPN';
                    $dpp = $nilaiBersih;
                    $ppn = 0;
                    $netto = $nilaiBersih;
                }

                $processedItems[] = [
                    'terima_id'        => $item['terima_id'] ?? null,
                    'terima_dtl_id'    => $item['terima_dtl_id'] ?? null,
                    'barang_id'        => $item['barang_id'] ?? null,
                    'pajak_id'         => $pajakObj?->pajak_id ?? (is_numeric($ppnTipe) ? (int)$ppnTipe : null),
                    'deskripsi'        => $item['deskripsi'] ?? 'Penerimaan Bahan Baku',
                    'qty'              => $qty,
                    'satuan'           => $item['satuan'] ?? 'KG',
                    'harga_satuan'     => $harga,
                    'subtotal'         => $subtotal,
                    'diskon_persen'    => $diskonPersen,
                    'diskon_nominal'   => $diskon,
                    'potongan_nominal' => $potongan,
                    'ppn_tipe'                => $ppnTipe,
                    'is_harga_termasuk_pajak' => (bool) $isInc,
                    'sifat_pajak'             => $sifatPajak,
                    'dpp_nominal'      => $dpp,
                    'ppn_nominal'      => $ppn,
                    'total_netto'      => $netto,
                    'catatan'          => $item['catatan'] ?? null,
                ];

                $totalBruto += $subtotal;
                $totalDiskon += $diskon;
                $totalPotonganItem += $potongan;
                $totalDpp += $dpp;
                $totalPpn += ($sifatPajak === 'POTONG' ? -$ppn : $ppn);
                $totalNetto += $netto;
            }

            $potonganRetur = 0;
            $returPphTotal = 0.0;
            $appliedReturIds = [];
            if (!empty($payload['retur_ids']) && is_array($payload['retur_ids'])) {
                $returRecords = \App\Models\Gudang\DatReturHdr::whereIn('retur_id', $payload['retur_ids'])
                    ->where('supplier_id', $supplierId)
                    ->where('tindakan_cd', 'CREDIT_NOTE')
                    ->where('status_cd', 'COMPLETED')
                    ->whereNull('hutang_id')
                    ->where('deleted_st', false)
                    ->lockForUpdate()
                    ->get();
                foreach ($returRecords as $ret) {
                    if (!$user->isSuperAdmin() && !$user->canAccessGudang($ret->gudang_id ? (int) $ret->gudang_id : null)) {
                        throw new Exception("Anda tidak memiliki hak akses ke gudang retur {$ret->retur_no}.");
                    }
                    $potonganRetur += (float)$ret->total_nominal;
                    $returPphTotal += (float) ($ret->pph_nominal ?? 0);
                    $appliedReturIds[] = $ret->retur_id;
                }
            } else {
                $potonganRetur = (float)($payload['total_potongan_retur'] ?? 0);
            }
            $biayaOngkir = (float)($payload['biaya_ongkir'] ?? 0);
            $tonaseKg = (float)($payload['tonase_kg'] ?? 0);
            $ongkirTarifPerKg = (float)($payload['ongkir_tarif_per_kg'] ?? 0);
            $uangMukaNominal = (float)($payload['uang_muka_nominal'] ?? 0);

            $pphPajakId = isset($payload['pph_pajak_id']) ? trim((string) $payload['pph_pajak_id']) : '';
            $pphPajakObj = null;
            if ($pphPajakId !== '' && is_numeric($pphPajakId)) {
                $pphPajakObj = MstPajak::find((int) $pphPajakId);
            }

            if ($pphPajakObj) {
                $pphJenis = $pphPajakObj->pajak_cd;
                $pphPersen = max(0, min(100, (float) $pphPajakObj->tarif_persen));
                $totalPph = $pphPersen > 0 ? round($totalDpp * ($pphPersen / 100), 2) : 0;
            } else {
                $pphJenis = !empty($payload['pph_jenis']) ? trim((string) $payload['pph_jenis']) : 'NON_PPH';
                $pphPersen = max(0, min(100, (float) ($payload['pph_persen'] ?? 0)));
                $totalPph = max(0, (float) ($payload['total_pph'] ?? 0));
                if ($pphPajakId === 'NON_PPH' || strtoupper($pphJenis) === 'NON_PPH') {
                    $pphJenis = 'NON_PPH';
                    $pphPersen = 0;
                    $totalPph = 0;
                } elseif ($totalPph <= 0 && $pphPersen > 0) {
                    $totalPph = round($totalDpp * ($pphPersen / 100), 2);
                }
            }

            $grossPph = $totalPph;
            $returPphApplied = $grossPph > 0 ? min($grossPph, round($returPphTotal, 2)) : 0.0;
            $totalPph = max(0.0, round($grossPph - $returPphApplied, 2));

            // Formula Grand Total Tagihan: Akumulasi Seluruh Netto Item - Potongan Retur Global + Biaya Ongkir - PPh Dipotong Bruto
            $totalNettoAkhir = max(0, round(($totalNetto - $potonganRetur) + $biayaOngkir - $grossPph, 2));

            // Perhitungan pelunasan dengan Uang Muka / Down Payment (DP)
            $totalDibayar = min($totalNettoAkhir, $uangMukaNominal);
            $sisaHutang = max(0, $totalNettoAkhir - $totalDibayar);
            $statusBayar = ($sisaHutang <= 0 && $totalNettoAkhir > 0) 
                ? 'LUNAS' 
                : (($totalDibayar > 0) ? 'SEBAGIAN' : 'BELUM_LUNAS');

            $lampiranPath = $this->storeLampiranFile($payload['lampiran_file'] ?? null);

            $isHeaderInclude = array_key_exists('is_harga_termasuk_pajak', $payload)
                ? filter_var($payload['is_harga_termasuk_pajak'], FILTER_VALIDATE_BOOLEAN)
                : collect($processedItems)->contains('is_harga_termasuk_pajak', true);

            $hdr = DatHutangHdr::create([
                'hutang_no'                => $hutangNo,
                'no_faktur_supplier'       => $noFakturSupp,
                'po_no'                    => $poNo,
                'no_surat_jalan_supplier'  => $noSuratJalanSupp,
                'no_faktur_pajak'          => $noFakturPajak,
                'supplier_id'              => $supplierId,
                'gudang_id'                => $gudangId,
                'tgl_tagihan'              => $tglTagihan,
                'tgl_jatuh_tempo'          => $tglTempo,
                'tipe_hutang'              => 'PEMBELIAN_GRN',
                'total_bruto'              => $totalBruto,
                'total_diskon'             => $totalDiskon,
                'total_potongan_item'      => $totalPotonganItem,
                'total_potongan_retur'     => $potonganRetur,
                'total_ppn'                => $totalPpn,
                'is_harga_termasuk_pajak'  => $isHeaderInclude,
                'pph_jenis'                => $pphJenis,
                'pph_persen'               => $pphPersen,
                'total_pph'                => $totalPph,
                'biaya_ongkir'             => $biayaOngkir,
                'tonase_kg'                => $tonaseKg,
                'ongkir_tarif_per_kg'      => $ongkirTarifPerKg,
                'uang_muka_nominal'        => $uangMukaNominal,
                'total_tagihan'            => $totalNettoAkhir,
                'total_dibayar'            => $totalDibayar,
                'sisa_hutang'              => $sisaHutang,
                'status_pembayaran'        => $statusBayar,
                'status_cd'                => 'DRAFT',
                'jurnal_id'                => null,
                'catatan'                  => $catatan,
                'lampiran_path'            => $lampiranPath,
                'created_by'               => $user->name ?? 'SYSTEM',
                'updated_by'               => $user->name ?? 'SYSTEM',
            ]);

            // Tautkan dokumen retur pembelian (Credit Note) yang dikompensasikan ke tagihan ini
            if (!empty($appliedReturIds)) {
                \App\Models\Gudang\DatReturHdr::whereIn('retur_id', $appliedReturIds)
                    ->update([
                        'hutang_id'  => $hdr->hutang_id,
                        'updated_by' => $user->name ?? 'SYSTEM',
                        'updated_at' => now(),
                    ]);

                $returService = app(\App\Services\Gudang\ReturPembelianService::class);
                foreach ($appliedReturIds as $rId) {
                    $returService->recordAuditLog(
                        (int) $rId,
                        'CLAIMED_TO_HUTANG',
                        $user,
                        ['hutang_id' => $hdr->hutang_id, 'hutang_no' => $hdr->hutang_no],
                        "Credit Note ditautkan ke faktur hutang {$hdr->hutang_no}."
                    );
                }
            }

            foreach ($processedItems as $pItem) {
                DatHutangDtl::create([
                    'hutang_id'        => $hdr->hutang_id,
                    'terima_id'        => $pItem['terima_id'],
                    'terima_dtl_id'    => $pItem['terima_dtl_id'],
                    'barang_id'        => $pItem['barang_id'],
                    'deskripsi'        => $pItem['deskripsi'],
                    'qty'              => $pItem['qty'],
                    'satuan'           => $pItem['satuan'],
                    'harga_satuan'     => $pItem['harga_satuan'],
                    'subtotal'         => $pItem['subtotal'],
                    'diskon_persen'    => $pItem['diskon_persen'],
                    'diskon_nominal'   => $pItem['diskon_nominal'],
                    'potongan_nominal' => $pItem['potongan_nominal'],
                    'ppn_tipe'                => $pItem['ppn_tipe'],
                    'is_harga_termasuk_pajak' => $pItem['is_harga_termasuk_pajak'],
                    'dpp_nominal'             => $pItem['dpp_nominal'],
                    'ppn_nominal'      => $pItem['ppn_nominal'],
                    'total_netto'      => $pItem['total_netto'],
                    'catatan'          => $pItem['catatan'],
                    'created_by'       => $user->name ?? 'SYSTEM',
                    'updated_by'       => $user->name ?? 'SYSTEM',
                ]);
            }

            $this->recordHutangAuditLog(
                $hdr,
                'CREATED',
                $user,
                [
                    [
                        'field' => 'total_tagihan',
                        'label' => 'Total Tagihan',
                        'old'   => '-',
                        'new'   => 'Rp ' . number_format((float) $hdr->total_tagihan, 0, ',', '.'),
                    ],
                ],
                'Faktur pembelian dibuat dari penerimaan barang (GRN).'
            );

            return $hdr;
        });
    }

    /**
     * Hasilkan preview baris jurnal majemuk Faktur Pembelian GRN
     * tanpa mencatat ke database jurnal terlebih dahulu.
     */
    public function previewJurnalFaktur(DatHutangHdr $hutang): array
    {
        $hutang->loadMissing(['supplier', 'details.barang.jenisBarang']);

        $suppName = $hutang->supplier?->supplier_nm ?? 'Supplier';

        if ($hutang->tipe_hutang === 'GAS_UTILITAS') {
            return $this->mapPreviewEntriesWithCoa(
                $this->buildTagihanGasJournalEntries($hutang, $suppName)
            );
        }

        $formatNum = function ($num, $maxDecimals = 2) {
            $num = (float) $num;
            if (floor($num) == $num) {
                return number_format($num, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($num, $maxDecimals, ',', '.'), '0'), ',');
        };

        $formatSatuan = function ($satuan) {
            $s = trim(strtolower($satuan ?? ''));
            if ($s === 'kilogram' || $s === 'kg') return 'kg';
            if ($s === 'gram' || $s === 'gr') return 'gr';
            if ($s === 'pieces' || $s === 'pcs') return 'pcs';
            if ($s === 'roll' || $s === 'rol') return 'roll';
            return !empty($satuan) ? $satuan : 'unit';
        };

        $akunPersediaanBaku = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PERSEDIAAN', '1150');
        $akunPersediaanPenolong = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PENOLONG', '1150');
        $akunHutang = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_HUTANG', '2100');
        $akunPpnMasukan = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPN_MASUKAN', '1130');
        $akunPph22 = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPH_22', '2107');
        $akunPph23 = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPH_23', '2105');
        $akunOngkir = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_ONGKIR', '6112');
        $akunUangMuka = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_UANG_MUKA', '1122');

        $jurnalEntries = [];

        $activeDetails = $hutang->details->where('deleted_st', false)->values();
        $potonganRetur = (float) $hutang->total_potongan_retur;
        $returHeaders = collect();
        $returDppBaku = 0.0;
        $returDppPenolong = 0.0;
        $returPpn = 0.0;
        $returPph = 0.0;
        $returPphJenis = null;
        $debetPphRetur = 0.0;
        $returScale = 0.0;
        $returRawNet = 0.0;

        $pphJenisHeaderUpper = strtoupper(trim((string) ($hutang->pph_jenis ?? '')));
        $hasInvoicePph = (round((float) ($hutang->total_pph ?? 0), 2) > 0)
            || ($pphJenisHeaderUpper !== '' && $pphJenisHeaderUpper !== 'NON_PPH' && (float) ($hutang->pph_persen ?? 0) > 0);

        if ($potonganRetur > 0) {
            $returHeaders = \App\Models\Gudang\DatReturHdr::with(['details.barang.jenisBarang'])
                ->where('hutang_id', $hutang->hutang_id)
                ->where('deleted_st', false)
                ->where('status_cd', '!=', 'CANCELLED')
                ->get();

            if ($returHeaders->isNotEmpty()) {
                foreach ($returHeaders as $retHdr) {
                    $returPpn += (float) ($retHdr->ppn_nominal ?? 0);
                    $retHdrPph = (float) ($retHdr->pph_nominal ?? 0);
                    if ($retHdrPph > 0) {
                        $returPph += $retHdrPph;
                        if (!$returPphJenis && !empty($retHdr->pph_jenis)) {
                            $returPphJenis = $retHdr->pph_jenis;
                        }
                    }
                    foreach ($retHdr->details->where('deleted_st', false) as $rdtl) {
                        $dppDtl = (float) ($rdtl->dpp_nominal ?? 0) > 0
                            ? (float) $rdtl->dpp_nominal
                            : ((float) $rdtl->retur_qty * (float) $rdtl->harga_satuan);

                        $barangObj = $rdtl->barang;
                        $isPenolong = false;
                        if ($barangObj && $barangObj->jenisBarang) {
                            $jenisCd = strtoupper($barangObj->jenisBarang->jenis_barang_cd ?? '');
                            $isPenolong = in_array($jenisCd, ['BP', 'PACK', 'SUPP']);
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
                }

                $returRawNet = $returDppBaku + $returDppPenolong + $returPpn - $returPph;
                if ($returRawNet > 0) {
                    $returScale = round($potonganRetur, 2) / $returRawNet;
                    if ($hasInvoicePph && $returPph > 0) {
                        $debetPphRetur = round($returPph * $returScale, 2);
                    }
                }
            }
        }

        $totalPphHeader = round((float) ($hutang->total_pph ?? 0) + $debetPphRetur, 2);

        $firstKeteranganItem = null;
        $firstNamaBarang = null;
        $firstSatuanStr = '';
        $daftarRingkasanItem = [];
        $totalPpnMasukan = 0.0;
        $resolvedAkunPpnMasukan = null;
        $totalNettoItems = 0.0;

        foreach ($activeDetails as $idx => $item) {
            $qty = (float) $item->qty;
            $harga = (float) $item->harga_satuan;
            $dppItem = (float) $item->dpp_nominal;
            $ppn = (float) $item->ppn_nominal;
            $totalHutangItem = (float) $item->total_netto;
            $totalNettoItems += $totalHutangItem;
            $ppnTipe = $item->ppn_tipe ?? 'NON_PPN';

            $qtyStr = $formatNum($qty, 2);
            $satuanStr = $formatSatuan($item->satuan ?? '');
            $hargaStr = $formatNum($harga, 2);

            $namaBarang = trim((string) $item->deskripsi);
            $namaBarang = trim(preg_replace('/\s*\(GRN:?[^)]*\)/i', '', $namaBarang));
            if (empty($namaBarang) && $item->barang) {
                $namaBarang = $item->barang->barang_nm ?? 'Bahan Baku';
            }
            if (empty($namaBarang)) {
                $namaBarang = 'Bahan Baku';
            }
            $ringkasanItem = trim("{$qtyStr} {$satuanStr} {$namaBarang} @{$hargaStr}");
            $daftarRingkasanItem[] = preg_replace('/\s+/', ' ', $ringkasanItem) ?? $ringkasanItem;

            $keteranganItem = $this->pengaturanJurnalService->renderTemplate(
                'PEMBELIAN_TEMPLATE_KET',
                '{supplier} - {qty} {satuan} {nama_barang} @{harga}',
                [
                    'supplier'    => $suppName,
                    'qty'         => $qtyStr,
                    'satuan'      => $satuanStr,
                    'nama_barang' => $namaBarang,
                    'harga'       => $hargaStr,
                    'no_faktur'   => $hutang->no_faktur_supplier ?? '-',
                ]
            );

            if ($idx === 0) {
                $firstKeteranganItem = $keteranganItem;
                $firstNamaBarang = $namaBarang;
                $firstSatuanStr = $satuanStr;
            }

            $barangObj = $item->barang;
            $isPenolong = false;
            if ($barangObj && $barangObj->jenisBarang) {
                $jenisCd = strtoupper($barangObj->jenisBarang->jenis_barang_cd ?? '');
                $isPenolong = in_array($jenisCd, ['BP', 'PACK', 'SUPP']);
            } else {
                $descLower = strtolower($namaBarang);
                $isPenolong = str_contains($descLower, 'karton') || str_contains($descLower, 'plastik') || str_contains($descLower, 'bumbu') || str_contains($descLower, 'minyak') || str_contains($descLower, 'dus') || str_contains($descLower, 'lakban');
            }

            $akunPersediaanItem = $isPenolong ? $akunPersediaanPenolong : $akunPersediaanBaku;

            // 1. (Debet) Persediaan Bahan Baku atau Bahan Penolong & Kemasan
            if ($dppItem > 0) {
                $jurnalEntries[] = [
                    'slip_key'   => $akunPersediaanItem === $akunPersediaanPenolong ? 'PEMBELIAN_AKUN_PENOLONG' : 'PEMBELIAN_AKUN_PERSEDIAAN',
                    'kode_akun'  => $akunPersediaanItem,
                    'debet'      => $dppItem,
                    'kredit'     => 0,
                    'keterangan' => $keteranganItem,
                ];
            }

            // 2. Pajak: (Debet) PPN Masukan atau (Kredit) Hutang Pajak PPh
            if ($ppn > 0) {
                $pajakObj = null;
                if (is_numeric($ppnTipe)) {
                    $pajakObj = MstPajak::with('coaPembelian')->find((int) $ppnTipe);
                } elseif (!empty($ppnTipe) && $ppnTipe !== 'NON_PPN' && $ppnTipe !== 'PPN_11' && $ppnTipe !== 'PPN_INCLUDE') {
                    $pajakObj = MstPajak::with('coaPembelian')->where('pajak_cd', $ppnTipe)->first();
                }

                $itemSifat = $pajakObj ? $pajakObj->sifat_pajak : (str_contains(strtoupper((string) $ppnTipe), 'PPH') ? 'POTONG' : 'TAMBAH');

                if ($itemSifat === 'POTONG') {
                    $pajakCoaKode = $pajakObj?->coaPembelian?->kode_akun ?? $pajakObj?->coa?->kode_akun;
                    if (!$pajakCoaKode) {
                        $cdUpper = strtoupper((string) ($pajakObj?->pajak_cd ?? $ppnTipe));
                        if (str_contains($cdUpper, '22')) {
                            $pajakCoaKode = $akunPph22;
                        } elseif (str_contains($cdUpper, '23')) {
                            $pajakCoaKode = $akunPph23;
                        } else {
                            $pajakCoaKode = $akunPph22;
                        }
                    }

                    $jurnalEntries[] = [
                        'slip_key'   => 'PEMBELIAN_AKUN_PPH_22',
                        'kode_akun'  => $pajakCoaKode,
                        'debet'      => 0,
                        'kredit'     => $ppn,
                        'keterangan' => $keteranganItem,
                    ];
                } else {
                    $pajakCoaKode = $pajakObj?->coaPembelian?->kode_akun ?? $pajakObj?->coa?->kode_akun ?? $akunPpnMasukan;
                    if ($resolvedAkunPpnMasukan === null && !empty($pajakCoaKode)) {
                        $resolvedAkunPpnMasukan = $pajakCoaKode;
                    }
                    $totalPpnMasukan += $ppn;
                }
            }
        }

        $noFakturSupp = $hutang->no_faktur_supplier ?: $hutang->hutang_no;

        if ($activeDetails->count() === 1 && $firstKeteranganItem !== null) {
            $ketFakturUtama = $firstKeteranganItem;
        } elseif ($activeDetails->count() > 1) {
            $defaultTemplateKet = '{supplier} - {qty} {satuan} {nama_barang} @{harga}';
            $templateKet = $this->pengaturanJurnalService->getTemplate(
                'PEMBELIAN_TEMPLATE_KET',
                $defaultTemplateKet
            );
            $hasNoFaktur = str_contains($templateKet, '{no_faktur}');
            $hasItemPlaceholder = str_contains($templateKet, '{nama_barang}') || str_contains($templateKet, '{harga}');

            if ($hasNoFaktur && !$hasItemPlaceholder) {
                $totalQtyFaktur = (float) $activeDetails->sum('qty');
                $ketFakturUtama = $this->pengaturanJurnalService->renderTemplate(
                    'PEMBELIAN_TEMPLATE_KET',
                    $defaultTemplateKet,
                    [
                        'supplier'    => $suppName,
                        'qty'         => $formatNum($totalQtyFaktur, 2),
                        'satuan'      => $firstSatuanStr,
                        'nama_barang' => $firstNamaBarang ?? 'Bahan Baku',
                        'harga'       => '',
                        'no_faktur'   => $hutang->no_faktur_supplier ?? '-',
                    ]
                );
                $ketFakturUtama = preg_replace('/\s*@\s*$/', '', $ketFakturUtama) ?? $ketFakturUtama;
            } else {
                $itemCount = count($daftarRingkasanItem);
                if ($itemCount === 0) {
                    $joinedItems = $firstNamaBarang ?? 'Bahan Baku';
                } elseif ($itemCount <= 3) {
                    $joinedItems = implode(', ', $daftarRingkasanItem);
                } else {
                    $sisa = $itemCount - 3;
                    $joinedItems = implode(', ', array_slice($daftarRingkasanItem, 0, 3)) . " (+{$sisa} item lainnya)";
                }

                $ketFakturUtama = "{$suppName} - {$joinedItems}";
            }
        } else {
            $ketFakturUtama = "Faktur Pembelian {$noFakturSupp} - {$suppName}";
        }

        // 2b. (Debet) PPN Masukan total per faktur
        $totalPpnMasukan = round($totalPpnMasukan, 2);
        if ($totalPpnMasukan > 0) {
            $jurnalEntries[] = [
                'slip_key'   => 'PEMBELIAN_AKUN_PPN_MASUKAN',
                'kode_akun'  => $resolvedAkunPpnMasukan ?: $akunPpnMasukan,
                'debet'      => $totalPpnMasukan,
                'kredit'     => 0,
                'keterangan' => $ketFakturUtama,
            ];
        }

        // 3. (Kredit) Hutang Usaha total per faktur (dikurangi PPh header jika ada)
        $totalKreditHutang = round(max(0, $totalNettoItems - $totalPphHeader), 2);
        if ($totalKreditHutang > 0) {
            $jurnalEntries[] = [
                'slip_key'   => 'PEMBELIAN_AKUN_HUTANG',
                'kode_akun'  => $akunHutang,
                'debet'      => 0,
                'kredit'     => $totalKreditHutang,
                'keterangan' => $ketFakturUtama,
            ];
        }

        // 3b. (Kredit) Hutang PPh Header jika ada pemotongan PPh atas faktur GRN
        if ($totalPphHeader > 0) {
            $akunPphHeader = $this->resolvePphCoaKode($hutang->pph_jenis ?? null, $akunPph22, $akunPph23);

            $jurnalEntries[] = [
                'slip_key'   => 'PEMBELIAN_AKUN_PPH_22',
                'kode_akun'  => $akunPphHeader,
                'debet'      => 0,
                'kredit'     => $totalPphHeader,
                'keterangan' => $ketFakturUtama,
            ];
        }

        // 4. Penyesuaian Potongan Retur Global (jika ada)
        if ($potonganRetur > 0) {
            $jurnalEntries[] = [
                'slip_key'   => 'PEMBELIAN_AKUN_HUTANG',
                'kode_akun'  => $akunHutang,
                'debet'      => $potonganRetur,
                'kredit'     => 0,
                'keterangan' => $ketFakturUtama,
            ];

            if ($returHeaders->isNotEmpty()) {
                if ($returRawNet > 0) {
                    $targetTotal = round($potonganRetur, 2);
                    $scale = $returScale;
                    $debetPph = $debetPphRetur;
                    $totalTargetKredit = round($targetTotal + $debetPph, 2);

                    $kreditPpn = $returPpn > 0 ? round($returPpn * $scale, 2) : 0.0;
                    $kreditPenolong = $returDppPenolong > 0 ? round($returDppPenolong * $scale, 2) : 0.0;
                    $kreditBaku = round($totalTargetKredit - $kreditPpn - $kreditPenolong, 2);

                    if ($kreditBaku < 0) {
                        $kreditPenolong = max(0.0, round($totalTargetKredit - $kreditPpn, 2));
                        $kreditBaku = 0.0;
                    }

                    if ($debetPph > 0) {
                        $akunPphRetur = $this->resolvePphCoaKode($returPphJenis ?? ($hutang->pph_jenis ?? null), $akunPph22, $akunPph23);
                        $jurnalEntries[] = [
                            'slip_key'   => 'PEMBELIAN_AKUN_PPH_22',
                            'kode_akun'  => $akunPphRetur,
                            'debet'      => $debetPph,
                            'kredit'     => 0,
                            'keterangan' => $ketFakturUtama,
                        ];
                    }

                    if ($kreditBaku > 0) {
                        $jurnalEntries[] = [
                            'slip_key'   => 'PEMBELIAN_AKUN_PERSEDIAAN',
                            'kode_akun'  => $akunPersediaanBaku,
                            'debet'      => 0,
                            'kredit'     => $kreditBaku,
                            'keterangan' => $ketFakturUtama,
                        ];
                    }
                    if ($kreditPenolong > 0) {
                        $jurnalEntries[] = [
                            'slip_key'   => 'PEMBELIAN_AKUN_PENOLONG',
                            'kode_akun'  => $akunPersediaanPenolong,
                            'debet'      => 0,
                            'kredit'     => $kreditPenolong,
                            'keterangan' => $ketFakturUtama,
                        ];
                    }
                    if ($kreditPpn > 0) {
                        $jurnalEntries[] = [
                            'slip_key'   => 'PEMBELIAN_AKUN_PPN_MASUKAN',
                            'kode_akun'  => $akunPpnMasukan,
                            'debet'      => 0,
                            'kredit'     => $kreditPpn,
                            'keterangan' => $ketFakturUtama,
                        ];
                    }
                } else {
                    $jurnalEntries[] = [
                        'slip_key'   => 'PEMBELIAN_AKUN_PERSEDIAAN',
                        'kode_akun'  => $akunPersediaanBaku,
                        'debet'      => 0,
                        'kredit'     => $potonganRetur,
                        'keterangan' => $ketFakturUtama,
                    ];
                }
            } else {
                $jurnalEntries[] = [
                    'slip_key'   => 'PEMBELIAN_AKUN_PERSEDIAAN',
                    'kode_akun'  => $akunPersediaanBaku,
                    'debet'      => 0,
                    'kredit'     => $potonganRetur,
                    'keterangan' => $ketFakturUtama,
                ];
            }
        }

        // 5. Penyesuaian Ongkos Angkut / Ekspedisi Pembelian (jika ada)
        $biayaOngkir = (float) $hutang->biaya_ongkir;
        if ($biayaOngkir > 0) {
            $jurnalEntries[] = [
                'slip_key'   => 'PEMBELIAN_AKUN_ONGKIR',
                'kode_akun'  => $akunOngkir,
                'debet'      => $biayaOngkir,
                'kredit'     => 0,
                'keterangan' => $ketFakturUtama,
            ];
            $jurnalEntries[] = [
                'slip_key'   => 'PEMBELIAN_AKUN_HUTANG',
                'kode_akun'  => $akunHutang,
                'debet'      => 0,
                'kredit'     => $biayaOngkir,
                'keterangan' => $ketFakturUtama,
            ];
        }

        // 6. Penyesuaian Uang Muka / Down Payment (DP) yang telah dibayarkan
        $uangMukaNominal = (float) $hutang->uang_muka_nominal;
        $dpTerpakai = min((float) $hutang->total_tagihan, $uangMukaNominal);
        if ($uangMukaNominal > 0 && $dpTerpakai > 0) {
            $jurnalEntries[] = [
                'slip_key'   => 'PEMBELIAN_AKUN_HUTANG',
                'kode_akun'  => $akunHutang,
                'debet'      => $dpTerpakai,
                'kredit'     => 0,
                'keterangan' => $ketFakturUtama,
            ];
            $jurnalEntries[] = [
                'slip_key'   => 'PEMBELIAN_AKUN_UANG_MUKA',
                'kode_akun'  => $akunUangMuka,
                'debet'      => 0,
                'kredit'     => $dpTerpakai,
                'keterangan' => $ketFakturUtama,
            ];
        }

        $urutanMap = MstPengaturanJurnal::active()
            ->where('grup', 'PEMBELIAN')
            ->pluck('urutan', 'kunci')
            ->map(fn ($v) => (int) $v)
            ->all();

        $indexedEntries = [];
        foreach (array_values($jurnalEntries) as $origIdx => $entry) {
            $slipKey = $entry['slip_key'] ?? null;
            $urutan = ($slipKey !== null && isset($urutanMap[$slipKey]))
                ? (int) $urutanMap[$slipKey]
                : 9999;
            $indexedEntries[] = [
                'urutan'   => $urutan,
                'orig_idx' => $origIdx,
                'entry'    => $entry,
            ];
        }

        usort($indexedEntries, function (array $a, array $b) {
            if ($a['urutan'] !== $b['urutan']) {
                return $a['urutan'] <=> $b['urutan'];
            }
            return $a['orig_idx'] <=> $b['orig_idx'];
        });

        $jurnalEntries = array_map(function (array $item) {
            $entry = $item['entry'];
            unset($entry['slip_key']);
            return $entry;
        }, $indexedEntries);

        return $this->mapPreviewEntriesWithCoa($jurnalEntries, $akunHutang);
    }

    /**
     * Susun baris jurnal rekonsiliasi Tagihan Gas Utilitas untuk preview & posting.
     */
    private function buildTagihanGasJournalEntries(DatHutangHdr $hutang, string $suppName): array
    {
        $periodeBulan = $hutang->periode_bulan ?: ($hutang->tgl_tagihan ? $hutang->tgl_tagihan->format('Y-m') : date('Y-m'));
        $lokasiPabrik = $this->normalizeLokasiPabrik($hutang->lokasi_pabrik) ?? 'MFI';

        $gasSummary = $this->getGasUsageSummary($periodeBulan, $lokasiPabrik);
        $totalEstimasiAkrual = (float) ($gasSummary['estimasi_biaya'] ?? 0);

        $dppBruto = (float) $hutang->total_bruto;
        $totalDiskon = (float) ($hutang->total_diskon ?? 0);
        $totalPotongan = (float) ($hutang->total_potongan_item ?? 0);
        $dppNeto = max(0, round($dppBruto - $totalDiskon - $totalPotongan, 2));
        $ppnVendor = round((float) $hutang->total_ppn, 2);
        $pphVendor = round((float) ($hutang->total_pph ?? 0), 2);
        $biayaOngkir = round((float) ($hutang->biaya_ongkir ?? 0), 2);
        $totalTagihan = round((float) $hutang->total_tagihan, 2);
        $selisihDpp = round($dppNeto - $totalEstimasiAkrual, 2);
        $noFakturSupp = $hutang->no_faktur_supplier ?: $hutang->hutang_no;

        $akunAkrual = $this->pengaturanJurnalService->getCoaKode(
            'PEMBELIAN_AKUN_AKRUAL_GAS',
            $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_GAS', '2100')
        );
        $akunHutang = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_HUTANG', '2100');
        $akunPpnDefault = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPN_MASUKAN', '1130');
        $akunSelisih = $this->pengaturanJurnalService->getCoaKode('UTILITAS_AKUN_SELISIH_GAS', '5102');
        $akunOngkir = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_ONGKIR', '6112');
        $akunPph22 = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPH_22', '2107');
        $akunPph23 = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPH_23', '2105');

        $akunPpn = $akunPpnDefault;
        $mainDtl = $hutang->details()->where('satuan', '!=', 'REKAP')->first() ?? $hutang->details->first();
        $ppnTipeDtl = $mainDtl?->ppn_tipe;
        if (!empty($ppnTipeDtl) && is_numeric($ppnTipeDtl)) {
            $ppnPajakObj = MstPajak::with('coaPembelian')->find((int) $ppnTipeDtl);
            $coaPpnMaster = $ppnPajakObj?->coaPembelian?->kode_akun
                ?? ($ppnPajakObj?->coa_id ? MstCoa::where('coa_id', $ppnPajakObj->coa_id)->value('kode_akun') : null);
            if ($coaPpnMaster) {
                $akunPpn = $coaPpnMaster;
            }
        }

        $akunPph = $this->resolvePphCoaKode($hutang->pph_jenis ?? null, $akunPph22, $akunPph23);
        $gasContext = $this->pengaturanJurnalService->renderTemplate(
            'UTILITAS_GAS_TEMPLATE_KET',
            '{periode} ({pabrik}) - {no_faktur} - {supplier}',
            [
                'periode'   => $periodeBulan,
                'pabrik'    => $lokasiPabrik,
                'no_faktur' => $noFakturSupp,
                'supplier'  => $suppName,
            ]
        );

        $jurnalEntries = [];

        if ($totalEstimasiAkrual > 0) {
            $jurnalEntries[] = [
                'kode_akun'  => $akunAkrual,
                'debet'      => round($totalEstimasiAkrual, 2),
                'kredit'     => 0,
                'keterangan' => $gasContext,
            ];

            if ($selisihDpp > 0) {
                $jurnalEntries[] = [
                    'kode_akun'  => $akunSelisih,
                    'debet'      => round(abs($selisihDpp), 2),
                    'kredit'     => 0,
                    'keterangan' => $gasContext,
                ];
            } elseif ($selisihDpp < 0) {
                $jurnalEntries[] = [
                    'kode_akun'  => $akunSelisih,
                    'debet'      => 0,
                    'kredit'     => round(abs($selisihDpp), 2),
                    'keterangan' => $gasContext,
                ];
            }
        } elseif ($dppNeto > 0) {
            $jurnalEntries[] = [
                'kode_akun'  => $akunSelisih,
                'debet'      => round($dppNeto, 2),
                'kredit'     => 0,
                'keterangan' => $gasContext,
            ];
        }

        if ($ppnVendor > 0) {
            $jurnalEntries[] = [
                'kode_akun'  => $akunPpn,
                'debet'      => round($ppnVendor, 2),
                'kredit'     => 0,
                'keterangan' => $gasContext,
            ];
        }

        if ($biayaOngkir > 0) {
            $jurnalEntries[] = [
                'kode_akun'  => $akunOngkir,
                'debet'      => round($biayaOngkir, 2),
                'kredit'     => 0,
                'keterangan' => $gasContext,
            ];
        }

        if ($pphVendor > 0) {
            $jurnalEntries[] = [
                'kode_akun'  => $akunPph,
                'debet'      => 0,
                'kredit'     => round($pphVendor, 2),
                'keterangan' => $gasContext,
            ];
        }

        if ($totalTagihan > 0) {
            $jurnalEntries[] = [
                'kode_akun'  => $akunHutang,
                'debet'      => 0,
                'kredit'     => round($totalTagihan, 2),
                'keterangan' => $gasContext,
            ];
        }

        return $jurnalEntries;
    }

    /**
     * Resolve kode akun COA Hutang PPh berdasarkan pph_jenis (Master Pajak / Pengaturan Jurnal).
     */
    private function resolvePphCoaKode(?string $pphJenis, string $akunPph22, string $akunPph23): string
    {
        $pphJenisUpper = strtoupper(trim((string) ($pphJenis ?? '')));
        $akunPph = $akunPph23;

        if (!empty($pphJenis) && !in_array($pphJenisUpper, ['NON_PPH', 'MANUAL'], true)) {
            $pphPajakObj = MstPajak::with('coaPembelian')->where('pajak_cd', $pphJenis)->first();
            $coaPphMaster = $pphPajakObj?->coaPembelian?->kode_akun
                ?? ($pphPajakObj?->coa_id ? MstCoa::where('coa_id', $pphPajakObj->coa_id)->value('kode_akun') : null);
            // Pengaman: akun 2106 adalah Uang Muka Penjualan, jangan pernah pakai 2106 untuk PPh Pembelian
            if ($coaPphMaster && $coaPphMaster !== '2106') {
                return $coaPphMaster;
            }
        }

        if (str_contains($pphJenisUpper, '22')) {
            $akunPph = ($akunPph22 !== '' && $akunPph22 !== '2106') ? $akunPph22 : '2107';
        } elseif (str_contains($pphJenisUpper, '21')) {
            $akunPph = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPH_21', $akunPph23);
        } elseif (str_contains($pphJenisUpper, '4_2') || str_contains($pphJenisUpper, '4(2)')) {
            $akunPph = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPH_4_2', $akunPph23);
        }

        return $akunPph;
    }

    /**
     * Lengkapi baris preview jurnal dengan coa_id dan nama_akun dari master COA.
     */
    private function mapPreviewEntriesWithCoa(array $jurnalEntries, ?string $akunHutang = null): array
    {
        $kodeAkunList = collect($jurnalEntries)->pluck('kode_akun')->filter()->unique()->values()->all();
        $coaMap = !empty($kodeAkunList)
            ? MstCoa::whereIn('kode_akun', $kodeAkunList)->get()->keyBy('kode_akun')
            : collect();

        $mapped = array_values(array_map(function ($entry) use ($coaMap) {
            $coa = $coaMap->get($entry['kode_akun']);
            return [
                'coa_id'     => $coa?->coa_id,
                'kode_akun'  => $entry['kode_akun'],
                'nama_akun'  => $coa?->nama_akun ?? '-',
                'debet'      => (float) round((float) $entry['debet'], 0),
                'kredit'     => (float) round((float) $entry['kredit'], 0),
                'keterangan' => $entry['keterangan'],
            ];
        }, $jurnalEntries));

        $totalDebet = 0;
        $totalKredit = 0;
        foreach ($mapped as $row) {
            $totalDebet += (int) round($row['debet']);
            $totalKredit += (int) round($row['kredit']);
        }

        $diff = $totalDebet - $totalKredit;
        if ($diff !== 0 && !empty($mapped)) {
            $hutangKode = $akunHutang ?: $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_HUTANG', '2100');

            $targetHutangIdx = null;
            $maxHutangKredit = -1;
            $largestKreditIdx = null;
            $maxKredit = -1;
            $largestDebetIdx = null;
            $maxDebet = -1;

            foreach ($mapped as $idx => $row) {
                if ($row['kredit'] > 0) {
                    if ($row['kode_akun'] === $hutangKode && $row['kredit'] > $maxHutangKredit) {
                        $maxHutangKredit = $row['kredit'];
                        $targetHutangIdx = $idx;
                    }
                    if ($row['kredit'] > $maxKredit) {
                        $maxKredit = $row['kredit'];
                        $largestKreditIdx = $idx;
                    }
                }
                if ($row['debet'] > $maxDebet) {
                    $maxDebet = $row['debet'];
                    $largestDebetIdx = $idx;
                }
            }

            $kreditIdx = $targetHutangIdx ?? $largestKreditIdx;
            if ($diff > 0 && $kreditIdx !== null) {
                $mapped[$kreditIdx]['kredit'] = (float) ($mapped[$kreditIdx]['kredit'] + $diff);
            } elseif ($diff < 0) {
                $absDiff = abs($diff);
                if ($kreditIdx !== null && $mapped[$kreditIdx]['kredit'] >= $absDiff) {
                    $mapped[$kreditIdx]['kredit'] = (float) ($mapped[$kreditIdx]['kredit'] - $absDiff);
                } elseif ($largestDebetIdx !== null) {
                    $mapped[$largestDebetIdx]['debet'] = (float) ($mapped[$largestDebetIdx]['debet'] + $absDiff);
                }
            }
        }

        return $mapped;
    }

    /**
     * Verifikasi Faktur Pembelian (DRAFT -> POSTED) oleh Akuntansi dan Terbitkan Jurnal Umum.
     */
    public function verifikasiDanPostingJurnal(
        int $hutangId,
        ?string $tglJurnal = null,
        array $customLines = [],
        ?User $user = null
    ): DatHutangHdr {
        return DB::transaction(function () use ($hutangId, $tglJurnal, $customLines, $user) {
            $actor = $user ?? auth()->user();

            $hutang = DatHutangHdr::with(['supplier', 'details.barang.jenisBarang', 'details.terima'])
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->findOrFail($hutangId);

            if ($actor && !$this->canUserAccessHutang($hutang, $actor)) {
                throw new Exception("Anda tidak memiliki hak akses untuk memverifikasi faktur {$hutang->hutang_no}.");
            }

            if ($hutang->status_cd !== 'DRAFT') {
                throw new Exception("Faktur {$hutang->hutang_no} tidak berstatus DRAFT (Status saat ini: {$hutang->status_cd}).");
            }

            if (!empty($customLines)) {
                $entries = [];
                foreach ($customLines as $line) {
                    $debet = (float) ($line['debet'] ?? 0);
                    $kredit = (float) ($line['kredit'] ?? 0);
                    if (abs($debet) < 0.0001 && abs($kredit) < 0.0001) {
                        continue;
                    }
                    $entries[] = [
                        'coa_id'     => !empty($line['coa_id']) ? (int) $line['coa_id'] : null,
                        'kode_akun'  => $line['kode_akun'] ?? null,
                        'debet'      => $debet,
                        'kredit'     => $kredit,
                        'keterangan' => $line['keterangan'] ?? "Faktur Pembelian {$hutang->hutang_no}",
                    ];
                }
            } else {
                $entries = $this->previewJurnalFaktur($hutang);
            }

            if (empty($entries)) {
                throw new Exception("Tidak ada baris jurnal yang dapat diterbitkan untuk Faktur {$hutang->hutang_no}.");
            }

            $suppName = $hutang->supplier?->supplier_nm ?? 'Supplier';
            $tglPosting = $tglJurnal ?: ($hutang->tgl_tagihan ? $hutang->tgl_tagihan->toDateString() : now()->toDateString());
            $this->periodeService->assertPeriodOpen($tglPosting, 'posting jurnal faktur');
            $isGasUtilitas = $hutang->tipe_hutang === 'GAS_UTILITAS';
            $tipeTransaksi = $isGasUtilitas ? 'HUTANG_UTILITAS' : 'HUTANG_PEMBELIAN';
            $keteranganJurnal = $isGasUtilitas
                ? ($entries[0]['keterangan'] ?? "Pencatatan Tagihan Gas Utilitas {$hutang->hutang_no} Periode {$hutang->periode_bulan} - {$suppName}")
                : "Pencatatan Faktur Pembelian {$hutang->hutang_no} - {$suppName}";

            $jurnal = $this->jurnalService->catatJurnal(
                tipeTransaksi: $tipeTransaksi,
                tglJurnal: $tglPosting,
                refNo: $hutang->hutang_no,
                refId: $hutang->hutang_id,
                keterangan: $keteranganJurnal,
                entries: $entries,
                user: $actor
            );

            $hutang->update([
                'status_cd'   => 'POSTED',
                'jurnal_id'   => $jurnal->jurnal_id,
                'verified_by' => $actor?->name ?? 'SYSTEM',
                'verified_at' => now(),
                'updated_by'  => $actor?->name ?? 'SYSTEM',
            ]);

            $this->recordHutangAuditLog(
                $hutang,
                'VERIFIED',
                $actor,
                [
                    [
                        'field' => 'status_cd',
                        'label' => 'Status Dokumen',
                        'old'   => 'DRAFT',
                        'new'   => 'POSTED',
                    ],
                    [
                        'field' => 'jurnal_no',
                        'label' => 'No. Jurnal',
                        'old'   => '-',
                        'new'   => $jurnal->jurnal_no,
                    ],
                ],
                "Faktur diverifikasi dan diposting ke jurnal {$jurnal->jurnal_no}."
            );

            return $hutang->fresh(['supplier', 'jurnalHeader']);
        });
    }

    /**
     * Normalisasi kode lokasi pabrik untuk tagihan gas multi-pabrik (MFI / BMB)
     */
    public function normalizeLokasiPabrik(?string $pabrik): ?string
    {
        $clean = strtoupper(trim((string) $pabrik));
        if ($clean === '') {
            return null;
        }

        if (in_array($clean, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'], true)) {
            return 'BMB';
        }

        if (in_array($clean, ['MFI', 'BARAT'], true)) {
            return 'MFI';
        }

        return null;
    }

    /**
     * Hitung Rekapitulasi Pemakaian Gas Bulanan untuk Dasar Tagihan Utilitas & Rekonsiliasi
     */
    public function getGasUsageSummary(string $periodeBulan, ?string $lokasiPabrik = null, ?User $user = null): array
    {
        $rawPabrik = strtoupper(trim((string) $lokasiPabrik));
        $normalizedPabrik = $this->normalizeLokasiPabrik($lokasiPabrik);

        $allowedEntities = $this->getAllowedEntityCodesForUser($user);
        $isDeniedByScope = false;
        if ($allowedEntities !== null) {
            if (empty($allowedEntities)) {
                $isDeniedByScope = true;
            } elseif ($rawPabrik !== '') {
                $matchesRaw = in_array($rawPabrik, $allowedEntities, true);
                $matchesNorm = $normalizedPabrik !== null && in_array($normalizedPabrik, $allowedEntities, true);
                if (!$matchesRaw && !$matchesNorm) {
                    $isDeniedByScope = true;
                }
            }
        }

        // Periode: YYYY-MM
        $start = \Carbon\Carbon::parse($periodeBulan . '-01')->startOfMonth()->toDateString();
        $end = \Carbon\Carbon::parse($periodeBulan . '-01')->endOfMonth()->toDateString();

        $produksiHeaders = $isDeniedByScope
            ? collect()
            : DatProduksiHdr::where('deleted_st', false)
                ->whereBetween('produksi_tgl', [$start, $end])
                ->when($allowedEntities !== null && $rawPabrik === '', function ($q) use ($allowedEntities) {
                    $hasMfi = in_array('MFI', $allowedEntities, true);
                    $q->where(function ($sub) use ($allowedEntities, $hasMfi) {
                        $sub->whereIn(DB::raw("UPPER(TRIM(COALESCE(lokasi_pabrik, '')))"), $allowedEntities);
                        if ($hasMfi) {
                            $sub->orWhereNull('lokasi_pabrik')
                                ->orWhereRaw("TRIM(COALESCE(lokasi_pabrik, '')) = ''");
                        }
                    });
                })
                ->when($rawPabrik !== '', function ($q) use ($rawPabrik, $normalizedPabrik) {
                    if (in_array($rawPabrik, ['CV-BMB', 'BMB', 'BAHTERA', 'TIMUR'], true)) {
                        $q->whereIn('lokasi_pabrik', ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
                    } elseif (in_array($rawPabrik, ['MFI-PST', 'MFI', 'BARAT'], true)) {
                        $q->where(function ($sub) {
                            $sub->whereIn('lokasi_pabrik', ['MFI', 'MFI-PST', 'BARAT'])
                                ->orWhereNull('lokasi_pabrik');
                        });
                    } else {
                        // Cabang atau perusahaan baru (mis. MFI-CB, dll.) hanya ambil data miliknya sendiri
                        $q->whereRaw("UPPER(TRIM(COALESCE(lokasi_pabrik, ''))) = ?", [$rawPabrik]);
                    }
                })
                ->orderBy('produksi_tgl', 'asc')
                ->orderBy('shift_cd', 'asc')
                ->orderBy('produksi_id', 'asc')
                ->get();

        $totalCngNm3 = 0.0;
        $totalCngMmbtu = (float) $produksiHeaders->sum('cng_mmbtu');
        $totalCngNilai = (float) $produksiHeaders->sum('cng_nilai');

        // Standar tarif fallback
        $tarifGas = MstTarifProduksi::where('deleted_st', false)
            ->where('active_st', true)
            ->whereIn('kode_tarif', ['TARIF_CNG', 'GAS_CNG_M3', 'GAS_CNG', 'GAS_LPG'])
            ->get();

        $tarifMmbtu = (float)($tarifGas->firstWhere('kode_tarif', 'TARIF_CNG')?->nilai_tarif 
            ?? $tarifGas->firstWhere('kode_tarif', 'GAS_CNG')?->nilai_tarif 
            ?? 226800);

        // Jika totalCngNilai di database masih 0 padahal ada MMBTU (misal data historis), estimasikan dengan tarif acuan
        $estimasiBiaya = ($totalCngNilai > 0) ? $totalCngNilai : ($totalCngMmbtu * $tarifMmbtu);

        // Rata-rata kurs & tarif USD jika tercatat
        $headersWithKurs = $produksiHeaders->filter(fn($p) => (float)($p->cng_kurs_jisdor ?? 0) > 0);
        $avgKursJisdor = $headersWithKurs->count() > 0 ? (float) $headersWithKurs->avg('cng_kurs_jisdor') : 0.0;

        $headersWithTarifUsd = $produksiHeaders->filter(fn($p) => (float)($p->cng_tarif_usd ?? 0) > 0);
        $avgTarifUsd = $headersWithTarifUsd->count() > 0 ? (float) $headersWithTarifUsd->avg('cng_tarif_usd') : 0.0;

        // Tarif & kurs JISDOR hari ini untuk acuan kalkulasi 2 arah di form tagihan gas
        $energiRates = app(\App\Services\Produksi\TarifProduksiService::class)->getEnergiLaborRates();
        $todayTarifUsd = (float) ($energiRates['cng_tarif_usd'] ?? 14.50);
        $todayKursJisdor = (float) ($energiRates['cng_kurs_jisdor'] ?? 0);
        $todayTarifMmbtu = (float) ($energiRates['cng_tarif'] ?? $tarifMmbtu);

        // Rincian Harian & Shift Pemakaian Gas Pabrik
        $dailyDetails = [];
        foreach ($produksiHeaders as $p) {
            $rowMmbtu = (float) ($p->cng_mmbtu ?? 0);
            $rowNm3 = (float) ($p->cng_nm3 ?? 0);
            if ($rowNm3 <= 0 && $rowMmbtu > 0) {
                $rowNm3 = round($rowMmbtu * 27.921, 4);
            }
            $totalCngNm3 += $rowNm3;

            $dailyDetails[] = [
                'produksi_id'     => $p->produksi_id,
                'produksi_no'     => $p->produksi_no,
                'produksi_tgl'    => \Carbon\Carbon::parse($p->produksi_tgl)->toDateString(),
                'tgl_formatted'   => \Carbon\Carbon::parse($p->produksi_tgl)->translatedFormat('d M Y'),
                'hari_nm'         => $p->hari_nm ?? \Carbon\Carbon::parse($p->produksi_tgl)->translatedFormat('l'),
                'shift_cd'        => $p->shift_cd ?? '-',
                'lini_produksi'   => $p->lini_produksi ?? 'Lini Penggorengan',
                'cng_nm3'         => $rowNm3,
                'cng_mmbtu'       => $rowMmbtu,
                'cng_tarif_usd'   => (float) ($p->cng_tarif_usd ?? 0),
                'cng_kurs_jisdor' => (float) ($p->cng_kurs_jisdor ?? 0),
                'cng_tarif'       => (float) ($p->cng_tarif ?? 0),
                'cng_nilai'       => (float) ($p->cng_nilai ?? 0),
            ];
        }

        return [
            'periode_bulan'     => $periodeBulan,
            'lokasi_pabrik'     => $normalizedPabrik,
            'total_cng_nm3'     => (float) $totalCngNm3,
            'total_cng_mmbtu'   => (float) $totalCngMmbtu,
            'total_gas_m3'      => (float) $totalCngNm3, // backwards compatibility
            'total_gas_kg'      => 0.0,
            'tarif_mmbtu'       => $tarifMmbtu,
            'tarif_m3'          => $tarifMmbtu,
            'tarif_kg'          => 18000,
            'estimasi_biaya'    => (float) $estimasiBiaya,
            'jumlah_batch'      => $produksiHeaders->count(),
            'avg_kurs_jisdor'   => (float) $avgKursJisdor,
            'avg_tarif_usd'     => (float) $avgTarifUsd,
            'today_tarif_usd'   => $todayTarifUsd,
            'today_kurs_jisdor' => $todayKursJisdor,
            'today_tarif_mmbtu' => $todayTarifMmbtu,
            'daily_details'     => $dailyDetails,
        ];
    }

    /**
     * Ambil daftar periode bulanan (YYYY-MM) hingga bulan berjalan (<= bulan berjalan)
     * yang memiliki pemakaian gas produksi namun belum dibuatkan tagihan gas utilitas.
     */
    public function getUnbilledGasPeriods(?User $user = null): Collection
    {
        $allowedEntities = $this->getAllowedEntityCodesForUser($user);
        if ($allowedEntities !== null && empty($allowedEntities)) {
            return collect();
        }

        $currentMonth = now()->format('Y-m');

        $billedRecords = DatHutangHdr::where('deleted_st', false)
            ->where('tipe_hutang', 'GAS_UTILITAS')
            ->whereRaw("COALESCE(status_cd, '') != ?", ['DIBATALKAN'])
            ->whereNotNull('periode_bulan')
            ->get(['periode_bulan', 'lokasi_pabrik']);

        $billedKeys = [];
        foreach ($billedRecords as $record) {
            $periode = trim((string) $record->periode_bulan);
            if ($periode === '') {
                continue;
            }

            $normalized = $this->normalizeLokasiPabrik($record->lokasi_pabrik);
            if ($normalized === null) {
                $billedKeys["{$periode}|MFI"] = true;
                $billedKeys["{$periode}|BMB"] = true;
            } else {
                $billedKeys["{$periode}|{$normalized}"] = true;
            }
        }

        $pabrikCaseSql = "CASE WHEN UPPER(TRIM(COALESCE(lokasi_pabrik, 'MFI'))) IN ('BMB','CV-BMB','BAHTERA','TIMUR') THEN 'BMB' ELSE 'MFI' END";

        $rows = DatProduksiHdr::query()
            ->selectRaw("TO_CHAR(produksi_tgl, 'YYYY-MM') AS periode")
            ->selectRaw("{$pabrikCaseSql} AS pabrik_cd")
            ->selectRaw('COALESCE(SUM(cng_mmbtu), 0) AS total_mmbtu')
            ->selectRaw('COALESCE(SUM(cng_nilai), 0) AS total_nilai')
            ->selectRaw('COUNT(DISTINCT produksi_tgl) AS hari_produksi')
            ->where('deleted_st', false)
            ->whereNotNull('produksi_tgl')
            ->where(function ($q) {
                $q->where('cng_mmbtu', '>', 0)
                  ->orWhere('cng_nilai', '>', 0);
            })
            ->whereRaw("TO_CHAR(produksi_tgl, 'YYYY-MM') <= ?", [$currentMonth])
            ->groupByRaw("TO_CHAR(produksi_tgl, 'YYYY-MM'), {$pabrikCaseSql}")
            ->orderByRaw("TO_CHAR(produksi_tgl, 'YYYY-MM') DESC, pabrik_cd DESC")
            ->get()
            ->filter(function ($row) use ($allowedEntities) {
                if ($allowedEntities === null) {
                    return true;
                }
                $pabrikCd = strtoupper(trim((string) $row->pabrik_cd));
                return in_array($pabrikCd, $allowedEntities, true);
            })
            ->reject(function ($row) use ($billedKeys) {
                $key = trim((string) $row->periode) . '|' . trim((string) $row->pabrik_cd);
                return isset($billedKeys[$key]);
            });

        return $rows->map(function ($row) {
            $periode = (string) $row->periode;
            $pabrik = (string) $row->pabrik_cd === 'BMB' ? 'BMB' : 'MFI';
            $pabrikLabel = $pabrik === 'BMB' ? 'Pabrik BMB (Timur)' : 'Pabrik MFI (Barat)';
            $periodeLabel = Carbon::createFromFormat('Y-m', $periode)->translatedFormat('M Y');

            return [
                'periode'       => $periode,
                'pabrik'        => $pabrik,
                'pabrik_label'  => $pabrikLabel,
                'periode_label' => $periodeLabel,
                'total_mmbtu'   => (float) $row->total_mmbtu,
                'total_nilai'   => (float) $row->total_nilai,
                'hari_produksi' => (int) $row->hari_produksi,
                'create_url'    => route('keuangan.hutang.create_gas', ['periode' => $periode, 'pabrik' => $pabrik]),
            ];
        })->values();
    }

    /**
     * Buat Tagihan Khusus Gas / Utilitas Konsinyasi Bulanan & Penjurnalan Rekonsiliasi
     */
    public function createTagihanGas(array $payload, User $user): DatHutangHdr
    {
        return DB::transaction(function () use ($payload, $user) {
            $supplierId = $payload['supplier_id'] ?? null;
            $periodeBulan = $payload['periode_bulan'] ?? date('Y-m');
            $rawLokasi = strtoupper(trim((string) ($payload['lokasi_pabrik'] ?? 'MFI-PST')));
            $lokasiPabrik = $rawLokasi !== '' ? $rawLokasi : 'MFI-PST';

            $gasGudangId = $this->resolveGasGudangId($lokasiPabrik, $user);
            if (!$user->isSuperAdmin() && $gasGudangId === null) {
                throw new Exception("Anda tidak memiliki hak akses untuk membuat tagihan gas pada pabrik/entitas {$lokasiPabrik}.");
            }
            if ($gasGudangId === null) {
                $gasGudangId = MstGudang::resolveEntityPrimaryGudangId($lokasiPabrik);
            }

            $entityForNo = $this->normalizeLokasiPabrik($lokasiPabrik) ?? (str_contains($lokasiPabrik, 'BMB') ? 'BMB' : 'MFI');
            $tglTagihan = $payload['tgl_tagihan'] ?? now()->toDateString();
            $this->periodeService->assertPeriodOpen($tglTagihan, 'pembuatan tagihan gas');
            $hutangNo = $this->generateHutangNo($entityForNo, $tglTagihan);

            $existingGasBill = DatHutangHdr::where('deleted_st', false)
                ->where('tipe_hutang', 'GAS_UTILITAS')
                ->where('periode_bulan', $periodeBulan)
                ->whereRaw("COALESCE(status_cd, '') != ?", ['DIBATALKAN'])
                ->where(function ($q) use ($lokasiPabrik) {
                    $q->where('lokasi_pabrik', $lokasiPabrik)
                      ->orWhereNull('lokasi_pabrik');
                })
                ->exists();

            if ($existingGasBill) {
                throw new Exception("Tagihan Gas untuk periode {$periodeBulan} ({$lokasiPabrik}) sudah pernah dibuat.");
            }

            $tglTempo = $payload['tgl_jatuh_tempo'] ?? now()->addDays(14)->toDateString();
            $noFakturSupp = !empty($payload['no_faktur_supplier']) ? trim($payload['no_faktur_supplier']) : null;
            $noSuratJalanSupp = !empty($payload['no_surat_jalan_supplier']) ? trim($payload['no_surat_jalan_supplier']) : null;
            $noFakturPajak = !empty($payload['no_faktur_pajak']) ? trim($payload['no_faktur_pajak']) : null;

            $this->assertUniqueSupplierInvoice($supplierId ? (int) $supplierId : null, $noFakturSupp);

            $catatan = $payload['catatan'] ?? "Tagihan Utilitas Gas Periode {$periodeBulan} ({$lokasiPabrik})";

            // Data Pemakaian & Tagihan Resmi Vendor
            $mmbtuVendor = (float) ($payload['cng_mmbtu_vendor'] ?? $payload['qty_m3'] ?? 0);
            $nm3Vendor   = (float) ($payload['cng_nm3_vendor'] ?? 0);
            $kursJisdor  = (float) ($payload['kurs_jisdor'] ?? 0);
            $tarifUsd    = (float) ($payload['tarif_usd'] ?? 0);

            // DPP Bruto, Diskon, Potongan Harga, DPP Neto, PPN, PPh, dan Total Tagihan
            $dppBruto = max(0, (float) ($payload['dpp_vendor'] ?? $payload['total_bruto'] ?? 0));
            if ($dppBruto <= 0 && $mmbtuVendor > 0 && isset($payload['harga_m3'])) {
                $dppBruto = $mmbtuVendor * (float) $payload['harga_m3'];
            }

            $diskonPersen = min(100, max(0, (float) ($payload['diskon_persen'] ?? 0)));
            $totalDiskon = isset($payload['total_diskon']) && (float) $payload['total_diskon'] > 0
                ? (float) $payload['total_diskon']
                : round($dppBruto * ($diskonPersen / 100), 2);
            $totalPotonganItem = max(0, (float) ($payload['total_potongan_item'] ?? 0));
            $dppNeto = max(0, round($dppBruto - $totalDiskon - $totalPotonganItem, 2));

            $biayaOngkir = max(0, (float) ($payload['biaya_ongkir'] ?? 0));

            $ppnPajakId = isset($payload['ppn_pajak_id']) ? trim((string) $payload['ppn_pajak_id']) : '';
            $ppnPajakObj = null;
            if ($ppnPajakId !== '' && is_numeric($ppnPajakId)) {
                $ppnPajakObj = MstPajak::find((int) $ppnPajakId);
            }

            $ppnMode = (string) ($payload['ppn_mode'] ?? ($ppnPajakObj ? (string) $ppnPajakObj->tarif_persen : ($ppnPajakId === 'NON_PPN' ? '0' : 'manual')));
            $ppnVendor = max(0, (float) ($payload['total_ppn'] ?? 0));
            if ($ppnPajakObj) {
                $ppnTarif = (float) $ppnPajakObj->tarif_persen;
                $ppnVendor = $ppnTarif > 0 ? round($dppNeto * ($ppnTarif / 100), 2) : 0;
            } elseif ($ppnPajakId === 'NON_PPN' || $ppnMode === '0') {
                $ppnVendor = 0;
            } elseif ($ppnVendor <= 0 && in_array($ppnMode, ['11', '12'], true)) {
                $ppnVendor = round($dppNeto * (((float) $ppnMode) / 100), 2);
            } elseif ($ppnVendor <= 0 && isset($payload['ppn_persen']) && (float) $payload['ppn_persen'] > 0 && $ppnMode !== 'manual') {
                $ppnVendor = round($dppNeto * (((float) $payload['ppn_persen']) / 100), 2);
            }

            $pphPajakId = isset($payload['pph_pajak_id']) ? trim((string) $payload['pph_pajak_id']) : '';
            $pphPajakObj = null;
            if ($pphPajakId !== '' && is_numeric($pphPajakId)) {
                $pphPajakObj = MstPajak::find((int) $pphPajakId);
            }

            if ($pphPajakObj) {
                $pphJenis = $pphPajakObj->pajak_cd;
                $pphPersen = max(0, min(100, (float) $pphPajakObj->tarif_persen));
                $pphVendor = $pphPersen > 0 ? round($dppNeto * ($pphPersen / 100), 2) : 0;
            } else {
                $pphJenis = !empty($payload['pph_jenis']) ? trim((string) $payload['pph_jenis']) : ($pphPajakId === 'MANUAL' ? 'MANUAL' : 'NON_PPH');
                $pphPersen = max(0, min(100, (float) ($payload['pph_persen'] ?? 0)));
                $pphVendor = max(0, (float) ($payload['total_pph'] ?? 0));
                if ($pphPajakId === 'NON_PPH' || $pphJenis === 'NON_PPH') {
                    $pphJenis = 'NON_PPH';
                    $pphPersen = 0;
                    $pphVendor = 0;
                } elseif ($pphVendor <= 0 && $pphPersen > 0) {
                    $pphVendor = round($dppNeto * ($pphPersen / 100), 2);
                }
            }

            $ppnTipeDtl = $ppnPajakObj
                ? (string) $ppnPajakObj->pajak_id
                : (($ppnPajakId === 'NON_PPN' || $ppnMode === '0') ? 'NON_PPN' : (is_numeric($ppnMode) ? "PPN_{$ppnMode}" : 'MANUAL'));

            $totalTagihan = max(0, round($dppNeto + $ppnVendor + $biayaOngkir - $pphVendor, 2));

            // Ambil Ringkasan Pemakaian Gas Produksi untuk Komparasi & Jurnal Akrual
            $gasSummary = $this->getGasUsageSummary($periodeBulan, $lokasiPabrik);
            $totalEstimasiAkrual = (float) ($gasSummary['estimasi_biaya'] ?? 0);
            $totalMmbtuPabrik    = (float) ($gasSummary['total_cng_mmbtu'] ?? 0);
            $selisihMmbtu        = round($mmbtuVendor - $totalMmbtuPabrik, 4);
            $selisihDpp          = round($dppNeto - $totalEstimasiAkrual, 2);

            $supplier = MstSupplier::find($supplierId);
            $suppName = $supplier?->supplier_nm ?? 'Vendor Gas';
            $lampiranPath = $this->storeLampiranFile($payload['lampiran_file'] ?? null);

            $hdr = DatHutangHdr::create([
                'hutang_no'               => $hutangNo,
                'no_faktur_supplier'      => $noFakturSupp,
                'no_surat_jalan_supplier' => $noSuratJalanSupp,
                'no_faktur_pajak'         => $noFakturPajak,
                'supplier_id'             => $supplierId,
                'gudang_id'               => $gasGudangId,
                'tgl_tagihan'             => $tglTagihan,
                'tgl_jatuh_tempo'         => $tglTempo,
                'tipe_hutang'             => 'GAS_UTILITAS',
                'periode_bulan'           => $periodeBulan,
                'lokasi_pabrik'           => $lokasiPabrik,
                'total_bruto'             => $dppBruto,
                'total_diskon'            => $totalDiskon,
                'total_potongan_item'     => $totalPotonganItem,
                'total_potongan_retur'    => 0,
                'total_ppn'               => $ppnVendor,
                'pph_jenis'               => $pphJenis,
                'pph_persen'              => $pphPersen,
                'total_pph'               => $pphVendor,
                'biaya_ongkir'            => $biayaOngkir,
                'total_tagihan'           => $totalTagihan,
                'total_dibayar'           => 0,
                'sisa_hutang'             => $totalTagihan,
                'status_pembayaran'       => 'BELUM_LUNAS',
                'status_cd'               => 'DRAFT',
                'jurnal_id'               => null,
                'catatan'                 => $catatan,
                'lampiran_path'           => $lampiranPath,
                'created_by'              => $user->name ?? 'SYSTEM',
                'updated_by'              => $user->name ?? 'SYSTEM',
            ]);

            // 1. Detail Baris Tagihan Utama
            $hargaSatuan = $mmbtuVendor > 0 ? round($dppBruto / $mmbtuVendor, 4) : $dppBruto;
            DatHutangDtl::create([
                'hutang_id'        => $hdr->hutang_id,
                'deskripsi'        => "Pemakaian Gas Utilitas CNG ({$periodeBulan}) - " . ($mmbtuVendor > 0 ? number_format($mmbtuVendor, 2) . " MMBTU" : "Invoice Vendor"),
                'qty'              => $mmbtuVendor > 0 ? $mmbtuVendor : 1,
                'satuan'           => $mmbtuVendor > 0 ? 'MMBTU' : 'LOT',
                'harga_satuan'     => $hargaSatuan,
                'subtotal'         => $dppBruto,
                'diskon_persen'    => $diskonPersen,
                'diskon_nominal'   => $totalDiskon,
                'potongan_nominal' => $totalPotonganItem,
                'dpp_nominal'      => $dppNeto,
                'ppn_nominal'      => $ppnVendor,
                'ppn_tipe'         => $ppnTipeDtl,
                'total_netto'      => $totalTagihan,
                'catatan'          => "No Faktur: " . ($noFakturSupp ?: '-') . " | SJ: " . ($noSuratJalanSupp ?: '-') . " | Kurs: Rp " . number_format($kursJisdor, 0, ',', '.') . " | Selisih vs Pabrik: " . ($selisihMmbtu >= 0 ? "+{$selisihMmbtu}" : "{$selisihMmbtu}") . " MMBTU",
                'created_by'       => $user->name ?? 'SYSTEM',
                'updated_by'       => $user->name ?? 'SYSTEM',
            ]);

            // 2. Detail Snapshot Rekonsiliasi (Varians/Audit Trail)
            if ($totalEstimasiAkrual > 0 || abs($selisihDpp) > 0) {
                DatHutangDtl::create([
                    'hutang_id'        => $hdr->hutang_id,
                    'deskripsi'        => "[REKONSILIASI] Snapshot Akrual Pabrik vs Tagihan Vendor ({$periodeBulan})",
                    'qty'              => 1,
                    'satuan'           => 'REKAP',
                    'harga_satuan'     => 0,
                    'subtotal'         => 0,
                    'dpp_nominal'      => 0,
                    'ppn_nominal'      => 0,
                    'total_netto'      => 0,
                    'catatan'          => "Akrual Produksi: Rp " . number_format($totalEstimasiAkrual, 0, ',', '.') . " ({$totalMmbtuPabrik} MMBTU) | Invoice DPP Neto: Rp " . number_format($dppNeto, 0, ',', '.') . " | Varians: Rp " . number_format($selisihDpp, 0, ',', '.'),
                    'created_by'       => $user->name ?? 'SYSTEM',
                    'updated_by'       => $user->name ?? 'SYSTEM',
                ]);
            }

            $this->recordHutangAuditLog(
                $hdr,
                'CREATED',
                $user,
                [
                    [
                        'field' => 'total_tagihan',
                        'label' => 'Total Tagihan',
                        'old'   => '-',
                        'new'   => 'Rp ' . number_format((float) $hdr->total_tagihan, 0, ',', '.'),
                    ],
                ],
                "Tagihan gas utilitas periode {$periodeBulan} ({$lokasiPabrik}) dibuat."
            );

            // Penjurnalan ditangguhkan hingga proses Verifikasi Jurnal (DRAFT -> POSTED) oleh Akuntansi.
            return $hdr;
        });
    }

    /**
     * Otomatis membuat Faktur Tagihan Hutang (AP) saat Penerimaan Barang (GRN) tuntas.
     * Menggunakan tanggal jatuh tempo dari Surat Jalan jika ada, atau default TOP supplier, atau fallback 14 hari.
     */
    public function createAutoFromGrn(DatTerimaHdr $header, ?string $manualTempo = null): ?DatHutangHdr
    {
        return DB::transaction(function () use ($header, $manualTempo) {
            // 1. Cek apakah GRN ini sudah pernah ditagihkan di dat_hutang_dtl
            $alreadyInvoiced = DatHutangDtl::where('deleted_st', false)
                ->where('terima_id', $header->terima_id)
                ->exists();

            if ($alreadyInvoiced) {
                return null;
            }

            // 2. Muat relasi yang dibutuhkan
            $header->loadMissing([
                'supplier',
                'details.barang.satuanDasar',
                'details.poDetail'
            ]);

            // 3. Filter item yang memiliki kuantitas netto diterima > 0 (tidak termasuk afkir/reject)
            $itemsToInvoice = [];
            $totalBruto = 0;
            $totalDiskon = 0;
            $totalPpn = 0;
            $totalNetto = 0;

            foreach ($header->details as $dtl) {
                $nettoQty = max(0, (float)$dtl->terima_qty - (float)($dtl->reject_qty ?? 0));
                if ($nettoQty <= 0) {
                    continue;
                }

                // Ambil harga satuan acuan
                $harga = (float)($dtl->harga_nominal ?? 0);
                if ($harga <= 0 && $dtl->poDetail && (float)$dtl->poDetail->harga_nominal > 0) {
                    $harga = (float)$dtl->poDetail->harga_nominal;
                }
                if ($harga <= 0 && $dtl->barang && (float)$dtl->barang->harga_beli_standar > 0) {
                    $harga = (float)$dtl->barang->harga_beli_standar;
                }
                if ($harga <= 0 && (float)($dtl->harga_netto ?? 0) > 0) {
                    $harga = (float)$dtl->harga_netto;
                }

                $subtotal = round($nettoQty * $harga, 2);
                $diskon = 0;
                if ((float)($dtl->diskon_persen ?? 0) > 0) {
                    $diskon = round($subtotal * ((float)$dtl->diskon_persen / 100), 2);
                } elseif ((float)($dtl->diskon_nominal ?? 0) > 0) {
                    $diskon = round((float)$dtl->diskon_nominal * $nettoQty, 2);
                }

                $potongan = (float)($dtl->potongan_nominal ?? 0);
                $diskonDanPotongan = $diskon + $potongan;

                $dpp = max(0, $subtotal - $diskonDanPotongan);
                $ppn = ($dtl->ppn_tipe === 'PPN_11') ? round($dpp * 0.11, 2) : 0;
                $netto = round($dpp + $ppn, 2);

                $totalBruto += $subtotal;
                $totalDiskon += $diskonDanPotongan;
                $totalPpn += $ppn;
                $totalNetto += $netto;

                $itemsToInvoice[] = [
                    'dtl'            => $dtl,
                    'netto_qty'      => $nettoQty,
                    'satuan'         => $dtl->barang?->satuanDasar?->satuan_nm ?? 'KG',
                    'harga_satuan'   => $harga,
                    'subtotal'       => $subtotal,
                    'diskon_nominal' => $diskonDanPotongan,
                    'ppn_nominal'    => $ppn,
                    'total_netto'    => $netto,
                ];
            }

            // Jika tidak ada barang yang lolos fisik (misal seluruhnya ditolak/afkir)
            if (empty($itemsToInvoice)) {
                return null;
            }

            // Potongan tambahan GRN jika ada
            $potonganGlobal = max(0, (float)($header->potongan_nominal ?? 0) - $totalDiskon);
            $totalNettoAkhir = max(0, $totalNetto - $potonganGlobal);

            // 4. Hitung Tanggal Jatuh Tempo
            // Prioritas 1: Manual param jika dioper
            // Prioritas 2: Dari Surat Jalan fisik (terima->tgl_jatuh_tempo)
            // Prioritas 3: Tanggal GRN + TOP Master Supplier (top_hari)
            // Prioritas 4: Tanggal GRN + 14 hari
            $terimaTgl = $header->terima_tgl ? \Carbon\Carbon::parse($header->terima_tgl) : now();

            if (!empty($manualTempo)) {
                $tglTempo = \Carbon\Carbon::parse($manualTempo)->toDateString();
            } elseif (!empty($header->tgl_jatuh_tempo)) {
                $tglTempo = \Carbon\Carbon::parse($header->tgl_jatuh_tempo)->toDateString();
            } elseif (!empty($header->supplier?->top_hari) && (int)$header->supplier->top_hari > 0) {
                $tglTempo = (clone $terimaTgl)->addDays((int)$header->supplier->top_hari)->toDateString();
            } else {
                $tglTempo = (clone $terimaTgl)->addDays(14)->toDateString();
            }

            // 5. Buat Header Hutang AP
            $userNm = auth()->user()?->name ?? 'SYSTEM_AUTO_GRN';
            $lokasiPabrik = $this->resolveLokasiPabrik(null, $header->gudang_id);
            $hutangNo = $this->generateHutangNo($lokasiPabrik, $terimaTgl->toDateString());
            $noFakturSupp = $header->suratjalan_no ? 'SJ-' . $header->suratjalan_no : null;

            $isHeaderInclude = array_key_exists('is_harga_termasuk_pajak', $payload)
                ? filter_var($payload['is_harga_termasuk_pajak'], FILTER_VALIDATE_BOOLEAN)
                : collect($processedItems)->contains('is_harga_termasuk_pajak', true);

            $hdr = DatHutangHdr::create([
                'hutang_no'            => $hutangNo,
                'no_faktur_supplier'   => $noFakturSupp,
                'supplier_id'          => $header->supplier_id,
                'gudang_id'            => $header->gudang_id,
                'tgl_tagihan'          => $terimaTgl->toDateString(),
                'tgl_jatuh_tempo'      => $tglTempo,
                'tipe_hutang'          => 'PEMBELIAN_GRN',
                'total_bruto'          => $totalBruto,
                'total_diskon'         => $totalDiskon,
                'total_potongan_retur' => $potonganGlobal,
                'total_ppn'            => $totalPpn,
                'total_tagihan'        => $totalNettoAkhir,
                'total_dibayar'        => 0,
                'sisa_hutang'          => $totalNettoAkhir,
                'status_pembayaran'    => 'BELUM_LUNAS',
                'catatan'              => "Auto-generated dari GRN {$header->terima_no}" . ($header->suratjalan_no ? " (SJ: {$header->suratjalan_no})" : ''),
                'created_by'           => $userNm,
                'updated_by'           => $userNm,
            ]);

                    // 6. Buat Detail Hutang AP
            foreach ($itemsToInvoice as $row) {
                $dtl = $row['dtl'];
                DatHutangDtl::create([
                    'hutang_id'      => $hdr->hutang_id,
                    'terima_id'      => $header->terima_id,
                    'terima_dtl_id'  => $dtl->terimadtl_id,
                    'barang_id'      => $dtl->barang_id,
                    'deskripsi'      => ($dtl->barang?->barang_nm ?? 'Barang'),
                    'qty'            => $row['netto_qty'],
                    'satuan'         => $row['satuan'],
                    'harga_satuan'   => $row['harga_satuan'],
                    'subtotal'       => $row['subtotal'],
                    'diskon_nominal' => $row['diskon_nominal'],
                    'ppn_nominal'    => $row['ppn_nominal'],
                    'total_netto'    => $row['total_netto'],
                    'catatan'        => $dtl->catatan_txt ?? null,
                    'created_by'     => $userNm,
                    'updated_by'     => $userNm,
                ]);
            }

            // 7. Otomasi Pencatatan Jurnal Double-Entry ke Bagan Akun (COA)
            $supplierName = $header->supplier?->supplier_nm ?? 'Supplier';
            $jurnalEntries = [];

            $formatNum = function ($num, $maxDecimals = 2) {
                $num = (float)$num;
                if (floor($num) == $num) {
                    return number_format($num, 0, ',', '.');
                }
                return rtrim(rtrim(number_format($num, $maxDecimals, ',', '.'), '0'), ',');
            };

            $formatSatuan = function ($satuan) {
                $s = trim(strtolower($satuan ?? ''));
                if ($s === 'kilogram' || $s === 'kg') return 'kg';
                if ($s === 'gram' || $s === 'gr') return 'gr';
                if ($s === 'pieces' || $s === 'pcs') return 'pcs';
                if ($s === 'roll' || $s === 'rol') return 'roll';
                return !empty($satuan) ? $satuan : 'unit';
            };

            foreach ($itemsToInvoice as $row) {
                $qty = (float)$row['netto_qty'];
                $harga = (float)$row['harga_satuan'];
                $subtotal = (float)$row['subtotal'];
                $diskon = (float)$row['diskon_nominal'];
                $ppn = (float)$row['ppn_nominal'];
                $dpp = max(0, $subtotal - $diskon);
                $totalHutang = $dpp + $ppn;

                $qtyStr = $formatNum($qty, 2);
                $satuanStr = $formatSatuan($row['satuan']);
                $hargaStr = $formatNum($harga, 2);
                $namaBarang = trim($row['dtl']->barang?->barang_nm ?? 'Bahan Baku');

                $keteranganItem = $this->pengaturanJurnalService->renderTemplate(
                    'PEMBELIAN_TEMPLATE_KET',
                    '{supplier} - {qty} {satuan} {nama_barang} @{harga}',
                    [
                        'supplier'    => $supplierName,
                        'qty'         => $qtyStr,
                        'satuan'      => $satuanStr,
                        'nama_barang' => $namaBarang,
                        'harga'       => $hargaStr,
                        'no_faktur'   => $hdr->no_faktur_supplier ?? '-',
                    ]
                );

                $akunPersediaanAuto = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PERSEDIAAN', '1150');
                $akunPpnMasukanAuto = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_PPN_MASUKAN', '1130');
                $akunHutangAuto = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_HUTANG', '2100');

                if ($dpp > 0) {
                    $jurnalEntries[] = [
                        'kode_akun'  => $akunPersediaanAuto,
                        'debet'      => $dpp,
                        'kredit'     => 0,
                        'keterangan' => $keteranganItem,
                    ];
                }
                if ($ppn > 0) {
                    $jurnalEntries[] = [
                        'kode_akun'  => $akunPpnMasukanAuto,
                        'debet'      => $ppn,
                        'kredit'     => 0,
                        'keterangan' => $keteranganItem,
                    ];
                }
                if ($totalHutang > 0) {
                    $jurnalEntries[] = [
                        'kode_akun'  => $akunHutangAuto,
                        'debet'      => 0,
                        'kredit'     => $totalHutang,
                        'keterangan' => $keteranganItem,
                    ];
                }
            }

            if (!empty($jurnalEntries)) {
                $userObj = auth()->user() ?? User::where('name', $userNm)->first() ?? new User(['name' => $userNm]);
                $this->jurnalService->catatJurnal(
                    tipeTransaksi: 'HUTANG_PEMBELIAN',
                    tglJurnal: $terimaTgl->toDateString(),
                    refNo: $hdr->hutang_no,
                    refId: $hdr->hutang_id,
                    keterangan: "Pencatatan Tagihan Hutang Pembelian {$hdr->hutang_no} - {$supplierName}",
                    entries: $jurnalEntries,
                    user: $userObj
                );
            }

            return $hdr;
        });
    }

    /**
     * Perbarui No Faktur Supplier dan Tanggal Jatuh Tempo oleh tim Keuangan
     */
    public function updateTempoDanFaktur(int $hutangId, array $data, ?User $user = null): DatHutangHdr
    {
        $hutang = DatHutangHdr::where('deleted_st', false)->findOrFail($hutangId);
        $actor = $user ?? auth()->user();
        if ($actor && !$this->canUserAccessHutang($hutang, $actor)) {
            throw new Exception("Anda tidak memiliki hak akses untuk mengubah faktur {$hutang->hutang_no}.");
        }

        $before = [
            'tgl_jatuh_tempo'    => $hutang->tgl_jatuh_tempo?->toDateString(),
            'no_faktur_supplier' => $hutang->no_faktur_supplier,
            'catatan'            => $hutang->catatan,
        ];

        if (!empty($data['tgl_jatuh_tempo'])) {
            $hutang->tgl_jatuh_tempo = $data['tgl_jatuh_tempo'];
        }
        if (array_key_exists('no_faktur_supplier', $data)) {
            $newNoFaktur = !empty($data['no_faktur_supplier']) ? trim((string) $data['no_faktur_supplier']) : null;
            $this->assertUniqueSupplierInvoice($hutang->supplier_id ? (int) $hutang->supplier_id : null, $newNoFaktur, $hutangId);
            $hutang->no_faktur_supplier = $newNoFaktur;
        }
        if (!empty($data['catatan'])) {
            $hutang->catatan = trim(($hutang->catatan ? $hutang->catatan . ' | ' : '') . $data['catatan']);
        }

        $actor = $user ?? auth()->user();
        $hutang->updated_by = $actor?->name ?? 'SYSTEM';
        $hutang->save();

        $after = [
            'tgl_jatuh_tempo'    => $hutang->tgl_jatuh_tempo?->toDateString(),
            'no_faktur_supplier' => $hutang->no_faktur_supplier,
            'catatan'            => $hutang->catatan,
        ];

        $changes = $this->collectHutangFieldDiffs($before, $after);
        if (!empty($changes)) {
            $this->recordHutangAuditLog(
                $hutang,
                'ADJUST_TEMPO',
                $actor,
                $changes,
                !empty($data['catatan']) ? trim((string) $data['catatan']) : 'Penyesuaian jatuh tempo / nomor faktur supplier.'
            );
        }

        return $hutang;
    }

    /**
     * Perbarui Draft Faktur Pembelian (GRN maupun Gas Utilitas) sebelum diposting ke Jurnal.
     */
    public function updateDraft(int $hutangId, array $payload, User $user): DatHutangHdr
    {
        return DB::transaction(function () use ($hutangId, $payload, $user) {
            $hutang = DatHutangHdr::with(['details.terima'])
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->findOrFail($hutangId);

            if (!$this->canUserAccessHutang($hutang, $user)) {
                throw new Exception("Anda tidak memiliki hak akses untuk mengubah faktur {$hutang->hutang_no}.");
            }

            if ($hutang->status_cd !== 'DRAFT' || !empty($hutang->jurnal_id)) {
                throw new Exception("Faktur {$hutang->hutang_no} sudah berstatus {$hutang->status_cd} dan tidak dapat diedit.");
            }

            if ($hutang->tgl_tagihan) {
                $this->periodeService->assertPeriodOpen($hutang->tgl_tagihan->toDateString(), 'perubahan draft faktur');
            }

            $tglTagihan = $payload['tgl_tagihan'] ?? ($hutang->tgl_tagihan ? $hutang->tgl_tagihan->toDateString() : now()->toDateString());
            $this->periodeService->assertPeriodOpen($tglTagihan, 'perubahan draft faktur');

            $actorName = $user->name ?? 'SYSTEM';
            $tglTempo = $payload['tgl_jatuh_tempo'] ?? ($hutang->tgl_jatuh_tempo ? $hutang->tgl_jatuh_tempo->toDateString() : now()->addDays(14)->toDateString());
            $noFakturSupp = !empty($payload['no_faktur_supplier']) ? trim((string) $payload['no_faktur_supplier']) : null;
            $noSuratJalanSupp = !empty($payload['no_surat_jalan_supplier']) ? trim((string) $payload['no_surat_jalan_supplier']) : null;
            $noFakturPajak = !empty($payload['no_faktur_pajak']) ? trim((string) $payload['no_faktur_pajak']) : null;

            if ($hutang->tipe_hutang === 'GAS_UTILITAS') {
                $supplierId = !empty($payload['supplier_id']) ? (int) $payload['supplier_id'] : (int) $hutang->supplier_id;
                $periodeBulan = $payload['periode_bulan'] ?? ($hutang->periode_bulan ?: date('Y-m'));
                $rawLokasi = strtoupper(trim((string) ($payload['lokasi_pabrik'] ?? $hutang->lokasi_pabrik ?? 'MFI-PST')));
                $lokasiPabrik = $rawLokasi !== '' ? $rawLokasi : 'MFI-PST';

                $gasGudangId = $this->resolveGasGudangId($lokasiPabrik, $user);
                if (!$user->isSuperAdmin() && $gasGudangId === null) {
                    throw new Exception("Anda tidak memiliki hak akses untuk mengubah tagihan gas ke pabrik/entitas {$lokasiPabrik}.");
                }
                if ($gasGudangId === null) {
                    $gasGudangId = $hutang->gudang_id ?: MstGudang::resolveEntityPrimaryGudangId($lokasiPabrik);
                }

                $existingGasBill = DatHutangHdr::where('deleted_st', false)
                    ->where('hutang_id', '!=', $hutang->hutang_id)
                    ->where('tipe_hutang', 'GAS_UTILITAS')
                    ->where('periode_bulan', $periodeBulan)
                    ->whereRaw("COALESCE(status_cd, '') != ?", ['DIBATALKAN'])
                    ->where(function ($q) use ($lokasiPabrik) {
                        $q->where('lokasi_pabrik', $lokasiPabrik)
                          ->orWhereNull('lokasi_pabrik');
                    })
                    ->exists();

                if ($existingGasBill) {
                    throw new Exception("Tagihan Gas untuk periode {$periodeBulan} ({$lokasiPabrik}) sudah pernah dibuat.");
                }

                $this->assertUniqueSupplierInvoice($supplierId ?: null, $noFakturSupp, $hutang->hutang_id);

                $catatan = $payload['catatan'] ?? $hutang->catatan;
                $mmbtuVendor = (float) ($payload['cng_mmbtu_vendor'] ?? $payload['qty_m3'] ?? 0);
                $kursJisdor  = (float) ($payload['kurs_jisdor'] ?? 0);

                $dppBruto = max(0, (float) ($payload['dpp_vendor'] ?? $payload['total_bruto'] ?? 0));
                if ($dppBruto <= 0 && $mmbtuVendor > 0 && isset($payload['harga_m3'])) {
                    $dppBruto = $mmbtuVendor * (float) $payload['harga_m3'];
                }

                $diskonPersen = min(100, max(0, (float) ($payload['diskon_persen'] ?? 0)));
                $totalDiskon = isset($payload['total_diskon']) && (float) $payload['total_diskon'] > 0
                    ? (float) $payload['total_diskon']
                    : round($dppBruto * ($diskonPersen / 100), 2);
                $totalPotonganItem = max(0, (float) ($payload['total_potongan_item'] ?? 0));
                $dppNeto = max(0, round($dppBruto - $totalDiskon - $totalPotonganItem, 2));
                $biayaOngkir = max(0, (float) ($payload['biaya_ongkir'] ?? 0));

                $ppnPajakId = isset($payload['ppn_pajak_id']) ? trim((string) $payload['ppn_pajak_id']) : '';
                $ppnPajakObj = ($ppnPajakId !== '' && is_numeric($ppnPajakId)) ? MstPajak::find((int) $ppnPajakId) : null;
                $ppnMode = (string) ($payload['ppn_mode'] ?? ($ppnPajakObj ? (string) $ppnPajakObj->tarif_persen : ($ppnPajakId === 'NON_PPN' ? '0' : 'manual')));
                $ppnVendor = max(0, (float) ($payload['total_ppn'] ?? 0));
                if ($ppnPajakObj) {
                    $ppnTarif = (float) $ppnPajakObj->tarif_persen;
                    $ppnVendor = $ppnTarif > 0 ? round($dppNeto * ($ppnTarif / 100), 2) : 0;
                } elseif ($ppnPajakId === 'NON_PPN' || $ppnMode === '0') {
                    $ppnVendor = 0;
                } elseif ($ppnVendor <= 0 && in_array($ppnMode, ['11', '12'], true)) {
                    $ppnVendor = round($dppNeto * (((float) $ppnMode) / 100), 2);
                } elseif ($ppnVendor <= 0 && isset($payload['ppn_persen']) && (float) $payload['ppn_persen'] > 0 && $ppnMode !== 'manual') {
                    $ppnVendor = round($dppNeto * (((float) $payload['ppn_persen']) / 100), 2);
                }

                $pphPajakId = isset($payload['pph_pajak_id']) ? trim((string) $payload['pph_pajak_id']) : '';
                $pphPajakObj = ($pphPajakId !== '' && is_numeric($pphPajakId)) ? MstPajak::find((int) $pphPajakId) : null;
                if ($pphPajakObj) {
                    $pphJenis = $pphPajakObj->pajak_cd;
                    $pphPersen = max(0, min(100, (float) $pphPajakObj->tarif_persen));
                    $pphVendor = $pphPersen > 0 ? round($dppNeto * ($pphPersen / 100), 2) : 0;
                } else {
                    $pphJenis = !empty($payload['pph_jenis']) ? trim((string) $payload['pph_jenis']) : ($pphPajakId === 'MANUAL' ? 'MANUAL' : 'NON_PPH');
                    $pphPersen = max(0, min(100, (float) ($payload['pph_persen'] ?? 0)));
                    $pphVendor = max(0, (float) ($payload['total_pph'] ?? 0));
                    if ($pphPajakId === 'NON_PPH' || $pphJenis === 'NON_PPH') {
                        $pphJenis = 'NON_PPH';
                        $pphPersen = 0;
                        $pphVendor = 0;
                    } elseif ($pphVendor <= 0 && $pphPersen > 0) {
                        $pphVendor = round($dppNeto * ($pphPersen / 100), 2);
                    }
                }

                $ppnTipeDtl = $ppnPajakObj
                    ? (string) $ppnPajakObj->pajak_id
                    : (($ppnPajakId === 'NON_PPN' || $ppnMode === '0') ? 'NON_PPN' : (is_numeric($ppnMode) ? "PPN_{$ppnMode}" : 'MANUAL'));

                $totalTagihan = max(0, round($dppNeto + $ppnVendor + $biayaOngkir - $pphVendor, 2));

                $lampiranPath = $this->resolveUpdatedLampiranPath(
                    $payload['lampiran_file'] ?? null,
                    $hutang->lampiran_path,
                    $payload['remove_lampiran'] ?? false
                );

                $activeDetails = $hutang->details->where('deleted_st', false)->values();
                $mainDetails   = $activeDetails->filter(fn ($d) => $d->satuan !== 'REKAP')->values();
                $rekapDetails  = $activeDetails->filter(fn ($d) => $d->satuan === 'REKAP')->values();
                $mainDetail    = $mainDetails->first();
                $rekapDetail   = $rekapDetails->first();
                $detailChanged = false;
                $beforeSnapshot = $this->extractHutangAuditSnapshot(
                    $hutang,
                    $mainDetail ? (float) $mainDetail->qty : null
                );

                // Bersihkan duplikat lama jika ada lebih dari 1 baris utama atau 1 baris REKAP yang masih aktif
                $surplusIds = $mainDetails->slice(1)->pluck('hutangdtl_id')
                    ->merge($rekapDetails->slice(1)->pluck('hutangdtl_id'))
                    ->filter()
                    ->values()
                    ->all();
                if (!empty($surplusIds)) {
                    DatHutangDtl::whereIn('hutangdtl_id', $surplusIds)->update([
                        'deleted_st' => true,
                        'active_st'  => false,
                        'deleted_by' => $actorName,
                        'deleted_at' => now(),
                        'updated_by' => $actorName,
                    ]);
                    $detailChanged = true;
                }

                $expectedQty         = $mmbtuVendor > 0 ? $mmbtuVendor : 1;
                $expectedSatuan      = $mmbtuVendor > 0 ? 'MMBTU' : 'LOT';
                $expectedKursSegment = 'Kurs: Rp ' . number_format($kursJisdor, 0, ',', '.');

                $financialChanged = !$mainDetail
                    || (int) $hutang->supplier_id !== $supplierId
                    || (string) ($this->normalizeLokasiPabrik($hutang->lokasi_pabrik) ?? 'MFI') !== $lokasiPabrik
                    || (string) ($hutang->periode_bulan ?? '') !== (string) $periodeBulan
                    || abs((float) $hutang->total_bruto - $dppBruto) > 0.0001
                    || abs((float) $hutang->total_diskon - $totalDiskon) > 0.0001
                    || abs((float) $hutang->total_potongan_item - $totalPotonganItem) > 0.0001
                    || abs((float) $hutang->biaya_ongkir - $biayaOngkir) > 0.0001
                    || abs((float) $hutang->total_ppn - $ppnVendor) > 0.0001
                    || (string) ($hutang->pph_jenis ?? 'NON_PPH') !== (string) $pphJenis
                    || abs((float) $hutang->pph_persen - $pphPersen) > 0.0001
                    || abs((float) $hutang->total_pph - $pphVendor) > 0.0001
                    || abs((float) $hutang->total_tagihan - $totalTagihan) > 0.0001
                    || abs((float) $mainDetail->qty - $expectedQty) > 0.0001
                    || (string) $mainDetail->satuan !== $expectedSatuan
                    || (string) ($mainDetail->ppn_tipe ?? '') !== (string) $ppnTipeDtl
                    || !str_contains((string) ($mainDetail->catatan ?? ''), $expectedKursSegment);

                $oldNoFakturSupp = $hutang->no_faktur_supplier;
                $oldNoSuratJalan = $hutang->no_surat_jalan_supplier;

                $hutang->fill([
                    'supplier_id'             => $supplierId,
                    'gudang_id'               => $gasGudangId,
                    'periode_bulan'           => $periodeBulan,
                    'lokasi_pabrik'           => $lokasiPabrik,
                    'tgl_tagihan'             => $tglTagihan,
                    'tgl_jatuh_tempo'         => $tglTempo,
                    'no_faktur_supplier'      => $noFakturSupp,
                    'no_surat_jalan_supplier' => $noSuratJalanSupp,
                    'no_faktur_pajak'         => $noFakturPajak,
                    'total_bruto'             => $dppBruto,
                    'total_diskon'            => $totalDiskon,
                    'total_potongan_item'     => $totalPotonganItem,
                    'total_potongan_retur'    => 0,
                    'total_ppn'               => $ppnVendor,
                    'pph_jenis'               => $pphJenis,
                    'pph_persen'              => $pphPersen,
                    'total_pph'               => $pphVendor,
                    'biaya_ongkir'            => $biayaOngkir,
                    'total_tagihan'           => $totalTagihan,
                    'sisa_hutang'             => $totalTagihan,
                    'catatan'                 => $catatan,
                    'lampiran_path'           => $lampiranPath,
                ]);

                $headerDirty = $hutang->isDirty();

                if ($financialChanged) {
                    $gasSummary          = $this->getGasUsageSummary($periodeBulan, $lokasiPabrik);
                    $totalEstimasiAkrual = (float) ($gasSummary['estimasi_biaya'] ?? 0);
                    $totalMmbtuPabrik    = (float) ($gasSummary['total_cng_mmbtu'] ?? 0);
                    $selisihMmbtu        = round($mmbtuVendor - $totalMmbtuPabrik, 4);
                    $selisihDpp          = round($dppNeto - $totalEstimasiAkrual, 2);

                    $hargaSatuan = $mmbtuVendor > 0 ? round($dppBruto / $mmbtuVendor, 4) : $dppBruto;
                    $mainData = [
                        'deskripsi'        => "Pemakaian Gas Utilitas CNG ({$periodeBulan}) - " . ($mmbtuVendor > 0 ? number_format($mmbtuVendor, 2) . " MMBTU" : "Invoice Vendor"),
                        'qty'              => $expectedQty,
                        'satuan'           => $expectedSatuan,
                        'harga_satuan'     => $hargaSatuan,
                        'subtotal'         => $dppBruto,
                        'diskon_persen'    => $diskonPersen,
                        'diskon_nominal'   => $totalDiskon,
                        'potongan_nominal' => $totalPotonganItem,
                        'dpp_nominal'      => $dppNeto,
                        'ppn_nominal'      => $ppnVendor,
                        'ppn_tipe'         => $ppnTipeDtl,
                        'total_netto'      => $totalTagihan,
                        'catatan'          => "No Faktur: " . ($noFakturSupp ?: '-') . " | SJ: " . ($noSuratJalanSupp ?: '-') . " | Kurs: Rp " . number_format($kursJisdor, 0, ',', '.') . " | Selisih vs Pabrik: " . ($selisihMmbtu >= 0 ? "+{$selisihMmbtu}" : "{$selisihMmbtu}") . " MMBTU",
                        'updated_by'       => $actorName,
                    ];

                    if ($mainDetail) {
                        $mainDetail->update($mainData);
                    } else {
                        DatHutangDtl::create(array_merge($mainData, [
                            'hutang_id'  => $hutang->hutang_id,
                            'created_by' => $actorName,
                        ]));
                    }

                    if ($totalEstimasiAkrual > 0 || abs($selisihDpp) > 0) {
                        $rekapData = [
                            'deskripsi'        => "[REKONSILIASI] Snapshot Akrual Pabrik vs Tagihan Vendor ({$periodeBulan})",
                            'qty'              => 1,
                            'satuan'           => 'REKAP',
                            'harga_satuan'     => 0,
                            'subtotal'         => 0,
                            'dpp_nominal'      => 0,
                            'ppn_nominal'      => 0,
                            'total_netto'      => 0,
                            'catatan'          => "Akrual Produksi: Rp " . number_format($totalEstimasiAkrual, 0, ',', '.') . " ({$totalMmbtuPabrik} MMBTU) | Invoice DPP Neto: Rp " . number_format($dppNeto, 0, ',', '.') . " | Varians: Rp " . number_format($selisihDpp, 0, ',', '.'),
                            'updated_by'       => $actorName,
                        ];

                        if ($rekapDetail) {
                            $rekapDetail->update($rekapData);
                        } else {
                            DatHutangDtl::create(array_merge($rekapData, [
                                'hutang_id'  => $hutang->hutang_id,
                                'created_by' => $actorName,
                            ]));
                        }
                    } elseif ($rekapDetail) {
                        $rekapDetail->update([
                            'deleted_st' => true,
                            'active_st'  => false,
                            'deleted_by' => $actorName,
                            'deleted_at' => now(),
                            'updated_by' => $actorName,
                        ]);
                    }

                    $detailChanged = true;
                } elseif (
                    $mainDetail
                    && (
                        (string) ($oldNoFakturSupp ?? '') !== (string) ($noFakturSupp ?? '')
                        || (string) ($oldNoSuratJalan ?? '') !== (string) ($noSuratJalanSupp ?? '')
                    )
                ) {
                    $newPrefix  = "No Faktur: " . ($noFakturSupp ?: '-') . " | SJ: " . ($noSuratJalanSupp ?: '-');
                    $oldCatatan = (string) ($mainDetail->catatan ?? '');
                    if (preg_match('/^No Faktur: .*? \| SJ: .*?(?= \| |$)/', $oldCatatan)) {
                        $newCatatan = preg_replace('/^No Faktur: .*? \| SJ: .*?(?= \| |$)/', $newPrefix, $oldCatatan, 1);
                    } else {
                        $newCatatan = $newPrefix . ($oldCatatan !== '' ? ' | ' . $oldCatatan : '');
                    }

                    if ($newCatatan !== $oldCatatan) {
                        $mainDetail->update([
                            'catatan'    => $newCatatan,
                            'updated_by' => $actorName,
                        ]);
                        $detailChanged = true;
                    }
                }

                if ($headerDirty || $detailChanged) {
                    $hutang->updated_by = $actorName;
                    $hutang->version_no = ((int) ($hutang->version_no ?? 1)) + 1;
                    $hutang->save();
                }

                $afterSnapshot = $this->extractHutangAuditSnapshot($hutang, $expectedQty);
                $changes = $this->collectHutangFieldDiffs($beforeSnapshot, $afterSnapshot);
                if (!empty($changes)) {
                    $this->recordHutangAuditLog(
                        $hutang,
                        'EDITED',
                        $user,
                        $changes,
                        'Perubahan draft tagihan gas utilitas.'
                    );
                }

                return $hutang->fresh(['details', 'supplier']);
            }

            // Tipe PEMBELIAN_GRN
            $supplierId = (int) ($payload['supplier_id'] ?? $hutang->supplier_id);
            $this->assertUniqueSupplierInvoice($supplierId, $noFakturSupp, $hutang->hutang_id);

            $items = $payload['items'] ?? [];
            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 item barang yang ditagihkan.");
            }

            $terimaIds = collect($items)
                ->pluck('terima_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $resolvedGrnGudangId = !empty($payload['gudang_id']) ? (int) $payload['gudang_id'] : ($hutang->gudang_id ? (int) $hutang->gudang_id : null);

            if (!empty($terimaIds)) {
                $billedTerimaIds = $this->getBilledTerimaIds($hutang->hutang_id);
                $terimaRecords = DatTerimaHdr::with(['retur', 'details.returDtl.header', 'po.details'])
                    ->whereIn('terima_id', $terimaIds)
                    ->get();

                foreach ($terimaRecords as $terimaRecord) {
                    if (!$user->isSuperAdmin() && !$user->canAccessGudang($terimaRecord->gudang_id ? (int) $terimaRecord->gudang_id : null)) {
                        throw new Exception("Anda tidak memiliki hak akses ke gudang penerimaan {$terimaRecord->terima_no}.");
                    }
                    $replacementInfo = $this->getReplacementGrnBillingInfo($terimaRecord, $hutang->hutang_id, $billedTerimaIds);
                    if ($replacementInfo !== null) {
                        throw new Exception($replacementInfo['reason']);
                    }
                }

                if (!$resolvedGrnGudangId) {
                    $firstTerimaGudangId = $terimaRecords->pluck('gudang_id')->filter()->first();
                    if ($firstTerimaGudangId) {
                        $resolvedGrnGudangId = (int) $firstTerimaGudangId;
                    }
                }
            }

            if (!$resolvedGrnGudangId) {
                $resolvedGrnGudangId = MstGudang::resolveDefaultGudangId($user);
            }

            if (!$user->isSuperAdmin() && !$user->canAccessGudang($resolvedGrnGudangId)) {
                throw new Exception("Anda tidak memiliki hak akses ke gudang faktur yang dipilih.");
            }

            $totalBruto = 0;
            $totalDiskon = 0;
            $totalPotonganItem = 0;
            $totalDpp = 0;
            $totalPpn = 0;
            $totalNetto = 0;

            $globalDiskonPersen = (float) ($payload['diskon_persen'] ?? 0);
            $processedItems = [];

            foreach ($items as $item) {
                $qty = (float) ($item['qty'] ?? 0);
                $harga = (float) ($item['harga_satuan'] ?? 0);
                $subtotal = $qty * $harga;
                $diskonPersen = (float) ($item['diskon_persen'] ?? $globalDiskonPersen);
                $diskon = isset($item['diskon_nominal']) && (float) $item['diskon_nominal'] > 0
                    ? (float) $item['diskon_nominal']
                    : ($subtotal * ($diskonPersen / 100));
                $potongan = (float) ($item['potongan_nominal'] ?? 0);
                $ppnTipe = $item['ppn_tipe'] ?? 'NON_PPN';
                $nilaiBersih = max(0, $subtotal - $diskon - $potongan);

                $isHeaderInc = !empty($payload['is_harga_termasuk_pajak']);
                $isRowInc = isset($item['is_harga_termasuk_pajak'])
                    ? filter_var($item['is_harga_termasuk_pajak'], FILTER_VALIDATE_BOOLEAN)
                    : $isHeaderInc;

                $headerPajakId = !empty($payload['pajak_id']) ? $payload['pajak_id'] : null;
                if ($headerPajakId === 'NON_PPN') {
                    $ppnTipe = 'NON_PPN';
                } elseif ($headerPajakId && (empty($ppnTipe) || $ppnTipe === 'NON_PPN')) {
                    $ppnTipe = $headerPajakId;
                }

                $cleanPpn = strtoupper(trim(str_replace(['-', ' '], '_', (string) $ppnTipe)));
                $isInc = ($isRowInc || $cleanPpn === 'PPN_INCLUDE' || $cleanPpn === 'INCLUDE');

                $pajakObj = null;
                if (is_numeric($ppnTipe)) {
                    $pajakObj = MstPajak::find((int) $ppnTipe);
                } elseif (!empty($ppnTipe) && $ppnTipe !== 'NON_PPN' && $ppnTipe !== 'PPN_11') {
                    $pajakObj = MstPajak::where('pajak_cd', $ppnTipe)->first();
                }
                $sifatPajak = $pajakObj ? $pajakObj->sifat_pajak : (str_contains(strtoupper((string) $ppnTipe), 'PPH') ? 'POTONG' : 'TAMBAH');
                $taxTarif = $pajakObj ? (float) $pajakObj->tarif_persen : (str_contains($cleanPpn, '11') ? 11.0 : 0.0);
                $rate = $taxTarif > 0 ? ($taxTarif / 100) : 0.11;

                if (isset($item['ppn_nominal']) && is_numeric($item['ppn_nominal'])) {
                    $ppn = max(0, (float) $item['ppn_nominal']);
                    $dpp = (isset($item['dpp_nominal']) && is_numeric($item['dpp_nominal']))
                        ? max(0, (float) $item['dpp_nominal'])
                        : ($isInc && $sifatPajak !== 'POTONG' ? max(0, $nilaiBersih - $ppn) : $nilaiBersih);
                    if ($isInc && $cleanPpn !== 'NON_PPN') {
                        $netto = $nilaiBersih;
                    } elseif ($sifatPajak === 'POTONG') {
                        $netto = max(0, $dpp - $ppn);
                    } else {
                        $netto = $dpp + $ppn;
                    }
                } elseif ($isInc && $cleanPpn !== 'NON_PPN' && ($taxTarif > 0 || $cleanPpn === 'PPN_11' || $cleanPpn === 'PPN11' || $sifatPajak === 'POTONG')) {
                    if ($sifatPajak === 'POTONG') {
                        $dpp = $nilaiBersih;
                        $ppn = round($dpp * $rate, 4);
                        $netto = $nilaiBersih;
                    } else {
                        $dpp = round($nilaiBersih / (1 + $rate), 4);
                        $ppn = round($nilaiBersih - $dpp, 4);
                        $netto = $nilaiBersih;
                    }
                } elseif ($cleanPpn === 'PPN_11' || $cleanPpn === 'PPN11' || $sifatPajak === 'POTONG' || $taxTarif > 0) {
                    $dpp = $nilaiBersih;
                    $ppn = round($dpp * $rate, 4);
                    $netto = ($sifatPajak === 'POTONG') ? max(0, $dpp - $ppn) : ($dpp + $ppn);
                } else {
                    $ppnTipe = 'NON_PPN';
                    $dpp = $nilaiBersih;
                    $ppn = 0;
                    $netto = $nilaiBersih;
                }

                $processedItems[] = [
                    'terima_id'        => $item['terima_id'] ?? null,
                    'terima_dtl_id'    => $item['terima_dtl_id'] ?? null,
                    'barang_id'        => $item['barang_id'] ?? null,
                    'deskripsi'        => $item['deskripsi'] ?? 'Penerimaan Bahan Baku',
                    'qty'              => $qty,
                    'satuan'           => $item['satuan'] ?? 'KG',
                    'harga_satuan'     => $harga,
                    'subtotal'         => $subtotal,
                    'diskon_persen'    => $diskonPersen,
                    'diskon_nominal'   => $diskon,
                    'potongan_nominal'        => $potongan,
                    'ppn_tipe'                => $ppnTipe,
                    'is_harga_termasuk_pajak' => (bool) $isInc,
                    'dpp_nominal'             => $dpp,
                    'ppn_nominal'      => $ppn,
                    'total_netto'      => $netto,
                    'catatan'          => $item['catatan'] ?? null,
                ];

                $totalBruto += $subtotal;
                $totalDiskon += $diskon;
                $totalPotonganItem += $potongan;
                $totalDpp += $dpp;
                $totalPpn += ($sifatPajak === 'POTONG' ? -$ppn : $ppn);
                $totalNetto += $netto;
            }

            $existingReturRecords = \App\Models\Gudang\DatReturHdr::where('hutang_id', $hutang->hutang_id)
                ->where('deleted_st', false)
                ->get();
            $existingReturIds = $existingReturRecords->pluck('retur_id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            $requestedReturIds = (!empty($payload['retur_ids']) && is_array($payload['retur_ids']))
                ? collect($payload['retur_ids'])->map(fn ($id) => (int) $id)->unique()->sort()->values()->all()
                : [];

            $returChanged = ($requestedReturIds !== $existingReturIds) || ((int) $hutang->supplier_id !== $supplierId);

            $potonganRetur = 0;
            $returPphTotal = 0.0;
            $appliedReturIds = [];
            if ($returChanged) {
                if (!empty($existingReturIds)) {
                    \App\Models\Gudang\DatReturHdr::where('hutang_id', $hutang->hutang_id)
                        ->update([
                            'hutang_id'  => null,
                            'updated_by' => $actorName,
                            'updated_at' => now(),
                        ]);

                    $returService = app(\App\Services\Gudang\ReturPembelianService::class);
                    foreach ($existingReturIds as $rId) {
                        $returService->recordAuditLog(
                            (int) $rId,
                            'UNCLAIMED_FROM_HUTANG',
                            $user,
                            ['hutang_id' => null, 'previous_hutang_no' => $hutang->hutang_no],
                            "Tautan Credit Note dilepas dari faktur hutang {$hutang->hutang_no}."
                        );
                    }
                }

                if (!empty($requestedReturIds)) {
                    $returRecords = \App\Models\Gudang\DatReturHdr::whereIn('retur_id', $requestedReturIds)
                        ->where('supplier_id', $supplierId)
                        ->where('tindakan_cd', 'CREDIT_NOTE')
                        ->where('status_cd', 'COMPLETED')
                        ->whereNull('hutang_id')
                        ->where('deleted_st', false)
                        ->lockForUpdate()
                        ->get();
                    foreach ($returRecords as $ret) {
                        if (!$user->isSuperAdmin() && !$user->canAccessGudang($ret->gudang_id ? (int) $ret->gudang_id : null)) {
                            throw new Exception("Anda tidak memiliki hak akses ke gudang retur {$ret->retur_no}.");
                        }
                        $potonganRetur += (float) $ret->total_nominal;
                        $returPphTotal += (float) ($ret->pph_nominal ?? 0);
                        $appliedReturIds[] = $ret->retur_id;
                    }
                } else {
                    $potonganRetur = (float) ($payload['total_potongan_retur'] ?? 0);
                }
            } else {
                if (!empty($existingReturIds)) {
                    foreach ($existingReturRecords as $ret) {
                        $potonganRetur += (float) $ret->total_nominal;
                        $returPphTotal += (float) ($ret->pph_nominal ?? 0);
                    }
                } else {
                    $potonganRetur = (float) ($payload['total_potongan_retur'] ?? 0);
                }
            }

            $biayaOngkir = (float) ($payload['biaya_ongkir'] ?? 0);
            $tonaseKg = (float) ($payload['tonase_kg'] ?? 0);
            $ongkirTarifPerKg = (float) ($payload['ongkir_tarif_per_kg'] ?? 0);
            $uangMukaNominal = (float) ($payload['uang_muka_nominal'] ?? 0);

            $pphPajakId = isset($payload['pph_pajak_id']) ? trim((string) $payload['pph_pajak_id']) : '';
            $pphPajakObj = ($pphPajakId !== '' && is_numeric($pphPajakId)) ? MstPajak::find((int) $pphPajakId) : null;
            if ($pphPajakObj) {
                $pphJenis = $pphPajakObj->pajak_cd;
                $pphPersen = max(0, min(100, (float) $pphPajakObj->tarif_persen));
                $totalPph = $pphPersen > 0 ? round($totalDpp * ($pphPersen / 100), 2) : 0;
            } else {
                $pphJenis = !empty($payload['pph_jenis']) ? trim((string) $payload['pph_jenis']) : 'NON_PPH';
                $pphPersen = max(0, min(100, (float) ($payload['pph_persen'] ?? 0)));
                $totalPph = max(0, (float) ($payload['total_pph'] ?? 0));
                if ($pphPajakId === 'NON_PPH' || strtoupper($pphJenis) === 'NON_PPH') {
                    $pphJenis = 'NON_PPH';
                    $pphPersen = 0;
                    $totalPph = 0;
                } elseif ($totalPph <= 0 && $pphPersen > 0) {
                    $totalPph = round($totalDpp * ($pphPersen / 100), 2);
                }
            }

            $grossPph = $totalPph;
            $returPphApplied = $grossPph > 0 ? min($grossPph, round($returPphTotal, 2)) : 0.0;
            $totalPph = max(0.0, round($grossPph - $returPphApplied, 2));

            $totalNettoAkhir = max(0, round(($totalNetto - $potonganRetur) + $biayaOngkir - $grossPph, 2));
            $totalDibayar = min($totalNettoAkhir, $uangMukaNominal);
            $sisaHutang = max(0, $totalNettoAkhir - $totalDibayar);
            $statusBayar = ($sisaHutang <= 0 && $totalNettoAkhir > 0)
                ? 'LUNAS'
                : (($totalDibayar > 0) ? 'SEBAGIAN' : 'BELUM_LUNAS');

            $lampiranPath = $this->resolveUpdatedLampiranPath(
                $payload['lampiran_file'] ?? null,
                $hutang->lampiran_path,
                $payload['remove_lampiran'] ?? false
            );

            $existingDetails = $hutang->details->where('deleted_st', false)->values();
            $beforeSnapshot = $this->extractHutangAuditSnapshot(
                $hutang,
                null,
                $this->summarizeHutangItemsForAudit($existingDetails)
            );
            $itemsChanged = $existingDetails->count() !== count($processedItems);
            if (!$itemsChanged) {
                foreach ($processedItems as $idx => $pItem) {
                    $oldDtl = $existingDetails[$idx];
                    if (
                        (int) ($oldDtl->terima_id ?? 0) !== (int) ($pItem['terima_id'] ?? 0)
                        || (int) ($oldDtl->terima_dtl_id ?? 0) !== (int) ($pItem['terima_dtl_id'] ?? 0)
                        || (int) ($oldDtl->barang_id ?? 0) !== (int) ($pItem['barang_id'] ?? 0)
                        || (string) ($oldDtl->deskripsi ?? '') !== (string) ($pItem['deskripsi'] ?? '')
                        || (string) ($oldDtl->satuan ?? '') !== (string) ($pItem['satuan'] ?? '')
                        || abs((float) $oldDtl->qty - (float) $pItem['qty']) > 0.0001
                        || abs((float) $oldDtl->harga_satuan - (float) $pItem['harga_satuan']) > 0.0001
                        || abs((float) $oldDtl->subtotal - (float) $pItem['subtotal']) > 0.0001
                        || abs((float) $oldDtl->diskon_persen - (float) $pItem['diskon_persen']) > 0.0001
                        || abs((float) $oldDtl->diskon_nominal - (float) $pItem['diskon_nominal']) > 0.0001
                        || abs((float) $oldDtl->potongan_nominal - (float) $pItem['potongan_nominal']) > 0.0001
                        || (string) ($oldDtl->ppn_tipe ?? '') !== (string) ($pItem['ppn_tipe'] ?? '')
                        || (bool) ($oldDtl->is_harga_termasuk_pajak ?? false) !== (bool) ($pItem['is_harga_termasuk_pajak'] ?? false)
                        || abs((float) $oldDtl->dpp_nominal - (float) $pItem['dpp_nominal']) > 0.0001
                        || abs((float) $oldDtl->ppn_nominal - (float) $pItem['ppn_nominal']) > 0.0001
                        || abs((float) $oldDtl->total_netto - (float) $pItem['total_netto']) > 0.0001
                        || (string) ($oldDtl->catatan ?? '') !== (string) ($pItem['catatan'] ?? '')
                    ) {
                        $itemsChanged = true;
                        break;
                    }
                }
            }

            $isHeaderInclude = array_key_exists('is_harga_termasuk_pajak', $payload)
                ? filter_var($payload['is_harga_termasuk_pajak'], FILTER_VALIDATE_BOOLEAN)
                : collect($processedItems)->contains('is_harga_termasuk_pajak', true);

            $hutang->fill([
                'supplier_id'             => $supplierId,
                'gudang_id'               => $resolvedGrnGudangId,
                'po_no'                   => $payload['po_no'] ?? $hutang->po_no,
                'tgl_tagihan'             => $tglTagihan,
                'tgl_jatuh_tempo'         => $tglTempo,
                'no_faktur_supplier'      => $noFakturSupp,
                'no_surat_jalan_supplier' => $noSuratJalanSupp,
                'no_faktur_pajak'         => $noFakturPajak,
                'total_bruto'             => $totalBruto,
                'total_diskon'            => $totalDiskon,
                'total_potongan_item'     => $totalPotonganItem,
                'total_potongan_retur'    => $potonganRetur,
                'total_ppn'               => $totalPpn,
                'is_harga_termasuk_pajak' => $isHeaderInclude,
                'pph_jenis'               => $pphJenis,
                'pph_persen'              => $pphPersen,
                'total_pph'               => $totalPph,
                'biaya_ongkir'            => $biayaOngkir,
                'tonase_kg'               => $tonaseKg,
                'ongkir_tarif_per_kg'     => $ongkirTarifPerKg,
                'uang_muka_nominal'       => $uangMukaNominal,
                'total_tagihan'           => $totalNettoAkhir,
                'total_dibayar'           => $totalDibayar,
                'sisa_hutang'             => $sisaHutang,
                'status_pembayaran'       => $statusBayar,
                'catatan'                 => $payload['catatan'] ?? null,
                'lampiran_path'           => $lampiranPath,
            ]);

            $headerDirty = $hutang->isDirty();

            if ($headerDirty || $itemsChanged || $returChanged) {
                $hutang->updated_by = $actorName;
                $hutang->version_no = ((int) ($hutang->version_no ?? 1)) + 1;
                $hutang->save();
            }

            if ($returChanged && !empty($appliedReturIds)) {
                \App\Models\Gudang\DatReturHdr::whereIn('retur_id', $appliedReturIds)
                    ->update([
                        'hutang_id'  => $hutang->hutang_id,
                        'updated_by' => $actorName,
                        'updated_at' => now(),
                    ]);

                $returService = app(\App\Services\Gudang\ReturPembelianService::class);
                foreach ($appliedReturIds as $rId) {
                    $returService->recordAuditLog(
                        (int) $rId,
                        'CLAIMED_TO_HUTANG',
                        $user,
                        ['hutang_id' => $hutang->hutang_id, 'hutang_no' => $hutang->hutang_no],
                        "Credit Note ditautkan ke faktur hutang {$hutang->hutang_no}."
                    );
                }
            }

            if ($itemsChanged) {
                $hutang->details()->where('deleted_st', false)->update([
                    'deleted_st' => true,
                    'active_st'  => false,
                    'deleted_by' => $actorName,
                    'deleted_at' => now(),
                    'updated_by' => $actorName,
                ]);

                foreach ($processedItems as $pItem) {
                    DatHutangDtl::create([
                        'hutang_id'        => $hutang->hutang_id,
                        'terima_id'        => $pItem['terima_id'],
                        'terima_dtl_id'    => $pItem['terima_dtl_id'],
                        'barang_id'        => $pItem['barang_id'],
                        'deskripsi'        => $pItem['deskripsi'],
                        'qty'              => $pItem['qty'],
                        'satuan'           => $pItem['satuan'],
                        'harga_satuan'     => $pItem['harga_satuan'],
                        'subtotal'         => $pItem['subtotal'],
                        'diskon_persen'    => $pItem['diskon_persen'],
                        'diskon_nominal'   => $pItem['diskon_nominal'],
                        'potongan_nominal'        => $pItem['potongan_nominal'],
                        'ppn_tipe'                => $pItem['ppn_tipe'],
                        'is_harga_termasuk_pajak' => $pItem['is_harga_termasuk_pajak'],
                        'dpp_nominal'             => $pItem['dpp_nominal'],
                        'ppn_nominal'      => $pItem['ppn_nominal'],
                        'total_netto'      => $pItem['total_netto'],
                        'catatan'          => $pItem['catatan'],
                        'created_by'       => $actorName,
                        'updated_by'       => $actorName,
                    ]);
                }
            }

            $afterSnapshot = $this->extractHutangAuditSnapshot(
                $hutang,
                null,
                $this->summarizeHutangItemsForAudit($processedItems)
            );
            $changes = $this->collectHutangFieldDiffs($beforeSnapshot, $afterSnapshot);
            if (!empty($changes)) {
                $this->recordHutangAuditLog(
                    $hutang,
                    'EDITED',
                    $user,
                    $changes,
                    'Perubahan draft faktur pembelian.'
                );
            }

            return $hutang->fresh(['details', 'supplier']);
        });
    }

    /**
     * Hapus / Batalkan Tagihan Hutang
     */
    public function destroy(DatHutangHdr|int $hutangOrId, ?User $user = null): void
    {
        $hutang = $hutangOrId instanceof DatHutangHdr
            ? $hutangOrId
            : DatHutangHdr::where('deleted_st', false)->findOrFail($hutangOrId);

        $actor = $user ?? auth()->user();
        $actorName = $actor?->name ?? 'SYSTEM';

        if ($actor && !$this->canUserAccessHutang($hutang, $actor)) {
            throw new Exception("Anda tidak memiliki hak akses untuk membatalkan faktur {$hutang->hutang_no}.");
        }

        if ($hutang->tgl_tagihan) {
            $this->periodeService->assertPeriodOpen($hutang->tgl_tagihan->toDateString(), 'pembatalan faktur');
        }

        if ($hutang->status_cd === 'POSTED' && $actor && !$actor->canCreateJurnal()) {
            throw new Exception("Faktur {$hutang->hutang_no} sudah diverifikasi dan diposting ke Jurnal Umum (POSTED). Hanya tim Akuntansi atau Super Admin yang dapat membatalkannya.");
        }

        if ($hutang->total_dibayar > 0) {
            throw new Exception("Tagihan {$hutang->hutang_no} tidak dapat dihapus karena sudah memiliki riwayat pembayaran (Total terbayar: Rp " . number_format($hutang->total_dibayar, 0, ',', '.') . "). Silakan batalkan transaksi pembayaran terlebih dahulu.");
        }

        DB::transaction(function () use ($hutang, $actor, $actorName) {
            $lockedHutang = DatHutangHdr::with(['supplier'])
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->findOrFail($hutang->hutang_id);

            // Lepaskan tautan Credit Note Retur agar tidak terkunci dan bisa dipakai lagi
            $unlinkedReturIds = \App\Models\Gudang\DatReturHdr::where('hutang_id', $lockedHutang->hutang_id)
                ->pluck('retur_id')
                ->all();
            if (!empty($unlinkedReturIds)) {
                \App\Models\Gudang\DatReturHdr::whereIn('retur_id', $unlinkedReturIds)
                    ->update([
                        'hutang_id'  => null,
                        'updated_by' => $actorName,
                        'updated_at' => now(),
                    ]);

                $returService = app(\App\Services\Gudang\ReturPembelianService::class);
                foreach ($unlinkedReturIds as $rId) {
                    $returService->recordAuditLog(
                        (int) $rId,
                        'UNCLAIMED_FROM_HUTANG',
                        $user,
                        ['hutang_id' => null, 'previous_hutang_no' => $lockedHutang->hutang_no],
                        "Tautan Credit Note dilepas karena faktur hutang {$lockedHutang->hutang_no} dibatalkan."
                    );
                }
            }

            $oldStatus = $lockedHutang->status_cd ?: 'DRAFT';
            $catatanBaru = $lockedHutang->catatan;
            $jurnalPembalikNo = null;

            // Jika faktur sudah POSTED dan memiliki jurnal, terbitkan Jurnal Pembalik tanpa menghapus jurnal asli
            if ($lockedHutang->status_cd === 'POSTED' && !empty($lockedHutang->jurnal_id)) {
                $tglPembalik = now()->toDateString();
                $this->periodeService->assertPeriodOpen($tglPembalik, 'penerbitan jurnal pembalik');

                $jurnalAsli = DatJurnalHdr::with(['details' => function ($q) {
                    $q->where('deleted_st', false);
                }, 'details.coa'])
                    ->where('deleted_st', false)
                    ->find($lockedHutang->jurnal_id);

                if (!$jurnalAsli) {
                    $jurnalAsli = DatJurnalHdr::with(['details' => function ($q) {
                        $q->where('deleted_st', false);
                    }, 'details.coa'])
                        ->where('ref_no', $lockedHutang->hutang_no)
                        ->where('deleted_st', false)
                        ->first();
                }

                if ($jurnalAsli && $jurnalAsli->details->isNotEmpty()) {
                    $suppName = $lockedHutang->supplier?->supplier_nm ?? 'Supplier';
                    $keteranganPembalik = "Jurnal Pembalik Pembatalan Faktur {$lockedHutang->hutang_no} - {$suppName}";

                    $reversedEntries = [];
                    foreach ($jurnalAsli->details as $dtl) {
                        $reversedEntries[] = [
                            'coa_id'     => $dtl->coa_id,
                            'kode_akun'  => $dtl->coa?->kode_akun,
                            'debet'      => (float) $dtl->kredit,
                            'kredit'     => (float) $dtl->debet,
                            'keterangan' => "Pembalik ({$jurnalAsli->jurnal_no}): " . ($dtl->keterangan ?: $keteranganPembalik),
                        ];
                    }

                    $jurnalPembalik = $this->jurnalService->catatJurnal(
                        tipeTransaksi: 'JURNAL_PEMBALIK',
                        tglJurnal: $tglPembalik,
                        refNo: $lockedHutang->hutang_no . '-VOID',
                        refId: $lockedHutang->hutang_id,
                        keterangan: $keteranganPembalik,
                        entries: $reversedEntries,
                        user: $actor
                    );

                    $jurnalPembalikNo = $jurnalPembalik->jurnal_no;
                    $catatanBaru = trim(($catatanBaru ? $catatanBaru . ' | ' : '') . "Dibatalkan dengan Jurnal Pembalik {$jurnalPembalik->jurnal_no}");
                }
            }

            $lockedHutang->details()->where('deleted_st', false)->update([
                'deleted_st' => true,
                'active_st'  => false,
                'deleted_by' => $actorName,
                'updated_by' => $actorName,
            ]);

            $lockedHutang->update([
                'status_pembayaran' => 'DIBATALKAN',
                'status_cd'         => 'DIBATALKAN',
                'sisa_hutang'       => 0,
                'catatan'           => $catatanBaru,
                'deleted_st'        => true,
                'active_st'         => false,
                'deleted_by'        => $actorName,
                'updated_by'        => $actorName,
            ]);

            $voidChanges = [
                [
                    'field' => 'status_cd',
                    'label' => 'Status Dokumen',
                    'old'   => $oldStatus,
                    'new'   => 'DIBATALKAN',
                ],
            ];
            if ($jurnalPembalikNo) {
                $voidChanges[] = [
                    'field' => 'jurnal_pembalik',
                    'label' => 'Jurnal Pembalik',
                    'old'   => '-',
                    'new'   => $jurnalPembalikNo,
                ];
            }

            $this->recordHutangAuditLog(
                $lockedHutang,
                'VOIDED',
                $actor,
                $voidChanges,
                $jurnalPembalikNo
                    ? "Faktur dibatalkan dengan jurnal pembalik {$jurnalPembalikNo}."
                    : 'Faktur dibatalkan.'
            );
        });
    }

    /**
     * Catat jejak audit perubahan faktur pembelian secara aman.
     */
    public function recordHutangAuditLog(
        DatHutangHdr $hutang,
        string $aksi,
        ?User $user = null,
        array $changes = [],
        ?string $catatan = null
    ): void {
        if (!Schema::hasTable('dat_hutang_audit_log')) {
            return;
        }

        $actor = $user ?? auth()->user();

        DatHutangAuditLog::create([
            'hutang_id'    => $hutang->hutang_id,
            'aksi'         => strtoupper(trim($aksi)),
            'user_id'      => $actor?->id,
            'user_name'    => $actor?->name ?? 'SYSTEM',
            'changes_json' => !empty($changes) ? array_values($changes) : null,
            'catatan'      => $catatan,
            'created_at'   => now(),
        ]);
    }

    /**
     * Ambil snapshot field faktur untuk kebutuhan perbandingan audit.
     */
    protected function extractHutangAuditSnapshot(
        DatHutangHdr $hutang,
        ?float $mmbtuVendor = null,
        ?string $detailItemsSummary = null
    ): array {
        $snapshot = [
            'supplier_id'             => $hutang->supplier_id ? (int) $hutang->supplier_id : null,
            'lokasi_pabrik'           => $hutang->lokasi_pabrik,
            'periode_bulan'           => $hutang->periode_bulan,
            'tgl_tagihan'             => $hutang->tgl_tagihan?->toDateString(),
            'tgl_jatuh_tempo'         => $hutang->tgl_jatuh_tempo?->toDateString(),
            'no_faktur_supplier'      => $hutang->no_faktur_supplier,
            'no_surat_jalan_supplier' => $hutang->no_surat_jalan_supplier,
            'no_faktur_pajak'         => $hutang->no_faktur_pajak,
            'total_bruto'             => (float) ($hutang->total_bruto ?? 0),
            'total_diskon'            => (float) ($hutang->total_diskon ?? 0),
            'total_potongan_item'     => (float) ($hutang->total_potongan_item ?? 0),
            'total_potongan_retur'    => (float) ($hutang->total_potongan_retur ?? 0),
            'total_ppn'               => (float) ($hutang->total_ppn ?? 0),
            'pph_jenis'               => $hutang->pph_jenis,
            'total_pph'               => (float) ($hutang->total_pph ?? 0),
            'biaya_ongkir'            => (float) ($hutang->biaya_ongkir ?? 0),
            'uang_muka_nominal'       => (float) ($hutang->uang_muka_nominal ?? 0),
            'total_tagihan'           => (float) ($hutang->total_tagihan ?? 0),
            'lampiran_path'           => $hutang->lampiran_path,
            'catatan'                 => $hutang->catatan,
        ];

        if ($mmbtuVendor !== null) {
            $snapshot['mmbtu_vendor'] = round($mmbtuVendor, 4);
        }

        if ($detailItemsSummary !== null) {
            $snapshot['detail_items'] = $detailItemsSummary;
        }

        return $snapshot;
    }

    /**
     * Ringkas rincian item faktur menjadi string deterministik untuk audit diff.
     */
    protected function summarizeHutangItemsForAudit(iterable $items): string
    {
        $parts = [];
        foreach ($items as $item) {
            $isObj = is_object($item);
            $desc = trim((string) ($isObj ? ($item->deskripsi ?? '') : ($item['deskripsi'] ?? '')));
            $qty = (float) ($isObj ? ($item->qty ?? 0) : ($item['qty'] ?? 0));
            $satuan = trim((string) ($isObj ? ($item->satuan ?? '') : ($item['satuan'] ?? '')));
            $harga = (float) ($isObj ? ($item->harga_satuan ?? 0) : ($item['harga_satuan'] ?? 0));
            $netto = (float) ($isObj ? ($item->total_netto ?? 0) : ($item['total_netto'] ?? 0));

            $qtyFmt = rtrim(rtrim(number_format($qty, 4, ',', '.'), '0'), ',');
            $parts[] = ($desc ?: 'Item') . " ({$qtyFmt} {$satuan} @ Rp " . number_format($harga, 0, ',', '.') . " = Rp " . number_format($netto, 0, ',', '.') . ")";
        }

        return !empty($parts) ? implode('; ', $parts) : '-';
    }

    /**
     * Bandingkan snapshot lama & baru menjadi daftar perubahan terformat rapi.
     */
    public function collectHutangFieldDiffs(array $before, array $after): array
    {
        $fieldLabels = [
            'supplier_id'             => 'Supplier',
            'lokasi_pabrik'           => 'Pabrik',
            'periode_bulan'           => 'Periode',
            'tgl_tagihan'             => 'Tgl Tagihan',
            'tgl_jatuh_tempo'         => 'Jatuh Tempo',
            'no_faktur_supplier'      => 'No. Faktur Supplier',
            'no_surat_jalan_supplier' => 'No. Surat Jalan',
            'no_faktur_pajak'         => 'No. Faktur Pajak',
            'total_bruto'             => 'Total Bruto',
            'total_diskon'            => 'Diskon Global',
            'total_potongan_item'     => 'Potongan Item',
            'total_potongan_retur'    => 'Potongan Retur',
            'total_ppn'               => 'PPN',
            'pph_jenis'               => 'Jenis PPh',
            'total_pph'               => 'PPh',
            'biaya_ongkir'            => 'Ongkos Angkut',
            'uang_muka_nominal'       => 'Uang Muka / DP',
            'total_tagihan'           => 'Total Tagihan',
            'lampiran_path'           => 'Lampiran',
            'catatan'                 => 'Catatan',
            'mmbtu_vendor'            => 'Volume Gas (MMBTU)',
            'detail_items'            => 'Rincian Item',
        ];

        $moneyFields = [
            'total_bruto',
            'total_diskon',
            'total_potongan_item',
            'total_potongan_retur',
            'total_ppn',
            'total_pph',
            'biaya_ongkir',
            'uang_muka_nominal',
            'total_tagihan',
        ];

        $dateFields = ['tgl_tagihan', 'tgl_jatuh_tempo'];

        $supplierNames = [];
        if (array_key_exists('supplier_id', $before) || array_key_exists('supplier_id', $after)) {
            $ids = array_values(array_filter(array_unique([
                $before['supplier_id'] ?? null,
                $after['supplier_id'] ?? null,
            ])));
            if (!empty($ids)) {
                $supplierNames = MstSupplier::whereIn('supplier_id', $ids)
                    ->pluck('supplier_nm', 'supplier_id')
                    ->toArray();
            }
        }

        $formatValue = function (string $field, mixed $val) use ($moneyFields, $dateFields, $supplierNames): string {
            if (in_array($field, $moneyFields, true)) {
                return 'Rp ' . number_format((float) ($val ?? 0), 0, ',', '.');
            }
            if ($field === 'mmbtu_vendor') {
                return rtrim(rtrim(number_format((float) ($val ?? 0), 4, ',', '.'), '0'), ',') . ' MMBTU';
            }
            if (in_array($field, $dateFields, true)) {
                if (empty($val)) {
                    return '-';
                }
                try {
                    return Carbon::parse($val)->format('d M Y');
                } catch (\Throwable) {
                    return (string) $val;
                }
            }
            if ($field === 'supplier_id') {
                if (empty($val)) {
                    return '-';
                }
                return $supplierNames[(int) $val] ?? ('Supplier #' . $val);
            }
            if ($field === 'lampiran_path') {
                return empty($val) ? 'Tidak ada' : basename((string) $val);
            }
            $str = trim((string) ($val ?? ''));
            return $str !== '' ? $str : '-';
        };

        $diffs = [];
        foreach ($fieldLabels as $field => $label) {
            if (!array_key_exists($field, $before) && !array_key_exists($field, $after)) {
                continue;
            }

            $oldRaw = $before[$field] ?? null;
            $newRaw = $after[$field] ?? null;

            $isChanged = false;
            if (in_array($field, $moneyFields, true) || $field === 'mmbtu_vendor') {
                $isChanged = abs((float) ($oldRaw ?? 0) - (float) ($newRaw ?? 0)) > 0.0001;
            } elseif (in_array($field, $dateFields, true)) {
                $oldDate = !empty($oldRaw) ? Carbon::parse($oldRaw)->toDateString() : '';
                $newDate = !empty($newRaw) ? Carbon::parse($newRaw)->toDateString() : '';
                $isChanged = $oldDate !== $newDate;
            } elseif ($field === 'supplier_id') {
                $isChanged = (int) ($oldRaw ?? 0) !== (int) ($newRaw ?? 0);
            } else {
                $isChanged = trim((string) ($oldRaw ?? '')) !== trim((string) ($newRaw ?? ''));
            }

            if ($isChanged) {
                $diffs[] = [
                    'field' => $field,
                    'label' => $label,
                    'old'   => $formatValue($field, $oldRaw),
                    'new'   => $formatValue($field, $newRaw),
                ];
            }
        }

        return $diffs;
    }
}

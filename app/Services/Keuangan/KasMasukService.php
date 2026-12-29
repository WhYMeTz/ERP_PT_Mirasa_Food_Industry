<?php

namespace App\Services\Keuangan;

use App\Models\Keuangan\DatBayarPiutangHdr;
use App\Models\Keuangan\DatKasMasukDtl;
use App\Models\Keuangan\DatKasMasukHdr;
use App\Models\Keuangan\DatKasMutasi;
use App\Models\Akuntansi\MstCoa;
use App\Models\Keuangan\MstKasBank;
use App\Models\Keuangan\MstKategoriPenerimaan;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;

class KasMasukService
{
    protected JurnalService $jurnalService;
    protected PengaturanJurnalService $pengaturanJurnalService;

    public function __construct(
        JurnalService $jurnalService,
        ?PengaturanJurnalService $pengaturanJurnalService = null
    ) {
        $this->jurnalService = $jurnalService;
        $this->pengaturanJurnalService = $pengaturanJurnalService ?? app(PengaturanJurnalService::class);
    }

    /**
     * Generate Nomor Bukti Kas Masuk (BKM): BKM-YYYYMM-XXXX
     * Sinkron antara BKM Kas Masuk Operasional dan BKM Pelunasan Piutang agar tidak bentrok.
     */
    public function generateBkmNo(?string $date = null): string
    {
        $dt = $date ? Carbon::parse($date) : now();
        $prefix = 'BKM-' . $dt->format('Ym') . '-';

        $lastMasuk = DatKasMasukHdr::where('bkm_no', 'LIKE', "{$prefix}%")
            ->orderBy('bkm_no', 'desc')
            ->value('bkm_no');

        $lastPiutang = DatBayarPiutangHdr::where('bkm_no', 'LIKE', "{$prefix}%")
            ->orderBy('bkm_no', 'desc')
            ->value('bkm_no');

        $numMasuk = $lastMasuk ? (int) substr($lastMasuk, -4) : 0;
        $numPiutang = $lastPiutang ? (int) substr($lastPiutang, -4) : 0;

        $maxNum = max($numMasuk, $numPiutang);
        $nextNumber = str_pad($maxNum + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $nextNumber;
    }

    /**
     * Dapatkan daftar transaksi BKM dengan paginasi dan filter
     */
    public function getKasMasukListPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = DatKasMasukHdr::with(['kasBank.coa', 'customer', 'karyawan', 'details', 'jurnal', 'coa', 'kategoriPenerimaan.coaDefault'])
            ->where('deleted_st', false);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('bkm_no', 'ILIKE', "%{$search}%")
                  ->orWhere('penyetor_nama', 'ILIKE', "%{$search}%")
                  ->orWhere('no_referensi_bank', 'ILIKE', "%{$search}%")
                  ->orWhere('catatan', 'ILIKE', "%{$search}%")
                  ->orWhereHas('details', function ($qd) use ($search) {
                      $qd->where('uraian', 'ILIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($filters['status']) && $filters['status'] !== 'ALL') {
            $query->where('status_cd', $filters['status']);
        }

        if (!empty($filters['kas_bank_id'])) {
            $query->where('kas_bank_id', $filters['kas_bank_id']);
        }

        if (!empty($filters['kategori'])) {
            $katFilter = trim((string) $filters['kategori']);
            $query->where(function ($q) use ($katFilter) {
                $q->where('kategori_penerimaan', $katFilter);
                if (ctype_digit($katFilter)) {
                    $q->orWhere('kategori_penerimaan_id', (int) $katFilter);
                }
            });
        }

        if (!empty($filters['metode_terima'])) {
            $query->where('metode_terima', $filters['metode_terima']);
        }

        if (!empty($filters['tgl_mulai'])) {
            $query->whereDate('tgl_terima', '>=', $filters['tgl_mulai']);
        }

        if (!empty($filters['tgl_selesai'])) {
            $query->whereDate('tgl_terima', '<=', $filters['tgl_selesai']);
        }

        return $query->orderBy('tgl_terima', 'desc')
                     ->orderBy('bkm_id', 'desc')
                     ->paginate($perPage)
                     ->withQueryString();
    }

    /**
     * Hitung jumlah status dokumen BKM untuk Segmented Tab Filter
     */
    public function getStatusCounts(): array
    {
        $base = DatKasMasukHdr::where('deleted_st', false);

        return [
            'all'    => (clone $base)->count(),
            'draft'  => (clone $base)->where('status_cd', 'DRAFT')->count(),
            'posted' => (clone $base)->where('status_cd', 'POSTED')->count(),
            'void'   => (clone $base)->where('status_cd', 'VOID')->count(),
        ];
    }

    /**
     * Metrik KPI Penerimaan Kas & Bank (Fokus Operasional Kasir Harian)
     */
    public function getKpiMetrics(): array
    {
        $today = now()->toDateString();
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();

        $base = DatKasMasukHdr::where('deleted_st', false);

        // 1. Kas Masuk Hari Ini (non-VOID)
        $hariIniBase = (clone $base)->where('status_cd', '!=', 'VOID')->whereDate('tgl_terima', $today);
        $totalHariIni = (float) (clone $hariIniBase)->sum('total_terima');
        $countHariIni = (int) (clone $hariIniBase)->count();

        // 2. Kas Masuk Bulan Ini (non-VOID)
        $bulanIniBase = (clone $base)->where('status_cd', '!=', 'VOID')->whereBetween('tgl_terima', [$startOfMonth, $endOfMonth]);
        $totalBulanIni = (float) (clone $bulanIniBase)->sum('total_terima');
        $countBulanIni = (int) (clone $bulanIniBase)->count();

        // 3. Menunggu Verifikasi Akuntan (DRAFT)
        $draftBase = (clone $base)->where('status_cd', 'DRAFT');
        $countDraft = (int) (clone $draftBase)->count();
        $totalDraft = (float) (clone $draftBase)->sum('total_terima');

        // 4. Total Transaksi Terverifikasi (POSTED) & Rekening Kas/Bank Terlibat
        $countPosted = (int) (clone $base)->where('status_cd', 'POSTED')->count();
        $totalPosted = (float) (clone $base)->where('status_cd', 'POSTED')->sum('total_terima');
        $totalRekeningAktif = (int) MstKasBank::where('deleted_st', false)->where('active_st', true)->count();

        return [
            'total_hari_ini'       => $totalHariIni,
            'count_hari_ini'       => $countHariIni,
            'total_bulan_ini'      => $totalBulanIni,
            'count_bulan_ini'      => $countBulanIni,
            'count_draft'          => $countDraft,
            'total_draft'          => $totalDraft,
            'count_posted'         => $countPosted,
            'total_posted'         => $totalPosted,
            'total_rekening_aktif' => $totalRekeningAktif,
        ];
    }

    /**
     * Dapatkan detail BKM berdasarkan ID
     */
    public function getById(int $id): DatKasMasukHdr
    {
        return DatKasMasukHdr::with(['kasBank.coa', 'customer', 'karyawan', 'details', 'jurnal.details.coa', 'coa', 'kategoriPenerimaan.coaDefault'])
            ->where('deleted_st', false)
            ->findOrFail($id);
    }

    /**
     * Simpan Transaksi Bukti Kas Masuk (BKM) dengan auto-jurnal langsung saat simpan.
     * - Resolve kategori penerimaan & COA kredit default dari Master Kategori Penerimaan (atau override COA akuntansi).
     * - Saldo kas/bank fisik bertambah, mutasi kas tercatat, dan Jurnal Umum GL langsung diterbitkan (POSTED).
     */
    public function storeKasMasuk(array $payload, User $user): DatKasMasukHdr
    {
        return DB::transaction(function () use ($payload, $user) {
            $kasBankId = (int) $payload['kas_bank_id'];
            $tglTerima = Carbon::parse($payload['tgl_terima'] ?? now()->toDateString())->toDateString();
            $items     = $payload['items'] ?? [];

            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 baris rincian penerimaan kas.");
            }

            $totalTerima = 0;
            foreach ($items as $item) {
                $nom = (float) ($item['nominal'] ?? 0);
                if ($nom <= 0) {
                    throw new Exception("Nominal pada setiap rincian harus lebih besar dari Rp 0.");
                }
                $totalTerima += $nom;
            }

            if ($totalTerima <= 0) {
                throw new Exception("Total nominal penerimaan harus lebih besar dari Rp 0.");
            }

            // Resolve Master Kategori Penerimaan dan Akun COA Kredit
            $kategoriId  = !empty($payload['kategori_penerimaan_id']) ? (int) $payload['kategori_penerimaan_id'] : null;
            $kategoriCd  = !empty($payload['kategori_penerimaan']) ? trim((string) $payload['kategori_penerimaan']) : null;
            $kategoriObj = null;

            if ($kategoriId) {
                $kategoriObj = MstKategoriPenerimaan::with('coaDefault')
                    ->where('deleted_st', false)
                    ->find($kategoriId);

                if (!$kategoriObj) {
                    throw new Exception("Kategori penerimaan yang dipilih tidak ditemukan di Master Data.");
                }

                $kategoriCd = $kategoriObj->kode_kategori;
            } elseif ($kategoriCd) {
                $kategoriObj = MstKategoriPenerimaan::with('coaDefault')
                    ->where('deleted_st', false)
                    ->where('kode_kategori', $kategoriCd)
                    ->first();

                if ($kategoriObj) {
                    $kategoriId = $kategoriObj->kategori_id;
                    $kategoriCd = $kategoriObj->kode_kategori;
                }
            } else {
                throw new Exception("Kategori penerimaan kas wajib dipilih.");
            }

            $overrideCoaId = !empty($payload['coa_id']) ? (int) $payload['coa_id'] : null;
            $resolvedCoaId = $overrideCoaId ?: ($kategoriObj?->coa_id_default ? (int) $kategoriObj->coa_id_default : null);

            // Fallback khusus untuk pelunasan piutang dari modul Penjualan (Faktur / SO)
            if (!$resolvedCoaId && $kategoriCd === 'PELUNASAN_PIUTANG') {
                $resolvedCoaId = $this->pengaturanJurnalService->getCoaId('PIUTANG_USAHA');
                if (!$resolvedCoaId) {
                    $kodePiutang = $this->pengaturanJurnalService->getCoaKode('PIUTANG_USAHA', '1120');
                    $resolvedCoaId = MstCoa::where('deleted_st', false)
                        ->where('kode_akun', $kodePiutang)
                        ->value('coa_id');
                }
            }

            // Fallback default COA Kredit BKM dari Pengaturan Jurnal (selain PELUNASAN_PIUTANG)
            if (!$resolvedCoaId && $kategoriCd !== 'PELUNASAN_PIUTANG') {
                $resolvedCoaId = $this->resolveFallbackKreditCoaId();
            }

            if (!$resolvedCoaId) {
                $namaKat = $kategoriObj?->nama_kategori ?? $kategoriCd;
                throw new Exception("Kategori penerimaan '{$namaKat}' belum memiliki pemetaan Akun COA default. Lengkapi di Master Kategori Penerimaan atau Pemetaan Akun Jurnal terlebih dahulu.");
            }

            $coaLawan = MstCoa::where('deleted_st', false)->find($resolvedCoaId);
            if (!$coaLawan) {
                throw new Exception("Akun COA kredit penerimaan (ID: {$resolvedCoaId}) tidak ditemukan di Master Data COA.");
            }

            $kasBank = MstKasBank::with('coa')
                ->where('deleted_st', false)
                ->where('active_st', true)
                ->lockForUpdate()
                ->findOrFail($kasBankId);

            $kasBankCoa = $this->resolveKasBankCoa($kasBank);

            if (!$kasBankCoa) {
                $kasBankKodeAkun = $kasBank->getCoaKodeAkun();
                throw new Exception("Akun COA untuk rekening kas/bank '{$kasBank->nama_akun}' (kode {$kasBankKodeAkun}) belum terpetakan di Master Data.");
            }

            $bkmNo = !empty($payload['bkm_no']) ? trim($payload['bkm_no']) : $this->generateBkmNo($tglTerima);

            // Penyetor hanya boleh tertaut ke satu master (karyawan atau customer), atau null untuk pihak luar/manual.
            $karyawanId = !empty($payload['karyawan_id']) ? (int) $payload['karyawan_id'] : null;
            $customerId = !empty($payload['customer_id']) ? (int) $payload['customer_id'] : null;
            if ($karyawanId !== null) {
                $customerId = null;
            } elseif ($customerId !== null) {
                $karyawanId = null;
            }

            $bkm = DatKasMasukHdr::create([
                'bkm_no'                 => $bkmNo,
                'tgl_terima'             => $tglTerima,
                'kas_bank_id'            => $kasBank->kas_bank_id,
                'coa_id'                 => $coaLawan->coa_id,
                'kategori_penerimaan_id' => $kategoriId,
                'kategori_penerimaan'    => $kategoriCd,
                'customer_id'            => $customerId,
                'karyawan_id'            => $karyawanId,
                'penyetor_nama'          => !empty($payload['penyetor_nama']) ? trim($payload['penyetor_nama']) : null,
                'metode_terima'          => $payload['metode_terima'] ?? 'TRANSFER',
                'no_referensi_bank'      => !empty($payload['no_referensi_bank']) ? trim($payload['no_referensi_bank']) : null,
                'total_terima'           => $totalTerima,
                'catatan'                => !empty($payload['catatan']) ? trim($payload['catatan']) : null,
                'status_cd'              => 'POSTED',
                'jurnal_id'              => null,
                'created_by'             => $user->name ?? 'SYSTEM',
                'updated_by'             => $user->name ?? 'SYSTEM',
            ]);

            foreach ($items as $item) {
                DatKasMasukDtl::create([
                    'bkm_id'       => $bkm->bkm_id,
                    'so_id'        => !empty($item['so_id']) ? $item['so_id'] : null,
                    'uraian'       => trim($item['uraian']),
                    'qty'          => (float) ($item['qty'] ?? 1),
                    'satuan'       => !empty($item['satuan']) ? trim($item['satuan']) : null,
                    'harga_satuan' => (float) ($item['harga_satuan'] ?? 0),
                    'nominal'      => (float) $item['nominal'],
                    'catatan'      => !empty($item['catatan']) ? trim($item['catatan']) : null,
                    'created_by'   => $user->name ?? 'SYSTEM',
                    'updated_by'   => $user->name ?? 'SYSTEM',
                ]);
            }

            $saldoSebelum = (float) $kasBank->saldo_berjalan;
            $saldoSesudah = $saldoSebelum + $totalTerima;

            $kasBank->update([
                'saldo_berjalan' => $saldoSesudah,
                'updated_by'     => $user->name ?? 'SYSTEM',
            ]);

            $namaAkun = $kasBank->nama_akun ?? 'Kas/Bank';
            $labelKategori = $kategoriObj?->nama_kategori ?? $kategoriCd;
            DatKasMutasi::create([
                'kas_bank_id'     => $kasBank->kas_bank_id,
                'tgl_mutasi'      => $tglTerima,
                'tipe_mutasi'     => 'MASUK',
                'nominal'         => $totalTerima,
                'saldo_sebelum'   => $saldoSebelum,
                'saldo_sesudah'   => $saldoSesudah,
                'jenis_transaksi' => 'PENERIMAAN_KAS',
                'ref_no'          => $bkm->bkm_no,
                'ref_id'          => $bkm->bkm_id,
                'keterangan'      => "Penerimaan Kas/Bank ({$bkm->bkm_no}) - " . ($payload['penyetor_nama'] ?? $labelKategori) . " via {$namaAkun}",
                'created_by'      => $user->name ?? 'SYSTEM',
                'updated_by'      => $user->name ?? 'SYSTEM',
            ]);

            // Auto-jurnal GL mengikuti template BKM_TEMPLATE_KET (Header, Debet, dan Kredit identik)
            $penyetor = $bkm->penyetor_nama ?: 'Penyetor';
            $keteranganFinal = trim((string) ($payload['keterangan_jurnal'] ?? ''));
            if ($keteranganFinal === '') {
                $itemUraians = array_map(
                    static fn (array $item): string => trim((string) ($item['uraian'] ?? '')),
                    $items
                );
                $uraianUtama = $this->buildGabunganUraian($itemUraians, 'Penerimaan Kas/Bank');
                $keteranganFinal = $this->formatKeteranganBkm(
                    $uraianUtama,
                    $labelKategori,
                    $penyetor,
                    $bkm->bkm_no,
                    $namaAkun
                );
            }

            $entries = $this->pengaturanJurnalService->orderEntries('BKM_KASIR', [
                'BKM_AKUN_KAS_DEFAULT' => [
                    'coa_id'     => $kasBankCoa->coa_id,
                    'kode_akun'  => $kasBankCoa->kode_akun,
                    'debet'      => $totalTerima,
                    'kredit'     => 0,
                    'keterangan' => $keteranganFinal,
                ],
                'BKM_AKUN_KREDIT_DEFAULT' => [
                    'coa_id'     => $coaLawan->coa_id,
                    'kode_akun'  => $coaLawan->kode_akun,
                    'debet'      => 0,
                    'kredit'     => $totalTerima,
                    'keterangan' => $keteranganFinal,
                ],
            ]);

            $jurnal = $this->jurnalService->catatJurnal(
                'KAS_MASUK',
                $tglTerima,
                $bkm->bkm_no,
                $bkm->bkm_id,
                $keteranganFinal,
                $entries,
                $user
            );

            $bkm->update([
                'coa_id'     => $coaLawan->coa_id,
                'jurnal_id'  => $jurnal->jurnal_id,
                'status_cd'  => 'POSTED',
                'updated_by' => $user->name ?? 'SYSTEM',
            ]);

            return $bkm;
        });
    }

    /**
     * Verifikasi Penerimaan Kas (BKM) oleh Akuntansi & Terbitkan Jurnal Umum (Tahap 2)
     * - Double-Entry GL:
     *   Debet : Akun Kas/Bank Tujuan
     *   Kredit: Akun COA Lawan terpilih (Pendapatan Limbah 4200/6114, Penjualan Tunai 4100, Modal 3100, dll)
     * - Sinkronisasi Keterangan 2 Akun Jurnal (Debet & Kredit menggunakan keterangan identik)
     * - Total Debet == Total Kredit = total_terima (Keseimbangan / Selisih Rp 0)
     * - Update status_cd = 'POSTED', simpan jurnal_id dan coa_id
     */
    public function verifikasiDanTerbitkanJurnal(
        int $bkmId,
        ?int $coaId,
        ?string $tglJurnal = null,
        ?User $user = null,
        ?string $keteranganJurnal = null
    ): DatKasMasukHdr {
        return DB::transaction(function () use ($bkmId, $coaId, $tglJurnal, $user, $keteranganJurnal) {
            $bkm = DatKasMasukHdr::with(['kasBank.coa', 'kategoriPenerimaan', 'details'])
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->findOrFail($bkmId);

            if ($bkm->status_cd === 'VOID') {
                throw new Exception("BKM {$bkm->bkm_no} sudah berstatus VOID dan tidak dapat diverifikasi.");
            }

            if ($bkm->status_cd === 'POSTED' && !empty($bkm->jurnal_id)) {
                throw new Exception("BKM {$bkm->bkm_no} sudah diverifikasi dan Jurnal Umum telah terbit.");
            }

            $resolvedCoaId = ($coaId && $coaId > 0)
                ? $coaId
                : ($bkm->coa_id
                    ? (int) $bkm->coa_id
                    : ($bkm->kategoriPenerimaan?->coa_id_default ? (int) $bkm->kategoriPenerimaan->coa_id_default : null));

            if (!$resolvedCoaId && $bkm->kategori_penerimaan === 'PELUNASAN_PIUTANG') {
                $resolvedCoaId = $this->pengaturanJurnalService->getCoaId('PIUTANG_USAHA');
                if (!$resolvedCoaId) {
                    $kodePiutang = $this->pengaturanJurnalService->getCoaKode('PIUTANG_USAHA', '1120');
                    $resolvedCoaId = MstCoa::where('deleted_st', false)
                        ->where('kode_akun', $kodePiutang)
                        ->value('coa_id');
                }
            }

            if (!$resolvedCoaId && $bkm->kategori_penerimaan !== 'PELUNASAN_PIUTANG') {
                $resolvedCoaId = $this->resolveFallbackKreditCoaId();
            }

            if (!$resolvedCoaId) {
                throw new Exception("Akun COA kredit untuk BKM {$bkm->bkm_no} belum ditentukan.");
            }

            $coaLawan = MstCoa::where('deleted_st', false)->findOrFail($resolvedCoaId);
            $kasBank = $bkm->kasBank;
            $kasBankCoa = $this->resolveKasBankCoa($kasBank);

            if (!$kasBankCoa) {
                throw new Exception("Akun COA untuk rekening kas/bank '{$kasBank?->nama_akun}' belum terpetakan di Master Data.");
            }

            $tanggalPosting = $tglJurnal ?: $bkm->tgl_terima->toDateString();
            $penyetor = $bkm->penyetor_nama ?: 'Penyetor';
            $labelKategori = $bkm->kategoriPenerimaan?->nama_kategori ?: ($bkm->kategori_penerimaan ?: '');
            $namaAkun = $kasBank?->nama_akun ?: 'Kas/Bank';

            // Sinkronisasi Keterangan Jurnal (Header, Debet & Kredit wajib identik)
            $keteranganFinal = trim((string) ($keteranganJurnal ?? ''));
            if ($keteranganFinal === '') {
                $itemUraians = $bkm->details->pluck('uraian')->all();
                $uraianUtama = $this->buildGabunganUraian($itemUraians, 'Penerimaan Kas/Bank');
                $keteranganFinal = $this->formatKeteranganBkm(
                    $uraianUtama,
                    $labelKategori,
                    $penyetor,
                    $bkm->bkm_no,
                    $namaAkun
                );
            }

            $nominal = (float) $bkm->total_terima;

            $entries = $this->pengaturanJurnalService->orderEntries('BKM_KASIR', [
                'BKM_AKUN_KAS_DEFAULT' => [
                    'coa_id'     => $kasBankCoa->coa_id,
                    'kode_akun'  => $kasBankCoa->kode_akun,
                    'debet'      => $nominal,
                    'kredit'     => 0,
                    'keterangan' => $keteranganFinal,
                ],
                'BKM_AKUN_KREDIT_DEFAULT' => [
                    'coa_id'     => $coaLawan->coa_id,
                    'kode_akun'  => $coaLawan->kode_akun,
                    'debet'      => 0,
                    'kredit'     => $nominal,
                    'keterangan' => $keteranganFinal,
                ],
            ]);

            $jurnal = $this->jurnalService->catatJurnal(
                'KAS_MASUK',
                $tanggalPosting,
                $bkm->bkm_no,
                $bkm->bkm_id,
                $keteranganFinal,
                $entries,
                $user
            );

            // Update header BKM dengan status POSTED dan link jurnal
            $bkm->update([
                'coa_id'     => $coaLawan->coa_id,
                'jurnal_id'  => $jurnal->jurnal_id,
                'status_cd'  => 'POSTED',
                'updated_by' => $user->name ?? 'SYSTEM',
            ]);

            return $bkm;
        });
    }

    /**
     * Batalkan / Void Transaksi Bukti Kas Masuk (BKM)
     * - Jika DRAFT: Balikkan saldo kas/bank dan mutasi kas
     * - Jika POSTED: Balikkan saldo kas, mutasi kas, dan batalkan Jurnal GL terkait
     */
    public function voidKasMasuk(int $bkmId, string $alasan, User $user): DatKasMasukHdr
    {
        return DB::transaction(function () use ($bkmId, $alasan, $user) {
            $bkm = DatKasMasukHdr::lockForUpdate()->findOrFail($bkmId);

            if ($bkm->status_cd === 'VOID') {
                throw new Exception("Dokumen Kas Masuk {$bkm->bkm_no} sudah berstatus VOID.");
            }

            $kasBank = MstKasBank::lockForUpdate()->findOrFail($bkm->kas_bank_id);

            $saldoSebelum = (float) $kasBank->saldo_berjalan;
            $saldoSesudah = $saldoSebelum - (float) $bkm->total_terima;

            // 1. Kurangi kembali saldo kas/bank
            $kasBank->update([
                'saldo_berjalan' => $saldoSesudah,
                'updated_by'     => $user->name ?? 'SYSTEM',
            ]);

            // 2. Catat pembalik mutasi kas (KELUAR)
            DatKasMutasi::create([
                'kas_bank_id'     => $kasBank->kas_bank_id,
                'tgl_mutasi'      => now()->toDateString(),
                'tipe_mutasi'     => 'KELUAR',
                'nominal'         => (float) $bkm->total_terima,
                'saldo_sebelum'   => $saldoSebelum,
                'saldo_sesudah'   => $saldoSesudah,
                'jenis_transaksi' => 'VOID_KAS_MASUK',
                'ref_no'          => 'VOID-' . $bkm->bkm_no,
                'ref_id'          => $bkm->bkm_id,
                'keterangan'      => "Pembatalan (VOID) Bukti Kas Masuk {$bkm->bkm_no}: {$alasan}",
                'created_by'      => $user->name ?? 'SYSTEM',
                'updated_by'      => $user->name ?? 'SYSTEM',
            ]);

            // 3. Batalkan Jurnal GL jika status sebelumnya POSTED atau ada jurnal_id
            if (!empty($bkm->jurnal_id) || $bkm->status_cd === 'POSTED') {
                $this->jurnalService->batalkanJurnal($bkm->bkm_no, $user);
            }

            // 4. Ubah status BKM jadi VOID beserta audit trail void
            $bkm->update([
                'status_cd'   => 'VOID',
                'alasan_void' => trim($alasan),
                'void_by'     => $user->name ?? 'SYSTEM',
                'void_dt'     => now(),
                'updated_by'  => $user->name ?? 'SYSTEM',
            ]);

            return $bkm;
        });
    }

    /**
     * Resolve COA Kas/Bank untuk BKM dengan fallback BKM_AKUN_KAS_DEFAULT.
     */
    protected function resolveKasBankCoa(?MstKasBank $kasBank): ?MstCoa
    {
        if ($kasBank) {
            if ($kasBank->coa && !$kasBank->coa->deleted_st) {
                return $kasBank->coa;
            }

            if (!empty($kasBank->coa_id)) {
                $byId = MstCoa::where('deleted_st', false)->find((int) $kasBank->coa_id);
                if ($byId) {
                    return $byId;
                }
            }

            $kodeKas = trim($kasBank->getCoaKodeAkun());
            if ($kodeKas !== '') {
                $byKode = MstCoa::where('deleted_st', false)->where('kode_akun', $kodeKas)->first();
                if ($byKode) {
                    return $byKode;
                }
            }
        }

        $fallbackCoaId = $this->pengaturanJurnalService->getCoaId('BKM_AKUN_KAS_DEFAULT');
        if ($fallbackCoaId) {
            $fallbackCoa = MstCoa::where('deleted_st', false)->find($fallbackCoaId);
            if ($fallbackCoa) {
                return $fallbackCoa;
            }
        }

        $fallbackKode = $this->pengaturanJurnalService->getCoaKode('BKM_AKUN_KAS_DEFAULT', '1103');
        return MstCoa::where('deleted_st', false)->where('kode_akun', $fallbackKode)->first()
            ?? MstCoa::where('deleted_st', false)->where('kode_akun', '1100')->first();
    }

    /**
     * Resolve COA Kredit lawan fallback dari pemetaan BKM_AKUN_KREDIT_DEFAULT.
     */
    protected function resolveFallbackKreditCoaId(): ?int
    {
        $coaId = $this->pengaturanJurnalService->getCoaId('BKM_AKUN_KREDIT_DEFAULT');
        if ($coaId) {
            $exists = MstCoa::where('deleted_st', false)->where('coa_id', $coaId)->value('coa_id');
            if ($exists) {
                return (int) $exists;
            }
        }

        $kode = $this->pengaturanJurnalService->getCoaKode('BKM_AKUN_KREDIT_DEFAULT', '6114');
        $resolved = MstCoa::where('deleted_st', false)->where('kode_akun', $kode)->value('coa_id')
            ?? MstCoa::where('deleted_st', false)->where('kode_akun', '4100')->value('coa_id');

        return $resolved ? (int) $resolved : null;
    }

    /**
     * Format keterangan jurnal BKM berdasarkan template BKM_TEMPLATE_KET.
     */
    protected function formatKeteranganBkm(
        string $uraian,
        string $kategori,
        string $penyetor,
        string $noBkm,
        string $kasBank
    ): string {
        $rendered = trim($this->pengaturanJurnalService->renderTemplate(
            'BKM_TEMPLATE_KET',
            '{uraian}',
            [
                'uraian'   => trim($uraian),
                'kategori' => trim($kategori),
                'penyetor' => trim($penyetor),
                'no_bkm'   => trim($noBkm),
                'kas_bank' => trim($kasBank),
            ]
        ));

        if ($rendered === '') {
            $rendered = trim($uraian) !== '' ? trim($uraian) : "BKM {$noBkm}";
        }

        // Batasi 255 karakter agar aman untuk kolom dat_jurnal_dtl.keterangan (varchar 255).
        if (mb_strlen($rendered) > 255) {
            return rtrim(mb_substr($rendered, 0, 252)) . '...';
        }

        return $rendered;
    }

    /**
     * Gabungkan uraian item BKM (untuk 1 item mengembalikan teks persis sama).
     *
     * @param array<int, mixed> $uraians
     */
    protected function buildGabunganUraian(array $uraians, string $fallback): string
    {
        $clean = array_values(array_unique(array_filter(array_map(
            static fn ($u): string => trim((string) $u),
            $uraians
        ), static fn (string $u): bool => $u !== '')));

        if (empty($clean)) {
            return $fallback;
        }

        return implode(', ', $clean);
    }
}

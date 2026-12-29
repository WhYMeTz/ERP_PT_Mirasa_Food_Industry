<?php

namespace App\Services\Keuangan;

use App\Models\Keuangan\DatBayarHutangHdr;
use App\Models\Keuangan\DatBayarHutangDtl;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\Akuntansi\DatJurnalHdr;
use App\Models\Keuangan\DatKasKeluarHdr;
use App\Models\Keuangan\DatKasMutasi;
use App\Models\Keuangan\DatPengajuanBayarHutang;
use App\Models\Akuntansi\MstCoa;
use App\Models\Keuangan\MstKasBank;
use App\Models\MasterData\MstSupplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Exception;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;

class KasBankService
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
     * Dapatkan semua rekening kas & bank aktif beserta akun COA terhubung.
     */
    public function getAllKasBank(array $filters = []): Collection
    {
        $query = MstKasBank::with('coa')
            ->where('deleted_st', false)
            ->where('active_st', true);

        if (!empty($filters['tipe_akun']) && in_array($filters['tipe_akun'], ['KAS', 'BANK'], true)) {
            $query->where('tipe_akun', $filters['tipe_akun']);
        }

        if (!empty($filters['search'])) {
            $keyword = '%' . mb_strtolower(trim((string) $filters['search'])) . '%';
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('LOWER(kode_akun) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(nama_akun) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(COALESCE(bank_nama, \'\')) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(COALESCE(nomor_rekening, \'\')) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(COALESCE(atas_nama, \'\')) LIKE ?', [$keyword])
                    ->orWhereHas('coa', function ($cq) use ($keyword) {
                        $cq->whereRaw('LOWER(kode_akun) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(nama_akun) LIKE ?', [$keyword]);
                    });
            });
        }

        return $query
            ->orderBy('tipe_akun', 'desc')
            ->orderBy('nama_akun', 'asc')
            ->get();
    }

    /**
     * Dapatkan daftar COA aktif dengan prioritas akun Kas & Bank (11xx) di urutan atas.
     */
    public function getCoaOptions(): Collection
    {
        return MstCoa::active()
            ->orderByRaw("CASE WHEN is_kas_bank = true OR kode_akun LIKE '110%' OR kode_akun LIKE '111%' THEN 0 ELSE 1 END ASC")
            ->orderBy('kode_akun', 'asc')
            ->get([
                'coa_id',
                'kode_akun',
                'nama_akun',
                'kategori_akun',
                'sub_kategori',
                'is_kas_bank',
            ]);
    }

    /**
     * Bangun ringkasan detail rekening beserta statistik dan mutasi terakhir untuk modal detail.
     */
    public function getAccountDetailMap(Collection $kasBanks, int $recentLimit = 5): array
    {
        $ids = $kasBanks->pluck('kas_bank_id')->filter()->values()->all();
        if (empty($ids)) {
            return [];
        }

        $statsRows = DatKasMutasi::where('deleted_st', false)
            ->whereIn('kas_bank_id', $ids)
            ->selectRaw("
                kas_bank_id,
                COUNT(*) as total_mutasi,
                SUM(CASE WHEN tipe_mutasi = 'MASUK' THEN nominal ELSE 0 END) as total_masuk,
                SUM(CASE WHEN tipe_mutasi = 'KELUAR' THEN nominal ELSE 0 END) as total_keluar
            ")
            ->groupBy('kas_bank_id')
            ->get()
            ->keyBy('kas_bank_id');

        $rankedSub = DatKasMutasi::query()
            ->where('deleted_st', false)
            ->whereIn('kas_bank_id', $ids)
            ->select([
                'mutasi_id',
                'kas_bank_id',
                'tgl_mutasi',
                'tipe_mutasi',
                'nominal',
                'saldo_sebelum',
                'saldo_sesudah',
                'jenis_transaksi',
                'ref_no',
                'keterangan',
                'created_by',
            ])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY kas_bank_id ORDER BY tgl_mutasi DESC, mutasi_id DESC) as rn');

        $recentRows = DB::query()
            ->fromSub($rankedSub, 'ranked_mutasi')
            ->where('rn', '<=', $recentLimit)
            ->orderBy('kas_bank_id')
            ->orderBy('rn')
            ->get()
            ->groupBy('kas_bank_id');

        $map = [];
        foreach ($kasBanks as $kb) {
            $stat = $statsRows->get($kb->kas_bank_id);
            $recentList = ($recentRows->get($kb->kas_bank_id) ?? collect())->map(function ($m) {
                return [
                    'mutasi_id'       => (int) $m->mutasi_id,
                    'tgl_mutasi'      => $m->tgl_mutasi ? date('d/m/Y', strtotime((string) $m->tgl_mutasi)) : '-',
                    'tipe_mutasi'     => (string) $m->tipe_mutasi,
                    'jenis_transaksi' => (string) ($m->jenis_transaksi ?: '-'),
                    'ref_no'          => (string) ($m->ref_no ?: '-'),
                    'nominal'         => (float) $m->nominal,
                    'saldo_sesudah'   => (float) $m->saldo_sesudah,
                    'keterangan'      => (string) ($m->keterangan ?: '-'),
                    'created_by'      => (string) ($m->created_by ?: 'SYSTEM'),
                ];
            })->values()->all();

            $map[$kb->kas_bank_id] = [
                'kas_bank_id'        => (int) $kb->kas_bank_id,
                'kode_akun'          => (string) $kb->kode_akun,
                'nama_akun'          => (string) $kb->nama_akun,
                'tipe_akun'          => (string) $kb->tipe_akun,
                'coa_id'             => $kb->coa_id ? (int) $kb->coa_id : null,
                'coa'                => $kb->coa ? [
                    'coa_id'        => (int) $kb->coa->coa_id,
                    'kode_akun'     => (string) $kb->coa->kode_akun,
                    'nama_akun'     => (string) $kb->coa->nama_akun,
                    'kategori_akun' => (string) ($kb->coa->kategori_akun ?? ''),
                    'sub_kategori'  => (string) ($kb->coa->sub_kategori ?? ''),
                ] : null,
                'effective_coa_kode' => $kb->getCoaKodeAkun(),
                'bank_nama'          => (string) ($kb->bank_nama ?? ''),
                'nomor_rekening'     => (string) ($kb->nomor_rekening ?? ''),
                'atas_nama'          => (string) ($kb->atas_nama ?? ''),
                'cabang'             => (string) ($kb->cabang ?? ''),
                'saldo_awal'         => (float) $kb->saldo_awal,
                'saldo_berjalan'     => (float) $kb->saldo_berjalan,
                'keterangan'         => (string) ($kb->keterangan ?? ''),
                'updated_at_fmt'     => $kb->updated_at ? $kb->updated_at->format('d/m/Y H:i') : ($kb->created_at ? $kb->created_at->format('d/m/Y H:i') : '-'),
                'stats'              => [
                    'total_mutasi' => (int) ($stat?->total_mutasi ?? 0),
                    'total_masuk'  => (float) ($stat?->total_masuk ?? 0),
                    'total_keluar' => (float) ($stat?->total_keluar ?? 0),
                ],
                'recent_mutasi'      => $recentList,
            ];
        }

        return $map;
    }

    /**
     * Dapatkan daftar tagihan hutang supplier yang belum lunas dan sudah POSTED
     */
    public function getUnpaidHutangBySupplier(int $supplierId, ?int $excludePengajuanId = null): Collection
    {
        $menungguMap = DatPengajuanBayarHutang::nominalMenunggu($excludePengajuanId);

        $hutangs = DatHutangHdr::with('supplier')
            ->where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->where('supplier_id', $supplierId)
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->where('sisa_hutang', '>', 0)
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->orderBy('hutang_id', 'asc')
            ->get();

        $hutangs->each(function ($h) use ($menungguMap) {
            $menunggu = (float) ($menungguMap[$h->hutang_id] ?? 0);
            $h->setAttribute('menunggu_approval', $menunggu);
            $h->setAttribute('sisa_tersedia', max(0, (float) $h->sisa_hutang - $menunggu));
        });

        return $hutangs;
    }

    /**
     * Build query riwayat bukti pembayaran (BKK)
     */
    protected function buildBayarListQuery(array $filters = [])
    {
        $query = DatBayarHutangHdr::with(['supplier', 'kasBank', 'details.hutang'])
            ->where('deleted_st', false);

        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (!empty($filters['kas_bank_id'])) {
            $query->where('kas_bank_id', $filters['kas_bank_id']);
        }

        if (!empty($filters['metode_bayar'])) {
            $query->where('metode_bayar', $filters['metode_bayar']);
        }

        if (!empty($filters['status_cd'])) {
            $query->where('status_cd', $filters['status_cd']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('bayar_no', 'ilike', "%{$search}%")
                  ->orWhere('no_referensi_bank', 'ilike', "%{$search}%")
                  ->orWhere('penerima_nama', 'ilike', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('supplier_nm', 'ilike', "%{$search}%")
                         ->orWhere('supplier_cd', 'ilike', "%{$search}%");
                  });
            });
        }

        if (!empty($filters['tgl_mulai'])) {
            $query->whereDate('tgl_bayar', '>=', $filters['tgl_mulai']);
        }
        if (!empty($filters['tgl_selesai'])) {
            $query->whereDate('tgl_bayar', '<=', $filters['tgl_selesai']);
        }

        return $query->orderBy('tgl_bayar', 'desc')
            ->orderBy('bayar_id', 'desc');
    }

    /**
     * Dapatkan daftar bukti pembayaran (BKK) terpaginasi
     */
    public function getBayarListPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildBayarListQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Export daftar riwayat pembayaran hutang (BKK) ke CSV (UTF-8 BOM untuk Excel)
     */
    public function exportBayarHutangCsv(array $filters = []): StreamedResponse
    {
        $rows = $this->buildBayarListQuery($filters)->get();
        $filename = 'Riwayat_Pembayaran_Hutang_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'No. BKK',
                'Tanggal Bayar',
                'Kode Supplier',
                'Nama Supplier',
                'Penerima',
                'Kas / Bank',
                'Metode Bayar',
                'No. Referensi Bank',
                'Tagihan Dialokasikan',
                'Total Bayar',
                'Biaya Admin Bank',
                'Potongan Pelunasan',
                'Selisih Pembulatan',
                'Total Kas Keluar',
                'Status',
            ]);

            foreach ($rows as $idx => $row) {
                $statusLabel = $row->status_cd === 'VOID' ? 'Dibatalkan (VOID)' : 'Aktif (POSTED)';
                $hutangNos = $row->details->pluck('hutang.hutang_no')->filter()->implode(', ');

                fputcsv($handle, [
                    $idx + 1,
                    $row->bayar_no,
                    $row->tgl_bayar ? $row->tgl_bayar->format('Y-m-d') : '-',
                    $row->supplier?->supplier_cd ?? '-',
                    $row->supplier?->supplier_nm ?? '-',
                    $row->penerima_nama ?? '-',
                    $row->kasBank?->nama_akun ?? '-',
                    $row->metode_bayar ?? '-',
                    $row->no_referensi_bank ?? '-',
                    $hutangNos ?: '-',
                    (float) $row->total_bayar,
                    (float) ($row->biaya_admin_bank ?? 0),
                    (float) ($row->potongan_pelunasan ?? 0),
                    (float) ($row->selisih_pembulatan ?? 0),
                    (float) ($row->total_kas_keluar ?? $row->total_bayar),
                    $statusLabel,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Daftar Tagihan Hutang Terbuka (untuk Tab Tagihan Hutang Terbuka)
     */
    public function getOpenHutangPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = DatHutangHdr::with(['supplier'])
            ->where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->where('sisa_hutang', '>', 0)
            ->whereNotIn('status_pembayaran', ['LUNAS', 'DIBATALKAN']);

        if (!empty($filters['open_supplier_id'])) {
            $query->where('supplier_id', $filters['open_supplier_id']);
        }

        if (!empty($filters['open_search'])) {
            $search = trim($filters['open_search']);
            $query->where(function ($q) use ($search) {
                $q->where('hutang_no', 'ilike', "%{$search}%")
                  ->orWhere('no_faktur_supplier', 'ilike', "%{$search}%")
                  ->orWhere('po_no', 'ilike', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('supplier_nm', 'ilike', "%{$search}%")
                         ->orWhere('supplier_cd', 'ilike', "%{$search}%");
                  });
            });
        }

        if (!empty($filters['open_tempo'])) {
            $today = now()->toDateString();
            $due7 = now()->addDays(7)->toDateString();

            match ($filters['open_tempo']) {
                'overdue' => $query->whereNotNull('tgl_jatuh_tempo')
                    ->whereDate('tgl_jatuh_tempo', '<', $today),
                'due_7' => $query->whereNotNull('tgl_jatuh_tempo')
                    ->whereDate('tgl_jatuh_tempo', '>=', $today)
                    ->whereDate('tgl_jatuh_tempo', '<=', $due7),
                'upcoming' => $query->where(function ($q) use ($today) {
                    $q->whereNull('tgl_jatuh_tempo')
                      ->orWhereDate('tgl_jatuh_tempo', '>=', $today);
                }),
                default => null,
            };
        }

        if (!empty($filters['open_status']) && in_array($filters['open_status'], ['BELUM_LUNAS', 'SEBAGIAN'], true)) {
            $query->where('status_pembayaran', $filters['open_status']);
        }

        $sort = $filters['open_sort'] ?? 'due_asc';
        match ($sort) {
            'sisa_desc' => $query->orderBy('sisa_hutang', 'desc')
                ->orderBy('tgl_jatuh_tempo', 'asc')
                ->orderBy('hutang_id', 'asc'),
            'newest' => $query->orderBy('tgl_tagihan', 'desc')
                ->orderBy('hutang_id', 'desc'),
            default => $query->orderBy('tgl_jatuh_tempo', 'asc')
                ->orderBy('tgl_tagihan', 'asc')
                ->orderBy('hutang_id', 'asc'),
        };

        return $query->paginate($perPage, ['*'], 'open_page');
    }

    /**
     * Rekapitulasi Umur Hutang (AP Aging) dari hutang terbuka
     */
    public function getApAgingSummary(): array
    {
        $buckets = [
            'belum_jatuh_tempo' => ['label' => 'Belum Jatuh Tempo', 'count' => 0, 'total' => 0.0],
            'bucket_1_30'       => ['label' => '1–30 Hari', 'count' => 0, 'total' => 0.0],
            'bucket_31_60'      => ['label' => '31–60 Hari', 'count' => 0, 'total' => 0.0],
            'bucket_gt_60'      => ['label' => '> 60 Hari', 'count' => 0, 'total' => 0.0],
        ];

        $rows = DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->where('sisa_hutang', '>', 0)
            ->whereNotIn('status_pembayaran', ['LUNAS', 'DIBATALKAN'])
            ->get(['hutang_id', 'tgl_jatuh_tempo', 'sisa_hutang']);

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
                    } else {
                        $key = 'bucket_gt_60';
                    }
                }
            }

            $buckets[$key]['count']++;
            $buckets[$key]['total'] += $sisa;
        }

        return [
            'total_all' => $totalAll,
            'count_all' => $countAll,
            'buckets'   => $buckets,
        ];
    }

    /**
     * Dapatkan daftar mutasi arus kas & bank
     */
    public function getMutasiPaginated(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = DatKasMutasi::with('kasBank.coa')->where('deleted_st', false);

        if (!empty($filters['kas_bank_id'])) {
            $query->where('kas_bank_id', $filters['kas_bank_id']);
        }

        if (!empty($filters['tipe_mutasi'])) {
            $query->where('tipe_mutasi', $filters['tipe_mutasi']);
        }

        if (!empty($filters['jenis_transaksi'])) {
            $query->where('jenis_transaksi', $filters['jenis_transaksi']);
        }

        if (!empty($filters['search'])) {
            $keyword = '%' . mb_strtolower(trim((string) $filters['search'])) . '%';
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('LOWER(COALESCE(ref_no, \'\')) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(COALESCE(keterangan, \'\')) LIKE ?', [$keyword])
                    ->orWhereHas('kasBank', function ($kq) use ($keyword) {
                        $kq->whereRaw('LOWER(nama_akun) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(kode_akun) LIKE ?', [$keyword]);
                    });
            });
        }

        if (!empty($filters['tgl_mulai'])) {
            $query->where('tgl_mutasi', '>=', $filters['tgl_mulai']);
        }
        if (!empty($filters['tgl_selesai'])) {
            $query->where('tgl_mutasi', '<=', $filters['tgl_selesai']);
        }

        return $query->orderBy('tgl_mutasi', 'desc')
            ->orderBy('mutasi_id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Generate Nomor Bukti Kas/Bank Keluar (BKK-YYYYMM-XXXX)
     * Sinkron antara BKK Hutang dan BKK Operasional agar urut dan tidak duplikat.
     */
    public function generateBayarNo(?string $tglBayar = null): string
    {
        $dt = $tglBayar ? Carbon::parse($tglBayar) : now();
        $prefix = 'BKK-' . $dt->format('Ym') . '-';

        $lastHutang = DatBayarHutangHdr::where('bayar_no', 'LIKE', "{$prefix}%")
            ->orderBy('bayar_no', 'desc')
            ->value('bayar_no');

        $lastOperasional = DatKasKeluarHdr::where('bkk_no', 'LIKE', "{$prefix}%")
            ->orderBy('bkk_no', 'desc')
            ->value('bkk_no');

        $numHutang = $lastHutang ? (int) substr($lastHutang, -4) : 0;
        $numOps = $lastOperasional ? (int) substr($lastOperasional, -4) : 0;

        $maxNum = max($numHutang, $numOps);
        $nextNum = str_pad($maxNum + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $nextNum;
    }

    /**
     * Eksekusi Pembayaran Tagihan Hutang (Support Lunas, Cash, Cicil/Parsial, Batch)
     */
    public function bayarHutang(array $payload, User $user): DatBayarHutangHdr
    {
        return DB::transaction(function () use ($payload, $user) {
            $kasBank = MstKasBank::where('deleted_st', false)
                ->lockForUpdate()
                ->findOrFail($payload['kas_bank_id']);

            $allocations = $payload['allocations'] ?? [];
            if (empty($allocations)) {
                throw new Exception("Minimal harus memilih 1 tagihan hutang yang hendak dibayar.");
            }

            $totalBayar = 0;
            foreach ($allocations as $alloc) {
                $nominal = (float)($alloc['nominal_bayar'] ?? 0);
                if ($nominal <= 0) {
                    continue;
                }
                $totalBayar += $nominal;
            }

            if ($totalBayar <= 0) {
                throw new Exception("Nominal pembayaran yang dialokasikan harus lebih besar dari Rp 0.");
            }

            $biayaAdmin = max(0, round((float) ($payload['biaya_admin_bank'] ?? 0), 2));
            $potongan = max(0, round((float) ($payload['potongan_pelunasan'] ?? 0), 2));
            $pembulatan = round((float) ($payload['selisih_pembulatan'] ?? 0), 2);
            $totalKasKeluar = round($totalBayar + $biayaAdmin - $potongan + $pembulatan, 2);

            if ($totalKasKeluar <= 0) {
                throw new Exception("Total kas keluar riil setelah penyesuaian harus lebih besar dari Rp 0.");
            }

            // Validasi saldo cukup jika akun kas (sesuai aturan KasKeluarService)
            $saldoSebelum = (float) $kasBank->saldo_berjalan;
            if ($kasBank->tipe_akun === 'KAS' && $saldoSebelum < $totalKasKeluar) {
                throw new Exception("Saldo pada akun '{$kasBank->nama_akun}' tidak mencukupi (Tersedia: Rp " . number_format($saldoSebelum, 0, ',', '.') . ", Dibutuhkan: Rp " . number_format($totalKasKeluar, 0, ',', '.') . ").");
            }

            $tglBayar = $payload['tgl_bayar'] ?? now()->toDateString();
            $bayarNo = $this->generateBayarNo($tglBayar);
            $supplierId = !empty($payload['supplier_id']) ? (int) $payload['supplier_id'] : null;

            // Jika supplier_id belum terpilih (misal opsi Semua Supplier), ambil dari invoice hutang pertama yang dibayar
            if (empty($supplierId) && !empty($allocations)) {
                $firstHutangId = $allocations[0]['hutang_id'] ?? null;
                if ($firstHutangId) {
                    $firstHutang = DatHutangHdr::find($firstHutangId);
                    $supplierId = $firstHutang?->supplier_id ? (int) $firstHutang->supplier_id : null;
                }
            }

            // 1. Catat Header Pembayaran BKK
            $bkk = DatBayarHutangHdr::create([
                'bayar_no'          => $bayarNo,
                'tgl_bayar'         => $tglBayar,
                'supplier_id'       => $supplierId,
                'kas_bank_id'       => $kasBank->kas_bank_id,
                'metode_bayar'      => $payload['metode_bayar'] ?? 'TRANSFER',
                'no_referensi_bank' => $payload['no_referensi_bank'] ?? null,
                'total_bayar'        => $totalBayar,
                'biaya_admin_bank'   => $biayaAdmin,
                'potongan_pelunasan' => $potongan,
                'selisih_pembulatan' => $pembulatan,
                'total_kas_keluar'   => $totalKasKeluar,
                'penerima_nama'      => $payload['penerima_nama'] ?? null,
                'catatan'            => $payload['catatan'] ?? null,
                'lampiran_bukti'     => $payload['lampiran_bukti'] ?? null,
                'status_cd'          => 'POSTED',
                'created_by'        => $user->name ?? 'SYSTEM',
                'updated_by'        => $user->name ?? 'SYSTEM',
            ]);

            // 2. Alokasikan ke masing-masing Invoice Hutang
            $fakturNos = [];
            foreach ($allocations as $alloc) {
                $nominal = (float)($alloc['nominal_bayar'] ?? 0);
                if ($nominal <= 0) {
                    continue;
                }

                $hutang = DatHutangHdr::where('deleted_st', false)->lockForUpdate()->findOrFail($alloc['hutang_id']);

                if ($hutang->status_cd !== 'POSTED') {
                    throw new Exception("Faktur {$hutang->hutang_no} masih berstatus DRAFT dan belum diverifikasi oleh tim Akuntansi.");
                }

                if ($hutang->status_pembayaran === 'LUNAS' || (float) $hutang->sisa_hutang <= 0) {
                    throw new Exception("Faktur {$hutang->hutang_no} sudah berstatus LUNAS.");
                }

                if (!empty($supplierId) && (int) $hutang->supplier_id !== $supplierId) {
                    throw new Exception("Faktur {$hutang->hutang_no} bukan milik supplier yang dipilih.");
                }

                $sisaSebelum = (float) $hutang->sisa_hutang;
                if ($nominal > ($sisaSebelum + 0.0001)) {
                    throw new Exception("Nominal bayar (Rp " . number_format($nominal, 0, ',', '.') . ") melebihi sisa hutang faktur {$hutang->hutang_no} (Rp " . number_format($sisaSebelum, 0, ',', '.') . ").");
                }

                $sisaSesudah = max(0, $sisaSebelum - $nominal);
                $totalDibayarBaru = (float) $hutang->total_dibayar + $nominal;

                $newStatus = ($sisaSesudah <= 0.0001) ? 'LUNAS' : 'SEBAGIAN';

                DatBayarHutangDtl::create([
                    'bayar_id'            => $bkk->bayar_id,
                    'hutang_id'           => $hutang->hutang_id,
                    'nominal_bayar'       => $nominal,
                    'sisa_hutang_sebelum' => $sisaSebelum,
                    'sisa_hutang_sesudah' => $sisaSesudah,
                    'catatan'             => $alloc['catatan'] ?? "Pembayaran {$bkk->bayar_no}",
                    'created_by'          => $user->name ?? 'SYSTEM',
                    'updated_by'          => $user->name ?? 'SYSTEM',
                ]);

                $hutang->update([
                    'total_dibayar'     => $totalDibayarBaru,
                    'sisa_hutang'       => $sisaSesudah,
                    'status_pembayaran' => $newStatus,
                    'updated_by'        => $user->name ?? 'SYSTEM',
                ]);

                $fakturNos[] = $hutang->hutang_no;
            }

            // 3. Potong Saldo Berjalan Rekening Kas & Bank
            $saldoSebelum = (float) $kasBank->saldo_berjalan;
            $saldoSesudah = $saldoSebelum - $totalKasKeluar;

            $kasBank->update([
                'saldo_berjalan' => $saldoSesudah,
                'updated_by'     => $user->name ?? 'SYSTEM',
            ]);

            // 4. Catat Buku Mutasi Kas Keluar
            DatKasMutasi::create([
                'kas_bank_id'     => $kasBank->kas_bank_id,
                'tgl_mutasi'      => $tglBayar,
                'tipe_mutasi'     => 'KELUAR',
                'nominal'         => $totalKasKeluar,
                'saldo_sebelum'   => $saldoSebelum,
                'saldo_sesudah'   => $saldoSesudah,
                'jenis_transaksi' => 'BAYAR_HUTANG',
                'ref_no'          => $bkk->bayar_no,
                'ref_id'          => $bkk->bayar_id,
                'keterangan'      => "Pelunasan tagihan supplier via {$kasBank->nama_akun} ({$bkk->bayar_no})",
                'created_by'      => $user->name ?? 'SYSTEM',
                'updated_by'      => $user->name ?? 'SYSTEM',
            ]);

            // 5. Catat Jurnal Double-Entry ke Jurnal Umum
            $kodeHutang = $this->pengaturanJurnalService->getCoaKode(
                'BAYAR_HUTANG_AKUN_HUTANG',
                $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_AKUN_HUTANG', '2100')
            );
            $kodeKas = $kasBank->getCoaKodeAkun();
            $suppModel = $supplierId ? MstSupplier::find($supplierId) : null;
            $suppName = $suppModel?->supplier_nm ?? 'Supplier';
            $fakturList = !empty($fakturNos) ? implode(', ', array_unique($fakturNos)) : '-';

            $keteranganJurnal = $this->pengaturanJurnalService->renderTemplate(
                'BAYAR_HUTANG_TEMPLATE_KET',
                '{bkk_no} - {supplier} ({faktur})',
                [
                    'bkk_no'   => $bkk->bayar_no,
                    'supplier' => $suppName,
                    'faktur'   => $fakturList,
                    'kas_bank' => $kasBank->nama_akun,
                ]
            );

            $jurnalEntries = [
                [
                    'kode_akun'  => $kodeHutang, // (Debet) Mengurangi Hutang Usaha
                    'debet'      => $totalBayar,
                    'kredit'     => 0,
                    'keterangan' => $keteranganJurnal,
                ],
            ];

            if ($biayaAdmin > 0) {
                $kodeAdmin = $this->pengaturanJurnalService->getCoaKode('BAYAR_HUTANG_BIAYA_ADMIN_BANK', '6109');
                $jurnalEntries[] = [
                    'kode_akun'  => $kodeAdmin,
                    'debet'      => $biayaAdmin,
                    'kredit'     => 0,
                    'keterangan' => $keteranganJurnal,
                ];
            }

            if ($potongan > 0) {
                $kodePotongan = $this->pengaturanJurnalService->getCoaKode('PEMBELIAN_POTONGAN_PELUNASAN', '4200');
                $jurnalEntries[] = [
                    'kode_akun'  => $kodePotongan,
                    'debet'      => 0,
                    'kredit'     => $potongan,
                    'keterangan' => $keteranganJurnal,
                ];
            }

            if (abs($pembulatan) > 0.0001) {
                $kodePembulatan = $this->pengaturanJurnalService->getCoaKode('BAYAR_HUTANG_SELISIH_PEMBULATAN', '6110');
                $jurnalEntries[] = [
                    'kode_akun'  => $kodePembulatan,
                    'debet'      => $pembulatan > 0 ? $pembulatan : 0,
                    'kredit'     => $pembulatan < 0 ? abs($pembulatan) : 0,
                    'keterangan' => $keteranganJurnal,
                ];
            }

            $jurnalEntries[] = [
                'kode_akun'  => $kodeKas, // (Kredit) Mengurangi Saldo Kas / Rekening Bank
                'debet'      => 0,
                'kredit'     => $totalKasKeluar,
                'keterangan' => $keteranganJurnal,
            ];

            $jurnal = $this->jurnalService->catatJurnal(
                tipeTransaksi: 'BAYAR_HUTANG',
                tglJurnal: $tglBayar,
                refNo: $bkk->bayar_no,
                refId: $bkk->bayar_id,
                keterangan: $keteranganJurnal,
                entries: $jurnalEntries,
                user: $user
            );

            $bkk->update([
                'jurnal_id' => $jurnal->jurnal_id,
            ]);

            return $bkk;
        });
    }

    /**
     * Batalkan / Void Transaksi Pembayaran BKK
     */
    public function voidPembayaran(DatBayarHutangHdr $bkk, User $user, string $alasan = ''): void
    {
        DB::transaction(function () use ($bkk, $user, $alasan) {
            $bkk = DatBayarHutangHdr::lockForUpdate()
                ->with(['details'])
                ->where('deleted_st', false)
                ->findOrFail($bkk->bayar_id);

            if ($bkk->status_cd === 'VOID') {
                throw new Exception("Bukti bayar {$bkk->bayar_no} sudah dalam status VOID.");
            }

            $userName = $user->name ?? 'SYSTEM';
            $kasBank = MstKasBank::lockForUpdate()->findOrFail($bkk->kas_bank_id);

            // 1. Kembalikan sisa hutang di masing-masing invoice
            foreach ($bkk->details as $dtl) {
                $hutang = DatHutangHdr::lockForUpdate()->find($dtl->hutang_id);
                if ($hutang) {
                    $sisaBaru = (float) $hutang->sisa_hutang + (float) $dtl->nominal_bayar;
                    $dibayarBaru = max(0, (float) $hutang->total_dibayar - (float) $dtl->nominal_bayar);

                    $newStatus = ($dibayarBaru <= 0) ? 'BELUM_LUNAS' : 'SEBAGIAN';

                    $hutang->update([
                        'total_dibayar'     => $dibayarBaru,
                        'sisa_hutang'       => $sisaBaru,
                        'status_pembayaran' => $newStatus,
                        'updated_by'        => $userName,
                    ]);
                }
            }

            // 2. Kembalikan Saldo Rekening Kas & Bank (+ totalKasKeluar, fallback total_bayar untuk data lama)
            $nominalKasKembali = (float) $bkk->total_kas_keluar > 0 ? (float) $bkk->total_kas_keluar : (float) $bkk->total_bayar;
            $saldoSebelum = (float) $kasBank->saldo_berjalan;
            $saldoSesudah = $saldoSebelum + $nominalKasKembali;

            $kasBank->update([
                'saldo_berjalan' => $saldoSesudah,
                'updated_by'     => $userName,
            ]);

            // 3. Catat Mutasi Pengembalian Dana
            DatKasMutasi::create([
                'kas_bank_id'     => $kasBank->kas_bank_id,
                'tgl_mutasi'      => now()->toDateString(),
                'tipe_mutasi'     => 'MASUK',
                'nominal'         => $nominalKasKembali,
                'saldo_sebelum'   => $saldoSebelum,
                'saldo_sesudah'   => $saldoSesudah,
                'jenis_transaksi' => 'MUTASI_KAS',
                'ref_no'          => $bkk->bayar_no . '-VOID',
                'ref_id'          => $bkk->bayar_id,
                'keterangan'      => "Pembatalan / VOID pembayaran BKK #{$bkk->bayar_no}" . (!empty($alasan) ? ". Alasan: {$alasan}" : ''),
                'created_by'      => $userName,
                'updated_by'      => $userName,
            ]);

            // 4. Update Status BKK
            $bkk->update([
                'status_cd'   => 'VOID',
                'alasan_void' => !empty($alasan) ? $alasan : 'Dibatalkan oleh pengguna',
                'void_by'     => $userName,
                'void_dt'     => now(),
                'updated_by'  => $userName,
            ]);

            // 5. Batalkan Jurnal Terkait BKK dan Balikkan Saldo COA
            $this->jurnalService->batalkanJurnal($bkk->bayar_no, $user, 'BAYAR_HUTANG', $bkk->jurnal_id);
        });
    }

    /**
     * Buat Akun Kas & Bank Baru
     */
    public function createKasBank(array $payload, User $user): MstKasBank
    {
        return DB::transaction(function () use ($payload, $user) {
            $saldoAwal = (float) ($payload['saldo_awal'] ?? 0);
            $coaId = !empty($payload['coa_id']) ? (int) $payload['coa_id'] : null;

            $kasBank = MstKasBank::create([
                'kode_akun'      => strtoupper(trim($payload['kode_akun'])),
                'nama_akun'      => trim($payload['nama_akun']),
                'tipe_akun'      => $payload['tipe_akun'],
                'coa_id'         => $coaId,
                'nomor_rekening' => !empty($payload['nomor_rekening']) ? trim($payload['nomor_rekening']) : null,
                'atas_nama'      => !empty($payload['atas_nama']) ? trim($payload['atas_nama']) : null,
                'bank_nama'      => !empty($payload['bank_nama']) ? strtoupper(trim($payload['bank_nama'])) : ($payload['tipe_akun'] === 'KAS' ? 'TUNAI' : null),
                'cabang'         => !empty($payload['cabang']) ? trim($payload['cabang']) : null,
                'saldo_awal'     => $saldoAwal,
                'saldo_berjalan' => $saldoAwal,
                'keterangan'     => !empty($payload['keterangan']) ? trim($payload['keterangan']) : null,
                'created_by'     => $user->name ?? 'SYSTEM',
                'updated_by'     => $user->name ?? 'SYSTEM',
                'active_st'      => true,
                'deleted_st'     => false,
                'version_no'     => 1,
            ]);

            if ($saldoAwal > 0) {
                DatKasMutasi::create([
                    'kas_bank_id'     => $kasBank->kas_bank_id,
                    'tgl_mutasi'      => now()->toDateString(),
                    'tipe_mutasi'     => 'MASUK',
                    'nominal'         => $saldoAwal,
                    'saldo_sebelum'   => 0,
                    'saldo_sesudah'   => $saldoAwal,
                    'jenis_transaksi' => 'SALDO_AWAL',
                    'ref_no'          => 'INIT-' . $kasBank->kode_akun,
                    'ref_id'          => $kasBank->kas_bank_id,
                    'keterangan'      => "Saldo awal pembukuan akun {$kasBank->nama_akun}",
                    'created_by'      => $user->name ?? 'SYSTEM',
                    'updated_by'      => $user->name ?? 'SYSTEM',
                ]);
            }

            $kasBank->load('coa');

            return $kasBank;
        });
    }

    /**
     * Perbarui Akun Kas & Bank
     */
    public function updateKasBank(MstKasBank $kasBank, array $payload, User $user): MstKasBank
    {
        return DB::transaction(function () use ($kasBank, $payload, $user) {
            $updateData = [
                'nama_akun'      => trim($payload['nama_akun']),
                'nomor_rekening' => !empty($payload['nomor_rekening']) ? trim($payload['nomor_rekening']) : null,
                'atas_nama'      => !empty($payload['atas_nama']) ? trim($payload['atas_nama']) : null,
                'bank_nama'      => !empty($payload['bank_nama']) ? strtoupper(trim($payload['bank_nama'])) : ($kasBank->tipe_akun === 'KAS' ? 'TUNAI' : null),
                'cabang'         => !empty($payload['cabang']) ? trim($payload['cabang']) : null,
                'keterangan'     => !empty($payload['keterangan']) ? trim($payload['keterangan']) : null,
                'active_st'      => isset($payload['active_st']) ? (bool) $payload['active_st'] : $kasBank->active_st,
                'updated_by'     => $user->name ?? 'SYSTEM',
                'version_no'     => $kasBank->version_no + 1,
            ];

            if (array_key_exists('coa_id', $payload)) {
                $updateData['coa_id'] = !empty($payload['coa_id']) ? (int) $payload['coa_id'] : null;
            }

            $kasBank->update($updateData);
            $kasBank->unsetRelation('coa');
            $kasBank->load('coa');

            return $kasBank;
        });
    }

    /**
     * Hapus / Nonaktifkan Akun Kas & Bank
     */
    public function deleteKasBank(MstKasBank $kasBank, User $user): bool
    {
        return DB::transaction(function () use ($kasBank, $user) {
            $hasMutasi = DatKasMutasi::where('kas_bank_id', $kasBank->kas_bank_id)
                ->where('deleted_st', false)
                ->where('jenis_transaksi', '!=', 'SALDO_AWAL')
                ->exists();

            $hasBayar = DatBayarHutangHdr::where('kas_bank_id', $kasBank->kas_bank_id)
                ->where('deleted_st', false)
                ->exists();

            if ($hasMutasi || $hasBayar) {
                // Jangan hapus permanen karena ada jejak audit transaksi moneter, nonaktifkan saja
                $kasBank->update([
                    'active_st'  => false,
                    'updated_by' => $user->name ?? 'SYSTEM',
                ]);
                return false; // return false artinya dinonaktifkan bukan dihapus permanen
            }

            // Hapus soft delete
            $kasBank->update([
                'deleted_st' => true,
                'active_st'  => false,
                'deleted_by' => $user->name ?? 'SYSTEM',
                'deleted_at' => now(),
            ]);

            return true;
        });
    }

    /**
     * Transfer Dana Antar Rekening Kas & Bank
     */
    public function transferDana(array $payload, User $user): array
    {
        return DB::transaction(function () use ($payload, $user) {
            $asalId = (int)$payload['kas_bank_asal_id'];
            $tujuanId = (int)$payload['kas_bank_tujuan_id'];
            $nominal = (float)$payload['nominal'];
            $tglMutasi = $payload['tgl_mutasi'] ?? now()->toDateString();
            $rawKeterangan = trim((string)($payload['keterangan'] ?? ''));
            $keterangan = $rawKeterangan !== '' ? $rawKeterangan : 'Transfer antar kas/bank';

            if ($asalId === $tujuanId) {
                throw new Exception("Rekening sumber dan rekening tujuan tidak boleh sama.");
            }

            if ($nominal <= 0) {
                throw new Exception("Nominal transfer harus lebih besar dari Rp 0.");
            }

            $kasAsal = MstKasBank::with('coa')->where('deleted_st', false)->where('active_st', true)->lockForUpdate()->findOrFail($asalId);
            $kasTujuan = MstKasBank::with('coa')->where('deleted_st', false)->where('active_st', true)->lockForUpdate()->findOrFail($tujuanId);

            $coaAsal = $this->resolveValidCoaForTransfer($kasAsal, 'sumber');
            $coaTujuan = $this->resolveValidCoaForTransfer($kasTujuan, 'tujuan');

            if ((float)$kasAsal->saldo_berjalan < $nominal) {
                $saldoFormat = 'Rp ' . number_format($kasAsal->saldo_berjalan, 0, ',', '.');
                throw new Exception("Saldo rekening sumber {$kasAsal->nama_akun} tidak mencukupi ({$saldoFormat}).");
            }

            // Generate Ref No
            $refNo = 'TRF-' . date('Ym') . '-' . strtoupper(substr(uniqid(), -5));

            // 1. Kurangi Saldo Asal & Catat Mutasi Keluar
            $saldoAsalSebelum = (float)$kasAsal->saldo_berjalan;
            $saldoAsalSesudah = $saldoAsalSebelum - $nominal;
            $kasAsal->update([
                'saldo_berjalan' => $saldoAsalSesudah,
                'updated_by'     => $user->name ?? 'SYSTEM',
            ]);

            $mutasiKeluar = DatKasMutasi::create([
                'kas_bank_id'     => $kasAsal->kas_bank_id,
                'tgl_mutasi'      => $tglMutasi,
                'tipe_mutasi'     => 'KELUAR',
                'nominal'         => $nominal,
                'saldo_sebelum'   => $saldoAsalSebelum,
                'saldo_sesudah'   => $saldoAsalSesudah,
                'jenis_transaksi' => 'MUTASI_KAS',
                'ref_no'          => $refNo,
                'keterangan'      => "Transfer keluar ke {$kasTujuan->nama_akun}: {$keterangan}",
                'created_by'      => $user->name ?? 'SYSTEM',
                'updated_by'      => $user->name ?? 'SYSTEM',
            ]);

            // 2. Tambah Saldo Tujuan & Catat Mutasi Masuk
            $saldoTujuanSebelum = (float)$kasTujuan->saldo_berjalan;
            $saldoTujuanSesudah = $saldoTujuanSebelum + $nominal;
            $kasTujuan->update([
                'saldo_berjalan' => $saldoTujuanSesudah,
                'updated_by'     => $user->name ?? 'SYSTEM',
            ]);

            $mutasiMasuk = DatKasMutasi::create([
                'kas_bank_id'     => $kasTujuan->kas_bank_id,
                'tgl_mutasi'      => $tglMutasi,
                'tipe_mutasi'     => 'MASUK',
                'nominal'         => $nominal,
                'saldo_sebelum'   => $saldoTujuanSebelum,
                'saldo_sesudah'   => $saldoTujuanSesudah,
                'jenis_transaksi' => 'MUTASI_KAS',
                'ref_no'          => $refNo,
                'keterangan'      => "Transfer masuk dari {$kasAsal->nama_akun}: {$keterangan}",
                'created_by'      => $user->name ?? 'SYSTEM',
                'updated_by'      => $user->name ?? 'SYSTEM',
            ]);

            // 3. Catat Auto-Jurnal Umum (Debet COA Tujuan, Kredit COA Asal)
            $entries = [
                [
                    'coa_id'     => $coaTujuan->coa_id,
                    'debet'      => $nominal,
                    'kredit'     => 0,
                    'keterangan' => $keterangan,
                ],
                [
                    'coa_id'     => $coaAsal->coa_id,
                    'debet'      => 0,
                    'kredit'     => $nominal,
                    'keterangan' => $keterangan,
                ],
            ];

            $jurnal = $this->jurnalService->catatJurnal(
                'MUTASI_KAS',
                $tglMutasi,
                $refNo,
                $mutasiKeluar->mutasi_id,
                $keterangan,
                $entries,
                $user
            );

            return [
                'ref_no'        => $refNo,
                'nominal'       => $nominal,
                'kas_asal'      => $kasAsal,
                'kas_tujuan'    => $kasTujuan,
                'mutasi_keluar' => $mutasiKeluar,
                'mutasi_masuk'  => $mutasiMasuk,
                'jurnal'        => $jurnal,
            ];
        });
    }

    /**
     * Resolve COA aktif yang valid untuk rekening kas/bank pada proses transfer dana.
     */
    private function resolveValidCoaForTransfer(MstKasBank $kasBank, string $peran): MstCoa
    {
        $coa = $kasBank->coa;
        if ($coa && !$coa->deleted_st && $coa->active_st) {
            return $coa;
        }

        $kodeAkun = trim((string)$kasBank->getCoaKodeAkun());
        if ($kodeAkun !== '') {
            $fallbackCoa = MstCoa::where('kode_akun', $kodeAkun)
                ->where('deleted_st', false)
                ->where('active_st', true)
                ->first();
            if ($fallbackCoa) {
                return $fallbackCoa;
            }
        }

        throw new Exception(
            "Rekening {$peran} [{$kasBank->kode_akun}] {$kasBank->nama_akun} tidak memiliki akun COA yang valid/aktif di mst_coa. Silakan lengkapi pengaturan COA di Master Kas & Bank."
        );
    }

    /**
     * Penyesuaian / Koreksi Saldo Fisik (Opname Kas & Rekonsiliasi Bank)
     */
    public function penyesuaianSaldo(MstKasBank $kasBank, float $saldoFisikBaru, string $tglMutasi, string $keterangan, User $user): DatKasMutasi
    {
        return DB::transaction(function () use ($kasBank, $saldoFisikBaru, $tglMutasi, $keterangan, $user) {
            $kasBank = MstKasBank::lockForUpdate()->findOrFail($kasBank->kas_bank_id);
            $saldoSebelum = (float)$kasBank->saldo_berjalan;
            $selisih = $saldoFisikBaru - $saldoSebelum;

            if ($selisih == 0) {
                throw new Exception("Saldo fisik baru sama persis dengan saldo berjalan sistem saat ini. Tidak ada penyesuaian yang perlu dicatat.");
            }

            $tipeMutasi = ($selisih > 0) ? 'MASUK' : 'KELUAR';
            $nominalAbs = abs($selisih);
            $refNo = 'ADJ-' . date('Ym') . '-' . strtoupper(substr(uniqid(), -5));

            $kasBank->update([
                'saldo_berjalan' => $saldoFisikBaru,
                'updated_by'     => $user->name ?? 'SYSTEM',
            ]);

            return DatKasMutasi::create([
                'kas_bank_id'     => $kasBank->kas_bank_id,
                'tgl_mutasi'      => $tglMutasi,
                'tipe_mutasi'     => $tipeMutasi,
                'nominal'         => $nominalAbs,
                'saldo_sebelum'   => $saldoSebelum,
                'saldo_sesudah'   => $saldoFisikBaru,
                'jenis_transaksi' => 'PENYESUAIAN',
                'ref_no'          => $refNo,
                'keterangan'      => "Koreksi/Opname Saldo: {$keterangan} (Selisih: " . ($selisih > 0 ? '+' : '-') . "Rp " . number_format($nominalAbs, 0, ',', '.') . ")",
                'created_by'      => $user->name ?? 'SYSTEM',
                'updated_by'      => $user->name ?? 'SYSTEM',
            ]);
        });
    }

    /**
     * Konversi angka nominal ke kalimat terbilang Rupiah
     */
    public static function terbilang(float $nominal): string
    {
        $nominal = floor(abs($nominal));
        if ($nominal <= 0) {
            return 'Nol Rupiah';
        }

        $huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($nominal < 12) {
            $hasil = $huruf[(int)$nominal];
        } elseif ($nominal < 20) {
            $hasil = self::terbilang($nominal - 10) . ' Belas';
        } elseif ($nominal < 100) {
            $hasil = self::terbilang($nominal / 10) . ' Puluh ' . self::terbilang($nominal % 10);
        } elseif ($nominal < 200) {
            $hasil = 'Seratus ' . self::terbilang($nominal - 100);
        } elseif ($nominal < 1000) {
            $hasil = self::terbilang($nominal / 100) . ' Ratus ' . self::terbilang($nominal % 100);
        } elseif ($nominal < 2000) {
            $hasil = 'Seribu ' . self::terbilang($nominal - 1000);
        } elseif ($nominal < 1000000) {
            $hasil = self::terbilang($nominal / 1000) . ' Ribu ' . self::terbilang($nominal % 1000);
        } elseif ($nominal < 1000000000) {
            $hasil = self::terbilang($nominal / 1000000) . ' Juta ' . self::terbilang($nominal % 1000000);
        } elseif ($nominal < 1000000000000) {
            $hasil = self::terbilang($nominal / 1000000000) . ' Miliar ' . self::terbilang(fmod($nominal, 1000000000));
        } else {
            $hasil = self::terbilang($nominal / 1000000000000) . ' Triliun ' . self::terbilang(fmod($nominal, 1000000000000));
        }

        $hasilClean = str_replace('Rupiah', '', $hasil);
        return trim(preg_replace('/\s+/', ' ', $hasilClean)) . ' Rupiah';
    }

    /**
     * Hasilkan Data Rekening Koran Resmi per Rekening & Rentang Tanggal
     */
    public function getRekeningKoran(int $kasBankId, string $startDate, string $endDate): array
    {
        $kasBank = MstKasBank::with('coa')->where('deleted_st', false)->findOrFail($kasBankId);

        // 1. Hitung Saldo Awal (sebelum $startDate)
        $priorMutasi = DatKasMutasi::where('kas_bank_id', $kasBankId)
            ->where('deleted_st', false)
            ->where('tgl_mutasi', '<', $startDate)
            ->selectRaw("
                SUM(CASE WHEN tipe_mutasi = 'MASUK' THEN nominal ELSE 0 END) as sum_masuk,
                SUM(CASE WHEN tipe_mutasi = 'KELUAR' THEN nominal ELSE 0 END) as sum_keluar
            ")
            ->first();

        $priorMasuk = (float)($priorMutasi?->sum_masuk ?? 0);
        $priorKeluar = (float)($priorMutasi?->sum_keluar ?? 0);
        $saldoAwal = (float)($kasBank->saldo_awal ?? 0) + ($priorMasuk - $priorKeluar);

        // 2. Ambil seluruh mutasi pada periode [$startDate, $endDate]
        $mutasiList = DatKasMutasi::where('kas_bank_id', $kasBankId)
            ->where('deleted_st', false)
            ->whereBetween('tgl_mutasi', [$startDate, $endDate])
            ->orderBy('tgl_mutasi', 'asc')
            ->orderBy('mutasi_id', 'asc')
            ->get();

        $runningBalance = $saldoAwal;
        $totalDebet = 0;   // Uang Keluar (DB)
        $totalKredit = 0;  // Uang Masuk (CR)
        $countDebet = 0;
        $countKredit = 0;
        $rows = [];

        foreach ($mutasiList as $m) {
            $nom = (float)$m->nominal;
            $isKeluar = ($m->tipe_mutasi === 'KELUAR');

            $debet = $isKeluar ? $nom : 0;
            $kredit = !$isKeluar ? $nom : 0;

            if ($isKeluar) {
                $totalDebet += $nom;
                $countDebet++;
                $runningBalance -= $nom;
            } else {
                $totalKredit += $nom;
                $countKredit++;
                $runningBalance += $nom;
            }

            $rows[] = [
                'mutasi_id'       => $m->mutasi_id,
                'tgl_mutasi'      => $m->tgl_mutasi,
                'jam_mutasi'      => $m->created_at ? $m->created_at->format('H:i') : '-',
                'no_referensi'    => $m->ref_no ?: $m->no_referensi ?: '-',
                'jenis_transaksi' => $m->jenis_transaksi,
                'keterangan'      => $m->keterangan ?: "Transaksi {$m->ref_no}",
                'debet'           => $debet,  // Uang Keluar (DB)
                'kredit'          => $kredit, // Uang Masuk (CR)
                'saldo_berjalan'  => $runningBalance,
                'created_by'      => $m->created_by,
            ];
        }

        $saldoAkhir = $runningBalance;

        return [
            'kas_bank'      => $kasBank,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'saldo_awal'    => $saldoAwal,
            'total_debet'   => $totalDebet,
            'total_kredit'  => $totalKredit,
            'count_debet'   => $countDebet,
            'count_kredit'  => $countKredit,
            'saldo_akhir'   => $saldoAkhir,
            'rows'          => $rows,
            'total_baris'   => count($rows),
        ];
    }
}

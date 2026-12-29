<?php

namespace App\Services\Keuangan;

use App\Models\Keuangan\DatBayarPiutangDtl;
use App\Models\Keuangan\DatBayarPiutangHdr;
use App\Models\Keuangan\DatKasMasukHdr;
use App\Models\Keuangan\DatKasMutasi;
use App\Models\Akuntansi\MstCoa;
use App\Models\Keuangan\MstKasBank;
use App\Models\MasterData\MstCustomer;
use App\Models\Penjualan\DatFakturHdr;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;

class BayarPiutangService
{
    protected JurnalService $jurnalService;
    protected PengaturanJurnalService $pengaturanJurnalService;

    public function __construct(
        JurnalService $jurnalService,
        PengaturanJurnalService $pengaturanJurnalService
    ) {
        $this->jurnalService = $jurnalService;
        $this->pengaturanJurnalService = $pengaturanJurnalService;
    }

    /**
     * Generate Nomor Bukti Kas Masuk (BKM AR) dengan format BKM-YYYYMM-XXXX
     * Sinkron antara BKM Pelunasan Piutang dan BKM Kas Masuk Operasional agar tidak bentrok.
     */
    public function generateBkmNo(?string $tglBayar = null): string
    {
        $dateObj = $tglBayar ? Carbon::parse($tglBayar) : now();
        $prefix = 'BKM-' . $dateObj->format('Ym') . '-';

        $lastPiutang = DatBayarPiutangHdr::where('bkm_no', 'like', $prefix . '%')
            ->orderBy('bkm_no', 'desc')
            ->value('bkm_no');

        $lastKasMasuk = DatKasMasukHdr::where('bkm_no', 'like', $prefix . '%')
            ->orderBy('bkm_no', 'desc')
            ->value('bkm_no');

        $numPiutang = $lastPiutang ? (int) substr($lastPiutang, -4) : 0;
        $numKasMasuk = $lastKasMasuk ? (int) substr($lastKasMasuk, -4) : 0;

        $maxNum = max($numPiutang, $numKasMasuk);
        $nextNum = str_pad($maxNum + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $nextNum;
    }

    /**
     * Query builder riwayat pelunasan piutang
     */
    protected function buildBayarPiutangQuery(array $filters = [])
    {
        $query = DatBayarPiutangHdr::with(['customer', 'kasBank', 'details.faktur'])
            ->where('deleted_st', false);

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['kas_bank_id'])) {
            $query->where('kas_bank_id', $filters['kas_bank_id']);
        }

        if (!empty($filters['metode_bayar'])) {
            $query->where('metode_bayar', $filters['metode_bayar']);
        }

        if (!empty($filters['status_cd'])) {
            $statusCd = strtoupper(trim($filters['status_cd']));
            if ($statusCd === 'VOID') {
                $query->where('status_cd', 'VOID');
            } elseif ($statusCd === 'SEBAGIAN') {
                $query->where('status_cd', 'POSTED')
                    ->whereHas('details', function ($q) {
                        $q->where('sisa_piutang_sesudah', '>', 0);
                    });
            } elseif ($statusCd === 'LUNAS') {
                $query->where('status_cd', 'POSTED')
                    ->whereDoesntHave('details', function ($q) {
                        $q->where('sisa_piutang_sesudah', '>', 0);
                    });
            } elseif ($statusCd === 'POSTED') {
                $query->where('status_cd', 'POSTED');
            } else {
                $query->where('status_cd', $statusCd);
            }
        }

        if (!empty($filters['tgl_mulai'])) {
            $query->whereDate('tgl_bayar', '>=', $filters['tgl_mulai']);
        }

        if (!empty($filters['tgl_selesai'])) {
            $query->whereDate('tgl_bayar', '<=', $filters['tgl_selesai']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('bkm_no', 'ilike', "%{$search}%")
                  ->orWhere('no_referensi_bank', 'ilike', "%{$search}%")
                  ->orWhere('diterima_dari', 'ilike', "%{$search}%")
                  ->orWhereHas('customer', function ($sq) use ($search) {
                      $sq->where('customer_nm', 'ilike', "%{$search}%")
                         ->orWhere('customer_cd', 'ilike', "%{$search}%");
                  });
            });
        }

        return $query->orderBy('tgl_bayar', 'desc')
            ->orderBy('bayar_id', 'desc');
    }

    /**
     * Ambil daftar riwayat pelunasan piutang (paginated)
     */
    public function getBayarPiutangListPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildBayarPiutangQuery($filters)->paginate($perPage);
    }

    /**
     * Export daftar riwayat pelunasan piutang ke CSV (UTF-8 BOM untuk Excel)
     */
    public function exportBayarPiutangCsv(array $filters = []): StreamedResponse
    {
        $rows = $this->buildBayarPiutangQuery($filters)->get();
        $filename = 'Riwayat_Pembayaran_Piutang_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'No. BKM',
                'Tanggal Bayar',
                'Kode Customer',
                'Nama Customer',
                'Diterima Dari',
                'Kas / Bank',
                'Metode Bayar',
                'No. Referensi Bank',
                'Faktur Dialokasikan',
                'Total Kas Diterima',
                'Biaya Admin Bank',
                'Potongan Pelunasan',
                'Selisih Pembulatan',
                'Status',
            ]);

            foreach ($rows as $idx => $row) {
                $isVoid = ($row->status_cd === 'VOID');
                $hasRemaining = !$isVoid && $row->details->contains(fn ($d) => (float) $d->sisa_piutang_sesudah > 0.0001);
                $statusLabel = $isVoid ? 'Dibatalkan (VOID)' : ($hasRemaining ? 'Cicilan / Sebagian' : 'Lunas Penuh');
                $fakturNos = $row->details->pluck('faktur.faktur_no')->filter()->implode(', ');

                fputcsv($handle, [
                    $idx + 1,
                    $row->bkm_no,
                    $row->tgl_bayar ? $row->tgl_bayar->format('Y-m-d') : '-',
                    $row->customer?->customer_cd ?? '-',
                    $row->customer?->customer_nm ?? '-',
                    $row->diterima_dari ?? '-',
                    $row->kasBank?->nama_akun ?? '-',
                    $row->metode_bayar ?? '-',
                    $row->no_referensi_bank ?? '-',
                    $fakturNos ?: '-',
                    (float) $row->total_bayar,
                    (float) ($row->biaya_admin_bank ?? 0),
                    (float) ($row->potongan_pelunasan ?? 0),
                    (float) ($row->selisih_pembulatan ?? 0),
                    $statusLabel,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Daftar Tagihan Piutang Terbuka (untuk Tab Tagihan Piutang Terbuka)
     */
    public function getOpenPiutangPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = DatFakturHdr::with(['customer'])
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->whereNotIn('status_pembayaran', ['LUNAS', 'BATAL', 'TAK_TERTAGIH'])
            ->where('jurnal_status', 'POSTED')
            ->where('sisa_piutang', '>', 0);

        if (!empty($filters['open_customer_id'])) {
            $query->where('customer_id', $filters['open_customer_id']);
        }

        if (!empty($filters['open_search'])) {
            $search = trim($filters['open_search']);
            $query->where(function ($q) use ($search) {
                $q->where('faktur_no', 'ilike', "%{$search}%")
                  ->orWhere('customer_po_no', 'ilike', "%{$search}%")
                  ->orWhereHas('customer', function ($sq) use ($search) {
                      $sq->where('customer_nm', 'ilike', "%{$search}%")
                         ->orWhere('customer_cd', 'ilike', "%{$search}%");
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
            'sisa_desc' => $query->orderBy('sisa_piutang', 'desc')
                ->orderBy('tgl_jatuh_tempo', 'asc')
                ->orderBy('faktur_id', 'asc'),
            'newest' => $query->orderBy('faktur_tgl', 'desc')
                ->orderBy('faktur_id', 'desc'),
            default => $query->orderBy('tgl_jatuh_tempo', 'asc')
                ->orderBy('faktur_tgl', 'asc')
                ->orderBy('faktur_id', 'asc'),
        };

        return $query->paginate($perPage, ['*'], 'open_page');
    }

    /**
     * Rekapitulasi Umur Piutang (AR Aging) dari piutang terbuka
     */
    public function getArAgingSummary(): array
    {
        $buckets = [
            'belum_jatuh_tempo' => ['label' => 'Belum Jatuh Tempo', 'count' => 0, 'total' => 0.0],
            'bucket_1_30'       => ['label' => '1–30 Hari', 'count' => 0, 'total' => 0.0],
            'bucket_31_60'      => ['label' => '31–60 Hari', 'count' => 0, 'total' => 0.0],
            'bucket_gt_60'      => ['label' => '> 60 Hari', 'count' => 0, 'total' => 0.0],
        ];

        $rows = DatFakturHdr::where('deleted_st', false)
            ->where('active_st', true)
            ->whereNotIn('status_pembayaran', ['LUNAS', 'BATAL', 'TAK_TERTAGIH'])
            ->where('jurnal_status', 'POSTED')
            ->where('sisa_piutang', '>', 0)
            ->get(['faktur_id', 'tgl_jatuh_tempo', 'sisa_piutang']);

        $today = now()->startOfDay();
        $totalAll = 0.0;
        $countAll = 0;

        foreach ($rows as $row) {
            $sisa = (float) $row->sisa_piutang;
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
     * Dapatkan daftar invoice/faktur penjualan milik customer yang belum lunas
     */
    public function getUnpaidFakturCustomer(int $customerId): Collection
    {
        return DatFakturHdr::with(['customer', 'details'])
            ->where('customer_id', $customerId)
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->whereNotIn('status_pembayaran', ['LUNAS', 'BATAL', 'TAK_TERTAGIH'])
            ->where('jurnal_status', 'POSTED')
            ->where('sisa_piutang', '>', 0)
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->orderBy('faktur_tgl', 'asc')
            ->get();
    }

    /**
     * Simpan Pelunasan Piutang (Eksekusi Transaksi BKM AR)
     */
    public function simpanPelunasanPiutang(array $payload, ?User $user = null): DatBayarPiutangHdr
    {
        return DB::transaction(function () use ($payload, $user) {
            $userName = $user?->name ?? 'SYSTEM';
            $tglBayar = $payload['tgl_bayar'] ?? now()->toDateString();
            $customerId = (int) $payload['customer_id'];
            $kasBankId = (int) $payload['kas_bank_id'];
            $metodeBayar = strtoupper(trim($payload['metode_bayar'] ?? 'TRANSFER'));
            $noRefBank = !empty($payload['no_referensi_bank']) ? trim($payload['no_referensi_bank']) : null;
            $catatan = !empty($payload['catatan']) ? trim($payload['catatan']) : null;

            // 1. Kunci dan validasi Rekening Kas/Bank
            $kasBank = MstKasBank::lockForUpdate()->findOrFail($kasBankId);

            // 2. Validasi Customer
            $customer = MstCustomer::findOrFail($customerId);
            $diterimaDari = !empty($payload['diterima_dari']) ? trim($payload['diterima_dari']) : $customer->customer_nm;

            // 3. Validasi & Filter Alokasi Faktur
            $rawAllocations = $payload['allocations'] ?? [];
            $validAllocations = [];
            $totalBayar = 0;

            foreach ($rawAllocations as $alloc) {
                $fakturId = (int) ($alloc['faktur_id'] ?? 0);
                $nominal = (float) ($alloc['nominal_bayar'] ?? 0);

                if ($fakturId > 0 && $nominal > 0) {
                    $validAllocations[] = [
                        'faktur_id'     => $fakturId,
                        'nominal_bayar' => $nominal,
                        'catatan'       => !empty($alloc['catatan']) ? trim($alloc['catatan']) : null,
                    ];
                    $totalBayar += $nominal;
                }
            }

            if (empty($validAllocations) || $totalBayar <= 0) {
                throw new Exception('Pilih minimal satu faktur penjualan dan tentukan nominal pembayaran.');
            }

            $biayaAdmin = max(0, round((float) ($payload['biaya_admin_bank'] ?? 0), 2));
            $potongan = max(0, round((float) ($payload['potongan_pelunasan'] ?? 0), 2));
            $pembulatan = round((float) ($payload['selisih_pembulatan'] ?? 0), 2);
            $totalKasMasuk = round($totalBayar - $biayaAdmin - $potongan + $pembulatan, 2);

            if ($totalKasMasuk <= 0) {
                throw new Exception('Total kas masuk riil setelah penyesuaian harus lebih besar dari Rp 0.');
            }

            // 4. Generate Nomor BKM
            $bkmNo = $this->generateBkmNo($tglBayar);

            // 5. Buat Header BKM
            $bkm = DatBayarPiutangHdr::create([
                'bkm_no'             => $bkmNo,
                'tgl_bayar'          => $tglBayar,
                'customer_id'        => $customerId,
                'kas_bank_id'        => $kasBankId,
                'metode_bayar'       => $metodeBayar,
                'no_referensi_bank'  => $noRefBank,
                'total_bayar'        => $totalBayar,
                'biaya_admin_bank'   => $biayaAdmin,
                'potongan_pelunasan' => $potongan,
                'pph_nominal'        => 0,
                'selisih_pembulatan' => $pembulatan,
                'total_kas_masuk'    => $totalKasMasuk,
                'diterima_dari'      => $diterimaDari,
                'catatan'            => $catatan,
                'lampiran_bukti'     => $payload['lampiran_bukti'] ?? null,
                'status_cd'          => 'POSTED',
                'created_by'         => $userName,
                'updated_by'         => $userName,
            ]);

            // 6. Proses Pemotongan Piutang Tiap Faktur & Buat Detail BKM
            $fakturNos = [];
            foreach ($validAllocations as $alloc) {
                $faktur = DatFakturHdr::where('deleted_st', false)->lockForUpdate()->findOrFail($alloc['faktur_id']);

                if ($faktur->customer_id != $customerId) {
                    throw new Exception("Faktur {$faktur->faktur_no} bukan milik customer {$customer->customer_nm}.");
                }

                if (in_array($faktur->status_pembayaran, ['LUNAS', 'BATAL', 'TAK_TERTAGIH'], true) || (float) $faktur->sisa_piutang <= 0) {
                    throw new Exception("Faktur {$faktur->faktur_no} sudah berstatus {$faktur->status_pembayaran} dan tidak dapat dilunasi.");
                }

                if ($faktur->jurnal_status !== 'POSTED') {
                    throw new Exception("Faktur {$faktur->faktur_no} masih berstatus {$faktur->jurnal_status} jurnal dan belum diverifikasi oleh tim Akuntansi.");
                }

                $nominal = $alloc['nominal_bayar'];
                $sisaSebelum = (float) $faktur->sisa_piutang;

                if ($nominal > ($sisaSebelum + 0.01)) {
                    throw new Exception("Nominal bayar (Rp " . number_format($nominal, 0, ',', '.') . ") melebihi sisa piutang faktur {$faktur->faktur_no} (Rp " . number_format($sisaSebelum, 0, ',', '.') . ").");
                }

                $sisaSesudah = max(0, $sisaSebelum - $nominal);
                $totalDibayarBaru = (float) $faktur->total_dibayar + $nominal;
                $newStatus = ($sisaSesudah <= 0.0001) ? 'LUNAS' : 'SEBAGIAN';

                DatBayarPiutangDtl::create([
                    'bayar_id'             => $bkm->bayar_id,
                    'faktur_id'            => $faktur->faktur_id,
                    'nominal_bayar'        => $nominal,
                    'sisa_piutang_sebelum' => $sisaSebelum,
                    'sisa_piutang_sesudah' => $sisaSesudah,
                    'catatan'              => $alloc['catatan'] ?? "Pelunasan via {$bkmNo}",
                    'created_by'           => $userName,
                    'updated_by'           => $userName,
                ]);

                $faktur->update([
                    'total_dibayar'     => $totalDibayarBaru,
                    'sisa_piutang'      => $sisaSesudah,
                    'status_pembayaran' => $newStatus,
                    'updated_by'        => $userName,
                ]);

                $fakturNos[] = $faktur->faktur_no;
            }

            // 7. Tambah Saldo Berjalan Rekening Kas & Bank (+ totalKasMasuk)
            $saldoSebelum = (float) $kasBank->saldo_berjalan;
            $saldoSesudah = $saldoSebelum + $totalKasMasuk;

            $kasBank->update([
                'saldo_berjalan' => $saldoSesudah,
                'updated_by'     => $userName,
            ]);

            // 8. Catat Mutasi Arus Kas Masuk
            DatKasMutasi::create([
                'kas_bank_id'     => $kasBank->kas_bank_id,
                'tgl_mutasi'      => $tglBayar,
                'tipe_mutasi'     => 'MASUK',
                'nominal'         => $totalKasMasuk,
                'saldo_sebelum'   => $saldoSebelum,
                'saldo_sesudah'   => $saldoSesudah,
                'jenis_transaksi' => 'BAYAR_PIUTANG',
                'ref_no'          => $bkm->bkm_no,
                'ref_id'          => $bkm->bayar_id,
                'keterangan'      => "Penerimaan pelunasan piutang customer {$customer->customer_nm} via {$kasBank->nama_akun} ({$bkm->bkm_no})",
                'created_by'      => $userName,
                'updated_by'      => $userName,
            ]);

            // 9. Auto-jurnal Double-Entry
            $kodeKas = $kasBank->getCoaKodeAkun();
            $kodePiutang = $this->getCoaPiutangKode();
            $fakturList = !empty($fakturNos) ? implode(', ', array_unique($fakturNos)) : '-';

            $keteranganJurnal = $this->pengaturanJurnalService->renderTemplate(
                'BAYAR_PIUTANG_TEMPLATE_KET',
                '{bkm_no} - {customer} ({faktur})',
                [
                    'bkm_no'   => $bkm->bkm_no,
                    'customer' => $customer->customer_nm,
                    'faktur'   => $fakturList,
                    'kas_bank' => $kasBank->nama_akun,
                ]
            );

            $jurnalEntries = [
                [
                    'kode_akun'  => $kodeKas,      // (Debet) Kas/Bank bertambah
                    'debet'      => $totalKasMasuk,
                    'kredit'     => 0,
                    'keterangan' => $keteranganJurnal,
                ],
            ];

            if ($biayaAdmin > 0) {
                $kodeAdmin = $this->pengaturanJurnalService->getCoaKode('BAYAR_PIUTANG_BIAYA_ADMIN_BANK', '6109');
                $jurnalEntries[] = [
                    'kode_akun'  => $kodeAdmin,
                    'debet'      => $biayaAdmin,
                    'kredit'     => 0,
                    'keterangan' => $keteranganJurnal,
                ];
            }

            if ($potongan > 0) {
                $kodeDiskon = $this->pengaturanJurnalService->getCoaKode(
                    'BAYAR_PIUTANG_POTONGAN',
                    $this->pengaturanJurnalService->getCoaKode('PENJUALAN_AKUN_DISKON', '4102')
                );
                $jurnalEntries[] = [
                    'kode_akun'  => $kodeDiskon,
                    'debet'      => $potongan,
                    'kredit'     => 0,
                    'keterangan' => $keteranganJurnal,
                ];
            }

            if (abs($pembulatan) > 0.0001) {
                $kodePembulatan = $this->pengaturanJurnalService->getCoaKode('BAYAR_PIUTANG_SELISIH_PEMBULATAN', '6110');
                $jurnalEntries[] = [
                    'kode_akun'  => $kodePembulatan,
                    'debet'      => $pembulatan < 0 ? abs($pembulatan) : 0,
                    'kredit'     => $pembulatan > 0 ? $pembulatan : 0,
                    'keterangan' => $keteranganJurnal,
                ];
            }

            $jurnalEntries[] = [
                'kode_akun'  => $kodePiutang,  // (Kredit) Piutang Usaha berkurang
                'debet'      => 0,
                'kredit'     => $totalBayar,
                'keterangan' => $keteranganJurnal,
            ];

            $jurnal = $this->jurnalService->catatJurnal(
                tipeTransaksi: 'BAYAR_PIUTANG',
                tglJurnal: $tglBayar,
                refNo: $bkm->bkm_no,
                refId: $bkm->bayar_id,
                keterangan: $keteranganJurnal,
                entries: $jurnalEntries,
                user: $user
            );

            $bkm->update([
                'jurnal_id' => $jurnal->jurnal_id,
            ]);

            return $bkm;
        });
    }

    /**
     * Batalkan / Void Transaksi Pembayaran BKM AR
     */
    public function batalkanPelunasanPiutang(int $bayarId, string $alasan = '', ?User $user = null): DatBayarPiutangHdr
    {
        return DB::transaction(function () use ($bayarId, $alasan, $user) {
            $userName = $user?->name ?? 'SYSTEM';

            $bkm = DatBayarPiutangHdr::lockForUpdate()
                ->with(['details', 'kasBank', 'customer'])
                ->where('deleted_st', false)
                ->findOrFail($bayarId);

            if ($bkm->status_cd === 'VOID') {
                throw new Exception("Bukti Kas Masuk {$bkm->bkm_no} sudah dalam status VOID.");
            }

            $kasBank = MstKasBank::lockForUpdate()->findOrFail($bkm->kas_bank_id);

            // 1. Kembalikan sisa piutang pada masing-masing faktur penjualan
            foreach ($bkm->details as $dtl) {
                $faktur = DatFakturHdr::lockForUpdate()->find($dtl->faktur_id);
                if ($faktur) {
                    $sisaBaru = (float) $faktur->sisa_piutang + (float) $dtl->nominal_bayar;
                    $dibayarBaru = max(0, (float) $faktur->total_dibayar - (float) $dtl->nominal_bayar);
                    $newStatus = ($dibayarBaru <= 0.0001) ? 'BELUM_LUNAS' : 'SEBAGIAN';

                    $faktur->update([
                        'total_dibayar'     => $dibayarBaru,
                        'sisa_piutang'      => $sisaBaru,
                        'status_pembayaran' => $newStatus,
                        'updated_by'        => $userName,
                    ]);
                }
            }

            // 2. Balikkan Saldo Rekening Kas & Bank (- totalKasMasuk, fallback total_bayar untuk data lama)
            $nominalKasBalik = (float) $bkm->total_kas_masuk > 0 ? (float) $bkm->total_kas_masuk : (float) $bkm->total_bayar;
            $saldoSebelum = (float) $kasBank->saldo_berjalan;
            $saldoSesudah = $saldoSebelum - $nominalKasBalik;

            $kasBank->update([
                'saldo_berjalan' => $saldoSesudah,
                'updated_by'     => $userName,
            ]);

            // 3. Catat Mutasi Pengembalian Dana / Kas Keluar
            DatKasMutasi::create([
                'kas_bank_id'     => $kasBank->kas_bank_id,
                'tgl_mutasi'      => now()->toDateString(),
                'tipe_mutasi'     => 'KELUAR',
                'nominal'         => $nominalKasBalik,
                'saldo_sebelum'   => $saldoSebelum,
                'saldo_sesudah'   => $saldoSesudah,
                'jenis_transaksi' => 'MUTASI_KAS',
                'ref_no'          => $bkm->bkm_no . '-VOID',
                'ref_id'          => $bkm->bayar_id,
                'keterangan'      => "Pembatalan / VOID penerimaan piutang BKM #{$bkm->bkm_no}" . (!empty($alasan) ? ". Alasan: {$alasan}" : ''),
                'created_by'      => $userName,
                'updated_by'      => $userName,
            ]);

            // 4. Update Status BKM ke VOID
            $catatanUpdate = $bkm->catatan;
            if (!empty($alasan)) {
                $catatanUpdate = ($catatanUpdate ? $catatanUpdate . "\n" : '') . "[VOID: {$alasan}]";
            }

            $bkm->update([
                'status_cd'   => 'VOID',
                'alasan_void' => !empty($alasan) ? $alasan : 'Dibatalkan oleh pengguna',
                'void_by'     => $userName,
                'void_dt'     => now(),
                'catatan'     => $catatanUpdate,
                'updated_by'  => $userName,
            ]);

            // 5. Batalkan Jurnal dan Balikkan Saldo COA
            $this->jurnalService->batalkanJurnal($bkm->bkm_no, $user, 'BAYAR_PIUTANG', $bkm->jurnal_id);

            return $bkm;
        });
    }

    /**
     * Dapatkan Kode Akun COA Piutang Usaha
     */
    protected function getCoaPiutangKode(): string
    {
        $configured = $this->pengaturanJurnalService->getCoaKode(
            'BAYAR_PIUTANG_AKUN_PIUTANG',
            $this->pengaturanJurnalService->getCoaKode('PIUTANG_USAHA', '')
        );
        if (!empty($configured)) {
            return $configured;
        }

        $coa = MstCoa::where('deleted_st', false)
            ->where(function ($q) {
                $q->where('kode_akun', '1120')
                  ->orWhere('kode_akun', '1103')
                  ->orWhere('nama_akun', 'like', '%Piutang Dagang%')
                  ->orWhere('nama_akun', 'like', '%Piutang Usaha%');
            })
            ->orderByRaw("CASE WHEN kode_akun = '1120' THEN 1 WHEN kode_akun = '1103' THEN 2 ELSE 3 END")
            ->first();

        return $coa ? $coa->kode_akun : '1120';
    }
}

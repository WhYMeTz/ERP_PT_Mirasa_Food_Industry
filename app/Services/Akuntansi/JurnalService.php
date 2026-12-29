<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\DatJurnalDtl;
use App\Models\Akuntansi\DatJurnalHdr;
use App\Models\Akuntansi\MstCoa;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class JurnalService
{
    protected PeriodeAkuntansiService $periodeService;

    public function __construct(?PeriodeAkuntansiService $periodeService = null)
    {
        $this->periodeService = $periodeService ?? app(PeriodeAkuntansiService::class);
    }

    /**
     * Catat Transaksi Jurnal Umum Berpasangan (Double Entry)
     * 
     * @param string $tipeTransaksi Contoh: HUTANG_PEMBELIAN, BAYAR_HUTANG, KAS_MASUK, JURNAL_UMUM
     * @param string $tglJurnal Tanggal YYYY-MM-DD
     * @param string|null $refNo Nomor referensi dokumen (No faktur/No invoice/No BKK)
     * @param int|null $refId ID record referensi
     * @param string $keterangan Deskripsi jurnal
     * @param array $entries Array baris jurnal: [['kode_akun' => '1150', 'debet' => 1000, 'kredit' => 0, 'keterangan' => '...'], ...]
     * @param User|null $user Pengguna yang melakukan aksi
     */
    public function catatJurnal(
        string $tipeTransaksi,
        string $tglJurnal,
        ?string $refNo,
        ?int $refId,
        string $keterangan,
        array $entries,
        ?User $user = null
    ): DatJurnalHdr {
        $this->periodeService->assertPeriodOpen($tglJurnal, 'pencatatan jurnal');

        return DB::transaction(function () use ($tipeTransaksi, $tglJurnal, $refNo, $refId, $keterangan, $entries, $user) {
            $userId = $user?->name ?? 'SYSTEM';

            $totalDebet = 0;
            $totalKredit = 0;
            $parsedLines = [];

            foreach ($entries as $line) {
                $debet = isset($line['debet']) ? (float) $line['debet'] : 0;
                $kredit = isset($line['kredit']) ? (float) $line['kredit'] : 0;

                // Abaikan jika baris 0 debet dan 0 kredit
                if (abs($debet) < 0.0001 && abs($kredit) < 0.0001) {
                    continue;
                }

                $coa = null;
                if (!empty($line['coa_id'])) {
                    $coa = MstCoa::find($line['coa_id']);
                } elseif (!empty($line['kode_akun'])) {
                    $coa = MstCoa::where('kode_akun', trim($line['kode_akun']))->first();
                }

                if (!$coa) {
                    throw new Exception("Akun COA dengan kode/ID '" . ($line['kode_akun'] ?? $line['coa_id']) . "' tidak ditemukan di master data.");
                }

                $totalDebet += $debet;
                $totalKredit += $kredit;

                $parsedLines[] = [
                    'coa'        => $coa,
                    'debet'      => $debet,
                    'kredit'     => $kredit,
                    'keterangan' => !empty(trim($line['keterangan'] ?? '')) ? trim($line['keterangan']) : $keterangan,
                ];
            }

            // Validasi Keseimbangan (Debet harus sama dengan Kredit)
            $selisih = abs($totalDebet - $totalKredit);
            if ($selisih > 0.01) {
                throw new Exception("Jurnal tidak seimbang (Unbalanced)! Total Debet: Rp " . number_format($totalDebet, 0, ',', '.') . ", Total Kredit: Rp " . number_format($totalKredit, 0, ',', '.') . " (Selisih: Rp " . number_format($selisih, 0, ',', '.') . ")");
            }

            $jurnalNo = $this->generateJurnalNo($tglJurnal);

            // 1. Simpan Header Jurnal
            $hdr = DatJurnalHdr::create([
                'jurnal_no'      => $jurnalNo,
                'tgl_jurnal'     => $tglJurnal,
                'tipe_transaksi' => $tipeTransaksi,
                'ref_no'         => $refNo,
                'ref_id'         => $refId,
                'keterangan'     => $keterangan,
                'total_debet'    => $totalDebet,
                'total_kredit'   => $totalKredit,
                'is_balanced'    => true,
                'created_by'     => $userId,
                'updated_by'     => $userId,
                'active_st'      => true,
                'deleted_st'     => false,
            ]);

            // 2. Simpan Detail & Mutasi Saldo Berjalan COA
            foreach ($parsedLines as $pl) {
                DatJurnalDtl::create([
                    'jurnal_id'  => $hdr->jurnal_id,
                    'coa_id'     => $pl['coa']->coa_id,
                    'debet'      => $pl['debet'],
                    'kredit'     => $pl['kredit'],
                    'keterangan' => $pl['keterangan'],
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'active_st'  => true,
                    'deleted_st' => false,
                ]);

                // Update saldo berjalan pada tabel mst_coa
                $coa = $pl['coa'];
                if ($coa->saldo_normal === 'DEBET') {
                    $coa->saldo_berjalan += ($pl['debet'] - $pl['kredit']);
                } else {
                    $coa->saldo_berjalan += ($pl['kredit'] - $pl['debet']);
                }
                $coa->save();
            }

            return $hdr;
        });
    }

    /**
     * Batalkan Jurnal dan Balikkan Saldo Berjalan COA
     */
    public function batalkanJurnal(
        string $refNo,
        ?User $user = null,
        ?string $tipeTransaksi = null,
        ?int $jurnalId = null
    ): void {
        $jurnals = collect();

        if (!empty($jurnalId)) {
            $jurnals = DatJurnalHdr::with('details.coa')
                ->where('jurnal_id', $jurnalId)
                ->where('deleted_st', false)
                ->get();
        }

        if ($jurnals->isEmpty()) {
            $query = DatJurnalHdr::with('details.coa')
                ->where('ref_no', $refNo)
                ->where('deleted_st', false);

            if (!empty($tipeTransaksi)) {
                $query->where('tipe_transaksi', $tipeTransaksi);
            }

            $jurnals = $query->get();
        }

        $userName = $user?->name ?? 'SYSTEM';

        foreach ($jurnals as $jurnal) {
            if (!empty($jurnal->tgl_jurnal)) {
                $this->periodeService->assertPeriodOpen((string) $jurnal->tgl_jurnal, 'pembatalan jurnal');
            }
            foreach ($jurnal->details as $dtl) {
                $coa = $dtl->coa;
                if ($coa) {
                    if ($coa->saldo_normal === 'DEBET') {
                        $coa->saldo_berjalan -= ($dtl->debet - $dtl->kredit);
                    } else {
                        $coa->saldo_berjalan -= ($dtl->kredit - $dtl->debet);
                    }
                    $coa->save();
                }
                $dtl->update([
                    'deleted_st' => true,
                    'deleted_by' => $userName,
                    'updated_by' => $userName,
                ]);
            }

            $jurnal->update([
                'deleted_st' => true,
                'deleted_by' => $userName,
                'updated_by' => $userName,
            ]);
        }
    }

    /**
     * Generator Nomor Jurnal: JRN-YYYYMM-XXXX
     */
    public function generateJurnalNo(string $tgl): string
    {
        $prefix = 'JRN-' . date('Ym', strtotime($tgl)) . '-';
        $last = DatJurnalHdr::where('jurnal_no', 'LIKE', "{$prefix}%")
            ->orderBy('jurnal_no', 'desc')
            ->first();

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last->jurnal_no);
            $lastNum = (int) end($parts);
            $seq = $lastNum + 1;
        }

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Ambil daftar histori Jurnal Umum dengan Pagination & Filter
     */
    public function getAllPaginated(array $filters = [], int $perPage = 15)
    {
        $query = DatJurnalHdr::with(['details.coa'])
            ->where('deleted_st', false);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('jurnal_no', 'LIKE', "%{$search}%")
                  ->orWhere('ref_no', 'LIKE', "%{$search}%")
                  ->orWhere('keterangan', 'LIKE', "%{$search}%");
            });
        }

        if (!empty($filters['tipe_transaksi'])) {
            $query->where('tipe_transaksi', $filters['tipe_transaksi']);
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('tgl_jurnal', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('tgl_jurnal', '<=', $filters['end_date']);
        }

        if (!empty($filters['coa_id'])) {
            $coaId = (int) $filters['coa_id'];
            $query->whereHas('details', function ($dq) use ($coaId) {
                $dq->where('coa_id', $coaId);
            });
        }

        $paginator = $query->orderBy('tgl_jurnal', 'desc')
            ->orderBy('jurnal_id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $this->attachRevisionCounts($paginator->getCollection());

        return $paginator;
    }

    /**
     * Hitung total versi revisi per ref_no dalam 1 query batch agar bebas N+1.
     */
    protected function attachRevisionCounts(Collection $items): void
    {
        $refNos = $items
            ->pluck('ref_no')
            ->filter(fn ($ref) => $ref !== null && trim((string) $ref) !== '')
            ->unique()
            ->values()
            ->all();

        $countsByRef = [];
        if (!empty($refNos)) {
            $countsByRef = DatJurnalHdr::query()
                ->select('ref_no', DB::raw('COUNT(*) as total_versions'))
                ->whereIn('ref_no', $refNos)
                ->groupBy('ref_no')
                ->pluck('total_versions', 'ref_no')
                ->all();
        }

        foreach ($items as $item) {
            $ref = $item->ref_no;
            $count = ($ref !== null && trim((string) $ref) !== '')
                ? (int) ($countsByRef[$ref] ?? 1)
                : 1;
            $item->setAttribute('revision_count', $count);
        }
    }

    /**
     * Ambil seluruh versi riwayat revisi jurnal (aktif & diganti) berdasarkan ref_no secara kronologis.
     */
    public function getRevisionHistoryByRef(string $refNo): array
    {
        $cleanRef = trim($refNo);
        if ($cleanRef === '') {
            return [];
        }

        $versions = DatJurnalHdr::with(['details.coa'])
            ->where('ref_no', $cleanRef)
            ->orderBy('jurnal_id', 'asc')
            ->get();

        $history = [];
        $prevTotalDebet = null;
        $prevTotalKredit = null;

        foreach ($versions as $index => $version) {
            $revisiKe = $index + 1;
            $totalDebet = (float) $version->total_debet;
            $totalKredit = (float) $version->total_kredit;
            $selisihDebet = ($prevTotalDebet !== null) ? round($totalDebet - $prevTotalDebet, 4) : null;
            $selisihKredit = ($prevTotalKredit !== null) ? round($totalKredit - $prevTotalKredit, 4) : null;
            $isDeleted = (bool) $version->deleted_st;

            $tglCarbon = $this->parseDateSafely($version->tgl_jurnal);
            $createdCarbon = $this->parseDateSafely($version->created_at);
            // batalkanJurnal updates updated_at rather than deleted_at on soft-replaced headers.
            $replacedCarbon = $isDeleted
                ? $this->parseDateSafely($version->deleted_at ?? $version->updated_at)
                : null;

            $history[] = [
                'jurnal_id'       => (int) $version->jurnal_id,
                'jurnal_no'       => (string) $version->jurnal_no,
                'revisi_ke'       => $revisiKe,
                'tgl_jurnal'      => $tglCarbon ? $tglCarbon->format('Y-m-d') : null,
                'tgl_jurnal_fmt'  => $tglCarbon ? $tglCarbon->format('d/m/Y') : '-',
                'tipe_transaksi'  => (string) $version->tipe_transaksi,
                'ref_no'          => (string) $version->ref_no,
                'keterangan'      => (string) ($version->keterangan ?? ''),
                'total_debet'     => $totalDebet,
                'total_kredit'    => $totalKredit,
                'prev_debet'      => $prevTotalDebet,
                'selisih_debet'   => $selisihDebet,
                'selisih_kredit'  => $selisihKredit,
                'is_balanced'     => (bool) $version->is_balanced,
                'is_active'       => !$isDeleted,
                'deleted_st'      => $isDeleted,
                'status_label'    => $isDeleted ? 'Diganti' : 'Aktif',
                'created_by'      => $version->created_by ?: 'SYSTEM',
                'created_at'      => $createdCarbon ? $createdCarbon->toIso8601String() : null,
                'created_at_fmt'  => $createdCarbon ? $createdCarbon->format('d/m/Y H:i') : '-',
                'deleted_by'      => $isDeleted ? ($version->deleted_by ?: ($version->updated_by ?: 'SYSTEM')) : null,
                'replaced_at'     => $replacedCarbon ? $replacedCarbon->toIso8601String() : null,
                'replaced_at_fmt' => $replacedCarbon ? $replacedCarbon->format('d/m/Y H:i') : null,
                'details'         => $version->details->map(function ($dtl) {
                    return [
                        'jurnaldtl_id' => (int) $dtl->jurnaldtl_id,
                        'coa_id'       => (int) $dtl->coa_id,
                        'kode_akun'    => $dtl->coa?->kode_akun ?? '-',
                        'nama_akun'    => $dtl->coa?->nama_akun ?? ('Akun #' . $dtl->coa_id),
                        'debet'        => (float) $dtl->debet,
                        'kredit'       => (float) $dtl->kredit,
                        'keterangan'   => (string) ($dtl->keterangan ?? ''),
                    ];
                })->values()->all(),
            ];

            $prevTotalDebet = $totalDebet;
            $prevTotalKredit = $totalKredit;
        }

        return $history;
    }

    protected function parseDateSafely(mixed $value): ?Carbon
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        if (is_string($value) && trim($value) !== '') {
            return Carbon::parse($value);
        }

        return null;
    }

    /**
     * Ringkasan Metrik Jurnal Umum (Debet, Kredit, Entri)
     */
    public function getSummaryMetrics(array $filters = []): array
    {
        $base = DatJurnalHdr::where('deleted_st', false);

        if (!empty($filters['start_date'])) {
            $base->whereDate('tgl_jurnal', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $base->whereDate('tgl_jurnal', '<=', $filters['end_date']);
        }
        if (!empty($filters['tipe_transaksi'])) {
            $base->where('tipe_transaksi', $filters['tipe_transaksi']);
        }

        $totalEntries = (clone $base)->count();
        $totalDebet = (float) (clone $base)->sum('total_debet');
        $totalKredit = (float) (clone $base)->sum('total_kredit');
        $countUnbalanced = (clone $base)->where('is_balanced', false)->count();

        return [
            'total_entries'    => $totalEntries,
            'total_debet'      => $totalDebet,
            'total_kredit'     => $totalKredit,
            'count_unbalanced' => $countUnbalanced,
            'is_all_balanced'  => ($countUnbalanced === 0 && abs($totalDebet - $totalKredit) < 0.01),
        ];
    }

    /**
     * Ambil detail Jurnal berdasarkan ID
     */
    public function getById(int $id): DatJurnalHdr
    {
        $jurnal = DatJurnalHdr::with(['details.coa'])
            ->where('deleted_st', false)
            ->findOrFail($id);

        $refNo = trim((string) ($jurnal->ref_no ?? ''));
        if ($refNo !== '') {
            $history = $this->getRevisionHistoryByRef($refNo);
            $currentVersion = collect($history)->firstWhere('jurnal_id', (int) $jurnal->jurnal_id);

            $jurnal->setAttribute('revision_history', $history);
            $jurnal->setAttribute('revision_count', count($history));
            $jurnal->setAttribute('revisi_ke', (int) ($currentVersion['revisi_ke'] ?? count($history)));
        }

        return $jurnal;
    }
}

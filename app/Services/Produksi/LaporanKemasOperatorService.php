<?php

namespace App\Services\Produksi;

use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\Produksi\DatLaporanKemasOperator;
use App\Models\Produksi\DatProduksiDtl;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LaporanKemasOperatorService
{
    /**
     * Generate Nomor Dokumen Laporan Kemas Operator: LKO-YYYYMM-XXXX
     */
    public function generateLaporanNo(?string $date = null): string
    {
        $dt = $date ? Carbon::parse($date) : now();
        $prefix = 'LKO-' . $dt->format('Ym') . '-';

        $last = DatLaporanKemasOperator::where('laporan_no', 'LIKE', "{$prefix}%")
            ->orderBy('laporan_no', 'desc')
            ->value('laporan_no');

        if ($last) {
            $lastNumber = (int) substr($last, -4);
            $nextNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '0001';
        }

        return $prefix . $nextNumber;
    }

    /**
     * Mengambil daftar laporan pengemasan lapangan dengan filter & paginasi
     */
    public function getLaporanListPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = DatLaporanKemasOperator::with([
            'barangJadi.satuanDasar',
            'wipBarang.satuanDasar',
            'produksi.gudang',
            'karyawan',
            'bumbuBarang',
            'plastikBarang',
            'kartonBarang',
            'kartonPuteranBarang',
            'kartonBaruBarang',
            'kartonRejectBarang',
            'lakbanBarang',
            'kemasanLainBarang',
            'packagingHdr.gudang',
        ])->where('deleted_st', false);

        if (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            $pabrikCd = MstGudang::normalizeFilterCode((string) $filters['pabrik']);
            $query->where(function ($q) use ($pabrikCd) {
                $q->whereHas('packagingHdr', fn ($pq) => MstGudang::applyPackagingEntityScope($pq, $pabrikCd))
                  ->orWhereHas('produksi', fn ($prq) => MstGudang::applyProduksiEntityScope($prq, $pabrikCd));
                if ($pabrikCd === 'MFI') {
                    $q->orWhere(fn ($sq) => $sq->whereNull('pack_id')->whereNull('produksi_id'));
                }
            });
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('laporan_no', 'ILIKE', "%{$search}%")
                  ->orWhere('operator_nama', 'ILIKE', "%{$search}%")
                  ->orWhere('catatan', 'ILIKE', "%{$search}%")
                  ->orWhereHas('barangJadi', function ($bq) use ($search) {
                      $bq->where('barang_nm', 'ILIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'ILIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($filters['tgl_kemas'])) {
            $query->whereDate('tgl_kemas', $filters['tgl_kemas']);
        }

        if (!empty($filters['shift'])) {
            $query->where('shift', $filters['shift']);
        }

        if (!empty($filters['status_cd'])) {
            $query->where('status_cd', $filters['status_cd']);
        }

        if (!empty($filters['barang_jadi_id'])) {
            $query->where('barang_jadi_id', $filters['barang_jadi_id']);
        }

        return $query->orderByDesc('tgl_kemas')
                     ->orderByDesc('laporan_id')
                     ->paginate($perPage)
                     ->withQueryString();
    }

    /**
     * Hitung ringkasan metrik laporan operator lapangan
     */
    public function getMetrics(array $filters = []): array
    {
        $query = DatLaporanKemasOperator::where('deleted_st', false);

        if (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            $pabrikCd = MstGudang::normalizeFilterCode((string) $filters['pabrik']);
            $query->where(function ($q) use ($pabrikCd) {
                $q->whereHas('packagingHdr', fn ($pq) => MstGudang::applyPackagingEntityScope($pq, $pabrikCd))
                  ->orWhereHas('produksi', fn ($prq) => MstGudang::applyProduksiEntityScope($prq, $pabrikCd));
                if ($pabrikCd === 'MFI') {
                    $q->orWhere(fn ($sq) => $sq->whereNull('pack_id')->whereNull('produksi_id'));
                }
            });
        }

        if (!empty($filters['tgl_kemas'])) {
            $query->whereDate('tgl_kemas', $filters['tgl_kemas']);
        }
        if (!empty($filters['shift'])) {
            $query->where('shift', $filters['shift']);
        }
        if (!empty($filters['barang_jadi_id'])) {
            $query->where('barang_jadi_id', $filters['barang_jadi_id']);
        }

        $all = $query->get(['status_cd', 'hasil_karton_qty', 'wip_qty_kg']);

        return [
            'total_laporan'   => $all->count(),
            'menunggu_office' => $all->where('status_cd', 'SUBMITTED')->count(),
            'sudah_proses'    => $all->where('status_cd', 'PROCESSED')->count(),
            'total_karton'    => (float) $all->sum('hasil_karton_qty'),
            'total_curah_kg'  => (float) $all->sum('wip_qty_kg'),
        ];
    }

    /**
     * Mengambil daftar laporan yang BELUM ditarik oleh Admin Office (Status: SUBMITTED)
     * Digunakan oleh form HPP FG (Packaging Office) untuk 1-click import.
     */
    public function getUnprocessedLaporanList(): Collection
    {
        return DatLaporanKemasOperator::with([
            'barangJadi.satuanDasar',
            'wipBarang.satuanDasar',
            'produksi.gudang',
            'produksi.details.barang.satuanDasar',
            'karyawan',
            'bumbuBarang.satuanDasar',
            'plastikBarang.satuanDasar',
            'kartonBarang.satuanDasar',
            'kartonPuteranBarang.satuanDasar',
            'kartonBaruBarang.satuanDasar',
            'kartonRejectBarang.satuanDasar',
            'lakbanBarang.satuanDasar',
            'expiredBarang.satuanDasar',
            'kemasanLainBarang.satuanDasar',
        ])
        ->where('deleted_st', false)
        ->where('status_cd', 'SUBMITTED')
        ->orderByDesc('tgl_kemas')
        ->orderByDesc('laporan_id')
        ->get();
    }

    /**
     * Dapatkan detail laporan berdasarkan ID
     */
    public function getById(int $id): DatLaporanKemasOperator
    {
        return DatLaporanKemasOperator::with([
            'barangJadi.satuanDasar',
            'wipBarang.satuanDasar',
            'produksi.gudang',
            'produksi.details.barang.satuanDasar',
            'karyawan',
            'bumbuBarang.satuanDasar',
            'plastikBarang.satuanDasar',
            'kartonBarang.satuanDasar',
            'kartonPuteranBarang.satuanDasar',
            'kartonBaruBarang.satuanDasar',
            'kartonRejectBarang.satuanDasar',
            'lakbanBarang.satuanDasar',
            'expiredBarang.satuanDasar',
            'kemasanLainBarang.satuanDasar',
            'packagingHdr',
        ])
        ->where('deleted_st', false)
        ->findOrFail($id);
    }

    /**
     * Simpan Laporan Pengemasan Baru dari Operator Lapangan
     */
    public function storeLaporan(array $payload, User $user): DatLaporanKemasOperator
    {
        return DB::transaction(function () use ($payload, $user) {
            $tglKemas = $payload['tgl_kemas'] ?? now()->toDateString();
            $laporanNo = $this->generateLaporanNo($tglKemas);

            $lakbanAtasGr = (float) ($payload['lakban_atas_gr'] ?? 0);
            $lakbanBawahGr = (float) ($payload['lakban_bawah_gr'] ?? 0);
            $lakbanQty = (float) ($payload['lakban_qty'] ?? 0);
            $lakbanMode = strtoupper((string) ($payload['lakban_satuan_mode'] ?? ''));
            if ($lakbanQty <= 0 && ($lakbanAtasGr > 0 || $lakbanBawahGr > 0)) {
                $lakbanQty = $lakbanAtasGr + $lakbanBawahGr;
            } elseif ($lakbanMode === 'GRAM' && $lakbanQty >= 10 && $lakbanAtasGr <= 0 && $lakbanBawahGr <= 0) {
                $lakbanAtasGr = round($lakbanQty / 2, 1);
                $lakbanBawahGr = round($lakbanQty / 2, 1);
            }

            $outputId = !empty($payload['output_id']) ? (int) $payload['output_id'] : null;
            $produksiId = !empty($payload['produksi_id']) ? (int) $payload['produksi_id'] : null;
            $wipBarangId = !empty($payload['wip_barang_id']) ? (int) $payload['wip_barang_id'] : null;
            $wipBatchNo = !empty($payload['wip_batch_no']) ? trim($payload['wip_batch_no']) : null;

            if ($outputId) {
                $output = DatProduksiDtl::find($outputId);
                if ($output) {
                    $produksiId = $output->produksi_id;
                    $wipBarangId = $output->barang_id;
                    if (empty($wipBatchNo)) {
                        $wipBatchNo = $output->batch_no;
                    }
                }
            }

            // Parse multi-kemasan tambahan jika ada
            $kemasanTambahanList = [];
            $firstKemasanLainId = !empty($payload['kemasan_lain_barang_id']) ? (int) $payload['kemasan_lain_barang_id'] : null;
            $firstKemasanLainQty = (float) ($payload['kemasan_lain_qty'] ?? 0);

            if (!empty($payload['kemasan_tambahan']) && is_array($payload['kemasan_tambahan'])) {
                foreach ($payload['kemasan_tambahan'] as $item) {
                    $bId = !empty($item['barang_id']) ? (int) $item['barang_id'] : null;
                    $qty = (float) ($item['qty'] ?? 0);
                    if ($bId && $qty > 0) {
                        $barang = MstBarang::with('satuanDasar')->find($bId);
                        $kemasanTambahanList[] = [
                            'barang_id'     => $bId,
                            'barang_cd'     => $barang?->barang_cd ?? '',
                            'barang_nm'     => $barang?->barang_nm ?? '',
                            'satuan_nm'     => $barang?->satuanDasar?->satuan_nm ?? 'PCS',
                            'harga_standar' => (float) ($barang?->harga_beli_standar ?? 0),
                            'qty'           => $qty,
                            'catatan'       => !empty($item['catatan']) ? trim($item['catatan']) : '',
                        ];
                    }
                }
            }

            if (!empty($kemasanTambahanList)) {
                if (empty($firstKemasanLainId)) {
                    $firstKemasanLainId = $kemasanTambahanList[0]['barang_id'];
                    $firstKemasanLainQty = $kemasanTambahanList[0]['qty'];
                }
            } elseif ($firstKemasanLainId && $firstKemasanLainQty > 0) {
                $barang = MstBarang::with('satuanDasar')->find($firstKemasanLainId);
                $kemasanTambahanList[] = [
                    'barang_id'     => $firstKemasanLainId,
                    'barang_cd'     => $barang?->barang_cd ?? '',
                    'barang_nm'     => $barang?->barang_nm ?? '',
                    'satuan_nm'     => $barang?->satuanDasar?->satuan_nm ?? 'PCS',
                    'harga_standar' => (float) ($barang?->harga_beli_standar ?? 0),
                    'qty'           => $firstKemasanLainQty,
                    'catatan'       => '',
                ];
            }

            // Perhitungan Pemakaian Karton (Mendukung split Karton Puteran, Karton Baru & Karton Reject Manual)
            $kartonPuteranQty = (float) ($payload['karton_puteran_qty'] ?? 0);
            $kartonBaruQty = (float) ($payload['karton_baru_qty'] ?? 0);
            $kartonRejectQty = (float) ($payload['karton_reject_qty'] ?? 0);
            $kartonPuteranBarangId = !empty($payload['karton_puteran_barang_id']) ? (int) $payload['karton_puteran_barang_id'] : null;
            $kartonBaruBarangId = !empty($payload['karton_baru_barang_id']) ? (int) $payload['karton_baru_barang_id'] : null;
            $kartonRejectBarangId = !empty($payload['karton_reject_barang_id']) ? (int) $payload['karton_reject_barang_id'] : null;

            if ($kartonPuteranQty > 0 && empty($kartonPuteranBarangId)) {
                $kartonPuteranBarangId = MstBarang::findBySirkularRole('KARTON_BEKAS', 'KIF00G-PUT')?->barang_id;
            }
            if ($kartonBaruQty > 0 && empty($kartonBaruBarangId)) {
                $kartonBaruBarangId = MstBarang::findBySirkularRole('KARTON_BARU', 'KIF00G-BP1')?->barang_id;
            }
            if ($kartonRejectQty > 0 && empty($kartonRejectBarangId)) {
                $kartonRejectBarangId = MstBarang::findBySirkularRole('KARTON_RUSAK', 'KMS-KTN-REJ')?->barang_id;
            }

            $kartonTotalQty = (float) ($payload['karton_qty'] ?? 0);
            if (($kartonPuteranQty > 0 || $kartonBaruQty > 0 || $kartonRejectQty > 0) && ($kartonPuteranQty + $kartonBaruQty + $kartonRejectQty) > 0) {
                $kartonTotalQty = $kartonPuteranQty + $kartonBaruQty + $kartonRejectQty;
            }

            $primaryKartonId = !empty($payload['karton_barang_id']) 
                ? (int) $payload['karton_barang_id'] 
                : ($kartonPuteranBarangId ?: ($kartonBaruBarangId ?: ($kartonRejectBarangId ?: null)));

            $fgMaster = \App\Models\MasterData\MstBarang::with('satuanDasar')->find((int) $payload['barang_jadi_id']);
            $masterSatuan = strtoupper((string) ($fgMaster?->satuanDasar?->satuan_cd ?: ($fgMaster?->satuanDasar?->satuan_nm ?: ($payload['satuan_hasil'] ?? 'KARTON'))));

            $laporan = DatLaporanKemasOperator::create([
                'laporan_no'             => $laporanNo,
                'tgl_kemas'              => $tglKemas,
                'shift'                  => $payload['shift'] ?? '1',
                'karyawan_id'            => !empty($payload['karyawan_id']) ? $payload['karyawan_id'] : null,
                'operator_nama'          => trim($payload['operator_nama'] ?? $user->name ?? 'Operator Kemas'),
                'jumlah_personil'        => (int) ($payload['jumlah_personil'] ?? 1),
                'jumlah_mesin'           => (int) ($payload['jumlah_mesin'] ?? 1),
                'produksi_id'            => $produksiId,
                'wip_barang_id'          => $wipBarangId,
                'output_id'              => $outputId,
                'wip_batch_no'           => $wipBatchNo,
                'wip_qty_kg'             => (float) ($payload['wip_qty_kg'] ?? 0),
                'wip_satuan'             => strtoupper(trim($payload['wip_satuan'] ?? 'KG')),
                'barang_jadi_id'         => (int) $payload['barang_jadi_id'],
                'hasil_karton_qty'       => (float) ($payload['hasil_karton_qty'] ?? 0),
                'hasil_pack_qty'         => (float) ($payload['hasil_pack_qty'] ?? 0),
                'tarik_pack_lalu_qty'    => (float) ($payload['tarik_pack_lalu_qty'] ?? 0),
                'satuan_hasil'           => $masterSatuan,
                'bumbu_barang_id'        => !empty($payload['bumbu_barang_id']) ? $payload['bumbu_barang_id'] : null,
                'bumbu_qty_kg'           => (float) ($payload['bumbu_qty_kg'] ?? 0),
                'plastik_barang_id'      => !empty($payload['plastik_barang_id']) ? $payload['plastik_barang_id'] : null,
                'plastik_qty'            => (float) ($payload['plastik_qty'] ?? 0),
                'plastik_rusak_pcs'      => (float) ($payload['plastik_rusak_pcs'] ?? 0),
                'karton_barang_id'         => $primaryKartonId,
                'karton_puteran_barang_id' => $kartonPuteranBarangId,
                'karton_baru_barang_id'    => $kartonBaruBarangId,
                'karton_reject_barang_id'  => $kartonRejectBarangId,
                'karton_qty'               => $kartonTotalQty,
                'karton_puteran_qty'       => $kartonPuteranQty,
                'karton_baru_qty'          => $kartonBaruQty,
                'karton_reject_qty'        => $kartonRejectQty,
                'karton_rusak_lembar'      => (float) ($payload['karton_rusak_lembar'] ?? 0),
                'lakban_atas_gr'         => $lakbanAtasGr,
                'lakban_bawah_gr'        => $lakbanBawahGr,
                'lakban_barang_id'       => !empty($payload['lakban_barang_id']) ? $payload['lakban_barang_id'] : null,
                'lakban_qty'             => $lakbanQty,
                'expired_barang_id'      => !empty($payload['expired_barang_id']) ? $payload['expired_barang_id'] : null,
                'expired_qty'            => (float) ($payload['expired_qty'] ?? 0),
                'kemasan_lain_barang_id' => $firstKemasanLainId,
                'kemasan_lain_qty'       => $firstKemasanLainQty,
                'kemasan_tambahan_items' => !empty($kemasanTambahanList) ? $kemasanTambahanList : null,
                'catatan'                => !empty($payload['catatan']) ? trim($payload['catatan']) : null,
                'status_cd'              => 'SUBMITTED',
                'created_by'             => $user->name ?? 'OPERATOR',
                'updated_by'             => $user->name ?? 'OPERATOR',
            ]);

            return $laporan;
        });
    }

    /**
     * Tautkan Laporan Operator dengan Dokumen HPP FG yang telah dibuat Admin Office
     */
    public function markAsProcessed(int $laporanId, ?int $packId = null, ?User $user = null): DatLaporanKemasOperator
    {
        $laporan = DatLaporanKemasOperator::findOrFail($laporanId);
        $laporan->update([
            'status_cd'  => 'PROCESSED',
            'pack_id'    => $packId,
            'updated_by' => $user->name ?? 'OFFICE',
        ]);

        return $laporan;
    }
}

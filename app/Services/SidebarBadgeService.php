<?php

namespace App\Services;

use App\Models\Gudang\DatPakaiHdr;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatQcInboundHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\Gudang\DatTerimaHdr;
use App\Models\Keuangan\DatHutangDtl;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\MasterData\MstGudang;
use App\Models\Penjualan\DatFakturHdr;
use App\Models\Penjualan\DatSoHdr;
use App\Models\Penjualan\DatSoReturDtl;
use App\Models\Produksi\DatPackagingHdr;
use App\Models\Produksi\DatProduksiHdr;
use App\Models\User;
use App\Services\Gudang\QcInboundService;
use App\Services\Keuangan\HutangService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SidebarBadgeService
{
    /**
     * Ambil daftar antrean dokumen yang siap diterima oleh Gudang (Tab "Perlu Diterima").
     * Terdiri dari:
     * 1. Tiket QC siap gudang (status SIAP_GUDANG / PASSED / DITERIMA_PARSIAL dengan sisa > 0).
     * 2. PO aktif (APPROVED / OPEN / ORDERED / PARTIAL) yang tidak sedang memiliki tiket QC siap gudang
     *    dan masih memiliki sisa kuantitas pesan_qty - terima_qty > 0.0001.
     */
    public static function getPendingReceiveQueue(?array $allowedGudangIds = null): Collection
    {
        if (is_array($allowedGudangIds) && empty($allowedGudangIds)) {
            return collect();
        }

        $allowedSet = $allowedGudangIds !== null
            ? array_map('intval', $allowedGudangIds)
            : null;

        $qcTickets = collect(app(QcInboundService::class)->getSiapGudangTickets())
            ->filter(function (array $ticket) use ($allowedSet) {
                if ($allowedSet === null) {
                    return true;
                }
                return in_array((int) ($ticket['gudang_id'] ?? 0), $allowedSet, true);
            })
            ->map(function (array $ticket) {
                return [
                    'type'         => 'QC',
                    'qc_id'        => (int) $ticket['qc_id'],
                    'po_id'        => !empty($ticket['po_id']) ? (int) $ticket['po_id'] : null,
                    'qc_no'        => $ticket['qc_no'] ?? '-',
                    'po_no'        => $ticket['po_no'] ?? 'Non-PO',
                    'retur_id'     => !empty($ticket['retur_id']) ? (int) $ticket['retur_id'] : null,
                    'retur_no'     => $ticket['retur_no'] ?? null,
                    'sj_no'        => $ticket['surat_jalan_supplier'] ?? null,
                    'tgl'          => $ticket['tgl_periksa'] ?? '-',
                    'tgl_raw'      => $ticket['tgl_periksa_raw'] ?? '',
                    'supplier_nm'  => $ticket['supplier_nm'] ?? '-',
                    'gudang_id'    => !empty($ticket['gudang_id']) ? (int) $ticket['gudang_id'] : null,
                    'gudang_nm'    => $ticket['gudang_nm'] ?? '-',
                    'item_summary' => !empty($ticket['item_summary']) ? $ticket['item_summary'] : '-',
                    'sisa_qty'     => (float) ($ticket['sisa_belum_grn'] ?? 0),
                    'satuan'       => $ticket['satuan'] ?? 'Kg',
                    'is_parsial'   => (bool) ($ticket['is_parsial'] ?? false),
                ];
            })
            ->values();

        $qcPoIds = $qcTickets->pluck('po_id')->filter()->unique()->values()->all();

        $poQuery = DatPoHdr::with(['supplier', 'gudang', 'details.barang.satuanDasar', 'returs.details'])
            ->where('deleted_st', false)
            ->whereIn('status_cd', ['APPROVED', 'OPEN', 'ORDERED', 'PARTIAL']);

        if (!empty($qcPoIds)) {
            $poQuery->whereNotIn('po_id', $qcPoIds);
        }

        if ($allowedSet !== null) {
            $poQuery->whereIn('gudang_id', $allowedSet);
        }

        $poItems = $poQuery->orderBy('po_tgl', 'desc')
            ->orderBy('po_id', 'desc')
            ->get()
            ->map(function (DatPoHdr $po) {
                $remainingDetails = $po->details->filter(function ($d) {
                    if ($d->deleted_st) {
                        return false;
                    }
                    return ((float) $d->pesan_qty - (float) $d->terima_qty) > 0.0001;
                });

                if ($remainingDetails->isEmpty()) {
                    return null;
                }

                $sisaQty = (float) $remainingDetails->sum(
                    fn ($d) => max(0.0, (float) $d->pesan_qty - (float) $d->terima_qty)
                );

                if ($sisaQty <= 0.0001) {
                    return null;
                }

                $itemSummary = $remainingDetails
                    ->map(fn ($d) => $d->barang?->barang_nm)
                    ->filter()
                    ->unique()
                    ->implode(', ');

                $satuans = $remainingDetails
                    ->map(fn ($d) => $d->barang?->satuanDasar?->satuan_nm)
                    ->filter()
                    ->unique();

                $satuan = $satuans->count() === 1
                    ? (string) $satuans->first()
                    : ($satuans->isNotEmpty() ? 'Unit' : '-');

                $hasReceivedAny = $po->details->contains(
                    fn ($d) => !$d->deleted_st && (float) $d->terima_qty > 0.0001
                );

                $activeReturs = $po->returs
                    ->filter(fn ($r) => !$r->deleted_st && strtoupper((string) $r->status_cd) !== 'CANCELLED')
                    ->values();

                $returCount = $activeReturs->count();
                $hasRetur = $returCount > 0;
                $returNos = $activeReturs->pluck('retur_no')->filter()->implode(', ');

                $openReplaceReturs = $activeReturs->filter(function ($r) {
                    return strtoupper((string) $r->tindakan_cd) === 'REPLACE'
                        && in_array(strtoupper((string) ($r->replace_status ?? '')), ['OPEN', 'PARTIAL'], true);
                })->values();

                $openReplaceQty = 0.0;
                foreach ($openReplaceReturs as $ret) {
                    foreach ($ret->details as $rd) {
                        if ($rd->deleted_st) {
                            continue;
                        }
                        $openReplaceQty += max(0.0, (float) $rd->retur_qty - (float) ($rd->replace_qty_received ?? 0));
                    }
                }
                $openReplaceQty = round($openReplaceQty, 4);

                $openReplaceReturId = $openReplaceReturs->isNotEmpty()
                    ? (int) $openReplaceReturs->first()->retur_id
                    : null;
                $openReplaceReturNos = $openReplaceReturs->pluck('retur_no')->filter()->implode(', ');

                return [
                    'type'                   => 'PO',
                    'qc_id'                  => null,
                    'po_id'                  => (int) $po->po_id,
                    'qc_no'                  => null,
                    'po_no'                  => $po->po_no ?? '-',
                    'sj_no'                  => null,
                    'tgl'                    => $po->po_tgl ? Carbon::parse($po->po_tgl)->format('d/m/Y') : '-',
                    'tgl_raw'                => $po->po_tgl ? Carbon::parse($po->po_tgl)->format('Y-m-d') : '',
                    'supplier_nm'            => $po->supplier?->supplier_nm ?? '-',
                    'gudang_id'              => !empty($po->gudang_id) ? (int) $po->gudang_id : null,
                    'gudang_nm'              => $po->gudang?->gudang_nm ?? '-',
                    'item_summary'           => $itemSummary !== '' ? $itemSummary : '-',
                    'sisa_qty'               => $sisaQty,
                    'satuan'                 => $satuan,
                    'is_parsial'             => $po->status_cd === 'PARTIAL' || $hasReceivedAny,
                    'has_retur'              => $hasRetur,
                    'retur_count'            => $returCount,
                    'open_replace_qty'       => $openReplaceQty,
                    'open_replace_retur_id'  => $openReplaceReturId,
                    'open_replace_retur_nos' => $openReplaceReturNos,
                    'retur_nos'              => $returNos,
                ];
            })
            ->filter()
            ->values();

        return $qcTickets->merge($poItems)->values();
    }

    /**
     * Peta referensi dokumen retur penjualan aktif per (barang_id|batch_no)
     * untuk mendeteksi antrean stok siap sortir ulang / rework.
     */
    public static function getReturBatchReferenceMap(): array
    {
        $returDtls = DatSoReturDtl::with(['header.customer'])
            ->whereHas('header', function ($q) {
                $q->where('deleted_st', false)
                  ->where('status_cd', 'CONFIRMED');
            })
            ->where(function ($q) {
                $q->where('perlakuan_cd', '!=', 'DIMUSNAHKAN')
                  ->orWhereNull('perlakuan_cd');
            })
            ->where(function ($q) {
                $q->where('qty_masuk_persediaan', '>', 0)
                  ->orWhere('qty_dimusnahkan', '<=', 0)
                  ->orWhereNull('qty_masuk_persediaan');
            })
            ->orderByDesc('retur_dtl_id')
            ->get();

        $map = [];
        foreach ($returDtls as $d) {
            $batchKey = trim((string) ($d->batch_no ?? ''));
            if ($batchKey === '') {
                continue;
            }
            $key = (int) $d->barang_id . '|' . $batchKey;
            if (!isset($map[$key])) {
                $hdr = $d->header;
                $map[$key] = [
                    'retur_id'    => (int) ($hdr?->retur_id ?? 0),
                    'retur_no'    => $hdr?->retur_no ?? '-',
                    'customer_nm' => $hdr?->customer?->customer_nm ?? 'Pelanggan Umum',
                    'alasan_txt'  => $hdr?->alasan_txt,
                    'kondisi_cd'  => $d->kondisi_cd,
                    'retur_tgl'   => $hdr?->retur_tgl ? Carbon::parse($hdr->retur_tgl)->format('d/m/Y') : '-',
                    'sort_date'   => $hdr?->retur_tgl ? Carbon::parse($hdr->retur_tgl)->format('Y-m-d') : '0000-00-00',
                ];
            }
        }

        return $map;
    }

    /**
     * Hitung jumlah batch antrean siap sortir ulang / rework (Retur / Hold / Retur Customer).
     */
    public static function getReworkPendingCount(?array $allowedGudangIds = null): int
    {
        if (is_array($allowedGudangIds) && empty($allowedGudangIds)) {
            return 0;
        }

        $returRefMap = self::getReturBatchReferenceMap();

        return DatStokBatch::where('deleted_st', false)
            ->where('sisa_qty', '>', 0)
            ->when($allowedGudangIds !== null, fn ($q) => $q->whereIn('gudang_id', array_map('intval', $allowedGudangIds)))
            ->get(['stok_id', 'barang_id', 'batch_no', 'grade_cd', 'status_batch'])
            ->filter(function ($batch) use ($returRefMap) {
                $gradeCd = strtoupper(trim((string) ($batch->grade_cd ?? '')));
                $statusBatch = strtoupper(trim((string) ($batch->status_batch ?: 'RELEASED')));
                $refKey = (int) $batch->barang_id . '|' . trim((string) $batch->batch_no);

                return $gradeCd === 'RETUR'
                    || $statusBatch !== 'RELEASED'
                    || isset($returRefMap[$refKey]);
            })
            ->count();
    }

    /**
     * Hitung seluruh antrean dokumen yang belum selesai untuk badge sidebar.
     */
    public static function getCounts(?User $user = null): array
    {
        $user = $user ?? auth()->user();
        $isRestricted = $user && !$user->isSuperAdmin();
        $allowedGudangIds = $isRestricted ? $user->getAllowedGudangIds() : null;

        $hutangService = app(HutangService::class);
        $allowedEntityCodes = $isRestricted ? ($hutangService->getAllowedEntityCodesForUser($user) ?? []) : null;

        $applyDirectGudang = function ($query, string $column = 'gudang_id') use ($isRestricted, $allowedGudangIds) {
            if (!$isRestricted) {
                return $query;
            }
            if (empty($allowedGudangIds)) {
                return $query->whereRaw('1 = 0');
            }
            return $query->whereIn($column, $allowedGudangIds);
        };

        $applyProduksiScope = function ($query) use ($isRestricted, $allowedGudangIds, $allowedEntityCodes) {
            if (!$isRestricted) {
                return $query;
            }
            if (empty($allowedGudangIds)) {
                return $query->whereRaw('1 = 0');
            }
            $hasMfi = in_array('MFI', $allowedEntityCodes ?? [], true);
            return $query->where(function ($q) use ($allowedGudangIds, $allowedEntityCodes, $hasMfi) {
                $q->whereIn('gudang_id', $allowedGudangIds)
                  ->orWhere(function ($sub) use ($allowedEntityCodes, $hasMfi) {
                      $sub->whereNull('gudang_id');
                      if (!empty($allowedEntityCodes)) {
                          $sub->where(function ($lq) use ($allowedEntityCodes, $hasMfi) {
                              $lq->whereIn(DB::raw("UPPER(TRIM(COALESCE(lokasi_pabrik, '')))"), $allowedEntityCodes);
                              if ($hasMfi) {
                                  $lq->orWhereNull('lokasi_pabrik')
                                     ->orWhereRaw("TRIM(COALESCE(lokasi_pabrik, '')) = ''");
                              }
                          });
                      } else {
                          $sub->whereRaw('1 = 0');
                      }
                  });
            });
        };

        $applyFakturPenjualanScope = function ($query) use ($isRestricted, $allowedGudangIds) {
            if (!$isRestricted) {
                return $query;
            }
            if (empty($allowedGudangIds)) {
                return $query->whereRaw('1 = 0');
            }
            return $query->whereHas('pengeluaran', fn ($pq) => $pq->whereIn('gudang_id', $allowedGudangIds));
        };

        $billedTerimaIds = DatHutangDtl::where('deleted_st', false)
            ->whereNotNull('terima_id')
            ->pluck('terima_id');

        $fakturDraftJurnalQuery = DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'DRAFT')
            ->whereNull('jurnal_id');
        $hutangService->applyGudangScope($fakturDraftJurnalQuery, $user);
        $fakturDraftJurnal = $fakturDraftJurnalQuery->count();

        $penjualanDraftJurnalQuery = DatFakturHdr::where('deleted_st', false)
            ->where('status_pembayaran', '!=', 'BATAL')
            ->whereNull('jurnal_id');
        $applyFakturPenjualanScope($penjualanDraftJurnalQuery);
        $penjualanDraftJurnal = $penjualanDraftJurnalQuery->count();

        $grnPendingQueue = self::getPendingReceiveQueue($allowedGudangIds)->count();

        $hppProduksiPendingQuery = DatProduksiHdr::where('deleted_st', false)
            ->whereRaw('COALESCE(cng_nilai, 0) <= 0')
            ->whereRaw('COALESCE(tk_total_nilai, 0) <= 0')
            ->whereRaw("COALESCE(catatan_txt, '') NOT LIKE '%[HPP FINAL%'")
            ->whereRaw("COALESCE(catatan_txt, '') NOT LIKE '%HPP Finance%'");
        $applyProduksiScope($hppProduksiPendingQuery);
        $hppProduksiPending = $hppProduksiPendingQuery->count();

        $hppPackagingPendingQuery = DatPackagingHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->where('is_hpp_final', false);
        $applyDirectGudang($hppPackagingPendingQuery);
        $hppPackagingPending = $hppPackagingPendingQuery->count();

        $unbilledGrnQuery = DatTerimaHdr::where('deleted_st', false)
            ->where('status_cd', 'COMPLETED')
            ->whereNotIn('terima_id', $billedTerimaIds);
        $applyDirectGudang($unbilledGrnQuery);
        $unbilledGrn = $unbilledGrnQuery->count();

        $unbilledGas = $hutangService
            ->getUnbilledGasPeriods($user)
            ->count();

        $unbilledTotal = $unbilledGrn + $unbilledGas;

        $poPendingQuery = DatPoHdr::where('deleted_st', false)
            ->where('status_cd', 'PENDING_APPROVAL');
        $applyDirectGudang($poPendingQuery);

        $poRevisionQuery = DatPoHdr::where('deleted_st', false)
            ->where('status_cd', 'REVISION');
        $applyDirectGudang($poRevisionQuery);

        $qcPendingQuery = DatQcInboundHdr::where('deleted_st', false)
            ->where('status_uji_goreng', 'MENUNGGU_LAB');
        $applyDirectGudang($qcPendingQuery);

        $spkDraftQuery = DatPakaiHdr::where('deleted_st', false)
            ->where('status_st', 'DRAFT');
        $applyDirectGudang($spkDraftQuery);

        $wipPendingQuery = DatProduksiHdr::where('deleted_st', false)
            ->whereIn('status_cd', ['DRAFT', 'PENDING_VERIF', 'PARTIAL_VERIF']);
        $applyProduksiScope($wipPendingQuery);

        $kemasSubmittedQuery = DatPackagingHdr::where('deleted_st', false)
            ->where('status_cd', 'PENDING_VERIF');
        $applyDirectGudang($kemasSubmittedQuery);

        $soPendingShipQuery = DatSoHdr::where('deleted_st', false)
            ->regularSoOnly()
            ->whereIn('status_cd', ['APPROVED', 'PROCESSING', 'PARTIAL']);
        if ($isRestricted && empty($allowedGudangIds)) {
            $soPendingShipQuery->whereRaw('1 = 0');
        }

        $fakturUnpaidQuery = DatFakturHdr::where('deleted_st', false)
            ->where(function ($q) {
                $q->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
                  ->orWhereNull('status_pembayaran');
            })
            ->where(function ($q) {
                $q->whereNull('customer_po_no')
                  ->orWhere(function ($sub) {
                      $sub->where('customer_po_no', 'not ilike', 'PENJUALAN LANGSUNG%')
                          ->where('customer_po_no', 'not ilike', 'PENJUALAN BAHAN%');
                  });
            })
            ->where(function ($q) {
                $q->whereNull('so_id')
                  ->orWhereHas('order', fn ($soQ) => $soQ->regularSoOnly());
            });
        $applyFakturPenjualanScope($fakturUnpaidQuery);

        $hutangTerbukaQuery = DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->where('sisa_hutang', '>', 0)
            ->whereNotIn('status_pembayaran', ['LUNAS', 'DIBATALKAN']);
        $hutangService->applyGudangScope($hutangTerbukaQuery, $user);

        $piutangTerbukaQuery = DatFakturHdr::where('deleted_st', false)
            ->where('jurnal_status', 'POSTED')
            ->where('sisa_piutang', '>', 0)
            ->whereNotIn('status_pembayaran', ['LUNAS', 'BATAL', 'TAK_TERTAGIH']);
        $applyFakturPenjualanScope($piutangTerbukaQuery);

        return [
            'po_pending_approval' => $poPendingQuery->count(),
            'po_revision' => $poRevisionQuery->count(),
            'unbilled_grn' => $unbilledGrn,
            'unbilled_gas' => $unbilledGas,
            'unbilled_faktur' => $unbilledTotal,
            'unbilled_total' => $unbilledTotal,
            'qc_pending' => $qcPendingQuery->count(),
            'grn_pending_queue' => $grnPendingQueue,
            'spk_draft' => $spkDraftQuery->count(),
            'wip_pending' => $wipPendingQuery->count(),
            'rework_pending' => self::getReworkPendingCount($allowedGudangIds),
            'kemas_operator_submitted' => $kemasSubmittedQuery->count(),
            'hpp_pending' => $hppProduksiPending + $hppPackagingPending,
            'so_pending_ship' => $soPendingShipQuery->count(),
            'faktur_unpaid' => $fakturUnpaidQuery->count(),
            'hutang_terbuka' => $hutangTerbukaQuery->count(),
            'piutang_terbuka' => $piutangTerbukaQuery->count(),
            'total_pending_jurnal' => $fakturDraftJurnal + $penjualanDraftJurnal,
        ];
    }
}

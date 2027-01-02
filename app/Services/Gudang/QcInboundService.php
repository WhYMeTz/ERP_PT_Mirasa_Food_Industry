<?php

namespace App\Services\Gudang;

use App\Models\Gudang\DatPoDtl;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatQcInboundDtl;
use App\Models\Gudang\DatQcInboundHdr;
use App\Models\Gudang\DatTerimaHdr;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class QcInboundService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Mengambil daftar tiket inspeksi QC dengan paginasi dan filter
     */
    public function getAllPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = DatQcInboundHdr::with([
            'supplier', 
            'gudang', 
            'po.details', 
            'retur',
            'parentQc.retur',
            'details.barang.satuanDasar', 
            'terima', 
            'pengujian2List.details.barang.satuanDasar',
            'pengujian2List.terima',
            'pengujian2List.retur',
        ])
            ->where('deleted_st', false)
            ->orderBy('tgl_periksa', 'desc')
            ->orderBy('qc_id', 'desc');

        // Untuk tampilan 1 baris per truk, ambil kedatangan induk (Pengujian 1 atau tiket tunggal)
        if (empty($filters['tahap_uji'])) {
            $query->where(function ($q) {
                $q->whereNull('parent_qc_id')
                  ->orWhereDoesntHave('parentQc');
            });
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('qc_no', 'ilike', "%{$search}%")
                  ->orWhere('surat_jalan_supplier', 'ilike', "%{$search}%")
                  ->orWhere('plat_nomor_truk', 'ilike', "%{$search}%")
                  ->orWhere('sopir_nama', 'ilike', "%{$search}%")
                  ->orWhereHas('supplier', fn($sq) => $sq->where('supplier_nm', 'ilike', "%{$search}%"))
                  ->orWhereHas('retur', fn($rq) => $rq->where('retur_no', 'ilike', "%{$search}%"))
                  ->orWhereHas('pengujian2List', fn($pq) => $pq->where('qc_no', 'ilike', "%{$search}%"));
            });
        }

        if (!empty($filters['kategori_barang'])) {
            $query->where('kategori_barang', $filters['kategori_barang']);
        }

        if (!empty($filters['status_qc'])) {
            $statusVal = strtoupper((string) $filters['status_qc']);
            if ($statusVal === 'MENUNGGU_UJI_2') {
                $query->where('kategori_barang', 'SINGKONG')
                      ->where('tahap_uji', 'PENGUJIAN_1')
                      ->where('status_qc', 'SIAP_GUDANG')
                      ->doesntHave('pengujian2List');
            } elseif (in_array($statusVal, ['DITERIMA_PARSIAL', 'DITOLAK_PARSIAL', 'PARSIAL'])) {
                $query->where(function ($q) {
                    $q->whereIn('status_qc', ['DITERIMA_PARSIAL', 'DITOLAK_PARSIAL'])
                      ->orWhere(function ($sq) {
                          $sq->where('status_qc', '!=', 'DITOLAK_TOTAL')
                             ->whereHas('details', fn($dq) => $dq->where('qty_reject', '>', 0));
                      })
                      ->orWhereHas('pengujian2List', function ($pq) {
                          $pq->whereIn('status_qc', ['DITOLAK_TOTAL', 'DITERIMA_PARSIAL', 'DITOLAK_PARSIAL'])
                             ->orWhereHas('details', fn($dq) => $dq->where('qty_reject', '>', 0));
                      })
                      ->orWhere(function ($sq) {
                          $sq->where('status_qc', 'DITOLAK_TOTAL')
                             ->whereHas('pengujian2List', fn($pq) => $pq->whereIn('status_qc', ['DITERIMA_GUDANG', 'SIAP_GUDANG']));
                      });
                });
            } elseif ($statusVal === 'DITERIMA_GUDANG') {
                $query->where(function ($q) {
                    $q->whereIn('status_qc', ['DITERIMA_GUDANG', 'DITERIMA_PARSIAL'])
                      ->orWhereHas('pengujian2List', fn($pq) => $pq->whereIn('status_qc', ['DITERIMA_GUDANG', 'DITERIMA_PARSIAL']))
                      ->orWhereHas('terima', fn($tq) => $tq->where('deleted_st', false));
                });
            } elseif ($statusVal === 'DITOLAK_TOTAL') {
                $query->where(function ($q) {
                    $q->where('status_qc', 'DITOLAK_TOTAL')
                      ->where(function ($sq) {
                          $sq->doesntHave('pengujian2List')
                             ->orWhereDoesntHave('pengujian2List', fn($pq) => $pq->whereIn('status_qc', ['DITERIMA_GUDANG', 'SIAP_GUDANG']));
                      });
                });
            } else {
                $query->where(function ($q) use ($statusVal) {
                    $q->where('status_qc', $statusVal)
                      ->orWhereHas('pengujian2List', fn($pq) => $pq->where('status_qc', $statusVal));
                });
            }
        }

        if (!empty($filters['status_uji_goreng'])) {
            $query->where('status_uji_goreng', $filters['status_uji_goreng']);
        }

        if (!empty($filters['tahap_uji'])) {
            $query->where('tahap_uji', $filters['tahap_uji']);
        }

        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (!empty($filters['tgl_mulai']) && !empty($filters['tgl_selesai'])) {
            $query->whereBetween('tgl_periksa', [
                $filters['tgl_mulai'] . ' 00:00:00',
                $filters['tgl_selesai'] . ' 23:59:59'
            ]);
        }

        if (array_key_exists('allowed_gudang_ids', $filters) && $filters['allowed_gudang_ids'] !== null) {
            if (empty($filters['allowed_gudang_ids'])) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('gudang_id', $filters['allowed_gudang_ids']);
            }
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Mengambil seluruh tiket QC yang sudah selesai dan siap ditarik oleh Admin Gudang
     */
    public function getSiapGudangTickets(?array $allowedGudangIds = null): array
    {
        if ($allowedGudangIds !== null && empty($allowedGudangIds)) {
            return [];
        }

        $ticketsQuery = DatQcInboundHdr::with([
            'supplier',
            'gudang',
            'po.details',
            'retur',
            'details.barang.satuanDasar',
            'pengujian2List.details.barang.satuanDasar',
        ])
            ->where('deleted_st', false)
            ->whereNull('parent_qc_id')
            ->where(function ($q) {
                $q->whereIn('status_qc', ['SIAP_GUDANG', 'PASSED', 'DITERIMA_PARSIAL'])
                  ->orWhereHas('pengujian2List', function ($pq) {
                      $pq->where('deleted_st', false)
                         ->whereIn('status_qc', ['SIAP_GUDANG', 'PASSED', 'DITERIMA_PARSIAL']);
                  });
            });

        if ($allowedGudangIds !== null) {
            $ticketsQuery->whereIn('gudang_id', $allowedGudangIds);
        }

        $tickets = $ticketsQuery->orderBy('tgl_periksa', 'desc')->get();

        if ($tickets->isEmpty()) {
            return [];
        }

        // Batch-query semua detail GRN aktif yang terhubung ke tiket-tiket ini (via qc_id atau qcdtl_id)
        $allTicketIds = $tickets->pluck('qc_id')
            ->merge($tickets->flatMap(fn($h) => $h->pengujian2List->pluck('qc_id')))
            ->unique()->values()->all();

        $allQcDtlIds = $tickets->flatMap(fn($h) => $h->details->pluck('qcdtl_id'))
            ->merge($tickets->flatMap(fn($h) => $h->pengujian2List->flatMap(fn($p) => $p->details->pluck('qcdtl_id'))))
            ->filter()->unique()->values()->all();

        $activeTerimaDtls = \App\Models\Gudang\DatTerimaDtl::with('header:terima_id,qc_id,deleted_st')
            ->where('deleted_st', false)
            ->whereHas('header', function ($hq) use ($allTicketIds, $allQcDtlIds) {
                $hq->where('deleted_st', false);
            })
            ->where(function ($q) use ($allTicketIds, $allQcDtlIds) {
                $q->whereHas('header', fn($hq) => $hq->whereIn('qc_id', $allTicketIds));
                if (!empty($allQcDtlIds)) {
                    $q->orWhereIn('qcdtl_id', $allQcDtlIds);
                }
            })
            ->get();

        return $tickets->map(function ($h) use ($activeTerimaDtls) {
            $totalGross = (float) $h->details->sum('qty_timbang_gross');
            $totalNetto = (float) $h->details->sum('qty_netto_lolos');
            $totalReject = (float) $h->details->sum('qty_reject');
            $totalRefraksi = (float) $h->details->sum('qty_refraksi');
            $itemNames = $h->details->map(fn($d) => $d->barang?->barang_nm)->filter();
            $hasP2 = $h->pengujian2List && $h->pengujian2List->isNotEmpty();
            $p2Count = $h->pengujian2List ? $h->pengujian2List->count() : 0;

            $ticketIds = [$h->qc_id];
            $qcDtlIds = $h->details->pluck('qcdtl_id')->filter()->all();

            if ($hasP2) {
                foreach ($h->pengujian2List as $p2) {
                    $ticketIds[] = $p2->qc_id;
                    $qcDtlIds = array_merge($qcDtlIds, $p2->details->pluck('qcdtl_id')->filter()->all());
                    $totalGross += (float) $p2->details->sum('qty_timbang_gross');
                    $totalNetto += (float) $p2->details->sum('qty_netto_lolos');
                    $totalReject += (float) $p2->details->sum('qty_reject');
                    $totalRefraksi += (float) $p2->details->sum('qty_refraksi');
                    $itemNames = $itemNames->merge($p2->details->map(fn($d) => $d->barang?->barang_nm)->filter());
                }
            }

            $matchedDtls = $activeTerimaDtls->filter(function ($d) use ($ticketIds, $qcDtlIds) {
                $headerQcId = $d->header?->qc_id;
                return ($headerQcId && in_array((int) $headerQcId, $ticketIds, true))
                    || ($d->qcdtl_id && in_array((int) $d->qcdtl_id, $qcDtlIds, true));
            });

            $sudahTerimaNetto = (float) $matchedDtls->sum(fn($d) => max(0, (float) $d->terima_qty - (float) ($d->reject_qty ?? 0)));
            $sudahRejectGrn = (float) $matchedDtls->sum(fn($d) => (float) ($d->reject_qty ?? 0));
            $sudahGrnQty = $sudahTerimaNetto + $sudahRejectGrn;

            $allDetails = collect($h->details);
            if ($hasP2) {
                foreach ($h->pengujian2List as $p2) {
                    $allDetails = $allDetails->merge($p2->details);
                }
            }

            $consumedByQcDtl = [];
            $unlinkedConsumedByBarangGrade = [];
            foreach ($matchedDtls as $tDtl) {
                $consumed = max(0.0, (float) $tDtl->terima_qty - (float) ($tDtl->reject_qty ?? 0)) + (float) ($tDtl->reject_qty ?? 0);
                if ($tDtl->qcdtl_id) {
                    $consumedByQcDtl[(int) $tDtl->qcdtl_id] = ($consumedByQcDtl[(int) $tDtl->qcdtl_id] ?? 0.0) + $consumed;
                } else {
                    $bgKey = (int) $tDtl->barang_id . '_' . strtoupper(trim((string) ($tDtl->grade_cd ?? '')));
                    $unlinkedConsumedByBarangGrade[$bgKey] = ($unlinkedConsumedByBarangGrade[$bgKey] ?? 0.0) + $consumed;
                }
            }

            $poQuota = $this->buildPoRemainingQuota($h->po);
            $sisaBelumGrn = 0.0;

            foreach ($allDetails as $d) {
                $nettoItem = (float) $d->qty_netto_lolos;
                $sudahItem = (float) ($consumedByQcDtl[(int) $d->qcdtl_id] ?? 0.0);

                $bgKey = (int) $d->barang_id . '_' . strtoupper(trim((string) ($d->grade_cd ?? '')));
                if (!empty($unlinkedConsumedByBarangGrade[$bgKey])) {
                    $alloc = min(max(0.0, $nettoItem - $sudahItem), $unlinkedConsumedByBarangGrade[$bgKey]);
                    $sudahItem += $alloc;
                    $unlinkedConsumedByBarangGrade[$bgKey] = max(0.0, $unlinkedConsumedByBarangGrade[$bgKey] - $alloc);
                }

                $sisaByQc = max(0.0, round($nettoItem - $sudahItem, 4));
                $sisaItem = $h->po
                    ? $this->capItemSisaByPoQuota(
                        $sisaByQc,
                        $d->podtl_id ? (int) $d->podtl_id : null,
                        $d->barang_id ? (int) $d->barang_id : null,
                        $poQuota
                    )
                    : $sisaByQc;

                $sisaBelumGrn = round($sisaBelumGrn + $sisaItem, 4);
            }

            if ($sisaBelumGrn <= 0.0001) {
                return null;
            }

            $grades = $h->details->pluck('grade_cd')
                ->merge($h->pengujian2List ? $h->pengujian2List->flatMap(fn($p) => $p->details->pluck('grade_cd')) : [])
                ->filter()->unique()->values()->all();

            $itemSummary = $itemNames->unique()->implode(', ');
            $itemCount = $h->details->count() + ($h->pengujian2List ? $h->pengujian2List->sum(fn($p2) => $p2->details->count()) : 0);

            return [
                'qc_id'                 => $h->qc_id,
                'qc_no'                 => $h->qc_no,
                'status_qc'             => $h->status_qc,
                'kategori_barang'       => $h->kategori_barang ?? 'SINGKONG',
                'nama_jenis'            => $h->nama_jenis,
                'tahap_uji'             => $h->tahap_uji,
                'has_p2'                => $hasP2,
                'p2_count'              => $p2Count,
                'grades'                => $grades,
                'po_id'                 => $h->po_id,
                'po_no'                 => $h->po?->po_no ?? 'Non-PO',
                'retur_id'              => $h->retur_id,
                'retur_no'              => $h->retur?->retur_no,
                'supplier_id'           => $h->supplier_id,
                'supplier_nm'           => $h->supplier?->supplier_nm ?? '-',
                'gudang_id'             => $h->gudang_id,
                'gudang_nm'             => $h->gudang?->gudang_nm ?? '-',
                'surat_jalan_supplier'  => $h->surat_jalan_supplier,
                'plat_nomor_truk'       => $h->plat_nomor_truk ?: ($h->pengujian2List->first()?->plat_nomor_truk ?? '-'),
                'sopir_nama'            => $h->sopir_nama ?: ($h->pengujian2List->first()?->sopir_nama ?? '-'),
                'tgl_periksa'           => $h->tgl_periksa->format('d/m/Y H:i'),
                'tgl_periksa_raw'       => $h->tgl_periksa->format('Y-m-d'),
                'total_gross'           => (float) $totalGross,
                'total_netto'           => (float) $totalNetto,
                'sudah_grn_qty'         => (float) $sudahGrnQty,
                'sisa_belum_grn'        => (float) $sisaBelumGrn,
                'is_parsial'            => $sisaBelumGrn < ($totalNetto - 0.0001),
                'total_reject'          => (float) $totalReject,
                'total_refraksi'        => (float) $totalRefraksi,
                'item_count'            => $itemCount,
                'item_summary'          => $itemSummary,
            ];
        })
            ->filter()
            ->values()
            ->toArray();
    }

    /**
     * Mengambil detail lengkap tiket QC untuk auto-fill di form Penerimaan Barang
     */
    public function getTicketData(int $qcId): array
    {
        $qc = DatQcInboundHdr::with([
            'supplier', 
            'gudang', 
            'po.details', 
            'retur',
            'details.barang.satuanDasar',
            'details.poDetail',
            'pengujian2List.details.barang.satuanDasar',
            'pengujian2List.details.poDetail',
        ])
            ->where('deleted_st', false)
            ->findOrFail($qcId);

        // Jika tiket ini adalah anak (Pengujian 2), arahkan ke tiket induk agar data armada & PO lengkap
        if ($qc->parent_qc_id) {
            $parent = DatQcInboundHdr::with([
                'supplier', 
                'gudang', 
                'po.details', 
                'details.barang.satuanDasar',
                'details.poDetail',
                'pengujian2List.details.barang.satuanDasar',
                'pengujian2List.details.poDetail',
            ])->find($qc->parent_qc_id);
            if ($parent) {
                $qc = $parent;
            }
        }

        $rawItems = [];

        // 1. Muat Item dari Pengujian 1 (Kedatangan Gerbang)
        foreach ($qc->details as $d) {
            $barang = $d->barang;
            $acronym = app(CodeGeneratorService::class)->extractBarangAcronym(
                $barang?->barang_nm,
                $barang?->barang_cd
            );
            $batchPrefix = ($acronym ?: 'BRG') . '-';
            $poDtl = $d->poDetail;
            $hargaPo = $poDtl ? (float) $poDtl->harga_nominal : (float) ($barang?->harga_beli_standar ?? 0);
            
            $batchNo = $d->batch_no ?: $qc->batch_no;
            if ((empty($batchNo) || str_ends_with(trim((string) $batchNo), '-')) && $barang) {
                $tglFisik = $qc->tgl_periksa ? $qc->tgl_periksa->format('Y-m-d') : date('Y-m-d');
                $batchNo = app(CodeGeneratorService::class)->generateBatchNo(
                    $barang->barang_cd,
                    $tglFisik,
                    $barang->barang_nm,
                    [],
                    $qc->supplier_id ? (int) $qc->supplier_id : null,
                    $qc->supplier?->supplier_cd,
                    $qc->supplier?->supplier_nm
                );
            }

            $barangHasGrade = $barang ? $barang->hasGrade() : in_array(strtoupper($qc->kategori_barang ?? ''), ['SINGKONG', 'KARTON']);
            $resolvedGrade = strtoupper(trim((string) ($d->grade_cd ?: ($barangHasGrade ? 'A' : 'NON-GRADE'))));
            if (!$barangHasGrade && $resolvedGrade !== 'REJECT') {
                $resolvedGrade = 'NON-GRADE';
            }

            $rawItems[] = [
                'stage'                      => 'Uji 1',
                'qcdtl_id'                   => $d->qcdtl_id,
                'podtl_id'                   => $d->podtl_id,
                'barang'                     => $barang,
                'barang_id'                  => $d->barang_id,
                'barang_cd'                  => $barang?->barang_cd,
                'barang_nm'                  => $barang?->barang_nm ?? 'Bahan Baku',
                'satuan_nm'                  => $barang?->satuanDasar?->satuan_nm ?? 'KG',
                'has_grade'                  => $barangHasGrade,
                'batch_prefix'               => $batchPrefix,
                'batch_no'                   => $batchNo,
                'gross_qty'                  => (float) $d->qty_timbang_gross,
                'kadar_air'                  => (float) $d->kadar_air_persen,
                'refraksi_persen'            => (float) $d->refraksi_persen,
                'refraksi_qty'               => (float) $d->qty_refraksi,
                'reject_qty'                 => (float) $d->qty_reject,
                'netto_qty'                  => (float) $d->qty_netto_lolos,
                'grade_cd'                   => $resolvedGrade,
                'kondisi_fisik'              => $d->kondisi_fisik,
                'keputusan_qc'               => $d->keputusan_qc,
                'status_raw_material'        => $d->status_raw_material ?? 'OK',
                'std_harga'                  => $hargaPo,
                'diskon_persen'              => (float) ($poDtl?->diskon_persen ?? 0),
                'ppn_tipe'                   => $poDtl?->ppn_tipe ?? 'NON_PPN',
                'pesan_qty'                  => $poDtl ? (float) $poDtl->pesan_qty : 0,
                'sisa_po'                    => $poDtl ? (float) $poDtl->sisa_qty : 0,
            ];
        }

        // 2. Muat Item dari Pengujian 2 (Sisa Bak Lantai Produksi) jika ada
        foreach ($qc->pengujian2List as $p2) {
            foreach ($p2->details as $d2) {
                $barang2 = $d2->barang ?: $qc->details->first()?->barang;
                $acronym2 = app(CodeGeneratorService::class)->extractBarangAcronym(
                    $barang2?->barang_nm,
                    $barang2?->barang_cd
                );
                $batchPrefix2 = ($acronym2 ?: 'BRG') . '-';
                $poDtl2 = $d2->poDetail ?: $qc->details->first()?->poDetail;
                $hargaPo2 = $poDtl2 ? (float) $poDtl2->harga_nominal : (float) ($barang2?->harga_beli_standar ?? 0);

                $batchNo2 = $d2->batch_no ?: ($p2->batch_no ?: $qc->batch_no);
                if ((empty($batchNo2) || str_ends_with(trim((string) $batchNo2), '-')) && $barang2) {
                    $tglFisik2 = $p2->tgl_periksa ? $p2->tgl_periksa->format('Y-m-d') : date('Y-m-d');
                    $supId2 = $p2->supplier_id ?: $qc->supplier_id;
                    $supObj2 = $p2->supplier ?: $qc->supplier;
                    $batchNo2 = app(CodeGeneratorService::class)->generateBatchNo(
                        $barang2->barang_cd,
                        $tglFisik2,
                        $barang2->barang_nm,
                        [],
                        $supId2 ? (int) $supId2 : null,
                        $supObj2?->supplier_cd,
                        $supObj2?->supplier_nm
                    );
                }

                $barang2HasGrade = $barang2 ? $barang2->hasGrade() : in_array(strtoupper($qc->kategori_barang ?? ''), ['SINGKONG', 'KARTON']);
                $resolvedGrade2 = strtoupper(trim((string) ($d2->grade_cd ?: ($barang2HasGrade ? 'A' : 'NON-GRADE'))));
                if (!$barang2HasGrade && $resolvedGrade2 !== 'REJECT') {
                    $resolvedGrade2 = 'NON-GRADE';
                }

                $rawItems[] = [
                    'stage'                      => 'Uji 2',
                    'qcdtl_id'                   => $d2->qcdtl_id,
                    'podtl_id'                   => $d2->podtl_id ?: $qc->details->first()?->podtl_id,
                    'barang'                     => $barang2,
                    'barang_id'                  => $d2->barang_id ?: $qc->details->first()?->barang_id,
                    'barang_cd'                  => $barang2?->barang_cd,
                    'barang_nm'                  => $barang2?->barang_nm ?? 'Bahan Baku',
                    'satuan_nm'                  => $barang2?->satuanDasar?->satuan_nm ?? 'KG',
                    'has_grade'                  => $barang2HasGrade,
                    'batch_prefix'               => $batchPrefix2,
                    'batch_no'                   => $batchNo2,
                    'gross_qty'                  => (float) $d2->qty_timbang_gross,
                    'kadar_air'                  => (float) $d2->kadar_air_persen,
                    'refraksi_persen'            => (float) $d2->refraksi_persen,
                    'refraksi_qty'               => (float) $d2->qty_refraksi,
                    'reject_qty'                 => (float) $d2->qty_reject,
                    'netto_qty'                  => (float) $d2->qty_netto_lolos,
                    'grade_cd'                   => $resolvedGrade2,
                    'kondisi_fisik'              => $d2->kondisi_fisik,
                    'keputusan_qc'               => $d2->keputusan_qc,
                    'status_raw_material'        => $d2->status_raw_material ?? 'OK',
                    'std_harga'                  => $hargaPo2,
                    'diskon_persen'              => (float) ($poDtl2?->diskon_persen ?? 0),
                    'ppn_tipe'                   => $poDtl2?->ppn_tipe ?? 'NON_PPN',
                    'pesan_qty'                  => $poDtl2 ? (float) $poDtl2->pesan_qty : 0,
                    'sisa_po'                    => $poDtl2 ? (float) $poDtl2->sisa_qty : 0,
                ];
            }
        }

        // 3. KELOMPOKKAN ITEM BERDASARKAN KOMODITAS & GRADE
        // Aturan: Jika komoditas sama dan gradenya sama (misal Uji 1 Grade A & Uji 2 Grade A),
        // otomatis gabungkan menjadi 1 BARIS AKUMULASI TRUK (gross, reject, netto dijumlahkan).
        // HANYA pecah menjadi 2 baris terpisah jika pengujian menghasilkan GRADE YANG BERBEDA (misal Grade A & Grade B),
        // dengan memberikan akhiran batch (-A, -B) dan label jelas agar gudang memisahkan stoknya.
        $items = [];
        $groupedByBarang = collect($rawItems)->groupBy('barang_id');

        foreach ($groupedByBarang as $barangId => $subList) {
            $distinctGrades = $subList->pluck('grade_cd')->filter()->unique()->values();

            if ($distinctGrades->count() <= 1) {
                // Semua pengujian komoditas ini memiliki grade yang sama -> Gabungkan jadi 1 baris bersih
                $first = $subList->first();
                $totalGross = (float) $subList->sum('gross_qty');
                $totalReject = (float) $subList->sum('reject_qty');
                $totalRefraksiQty = (float) $subList->sum('refraksi_qty');
                $totalNetto = (float) $subList->sum('netto_qty');

                $avgKadarAir = $totalGross > 0
                    ? round($subList->sum(fn($it) => $it['kadar_air'] * $it['gross_qty']) / $totalGross, 1)
                    : (float) $first['kadar_air'];
                $avgRefraksiPersen = $totalGross > 0
                    ? round(($totalRefraksiQty / $totalGross) * 100, 1)
                    : (float) $first['refraksi_persen'];

                $gradeCd = $distinctGrades->first() ?: 'A';

                $items[] = [
                    'qcdtl_id'                   => $first['qcdtl_id'],
                    'qcdtl_ids'                  => $subList->pluck('qcdtl_id')->filter()->values()->all(),
                    'podtl_id'                   => $first['podtl_id'],
                    'barang_id'                  => $first['barang_id'],
                    'barang_cd'                  => $first['barang_cd'],
                    'barang_nm'                  => $first['barang_nm'],
                    'satuan_nm'                  => $first['satuan_nm'],
                    'batch_prefix'               => $first['batch_prefix'],
                    'batch_no'                   => $first['batch_no'],
                    'gross_qty'                  => $totalGross,
                    'kadar_air'                  => $avgKadarAir,
                    'refraksi_persen'            => $avgRefraksiPersen,
                    'refraksi_qty'               => $totalRefraksiQty,
                    'reject_qty'                 => $totalReject,
                    'netto_qty'                  => $totalNetto,
                    'grade_cd'                   => $gradeCd,
                    'grade_label'                => 'Grade ' . $gradeCd,
                    'kondisi_fisik'              => $first['kondisi_fisik'],
                    'keputusan_qc'               => $first['keputusan_qc'],
                    'status_raw_material'        => $first['status_raw_material'],
                    'catatan'                    => 'Akumulasi Uji QC (Truk Lengkap)',
                    'std_harga'                  => $first['std_harga'],
                    'diskon_persen'              => $first['diskon_persen'],
                    'ppn_tipe'                   => $first['ppn_tipe'],
                    'pesan_qty'                  => $first['pesan_qty'],
                    'sisa_po'                    => $first['sisa_po'],
                ];
            } else {
                // Terdapat grade berbeda (misal Uji 1 Grade A & Uji 2 Grade B) -> Pecah sesuai kelompok grade
                // Beri akhiran pembeda batch (-A dan -B) dan label jelas agar gudang memisahkan stoknya
                $groupedByGrade = $subList->groupBy('grade_cd');
                foreach ($groupedByGrade as $gradeCd => $gradeSubList) {
                    $firstG = $gradeSubList->first();
                    $gGross = (float) $gradeSubList->sum('gross_qty');
                    $gReject = (float) $gradeSubList->sum('reject_qty');
                    $gRefraksiQty = (float) $gradeSubList->sum('refraksi_qty');
                    $gNetto = (float) $gradeSubList->sum('netto_qty');

                    $stagesText = $gradeSubList->pluck('stage')->unique()->implode(' & ');

                    $avgKadarAir = $gGross > 0
                        ? round($gradeSubList->sum(fn($it) => $it['kadar_air'] * $it['gross_qty']) / $gGross, 1)
                        : (float) $firstG['kadar_air'];
                    $avgRefraksiPersen = $gGross > 0
                        ? round(($gRefraksiQty / $gGross) * 100, 1)
                        : (float) $firstG['refraksi_persen'];

                    $items[] = [
                        'qcdtl_id'                   => $firstG['qcdtl_id'],
                        'qcdtl_ids'                  => $gradeSubList->pluck('qcdtl_id')->filter()->values()->all(),
                        'podtl_id'                   => $firstG['podtl_id'],
                        'barang_id'                  => $firstG['barang_id'],
                        'barang_cd'                  => $firstG['barang_cd'],
                        'barang_nm'                  => $firstG['barang_nm'] . ' [Grade ' . $gradeCd . ']',
                        'satuan_nm'                  => $firstG['satuan_nm'],
                        'batch_prefix'               => $firstG['batch_prefix'],
                        'batch_no'                   => $firstG['batch_no'],
                        'gross_qty'                  => $gGross,
                        'kadar_air'                  => $avgKadarAir,
                        'refraksi_persen'            => $avgRefraksiPersen,
                        'refraksi_qty'               => $gRefraksiQty,
                        'reject_qty'                 => $gReject,
                        'netto_qty'                  => $gNetto,
                        'grade_cd'                   => $gradeCd,
                        'grade_label'                => 'Grade ' . $gradeCd,
                        'kondisi_fisik'              => $firstG['kondisi_fisik'],
                        'keputusan_qc'               => $firstG['keputusan_qc'],
                        'status_raw_material'        => $firstG['status_raw_material'],
                        'catatan'                    => 'Grade ' . $gradeCd . ' (' . $stagesText . ')',
                        'std_harga'                  => $firstG['std_harga'],
                        'diskon_persen'              => $firstG['diskon_persen'],
                        'ppn_tipe'                   => $firstG['ppn_tipe'],
                        'pesan_qty'                  => $firstG['pesan_qty'],
                        'sisa_po'                    => $firstG['sisa_po'],
                    ];
                }
            }
        }

        // Hitung kuantitas yang sudah masuk GRN aktif sebelumnya agar sisa_belum_grn akurat saat parsial
        $ticketIds = collect([$qc->qc_id])
            ->merge($qc->pengujian2List->pluck('qc_id'))
            ->unique()->values()->all();
        $allQcDtlIds = collect($rawItems)->pluck('qcdtl_id')->filter()->unique()->values()->all();

        $activeTerimaDtls = \App\Models\Gudang\DatTerimaDtl::where('deleted_st', false)
            ->whereHas('header', fn($hq) => $hq->where('deleted_st', false))
            ->where(function ($q) use ($ticketIds, $allQcDtlIds) {
                $q->whereHas('header', fn($hq) => $hq->whereIn('qc_id', $ticketIds));
                if (!empty($allQcDtlIds)) {
                    $q->orWhereIn('qcdtl_id', $allQcDtlIds);
                }
            })
            ->get();

        $consumedByQcDtl = [];
        $unlinkedConsumedByBarangGrade = [];
        foreach ($activeTerimaDtls as $tDtl) {
            $consumed = max(0, (float) $tDtl->terima_qty - (float) ($tDtl->reject_qty ?? 0)) + (float) ($tDtl->reject_qty ?? 0);
            if ($tDtl->qcdtl_id) {
                $consumedByQcDtl[(int) $tDtl->qcdtl_id] = ($consumedByQcDtl[(int) $tDtl->qcdtl_id] ?? 0) + $consumed;
            } else {
                $key = (int) $tDtl->barang_id . '_' . strtoupper(trim((string) ($tDtl->grade_cd ?? '')));
                $unlinkedConsumedByBarangGrade[$key] = ($unlinkedConsumedByBarangGrade[$key] ?? 0) + $consumed;
            }
        }

        $poQuota = $this->buildPoRemainingQuota($qc->po);
        $filteredItems = [];
        foreach ($items as $item) {
            $consumedQty = 0.0;
            foreach (($item['qcdtl_ids'] ?? []) as $qId) {
                $consumedQty += ($consumedByQcDtl[(int) $qId] ?? 0);
            }
            $bgKey = (int) $item['barang_id'] . '_' . strtoupper(trim((string) ($item['grade_cd'] ?? '')));
            if (!empty($unlinkedConsumedByBarangGrade[$bgKey])) {
                $consumedQty += $unlinkedConsumedByBarangGrade[$bgKey];
                $unlinkedConsumedByBarangGrade[$bgKey] = 0;
            }

            $nettoAwal = (float) $item['netto_qty'];
            $sisaByQc = max(0, round($nettoAwal - $consumedQty, 4));
            $sisaBelumGrn = $qc->po
                ? $this->capItemSisaByPoQuota(
                    $sisaByQc,
                    !empty($item['podtl_id']) ? (int) $item['podtl_id'] : null,
                    !empty($item['barang_id']) ? (int) $item['barang_id'] : null,
                    $poQuota
                )
                : $sisaByQc;

            if ($sisaBelumGrn <= 0.0001) {
                continue;
            }

            $item['netto_qty_awal'] = $nettoAwal;
            $item['sudah_grn_qty'] = round($consumedQty, 4);
            $item['netto_qty'] = $sisaBelumGrn;
            $item['sisa_belum_grn'] = $sisaBelumGrn;
            $filteredItems[] = $item;
        }
        $items = $filteredItems;

        $totalPabrik = (float) $qc->jumlah_di_pabrik + (float) $qc->pengujian2List->sum('jumlah_di_pabrik');

        return [
            'qc_id'                       => $qc->qc_id,
            'qc_no'                       => $qc->qc_no,
            'status_qc'                   => $qc->status_qc,
            'kategori_barang'             => $qc->kategori_barang ?? 'SINGKONG',
            'nama_jenis'                  => $qc->nama_jenis,
            'po_id'                       => $qc->po_id,
            'po_no'                       => $qc->po?->po_no,
            'retur_id'                    => $qc->retur_id,
            'retur_no'                    => $qc->retur?->retur_no,
            'supplier_id'                 => $qc->supplier_id,
            'supplier_nm'                 => $qc->supplier?->supplier_nm,
            'gudang_id'                   => $qc->gudang_id,
            'gudang_nm'                   => $qc->gudang?->gudang_nm,
            'negara_produsen'             => $qc->negara_produsen,
            'nama_produsen'               => $qc->nama_produsen,
            'lokasi_panen'                => $qc->lokasi_panen,
            'umur_singkong_bln'           => (float) $qc->umur_singkong_bln,
            'tgl_panen'                   => $qc->tgl_panen ? $qc->tgl_panen->format('Y-m-d') : null,
            'jumlah_sample_kg'            => (float) $qc->jumlah_sample_kg,
            'jumlah_sample_pcs'           => $qc->jumlah_sample_pcs,
            'jumlah_sample_gr'            => (float) $qc->jumlah_sample_gr,
            'surat_jalan_supplier'        => $qc->surat_jalan_supplier,
            'nomor_do'                    => $qc->nomor_do,
            'jumlah_surat_jalan'          => (float) $qc->jumlah_surat_jalan,
            'jumlah_di_pabrik'            => $totalPabrik,
            'plat_nomor_truk'             => $qc->plat_nomor_truk ?: ($qc->pengujian2List->first()?->plat_nomor_truk ?? '-'),
            'sopir_nama'                  => $qc->sopir_nama ?: ($qc->pengujian2List->first()?->sopir_nama ?? '-'),
            'bebas_cemaran_st'            => (bool) $qc->bebas_cemaran_st,
            'angkut_barang_haram_st'      => (bool) $qc->angkut_barang_haram_st,
            'komentar_transportasi'       => $qc->komentar_transportasi,
            'terdaftar_lppom_st'          => (bool) $qc->terdaftar_lppom_st,
            'komentar_lppom'              => $qc->komentar_lppom,
            'ada_sertifikat_halal_st'     => (bool) $qc->ada_sertifikat_halal_st,
            'komentar_sertifikat'         => $qc->komentar_sertifikat,
            'sertifikat_halal_berlaku_st' => (bool) $qc->sertifikat_halal_berlaku_st,
            'komentar_berlaku'            => $qc->komentar_berlaku,
            'tgl_periksa'                 => $qc->tgl_periksa ? $qc->tgl_periksa->format('Y-m-d H:i') : null,
            'petugas_qc_nama'             => $qc->petugas_qc_nama,
            'qc_supervisor_nama'          => $qc->qc_supervisor_nama,
            'catatan_umum'                => $qc->catatan_umum,
            'items'                       => $items,
        ];
    }

    /**
     * Menyimpan hasil uji inspeksi QC masuk (dari form mobile / desktop QC)
     */
    public function store(array $data, User $user): DatQcInboundHdr
    {
        return DB::transaction(function () use ($data, $user) {
            $tglPeriksa = !empty($data['tgl_periksa']) ? $data['tgl_periksa'] : now();
            $qcGudangId = !empty($data['gudang_id']) ? (int) $data['gudang_id'] : null;
            $qcNo = $this->codeGenerator->generateQcNo(date('Y-m-d', strtotime($tglPeriksa)), null, $qcGudangId);

            $petugasQc = !empty($data['petugas_qc_nama']) 
                ? trim($data['petugas_qc_nama']) 
                : ($user->name ?? 'Petugas QC');

            $kategoriBarang = !empty($data['kategori_barang']) ? strtoupper(trim($data['kategori_barang'])) : 'SINGKONG';

            $supplier = !empty($data['supplier_id']) ? \App\Models\MasterData\MstSupplier::find($data['supplier_id']) : null;
            $namaProdusen = !empty($data['nama_produsen']) ? trim($data['nama_produsen']) : ($supplier?->supplier_nm ?? null);

            $firstItem = !empty($data['items']) && is_array($data['items']) ? reset($data['items']) : null;
            $firstBarangId = $firstItem['barang_id'] ?? ($data['minyak_barang_id'] ?? ($data['plastik_barang_id'] ?? ($data['karton_barang_id'] ?? ($data['bp_barang_id'] ?? null))));
            $firstBarang = $firstBarangId ? \App\Models\MasterData\MstBarang::find($firstBarangId) : null;
            $namaRm = !empty($data['nama_jenis']) ? trim($data['nama_jenis']) : ($firstBarang?->barang_nm ?? ($kategoriBarang === 'SINGKONG' ? 'Singkong Basah Curah' : $kategoriBarang));

            // Proteksi Anti-Double Submit (Mencegah input ganda akibat tombol ditekan berkali-kali saat jaringan lambat/lag)
            $formToken = !empty($data['form_token']) ? trim($data['form_token']) : null;
            if ($formToken) {
                $cachedQcId = \Illuminate\Support\Facades\Cache::get("qc_form_token_{$formToken}");
                if ($cachedQcId) {
                    $existingQc = DatQcInboundHdr::find($cachedQcId);
                    if ($existingQc) {
                        return $existingQc;
                    }
                }
            }

            // Fallback duplikasi: jika data yang sama persis baru saja di-submit oleh user dalam 10 detik terakhir
            $tahapUji = !empty($data['tahap_uji']) ? strtoupper(trim($data['tahap_uji'])) : 'PENGUJIAN_1';
            $recentDuplicate = DatQcInboundHdr::where('deleted_st', false)
                ->where('supplier_id', (int) $data['supplier_id'])
                ->where('gudang_id', (int) $data['gudang_id'])
                ->where('kategori_barang', $kategoriBarang)
                ->where('tahap_uji', $tahapUji)
                ->where('po_id', !empty($data['po_id']) ? (int)$data['po_id'] : null)
                ->where('created_by', $user->id ?? null)
                ->where('created_at', '>=', now()->subSeconds(10))
                ->latest('qc_id')
                ->first();

            if ($recentDuplicate) {
                return $recentDuplicate;
            }

            $qcPayload = [
                'qc_no'                       => $qcNo,
                'po_id'                       => !empty($data['po_id']) ? (int)$data['po_id'] : null,
                'supplier_id'                 => (int) $data['supplier_id'],
                'gudang_id'                   => (int) $data['gudang_id'],
                'kategori_barang'             => $kategoriBarang,
                'tahap_uji'                   => !empty($data['tahap_uji']) ? strtoupper(trim($data['tahap_uji'])) : 'PENGUJIAN_1',
                'posisi_bak'                  => !empty($data['posisi_bak']) ? strtoupper(trim($data['posisi_bak'])) : null,
                'parent_qc_id'                => !empty($data['parent_qc_id']) ? (int)$data['parent_qc_id'] : null,
                'batch_no'                    => !empty($data['batch_no']) ? trim($data['batch_no']) : null,
                'nama_jenis'                  => $namaRm,
                'negara_produsen'             => !empty($data['negara_produsen']) ? trim($data['negara_produsen']) : 'Indonesia',
                'nama_produsen'               => $namaProdusen,
                'lokasi_panen'                => !empty($data['lokasi_panen']) ? trim($data['lokasi_panen']) : null,
                'umur_singkong_bln'           => !empty($data['umur_singkong_bln']) ? (float)$data['umur_singkong_bln'] : null,
                'tgl_panen'                   => !empty($data['tgl_panen']) ? $data['tgl_panen'] : null,
                'jumlah_sample_kg'            => !empty($data['jumlah_sample_kg']) ? (float)$data['jumlah_sample_kg'] : 0,
                'jumlah_sample_pcs'           => !empty($data['jumlah_sample_pcs']) ? (int)$data['jumlah_sample_pcs'] : null,
                'jumlah_sample_gr'            => !empty($data['jumlah_sample_gr']) ? (float)$data['jumlah_sample_gr'] : null,
                'surat_jalan_supplier'        => !empty($data['surat_jalan_supplier']) ? trim($data['surat_jalan_supplier']) : null,
                'nomor_do'                    => !empty($data['nomor_do']) ? trim($data['nomor_do']) : (!empty($data['surat_jalan_supplier']) ? trim($data['surat_jalan_supplier']) : null),
                'jumlah_surat_jalan'          => !empty($data['jumlah_surat_jalan']) ? (float)$data['jumlah_surat_jalan'] : null,
                'jumlah_di_pabrik'            => !empty($data['jumlah_di_pabrik']) ? (float)$data['jumlah_di_pabrik'] : null,
                'plat_nomor_truk'             => !empty($data['plat_nomor_truk']) ? strtoupper(trim($data['plat_nomor_truk'])) : null,
                'sopir_nama'                  => !empty($data['sopir_nama']) ? trim($data['sopir_nama']) : null,
                'bebas_cemaran_st'            => isset($data['bebas_cemaran_st']) ? (bool)$data['bebas_cemaran_st'] : true,
                'angkut_barang_haram_st'      => isset($data['angkut_barang_haram_st']) ? (bool)$data['angkut_barang_haram_st'] : false,
                'komentar_transportasi'       => !empty($data['komentar_transportasi']) ? trim($data['komentar_transportasi']) : null,
                'terdaftar_lppom_st'          => isset($data['terdaftar_lppom_st']) ? (bool)$data['terdaftar_lppom_st'] : false,
                'komentar_lppom'              => !empty($data['komentar_lppom']) ? trim($data['komentar_lppom']) : null,
                'ada_sertifikat_halal_st'     => isset($data['ada_sertifikat_halal_st']) ? (bool)$data['ada_sertifikat_halal_st'] : false,
                'komentar_sertifikat'         => !empty($data['komentar_sertifikat']) ? trim($data['komentar_sertifikat']) : null,
                'sertifikat_halal_berlaku_st' => isset($data['sertifikat_halal_berlaku_st']) ? (bool)$data['sertifikat_halal_berlaku_st'] : false,
                'komentar_berlaku'            => !empty($data['komentar_berlaku']) ? trim($data['komentar_berlaku']) : null,
                'tgl_periksa'                 => $tglPeriksa,
                'petugas_qc_nama'             => $petugasQc,
                'qc_supervisor_nama'          => !empty($data['qc_supervisor_nama']) ? trim($data['qc_supervisor_nama']) : null,
                'status_qc'                   => 'SIAP_GUDANG',
                'status_uji_goreng'           => !empty($data['status_uji_goreng']) ? $data['status_uji_goreng'] : 'SELESAI',
                'tgl_uji_goreng'              => ($data['status_uji_goreng'] ?? 'SELESAI') === 'SELESAI' ? now() : null,
                'petugas_uji_goreng'          => ($data['status_uji_goreng'] ?? 'SELESAI') === 'SELESAI' ? $petugasQc : null,
                'catatan_umum'                => !empty($data['catatan_umum']) ? trim($data['catatan_umum']) : null,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('dat_qc_inbound_hdr', 'retur_id')) {
                $qcPayload['retur_id'] = !empty($data['retur_id']) ? (int) $data['retur_id'] : null;
            }
            $header = DatQcInboundHdr::create($qcPayload);

            if ($formToken) {
                \Illuminate\Support\Facades\Cache::put("qc_form_token_{$formToken}", $header->qc_id, 120);
            }

            $allRejected = true;
            $items = $data['items'] ?? [];

            if (empty($items)) {
                throw new Exception("Minimal harus ada 1 item komoditas yang diinspeksi oleh QC.");
            }

            foreach ($items as $row) {
                $gross = (float) ($row['qty_timbang_gross'] ?? ($data['jumlah_di_pabrik'] ?? ($data['jumlah_surat_jalan'] ?? 0)));
                $kadarAir = (float) ($row['kadar_air_persen'] ?? 0);
                $refraksiPersen = (float) ($row['refraksi_persen'] ?? 0);
                $rejectQty = (float) ($row['qty_reject'] ?? 0);

                // Cek apakah user eksplisit memilih KESIMPULAN: TOLAK atau hasil tes rasa di depan PAHIT
                $explicitKeputusan = $row['keputusan_qc'] ?? ($data['kesimpulan_qc'] ?? null);
                $isPahit = ($row['fryer_rasa'] ?? '') === 'PAHIT';

                if ($explicitKeputusan === 'TOLAK' || $explicitKeputusan === 'REJECT_TOTAL' || $isPahit) {
                    $keputusan = 'REJECT_TOTAL';
                    $grade = 'REJECT';
                    $qtyRefraksi = 0;
                    $rejectQty = $gross > 0 ? $gross : 1;
                    $nettoLolos = 0;
                } else {
                    // Hitung potongan kotoran/refraksi
                    $qtyRefraksi = round($gross * ($refraksiPersen / 100), 4);
                    // Hitung netto lolos
                    $nettoLolos = max(0, round($gross - $qtyRefraksi - $rejectQty, 4));

                    $grade = !empty($row['grade_cd']) ? $row['grade_cd'] : (!empty($data['grade_cd']) ? $data['grade_cd'] : 'A');

                    // Tentukan keputusan QC otomatis
                    if ($nettoLolos <= 0 && $gross > 0) {
                        $keputusan = 'REJECT_TOTAL';
                        $grade = 'REJECT';
                    } elseif ($rejectQty > 0) {
                        $keputusan = 'REJECT_PARTIAL';
                        $allRejected = false;
                    } elseif ($refraksiPersen > 0) {
                        $keputusan = 'PASSED_REFRAKSI';
                        $allRejected = false;
                    } else {
                        $keputusan = 'PASSED';
                        $allRejected = false;
                    }
                }

                $itemBarangId = (int) $row['barang_id'];
                $itemPodtlId = !empty($row['podtl_id']) ? (int) $row['podtl_id'] : null;

                // Tentukan apakah komoditas ber-grade (Hanya Singkong & Karton yang memiliki Grade A/B)
                $kategoriHeaderUpper = strtoupper(trim((string)($header->kategori_barang ?? ($data['kategori_barang'] ?? ''))));
                $isBarangHasGrade = in_array($kategoriHeaderUpper, ['SINGKONG', 'KARTON']);
                if (!$isBarangHasGrade && !empty($itemBarangId)) {
                    $bCheck = \App\Models\MasterData\MstBarang::find($itemBarangId);
                    if ($bCheck) {
                        $nmCheck = strtoupper($bCheck->barang_nm ?? '');
                        $cdCheck = strtoupper($bCheck->barang_cd ?? '');
                        if (str_contains($nmCheck, 'SINGKONG') || str_starts_with($cdCheck, 'BB-SK') || str_contains($nmCheck, 'KARTON') || str_contains($nmCheck, 'DUS') || str_contains($nmCheck, 'BOX') || str_starts_with($cdCheck, 'BP-KT') || str_starts_with($cdCheck, 'BP-BX')) {
                            $isBarangHasGrade = true;
                        }
                    }
                }

                if ($grade === 'REJECT') {
                    // Tetap REJECT
                } elseif ($isBarangHasGrade) {
                    $grade = in_array(strtoupper($grade), ['A', 'B']) ? strtoupper($grade) : 'A';
                } else {
                    $grade = 'NON-GRADE';
                }

                // Pastikan podtl_id valid dan sesuai dengan barang_id di dalam PO bersangkutan
                if (!empty($header->po_id)) {
                    $matchingPoDtl = null;
                    if ($itemPodtlId) {
                        $matchingPoDtl = DatPoDtl::where('po_id', $header->po_id)
                            ->where('podtl_id', $itemPodtlId)
                            ->where('barang_id', $itemBarangId)
                            ->first();
                    }
                    if (!$matchingPoDtl) {
                        $matchingPoDtl = DatPoDtl::where('po_id', $header->po_id)
                            ->where('barang_id', $itemBarangId)
                            ->first();
                        if ($matchingPoDtl) {
                            $itemPodtlId = $matchingPoDtl->podtl_id;
                        }
                    }
                }

                DatQcInboundDtl::create([
                    'qc_id'                      => $header->qc_id,
                    'podtl_id'                   => $itemPodtlId,
                    'barang_id'                  => $itemBarangId,
                    'status_raw_material'        => $row['status_raw_material'] ?? 'OK',
                    'isi_kering'                 => isset($row['isi_kering']) ? (bool)$row['isi_kering'] : true,
                    'isi_basah'                  => !empty($row['isi_basah']),
                    'isi_gumpal'                 => !empty($row['isi_gumpal']),
                    'isi_berminyak'              => !empty($row['isi_berminyak']),
                    'kemasan_kondisi'            => $row['kemasan_kondisi'] ?? 'OK',
                    'kemasan_kotor'              => !empty($row['kemasan_kotor']),
                    'kemasan_apek'               => !empty($row['kemasan_apek']),
                    'kemasan_basah'              => !empty($row['kemasan_basah']),
                    'kemasan_sobek'              => !empty($row['kemasan_sobek']),
                    'kemasan_jamur'              => !empty($row['kemasan_jamur']),
                    'kemasan_berminyak'          => !empty($row['kemasan_berminyak']),
                    'kemasan_berdebu'            => !empty($row['kemasan_berdebu']),
                    'tipe_wadah_minyak'          => $row['tipe_wadah_minyak'] ?? 'TANGKI',
                    'kondisi_tangki_jerigen'     => $row['kondisi_tangki_jerigen'] ?? 'OK',
                    'ffa_coa'                    => isset($row['ffa_coa']) && $row['ffa_coa'] !== '' ? (float)$row['ffa_coa'] : null,
                    'ffa_qc'                     => isset($row['ffa_qc']) && $row['ffa_qc'] !== '' ? (float)$row['ffa_qc'] : null,
                    'minyak_jernih_st'           => isset($row['minyak_jernih_st']) ? (bool)$row['minyak_jernih_st'] : true,
                    'tangki_bersih_st'           => isset($row['tangki_bersih_st']) ? (bool)$row['tangki_bersih_st'] : true,
                    'ketebalan_analisa'          => $row['ketebalan_analisa'] ?? null,
                    'ketebalan_standar'          => $row['ketebalan_standar'] ?? null,
                    'keutuhan_analisa'           => $row['keutuhan_analisa'] ?? 'Tidak Sobek',
                    'keutuhan_standar'           => $row['keutuhan_standar'] ?? 'Tidak Sobek',
                    'dimensi_panjang_analisa'    => $row['dimensi_panjang_analisa'] ?? null,
                    'dimensi_panjang_standar'    => $row['dimensi_panjang_standar'] ?? null,
                    'dimensi_lebar_analisa'      => $row['dimensi_lebar_analisa'] ?? null,
                    'dimensi_lebar_standar'      => $row['dimensi_lebar_standar'] ?? null,
                    'dimensi_tinggi_analisa'     => $row['dimensi_tinggi_analisa'] ?? null,
                    'dimensi_tinggi_standar'     => $row['dimensi_tinggi_standar'] ?? null,
                    'spesifikasi_analisa'        => $row['spesifikasi_analisa'] ?? null,
                    'spesifikasi_standar'        => $row['spesifikasi_standar'] ?? null,
                    'diameter_kurang_4cm_persen' => (float)($row['diameter_kurang_4cm_persen'] ?? 0),
                    'diameter_lebih_4cm_persen'  => (float)($row['diameter_lebih_4cm_persen'] ?? 100),
                    'kondisi_segar'              => !empty($row['kondisi_segar']),
                    'kondisi_layu'               => !empty($row['kondisi_layu']),
                    'kondisi_basah'              => !empty($row['kondisi_basah']),
                    'kondisi_terkelupas'         => !empty($row['kondisi_terkelupas']),
                    'kondisi_busuk'              => !empty($row['kondisi_busuk']),
                    'kondisi_berjamur'           => !empty($row['kondisi_berjamur']),
                    'kondisi_lembek'             => !empty($row['kondisi_lembek']),
                    'fryer_rasa'                 => $row['fryer_rasa'] ?? 'TIDAK_PAHIT',
                    'fryer_tekstur'              => $row['fryer_tekstur'] ?? 'RENYAH',
                    'fryer_penampakan'           => $row['fryer_penampakan'] ?? 'TIDAK_OILSOAKED',
                    'defect_breakage_persen'     => (float)($row['defect_breakage_persen'] ?? 0),
                    'defect_cluster_persen'      => (float)($row['defect_cluster_persen'] ?? 0),
                    'defect_foldover_persen'     => (float)($row['defect_foldover_persen'] ?? 0),
                    'defect_oilsoaked_persen'    => (float)($row['defect_oilsoaked_persen'] ?? 0),
                    'defect_gambos_persen'       => (float)($row['defect_gambos_persen'] ?? 0),
                    'qty_timbang_gross'          => $gross,
                    'kadar_air_persen'           => $kadarAir,
                    'refraksi_persen'            => $refraksiPersen,
                    'qty_refraksi'               => $qtyRefraksi,
                    'qty_reject'                 => $rejectQty,
                    'qty_netto_lolos'            => $nettoLolos,
                    'grade_cd'                   => $grade,
                    'kondisi_fisik'              => $row['kondisi_fisik'] ?? 'NORMAL',
                    'keputusan_qc'               => $keputusan,
                    'catatan_dtl'                => $row['catatan_dtl'] ?? null,
                ]);
            }

            // Jika semua item ditolak total
            if ($allRejected) {
                $header->status_qc = 'DITOLAK_TOTAL';
                $header->save();
            }

            return $header;
        });
    }

    /**
     * Menyimpan dokumen Pengujian II (Uji Masuk Lantai Produksi / Batch Penggorengan)
     */
    public function storePengujian2(array $data, User $user): DatQcInboundHdr
    {
        return DB::transaction(function () use ($data, $user) {
            $tglPeriksa = !empty($data['tgl_periksa']) ? $data['tgl_periksa'] : now();

            $petugasQc = !empty($data['petugas_qc_nama']) 
                ? trim($data['petugas_qc_nama']) 
                : ($user->name ?? 'Petugas QC');

            $parentQcId = !empty($data['parent_qc_id']) ? (int) $data['parent_qc_id'] : null;
            $parentQc   = $parentQcId ? DatQcInboundHdr::with(['supplier', 'gudang', 'po', 'details'])->find($parentQcId) : null;
            $qcGudangRef = !empty($data['gudang_id']) ? (int) $data['gudang_id'] : ($parentQc?->gudang ?? $parentQc?->gudang_id);
            $qcNo = $this->codeGenerator->generateQcNo(date('Y-m-d', strtotime($tglPeriksa)), null, $qcGudangRef);

            $supplierId = !empty($data['supplier_id']) ? (int) $data['supplier_id'] : ($parentQc?->supplier_id);
            $gudangId   = !empty($data['gudang_id']) ? (int) $data['gudang_id'] : ($parentQc?->gudang_id);
            $poId       = !empty($data['po_id']) ? (int) $data['po_id'] : ($parentQc?->po_id);
            $batchNo    = !empty($data['batch_no']) ? trim($data['batch_no']) : ($parentQc?->batch_no ?? 'BATCH-' . date('Ymd'));

            // Proteksi Anti-Double Submit Pengujian II (Network lag / Multi-tap)
            $formToken = !empty($data['form_token']) ? trim($data['form_token']) : null;
            if ($formToken) {
                $cachedQcId = \Illuminate\Support\Facades\Cache::get("qc_form_token_{$formToken}");
                if ($cachedQcId) {
                    $existingQc = DatQcInboundHdr::find($cachedQcId);
                    if ($existingQc) {
                        return $existingQc;
                    }
                }
            }

            // Fallback recent duplicate: batch yang sama di-submit user dalam 10 detik terakhir
            $recentDuplicate = DatQcInboundHdr::where('deleted_st', false)
                ->where('tahap_uji', 'PENGUJIAN_2')
                ->where('batch_no', $batchNo)
                ->where('created_by', $user->id ?? null)
                ->where('created_at', '>=', now()->subSeconds(10))
                ->latest()
                ->first();

            if ($recentDuplicate) {
                return $recentDuplicate;
            }

            $fryerRasa       = $data['fryer_rasa'] ?? 'TIDAK_PAHIT';
            $fryerTekstur    = $data['fryer_tekstur'] ?? 'RENYAH';
            $fryerPenampakan = $data['fryer_penampakan'] ?? 'KUNING_CERAH';
            $isPahit         = ($fryerRasa === 'PAHIT');

            $inputGrade      = !empty($data['grade_cd']) ? strtoupper(trim($data['grade_cd'])) : 'A';
            $grade           = $isPahit ? 'REJECT' : $inputGrade;

            // Tonase Uji (Default 7.000 kg / 7 Ton atau sesuai input timbangan)
            $grossTonase = !empty($data['qty_timbang_gross']) 
                ? (float) $data['qty_timbang_gross'] 
                : (!empty($data['jumlah_sample_kg']) && (float)$data['jumlah_sample_kg'] > 50 ? (float)$data['jumlah_sample_kg'] : 7000.0);

            $sampleKg = !empty($data['jumlah_sample_kg']) ? (float) $data['jumlah_sample_kg'] : 5.0;
            $liniProduksi = !empty($data['lini_produksi']) ? trim($data['lini_produksi']) : 'Lini Penggorengan';

            $refraksi = isset($data['refraksi_persen']) ? (float)$data['refraksi_persen'] : 0;
            $rejectKg = isset($data['qty_reject']) ? (float)$data['qty_reject'] : ($isPahit ? $grossTonase : 0);
            $qtyRefraksi = round(($grossTonase * $refraksi) / 100, 4);
            $nettoLolos = $isPahit ? 0 : max(0, round($grossTonase - $rejectKg - $qtyRefraksi, 4));

            $explicitKeputusan = $data['keputusan_qc'] ?? null;
            if ($isPahit || $explicitKeputusan === 'TOLAK' || $explicitKeputusan === 'REJECT_TOTAL') {
                $keputusan = 'REJECT_TOTAL';
                $grade = 'REJECT';
                $statusQc = 'DITOLAK_TOTAL';
            } elseif ($rejectKg > 0) {
                $keputusan = 'REJECT_PARTIAL';
                $statusQc = 'DITERIMA_GUDANG';
            } elseif ($refraksi > 0) {
                $keputusan = 'PASSED_REFRAKSI';
                $statusQc = 'DITERIMA_GUDANG';
            } else {
                $keputusan = 'PASSED';
                $statusQc = 'DITERIMA_GUDANG';
            }

            // Catatan bahan penolong (perenyah & minyak)
            $statusPerenyah = $data['status_perenyah'] ?? 'BELUM_DILARUTKAN';
            $perenyahTerbuangKg = !empty($data['perenyah_terbuang_kg']) ? (float) $data['perenyah_terbuang_kg'] : 0;
            $kondisiMinyak = $data['kondisi_minyak'] ?? 'NORMAL';
            
            $catatanTambahan = [];
            $catatanTambahan[] = "🍟 [PENGUJIAN II] Lini: {$liniProduksi}";
            $catatanTambahan[] = "Tonase Uji: {$grossTonase} kg | Lolos: {$nettoLolos} kg | Reject: {$rejectKg} kg | Grade: {$grade}";
            $catatanTambahan[] = "Uji Rasa: " . ($isPahit ? 'PAHIT (BAHAYA)' : 'GURIH/TIDAK PAHIT') . " | Tekstur: {$fryerTekstur} | Warna: {$fryerPenampakan}";
            
            if ($statusPerenyah === 'SUDAH_DILARUTKAN') {
                $catatanTambahan[] = "Status Perenyah: SUDAH DILARUTKAN DI BAK (Air terkontaminasi pahit, est. terbuang {$perenyahTerbuangKg} kg)";
            } elseif ($statusPerenyah === 'BELUM_DILARUTKAN') {
                $catatanTambahan[] = "Status Perenyah: BELUM DILARUTKAN (100% Utuh / Masih di Sak)";
            } else {
                $catatanTambahan[] = "Status Perenyah: TANPA PERENYAH (Tes Sampel Cepat)";
            }

            if ($kondisiMinyak === 'TERKONTAMINASI') {
                $catatanTambahan[] = "Kondisi Minyak: TERKONTAMINASI BAU/GETAH (Perlu Kuras/Ganti Minyak Wajan)";
            }

            if (!empty($data['catatan_umum'])) {
                $catatanTambahan[] = "Catatan QC: " . trim($data['catatan_umum']);
            }

            $catatanFinal = implode("\n", $catatanTambahan);

            $header = DatQcInboundHdr::create([
                'qc_no'                       => $qcNo,
                'po_id'                       => $poId,
                'retur_id'                    => $parentQc?->retur_id,
                'supplier_id'                 => $supplierId ?: 1,
                'gudang_id'                   => $gudangId ?: 1,
                'kategori_barang'             => 'SINGKONG',
                'tahap_uji'                   => 'PENGUJIAN_2',
                'posisi_bak'                  => !empty($data['posisi_bak']) ? strtoupper(trim($data['posisi_bak'])) : null,
                'parent_qc_id'                => $parentQcId,
                'batch_no'                    => $batchNo,
                'nama_jenis'                  => "Singkong Uji Produksi",
                'negara_produsen'             => 'Indonesia',
                'nama_produsen'               => $parentQc?->nama_produsen ?? $parentQc?->supplier?->supplier_nm,
                'lokasi_panen'                => $parentQc?->lokasi_panen,
                'umur_singkong_bln'           => $parentQc?->umur_singkong_bln,
                'tgl_panen'                   => $parentQc?->tgl_panen,
                'jumlah_sample_kg'            => $sampleKg,
                'jumlah_sample_pcs'           => null,
                'jumlah_sample_gr'            => $sampleKg * 1000,
                'surat_jalan_supplier'        => $parentQc?->surat_jalan_supplier,
                'nomor_do'                    => $parentQc?->nomor_do,
                'jumlah_surat_jalan'          => $parentQc?->jumlah_surat_jalan,
                'jumlah_di_pabrik'            => $grossTonase,
                'plat_nomor_truk'             => $parentQc?->plat_nomor_truk,
                'sopir_nama'                  => $parentQc?->sopir_nama,
                'bebas_cemaran_st'            => true,
                'angkut_barang_haram_st'      => false,
                'komentar_transportasi'       => "Pemeriksaan Lanjutan Bak {$posisiBak} (Uji Wajan)",
                'terdaftar_lppom_st'          => true,
                'ada_sertifikat_halal_st'     => true,
                'sertifikat_halal_berlaku_st' => true,
                'tgl_periksa'                 => $tglPeriksa,
                'petugas_qc_nama'             => $petugasQc,
                'qc_supervisor_nama'          => !empty($data['qc_supervisor_nama']) ? trim($data['qc_supervisor_nama']) : ($parentQc?->qc_supervisor_nama ?? 'Kepala Produksi / Direktur'),
                'status_qc'                   => $statusQc,
                'status_uji_goreng'           => 'SELESAI',
                'tgl_uji_goreng'              => now(),
                'petugas_uji_goreng'          => $petugasQc,
                'catatan_umum'                => $catatanFinal,
            ]);

            if ($formToken) {
                \Illuminate\Support\Facades\Cache::put("qc_form_token_{$formToken}", $header->qc_id, 120);
            }

            // Cari ID Barang Singkong
            $barangId = !empty($data['barang_id']) ? (int) $data['barang_id'] : ($parentQc?->details?->first()?->barang_id);
            if (!$barangId) {
                $barangSingkong = \App\Models\MasterData\MstBarang::where('barang_nm', 'ilike', '%singkong%')
                    ->orWhere('barang_cd', 'ilike', '%SK%')
                    ->first();
                $barangId = $barangSingkong?->barang_id ?? 1;
            }

            $kondisiSegar      = isset($data['kondisi_segar']) ? (bool)$data['kondisi_segar'] : true;
            $kondisiBusuk      = !empty($data['kondisi_busuk']);
            $kondisiLayu       = !empty($data['kondisi_layu']);
            $kondisiBerjamur   = !empty($data['kondisi_berjamur']);
            $kondisiBasah      = !empty($data['kondisi_basah']);
            $kondisiLembek     = !empty($data['kondisi_lembek']);
            $kondisiTerkelupas = !empty($data['kondisi_terkelupas']);

            $dKurang4 = isset($data['diameter_kurang_4cm_persen']) ? (float)$data['diameter_kurang_4cm_persen'] : ($parentQc?->details?->first()?->diameter_kurang_4cm_persen ?? 0);
            $dLebih4  = isset($data['diameter_lebih_4cm_persen']) ? (float)$data['diameter_lebih_4cm_persen'] : ($parentQc?->details?->first()?->diameter_lebih_4cm_persen ?? 100);

            $defectBreakage  = isset($data['defect_breakage_persen']) ? (float)$data['defect_breakage_persen'] : 0;
            $defectCluster   = isset($data['defect_cluster_persen']) ? (float)$data['defect_cluster_persen'] : 0;
            $defectFoldover  = isset($data['defect_foldover_persen']) ? (float)$data['defect_foldover_persen'] : 0;
            $defectOilsoaked = isset($data['defect_oilsoaked_persen']) ? (float)$data['defect_oilsoaked_persen'] : 0;
            $defectGambos    = isset($data['defect_gambos_persen']) ? (float)$data['defect_gambos_persen'] : 0;

            DatQcInboundDtl::create([
                'qc_id'                      => $header->qc_id,
                'podtl_id'                   => $parentQc?->details?->first()?->podtl_id,
                'barang_id'                  => $barangId,
                'status_raw_material'        => $isPahit ? 'REJECT' : 'OK',
                'isi_kering'                 => true,
                'diameter_kurang_4cm_persen' => $dKurang4,
                'diameter_lebih_4cm_persen'  => $dLebih4,
                'kondisi_segar'              => $kondisiSegar,
                'kondisi_busuk'              => $kondisiBusuk,
                'kondisi_layu'               => $kondisiLayu,
                'kondisi_berjamur'           => $kondisiBerjamur,
                'kondisi_basah'              => $kondisiBasah,
                'kondisi_lembek'             => $kondisiLembek,
                'kondisi_terkelupas'         => $kondisiTerkelupas,
                'defect_breakage_persen'     => $defectBreakage,
                'defect_cluster_persen'      => $defectCluster,
                'defect_foldover_persen'     => $defectFoldover,
                'defect_oilsoaked_persen'    => $defectOilsoaked,
                'defect_gambos_persen'       => $defectGambos,
                'fryer_rasa'                 => $fryerRasa,
                'fryer_tekstur'              => $fryerTekstur,
                'fryer_penampakan'           => $fryerPenampakan,
                'qty_timbang_gross'          => $grossTonase,
                'kadar_air_persen'           => 0,
                'refraksi_persen'            => $refraksi,
                'qty_refraksi'               => $qtyRefraksi,
                'qty_reject'                 => $rejectKg,
                'qty_netto_lolos'            => $nettoLolos,
                'grade_cd'                   => $grade,
                'kondisi_fisik'              => $isPahit ? 'PAHIT' : ($kondisiBusuk ? 'BUSUK' : 'NORMAL'),
                'keputusan_qc'               => $keputusan,
                'catatan_dtl'                => "Pengujian II ({$posisiBak}): {$liniProduksi} | Rasa: {$fryerRasa} | Grade: {$grade}",
            ]);

            return $header;
        });
    }

    /**
     * Sinkronisasi & Rekonsiliasi Otomatis Tiket QC dengan Penerimaan Barang (GRN):
     * - Memperbarui kuantitas diterima (qty_netto_lolos) & ditolak (qty_reject) per baris QC detail.
     * - Jika Grade B / suatu baris diambil sebagian: mencatat sisa reject & mengubah keputusan_qc ke 'REJECT_PARTIAL'.
     * - Jika Grade B / suatu baris tidak diambil (dihapus dari form GRN atau terima_qty = 0):
     *   mencatat seluruh sisa sebagai reject & mengubah keputusan_qc ke 'TOLAK_TOTAL'.
     * - Menentukan status akhir masing-masing tiket (Uji 1 & Uji 2):
     *   Jika kuantitas lolos tiket = 0 -> status_qc: 'DITOLAK_TOTAL'
     *   Jika ada kuantitas lolos -> status_qc: 'DITERIMA_GUDANG'
     */
    /**
     * Sinkronisasi status tiket QC dari seluruh GRN aktif (termasuk parsial dan penghapusan GRN).
     * Tidak menimpa qty_netto_lolos hasil uji QC dan tidak menganggap sisa belum diterima sebagai reject.
     */
    public function syncFromTerimaBarang(int $qcId, ?DatTerimaHdr $terima = null, array $submittedItems = []): void
    {
        $qc = DatQcInboundHdr::with(['details', 'pengujian2List.details'])->find($qcId);
        if (!$qc) {
            return;
        }

        // Jika $qc adalah tiket anak (Pengujian 2), arahkan ke induk agar seluruh siklus armada (Uji 1 & Uji 2) sinkron
        if ($qc->parent_qc_id) {
            $parent = DatQcInboundHdr::with(['details', 'pengujian2List.details'])->find($qc->parent_qc_id);
            if ($parent) {
                $qc = $parent;
            }
        }

        $allTickets = collect([$qc])->merge($qc->pengujian2List);
        $ticketIds = $allTickets->pluck('qc_id')->unique()->values()->all();
        $allQcDtlIds = $allTickets->flatMap(fn($t) => $t->details->pluck('qcdtl_id'))
            ->filter()->unique()->values()->all();

        $activeTerimaDtls = \App\Models\Gudang\DatTerimaDtl::where('deleted_st', false)
            ->whereHas('header', fn($hq) => $hq->where('deleted_st', false))
            ->where(function ($q) use ($ticketIds, $allQcDtlIds) {
                $q->whereHas('header', fn($hq) => $hq->whereIn('qc_id', $ticketIds));
                if (!empty($allQcDtlIds)) {
                    $q->orWhereIn('qcdtl_id', $allQcDtlIds);
                }
            })
            ->get();

        $totalLolosQc = (float) $allTickets->flatMap(fn($t) => $t->details)->sum('qty_netto_lolos');
        $totalTerimaQty = (float) $activeTerimaDtls->sum(fn($d) => max(0, (float) $d->terima_qty - (float) ($d->reject_qty ?? 0)));
        $totalRejectQty = (float) $activeTerimaDtls->sum(fn($d) => (float) ($d->reject_qty ?? 0));

        if ($totalTerimaQty <= 0.0001 && $totalRejectQty <= 0.0001) {
            $newStatus = 'SIAP_GUDANG';
        } elseif ($totalLolosQc > 0 && ($totalTerimaQty + $totalRejectQty) >= ($totalLolosQc - 0.0001)) {
            $newStatus = ($totalTerimaQty <= 0.0001 && $totalRejectQty > 0.0001) ? 'DITOLAK_TOTAL' : 'DITERIMA_GUDANG';
        } else {
            $newStatus = 'DITERIMA_PARSIAL';
        }

        foreach ($allTickets as $ticket) {
            $ticket->status_qc = $newStatus;
            $ticket->save();
        }
    }

    /**
     * Menandai tiket QC telah diproses dan diterima oleh Admin Gudang (Fallback / Direct)
     */
    public function markAsProcessed(int $qcId): void
    {
        $qc = DatQcInboundHdr::find($qcId);
        if ($qc) {
            $qc->status_qc = 'DITERIMA_GUDANG';
            $qc->save();

            // Tandai juga tiket pengujian 2 (anak) jika ada
            DatQcInboundHdr::where('parent_qc_id', $qc->qc_id)->update(['status_qc' => 'DITERIMA_GUDANG']);

            // Jika tiket ini adalah anak, tandai induknya
            if ($qc->parent_qc_id) {
                DatQcInboundHdr::where('qc_id', $qc->parent_qc_id)->update(['status_qc' => 'DITERIMA_GUDANG']);
            }
        }
    }

    /**
     * Mengembalikan status tiket QC ke SIAP_GUDANG saat dokumen penerimaan dibatalkan/dihapus
     */
    public function revertProcessed(int $qcId): void
    {
        $qc = DatQcInboundHdr::with(['details', 'pengujian2List.details'])->find($qcId);
        if (!$qc) {
            return;
        }

        if ($qc->parent_qc_id) {
            $parent = DatQcInboundHdr::with(['details', 'pengujian2List.details'])->find($qc->parent_qc_id);
            if ($parent) {
                $qc = $parent;
            }
        }

        $allTickets = collect([$qc])->merge($qc->pengujian2List);

        foreach ($allTickets as $ticket) {
            $ticket->status_qc = 'SIAP_GUDANG';
            foreach ($ticket->details as $dtl) {
                // Kembalikan netto awal (gross - refraksi)
                $origNetto = max(0, (float) $dtl->qty_timbang_gross - (float) $dtl->qty_refraksi);
                $dtl->qty_netto_lolos = $origNetto;
                $dtl->qty_reject = 0;
                $dtl->keputusan_qc = ($dtl->qty_refraksi > 0) ? 'PASSED_REFRAKSI' : 'PASSED';
                $dtl->catatan_dtl = preg_replace('/\s*\|\s*(Diterima|Ditolak).*$/', '', $dtl->catatan_dtl ?? '');
                $dtl->save();
            }
            $ticket->jumlah_di_pabrik = $ticket->details->sum('qty_netto_lolos');
            $ticket->save();
        }
    }

    /**
     * Memperbarui hasil uji goreng (Pengujian II / Fryer test) susulan
     */
    public function updateUjiGoreng(int $qcId, array $data, User $user): DatQcInboundHdr
    {
        return DB::transaction(function () use ($qcId, $data, $user) {
            $qc = DatQcInboundHdr::with('details')->findOrFail($qcId);

            $items = $data['items'] ?? [];
            if (!empty($items)) {
                foreach ($items as $qcdtlId => $dtlData) {
                    $detail = $qc->details->firstWhere('qcdtl_id', (int)$qcdtlId);
                    if ($detail) {
                        $detail->update([
                            'fryer_rasa'             => $dtlData['fryer_rasa'] ?? 'TIDAK_PAHIT',
                            'fryer_tekstur'          => $dtlData['fryer_tekstur'] ?? 'RENYAH',
                            'fryer_penampakan'       => $dtlData['fryer_penampakan'] ?? 'TIDAK_OILSOAKED',
                            'defect_breakage_persen' => (float)($dtlData['defect_breakage_persen'] ?? 0),
                            'defect_cluster_persen'  => (float)($dtlData['defect_cluster_persen'] ?? 0),
                            'defect_foldover_persen' => (float)($dtlData['defect_foldover_persen'] ?? 0),
                            'defect_oilsoaked_persen'=> (float)($dtlData['defect_oilsoaked_persen'] ?? 0),
                            'defect_gambos_persen'   => (float)($dtlData['defect_gambos_persen'] ?? 0),
                        ]);
                    }
                }
            } else {
                // Fallback: Jika data dikirim langsung tanpa pembungkus items[]
                $targetDtl = !empty($data['qcdtl_id'])
                    ? $qc->details->firstWhere('qcdtl_id', (int)$data['qcdtl_id'])
                    : $qc->details->first();

                if ($targetDtl) {
                    $targetDtl->update([
                        'fryer_rasa'             => $data['fryer_rasa'] ?? 'TIDAK_PAHIT',
                        'fryer_tekstur'          => $data['fryer_tekstur'] ?? 'RENYAH',
                        'fryer_penampakan'       => $data['fryer_penampakan'] ?? 'TIDAK_OILSOAKED',
                        'defect_breakage_persen' => (float)($data['defect_breakage_persen'] ?? 0),
                        'defect_cluster_persen'  => (float)($data['defect_cluster_persen'] ?? 0),
                        'defect_foldover_persen' => (float)($data['defect_foldover_persen'] ?? 0),
                        'defect_oilsoaked_persen'=> (float)($data['defect_oilsoaked_persen'] ?? 0),
                        'defect_gambos_persen'   => (float)($data['defect_gambos_persen'] ?? 0),
                    ]);
                }
            }

            $qc->update([
                'status_uji_goreng'  => 'SELESAI',
                'tgl_uji_goreng'     => now(),
                'petugas_uji_goreng' => $user->name,
                'catatan_umum'       => !empty($data['catatan_umum']) ? $data['catatan_umum'] : $qc->catatan_umum,
            ]);

            return $qc->fresh(['details.barang']);
        });
    }

    /**
     * Memperbarui data tiket inspeksi QC masuk (Edit).
     * Jika tiket sudah ditarik ke Penerimaan Barang (GRN):
     * - Staf biasa: Ditolak (Locked).
     * - Super Admin: Diizinkan (Bypass), dan sistem otomatis meng-cascade update kuantitas ke GRN & Stok Batch terkait!
     */
    public function update(DatQcInboundHdr $qc, array $data, User $user): DatQcInboundHdr
    {
        return DB::transaction(function () use ($qc, $data, $user) {
            $isSuperAdmin = $user->isSuperAdmin();
            $terimaLinked = $qc->terima;

            // Validasi: Staf biasa tidak boleh mengedit jika sudah ditarik ke Penerimaan Gudang
            if ($terimaLinked && !$isSuperAdmin && !$user->isGudang()) {
                throw new Exception("Tiket QC #{$qc->qc_no} sudah diproses ke Penerimaan Barang (GRN #{$terimaLinked->terima_no}). Anda tidak memiliki wewenang mengedit data yang sudah masuk gudang. Silakan hubungi Admin Gudang atau Super Administrator.");
            }

            $kategoriBarang = !empty($data['kategori_barang']) ? strtoupper(trim($data['kategori_barang'])) : ($qc->kategori_barang ?? 'SINGKONG');

            $supplier = !empty($data['supplier_id']) ? \App\Models\MasterData\MstSupplier::find($data['supplier_id']) : null;
            $namaProdusen = !empty($data['nama_produsen']) ? trim($data['nama_produsen']) : ($supplier?->supplier_nm ?? $qc->supplier?->supplier_nm ?? $qc->nama_produsen);

            $firstItem = !empty($data['items']) && is_array($data['items']) ? reset($data['items']) : null;
            $firstBarangId = $firstItem['barang_id'] ?? ($data['minyak_barang_id'] ?? ($data['plastik_barang_id'] ?? ($data['karton_barang_id'] ?? ($data['bp_barang_id'] ?? null))));
            $firstBarang = $firstBarangId ? \App\Models\MasterData\MstBarang::find($firstBarangId) : null;
            $namaRm = !empty($data['nama_jenis']) ? trim($data['nama_jenis']) : ($firstBarang?->barang_nm ?? $qc->nama_jenis);

            // 1. Periksa perubahan Header
            $updateFill = [
                'po_id'                       => !empty($data['po_id']) ? (int)$data['po_id'] : $qc->po_id,
                'supplier_id'                 => !empty($data['supplier_id']) ? (int)$data['supplier_id'] : $qc->supplier_id,
                'gudang_id'                   => !empty($data['gudang_id']) ? (int)$data['gudang_id'] : $qc->gudang_id,
                'kategori_barang'             => $kategoriBarang,
                'tahap_uji'                   => !empty($data['tahap_uji']) ? strtoupper(trim($data['tahap_uji'])) : ($qc->tahap_uji ?? 'PENGUJIAN_1'),
                'posisi_bak'                  => !empty($data['posisi_bak']) ? strtoupper(trim($data['posisi_bak'])) : $qc->posisi_bak,
                'parent_qc_id'                => array_key_exists('parent_qc_id', $data) ? (!empty($data['parent_qc_id']) ? (int)$data['parent_qc_id'] : null) : $qc->parent_qc_id,
                'batch_no'                    => array_key_exists('batch_no', $data) ? (!empty($data['batch_no']) ? trim($data['batch_no']) : null) : $qc->batch_no,
                'nama_jenis'                  => $namaRm,
                'negara_produsen'             => !empty($data['negara_produsen']) ? trim($data['negara_produsen']) : $qc->negara_produsen,
                'nama_produsen'               => $namaProdusen,
                'lokasi_panen'                => !empty($data['lokasi_panen']) ? trim($data['lokasi_panen']) : $qc->lokasi_panen,
                'umur_singkong_bln'           => isset($data['umur_singkong_bln']) ? (float)$data['umur_singkong_bln'] : $qc->umur_singkong_bln,
                'tgl_panen'                   => !empty($data['tgl_panen']) ? $data['tgl_panen'] : $qc->tgl_panen,
                'jumlah_sample_kg'            => isset($data['jumlah_sample_kg']) ? (float)$data['jumlah_sample_kg'] : $qc->jumlah_sample_kg,
                'jumlah_sample_pcs'           => isset($data['jumlah_sample_pcs']) ? (int)$data['jumlah_sample_pcs'] : $qc->jumlah_sample_pcs,
                'jumlah_sample_gr'            => isset($data['jumlah_sample_gr']) ? (float)$data['jumlah_sample_gr'] : $qc->jumlah_sample_gr,
                'surat_jalan_supplier'        => !empty($data['surat_jalan_supplier']) ? trim($data['surat_jalan_supplier']) : $qc->surat_jalan_supplier,
                'nomor_do'                    => !empty($data['nomor_do']) ? trim($data['nomor_do']) : (!empty($data['surat_jalan_supplier']) ? trim($data['surat_jalan_supplier']) : $qc->nomor_do),
                'jumlah_surat_jalan'          => isset($data['jumlah_surat_jalan']) ? (float)$data['jumlah_surat_jalan'] : $qc->jumlah_surat_jalan,
                'jumlah_di_pabrik'            => isset($data['jumlah_di_pabrik']) ? (float)$data['jumlah_di_pabrik'] : $qc->jumlah_di_pabrik,
                'plat_nomor_truk'             => !empty($data['plat_nomor_truk']) ? strtoupper(trim($data['plat_nomor_truk'])) : $qc->plat_nomor_truk,
                'sopir_nama'                  => !empty($data['sopir_nama']) ? trim($data['sopir_nama']) : $qc->sopir_nama,
                'bebas_cemaran_st'            => isset($data['bebas_cemaran_st']) ? (bool)$data['bebas_cemaran_st'] : $qc->bebas_cemaran_st,
                'angkut_barang_haram_st'      => isset($data['angkut_barang_haram_st']) ? (bool)$data['angkut_barang_haram_st'] : $qc->angkut_barang_haram_st,
                'komentar_transportasi'       => !empty($data['komentar_transportasi']) ? trim($data['komentar_transportasi']) : $qc->komentar_transportasi,
                'terdaftar_lppom_st'          => isset($data['terdaftar_lppom_st']) ? (bool)$data['terdaftar_lppom_st'] : $qc->terdaftar_lppom_st,
                'komentar_lppom'              => !empty($data['komentar_lppom']) ? trim($data['komentar_lppom']) : $qc->komentar_lppom,
                'ada_sertifikat_halal_st'     => isset($data['ada_sertifikat_halal_st']) ? (bool)$data['ada_sertifikat_halal_st'] : $qc->ada_sertifikat_halal_st,
                'komentar_sertifikat'         => !empty($data['komentar_sertifikat']) ? trim($data['komentar_sertifikat']) : $qc->komentar_sertifikat,
                'sertifikat_halal_berlaku_st' => isset($data['sertifikat_halal_berlaku_st']) ? (bool)$data['sertifikat_halal_berlaku_st'] : $qc->sertifikat_halal_berlaku_st,
                'komentar_berlaku'            => !empty($data['komentar_berlaku']) ? trim($data['komentar_berlaku']) : $qc->komentar_berlaku,
                'tgl_periksa'                 => !empty($data['tgl_periksa']) ? $data['tgl_periksa'] : $qc->tgl_periksa,
                'petugas_qc_nama'             => !empty($data['petugas_qc_nama']) ? trim($data['petugas_qc_nama']) : $qc->petugas_qc_nama,
                'qc_supervisor_nama'          => !empty($data['qc_supervisor_nama']) ? trim($data['qc_supervisor_nama']) : $qc->qc_supervisor_nama,
                'catatan_umum'                => !empty($data['catatan_umum']) ? trim($data['catatan_umum']) : $qc->catatan_umum,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('dat_qc_inbound_hdr', 'retur_id') && array_key_exists('retur_id', $data)) {
                $updateFill['retur_id'] = !empty($data['retur_id']) ? (int) $data['retur_id'] : null;
            }
            $qc->fill($updateFill);
            $isHeaderDirty = $qc->isDirty();

            // 2. Update Details
            $items = $data['items'] ?? [];
            if (!empty($items)) {
                $allRejected = true;
                $deltaQtyPerBarang = [];
                $processedDetailIds = [];
                $anyDetailDirty = false;

                foreach ($items as $idx => $row) {
                    $barangId = (int)$row['barang_id'];
                    $gross = (float) ($row['qty_timbang_gross'] ?? ($data['jumlah_di_pabrik'] ?? ($data['jumlah_surat_jalan'] ?? 0)));
                    $kadarAir = (float) ($row['kadar_air_persen'] ?? 0);
                    $refraksiPersen = (float) ($row['refraksi_persen'] ?? 0);
                    $rejectQty = (float) ($row['qty_reject'] ?? 0);

                    $explicitKeputusan = $row['keputusan_qc'] ?? ($data['kesimpulan_qc'] ?? null);
                    $isPahit = ($row['fryer_rasa'] ?? '') === 'PAHIT';
                    if ($explicitKeputusan === 'TOLAK' || $explicitKeputusan === 'REJECT_TOTAL' || $isPahit) {
                        $keputusan = 'REJECT_TOTAL';
                        $grade = 'REJECT';
                        $qtyRefraksi = 0;
                        $rejectQty = $gross > 0 ? $gross : 1;
                        $nettoLolos = 0;
                    } else {
                        // Jika sebelumnya berstatus DITOLAK_TOTAL (rejectQty >= gross) dan user memilih TERIMA,
                        // otomatis reset rejectQty ke 0 agar kuantitas netto lolos terpulihkan
                        if (($explicitKeputusan === 'TERIMA' || $explicitKeputusan === 'PASSED') && $rejectQty >= $gross && $gross > 0) {
                            $rejectQty = 0;
                        }

                        $qtyRefraksi = round($gross * ($refraksiPersen / 100), 4);
                        $nettoLolos = max(0, round($gross - $qtyRefraksi - $rejectQty, 4));
                        $grade = !empty($row['grade_cd']) && $row['grade_cd'] !== 'REJECT' ? $row['grade_cd'] : 'A';

                        if ($nettoLolos <= 0 && $gross > 0) {
                            $keputusan = 'REJECT_TOTAL';
                            $grade = 'REJECT';
                        } elseif ($rejectQty > 0) {
                            $keputusan = 'REJECT_PARTIAL';
                            $allRejected = false;
                        } elseif ($refraksiPersen > 0) {
                            $keputusan = 'PASSED_REFRAKSI';
                            $allRejected = false;
                        } else {
                            $keputusan = 'PASSED';
                            $allRejected = false;
                        }
                    }

                    // Tentukan apakah komoditas ber-grade (Hanya Singkong & Karton yang memiliki Grade A/B)
                    $kategoriUpper = strtoupper(trim((string)($qc->kategori_barang ?? ($data['kategori_barang'] ?? ''))));
                    $isBarangHasGrade = in_array($kategoriUpper, ['SINGKONG', 'KARTON']);
                    if (!$isBarangHasGrade && !empty($barangId)) {
                        $bCheck = \App\Models\MasterData\MstBarang::find($barangId);
                        if ($bCheck) {
                            $nmCheck = strtoupper($bCheck->barang_nm ?? '');
                            $cdCheck = strtoupper($bCheck->barang_cd ?? '');
                            if (str_contains($nmCheck, 'SINGKONG') || str_starts_with($cdCheck, 'BB-SK') || str_contains($nmCheck, 'KARTON') || str_contains($nmCheck, 'DUS') || str_contains($nmCheck, 'BOX') || str_starts_with($cdCheck, 'BP-KT') || str_starts_with($cdCheck, 'BP-BX')) {
                                $isBarangHasGrade = true;
                            }
                        }
                    }

                    if ($keputusan === 'REJECT_TOTAL') {
                        $grade = 'REJECT';
                    } elseif ($isBarangHasGrade) {
                        $grade = in_array(strtoupper($grade), ['A', 'B']) ? strtoupper($grade) : 'A';
                    } else {
                        $grade = 'NON-GRADE';
                    }

                    // Cari detail existing
                    $existingDtl = null;
                    if (!empty($row['qcdtl_id'])) {
                        $existingDtl = $qc->details->firstWhere('qcdtl_id', (int)$row['qcdtl_id']);
                    }
                    if (!$existingDtl && !empty($barangId)) {
                        $existingDtl = $qc->details->firstWhere('barang_id', $barangId);
                    }
                    if (!$existingDtl) {
                        $existingDtl = $qc->details->values()->get($idx) ?? $qc->details->first();
                    }

                    $oldNetto = $existingDtl ? (float)$existingDtl->qty_netto_lolos : 0;
                    $diffNetto = round($nettoLolos - $oldNetto, 4);
                    $deltaQtyPerBarang[$barangId] = ($deltaQtyPerBarang[$barangId] ?? 0) + $diffNetto;

                    $itemPodtlId = !empty($row['podtl_id']) ? (int)$row['podtl_id'] : ($existingDtl?->podtl_id);
                    if (!empty($qc->po_id)) {
                        $matchingPoDtl = null;
                        if ($itemPodtlId) {
                            $matchingPoDtl = DatPoDtl::where('po_id', $qc->po_id)
                                ->where('podtl_id', $itemPodtlId)
                                ->where('barang_id', $barangId)
                                ->first();
                        }
                        if (!$matchingPoDtl) {
                            $matchingPoDtl = DatPoDtl::where('po_id', $qc->po_id)
                                ->where('barang_id', $barangId)
                                ->first();
                            if ($matchingPoDtl) {
                                $itemPodtlId = $matchingPoDtl->podtl_id;
                            }
                        }
                    }

                    $payloadDtl = [
                        'podtl_id'                   => $itemPodtlId,
                        'barang_id'                  => $barangId,
                        'status_raw_material'        => $row['status_raw_material'] ?? 'OK',
                        'isi_kering'                 => isset($row['isi_kering']) ? (bool)$row['isi_kering'] : true,
                        'isi_basah'                  => !empty($row['isi_basah']),
                        'isi_gumpal'                 => !empty($row['isi_gumpal']),
                        'isi_berminyak'              => !empty($row['isi_berminyak']),
                        'kemasan_kondisi'            => $row['kemasan_kondisi'] ?? 'OK',
                        'kemasan_kotor'              => !empty($row['kemasan_kotor']),
                        'kemasan_apek'               => !empty($row['kemasan_apek']),
                        'kemasan_basah'              => !empty($row['kemasan_basah']),
                        'kemasan_sobek'              => !empty($row['kemasan_sobek']),
                        'kemasan_jamur'              => !empty($row['kemasan_jamur']),
                        'kemasan_berminyak'          => !empty($row['kemasan_berminyak']),
                        'kemasan_berdebu'            => !empty($row['kemasan_berdebu']),
                        'tipe_wadah_minyak'          => $row['tipe_wadah_minyak'] ?? 'TANGKI',
                        'kondisi_tangki_jerigen'     => $row['kondisi_tangki_jerigen'] ?? 'OK',
                        'ffa_coa'                    => isset($row['ffa_coa']) && $row['ffa_coa'] !== '' ? (float)$row['ffa_coa'] : null,
                        'ffa_qc'                     => isset($row['ffa_qc']) && $row['ffa_qc'] !== '' ? (float)$row['ffa_qc'] : null,
                        'minyak_jernih_st'           => isset($row['minyak_jernih_st']) ? (bool)$row['minyak_jernih_st'] : true,
                        'tangki_bersih_st'           => isset($row['tangki_bersih_st']) ? (bool)$row['tangki_bersih_st'] : true,
                        'ketebalan_analisa'          => $row['ketebalan_analisa'] ?? null,
                        'ketebalan_standar'          => $row['ketebalan_standar'] ?? null,
                        'keutuhan_analisa'           => $row['keutuhan_analisa'] ?? 'Tidak Sobek',
                        'keutuhan_standar'           => $row['keutuhan_standar'] ?? 'Tidak Sobek',
                        'dimensi_panjang_analisa'    => $row['dimensi_panjang_analisa'] ?? null,
                        'dimensi_panjang_standar'    => $row['dimensi_panjang_standar'] ?? null,
                        'dimensi_lebar_analisa'      => $row['dimensi_lebar_analisa'] ?? null,
                        'dimensi_lebar_standar'      => $row['dimensi_lebar_standar'] ?? null,
                        'dimensi_tinggi_analisa'     => $row['dimensi_tinggi_analisa'] ?? null,
                        'dimensi_tinggi_standar'     => $row['dimensi_tinggi_standar'] ?? null,
                        'spesifikasi_analisa'        => $row['spesifikasi_analisa'] ?? null,
                        'spesifikasi_standar'        => $row['spesifikasi_standar'] ?? null,
                        'diameter_kurang_4cm_persen' => (float)($row['diameter_kurang_4cm_persen'] ?? 0),
                        'diameter_lebih_4cm_persen'  => (float)($row['diameter_lebih_4cm_persen'] ?? 100),
                        'kondisi_segar'              => !empty($row['kondisi_segar']),
                        'kondisi_layu'               => !empty($row['kondisi_layu']),
                        'kondisi_basah'              => !empty($row['kondisi_basah']),
                        'kondisi_terkelupas'         => !empty($row['kondisi_terkelupas']),
                        'kondisi_busuk'              => !empty($row['kondisi_busuk']),
                        'kondisi_berjamur'           => !empty($row['kondisi_berjamur']),
                        'kondisi_lembek'             => !empty($row['kondisi_lembek']),
                        'fryer_rasa'                 => $row['fryer_rasa'] ?? ($existingDtl?->fryer_rasa ?? 'TIDAK_PAHIT'),
                        'fryer_tekstur'              => $row['fryer_tekstur'] ?? ($existingDtl?->fryer_tekstur ?? 'RENYAH'),
                        'fryer_penampakan'           => $row['fryer_penampakan'] ?? ($existingDtl?->fryer_penampakan ?? 'TIDAK_OILSOAKED'),
                        'defect_breakage_persen'     => isset($row['defect_breakage_persen']) ? (float)$row['defect_breakage_persen'] : ($existingDtl?->defect_breakage_persen ?? 0),
                        'defect_cluster_persen'      => isset($row['defect_cluster_persen']) ? (float)$row['defect_cluster_persen'] : ($existingDtl?->defect_cluster_persen ?? 0),
                        'defect_foldover_persen'     => isset($row['defect_foldover_persen']) ? (float)$row['defect_foldover_persen'] : ($existingDtl?->defect_foldover_persen ?? 0),
                        'defect_oilsoaked_persen'    => isset($row['defect_oilsoaked_persen']) ? (float)$row['defect_oilsoaked_persen'] : ($existingDtl?->defect_oilsoaked_persen ?? 0),
                        'defect_gambos_persen'       => isset($row['defect_gambos_persen']) ? (float)$row['defect_gambos_persen'] : ($existingDtl?->defect_gambos_persen ?? 0),
                        'qty_timbang_gross'          => $gross,
                        'kadar_air_persen'           => $kadarAir,
                        'refraksi_persen'            => $refraksiPersen,
                        'qty_refraksi'               => $qtyRefraksi,
                        'qty_reject'                 => $rejectQty,
                        'qty_netto_lolos'            => $nettoLolos,
                        'grade_cd'                   => $grade,
                        'kondisi_fisik'              => $row['kondisi_fisik'] ?? 'NORMAL',
                        'keputusan_qc'               => $keputusan,
                        'catatan_dtl'                => $row['catatan_dtl'] ?? null,
                    ];

                    if ($existingDtl) {
                        $existingDtl->fill($payloadDtl);
                        if ($existingDtl->isDirty()) {
                            $anyDetailDirty = true;
                            $existingDtl->save();
                        }
                        $processedDetailIds[] = $existingDtl->qcdtl_id;
                    } else {
                        $payloadDtl['qc_id'] = $qc->qc_id;
                        $newDtl = DatQcInboundDtl::create($payloadDtl);
                        $processedDetailIds[] = $newDtl->qcdtl_id;
                        $anyDetailDirty = true;
                    }
                }

                // Bersihkan detail lama / duplikat yang tidak lagi ada di formulir (misal duplikasi hasil edit terdahulu)
                if (!empty($processedDetailIds)) {
                    $deletedCount = DatQcInboundDtl::where('qc_id', $qc->qc_id)
                        ->whereNotIn('qcdtl_id', $processedDetailIds)
                        ->count();
                    if ($deletedCount > 0) {
                        $anyDetailDirty = true;
                        DatQcInboundDtl::where('qc_id', $qc->qc_id)
                            ->whereNotIn('qcdtl_id', $processedDetailIds)
                            ->delete();
                    }
                }

                // Cek apakah ada perubahan data aktual sama sekali
                $hasActualChanges = $isHeaderDirty || $anyDetailDirty;
                if (!$hasActualChanges) {
                    $qc->hasActualChanges = false;
                    return $qc;
                }

                if ($allRejected) {
                    $qc->status_qc = 'DITOLAK_TOTAL';
                } elseif ($qc->status_qc === 'DITOLAK_TOTAL') {
                    $qc->status_qc = $terimaLinked ? 'DITERIMA_GUDANG' : 'SIAP_GUDANG';
                }

                if (($isSuperAdmin || $user->isGudang()) && $terimaLinked) {
                    $qc->catatan_umum .= " [REVISI oleh {$user->name} pada " . now()->format('d/m/Y H:i') . "]";
                }
                $qc->save();

                $qc->hasActualChanges = true;

                // 3. AUTO-CASCADE SINKRONISASI KE PENERIMAAN GUDANG (GRN) & STOK BATCH
                if (($isSuperAdmin || $user->isGudang()) && $terimaLinked) {
                    $terimaLinked->load('details');
                    $subtotalBaru = 0;
                    $ppnNominalBaru = 0;

                    foreach ($terimaLinked->details as $tDtl) {
                        $diff = $deltaQtyPerBarang[$tDtl->barang_id] ?? 0;
                        if ($diff != 0) {
                            $newQtyTerima = max(0, (float)$tDtl->terima_qty + $diff);
                            $hargaUnit = (float)$tDtl->harga_netto;
                            $newSubtotal = round($newQtyTerima * $hargaUnit, 4);

                            $tDtl->update([
                                'terima_qty'     => $newQtyTerima,
                                'subtotal_netto' => $newSubtotal,
                                'subtotal_tagihan' => $newSubtotal + (float)$tDtl->ppn_nominal,
                            ]);

                            // Auto adjust Batch Stok terkait jika ada batch_no
                            if (!empty($tDtl->batch_no)) {
                                $batch = \App\Models\Gudang\DatStokBatch::where('batch_no', $tDtl->batch_no)
                                    ->where('barang_id', $tDtl->barang_id)
                                    ->first();
                                if ($batch) {
                                    $batch->qty_awal = max(0, (float)$batch->qty_awal + $diff);
                                    $batch->sisa_qty = max(0, (float)$batch->sisa_qty + $diff);
                                    $batch->save();
                                }
                            }
                        }
                        $subtotalBaru += (float)$tDtl->subtotal_netto;
                        $ppnNominalBaru += (float)$tDtl->ppn_nominal;
                    }

                    // Update total di Header GRN
                    $potonganGlobal = (float)$terimaLinked->potongan_nominal;
                    $terimaLinked->update([
                        'subtotal_nominal' => $subtotalBaru,
                        'dpp_nominal'      => max(0, $subtotalBaru - $potonganGlobal),
                        'ppn_nominal'      => $ppnNominalBaru,
                        'total_tagihan'    => max(0, $subtotalBaru + $ppnNominalBaru - $potonganGlobal),
                    ]);
                }
            }

            return $qc->fresh(['details.barang', 'supplier', 'gudang', 'po', 'terima']);
        });
    }

    /**
     * Menghapus tiket QC (Soft delete).
     */
    public function destroy(DatQcInboundHdr $qc, User $user): bool
    {
        return DB::transaction(function () use ($qc, $user) {
            $terimaLinked = $qc->terima;
            if ($terimaLinked && !$user->isSuperAdmin()) {
                throw new Exception("Tiket QC #{$qc->qc_no} sudah diproses ke Penerimaan Barang (GRN #{$terimaLinked->terima_no}) dan tidak dapat dihapus. Silakan hubungi Super Administrator.");
            }

            if ($terimaLinked && $user->isSuperAdmin()) {
                // Unlink qc_id dari GRN
                $terimaLinked->update(['qc_id' => null]);
            }

            $qc->details()->update([
                'deleted_st' => true,
                'deleted_by' => $user->id,
            ]);

            $qc->update([
                'deleted_st' => true,
                'deleted_by' => $user->id,
            ]);

            return true;
        });
    }

    /**
     * Membangun peta kuota sisa PO per podtl_id dan per barang_id.
     */
    private function buildPoRemainingQuota(?\App\Models\Gudang\DatPoHdr $po): array
    {
        if (!$po) {
            return ['is_closed' => false, 'by_podtl' => [], 'by_barang' => []];
        }

        $statusPo = strtoupper(trim((string) ($po->status_cd ?? '')));
        $isClosed = in_array($statusPo, ['COMPLETED', 'CLOSED', 'CANCELLED'], true);

        $byPodtl = [];
        $byBarang = [];

        foreach ($po->details as $poDtl) {
            $sisa = $isClosed ? 0.0 : max(0.0, round((float) $poDtl->pesan_qty - (float) $poDtl->terima_qty, 4));
            $byPodtl[(int) $poDtl->podtl_id] = $sisa;

            $bId = (int) $poDtl->barang_id;
            $byBarang[$bId] = round(($byBarang[$bId] ?? 0.0) + $sisa, 4);
        }

        return [
            'is_closed' => $isClosed,
            'by_podtl'  => $byPodtl,
            'by_barang' => $byBarang,
        ];
    }

    /**
     * Membatasi sisa item QC terhadap sisa kuota PO (berdasarkan podtl_id atau barang_id)
     * dan mengurangi kuota tersisa agar akumulasi multi-baris tidak melebihi sisa PO.
     */
    private function capItemSisaByPoQuota(float $sisaByQc, ?int $podtlId, ?int $barangId, array &$poQuota): float
    {
        if ($sisaByQc <= 0.0001 || $poQuota['is_closed']) {
            return 0.0;
        }

        if ($podtlId && array_key_exists($podtlId, $poQuota['by_podtl'])) {
            $poSisa = $poQuota['by_podtl'][$podtlId];
            $capped = min($sisaByQc, $poSisa);
            $poQuota['by_podtl'][$podtlId] = max(0.0, round($poSisa - $capped, 4));

            if ($barangId && array_key_exists($barangId, $poQuota['by_barang'])) {
                $poQuota['by_barang'][$barangId] = max(0.0, round($poQuota['by_barang'][$barangId] - $capped, 4));
            }

            return round($capped, 4);
        }

        if ($barangId && array_key_exists($barangId, $poQuota['by_barang'])) {
            $poSisa = $poQuota['by_barang'][$barangId];
            $capped = min($sisaByQc, $poSisa);
            $poQuota['by_barang'][$barangId] = max(0.0, round($poSisa - $capped, 4));

            return round($capped, 4);
        }

        return round($sisaByQc, 4);
    }
}

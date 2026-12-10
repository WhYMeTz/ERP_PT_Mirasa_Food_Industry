<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Produksi\DatPackagingHdr;
use App\Models\Produksi\DatProduksiHdr;
use App\Services\Produksi\ProduksiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ApprovalHppController extends Controller
{
    public function __construct(
        protected ProduksiService $produksiService
    ) {}

    /**
     * Halaman Eksekutif Laporan HPP Terpadu (Murni 1 Tabel Hulu -> Hilir) di Portal Pimpinan.
     * Read-only: 1 baris = 1 siklus produksi utuh dari Bahan Baku -> WIP -> Pengemasan FG + Sisa WIP.
     */
    public function index(Request $request): View
    {
        $pabrik = strtoupper(trim((string) $request->input('pabrik', 'MFI')));
        $pabrik = in_array($pabrik, ['BMB', 'TIMUR'], true) ? 'BMB' : 'MFI';

        $preset = strtoupper(trim((string) $request->input('preset', 'MONTH')));
        $allowedPresets = ['ALL', 'TODAY', '7D', '30D', 'MONTH', 'LAST_MONTH', 'CUSTOM'];
        if (!in_array($preset, $allowedPresets, true)) {
            $preset = 'MONTH';
        }

        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));

        // Backward compat jika dibuka dari tombol Kembali dengan ?tahun=&bulan=
        if ($request->filled('tahun') && $request->filled('bulan') && !$request->filled('preset')) {
            $y = (int) $request->input('tahun');
            $m = (int) $request->input('bulan');
            if ($y >= 2020 && $m >= 1 && $m <= 12) {
                $preset = 'CUSTOM';
                $dateFrom = Carbon::create($y, $m, 1)->format('Y-m-d');
                $dateTo = Carbon::create($y, $m, 1)->endOfMonth()->format('Y-m-d');
            }
        }

        $today = Carbon::today();
        if ($preset === 'TODAY') {
            $dateFrom = $today->format('Y-m-d');
            $dateTo = $today->format('Y-m-d');
        } elseif ($preset === '7D') {
            $dateFrom = $today->copy()->subDays(7)->format('Y-m-d');
            $dateTo = $today->format('Y-m-d');
        } elseif ($preset === '30D') {
            $dateFrom = $today->copy()->subDays(30)->format('Y-m-d');
            $dateTo = $today->format('Y-m-d');
        } elseif ($preset === 'MONTH') {
            $dateFrom = $today->copy()->startOfMonth()->format('Y-m-d');
            $dateTo = $today->format('Y-m-d');
        } elseif ($preset === 'LAST_MONTH') {
            $dateFrom = $today->copy()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d');
            $dateTo = $today->copy()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d');
        } elseif ($preset === 'ALL') {
            $dateFrom = '';
            $dateTo = '';
        }

        $lini = strtoupper(trim((string) $request->input('lini', 'ALL')));
        if (!in_array($lini, ['ALL', 'MANUAL', 'IFM'], true)) {
            $lini = 'ALL';
        }

        $status = strtoupper(trim((string) $request->input('status', 'ALL')));
        if (!in_array($status, ['ALL', 'FINAL', 'PENDING'], true)) {
            $status = 'ALL';
        }

        $search = trim((string) $request->input('q', ''));

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $isBmbFn = fn ($r) => in_array(
            strtoupper(trim((string) ($r->lokasi_pabrik ?? 'MFI'))),
            ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'],
            true
        );
        $isIfmFn = function ($r): bool {
            $u = strtoupper(trim((string) ($r->lini_produksi ?? '')));
            return str_contains($u, 'IFM') || str_contains($u, 'IFL') || str_contains($u, 'INDOFOOD');
        };

        // 1. Ambil seluruh dokumen produksi pada periode & entitas terpilih (termasuk pemakaianBahan untuk deteksi Singkong Kulit/Kupas)
        $prodQuery = DatProduksiHdr::with(['outputs.barang', 'adjustmentLogs', 'pemakaianBahan.details.barang'])
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID');

        if ($dateFrom !== '') {
            $prodQuery->whereDate('produksi_tgl', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $prodQuery->whereDate('produksi_tgl', '<=', $dateTo);
        }

        $allRecords = $prodQuery
            ->orderBy('produksi_tgl', 'desc')
            ->orderBy('shift_cd', 'asc')
            ->orderBy('produksi_id', 'desc')
            ->get()
            ->filter(fn ($r) => $pabrik === 'BMB' ? $isBmbFn($r) : !$isBmbFn($r));

        if ($lini === 'IFM') {
            $allRecords = $allRecords->filter($isIfmFn);
        } elseif ($lini === 'MANUAL') {
            $allRecords = $allRecords->filter(fn ($r) => !$isIfmFn($r));
        }

        $allRecords = $allRecords->values();

        // 2. Ambil seluruh pengemasan (FG) yang terhubung via produksi_id ATAU batch_wip_no
        $produksiIds = $allRecords->pluck('produksi_id')->all();
        $batchNos = $allRecords->pluck('batch_wip_no')
            ->filter(fn ($b) => !empty($b) && !in_array(strtoupper(trim((string) $b)), ['-', 'PENDING', 'BELUM TERBIT'], true))
            ->unique()
            ->values()
            ->all();

        $allCandidatePacks = collect();
        if (!empty($produksiIds) || !empty($batchNos)) {
            $allCandidatePacks = DatPackagingHdr::with(['barangJadi', 'details'])
                ->where('deleted_st', false)
                ->where('status_cd', '!=', 'VOID')
                ->where(function ($q) use ($produksiIds, $batchNos) {
                    if (!empty($produksiIds)) {
                        $q->whereIn('produksi_id', $produksiIds);
                    }
                    if (!empty($batchNos)) {
                        $q->orWhereHas('details', function ($dq) use ($batchNos) {
                            $dq->whereIn('batch_no', $batchNos);
                        });
                    }
                })
                ->orderBy('pack_tgl', 'asc')
                ->orderBy('pack_id', 'asc')
                ->get();
        }

        // 3. Susun baris Murni Terpadu (Hulu -> Hilir)
        $rows = [];
        foreach ($allRecords as $rec) {
            $isFinal = ($rec->hpp_finalized_at !== null)
                || ($rec->jurnal_id !== null)
                || (float) $rec->cng_nilai > 0
                || (float) $rec->tk_total_nilai > 0
                || str_contains((string) ($rec->catatan_txt ?? ''), '[HPP FINAL')
                || str_contains((string) ($rec->catatan_txt ?? ''), 'HPP Finance');

            if ($status === 'FINAL' && !$isFinal) {
                continue;
            }
            if ($status === 'PENDING' && $isFinal) {
                continue;
            }

            $recBatch = trim((string) ($rec->batch_wip_no ?? ''));
            $packs = $allCandidatePacks->filter(function ($p) use ($rec, $recBatch) {
                if ((int) $p->produksi_id === (int) $rec->produksi_id) {
                    return true;
                }
                if (empty($p->produksi_id) && $recBatch !== '' && $recBatch !== '-') {
                    return $p->details->contains(fn ($d) => trim((string) $d->batch_no) === $recBatch);
                }
                return false;
            })->unique('pack_id')->values();

            $packCount = $packs->count();
            $packKarton = (float) $packs->sum('hasil_karton_qty');
            $packPcs = (float) $packs->sum('hasil_pcs_qty');
            $packWipDiserap = (float) $packs->sum('total_biaya_wip');
            $packTambahanKemas = (float) $packs->sum(function ($p) {
                return (float) $p->total_biaya_kemasan
                    + (float) $p->total_biaya_tenaga_kerja
                    + (float) ($p->total_biaya_lain ?? 0);
            });
            $packTotalHppFg = (float) $packs->sum('total_biaya_produksi');

            $biayaDapur = $isFinal ? (float) $rec->total_biaya_produksi : 0;
            $sisaWipNilai = $isFinal ? max(0, round($biayaDapur - $packWipDiserap, 2)) : 0;
            $revisiCount = $rec->visibleAdjustmentLogs()->count();

            $singkongTipe = $rec->singkong_tipe;
            $rendemenDisplay = $singkongTipe === 'KUPAS'
                ? (float) $rec->rendemen_kupas_persen
                : (float) $rec->rendemen_persen;

            $liniLabel = $isIfmFn($rec) ? 'IFM' : 'MANUAL';

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(
                    ($rec->produksi_no ?? '') . ' ' .
                    ($rec->batch_wip_no ?? '') . ' ' .
                    $liniLabel . ' ' .
                    Carbon::parse($rec->produksi_tgl)->format('d/m/Y')
                );
                if (!str_contains($haystack, $needle)) {
                    continue;
                }
            }

            $rows[] = [
                'produksi_id'         => $rec->produksi_id,
                'produksi_no'         => $rec->produksi_no,
                'tgl_slash'           => Carbon::parse($rec->produksi_tgl)->format('d/m/Y'),
                'shift_cd'            => strtoupper($rec->shift_cd ?: 'A'),
                'lini_label'          => $liniLabel,
                'batch_wip_no'        => $rec->batch_wip_no ?: '-',
                'singkong_qty'        => (float) $rec->singkong_qty,
                'kulitan_qty'         => (float) ($rec->kulitan_qty ?: $rec->singkong_qty),
                'kupasan_qty'         => (float) ($rec->kupasan_qty ?: 0),
                'singkong_tipe'       => $singkongTipe,
                'total_wip_qty'       => (float) $rec->total_wip_qty,
                'rendemen_display'    => $rendemenDisplay,
                'is_hpp_final'        => $isFinal,
                'biaya_dapur'         => $biayaDapur,
                'hpp_per_kg'          => $isFinal ? (float) $rec->hpp_per_kg : 0,
                'revisi_count'        => $revisiCount,
                'pack_count'          => $packCount,
                'pack_karton'         => $packKarton,
                'pack_pcs'            => $packPcs,
                'pack_tambahan_kemas' => $packTambahanKemas,
                'pack_total_hpp_fg'   => $packTotalHppFg,
                'sisa_wip_nilai'      => $sisaWipNilai,
            ];
        }

        // 4. Hitung 4 KPI Eksekutif (Rollup Hulu -> Hilir, tanpa hitung ganda)
        $finalRows = collect($rows)->where('is_hpp_final', true);
        $totalBiayaDapur = (float) $finalRows->sum('biaya_dapur');
        $totalWipKg = (float) $finalRows->sum('total_wip_qty');
        $avgHppKg = $totalWipKg > 0 ? round($totalBiayaDapur / $totalWipKg, 0) : 0;

        $totalTambahanKemas = (float) $finalRows->sum('pack_tambahan_kemas');
        $totalHppFg = (float) $finalRows->sum('pack_total_hpp_fg');
        $totalKarton = (float) $finalRows->sum('pack_karton');
        $totalPcs = (float) $finalRows->sum('pack_pcs');
        $totalSisaWipNilai = (float) $finalRows->sum('sisa_wip_nilai');

        $totalKulitanKg = (float) $finalRows->sum('kulitan_qty');
        $totalKupasanKg = (float) $finalRows->sum('kupasan_qty');
        $avgRendemenKulit = $totalKulitanKg > 0 ? round(($totalWipKg / $totalKulitanKg) * 100, 2) : 0;
        $avgRendemenKupas = $totalKupasanKg > 0 ? round(($totalWipKg / $totalKupasanKg) * 100, 2) : 0;

        $uniqueTypes = $finalRows->pluck('singkong_tipe')->unique()->values()->all();
        $rendemenMode = (count($uniqueTypes) === 1 && $uniqueTypes[0] === 'KUPAS') ? 'KUPAS' : 'KULIT';

        $kpi = [
            'final_docs'           => $finalRows->count(),
            'pending_docs'         => count($rows) - $finalRows->count(),
            'total_biaya_dapur'    => $totalBiayaDapur,
            'total_wip_kg'         => $totalWipKg,
            'avg_hpp_kg'           => $avgHppKg,
            'total_tambahan_kemas' => $totalTambahanKemas,
            'total_hpp_fg'         => $totalHppFg,
            'total_karton'         => $totalKarton,
            'total_pcs'            => $totalPcs,
            'total_sisa_wip_nilai' => $totalSisaWipNilai,
            'avg_rendemen_kulit'   => $avgRendemenKulit,
            'avg_rendemen_kupas'   => $avgRendemenKupas,
            'rendemen_mode'        => $rendemenMode,
        ];

        // 5. Paginasi bersih
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $rowsCollection = collect($rows);
        $paginatedRows = new LengthAwarePaginator(
            $rowsCollection->slice(($currentPage - 1) * $perPage, $perPage)->values(),
            $rowsCollection->count(),
            $perPage,
            $currentPage,
            [
                'path'  => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('approval.hpp.index', [
            'pabrik'   => $pabrik,
            'preset'   => $preset,
            'dateFrom' => $dateFrom,
            'dateTo'   => $dateTo,
            'lini'     => $lini,
            'status'   => $status,
            'search'   => $search,
            'perPage'  => $perPage,
            'kpi'      => $kpi,
            'rows'     => $paginatedRows,
        ]);
    }

    /**
     * Halaman Detail Lembar HPP Terpadu (Read-Only) di Portal Pimpinan.
     */
    public function show(int $id): View
    {
        $data = $this->produksiService->getHppTerpaduData($id);
        $produksi = $data['produksi'];
        $adjustmentLogs = $produksi->visibleAdjustmentLogs();

        return view('approval.hpp.show', array_merge($data, [
            'adjustmentLogs' => $adjustmentLogs,
        ]));
    }

    /**
     * Detail HPP Pengemasan (FG) Read-Only di Portal Pimpinan.
     */
    public function showFg(int $id): View
    {
        $header = DatPackagingHdr::with([
            'barangJadi.satuanDasar',
            'gudang',
            'details.barang.satuanDasar',
            'produksi.gudang',
            'adjustmentLogs',
        ])->findOrFail($id);

        $currGdCd = strtoupper((string) ($header->gudang?->gudang_cd ?? ''));
        $currGdNm = strtoupper((string) ($header->gudang?->gudang_nm ?? ''));
        $currentIsBmb = str_contains($currGdCd, 'BMB') || str_contains($currGdNm, 'BAHTERA');

        $sameDatePackaging = DatPackagingHdr::with(['barangJadi', 'gudang'])
            ->whereDate('pack_tgl', $header->pack_tgl)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->orderBy('pack_id', 'asc')
            ->get()
            ->filter(function ($item) use ($currentIsBmb) {
                $gCd = strtoupper((string) ($item->gudang?->gudang_cd ?? ''));
                $gNm = strtoupper((string) ($item->gudang?->gudang_nm ?? ''));
                $isBmb = str_contains($gCd, 'BMB') || str_contains($gNm, 'BAHTERA');
                return $isBmb === $currentIsBmb;
            })
            ->values();

        return view('approval.hpp.show-fg', [
            'header'            => $header,
            'isBmb'             => $currentIsBmb,
            'sameDatePackaging' => $sameDatePackaging,
            'adjustmentLogs'    => $header->visibleAdjustmentLogs(),
        ]);
    }
}

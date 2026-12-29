<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApprovalProduksiController extends Controller
{
    /**
     * Portal Pimpinan: Monitoring Ringkasan & Hasil Produksi (WIP & FG) — Read-Only
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->canApprovePo(), 403);

        $perusahaans = DB::table('mst_gudang')
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->whereIn('tipe_gudang_cd', ['Pusat', 'Cabang', 'Anak Perusahaan'])
            ->orderBy('gudang_id')
            ->get(['gudang_id', 'gudang_cd', 'gudang_nm', 'tipe_gudang_cd']);

        $validCodes = $perusahaans->pluck('gudang_cd')->map(fn ($c) => strtoupper((string) $c))->all();
        $defaultPabrik = $validCodes[0] ?? 'MFI';

        $pabrik = strtoupper((string) $request->input('pabrik', $defaultPabrik));
        if (!in_array($pabrik, $validCodes, true)) {
            $pabrik = $defaultPabrik;
        }
        $selectedPerusahaan = $perusahaans->first(fn ($p) => strtoupper((string) $p->gudang_cd) === $pabrik);

        $tab = strtolower((string) $request->input('tab', 'wip'));
        if (!in_array($tab, ['wip', 'fg', 'rework'], true)) {
            $tab = 'wip';
        }

        // Default periode: Bulan Ini (MONTH) agar direksi langsung melihat performa bulan berjalan
        $preset = strtoupper((string) $request->input('preset', 'MONTH'));
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo = (string) $request->input('date_to', '');

        if (!$request->has('preset') && !$request->has('date_from') && !$request->has('date_to')) {
            $preset = 'MONTH';
            $dateFrom = now()->startOfMonth()->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($preset === 'ALL') {
            $dateFrom = '';
            $dateTo = '';
        }

        // Tombol pabrik memakai gudang_cd (MFI-CBG, CV-BMB), sedangkan form produksi
        // menyimpan lokasi_pabrik sebagai MFI / BMB. Samakan dulu sebelum memfilter.
        $kelompokPabrik = str_contains($pabrik, 'BMB') ? 'BMB' : (str_contains($pabrik, 'MFI') ? 'MFI' : $pabrik);

        // --- 1. QUERY PRODUKSI WIP ---
        $wipQuery = DB::table('dat_produksi_hdr as h')
            ->leftJoin('mst_gudang as g', 'g.gudang_id', '=', 'h.gudang_id')
            ->where('h.deleted_st', false)
            ->where(function ($q) {
                $q->whereNull('h.status_cd')
                  ->orWhereNotIn('h.status_cd', ['VOID', 'CANCELLED', 'BATAL']);
            })
            ->where(function ($q) use ($pabrik, $kelompokPabrik) {
                if ($kelompokPabrik === 'MFI') {
                    $q->whereRaw("UPPER(COALESCE(NULLIF(TRIM(h.lokasi_pabrik), ''), g.gudang_cd, '')) IN ('MFI', 'BARAT', 'MFI-CBG')");
                } elseif ($kelompokPabrik === 'BMB') {
                    $q->whereRaw("UPPER(COALESCE(NULLIF(TRIM(h.lokasi_pabrik), ''), g.gudang_cd, '')) IN ('BMB', 'TIMUR', 'CV-BMB', 'BAHTERA')");
                } else {
                    $q->whereRaw("UPPER(COALESCE(NULLIF(TRIM(h.lokasi_pabrik), ''), g.gudang_cd, '')) = ?", [$pabrik]);
                }
            });

        if ($dateFrom !== '') {
            $wipQuery->whereDate('h.produksi_tgl', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $wipQuery->whereDate('h.produksi_tgl', '<=', $dateTo);
        }

        $wipRaw = $wipQuery
            ->select([
                'h.produksi_id',
                'h.produksi_no',
                'h.produksi_tgl',
                'h.shift_cd',
                'h.lini_produksi',
                'h.singkong_qty',
                'h.kulitan_qty',
                'h.kupasan_qty',
                'h.total_wip_qty',
                'h.total_berko_qty',
                'h.berko_persen',
                'h.rendemen_persen',
                'h.waste_total_qty',
                'h.batch_wip_no',
                'h.status_cd',
                'g.gudang_nm',
            ])
            ->orderByDesc('h.produksi_tgl')
            ->orderByDesc('h.produksi_id')
            ->get();

        $wipIds = $wipRaw->pluck('produksi_id')->all();
        $wipDetailsByProd = collect();
        if (!empty($wipIds)) {
            $wipDetailsByProd = DB::table('dat_produksi_dtl as d')
                ->leftJoin('mst_barang as b', 'b.barang_id', '=', 'd.barang_id')
                ->whereIn('d.produksi_id', $wipIds)
                ->where('d.deleted_st', false)
                ->select([
                    'd.produksi_id',
                    'd.verif_status',
                    'd.qty_kg',
                    'd.qty_terima_gudang',
                    'd.grade_cd',
                    'd.kategori_output',
                    'b.barang_nm',
                    'b.grade_cd as barang_grade_cd',
                ])
                ->get()
                ->groupBy('produksi_id');
        }

        $detailFilterQuery = array_filter([
            'pabrik'    => $pabrik,
            'tab'       => 'wip',
            'preset'    => $preset,
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ], fn ($v) => $v !== null && $v !== '');

        $allMappedWip = $wipRaw->map(function ($r) use ($wipDetailsByProd, $detailFilterQuery) {
            $dtls = $wipDetailsByProd->get($r->produksi_id, collect());
            $verifStatus = 'MENUNGGU';
            if ($dtls->isNotEmpty()) {
                if ($dtls->contains(fn ($d) => strtoupper((string) $d->verif_status) === 'REVISI')) {
                    $verifStatus = 'REVISI';
                } elseif ($dtls->every(fn ($d) => in_array(strtoupper((string) $d->verif_status), ['VERIFIED', 'TERVERIFIKASI'], true))) {
                    $verifStatus = 'TERVERIFIKASI';
                }
            }

            $isRework = $this->isReworkHeader($r->produksi_no ?? null, $r->lini_produksi ?? null);

            $kw2Kg = 0.0;
            $holdKg = 0.0;
            $afkirKg = 0.0;
            foreach ($dtls as $d) {
                $g = $this->resolveOutputGrade($d->grade_cd ?? null, $d->barang_grade_cd ?? null, $d->kategori_output ?? null, $d->barang_nm ?? null);
                $qKg = (float) ($d->qty_kg ?? 0);
                if ($g === 'KW2') {
                    $kw2Kg += $qKg;
                } elseif ($g === 'HOLD') {
                    $holdKg += $qKg;
                } elseif ($g === 'AFKIR') {
                    $afkirKg += $qKg;
                }
            }

            $barangNames = $dtls->pluck('barang_nm')->filter()->unique()->values();
            $liniClean = trim(str_ireplace('PRODUKSI', '', (string) ($r->lini_produksi ?? '')));
            $liniLabel = $liniClean !== '' ? $liniClean : 'Umum';

            $inputKg = (float) ($r->singkong_qty ?? 0);
            $kulitanKg = (float) ($r->kulitan_qty ?? 0);
            $kupasanKg = (float) ($r->kupasan_qty ?? 0);
            $outputKg = (float) ($r->total_wip_qty ?? 0);
            $berkoKg = (float) ($r->total_berko_qty ?? 0);

            $effectiveKulitKg = $kulitanKg > 0 ? $kulitanKg : $inputKg;
            $effectiveKupasKg = ($kupasanKg > 0 && ($effectiveKulitKg <= 0 || abs($kupasanKg - ($effectiveKulitKg * 0.711)) <= 1.0))
                ? $kupasanKg
                : ($effectiveKulitKg > 0 ? round($effectiveKulitKg * 0.711, 4) : 0);

            $isCampurRow = $kulitanKg > 0 && $kupasanKg > 0 && $inputKg > 0 && abs($inputKg - $kulitanKg) > 0.5 && abs($inputKg - $kupasanKg) > 0.5;
            $isKupasRow = !$isCampurRow && $kupasanKg > 0 && abs($inputKg - $kupasanKg) < 0.1;

            $rendemenKulit = $effectiveKulitKg > 0 ? round(($outputKg / $effectiveKulitKg) * 100, 2) : (float) ($r->rendemen_persen ?? 0);
            $rendemenKupas = $effectiveKupasKg > 0 ? round(($outputKg / $effectiveKupasKg) * 100, 2) : $rendemenKulit;
            $rendemenUtama = $isKupasRow ? $rendemenKupas : $rendemenKulit;

            $rowTab = $isRework ? 'rework' : 'wip';

            return [
                'id'              => (int) $r->produksi_id,
                'no'              => (string) $r->produksi_no,
                'tgl_iso'         => $r->produksi_tgl ? Carbon::parse($r->produksi_tgl)->format('Y-m-d') : '',
                'tgl_fmt'         => $r->produksi_tgl ? Carbon::parse($r->produksi_tgl)->format('d/m/Y') : '-',
                'shift'           => (string) ($r->shift_cd ?: '-'),
                'lini'            => $liniLabel,
                'is_rework'       => $isRework,
                'input_kg'        => $inputKg,
                'output_kg'       => $outputKg,
                'kw2_kg'          => round($kw2Kg, 2),
                'hold_kg'         => round($holdKg, 2),
                'afkir_kg'        => round($afkirKg, 2),
                'waste_kg'        => round((float) ($r->waste_total_qty ?? 0), 2),
                'berko_kg'        => $berkoKg,
                'berko_persen'    => $outputKg > 0 ? round(($berkoKg / $outputKg) * 100, 2) : (float) ($r->berko_persen ?? 0),
                'rendemen_persen' => $rendemenUtama,
                'rendemen_kulit'  => $rendemenKulit,
                'batch_no'        => (string) ($r->batch_wip_no ?: '-'),
                'varian_count'    => $dtls->count(),
                'varian_summary'  => $barangNames->take(2)->implode(', ') . ($barangNames->count() > 2 ? ' +' . ($barangNames->count() - 2) : ''),
                'verif_status'    => $verifStatus,
                'detail_url'      => route('gudang.po.approval_center.hasil_produksi_wip_show', array_merge(['id' => $r->produksi_id], $detailFilterQuery, ['tab' => $rowTab])),
            ];
        })->values();

        // Pisahkan Produksi Masak Baru vs Sortir Ulang (KW 2) agar KPI rendemen & output dapur tidak terdistorsi/terhitung ganda
        $wipRows = $allMappedWip->where('is_rework', false)->values();
        $reworkRows = $allMappedWip->where('is_rework', true)->values();

        // --- 2. QUERY PENGEMASAN FG ---
        $fgQuery = DB::table('dat_packaging_hdr as p')
            ->leftJoin('mst_gudang as g', 'g.gudang_id', '=', 'p.gudang_id')
            ->leftJoin('mst_barang as b', 'b.barang_id', '=', 'p.barang_jadi_id')
            ->where('p.deleted_st', false)
            ->where(function ($q) {
                $q->whereNull('p.status_cd')
                  ->orWhereNotIn('p.status_cd', ['VOID', 'CANCELLED', 'BATAL']);
            })
            ->whereRaw("UPPER(COALESCE(g.gudang_cd, '')) = ?", [$pabrik]);

        if ($dateFrom !== '') {
            $fgQuery->whereDate('p.pack_tgl', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $fgQuery->whereDate('p.pack_tgl', '<=', $dateTo);
        }

        $fgDetailFilterQuery = array_filter([
            'pabrik'    => $pabrik,
            'tab'       => 'fg',
            'preset'    => $preset,
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ], fn ($v) => $v !== null && $v !== '');

        $fgRaw = $fgQuery
            ->select([
                'p.pack_id',
                'p.pack_no',
                'p.pack_tgl',
                'p.shift',
                'p.operator_nama',
                'p.batch_no',
                'p.hasil_karton_qty',
                'p.hasil_pcs_qty',
                'p.isi_per_karton_pcs',
                'p.qty_terima_gudang',
                'p.selisih_karton',
                'p.verif_status',
                'b.barang_nm',
                'b.barang_cd',
                'b.grade_cd as barang_grade_cd',
            ])
            ->orderByDesc('p.pack_tgl')
            ->orderByDesc('p.pack_id')
            ->get();

        $fgIds = $fgRaw->pluck('pack_id')->all();
        $kw2WipPackIds = [];
        if (!empty($fgIds)) {
            $kw2WipPackIds = DB::table('dat_packaging_dtl as pd')
                ->leftJoin('mst_barang as pb', 'pb.barang_id', '=', 'pd.barang_id')
                ->whereIn('pd.pack_id', $fgIds)
                ->where('pd.deleted_st', false)
                ->where(function ($q) {
                    $q->where('pb.grade_cd', 'KW2')
                      ->orWhere('pd.batch_no', 'ilike', 'RWK-%')
                      ->orWhere('pb.barang_nm', 'ilike', '%KW 2%')
                      ->orWhere('pb.barang_nm', 'ilike', '%KW2%');
                })
                ->pluck('pd.pack_id')
                ->flip()
                ->all();
        }

        $fgRows = $fgRaw
            ->map(function ($p) use ($fgDetailFilterQuery, $kw2WipPackIds) {
                $rawVerif = strtoupper((string) ($p->verif_status ?: 'PENDING'));
                $verif = in_array($rawVerif, ['VERIFIED', 'TERVERIFIKASI'], true)
                    ? 'TERVERIFIKASI'
                    : ($rawVerif === 'REVISI' ? 'REVISI' : 'MENUNGGU');
                $fgGrade = strtoupper((string) ($p->barang_grade_cd ?? ''));
                $fgNmUpper = strtoupper((string) ($p->barang_nm ?? ''));
                $isKw2Fg = $fgGrade === 'KW2'
                    || str_contains($fgNmUpper, 'KW 2')
                    || str_contains($fgNmUpper, 'KW2')
                    || isset($kw2WipPackIds[$p->pack_id]);

                return [
                    'id'            => (int) $p->pack_id,
                    'no'            => (string) $p->pack_no,
                    'tgl_iso'       => $p->pack_tgl ? Carbon::parse($p->pack_tgl)->format('Y-m-d') : '',
                    'tgl_fmt'       => $p->pack_tgl ? Carbon::parse($p->pack_tgl)->format('d/m/Y') : '-',
                    'shift'         => (string) ($p->shift ?: '-'),
                    'operator'      => (string) ($p->operator_nama ?: '-'),
                    'barang_nm'     => (string) ($p->barang_nm ?: '-'),
                    'barang_cd'     => (string) ($p->barang_cd ?: ''),
                    'is_kw2'        => $isKw2Fg,
                    'batch_no'      => (string) ($p->batch_no ?: '-'),
                    'karton_qty'    => (float) ($p->hasil_karton_qty ?? 0),
                    'pcs_qty'       => (float) ($p->hasil_pcs_qty ?? 0),
                    'isi_ktn'       => (int) ($p->isi_per_karton_pcs ?? 0),
                    'terima_karton' => $p->qty_terima_gudang !== null ? (float) $p->qty_terima_gudang : null,
                    'selisih_ktn'   => (float) ($p->selisih_karton ?? 0),
                    'verif_status'  => $verif,
                    'detail_url'    => route('gudang.po.approval_center.hasil_produksi_fg_show', array_merge(['id' => $p->pack_id], $fgDetailFilterQuery)),
                ];
            })
            ->values();

        // --- 3. KPI & CHART PAYLOADS ---
        $wipTotalOutput = (float) $wipRows->sum('output_kg');
        $wipTotalInput = (float) $wipRows->sum('input_kg');
        $wipTotalBerko = (float) $wipRows->sum('berko_kg');
        $wipValidRendemen = $wipRows->filter(fn ($r) => $r['rendemen_persen'] > 0);
        $wipAvgRendemen = $wipTotalInput > 0
            ? round(($wipTotalOutput / $wipTotalInput) * 100, 2)
            : ($wipValidRendemen->isNotEmpty() ? round((float) $wipValidRendemen->avg('rendemen_persen'), 2) : 0.0);
        $wipBerkoPct = $wipTotalOutput > 0 ? round(($wipTotalBerko / $wipTotalOutput) * 100, 2) : 0.0;
        $wipVerifiedCount = $wipRows->where('verif_status', 'TERVERIFIKASI')->count();

        $wipKpi = [
            'total_output_kg' => $wipTotalOutput,
            'total_input_kg'  => $wipTotalInput,
            'avg_rendemen'    => $wipAvgRendemen,
            'total_berko_kg'  => $wipTotalBerko,
            'total_kw2_kg'    => round((float) $wipRows->sum('kw2_kg'), 2),
            'berko_persen'    => $wipBerkoPct,
            'total_batch'     => $wipRows->count(),
            'verified_count'  => $wipVerifiedCount,
        ];

        $wipTrendChart = $this->buildTrendPayload($wipRows, 'wip', $dateFrom, $dateTo);

        $regularWipIds = $wipRows->pluck('id')->all();
        $wipVarianGrouped = collect($regularWipIds)
            ->flatMap(fn ($pid) => $wipDetailsByProd->get($pid, collect()))
            ->groupBy(fn ($d) => (string) ($d->barang_nm ?: 'Tanpa Nama Varian'))
            ->map(fn ($g) => round((float) $g->sum('qty_kg'), 2))
            ->filter(fn ($v) => $v > 0);

        // Sinkronisasi: jika ada dokumen header lama tanpa rincian baris dat_produksi_dtl, tampilkan eksplisit agar Total KPI === Total Donut
        $unallocatedWipKg = 0.0;
        foreach ($wipRows as $wr) {
            $dtlSum = (float) $wipDetailsByProd->get($wr['id'], collect())->sum('qty_kg');
            $diff = $wr['output_kg'] - $dtlSum;
            if ($diff > 0.01) {
                $unallocatedWipKg += $diff;
            }
        }
        if ($unallocatedWipKg > 0.01) {
            $wipVarianGrouped['Belum Dirinci Varian'] = round($unallocatedWipKg, 2);
        }

        $wipVarianGrouped = $wipVarianGrouped->sortDesc();

        $wipLiniChart = [
            'labels' => $wipVarianGrouped->keys()->values()->all(),
            'values' => $wipVarianGrouped->values()->all(),
        ];

        $masterWipLinis = DB::table('mst_lini_produksi')
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->where('kategori_lini', 'WORK IN PROGRESS (WIP)')
            ->orderBy('lini_id')
            ->pluck('lini_cd')
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter();

        $wipLiniList = $masterWipLinis
            ->merge($wipRows->pluck('lini')->map(fn ($l) => strtoupper(trim((string) $l)))->filter())
            ->unique()
            ->values()
            ->all();

        $fgTotalKarton = (float) $fgRows->sum('karton_qty');
        $fgTotalPcs = (float) $fgRows->sum('pcs_qty');
        $fgVerifiedCount = $fgRows->where('verif_status', 'TERVERIFIKASI')->count();
        $fgTotalTerima = (float) $fgRows->filter(fn ($r) => $r['terima_karton'] !== null)->sum('terima_karton');
        $fgSelisihCount = $fgRows->filter(fn ($r) => abs($r['selisih_ktn']) > 0.0001 || $r['verif_status'] === 'REVISI')->count();

        $fgKpi = [
            'total_karton'    => $fgTotalKarton,
            'total_pcs'       => $fgTotalPcs,
            'total_terima'    => $fgTotalTerima,
            'total_batch'     => $fgRows->count(),
            'verified_count'  => $fgVerifiedCount,
            'selisih_count'   => $fgSelisihCount,
            'kw2_batch'       => $fgRows->where('is_kw2', true)->count(),
        ];

        $reworkKpi = [
            'total_kw2_kg'   => round((float) $reworkRows->sum('output_kg'), 2),
            'total_waste_kg' => round((float) $reworkRows->sum('waste_kg'), 2),
            'total_batch'    => $reworkRows->count(),
            'verified_count' => $reworkRows->where('verif_status', 'TERVERIFIKASI')->count(),
        ];

        $reworkTrendChart = $this->buildTrendPayload($reworkRows, 'rework', $dateFrom, $dateTo);

        $reworkIds = $reworkRows->pluck('id')->all();
        $reworkVarianGrouped = collect($reworkIds)
            ->flatMap(fn ($pid) => $wipDetailsByProd->get($pid, collect()))
            ->groupBy(fn ($d) => (string) ($d->barang_nm ?: 'Curah Sortir KW 2'))
            ->map(fn ($g) => round((float) $g->sum('qty_kg'), 2))
            ->filter(fn ($v) => $v > 0);

        $reworkWasteTotal = (float) ($reworkKpi['total_waste_kg'] ?? 0);
        if ($reworkWasteTotal > 0.01 && !$reworkVarianGrouped->keys()->contains(fn ($k) => str_contains(strtoupper((string) $k), 'LENGKET') || str_contains(strtoupper((string) $k), 'REMAHAN'))) {
            $reworkVarianGrouped['Susut / Afkir Sortir'] = round($reworkWasteTotal, 2);
        }
        $reworkVarianGrouped = $reworkVarianGrouped->sortDesc();

        $reworkProdChart = [
            'labels' => $reworkVarianGrouped->keys()->values()->all(),
            'values' => $reworkVarianGrouped->values()->all(),
        ];

        $fgTrendChart = $this->buildTrendPayload($fgRows, 'fg', $dateFrom, $dateTo);

        $fgProdGrouped = $fgRows
            ->groupBy('barang_nm')
            ->map(fn ($g) => round((float) $g->sum('karton_qty'), 2))
            ->sortDesc();

        $fgProdChart = [
            'labels' => $fgProdGrouped->keys()->values()->all(),
            'values' => $fgProdGrouped->values()->all(),
        ];

        return view('approval.produksi.index', compact(
            'perusahaans',
            'pabrik',
            'selectedPerusahaan',
            'tab',
            'preset',
            'dateFrom',
            'dateTo',
            'wipRows',
            'wipKpi',
            'wipTrendChart',
            'wipLiniChart',
            'wipLiniList',
            'fgRows',
            'fgKpi',
            'fgTrendChart',
            'fgProdChart',
            'reworkRows',
            'reworkKpi',
            'reworkTrendChart',
            'reworkProdChart'
        ));
    }

    /**
     * Auto-Granularity untuk grafik tren:
     * <= 45 hari -> Harian | 46-120 hari -> Mingguan | > 120 hari -> Bulanan
     */
    private function buildTrendPayload($rows, string $type, string $dateFrom, string $dateTo): array
    {
        $dated = $rows->filter(fn ($r) => !empty($r['tgl_iso']));
        if ($dated->isEmpty()) {
            return [
                'granularity' => 'DAY',
                'mode_badge'  => 'Harian',
                'unit_label'  => 'hari aktif',
                'unit_short'  => 'hari',
                'labels'      => [],
                'dates_full'  => [],
                'dates_fmt'   => [],
                'output'      => [],
                'berko'       => [],
                'input'       => [],
                'waste'       => [],
                'karton'      => [],
                'pcs'         => [],
                'terima'      => [],
                'batches'     => [],
                'docs'        => [],
            ];
        }

        $minIso = $dated->min('tgl_iso');
        $maxIso = $dated->max('tgl_iso');
        $spanStart = $dateFrom !== '' ? min($dateFrom, $minIso) : $minIso;
        $spanEnd = $dateTo !== '' ? max($dateTo, $maxIso) : $maxIso;
        $spanDays = Carbon::parse($spanStart)->diffInDays(Carbon::parse($spanEnd));

        if ($spanDays > 45) {
            $granularity = 'MONTH';
            $modeBadge = 'Bulanan';
            $unitLabel = 'bulan aktif';
            $unitShort = 'bulan';
            $grouped = $dated->groupBy(fn ($r) => substr($r['tgl_iso'], 0, 7))->sortKeys();
        } else {
            $granularity = 'DAY';
            $modeBadge = 'Harian';
            $unitLabel = 'hari aktif';
            $unitShort = 'hari';
            $grouped = $dated->groupBy('tgl_iso')->sortKeys();
        }

        $labels = [];
        $datesFull = [];
        $datesFmt = [];

        foreach ($grouped as $key => $grp) {
            if ($granularity === 'MONTH') {
                $dt = Carbon::parse($key . '-01');
                $labels[] = $dt->translatedFormat('M y');
                $datesFull[] = $dt->translatedFormat('F Y');
                $datesFmt[] = '/' . $dt->format('m/Y');
            } elseif ($granularity === 'WEEK') {
                $firstIso = $grp->min('tgl_iso');
                $dt = Carbon::parse($firstIso);
                $wkStart = $dt->copy()->startOfWeek();
                $wkEnd = $dt->copy()->endOfWeek();
                $labels[] = 'Mg ' . $dt->format('W');
                $datesFull[] = 'Minggu ke-' . $dt->format('W') . ' (' . $wkStart->translatedFormat('d M') . ' – ' . $wkEnd->translatedFormat('d M Y') . ')';
                $datesFmt[] = '/' . $dt->format('m/Y');
            } else {
                $dt = Carbon::parse($key);
                $labels[] = $dt->format('d M');
                $datesFull[] = $dt->translatedFormat('l, d F Y');
                $datesFmt[] = $dt->format('d/m/Y');
            }
        }

        $base = [
            'granularity' => $granularity,
            'mode_badge'  => $modeBadge,
            'unit_label'  => $unitLabel,
            'unit_short'  => $unitShort,
            'labels'      => $labels,
            'dates_full'  => $datesFull,
            'dates_fmt'   => $datesFmt,
            'batches'     => $grouped->map(fn ($g) => $g->count())->values()->all(),
            'docs'        => $grouped->map(fn ($g) => $g->pluck('no')->take(3)->implode(', ') . ($g->count() > 3 ? ' +' . ($g->count() - 3) : ''))->values()->all(),
        ];

        if ($type === 'wip') {
            $base['output'] = $grouped->map(fn ($g) => round((float) $g->sum('output_kg'), 2))->values()->all();
            $base['berko'] = $grouped->map(fn ($g) => round((float) $g->sum('berko_kg'), 2))->values()->all();
            $base['input'] = $grouped->map(fn ($g) => round((float) $g->sum('input_kg'), 2))->values()->all();
        } elseif ($type === 'rework') {
            $base['output'] = $grouped->map(fn ($g) => round((float) $g->sum('output_kg'), 2))->values()->all();
            $base['waste'] = $grouped->map(fn ($g) => round((float) $g->sum('waste_kg'), 2))->values()->all();
        } else {
            $base['karton'] = $grouped->map(fn ($g) => round((float) $g->sum('karton_qty'), 2))->values()->all();
            $base['pcs'] = $grouped->map(fn ($g) => round((float) $g->sum('pcs_qty'), 0))->values()->all();
            $base['terima'] = $grouped->map(fn ($g) => round((float) $g->filter(fn ($r) => $r['terima_karton'] !== null)->sum('terima_karton'), 2))->values()->all();
        }

        return $base;
    }

    /**
     * Portal Pimpinan: Detail Hasil Produksi WIP (Read-Only, lengkap hingga verifikasi terima gudang)
     */
    public function showWip(Request $request, int $id): View
    {
        abort_unless($request->user()->canApprovePo(), 403);

        $hdr = DB::table('dat_produksi_hdr as h')
            ->leftJoin('mst_gudang as g', 'g.gudang_id', '=', 'h.gudang_id')
            ->leftJoin('dat_pakai_hdr as pk', 'pk.pakai_id', '=', 'h.pakai_id')
            ->where('h.produksi_id', $id)
            ->where('h.deleted_st', false)
            ->select([
                'h.*',
                'g.gudang_cd',
                'g.gudang_nm',
                'pk.pakai_no',
                'pk.pakai_tgl',
            ])
            ->first();

        abort_if(!$hdr, 404);

        $outputs = DB::table('dat_produksi_dtl as d')
            ->leftJoin('mst_barang as b', 'b.barang_id', '=', 'd.barang_id')
            ->where('d.produksi_id', $id)
            ->where('d.deleted_st', false)
            ->orderBy('d.output_id')
            ->select([
                'd.*',
                'b.barang_cd',
                'b.barang_nm',
                'b.grade_cd as barang_grade_cd',
            ])
            ->get();

        // Resolve user names for created_by, verif_by & atasan_reviewed_by
        $userIds = collect([$hdr->created_by])
            ->merge($outputs->pluck('verif_by'))
            ->merge($outputs->pluck('atasan_reviewed_by'))
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $userMap = !empty($userIds)
            ? DB::table('users')->whereIn('id', $userIds)->pluck('name', 'id')->all()
            : [];

        $resolveUser = function ($val) use ($userMap) {
            if ($val === null || $val === '') return '-';
            if (is_numeric($val) && isset($userMap[(int) $val])) return $userMap[(int) $val];
            return (string) $val;
        };

        $creatorName = $resolveUser($hdr->created_by);

        $totalSetor = (float) ($hdr->total_wip_qty ?? 0);
        if ($totalSetor <= 0 && $outputs->isNotEmpty()) {
            $totalSetor = (float) $outputs->sum('qty_kg');
        }
        $inputKg = (float) ($hdr->singkong_qty ?? 0);
        $kulitanKg = (float) ($hdr->kulitan_qty ?? 0);
        $kupasanKg = (float) ($hdr->kupasan_qty ?? 0);
        $berkoKg = (float) ($hdr->total_berko_qty ?? 0);

        $effectiveKulitKg = $kulitanKg > 0 ? $kulitanKg : $inputKg;
        $effectiveKupasKg = ($kupasanKg > 0 && ($effectiveKulitKg <= 0 || abs($kupasanKg - ($effectiveKulitKg * 0.711)) <= 1.0))
            ? $kupasanKg
            : ($effectiveKulitKg > 0 ? round($effectiveKulitKg * 0.711, 4) : 0);

        $rendemenKulit = $effectiveKulitKg > 0 ? round(($totalSetor / $effectiveKulitKg) * 100, 2) : (float) ($hdr->rendemen_persen ?? 0);
        $rendemenKupas = $effectiveKupasKg > 0 ? round(($totalSetor / $effectiveKupasKg) * 100, 2) : $rendemenKulit;

        $verifiedRows = $outputs->filter(fn ($d) => in_array(strtoupper((string) $d->verif_status), ['VERIFIED', 'TERVERIFIKASI'], true));
        $revisiRows = $outputs->filter(fn ($d) => strtoupper((string) $d->verif_status) === 'REVISI');

        $overallVerif = 'MENUNGGU';
        if ($revisiRows->isNotEmpty()) {
            $overallVerif = 'REVISI';
        } elseif ($outputs->isNotEmpty() && $verifiedRows->count() === $outputs->count()) {
            $overallVerif = 'TERVERIFIKASI';
        }

        $mappedOutputs = $outputs->map(function ($d) use ($totalSetor, $resolveUser) {
            $qtyKg = (float) ($d->qty_kg ?? 0);
            $qtyHasil = (float) ($d->qty_hasil ?? 0);
            $satuan = strtoupper(trim((string) ($d->satuan_cd ?: 'KG')));
            $isNonKg = ($satuan !== 'KG' && $qtyHasil > 0);

            $qtyTerimaRaw = $d->qty_terima_gudang !== null ? (float) $d->qty_terima_gudang : null;
            $qtyTerimaKg = null;
            if ($qtyTerimaRaw !== null) {
                $qtyTerimaKg = $isNonKg
                    ? round($qtyTerimaRaw * ($qtyKg / $qtyHasil), 2)
                    : $qtyTerimaRaw;
            }

            $selisihRaw = $d->selisih_qty !== null
                ? (float) $d->selisih_qty
                : ($qtyTerimaRaw !== null ? round($qtyTerimaRaw - ($isNonKg ? $qtyHasil : $qtyKg), 2) : null);

            $selisihKg = $qtyTerimaKg !== null ? round($qtyTerimaKg - $qtyKg, 2) : null;

            $rawV = strtoupper((string) ($d->verif_status ?: 'PENDING'));
            $verifStatus = in_array($rawV, ['VERIFIED', 'TERVERIFIKASI'], true)
                ? 'TERVERIFIKASI'
                : ($rawV === 'REVISI' ? 'REVISI' : 'MENUNGGU');

            $grade = $this->resolveOutputGrade(
                $d->grade_cd ?? null,
                $d->barang_grade_cd ?? null,
                $d->kategori_output ?? null,
                $d->barang_nm ?? null
            );

            return [
                'barang_cd'       => (string) ($d->barang_cd ?: '-'),
                'barang_nm'       => (string) ($d->barang_nm ?: '-'),
                'kategori'        => (string) ($d->kategori_output ?: 'WIP'),
                'grade'           => $grade,
                'batch_no'        => (string) ($d->batch_no ?: '-'),
                'satuan'          => $satuan,
                'is_non_kg'       => $isNonKg,
                'qty_hasil'       => $qtyHasil,
                'qty_setor'       => $qtyKg,
                'qty_terima_raw'  => $qtyTerimaRaw,
                'qty_terima'      => $qtyTerimaKg,
                'selisih_raw'     => $selisihRaw,
                'selisih'         => $selisihKg,
                'porsi'           => $totalSetor > 0 ? round(($qtyKg / $totalSetor) * 100, 1) : 0.0,
                'verif_status'    => $verifStatus,
                'verif_by'        => $resolveUser($d->verif_by),
                'verif_at'        => $d->verif_at ? Carbon::parse($d->verif_at)->format('d/m/Y H:i') : null,
                'verif_catatan'   => (string) ($d->verif_catatan ?: ''),
                'atasan_reviewed' => (bool) ($d->atasan_reviewed_st ?? false),
                'atasan_by'       => $resolveUser($d->atasan_reviewed_by ?? null),
                'atasan_at'       => !empty($d->atasan_reviewed_at) ? Carbon::parse($d->atasan_reviewed_at)->format('d/m/Y H:i') : null,
                'atasan_catatan'  => (string) ($d->atasan_catatan ?? ''),
            ];
        })->values();

        $totalTerimaGudang = (float) $mappedOutputs->filter(fn ($m) => $m['qty_terima'] !== null)->sum('qty_terima');
        $hasAnyTerima = $mappedOutputs->contains(fn ($m) => $m['qty_terima'] !== null);
        $totalSelisih = $hasAnyTerima ? round($totalTerimaGudang - $totalSetor, 2) : 0.0;

        $materials = collect();
        if (!empty($hdr->pakai_id)) {
            $materials = DB::table('dat_pakai_dtl as pd')
                ->leftJoin('mst_barang as b', 'b.barang_id', '=', 'pd.barang_id')
                ->leftJoin('mst_satuan as s', 's.satuan_id', '=', 'b.satuan_dasar_id')
                ->where('pd.pakai_id', $hdr->pakai_id)
                ->where('pd.deleted_st', false)
                ->orderBy('pd.pakaidtl_id')
                ->select([
                    'b.barang_cd',
                    'b.barang_nm',
                    'pd.batch_no',
                    'pd.qty_keluar',
                    'pd.keterangan_txt',
                    's.satuan_cd',
                ])
                ->get();
        }

        $hasKulitMat = false;
        $hasKupasMat = false;
        foreach ($materials as $m) {
            $mNm = strtoupper((string) ($m->barang_nm ?? ''));
            $mCd = strtoupper((string) ($m->barang_cd ?? ''));
            if (str_contains($mNm, 'SINGKONG') || str_starts_with($mCd, 'BB-SK') || str_starts_with($mCd, 'BRG-RAW')) {
                if (str_contains($mNm, 'KUPAS') || $mCd === 'BB-SK001') {
                    $hasKupasMat = true;
                } else {
                    $hasKulitMat = true;
                }
            }
        }
        if ($hasKulitMat && $hasKupasMat) {
            $singkongTipe = 'CAMPUR';
        } elseif ($hasKupasMat) {
            $singkongTipe = 'KUPAS';
        } elseif ($hasKulitMat) {
            $singkongTipe = 'KULIT';
        } else {
            $isCampurFb = $kulitanKg > 0 && $kupasanKg > 0 && $inputKg > 0 && abs($inputKg - $kulitanKg) > 0.5 && abs($inputKg - $kupasanKg) > 0.5;
            $singkongTipe = $isCampurFb ? 'CAMPUR' : ($kupasanKg > 0 && abs($inputKg - $kupasanKg) < 0.1 ? 'KUPAS' : 'KULIT');
        }

        $isRework = $this->isReworkHeader($hdr->produksi_no ?? null, $hdr->lini_produksi ?? null);
        $kw2SetorKg = (float) $mappedOutputs->where('grade', 'KW2')->sum('qty_setor');

        return view('approval.produksi.show-wip', compact(
            'hdr',
            'isRework',
            'kw2SetorKg',
            'creatorName',
            'totalSetor',
            'inputKg',
            'kulitanKg',
            'berkoKg',
            'rendemenKupas',
            'rendemenKulit',
            'singkongTipe',
            'overallVerif',
            'totalTerimaGudang',
            'hasAnyTerima',
            'totalSelisih',
            'mappedOutputs',
            'materials'
        ));
    }

    /**
     * Portal Pimpinan: Detail Hasil Pengemasan FG (Read-Only, lengkap hingga verifikasi terima gudang & konsumsi bahan)
     */
    public function showFg(Request $request, int $id): View
    {
        abort_unless($request->user()->canApprovePo(), 403);

        $hdr = DB::table('dat_packaging_hdr as p')
            ->leftJoin('mst_gudang as g', 'g.gudang_id', '=', 'p.gudang_id')
            ->leftJoin('mst_gudang as ga', 'ga.gudang_id', '=', 'p.gudang_asal_id')
            ->leftJoin('mst_barang as b', 'b.barang_id', '=', 'p.barang_jadi_id')
            ->leftJoin('dat_produksi_hdr as prd', 'prd.produksi_id', '=', 'p.produksi_id')
            ->leftJoin('dat_pakai_hdr as pk', 'pk.pakai_id', '=', 'p.pakai_id')
            ->where('p.pack_id', $id)
            ->where('p.deleted_st', false)
            ->select([
                'p.*',
                'g.gudang_cd',
                'g.gudang_nm',
                'ga.gudang_nm as gudang_asal_nm',
                'b.barang_cd',
                'b.barang_nm',
                'b.grade_cd as barang_grade_cd',
                'prd.produksi_no as spk_no',
                'prd.produksi_tgl as spk_tgl',
                'pk.pakai_no',
            ])
            ->first();

        abort_if(!$hdr, 404);

        $materials = DB::table('dat_packaging_dtl as d')
            ->leftJoin('mst_barang as b', 'b.barang_id', '=', 'd.barang_id')
            ->where('d.pack_id', $id)
            ->where('d.deleted_st', false)
            ->orderBy('d.packdtl_id')
            ->select([
                'd.kategori_bahan',
                'd.batch_no',
                'd.qty_aktual',
                'd.satuan_cd',
                'b.barang_cd',
                'b.barang_nm',
                'b.grade_cd as barang_grade_cd',
            ])
            ->get();

        $userIds = collect([$hdr->created_by, $hdr->verif_by, $hdr->atasan_reviewed_by ?? null])
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $userMap = !empty($userIds)
            ? DB::table('users')->whereIn('id', $userIds)->pluck('name', 'id')->all()
            : [];

        $resolveUser = function ($val) use ($userMap) {
            if ($val === null || $val === '') return '-';
            if (is_numeric($val) && isset($userMap[(int) $val])) return $userMap[(int) $val];
            return (string) $val;
        };

        $creatorName = $resolveUser($hdr->created_by);
        $verifByName = $resolveUser($hdr->verif_by);
        $atasanReviewed = (bool) ($hdr->atasan_reviewed_st ?? false);
        $atasanByName = $resolveUser($hdr->atasan_reviewed_by ?? null);
        $atasanAtFmt = !empty($hdr->atasan_reviewed_at) ? Carbon::parse($hdr->atasan_reviewed_at)->format('d/m/Y H:i') : null;
        $atasanCatatan = (string) ($hdr->atasan_catatan ?? '');

        $rawV = strtoupper((string) ($hdr->verif_status ?: 'PENDING'));
        $verifStatus = in_array($rawV, ['VERIFIED', 'TERVERIFIKASI'], true)
            ? 'TERVERIFIKASI'
            : ($rawV === 'REVISI' ? 'REVISI' : 'MENUNGGU');

        $setorKtn = (float) ($hdr->hasil_karton_qty ?? 0);
        $setorPcs = (float) ($hdr->hasil_pcs_qty ?? 0);
        $terimaKtn = $hdr->qty_terima_gudang !== null ? (float) $hdr->qty_terima_gudang : null;
        $selisihKtn = $terimaKtn !== null ? round($terimaKtn - $setorKtn, 2) : (float) ($hdr->selisih_karton ?? 0);

        return view('approval.produksi.show-fg', compact(
            'hdr',
            'materials',
            'creatorName',
            'verifByName',
            'atasanReviewed',
            'atasanByName',
            'atasanAtFmt',
            'atasanCatatan',
            'verifStatus',
            'setorKtn',
            'setorPcs',
            'terimaKtn',
            'selisihKtn'
        ));
    }

    private function isReworkHeader(?string $produksiNo, ?string $liniProduksi): bool
    {
        $no = strtoupper(trim((string) $produksiNo));
        $lini = strtoupper(trim((string) $liniProduksi));

        return str_starts_with($no, 'RWK-')
            || str_contains($lini, 'SORTIR')
            || str_contains($lini, 'REWORK');
    }

    private function resolveOutputGrade(?string $dtlGrade, ?string $barangGrade, ?string $kategoriOutput, ?string $barangNm): string
    {
        $rawGrade = strtoupper(trim((string) $dtlGrade));
        $masterGrade = strtoupper(trim((string) $barangGrade));
        $kat = strtoupper(trim((string) $kategoriOutput));
        $nm = strtoupper(trim((string) $barangNm));

        if ($rawGrade === 'AFKIR' || $kat === 'AFKIR') {
            return 'AFKIR';
        }
        if ($rawGrade === 'HOLD' || $kat === 'HOLD') {
            return 'HOLD';
        }
        if (
            $rawGrade === 'KW2'
            || $masterGrade === 'KW2'
            || $kat === 'KW2'
            || str_contains($nm, 'KW 2')
            || str_contains($nm, 'KW2')
        ) {
            return 'KW2';
        }

        return 'RILIS';
    }
}

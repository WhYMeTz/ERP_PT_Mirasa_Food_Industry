<?php

namespace App\Services\Penjualan;

use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstCustomer;
use App\Models\Penjualan\DatFakturHdr;
use App\Models\Penjualan\DatSoDtl;
use App\Models\Penjualan\DatSoHdr;
use App\Models\Penjualan\DatSoReturHdr;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanPenjualanService
{
    /**
     * Resolusi rentang tanggal dari request atau preset standar
     */
    public function resolveDateRange(?string $preset, ?string $startDate, ?string $endDate): array
    {
        $now = now();
        Carbon::setLocale('id');
        $now = $now->locale('id');
        $preset = $preset ?: 'this_month';

        switch ($preset) {
            case 'today':
                $start = $now->toDateString();
                $end = $now->toDateString();
                $label = 'Hari Ini (' . $now->translatedFormat('d F Y') . ')';
                break;

            case 'yesterday':
                $yesterday = $now->copy()->subDay();
                $start = $yesterday->toDateString();
                $end = $yesterday->toDateString();
                $label = 'Kemarin (' . $yesterday->translatedFormat('d F Y') . ')';
                break;

            case 'this_week':
                $start = $now->copy()->startOfWeek()->toDateString();
                $end = $now->copy()->endOfWeek()->toDateString();
                $label = 'Minggu Ini (' . Carbon::parse($start)->locale('id')->translatedFormat('d M') . ' - ' . Carbon::parse($end)->locale('id')->translatedFormat('d M Y') . ')';
                break;

            case 'last_month':
                $last = $now->copy()->subMonth();
                $start = $last->startOfMonth()->toDateString();
                $end = $last->endOfMonth()->toDateString();
                $label = 'Bulan Lalu (' . $last->translatedFormat('F Y') . ')';
                break;

            case 'this_quarter':
                $start = $now->copy()->firstOfQuarter()->toDateString();
                $end = $now->copy()->lastOfQuarter()->toDateString();
                $label = 'Kuartal Ini (Q' . $now->quarter . ' ' . $now->year . ')';
                break;

            case 'this_year':
                $start = $now->copy()->startOfYear()->toDateString();
                $end = $now->copy()->endOfYear()->toDateString();
                $label = 'Tahun Ini (' . $now->year . ')';
                break;

            case 'all':
                $start = '2020-01-01';
                $end = '2035-12-31';
                $label = 'Semua Periode Transaksi';
                break;

            case 'custom':
                $start = $startDate ?: $now->copy()->startOfMonth()->toDateString();
                $end = $endDate ?: $now->copy()->endOfMonth()->toDateString();
                $label = Carbon::parse($start)->locale('id')->translatedFormat('d M Y') . ' - ' . Carbon::parse($end)->locale('id')->translatedFormat('d M Y');
                break;

            case 'this_month':
            default:
                $preset = 'this_month';
                $start = $now->copy()->startOfMonth()->toDateString();
                $end = $now->copy()->endOfMonth()->toDateString();
                $label = 'Bulan Ini (' . $now->translatedFormat('F Y') . ')';
                break;
        }

        return [
            'preset'     => $preset,
            'start_date' => $start,
            'end_date'   => $end,
            'label'      => $label,
        ];
    }

    /**
     * Helper klasifikasi 3 saluran penjualan resmi:
     * - 'BAHAN_PENOLONG' (/JBP/, PBP-, PENJUALAN BAHAN PENOLONG)
     * - 'DIRECT'         (/PJL/, DIR-, PENJUALAN LANGSUNG)
     * - 'PO'             (PO Penjualan Langganan B2B reguler)
     */
    public function detectOrderChannel(object $so): string
    {
        $soNo = strtoupper((string) ($so->so_no ?? ''));
        $custPo = strtoupper((string) ($so->customer_po_no ?? ''));

        if (str_contains($soNo, '/JBP/') || str_starts_with($soNo, 'PBP-') || str_starts_with($custPo, 'PENJUALAN BAHAN PENOLONG')) {
            return 'BAHAN_PENOLONG';
        }
        if (str_contains($soNo, '/PJL/') || str_starts_with($soNo, 'DIR-') || str_starts_with($custPo, 'PENJUALAN LANGSUNG')) {
            return 'DIRECT';
        }

        return 'PO';
    }

    /**
     * Terapkan filter saluran pada Eloquent / Query Builder.
     */
    protected function applyChannelFilter($query, ?string $channel, string $prefix = ''): void
    {
        $soNoCol = $prefix ? "{$prefix}.so_no" : 'so_no';
        $poNoCol = $prefix ? "{$prefix}.customer_po_no" : 'customer_po_no';

        if ($channel === 'BAHAN_PENOLONG') {
            $query->where(function ($q) use ($soNoCol, $poNoCol) {
                $q->where($soNoCol, 'ilike', '%/JBP/%')
                  ->orWhere($soNoCol, 'ilike', 'PBP-%')
                  ->orWhere($poNoCol, 'ilike', 'PENJUALAN BAHAN PENOLONG%');
            });
        } elseif ($channel === 'DIRECT') {
            $query->where(function ($q) use ($soNoCol, $poNoCol) {
                $q->where($soNoCol, 'ilike', '%/PJL/%')
                  ->orWhere($soNoCol, 'ilike', 'DIR-%')
                  ->orWhere($poNoCol, 'ilike', 'PENJUALAN LANGSUNG%');
            });
        } elseif ($channel === 'PO') {
            $query->where($soNoCol, 'not ilike', '%/JBP/%')
                  ->where($soNoCol, 'not ilike', 'PBP-%')
                  ->where($soNoCol, 'not ilike', '%/PJL/%')
                  ->where($soNoCol, 'not ilike', 'DIR-%')
                  ->where(function ($q) use ($poNoCol) {
                      $q->whereNull($poNoCol)
                        ->orWhere(function ($sub) use ($poNoCol) {
                            $sub->where($poNoCol, 'not ilike', 'PENJUALAN LANGSUNG%')
                                ->where($poNoCol, 'not ilike', 'PENJUALAN BAHAN PENOLONG%');
                        });
                  });
        }
    }

    /**
     * Ringkasan Metrik Eksekutif Penjualan (Executive Summary)
     */
    public function getExecutiveMetrics(string $startDate, string $endDate, ?string $channel = null): array
    {
        $base = DatSoHdr::where('deleted_st', false)
            ->whereNotIn('status_cd', ['CANCELLED', 'REJECTED', 'PENDING_APPROVAL', 'REVISION', 'DRAFT'])
            ->whereDate('so_tgl', '>=', $startDate)
            ->whereDate('so_tgl', '<=', $endDate);

        $this->applyChannelFilter($base, $channel);

        $allOrders = (clone $base)->get();

        $totalOmzet = (float) $allOrders->sum('total_tagihan');
        $totalTransaksi = $allOrders->count();

        // Pisahkan 3 saluran: PO Langganan vs Penjualan Langsung vs Bahan Penolong & Bumbu
        $poOrders = $allOrders->filter(fn($so) => $this->detectOrderChannel($so) === 'PO');
        $directOrders = $allOrders->filter(fn($so) => $this->detectOrderChannel($so) === 'DIRECT');
        $bpOrders = $allOrders->filter(fn($so) => $this->detectOrderChannel($so) === 'BAHAN_PENOLONG');

        $poOmzet = (float) $poOrders->sum('total_tagihan');
        $poCount = $poOrders->count();

        $directOmzet = (float) $directOrders->sum('total_tagihan');
        $directCount = $directOrders->count();

        $bpOmzet = (float) $bpOrders->sum('total_tagihan');
        $bpCount = $bpOrders->count();

        $poPct = $totalOmzet > 0 ? round(($poOmzet / $totalOmzet) * 100, 1) : 0;
        $directPct = $totalOmzet > 0 ? round(($directOmzet / $totalOmzet) * 100, 1) : 0;
        $bpPct = $totalOmzet > 0 ? round(($bpOmzet / $totalOmzet) * 100, 1) : 0;

        // Total kuantitas barang terjual dari detail
        $soIds = $allOrders->pluck('so_id')->toArray();
        $totalQty = 0;
        if (!empty($soIds)) {
            $totalQty = (float) DatSoDtl::whereIn('so_id', $soIds)->sum('pesan_qty');
        }

        // Sisa Piutang Berjalan dari Faktur komersial terkait (exclude BATAL & TAK_TERTAGIH)
        $totalPiutang = 0;
        if (!empty($soIds)) {
            $totalPiutang = (float) DatFakturHdr::whereIn('so_id', $soIds)
                ->where('deleted_st', false)
                ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
                ->sum('sisa_piutang');
        }

        return [
            'total_omzet'     => $totalOmzet,
            'total_transaksi' => $totalTransaksi,
            'total_qty'       => $totalQty,
            'total_piutang'   => $totalPiutang,
            'po_omzet'        => $poOmzet,
            'po_count'        => $poCount,
            'po_pct'          => $poPct,
            'direct_omzet'    => $directOmzet,
            'direct_count'    => $directCount,
            'direct_pct'      => $directPct,
            'bp_omzet'        => $bpOmzet,
            'bp_count'        => $bpCount,
            'bp_pct'          => $bpPct,
        ];
    }

    /**
     * Helper paginasi untuk Collection (Tab Produk & Tab Pelanggan)
     */
    public function paginateCollection(Collection $items, int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $page = $page ?: (int) request()->input('page', 1);
        $page = max(1, $page);
        $sliced = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new ConcreteLengthAwarePaginator(
            $sliced,
            $items->count(),
            $perPage,
            $page,
            [
                'path'  => request()->url(),
                'query' => request()->query(),
            ]
        );
    }

    /**
     * Data Grafik Tren Omzet Penjualan (Harian untuk <= 45 hari, Bulanan untuk > 45 hari)
     */
    public function getSalesTrendChart(string $startDate, string $endDate, ?string $channel = null, string $preset = 'this_month'): array
    {
        $query = DatSoHdr::where('deleted_st', false)
            ->whereNotIn('status_cd', ['CANCELLED', 'REJECTED', 'PENDING_APPROVAL', 'REVISION', 'DRAFT'])
            ->whereDate('so_tgl', '>=', $startDate)
            ->whereDate('so_tgl', '<=', $endDate);

        $this->applyChannelFilter($query, $channel);

        $orders = $query->orderBy('so_tgl', 'asc')->get(['so_no', 'customer_po_no', 'so_tgl', 'total_tagihan']);

        $startCarbon = Carbon::parse($startDate);
        $endCarbon = Carbon::parse($endDate);
        $diffDays = $startCarbon->diffInDays($endCarbon);
        $isMonthly = $preset === 'all' || $diffDays > 45;

        $buckets = [];
        foreach ($orders as $so) {
            $dt = Carbon::parse($so->so_tgl);
            $key = $isMonthly ? $dt->format('Y-m') : $dt->format('Y-m-d');
            $label = $isMonthly ? $dt->translatedFormat('M Y') : $dt->translatedFormat('d M');

            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'label'  => $label,
                    'po'     => 0.0,
                    'direct' => 0.0,
                    'bp'     => 0.0,
                    'total'  => 0.0,
                ];
            }

            $val = (float) $so->total_tagihan;
            $ch = $this->detectOrderChannel($so);
            if ($ch === 'PO') {
                $buckets[$key]['po'] += $val;
            } elseif ($ch === 'DIRECT') {
                $buckets[$key]['direct'] += $val;
            } else {
                $buckets[$key]['bp'] += $val;
            }
            $buckets[$key]['total'] += $val;
        }

        ksort($buckets);

        return [
            'granularity' => $isMonthly ? 'Bulanan' : 'Harian',
            'labels'      => array_values(array_map(fn($b) => $b['label'], $buckets)),
            'po'          => array_values(array_map(fn($b) => round($b['po'], 2), $buckets)),
            'direct'      => array_values(array_map(fn($b) => round($b['direct'], 2), $buckets)),
            'bp'          => array_values(array_map(fn($b) => round($b['bp'], 2), $buckets)),
            'total'       => array_values(array_map(fn($b) => round($b['total'], 2), $buckets)),
        ];
    }

    /**
     * Rekapitulasi Penjualan Menurut Produk (Sales by Product)
     */
    public function getSalesByProduct(
        string $startDate,
        string $endDate,
        ?string $channel = null,
        ?string $search = null,
        ?string $kategori = null
    ): Collection {
        $query = DB::table('dat_so_dtl as dtl')
            ->join('dat_so_hdr as hdr', 'hdr.so_id', '=', 'dtl.so_id')
            ->join('mst_barang as brg', 'brg.barang_id', '=', 'dtl.barang_id')
            ->leftJoin('mst_satuan as stn', 'stn.satuan_id', '=', 'brg.satuan_dasar_id')
            ->leftJoin('mst_jenis_barang as jns', 'jns.jenis_barang_id', '=', 'brg.jenis_barang_id')
            ->where('hdr.deleted_st', false)
            ->whereNotIn('hdr.status_cd', ['CANCELLED', 'REJECTED', 'PENDING_APPROVAL', 'REVISION', 'DRAFT'])
            ->whereDate('hdr.so_tgl', '>=', $startDate)
            ->whereDate('hdr.so_tgl', '<=', $endDate);

        $this->applyChannelFilter($query, $channel, 'hdr');

        if (!empty($kategori)) {
            $query->whereRaw("COALESCE(jns.jenis_barang_nm, 'Barang Jadi') = ?", [$kategori]);
        }

        if (!empty($search)) {
            $searchTrim = trim($search);
            $query->where(function ($q) use ($searchTrim) {
                $q->where('brg.barang_nm', 'ilike', "%{$searchTrim}%")
                  ->orWhere('brg.barang_cd', 'ilike', "%{$searchTrim}%")
                  ->orWhere('jns.jenis_barang_nm', 'ilike', "%{$searchTrim}%");
            });
        }

        $results = $query->select(
            'brg.barang_id',
            'brg.barang_cd',
            'brg.barang_nm',
            'brg.harga_beli_standar',
            DB::raw("COALESCE(stn.satuan_nm, stn.satuan_cd, 'Unit') as satuan_nm"),
            DB::raw("COALESCE(jns.jenis_barang_nm, 'Barang Jadi') as jenis_barang_nm"),
            DB::raw("SUM(dtl.pesan_qty) as total_qty"),
            DB::raw("AVG(dtl.harga_satuan) as avg_harga"),
            DB::raw("SUM(dtl.subtotal_tagihan) as total_omzet"),
            DB::raw("COUNT(DISTINCT hdr.so_id) as frekuensi_pesanan")
        )
        ->groupBy('brg.barang_id', 'brg.barang_cd', 'brg.barang_nm', 'brg.harga_beli_standar', 'stn.satuan_nm', 'stn.satuan_cd', 'jns.jenis_barang_nm')
        ->orderByDesc('total_omzet')
        ->get();

        $barangIds = $results->pluck('barang_id')->filter()->unique()->values()->all();

        // Lookup HPP secara batch (tanpa N+1)
        $hppPackagingMap = [];
        $hppBatchMap = [];
        if (!empty($barangIds)) {
            $packRows = DB::table('dat_packaging_hdr')
                ->select('barang_jadi_id', 'hpp_per_karton')
                ->whereIn('barang_jadi_id', $barangIds)
                ->where('deleted_st', false)
                ->where('status_cd', 'POSTED')
                ->where('is_hpp_final', true)
                ->where('hpp_per_karton', '>', 0)
                ->orderByDesc('pack_tgl')
                ->orderByDesc('pack_id')
                ->get();

            foreach ($packRows as $pr) {
                $bId = (int) $pr->barang_jadi_id;
                if (!isset($hppPackagingMap[$bId])) {
                    $hppPackagingMap[$bId] = (float) $pr->hpp_per_karton;
                }
            }

            $missingIds = array_values(array_diff(array_map('intval', $barangIds), array_keys($hppPackagingMap)));
            if (!empty($missingIds)) {
                $batchRows = DB::table('dat_stok_batch')
                    ->select('barang_id', 'harga_satuan')
                    ->whereIn('barang_id', $missingIds)
                    ->where('deleted_st', false)
                    ->where('harga_satuan', '>', 0)
                    ->orderByDesc('stok_id')
                    ->get();

                foreach ($batchRows as $br) {
                    $bId = (int) $br->barang_id;
                    if (!isset($hppBatchMap[$bId])) {
                        $hppBatchMap[$bId] = (float) $br->harga_satuan;
                    }
                }
            }
        }

        $totalAllOmzet = (float) $results->sum('total_omzet');

        return $results->map(function ($row) use ($totalAllOmzet, $hppPackagingMap, $hppBatchMap) {
            $omzet = (float) $row->total_omzet;
            $qty = (float) $row->total_qty;
            $bId = (int) $row->barang_id;

            if (isset($hppPackagingMap[$bId])) {
                $hppSatuan = $hppPackagingMap[$bId];
                $hppSource = 'HPP Kemas';
            } elseif (isset($hppBatchMap[$bId])) {
                $hppSatuan = $hppBatchMap[$bId];
                $hppSource = 'Stok Batch';
            } elseif ((float) ($row->harga_beli_standar ?? 0) > 0) {
                $hppSatuan = (float) $row->harga_beli_standar;
                $hppSource = 'Master Beli';
            } else {
                $hppSatuan = 0.0;
                $hppSource = 'Belum Ada HPP';
            }

            $hasHpp = $hppSatuan > 0;
            $totalHpp = $hasHpp ? round($hppSatuan * $qty, 2) : 0.0;
            $labaKotor = $hasHpp ? round($omzet - $totalHpp, 2) : null;
            $marginPct = ($hasHpp && $omzet > 0) ? round(($labaKotor / $omzet) * 100, 1) : null;

            $row->hpp_satuan = $hppSatuan;
            $row->hpp_source = $hppSource;
            $row->has_hpp = $hasHpp;
            $row->total_hpp = $totalHpp;
            $row->laba_kotor = $labaKotor;
            $row->margin_pct = $marginPct;
            $row->kontribusi_pct = $totalAllOmzet > 0 ? round(($omzet / $totalAllOmzet) * 100, 1) : 0;
            return $row;
        });
    }

    /**
     * Rekapitulasi Penjualan Menurut Pelanggan (Sales by Customer)
     * Menggunakan subquery piutang per so_id agar SUM(hdr.total_tagihan) tidak pernah tergandakan.
     */
    public function getSalesByCustomer(
        string $startDate,
        string $endDate,
        ?string $channel = null,
        ?string $search = null,
        ?string $klasifikasi = null
    ): Collection {
        $fakturSub = DB::table('dat_faktur_hdr')
            ->select('so_id', DB::raw('SUM(sisa_piutang) as sisa_piutang_so'))
            ->where('deleted_st', false)
            ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
            ->groupBy('so_id');

        $query = DB::table('dat_so_hdr as hdr')
            ->leftJoin('mst_customer as cust', 'cust.customer_id', '=', 'hdr.customer_id')
            ->leftJoinSub($fakturSub, 'fkt', function ($join) {
                $join->on('fkt.so_id', '=', 'hdr.so_id');
            })
            ->where('hdr.deleted_st', false)
            ->whereNotIn('hdr.status_cd', ['CANCELLED', 'REJECTED', 'PENDING_APPROVAL', 'REVISION', 'DRAFT'])
            ->whereDate('hdr.so_tgl', '>=', $startDate)
            ->whereDate('hdr.so_tgl', '<=', $endDate);

        $this->applyChannelFilter($query, $channel, 'hdr');

        if (!empty($klasifikasi)) {
            $query->whereRaw("COALESCE(cust.klasifikasi, 'UMUM') = ?", [$klasifikasi]);
        }

        if (!empty($search)) {
            $searchTrim = trim($search);
            $query->where(function ($q) use ($searchTrim) {
                $q->where('cust.customer_nm', 'ilike', "%{$searchTrim}%")
                  ->orWhere('cust.customer_cd', 'ilike', "%{$searchTrim}%")
                  ->orWhere('cust.klasifikasi', 'ilike', "%{$searchTrim}%");
            });
        }

        $results = $query->select(
            DB::raw("COALESCE(cust.customer_id, 0) as customer_id"),
            DB::raw("COALESCE(cust.customer_cd, 'CUST-CASH') as customer_cd"),
            DB::raw("COALESCE(cust.customer_nm, 'Pembeli Tunai / Kasir') as customer_nm"),
            DB::raw("COALESCE(cust.klasifikasi, 'UMUM') as klasifikasi"),
            DB::raw("COUNT(DISTINCT hdr.so_id) as total_transaksi"),
            DB::raw("SUM(hdr.total_tagihan) as total_omzet"),
            DB::raw("COALESCE(SUM(fkt.sisa_piutang_so), 0) as total_sisa_piutang")
        )
        ->groupBy('cust.customer_id', 'cust.customer_cd', 'cust.customer_nm', 'cust.klasifikasi')
        ->orderByDesc('total_omzet')
        ->get();

        $totalAllOmzet = (float) $results->sum('total_omzet');

        return $results->map(function ($row) use ($totalAllOmzet) {
            $omzet = (float) $row->total_omzet;
            $row->kontribusi_pct = $totalAllOmzet > 0 ? round(($omzet / $totalAllOmzet) * 100, 1) : 0;
            return $row;
        });
    }

    /**
     * Query dasar Buku Transaksi Penjualan (dipakai bersama oleh paginasi & export Excel)
     */
    protected function buildTransactionLedgerQuery(
        string $startDate,
        string $endDate,
        ?string $channel = null,
        ?string $search = null,
        ?string $paymentStatus = null
    ) {
        $query = DatSoHdr::with([
            'customer',
            'details.barang.satuanDasar',
            'pengeluaran',
            'faktur'
        ])
        ->where('deleted_st', false)
        ->whereNotIn('status_cd', ['CANCELLED', 'REJECTED', 'PENDING_APPROVAL', 'REVISION', 'DRAFT'])
        ->whereDate('so_tgl', '>=', $startDate)
        ->whereDate('so_tgl', '<=', $endDate);

        $this->applyChannelFilter($query, $channel);

        if (!empty($paymentStatus)) {
            $st = strtoupper(trim($paymentStatus));
            if ($st === 'LUNAS') {
                $query->where(function ($q) {
                    $q->where('so_no', 'ilike', '%/PJL/%')
                      ->orWhere('so_no', 'ilike', 'DIR-%')
                      ->orWhere('so_no', 'ilike', '%/JBP/%')
                      ->orWhere('so_no', 'ilike', 'PBP-%')
                      ->orWhere('customer_po_no', 'ilike', 'PENJUALAN LANGSUNG%')
                      ->orWhere('customer_po_no', 'ilike', 'PENJUALAN BAHAN PENOLONG%')
                      ->orWhereHas('faktur', fn($f) => $f->where('deleted_st', false)->where('status_pembayaran', 'LUNAS'));
                });
            } elseif ($st === 'PIUTANG') {
                $query->whereHas('faktur', function ($f) {
                    $f->where('deleted_st', false)
                      ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
                      ->where('sisa_piutang', '>', 0);
                });
            } elseif ($st === 'TAK_TERTAGIH') {
                $query->whereHas('faktur', fn($f) => $f->where('deleted_st', false)->where('status_pembayaran', 'TAK_TERTAGIH'));
            } elseif ($st === 'BELUM_DITAGIH') {
                $this->applyChannelFilter($query, 'PO');
                $query->whereDoesntHave('faktur', fn($f) => $f->where('deleted_st', false)->where('status_pembayaran', '!=', 'BATAL'));
            }
        }

        if (!empty($search)) {
            $searchTrim = trim($search);
            $query->where(function ($q) use ($searchTrim) {
                $q->where('so_no', 'ilike', "%{$searchTrim}%")
                  ->orWhere('faktur_no', 'ilike', "%{$searchTrim}%")
                  ->orWhere('surat_jalan_no', 'ilike', "%{$searchTrim}%")
                  ->orWhere('customer_po_no', 'ilike', "%{$searchTrim}%")
                  ->orWhereHas('customer', function ($c) use ($searchTrim) {
                      $c->where('customer_nm', 'ilike', "%{$searchTrim}%")
                        ->orWhere('customer_cd', 'ilike', "%{$searchTrim}%");
                  });
            });
        }

        return $query->orderBy('so_tgl', 'desc')->orderBy('so_id', 'desc');
    }

    /**
     * Daftar Buku Transaksi Penjualan Lengkap (Sales Transaction Ledger) berpaginasi
     */
    public function getTransactionLedger(
        string $startDate,
        string $endDate,
        ?string $channel = null,
        ?string $search = null,
        int $perPage = 15,
        ?string $paymentStatus = null
    ): LengthAwarePaginator {
        return $this->buildTransactionLedgerQuery($startDate, $endDate, $channel, $search, $paymentStatus)
            ->paginate($perPage);
    }

    /**
     * Daftar seluruh transaksi tanpa paginasi untuk Export Excel
     */
    public function getTransactionsForExport(
        string $startDate,
        string $endDate,
        ?string $channel = null,
        ?string $search = null,
        ?string $paymentStatus = null
    ): Collection {
        return $this->buildTransactionLedgerQuery($startDate, $endDate, $channel, $search, $paymentStatus)->get();
    }

    /**
     * Query builder Retur Penjualan aktif dalam periode & saluran terpilih (Portal Atasan)
     */
    protected function buildReturReportQuery(
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $channel = null,
        ?string $search = null,
        ?string $tindakan = null,
        ?string $reviewStatus = null
    ) {
        $query = DatSoReturHdr::with(['order', 'customer', 'gudang', 'details.barang.satuanDasar'])
            ->where('deleted_st', false)
            ->where('status_cd', 'CONFIRMED')
            ->when(!empty($startDate), fn ($q) => $q->whereDate('retur_tgl', '>=', $startDate))
            ->when(!empty($endDate), fn ($q) => $q->whereDate('retur_tgl', '<=', $endDate));

        if (!empty($channel)) {
            $query->whereHas('order', function ($oq) use ($channel) {
                $this->applyChannelFilter($oq, $channel);
            });
        }

        if (!empty($tindakan)) {
            $tdk = strtoupper(trim($tindakan));
            if ($tdk === 'DIMUSNAHKAN') {
                $query->where('total_qty_dimusnahkan', '>', 0);
            } elseif ($tdk === 'MASUK_STOK') {
                $query->where('total_qty_masuk_persediaan', '>', 0);
            } else {
                $query->where('tindakan_cd', $tdk);
            }
        }

        if (!empty($reviewStatus)) {
            $rv = strtoupper(trim($reviewStatus));
            if ($rv === 'UNREVIEWED') {
                $query->whereRaw('COALESCE(atasan_reviewed_st, false) = false');
            } elseif ($rv === 'REVIEWED') {
                $query->where('atasan_reviewed_st', true);
            }
        }

        if (!empty($search)) {
            $searchTrim = trim($search);
            $query->where(function ($q) use ($searchTrim) {
                $q->where('retur_no', 'ilike', "%{$searchTrim}%")
                  ->orWhere('alasan_txt', 'ilike', "%{$searchTrim}%")
                  ->orWhereHas('order', fn ($oq) => $oq->where('so_no', 'ilike', "%{$searchTrim}%"))
                  ->orWhereHas('customer', function ($cq) use ($searchTrim) {
                      $cq->where('customer_nm', 'ilike', "%{$searchTrim}%")
                         ->orWhere('customer_cd', 'ilike', "%{$searchTrim}%");
                  })
                  ->orWhereHas('details.barang', fn ($bq) => $bq->where('barang_nm', 'ilike', "%{$searchTrim}%"));
            });
        }

        return $query
            ->orderByRaw('COALESCE(atasan_reviewed_st, false) ASC')
            ->orderByDesc('retur_tgl')
            ->orderByDesc('retur_id');
    }

    /**
     * Ringkasan KPI & Dampak Finansial Retur Penjualan untuk Portal Atasan
     */
    public function getReturSummary(?string $startDate = null, ?string $endDate = null, ?string $channel = null): array
    {
        $rows = $this->buildReturReportQuery($startDate, $endDate, $channel)->get();

        $nilaiMusnah = 0.0;
        foreach ($rows as $row) {
            foreach ($row->details as $dtl) {
                $qtyM = (float) ($dtl->qty_dimusnahkan ?? 0);
                if ($qtyM > 0) {
                    $nilaiMusnah += $qtyM * (float) ($dtl->harga_satuan ?? 0);
                }
            }
        }

        $refundRows = $rows->where('tindakan_cd', 'REFUND_TUNAI');
        $allUnreviewed = DatSoReturHdr::where('deleted_st', false)
            ->where('status_cd', 'CONFIRMED')
            ->whereRaw('COALESCE(atasan_reviewed_st, false) = false')
            ->count();

        return [
            'total_docs'           => $rows->count(),
            'total_nilai'          => (float) $rows->sum('total_nilai'),
            'total_qty'            => (float) $rows->sum('total_qty'),
            'total_qty_masuk'      => (float) $rows->sum('total_qty_masuk_persediaan'),
            'total_qty_musnah'     => (float) $rows->sum('total_qty_dimusnahkan'),
            'nilai_musnah'         => round($nilaiMusnah, 2),
            'total_refund'         => (float) $refundRows->sum('total_nilai'),
            'refund_pending_count' => $refundRows->filter(fn ($r) => strtoupper((string) $r->refund_status) !== 'SETTLED')->count(),
            'refund_settled_count' => $refundRows->filter(fn ($r) => strtoupper((string) $r->refund_status) === 'SETTLED')->count(),
            'total_potong_tagihan' => (float) $rows->where('tindakan_cd', 'POTONG_TAGIHAN')->sum('total_nilai'),
            'total_replace'        => (float) $rows->where('tindakan_cd', 'TUKAR_GULING')->sum('total_nilai'),
            'unreviewed_count'     => $rows->filter(fn ($r) => !$r->atasan_reviewed_st)->count(),
            'all_unreviewed_count' => $allUnreviewed,
        ];
    }

    /**
     * Daftar Dokumen Retur Penjualan berpaginasi untuk Portal Atasan
     */
    public function getReturReportList(
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $channel = null,
        ?string $search = null,
        int $perPage = 15,
        ?string $tindakan = null,
        ?string $reviewStatus = null
    ): LengthAwarePaginator {
        return $this->buildReturReportQuery($startDate, $endDate, $channel, $search, $tindakan, $reviewStatus)
            ->paginate($perPage);
    }
}

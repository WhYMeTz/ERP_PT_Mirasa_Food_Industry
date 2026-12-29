<?php

namespace App\Http\Controllers\Produksi;

use App\Exports\Produksi\RekapHppPackagingExport;
use App\Http\Controllers\Controller;
use App\Models\Akuntansi\MstCoa;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\Produksi\DatPackagingHdr;
use App\Models\Produksi\DatProduksiHdr;
use App\Services\Akuntansi\PengaturanJurnalService;
use App\Services\Produksi\PackagingService;
use App\Services\Produksi\TarifKemasanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PackagingController extends Controller
{
    public function __construct(
        protected PackagingService $packagingService,
        protected \App\Services\Produksi\LaporanKemasOperatorService $operatorService,
        protected TarifKemasanService $tarifKemasanService,
        protected PengaturanJurnalService $pengaturanJurnalService
    ) {}

    /**
     * Halaman index daftar riwayat Pengemasan Barang Jadi (Packaging & HPP).
     */
    public function index(Request $request): View
    {
        $activeTab = strtolower((string) $request->input('tab', 'riwayat'));
        if (!in_array($activeTab, ['riwayat', 'floor_stock'], true)) {
            $activeTab = 'riwayat';
        }

        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrikFilter = MstGudang::resolveRequestedEntityFilter($request->input('pabrik', 'ALL'), $entitasOptions, true);

        $filters = [
            'search'         => $request->input('search'),
            'pabrik'         => $pabrikFilter,
            'pack_tgl'       => $request->input('pack_tgl'),
            'tgl_dari'       => $request->input('tgl_dari'),
            'tgl_sampai'     => $request->input('tgl_sampai'),
            'barang_jadi_id' => $request->input('barang_jadi_id'),
            'status_cd'      => $request->input('status_cd'),
        ];

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }
        $dataList = $this->packagingService->getAllPaginated($perPage, $filters);
        $metrics = $this->packagingService->getMetrics($filters);
        $statusCounts = $this->packagingService->getStatusCounts($filters);
        $floorStockBadgeCount = $this->packagingService->getFloorStockBadgeCount($pabrikFilter);

        $saldoStatus = strtoupper(trim((string) $request->input('saldo_status', '')));
        $effectiveSaldoFilter = $saldoStatus === 'ALL' ? '' : ($saldoStatus === 'HABIS' ? 'HABIS' : 'ADA');
        $floorStockData = $activeTab === 'floor_stock'
            ? $this->packagingService->getFloorStockSummary(
                $filters['search'] ?? null,
                $effectiveSaldoFilter,
                $pabrikFilter,
                $filters['tgl_dari'] ?? null,
                $filters['tgl_sampai'] ?? null
            )
            : null;

        // Ambil daftar barang jadi aktif untuk filter (Khusus FG)
        $barangJadiList = MstBarang::active()
            ->whereHas('jenisBarang', fn($q) => $q->where('jenis_barang_cd', 'FG'))
            ->orderBy('barang_nm')
            ->get(['barang_id', 'barang_cd', 'barang_nm']);

        return view('produksi.packaging.index', compact(
            'activeTab',
            'dataList',
            'metrics',
            'statusCounts',
            'floorStockBadgeCount',
            'floorStockData',
            'saldoStatus',
            'filters',
            'entitasOptions',
            'pabrikFilter',
            'barangJadiList',
            'perPage'
        ));
    }

    /**
     * Halaman penuh Kartu Floor Stock Ruang Kemas (Ledger Bahan Kemas/Bumbu & Sisa Pack FG)
     * dengan filter rentang tanggal, tipe mutasi, pencarian dokumen, dan paginasi server-side.
     */
    public function floorStockLedger(Request $request): View
    {
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrikFilter = MstGudang::resolveRequestedEntityFilter($request->input('pabrik', 'ALL'), $entitasOptions, true);

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $ledgerData = $this->packagingService->getFloorStockLedger([
            'jenis'      => $request->input('jenis', 'material'),
            'barang_id'  => $request->input('barang_id'),
            'batch_no'   => $request->input('batch_no'),
            'pabrik'     => $pabrikFilter,
            'tgl_dari'   => $request->input('tgl_dari'),
            'tgl_sampai' => $request->input('tgl_sampai'),
            'arah'       => $request->input('arah'),
            'search'     => $request->input('search'),
            'sort_dir'   => $request->input('sort_dir', 'desc'),
        ], $perPage);

        return view('produksi.packaging.floor_stock_ledger', array_merge($ledgerData, [
            'perPage'        => $perPage,
            'entitasOptions' => $entitasOptions,
            'pabrikFilter'   => $pabrikFilter,
        ]));
    }

    /**
     * Halaman web office: Riwayat Hasil Catatan dari Operator Packaging Lapangan
     */
    public function catatanOperator(Request $request): View
    {
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrikFilter = MstGudang::resolveRequestedEntityFilter($request->input('pabrik', 'ALL'), $entitasOptions, true);

        $filters = [
            'search'         => $request->input('search'),
            'pabrik'         => $pabrikFilter,
            'tgl_kemas'      => $request->input('tgl_kemas'),
            'shift'          => $request->input('shift'),
            'status_cd'      => $request->input('status_cd'),
            'barang_jadi_id' => $request->input('barang_jadi_id'),
        ];

        $dataList = $this->operatorService->getLaporanListPaginated($filters, 15);
        $metrics = $this->operatorService->getMetrics($filters);
        $unprocessedCount = $metrics['menunggu_office'] ?? 0;

        $barangJadiList = MstBarang::active()
            ->whereHas('jenisBarang', fn($q) => $q->where('jenis_barang_cd', 'FG'))
            ->orderBy('barang_nm')
            ->get(['barang_id', 'barang_cd', 'barang_nm']);

        return view('produksi.packaging.catatan_operator.index', compact(
            'dataList',
            'metrics',
            'filters',
            'entitasOptions',
            'pabrikFilter',
            'barangJadiList',
            'unprocessedCount'
        ));
    }

    /**
     * Detail Lembar Bukti Laporan Catatan Operator Lapangan (Web Office)
     */
    public function showCatatanOperator(int $id): View
    {
        $laporan = $this->operatorService->getById($id);

        return view('produksi.packaging.catatan_operator.show', compact('laporan'));
    }

    /**
     * Form tambah pencatatan pengemasan baru (Smart Backflush BOM - Satu Pintu Input).
     */
    public function create(Request $request): View
    {
        $user = auth()->user();
        $gudangList = $user ? $user->getAllowedGudangList() : MstGudang::active()->get();

        $selectedLaporan = null;
        if ($request->has('laporan_id')) {
            try {
                $selectedLaporan = $this->operatorService->getById((int) $request->input('laporan_id'));
            } catch (Exception) {
                $selectedLaporan = null;
            }
        }

        // Ambil daftar barang jadi untuk dropdown target kemas (Khusus Finished Goods / FG, bukan WIP/Curah)
        $barangJadiList = MstBarang::with(['satuanDasar', 'jenisBarang'])
            ->active()
            ->whereHas('jenisBarang', fn($q) => $q->where('jenis_barang_cd', 'FG'))
            ->orderBy('barang_nm')
            ->get();

        // Ambil standar tarif lakban per gram langsung dari Master Barang (LKB-GR01) atau fallback acuan pabrik
        $lakbanGramBarang = MstBarang::where('barang_cd', 'LKB-GR01')->first();
        $tarifLakbanDefault = $lakbanGramBarang && (float)$lakbanGramBarang->harga_beli_standar > 0 
            ? (float)$lakbanGramBarang->harga_beli_standar 
            : 36.70;

        // Ambil daftar barang kemasan, bumbu, penolong & curah untuk komponen manual / tambahan
        $kemasanBarangList = MstBarang::active()
            ->with(['satuanDasar', 'jenisBarang'])
            ->where(function ($q) {
                $q->whereHas('jenisBarang', fn($j) => $j->whereIn('jenis_barang_cd', ['PACK', 'BP', 'BUMBU', 'WIP', 'SUPP']))
                  ->orWhere('barang_nm', 'ILIKE', '%KARTON%')
                  ->orWhere('barang_nm', 'ILIKE', '%ROLL%')
                  ->orWhere('barang_nm', 'ILIKE', '%LAKBAN%')
                  ->orWhere('barang_nm', 'ILIKE', '%PLASTIK%')
                  ->orWhere('barang_nm', 'ILIKE', '%RAFIA%')
                  ->orWhere('barang_nm', 'ILIKE', '%SARUNG TANGAN%')
                  ->orWhere('barang_nm', 'ILIKE', '%BERKO%')
                  ->orWhere('barang_nm', 'ILIKE', '%EXP%')
                  ->orWhere('barang_cd', 'ILIKE', '%EXP%')
                  ->orWhere('barang_nm', 'ILIKE', '%KADALUARSA%')
                  ->orWhere('barang_nm', 'ILIKE', '%LABEL%')
                  ->orWhere('barang_nm', 'ILIKE', '%STIKER%')
                  ->orWhere('barang_nm', 'ILIKE', '%TALI%')
                  ->orWhere('barang_nm', 'ILIKE', '%BAL%');
            })
            ->orderBy('barang_nm')
            ->get()
            ->map(function ($b) {
                $cd = strtoupper($b->jenisBarang->jenis_barang_cd ?? '');
                $nm = strtoupper($b->barang_nm ?? '');

                if ($cd === 'WIP' || str_contains($nm, 'BERKO') || str_contains($nm, 'CURAH')) {
                    $kategori = 'WIP';
                    $kategoriLabel = 'Keripik Curah (WIP)';
                } elseif (str_contains($nm, 'BUMBU') || $cd === 'BUMBU') {
                    $kategori = 'BUMBU';
                    $kategoriLabel = 'Bumbu & Perasa';
                } elseif (str_contains($nm, 'KARTON') || str_contains($nm, 'ROLL') || str_contains($nm, 'LAKBAN') || str_contains($nm, 'PLASTIK') || $cd === 'PACK') {
                    $kategori = 'KEMASAN';
                    $kategoriLabel = 'Bahan Kemasan';
                } else {
                    $kategori = 'LAIN';
                    $kategoriLabel = 'Bahan Penolong / Lainnya';
                }

                // Single Source of Truth: Prioritaskan harga beli standar dari Master Katalog Barang
                $hargaStandar = (float) ($b->harga_beli_standar ?? 0);

                // Safety Fallback Guard: Jika harga di master barang masih 0/kosong, gunakan acuan benchmark pabrik
                if ($hargaStandar <= 0) {
                    if (str_contains($nm, 'KARTON') && (str_contains($nm, 'MAKSI') || str_contains($nm, 'MX') || str_contains($nm, 'MK'))) {
                        $hargaStandar = 1322.60;
                    } elseif (str_contains($nm, 'KARTON')) {
                        $hargaStandar = 1338.90;
                    } elseif (str_contains($nm, 'BUMBU') || str_contains($nm, 'BALADO')) {
                        $hargaStandar = 38499.00;
                    } elseif (str_contains($nm, 'ROLL') && (str_contains($nm, 'MAKSI') || str_contains($nm, 'MX') || str_contains($nm, 'MK'))) {
                        $hargaStandar = 364427.00;
                    } elseif (str_contains($nm, 'ROLL') || str_contains($nm, 'PLASTIK')) {
                        $hargaStandar = 364830.00;
                    } elseif (str_contains($nm, 'LAKBAN')) {
                        $satuan = strtoupper($b->satuanDasar?->satuan_cd ?? '');
                        $hargaStandar = in_array($satuan, ['GR', 'GRAM', 'G']) ? 36.70 : 45880.00;
                    } elseif (str_contains($nm, 'EXP') || str_contains($nm, 'KERTAS')) {
                        $hargaStandar = 250.00;
                    } elseif (str_contains($nm, 'BERKO')) {
                        $hargaStandar = 10000.00;
                    } elseif ($kategori === 'WIP') {
                        $hargaStandar = 25500.00;
                    }
                }

                // Karton Bekas/Puteran/Rusak Rp 0 (karena beban dibebankan penuh saat baru)
                if ($b->isKartonBekas() || $b->isKartonRusak() || str_contains($nm, 'MANUAL')) {
                    $hargaStandar = 0.00;
                }

                return [
                    'barang_id'      => $b->barang_id,
                    'barang_cd'      => $b->barang_cd,
                    'barang_nm'      => $b->barang_nm,
                    'satuan_cd'      => $b->satuanDasar?->satuan_cd ?? 'PCS',
                    'satuan_nm'      => $b->satuanDasar?->satuan_nm ?? 'Pcs',
                    'harga_standar'  => $hargaStandar,
                    'kategori'       => $kategori,
                    'kategori_label' => $kategoriLabel,
                ];
            });

        // Ambil daftar dokumen HPP Produksi (WIP) aktif untuk opsi sinkronisasi HPP curah - Prioritas FIFO
        $produksiList = DatProduksiHdr::with(['details.barang.satuanDasar'])
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->where('produksi_tgl', '>=', now()->subDays(60)->toDateString())
            ->orderBy('produksi_tgl', 'asc')
            ->orderBy('produksi_id', 'asc')
            ->get();

        // Hitung pemakaian dan sisa kuantitas WIP per produksi & barang_id agar stok yang habis terkunci otomatis
        foreach ($produksiList as $p) {
            $totalPackedWip = \App\Models\Produksi\DatPackagingDtl::whereHas('header', function ($q) use ($p) {
                $q->where('deleted_st', false)
                  ->where('status_cd', '!=', 'VOID')
                  ->where('produksi_id', $p->produksi_id);
            })->where('kategori_bahan', 'WIP')
              ->selectRaw('barang_id, SUM(qty_aktual) as total_pakai')
              ->groupBy('barang_id')
              ->pluck('total_pakai', 'barang_id')
              ->toArray();

            foreach ($p->details as $dtl) {
                $used = (float) ($totalPackedWip[$dtl->barang_id] ?? 0);
                $initial = (float) ($dtl->qty_kg > 0 ? $dtl->qty_kg : $dtl->qty_hasil);
                $dtl->sisa_wip_kg = max(0, round($initial - $used, 2));
                $dtl->is_wip_habis = ($dtl->sisa_wip_kg <= 0.05);
            }
        }

        $tarifs = $this->tarifKemasanService->getAllTarif();

        // 1. Varian Output WIP Hasil Masak Dapur (Hanya yang masih memiliki sisa stok / belum habis terkemas)
        // Diurutkan secara FIFO (First-In First-Out: tanggal masak terlama & output_id ASC)
        $wipList = \App\Models\Produksi\DatProduksiDtl::with(['produksi.gudang', 'barang.satuanDasar'])
            ->where('deleted_st', false)
            ->whereHas('produksi', function ($q) {
                $q->where('deleted_st', false)
                  ->where('status_cd', '!=', 'VOID');
            })
            ->where('qty_kg', '>', 0)
            ->get()
            ->filter(function ($wip) {
                $totalPacked = (float) \App\Models\Produksi\DatPackagingDtl::whereHas('header', function ($q) use ($wip) {
                    $q->where('deleted_st', false)
                      ->where('status_cd', '!=', 'VOID')
                      ->where('produksi_id', $wip->produksi_id);
                })->where('kategori_bahan', 'WIP')
                  ->where('barang_id', $wip->barang_id)
                  ->sum('qty_aktual');

                $wip->sisa_qty_kg = max(0, round((float)$wip->qty_kg - $totalPacked, 2));
                return $wip->sisa_qty_kg > 0.05;
            })
            ->sortBy(function ($wip) {
                $tgl = $wip->produksi?->produksi_tgl ? $wip->produksi->produksi_tgl->format('Y-m-d') : '9999-99-99';
                return $tgl . '_' . str_pad($wip->output_id, 10, '0', STR_PAD_LEFT);
            })
            ->values();

        // Tandai batch tertua (FIFO Prioritas) per (entitas, varian barang curah) agar tidak bentrok antar perusahaan
        $firstWipByEntityBarang = [];
        foreach ($wipList as $wip) {
            $wipEntityCd = MstGudang::resolveRecordFilterCode($wip->produksi?->lokasi_pabrik, $wip->produksi?->gudang);
            $wip->entity_cd = $wipEntityCd;
            $wip->target_gudang_id = MstGudang::resolveEntityPrimaryGudangId($wipEntityCd, $gudangList);
            $fifoKey = $wipEntityCd . ':' . $wip->barang_id;
            if (!isset($firstWipByEntityBarang[$fifoKey])) {
                $firstWipByEntityBarang[$fifoKey] = $wip;
                $wip->is_fifo_oldest = true;
            } else {
                $wip->is_fifo_oldest = false;
            }
            $oldest = $firstWipByEntityBarang[$fifoKey];
            $wip->oldest_output_id = $oldest->output_id;
            $wip->oldest_batch_str = $oldest->batch_no ?: ($oldest->produksi?->batch_wip_no ?: ($oldest->produksi?->produksi_tgl ? $oldest->produksi->produksi_tgl->format('d m Y') : '-'));
            $wip->oldest_sisa_qty = (float) ($oldest->sisa_qty_kg ?? $oldest->qty_kg);
        }

        // Daftar unik jenis keripik curah / berko yang memiliki stok siap kemas
        $wipBarangList = $wipList->unique('barang_id')->values();

        // 2. Karyawan (Operator & Leader Kemas)
        $karyawanList = \App\Models\MasterData\MstKaryawan::where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('karyawan_nm')
            ->get();

        $bumbuList = MstBarang::where(function ($q) {
                $q->where('barang_nm', 'ILIKE', '%bumbu%')
                  ->orWhere('barang_nm', 'ILIKE', '%seasoning%')
                  ->orWhere('barang_nm', 'ILIKE', '%perasa%')
                  ->orWhere('barang_cd', 'ILIKE', 'BBL%')
                  ->orWhere('barang_cd', 'ILIKE', 'BBQ%')
                  ->orWhere('barang_cd', 'ILIKE', 'BCL%')
                  ->orWhere('barang_cd', 'ILIKE', 'BCS%')
                  ->orWhere('barang_cd', 'ILIKE', 'BSS%');
            })
            ->whereHas('jenisBarang', fn($q) => $q->whereNotIn('jenis_barang_cd', ['FG', 'WIP', 'BB', 'RAW']))
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('barang_nm')
            ->get();

        $plastikList = MstBarang::where(function ($q) {
                $q->where('barang_nm', 'ILIKE', '%plastik%')
                  ->orWhere('barang_nm', 'ILIKE', '%roll%')
                  ->orWhere('barang_nm', 'ILIKE', '%kemas%')
                  ->orWhere('barang_nm', 'ILIKE', '%pouch%');
            })
            ->whereHas('jenisBarang', fn($q) => $q->whereNotIn('jenis_barang_cd', ['FG', 'WIP', 'BB', 'RAW']))
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('barang_nm')
            ->get();

        $kartonList = MstBarang::where(function ($q) {
                $q->where('barang_nm', 'ILIKE', '%karton%')
                  ->orWhere('barang_nm', 'ILIKE', '%dus%')
                  ->orWhere('barang_nm', 'ILIKE', '%box%');
            })
            ->whereHas('jenisBarang', fn($q) => $q->whereNotIn('jenis_barang_cd', ['FG', 'WIP', 'BB', 'RAW']))
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('barang_nm')
            ->get();

        $lakbanList = MstBarang::with('satuanDasar')
            ->where(function ($q) {
                $q->where('barang_nm', 'ILIKE', '%lakban%')
                  ->orWhere('barang_nm', 'ILIKE', '%selotip%')
                  ->orWhere('barang_nm', 'ILIKE', '%tape%')
                  ->orWhere('barang_cd', 'ILIKE', 'LKB%');
            })
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('barang_nm')
            ->get();

        $expiredList = MstBarang::with('satuanDasar')
            ->where(function ($q) {
                $q->where('barang_nm', 'ILIKE', '%exp%')
                  ->orWhere('barang_nm', 'ILIKE', '%kadaluarsa%')
                  ->orWhere('barang_cd', 'ILIKE', '%exp%');
            })
            ->where('barang_nm', 'NOT ILIKE', '%export%')
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('barang_nm')
            ->get();

        $kemasanLainList = MstBarang::with('satuanDasar')
            ->where(function ($q) {
                $q->where('barang_nm', 'ILIKE', '%bal%')
                  ->orWhere('barang_nm', 'ILIKE', '%rafia%')
                  ->orWhere('barang_nm', 'ILIKE', '%tali%')
                  ->orWhere('barang_nm', 'ILIKE', '%label%')
                  ->orWhere('barang_nm', 'ILIKE', '%stiker%')
                  ->orWhere('barang_nm', 'ILIKE', '%sarung tangan%')
                  ->orWhere('barang_nm', 'ILIKE', '%plastik%')
                  ->orWhere('barang_nm', 'ILIKE', '%klip%');
            })
            ->where('barang_nm', 'NOT ILIKE', '%bumbu%')
            ->where('barang_nm', 'NOT ILIKE', '%lakban%')
            ->where('barang_nm', 'NOT ILIKE', '%karton%')
            ->where('barang_nm', 'NOT ILIKE', '%keripik%')
            ->whereHas('jenisBarang', fn($q) => $q->whereNotIn('jenis_barang_cd', ['FG', 'WIP', 'BB', 'RAW']))
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('barang_nm')
            ->get();

        $kartonPuteran = MstBarang::findBySirkularRole('KARTON_BEKAS');
        $kartonBaru = MstBarang::findBySirkularRole('KARTON_BARU', 'KIF00G-BP1');
        $kartonReject = MstBarang::findBySirkularRole('KARTON_RUSAK', 'KMS-KTN-REJ');
        $stokKartonPuteran = $kartonPuteran ? (float) \App\Models\Gudang\DatStokBatch::where('barang_id', $kartonPuteran->barang_id)->where('deleted_st', false)->sum('sisa_qty') : 0;
        $stokKartonBaru = $kartonBaru ? (float) \App\Models\Gudang\DatStokBatch::where('barang_id', $kartonBaru->barang_id)->where('deleted_st', false)->sum('sisa_qty') : 0;
        $stokKartonReject = $kartonReject ? (float) \App\Models\Gudang\DatStokBatch::where('barang_id', $kartonReject->barang_id)->where('deleted_st', false)->sum('sisa_qty') : 0;

        // Peta Informasi Batch Aktif (FIFO) & Sisa Stok Fisik Seluruh Kemasan
        $allPkgBarangIds = collect()
            ->merge($bumbuList->pluck('barang_id'))
            ->merge($plastikList->pluck('barang_id'))
            ->merge($kartonList->pluck('barang_id'))
            ->merge($lakbanList->pluck('barang_id'))
            ->merge($expiredList->pluck('barang_id'))
            ->merge($kemasanLainList->pluck('barang_id'))
            ->when($kartonPuteran, fn($c) => $c->push($kartonPuteran->barang_id))
            ->when($kartonBaru, fn($c) => $c->push($kartonBaru->barang_id))
            ->unique()
            ->filter();

        $allActiveBatches = \App\Models\Gudang\DatStokBatch::with('gudang')
            ->whereIn('barang_id', $allPkgBarangIds)
            ->where('deleted_st', false)
            ->where('sisa_qty', '>', 0)
            ->orderBy('created_at', 'asc')
            ->get(['barang_id', 'batch_no', 'sisa_qty', 'gudang_id']);

        // 1. Peta batch & sisa stok per [gudang_id][barang_id]
        $stokBatchByGudang = [];
        foreach ($allActiveBatches->groupBy('gudang_id') as $gId => $gBatches) {
            foreach ($gBatches->groupBy('barang_id') as $bId => $bGroup) {
                $first = $bGroup->first();
                $stokBatchByGudang[$gId][$bId] = [
                    'batch_no'  => $first?->batch_no ?? '-',
                    'sisa_qty'  => (float) $bGroup->sum('sisa_qty'),
                    'gudang_nm' => $first?->gudang?->gudang_nm ?? '',
                ];
            }
        }

        // 2. Stok Karton per Gudang
        $stokKartonPuteranByGudang = [];
        $stokKartonBaruByGudang = [];
        $stokKartonRejectByGudang = [];

        foreach ($gudangList as $g) {
            $gId = $g->gudang_id;
            $stokKartonPuteranByGudang[$gId] = $kartonPuteran ? (float) \App\Models\Gudang\DatStokBatch::where('barang_id', $kartonPuteran->barang_id)->where('gudang_id', $gId)->where('deleted_st', false)->sum('sisa_qty') : 0;
            $stokKartonBaruByGudang[$gId] = $kartonBaru ? (float) \App\Models\Gudang\DatStokBatch::where('barang_id', $kartonBaru->barang_id)->where('gudang_id', $gId)->where('deleted_st', false)->sum('sisa_qty') : 0;
            $stokKartonRejectByGudang[$gId] = $kartonReject ? (float) \App\Models\Gudang\DatStokBatch::where('barang_id', $kartonReject->barang_id)->where('gudang_id', $gId)->where('deleted_st', false)->sum('sisa_qty') : 0;
        }

        // 3. Fallback peta global untuk inisialisasi awal
        $batchInfoMap = [];
        foreach ($allActiveBatches->groupBy('barang_id') as $bId => $batchGroup) {
            $firstBatch = $batchGroup->first();
            $batchInfoMap[$bId] = [
                'batch_no'  => $firstBatch?->batch_no ?? '-',
                'sisa_qty'  => (float) $batchGroup->sum('sisa_qty'),
                'gudang_nm' => $firstBatch?->gudang?->gudang_nm ?? 'Gudang Bahan Kemasan',
            ];
        }

        $defaultGudangId = null;
        if ($selectedLaporan && $selectedLaporan->produksi) {
            $lapEntity = MstGudang::resolveRecordFilterCode($selectedLaporan->produksi->lokasi_pabrik, $selectedLaporan->produksi->gudang);
            $defaultGudangId = MstGudang::resolveEntityPrimaryGudangId($lapEntity, $gudangList);
        }
        if (!$defaultGudangId) {
            $defaultGudangId = MstGudang::resolveEntityPrimaryGudangId('MFI', $gudangList);
        }

        $initialPackTgl = old('pack_tgl', $selectedLaporan?->laporan_tgl?->format('Y-m-d') ?? date('Y-m-d'));
        $initialLabor = app(\App\Services\Produksi\ProduksiService::class)->getLaborDataFromKaryawan($initialPackTgl, 'Langsung Packing');

        return view('produksi.packaging.create', compact(
            'gudangList',
            'defaultGudangId', 
            'barangJadiList', 
            'kemasanBarangList', 
            'produksiList', 
            'wipList',
            'wipBarangList', 
            'selectedLaporan', 
            'initialLabor',
            'tarifLakbanDefault', 
            'tarifs',
            'karyawanList',
            'bumbuList',
            'plastikList',
            'kartonList',
            'lakbanList',
            'expiredList',
            'kemasanLainList',
            'kartonPuteran',
            'kartonBaru',
            'kartonReject',
            'stokKartonPuteran',
            'stokKartonBaru',
            'stokKartonReject',
            'batchInfoMap',
            'stokBatchByGudang',
            'stokKartonPuteranByGudang',
            'stokKartonBaruByGudang',
            'stokKartonRejectByGudang'
        ));
    }

    /**
     * AJAX endpoint untuk mengambil detail tiket produksi (PRD) & dokumen kemasan gudang terkait.
     */
    public function ajaxProduksiDetails(Request $request): JsonResponse
    {
        $produksiId = (int) $request->input('produksi_id');
        if (!$produksiId) {
            return response()->json(['success' => false, 'message' => 'Tiket produksi wajib dipilih.'], 400);
        }

        $produksi = \App\Models\Produksi\DatProduksiHdr::with([
            'details.barang.satuanDasar',
            'pengeluaranKemasan.details.barang.satuanDasar'
        ])
            ->where('deleted_st', false)
            ->find($produksiId);

        if (!$produksi) {
            return response()->json(['success' => false, 'message' => 'Data tiket produksi tidak ditemukan.'], 404);
        }

        $barangIdReq = (int) $request->input('barang_id');

        // Cari master barang WIP (prioritaskan barang_id dari request, atau rincian detail pertama, atau KS BERKO)
        $wipBarang = null;
        $wipQty = 0;
        $wipHpp = (float) $produksi->hpp_per_kg;
        $batchTgl = $produksi->batch_wip_no 
            ?: ($produksi->produksi_tgl ? $produksi->produksi_tgl->format('d m Y') : date('d m Y'));

        if ($barangIdReq > 0) {
            $matchedDtl = $produksi->details->where('barang_id', $barangIdReq)->first();
            if ($matchedDtl) {
                $wipBarang = $matchedDtl->barang;
                $wipQty = (float) $matchedDtl->qty_kg;
                if ($matchedDtl->hpp_satuan > 0) $wipHpp = (float) $matchedDtl->hpp_satuan;
                if (!empty($matchedDtl->batch_no)) $batchTgl = $matchedDtl->batch_no;
            }
        }

        if (!$wipBarang && $produksi->details->isNotEmpty()) {
            $firstDtl = $produksi->details->first(fn($d) => (float)$d->qty_kg > 0) ?: $produksi->details->first();
            if ($firstDtl && $firstDtl->barang) {
                $wipBarang = $firstDtl->barang;
                $wipQty = (float) $firstDtl->qty_kg;
                if ($firstDtl->hpp_satuan > 0) $wipHpp = (float) $firstDtl->hpp_satuan;
                if (!empty($firstDtl->batch_no)) $batchTgl = $firstDtl->batch_no;
            }
        }

        if (!$wipBarang) {
            $wipBarang = MstBarang::with('satuanDasar')
                ->where('barang_nm', 'ILIKE', '%KS BERKO%')
                ->orWhere('barang_cd', 'WIP-BRK')
                ->first();
            $wipQty = (float) ($produksi->total_berko_qty > 0 ? $produksi->total_berko_qty : $produksi->berko_qty);
        }

        // Cari dokumen pemakaian gudang yang ditautkan ke produksi ini
        $linkedPakai = $produksi->pengeluaranKemasan()
            ->where('deleted_st', false)
            ->latest('pakai_id')
            ->first();

        $expDateStr = $produksi->exp_date 
            ? $produksi->exp_date->format('Y-m-d') 
            : ($produksi->produksi_tgl ? $produksi->produksi_tgl->copy()->addMonths(6)->format('Y-m-d') : date('Y-m-d', strtotime('+6 months')));

        $prodEntityCd = MstGudang::resolveRecordFilterCode($produksi->lokasi_pabrik, $produksi->gudang);
        $prodPrimaryGudangId = MstGudang::resolveEntityPrimaryGudangId($prodEntityCd);

        return response()->json([
            'success' => true,
            'data'    => [
                'produksi_id'      => $produksi->produksi_id,
                'produksi_no'      => $produksi->produksi_no,
                'produksi_tgl'     => $produksi->produksi_tgl?->format('Y-m-d'),
                'entity_cd'        => $prodEntityCd,
                'gudang_id'        => $prodPrimaryGudangId,
                'batch_wip_no'     => $batchTgl,
                'exp_date'         => $expDateStr,
                'total_berko_qty'  => $wipQty,
                'hpp_per_kg'       => $wipHpp,
                'berko_barang'     => $wipBarang ? [
                    'barang_id'  => $wipBarang->barang_id,
                    'barang_cd'  => $wipBarang->barang_cd,
                    'barang_nm'  => $wipBarang->barang_nm,
                    'satuan_cd'  => $wipBarang->satuanDasar?->satuan_cd ?? 'KG',
                ] : null,
                'linked_pakai_id'  => $linkedPakai?->pakai_id,
                'linked_pakai_no'  => $linkedPakai?->pakai_no,
            ]
        ]);
    }

    /**
     * AJAX endpoint untuk menarik rincian barang keluar dari dokumen pemakaian gudang (PKI/OUT).
     */
    public function ajaxPakaiDetails(Request $request): JsonResponse
    {
        $pakaiId = (int) $request->input('pakai_id');
        if (!$pakaiId) {
            return response()->json(['success' => false, 'message' => 'Dokumen gudang wajib dipilih.'], 400);
        }

        $pakai = \App\Models\Gudang\DatPakaiHdr::with(['details.barang.satuanDasar', 'details.barang.jenisBarang'])
            ->where('deleted_st', false)
            ->find($pakaiId);

        if (!$pakai) {
            return response()->json(['success' => false, 'message' => 'Data dokumen pemakaian gudang tidak ditemukan.'], 404);
        }

        if (!in_array($pakai->status_st, ['POSTED', 'DRAFT'])) {
            return response()->json([
                'success' => false,
                'message' => "Dokumen BPPB [{$pakai->pakai_no}] berstatus tidak valid (Status: {$pakai->status_st})."
            ], 422);
        }

        $items = [];
        foreach ($pakai->details as $dtl) {
            $b = $dtl->barang;
            if (!$b) continue;

            $jenisCd = strtoupper($b->jenisBarang?->jenis_barang_cd ?? '');
            $kategori = 'KEMASAN';
            if (in_array($jenisCd, ['BUMBU', 'BMB'])) {
                $kategori = 'BUMBU';
            } elseif (in_array($jenisCd, ['WIP', 'SETENGAH_JADI'])) {
                $kategori = 'WIP';
            }

            $items[] = [
                'barang_id'        => $b->barang_id,
                'barang_cd'        => $b->barang_cd,
                'barang_nm'        => $b->barang_nm,
                'satuan_cd'        => $b->satuanDasar?->satuan_cd ?? 'PCS',
                'kategori_bahan'   => $kategori,
                'is_wip'           => ($kategori === 'WIP'),
                'from_gudang'      => true,
                'qty_standar'      => (float) $dtl->qty_keluar,
                'qty_aktual'       => (float) $dtl->qty_keluar,
                'harga_satuan'     => (float) $dtl->harga_satuan,
                'subtotal_nilai'   => (float) ($dtl->total_harga > 0 ? $dtl->total_harga : ($dtl->qty_keluar * $dtl->harga_satuan)),
                'batch_no'         => $dtl->batch_no ?? '',
                'stok_tersedia'    => (float) $dtl->qty_keluar,
                'cukup_stok'       => true,
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'pakai_id'   => $pakai->pakai_id,
                'pakai_no'   => $pakai->pakai_no,
                'pakai_tgl'  => $pakai->pakai_tgl?->format('Y-m-d'),
                'items'      => $items,
            ]
        ]);
    }

    /**
     * AJAX endpoint untuk mengambil pratinjau resep BOM, tarikan stok WIP & estimasi HPP.
     */
    public function ajaxBomPreview(Request $request): JsonResponse
    {
        $barangJadiId = (int) $request->input('barang_jadi_id');
        $targetKartonQty = (float) $request->input('target_karton_qty', 100);
        $produksiId = (int) $request->input('produksi_id', 0);
        $gudangId = $request->filled('gudang_id') ? (int) $request->input('gudang_id') : null;

        if (!$barangJadiId) {
            return response()->json(['success' => false, 'message' => 'Barang jadi target wajib dipilih.'], 400);
        }

        if ($targetKartonQty <= 0) {
            $targetKartonQty = 1;
        }

        try {
            $preview = $this->packagingService->getBomPreview($barangJadiId, $targetKartonQty, $produksiId, $gudangId);
            return response()->json(['success' => true, 'data' => $preview]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * AJAX endpoint untuk mengecek saldo buffer sisa eceran (Pack) yang tersedia di ruang kemas.
     */
    public function ajaxBufferStatus(Request $request): JsonResponse
    {
        $barangJadiId = (int) $request->input('barang_jadi_id', 0);
        $gudangId = $request->filled('gudang_id') ? (int) $request->input('gudang_id') : null;
        if ($barangJadiId <= 0) {
            return response()->json(['success' => false, 'saldo_pack' => 0]);
        }

        $buffer = $this->packagingService->getAvailablePackBuffer($barangJadiId, $gudangId);

        return response()->json([
            'success'        => true,
            'saldo_pack'     => $buffer['saldo_pack'],
            'last_pack_no'   => $buffer['last_pack_no'],
            'last_pack_tgl'  => $buffer['last_pack_tgl'],
            'last_shift'     => $buffer['last_shift'],
            'last_sisa_qty'  => $buffer['last_sisa_qty'],
        ]);
    }

    /**
     * Menyimpan dokumen pengemasan baru, menghitung HPP, dan memutasi stok.
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Normalisasi tanggal kemas
        $packTgl = $request->input('pack_tgl') ?: $request->input('tgl_kemas', date('Y-m-d'));
        $request->merge(['pack_tgl' => $packTgl]);

        // 2. Normalisasi Gudang FG default jika kosong — ikuti entitas SPK produksi jika ada
        if (!$request->filled('gudang_id')) {
            $resolvedGdgId = null;
            $reqProdId = (int) $request->input('produksi_id', 0);
            if ($reqProdId <= 0 && is_array($request->input('wip_items'))) {
                foreach ($request->input('wip_items') as $wr) {
                    if (!empty($wr['produksi_id'])) {
                        $reqProdId = (int) $wr['produksi_id'];
                        break;
                    }
                    if (!empty($wr['output_id'])) {
                        $reqProdId = (int) (\App\Models\Produksi\DatProduksiDtl::where('output_id', (int) $wr['output_id'])->value('produksi_id') ?? 0);
                        if ($reqProdId > 0) break;
                    }
                }
            }
            if ($reqProdId > 0) {
                $pHdr = DatProduksiHdr::with('gudang')->find($reqProdId);
                if ($pHdr) {
                    $pEnt = MstGudang::resolveRecordFilterCode($pHdr->lokasi_pabrik, $pHdr->gudang);
                    $resolvedGdgId = MstGudang::resolveEntityPrimaryGudangId($pEnt);
                }
            }
            if (!$resolvedGdgId) {
                $resolvedGdgId = MstGudang::resolveEntityPrimaryGudangId('MFI');
            }
            if ($resolvedGdgId) {
                $request->merge(['gudang_id' => $resolvedGdgId]);
            }
        }

        // 3. Auto-Assemble Items dari Form Fisik Terstruktur (Tanpa Beban Nominal Rp untuk User)
        if (!$request->has('items') || empty($request->input('items'))) {
            $items = [];

            // A. Curah WIP (Mendukung Multi-Batch Berko & Single Curah)
            $wipItemsInput = $request->input('wip_items');
            $firstProdId = null;

            if (is_array($wipItemsInput) && count($wipItemsInput) > 0) {
                foreach ($wipItemsInput as $wRow) {
                    $outputId = $wRow['output_id'] ?? null;
                    $wipId    = $wRow['barang_id'] ?? null;
                    $batchNo  = $wRow['batch_no'] ?? null;
                    $prodId   = $wRow['produksi_id'] ?? null;
                    $wipQty   = (float) ($wRow['qty_kg'] ?? 0);

                    if ($wipQty <= 0) continue;

                    $output = null;
                    if ($outputId) {
                        $output = \App\Models\Produksi\DatProduksiDtl::find($outputId);
                        if ($output) {
                            $wipId = $wipId ?: $output->barang_id;
                            $prodId = $prodId ?: $output->produksi_id;
                            $batchNo = $batchNo ?: $output->batch_no;
                        }
                    }

                    if (!$firstProdId && $prodId) {
                        $firstProdId = $prodId;
                    }

                    if ($wipId && $wipQty > 0) {
                        $wipBarang = MstBarang::find($wipId);
                        $wipHpp = 0;
                        if (!empty($output) && (float) $output->hpp_satuan > 0) {
                            $wipHpp = (float) $output->hpp_satuan;
                        } elseif ($prodId) {
                            $prodHdr = \App\Models\Produksi\DatProduksiHdr::find($prodId);
                            $wipHpp = (float) ($prodHdr?->hpp_per_kg ?? 0);
                        }

                        if ($wipHpp <= 0 && $wipId && $batchNo) {
                            $scopeGdgIds = $request->filled('gudang_id')
                                ? MstGudang::getEntityGudangIds(MstGudang::resolveEntityFilterCode(MstGudang::find((int) $request->input('gudang_id')) ?? new MstGudang()))
                                : [];
                            $stkBatch = \App\Models\Gudang\DatStokBatch::where('barang_id', $wipId)
                                ->when(!empty($scopeGdgIds), fn ($q) => $q->whereIn('gudang_id', $scopeGdgIds))
                                ->where('batch_no', $batchNo)
                                ->where('harga_satuan', '>', 0)
                                ->first();
                            if ($stkBatch) {
                                $wipHpp = (float) $stkBatch->harga_satuan;
                            }
                        }

                        if ($wipHpp <= 0) {
                            $wipHpp = (float) ($wipBarang?->harga_beli_standar ?? 25500);
                        }

                        $items[] = [
                            'barang_id'      => (int) $wipId,
                            'kategori_bahan' => 'WIP',
                            'batch_no'       => $batchNo,
                            'qty_standar'    => $wipQty,
                            'qty_aktual'     => $wipQty,
                            'satuan_cd'      => 'KG',
                            'harga_satuan'   => $wipHpp,
                        ];
                    }
                }
            } else {
                // Fallback jika single WIP
                $wipId = $request->input('wip_barang_id');
                $outputId = $request->input('output_id');
                $prodId = $request->input('produksi_id');
                $batchNo = $request->input('batch_no');

                if ($outputId) {
                    $output = \App\Models\Produksi\DatProduksiDtl::find($outputId);
                    if ($output) {
                        $wipId = $wipId ?: $output->barang_id;
                        $prodId = $prodId ?: $output->produksi_id;
                        $batchNo = $batchNo ?: $output->batch_no;
                    }
                }

                $wipQty = (float) $request->input('wip_qty_kg', 0);
                if ($wipId && $wipQty > 0) {
                    $wipBarang = MstBarang::find($wipId);
                    $wipHpp = 0;
                    if (!empty($output) && (float) $output->hpp_satuan > 0) {
                        $wipHpp = (float) $output->hpp_satuan;
                    } elseif ($prodId) {
                        $prodHdr = \App\Models\Produksi\DatProduksiHdr::find($prodId);
                        $wipHpp = (float) ($prodHdr?->hpp_per_kg ?? 0);
                    }
                    
                    // Fallback: cek kartu stok batch gudang (DatStokBatch) berdasarkan batch_no di entitas yang sama
                    if ($wipHpp <= 0 && $wipId && $batchNo) {
                        $scopeGdgIds = $request->filled('gudang_id')
                            ? MstGudang::getEntityGudangIds(MstGudang::resolveEntityFilterCode(MstGudang::find((int) $request->input('gudang_id')) ?? new MstGudang()))
                            : [];
                        $stkBatch = \App\Models\Gudang\DatStokBatch::where('barang_id', $wipId)
                            ->when(!empty($scopeGdgIds), fn ($q) => $q->whereIn('gudang_id', $scopeGdgIds))
                            ->where('batch_no', $batchNo)
                            ->where('harga_satuan', '>', 0)
                            ->first();
                        if ($stkBatch) {
                            $wipHpp = (float) $stkBatch->harga_satuan;
                        }
                    }

                    if ($wipHpp <= 0) {
                        $wipHpp = (float) ($wipBarang?->harga_beli_standar ?? 25500);
                    }

                    $items[] = [
                        'barang_id'      => (int) $wipId,
                        'kategori_bahan' => 'WIP',
                        'batch_no'       => $batchNo,
                        'qty_standar'    => $wipQty,
                        'qty_aktual'     => $wipQty,
                        'satuan_cd'      => 'KG',
                        'harga_satuan'   => $wipHpp,
                    ];
                    $firstProdId = $prodId;
                }
            }

            if (!$request->filled('produksi_id') && $firstProdId) {
                $request->merge(['produksi_id' => $firstProdId]);
            }

            // B. Bumbu Tabur (Seasoning)
            $pakaiSeasoning = $request->boolean('pakai_seasoning', false) || $request->input('pakai_seasoning') === '1' || $request->filled('bumbu_barang_id');
            $bumbuId = $request->input('bumbu_barang_id');
            $bumbuQty = (float) $request->input('bumbu_qty_kg', 0);
            $bumbuSatuan = strtoupper($request->input('bumbu_satuan', 'KG'));
            if ($pakaiSeasoning && $bumbuId && $bumbuQty > 0) {
                $bumbuBarang = MstBarang::find($bumbuId);
                // Normalisasi kuantitas ke KG jika operator memilih inputan Gram
                $bumbuQtyKg = in_array($bumbuSatuan, ['GR', 'GRAM', 'G']) ? round($bumbuQty / 1000, 4) : $bumbuQty;
                $items[] = [
                    'barang_id'      => (int) $bumbuId,
                    'kategori_bahan' => 'BUMBU',
                    'batch_no'       => null,
                    'qty_standar'    => $bumbuQtyKg,
                    'qty_aktual'     => $bumbuQtyKg,
                    'satuan_cd'      => in_array($bumbuSatuan, ['GR', 'GRAM', 'G']) ? 'GRAM' : 'KG',
                    'harga_satuan'   => (float) ($bumbuBarang?->harga_beli_standar ?? 38499),
                ];
            }

            // C. Plastik Kemasan
            $plastikId = $request->input('plastik_barang_id');
            $plastikQty = (float) $request->input('plastik_qty', 0);
            $plastikRusak = max(0.0, (float) $request->input('plastik_rusak_pcs', 0));
            $plastikTotal = round($plastikQty + $plastikRusak, 4);
            $plastikSatuan = strtoupper($request->input('plastik_satuan', ''));
            if ($plastikId && $plastikTotal > 0) {
                $plastikBarang = MstBarang::find($plastikId);
                $satuanPls = $plastikSatuan ?: ($plastikBarang?->satuanDasar?->satuan_cd ?? 'PCS');
                $items[] = [
                    'barang_id'      => (int) $plastikId,
                    'kategori_bahan' => 'KEMASAN',
                    'batch_no'       => null,
                    'qty_standar'    => $plastikQty,
                    'qty_rusak'      => $plastikRusak,
                    'qty_aktual'     => $plastikTotal,
                    'satuan_cd'      => $satuanPls,
                    'harga_satuan'   => (float) ($plastikBarang?->harga_beli_standar ?? 364830),
                ];
            }

            // D. Karton Box: Puteran & Baru
            $puteranQty = (float) $request->input('karton_puteran_qty', 0);
            $puteranRusak = max(0.0, (float) $request->input('karton_rusak_lembar', 0));
            $puteranTotal = round($puteranQty + $puteranRusak, 4);
            $kartonPuteranBarangId = (int) ($request->input('karton_puteran_barang_id') ?: 82);
            $puteranSatuan = strtoupper($request->input('karton_puteran_satuan', 'LEMBAR'));
            if ($puteranTotal > 0) {
                $items[] = [
                    'barang_id'      => $kartonPuteranBarangId,
                    'kategori_bahan' => 'KEMASAN',
                    'batch_no'       => null,
                    'qty_standar'    => $puteranQty,
                    'qty_rusak'      => $puteranRusak,
                    'qty_aktual'     => $puteranTotal,
                    'satuan_cd'      => $puteranSatuan,
                    'harga_satuan'   => 0.00,
                ];
            }

            $baruQty = (float) $request->input('karton_baru_qty', 0);
            $baruRusak = max(0.0, (float) $request->input('karton_baru_rusak_lembar', 0));
            $baruTotal = round($baruQty + $baruRusak, 4);
            $kartonBaruBarangId = (int) ($request->input('karton_barang_id') ?: ($request->input('karton_baru_barang_id') ?: 29));
            $baruSatuan = strtoupper($request->input('karton_baru_satuan', 'LEMBAR'));
            if ($baruTotal > 0) {
                $kartonBaruObj = MstBarang::find($kartonBaruBarangId);
                $hBeli = (float) ($kartonBaruObj?->harga_beli_standar ?? 8741);
                $items[] = [
                    'barang_id'      => $kartonBaruBarangId,
                    'kategori_bahan' => 'KEMASAN',
                    'batch_no'       => null,
                    'qty_standar'    => $baruQty,
                    'qty_rusak'      => $baruRusak,
                    'qty_aktual'     => $baruTotal,
                    'satuan_cd'      => $baruSatuan,
                    'harga_satuan'   => $hBeli,
                ];
            }

            // Fallback jika karton diinput single
            if ($puteranTotal <= 0 && $baruTotal <= 0) {
                $kId = $request->input('karton_barang_id');
                $kQty = (float) ($request->input('karton_qty') ?: $request->input('hasil_karton_qty', 0));
                $kRusak = max(0.0, (float) $request->input('karton_baru_rusak_lembar', 0));
                $kTotal = round($kQty + $kRusak, 4);
                if ($kId && $kTotal > 0) {
                    $kBarang = MstBarang::find($kId);
                    $fallbackHarga = (float) ($kBarang?->harga_beli_standar ?? (($kBarang?->isKartonBekas() || $kBarang?->isKartonRusak()) ? 0.00 : 8741.00));
                    $items[] = [
                        'barang_id'      => (int) $kId,
                        'kategori_bahan' => 'KEMASAN',
                        'batch_no'       => null,
                        'qty_standar'    => $kQty,
                        'qty_rusak'      => $kRusak,
                        'qty_aktual'     => $kTotal,
                        'satuan_cd'      => 'LEMBAR',
                        'harga_satuan'   => $fallbackHarga,
                    ];
                }
            }

            // E. Lakban Segel Dus
            $lakbanId = $request->input('lakban_barang_id');
            $lakbanQty = (float) ($request->input('lakban_qty') ?: $request->input('lakban_roll_qty', 0));
            $lakbanRusak = max(0.0, (float) $request->input('lakban_rusak_m', 0));
            $lakbanTotal = round($lakbanQty + $lakbanRusak, 4);
            $lakbanSatuan = strtoupper($request->input('lakban_satuan', ''));
            if ($lakbanId && $lakbanTotal > 0) {
                $lakbanBarang = MstBarang::find($lakbanId);
                $satuan = $lakbanSatuan ?: strtoupper($lakbanBarang?->satuanDasar?->satuan_cd ?? 'ROLL');
                $hLakban = (float) ($lakbanBarang?->harga_beli_standar ?? (in_array($satuan, ['GR', 'GRAM', 'G']) ? 36.70 : 45880));
                $items[] = [
                    'barang_id'      => (int) $lakbanId,
                    'kategori_bahan' => 'KEMASAN',
                    'batch_no'       => null,
                    'qty_standar'    => $lakbanQty,
                    'qty_rusak'      => $lakbanRusak,
                    'qty_aktual'     => $lakbanTotal,
                    'satuan_cd'      => $satuan,
                    'harga_satuan'   => $hLakban,
                ];
            }

            // F. Expired Label
            $expId = $request->input('expired_barang_id');
            $expQty = (float) $request->input('expired_qty', 0);
            $expRusak = max(0.0, (float) $request->input('expired_rusak_qty', 0));
            $expTotal = round($expQty + $expRusak, 4);
            $expSatuan = strtoupper($request->input('expired_satuan', ''));
            if ($expId && $expTotal > 0) {
                $expBarang = MstBarang::find($expId);
                $items[] = [
                    'barang_id'      => (int) $expId,
                    'kategori_bahan' => 'KEMASAN',
                    'batch_no'       => null,
                    'qty_standar'    => $expQty,
                    'qty_rusak'      => $expRusak,
                    'qty_aktual'     => $expTotal,
                    'satuan_cd'      => $expSatuan ?: ($expBarang?->satuanDasar?->satuan_cd ?? 'LEMBAR'),
                    'harga_satuan'   => (float) ($expBarang?->harga_beli_standar ?? 250),
                ];
            }

            // G. Kemasan Tambahan Dinamis (Universal untuk semua jenis kemasan)
            $kemasanTambahan = $request->input('kemasan_tambahan', []);
            if (is_array($kemasanTambahan)) {
                foreach ($kemasanTambahan as $kt) {
                    $ktId = !empty($kt['barang_id']) ? (int) $kt['barang_id'] : null;
                    $ktQty = !empty($kt['qty']) ? (float) $kt['qty'] : 0;
                    $ktRusak = !empty($kt['qty_rusak']) ? max(0.0, (float) $kt['qty_rusak']) : 0;
                    $ktTotal = round($ktQty + $ktRusak, 4);
                    $ktSatuan = !empty($kt['satuan']) ? strtoupper($kt['satuan']) : null;
                    if ($ktId && $ktTotal > 0) {
                        $ktBarang = MstBarang::find($ktId);
                        $items[] = [
                            'barang_id'      => $ktId,
                            'kategori_bahan' => 'KEMASAN',
                            'batch_no'       => null,
                            'qty_standar'    => $ktQty,
                            'qty_rusak'      => $ktRusak,
                            'qty_aktual'     => $ktTotal,
                            'satuan_cd'      => $ktSatuan ?: ($ktBarang?->satuanDasar?->satuan_cd ?? 'PCS'),
                            'harga_satuan'   => (float) ($ktBarang?->harga_beli_standar ?? 0),
                        ];
                    }
                }
            }

            $request->merge(['items' => $items]);
        }

        // 4. Validasi Data
        $validated = $request->validate([
            'pack_tgl'                 => 'required|date',
            'shift'                    => 'nullable|string|in:A,B,C',
            'operator_nama'            => 'nullable|string|max:150',
            'karyawan_id'              => 'nullable|exists:mst_karyawan,karyawan_id',
            'jumlah_personil'          => 'nullable|integer|min:0',
            'jumlah_mesin'             => 'nullable|integer|min:1',
            'barang_jadi_id'           => 'required|exists:mst_barang,barang_id',
            'gudang_id'                => 'required|exists:mst_gudang,gudang_id',
            'gudang_asal_id'           => 'nullable|exists:mst_gudang,gudang_id',
            'bom_id'                   => 'nullable|exists:mst_bom_hdr,bom_id',
            'produksi_id'              => 'nullable|exists:dat_produksi_hdr,produksi_id',
            'pakai_id'                 => 'nullable|exists:dat_pakai_hdr,pakai_id',
            'target_karton_qty'        => 'nullable|numeric|min:0.01',
            'hasil_karton_qty'         => 'required|numeric|min:0.01',
            'hasil_pack_qty'           => 'nullable|numeric|min:0',
            'tarik_pack_lalu_qty'      => 'nullable|numeric|min:0',
            'satuan_hasil'             => 'nullable|string|max:20',
            'isi_per_karton_pcs'       => 'nullable|numeric|min:1',
            'gramatur_gr'              => 'nullable|numeric|min:0',
            'batch_no'                 => 'nullable|string|max:100',
            'expired_tgl'              => 'nullable|date',
            'lakban_atas_gr'           => 'nullable|numeric|min:0',
            'lakban_bawah_gr'          => 'nullable|numeric|min:0',
            'lakban_jumlah_gr'         => 'nullable|numeric|min:0',
            'lakban_nilai'             => 'nullable|numeric|min:0',
            'karton_rusak_lembar'      => 'nullable|numeric|min:0',
            'karton_baru_rusak_lembar' => 'nullable|numeric|min:0',
            'plastik_rusak_pcs'        => 'nullable|numeric|min:0',
            'lakban_rusak_m'           => 'nullable|numeric|min:0',
            'expired_rusak_qty'        => 'nullable|numeric|min:0',
            'total_biaya_tenaga_kerja' => 'nullable|numeric|min:0',
            'total_biaya_lain'         => 'nullable|numeric|min:0',
            'catatan_txt'              => 'nullable|string|max:1000',
            'catatan'                  => 'nullable|string|max:1000',
            'items'                    => 'required|array|min:1',
            'items.*.barang_id'        => 'required|exists:mst_barang,barang_id',
            'items.*.kategori_bahan'   => 'required|string|max:30',
            'items.*.batch_no'         => 'nullable|string|max:100',
            'items.*.qty_standar'      => 'nullable|numeric|min:0',
            'items.*.qty_aktual'       => 'required|numeric|min:0',
            'items.*.qty_rusak'        => 'nullable|numeric|min:0',
            'items.*.satuan_cd'        => 'nullable|string|max:20',
            'items.*.harga_satuan'     => 'required|numeric|min:0',
            'items.*.catatan_txt'      => 'nullable|string|max:255',
        ], [
            'pack_tgl.required'        => 'Tanggal pengemasan wajib diisi.',
            'barang_jadi_id.required'  => 'Produk jadi target wajib dipilih.',
            'hasil_karton_qty.required'=> 'Jumlah karton hasil kemas wajib diisi.',
            'items.required'           => 'Minimal harus ada 1 komponen bahan kemasan/WIP yang dikonsumsi.',
        ]);

        $validated['target_karton_qty'] = $validated['target_karton_qty'] ?? $validated['hasil_karton_qty'];
        if (empty($validated['catatan_txt']) && !empty($validated['catatan'])) {
            $validated['catatan_txt'] = $validated['catatan'];
        }

        $kartonRusak = (float) $request->input('karton_rusak_lembar', 0);
        $plastikRusak = (float) $request->input('plastik_rusak_pcs', 0);
        $lakbanRusak = (float) $request->input('lakban_rusak_m', 0);

        if ($kartonRusak > 0 || $plastikRusak > 0 || $lakbanRusak > 0) {
            $scrapParts = [];
            if ($kartonRusak > 0) $scrapParts[] = "Dus Afkir: {$kartonRusak} lbr";
            if ($plastikRusak > 0) $scrapParts[] = "Plastik Reject: {$plastikRusak} pcs";
            if ($lakbanRusak > 0) $scrapParts[] = "Lakban Kusut: {$lakbanRusak} m";
            $scrapNote = "[Scrap Kemasan IFM]: " . implode(', ', $scrapParts);

            if (!empty($validated['catatan_txt'])) {
                if (!str_contains($validated['catatan_txt'], 'Dus Afkir') && !str_contains($validated['catatan_txt'], 'Dus afkir')) {
                    $validated['catatan_txt'] .= " | " . $scrapNote;
                }
            } else {
                $validated['catatan_txt'] = $scrapNote;
            }
        }

        try {
            $header = $this->packagingService->storePackaging($validated, auth()->user()?->name);

            // Tautkan status laporan operator jika ditarik dari operator lapangan
            if ($request->filled('laporan_operator_id')) {
                \App\Models\Produksi\DatLaporanKemasOperator::where('laporan_id', (int) $request->input('laporan_operator_id'))
                    ->update([
                        'karton_rusak_lembar' => $kartonRusak,
                        'plastik_rusak_pcs'   => $plastikRusak,
                        'lakban_rusak_m'      => $lakbanRusak,
                    ]);

                app(\App\Services\Produksi\LaporanKemasOperatorService::class)->markAsProcessed(
                    (int) $request->input('laporan_operator_id'),
                    $header->pack_id,
                    auth()->user()
                );
            }

            return redirect()->route('produksi.packaging.show', $header->pack_id)
                ->with('success', "Setoran pengemasan {$header->pack_no} berhasil dicatat dan masuk antrean Verifikasi Gudang FG.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses pengemasan: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan Surat Bukti Hasil Pengemasan & Serah Terima Fisik Gudang Barang Jadi (FG)
     * Bebas dari komponen biaya & nominal HPP untuk operasional gudang dan lantai kemas.
     */
    public function show(int $id): View
    {
        $header = DatPackagingHdr::with([
            'barangJadi.satuanDasar', 
            'gudang', 
            'gudangAsal',
            'karyawan',
            'details.barang.satuanDasar', 
            'bom',
            'produksi.gudang',
            'pemakaian.details.barang',
            'laporanKemasOperator',
            'jurnal',
        ])->findOrFail($id);

        // Ambil seluruh dokumen pengemasan pada tanggal & entitas pabrik yang sama untuk Tab Switcher Split View
        $currentEntity = MstGudang::resolvePackagingEntityCode($header);
        $sameDatePackaging = DatPackagingHdr::with(['barangJadi', 'gudang', 'produksi'])
            ->whereDate('pack_tgl', $header->pack_tgl)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->orderBy('pack_id', 'asc')
            ->get()
            ->filter(fn ($item) => MstGudang::resolvePackagingEntityCode($item) === $currentEntity)
            ->values();

        // Ambil daftar gudang aktif dari Master Gudang untuk pilihan penyimpanan saat verifikasi
        $activeGudangList = \App\Models\MasterData\MstGudang::where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('gudang_id', 'asc')
            ->get();

        return view('produksi.packaging.show', compact('header', 'sameDatePackaging', 'activeGudangList'));
    }

    /**
     * Menampilkan Lembar Bukti Hasil Pengemasan & Harga Pokok (HPP Kemas)
     * Khusus untuk bagian Finance / Akuntansi Biaya Manufaktur.
     */
    public function showHpp(int $id): View
    {
        $header = DatPackagingHdr::with([
            'barangJadi.satuanDasar', 
            'gudang', 
            'gudangAsal',
            'karyawan',
            'details.barang.satuanDasar', 
            'bom',
            'produksi.gudang',
            'pemakaian.details.barang',
            'adjustmentLogs',
            'laporanKemasOperator',
            'jurnal.details.coa',
        ])->findOrFail($id);

        // Ambil seluruh dokumen pengemasan pada tanggal & entitas pabrik yang sama untuk Tab Switcher
        $currentEntity = MstGudang::resolvePackagingEntityCode($header);

        $sameDatePackaging = DatPackagingHdr::with(['barangJadi', 'gudang', 'produksi'])
            ->whereDate('pack_tgl', $header->pack_tgl)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->orderBy('pack_id', 'asc')
            ->get()
            ->filter(fn ($item) => MstGudang::resolvePackagingEntityCode($item) === $currentEntity)
            ->values();

        return view('produksi.packaging.show-hpp', compact('header', 'sameDatePackaging'));
    }

    /**
     * Alihkan akses HPP Terpadu dari modul Pengemasan ke Lembar Rincian Terpadu SPK Dapur asal.
     */
    public function showHppTerpadu(int $id): RedirectResponse
    {
        $header = DatPackagingHdr::findOrFail($id);
        if ($header->produksi_id) {
            return redirect()->route('produksi.hpp.terpadu', ['id' => $header->produksi_id, 'pack_id' => $id]);
        }
        return redirect()->route('produksi.packaging.show-hpp', $id)
            ->with('error', 'Dokumen pengemasan ini tidak terhubung ke dokumen SPK Masak Dapur spesifik.');
    }

    /**
     * Halaman Khusus Penyesuaian / Koreksi HPP Pengemasan Barang Jadi (Worksheet Akuntansi Biaya Kemas).
     */
    public function adjustPage(int $id): View
    {
        $header = DatPackagingHdr::with([
            'barangJadi.satuanDasar', 
            'gudang', 
            'details.barang.satuanDasar', 
            'bom',
            'produksi',
            'adjustmentLogs'
        ])->findOrFail($id);

        if ($header->status_cd === 'VOID') {
            return redirect()->route('produksi.packaging.rekap')
                ->with('error', "Dokumen {$header->pack_no} berstatus VOID (dibatalkan) dan tidak dapat dilakukan penyesuaian HPP.");
        }

        // Ambil seluruh dokumen pengemasan pada tanggal & entitas pabrik yang sama untuk Tab Switcher
        $currentEntity = MstGudang::resolvePackagingEntityCode($header);

        $sameDatePackaging = DatPackagingHdr::with(['barangJadi', 'gudang', 'produksi'])
            ->whereDate('pack_tgl', $header->pack_tgl)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->orderBy('pack_id', 'asc')
            ->get()
            ->filter(fn ($item) => MstGudang::resolvePackagingEntityCode($item) === $currentEntity)
            ->values();

        return view('produksi.packaging.adjust', compact('header', 'sameDatePackaging'));
    }

    /**
     * Penyesuaian / Koreksi HPP Pengemasan Dokumen Tertentu dengan Audit Trail Akuntansi.
     */
    public function adjustHpp(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'alasan_txt'                  => 'required|string|min:5',
            'no_referensi_txt'            => 'nullable|string|max:100',
            'total_biaya_tenaga_kerja'    => 'nullable|numeric|min:0',
            'total_biaya_lain'            => 'nullable|numeric|min:0',
            'lakban_nilai'                => 'nullable|numeric|min:0',
            'items'                       => 'nullable|array',
            'items.*.subtotal_nilai'      => 'nullable|numeric|min:0',
            'items.*.harga_satuan'        => 'nullable|numeric|min:0',
        ], [
            'alasan_txt.required'         => 'Alasan penyesuaian wajib diisi minimal 5 karakter untuk audit akuntansi.',
            'alasan_txt.min'              => 'Alasan penyesuaian wajib diisi minimal 5 karakter untuk audit akuntansi.',
        ]);

        try {
            $targetHeader = DatPackagingHdr::findOrFail($id);
            if ($targetHeader->status_cd === 'VOID') {
                return redirect()->route('produksi.packaging.rekap')
                    ->with('error', "Dokumen {$targetHeader->pack_no} berstatus VOID (dibatalkan) dan tidak dapat dilakukan penyesuaian HPP.");
            }

            $user = Auth::user()?->name ?? (Auth::user()?->username ?? 'SYSTEM');
            $log = $this->packagingService->adjustPackagingHpp($id, $request->all(), $user);

            $msg = "Adjustment HPP Pengemasan {$log->adj_no} berhasil disimpan.";

            return redirect()->route('produksi.packaging.show-hpp', $id)->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal melakukan adjustment HPP: ' . $e->getMessage());
        }
    }

    /**
     * Menarik data biaya WIP riil dan memfinalkan HPP Pengemasan Barang Jadi (FG).
     */
    public function finalizeHpp(Request $request, int $id): RedirectResponse
    {
        try {
            $user = Auth::user()?->name ?? 'System';
            $header = $this->packagingService->finalizeHppPackaging($id, $user);

            $msg = "HPP Pengemasan {$header->pack_no} berhasil difinalisasi.";

            return redirect()->back()->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * AJAX Auto-Match BPPB Lini Packaging dari Gudang berdasarkan Tanggal & Shift.
     * 1 BPPB Lini Packaging dapat dipakai bersama oleh banyak dokumen produk FG dalam shift yang sama.
     */
    public function ajaxMatchBppb(Request $request): JsonResponse
    {
        $tanggal = $request->query('tanggal');
        $shift = strtoupper(trim((string) $request->query('shift', '')));
        $barangJadiId = $request->filled('barang_jadi_id') ? (int) $request->query('barang_jadi_id') : null;
        $gudangId = $request->filled('gudang_id') ? (int) $request->query('gudang_id') : null;
        $pabrikParam = strtoupper(trim((string) $request->query('pabrik', '')));

        $targetEntity = null;
        if ($gudangId && $gudangId > 0) {
            $gObj = MstGudang::find($gudangId);
            if ($gObj) {
                $targetEntity = MstGudang::resolveEntityFilterCode($gObj);
            }
        } elseif ($pabrikParam !== '' && $pabrikParam !== 'ALL') {
            $targetEntity = MstGudang::normalizeFilterCode($pabrikParam);
        }

        if (empty($tanggal)) {
            return response()->json(['count' => 0, 'matched' => []]);
        }

        $hasTargetCol = \Illuminate\Support\Facades\Schema::hasColumn('dat_pakai_hdr', 'target_barang_jadi_id');

        $query = \App\Models\Gudang\DatPakaiHdr::with(['gudang', 'gudangTujuan', 'lini', 'targetBarangJadi', 'details.barang.satuanDasar', 'details.barang.jenisBarang'])
            ->where('deleted_st', false)
            ->whereIn('status_st', ['DRAFT', 'POSTED'])
            ->whereDate('pakai_tgl', $tanggal)
            ->where(fn ($q) => \App\Models\MasterData\MstLiniProduksi::applyBppbCategoryScope($q, 'FG'))
            ->where(function ($q) {
                $q->whereNull('catatan_txt')
                  ->orWhere('catatan_txt', 'NOT ILIKE', 'Otomatis terbentuk dari Pengemasan%');
            });

        if (in_array($shift, ['A', 'B'], true)) {
            $query->where(function ($q) use ($shift) {
                $q->where('shift_cd', $shift)->orWhereNull('shift_cd');
            });
        }

        if ($hasTargetCol && $barangJadiId) {
            $query->where(function ($q) use ($barangJadiId) {
                $q->where('target_barang_jadi_id', $barangJadiId)
                  ->orWhereNull('target_barang_jadi_id');
            });
            $query->orderByRaw('CASE WHEN target_barang_jadi_id = ? THEN 0 ELSE 1 END', [$barangJadiId]);
        }

        if ($targetEntity !== null) {
            $entityGudangIds = MstGudang::getEntityGudangIds($targetEntity);
            $hasLokasiCol = \Illuminate\Support\Facades\Schema::hasColumn('dat_pakai_hdr', 'lokasi_pabrik');
            $query->where(function ($q) use ($entityGudangIds, $targetEntity, $hasLokasiCol) {
                if (!empty($entityGudangIds)) {
                    $q->whereIn('gudang_tujuan_id', $entityGudangIds)
                      ->orWhere(function ($sq) use ($entityGudangIds) {
                          $sq->whereNull('gudang_tujuan_id')->whereIn('gudang_id', $entityGudangIds);
                      });
                } else {
                    $q->whereRaw('1 = 0');
                }
                if ($hasLokasiCol) {
                    $aliases = [$targetEntity];
                    if ($targetEntity === 'MFI') {
                        $aliases[] = 'BARAT';
                    } elseif ($targetEntity === 'BMB') {
                        $aliases = array_merge($aliases, ['TIMUR', 'CV-BMB', 'BAHTERA']);
                    }
                    $q->orWhereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(lokasi_pabrik, '')))"), $aliases);
                }
            });
        }

        $candidates = $query->orderByDesc('pakai_id')->limit(10)->get();

        $matched = $candidates->map(function ($pk) use ($barangJadiId) {
            $isExact = $barangJadiId && !empty($pk->target_barang_jadi_id) && (int) $pk->target_barang_jadi_id === $barangJadiId;
            $pkEntityCd = MstGudang::resolveRecordFilterCode($pk->lokasi_pabrik ?? null, $pk->gudangTujuan ?? $pk->gudang);
            return [
                'pakai_id'         => $pk->pakai_id,
                'pakai_no'         => $pk->pakai_no,
                'entity_cd'        => $pkEntityCd,
                'pakai_tgl'        => $pk->pakai_tgl ? $pk->pakai_tgl->format('d/m/Y') : '-',
                'shift_cd'         => $pk->shift_cd ?: '-',
                'tujuan_pemakaian' => $pk->tujuan_pemakaian,
                'target_barang_nm' => $pk->targetBarangJadi?->barang_nm ?? null,
                'is_exact_match'   => $isExact,
                'status_label'     => $pk->status_label,
                'gudang_nm'        => $pk->gudang?->gudang_nm ?? '-',
                'items'            => ($pk->details ?? collect())->map(function ($d) {
                    $q = (float) ($d->qty_keluar ?? 0);
                    $sat = strtoupper($d->barang?->satuanDasar?->satuan_cd ?? 'PCS');
                    $bCd = strtoupper((string) ($d->barang?->barang_cd ?? ''));
                    $bNm = strtoupper((string) ($d->barang?->barang_nm ?? ''));
                    $jCd = strtoupper((string) ($d->barang?->jenisBarang?->jenis_barang_cd ?? ''));

                    if ($jCd === 'WIP' || str_starts_with($bCd, 'WIP')) {
                        $kat = 'WIP';
                    } elseif (str_contains($bNm, 'BUMBU') || str_contains($bNm, 'SEASONING') || str_contains($bNm, 'PERASA')) {
                        $kat = 'BUMBU';
                    } elseif (str_contains($bNm, 'LAKBAN') || str_contains($bNm, 'TAPE') || str_contains($bNm, 'SELOTIP') || str_contains($bCd, 'LKB')) {
                        $kat = 'LAKBAN';
                    } elseif ((str_contains($bNm, 'EXP') || str_contains($bNm, 'KADALUARSA')) && !str_contains($bNm, 'EXPORT')) {
                        $kat = 'EXPIRED';
                    } elseif (str_contains($bNm, 'KARTON') || str_contains($bNm, 'DUS') || str_contains($bNm, 'BOX')) {
                        $kat = 'KARTON';
                    } elseif (str_contains($bNm, 'PLASTIK') || str_contains($bNm, 'ROLL') || str_contains($bNm, 'POUCH') || str_contains($bNm, 'KEMAS')) {
                        $kat = 'PLASTIK';
                    } else {
                        $kat = 'LAINNYA';
                    }

                    return [
                        'barang_id' => (int) $d->barang_id,
                        'barang_cd' => $d->barang?->barang_cd ?? '',
                        'nama'      => $d->barang?->barang_nm ?? '-',
                        'batch_no'  => $d->batch_no ?: '',
                        'qty_raw'   => $q,
                        'qty'       => number_format($q, fmod($q, 1) === 0.0 ? 0 : 2, ',', '.'),
                        'sat'       => $sat,
                        'kategori'  => $kat,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'count'   => $matched->count(),
            'matched' => $matched,
        ]);
    }

    /**
     * AJAX saldo buffer sisa bahan ruang kemas (Floor Stock: Bumbu, Plastik, Karton, Lakban).
     */
    public function ajaxMaterialBuffer(Request $request): JsonResponse
    {
        $barangId = (int) $request->query('barang_id', 0);
        $pakaiId = (int) $request->query('pakai_id', 0);
        $gudangId = $request->filled('gudang_id') ? (int) $request->query('gudang_id') : null;
        if ($barangId <= 0) {
            return response()->json(['status' => 'success', 'saldo' => 0, 'satuan' => '']);
        }

        $barang = MstBarang::with('satuanDasar')->find($barangId);
        $resolvedGudangId = $gudangId ?: ($pakaiId > 0 ? \App\Models\Produksi\DatPackagingMaterialBufferLog::resolveTargetGudangId(null, null, $pakaiId) : null);
        $saldo = \App\Models\Produksi\DatPackagingMaterialBufferLog::currentSaldo($barangId, $resolvedGudangId);

        $bppbQty = 0.0;
        if ($pakaiId > 0) {
            $bppbQty = (float) \App\Models\Gudang\DatPakaiDtl::where('pakai_id', $pakaiId)
                ->where('barang_id', $barangId)
                ->where('deleted_st', false)
                ->sum('qty_keluar');

            // Fallback untuk BPPB yang dibuat sebelum tabel buffer di-migrate (belum punya log IN_BPPB)
            if (\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')) {
                $alreadyLogged = \App\Models\Produksi\DatPackagingMaterialBufferLog::where('pakai_id', $pakaiId)
                    ->where('barang_id', $barangId)
                    ->where('tipe_transaksi', 'IN_BPPB')
                    ->exists();
                if (!$alreadyLogged) {
                    $saldo = round($saldo + $bppbQty, 4);
                }
            }
        }

        $sisaLalu = $bppbQty > 0 ? max(0.0, round($saldo - $bppbQty, 4)) : round($saldo, 4);

        return response()->json([
            'status'    => 'success',
            'saldo'     => $saldo,
            'bppb_qty'  => round($bppbQty, 4),
            'sisa_lalu' => $sisaLalu,
            'satuan'    => strtoupper((string) ($barang?->satuanDasar?->satuan_cd ?? 'PCS')),
        ]);
    }

    /**
     * Tindak lanjut sisa bahan ruang kemas: Kembalikan ke Gudang (Retur) atau Afkirkan / Hapuskan Sisa.
     */
    public function disposeMaterialBuffer(Request $request): RedirectResponse
    {
        abort_unless(
            Auth::user()?->canCreatePackaging() || Auth::user()?->canCreateProduksi() || Auth::user()?->canVerifyPackaging() || Auth::user()?->canVerifyProduksi(),
            403,
            'Anda tidak memiliki hak akses untuk menindaklanjuti sisa bahan ruang kemas.'
        );

        $validated = $request->validate([
            'barang_id' => ['required', 'integer', 'exists:mst_barang,barang_id'],
            'entity_cd' => ['nullable', 'string', 'max:20'],
            'aksi'      => ['required', 'string', 'in:RETUR_GUDANG,AFKIR'],
            'qty'       => ['required', 'numeric', 'min:0.01'],
            'alasan'    => ['required', 'string', 'min:3', 'max:500'],
            'batch_no'  => ['nullable', 'string', 'max:100'],
            'pakai_id'  => ['nullable', 'integer'],
        ]);

        try {
            $actor = Auth::user()?->name ?: 'Admin';
            $res = $this->packagingService->disposeMaterialBuffer(
                (int) $validated['barang_id'],
                (string) ($validated['entity_cd'] ?: 'MFI'),
                (string) $validated['aksi'],
                (float) $validated['qty'],
                (string) $validated['alasan'],
                $actor,
                $validated['batch_no'] ?? null,
                isset($validated['pakai_id']) ? (int) $validated['pakai_id'] : null
            );

            $batchSuffix = ($validated['aksi'] === 'RETUR_GUDANG' && !empty($res['batch_no']))
                ? " (Batch: {$res['batch_no']})"
                : '';
            $aksiText = $validated['aksi'] === 'RETUR_GUDANG'
                ? "dikembalikan ke stok gudang{$batchSuffix}"
                : 'diafkirkan / dihapuskan dari ruang kemas';

            return redirect()->route('produksi.packaging.index', array_filter([
                'tab'    => 'floor_stock',
                'pabrik' => $request->input('pabrik_redirect') ?: null,
            ]))->with(
                'success',
                "{$res['qty_fmt']} {$res['satuan']} {$res['barang_nm']} berhasil {$aksiText}. Sisa ruang kemas kini: {$res['saldo_akhir_fmt']} {$res['satuan']}."
            );
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Verifikasi penerimaan fisik Barang Jadi (FG) oleh Gudang FG (VERIFIED / REVISI / PENDING).
     */
    public function verifikasi(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless(Auth::user()?->canVerifyPackaging(), 403, 'Anda tidak memiliki hak akses untuk memverifikasi hasil pengemasan ke gudang FG.');

        $validated = $request->validate([
            'aksi'        => 'nullable|in:VERIFIED,PENDING',
            'qty_terima'  => 'nullable|numeric|min:0',
            'gudang_id'   => 'nullable|integer|exists:mst_gudang,gudang_id',
            'batch_no'    => 'nullable|string|max:100',
            'expired_tgl' => 'nullable|date',
            'catatan'     => 'nullable|string|max:500',
        ]);

        try {
            $user = Auth::user();
            $verifierName = $user?->name
                ?: ($user?->nama_lengkap
                ?: ($user?->karyawan?->karyawan_nm
                ?: ($user?->username ?: 'PETUGAS GUDANG')));

            $header = $this->packagingService->verifikasiPackaging($id, $validated, $verifierName);

            $aksi = strtoupper((string) ($validated['aksi'] ?? 'VERIFIED'));
            $msg = $aksi === 'PENDING'
                ? "Status {$header->pack_no} kembali menunggu verifikasi gudang FG."
                : "Pengemasan {$header->pack_no} berhasil diverifikasi dan masuk stok Gudang FG (" . number_format((float) $header->qty_terima_gudang, 0, ',', '.') . " Karton).";

            if ($request->wantsJson()) {
                return response()->json(['status' => 'success', 'message' => $msg, 'data' => $header]);
            }

            return redirect()->route('produksi.packaging.show', $id)->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Membatalkan (Void) Dokumen Pengemasan.
     */
    public function void(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'alasan_batal' => 'required|string|max:255',
        ], [
            'alasan_batal.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        try {
            $header = $this->packagingService->voidPackaging($id, $request->input('alasan_batal'), auth()->user()?->name);

            return redirect()->route('produksi.packaging.index')
                ->with('success', "Dokumen {$header->pack_no} berhasil dibatalkan dan seluruh mutasi stok telah dikembalikan.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal membatalkan dokumen: ' . $e->getMessage());
        }
    }

    /**
     * Halaman Khusus Buku Rekapitulasi Harga Pokok Produksi Pengemasan (HPP Packaging):
     * - Mode Harian: Analisis per hari dalam 1 bulan kalender (Beban Curah, Kemasan, Borongan & HPP/Karton)
     * - Mode Bulanan: Analisis tren per bulan dalam 1 tahun fiskal (Januari s/d Desember)
     */
    public function rekap(Request $request): View
    {
        $mode = $request->input('mode') === 'bulanan' ? 'bulanan' : 'harian';
        $year = (int) $request->input('tahun', date('Y'));
        $month = (int) $request->input('bulan', date('n'));
        $barangJadiId = $request->filled('barang_jadi_id') ? (int) $request->input('barang_jadi_id') : null;
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrikFilter = MstGudang::resolveRequestedEntityFilter($request->input('pabrik'), $entitasOptions);
        $shiftFilter = strtoupper(trim((string) $request->input('shift', 'ALL')));
        if (!in_array($shiftFilter, ['A', 'B'], true)) {
            $shiftFilter = 'ALL';
        }

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $yearsList = [2024, 2025, 2026, 2027];
        $monthName = $monthsList[$month] ?? 'Januari';

        $report = null;
        $yearlyReport = null;

        $pabrikArg = $pabrikFilter;
        $shiftArg = $shiftFilter === 'ALL' ? null : $shiftFilter;

        if ($mode === 'bulanan') {
            $yearlyReport = $this->packagingService->getYearlyReport($year, $barangJadiId, $pabrikArg, $shiftArg);
        } else {
            $report = $this->packagingService->getMonthlyReport($year, $month, $barangJadiId, $pabrikArg, $shiftArg);
        }

        $barangJadiList = MstBarang::active()
            ->whereHas('jenisBarang', fn($q) => $q->where('jenis_barang_cd', 'FG'))
            ->orderBy('barang_nm')
            ->get(['barang_id', 'barang_cd', 'barang_nm']);

        $tarifs = $this->tarifKemasanService->getAllTarif();

        return view('produksi.packaging.rekap', compact(
            'mode',
            'year',
            'month',
            'monthName',
            'monthsList',
            'yearsList',
            'report',
            'yearlyReport',
            'barangJadiList',
            'barangJadiId',
            'entitasOptions',
            'pabrikFilter',
            'shiftFilter',
            'tarifs'
        ));
    }

    /**
     * Export data Rekapitulasi HPP Pengemasan ke file Excel (.xlsx).
     */
    public function exportRekapExcel(Request $request): StreamedResponse
    {
        $year = (int) $request->input('tahun', date('Y'));
        $month = (int) $request->input('bulan', date('n'));
        $barangJadiId = $request->filled('barang_jadi_id') ? (int) $request->input('barang_jadi_id') : null;
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrik = MstGudang::resolveRequestedEntityFilter($request->input('pabrik'), $entitasOptions, true);
        $shift = strtoupper(trim((string) $request->input('shift', 'ALL')));

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthName = $monthsList[$month] ?? 'Januari';

        $printedBy = auth()->user()?->username ?? 'Admin';
        $printedAt = Carbon::now()->format('d/m/Y H:i');

        $report = $this->packagingService->getMonthlyReport(
            $year,
            $month,
            $barangJadiId,
            $pabrik,
            in_array($shift, ['A', 'B'], true) ? $shift : null
        );
        $exporter = new RekapHppPackagingExport($report, $year, $month, $monthName, $printedBy, $printedAt);
        return $exporter->download("Rekap_HPP_Packaging_{$monthName}_{$year}.xlsx");
    }

    /**
     * Cetak dokumen PDF resmi Rekapitulasi HPP Pengemasan (Legal Landscape).
     */
    public function exportRekapPdf(Request $request)
    {
        $year = (int) $request->input('tahun', date('Y'));
        $month = (int) $request->input('bulan', date('n'));
        $barangJadiId = $request->filled('barang_jadi_id') ? (int) $request->input('barang_jadi_id') : null;
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrik = MstGudang::resolveRequestedEntityFilter($request->input('pabrik'), $entitasOptions, true);
        $shift = strtoupper(trim((string) $request->input('shift', 'ALL')));

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthName = $monthsList[$month] ?? 'Januari';

        $report = $this->packagingService->getMonthlyReport(
            $year,
            $month,
            $barangJadiId,
            $pabrik,
            in_array($shift, ['A', 'B'], true) ? $shift : null
        );
        $pdf = Pdf::loadView('produksi.pdf.rekap-hpp-packaging', compact('report', 'year', 'month', 'monthName'))
            ->setPaper('a4', 'landscape');
        return $pdf->stream("Rekap_HPP_Packaging_{$monthName}_{$year}.pdf");
    }

    /**
     * Halaman Formulir Kalkulasi Lembar HPP Pengemasan Harian (1 Tanggal = 1 Sesi Finalisasi).
     */
    public function createHpp(Request $request): View
    {
        $selectedPackId = $request->filled('pack_id') ? (int) $request->input('pack_id') : null;
        $dailySessions = $this->packagingService->getDailySessionsForHpp($selectedPackId);
        $selectedSessionKey = $request->input('session');

        if (empty($selectedSessionKey) && $selectedPackId) {
            $matched = $dailySessions->first(fn ($s) => in_array($selectedPackId, $s['pack_ids'] ?? [], true));
            if ($matched) {
                $selectedSessionKey = $matched['session_key'];
            }
        }

        $jurnalCoaKeys = [
            'HPP_FG_AKUN_FG'           => '1151',
            'HPP_FG_AKUN_WIP'          => '1151',
            'HPP_FG_AKUN_KEMASAN'      => '1150',
            'HPP_FG_AKUN_TENAGA_KERJA' => '2102',
            'HPP_FG_AKUN_OVERHEAD'     => '2100',
        ];
        $jurnalCoaCodes = [];
        foreach ($jurnalCoaKeys as $key => $defaultKode) {
            $jurnalCoaCodes[$key] = $this->pengaturanJurnalService->getCoaKode($key, $defaultKode);
        }
        $coaNamaMap = MstCoa::where('deleted_st', false)
            ->whereIn('kode_akun', array_values($jurnalCoaCodes))
            ->pluck('nama_akun', 'kode_akun');
        $jurnalCoaMap = [];
        foreach ($jurnalCoaCodes as $key => $kode) {
            $jurnalCoaMap[$key] = [
                'kode' => $kode,
                'nama' => $coaNamaMap[$kode] ?? $kode,
            ];
        }

        $jurnalTemplateKet = $this->pengaturanJurnalService->getTemplate(
            'HPP_FG_TEMPLATE_KET',
            'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} ({hasil_karton} karton / {hasil_pcs} pcs)'
        );

        return view('produksi.packaging.hpp.create', compact('dailySessions', 'selectedSessionKey', 'selectedPackId', 'jurnalCoaMap', 'jurnalTemplateKet'));
    }

    /**
     * AJAX endpoint mengambil seluruh dokumen pengemasan & alokasi BTKL harian untuk 1 tanggal + entitas.
     */
    public function getDailyPackagingDataForHpp(Request $request): JsonResponse
    {
        try {
            $sessionKey = trim((string) $request->input('session_key', ''));
            if ($sessionKey !== '' && str_contains($sessionKey, '|')) {
                [$packTgl, $entityCd] = explode('|', $sessionKey, 2);
            } else {
                $packTgl = (string) $request->input('pack_tgl', '');
                $entityCd = (string) $request->input('entity_cd', 'MFI');
            }

            if ($packTgl === '') {
                throw new Exception('Tanggal pengemasan wajib dipilih.');
            }

            $data = $this->packagingService->getDailyPackagingDataForHpp($packTgl, $entityCd);
            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memuat data HPP pengemasan harian: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * AJAX endpoint mengambil data rincian catatan hasil pengemasan untuk Lembar HPP.
     */
    public function getPackagingDataForHpp(int $id): JsonResponse
    {
        try {
            $data = $this->packagingService->getPackagingDataForHpp($id);
            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memuat rincian dokumen pengemasan: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Simpan & finalkan kalkulasi HPP Pengemasan Harian (atau satuan jika pack_id langsung).
     */
    public function storeHpp(Request $request): RedirectResponse
    {
        $user = auth()->user()?->name ?? 'System';

        if ($request->filled('session_key')) {
            $validated = $request->validate([
                'session_key'                      => 'required|string',
                'jumlah_personil_harian'           => 'required|integer|min:0',
                'total_biaya_tenaga_kerja_harian'  => 'required|numeric|min:0',
                'docs'                             => 'required|array|min:1',
                'docs.*.pack_id'                   => 'required|exists:dat_packaging_hdr,pack_id',
            ], [
                'session_key.required'                     => 'Sesi tanggal pengemasan wajib dipilih.',
                'total_biaya_tenaga_kerja_harian.required' => 'Total upah harian tenaga kerja wajib diisi.',
                'docs.required'                            => 'Minimal 1 dokumen pengemasan harus tersedia.',
            ]);

            try {
                [$packTgl, $entityCd] = explode('|', $validated['session_key'], 2);
                $headers = $this->packagingService->storeDailyPackagingHppCalculation($packTgl, $entityCd, $request->all(), $user);
                $nos = collect($headers)->pluck('pack_no')->implode(', ');
                $tglFmt = \Carbon\Carbon::parse($packTgl)->format('d/m/Y');

                return redirect()->route('produksi.packaging.rekap')
                    ->with('success', "HPP Pengemasan Harian ({$tglFmt} - {$entityCd}) berhasil difinalisasi untuk: {$nos}.");
            } catch (Exception $e) {
                return redirect()->back()->withInput()->with('error', 'Gagal memfinalkan HPP Pengemasan Harian: ' . $e->getMessage());
            }
        }

        $validated = $request->validate([
            'pack_id'                  => 'required|exists:dat_packaging_hdr,pack_id',
            'total_biaya_wip'          => 'required|numeric|min:0',
            'total_biaya_kemasan'      => 'required|numeric|min:0',
            'jumlah_personil'          => 'required|integer|min:0',
            'total_biaya_tenaga_kerja' => 'required|numeric|min:0',
            'total_biaya_lain'         => 'nullable|numeric|min:0',
            'wip_items'                => 'nullable|array',
            'kemasan_items'            => 'nullable|array',
        ], [
            'pack_id.required'         => 'Dokumen pengemasan fisik wajib dipilih.',
            'total_biaya_tenaga_kerja' => 'Total biaya tenaga kerja kemas wajib diisi.',
        ]);

        try {
            $header = $this->packagingService->storePackagingHppCalculation((int) $validated['pack_id'], $request->all(), $user);

            $msg = "HPP Pengemasan {$header->pack_no} berhasil difinalisasi.";

            return redirect()->route('produksi.packaging.rekap')->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memfinalkan HPP Pengemasan: ' . $e->getMessage());
        }
    }

    /**
     * Export daftar Riwayat Pengemasan Barang Jadi (FG) ke Excel (.xlsx).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $entitasOptions = MstGudang::getEntityFilterOptions($request->user());
        $pabrikFilter = MstGudang::resolveRequestedEntityFilter($request->input('pabrik', 'ALL'), $entitasOptions, true);
        $entitasLabel = $pabrikFilter === 'ALL'
            ? 'Semua Lokasi'
            : (collect($entitasOptions)->firstWhere('code', $pabrikFilter)['label'] ?? $pabrikFilter);

        $filters = [
            'search'         => $request->input('search'),
            'pabrik'         => $pabrikFilter,
            'entitas_label'  => $entitasLabel,
            'pack_tgl'       => $request->input('pack_tgl'),
            'tgl_dari'       => $request->input('tgl_dari'),
            'tgl_sampai'     => $request->input('tgl_sampai'),
            'barang_jadi_id' => $request->input('barang_jadi_id'),
            'status_cd'      => $request->input('status_cd'),
        ];

        $query = \App\Models\Produksi\DatPackagingHdr::with(['barangJadi', 'gudang', 'produksi', 'details.barang'])
            ->where('deleted_st', false);

        if ($pabrikFilter !== 'ALL') {
            MstGudang::applyPackagingEntityScope($query, $pabrikFilter);
        }

        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('pack_no', 'ILIKE', "%{$s}%")
                  ->orWhere('batch_no', 'ILIKE', "%{$s}%")
                  ->orWhereHas('barangJadi', fn($b) => $b->where('barang_nm', 'ILIKE', "%{$s}%")->orWhere('barang_cd', 'ILIKE', "%{$s}%"))
                  ->orWhereHas('details.barang', fn($d) => $d->where('barang_nm', 'ILIKE', "%{$s}%")->orWhere('barang_cd', 'ILIKE', "%{$s}%"))
                  ->orWhereHas('produksi', fn($p) => $p->where('produksi_no', 'ILIKE', "%{$s}%"));
            });
        }
        if (!empty($filters['pack_tgl'])) {
            $query->whereDate('pack_tgl', $filters['pack_tgl']);
        }
        if (!empty($filters['tgl_dari'])) {
            $query->whereDate('pack_tgl', '>=', $filters['tgl_dari']);
        }
        if (!empty($filters['tgl_sampai'])) {
            $query->whereDate('pack_tgl', '<=', $filters['tgl_sampai']);
        }
        if (!empty($filters['barang_jadi_id'])) {
            $query->where('barang_jadi_id', (int) $filters['barang_jadi_id']);
        }
        if (!empty($filters['status_cd'])) {
            $query->where('status_cd', $filters['status_cd']);
        }

        $items = $query->orderByDesc('pack_tgl')->orderByDesc('pack_id')->get();
        $printedBy = auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->name ?? 'Admin');
        $printedAt = Carbon::now()->format('d/m/Y H:i');

        $exporter = new \App\Exports\Produksi\PackagingExport($items, $filters, $printedBy, $printedAt);
        return $exporter->download('Riwayat_Pengemasan_FG_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Download template Excel (.xlsx) untuk Import Riwayat Pengemasan FG.
     */
    public function downloadTemplate(): StreamedResponse
    {
        return (new \App\Exports\Produksi\PackagingTemplate())->download();
    }

    /**
     * Proses upload & import file Excel Riwayat Pengemasan FG.
     */
    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ], [
            'import_file.required' => 'File Excel wajib dipilih.',
            'import_file.mimes'    => 'Format file harus .xlsx atau .xls.',
            'import_file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $importer = app(\App\Imports\Produksi\PackagingImport::class);
            $importer->import($request->file('import_file'));

            $msg = "Import selesai: {$importer->successCount} dokumen berhasil, {$importer->errorCount} gagal.";
            if ($importer->errorCount > 0) {
                $errors = collect($importer->results)->where('status', 'error')->pluck('message')->implode(' | ');
                return redirect()->route('produksi.packaging.index')->with('warning', $msg . ' Detail: ' . $errors);
            }

            return redirect()->route('produksi.packaging.index')->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->route('produksi.packaging.index')->with('error', 'Import gagal: ' . $e->getMessage());
        }
    }
}

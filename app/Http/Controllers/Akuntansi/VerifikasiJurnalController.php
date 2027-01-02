<?php

namespace App\Http\Controllers\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\Akuntansi\MstCoa;
use App\Models\Penjualan\DatFakturHdr;
use App\Services\Keuangan\HutangService;
use App\Services\Penjualan\FakturPenjualanService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifikasiJurnalController extends Controller
{
    public function __construct(
        protected HutangService $hutangService,
        protected FakturPenjualanService $fakturPenjualanService
    ) {}

    /**
     * Tampilkan antrean verifikasi jurnal untuk Faktur Pembelian (DRAFT) dan tab Faktur Penjualan.
     * Transaksi BKK Operasional dan BKM Kasir menerbitkan jurnal secara otomatis saat disimpan.
     */
    public function index(Request $request): View|JsonResponse
    {
        $requestedTab = strtolower(trim((string) $request->input('tab', 'pembelian')));
        // Tetap dukung parameter lama ?tab=faktur agar tautan/bookmark sebelumnya tidak rusak.
        if ($requestedTab === 'faktur') {
            $requestedTab = 'pembelian';
        }
        $activeTab = in_array($requestedTab, ['pembelian', 'penjualan'], true)
            ? $requestedTab
            : 'pembelian';

        $allowedPerPages = [10, 15, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, $allowedPerPages, true)) {
            $perPage = 15;
        }

        $filters = [
            'tab'        => $activeTab,
            'search'     => trim((string) $request->input('search')),
            'start_date' => $request->input('start_date'),
            'end_date'   => $request->input('end_date'),
            'per_page'   => $perPage,
        ];

        $user = Auth::user();
        $isRestricted = $user && !$user->isSuperAdmin();
        $allowedGudangIds = $isRestricted ? $user->getAllowedGudangIds() : null;

        $applyPenjualanScope = function ($query) use ($isRestricted, $allowedGudangIds) {
            if (!$isRestricted) {
                return $query;
            }
            if (empty($allowedGudangIds)) {
                return $query->whereRaw('1 = 0');
            }
            return $query->whereHas('pengeluaran', fn ($pq) => $pq->whereIn('gudang_id', $allowedGudangIds));
        };

        $basePendingPembelianQuery = DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'DRAFT')
            ->whereNull('jurnal_id');
        $this->hutangService->applyGudangScope($basePendingPembelianQuery, $user);

        $summaryMetricsPembelian = [
            'total_dokumen'  => (clone $basePendingPembelianQuery)->count(),
            'total_nominal'  => (float) (clone $basePendingPembelianQuery)->sum('total_tagihan'),
            'total_supplier' => (clone $basePendingPembelianQuery)->distinct('supplier_id')->count('supplier_id'),
        ];

        $basePendingPenjualanQuery = DatFakturHdr::where('deleted_st', false)
            ->where('status_pembayaran', '!=', 'BATAL')
            ->whereNull('jurnal_id');
        $applyPenjualanScope($basePendingPenjualanQuery);

        $summaryMetricsPenjualan = [
            'total_dokumen'  => (clone $basePendingPenjualanQuery)->count(),
            'total_nominal'  => (float) (clone $basePendingPenjualanQuery)->sum('total_tagihan'),
            'total_customer' => (clone $basePendingPenjualanQuery)->distinct('customer_id')->count('customer_id'),
        ];

        $fakturList = new LengthAwarePaginator([], 0, $perPage);
        $fakturPenjualanList = new LengthAwarePaginator([], 0, $perPage);

        if ($activeTab === 'pembelian') {
            $queryFaktur = DatHutangHdr::with(['supplier', 'gudang', 'details.barang'])
                ->where('deleted_st', false)
                ->where('status_cd', 'DRAFT')
                ->whereNull('jurnal_id');
            $this->hutangService->applyGudangScope($queryFaktur, $user);

            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $queryFaktur->where(function ($q) use ($search) {
                    $q->where('hutang_no', 'like', "%{$search}%")
                      ->orWhere('no_faktur_supplier', 'like', "%{$search}%")
                      ->orWhere('po_no', 'like', "%{$search}%")
                      ->orWhere('no_surat_jalan_supplier', 'like', "%{$search}%")
                      ->orWhereHas('supplier', function ($qs) use ($search) {
                          $qs->where('supplier_nm', 'like', "%{$search}%");
                      });
                });
            }

            if (!empty($filters['start_date'])) {
                $queryFaktur->whereDate('tgl_tagihan', '>=', $filters['start_date']);
            }

            if (!empty($filters['end_date'])) {
                $queryFaktur->whereDate('tgl_tagihan', '<=', $filters['end_date']);
            }

            $fakturList = $queryFaktur->orderBy('tgl_tagihan', 'asc')
                ->orderBy('hutang_id', 'asc')
                ->paginate($perPage, ['*'], 'page_faktur')
                ->withQueryString();
        } elseif ($activeTab === 'penjualan') {
            $queryPenjualan = DatFakturHdr::with(['customer', 'order', 'pengeluaran'])
                ->where('deleted_st', false)
                ->where('status_pembayaran', '!=', 'BATAL')
                ->whereNull('jurnal_id');
            $applyPenjualanScope($queryPenjualan);

            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $queryPenjualan->where(function ($q) use ($search) {
                    $q->where('faktur_no', 'ilike', "%{$search}%")
                      ->orWhere('customer_po_no', 'ilike', "%{$search}%")
                      ->orWhereHas('order', function ($qo) use ($search) {
                          $qo->where('so_no', 'ilike', "%{$search}%");
                      })
                      ->orWhereHas('pengeluaran', function ($qp) use ($search) {
                          $qp->where('pengeluaran_no', 'ilike', "%{$search}%");
                      })
                      ->orWhereHas('customer', function ($qc) use ($search) {
                          $qc->where('customer_nm', 'ilike', "%{$search}%")
                             ->orWhere('customer_cd', 'ilike', "%{$search}%");
                      });
                });
            }

            if (!empty($filters['start_date'])) {
                $queryPenjualan->whereDate('faktur_tgl', '>=', $filters['start_date']);
            }

            if (!empty($filters['end_date'])) {
                $queryPenjualan->whereDate('faktur_tgl', '<=', $filters['end_date']);
            }

            $fakturPenjualanList = $queryPenjualan->orderBy('faktur_tgl', 'asc')
                ->orderBy('faktur_id', 'asc')
                ->paginate($perPage, ['*'], 'page_penjualan')
                ->withQueryString();
        }

        if ($request->boolean('ajax_refresh') || $request->ajax()) {
            $isPenjualanTab = $activeTab === 'penjualan';
            $activePaginator = $isPenjualanTab ? $fakturPenjualanList : $fakturList;
            $hasActiveFilters = !empty($filters['search'])
                || !empty($filters['start_date'])
                || !empty($filters['end_date']);

            $html = view('akuntansi.verifikasi_jurnal.partials.table-content', compact(
                'activeTab',
                'fakturList',
                'fakturPenjualanList',
                'perPage',
                'filters'
            ))->render();

            return response()->json([
                'html'       => $html,
                'total'      => (int) $activePaginator->total(),
                'has_filter' => $hasActiveFilters,
            ]);
        }

        $allCoas = MstCoa::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('kode_akun', 'asc')
            ->get();

        return view('akuntansi.verifikasi_jurnal.index', compact(
            'activeTab',
            'fakturList',
            'fakturPenjualanList',
            'summaryMetricsPembelian',
            'summaryMetricsPenjualan',
            'allCoas',
            'filters',
            'perPage'
        ));
    }

    /**
     * Preview baris jurnal majemuk untuk Faktur Pembelian (DRAFT) sebelum diposting.
     */
    public function previewFaktur(int $id): JsonResponse
    {
        try {
            $hutang = DatHutangHdr::with([
                'supplier',
                'details.barang.jenisBarang',
                'details.barang.satuanDasar',
                'details.terima',
            ])
                ->where('deleted_st', false)
                ->findOrFail($id);

            if (!$this->hutangService->canUserAccessHutang($hutang, Auth::user())) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk melihat faktur ini.',
                ], 403);
            }

            $entries = $this->hutangService->previewJurnalFaktur($hutang);

            $grnNos = $hutang->details
                ->map(fn($d) => $d->terima?->terima_no)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $items = $hutang->details->map(function ($d) {
                $satuanNm = $d->satuan
                    ?: ($d->barang?->satuanDasar?->satuan_nm ?? $d->barang?->satuanDasar?->satuan_cd ?? '-');

                return [
                    'barang_cd'    => $d->barang?->barang_cd ?? '-',
                    'barang_nm'    => $d->barang?->barang_nm ?? ($d->deskripsi ?: '-'),
                    'terima_no'    => $d->terima?->terima_no ?? '-',
                    'qty'          => (float) $d->qty,
                    'satuan_nm'    => $satuanNm,
                    'harga_satuan' => (float) $d->harga_satuan,
                    'subtotal'     => (float) $d->subtotal,
                    'total_netto'  => (float) $d->total_netto,
                ];
            })->values()->all();

            return response()->json([
                'success' => true,
                'data'    => [
                    'hutang_id'               => $hutang->hutang_id,
                    'hutang_no'               => $hutang->hutang_no,
                    'tipe_hutang'             => $hutang->tipe_hutang,
                    'lokasi_pabrik'           => $hutang->lokasi_pabrik,
                    'periode_bulan'           => $hutang->periode_bulan,
                    'no_faktur_supplier'      => $hutang->no_faktur_supplier,
                    'no_surat_jalan_supplier' => $hutang->no_surat_jalan_supplier,
                    'no_faktur_pajak'         => $hutang->no_faktur_pajak,
                    'po_no'                   => $hutang->po_no,
                    'grn_nos'                 => $grnNos,
                    'supplier_nm'             => $hutang->supplier?->supplier_nm ?? 'Supplier',
                    'tgl_tagihan'             => $hutang->tgl_tagihan ? $hutang->tgl_tagihan->format('Y-m-d') : now()->toDateString(),
                    'tgl_jatuh_tempo'         => $hutang->tgl_jatuh_tempo ? $hutang->tgl_jatuh_tempo->format('Y-m-d') : null,
                    'total_bruto'             => (float) $hutang->total_bruto,
                    'total_diskon'            => (float) $hutang->total_diskon,
                    'total_potongan_item'     => (float) $hutang->total_potongan_item,
                    'total_potongan_retur'    => (float) $hutang->total_potongan_retur,
                    'total_ppn'               => (float) $hutang->total_ppn,
                    'pph_jenis'               => $hutang->pph_jenis,
                    'pph_persen'              => (float) $hutang->pph_persen,
                    'total_pph'               => (float) $hutang->total_pph,
                    'biaya_ongkir'            => (float) $hutang->biaya_ongkir,
                    'uang_muka_nominal'       => (float) $hutang->uang_muka_nominal,
                    'total_tagihan'           => (float) $hutang->total_tagihan,
                    'lampiran_url'            => $hutang->lampiran_path ? asset('storage/' . $hutang->lampiran_path) : null,
                    'lampiran_name'           => $hutang->lampiran_path ? basename($hutang->lampiran_path) : null,
                    'edit_url'                => Auth::user()?->canCreateHutang() ? route('keuangan.hutang.edit', $hutang->hutang_id) : null,
                    'detail_url'              => route('keuangan.hutang.show', $hutang->hutang_id),
                    'items'                   => $items,
                    'entries'                 => $entries,
                ],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat preview jurnal faktur: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Verifikasi Faktur Pembelian (DRAFT -> POSTED) dan Terbitkan Jurnal Umum oleh Bagian Akuntansi.
     */
    public function verifikasiFaktur(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'tgl_jurnal'          => 'nullable|date',
            'lines'               => 'nullable|array',
            'lines.*.coa_id'      => 'nullable|integer|exists:mst_coa,coa_id',
            'lines.*.kode_akun'   => 'nullable|string',
            'lines.*.debet'       => 'nullable|numeric|min:0',
            'lines.*.kredit'      => 'nullable|numeric|min:0',
            'lines.*.keterangan'  => 'nullable|string|max:500',
        ]);

        try {
            $tglJurnal = $request->input('tgl_jurnal');
            $customLines = $request->input('lines', []);

            $hutang = $this->hutangService->verifikasiDanPostingJurnal(
                $id,
                $tglJurnal,
                is_array($customLines) ? $customLines : [],
                Auth::user()
            );

            $labelDoc = $hutang->tipe_hutang === 'GAS_UTILITAS' ? 'Tagihan Gas Utilitas' : 'Faktur Pembelian';
            $message = "{$labelDoc} {$hutang->hutang_no} berhasil diverifikasi (POSTED) dan Jurnal Umum telah diterbitkan.";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'   => true,
                    'message'   => $message,
                    'hutang_id' => $hutang->hutang_id,
                    'hutang_no' => $hutang->hutang_no,
                    'jurnal_id' => $hutang->jurnal_id,
                ]);
            }

            return redirect()->route('keuangan.verifikasi_jurnal.index', ['tab' => 'pembelian'])->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memverifikasi faktur pembelian: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memverifikasi faktur pembelian: ' . $e->getMessage());
        }
    }

    /**
     * Verifikasi Masal Faktur Pembelian (DRAFT -> POSTED) dan Terbitkan Jurnal Umum Sekaligus.
     */
    public function verifikasiFakturBatch(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'faktur_ids'   => 'required|array|min:1',
            'faktur_ids.*' => 'required|integer|exists:dat_hutang_hdr,hutang_id',
            'tgl_jurnal'   => 'nullable|date',
        ], [
            'faktur_ids.required' => 'Pilih minimal satu Faktur Pembelian untuk diverifikasi.',
            'faktur_ids.min'      => 'Pilih minimal satu Faktur Pembelian untuk diverifikasi.',
        ]);

        $fakturIds = $validated['faktur_ids'];
        $tglJurnal = $validated['tgl_jurnal'] ?? null;
        $user = Auth::user();
        $processedCount = 0;

        try {
            DB::transaction(function () use ($fakturIds, $tglJurnal, $user, &$processedCount) {
                foreach ($fakturIds as $hutangId) {
                    $this->hutangService->verifikasiDanPostingJurnal(
                        (int) $hutangId,
                        $tglJurnal,
                        [],
                        $user
                    );
                    $processedCount++;
                }
            });

            $message = "Berhasil memverifikasi {$processedCount} Faktur Pembelian (POSTED) dan menerbitkan Jurnal Umum.";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'count'   => $processedCount,
                ]);
            }

            return redirect()->route('keuangan.verifikasi_jurnal.index', ['tab' => 'pembelian'])->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses verifikasi masal Faktur Pembelian: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memproses verifikasi masal Faktur Pembelian: ' . $e->getMessage());
        }
    }

    /**
     * Preview baris jurnal majemuk untuk Faktur Penjualan sebelum diposting.
     */
    public function previewPenjualan(int $id): JsonResponse
    {
        try {
            $data = $this->fakturPenjualanService->buildPreviewJurnalFaktur($id);

            return response()->json([
                'success' => true,
                'data'    => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat preview jurnal faktur penjualan: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Verifikasi Faktur Penjualan dan Terbitkan Jurnal Umum oleh Bagian Akuntansi.
     */
    public function verifikasiPenjualan(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'tgl_jurnal'          => 'nullable|date',
            'lines'               => 'nullable|array',
            'lines.*.coa_id'      => 'nullable|integer|exists:mst_coa,coa_id',
            'lines.*.kode_akun'   => 'nullable|string',
            'lines.*.debet'       => 'nullable|numeric|min:0',
            'lines.*.kredit'      => 'nullable|numeric|min:0',
            'lines.*.keterangan'  => 'nullable|string|max:500',
        ]);

        try {
            $tglJurnal = $request->input('tgl_jurnal');
            $customLines = $request->input('lines', []);

            $faktur = $this->fakturPenjualanService->verifikasiDanPostingJurnal(
                $id,
                Auth::user(),
                $tglJurnal,
                is_array($customLines) ? $customLines : []
            );

            $message = "Faktur Penjualan {$faktur->faktur_no} berhasil diverifikasi (POSTED) dan Jurnal Umum telah diterbitkan.";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'   => true,
                    'message'   => $message,
                    'faktur_id' => $faktur->faktur_id,
                    'faktur_no' => $faktur->faktur_no,
                    'jurnal_id' => $faktur->jurnal_id,
                ]);
            }

            return redirect()->route('keuangan.verifikasi_jurnal.index', ['tab' => 'penjualan'])->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memverifikasi faktur penjualan: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memverifikasi faktur penjualan: ' . $e->getMessage());
        }
    }

    /**
     * Verifikasi Masal Faktur Penjualan dan Terbitkan Jurnal Umum Sekaligus.
     */
    public function verifikasiPenjualanBatch(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'faktur_ids'   => 'required|array|min:1',
            'faktur_ids.*' => 'required|integer|exists:dat_faktur_hdr,faktur_id',
            'tgl_jurnal'   => 'nullable|date',
        ], [
            'faktur_ids.required' => 'Pilih minimal satu Faktur Penjualan untuk diverifikasi.',
            'faktur_ids.min'      => 'Pilih minimal satu Faktur Penjualan untuk diverifikasi.',
        ]);

        $fakturIds = $validated['faktur_ids'];
        $tglJurnal = $validated['tgl_jurnal'] ?? null;
        $user = Auth::user();
        $processedCount = 0;

        try {
            DB::transaction(function () use ($fakturIds, $tglJurnal, $user, &$processedCount) {
                foreach ($fakturIds as $fakturId) {
                    $this->fakturPenjualanService->verifikasiDanPostingJurnal(
                        (int) $fakturId,
                        $user,
                        $tglJurnal,
                        []
                    );
                    $processedCount++;
                }
            });

            $message = "Berhasil memverifikasi {$processedCount} Faktur Penjualan (POSTED) dan menerbitkan Jurnal Umum.";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'count'   => $processedCount,
                ]);
            }

            return redirect()->route('keuangan.verifikasi_jurnal.index', ['tab' => 'penjualan'])->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses verifikasi masal Faktur Penjualan: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', 'Gagal memproses verifikasi masal Faktur Penjualan: ' . $e->getMessage());
        }
    }
}

<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\Gudang\DatStokBatch;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstKaryawan;
use App\Models\Produksi\DatProduksiHdr;
use App\Models\Produksi\DatProduksiDtl;
use App\Services\Produksi\LaporanKemasOperatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Exception;

class PackagingOperatorController extends Controller
{
    protected LaporanKemasOperatorService $operatorService;

    public function __construct(LaporanKemasOperatorService $operatorService)
    {
        $this->operatorService = $operatorService;
    }

    /**
     * Form Input Pengemasan Lapangan (Mobile-First untuk Operator HP)
     */
    public function create(): View
    {
        // 1. Barang Jadi (FG) - Filter ketat HANYA barang Finished Goods (FG)
        $barangJadiList = MstBarang::with(['satuanDasar', 'jenisBarang'])
            ->whereHas('jenisBarang', function ($q) {
                $q->where('jenis_barang_cd', 'FG');
            })
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('barang_nm')
            ->get();

        // 2. Varian Output WIP Hasil Masak Dapur (Option A)
        $wipList = DatProduksiDtl::with(['produksi', 'barang.satuanDasar'])
            ->where('deleted_st', false)
            ->whereHas('produksi', function ($q) {
                $q->where('deleted_st', false)
                  ->where('status_cd', '!=', 'VOID');
            })
            ->where('qty_kg', '>', 0)
            ->orderByDesc('output_id')
            ->get();

        // Lembar Masak WIP Curah - Diurutkan FIFO dengan eager loading detail output
        $produksiList = DatProduksiHdr::with(['details.barang.satuanDasar'])
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->orderBy('produksi_tgl', 'asc')
            ->orderBy('produksi_id', 'asc')
            ->get();

        // 3. Karyawan (Operator)
        $karyawanList = MstKaryawan::where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('karyawan_nm')
            ->get();

        // 4. Bumbu Tabur (Seasoning) - Khusus bahan penolong / bumbu tabur (Bukan FG/WIP)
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
            ->whereHas('jenisBarang', function ($q) {
                $q->whereNotIn('jenis_barang_cd', ['FG', 'WIP', 'BB', 'RAW']);
            })
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('barang_nm')
            ->get();

        // 5. Plastik Kemasan (Roll & Pouch)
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

        // 6. Karton Box (Dus)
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

        // 7. Lakban (Selotip / Tape - Filter Khusus Lakban Pabrik)
        $lakbanList = MstBarang::with('satuanDasar')
            ->where(function ($q) {
                $q->where('barang_nm', 'ILIKE', '%lakban%')
                  ->orWhere('barang_cd', 'ILIKE', '%lkb%')
                  ->orWhere('barang_nm', 'ILIKE', '%tape%')
                  ->orWhere('barang_nm', 'ILIKE', '%selotip%');
            })
            ->whereHas('jenisBarang', fn($q) => $q->whereNotIn('jenis_barang_cd', ['FG', 'WIP', 'BB', 'RAW']))
            ->where('active_st', true)
            ->where('deleted_st', false)
            ->orderBy('barang_nm')
            ->get();

        // 8. Plastik / Kertas Expired (Label Batch Kadaluarsa)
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

        // 9. Kemasan Lainnya / Tambahan (Plastik Bal, Tali Rafia, Stiker, Sarung Tangan, dll)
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

        // 10. Data Stok Karton Sirkular untuk Alokasi Otomatis (berdasarkan peran di Master Barang)
        $kartonPuteran = MstBarang::findBySirkularRole('KARTON_BEKAS', 'KIF00G-PUT');
        $kartonBaru = MstBarang::findBySirkularRole('KARTON_BARU', 'KIF00G-BP1');
        $kartonReject = MstBarang::findBySirkularRole('KARTON_RUSAK', 'KMS-KTN-REJ');
        $stokKartonPuteran = $kartonPuteran ? (float) DatStokBatch::where('barang_id', $kartonPuteran->barang_id)->where('deleted_st', false)->sum('sisa_qty') : 0;
        $stokKartonBaru = $kartonBaru ? (float) DatStokBatch::where('barang_id', $kartonBaru->barang_id)->where('deleted_st', false)->sum('sisa_qty') : 0;
        $stokKartonReject = $kartonReject ? (float) DatStokBatch::where('barang_id', $kartonReject->barang_id)->where('deleted_st', false)->sum('sisa_qty') : 0;

        return view('produksi.packaging_operator.create', compact(
            'barangJadiList',
            'wipList',
            'produksiList',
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
            'stokKartonReject'
        ));
    }

    /**
     * Simpan Laporan Pengemasan dari HP Operator
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'tgl_kemas'                    => 'required|date',
            'shift'                        => 'required|string',
            'pakai_id'                     => 'nullable|exists:dat_pakai_hdr,pakai_id',
            'operator_nama'                => 'required|string|max:150',
            'jumlah_personil'              => 'required|integer|min:1',
            'jumlah_mesin'                 => 'required|integer|min:1',
            'output_id'                    => 'nullable|exists:dat_produksi_dtl,output_id',
            'wip_barang_id'                => 'nullable|exists:mst_barang,barang_id',
            'produksi_id'                  => 'nullable|exists:dat_produksi_hdr,produksi_id',
            'barang_jadi_id'               => 'required|exists:mst_barang,barang_id',
            'hasil_karton_qty'             => 'required|numeric|min:0.0001',
            'hasil_pack_qty'               => 'nullable|numeric|min:0',
            'tarik_pack_lalu_qty'          => 'nullable|numeric|min:0',
            'karton_puteran_qty'           => 'nullable|numeric|min:0',
            'karton_baru_qty'              => 'nullable|numeric|min:0',
            'karton_reject_qty'            => 'nullable|numeric|min:0',
            'karton_puteran_barang_id'     => 'nullable|exists:mst_barang,barang_id',
            'karton_baru_barang_id'        => 'nullable|exists:mst_barang,barang_id',
            'karton_reject_barang_id'      => 'nullable|exists:mst_barang,barang_id',
            'lakban_barang_id'             => 'nullable|exists:mst_barang,barang_id',
            'lakban_satuan_mode'           => 'nullable|string|in:CM,GRAM',
            'lakban_qty'                   => 'nullable|numeric|min:0',
            'lakban_atas_gr'               => 'nullable|numeric|min:0',
            'lakban_bawah_gr'              => 'nullable|numeric|min:0',
            'expired_barang_id'            => 'nullable|exists:mst_barang,barang_id',
            'expired_qty'                  => 'nullable|numeric|min:0',
            'kemasan_lain_barang_id'       => 'nullable|exists:mst_barang,barang_id',
            'kemasan_lain_qty'             => 'nullable|numeric|min:0',
            'kemasan_tambahan'             => 'nullable|array',
            'kemasan_tambahan.*.barang_id' => 'nullable|exists:mst_barang,barang_id',
            'kemasan_tambahan.*.qty'       => 'nullable|numeric|min:0',
        ], [
            'tgl_kemas.required'        => 'Tanggal kemas wajib diisi.',
            'operator_nama.required'    => 'Nama operator/leader wajib diisi.',
            'barang_jadi_id.required'   => 'Silakan pilih produk barang jadi yang dikemas.',
            'hasil_karton_qty.required' => 'Jumlah karton/kemasan hasil jadi wajib diisi.',
            'hasil_karton_qty.min'      => 'Jumlah hasil kemas minimal > 0.',
        ]);

        try {
            $user = Auth::user();
            $userName = $user?->name ?? 'Operator Mobile';
            $laporan = $this->operatorService->storeLaporan($request->all(), $user);

            // Langsung terbitkan dokumen Pengemasan (PCK-...) berstatus PENDING_VERIF untuk antrean Verifikasi Gudang FG
            $packPayload = $this->buildPackagingPayloadFromMobile($request, $laporan);
            $packHdr = app(\App\Services\Produksi\PackagingService::class)->storePackaging($packPayload, $userName);

            $this->operatorService->markAsProcessed($laporan->laporan_id, $packHdr->pack_id, $user);

            $barangJadiNm = MstBarang::where('barang_id', $laporan->barang_jadi_id)->value('barang_nm') ?? 'Produk FG';
            $hasilText = number_format((float) $laporan->hasil_karton_qty, 0, ',', '.') . ' ' . ($laporan->satuan_hasil ?: 'KARTON');
            if ((float) ($laporan->hasil_pack_qty ?? 0) > 0) {
                $hasilText .= ' (+' . number_format((float) $laporan->hasil_pack_qty, 0, ',', '.') . ' Pack sisa)';
            }

            return redirect()->route('produksi.packaging.mobile')
                ->with('success', "Setoran {$packHdr->pack_no} ({$barangJadiNm} — {$hasilText}) berhasil dicatat.")
                ->with('saved_pack_ticket', [
                    'laporan_id' => $laporan->laporan_id,
                    'laporan_no' => $laporan->laporan_no,
                    'pack_no'    => $packHdr->pack_no,
                    'barang_nm'  => $barangJadiNm,
                    'hasil_text' => $hasilText,
                ]);
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mengirim laporan: ' . $e->getMessage());
        }
    }

    /**
     * Susun payload DatPackagingHdr dari data input Mobile Operator (langsung PENDING_VERIF).
     */
    protected function buildPackagingPayloadFromMobile(Request $request, \App\Models\Produksi\DatLaporanKemasOperator $laporan): array
    {
        $pakaiId = $request->filled('pakai_id') ? (int) $request->input('pakai_id') : null;
        $pakaiHdr = $pakaiId ? \App\Models\Gudang\DatPakaiHdr::with('details.barang.satuanDasar', 'details.barang.jenisBarang')->find($pakaiId) : null;

        $fgGudang = \App\Models\MasterData\MstGudang::where('tipe_gudang_cd', 'FG')->where('active_st', true)->where('deleted_st', false)->first()
            ?: \App\Models\MasterData\MstGudang::where('active_st', true)->where('deleted_st', false)->first();

        $gudangId = $fgGudang?->gudang_id ?? $pakaiHdr?->gudang_tujuan_id ?? $pakaiHdr?->gudang_id;
        $gudangAsalId = $pakaiHdr?->gudang_id ?? $gudangId;

        $items = [];
        $pushItem = function (?int $barangId, string $kategori, float $qty, ?string $batchNo = null, ?string $satuan = null) use (&$items) {
            if (!$barangId || $qty <= 0) {
                return;
            }
            $brg = MstBarang::with('satuanDasar')->find($barangId);
            if (!$brg) {
                return;
            }
            $items[] = [
                'barang_id'      => (int) $barangId,
                'kategori_bahan' => $kategori,
                'batch_no'       => $batchNo,
                'qty_standar'    => $qty,
                'qty_aktual'     => $qty,
                'satuan_cd'      => $satuan ?: ($brg->satuanDasar?->satuan_cd ?? 'PCS'),
                'harga_satuan'   => (float) ($brg->harga_beli_standar ?? 0),
            ];
        };

        // 1. Curah WIP
        $wipBarangId = $laporan->wip_barang_id;
        $wipQty = (float) ($laporan->wip_qty_kg ?? 0);
        if ($wipBarangId && $wipQty > 0) {
            $pushItem((int) $wipBarangId, 'WIP', $wipQty, $laporan->wip_batch_no, $laporan->wip_satuan ?: 'KG');
        }

        // 2. Bumbu, Plastik, Karton, Lakban, Expired, Kemasan Lain
        $pushItem($laporan->bumbu_barang_id, 'BUMBU', (float) ($laporan->bumbu_qty_kg ?? 0), null, 'KG');
        $pushItem($laporan->plastik_barang_id, 'KEMASAN', (float) ($laporan->plastik_qty ?? 0), null, null);
        $pushItem($laporan->karton_puteran_barang_id, 'KEMASAN', (float) ($laporan->karton_puteran_qty ?? 0), null, 'PCS');
        $pushItem($laporan->karton_baru_barang_id, 'KEMASAN', (float) ($laporan->karton_baru_qty ?? 0), null, 'PCS');
        $pushItem($laporan->karton_reject_barang_id, 'KEMASAN', (float) ($laporan->karton_reject_qty ?? 0), null, 'PCS');
        if ($laporan->karton_barang_id && (float) ($laporan->karton_qty ?? 0) > 0 && (float) ($laporan->karton_puteran_qty ?? 0) <= 0 && (float) ($laporan->karton_baru_qty ?? 0) <= 0) {
            $pushItem($laporan->karton_barang_id, 'KEMASAN', (float) $laporan->karton_qty, null, 'PCS');
        }
        $pushItem($laporan->lakban_barang_id, 'KEMASAN', (float) ($laporan->lakban_qty ?? 0), null, null);
        $pushItem($laporan->expired_barang_id, 'KEMASAN', (float) ($laporan->expired_qty ?? 0), null, null);
        $pushItem($laporan->kemasan_lain_barang_id, 'KEMASAN', (float) ($laporan->kemasan_lain_qty ?? 0), null, null);

        if (is_array($request->input('kemasan_tambahan'))) {
            foreach ($request->input('kemasan_tambahan') as $kt) {
                $pushItem(!empty($kt['barang_id']) ? (int) $kt['barang_id'] : null, 'KEMASAN', (float) ($kt['qty'] ?? 0), null, null);
            }
        }

        // Fallback: jika operator belum mengisi detail bahan tapi sudah tertaut BPPB Lini Packaging, ambil rincian dari BPPB
        if (empty($items) && $pakaiHdr && $pakaiHdr->details->isNotEmpty()) {
            foreach ($pakaiHdr->details as $d) {
                $jCd = strtoupper((string) ($d->barang?->jenisBarang?->jenis_barang_cd ?? ''));
                $kat = ($jCd === 'WIP' || str_starts_with(strtoupper((string) ($d->barang?->barang_cd ?? '')), 'WIP')) ? 'WIP' : 'KEMASAN';
                $items[] = [
                    'barang_id'      => (int) $d->barang_id,
                    'kategori_bahan' => $kat,
                    'batch_no'       => $d->batch_no,
                    'qty_standar'    => (float) $d->qty_keluar,
                    'qty_aktual'     => (float) $d->qty_keluar,
                    'satuan_cd'      => $d->barang?->satuanDasar?->satuan_cd ?? 'PCS',
                    'harga_satuan'   => (float) ($d->harga_satuan ?? 0),
                ];
            }
        }

        return [
            'pack_tgl'                 => $laporan->tgl_kemas ? $laporan->tgl_kemas->format('Y-m-d') : date('Y-m-d'),
            'shift'                    => $laporan->shift ?: 'A',
            'operator_nama'            => $laporan->operator_nama,
            'karyawan_id'              => $laporan->karyawan_id,
            'jumlah_personil'          => (int) ($laporan->jumlah_personil ?: 5),
            'jumlah_mesin'             => (int) ($laporan->jumlah_mesin ?: 2),
            'gudang_id'                => $gudangId,
            'gudang_asal_id'           => $gudangAsalId,
            'barang_jadi_id'           => (int) $laporan->barang_jadi_id,
            'produksi_id'              => $laporan->produksi_id,
            'pakai_id'                 => $pakaiId,
            'target_karton_qty'        => (float) $laporan->hasil_karton_qty,
            'hasil_karton_qty'         => (float) $laporan->hasil_karton_qty,
            'hasil_pack_qty'           => (float) ($laporan->hasil_pack_qty ?? 0),
            'tarik_pack_lalu_qty'      => (float) ($laporan->tarik_pack_lalu_qty ?? 0),
            'satuan_hasil'             => $laporan->satuan_hasil ?: 'KARTON',
            'lakban_atas_gr'           => (float) ($laporan->lakban_atas_gr ?? 0),
            'lakban_bawah_gr'          => (float) ($laporan->lakban_bawah_gr ?? 0),
            'catatan_txt'              => $laporan->catatan,
            'items'                    => $items,
        ];
    }

    /**
     * Riwayat Laporan Pengemasan Lapangan di HP Operator
     */
    public function index(Request $request): View
    {
        $filters = [
            'search'         => $request->input('search'),
            'tgl_kemas'      => $request->input('tgl_kemas', now()->toDateString()),
            'shift'          => $request->input('shift'),
            'status_cd'      => $request->input('status_cd'),
            'barang_jadi_id' => $request->input('barang_jadi_id'),
        ];

        $laporanList = $this->operatorService->getLaporanListPaginated($filters, 15);

        return view('produksi.packaging_operator.index', compact('laporanList', 'filters'));
    }

    /**
     * Detail Lembar Bukti Laporan Operator
     */
    public function show(int $id): View
    {
        $laporan = $this->operatorService->getById($id);

        return view('produksi.packaging_operator.show', compact('laporan'));
    }

    /**
     * API JSON: Daftar Laporan yang Belum Ditarik Office (untuk Picker di form HPP FG)
     */
    public function ajaxUnprocessed(): JsonResponse
    {
        $list = $this->operatorService->getUnprocessedLaporanList();

        return response()->json([
            'status' => 'success',
            'count'  => $list->count(),
            'data'   => $list,
        ]);
    }
}

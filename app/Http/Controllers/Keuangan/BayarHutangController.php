<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\DatBayarHutangHdr;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\Keuangan\DatPengajuanBayarHutang;
use App\Models\MasterData\MstSupplier;
use App\Services\Keuangan\KasBankService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class BayarHutangController extends Controller
{
    protected KasBankService $kasBankService;

    public function __construct(KasBankService $kasBankService)
    {
        $this->kasBankService = $kasBankService;
    }

    /**
     * Riwayat Pelunasan Hutang Supplier (Bukti Kas Keluar Pembelian - BKK AP)
     */
    public function index(Request $request): View|RedirectResponse
    {
        // Backward compatibility: alihkan ?tab=operasional ke halaman Kas Keluar Operasional mandiri
        if ($request->input('tab') === 'operasional') {
            return redirect()->route('keuangan.kas_keluar.index', $request->except(['tab', 'page']));
        }

        $filters = [
            'kas_bank_id'  => $request->input('kas_bank_id'),
            'metode_bayar' => $request->input('metode_bayar'),
            'search'       => $request->input('search'),
            'tgl_mulai'    => $request->input('tgl_mulai'),
            'tgl_selesai'  => $request->input('tgl_selesai'),
        ];

        $bayarList = $this->kasBankService->getBayarListPaginated($filters, 15);
        $kasBanks = $this->kasBankService->getAllKasBank();

        $countHutang = DatBayarHutangHdr::where('deleted_st', false)->count();
        $totalHutang = (float) DatBayarHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->sum('total_bayar');

        return view('keuangan.bayar.index', compact(
            'bayarList',
            'kasBanks',
            'filters',
            'countHutang',
            'totalHutang'
        ));
    }

    /**
     * Form Pembayaran Tagihan (Bisa 1 Invoice atau Banyak Invoice dari Supplier yang sama)
     */
    public function create(Request $request): View
    {
        $hutangId = $request->input('hutang_id');
        $supplierId = $request->input('supplier_id');

        $selectedHutang = null;
        if ($hutangId) {
            $selectedHutang = DatHutangHdr::with('supplier')->where('deleted_st', false)->find($hutangId);
            if ($selectedHutang) {
                $supplierId = $selectedHutang->supplier_id;
            }
        }

        // Ambil semua tagihan yang belum lunas dan sudah diverifikasi Akuntansi (POSTED)
        $unpaidHutang = DatHutangHdr::with('supplier')
            ->where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->get();

        $kasBanks = $this->kasBankService->getAllKasBank();
        $suppliers = MstSupplier::where('deleted_st', false)->where('active_st', true)->orderBy('supplier_nm')->get();

        $unpaidCounts = DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->selectRaw('supplier_id, count(*) as count_tagihan, sum(sisa_hutang) as total_sisa, min(tgl_jatuh_tempo) as min_tempo')
            ->groupBy('supplier_id')
            ->get()
            ->keyBy('supplier_id');

        return view('keuangan.bayar.create', compact('selectedHutang', 'unpaidHutang', 'kasBanks', 'suppliers', 'supplierId', 'unpaidCounts'));
    }

    /**
     * Ajukan Pembayaran Tagihan (dieksekusi setelah disetujui atasan)
     */
    public function store(Request $request): RedirectResponse
    {
        // Filter hanya baris alokasi tagihan yang dipilih dan memiliki nominal > 0
        $rawAllocations = $request->input('allocations', []);
        $filteredAllocations = collect($rawAllocations)
            ->filter(function ($item) {
                return isset($item['nominal_bayar']) && (float)$item['nominal_bayar'] > 0;
            })
            ->values()
            ->all();

        $request->merge(['allocations' => $filteredAllocations]);

        $request->validate([
            'kas_bank_id'                 => 'required|exists:mst_kas_bank,kas_bank_id',
            'tgl_bayar'                   => 'required|date',
            'metode_bayar'                => 'required|string',
            'allocations'                 => 'required|array|min:1',
            'allocations.*.hutang_id'     => 'required|exists:dat_hutang_hdr,hutang_id',
            'allocations.*.nominal_bayar' => 'required|numeric|min:0.01',
        ], [
            'kas_bank_id.required'                 => 'Silakan pilih rekening/kas sumber pembayaran.',
            'allocations.required'                 => 'Pilih minimal 1 tagihan dengan mencentang atau mengisi nominal bayar.',
            'allocations.min'                      => 'Pilih minimal 1 tagihan dengan mencentang atau mengisi nominal bayar.',
            'allocations.*.nominal_bayar.min'      => 'Nominal pembayaran tagihan minimal Rp 1.',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $menunggu = null;
                $total = 0;
                $allocations = $request->input('allocations');

                foreach ($allocations as $a) {
                    // Kunci faktur agar dua pengajuan bersamaan tidak melebihi sisa hutang
                    $h = DatHutangHdr::where('deleted_st', false)->lockForUpdate()->find($a['hutang_id']);
                    $menunggu ??= DatPengajuanBayarHutang::nominalMenunggu();

                    if (!$h || $h->status_cd !== 'POSTED') {
                        throw new Exception('Faktur belum diverifikasi atau sudah tidak tersedia.');
                    }

                    $tersedia = (float) $h->sisa_hutang - ($menunggu[$h->hutang_id] ?? 0);
                    if ((float) $a['nominal_bayar'] > $tersedia + 0.01) {
                        throw new Exception("Nominal {$h->hutang_no} melebihi sisa yang bisa diajukan (Rp "
                            . number_format(max(0, $tersedia), 0, ',', '.') . '). Cek pengajuan yang masih menunggu.');
                    }

                    $menunggu[$h->hutang_id] = ($menunggu[$h->hutang_id] ?? 0) + (float) $a['nominal_bayar'];
                    $total += (float) $a['nominal_bayar'];
                }

                DatPengajuanBayarHutang::create([
                    'kas_bank_id'   => $request->input('kas_bank_id'),
                    'tgl_bayar'     => $request->input('tgl_bayar'),
                    'total_bayar'   => $total,
                    'payload'       => $request->except('_token'),
                    'diajukan_oleh' => Auth::id(),
                ]);
            });

            return redirect()->route('keuangan.bayar.index')
                ->with('success', 'Pengajuan pembayaran terkirim. Menunggu persetujuan atasan.');
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mengajukan pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Lembar Bukti Kas/Bank Keluar (BKK) Siap Cetak A4 / Thermal
     */
    public function show(int $id): View
    {
        $bkk = DatBayarHutangHdr::with([
            'supplier',
            'kasBank',
            'details.hutang.supplier',
        ])->where('deleted_st', false)->findOrFail($id);

        return view('keuangan.bayar.show', compact('bkk'));
    }

    /**
     * Batalkan / Void Transaksi Pembayaran BKK
     */
    public function void(int $id): RedirectResponse
    {
        try {
            $bkk = DatBayarHutangHdr::where('deleted_st', false)->findOrFail($id);
            $this->kasBankService->voidPembayaran($bkk, Auth::user());

            return redirect()->route('keuangan.bayar.index')
                ->with('success', "Pembayaran {$bkk->bayar_no} berhasil dibatalkan (VOID) dan saldo telah dikembalikan.");
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal membatalkan pembayaran: ' . $e->getMessage());
        }
    }
}

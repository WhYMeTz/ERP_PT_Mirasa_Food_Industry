<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\DatKasMutasi;
use App\Models\Keuangan\MstKasBank;
use App\Services\Keuangan\KasBankService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Exception;

class KasBankController extends Controller
{
    protected KasBankService $kasBankService;

    public function __construct(KasBankService $kasBankService)
    {
        $this->kasBankService = $kasBankService;
    }

    /**
     * Halaman Utama Saldo Akun Kas & Rekening Bank
     */
    public function index(Request $request): View
    {
        $filters = [
            'search'    => trim((string) $request->input('search', '')),
            'tipe_akun' => strtoupper(trim((string) $request->input('tipe_akun', 'ALL'))),
        ];

        if (!in_array($filters['tipe_akun'], ['ALL', 'BANK', 'KAS'], true)) {
            $filters['tipe_akun'] = 'ALL';
        }

        $allKasBanks = $this->kasBankService->getAllKasBank();
        $kasBanks = ($filters['search'] !== '' || $filters['tipe_akun'] !== 'ALL')
            ? $this->kasBankService->getAllKasBank([
                'search'    => $filters['search'],
                'tipe_akun' => $filters['tipe_akun'] === 'ALL' ? null : $filters['tipe_akun'],
            ])
            : $allKasBanks;

        $coaList = $this->kasBankService->getCoaOptions();
        $accountsDetailMap = $this->kasBankService->getAccountDetailMap($allKasBanks, 5);

        $totalSaldo = (float) $allKasBanks->sum('saldo_berjalan');
        $totalKas = (float) $allKasBanks->where('tipe_akun', 'KAS')->sum('saldo_berjalan');
        $totalBank = (float) $allKasBanks->where('tipe_akun', 'BANK')->sum('saldo_berjalan');
        $totalAkun = $allKasBanks->count();
        $countBank = $allKasBanks->where('tipe_akun', 'BANK')->count();
        $countKas = $allKasBanks->where('tipe_akun', 'KAS')->count();
        $coaMappedCount = $allKasBanks->filter(fn ($kb) => !empty($kb->coa_id) && $kb->coa !== null)->count();

        $mutasiHariIni = DatKasMutasi::where('deleted_st', false)
            ->whereDate('tgl_mutasi', now()->toDateString())
            ->count();

        return view('keuangan.kas_bank.index', compact(
            'kasBanks',
            'allKasBanks',
            'coaList',
            'accountsDetailMap',
            'filters',
            'totalSaldo',
            'totalKas',
            'totalBank',
            'totalAkun',
            'countBank',
            'countKas',
            'coaMappedCount',
            'mutasiHariIni'
        ));
    }

    /**
     * Tambah Akun Kas/Bank Baru
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'kode_akun'      => 'required|string|max:50|unique:mst_kas_bank,kode_akun',
            'nama_akun'      => 'required|string|max:150',
            'tipe_akun'      => 'required|in:KAS,BANK',
            'coa_id'         => 'nullable|integer|exists:mst_coa,coa_id',
            'saldo_awal'     => 'nullable|numeric|min:0',
            'nomor_rekening' => 'nullable|string|max:100',
            'atas_nama'      => 'nullable|string|max:150',
            'bank_nama'      => 'nullable|string|max:100',
            'cabang'         => 'nullable|string|max:100',
            'keterangan'     => 'nullable|string|max:255',
        ], [
            'kode_akun.required' => 'Kode akun wajib diisi.',
            'kode_akun.unique'   => 'Kode akun sudah terdaftar dalam sistem.',
            'nama_akun.required' => 'Nama rekening atau kas wajib diisi.',
            'tipe_akun.required' => 'Tipe akun wajib dipilih.',
            'coa_id.exists'      => 'Akun COA akuntansi yang dipilih tidak ditemukan.',
        ]);

        try {
            $user = Auth::user();
            $kasBank = $this->kasBankService->createKasBank($request->all(), $user);

            return redirect()->route('keuangan.kas_bank.index')
                ->with('success', "Akun Kas/Bank '{$kasBank->nama_akun}' ({$kasBank->kode_akun}) berhasil ditambahkan.");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan akun: ' . $e->getMessage());
        }
    }

    /**
     * Perbarui Data Akun Kas/Bank
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $kasBank = MstKasBank::where('deleted_st', false)->findOrFail($id);

        $request->validate([
            'nama_akun'      => 'required|string|max:150',
            'coa_id'         => 'nullable|integer|exists:mst_coa,coa_id',
            'nomor_rekening' => 'nullable|string|max:100',
            'atas_nama'      => 'nullable|string|max:150',
            'bank_nama'      => 'nullable|string|max:100',
            'cabang'         => 'nullable|string|max:100',
            'keterangan'     => 'nullable|string|max:255',
        ], [
            'nama_akun.required' => 'Nama rekening atau kas wajib diisi.',
            'coa_id.exists'      => 'Akun COA akuntansi yang dipilih tidak ditemukan.',
        ]);

        try {
            $user = Auth::user();
            $this->kasBankService->updateKasBank($kasBank, $request->all(), $user);

            return redirect()->route('keuangan.kas_bank.index')
                ->with('success', "Informasi rekening '{$kasBank->nama_akun}' berhasil diperbarui.");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui rekening: ' . $e->getMessage());
        }
    }

    /**
     * Hapus / Nonaktifkan Akun Kas/Bank
     */
    public function destroy($id): RedirectResponse
    {
        $kasBank = MstKasBank::where('deleted_st', false)->findOrFail($id);

        try {
            $user = Auth::user();
            $namaAkun = $kasBank->nama_akun;
            $isSoftDeleted = $this->kasBankService->deleteKasBank($kasBank, $user);

            if ($isSoftDeleted) {
                return redirect()->route('keuangan.kas_bank.index')
                    ->with('success', "Akun '{$namaAkun}' berhasil dihapus dari sistem.");
            } else {
                return redirect()->route('keuangan.kas_bank.index')
                    ->with('info', "Akun '{$namaAkun}' memiliki riwayat transaksi/pembayaran, sehingga statusnya dinonaktifkan (diarsipkan) untuk menjaga integritas pembukuan.");
            }
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus akun: ' . $e->getMessage());
        }
    }

    /**
     * Transfer Dana Antar Kas & Bank
     */
    public function transfer(Request $request): RedirectResponse
    {
        $request->validate([
            'kas_bank_asal_id'   => 'required|integer|exists:mst_kas_bank,kas_bank_id',
            'kas_bank_tujuan_id' => 'required|integer|different:kas_bank_asal_id|exists:mst_kas_bank,kas_bank_id',
            'nominal'            => 'required|numeric|min:1',
            'tgl_mutasi'         => 'required|date',
            'keterangan'         => 'nullable|string|max:255',
        ]);

        try {
            $user = Auth::user();
            $result = $this->kasBankService->transferDana($request->all(), $user);

            $nominalFormat = 'Rp ' . number_format($result['nominal'], 0, ',', '.');
            $jurnalNo = $result['jurnal']->jurnal_no ?? '-';
            return redirect()->route('keuangan.kas_bank.index')
                ->with('success', "Transfer dana {$nominalFormat} dari [{$result['kas_asal']->nama_akun}] ke [{$result['kas_tujuan']->nama_akun}] berhasil dibukukan (Ref: {$result['ref_no']}, Jurnal: {$jurnalNo}).");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Transfer dana gagal: ' . $e->getMessage());
        }
    }

    /**
     * Penyesuaian Saldo / Opname Fisik
     */
    public function penyesuaian(Request $request): RedirectResponse
    {
        $request->validate([
            'kas_bank_id'      => 'required|integer|exists:mst_kas_bank,kas_bank_id',
            'saldo_fisik_baru' => 'required|numeric|min:0',
            'tgl_mutasi'       => 'required|date',
            'keterangan'       => 'required|string|max:255',
        ]);

        try {
            $kasBank = MstKasBank::where('deleted_st', false)->findOrFail($request->kas_bank_id);
            $user = Auth::user();

            $mutasi = $this->kasBankService->penyesuaianSaldo(
                $kasBank,
                (float)$request->saldo_fisik_baru,
                $request->tgl_mutasi,
                $request->keterangan,
                $user
            );

            $selisihFormat = 'Rp ' . number_format($mutasi->nominal, 0, ',', '.');
            $simbol = ($mutasi->tipe_mutasi === 'MASUK') ? '+' : '-';
            return redirect()->route('keuangan.kas_bank.index')
                ->with('success', "Penyesuaian saldo akun [{$kasBank->nama_akun}] berhasil dibukukan dengan selisih {$simbol}{$selisihFormat} (Ref: {$mutasi->ref_no}).");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Penyesuaian saldo gagal: ' . $e->getMessage());
        }
    }

    /**
     * Halaman Buku Mutasi Kas & Bank (Cash & Bank Ledger)
     */
    public function mutasi(Request $request): View
    {
        $filters = [
            'kas_bank_id'     => $request->input('kas_bank_id'),
            'tipe_mutasi'     => $request->input('tipe_mutasi'),
            'jenis_transaksi' => $request->input('jenis_transaksi'),
            'search'          => trim((string) $request->input('search', '')),
            'tgl_mulai'       => $request->input('tgl_mulai'),
            'tgl_selesai'     => $request->input('tgl_selesai'),
        ];

        $mutasiList = $this->kasBankService->getMutasiPaginated($filters, 25);
        $kasBanks = $this->kasBankService->getAllKasBank();

        $baseQuery = DatKasMutasi::where('deleted_st', false);
        if (!empty($filters['kas_bank_id'])) {
            $baseQuery->where('kas_bank_id', $filters['kas_bank_id']);
        }
        if (!empty($filters['jenis_transaksi'])) {
            $baseQuery->where('jenis_transaksi', $filters['jenis_transaksi']);
        }
        if (!empty($filters['search'])) {
            $keyword = '%' . mb_strtolower($filters['search']) . '%';
            $baseQuery->where(function ($q) use ($keyword) {
                $q->whereRaw('LOWER(COALESCE(ref_no, \'\')) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(COALESCE(keterangan, \'\')) LIKE ?', [$keyword])
                    ->orWhereHas('kasBank', function ($kq) use ($keyword) {
                        $kq->whereRaw('LOWER(nama_akun) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(kode_akun) LIKE ?', [$keyword]);
                    });
            });
        }
        if (!empty($filters['tgl_mulai'])) {
            $baseQuery->where('tgl_mutasi', '>=', $filters['tgl_mulai']);
        }
        if (!empty($filters['tgl_selesai'])) {
            $baseQuery->where('tgl_mutasi', '<=', $filters['tgl_selesai']);
        }

        $countAll = (clone $baseQuery)->count();
        $countMasuk = (clone $baseQuery)->where('tipe_mutasi', 'MASUK')->count();
        $countKeluar = (clone $baseQuery)->where('tipe_mutasi', 'KELUAR')->count();

        $totalMasuk = (float) (clone $baseQuery)->where('tipe_mutasi', 'MASUK')->sum('nominal');
        $totalKeluar = (float) (clone $baseQuery)->where('tipe_mutasi', 'KELUAR')->sum('nominal');
        $netFlow = $totalMasuk - $totalKeluar;

        $jenisLabels = [
            'PENERIMAAN_KAS'          => 'Penerimaan Kas (BKM)',
            'PENGELUARAN_OPERASIONAL' => 'Kas Keluar Operasional (BKK)',
            'BAYAR_HUTANG'            => 'Pelunasan Hutang (AP)',
            'BAYAR_PIUTANG'           => 'Penerimaan Piutang (AR)',
            'MUTASI_KAS'              => 'Transfer Antar Kas/Bank',
            'PENYESUAIAN'             => 'Penyesuaian / Opname',
            'SALDO_AWAL'              => 'Saldo Awal',
            'VOID_KAS_MASUK'          => 'Pembatalan BKM (Void)',
            'VOID_KAS_KELUAR'         => 'Pembatalan BKK (Void)',
        ];

        $existingJenis = DatKasMutasi::where('deleted_st', false)
            ->whereNotNull('jenis_transaksi')
            ->distinct()
            ->pluck('jenis_transaksi')
            ->all();

        foreach ($existingJenis as $jenisCode) {
            if (!isset($jenisLabels[$jenisCode])) {
                $jenisLabels[$jenisCode] = str_replace('_', ' ', ucwords(strtolower($jenisCode), '_'));
            }
        }

        return view('keuangan.kas_bank.mutasi', compact(
            'mutasiList',
            'kasBanks',
            'filters',
            'jenisLabels',
            'countAll',
            'countMasuk',
            'countKeluar',
            'totalMasuk',
            'totalKeluar',
            'netFlow'
        ));
    }

    /**
     * Rekening Koran Bank Resmi (Official Bank Statement)
     */
    public function rekeningKoran(Request $request): View
    {
        $kasBanks = $this->kasBankService->getAllKasBank();

        $selectedKasBankId = (int)$request->input('kas_bank_id');
        if (!$selectedKasBankId && $kasBanks->isNotEmpty()) {
            $selectedKasBankId = $kasBanks->first()->kas_bank_id;
        }

        $preset = $request->input('preset', 'this_month');
        $now = now();

        switch ($preset) {
            case 'today':
                $startDate = $now->toDateString();
                $endDate = $now->toDateString();
                $presetLabel = 'Hari Ini (' . $now->format('d/m/Y') . ')';
                break;
            case 'last_month':
                $last = $now->copy()->subMonth();
                $startDate = $last->startOfMonth()->toDateString();
                $endDate = $last->endOfMonth()->toDateString();
                $presetLabel = 'Bulan Lalu (' . $last->translatedFormat('F Y') . ')';
                break;
            case 'this_year':
                $startDate = $now->copy()->startOfYear()->toDateString();
                $endDate = $now->copy()->endOfYear()->toDateString();
                $presetLabel = 'Tahun Ini (' . $now->year . ')';
                break;
            case 'custom':
                $startDate = $request->input('start_date') ?: $now->copy()->startOfMonth()->toDateString();
                $endDate = $request->input('end_date') ?: $now->copy()->endOfMonth()->toDateString();
                $presetLabel = Carbon::parse($startDate)->format('d/m/Y') . ' - ' . Carbon::parse($endDate)->format('d/m/Y');
                break;
            case 'this_month':
            default:
                $preset = 'this_month';
                $startDate = $now->copy()->startOfMonth()->toDateString();
                $endDate = $now->copy()->endOfMonth()->toDateString();
                $presetLabel = 'Bulan Ini (' . $now->translatedFormat('F Y') . ')';
                break;
        }

        $statement = null;
        if ($selectedKasBankId) {
            $statement = $this->kasBankService->getRekeningKoran($selectedKasBankId, $startDate, $endDate);
        }

        $isPrint = $request->boolean('print');

        return view('keuangan.kas_bank.rekening-koran', compact(
            'kasBanks',
            'selectedKasBankId',
            'startDate',
            'endDate',
            'preset',
            'presetLabel',
            'statement',
            'isPrint'
        ));
    }
}

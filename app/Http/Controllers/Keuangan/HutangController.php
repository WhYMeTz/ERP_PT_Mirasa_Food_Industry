<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstPajak;
use App\Models\MasterData\MstSupplier;
use App\Services\Keuangan\HutangService;
use App\Services\Keuangan\KasBankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;
use Exception;

class HutangController extends Controller
{
    protected HutangService $hutangService;
    protected KasBankService $kasBankService;

    public function __construct(HutangService $hutangService, KasBankService $kasBankService)
    {
        $this->hutangService = $hutangService;
        $this->kasBankService = $kasBankService;
    }

    /**
     * Halaman Indeks Daftar Hutang Usaha & Tagihan Pembelian (AP)
     */
    public function index(Request $request): View|JsonResponse
    {
        $filters = [
            'status_pembayaran' => $request->input('status_pembayaran'),
            'status_cd'         => $request->input('status_cd'),
            'gudang_id'         => $request->input('gudang_id'),
            'supplier_id'       => $request->input('supplier_id'),
            'tipe_hutang'       => $request->input('tipe_hutang'),
            'status_pajak'      => $request->input('status_pajak'),
            'search'            => $request->input('search'),
            'tgl_dari'          => $request->input('tgl_dari'),
            'tgl_sampai'        => $request->input('tgl_sampai'),
            'tgl_mulai'         => $request->input('tgl_mulai'),
            'tgl_selesai'       => $request->input('tgl_selesai'),
        ];

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 20, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $user = Auth::user();
        $hutangList = $this->hutangService->getAllPaginated($filters, $perPage, $user);

        if ($request->ajax() || $request->boolean('ajax')) {
            return response()->json([
                'html'  => view('keuangan.hutang.partials.table-list', compact('hutangList', 'perPage'))->render(),
                'total' => $hutangList->total(),
            ]);
        }

        $metrics = $this->hutangService->getSummaryMetrics($user);
        $countDraft = $metrics['count_draft'] ?? 0;
        $countPosted = $metrics['count_posted'] ?? 0;
        $suppliers = MstSupplier::where('deleted_st', false)->where('active_st', true)->orderBy('supplier_nm')->get();
        $kasBanks = $this->kasBankService->getAllKasBank();
        $unbilledGrnList = collect($this->hutangService->getUnbilledGrnList(null, null, $user));
        $unbilledGasPeriods = $this->hutangService->getUnbilledGasPeriods($user);
        $agingSummary = $this->hutangService->getApAgingSummary($filters, $user);
        $gudangList = $user ? $user->getAllowedGudangList() : collect();
        $gudangId = $filters['gudang_id'];

        return view('keuangan.hutang.index', compact('hutangList', 'perPage', 'metrics', 'countDraft', 'countPosted', 'suppliers', 'kasBanks', 'filters', 'unbilledGrnList', 'unbilledGasPeriods', 'agingSummary', 'gudangList', 'gudangId'));
    }

    /**
     * Export daftar faktur pembelian ke format CSV UTF-8 BOM (terbuka rapi di Excel).
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'status_pembayaran' => $request->input('status_pembayaran', $request->input('status')),
            'status_cd'         => $request->input('status_cd'),
            'gudang_id'         => $request->input('gudang_id'),
            'supplier_id'       => $request->input('supplier_id'),
            'tipe_hutang'       => $request->input('tipe_hutang'),
            'status_pajak'      => $request->input('status_pajak'),
            'search'            => $request->input('search'),
            'tgl_dari'          => $request->input('tgl_dari', $request->input('start_date')),
            'tgl_sampai'        => $request->input('tgl_sampai', $request->input('end_date')),
            'tgl_mulai'         => $request->input('tgl_mulai'),
            'tgl_selesai'       => $request->input('tgl_selesai'),
        ];

        $rows = $this->hutangService->getAllForExport($filters, Auth::user());
        $filename = 'Daftar_Hutang_Pembelian_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'No. Dokumen',
                'No. Faktur Supplier',
                'No. PO',
                'Supplier',
                'Tipe',
                'Tgl Faktur',
                'Jatuh Tempo',
                'Umur Hutang (Aging Bucket)',
                'Status Dokumen',
                'Status Pembayaran',
                'Total Tagihan',
                'Total Dibayar',
                'Sisa Hutang',
            ]);

            foreach ($rows as $idx => $row) {
                $tipeLabel = match ($row->tipe_hutang) {
                    'GAS_UTILITAS'     => 'Gas Utilitas',
                    'OPERASIONAL_UMUM' => 'Operasional',
                    default            => 'Pembelian Bahan',
                };

                fputcsv($handle, [
                    $idx + 1,
                    $row->hutang_no,
                    $row->no_faktur_supplier ?: '-',
                    $row->po_no ?: '-',
                    $row->supplier?->supplier_nm ?: 'Operasional Pabrik',
                    $tipeLabel,
                    $row->tgl_tagihan ? Carbon::parse($row->tgl_tagihan)->format('Y-m-d') : '-',
                    $row->tgl_jatuh_tempo ? Carbon::parse($row->tgl_jatuh_tempo)->format('Y-m-d') : '-',
                    $this->hutangService->resolveAgingBucket($row),
                    $row->status_cd ?: 'DRAFT',
                    $row->status_pembayaran ?: 'BELUM_LUNAS',
                    number_format((float) $row->total_tagihan, 2, '.', ''),
                    number_format((float) $row->total_dibayar, 2, '.', ''),
                    number_format((float) $row->sisa_hutang, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Form Catat Tagihan Pembelian Baru (Tarik dari GRN)
     */
    public function create(Request $request): View
    {
        $user = Auth::user();
        $unbilledSupplierSummary = $this->hutangService->getUnbilledSupplierSummary($user);
        $suppliers = MstSupplier::where('deleted_st', false)
            ->where('active_st', true)
            ->get()
            ->sortByDesc(function ($s) use ($unbilledSupplierSummary) {
                return $unbilledSupplierSummary[$s->supplier_id] ?? 0;
            })
            ->values();

        $gudangs = $user->getAllowedGudangList();
        $selectedSupplierId = $request->input('supplier_id');

        $rawTerimaIds = $request->input('terima_ids', $request->input('terima_id'));
        $preselectedTerimaIds = collect(is_array($rawTerimaIds) ? $rawTerimaIds : explode(',', (string) $rawTerimaIds))
            ->map(fn ($id) => (int) trim((string) $id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $unbilledGrn = [];
        $uncreditedReturs = [];
        $initialDpBalance = 0.0;
        if ($selectedSupplierId) {
            $unbilledGrn = $this->hutangService->getUnbilledGrnList((int) $selectedSupplierId, null, $user);
            $uncreditedReturs = $this->hutangService->getUncreditedReturList((int) $selectedSupplierId, null, $user);
            $initialDpBalance = $this->hutangService->getAvailableSupplierDpBalance((int) $selectedSupplierId);
        }

        $pajakList = MstPajak::active()
            ->pembelian()
            ->orderBy('is_default', 'desc')
            ->orderBy('pajak_nm')
            ->get();

        $defaultGudangId = MstGudang::resolveDefaultGudangId($user, $gudangs);
        $defaultGudang = $defaultGudangId ? $gudangs->firstWhere('gudang_id', $defaultGudangId) : $gudangs->first();
        $defaultEntityCd = $defaultGudang ? MstGudang::resolveEntityFilterCode($defaultGudang) : 'MFI';
        $previewHutangNo = $this->hutangService->generateHutangNo($defaultEntityCd);

        return view('keuangan.hutang.create', compact('suppliers', 'gudangs', 'selectedSupplierId', 'preselectedTerimaIds', 'unbilledGrn', 'unbilledSupplierSummary', 'pajakList', 'uncreditedReturs', 'initialDpBalance', 'previewHutangNo'));
    }

    private function normalizeDecimalInputs(Request $request): void
    {
        $input = $request->all();
        $headerDecimalKeys = [
            'biaya_ongkir',
            'tonase_kg',
            'ongkir_tarif_per_kg',
            'uang_muka_nominal',
            'total_potongan_retur',
            'total_potongan_item',
            'total_diskon',
            'diskon_persen',
            'pph_persen',
            'total_pph',
            'ppn_persen',
            'total_ppn',
            'dpp_vendor',
            'cng_mmbtu_vendor',
            'cng_nm3_vendor',
            'kurs_jisdor',
            'tarif_usd',
            'total_tagihan',
        ];
        foreach ($headerDecimalKeys as $key) {
            if (isset($input[$key])) {
                $input[$key] = str_replace(',', '.', (string) $input[$key]);
            }
        }
        if (isset($input['items']) && is_array($input['items'])) {
            $itemDecimalKeys = ['harga_satuan', 'qty', 'diskon_persen', 'diskon_nominal', 'potongan_nominal', 'ppn_nominal', 'dpp_nominal'];
            foreach ($input['items'] as $idx => $item) {
                foreach ($itemDecimalKeys as $iKey) {
                    if (isset($item[$iKey])) {
                        $input['items'][$idx][$iKey] = str_replace(',', '.', (string) $item[$iKey]);
                    }
                }
            }
        }
        $request->merge($input);
    }

    /**
     * Simpan Tagihan Pembelian dari GRN
     */
    public function store(Request $request): RedirectResponse
    {
        $this->normalizeDecimalInputs($request);

        $request->validate([
            'supplier_id'              => 'required|exists:mst_supplier,supplier_id',
            'tgl_tagihan'              => 'required|date',
            'tgl_jatuh_tempo'          => 'required|date|after_or_equal:tgl_tagihan',
            'no_faktur_supplier'       => 'nullable|string|max:100',
            'po_no'                    => 'nullable|string|max:100',
            'no_surat_jalan_supplier'  => 'nullable|string|max:100',
            'no_faktur_pajak'          => 'nullable|string|max:100',
            'biaya_ongkir'             => 'nullable|numeric|min:0',
            'tonase_kg'                => 'nullable|numeric|min:0',
            'ongkir_tarif_per_kg'      => 'nullable|numeric|min:0',
            'uang_muka_nominal'        => 'nullable|numeric|min:0',
            'total_potongan_retur'     => 'nullable|numeric|min:0',
            'pph_pajak_id'             => 'nullable|string|max:50',
            'pph_jenis'                => 'nullable|string|max:50',
            'pph_persen'               => 'nullable|numeric|min:0|max:100',
            'total_pph'                => 'nullable|numeric|min:0',
            'is_harga_termasuk_pajak'  => 'nullable|in:0,1,true,false',
            'items'                    => 'required|array|min:1',
            'items.*.barang_id'        => 'nullable|exists:mst_barang,barang_id',
            'items.*.qty'              => 'required|numeric|min:0.0001',
            'items.*.harga_satuan'     => 'required|numeric|min:0',
            'items.*.is_harga_termasuk_pajak' => 'nullable|in:0,1,true,false',
            'lampiran'                 => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'supplier_id.required'           => 'Silakan pilih rekanan supplier.',
            'items.required'                 => 'Minimal harus ada 1 item barang yang ditagihkan.',
            'tgl_jatuh_tempo.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal tagihan.',
            'lampiran.mimes'                 => 'Lampiran harus berformat PDF, JPG, JPEG, atau PNG.',
            'lampiran.max'                   => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $user = Auth::user();
        if (!$user->isSuperAdmin()) {
            $terimaIds = collect($request->input('items', []))
                ->pluck('terima_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();
            if (!empty($terimaIds)) {
                $terimaGudangIds = \App\Models\Gudang\DatTerimaHdr::whereIn('terima_id', $terimaIds)
                    ->pluck('gudang_id')
                    ->all();
                foreach ($terimaGudangIds as $gid) {
                    if (!$user->canAccessGudang($gid ? (int) $gid : null)) {
                        abort(403, 'Anda tidak memiliki hak akses terhadap gudang penerimaan barang yang dipilih.');
                    }
                }
            }
            $returIds = collect($request->input('retur_ids', []))
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();
            if (!empty($returIds)) {
                $returGudangIds = \App\Models\Gudang\DatReturHdr::whereIn('retur_id', $returIds)
                    ->pluck('gudang_id')
                    ->all();
                foreach ($returGudangIds as $gid) {
                    if (!$user->canAccessGudang($gid ? (int) $gid : null)) {
                        abort(403, 'Anda tidak memiliki hak akses terhadap gudang retur yang dipilih.');
                    }
                }
            }
        }

        try {
            $payload = $request->all();
            $payload['lampiran_file'] = $request->file('lampiran');
            $hdr = $this->hutangService->createFromGrn($payload, $user);

            return redirect()->route('keuangan.hutang.show', $hdr->hutang_id)
                ->with('success', "Faktur Pembelian {$hdr->hutang_no} berhasil disimpan sebagai DRAFT sebesar Rp " . number_format($hdr->total_tagihan, 0, ',', '.') . " dan menunggu verifikasi Jurnal oleh tim Akuntansi.");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mencatat tagihan hutang: ' . $e->getMessage());
        }
    }

    /**
     * Form Khusus Tagihan Gas Utilitas Bulanan (Pasca-Bayar Konsinyasi)
     */
    public function createGas(Request $request): View
    {
        $user = Auth::user();
        $periode = $request->input('periode', date('Y-m'));
        $rawPabrik = strtoupper(trim((string) $request->input('pabrik', '')));
        $pabrikOptions = $this->getGasPabrikOptions($user);
        $matchedOpt = ($rawPabrik !== ''
            ? ($pabrikOptions->first(fn ($o) => $o['code'] === $rawPabrik)
                ?? $pabrikOptions->first(fn ($o) => $o['entity_cd'] === $rawPabrik))
            : null)
            ?? $pabrikOptions->first();
        $pabrik = $matchedOpt['code'] ?? '';
        $entityForNo = $matchedOpt['entity_cd'] ?? ($this->hutangService->normalizeLokasiPabrik($pabrik) ?? 'MFI');
        $gasSummary = $this->hutangService->getGasUsageSummary($periode, $pabrik, $user);

        // Cari supplier gas (misal PGN, Samator, Pertamina, atau semua supplier)
        $suppliers = MstSupplier::with('jenisSupplier')
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('supplier_nm')
            ->get();

        $pajakList = MstPajak::active()
            ->pembelian()
            ->orderBy('is_default', 'desc')
            ->orderBy('pajak_nm')
            ->get();

        $previewHutangNo = $this->hutangService->generateHutangNo($entityForNo);

        return view('keuangan.hutang.create-gas', compact('periode', 'pabrik', 'pabrikOptions', 'gasSummary', 'suppliers', 'pajakList', 'previewHutangNo'));
    }

    /**
     * Ambil daftar perusahaan / entitas aktif dari Master Perusahaan (mst_gudang) sesuai hak akses user.
     */
    private function getGasPabrikOptions(?\App\Models\User $user = null): \Illuminate\Support\Collection
    {
        $user = $user ?? Auth::user();
        $isRestricted = $user && !$user->isSuperAdmin();
        $allowedGudangIds = $isRestricted ? $user->getAllowedGudangIds() : null;

        if ($isRestricted && empty($allowedGudangIds)) {
            return collect();
        }

        $query = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->where(function ($q) {
                $q->whereIn('tipe_gudang_cd', ['Pusat', 'Cabang', 'Anak Perusahaan'])
                  ->orWhereNull('tipe_gudang_cd')
                  ->orWhere('tipe_gudang_cd', '');
            })
            ->when($isRestricted, fn ($q) => $q->whereIn('gudang_id', $allowedGudangIds))
            ->orderBy('gudang_id', 'asc');

        $rows = $query->get(['gudang_id', 'gudang_cd', 'gudang_nm', 'tipe_gudang_cd', 'entity_cd']);

        if ($isRestricted && $rows->isEmpty()) {
            $rows = MstGudang::where('deleted_st', false)
                ->where('active_st', true)
                ->whereIn('gudang_id', $allowedGudangIds)
                ->orderBy('gudang_id', 'asc')
                ->get(['gudang_id', 'gudang_cd', 'gudang_nm', 'tipe_gudang_cd', 'entity_cd']);
        }

        $options = $rows->map(function ($g) {
            $code = strtoupper(trim((string) $g->gudang_cd));
            $name = trim((string) ($g->gudang_nm ?? $code));
            $tipe = trim((string) ($g->tipe_gudang_cd ?: 'Pusat'));
            $entity = MstGudang::resolveEntityFilterCode($g);
            return [
                'gudang_id' => (int) $g->gudang_id,
                'code'      => $code,
                'entity_cd' => $entity,
                'label'     => "{$name} — {$tipe} ({$code})",
            ];
        })->values();

        if ($options->isEmpty() && !$isRestricted) {
            return collect([
                ['code' => 'MFI-PST', 'entity_cd' => 'MFI', 'label' => 'PT Mirasa Food Industry — Pusat (MFI-PST)'],
                ['code' => 'CV-BMB', 'entity_cd' => 'BMB', 'label' => 'CV Bahtera Mandiri Bersama — Anak Perusahaan (CV-BMB)'],
            ]);
        }

        return $options;
    }

    /**
     * Simpan Tagihan Gas Utilitas Bulanan
     */
    public function storeGas(Request $request): RedirectResponse
    {
        $request->validate([
            'supplier_id'             => 'required|exists:mst_supplier,supplier_id',
            'periode_bulan'           => 'required|string',
            'lokasi_pabrik'           => 'required|string|max:50',
            'tgl_tagihan'             => 'required|date',
            'tgl_jatuh_tempo'         => 'required|date',
            'no_faktur_supplier'      => 'nullable|string|max:100',
            'no_surat_jalan_supplier' => 'nullable|string|max:100',
            'no_faktur_pajak'         => 'nullable|string|max:100',
            'cng_mmbtu_vendor'        => 'nullable|numeric|min:0',
            'cng_nm3_vendor'          => 'nullable|numeric|min:0',
            'kurs_jisdor'             => 'nullable|numeric|min:0',
            'tarif_usd'               => 'nullable|numeric|min:0',
            'dpp_vendor'              => 'required|numeric|min:0',
            'diskon_persen'           => 'nullable|numeric|min:0|max:100',
            'total_diskon'            => 'nullable|numeric|min:0',
            'total_potongan_item'     => 'nullable|numeric|min:0',
            'biaya_ongkir'            => 'nullable|numeric|min:0',
            'ppn_pajak_id'            => 'nullable|string|max:50',
            'ppn_mode'                => 'nullable|string|max:20',
            'ppn_persen'              => 'nullable|numeric|min:0|max:100',
            'total_ppn'               => 'nullable|numeric|min:0',
            'pph_pajak_id'            => 'nullable|string|max:50',
            'pph_jenis'               => 'nullable|string|max:50',
            'pph_persen'              => 'nullable|numeric|min:0|max:100',
            'total_pph'               => 'nullable|numeric|min:0',
            'total_tagihan'           => 'required|numeric|min:0',
            'lampiran'                => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $user = Auth::user();
        if (!$user->isSuperAdmin()) {
            $resolvedGasGudang = $this->hutangService->resolveGasGudangId((string) $request->input('lokasi_pabrik'), $user);
            if ($resolvedGasGudang === null) {
                abort(403, 'Anda tidak memiliki hak akses untuk membuat tagihan gas pada pabrik/entitas tersebut.');
            }
        }

        try {
            $payload = $request->all();
            $payload['lampiran_file'] = $request->file('lampiran');
            $hdr = $this->hutangService->createTagihanGas($payload, $user);

            return redirect()->route('keuangan.hutang.show', $hdr->hutang_id)
                ->with('success', "Tagihan Utilitas Gas {$hdr->hutang_no} Periode {$hdr->periode_bulan} berhasil direkonsiliasi & diterbitkan sebesar Rp " . number_format($hdr->total_tagihan, 0, ',', '.') . ".");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mencatat tagihan gas: ' . $e->getMessage());
        }
    }

    /**
     * Detail Lembar Tagihan Hutang & Riwayat Pelunasan BKK
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        $hasAuditTable = Schema::hasTable('dat_hutang_audit_log');
        $relations = [
            'supplier.jenisSupplier',
            'gudang',
            'details.barang.satuanDasar',
            'details.terima',
            'jurnal.details.coa',
            'bayarDetails.header.kasBank',
        ];
        if ($hasAuditTable) {
            $relations[] = 'auditLogs';
        }

        $hutang = DatHutangHdr::with($relations)
            ->where('deleted_st', false)
            ->findOrFail($id);

        if (!$this->hutangService->canUserAccessHutang($hutang, Auth::user())) {
            if ($request->ajax() || $request->wantsJson() || $request->input('format') === 'json') {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk melihat faktur ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk melihat faktur pembelian dari gudang/entitas ini.');
        }

        $auditLogs = $hasAuditTable ? $hutang->auditLogs : collect();

        $jurnal = $hutang->jurnal;
        $poId = !empty($hutang->po_no)
            ? \App\Models\Gudang\DatPoHdr::where('po_no', $hutang->po_no)
                ->where('deleted_st', false)
                ->value('po_id')
            : null;

        // Dukungan AJAX / Pop-up Modal Detail Tagihan (Tanpa Pindah Halaman)
        if ($request->ajax() || $request->wantsJson() || $request->input('format') === 'json') {
            return response()->json([
                'success' => true,
                'data'    => [
                    'hutang_id'           => $hutang->hutang_id,
                    'hutang_no'           => $hutang->hutang_no,
                    'supplier_nm'         => $hutang->supplier?->supplier_nm ?: 'Operasional Pabrik',
                    'supplier_alamat'     => $hutang->supplier?->alamat_txt ?: '-',
                    'supplier_telp'       => $hutang->supplier?->telepon_txt ?: '-',
                    'no_faktur_supplier'  => $hutang->no_faktur_supplier ?: '— (Tanpa No Faktur)',
                    'po_nomor'            => $hutang->po_no ?: '-',
                    'po_id'               => $poId,
                    'gudang_nm'           => $hutang->gudang?->gudang_nm ?: 'Gudang Utama',
                    'lokasi_pabrik'       => $hutang->lokasi_pabrik,
                    'periode_bulan'       => $hutang->periode_bulan,
                    'tgl_tagihan'         => $hutang->tgl_tagihan ? Carbon::parse($hutang->tgl_tagihan)->format('d M Y') : '-',
                    'tgl_jatuh_tempo'     => $hutang->tgl_jatuh_tempo ? Carbon::parse($hutang->tgl_jatuh_tempo)->format('d M Y') : '-',
                    'status_pembayaran'   => $hutang->status_pembayaran,
                    'is_overdue'          => $hutang->isOverdue(),
                    'total_bruto'         => (float)$hutang->total_bruto,
                    'total_diskon'        => (float)$hutang->total_diskon,
                    'total_potongan_item' => (float)$hutang->total_potongan_item,
                    'biaya_ongkir'        => (float)$hutang->biaya_ongkir,
                    'total_ppn'           => (float)$hutang->total_ppn,
                    'pph_jenis'           => $hutang->pph_jenis,
                    'pph_persen'          => (float)($hutang->pph_persen ?? 0),
                    'total_pph'           => (float)($hutang->total_pph ?? 0),
                    'total_potongan_retur'=> (float)$hutang->total_potongan_retur,
                    'total_tagihan'       => (float)$hutang->total_tagihan,
                    'total_dibayar'       => (float)$hutang->total_dibayar,
                    'sisa_hutang'         => (float)$hutang->sisa_hutang,
                    'catatan'             => $hutang->catatan ?: '-',
                    'lampiran_url'        => $hutang->lampiran_path ? asset('storage/' . $hutang->lampiran_path) : null,
                    'created_by'          => $hutang->creator_name,
                    'full_url'            => route('keuangan.hutang.show', $hutang->hutang_id),
                    'items'               => $hutang->details->map(function ($d) {
                        return [
                            'barang_kode'      => $d->barang?->barang_kd ?: '-',
                            'barang_nama'      => $d->barang?->barang_nm ?: ($d->deskripsi ?: 'Item Tagihan'),
                            'qty'              => (float)$d->qty,
                            'satuan'           => $d->barang?->satuanDasar?->satuan_nm ?: ($d->satuan ?: 'Unit'),
                            'harga_satuan'     => (float)$d->harga_satuan,
                            'diskon_persen'    => (float)$d->diskon_persen,
                            'potongan_nominal' => (float)$d->potongan_nominal,
                            'subtotal'         => (float)$d->subtotal,
                            'penerimaan_no'    => $d->terima?->terima_no ?: '-',
                        ];
                    }),
                    'jurnal'              => $jurnal ? [
                        'jurnal_id'       => $jurnal->jurnal_id,
                        'jurnal_no'       => $jurnal->jurnal_no,
                        'tgl_jurnal'      => $jurnal->tgl_jurnal ? Carbon::parse($jurnal->tgl_jurnal)->format('d M Y') : '-',
                        'tipe_transaksi'  => $jurnal->tipe_transaksi,
                        'total_debet'     => (float)$jurnal->total_debet,
                        'total_kredit'    => (float)$jurnal->total_kredit,
                        'is_balanced'     => (bool)$jurnal->is_balanced,
                        'keterangan'      => $jurnal->keterangan,
                        'created_by'      => $jurnal->created_by ?: 'SYSTEM',
                        'details'         => $jurnal->details->map(function ($jd) {
                            return [
                                'kode_akun'  => $jd->coa?->kode_akun ?: '-',
                                'nama_akun'  => $jd->coa?->nama_akun ?: '-',
                                'debet'      => (float)$jd->debet,
                                'kredit'     => (float)$jd->kredit,
                                'keterangan' => $jd->keterangan,
                            ];
                        })
                    ] : null,
                    'pembayaran'          => $hutang->bayarDetails->map(function ($b) {
                        return [
                            'bkk_no'     => $b->header?->bayar_no ?: '-',
                            'tgl_bayar'  => $b->header?->tgl_bayar ? Carbon::parse($b->header->tgl_bayar)->format('d M Y') : '-',
                            'kas_bank'   => $b->header?->kasBank?->nama_akun ?: 'Kas / Bank',
                            'nominal'    => (float)$b->nominal_bayar,
                        ];
                    }),
                ],
            ]);
        }

        $kasBanks = $this->kasBankService->getAllKasBank();

        return view('keuangan.hutang.show', compact('hutang', 'kasBanks', 'jurnal', 'poId', 'auditLogs'));
    }

    /**
     * Form Edit Draft Faktur Pembelian (GRN maupun Gas Utilitas)
     */
    public function edit(int $id): View|RedirectResponse
    {
        $user = Auth::user();
        $hutang = DatHutangHdr::with([
            'details' => fn ($q) => $q->where('deleted_st', false),
            'details.terima',
            'supplier',
            'returs' => fn ($q) => $q->where('deleted_st', false),
        ])->where('deleted_st', false)->findOrFail($id);

        if (!$this->hutangService->canUserAccessHutang($hutang, $user)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah faktur pembelian dari gudang/entitas ini.');
        }

        if ($hutang->status_cd !== 'DRAFT' || !empty($hutang->jurnal_id)) {
            return redirect()->route('keuangan.hutang.show', $id)
                ->with('error', "Faktur {$hutang->hutang_no} sudah berstatus {$hutang->status_cd} dan tidak dapat diedit.");
        }

        $pajakList = MstPajak::active()
            ->pembelian()
            ->orderBy('is_default', 'desc')
            ->orderBy('pajak_nm')
            ->get();

        if ($hutang->tipe_hutang === 'GAS_UTILITAS') {
            $periode = $hutang->periode_bulan ?: date('Y-m');
            $rawPabrik = strtoupper(trim((string) ($hutang->lokasi_pabrik ?? 'MFI-PST')));
            $gasSummary = $this->hutangService->getGasUsageSummary($periode, $rawPabrik, $user);

            $suppliers = MstSupplier::with('jenisSupplier')
                ->where('deleted_st', false)
                ->where('active_st', true)
                ->orderBy('supplier_nm')
                ->get();

            $pabrikOptions = $this->getGasPabrikOptions($user);
            $matchedOpt = $pabrikOptions->first(fn ($o) => $o['code'] === $rawPabrik)
                ?? $pabrikOptions->first(fn ($o) => $o['entity_cd'] === ($this->hutangService->normalizeLokasiPabrik($rawPabrik) ?? ''))
                ?? $pabrikOptions->first();
            $pabrik = $matchedOpt['code'] ?? $rawPabrik;
            $previewHutangNo = $hutang->hutang_no;

            return view('keuangan.hutang.create-gas', compact('hutang', 'periode', 'pabrik', 'pabrikOptions', 'gasSummary', 'suppliers', 'pajakList', 'previewHutangNo'));
        }

        $unbilledSupplierSummary = $this->hutangService->getUnbilledSupplierSummary($user);
        $suppliers = MstSupplier::where('deleted_st', false)
            ->where('active_st', true)
            ->get()
            ->sortByDesc(function ($s) use ($unbilledSupplierSummary) {
                return $unbilledSupplierSummary[$s->supplier_id] ?? 0;
            })
            ->values();

        $gudangs = $user->getAllowedGudangList();
        $selectedSupplierId = $hutang->supplier_id;
        $preselectedTerimaIds = $hutang->details
            ->pluck('terima_id')
            ->filter()
            ->map(fn ($tid) => (int) $tid)
            ->unique()
            ->values()
            ->all();

        $unbilledGrn = $selectedSupplierId
            ? $this->hutangService->getUnbilledGrnList((int) $selectedSupplierId, $hutang->hutang_id, $user)
            : [];
        $uncreditedReturs = $selectedSupplierId
            ? $this->hutangService->getUncreditedReturList((int) $selectedSupplierId, $hutang->hutang_id, $user)
            : [];
        $initialDpBalance = $selectedSupplierId
            ? $this->hutangService->getAvailableSupplierDpBalance((int) $selectedSupplierId, $hutang->hutang_id)
            : 0.0;

        $previewHutangNo = $hutang->hutang_no;
        $savedHeaderIncludePpn = (bool) ($hutang->is_harga_termasuk_pajak ?? false);
        $savedInvoiceItems = $hutang->details->map(function ($dtl) {
            return [
                'terima_dtl_id'           => $dtl->terima_dtl_id ? (int) $dtl->terima_dtl_id : null,
                'barang_id'               => $dtl->barang_id ? (int) $dtl->barang_id : null,
                'is_harga_termasuk_pajak' => (bool) ($dtl->is_harga_termasuk_pajak ?? false),
                'harga_satuan'            => (float) $dtl->harga_satuan,
                'qty'                     => (float) $dtl->qty,
                'ppn_nominal'             => (float) $dtl->ppn_nominal,
                'dpp_nominal'             => (float) $dtl->dpp_nominal,
            ];
        })->values()->all();

        return view('keuangan.hutang.create', compact(
            'hutang',
            'suppliers',
            'gudangs',
            'selectedSupplierId',
            'preselectedTerimaIds',
            'unbilledGrn',
            'unbilledSupplierSummary',
            'pajakList',
            'uncreditedReturs',
            'initialDpBalance',
            'previewHutangNo',
            'savedHeaderIncludePpn',
            'savedInvoiceItems'
        ));
    }

    /**
     * Simpan Perubahan Draft Faktur Pembelian (GRN maupun Gas Utilitas)
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $this->normalizeDecimalInputs($request);

        $hutang = DatHutangHdr::with(['details.terima'])->where('deleted_st', false)->findOrFail($id);
        $user = Auth::user();
        if (!$this->hutangService->canUserAccessHutang($hutang, $user)) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui faktur pembelian dari gudang/entitas ini.');
        }

        if ($hutang->tipe_hutang === 'GAS_UTILITAS') {
            $request->validate([
                'supplier_id'             => 'required|exists:mst_supplier,supplier_id',
                'periode_bulan'           => 'required|string',
                'lokasi_pabrik'           => 'required|string|max:50',
                'tgl_tagihan'             => 'required|date',
                'tgl_jatuh_tempo'         => 'required|date|after_or_equal:tgl_tagihan',
                'no_faktur_supplier'      => 'nullable|string|max:100',
                'no_surat_jalan_supplier' => 'nullable|string|max:100',
                'no_faktur_pajak'         => 'nullable|string|max:100',
                'cng_mmbtu_vendor'        => 'nullable|numeric|min:0',
                'cng_nm3_vendor'          => 'nullable|numeric|min:0',
                'kurs_jisdor'             => 'nullable|numeric|min:0',
                'tarif_usd'               => 'nullable|numeric|min:0',
                'dpp_vendor'              => 'required|numeric|min:0',
                'diskon_persen'           => 'nullable|numeric|min:0|max:100',
                'total_diskon'            => 'nullable|numeric|min:0',
                'total_potongan_item'     => 'nullable|numeric|min:0',
                'biaya_ongkir'            => 'nullable|numeric|min:0',
                'ppn_pajak_id'            => 'nullable|string|max:50',
                'ppn_mode'                => 'nullable|string|max:20',
                'ppn_persen'              => 'nullable|numeric|min:0|max:100',
                'total_ppn'               => 'nullable|numeric|min:0',
                'pph_pajak_id'            => 'nullable|string|max:50',
                'pph_jenis'               => 'nullable|string|max:50',
                'pph_persen'              => 'nullable|numeric|min:0|max:100',
                'total_pph'               => 'nullable|numeric|min:0',
                'total_tagihan'           => 'required|numeric|min:0',
                'lampiran'                => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                'remove_lampiran'         => 'nullable|in:0,1,true,false',
            ]);
        } else {
            $request->validate([
                'supplier_id'              => 'required|exists:mst_supplier,supplier_id',
                'tgl_tagihan'              => 'required|date',
                'tgl_jatuh_tempo'          => 'required|date|after_or_equal:tgl_tagihan',
                'no_faktur_supplier'       => 'nullable|string|max:100',
                'po_no'                    => 'nullable|string|max:100',
                'no_surat_jalan_supplier'  => 'nullable|string|max:100',
                'no_faktur_pajak'          => 'nullable|string|max:100',
                'biaya_ongkir'             => 'nullable|numeric|min:0',
                'tonase_kg'                => 'nullable|numeric|min:0',
                'ongkir_tarif_per_kg'      => 'nullable|numeric|min:0',
                'uang_muka_nominal'        => 'nullable|numeric|min:0',
                'total_potongan_retur'     => 'nullable|numeric|min:0',
                'pph_pajak_id'             => 'nullable|string|max:50',
                'pph_jenis'                => 'nullable|string|max:50',
                'pph_persen'               => 'nullable|numeric|min:0|max:100',
                'total_pph'                => 'nullable|numeric|min:0',
                'is_harga_termasuk_pajak'  => 'nullable|in:0,1,true,false',
                'items'                    => 'required|array|min:1',
                'items.*.barang_id'        => 'nullable|exists:mst_barang,barang_id',
                'items.*.qty'              => 'required|numeric|min:0.0001',
                'items.*.harga_satuan'     => 'required|numeric|min:0',
                'items.*.is_harga_termasuk_pajak' => 'nullable|in:0,1,true,false',
                'lampiran'                 => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                'remove_lampiran'          => 'nullable|in:0,1,true,false',
            ], [
                'supplier_id.required'           => 'Silakan pilih rekanan supplier.',
                'items.required'                 => 'Minimal harus ada 1 item barang yang ditagihkan.',
                'tgl_jatuh_tempo.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal tagihan.',
                'lampiran.mimes'                 => 'Lampiran harus berformat PDF, JPG, JPEG, atau PNG.',
                'lampiran.max'                   => 'Ukuran lampiran maksimal 5 MB.',
            ]);
        }

        try {
            $payload = $request->all();
            $payload['lampiran_file'] = $request->file('lampiran');
            $payload['remove_lampiran'] = $request->input('remove_lampiran', '0');
            $updated = $this->hutangService->updateDraft($id, $payload, Auth::user());

            return redirect()->route('keuangan.hutang.show', $updated->hutang_id)
                ->with('success', "Draft Faktur {$updated->hutang_no} berhasil diperbarui sebesar Rp " . number_format($updated->total_tagihan, 0, ',', '.') . ".");
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui draft faktur: ' . $e->getMessage());
        }
    }

    /**
     * Perbarui No. Faktur Supplier dan Tanggal Jatuh Tempo oleh tim Keuangan
     */
    public function updateTempo(Request $request, int $id): RedirectResponse
    {
        $hutang = DatHutangHdr::with(['details.terima'])->where('deleted_st', false)->findOrFail($id);
        if (!$this->hutangService->canUserAccessHutang($hutang, Auth::user())) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah jatuh tempo faktur ini.');
        }

        $request->validate([
            'tgl_jatuh_tempo'    => 'required|date',
            'no_faktur_supplier' => 'nullable|string|max:100',
            'catatan'            => 'nullable|string|max:255',
        ]);

        try {
            $this->hutangService->updateTempoDanFaktur($id, $request->all(), Auth::user());

            return redirect()->route('keuangan.hutang.show', $id)
                ->with('success', "Informasi Faktur & Tanggal Jatuh Tempo berhasil diperbarui.");
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui: ' . $e->getMessage());
        }
    }

    /**
     * Hapus / Batalkan Tagihan
     */
    public function destroy(int $id): RedirectResponse
    {
        $hutang = DatHutangHdr::with(['details.terima'])->where('deleted_st', false)->findOrFail($id);
        if (!$this->hutangService->canUserAccessHutang($hutang, Auth::user())) {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan faktur dari gudang/entitas ini.');
        }

        try {
            $this->hutangService->destroy($hutang, Auth::user());

            return redirect()->route('keuangan.hutang.index')
                ->with('success', "Tagihan Hutang {$hutang->hutang_no} berhasil dibatalkan.");
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal membatalkan tagihan: ' . $e->getMessage());
        }
    }

    /**
     * AJAX API: Ambil daftar GRN belum ditagih berdasarkan supplier
     */
    public function ajaxUnbilledGrn(Request $request): JsonResponse
    {
        $user = Auth::user();
        $supplierId = $request->input('supplier_id');
        $excludeHutangId = $request->input('exclude_hutang_id') ? (int) $request->input('exclude_hutang_id') : null;
        $grnList = $this->hutangService->getUnbilledGrnList($supplierId ? (int) $supplierId : null, $excludeHutangId, $user);
        $returList = $this->hutangService->getUncreditedReturList($supplierId ? (int) $supplierId : null, $excludeHutangId, $user);
        $supplier = $supplierId ? MstSupplier::find((int) $supplierId) : null;
        $dpBalance = $supplierId ? $this->hutangService->getAvailableSupplierDpBalance((int) $supplierId, $excludeHutangId) : 0.0;

        return response()->json([
            'status'     => 'success',
            'data'       => $grnList,
            'returs'     => $returList,
            'dp_balance' => $dpBalance,
            'supplier'   => $supplier ? [
                'id'        => $supplier->supplier_id,
                'name'      => $supplier->supplier_nm,
                'code'      => $supplier->supplier_cd,
                'top_hari'  => (int) ($supplier->top_hari ?? 14),
                'kontak_no' => $supplier->kontak_no,
                'alamat'    => $supplier->alamat_txt,
            ] : null,
        ]);
    }

    /**
     * AJAX API: Ambil rekap pemakaian gas bulanan
     */
    public function ajaxGasSummary(Request $request): JsonResponse
    {
        $periode = $request->input('periode', date('Y-m'));
        $pabrik = $request->input('pabrik');
        $summary = $this->hutangService->getGasUsageSummary($periode, $pabrik, Auth::user());

        return response()->json([
            'status' => 'success',
            'data'   => $summary,
        ]);
    }
}

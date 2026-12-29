<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\DatBayarHutangHdr;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\Keuangan\DatPengajuanBayarHutang;
use App\Models\MasterData\MstSupplier;
use App\Services\Keuangan\KasBankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
            'supplier_id'  => $request->input('supplier_id'),
            'kas_bank_id'  => $request->input('kas_bank_id'),
            'metode_bayar' => $request->input('metode_bayar'),
            'status_cd'    => $request->input('status_cd'),
            'search'       => $request->input('search'),
            'tgl_mulai'    => $request->input('tgl_mulai'),
            'tgl_selesai'  => $request->input('tgl_selesai'),
        ];

        $openFilters = [
            'open_search'      => $request->input('open_search'),
            'open_supplier_id' => $request->input('open_supplier_id'),
            'open_tempo'       => $request->input('open_tempo'),
            'open_status'      => $request->input('open_status'),
            'open_sort'        => $request->input('open_sort', 'due_asc'),
        ];

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $openPerPage = (int) $request->input('open_per_page', 15);
        if (!in_array($openPerPage, [10, 15, 25, 50, 100], true)) {
            $openPerPage = 15;
        }

        $bayarList = $this->kasBankService->getBayarListPaginated($filters, $perPage);
        $openHutangList = $this->kasBankService->getOpenHutangPaginated($openFilters, $openPerPage);
        $apAging = $this->kasBankService->getApAgingSummary();

        $requestedTab = $request->input('tab');
        $hasOpenQuery = $request->filled('open_search')
            || $request->filled('open_supplier_id')
            || $request->filled('open_tempo')
            || $request->filled('open_status')
            || $request->filled('open_sort')
            || $request->filled('open_page')
            || $request->filled('open_per_page');
        $hasRiwayatQuery = !empty(array_filter($filters)) || $request->filled('page') || $request->filled('per_page');

        if ($requestedTab === 'open') {
            $activeMainTab = 'open';
        } elseif ($requestedTab === 'riwayat') {
            $activeMainTab = 'riwayat';
        } elseif ($hasRiwayatQuery && !$hasOpenQuery) {
            $activeMainTab = 'riwayat';
        } else {
            $activeMainTab = 'open';
        }

        $kasBanks = $this->kasBankService->getAllKasBank();
        $suppliers = MstSupplier::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('supplier_nm')
            ->get();

        $countHutang = DatBayarHutangHdr::where('deleted_st', false)->count();
        $countPosted = DatBayarHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->count();
        $countVoid = DatBayarHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'VOID')
            ->count();
        $countMenunggu = DatPengajuanBayarHutang::where('status', 'MENUNGGU')->count();
        $countDitolak = DatPengajuanBayarHutang::where('status', 'DITOLAK')->count();

        $nominalMenungguMap = DatPengajuanBayarHutang::nominalMenunggu();

        $pengajuanList = collect();
        $statusFilter = $filters['status_cd'] ?? '';
        if (empty($statusFilter) || $statusFilter === 'MENUNGGU') {
            $pengajuanQuery = DatPengajuanBayarHutang::with(['kasBank', 'pengaju', 'pemroses']);
            if ($statusFilter === 'MENUNGGU') {
                $pengajuanQuery->where('status', 'MENUNGGU');
            } else {
                $pengajuanQuery->whereIn('status', ['MENUNGGU', 'DITOLAK']);
            }
            if (!empty($filters['kas_bank_id'])) {
                $pengajuanQuery->where('kas_bank_id', $filters['kas_bank_id']);
            }
            if (!empty($filters['tgl_mulai'])) {
                $pengajuanQuery->whereDate('tgl_bayar', '>=', $filters['tgl_mulai']);
            }
            if (!empty($filters['tgl_selesai'])) {
                $pengajuanQuery->whereDate('tgl_bayar', '<=', $filters['tgl_selesai']);
            }

            $pengajuanRaw = $pengajuanQuery
                ->orderByRaw("CASE WHEN status = 'MENUNGGU' THEN 0 ELSE 1 END")
                ->orderByDesc('pengajuan_id')
                ->get();

            if ($pengajuanRaw->isNotEmpty()) {
                $allHutangIds = $pengajuanRaw->flatMap(function ($p) {
                    return collect($p->payload['allocations'] ?? [])->pluck('hutang_id');
                })->filter()->unique()->values()->all();

                $hutangMap = !empty($allHutangIds)
                    ? DatHutangHdr::with('supplier')->whereIn('hutang_id', $allHutangIds)->get()->keyBy('hutang_id')
                    : collect();

                $allSupplierIds = $pengajuanRaw->map(function ($p) {
                    return $p->payload['supplier_id'] ?? null;
                })->filter()->unique()->values()->all();

                $supplierMap = !empty($allSupplierIds)
                    ? MstSupplier::whereIn('supplier_id', $allSupplierIds)->get()->keyBy('supplier_id')
                    : collect();

                $pengajuanList = $pengajuanRaw->map(function ($p) use ($hutangMap, $supplierMap) {
                    $payload = is_array($p->payload) ? $p->payload : [];
                    $allocs = collect($payload['allocations'] ?? []);
                    $hutangNos = $allocs->map(function ($a) use ($hutangMap) {
                        $h = $hutangMap->get((int) ($a['hutang_id'] ?? 0));
                        return $h?->hutang_no;
                    })->filter()->values()->all();

                    $resolvedAllocations = $allocs->map(function ($a) use ($hutangMap) {
                        $h = $hutangMap->get((int) ($a['hutang_id'] ?? 0));
                        return [
                            'hutang_no'     => $h?->hutang_no ?? ('Faktur #' . ($a['hutang_id'] ?? '-')),
                            'nominal_bayar' => (float) ($a['nominal_bayar'] ?? 0),
                        ];
                    })->values()->all();

                    $suppId = (int) ($payload['supplier_id'] ?? 0);
                    $supplier = $suppId ? $supplierMap->get($suppId) : null;
                    if (!$supplier && $allocs->isNotEmpty()) {
                        $firstHutang = $hutangMap->get((int) ($allocs->first()['hutang_id'] ?? 0));
                        $supplier = $firstHutang?->supplier;
                    }

                    $p->setAttribute('resolved_supplier', $supplier);
                    $p->setAttribute('resolved_hutang_nos', $hutangNos);
                    $p->setAttribute('resolved_allocations', $resolvedAllocations);
                    return $p;
                })->filter(function ($p) use ($filters) {
                    $payload = is_array($p->payload) ? $p->payload : [];
                    $supplier = $p->getAttribute('resolved_supplier');

                    if (!empty($filters['supplier_id'])) {
                        $suppId = (int) ($supplier?->supplier_id ?? ($payload['supplier_id'] ?? 0));
                        if ($suppId !== (int) $filters['supplier_id']) {
                            return false;
                        }
                    }

                    if (!empty($filters['metode_bayar'])) {
                        $metode = strtoupper((string) ($payload['metode_bayar'] ?? ''));
                        if ($metode !== strtoupper((string) $filters['metode_bayar'])) {
                            return false;
                        }
                    }

                    if (!empty($filters['search'])) {
                        $q = mb_strtolower(trim((string) $filters['search']));
                        $haystack = mb_strtolower(implode(' ', array_filter([
                            'PENGAJUAN #' . $p->pengajuan_id,
                            $payload['no_referensi_bank'] ?? '',
                            $payload['penerima_nama'] ?? '',
                            $supplier?->supplier_nm ?? '',
                            $supplier?->supplier_cd ?? '',
                            implode(' ', $p->getAttribute('resolved_hutang_nos') ?? []),
                        ])));
                        if (!str_contains($haystack, $q)) {
                            return false;
                        }
                    }

                    return true;
                })->values();
            }
        }

        $totalHutang = (float) DatBayarHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->sum('total_bayar');
        $totalSisaHutang = (float) DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->sum('sisa_hutang');

        return view('keuangan.bayar.index', compact(
            'bayarList',
            'openHutangList',
            'apAging',
            'activeMainTab',
            'perPage',
            'openPerPage',
            'openFilters',
            'kasBanks',
            'suppliers',
            'filters',
            'countHutang',
            'countPosted',
            'countVoid',
            'countMenunggu',
            'countDitolak',
            'nominalMenungguMap',
            'pengajuanList',
            'totalHutang',
            'totalSisaHutang'
        ));
    }

    /**
     * Export Riwayat Pembayaran Hutang Supplier (BKK AP) ke CSV
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = [
            'supplier_id'  => $request->input('supplier_id'),
            'kas_bank_id'  => $request->input('kas_bank_id'),
            'metode_bayar' => $request->input('metode_bayar'),
            'status_cd'    => $request->input('status_cd'),
            'search'       => $request->input('search'),
            'tgl_mulai'    => $request->input('tgl_mulai'),
            'tgl_selesai'  => $request->input('tgl_selesai'),
        ];

        return $this->kasBankService->exportBayarHutangCsv($filters);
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

        $kasBanks = $this->kasBankService->getAllKasBank();
        $suppliers = MstSupplier::where('deleted_st', false)->where('active_st', true)->orderBy('supplier_nm')->get();

        $unpaidCounts = DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->where('sisa_hutang', '>', 0)
            ->selectRaw('supplier_id, count(*) as count_tagihan, sum(sisa_hutang) as total_sisa, min(tgl_jatuh_tempo) as min_tempo')
            ->groupBy('supplier_id')
            ->get()
            ->keyBy('supplier_id');

        return view('keuangan.bayar.create', compact('selectedHutang', 'kasBanks', 'suppliers', 'supplierId', 'unpaidCounts'));
    }

    /**
     * Endpoint API JSON untuk memuat daftar hutang belum lunas milik supplier terpilih
     */
    public function hutangBySupplier(Request $request, int $supplierId): JsonResponse
    {
        $excludePengajuanId = $request->filled('exclude_pengajuan_id')
            ? (int) $request->input('exclude_pengajuan_id')
            : null;
        $hutangs = $this->kasBankService->getUnpaidHutangBySupplier($supplierId, $excludePengajuanId);

        $payload = $hutangs->map(function ($h) {
            $isOverdue = false;
            $hariJatuhTempo = null;
            if ($h->tgl_jatuh_tempo) {
                $today = now()->startOfDay();
                $tempo = \Carbon\Carbon::parse($h->tgl_jatuh_tempo)->startOfDay();
                $isOverdue = $tempo->lt($today);
                $hariJatuhTempo = (int) $today->diffInDays($tempo, false);
            }

            return [
                'hutang_id'          => $h->hutang_id,
                'hutang_no'          => $h->hutang_no,
                'tipe_hutang'        => $h->tipe_hutang,
                'no_faktur_supplier' => $h->no_faktur_supplier ?: '-',
                'tgl_tagihan'        => $h->tgl_tagihan ? date('d/m/Y', strtotime($h->tgl_tagihan)) : '-',
                'tgl_jatuh_tempo'    => $h->tgl_jatuh_tempo ? date('d/m/Y', strtotime($h->tgl_jatuh_tempo)) : '-',
                'total_hutang'       => (float) $h->total_hutang,
                'total_dibayar'      => (float) $h->total_dibayar,
                'sisa_hutang'        => (float) $h->sisa_hutang,
                'menunggu_approval'  => (float) ($h->menunggu_approval ?? 0),
                'sisa_tersedia'      => (float) ($h->sisa_tersedia ?? $h->sisa_hutang),
                'status_pembayaran'  => $h->status_pembayaran,
                'is_overdue'         => $isOverdue,
                'hari_jatuh_tempo'   => $hariJatuhTempo,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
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
            'biaya_admin_bank'            => 'nullable|numeric|min:0',
            'potongan_pelunasan'          => 'nullable|numeric|min:0',
            'selisih_pembulatan'          => 'nullable|numeric',
            'lampiran_bukti'              => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'allocations'                 => 'required|array|min:1',
            'allocations.*.hutang_id'     => 'required|exists:dat_hutang_hdr,hutang_id',
            'allocations.*.nominal_bayar' => 'required|numeric|min:0.01',
        ], [
            'kas_bank_id.required'                 => 'Silakan pilih rekening/kas sumber pembayaran.',
            'lampiran_bukti.mimes'                 => 'Lampiran bukti transfer harus berupa JPG, PNG, atau PDF.',
            'lampiran_bukti.max'                   => 'Ukuran file lampiran maksimal 2 MB.',
            'allocations.required'                 => 'Pilih minimal 1 tagihan dengan mencentang atau mengisi nominal bayar.',
            'allocations.min'                      => 'Pilih minimal 1 tagihan dengan mencentang atau mengisi nominal bayar.',
            'allocations.*.nominal_bayar.min'      => 'Nominal pembayaran tagihan minimal Rp 1.',
        ]);

        $lampiranPath = null;
        try {
            $payload = $request->except(['_token', 'lampiran_bukti']);
            if ($request->hasFile('lampiran_bukti')) {
                $lampiranPath = $request->file('lampiran_bukti')->store('bukti-pembayaran/ap', 'public');
                $payload['lampiran_bukti'] = $lampiranPath;
            }

            DB::transaction(function () use ($request, $payload) {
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
                    'payload'       => $payload,
                    'diajukan_oleh' => Auth::id(),
                ]);
            });

            return redirect()->route('keuangan.bayar.index')
                ->with('success', 'Pengajuan pembayaran terkirim. Menunggu persetujuan atasan.');
        } catch (Exception $e) {
            if ($lampiranPath && Storage::disk('public')->exists($lampiranPath)) {
                Storage::disk('public')->delete($lampiranPath);
            }
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mengajukan pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Form Edit Pengajuan Pembayaran Hutang yang masih berstatus MENUNGGU
     */
    public function editPengajuan(int $id): View|RedirectResponse
    {
        $editPengajuan = DatPengajuanBayarHutang::with(['kasBank', 'pengaju'])->findOrFail($id);

        if ($editPengajuan->status !== 'MENUNGGU') {
            return redirect()->route('keuangan.bayar.index', ['tab' => 'riwayat'])
                ->with('error', 'Hanya pengajuan berstatus MENUNGGU yang dapat diedit.');
        }

        $payload = is_array($editPengajuan->payload) ? $editPengajuan->payload : [];
        $supplierId = (int) ($payload['supplier_id'] ?? 0);

        if ($supplierId === 0 && !empty($payload['allocations'][0]['hutang_id'])) {
            $firstHutang = DatHutangHdr::where('deleted_st', false)->find((int) $payload['allocations'][0]['hutang_id']);
            $supplierId = (int) ($firstHutang?->supplier_id ?? 0);
        }

        $selectedHutang = null;
        $kasBanks = $this->kasBankService->getAllKasBank();
        $suppliers = MstSupplier::where('deleted_st', false)->where('active_st', true)->orderBy('supplier_nm')->get();

        $unpaidCounts = DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->where('sisa_hutang', '>', 0)
            ->selectRaw('supplier_id, count(*) as count_tagihan, sum(sisa_hutang) as total_sisa, min(tgl_jatuh_tempo) as min_tempo')
            ->groupBy('supplier_id')
            ->get()
            ->keyBy('supplier_id');

        return view('keuangan.bayar.create', compact(
            'selectedHutang',
            'kasBanks',
            'suppliers',
            'supplierId',
            'unpaidCounts',
            'editPengajuan'
        ));
    }

    /**
     * Simpan perubahan Pengajuan Pembayaran Hutang yang masih berstatus MENUNGGU
     */
    public function updatePengajuan(Request $request, int $id): RedirectResponse
    {
        $rawAllocations = $request->input('allocations', []);
        $filteredAllocations = collect($rawAllocations)
            ->filter(function ($item) {
                return isset($item['nominal_bayar']) && (float) $item['nominal_bayar'] > 0;
            })
            ->values()
            ->all();

        $request->merge(['allocations' => $filteredAllocations]);

        $request->validate([
            'kas_bank_id'                 => 'required|exists:mst_kas_bank,kas_bank_id',
            'tgl_bayar'                   => 'required|date',
            'metode_bayar'                => 'required|string',
            'biaya_admin_bank'            => 'nullable|numeric|min:0',
            'potongan_pelunasan'          => 'nullable|numeric|min:0',
            'selisih_pembulatan'          => 'nullable|numeric',
            'lampiran_bukti'              => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'allocations'                 => 'required|array|min:1',
            'allocations.*.hutang_id'     => 'required|exists:dat_hutang_hdr,hutang_id',
            'allocations.*.nominal_bayar' => 'required|numeric|min:0.01',
        ], [
            'kas_bank_id.required'                 => 'Silakan pilih rekening/kas sumber pembayaran.',
            'lampiran_bukti.mimes'                 => 'Lampiran bukti transfer harus berupa JPG, PNG, atau PDF.',
            'lampiran_bukti.max'                   => 'Ukuran file lampiran maksimal 2 MB.',
            'allocations.required'                 => 'Pilih minimal 1 tagihan dengan mencentang atau mengisi nominal bayar.',
            'allocations.min'                      => 'Pilih minimal 1 tagihan dengan mencentang atau mengisi nominal bayar.',
            'allocations.*.nominal_bayar.min'      => 'Nominal pembayaran tagihan minimal Rp 1.',
        ]);

        $newLampiranPath = null;
        $oldLampiranToDelete = null;

        try {
            $payload = $request->except(['_token', '_method', 'lampiran_bukti']);
            if ($request->hasFile('lampiran_bukti')) {
                $newLampiranPath = $request->file('lampiran_bukti')->store('bukti-pembayaran/ap', 'public');
                $payload['lampiran_bukti'] = $newLampiranPath;
            }

            DB::transaction(function () use ($request, $id, $payload, $newLampiranPath, &$oldLampiranToDelete) {
                $pengajuan = DatPengajuanBayarHutang::lockForUpdate()->findOrFail($id);

                if ($pengajuan->status !== 'MENUNGGU') {
                    throw new Exception('Hanya pengajuan berstatus MENUNGGU yang dapat diubah.');
                }

                $existingPayload = is_array($pengajuan->payload) ? $pengajuan->payload : [];
                if ($newLampiranPath) {
                    if (!empty($existingPayload['lampiran_bukti'])) {
                        $oldLampiranToDelete = $existingPayload['lampiran_bukti'];
                    }
                } elseif (!empty($existingPayload['lampiran_bukti'])) {
                    $payload['lampiran_bukti'] = $existingPayload['lampiran_bukti'];
                }

                $menunggu = null;
                $total = 0;
                $allocations = $request->input('allocations');

                foreach ($allocations as $a) {
                    $h = DatHutangHdr::where('deleted_st', false)->lockForUpdate()->find($a['hutang_id']);
                    $menunggu ??= DatPengajuanBayarHutang::nominalMenunggu($pengajuan->pengajuan_id);

                    if (!$h || $h->status_cd !== 'POSTED') {
                        throw new Exception('Faktur belum diverifikasi atau sudah tidak tersedia.');
                    }

                    $tersedia = (float) $h->sisa_hutang - ($menunggu[$h->hutang_id] ?? 0);
                    if ((float) $a['nominal_bayar'] > $tersedia + 0.01) {
                        throw new Exception("Nominal {$h->hutang_no} melebihi sisa yang bisa diajukan (Rp "
                            . number_format(max(0, $tersedia), 0, ',', '.') . '). Cek pengajuan lain yang masih menunggu.');
                    }

                    $menunggu[$h->hutang_id] = ($menunggu[$h->hutang_id] ?? 0) + (float) $a['nominal_bayar'];
                    $total += (float) $a['nominal_bayar'];
                }

                $pengajuan->update([
                    'kas_bank_id' => $request->input('kas_bank_id'),
                    'tgl_bayar'   => $request->input('tgl_bayar'),
                    'total_bayar' => $total,
                    'payload'     => $payload,
                ]);
            });

            if ($oldLampiranToDelete && Storage::disk('public')->exists($oldLampiranToDelete)) {
                Storage::disk('public')->delete($oldLampiranToDelete);
            }

            return redirect()->route('keuangan.bayar.index', ['tab' => 'riwayat'])
                ->with('success', "Pengajuan #{$id} berhasil diperbarui.");
        } catch (Exception $e) {
            if ($newLampiranPath && Storage::disk('public')->exists($newLampiranPath)) {
                Storage::disk('public')->delete($newLampiranPath);
            }
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui pengajuan: ' . $e->getMessage());
        }
    }

    /**
     * Batalkan Pengajuan Pembayaran Hutang yang masih berstatus MENUNGGU
     */
    public function batalPengajuan(Request $request, int $id): RedirectResponse
    {
        $lampiranToDelete = null;
        try {
            $alasan = trim((string) $request->input('alasan_batal', ''));

            DB::transaction(function () use ($id, $alasan, &$lampiranToDelete) {
                $pengajuan = DatPengajuanBayarHutang::lockForUpdate()->findOrFail($id);

                if ($pengajuan->status !== 'MENUNGGU') {
                    throw new Exception('Hanya pengajuan berstatus MENUNGGU yang dapat dibatalkan.');
                }

                $payload = is_array($pengajuan->payload) ? $pengajuan->payload : [];
                if (!empty($payload['lampiran_bukti'])) {
                    $lampiranToDelete = $payload['lampiran_bukti'];
                }

                $pengajuan->update([
                    'status'        => 'DIBATALKAN',
                    'diproses_oleh' => Auth::id(),
                    'diproses_pada' => now(),
                    'alasan_tolak'  => $alasan !== '' ? $alasan : 'Dibatalkan oleh pengguna',
                ]);
            });

            if ($lampiranToDelete && Storage::disk('public')->exists($lampiranToDelete)) {
                Storage::disk('public')->delete($lampiranToDelete);
            }

            return redirect()->route('keuangan.bayar.index', ['tab' => 'riwayat'])
                ->with('success', "Pengajuan #{$id} berhasil dibatalkan.");
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal membatalkan pengajuan: ' . $e->getMessage());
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
            'jurnal.details.coa',
        ])->where('deleted_st', false)->findOrFail($id);

        return view('keuangan.bayar.show', compact('bkk'));
    }

    /**
     * Batalkan / Void Transaksi Pembayaran BKK
     */
    public function void(Request $request, int $id): RedirectResponse
    {
        try {
            $bkk = DatBayarHutangHdr::where('deleted_st', false)->findOrFail($id);
            $alasan = trim((string) $request->input('alasan_void', ''));
            $this->kasBankService->voidPembayaran($bkk, Auth::user(), $alasan);

            return redirect()->route('keuangan.bayar.index')
                ->with('success', "Pembayaran {$bkk->bayar_no} berhasil dibatalkan (VOID) dan saldo telah dikembalikan.");
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal membatalkan pembayaran: ' . $e->getMessage());
        }
    }
}

<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gudang\StorePoRequest;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatQcInboundHdr;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstJenisSupplier;
use App\Models\MasterData\MstPajak;
use App\Models\MasterData\MstSupplier;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\PoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PoController extends Controller
{
    public function __construct(
        protected PoService $poService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $search = $request->input('search');
        $status = $request->input('status');
        $filters = [
            'tgl_dari'    => $request->input('tgl_dari'),
            'tgl_sampai'  => $request->input('tgl_sampai'),
            'supplier_id' => $request->input('supplier_id'),
            'gudang_id'   => $request->input('gudang_id'),
        ];

        $user = Auth::user();
        $allowedGudangIds = ($user && $user->isSuperAdmin()) ? null : ($user ? $user->getAllowedGudangIds() : []);

        $poList = $this->poService->getAllPaginated($perPage, $search, $status, $allowedGudangIds, $filters);

        $rawCountsQuery = DatPoHdr::where('deleted_st', false);
        if (is_array($allowedGudangIds)) {
            $rawCountsQuery->whereIn('gudang_id', $allowedGudangIds);
        } elseif ($allowedGudangIds !== null) {
            $rawCountsQuery->where('gudang_id', $allowedGudangIds);
        }

        $rawCounts = $rawCountsQuery->selectRaw("
                COUNT(*) as all_count,
                COUNT(CASE WHEN status_cd = 'PENDING_APPROVAL' THEN 1 END) as pending_approval_count,
                COUNT(CASE WHEN status_cd IN ('APPROVED', 'OPEN') THEN 1 END) as approved_count,
                COUNT(CASE WHEN status_cd = 'PARTIAL' THEN 1 END) as partial_count,
                COUNT(CASE WHEN status_cd IN ('COMPLETED', 'CLOSED') THEN 1 END) as completed_count,
                COUNT(CASE WHEN status_cd = 'REJECTED' THEN 1 END) as rejected_count,
                COUNT(CASE WHEN status_cd = 'REVISION' THEN 1 END) as revision_count
            ")
            ->first();

        $statusCounts = [
            'all'              => (int) ($rawCounts->all_count ?? 0),
            'pending_approval' => (int) ($rawCounts->pending_approval_count ?? 0),
            'approved'         => (int) ($rawCounts->approved_count ?? 0),
            'partial'          => (int) ($rawCounts->partial_count ?? 0),
            'completed'        => (int) ($rawCounts->completed_count ?? 0),
            'rejected'         => (int) ($rawCounts->rejected_count ?? 0),
            'revision'         => (int) ($rawCounts->revision_count ?? 0),
        ];

        $pagePoIds = $poList->pluck('po_id')->all();

        $qcAgg = !empty($pagePoIds)
            ? DatQcInboundHdr::where('deleted_st', false)
                ->whereIn('po_id', $pagePoIds)
                ->selectRaw('COUNT(*) as cnt, MAX(updated_at) as max_dt')
                ->first()
            : null;

        $qcSig = ($qcAgg->cnt ?? 0) . ':' . ($qcAgg->max_dt ?? '') . ':' . $poList->map(fn($p) => $p->qc_status_info)->toJson();
        $terimaQtySig = $poList->map(fn($p) => (float) $p->details->sum('terima_qty'))->implode(',');

        $sig = md5(
            json_encode($statusCounts) . '|'
            . $poList->total() . '|'
            . $poList->currentPage() . '|'
            . implode(',', $pagePoIds) . '|'
            . $poList->pluck('status_cd')->implode(',') . '|'
            . $poList->max('updated_dt') . '|'
            . $qcSig . '|'
            . $terimaQtySig
        );

        if ($request->boolean('ajax_refresh')) {
            if ($request->input('sig') === $sig) {
                return response()->json([
                    'changed' => false,
                    'sig'     => $sig,
                ]);
            }

            return response()->json([
                'changed'       => true,
                'sig'           => $sig,
                'html'          => view('gudang.po.partials.table-content', compact('poList', 'perPage'))->render(),
                'status_counts' => $statusCounts,
                'total'         => $poList->total(),
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status'       => 'success',
                'message'      => 'Data Purchase Order berhasil diambil.',
                'status_counts'=> $statusCounts,
                'data'         => $poList,
            ]);
        }

        $initialSig = $sig;

        $suppliers = MstSupplier::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('supplier_nm')
            ->get(['supplier_id', 'supplier_nm', 'supplier_cd']);

        $gudangs = $user ? $user->getAllowedGudangList() : collect();

        return view('gudang.po.index', compact(
            'poList',
            'search',
            'status',
            'statusCounts',
            'perPage',
            'initialSig',
            'filters',
            'suppliers',
            'gudangs'
        ));
    }

    private function getPoFormMasterData(): array
    {
        $user = Auth::user();
        $supplierList = MstSupplier::active()
            ->with('jenisSupplier')
            ->orderBy('supplier_nm')
            ->get();
        $jenisSupplierList = MstJenisSupplier::active()
            ->orderBy('jenis_supplier_nm')
            ->get();
        $gudangList = $user ? $user->getAllowedGudangList() : collect();

        // Aturan Global PROSES_GUDANG: PO hanya boleh memuat Bahan Baku & Bahan Penolong (bukan WIP atau FG)
        $barangList = MstBarang::active()
            ->bahanBaku()
            ->with(['satuanDasar', 'jenisBarang'])
            ->orderBy('barang_nm')
            ->get();

        // Daftar Master Pajak Pembelian (PPN / PPh)
        $pajakList = MstPajak::active()
            ->pembelian()
            ->orderBy('is_default', 'desc')
            ->orderBy('pajak_nm')
            ->get();

        $ppnList = $pajakList->where('sifat_pajak', 'TAMBAH')->values();
        $pphList = $pajakList->where('sifat_pajak', 'POTONG')->values();

        // Daftar Atasan (Approver) yang berhak menyetujui PO
        $approverList = User::getPoApprovers();

        $suppliersJson = $supplierList->map(function ($sup) {
            return [
                'id' => (int) $sup->supplier_id,
                'code' => $sup->supplier_cd ?? '',
                'name' => $sup->supplier_nm,
                'category' => $sup->jenisSupplier?->jenis_supplier_cd ?? 'OTHER',
                'categoryName' => $sup->jenisSupplier?->jenis_supplier_nm ?? 'Lainnya',
                'contact' => $sup->kontak_no ?? '-',
                'address' => $sup->alamat_txt ?? '',
                'topHari' => $sup->top_hari ? (int) $sup->top_hari : 0,
            ];
        })->values()->all();

        $barangsJson = $barangList->map(function ($b) {
            $catCd = $b->jenisBarang?->jenis_barang_cd ?? '';
            $isPack = in_array($catCd, ['PACK']) || (in_array($catCd, ['BP']) && preg_match('/(PLASTIK|KARTON|ROLL|LAKBAN|SARUNG|RAFIA)/i', $b->barang_nm));
            $category = match (true) {
                in_array($catCd, ['RAW', 'BB']) => 'BB',
                $isPack => 'PACK',
                in_array($catCd, ['SUPP', 'BUMBU', 'BP']) => 'BUMBU',
                default => 'OTHER',
            };

            return [
                'id' => (int) $b->barang_id,
                'code' => $b->barang_cd ?? '',
                'name' => $b->barang_nm,
                'category' => $category,
                'satuan' => $b->satuanDasar?->satuan_nm ?? ($b->satuanDasar?->satuan_cd ?? '-'),
                'satuanCd' => $b->satuanDasar?->satuan_cd ?? '-',
                'harga' => (float) ($b->harga_beli_standar ?? 0),
            ];
        })->values()->all();

        $categoryCounts = [
            'ALL' => count($barangsJson),
            'BB' => collect($barangsJson)->where('category', 'BB')->count(),
            'BUMBU' => collect($barangsJson)->where('category', 'BUMBU')->count(),
            'PACK' => collect($barangsJson)->where('category', 'PACK')->count(),
        ];

        return compact(
            'supplierList',
            'jenisSupplierList',
            'gudangList',
            'barangList',
            'pajakList',
            'ppnList',
            'pphList',
            'approverList',
            'suppliersJson',
            'barangsJson',
            'categoryCounts'
        );
    }

    private function guardGudangAccess(?int $gudangId): void
    {
        $user = Auth::user();
        if ($user && !$user->isSuperAdmin()) {
            if (!$gudangId || !$user->canAccessGudang((int) $gudangId)) {
                abort(403, 'Anda tidak memiliki akses untuk gudang/entitas pada dokumen Purchase Order ini.');
            }
        }
    }

    public function create(Request $request): View
    {
        $user = Auth::user();
        $master = $this->getPoFormMasterData();
        $allowedGudangIds = $user ? $user->getAllowedGudangIds() : [];
        $defaultGudangId = $user?->gudang_id ?: ($allowedGudangIds[0] ?? null);
        if ($defaultGudangId && $user && !$user->isSuperAdmin() && !$user->canAccessGudang((int) $defaultGudangId)) {
            $defaultGudangId = $allowedGudangIds[0] ?? null;
        }
        $nextPoNo = $this->codeGenerator->generatePoNo(null, null, $defaultGudangId);

        // Cek penugasan lokasi gudang akun user yang login
        $assignedGudangId = count($allowedGudangIds) === 1 ? $allowedGudangIds[0] : null;
        $isGudangLocked = count($allowedGudangIds) === 1 && !$user?->isSuperAdmin();

        // Peringatan Stok Minimum (Reorder Point Alert)
        $effectiveGudangForMin = ($user && $user->isSuperAdmin()) ? null : $allowedGudangIds;
        $belowMinimumList = $this->poService->getBarangBelowMinimum($effectiveGudangForMin);

        $duplicateFromId = $request->integer('duplicate_from');
        $duplicatePo = null;
        if ($duplicateFromId > 0) {
            $duplicatePo = DatPoHdr::with(['supplier', 'details.barang.satuanDasar'])
                ->where('deleted_st', false)
                ->find($duplicateFromId);
            if ($duplicatePo) {
                $this->guardGudangAccess((int) $duplicatePo->gudang_id);
            }
        }

        $po = null;
        $isEdit = false;
        $hasAnyReceived = false;

        return view('gudang.po.form', array_merge($master, compact(
            'po',
            'duplicatePo',
            'isEdit',
            'hasAnyReceived',
            'nextPoNo',
            'assignedGudangId',
            'isGudangLocked',
            'belowMinimumList'
        )));
    }

    public function store(StorePoRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $this->guardGudangAccess((int) ($data['gudang_id'] ?? 0));

        try {
            $result = $this->poService->store($data);

            if ($result instanceof \Illuminate\Support\Collection) {
                $count = $result->count();
                $poListStr = $result->map(fn($p) => "{$p->po_no} (" . ($p->supplier?->supplier_nm ?? 'Supplier') . ")")->implode(', ');

                if ($request->wantsJson()) {
                    return response()->json([
                        'status'  => 'success',
                        'message' => "Auto-Split Berhasil! Menerbitkan {$count} Purchase Order secara otomatis per supplier: {$poListStr}.",
                        'data'    => $result,
                    ], 201);
                }

                return redirect()
                    ->route('gudang.po.index')
                    ->with('success', "Auto-Split Berhasil! Menerbitkan {$count} Purchase Order secara otomatis per supplier: {$poListStr}.");
            }

            $po = $result;

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Dokumen Purchase Order {$po->po_no} berhasil dibuat.",
                    'data'    => $po,
                ], 201);
            }

            return redirect()
                ->route('gudang.po.show', $po->po_id)
                ->with('success', "Dokumen Purchase Order {$po->po_no} berhasil disimpan.");
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(Request $request, int $id): View|JsonResponse
    {
        $po = $this->poService->getById($id);
        $this->guardGudangAccess((int) $po->gudang_id);

        if ($request->wantsJson()) {
            $user = Auth::user();
            $totalSisa = (float) $po->total_sisa_qty;
            $isLateEta = $po->tgl_estimasi_datang
                && !in_array($po->status_cd, ['COMPLETED', 'CLOSED', 'CANCELLED'])
                && $totalSisa > 0
                && \Carbon\Carbon::parse($po->tgl_estimasi_datang)->endOfDay()->lt(now());

            $canEdit = ($user?->isSuperAdmin() || $user?->canEditPo())
                && (!in_array($po->status_cd, ['COMPLETED', 'CLOSED', 'CANCELLED']) || $user?->isSuperAdmin());
            $canViewRetur = (bool) ($user?->canAccessRetur() || $user?->canDo('retur_view'));

            $isApprovedState = $po->isApproved() || in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL', 'COMPLETED'], true);
            $approverUser = $po->approver;
            if (!$approverUser && !empty($po->approver_id)) {
                $approverUser = \App\Models\User::find($po->approver_id);
            }
            if (!$approverUser && $isApprovedState && !empty($po->approved_by)) {
                $approverUser = \App\Models\User::where('name', $po->approved_by)->first();
            }

            $approverDisplayName = $po->approver?->name
                ?? $approverUser?->name
                ?? (!empty($po->approved_by) ? $po->approved_by : null)
                ?? ($po->creator_name ?: 'Habieb Soleh Yoenanto');

            $sigFilename = $approverUser?->signature_path ?: 'ttd_stempel_1.png';
            if (!file_exists(public_path('images/signatures/' . $sigFilename))) {
                $sigFilename = 'ttd_stempel_1.png';
            }
            $sigUrl = file_exists(public_path('images/signatures/' . $sigFilename))
                ? asset('images/signatures/' . $sigFilename)
                : null;

            $poData = $po->toArray();
            $poData['is_approved_state'] = $isApprovedState;
            $poData['approver_display_name'] = $approverDisplayName;
            $poData['approver_signature_url'] = $sigUrl;
            $poData['approved_at_formatted'] = $po->approved_at
                ? \Carbon\Carbon::parse($po->approved_at)->locale('id')->translatedFormat('d M Y')
                : null;
            $poData['creator_name'] = $po->creator_name;
            $poData['persentase_terima'] = (float) $po->persentase_terima;
            $poData['realisasi_nominal'] = (float) $po->realisasi_nominal;
            $poData['total_sisa_qty'] = $totalSisa;
            $poData['is_over_po'] = $po->isOverPo();
            $poData['over_po_diff_qty'] = (float) $po->over_po_diff_qty;
            $poData['is_sent_to_supplier'] = $po->isSentToSupplier();
            $poData['is_late_eta'] = $isLateEta;

            // Rincian Diskon, DPP, PPN & PPh dinamis untuk Modal Detail PO & HACCP (termasuk fallback PO legacy)
            $brutoVal = (float) ($po->subtotal_bruto ?? 0) > 0
                ? (float) $po->subtotal_bruto
                : (float) $po->details->sum(fn($d) => (float) $d->pesan_qty * (float) $d->harga_nominal);
            $diskonVal = (float) ($po->diskon_total ?? 0) > 0
                ? (float) $po->diskon_total
                : (float) $po->details->sum(function ($d) {
                    $qty = (float) $d->pesan_qty;
                    $harga = (float) $d->harga_nominal;
                    $unitDisc = (float) ($d->diskon_nominal ?? 0);
                    if ($unitDisc <= 0 && (float) ($d->diskon_persen ?? 0) > 0) {
                        $unitDisc = $harga * ((float) $d->diskon_persen / 100);
                    }
                    return $qty * $unitDisc;
                });
            $potonganVal = (float) ($po->potongan_nominal ?? 0) > 0
                ? (float) $po->potongan_nominal
                : (float) $po->details->sum(fn($d) => (float) ($d->potongan_nominal ?? 0));
            $totalDiskonVal = $diskonVal + $potonganVal;

            $dppVal = (float) ($po->dpp_nominal ?? 0);
            if ($dppVal <= 0) {
                $dppVal = max(0, $brutoVal - $totalDiskonVal);
            }

            $ppnNominalVal = (float) ($po->ppn_nominal ?? 0) > 0
                ? (float) $po->ppn_nominal
                : (float) $po->details->sum(fn($d) => ($d->pajak && $d->pajak->sifat_pajak === 'POTONG') ? 0 : (float) ($d->ppn_nominal ?? 0));
            $ppnPersenVal = (float) ($po->ppn_persen ?? 0);

            $pphNominalVal = (float) ($po->pph_nominal ?? 0);
            $pphPersenVal = (float) ($po->pph_persen ?? 0);
            $pphLabelVal = $po->pph
                ? DatPoHdr::formatShortPphName((string) ($po->pph->pajak_cd ?: $po->pph->pajak_nm))
                : 'PPh';

            $legacyPotongItem = $po->details->first(fn($d) => $d->pajak && $d->pajak->sifat_pajak === 'POTONG');
            $hasTambahItem = $po->details->contains(fn($d) => $d->pajak && $d->pajak->sifat_pajak !== 'POTONG');

            if ($pphNominalVal <= 0 && $pphPersenVal <= 0 && $legacyPotongItem && !$hasTambahItem) {
                $pphNominalVal = (float) ($po->ppn_nominal ?? 0) > 0
                    ? (float) $po->ppn_nominal
                    : (float) $po->details->sum(fn($d) => (float) ($d->ppn_nominal ?? 0));
                $pphPersenVal = (float) ($legacyPotongItem->pajak->tarif_persen ?? $legacyPotongItem->ppn_persen ?? 0);
                $pphLabelVal = DatPoHdr::formatShortPphName((string) ($legacyPotongItem->pajak->pajak_cd ?: $legacyPotongItem->pajak->pajak_nm));
                $ppnNominalVal = 0;
                $ppnPersenVal = 0;
            } else {
                if ($ppnPersenVal <= 0 && $ppnNominalVal > 0) {
                    $ppnItem = $po->details->first(fn($d) => ($d->pajak && $d->pajak->sifat_pajak !== 'POTONG') || ($d->ppn_tipe ?? '') === 'PPN_11');
                    $ppnPersenVal = (float) ($ppnItem?->pajak?->tarif_persen ?? $ppnItem?->ppn_persen ?? 0);
                    if ($ppnPersenVal <= 0 && $dppVal > 0) {
                        $ppnPersenVal = round(($ppnNominalVal / $dppVal) * 100, 2);
                    }
                }
                if ($pphPersenVal <= 0 && ($pphNominalVal > 0 || $po->pph)) {
                    $pphPersenVal = (float) ($po->pph?->tarif_persen ?? 0);
                    if ($pphPersenVal <= 0 && $pphNominalVal > 0 && $dppVal > 0) {
                        $pphPersenVal = round(($pphNominalVal / $dppVal) * 100, 2);
                    }
                }
            }

            $poData['subtotal_bruto'] = $brutoVal;
            $poData['diskon_total'] = $diskonVal;
            $poData['potongan_nominal'] = $potonganVal;
            $poData['total_diskon'] = $totalDiskonVal;
            $poData['dpp_nominal'] = $dppVal;
            $poData['ppn_persen'] = $ppnPersenVal;
            $poData['ppn_nominal'] = $ppnNominalVal;
            $poData['pph_persen'] = $pphPersenVal;
            $poData['pph_nominal'] = $pphNominalVal;
            $poData['pph_label'] = $pphLabelVal;

            $detailsById = $po->details->keyBy('podtl_id');
            if (!empty($poData['details']) && is_array($poData['details'])) {
                foreach ($poData['details'] as &$dtlRow) {
                    $dtlModel = $detailsById->get($dtlRow['podtl_id'] ?? null);
                    if ($dtlModel) {
                        $dtlRow['sisa_qty'] = (float) $dtlModel->sisa_qty;
                        $dtlRow['is_over_po'] = $dtlModel->isOverPo();
                        $dtlRow['over_qty'] = (float) $dtlModel->over_qty;
                    }
                    $taxCd = $dtlRow['pajak']['pajak_cd'] ?? ($dtlRow['ppn_tipe'] ?? '');
                    $sifatPajak = $dtlRow['pajak']['sifat_pajak'] ?? '';
                    if ($sifatPajak === 'POTONG' || str_contains(strtoupper((string) $taxCd), 'PPH')) {
                        $dtlRow['tax_short_label'] = DatPoHdr::formatShortPphName((string) $taxCd);
                    } else {
                        $dtlRow['tax_short_label'] = strlen((string) $taxCd) > 12 ? substr((string) $taxCd, 0, 12) : (string) $taxCd;
                    }
                }
                unset($dtlRow);
            }

            $penerimaanById = $po->penerimaan->keyBy('terima_id');
            if (!empty($poData['penerimaan']) && is_array($poData['penerimaan'])) {
                foreach ($poData['penerimaan'] as &$terimaRow) {
                    $terimaModel = $penerimaanById->get($terimaRow['terima_id'] ?? null);
                    if ($terimaModel) {
                        $terimaRow['show_url'] = route('gudang.terima.show', $terimaModel->terima_id);
                    }
                }
                unset($terimaRow);
            }

            $qcById = $po->qcInbound->keyBy('qc_id');
            if (!empty($poData['qc_inbound']) && is_array($poData['qc_inbound'])) {
                foreach ($poData['qc_inbound'] as &$qcRow) {
                    $qcModel = $qcById->get($qcRow['qc_id'] ?? null);
                    if ($qcModel) {
                        $firstDtl = $qcModel->details->first();
                        $brutoQty = (float) $qcModel->details->sum('qty_timbang_gross');
                        if ($brutoQty <= 0) {
                            $brutoQty = (float) ($qcModel->jumlah_di_pabrik ?? $qcModel->jumlah_surat_jalan ?? 0);
                        }
                        $rejectQty = (float) $qcModel->details->sum('qty_reject');
                        $refraksiQty = (float) $qcModel->details->sum('qty_refraksi');
                        $nettoLolos = (float) $qcModel->details->sum('qty_netto_lolos');
                        $satuanNm = $firstDtl?->barang?->satuanDasar?->satuan_cd
                            ?? $firstDtl?->barang?->satuanDasar?->satuan_nm
                            ?? 'KG';

                        $dtlNotes = $qcModel->details
                            ->pluck('catatan_dtl')
                            ->filter(fn($n) => is_string($n) && trim($n) !== '')
                            ->map(fn($n) => trim((string) $n))
                            ->unique()
                            ->values()
                            ->all();
                        $headerNote = trim((string) ($qcModel->catatan_umum ?? ''));
                        if ($headerNote !== '' && !in_array($headerNote, $dtlNotes, true)) {
                            $dtlNotes[] = $headerNote;
                        }
                        $catatanQc = implode(' · ', $dtlNotes);

                        $qcRow['bruto_qty'] = $brutoQty;
                        $qcRow['berat_datang'] = $brutoQty;
                        $qcRow['reject_qty'] = $rejectQty;
                        $qcRow['refraksi_qty'] = $refraksiQty;
                        $qcRow['netto_lolos'] = $nettoLolos;
                        $qcRow['persentase_reject'] = $brutoQty > 0 ? round(($rejectQty / $brutoQty) * 100, 2) : 0;
                        $qcRow['satuan'] = $satuanNm;
                        $qcRow['keputusan_mutu'] = $qcModel->status_qc;
                        $qcRow['catatan_qc'] = $catatanQc;
                        $qcRow['alasan_reject'] = $catatanQc;
                        $qcRow['show_url'] = route('qc.inbound.show', $qcModel->qc_id);
                        $qcRow['haccp_url'] = route('gudang.qc.haccp_cetak', $qcModel->qc_id);
                    }
                }
                unset($qcRow);
            }

            $retursById = $po->returs->keyBy('retur_id');
            if (!empty($poData['returs']) && is_array($poData['returs'])) {
                foreach ($poData['returs'] as &$returRow) {
                    $returModel = $retursById->get($returRow['retur_id'] ?? null);
                    if ($returModel) {
                        $returRow['tindakan_label'] = $returModel->tindakan_label;
                        $returRow['show_url'] = route('gudang.retur.show', $returModel->retur_id);
                        $returRow['berita_acara_url'] = route('gudang.retur.berita_acara', $returModel->retur_id);
                        $penggantiById = $returModel->terimaPengganti->keyBy('terima_id');
                        if (!empty($returRow['terima_pengganti']) && is_array($returRow['terima_pengganti'])) {
                            foreach ($returRow['terima_pengganti'] as &$grnPenggantiRow) {
                                $grnModel = $penggantiById->get($grnPenggantiRow['terima_id'] ?? null);
                                if ($grnModel) {
                                    $grnPenggantiRow['show_url'] = route('gudang.terima.show', $grnModel->terima_id);
                                }
                            }
                            unset($grnPenggantiRow);
                        }
                    }
                }
                unset($returRow);
            }

            $totalPesanQty = (float) $po->details->sum('pesan_qty');
            $totalTerimaQty = (float) $po->details->sum('terima_qty');
            $cancelReason = null;
            if ($po->status_cd === 'CANCELLED' && !empty($po->catatan_txt)) {
                if (preg_match('/Dibatalkan:\s*(.+)$/is', (string) $po->catatan_txt, $m)) {
                    $cancelReason = trim($m[1]);
                } else {
                    $cancelReason = trim((string) $po->catatan_txt);
                }
            }

            $poData['progress'] = [
                'status_cd'            => $po->status_cd,
                'is_approved'          => $isApprovedState,
                'approver_nm'          => $isApprovedState
                    ? $approverDisplayName
                    : ($po->approver?->name ?? $approverUser?->name ?? null),
                'approved_at_fmt'      => $po->approved_at
                    ? \Carbon\Carbon::parse($po->approved_at)->locale('id')->translatedFormat('d M Y, H:i')
                    : null,
                'is_sent_to_supplier'  => $po->isSentToSupplier(),
                'sent_at_fmt'          => $po->sent_to_supplier_at
                    ? \Carbon\Carbon::parse($po->sent_to_supplier_at)->locale('id')->translatedFormat('d M Y, H:i')
                    : null,
                'sent_by'              => $po->sent_to_supplier_by,
                'qc_count'             => $po->qcInbound->count(),
                'total_pesan'          => $totalPesanQty,
                'total_terima'         => $totalTerimaQty,
                'terima_pct'           => (float) $po->persentase_terima,
                'is_closed'            => !empty($po->closed_at) || $po->status_cd === 'CLOSED',
                'closed_at_fmt'        => $po->closed_at
                    ? \Carbon\Carbon::parse($po->closed_at)->locale('id')->translatedFormat('d M Y, H:i')
                    : null,
                'closed_by'            => $po->closed_by,
                'rejection_reason'     => $po->reject_reason,
                'cancel_reason'        => $cancelReason,
            ];

            $poData['permissions'] = [
                'can_edit'       => (bool) $canEdit,
                'can_view_retur' => $canViewRetur,
            ];

            $poData['urls'] = [
                'show'          => route('gudang.po.show', $po->po_id),
                'edit'          => route('gudang.po.edit', $po->po_id),
                'export_pdf'    => route('gudang.po.export-pdf', $po->po_id),
                'berita_acara'  => route('gudang.po.berita_acara', $po->po_id),
                'terima_create' => route('gudang.terima.create', ['po_id' => $po->po_id]),
                'qc_index'      => route('qc.inbound.index'),
            ];

            return response()->json([
                'status'  => 'success',
                'message' => 'Detail Purchase Order berhasil diambil.',
                'data'    => $poData,
            ]);
        }

        return view('gudang.po.show', compact('po'));
    }

    public function cancel(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $poCheck = DatPoHdr::findOrFail($id);
        $this->guardGudangAccess((int) $poCheck->gudang_id);

        try {
            $reason = $request->input('alasan_batal', 'Dibatalkan oleh pengguna.');
            $po = $this->poService->cancel($id, $reason);

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Purchase Order {$po->po_no} berhasil dibatalkan.",
                ]);
            }

            return redirect()
                ->route('gudang.po.index')
                ->with('success', "Purchase Order {$po->po_no} berhasil dibatalkan.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function forceClose(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'closed_reason' => 'required|string|min:5|max:500',
        ], [
            'closed_reason.required' => 'Alasan pembatalan sisa kuota PO wajib diisi.',
            'closed_reason.min'      => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $poCheck = DatPoHdr::findOrFail($id);
        $this->guardGudangAccess((int) $poCheck->gudang_id);

        try {
            $user = Auth::user();
            $userName = $user ? ($user->name ?? $user->username) : 'Petugas';
            $po = $this->poService->forceClose($id, $request->input('closed_reason'), $userName);

            $msg = "Sisa kuota pesanan Purchase Order {$po->po_no} berhasil dibatalkan dan status dokumen kini SELESAI.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                    'data'    => $po,
                ]);
            }

            return redirect()
                ->back()
                ->with('success', $msg);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Export Dokumen Resmi Purchase Order (Surat Permintaan Barang MFI/HACCP-04/FRM-03/050/VIII/2021) ke PDF.
     */
    public function exportPdf(int $id): \Illuminate\Http\Response
    {
        $po = $this->poService->getById($id);
        $this->guardGudangAccess((int) $po->gudang_id);

        $logoPath = public_path('images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('gudang.po.pdf', [
            'po'         => $po,
            'logoBase64' => $logoBase64,
            'printedAt'  => now()->translatedFormat('d F Y H:i'),
            'printedBy'  => auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->name ?? 'Staff Purchasing'),
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $cleanPoNo = preg_replace('/[^A-Za-z0-9\-]/', '', $po->po_no);
        $fileName = 'PO-' . $cleanPoNo . '.pdf';
        return $pdf->stream($fileName);
    }

    /**
     * Tampilkan Dokumen Resmi Berita Acara Pembatalan Sisa Pesanan Purchase Order.
     */
    public function beritaAcara(int $id): View
    {
        $po = $this->poService->getById($id);
        $this->guardGudangAccess((int) $po->gudang_id);
        $po->loadMissing(['supplier', 'gudang', 'details.barang.satuanDasar']);
        return view('gudang.po.berita_acara', compact('po'));
    }

    /**
     * Form Ubah Dokumen Purchase Order
     */
    public function edit(int $id): View|RedirectResponse
    {
        $user = Auth::user();
        $po = $this->poService->getById($id);
        $this->guardGudangAccess((int) $po->gudang_id);

        // Hanya status final (COMPLETED, CLOSED, CANCELLED) yang tidak dapat diedit sama sekali (kecuali Super Admin)
        if (in_array($po->status_cd, ['COMPLETED', 'CLOSED', 'CANCELLED']) && !$user?->isSuperAdmin()) {
            return redirect()
                ->route('gudang.po.show', $po->po_id)
                ->with('error', "Purchase Order {$po->po_no} dengan status {$po->status_cd} sudah selesai/ditutup dan tidak dapat diedit.");
        }

        $master = $this->getPoFormMasterData();
        $isEdit = true;
        $hasAnyReceived = $po->details->contains(fn($dtl) => (float) $dtl->terima_qty > 0);
        $assignedGudangId = null;
        $isGudangLocked = $hasAnyReceived;
        $nextPoNo = $po->po_no;
        $belowMinimumList = collect();

        return view('gudang.po.form', array_merge($master, compact(
            'po',
            'isEdit',
            'hasAnyReceived',
            'nextPoNo',
            'assignedGudangId',
            'isGudangLocked',
            'belowMinimumList'
        )));
    }

    /**
     * Simpan Perubahan Purchase Order
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'po_no'                     => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('dat_po_hdr', 'po_no')
                    ->where(fn ($q) => $q->where('deleted_st', false)->where('status_cd', '!=', 'CANCELLED'))
                    ->ignore($id, 'po_id'),
            ],
            'po_tgl'                    => 'required|date',
            'supplier_id'              => 'required|exists:mst_supplier,supplier_id',
            'gudang_id'                => 'required|exists:mst_gudang,gudang_id',
            'approver_id'              => 'required|exists:users,id',
            'is_harga_termasuk_pajak'         => 'nullable|boolean',
            'diskon_persen'                   => 'nullable|numeric|min:0|max:100',
            'potongan_nominal'                => 'nullable|numeric|min:0',
            'pajak_id'                        => 'nullable|integer|exists:mst_pajak,pajak_id',
            'pph_id'                          => 'nullable|integer|exists:mst_pajak,pajak_id',
            'tgl_estimasi_datang'             => 'nullable|date',
            'catatan_txt'                     => 'nullable|string|max:1000',
            'alasan_edit'                     => 'nullable|string|max:500',
            'items'                           => 'required|array|min:1',
            'items.*.podtl_id'                => 'nullable|integer',
            'items.*.barang_id'               => 'required|exists:mst_barang,barang_id',
            'items.*.pesan_qty'               => 'required|numeric|min:0.01',
            'items.*.harga_nominal'           => 'required|numeric|min:0',
            'items.*.diskon_persen'           => 'nullable|numeric|min:0|max:100',
            'items.*.potongan_nominal'        => 'nullable|numeric|min:0',
            'items.*.pajak_id'                => 'nullable|integer|exists:mst_pajak,pajak_id',
            'items.*.is_harga_termasuk_pajak' => 'nullable|boolean',
            'items.*.ppn_tipe'                => 'nullable|string',
            'items.*.catatan_txt'             => 'nullable|string|max:255',
        ], [
            'items.required'           => 'Minimal harus ada 1 item barang yang dipesan.',
            'items.min'                => 'Minimal harus ada 1 item barang yang dipesan.',
            'supplier_id.required'     => 'Supplier mitra wajib dipilih.',
            'gudang_id.required'       => 'Gudang tujuan wajib dipilih.',
        ]);

        $oldPo = DatPoHdr::select('po_id', 'gudang_id', 'status_cd')->findOrFail($id);
        $this->guardGudangAccess((int) $oldPo->gudang_id);
        $this->guardGudangAccess((int) $request->input('gudang_id'));

        try {
            $data = $request->all();
            $initialStatus = $oldPo->status_cd;

            $po = $this->poService->update($id, $data);

            if (isset($po->was_recently_changed) && $po->was_recently_changed === false) {
                $noChangeMsg = "Tidak ada perubahan data pada Purchase Order {$po->po_no}.";
                if ($request->wantsJson()) {
                    return response()->json([
                        'status'      => 'info',
                        'message'     => $noChangeMsg,
                        'was_changed' => false,
                        'data'        => $po,
                    ]);
                }

                return redirect()
                    ->route('gudang.po.show', $po->po_id)
                    ->with('info', $noChangeMsg);
            }

            $message = "Dokumen Purchase Order {$po->po_no} berhasil diperbarui.";
            if ($initialStatus === 'APPROVED' && $po->status_cd === 'PENDING_APPROVAL') {
                $message = "Dokumen Purchase Order {$po->po_no} berhasil diperbarui dan diajukan ulang ke Atasan untuk persetujuan (Re-Approval) karena terdapat perubahan finansial/kuantitas.";
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $message,
                    'data'    => $po,
                ]);
            }

            return redirect()
                ->route('gudang.po.show', $po->po_id)
                ->with('success', $message);
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Hapus Dokumen Purchase Order
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $po = DatPoHdr::findOrFail($id);
        $this->guardGudangAccess((int) $po->gudang_id);

        try {
            $poNo = $po->po_no;

            $this->poService->delete($id);

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Purchase Order {$poNo} berhasil dihapus dari sistem.",
                ]);
            }

            return redirect()
                ->route('gudang.po.index')
                ->with('success', "Purchase Order {$poNo} berhasil dihapus dari sistem.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Pengecekan duplikat Nomor PO secara real-time (AJAX).
     */
    public function ajaxCheckPoNo(Request $request): JsonResponse
    {
        $poNo = trim((string) $request->input('po_no', ''));
        $excludeId = $request->input('exclude_id');

        if ($poNo === '') {
            return response()->json(['exists' => false]);
        }

        $query = DatPoHdr::where('po_no', $poNo)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'CANCELLED');
        if (!empty($excludeId)) {
            $query->where('po_id', '!=', (int) $excludeId);
        }

        $exists = $query->exists();

        return response()->json([
            'exists'  => $exists,
            'message' => $exists ? "Nomor PO \"{$poNo}\" sudah digunakan oleh dokumen lain." : '',
        ]);
    }
}
